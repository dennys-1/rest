<?php
// public/salas_api.php — acciones backend para CRUD de salas
require_once __DIR__ . '/../inc/auth.php';
require_once __DIR__ . '/../inc/db.php';
require_login(); require_role(['admin']);
header('Content-Type: application/json; charset=utf-8');
$pdo = db();

function out($ok, $msg='', $extra=[]){ echo json_encode(array_merge(['ok'=>$ok,'msg'=>$msg], $extra)); exit; }

// Asegurar columnas necesarias
try{
  $col = $pdo->query("SHOW COLUMNS FROM salas LIKE 'estado'")->fetch(PDO::FETCH_ASSOC);
  if(!$col){
    $pdo->exec("ALTER TABLE salas ADD COLUMN estado ENUM('habilitado','deshabilitado') NOT NULL DEFAULT 'habilitado' AFTER nombre");
  }
}catch(Throwable $e){ /* ignorar si no tiene permisos */ }

$a = $_POST['a'] ?? '';

if($a==='create'){
  $nombre = trim($_POST['nombre'] ?? '');
  $total  = max(0, (int)($_POST['n_mesas'] ?? 0));
  if($nombre==='') out(false,'Nombre requerido');
  $pdo->beginTransaction();
  try{
    $st = $pdo->prepare("INSERT INTO salas(nombre, estado) VALUES(?, 'habilitado')");
    $st->execute([$nombre]);
    $sala_id = (int)$pdo->lastInsertId();
    // crear mesas 1..total
    if($total>0){
      $ins = $pdo->prepare("INSERT INTO mesas (sala_id, numero) VALUES (?,?)");
      for($i=1;$i<=$total;$i++){ $ins->execute([$sala_id, $i]); }
    }
    $pdo->commit();
    out(true);
  }catch(Throwable $e){ $pdo->rollBack(); out(false,$e->getMessage()); }

}elseif($a==='set_total'){
  $id    = (int)($_POST['id'] ?? 0);
  $total = max(0, (int)($_POST['total'] ?? 0));
  if($id<=0) out(false,'ID inválido');

  // contar actuales
  $cur = $pdo->prepare("SELECT COUNT(*) FROM mesas WHERE sala_id=?");
  $cur->execute([$id]);
  $actual = (int)$cur->fetchColumn();

  if($total==$actual) out(true);
  if($total>$actual){
    // agregar mesas
    $max = $pdo->prepare("SELECT COALESCE(MAX(numero),0) FROM mesas WHERE sala_id=?");
    $max->execute([$id]);
    $start = (int)$max->fetchColumn();
    $ins = $pdo->prepare("INSERT INTO mesas (sala_id, numero) VALUES (?,?)");
    for($n=$start+1; $n<=$total; $n++){ $ins->execute([$id, $n]); }
    out(true);
  } else {
    // reducir: solo eliminar mesas que estén libres y sin pedidos no pagados
    $st = $pdo->prepare("SELECT m.id, m.numero,
             (SELECT COUNT(*) FROM pedidos p WHERE p.mesa_id=m.id AND (p.estado IS NULL OR p.estado<>'pagado')) as usados
           FROM mesas m WHERE m.sala_id=? ORDER BY m.numero DESC");
    $st->execute([$id]);
    $toRemove = $actual - $total; $delIds = [];
    foreach($st as $row){
      if($toRemove<=0) break;
      if((int)$row['usados']===0){ $delIds[] = (int)$row['id']; $toRemove--; }
    }
    if($toRemove>0) out(false,'No se puede reducir: hay mesas con pedidos pendientes.');
    if($delIds){
      $in = implode(',', array_fill(0,count($delIds),'?'));
      $q = $pdo->prepare("DELETE FROM mesas WHERE id IN ($in)");
      $q->execute($delIds);
    }
    out(true);
  }

}elseif($a==='set_estado'){
  $id = (int)($_POST['id'] ?? 0);
  $estado = $_POST['estado'] ?? 'habilitado';
  if(!in_array($estado,['habilitado','deshabilitado'])) out(false,'Estado inválido');
  $st = $pdo->prepare("UPDATE salas SET estado=? WHERE id=?");
  $st->execute([$estado,$id]);
  out(true);

}elseif($a==='rename'){
  $id = (int)($_POST['id'] ?? 0);
  $nombre = trim($_POST['nombre'] ?? '');
  if($id<=0 || $nombre==='') out(false,'Datos inválidos');
  $st = $pdo->prepare("UPDATE salas SET nombre=? WHERE id=?");
  $st->execute([$nombre,$id]);
  out(true);

}elseif($a==='delete'){
  $id = (int)($_POST['id'] ?? 0);
  if($id<=0) out(false,'ID inválido');
  // verificar que no tenga pedidos pendientes
  $st = $pdo->prepare("SELECT COUNT(*) FROM pedidos p JOIN mesas m ON m.id=p.mesa_id WHERE m.sala_id=? AND (p.estado IS NULL OR p.estado<>'pagado')");
  $st->execute([$id]);
  if((int)$st->fetchColumn()>0) out(false,'Hay pedidos pendientes en esta sala.');
  $pdo->beginTransaction();
  try{
    $pdo->prepare("DELETE FROM mesas WHERE sala_id=?")->execute([$id]);
    $pdo->prepare("DELETE FROM salas WHERE id=?")->execute([$id]);
    $pdo->commit();
    out(true);
  }catch(Throwable $e){ $pdo->rollBack(); out(false,$e->getMessage()); }

} else {
  out(false,'Acción no válida');
}
?>
