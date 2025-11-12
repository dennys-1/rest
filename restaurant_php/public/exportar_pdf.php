<?php
// exportar_pdf.php – versión ligera (HTML imprimible -> Guardar como PDF)
require_once __DIR__ . '/../inc/auth.php';
require_once __DIR__ . '/../inc/db.php';
require_login();

$pdo = db();
date_default_timezone_set('America/Lima');

$fecha = get('fecha', date('Y-m-d'));
$inicio = $fecha . " 00:00:00";
$fin    = $fecha . " 23:59:59";

// Totales por pagos (si existe tabla pagos)
$hasPagos = true;
try { $pdo->query("SELECT 1 FROM pagos LIMIT 1"); } catch(Exception $e){ $hasPagos=false; }

// Total del día
$st = $pdo->prepare("SELECT COALESCE(SUM(total),0) t FROM pedidos WHERE estado='pagado' AND pagado_en BETWEEN ? AND ?");
$st->execute([$inicio,$fin]); $total = (float)($st->fetch()['t'] ?? 0);

// Por método
$metodos = ['efectivo','yape','plin','tarjeta','transferencia'];
$por_metodo = array_fill_keys($metodos, 0.0);
if ($hasPagos){
  $st = $pdo->prepare("SELECT metodo, COALESCE(SUM(monto),0) s FROM pagos WHERE created_at BETWEEN ? AND ? GROUP BY metodo");
  try { $st->execute([$inicio,$fin]); foreach($st->fetchAll() as $r){ $m=strtolower(trim($r['metodo'])); if(isset($por_metodo[$m])) $por_metodo[$m]=(float)$r['s']; } } catch(Exception $e){}
}

// Pedidos pagados
$st = $pdo->prepare("SELECT p.*, s.nombre sala, m.numero mesa_num FROM pedidos p LEFT JOIN salas s ON s.id=p.sala_id LEFT JOIN mesas m ON m.id=p.mesa_id WHERE p.estado='pagado' AND p.pagado_en BETWEEN ? AND ? ORDER BY p.pagado_en ASC");
$st->execute([$inicio,$fin]); $pedidos = $st->fetchAll();

function money_s($n){ return 'S/ ' . number_format((float)$n, 2, '.', ''); }
?><!doctype html>
<html lang="es">
<head>
<meta charset="utf-8">
<title>Reporte de ventas <?= htmlspecialchars($fecha) ?></title>
<style>
  @media print { @page { size: A4 portrait; margin: 10mm; } }
  body { font-family: Arial, Helvetica, sans-serif; color:#111; }
  .head { text-align:center; margin-bottom:12px }
  h2 { margin: 0 0 4px 0; }
  .muted { color:#555; font-size:12px }
  .grid { display:grid; grid-template-columns: 1fr 1fr; gap:12px; }
  .card { border:1px solid #999; border-radius:8px; padding:10px }
  table { width:100%; border-collapse:collapse; font-size:13px }
  th,td { border-bottom:1px solid #ddd; padding:6px 8px; text-align:left }
  th { background:#f3f3f3 }
  .right { text-align:right }
  .total { font-size:16px; font-weight:bold }
  .actions { text-align:right; margin:8px 0 14px }
  .btn { border:1px solid #067; padding:8px 10px; border-radius:8px; background:#0a5; color:#fff; text-decoration:none }
</style>
</head>
<body>
<div class="actions">
  <a class="btn" href="#" onclick="window.print();return false;">Imprimir / Guardar PDF</a>
</div>

<div class="head">
  <h2>Reporte de ventas</h2>
  <div class="muted">Arequipa • <?= htmlspecialchars($fecha) ?></div>
</div>

<div class="grid">
  <div class="card">
    <h3>Resumen</h3>
    <?php if($hasPagos): ?>
      <table>
        <tr><td>Efectivo</td><td class="right"><?= money_s($por_metodo['efectivo']) ?></td></tr>
        <tr><td>Yape/Plin</td><td class="right"><?= money_s($por_metodo['yape'] + $por_metodo['plin']) ?></td></tr>
        <tr><td>Tarjeta</td><td class="right"><?= money_s($por_metodo['tarjeta']) ?></td></tr>
        <tr><td>Transferencia</td><td class="right"><?= money_s($por_metodo['transferencia']) ?></td></tr>
        <tr><td class="total">Total</td><td class="right total"><?= money_s($total) ?></td></tr>
      </table>
    <?php else: ?>
      <p>No hay tabla de pagos. Total del día: <b><?= money_s($total) ?></b></p>
    <?php endif; ?>
  </div>

  <div class="card">
    <h3>Detalle</h3>
    <table>
      <thead><tr><th>Hora</th><th>Tipo</th><th>Mesa/Sala</th><th class="right">Total</th></tr></thead>
      <tbody>
        <?php if($pedidos): foreach($pedidos as $p): ?>
          <tr>
            <td><?= date('H:i', strtotime($p['pagado_en'])) ?></td>
            <td><?= htmlspecialchars($p['tipo']) ?></td>
            <td>
              <?php if($p['tipo']=='mesa'): ?>
                Mesa <?= htmlspecialchars($p['mesa_num'] ?: '-') ?> · <?= htmlspecialchars($p['sala'] ?: '-') ?>
              <?php else: ?>Para llevar<?php endif; ?>
            </td>
            <td class="right"><?= money_s($p['total']) ?></td>
          </tr>
        <?php endforeach; else: ?>
          <tr><td colspan="4">Sin pedidos pagados en la fecha.</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
</body>
</html>