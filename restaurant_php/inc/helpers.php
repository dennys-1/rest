<?php
require_once __DIR__ . '/../config.php';

function base_url() {
  // Detecta http/https
  $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
  $host   = $_SERVER['HTTP_HOST'] ?? 'localhost';

  // APP_BASE debe empezar con "/" o ser vacío
  $base = rtrim(APP_BASE, '/'); // ej: /restaurant_php/public  ó ''

  return $scheme . '://' . $host . $base;
}

function redirect($path) {
  $path = ltrim($path, '/'); // normaliza
  header('Location: ' . base_url() . '/' . $path);
  exit;
}

function e($s){ return htmlspecialchars($s ?? '', ENT_QUOTES, 'UTF-8'); }
function money($n){ return 'S/ ' . number_format((float)$n, 2, '.', ''); }
function post($k, $def=null){ return $_POST[$k] ?? $def; }
function get($k, $def=null){ return $_GET[$k] ?? $def; }
