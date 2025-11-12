<?php
require_once __DIR__ . '/../inc/auth.php';
require_once __DIR__ . '/../inc/db.php';
require_login();
$pdo=db();
$pedido_id=(int)($_GET['pedido_id']??0);
$p=$pdo->prepare("SELECT p.*, s.nombre sala, m.numero mesa FROM pedidos p LEFT JOIN salas s ON s.id=p.sala_id LEFT JOIN mesas m ON m.id=p.mesa_id WHERE p.id=?");
$p->execute([$pedido_id]); $pedido=$p->fetch(PDO::FETCH_ASSOC);
$it=$pdo->prepare("SELECT * FROM pedido_items WHERE pedido_id=?");
$it->execute([$pedido_id]); $items=$it->fetchAll(PDO::FETCH_ASSOC);
?><!doctype html><html><head><meta charset="utf-8"><title>Ticket</title>
<style>
body{font-family:monospace;font-size:12px} .muted{opacity:.8}
@media print{@page{size:auto;margin:6mm}}
</style></head><body onload="window.print()">
<div style="text-align:center">
  <div><strong>FAST FOOD</strong></div>
  <div class="muted">Arequipa · Tel: 986328179</div>
  <div class="muted"><?= date('Y-m-d H:i') ?></div>
  <hr>
</div>
<div>
  <div><?= $pedido['tipo']==='mesa' ? 'Mesa '.$pedido['mesa'].' · '.$pedido['sala'] : 'PARA LLEVAR' ?></div>
  <hr>
  <?php foreach($items as $it): ?>
    <div><?= e($it['qty']) ?> x <?= e($it['nombre']) ?> — S/ <?= number_format($it['precio'],2) ?></div>
    <?php if(!empty($it['nota'])): ?><div class="muted">   * <?= e($it['nota']) ?></div><?php endif; ?>
  <?php endforeach; ?>
  <hr>
  <div style="text-align:right"><strong>Total: S/ <?= number_format($pedido['total'],2) ?></strong></div>
  <div class="muted" style="margin-top:8px;text-align:center">Documento no tributario</div>
</div>
</body></html>
