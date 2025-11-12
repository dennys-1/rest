<?php
ini_set('display_errors',1); error_reporting(E_ALL);
if (!function_exists('e')) { require_once __DIR__ . '/../inc/helpers.php'; }
require_once __DIR__ . '/../inc/auth.php';
require_once __DIR__ . '/../inc/db.php';
require_login();
$pdo = db();

$tipo      = $_GET['tipo'] ?? 'mesa';
$sala_id   = isset($_GET['sala_id']) ? (int)$_GET['sala_id'] : 0;
$mesa_id   = isset($_GET['mesa_id']) ? (int)$_GET['mesa_id'] : 0;
$pedido_id = isset($_GET['pedido_id']) ? (int)$_GET['pedido_id'] : 0;

if(!$pedido_id && $mesa_id){
  $st=$pdo->prepare("SELECT id FROM pedidos WHERE mesa_id=? AND (estado IS NULL OR estado<>'pagado') ORDER BY id DESC LIMIT 1");
  $st->execute([$mesa_id]);
  if($row=$st->fetch(PDO::FETCH_ASSOC)){ $pedido_id=(int)$row['id']; }
}
$salas      = $pdo->query("SELECT * FROM salas ORDER BY nombre")->fetchAll(PDO::FETCH_ASSOC);
$categorias = $pdo->query("SELECT * FROM categorias WHERE activo=1 ORDER BY nombre")->fetchAll(PDO::FETCH_ASSOC);
$productos  = $pdo->query("SELECT * FROM productos WHERE activo=1 ORDER BY nombre")->fetchAll(PDO::FETCH_ASSOC);

$items=[];
if ($pedido_id){
  $st=$pdo->prepare("SELECT * FROM pedido_items WHERE pedido_id=? ORDER BY id ASC");
  $st->execute([$pedido_id]);
  $items=$st->fetchAll(PDO::FETCH_ASSOC);
}

