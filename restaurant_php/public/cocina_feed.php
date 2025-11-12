<?php
// public/cocina_feed.php — devuelve pedidos activos con items para cocina
require_once __DIR__ . '/../inc/auth.php';
require_once __DIR__ . '/../inc/db.php';
require_login(); require_role(['admin','cocina','mozo']);
header('Content-Type: application/json');

$pdo = db();
$out = [];
$ped = $pdo->query("SELECT p.*, s.nombre sala, m.numero mesa_num
  FROM pedidos p
  LEFT JOIN salas s ON s.id=p.sala_id
  LEFT JOIN mesas m ON m.id=p.mesa_id
  WHERE p.estado IN ('pendiente','en_cocina','listo')
  ORDER BY p.created_at ASC")->fetchAll(PDO::FETCH_ASSOC);

$sti = $pdo->prepare("SELECT nombre, qty FROM pedido_items WHERE pedido_id=? ORDER BY id ASC");
foreach($ped as $p){
  $sti->execute([$p['id']]);
  $items = $sti->fetchAll(PDO::FETCH_ASSOC);
  $out[] = [
    'id'=>(int)$p['id'],
    'tipo'=>$p['tipo'],
    'sala'=>$p['sala'],
    'mesa_num'=>$p['mesa_num'],
    'estado'=>$p['estado'],
    'nota'=>$p['nota'],
    'hora'=>date('H:i', strtotime($p['created_at'])),
    'items'=>$items,
  ];
}
echo json_encode(['ok'=>true,'data'=>$out]);
