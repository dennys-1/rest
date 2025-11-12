<?php
require_once __DIR__ . '/../../inc/auth.php';
require_once __DIR__ . '/../../inc/db.php';
require_login(); require_role(['admin','cocina']);
$pdo = db();
header('Content-Type: application/json; charset=utf-8');

try{
  // Aceptamos distintas variantes por si tu ENUM usa otros nombres
  $estados = ["en_cocina","listo","preparando","proceso","ready"];
  $in = implode(",", array_fill(0, count($estados), "?"));

  $st = $pdo->prepare("
    SELECT p.id, p.tipo, p.estado, p.nota, p.created_at,
           s.nombre AS sala, m.numero AS mesa_num
    FROM pedidos p
    LEFT JOIN salas s ON s.id=p.sala_id
    LEFT JOIN mesas m ON m.id=p.mesa_id
    WHERE p.estado IN ($in)
    ORDER BY p.created_at ASC, p.id ASC
  ");
  $st->execute($estados);
  $rows = $st->fetchAll(PDO::FETCH_ASSOC);

  $orders = [];
  $total_items = 0;
  $max_item_id = 0;

  $it = $pdo->prepare("SELECT id, qty, nombre FROM pedido_items WHERE pedido_id=? ORDER BY id ASC");
  foreach($rows as $r){
    $it->execute([$r['id']]);
    $items = $it->fetchAll(PDO::FETCH_ASSOC);
    $total_items += count($items);
    foreach($items as $x){ if((int)$x['id']>$max_item_id) $max_item_id=(int)$x['id']; }
    $orders[] = [
      'id'=>(int)$r['id'],
      'tipo'=>$r['tipo'],
      'estado'=>$r['estado'],
      'nota'=>$r['nota'],
      'sala'=>$r['sala'],
      'mesa_num'=>$r['mesa_num'],
      'hora'=>date('H:i', strtotime($r['created_at'])),
      'items'=>array_map(function($x){ return ['qty'=>(int)$x['qty'], 'nombre'=>$x['nombre']]; }, $items),
    ];
  }

  $sig = sha1(json_encode([count($orders), $total_items, $max_item_id, array_column($orders,'id')]));
  echo json_encode(['ok'=>true,'orders'=>$orders,'items_total'=>$total_items,'max_item_id'=>$max_item_id,'sig'=>$sig]);
}catch(Throwable $e){
  echo json_encode(['ok'=>false,'error'=>$e->getMessage()]);
}
