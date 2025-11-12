// Evitar doble envío y asegurar 'enviar' a cocina
function enviarCocina(btn){
  const form = document.getElementById('pedidoForm');
  if(!form) return;
  const accion = form.querySelector('input[name="accion"]');
  if(accion) accion.value = 'enviar';
  btn && (btn.disabled = true);
  const fd = new FormData(form);
  fetch('guardar_pedido.php?ajax=1',{method:'POST',body:fd})
    .then(r=>r.json())
    .then(j=>{
      if(j && j.ok){
        const sala = form.querySelector('input[name="sala_id"]')?.value || '';
        location.href = 'mesas.php?sala_id='+sala;
      }else{
        alert((j && j.error) ? j.error : 'No se pudo enviar');
        btn && (btn.disabled = false);
      }
    })
    .catch(e=>{ alert('Error de red'); btn && (btn.disabled = false); });
}