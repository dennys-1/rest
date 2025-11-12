<?php
require_once __DIR__ . '/../inc/auth.php';
require_once __DIR__ . '/../inc/db.php';
require_login(); require_role(['admin','cocina']);
$pdo = db();
$pedidos = $pdo->query("SELECT p.*, s.nombre sala, m.numero mesa_num FROM pedidos p LEFT JOIN salas s ON s.id=p.sala_id LEFT JOIN mesas m ON m.id=p.mesa_id WHERE p.estado IN ('en_cocina','listo') ORDER BY p.created_at ASC")->fetchAll(PDO::FETCH_ASSOC);
include __DIR__ . '/../inc/header.php';
?>
<h2>Cocina (orden de llegada)</h2>
<div class="cards" id="queue">
  <?php foreach($pedidos as $p): ?>
  <div class="card" data-id="<?= e($p['id']) ?>">
    <div class="title">
      <?php if($p['tipo']=='mesa'): ?>Mesa <?= e($p['mesa_num'] ?: '-') ?> · <?= e($p['sala'] ?: '-') ?><?php else: ?>Para llevar<?php endif; ?>
      <?php if($p['estado']=='listo'): ?><span class="badge" style="margin-left:.5rem;border-color:#22c55e;background:#052612;color:#c9ffdd">LISTO</span><?php endif; ?>
    </div>
    <div class="muted"><?= date('H:i', strtotime($p['created_at'])) ?></div>
    <ul style="margin:.5rem 0 0 1rem">
      <?php $its = $pdo->prepare("SELECT * FROM pedido_items WHERE pedido_id=?"); $its->execute([$p['id']]); foreach($its->fetchAll() as $it): ?>
        <li><?= e($it['qty']) ?> × <?= e($it['nombre']) ?><?php if(!empty($it['nota'])): ?> <small style="opacity:.8">— <?= e($it['nota']) ?></small><?php endif; ?></li>
      <?php endforeach; ?>
    </ul>
    <?php if($p['nota']): ?><p class="muted" style="margin-top:.5rem">Nota general: <?= e($p['nota']) ?></p><?php endif; ?>
    <div class="row">
      <?php if($p['estado']=='en_cocina'): ?>
        <button class="btn" onclick="markListo(<?= (int)$p['id'] ?>, this)">Marcar listo</button>
      <?php endif; ?>
    </div>
  </div>
  <?php endforeach; ?>
</div>
<script>
async function markListo(id, btn){
  btn.disabled = true;
  try{
    const r = await fetch('api/change_status.php', {method:'POST', headers:{'Content-Type':'application/x-www-form-urlencoded'}, body: new URLSearchParams({a:'listo', id})});
    const j = await r.json();
    if(j && j.ok){ location.reload(); } else { alert('No se pudo actualizar'); btn.disabled=false; }
  }catch(e){ alert('Error de red'); btn.disabled=false; }
}
</script>
<?php include __DIR__ . '/../inc/footer.php'; ?>
