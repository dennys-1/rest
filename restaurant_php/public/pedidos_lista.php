<?php
require_once __DIR__ . '/../inc/auth.php';
require_once __DIR__ . '/../inc/db.php';
require_login(); // mozo/caja/admin

$pdo = db();

// Filtros
$tipo   = get('tipo', 'todos'); // mesa | llevar | todos
$estado = get('estado', 'activos'); // activos|listo|en_cocina|todos
$sala_id = (int) get('sala_id', 0);

// Salas (solo activas si existe la columna)
$hasActivo = true;
try { $pdo->query("SELECT activo FROM salas LIMIT 1"); }
catch(Exception $e){ $hasActivo = false; }

$salas = $hasActivo
  ? $pdo->query("SELECT * FROM salas WHERE activo=1 ORDER BY nombre")->fetchAll()
  : $pdo->query("SELECT * FROM salas ORDER BY nombre")->fetchAll();

$where = ["p.estado <> 'pagado'"];
$params = [];

if ($tipo === 'mesa')   { $where[] = "p.tipo='mesa'"; }
if ($tipo === 'llevar') { $where[] = "p.tipo='llevar'"; }
if ($estado === 'listo'){ $where[] = "p.estado='listo'"; }
if ($estado === 'en_cocina'){ $where[] = "p.estado='en_cocina'"; }
if ($sala_id) { $where[] = "p.sala_id=?"; $params[] = $sala_id; }

$sql = "SELECT p.*, s.nombre sala, m.numero mesa_num
        FROM pedidos p
        LEFT JOIN salas s ON s.id=p.sala_id
        LEFT JOIN mesas m ON m.id=p.mesa_id
        WHERE ".implode(' AND ', $where)."
        ORDER BY p.created_at ASC";
$st = $pdo->prepare($sql);
$st->execute($params);
$pedidos = $st->fetchAll();

include __DIR__ . '/../inc/header.php';
?>
<h2>Pedidos en curso</h2>

<form class="row">
  <div>
    <label>Tipo</label>
    <select name="tipo" onchange="this.form.submit()">
      <option value="todos" <?= $tipo==='todos'?'selected':'' ?>>Todos</option>
      <option value="mesa" <?= $tipo==='mesa'?'selected':'' ?>>Mesas</option>
      <option value="llevar" <?= $tipo==='llevar'?'selected':'' ?>>Para llevar</option>
    </select>
  </div>
  <div>
    <label>Estado</label>
    <select name="estado" onchange="this.form.submit()">
      <option value="activos" <?= $estado==='activos'?'selected':'' ?>>Activos (en cocina + listos)</option>
      <option value="en_cocina" <?= $estado==='en_cocina'?'selected':'' ?>>En cocina</option>
      <option value="listo" <?= $estado==='listo'?'selected':'' ?>>Listos</option>
      <option value="todos" <?= $estado==='todos'?'selected':'' ?>>Todos (excepto pagados)</option>
    </select>
  </div>
  <div>
    <label>Sala</label>
    <select name="sala_id" onchange="this.form.submit()">
      <option value="0" <?= $sala_id===0?'selected':'' ?>>Todas</option>
      <?php foreach($salas as $s): ?>
        <option value="<?= e($s['id']) ?>" <?= $sala_id==$s['id']?'selected':'' ?>><?= e($s['nombre']) ?></option>
      <?php endforeach; ?>
    </select>
  </div>
</form>

<div class="cards" id="pedidosList">
  <?php if(!$pedidos): ?>
    <p class="muted">No hay pedidos con los filtros seleccionados.</p>
  <?php endif; ?>
  <?php foreach($pedidos as $p): ?>
    <div class="card">
      <div class="title">
        <?php if($p['tipo']=='mesa'): ?>
          Mesa <?= e($p['mesa_num'] ?: '-') ?> · <?= e($p['sala'] ?: '-') ?>
        <?php else: ?>Para llevar<?php endif; ?>
        <?php if($p['estado']=='listo'): ?>
          <span class="badge" style="margin-left:.5rem;border-color:#22c55e;background:#052612;color:#c9ffdd">LISTO PARA RECOJO</span>
        <?php endif; ?>
      </div>
      <div class="muted"><?= date('H:i', strtotime($p['created_at'])) ?></div>
      <ul style="margin:.5rem 0 0 1rem">
        <?php
          $its = $pdo->prepare("SELECT * FROM pedido_items WHERE pedido_id=?");
          $its->execute([$p['id']]);
          foreach($its->fetchAll() as $it): ?>
          <li><?= e($it['qty']) ?> × <?= e($it['nombre']) ?> (<?= money($it['precio']) ?>)</li>
        <?php endforeach; ?>
      </ul>
      <p style="margin-top:.5rem"><b>Total: <?= money($p['total']) ?></b></p>
      <div class="row">
        <a class="btn primary" href="pagar.php?pedido_id=<?= e($p['id']) ?>">Pagar</a>
      </div>
    </div>
  <?php endforeach; ?>
</div>

<script>
// Sonidos en mozo (nuevos y listos)
function doubleBeep(){
  try{
    const ctx = new (window.AudioContext || window.webkitAudioContext)();
    function one(freq, t){
      const o = ctx.createOscillator(); const g = ctx.createGain();
      o.type='square'; o.frequency.value=freq; o.connect(g); g.connect(ctx.destination);
      g.gain.setValueAtTime(0.0001, t);
      g.gain.exponentialRampToValueAtTime(0.45, t+0.02);
      o.start(t);
      g.gain.exponentialRampToValueAtTime(0.0001, t+0.18);
      o.stop(t+0.2);
    }
    const now = ctx.currentTime; one(760, now); one(990, now+0.25);
  }catch(e){}
}
let lastIncoming = 0, lastReady = 0;
async function pollIncoming(){
  try{ const r=await fetch('api/notify.php?scope=mozo_new'); const j=await r.json();
    if (j.incoming > lastIncoming) { doubleBeep(); } lastIncoming = j.incoming;
  }catch(e){}
}
async function pollReady(){
  try{ const r=await fetch('api/notify.php?scope=mozo'); const j=await r.json();
    if (j.ready > lastReady) { doubleBeep(); } lastReady = j.ready;
  }catch(e){}
}
pollIncoming(); setInterval(pollIncoming, 7000);
pollReady(); setInterval(pollReady, 8000);
</script>

<?php include __DIR__ . '/../inc/footer.php'; ?>
