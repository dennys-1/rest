<?php
// public/mesas_estado.php — sólo mesas de salas habilitadas
require_once __DIR__ . '/../inc/auth.php';
require_once __DIR__ . '/../inc/db.php';
require_login();
header('Content-Type: application/json');
$pdo = db();
$sala_id = isset($_GET['sala_id']) ? (int)$_GET['sala_id'] : 0;

// Validar que la sala esté habilitada
$st = $pdo->prepare("SELECT id FROM salas WHERE id=? AND estado='habilitado'");
$st->execute([$sala_id]);
if(!$st->fetchColumn()){ echo json_encode(['ok'=>true,'data'=>[]]); exit; }

$q = $pdo->prepare("
  SELECT m.id, m.numero,
    (SELECT estado FROM pedidos WHERE mesa_id=m.id AND (estado IS NULL OR estado<>'pagado') ORDER BY id DESC LIMIT 1) AS estado,
    (SELECT total  FROM pedidos WHERE mesa_id=m.id AND (estado IS NULL OR estado<>'pagado') ORDER BY id DESC LIMIT 1) AS total
  FROM mesas m
  WHERE m.sala_id=?
  ORDER BY m.numero ASC
");
$q->execute([$sala_id]);
$rows = $q->fetchAll(PDO::FETCH_ASSOC);
$out = [];
foreach($rows as $r){
  $e = $r['estado'] ?: 'libre';
  if (!in_array($e, ['en_cocina','listo'])) $e = 'libre';
  $out[] = ['id'=>(int)$r['id'], 'numero'=>$r['numero'], 'estado'=>$e, 'total'=>(float)($r['total'] ?? 0)];
}
echo json_encode(['ok'=>true,'data'=>$out]);
?>