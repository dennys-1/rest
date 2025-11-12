<?php
require_once __DIR__ . '/../../inc/auth.php';
require_once __DIR__ . '/../../inc/db.php';
require_login();
$pdo = db();
$sala_id = (int) get('sala_id', 0);
if(!$sala_id){ $salas = $pdo->query("SELECT * FROM salas ORDER BY nombre")->fetchAll(); $sala_id = (int)($salas[0]['id'] ?? 0); }
$mesas = [];
if ($sala_id) { $stmt = $pdo->prepare("SELECT * FROM mesas WHERE sala_id = ? ORDER BY numero"); $stmt->execute([$sala_id]); $mesas = $stmt->fetchAll(); }
ob_start(); ?>
<?php foreach($mesas as $m): ?>
  <?php
    $border = '#22c55e'; if($m['estado']=='ocupada') $border='#f59e0b'; if($m['estado']=='en_caja') $border='#ef4444';
    $p = $pdo->prepare("SELECT * FROM pedidos WHERE mesa_id=? AND estado <> 'pagado' ORDER BY created_at DESC LIMIT 1");
    $p->execute([$m['id']]); $p = $p->fetch();
  ?>
  <div class="card" style="border-color: <?= $border ?>;">
    <div class="row" style="justify-content:space-between;align-items:center">
      <div><div class="title">Mesa <?= e($m['numero']) ?> · <span class="muted"><?= e($m['estado']) ?></span></div></div>
      <div><a class="btn" href="../pedidos.php?tipo=mesa&sala_id=<?= e($sala_id) ?>&mesa_id=<?= e($m['id']) ?><?= $p ? '&pedido_id='.e($p['id']) : '' ?>">Nuevo/Editar</a></div>
    </div>
    <?php if($p): ?>
      <div class="muted">Pedido de <?= date('H:i', strtotime($p['created_at'])) ?> · Total <?= money($p['total']) ?></div>
      <ul style="margin:.5rem 0 0 1rem">
        <?php $its = $pdo->prepare("SELECT * FROM pedido_items WHERE pedido_id=?"); $its->execute([$p['id']]); foreach($its->fetchAll() as $it): ?>
          <li><?= e($it['qty']) ?> × <?= e($it['nombre']) ?> (<?= money($it['precio']) ?>)</li>
        <?php endforeach; ?>
      </ul>
      <div class="row">
        <?php if($p['estado']=='en_cocina'): ?><a class="btn" href="../status.php?a=listo&id=<?= e($p['id']) ?>">Marcar listo</a><?php endif; ?>
        <a class="btn primary" href="../pagar.php?pedido_id=<?= e($p['id']) ?>">Pagar</a>
      </div>
    <?php else: ?><p class="muted">Sin pedido activo.</p><?php endif; ?>
  </div>
<?php endforeach; ?>
<?php echo ob_get_clean(); ?>