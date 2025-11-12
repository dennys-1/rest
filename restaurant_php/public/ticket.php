<?php
require_once __DIR__ . '/../inc/auth.php';
require_once __DIR__ . '/../inc/db.php';
require_login();
$pdo = db();
$pedido_id = (int) get('pedido_id', 0);
$create = (int) get('create', 1);
$back = get('back','mesas');
$print = (int) get('print', 1);
$st = $pdo->prepare("SELECT p.*, s.nombre sala, m.numero mesa_num FROM pedidos p LEFT JOIN salas s ON s.id=p.sala_id LEFT JOIN mesas m ON m.id=p.mesa_id WHERE p.id=?");
$st->execute([$pedido_id]); $pedido = $st->fetch();
if(!$pedido){ http_response_code(404); echo "Pedido no encontrado"; exit; }
// asegurar tickets
try { $pdo->query("SELECT numero FROM tickets LIMIT 1"); }
catch(Exception $e){
  try { $pdo->exec("CREATE TABLE IF NOT EXISTS tickets (id INT AUTO_INCREMENT PRIMARY KEY, pedido_id INT NOT NULL, numero INT NOT NULL, created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, UNIQUE KEY uniq_numero (numero), KEY idx_pedido (pedido_id)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"); } catch(Exception $e2){}
}
$numero = 0;
if($create){
  $pdo->beginTransaction();
  try{
    $stn = $pdo->prepare("SELECT numero FROM tickets WHERE pedido_id=?"); $stn->execute([$pedido_id]); $row=$stn->fetch();
    if($row){ $numero = (int)$row['numero']; }
    else { $max = (int)($pdo->query("SELECT COALESCE(MAX(numero),0) n FROM tickets")->fetch()['n'] ?? 0); $numero = $max+1; $ins=$pdo->prepare("INSERT INTO tickets (pedido_id, numero) VALUES (?,?)"); $ins->execute([$pedido_id,$numero]); }
    $pdo->commit();
  }catch(Exception $e){ $pdo->rollBack(); }
} else {
  $stn = $pdo->prepare("SELECT numero FROM tickets WHERE pedido_id=?"); $stn->execute([$pedido_id]); $numero=(int)($stn->fetch()['numero'] ?? 0);
}
$its = $pdo->prepare("SELECT * FROM pedido_items WHERE pedido_id=?"); $its->execute([$pedido_id]); $items = $its->fetchAll();
$pagos = []; $hasPagos=true; try{ $pst=$pdo->prepare("SELECT metodo,monto FROM pagos WHERE pedido_id=?"); $pst->execute([$pedido_id]); $pagos=$pst->fetchAll(); }catch(Exception $e){ $hasPagos=false; }
$hoy = new DateTime('now', new DateTimeZone('America/Lima'));
?><!doctype html><html lang="es"><head><meta charset="utf-8"><title>Ticket #<?= htmlspecialchars($numero) ?></title>
<style>
@media print { @page { size:80mm auto; margin:0; } body { margin:0; } }
body{font-family:'Courier New',monospace;background:#0b0f14;color:#e6edf3;display:flex;justify-content:center;padding:12px}
.ticket{width:300px;background:#0f1520;border:1px solid #253041;border-radius:10px;padding:12px}
.ctr{text-align:center}.muted{color:#9fb0c0;font-size:12px}.hr{border-top:1px dashed #42536a;margin:8px 0}.tot{font-weight:bold;font-size:14px}
img.logo{max-width:180px;max-height:60px;object-fit:contain;margin:0 auto 6px;display:block}
table{width:100%;border-collapse:collapse;font-size:13px}td{padding:2px 0;vertical-align:top}td.qty{width:24px;text-align:right}td.price{width:70px;text-align:right;white-space:nowrap}
.foot{margin-top:8px;font-size:12px;text-align:center}.btn{background:#143;color:#c8ffdf;border:1px solid #2b6;padding:6px 10px;border-radius:8px;text-decoration:none;display:inline-block;margin-top:10px}
</style></head><body>
<div class="ticket">
  <img class="logo" src="assets/logo.png" onerror="this.style.display='none'">
  <div class="ctr"><strong>RESTAURANT</strong></div>
  <div class="ctr muted">Arequipa - Perú</div>
  <div class="ctr muted"><?= $hoy->format('d/m/Y H:i') ?></div>
  <div class="hr"></div>
  <div class="muted">Ticket Nº <b><?= htmlspecialchars($numero) ?></b></div>
  <?php if($pedido['tipo']=='mesa'): ?><div class="muted">Mesa <?= e($pedido['mesa_num'] ?: '-') ?> · <?= e($pedido['sala'] ?: '-') ?></div><?php else: ?><div class="muted">Pedido para llevar</div><?php endif; ?>
  <div class="hr"></div>
  <table><?php foreach($items as $it): ?><tr><td class="qty"><?= (int)$it['qty'] ?></td><td><?= e($it['nombre']) ?></td><td class="price"><?= money($it['precio']) ?></td></tr><?php endforeach; ?></table>
  <div class="hr"></div>
  <div class="tot">Total: <?= money($pedido['total']) ?></div>
  <?php if($hasPagos && $pagos): ?><div class="muted" style="margin-top:6px">Pagos:</div><table><?php foreach($pagos as $pg): ?><tr><td colspan="2"><?= e(ucfirst($pg['metodo'])) ?></td><td class="price"><?= money($pg['monto']) ?></td></tr><?php endforeach; ?></table><?php endif; ?>
  <div class="hr"></div>
  <div class="foot">¡Gracias por su preferencia!</div>
  <div class="foot">Atendido en mesa • cocina rápida</div>
  <div class="ctr"><a class="btn" href="<?= $back==='pedidos_lista' ? 'pedidos_lista.php' : 'mesas.php' ?>">Volver</a></div>
</div>
<?php if($print): ?><script>window.addEventListener('load',function(){try{window.print()}catch(e){} setTimeout(function(){location.href='<?= $back==='pedidos_lista' ? 'pedidos_lista.php' : 'mesas.php' ?>'},1200);});</script><?php endif; ?>
</body></html>