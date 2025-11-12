<?php
require_once __DIR__ . '/../../inc/auth.php';
require_once __DIR__ . '/../../inc/db.php';
require_login();
$pdo = db();
$tipo   = get('tipo', 'todos');
$estado = get('estado', 'activos');
$sala_id = (int) get('sala_id', 0);
$where = ["p.estado <> 'pagado'"]; $params = [];
if ($tipo === 'mesa')   { $where[] = "p.tipo='mesa'"; }
if ($tipo === 'llevar') { $where[] = "p.tipo='llevar'"; }
if ($estado === 'listo'){ $where[] = "p.estado='listo'"; }
if ($estado === 'en_cocina'){ $where[] = "p.estado='en_cocina'"; }
if ($sala_id) { $where[] = "p.sala_id=?"; $params[] = $sala_id; }
$sql = "SELECT p.*, s.nombre sala, m.numero mesa_num
        FROM pedidos p LEFT JOIN salas s ON s.id=p.sala_id LEFT JOIN mesas m ON m.id=p.mesa_id
        WHERE ".implode(' AND ', $where)." ORDER BY p.created_at ASC";
$st = $pdo->prepare($sql); $st->execute($params); $pedidos = $st->fetchAll();
ob_start(); ?>
<?php if(!$pedidos): ?><p class="muted">No hay pedidos con los filtros seleccionados.</p><?php endif; ?>
<?php foreach($pedidos as $p): ?>
  <div class="card">
    <div class="title">
      <?php if($p['tipo']=='mesa'): ?>Mesa <?= e($p['mesa_num'] ?: '-') ?> · <?= e($p['sala'] ?: '-') ?><?php else: ?>Para llevar<?php endif; ?>
      <?php if($p['estado']=='listo'): ?><span class="badge" style="margin-left:.5rem;border-color:#22c55e;background:#052612;color:#c9ffdd">LISTO PARA RECOJO</span><?php endif; ?>
    </div>
    <div class="muted"><?= date('H:i', strtotime($p['created_at'])) ?></div>
    <ul style="margin:.5rem 0 0 1rem">
      <?php $its = $pdo->prepare("SELECT * FROM pedido_items WHERE pedido_id=?"); $its->execute([$p['id']]); foreach($its->fetchAll() as $it): ?>
        <li><?= e($it['qty']) ?> × <?= e($it['nombre']) ?> (<?= money($it['precio']) ?>)</li>
      <?php endforeach; ?>
    </ul>
    <p style="margin-top:.5rem"><b>Total: <?= money($p['total']) ?></b></p>
    <div class="row"><a class="btn primary" href="../pagar.php?pedido_id=<?= e($p['id']) ?>">Pagar</a></div>
  </div>
<?php endforeach; ?>
<?php echo ob_get_clean(); ?>