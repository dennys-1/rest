<?php
require_once __DIR__ . '/../inc/auth.php';
require_once __DIR__ . '/../inc/db.php';
require_login();
$pdo = db();
$id = (int)($_GET['pedido_id'] ?? 0);
$p = $pdo->prepare("SELECT p.*, s.nombre sala, m.numero mesa_num FROM pedidos p 
                    LEFT JOIN salas s ON s.id=p.sala_id
                    LEFT JOIN mesas m ON m.id=p.mesa_id WHERE p.id=?");
$p->execute([$id]); $p = $p->fetch();
if(!$p){ echo 'Pedido no encontrado'; exit; }
$its = $pdo->prepare("SELECT * FROM pedido_items WHERE pedido_id=?");
$its->execute([$id]); $items = $its->fetchAll();
?>
<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>Pre-cuenta</title>
  <style>
    body{font-family:ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, 'Liberation Mono', monospace}
    .ticket{width:80mm; max-width:100%; margin:0 auto}
    .center{text-align:center}
    .line{border-top:1px dashed #333;margin:.35rem 0}
    table{width:100%;border-collapse:collapse}
    th,td{font-size:12px;padding:.2rem 0}
    .right{text-align:right}
    .tag{display:inline-block;border:1px solid #333;padding:2px 6px;border-radius:6px;font-weight:700}
    @media print{ .no-print{display:none} }
  </style>
</head>
<body>
  <div class="ticket">
    <div class="center">
      <div class="tag">PRE-CUENTA</div>
      <h3>F A S T  F O O D  S A N D I A</h3>
      <small><?= e(date('d/m/Y H:i', strtotime($p['created_at']))) ?></small>
    </div>
    <div class="line"></div>
    <p><b><?= $p['tipo']=='mesa' ? ('Mesa '.$p['mesa_num'].' · '.e($p['sala'])) : 'Para llevar' ?></b></p>
    <?php if($p['nota']): ?><p>Espec.: <?= e($p['nota']) ?></p><?php endif; ?>
    <div class="line"></div>
    <table>
      <tbody>
        <?php foreach($items as $it): ?>
          <tr>
            <td><?= e($it['qty']) ?> x <?= e($it['nombre']) ?></td>
            <td class="right">S/ <?= number_format($it['qty']*$it['precio'],2,'.','') ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
      <tfoot>
        <tr><td><b>Total</b></td><td class="right"><b>S/ <?= number_format($p['total'],2,'.','') ?></b></td></tr>
      </tfoot>
    </table>
    <div class="line"></div>
    <p class="center no-print" style="margin-top:.5rem">
      <button onclick="window.print()">Imprimir</button>
    </p>
  </div>
</body>
</html>
