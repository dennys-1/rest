<?php
// public/reportes_pdf.php — versión imprimible (Guardar como PDF)
if (!function_exists('e')) { require_once __DIR__ . '/../inc/helpers.php'; }
require_once __DIR__ . '/../inc/auth.php';
require_once __DIR__ . '/../inc/db.php';
require_login();

$pdo   = db();
$hoy   = isset($_GET['fecha']) ? $_GET['fecha'] : date('Y-m-d');
$sala  = isset($_GET['sala_id']) ? (int)$_GET['sala_id'] : 0;

$params = [$hoy];
$where  = "DATE(p.created_at)=? AND p.estado='pagado'";
if ($sala) { $where .= " AND p.sala_id=?"; $params[] = $sala; }

$salas = $pdo->query("SELECT id, nombre FROM salas ORDER BY nombre")->fetchAll(PDO::FETCH_ASSOC);

$resumen = ['Efectivo'=>0,'Yape/Plin'=>0,'Tarjeta'=>0,'Transferencia'=>0,'Otros'=>0];
$st = $pdo->prepare("
  SELECT pg.metodo, SUM(pg.monto) total
  FROM pagos pg
  JOIN pedidos p ON p.id=pg.pedido_id
  WHERE $where
  GROUP BY pg.metodo
");
$st->execute($params);
foreach($st as $r){
  $m = strtolower($r['metodo']); $val = (float)$r['total'];
  if (strpos($m,'efect')!==false) $resumen['Efectivo'] += $val;
  elseif (strpos($m,'yape')!==false || strpos($m,'plin')!==false) $resumen['Yape/Plin'] += $val;
  elseif (strpos($m,'tarj')!==false) $resumen['Tarjeta'] += $val;
  elseif (strpos($m,'trans')!==false) $resumen['Transferencia'] += $val;
  else $resumen['Otros'] += $val;
}
$total_dia = array_sum($resumen);

$st = $pdo->prepare("
  SELECT p.id, p.tipo, p.total, p.created_at,
         s.nombre sala, m.numero mesa
  FROM pedidos p
  LEFT JOIN salas s ON s.id=p.sala_id
  LEFT JOIN mesas m ON m.id=p.mesa_id
  WHERE $where
  ORDER BY p.created_at ASC
");
$st->execute($params);
$ventas = $st->fetchAll(PDO::FETCH_ASSOC);
?>
<!doctype html>
<html>
<head>
  <meta charset="utf-8">
  <title>Reporte <?= e($hoy) ?></title>
  <style>
    @media print {
      @page { size: A4; margin: 10mm; }
      .noprint { display:none }
    }
    body{ font-family: system-ui, -apple-system, Segoe UI, Roboto, sans-serif; color:#111; }
    h1{ font-size:20px; margin:0 0 4px }
    .muted{ color:#666 }
    .resume{ display:grid; grid-template-columns:repeat(3,1fr); gap:8px; margin:8px 0 12px }
    table{ width:100%; border-collapse:collapse; }
    th,td{ border-bottom:1px solid #ddd; padding:6px 4px; font-size:12px }
    th{ text-align:left; background:#f4f4f4 }
    td.num{ text-align:right }
  </style>
</head>
<body>
  <div class="noprint" style="text-align:right;margin-bottom:8px">
    <button onclick="window.print()">Imprimir / Guardar PDF</button>
  </div>
  <h1>FAST FOOD — Reporte de ventas</h1>
  <div class="muted">Arequipa • Tel: 986328179</div>
  <div class="muted">Fecha: <?= e($hoy) ?><?= $sala ? ' • '.e($salas[array_search($sala, array_column($salas,'id'))]['nombre'] ?? '') : ' • Todas las salas' ?></div>

  <div class="resume">
    <div>Efectivo: <strong>S/ <?= number_format($resumen['Efectivo'],2) ?></strong></div>
    <div>Yape/Plin: <strong>S/ <?= number_format($resumen['Yape/Plin'],2) ?></strong></div>
    <div>Tarjeta: <strong>S/ <?= number_format($resumen['Tarjeta'],2) ?></strong></div>
    <div>Transferencia: <strong>S/ <?= number_format($resumen['Transferencia'],2) ?></strong></div>
    <div>Otros: <strong>S/ <?= number_format($resumen['Otros'],2) ?></strong></div>
    <div>Total del día: <strong>S/ <?= number_format($total_dia,2) ?></strong></div>
  </div>

  <table>
    <thead>
      <tr>
        <th>Hora</th>
        <th>Tipo</th>
        <th>Sala</th>
        <th>Mesa</th>
        <th class="num">Total</th>
      </tr>
    </thead>
    <tbody>
      <?php foreach($ventas as $v): ?>
        <tr>
          <td><?= date('H:i', strtotime($v['created_at'])) ?></td>
          <td><?= e($v['tipo']) ?></td>
          <td><?= e($v['sala']) ?></td>
          <td><?= e($v['mesa']) ?></td>
          <td class="num">S/ <?= number_format($v['total'],2) ?></td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>

  <p class="muted" style="margin-top:12px">Documento interno — Guardar como PDF desde el diálogo de impresión.</p>
</body>
</html>
