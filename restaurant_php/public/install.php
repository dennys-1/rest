<?php
require_once __DIR__ . '/../inc/db.php';
require_once __DIR__ . '/../inc/helpers.php';
try {
  $sql = file_get_contents(__DIR__ . '/../db/schema.sql');
  db()->exec($sql);
  echo "<p style='font-family:system-ui'>✅ Tablas creadas/validadas.</p>";
  // Crear admin si no existe
  $st = db()->prepare("SELECT COUNT(*) c FROM users WHERE username='admin'");
  $st->execute(); $c = (int)$st->fetch()['c'];
  if ($c===0) {
    $hash = password_hash('admin123', PASSWORD_DEFAULT);
    db()->prepare("INSERT INTO users (username, password_hash, role) VALUES ('admin', ?, 'admin')")->execute([$hash]);
    echo "<p style='font-family:system-ui'>👤 Usuario admin creado: <b>admin / admin123</b></p>";
  } else {
    echo "<p style='font-family:system-ui'>👤 Usuario admin ya existe.</p>";
  }
  echo "<p style='font-family:system-ui'><a href='login.php'>Ir al login</a></p>";
} catch(Exception $e) {
  echo "<pre>Error: ".e($e->getMessage())."</pre>";
}
