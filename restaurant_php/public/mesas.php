<?php
// public/mesas.php — tarjetas de mesas (solo salas habilitadas) + mapping de estados
if (!function_exists('e')) { require_once __DIR__ . '/../inc/helpers.php'; }
require_once __DIR__ . '/../inc/auth.php';
require_once __DIR__ . '/../inc/db.php';
require_login();
$pdo = db();

$salas = $pdo->query("SELECT id, nombre FROM salas WHERE estado='habilitado' ORDER BY nombre")->fetchAll(PDO::FETCH_ASSOC);
if (!$salas) { include __DIR__ . '/../inc/header.php'; echo '<h2>Mesas</h2><p class="muted">No hay salas habilitadas.</p>'; include __DIR__ . '/../inc/footer.php'; exit; }
$sala_id = isset($_GET['sala_id']) ? (int)$_GET['sala_id'] : (int)$salas[0]['id'];

include __DIR__ . '/../inc/header.php';
?>
<style>
  .grid-mesas{display:grid;grid-template-columns:repeat(auto-fill,minmax(260px,1fr));gap:12px}
  .mesa-card{display:block;border:1px solid #2b4c63;border-radius:14px;padding:12px;background:#0f1520;color:#dbeafe;position:relative;text-decoration:none}
  .mesa-card .top{display:flex;justify-content:space-between;align-items:center;margin-bottom:8px}
  .mesa-card .bottom{display:flex;justify-content:space-between;align-items:center}
  .mesa-card.listo{background:#0b1c3c;border-color:#244f93}
  .mesa-card.en-cocina{background:#0e2a1c;border-color:#1f8a4c}
  .badge{border:1px solid #365b7a;padding:2px 8px;border-radius:999px;font-size:12px}
  .b-libre{border-color:#22c55e;color:#22c55e;background:#052612}
  .b-prep{border-color:#22c55e;color:#22c55e;background:#052612}
  .b-listo{border-color:#60a5fa;color:#cfe7ff;background:#0b1c3c}
</style>

<h2>Mesas</h2>
<div style="margin-bottom:12px;display:flex;gap:8px;flex-wrap:wrap">
  <?php foreach($salas as $s): ?>
    <a class="btn <?= $s['id']==$sala_id?'primary':'' ?>" href="mesas.php?sala_id=<?= (int)$s['id'] ?>"><?= e($s['nombre']) ?></a>
  <?php endforeach; ?>
</div>

<div id="grid" class="grid-mesas"></div>

<script>
const SALA = <?= (int)$sala_id ?>;
let LAST = {};

function bipListo(){
  try{
    const ctx=new (window.AudioContext||window.webkitAudioContext)();
    const o=ctx.createOscillator(), g=ctx.createGain(); o.type='triangle'; o.frequency.value=880; o.connect(g); g.connect(ctx.destination);
    g.gain.setValueAtTime(0.0001, ctx.currentTime); g.gain.exponentialRampToValueAtTime(0.5, ctx.currentTime+0.02);
    o.start(); g.gain.exponentialRampToValueAtTime(0.0001, ctx.currentTime+0.35); o.stop(ctx.currentTime+0.37);
  }catch(e){}
}

async function refresh(){
  try{
    const r = await fetch('mesas_estado.php?sala_id='+SALA);
    const j = await r.json(); if(!j||!j.ok) return;
    const list = j.data || [];
    const grid = document.getElementById('grid');
    if(grid.children.length===0){
      list.forEach(st=>{
        const cls0 = (st.estado==='en_cocina') ? 'en-cocina' : (st.estado||'libre');
        const card = document.createElement('a');
        card.href = 'pedidos.php?tipo=mesa&sala_id='+SALA+'&mesa_id='+st.id;
        card.className = 'mesa-card '+cls0;
        card.dataset.id = st.id;
        card.innerHTML = `
          <div class="top">
            <strong>Mesa ${st.numero||st.id}</strong>
            <span>S/ ${Number(st.total||0).toFixed(2)}</span>
          </div>
          <div class="bottom"></div>`;
        grid.appendChild(card);
      });
    }
    list.forEach(st=>{
      const card = document.querySelector('.mesa-card[data-id="'+st.id+'"]');
      if(!card) return;
      if (LAST[st.id] && LAST[st.id]!==st.estado && st.estado==='listo') bipListo();
      LAST[st.id] = st.estado;

      card.classList.remove('libre','en-cocina','listo');
      const cls = (st.estado==='en_cocina') ? 'en-cocina' : (st.estado||'libre');
      card.classList.add(cls);
      card.querySelector('.top span').textContent = 'S/ ' + Number(st.total||0).toFixed(2);
      const bottom = card.querySelector('.bottom');
      if (st.estado==='en_cocina') bottom.innerHTML = '<span class="badge b-prep">EN PREP.</span><span class="muted">En cocina</span>';
      else if (st.estado==='listo') bottom.innerHTML = '<span class="badge b-listo">LISTO</span><span class="muted">Para entregar</span>';
      else bottom.innerHTML = '<span class="badge b-libre">LIBRE</span><span class="muted">Disponible</span>';
      card.querySelector('.top strong').textContent = 'Mesa ' + (st.numero||st.id);
    });
  }catch(e){}
}
refresh(); setInterval(refresh, 5000);
</script>
<?php include __DIR__ . '/../inc/footer.php'; ?>
