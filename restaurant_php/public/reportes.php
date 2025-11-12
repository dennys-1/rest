<?php
// public/reportes.php — Reporte de ventas por día y por sala (con Exportar PDF)
if (!function_exists('e')) { require_once __DIR__ . '/../inc/helpers.php'; }
require_once __DIR__ . '/../inc/auth.php';
require_once __DIR__ . '/../inc/db.php';
require_login();

$pdo   = db();
$hoy   = isset($_GET['fecha']) ? $_GET['fecha'] : date('Y-m-d');
$sala  = isset($_GET['sala_id']) ? (int)$_GET['sala_id'] : 0;

// Salas para filtro (agregamos "Todas")
$salas = $pdo->query("SELECT id, nombre FROM salas ORDER BY nombre")->fetchAll(PDO::FETCH_ASSOC);

// Resumen por método
$params = [$hoy];
$where  = "DATE(p.created_at)=? AND p.estado='pagado'";
if ($sala) { $where .= " AND p.sala_id=?"; $params[] = $sala; }

$resumen = [
  'Efectivo'=>0,'Yape/Plin'=>0,'Tarjeta'=>0,'Transferencia'=>0,'Otros'=>0
];

$st = $pdo->prepare("
  SELECT pg.metodo, SUM(pg.monto) total
  FROM pagos pg
  JOIN pedidos p ON p.id=pg.pedido_id
  WHERE $where
  GROUP BY pg.metodo
");
$st->execute($params);
foreach($st as $r){
  $m = strtolower($r['metodo']);
  $val = (float)$r['total'];
  if (strpos($m,'efect')!==false) $resumen['Efectivo'] += $val;
  elseif (strpos($m,'yape')!==false || strpos($m,'plin')!==false) $resumen['Yape/Plin'] += $val;
  elseif (strpos($m,'tarj')!==false) $resumen['Tarjeta'] += $val;
  elseif (strpos($m,'trans')!==false) $resumen['Transferencia'] += $val;
  else $resumen['Otros'] += $val;
}
$total_dia = array_sum($resumen);

// Detalle por pedido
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

include __DIR__ . '/../inc/header.php';
?>
<h2>Reporte de ventas</h2>

<form method="get" class="row" style="gap:8px; align-items:center; flex-wrap:wrap; margin-bottom:10px">
  <label>Fecha</label>
  <input type="date" name="fecha" value="<?= e($hoy) ?>">
  <label>Sala</label>
  <select name="sala_id">
    <option value="0">Todas</option>
    <?php foreach($salas as $s): ?>
      <option value="<?= (int)$s['id'] ?>" <?= $sala==$s['id']?'selected':'' ?>><?= e($s['nombre']) ?></option>
    <?php endforeach; ?>
  </select>
  <button class="btn">Ver</button>
  <a class="btn primary" target="_blank" href="reportes_pdf.php?fecha=<?= e($hoy) ?>&sala_id=<?= (int)$sala ?>">Exportar PDF</a>
</form>

<div class="card" style="margin-bottom:10px">
  <div class="title">Resumen <?= e($hoy) ?><?= $sala ? ' • '.e($salas[array_search($sala, array_column($salas,'id'))]['nombre'] ?? '') : '' ?></div>
  <div class="row" style="gap:16px; flex-wrap:wrap">
    <div>Efectivo: <strong>S/ <?= number_format($resumen['Efectivo'],2) ?></strong></div>
    <div>Yape/Plin: <strong>S/ <?= number_format($resumen['Yape/Plin'],2) ?></strong></div>
    <div>Tarjeta: <strong>S/ <?= number_format($resumen['Tarjeta'],2) ?></strong></div>
    <div>Transferencia: <strong>S/ <?= number_format($resumen['Transferencia'],2) ?></strong></div>
    <div>Otros: <strong>S/ <?= number_format($resumen['Otros'],2) ?></strong></div>
    <div>Total: <strong>S/ <?= number_format($total_dia,2) ?></strong></div>
  </div>
</div>

<div class="card">
  <div class="title">Detalle</div>
  <table style="width:100%">
    <thead>
      <tr>
        <th style="text-align:left">Hora</th>
        <th style="text-align:left">Tipo</th>
        <th style="text-align:left">Sala</th>
        <th style="text-align:left">Mesa</th>
        <th style="text-align:right">Total</th>
        <th>Ticket</th>
      </tr>
    </thead>
    <tbody>
      <?php foreach($ventas as $v): ?>
        <tr>
          <td><?= date('H:i', strtotime($v['created_at'])) ?></td>
          <td><?= e($v['tipo']) ?></td>
          <td><?= e($v['sala']) ?></td>
          <td><?= e($v['mesa']) ?></td>
          <td style="text-align:right">S/ <?= number_format($v['total'],2) ?></td>
          <td><a class="btn" target="_blank" href="imprimir_ticket.php?pedido_id=<?= (int)$v['id'] ?>">Ticket</a></td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>

<?php include __DIR__ . '/../inc/footer.php'; ?>
