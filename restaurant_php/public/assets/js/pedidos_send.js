// Minimal, no rompe tu UI existente.
// Usa tu <form id="pedidoForm"> o, si no existe, toma el primer form que apunte a guardar_pedido.php
function _getPedidoForm(){
  let f = document.getElementById('pedidoForm');
  if(!f){
    f = document.querySelector('form[action*="guardar_pedido.php"]');
  }
  return f;
}
function enviarCocina(btn){
  const form = _getPedidoForm();
  if(!form){ alert('No encontré el formulario del pedido.'); return; }
  let acc = form.querySelector('input[name="accion"]');
  if(!acc){
    acc = document.createElement('input');
    acc.type = 'hidden'; acc.name = 'accion'; form.appendChild(acc);
  }
  acc.value = 'enviar';
  btn && (btn.disabled = true);

  const fd = new FormData(form);
  fetch('guardar_pedido.php?ajax=1', { method:'POST', body: fd })
    .then(r => r.json())
    .then(j => {
      if(j && j.ok){
        // Volver a Mesas (mantiene sala si existe)
        const sala = form.querySelector('input[name="sala_id"]')?.value || '';
        location.href = 'mesas.php' + (sala ? ('?sala_id='+sala) : '');
      } else {
        alert((j && j.error) ? j.error : 'No se pudo enviar a cocina');
        btn && (btn.disabled = false);
      }
    }).catch(() => {
      alert('Error de red');
      btn && (btn.disabled = false);
    });
}
