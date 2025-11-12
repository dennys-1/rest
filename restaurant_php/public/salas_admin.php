<?php
// public/salas_admin.php — CRUD de salas (crear, renombrar, habilitar/deshabilitar, cambiar nº mesas, eliminar)
if (!function_exists('e')) { require_once __DIR__ . '/../inc/helpers.php'; }
require_once __DIR__ . '/../inc/auth.php';
require_once __DIR__ . '/../inc/db.php';
require_login(); require_role(['admin']);

$pdo = db();
$salas = $pdo->query("SELECT s.*, 
                (SELECT COUNT(*) FROM mesas m WHERE m.sala_id=s.id) AS mesas_actuales
            FROM salas s ORDER BY s.nombre")->fetchAll(PDO::FETCH_ASSOC);

include __DIR__ . '/../inc/header.php';
?>
<h2>Salas</h2>

<div class="card" style="margin-bottom:14px">
  <div class="title">Crear nueva sala</div>
  <div class="row" style="gap:8px; align-items:center">
    <input id="n_nombre" type="text" placeholder="Nombre (p.ej., primer piso)" style="min-width:260px">
    <input id="n_mesas" type="number" min="0" value="0" style="width:120px">
    <button class="btn primary" onclick="crearSala()">Crear</button>
  </div>
</div>

<?php foreach($salas as $s): ?>
  <div class="card" data-id="<?= (int)$s['id'] ?>">
    <div class="title">
      <input class="s-nombre" type="text" value="<?= e($s['nombre']) ?>" style="min-width:260px">
      <span class="badge" style="margin-left:.5rem; <?= $s['estado']==='habilitado' ? 'border-color:#22c55e;color:#22c55e;background:#052612' : 'border-color:#ef4444;color:#fecaca;background:#2b1111' ?>">
        <?= strtoupper($s['estado']==='habilitado' ? 'HABILITADA' : 'DESHABILITADA') ?>
      </span>
    </div>
    <div class="row" style="gap:10px; align-items:center; flex-wrap:wrap">
      <div>Mesas actuales: <strong><?= (int)$s['mesas_actuales'] ?></strong></div>
      <label>Total de mesas</label>
      <input class="s-total" type="number" min="0" value="<?= (int)$s['mesas_actuales'] ?>" style="width:120px">
      <button class="btn" onclick="guardarMesas(<?= (int)$s['id'] ?>, this)">Guardar mesas</button>
      <label>Estado</label>
      <select class="s-estado">
        <option value="habilitado" <?= $s['estado']==='habilitado'?'selected':'' ?>>Habilitado</option>
        <option value="deshabilitado" <?= $s['estado']!=='habilitado'?'selected':'' ?>>Deshabilitado</option>
      </select>
      <button class="btn" onclick="guardarEstado(<?= (int)$s['id'] ?>, this)">Guardar estado</button>
      <button class="btn" style="margin-left:auto" onclick="guardarNombre(<?= (int)$s['id'] ?>, this)">Guardar nombre</button>
      <button class="btn" style="background:#3b1111;border-color:#ef4444;color:#fecaca" onclick="eliminarSala(<?= (int)$s['id'] ?>)">Eliminar sala</button>
    </div>
  </div>
<?php endforeach; ?>

<script>
async function crearSala(){
  const nombre = document.getElementById('n_nombre').value.trim();
  const n = parseInt(document.getElementById('n_mesas').value||'0');
  if(!nombre){ alert('Pon un nombre'); return; }
  const r = await fetch('salas_api.php', {method:'POST', headers:{'Content-Type':'application/x-www-form-urlencoded'},
    body: new URLSearchParams({a:'create', nombre:nombre, n_mesas:n})
  });
  const j = await r.json(); if(!j || !j.ok){ alert(j && j.msg ? j.msg : 'No se pudo crear'); return; }
  location.reload();
}
async function guardarMesas(id, btn){
  btn.disabled = true;
  const node = document.querySelector('.card[data-id="'+id+'"]');
  const total = parseInt(node.querySelector('.s-total').value||'0');
  const r = await fetch('salas_api.php', {method:'POST', headers:{'Content-Type':'application/x-www-form-urlencoded'},
    body: new URLSearchParams({a:'set_total', id:id, total:total})
  });
  const j = await r.json(); btn.disabled = false;
  if(!j || !j.ok){ alert(j && j.msg ? j.msg : 'No se pudo guardar'); return; }
  location.reload();
}
async function guardarEstado(id, btn){
  btn.disabled = true;
  const node = document.querySelector('.card[data-id="'+id+'"]');
  const est = node.querySelector('.s-estado').value;
  const r = await fetch('salas_api.php', {method:'POST', headers:{'Content-Type':'application/x-www-form-urlencoded'},
    body: new URLSearchParams({a:'set_estado', id:id, estado:est})
  });
  const j = await r.json(); btn.disabled=false;
  if(!j || !j.ok){ alert(j && j.msg ? j.msg : 'No se pudo guardar'); return; }
  location.reload();
}
async function guardarNombre(id, btn){
  btn.disabled = true;
  const node = document.querySelector('.card[data-id="'+id+'"]');
  const nombre = node.querySelector('.s-nombre').value.trim();
  const r = await fetch('salas_api.php', {method:'POST', headers:{'Content-Type':'application/x-www-form-urlencoded'},
    body: new URLSearchParams({a:'rename', id:id, nombre:nombre})
  });
  const j = await r.json(); btn.disabled=false;
  if(!j || !j.ok){ alert(j && j.msg ? j.msg : 'No se pudo guardar'); return; }
  location.reload();
}
async function eliminarSala(id){
  if(!confirm('¿Eliminar esta sala? Se eliminarán sus mesas si no tienen pedidos pendientes.')) return;
  const r = await fetch('salas_api.php', {method:'POST', headers:{'Content-Type':'application/x-www-form-urlencoded'},
    body: new URLSearchParams({a:'delete', id:id})
  });
  const j = await r.json();
  if(!j || !j.ok){ alert(j && j.msg ? j.msg : 'No se pudo eliminar'); return; }
  location.reload();
}
</script>
<?php include __DIR__ . '/../inc/footer.php'; ?>
