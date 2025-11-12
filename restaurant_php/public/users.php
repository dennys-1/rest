<?php
require_once __DIR__ . '/../inc/auth.php';
require_once __DIR__ . '/../inc/db.php';
require_login(); require_role(['admin']);
$pdo = db();
$msg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  if (isset($_POST['create'])) {
    $u = trim($_POST['username'] ?? '');
    $p = trim($_POST['password'] ?? '');
    $r = $_POST['role'] ?? 'mozo';
    if($u && $p) {
      $hash = password_hash($p, PASSWORD_DEFAULT);
      try {
        $pdo->prepare("INSERT INTO users (username, password_hash, role) VALUES (?, ?, ?)")->execute([$u,$hash,$r]);
        $msg = 'Usuario creado.';
      } catch(Exception $e){ $msg = 'Error: ' . $e->getMessage(); }
    } else { $msg = 'Complete usuario y contraseña.'; }
  } elseif (isset($_POST['update_role'])) {
    $id = (int)$_POST['id']; $r = $_POST['role'] ?? 'mozo';
    $pdo->prepare("UPDATE users SET role=? WHERE id=?")->execute([$r,$id]);
    $msg = 'Rol actualizado.';
  } elseif (isset($_POST['reset_pass'])) {
    $id = (int)$_POST['id']; $p = trim($_POST['password'] ?? '');
    if($p){ $hash = password_hash($p, PASSWORD_DEFAULT); $pdo->prepare("UPDATE users SET password_hash=? WHERE id=?")->execute([$hash,$id]); $msg='Contraseña actualizada.'; }
  } elseif (isset($_POST['delete'])) {
    $id = (int)$_POST['id'];
    $pdo->prepare("DELETE FROM users WHERE id=?")->execute([$id]);
    $msg = 'Usuario eliminado.';
  }
}

$users = $pdo->query("SELECT * FROM users ORDER BY created_at DESC")->fetchAll();
include __DIR__ . '/../inc/header.php';
?>
<h2>Usuarios</h2>
<?php if($msg): ?><p class="muted"><?= e($msg) ?></p><?php endif; ?>

<h3>Nuevo usuario</h3>
<form method="post" class="form row">
  <div><label>Usuario</label><input type="text" name="username" required></div>
  <div><label>Contraseña</label><input type="password" name="password" required></div>
  <div>
    <label>Rol</label>
    <select name="role">
      <option value="mozo">mozo</option>
      <option value="cocina">cocina</option>
      <option value="caja">caja</option>
      <option value="admin">admin</option>
    </select>
  </div>
  <div class="align-end"><button class="btn primary" name="create">Crear</button></div>
</form>

<h3>Listado</h3>
<div class="table-wrap">
  <table>
    <thead><tr><th>Usuario</th><th>Rol</th><th>Creado</th><th>Acciones</th></tr></thead>
    <tbody>
      <?php foreach($users as $u): if($u['username']==='admin') { /* admin base protegemos delete */ } ?>
      <tr>
        <td><?= e($u['username']) ?></td>
        <td>
          <form method="post" style="display:flex;gap:.5rem;align-items:center">
            <input type="hidden" name="id" value="<?= e($u['id']) ?>">
            <select name="role">
              <option value="mozo"   <?= $u['role']=='mozo'?'selected':'' ?>>mozo</option>
              <option value="cocina" <?= $u['role']=='cocina'?'selected':'' ?>>cocina</option>
              <option value="caja"   <?= $u['role']=='caja'?'selected':'' ?>>caja</option>
              <option value="admin"  <?= $u['role']=='admin'?'selected':'' ?>>admin</option>
            </select>
            <button class="btn" name="update_role">Guardar rol</button>
          </form>
        </td>
        <td><?= e($u['created_at']) ?></td>
        <td>
          <form method="post" style="display:flex;gap:.5rem;flex-wrap:wrap">
            <input type="hidden" name="id" value="<?= e($u['id']) ?>">
            <input type="password" name="password" placeholder="Nueva contraseña">
            <button class="btn" name="reset_pass">Reset pass</button>
            <?php if($u['username']!=='admin'): ?>
            <button class="btn danger" name="delete" onclick="return confirm('¿Eliminar usuario?')">Eliminar</button>
            <?php endif; ?>
          </form>
        </td>
      </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>
<?php include __DIR__ . '/../inc/footer.php'; ?>