include __DIR__.'/../inc/header.php';
?>
<link rel="stylesheet" href="assets/css/pos.css">
<style>
.pedido-item{display:grid;grid-template-columns:1fr 120px 110px 160px 80px;gap:8px;align-items:center;padding:6px;border-bottom:1px dashed #2b3d55}
.pedido-item .nota{font-size:12px}
.cat-btn{display:block;width:100%;text-align:left;margin:4px 0;padding:8px 10px;border:1px solid #2b3d55;background:#0b1320;color:#e6f1ff;border-radius:8px;cursor:pointer}
.cat-btn.active{background:#13253a;border-color:#3d6ea1}
</style>

<form method="post" action="guardar_pedido.php" id="pedidoForm" style="margin:12px">
  <input type="hidden" name="tipo" value="<?= e($tipo) ?>">
  <input type="hidden" name="pedido_id" value="<?= (int)$pedido_id ?>">
  <input type="hidden" name="sala_id" value="<?= (int)$sala_id ?>">
  <input type="hidden" name="mesa_id" value="<?= (int)$mesa_id ?>">
  <input type="hidden" name="accion" id="accion" value="guardar">

  <div class="pedido-header" style="display:flex;justify-content:space-between;align-items:center;background:#0e2b3f;border:1px solid #2b4c63;border-radius:12px;padding:10px">
    <div>
      <?php if($tipo==='mesa'): ?>
        <div class="title-lg" style="font-weight:800;font-size:18px">Mesa <?= (int)$mesa_id ?></div>
        <div class="muted">Sala: <?= e($salas[array_search($sala_id, array_column($salas,'id'))]['nombre'] ?? '') ?></div>
      <?php else: ?>
        <div class="title-lg" style="font-weight:800;font-size:18px">Para llevar</div>
      <?php endif; ?>
    </div>
    <div style="display:flex;gap:10px">
      <a class="btn" href="mesas.php?sala_id=<?= (int)$sala_id ?>">Cancelar</a>
      <button type="button" class="btn" onclick="enviarCocina(this)">Enviar a cocina</button>
      <button type="button" class="btn primary" onclick="abrirPago()">Pagar e imprimir</button>
    </div>
  </div>

  <div id="itemsList" style="background:#0f1520;border:1px solid #2b3d55;border-radius:12px;padding:8px;max-height:46vh;overflow:auto;margin-top:10px">
    <?php if(!$items): ?><div class="muted">Sin items. Usa el catálogo o “Agregar item”.</div><?php endif; ?>
    <?php foreach($items as $it): ?>
      <div class="pedido-item">
        <input class="name" type="text" name="items[nombre][]" value="<?= e($it['nombre']) ?>">
        <div style="display:flex;gap:6px;align-items:center">
          <button type="button" class="btn-qty btn-minus" style="width:32px;height:32px">−</button>
          <input class="qty" type="number" name="items[qty][]" value="<?= (int)$it['qty'] ?>" min="1">
          <button type="button" class="btn-qty btn-plus" style="width:32px;height:32px">+</button>
        </div>
        <input class="price" type="number" name="items[precio][]" value="<?= number_format((float)$it['precio'],2,'.','') ?>" step="0.01" min="0">
        <input class="nota" type="text" name="items[nota][]" value="<?= e($it['nota'] ?? '') ?>" placeholder="Indicaciones (sin ají, sin sal …)">
        <button type="button" class="btn-del">Quitar</button>
      </div>
    <?php endforeach; ?>
  </div>

  <div style="margin-top:8px;display:flex;gap:8px">
    <button type="button" class="btn" onclick="addEmptyRow()">Agregar item</button>
  </div>

  <div class="catalog-wrap" style="margin-top:10px;display:grid;grid-template-columns:200px 1fr;gap:10px">
    <div id="cats" class="cats" style="background:#0f1520;border:1px solid #304156;border-radius:12px;padding:8px;max-height:40vh;overflow:auto">
      <button type="button" class="cat-btn active" data-cat="">Todas</button>
      <?php foreach($categorias as $c): ?>
        <button type="button" class="cat-btn" data-cat="<?= (int)$c['id'] ?>"><?= e($c['nombre']) ?></button>
      <?php endforeach; ?>
    </div>
    <div>
      <input id="search" type="text" placeholder="Buscar producto..." class="search" style="width:100%;margin-bottom:8px;padding:8px;border-radius:8px;border:1px solid #304156;background:#0f1520;color:#e6f1ff">
      <div id="prods" class="products" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:8px;align-content:start;max-height:40vh;overflow:auto">
        <?php foreach($productos as $p): ?>
          <div class="prod"
               data-cat="<?= (int)$p['categoria_id'] ?>"
               data-name="<?= e(mb_strtolower($p['nombre'],'UTF-8')) ?>"
               onclick="addProd('<?= e($p['nombre']) ?>', <?= number_format((float)$p['precio'],2,'.','') ?>)"
               style="background:#112233;border:1px solid #2b3d55;border-radius:10px;padding:12px;cursor:pointer">
            <div class="prod-name" style="font-weight:600"><?= e($p['nombre']) ?></div>
            <div class="price" style="font-size:12px;opacity:.9">S/ <?= number_format((float)$p['precio'],2,'.','') ?></div>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
  </div>
</form>

<!-- Modal de pago con contenedor preparado para el script multi-método -->
<div id="modalPago" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,.6);align-items:center;justify-content:center;z-index:9999">
  <div style="background:#0f1520;border:1px solid #2b3d55;border-radius:12px;padding:16px;min-width:360px">
    <h3 style="margin:0 0 10px">💵 Registrar pago</h3>
    <div class="grid" style="display:grid;gap:8px">
      <div class="big" style="display:flex;justify-content:space-between"><span>Total</span><strong id="pagoTotal">S/ 0.00</strong></div>
      <!-- El script multi-método inyectará aquí las filas -->
      <div class="no-print" style="display:flex;gap:8px;justify-content:flex-end;margin-top:8px">
        <button class="btn" onclick="cerrarPago()">Cancelar</button>
        <button class="btn primary" onclick="confirmarPago()">Confirmar e imprimir</button>
      </div>
    </div>
  </div>
</div>

<script>
function hookRowEvents(row){
  row.querySelector('.btn-minus')?.addEventListener('click', ()=>{ const i=row.querySelector('.qty'); i.value=Math.max(1,parseInt(i.value||'1')-1); calcTotal(); });
  row.querySelector('.btn-plus')?.addEventListener('click',  ()=>{ const i=row.querySelector('.qty'); i.value=Math.max(1,parseInt(i.value||'1')+1); calcTotal(); });
  row.querySelector('.btn-del')?.addEventListener('click',   ()=>{ row.remove(); calcTotal(); });
}
document.querySelectorAll('#itemsList .pedido-item').forEach(hookRowEvents);

function addEmptyRow(){
  const list=document.getElementById('itemsList');
  const row=document.createElement('div'); row.className='pedido-item';
  row.innerHTML=`
    <input class="name" type="text" name="items[nombre][]" value="">
    <div style="display:flex;gap:6px;align-items:center">
      <button type="button" class="btn-qty btn-minus" style="width:32px;height:32px">−</button>
      <input class="qty" type="number" name="items[qty][]" value="1" min="1">
      <button type="button" class="btn-qty btn-plus" style="width:32px;height:32px">+</button>
    </div>
    <input class="price" type="number" name="items[precio][]" value="0.00" step="0.01" min="0">
    <input class="nota" type="text" name="items[nota][]" value="" placeholder="Indicaciones (sin ají, sin sal …)">
    <button type="button" class="btn-del">Quitar</button>`;
  list.appendChild(row); hookRowEvents(row); calcTotal();
}
function addProd(nombre, precio){
  const list=document.getElementById('itemsList');
  const row=document.createElement('div'); row.className='pedido-item';
  row.innerHTML=`
    <input class="name" type="text" name="items[nombre][]" value="${nombre}">
    <div style="display:flex;gap:6px;align-items:center">
      <button type="button" class="btn-qty btn-minus" style="width:32px;height:32px">−</button>
      <input class="qty" type="number" name="items[qty][]" value="1" min="1">
      <button type="button" class="btn-qty btn-plus" style="width:32px;height:32px">+</button>
    </div>
    <input class="price" type="number" name="items[precio][]" value="${Number(precio||0).toFixed(2)}" step="0.01" min="0">
    <input class="nota" type="text" name="items[nota][]" value="" placeholder="Indicaciones (sin ají, sin sal …)">
    <button type="button" class="btn-del">Quitar</button>`;
  list.appendChild(row); hookRowEvents(row); calcTotal();
}

// Categorías
document.querySelectorAll('#cats .cat-btn').forEach(btn=>{
  btn.addEventListener('click', ()=>{
    document.querySelectorAll('#cats .cat-btn').forEach(b=>b.classList.remove('active'));
    btn.classList.add('active');
    const cat = btn.dataset.cat || '';
    document.querySelectorAll('#prods .prod').forEach(p=>{
      p.style.display = (!cat || p.dataset.cat === cat) ? '' : 'none';
    });
  });
});

// Búsqueda
const search = document.getElementById('search');
if (search){
  search.addEventListener('input', ()=>{
    const q = (search.value||'').trim().toLowerCase();
    document.querySelectorAll('#prods .prod').forEach(p=>{
      const name = p.dataset.name || '';
      p.style.display = (!q || name.includes(q)) ? '' : 'none';
    });
  });
}

// Enviar a cocina
function enviarCocina(btn){
  const form=document.getElementById('pedidoForm');
  form.querySelector('#accion').value='enviar';
  btn && (btn.disabled=true);
  const fd = new FormData(form);
  fetch('guardar_pedido.php?ajax=1',{method:'POST',body:fd})
    .then(r=>r.json()).then(j=>{
      if(j && j.ok){ location.href='mesas.php?sala_id='+<?= (int)$sala_id ?>; }
      else{ alert(j && j.error ? j.error : 'No se pudo enviar'); btn&&(btn.disabled=false); }
    }).catch(()=>{ alert('Error de red'); btn&&(btn.disabled=false); });
}

// Pago modal
function abrirPago(){ document.getElementById('modalPago').style.display='flex'; calcTotal(); }
function cerrarPago(){ document.getElementById('modalPago').style.display='none'; }
function calcTotal(){
  let tot=0; document.querySelectorAll('#itemsList .pedido-item').forEach(r=>{
    const q=parseFloat(r.querySelector('.qty').value||'0');
    const p=parseFloat(r.querySelector('.price').value||'0');
    tot += q*p;
  }); document.getElementById('pagoTotal').textContent = 'S/ '+tot.toFixed(2);
}
document.getElementById('itemsList').addEventListener('input', e=>{ if(e.target.classList.contains('qty')||e.target.classList.contains('price')) calcTotal(); });

// === Script multi-método (tal como lo tenías) ===
(function(){
  const modal = document.getElementById('modalPago');
  if(!modal) return;

  const cont = document.createElement('div');
  cont.id = 'pagoRows';
  cont.style.margin = '10px 0';
  modal.querySelector('.big')?.insertAdjacentElement('afterend', cont);

  function addRow(metodo='Efectivo', monto=''){
    const row = document.createElement('div');
    row.style.display='grid';
    row.style.gridTemplateColumns='1fr 110px 34px';
    row.style.gap='6px';
    row.style.margin='6px 0';
    row.innerHTML = `
      <select class="met" style="padding:8px;border-radius:8px;background:#0f1520;border:1px solid #2b3d55;color:#e6f1ff">
        <option ${metodo==='Efectivo'?'selected':''}>Efectivo</option>
        <option ${metodo==='Yape'?'selected':''}>Yape</option>
        <option ${metodo==='Plin'?'selected':''}>Plin</option>
        <option ${metodo==='Tarjeta'?'selected':''}>Tarjeta</option>
        <option ${metodo==='Transferencia'?'selected':''}>Transferencia</option>
      </select>
      <input class="mon" type="number" step="0.01" placeholder="0.00"
             style="padding:8px;border-radius:8px;background:#0f1520;border:1px solid #2b3d55;color:#e6f1ff" value="\${monto}">
      <button type="button" class="btn del" title="Quitar">×</button>
    `;
    row.querySelector('.del').addEventListener('click', ()=> row.remove());
    cont.appendChild(row);
  }

  // Botón añadir
  const bar = document.createElement('div');
  bar.style.display='flex'; bar.style.gap='8px'; bar.style.margin='8px 0';
  bar.innerHTML = `<button type="button" class="btn" id="btnAddPago">Añadir método</button>`;
  modal.querySelector('.grid').append?.(bar);
  (modal.querySelector('#btnAddPago') || bar.querySelector('#btnAddPago'))?.addEventListener('click', ()=> addRow());

  // Insertar al menos una fila por defecto
  addRow();

  // Confirmar
  window.confirmarPago = function(){
    const pedido = document.querySelector('input[name="pedido_id"]')?.value || '';
    const rows = Array.from(cont.querySelectorAll('div'));
    if(!pedido){ alert('Sin pedido.'); return; }
    if(!rows.length){ alert('Agrega al menos un método.'); return; }

    const fd = new URLSearchParams();
    fd.set('pedido_id', pedido);
    rows.forEach(r=>{
      const m = r.querySelector('.met').value;
      const v = r.querySelector('.mon').value || '0';
      if(Number(v)>0){ fd.append('pagos[]', m); fd.append('montos[]', v); }
    });

    fetch('pagar.php', { method:'POST', headers:{'Content-Type':'application/x-www-form-urlencoded'}, body: fd.toString() })
  .then(r=>r.json())
  .then(j=>{
    if(!j || !j.ok){ alert(j && j.msg ? j.msg : 'No se pudo registrar el pago'); return; }
    // 👇 usa el ticket que ya tienes:
    window.open('ticket_html.php?pedido_id='+pedido, '_blank');
    const sala = document.querySelector('input[name="sala_id"]')?.value || '';
    location.href = 'mesas.php' + (sala ? ('?sala_id='+sala) : '');
  })
  .catch(()=> alert('Error de red'));
  };
})();
</script>
<?php include __DIR__.'/../inc/footer.php'; ?>
