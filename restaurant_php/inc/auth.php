<?php
session_start();
require_once __DIR__ . '/helpers.php';

// Mapa de permisos por rol
function role_permissions() {
  return [
    'admin'  => ['*'],
    'mozo'   => ['pedidos.create','pedidos.view','mesas.view'],
    'cocina' => ['cocina.view','pedidos.update'],
    'caja'   => ['caja.view','caja.cobrar','ventas.report'],
  ];
}

function can($perm){
  $u = current_user();
  if(!$u) return false;
  $perms = role_permissions()[$u['role']] ?? [];
  if(in_array('*',$perms)) return true;
  return in_array($perm, $perms);
}

function require_login() {
  if (empty($_SESSION['user'])) {
    redirect('login.php');
    exit;
  }
}

function current_user() {
  return $_SESSION['user'] ?? null;
}

function require_role($roles = []) {
  $u = current_user();
  if (!$u || !in_array($u['role'], $roles)) {
    http_response_code(403);
    echo "<h3 style='font-family:system-ui'>Acceso denegado</h3>";
    exit;
  }
}
