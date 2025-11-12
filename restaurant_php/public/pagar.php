<?php
require_once __DIR__.'/../inc/auth.php';
require_once __DIR__.'/../inc/db.php';
require_login();
$pdo = db();
header('Content-Type: application/json');

$pedido_id = isset($_POST['pedido_id']) ? (int)$_POST['pedido_id'] : 0;
$metodos   = $_POST['pagos']  ?? [];
$montos    = $_POST['montos'] ?? [];

if ($pedido_id<=0){ echo json_encode(['ok'=>false,'msg'=>'ID de pedido inválido']); exit; }

// Leer total del pedido
$st = $pdo->prepare("SELECT total, mesa_id FROM pedidos WHERE id=?");
$st->execute([$pedido_id]); $row = $st->fetch(PDO::FETCH_ASSOC);
if(!$row){ echo json_encode(['ok'=>false,'msg'=>'Pedido no existe']); exit; }
$total = (float)$row['total']; $mesa_id = (int)$row['mesa_id'];

$sum = 0; $items = [];
for($i=0;$i<count($metodos);$i++){
  $m = trim($metodos[$i] ?? ''); $v = (float)($montos[$i] ?? 0);
  if ($m==='' || $v<=0) continue;
  $items[] = ['metodo'=>$m, 'monto'=>$v]; $sum += $v;
}
if (round($sum,2) != round($total,2)){
  echo json_encode(['ok'=>false,'msg'=>'La suma de pagos (' . number_format($sum,2) . ') no coincide con el total (' . number_format($total,2) . ')']); exit;
}

try{
  $pdo->beginTransaction();
  $ins = $pdo->prepare("INSERT INTO pagos (pedido_id, metodo, monto, created_at) VALUES (?,?,?,NOW())");
  foreach($items as $p){ $ins->execute([$pedido_id, $p['metodo'], $p['monto']]); }
  $pdo->prepare("UPDATE pedidos SET estado='pagado' WHERE id=?")->execute([$pedido_id]);
  if($mesa_id){ $pdo->prepare("UPDATE mesas SET estado='libre' WHERE id=?")->execute([$mesa_id]); }
  $pdo->commit();
  echo json_encode(['ok'=>true]);
}catch(Throwable $e){
  if($pdo->inTransaction()) $pdo->rollBack();
  echo json_encode(['ok'=>false,'msg'=>'Error al registrar pago: '.$e->getMessage()]);
}
