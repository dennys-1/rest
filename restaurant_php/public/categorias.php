<?php
require_once __DIR__ . '/../inc/auth.php';
require_once __DIR__ . '/../inc/db.php';
require_login(); require_role(['admin']);
$pdo = db();
$msg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  if (isset($_POST['create'])) {
    $nombre = trim($_POST['nombre'] ?? '');
    if($nombre!==''){
      $pdo->prepare("INSERT INTO categorias (nombre, activo) VALUES (?, 1)")->execute([$nombre]);
      $msg = 'Categoría creada.';
    }
  } elseif (isset($_POST['update'])) {
    $id = (int)$_POST['id'];
    $nombre = trim($_POST['nombre'] ?? '');
    $activo = isset($_POST['activo']) ? 1 : 0;
    $pdo->prepare("UPDATE categorias SET nombre=?, activo=? WHERE id=?")->execute([$nombre,$activo,$id]);
    $msg = 'Categoría actualizada.';
  } elseif (isset($_POST['delete'])) {
    $id = (int)$_POST['id'];
    // Si hay productos asignados, mejor no borrar o aplicar ON DELETE SET NULL ya definido
    $pdo->prepare("DELETE FROM categorias WHERE id=?")->execute([$id]);
    $msg = 'Categoría eliminada.';
  }
}

$cats = $pdo->query("SELECT * FROM categorias ORDER BY activo DESC, nombre ASC")->fetchAll();
include __DIR__ . '/../inc/header.php';
?>
<h2>Categorías</h2>
<?php if($msg): ?><p class="muted"><?= e($msg) ?></p><?php endif; ?>

<h3>Nueva categoría</h3>
<form method="post" class="form row">
  <div style="flex:1"><label>Nombre</label><input type="text" name="nombre" placeholder="Alitas" required></div>
  <div class="align-end"><button class="btn primary" name="create">Crear</button></div>
</form>

<h3>Listado</h3>
<div class="table-wrap">
  <table>
    <thead><tr><th>Nombre</th><th>Activo</th><th>Acciones</th></tr></thead>
    <tbody>
      <?php foreach($cats as $c): ?>
      <tr>
        <form method="post">
          <td><input type="text" name="nombre" value="<?= e($c['nombre']) ?>"></td>
          <td><input type="checkbox" name="activo" <?= $c['activo']?'checked':'' ?>></td>
          <td>
            <input type="hidden" name="id" value="<?= e($c['id']) ?>">
            <button class="btn" name="update">Guardar</button>
            <button class="btn danger" name="delete" onclick="return confirm('¿Eliminar categoría?')">Eliminar</button>
          </td>
        </form>
      </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>
<?php include __DIR__ . '/../inc/footer.php'; ?>
