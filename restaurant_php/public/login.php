<?php
require_once __DIR__ . '/../inc/helpers.php';
require_once __DIR__ . '/../inc/db.php';
session_start();

// Si ya está logueado
if (!empty($_SESSION['user'])) { redirect('index.php'); }

$msg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $u = trim(post('username'));
  $p = trim(post('password'));
  if ($u && $p) {
    $stmt = db()->prepare("SELECT * FROM users WHERE username = ? LIMIT 1");
    $stmt->execute([$u]);
    $user = $stmt->fetch();
    if ($user && password_verify($p, $user['password_hash'])) {
      $_SESSION['user'] = ['id'=>$user['id'], 'username'=>$user['username'], 'role'=>$user['role']];
      redirect('index.php');
    } else { $msg = 'Usuario o contraseña inválidos.'; }
  } else { $msg = 'Complete usuario y contraseña.'; }
}
?>
<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>Login | <?= e(APP_NAME) ?></title>
  <link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="login">
  <div class="login-card">
    <h1><?= e(APP_NAME) ?></h1>
    <p class="muted">Inicia sesión para continuar</p>
    <?php if($msg): ?><p style="color:#fecaca"><?= e($msg) ?></p><?php endif; ?>
    <form method="post" class="form">
      <label>Usuario</label>
      <input type="text" name="username" placeholder="admin" required />
      <label>Contraseña</label>
      <input type="password" name="password" placeholder="admin123" required />
      <div class="row">
        <button class="btn primary" type="submit">Ingresar</button>
      </div>
    </form>
    <p class="muted"><small>Usuario por defecto: <b>admin</b> / Contraseña: <b>admin123</b></small></p>
  </div>
</body>
</html>
