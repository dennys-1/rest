<?php
require_once __DIR__ . '/../inc/auth.php';
require_once __DIR__ . '/../inc/db.php';
require_login(); require_role(['admin']);
$pdo = db();
$msg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  if (isset($_POST['create'])) {
    $nombre = trim($_POST['nombre'] ?? '');
    $precio = (float) ($_POST['precio'] ?? 0);
    if($nombre !== '') {
      $cat = isset($_POST['categoria_id']) && $_POST['categoria_id']!=='' ? (int)$_POST['categoria_id'] : null;
      $stmt=$pdo->prepare("INSERT INTO productos (nombre, precio, activo, categoria_id) VALUES (?, ?, 1, ?)");
      $stmt->execute([$nombre, $precio, $cat]);
      $msg = 'Producto creado.';
    }
  } elseif (isset($_POST['update'])) {
    $id = (int)$_POST['id'];
    $nombre = trim($_POST['nombre'] ?? '');
    $precio = (float) ($_POST['precio'] ?? 0);
    $activo = isset($_POST['activo']) ? 1 : 0;
    $cat = isset($_POST['categoria_id']) && $_POST['categoria_id']!=='' ? (int)$_POST['categoria_id'] : null;
    $pdo->prepare("UPDATE productos SET nombre=?, precio=?, activo=?, categoria_id=? WHERE id=?")->execute([$nombre, $precio, $activo, $cat, $id]);
    $msg = 'Producto actualizado.';
  } elseif (isset($_POST['delete'])) {
    $id = (int)$_POST['id'];
    $pdo->prepare("DELETE FROM productos WHERE id=?")->execute([$id]);
    $msg = 'Producto eliminado.';
  }
}

$pros = $pdo->query("SELECT * FROM productos ORDER BY activo DESC, nombre ASC")->fetchAll();
include __DIR__ . '/../inc/header.php';
?>
<h2>Productos</h2>
<?php if($msg): ?><p class="muted"><?= e($msg) ?></p><?php endif; ?>

<h3>Nuevo producto</h3>
<form method="post" class="form row">
  <div style="flex:1"><label>Nombre</label><input type="text" name="nombre" required></div>
  <div><label>Categoría</label>
    <select name="categoria_id">
      <option value="">(Sin categoría)</option>
      <?php $cc = $pdo->query("SELECT * FROM categorias WHERE activo=1 ORDER BY nombre")->fetchAll(); foreach($cc as $c): ?>
        <option value="<?= e($c['id']) ?>"><?= e($c['nombre']) ?></option>
      <?php endforeach; ?>
    </select>
  </div>
  <div><label>Precio</label><input type="number" name="precio" step="0.01" min="0" value="0"></div>
  <div class="align-end"><button class="btn primary" name="create">Crear</button></div>
</form>

<h3>Listado</h3>
<div class="table-wrap">
  <table>
    <thead><tr><th>Nombre</th><th>Categoría</th><th>Precio</th><th>Activo</th><th>Acciones</th></tr></thead>
    <tbody>
      <?php foreach($pros as $p): ?>
      <tr>
        <form method="post">
          <td><input type="text" name="nombre" value="<?= e($p['nombre']) ?>"></td>
          <td>
            <select name="categoria_id">
              <option value="">(Sin categoría)</option>
              <?php $cc = $pdo->query("SELECT * FROM categorias ORDER BY nombre")->fetchAll(); foreach($cc as $c): ?>
                <option value="<?= e($c['id']) ?>" <?= ($p['categoria_id']==$c['id'])?'selected':'' ?>><?= e($c['nombre']) ?></option>
              <?php endforeach; ?>
            </select>
          </td>
          <td><input type="number" step="0.01" min="0" name="precio" value="<?= e($p['precio']) ?>"></td>
          <td><input type="checkbox" name="activo" <?= $p['activo']?'checked':'' ?>></td>
          <td>
            <input type="hidden" name="id" value="<?= e($p['id']) ?>">
            <button class="btn" name="update">Guardar</button>
            <button class="btn danger" name="delete" onclick="return confirm('¿Eliminar?')">Eliminar</button>
          </td>
        </form>
      </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>
<?php include __DIR__ . '/../inc/footer.php'; ?>
