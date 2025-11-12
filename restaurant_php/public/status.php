<?php
require_once __DIR__ . '/../inc/auth.php';
require_once __DIR__ . '/../inc/db.php';
require_login();
$a = get('a'); $id = (int) get('id');
if (!$id) redirect('pedidos.php');
$pdo = db();
if ($a === 'listo') {
  $pdo->prepare("UPDATE pedidos SET estado='listo' WHERE id=?")->execute([$id]);
} elseif ($a === 'caja') {
  $pdo->prepare("UPDATE pedidos SET estado='en_caja' WHERE id=?")->execute([$id]);
  // si es mesa, marcar 'en_caja'
  $row = $pdo->prepare("SELECT mesa_id FROM pedidos WHERE id=?"); $row->execute([$id]); $row = $row->fetch();
  if (!empty($row['mesa_id'])) {
    $pdo->prepare("UPDATE mesas SET estado='en_caja' WHERE id=?")->execute([$row['mesa_id']]);
  }
}
redirect('pedidos.php');
