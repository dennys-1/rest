<?php
require_once __DIR__ . '/../inc/auth.php';
require_once __DIR__ . '/../inc/db.php';
require_login();

$pdo = db();
date_default_timezone_set('America/Lima');

$fecha = get('fecha', date('Y-m-d'));
$inicio = $fecha . " 00:00:00";
$fin    = $fecha . " 23:59:59";

$hasPagos = true;
try { $pdo->query("SELECT 1 FROM pagos LIMIT 1"); }
catch(Exception $e){ $hasPagos = false; }

$st = $pdo->prepare("SELECT COALESCE(SUM(total),0) t FROM pedidos WHERE estado='pagado' AND pagado_en BETWEEN ? AND ?");
$st->execute([$inicio, $fin]); $total_dia = (float)($st->fetch()['t'] ?? 0);

$metodos = ['efectivo','yape','plin','tarjeta','transferencia'];
$por_metodo = array_fill_keys($metodos, 0.0);
if ($hasPagos) {
  $st = $pdo->prepare("SELECT metodo, COALESCE(SUM(monto),0) s FROM pagos WHERE created_at BETWEEN ? AND ? GROUP BY metodo");
  try { $st->execute([$inicio, $fin]); foreach($st->fetchAll() as $r){ $m = strtolower(trim($r['metodo'])); if(isset($por_metodo[$m])) $por_metodo[$m] = (float)$r['s']; } } catch(Exception $e){}
}

$por_sala = [];
$st = $pdo->prepare("SELECT s.nombre sala, COALESCE(SUM(p.total),0) s FROM pedidos p LEFT JOIN salas s ON s.id=p.sala_id WHERE p.estado='pagado' AND p.pagado_en BETWEEN ? AND ? GROUP BY s.nombre ORDER BY s.nombre");
$st->execute([$inicio, $fin]); foreach($st->fetchAll() as $r){ $por_sala[$r['sala'] ?? '—'] = (float)$r['s']; }

