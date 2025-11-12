// Manejo de múltiples métodos de pago en el modal
(function(){
  const modal = document.getElementById('modalPago');
  if(!modal) return;

  const cont = document.createElement('div');
  cont.id = 'pagoRows';
  cont.style.margin = '10px 0';
  modal.querySelector('.big')?.insertAdjacentElement('afterend', cont);

  function addRow(metodo='Efectivo', monto=''){
    const row = document.createElement('div');
    row.style.display='grid';
    row.style.gridTemplateColumns='1fr 110px 34px';
    row.style.gap='6px';
    row.style.margin='6px 0';
    row.innerHTML = `
      <select class="met" style="padding:8px;border-radius:8px;background:#0f1520;border:1px solid #2b3d55;color:#e6f1ff">
        <option ${metodo==='Efectivo'?'selected':''}>Efectivo</option>
        <option ${metodo==='Yape'?'selected':''}>Yape</option>
        <option ${metodo==='Plin'?'selected':''}>Plin</option>
        <option ${metodo==='Tarjeta'?'selected':''}>Tarjeta</option>
        <option ${metodo==='Transferencia'?'selected':''}>Transferencia</option>
      </select>
      <input class="mon" type="number" step="0.01" placeholder="0.00"
             style="padding:8px;border-radius:8px;background:#0f1520;border:1px solid #2b3d55;color:#e6f1ff" value="${monto}">
      <button type="button" class="btn del" title="Quitar">×</button>
    `;
    row.querySelector('.del').addEventListener('click', ()=> row.remove());
    cont.appendChild(row);
  }

  // Botones para añadir/quitar
  const footer = modal.querySelector('.no-print') || modal.querySelector('div[style*="justify-content:flex-end"]');
  const bar = document.createElement('div');
  bar.style.display='flex'; bar.style.gap='8px'; bar.style.margin='8px 0';
  bar.innerHTML = `<button type="button" class="btn" id="btnAddPago">Añadir método</button>`;
  modal.querySelector('.grid').append?.(bar);
  (modal.querySelector('#btnAddPago') || bar.querySelector('#btnAddPago'))?.addEventListener('click', ()=> addRow());

  // Insertar al menos una fila por defecto
  addRow();

  // Exponer confirmarPagoMulti para usarlo desde pedidos.php si quieres reemplazar confirmarPago
  window.confirmarPago = function(){
    const pedido = document.querySelector('input[name="pedido_id"]')?.value || '';
    const rows = Array.from(cont.querySelectorAll('div'));
    if(!pedido){ alert('Sin pedido.'); return; }
    if(!rows.length){ alert('Agrega al menos un método.'); return; }

    const fd = new URLSearchParams();
    fd.set('pedido_id', pedido);
    rows.forEach(r=>{
      const m = r.querySelector('.met').value;
      const v = r.querySelector('.mon').value || '0';
      if(Number(v)>0){ fd.append('pagos[]', m); fd.append('montos[]', v); }
    });

    fetch('pagar.php',{method:'POST',headers:{'Content-Type':'application/x-www-form-urlencoded'}, body: fd.toString()})
      .then(r=>r.json()).then(j=>{
        if(!j || !j.ok){ alert(j && j.msg ? j.msg : 'No se pudo registrar el pago'); return; }
        window.open('ticket_html.php?pedido_id='+pedido, '_blank');
        // volver a Mesas
        const sala = document.querySelector('input[name="sala_id"]')?.value || '';
        location.href = 'mesas.php' + (sala ? ('?sala_id='+sala) : '');
      }).catch(()=> alert('Error de red'));
  };
})();