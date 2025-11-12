<?php
// public/tools/reset_demo.php — VACÍA pedidos para empezar de cero (solo admin)
require_once __DIR__ . '/../../inc/auth.php';
require_once __DIR__ . '/../../inc/db.php';
require_login(); require_role(['admin']);
$pdo = db();
if($_SERVER['REQUEST_METHOD']==='POST'){
  try{
    $pdo->beginTransaction();
    $pdo->exec("DELETE FROM pagos");
    $pdo->exec("DELETE FROM pedido_items");
    $pdo->exec("DELETE FROM pedidos");
    $pdo->exec("UPDATE mesas SET estado='libre'");
    // (opcional) resetear autoincrementos
    $pdo->exec("ALTER TABLE pagos AUTO_INCREMENT=1");
    $pdo->exec("ALTER TABLE pedido_items AUTO_INCREMENT=1");
    $pdo->exec("ALTER TABLE pedidos AUTO_INCREMENT=1");
    $pdo->commit();
    $msg = "¡Listo! Se vaciaron pedidos, items y pagos.";
  }catch(Throwable $e){
    $pdo->rollBack();
    $msg = "Error: ".$e->getMessage();
  }
}
include __DIR__ . '/../../inc/header.php';
?>
<h2>Vaciar ventas (demo)</h2>
<p class="muted">Elimina <strong>todos</strong> los pedidos, items y pagos, y pone todas las mesas en LIBRE.</p>
<?php if(!empty($msg)) echo '<div class="card" style="margin:10px 0">'.$msg.'</div>'; ?>
<form method="post" onsubmit="return confirm('¿Seguro de borrar TODAS las ventas? Esta acción no se puede deshacer.');">
  <button class="btn" style="background:#3b1111;border-color:#ef4444;color:#fecaca">Vaciar ahora</button>
</form>
<?php include __DIR__ . '/../../inc/footer.php'; ?>