$top_prod = [];
$st = $pdo->prepare("SELECT i.nombre, COALESCE(SUM(i.qty),0) q, COALESCE(SUM(i.qty*i.precio),0) s
                     FROM pedido_items i 
                     INNER JOIN pedidos p ON p.id=i.pedido_id
                     WHERE p.estado='pagado' AND p.pagado_en BETWEEN ? AND ?
                     GROUP BY i.nombre ORDER BY q DESC LIMIT 10");
$st->execute([$inicio, $fin]); $top_prod = $st->fetchAll();

$st = $pdo->prepare("SELECT p.*, s.nombre sala, m.numero mesa_num
                     FROM pedidos p
                     LEFT JOIN salas s ON s.id=p.sala_id
                     LEFT JOIN mesas m ON m.id=p.mesa_id
                     WHERE p.estado='pagado' AND p.pagado_en BETWEEN ? AND ?
                     ORDER BY p.pagado_en ASC");
$st->execute([$inicio, $fin]); $pedidos = $st->fetchAll();

function money_s($n){ return 'S/ ' . number_format((float)$n, 2, '.', ''); }

include __DIR__ . '/../inc/header.php';
?>
<style>
.report-wrap{ background:#0f1520; border:1px solid #253041; border-radius:12px; padding:14px; }
.grid{ display:grid; grid-template-columns: repeat(auto-fit,minmax(220px,1fr)); gap:12px; }
.card{ background:#111827; border:1px solid #253041; border-radius:10px; padding:10px; }
.card h3{ margin:0 0 6px 0; font-size:16px; }
.table{ width:100%; border-collapse:collapse; font-size:14px; }
.table th,.table td{ padding:6px 8px; border-bottom:1px dashed #28374a; text-align:left; }
.table th{ color:#9fb0c0; font-weight:600; }
.badge{ border:1px solid #2d3f55; border-radius:999px; padding:2px 8px; font-size:12px; color:#cfe0f3; }
.actions{ display:flex; gap:8px; align-items:center; justify-content:flex-end; margin-bottom:8px; }
.actions .btn{ padding:8px 10px; border-radius:8px; border:1px solid #2b6; background:#143; color:#c8ffdf; text-decoration:none; }
.total-big{ font-size:22px; font-weight:800; }
@media print{
  body{ background:white; color:black; }
  .report-wrap{ border:none; }
  .actions{ display:none !important; }
  header, nav, .navbar{ display:none !important; }
}
</style>

<h2>Reporte del día</h2>
<form class="row" method="get" style="gap:10px; align-items:flex-end">
  <div>
    <label>Fecha</label>
    <input type="date" name="fecha" value="<?= e($fecha) ?>">
  </div>
  <div class="align-end">
    <button class="btn">Ver</button>
  </div>
  <div class="actions" style="margin-left:auto">
    <a class="btn" href="#" onclick="window.print();return false;">Exportar PDF</a>
  </div>
</form>

<div class="report-wrap">
  <div class="grid">
    <div class="card">
      <h3>Ventas del día</h3>
      <div class="total-big"><?= money_s($total_dia) ?></div>
      <div class="muted">Arequipa • <?= date('d/m/Y', strtotime($fecha)) ?></div>
    </div>

    <div class="card">
      <h3>Por método de pago</h3>
      <table class="table">
        <?php if($hasPagos): ?>
          <?php foreach($por_metodo as $m=>$s): ?>
            <tr><td><?= e(ucfirst($m)) ?></td><td style="text-align:right"><?= money_s($s) ?></td></tr>
          <?php endforeach; ?>
        <?php else: ?>
          <tr><td colspan="2" class="muted">No hay tabla de pagos. Solo total general.</td></tr>
        <?php endif; ?>
      </table>
    </div>

    <div class="card">
      <h3>Por salón</h3>
      <table class="table">
        <?php if($por_sala): foreach($por_sala as $s=>$v): ?>
          <tr><td><?= e($s ?: '—') ?></td><td style="text-align:right"><?= money_s($v) ?></td></tr>
        <?php endforeach; else: ?>
          <tr><td colspan="2" class="muted">Sin ventas en la fecha.</td></tr>
        <?php endif; ?>
      </table>
    </div>

    <div class="card">
      <h3>Top 10 productos</h3>
      <table class="table">
        <thead><tr><th>Producto</th><th style="text-align:right">Cant.</th><th style="text-align:right">Venta</th></tr></thead>
        <tbody>
          <?php if($top_prod): foreach($top_prod as $r): ?>
            <tr>
              <td><?= e($r['nombre']) ?></td>
              <td style="text-align:right"><?= (int)$r['q'] ?></td>
              <td style="text-align:right"><?= money_s($r['s']) ?></td>
            </tr>
          <?php endforeach; else: ?>
            <tr><td colspan="3" class="muted">Sin datos en la fecha.</td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>

  <div class="card" style="margin-top:12px">
    <h3>Pedidos pagados</h3>
    <table class="table">
      <thead>
        <tr>
          <th>Hora</th>
          <th>Tipo</th>
          <th>Mesa/Sala</th>
          <th style="text-align:right">Total</th>
        </tr>
      </thead>
      <tbody>
        <?php if($pedidos): foreach($pedidos as $p): ?>
          <tr>
            <td><?= date('H:i', strtotime($p['pagado_en'])) ?></td>
            <td><?= e(ucfirst($p['tipo'])) ?></td>
            <td>
              <?php if($p['tipo']=='mesa'): ?>
                Mesa <?= e($p['mesa_num'] ?: '-') ?> · <?= e($p['sala'] ?: '-') ?>
              <?php else: ?>Para llevar<?php endif; ?>
            </td>
            <td style="text-align:right"><?= money_s($p['total']) ?></td>
          </tr>
        <?php endforeach; else: ?>
          <tr><td colspan="4" class="muted">No hay pedidos pagados en la fecha.</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php include __DIR__ . '/../inc/footer.php'; ?>
