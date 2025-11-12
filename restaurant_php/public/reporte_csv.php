<?php
require_once __DIR__ . '/../inc/auth.php';
require_once __DIR__ . '/../inc/db.php';
require_login(); require_role(['admin','caja']);
$pdo = db();
$fecha = $_GET['fecha'] ?? date('Y-m-d');
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="reporte_'.$fecha.'.csv"');
$out = fopen('php://output', 'w');
fputcsv($out, ['Hora','Tipo','Sala','Mesa','Total','Detalle','Pagos']);
$ventas = $pdo->prepare("SELECT v.*, p.tipo, p.sala_id, p.mesa_id, p.nota, s.nombre sala, m.numero mesa_num 
                         FROM ventas v 
                         JOIN pedidos p ON p.id=v.pedido_id
                         LEFT JOIN salas s ON s.id=p.sala_id
                         LEFT JOIN mesas m ON m.id=p.mesa_id
                         WHERE DATE(v.created_at)=? ORDER BY v.created_at ASC");
$ventas->execute([$fecha]);
foreach($ventas as $v){
  $pags = $pdo->prepare("SELECT * FROM pagos WHERE pedido_id=?");
  $pags->execute([$v['pedido_id']]);
  $pagsTxt = [];
  foreach($pags->fetchAll() as $pg){ $pagsTxt[] = $pg['metodo'].':'.$pg['monto']; }
  fputcsv($out, [
    date('H:i', strtotime($v['created_at'])),
    $v['tipo'],
    $v['sala'] ?: '-',
    $v['tipo']=='mesa' ? ('Mesa '.$v['mesa_num']) : 'Llevar',
    number_format((float)$v['total'], 2, '.', ''),
    str_replace(["
",""], ' ', $v['nota'] ?: ''),
    implode('|',$pagsTxt)
  ]);
}
fclose($out);
