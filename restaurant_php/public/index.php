<?php
require_once __DIR__ . '/../inc/auth.php';
require_once __DIR__ . '/../inc/db.php';
require_login();
include __DIR__ . '/../inc/header.php';
$u = current_user();
?>
<h2>Panel</h2>
<p class="muted">Bienvenido, <b><?= e($u['username']) ?></b>. Rol: <b><?= e($u['role']) ?></b></p>
<div class="cards">
  <?php if(in_array($u['role'], ['admin','mozo'])): ?>
  <div class="card"><h3>Pedidos</h3><p>Crear y ver pedidos.</p><a class="btn" href="pedidos.php">Ir</a></div>
  <div class="card"><h3>Mesas</h3><p>Estados de mesas por sala.</p><a class="btn" href="mesas.php">Ir</a></div>
  <?php endif; ?>
  <?php if(in_array($u['role'], ['admin','cocina'])): ?>
  <div class="card"><h3>Cocina</h3><p>Cola por orden de llegada.</p><a class="btn" href="cocina.php">Ir</a></div>
  <?php endif; ?>
  <?php if(in_array($u['role'], ['admin','caja'])): ?>
  <div class="card"><h3>Caja</h3><p>Cobro y pagos mixtos.</p><a class="btn" href="caja.php">Ir</a></div>
  <div class="card"><h3>Reportes</h3><p>Resumen diario y CSV.</p><a class="btn" href="reportes.php">Ir</a></div>
  <?php endif; ?>
  <?php if(in_array($u['role'], ['admin'])): ?>
  <div class="card"><h3>Salas</h3><p>Crear salas y mesas.</p><a class="btn" href="salas.php">Ir</a></div>
  <?php endif; ?>
</div>
<?php include __DIR__ . '/../inc/footer.php'; ?>
