<?php
require_once __DIR__ . '/../inc/auth.php';
require_once __DIR__ . '/../inc/db.php';
require_login(); require_role(['admin','caja']);

$pdo = db();
$msg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $pedido_id = (int) post('pedido_id');
  $ef = (float) post('efectivo', 0);
  $ya = (float) post('yape', 0);
  $ta = (float) post('tarjeta', 0);
  $tr = (float) post('transfer', 0);
  $sum = $ef + $ya + $ta + $tr;

  $p = $pdo->prepare("SELECT * FROM pedidos WHERE id=?"); $p->execute([$pedido_id]); $p = $p->fetch();
  if (!$p) { $msg='Pedido no encontrado.'; }
  else if (abs($sum - (float)$p['total']) > 0.009) { $msg='La suma de pagos no coincide con el total.'; }
  else {
    $pdo->beginTransaction();
    try {
      $pdo->prepare("UPDATE pedidos SET estado='pagado' WHERE id=?")->execute([$pedido_id]);
      if ($p['mesa_id']) {
        $pdo->prepare("UPDATE mesas SET estado='libre' WHERE id=?")->execute([$p['mesa_id']]);
      }
      $pdo->prepare("INSERT INTO ventas (pedido_id, total) VALUES (?, ?)")->execute([$pedido_id, $p['total']]);
      $ins = $pdo->prepare("INSERT INTO pagos (pedido_id, metodo, monto) VALUES (?, ?, ?)");
      if ($ef>0) $ins->execute([$pedido_id, 'efectivo', $ef]);
      if ($ya>0) $ins->execute([$pedido_id, 'yape_plin', $ya]);
      if ($ta>0) $ins->execute([$pedido_id, 'tarjeta', $ta]);
      if ($tr>0) $ins->execute([$pedido_id, 'transferencia', $tr]);
      $pdo->commit(); $msg='Pago registrado.';
    } catch(Exception $e){ $pdo->rollBack(); $msg = 'Error: ' . $e->getMessage(); }
  }
}

$pend = $pdo->query("SELECT p.*, s.nombre sala, m.numero mesa_num
                     FROM pedidos p 
                     LEFT JOIN salas s ON s.id=p.sala_id
                     LEFT JOIN mesas m ON m.id=p.mesa_id
                     WHERE p.estado='en_caja' ORDER BY p.created_at ASC")->fetchAll();

include __DIR__ . '/../inc/header.php';
?>
<h2>Caja</h2>
<?php if($msg): ?><p class="muted"><?= e($msg) ?></p><?php endif; ?>
<?php if($msg==='Pago registrado.' && isset($_POST['pedido_id'])): ?>
<p><a class="btn" href="ticket.php?pedido_id=<?= (int)$_POST['pedido_id'] ?>" target="_blank">Ver/Imprimir Ticket</a></p>
<?php endif; ?>
<div class="cards">
  <?php foreach($pend as $x): ?>
  <div class="card">
    <div class="title"><?= $x['tipo']=='mesa' ? 'Mesa '.e($x['mesa_num']) : 'Llevar' ?> · <?= e($x['sala'] ?: '-') ?></div>
    <div class="muted"><?= date('H:i', strtotime($x['created_at'])) ?></div>
    <p><b>Total: <?= money($x['total']) ?></b></p>
    <form method="post" class="form">
      <input type="hidden" name="pedido_id" value="<?= e($x['id']) ?>">
      <div class="row">
        <div><label>Efectivo</label><input type="number" name="efectivo" step="0.01" min="0" value="0"></div>
        <div><label>Yape/Plin</label><input type="number" name="yape" step="0.01" min="0" value="0"></div>
        <div><label>Tarjeta</label><input type="number" name="tarjeta" step="0.01" min="0" value="0"></div>
        <div><label>Transferencia</label><input type="number" name="transfer" step="0.01" min="0" value="0"></div>
      </div>
      <div class="row">
        <button class="btn primary">Confirmar pago</button>
      </div>
    </form>
  </div>
  <?php endforeach; ?>
</div>
<?php include __DIR__ . '/../inc/footer.php'; ?>
