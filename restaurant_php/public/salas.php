<?php
// Salas: editar cantidad de mesas y habilitar/deshabilitar (normaliza estado)
if (!function_exists('e')) { require_once __DIR__ . '/../inc/helpers.php'; }
require_once __DIR__ . '/../inc/auth.php';
require_once __DIR__ . '/../inc/db.php';
require_login(); require_role(['admin']);
$pdo = db();

// Helpers
function canon_estado($v){
  $v = strtolower(trim($v));
  $map = [
    'habilitado'=>'habilitado','habilitada'=>'habilitado',
    'deshabilitado'=>'deshabilitado','deshabilitada'=>'deshabilitado',
  ];
  return $map[$v] ?? 'habilitado';
}

// Guardar cantidad
if($_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['accion']) && $_POST['accion']==='guardar_mesas'){
  $id = (int)($_POST['sala_id'] ?? 0);
  $n  = max(0,(int)($_POST['n_mesas'] ?? 0));
  if($id){
    $pdo->prepare("UPDATE salas SET n_mesas=? WHERE id=?")->execute([$n,$id]);
    // Ajustar la tabla de mesas (crear/eliminar hasta coincidir)
    // Obtener actuales
    $cur = $pdo->prepare("SELECT COUNT(*) c FROM mesas WHERE sala_id=?");
    $cur->execute([$id]);
    $c = (int)$cur->fetchColumn();
    if($c < $n){
      $ins = $pdo->prepare("INSERT INTO mesas (sala_id,numero,estado) VALUES (?,?, 'libre')");
      for($i=$c+1;$i<=$n;$i++){ $ins->execute([$id,$i]); }
    }elseif($c > $n){
      $pdo->prepare("DELETE FROM mesas WHERE sala_id=? AND numero>?")->execute([$id,$n]);
    }
  }
  header('Location: salas.php'); exit;
}

// Guardar estado
if($_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['accion']) && $_POST['accion']==='guardar_estado'){
  $id = (int)($_POST['sala_id'] ?? 0);
  $estado = canon_estado($_POST['estado'] ?? 'habilitado');
  if($id){
    $pdo->prepare("UPDATE salas SET estado=? WHERE id=?")->execute([$estado,$id]);
  }
  header('Location: salas.php'); exit;
}

$salas = $pdo->query("SELECT * FROM salas ORDER BY id ASC")->fetchAll(PDO::FETCH_ASSOC);
include __DIR__ . '/../inc/header.php';
?>
<h2>Salas</h2>

<?php foreach($salas as $s): ?>
  <div class="card" style="margin-bottom:12px">
    <div class="row" style="gap:10px;align-items:center">
      <div style="font-weight:700"><?= e($s['nombre']) ?></div>
      <span class="badge" style="border-color:<?= $s['estado']==='habilitado'?'#22c55e':'#ef4444'?>;background:transparent">
        <?= strtoupper($s['estado']==='habilitado'?'HABILITADA':'DESHABILITADA') ?>
      </span>
    </div>

    <form method="post" class="row" style="gap:8px;margin-top:8px">
      <input type="hidden" name="accion" value="guardar_mesas">
      <input type="hidden" name="sala_id" value="<?= (int)$s['id'] ?>">
      <label>Total de mesas</label>
      <input type="number" name="n_mesas" value="<?= (int)$s['n_mesas'] ?>" min="0" style="width:120px">
      <button class="btn">Guardar mesas</button>
      <span class="muted">Mesas: <?= (int)$pdo->query("SELECT COUNT(*) FROM mesas WHERE sala_id=".(int)$s['id'])->fetchColumn() ?></span>
    </form>

    <form method="post" class="row" style="gap:8px;margin-top:6px">
      <input type="hidden" name="accion" value="guardar_estado">
      <input type="hidden" name="sala_id" value="<?= (int)$s['id'] ?>">
      <label>Estado</label>
      <select name="estado">
        <option value="habilitado" <?= $s['estado']==='habilitado'?'selected':'' ?>>Habilitado</option>
        <option value="deshabilitado" <?= $s['estado']==='deshabilitado'?'selected':'' ?>>Deshabilitado</option>
      </select>
      <button class="btn">Guardar estado</button>
    </form>
  </div>
<?php endforeach; ?>

<?php include __DIR__ . '/../inc/footer.php'; ?>
