<?php
require_once __DIR__ . '/../../inc/auth.php';
require_once __DIR__ . '/../../inc/db.php';
require_login(); require_role(['admin','cocina']);
header('Content-Type: application/json; charset=utf-8');

$pdo = db();
$action = $_POST['a'] ?? '';
$id     = (int)($_POST['id'] ?? 0);

try {
  if($action === 'listo' && $id){
    $stmt = $pdo->prepare("UPDATE pedidos SET estado='listo' WHERE id=?");
    $stmt->execute([$id]);
    echo json_encode(['ok'=>true]);
  } else {
    echo json_encode(['ok'=>false,'msg'=>'Parámetros inválidos']);
  }
} catch(Throwable $e){
  echo json_encode(['ok'=>false,'msg'=>$e->getMessage()]);
}
