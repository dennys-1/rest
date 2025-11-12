<?php
require_once __DIR__ . '/../inc/db.php';
$pdo = db();

$pedido_id = isset($_GET['pedido_id']) ? (int)$_GET['pedido_id'] : 0;
if ($pedido_id <= 0) die('ID inválido');

$q = $pdo->prepare("
  SELECT p.*, s.nombre sala, m.numero mesa
  FROM pedidos p
  LEFT JOIN salas s ON s.id=p.sala_id
  LEFT JOIN mesas m ON m.id=p.mesa_id
  WHERE p.id=?
");
$q->execute([$pedido_id]);
$ped = $q->fetch(PDO::FETCH_ASSOC);
if (!$ped) die('Pedido no encontrado');

$it = $pdo->prepare("SELECT nombre, qty, precio FROM pedido_items WHERE pedido_id=? ORDER BY id");
$it->execute([$pedido_id]);
$items = $it->fetchAll(PDO::FETCH_ASSOC);

$total = (float)($ped['total'] ?? 0);
$fecha = date('d/m/Y');
$hora  = date('H:i');
function s($v){ return number_format((float)$v, 2, '.', ''); }
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="utf-8">
<title>Ticket</title>
<link rel="stylesheet" href="ticket.css">
</head>
<body>
<div class="ticket">

  <div class="precuenta">*** PRECUENTA ***</div>

  <div class="empresa">
    <div class="nombre">YUMYUMMY FAST FOOD</div>
    <div>RUC: 20612160091</div>
    <div>Av. Selva Alegre 110 – Arequipa</div>
    <div>Tel: 986 328 179</div>
  </div>

  <div class="line"></div>

  <div class="cab">
    <div> <b>FECHA:</b> <?= $fecha ?> &nbsp;&nbsp; <b>HORA:</b> <?= $hora ?></div>
    <div><b>MESA:</b> <?= htmlspecialchars($ped['mesa'] ?: '-') ?> &nbsp;&nbsp; <b>SALA:</b> <?= htmlspecialchars($ped['sala'] ?: '-') ?></div>
  </div>

  <div class="line"></div>

  <table class="tbl">
    <thead>
      <tr><th style="width:25px">C</th><th>DESCRIPCIÓN</th><th class="imp">IMP.</th></tr>
    </thead>
    <tbody>
      <?php foreach($items as $it): ?>
        <tr>
          <td><?= (int)$it['qty'] ?></td>
          <td><?= htmlspecialchars($it['nombre']) ?></td>
          <td class="imp">S/ <?= s($it['precio'] * $it['qty']) ?></td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>

  <div class="line"></div>

  <div class="totales">
    <div><span>NETO</span><span>S/ <?= s($total) ?></span></div>
    <div><span>DESC.</span><span>S/ 0.00</span></div>
    <div class="total"><span>TOTAL</span><span>S/ <?= s($total) ?></span></div>
  </div>

  <div class="line"></div>

  <div class="pie">
    <br>
    GRACIAS POR SU PREFERENCIA
   <br>
    
  </div>
</div>

<script>
  // Permitir impresión directa sin RawBT si el driver soporta ESC/POS
  window.onload = () => { window.print(); };
</script>
</body>
</html>
