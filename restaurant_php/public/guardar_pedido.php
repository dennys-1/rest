<?php
ini_set('display_errors',1); error_reporting(E_ALL);
require_once __DIR__ . '/../inc/auth.php';
require_once __DIR__ . '/../inc/db.php';
require_login();
$pdo = db();

$ajax   = isset($_GET['ajax']);
$tipo   = $_POST['tipo'] ?? 'mesa';
$pedido_id = isset($_POST['pedido_id']) ? (int)$_POST['pedido_id'] : 0;
$sala_id   = isset($_POST['sala_id']) ? (int)$_POST['sala_id'] : null;
$mesa_id   = isset($_POST['mesa_id']) ? (int)$_POST['mesa_id'] : null;
$accion    = $_POST['accion'] ?? 'guardar';

$names  = $_POST['items']['nombre'] ?? [];
$qtys   = $_POST['items']['qty']    ?? [];
$prices = $_POST['items']['precio'] ?? [];
$notes  = $_POST['items']['nota']   ?? [];

try{
  $pdo->beginTransaction();

  if ($pedido_id<=0){
    $stmt = $pdo->prepare("INSERT INTO pedidos(tipo, sala_id, mesa_id, estado, created_at) VALUES (?,?,?,?,NOW())");
    $estado = ($accion==='enviar') ? 'en_cocina' : 'pendiente';
    $stmt->execute([$tipo, $sala_id, $mesa_id, $estado]);
    $pedido_id = (int)$pdo->lastInsertId();
  }else{
    if($accion==='enviar'){
      $pdo->prepare("UPDATE pedidos SET estado='en_cocina' WHERE id=?")->execute([$pedido_id]);
    }
    $pdo->prepare("DELETE FROM pedido_items WHERE pedido_id=?")->execute([$pedido_id]);
  }

  $ins = $pdo->prepare("INSERT INTO pedido_items(pedido_id, nombre, qty, precio, nota) VALUES (?,?,?,?,?)");
  $total = 0;
  for($i=0;$i<count($names);$i++){
    $n = trim($names[$i] ?? ''); if($n==='') continue;
    $q = (float)($qtys[$i] ?? 0); if($q<=0) continue;
    $p = (float)($prices[$i] ?? 0);
    $no= trim($notes[$i] ?? '');
    $ins->execute([$pedido_id, $n, $q, $p, $no]);
    $total += $q*$p;
  }
  $pdo->prepare("UPDATE pedidos SET total=? WHERE id=?")->execute([$total, $pedido_id]);

  $pdo->commit();
  $ret = ['ok'=>true,'pedido_id'=>$pedido_id];
}catch(Throwable $e){
  $pdo->rollBack();
  $ret = ['ok'=>false,'error'=>$e->getMessage()];
}

if ($ajax){ header('Content-Type: application/json'); echo json_encode($ret); }
else { if($ret['ok']) header('Location: pedidos.php?tipo='.$tipo.'&sala_id='.$sala_id.'&mesa_id='.$mesa_id.'&pedido_id='.$pedido_id); else echo 'Error: '.htmlspecialchars($ret['error']); }
