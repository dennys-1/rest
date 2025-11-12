<?php
// public/cocina_estado.php — cambia estado a listo/en_cocina
require_once __DIR__ . '/../inc/auth.php';
require_once __DIR__ . '/../inc/db.php';
require_login(); require_role(['admin','cocina','mozo']);
header('Content-Type: application/json');
$pdo = db();

$id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
$accion = $_POST['accion'] ?? '';
if(!$id || !in_array($accion,['listo','en_cocina'])){
  echo json_encode(['ok'=>false,'msg'=>'Parámetros inválidos']); exit;
}
$estado = $accion==='listo' ? 'listo' : 'en_cocina';
try{
  $st = $pdo->prepare("UPDATE pedidos SET estado=? WHERE id=?");
  $st->execute([$estado,$id]);
  echo json_encode(['ok'=>true]);
}catch(Throwable $e){
  echo json_encode(['ok'=>false,'msg'=>$e->getMessage()]);
}
