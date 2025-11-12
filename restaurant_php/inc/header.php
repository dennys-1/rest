<?php
require_once __DIR__ . '/../config.php';
$user = $_SESSION['user'] ?? null;
?>
<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title><?= e(APP_NAME) ?></title>
  <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<header class="topbar">
  <div class="brand"><span class="dot"></span><?= e(APP_NAME) ?></div>
  <?php if($user): ?>
  <nav class="menu">
    <?php if(in_array($user['role'], ['admin'])): ?>
      <a href="salas_admin.php" class="tablink">Salas</a>
      <a href="mesas.php" class="tablink">Mesas</a>
      <a href="productos.php" class="tablink">Productos</a>
      <a href="categorias.php" class="tablink">Categorías</a>
      <a href="pedidos.php" class="tablink">Pedidos</a>
      <a href="cocina.php" class="tablink">Cocina</a>
     
      <a href="reportes.php" class="tablink">Reportes</a>
      <a href="users.php" class="tablink">Usuarios</a>
    <?php endif; ?>
    <?php if(in_array($user['role'], ['mozo'])): ?>
      <a href="pedidos_lista.php" class="tablink">Pedidos</a>
      <a href="mesas.php" class="tablink">Mesas</a>
    <?php endif; ?>
    <?php if(in_array($user['role'], ['cocina'])): ?>
      <a href="cocina.php" class="tablink">Cocina</a>
    <?php endif; ?>
    <?php if(in_array($user['role'], ['caja'])): ?>
      <a href="caja.php" class="tablink">Caja</a>
      <a href="reportes.php" class="tablink">Reportes</a>
    <?php endif; ?>
  </nav>
  <div class="user">
    <span><?= e($user['username']) ?> (<?= e($user['role']) ?>)</span>
    <a href="logout.php" class="btn danger small">Salir</a>
  </div>
  <?php endif; ?>
</header>
<main class="container">
