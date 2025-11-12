<?php
require_once __DIR__ . '/../../inc/auth.php';
require_once __DIR__ . '/../../inc/db.php';
require_login(); require_role(['admin','cocina']);
$pdo = db();
header('Content-Type: application/json; charset=utf-8');

$ped = $pdo->query("SELECT COUNT(*) c FROM pedidos WHERE estado IN ('en_cocina','listo')")->fetch();
$pedidos_total = (int)($ped['c'] ?? 0);

$row = $pdo->query("""SELECT COUNT(*) c, MAX(pi.id) mid
                    FROM pedido_items pi
                    JOIN pedidos p ON p.id = pi.pedido_id
                    WHERE p.estado IN ('en_cocina','listo')""")->fetch();
$items_total = (int)($row['c'] ?? 0);
$max_item_id = (int)($row['mid'] ?? 0);

echo json_encode([
  'ok' => true,
  'pedidos_total' => $pedidos_total,
  'items_total' => $items_total,
  'max_item_id' => $max_item_id,
  'ts' => time()
]);
