<!-- pedidos_pago_modal.inc.php (actualizado con manejo de errores de red) -->
<div id="pagoModal" style="display:none; position:fixed; inset:0; background:rgba(0,0,0,.5); z-index:9999; align-items:center; justify-content:center;">
  <div style="width:420px; background:#0f1622; border:1px solid #2a3d52; border-radius:14px; padding:16px">
    <div style="font-weight:800; font-size:18px; color:#e8f2ff; display:flex; align-items:center; gap:.5rem">
      💳 Registrar pago
    </div>

    <div style="margin-top:10px; color:#9fb6c9">
      <div style="display:flex; justify-content:space-between; margin-bottom:6px">
        <span>Total</span>
        <strong id="pagoTotal" style="color:#ffffff">S/ 0.00</strong>
      </div>
      <div style="display:flex; justify-content:space-between; margin-bottom:6px">
        <span>Pagado</span>
        <strong id="pagoAcumulado" style="color:#9ed0ff">S/ 0.00</strong>
      </div>
      <div style="display:flex; justify-content:space-between">
        <span>Restante</span>
        <strong id="pagoRestante" style="color:#ffb3b3">S/ 0.00</strong>
      </div>
    </div>

    <div style="margin-top:12px">
      <label style="display:block; color:#cfe9ff; margin-bottom:6px">Método</label>
      <select id="pagoMetodo" style="width:100%; background:#0b121b; color:#e8f2ff; border:1px solid #2a3d52; border-radius:10px; padding:.55rem">
        <option>Efectivo</option>
        <option>Yape</option>
        <option>Plin</option>
        <option>Tarjeta</option>
        <option>Transferencia</option>
      </select>
    </div>

    <div style="margin-top:10px">
      <label style="display:block; color:#cfe9ff; margin-bottom:6px">Monto recibido</label>
      <input id="pagoMonto" type="number" step="0.01" min="0" value="0.00"
             style="width:100%; background:#0b121b; color:#e8f2ff; border:1px solid #2a3d52; border-radius:10px; padding:.55rem">
    </div>

    <div style="display:flex; gap:8px; margin-top:10px">
      <button id="btnAddMetodo" class="btn" type="button">+ Agregar método</button>
      <button id="btnLimpiar" class="btn" type="button" onclick="pagoClear()">Limpiar</button>
    </div>

    <div id="pagoLista" style="margin-top:10px; max-height:160px; overflow:auto"></div>

    <div style="display:flex; justify-content:flex-end; gap:8px; margin-top:12px">
      <button class="btn" type="button" onclick="pagoClose()">Cancelar</button>
      <button class="btn primary" type="button" onclick="pagoConfirmar()">Confirmar e imprimir</button>
    </div>
  </div>
</div>

<script>
let PM_TOTAL = 0.00;
let PM_PEDIDO_ID = 0;
let PM_ITEMS = []; // {metodo, monto}

function openPago(total, pedidoId){
  PM_TOTAL = Number(total||0);
  PM_PEDIDO_ID = Number(pedidoId||0);
  PM_ITEMS = [];
  renderPago();
  document.getElementById('pagoModal').style.display='flex';
}
function pagoClose(){ document.getElementById('pagoModal').style.display='none'; }
function pagoClear(){ PM_ITEMS = []; renderPago(); }

function renderPago(){
  const fmt = n => 'S/ ' + (Number(n||0)).toFixed(2);
  const tot = PM_TOTAL;
  const pagado = PM_ITEMS.reduce((a,b)=>a+Number(b.monto||0),0);
  const rest = (tot - pagado);

  document.getElementById('pagoTotal').textContent     = fmt(tot);
  document.getElementById('pagoAcumulado').textContent = fmt(pagado);
  document.getElementById('pagoRestante').textContent  = fmt(rest);

  const cont = document.getElementById('pagoLista');
  cont.innerHTML = '';
  PM_ITEMS.forEach((it,idx)=>{
    const row = document.createElement('div');
    row.style.cssText = 'display:flex; justify-content:space-between; align-items:center; padding:8px; border:1px dashed #2a3d52; border-radius:10px; color:#cfe9ff; margin-bottom:6px';
    row.innerHTML = `
      <div><strong>${it.metodo}</strong></div>
      <div style="display:flex; gap:8px; align-items:center">
        <div>S/ ${Number(it.monto).toFixed(2)}</div>
        <button class="btn" type="button" onclick="removePago(${idx})">Quitar</button>
      </div>`;
    cont.appendChild(row);
  });
}
function removePago(i){ PM_ITEMS.splice(i,1); renderPago(); }

document.addEventListener('click', (e)=>{
  if(e.target && e.target.id==='btnAddMetodo'){
    const metodo = document.getElementById('pagoMetodo').value || 'Efectivo';
    const monto  = Number(document.getElementById('pagoMonto').value||0);
    if (monto<=0){ alert('Ingresa un monto válido'); return; }
    PM_ITEMS.push({metodo, monto});
    document.getElementById('pagoMonto').value = '0.00';
    renderPago();
  }
});

async function pagoConfirmar(){
  const tot = PM_TOTAL;
  const pagado = PM_ITEMS.reduce((a,b)=>a+Number(b.monto||0),0);
  const diff = Math.abs(tot - pagado);

  if (PM_ITEMS.length===0){ alert('Agrega al menos un método de pago.'); return; }
  if (diff > 0.01){
    alert('La suma de pagos ('+pagado.toFixed(2)+') no coincide con el total ('+tot.toFixed(2)+').'); 
    return;
  }

  const fd = new FormData();
  fd.append('pedido_id', PM_PEDIDO_ID);
  fd.append('total', tot.toFixed(2));
  PM_ITEMS.forEach(p=>{ fd.append('pagos[]', p.metodo); fd.append('montos[]', Number(p.monto).toFixed(2)); });

  try{
    const r = await fetch('pagar.php', {method:'POST', body:fd});
    if (!r.ok) {
      const txt = await r.text();
      alert('Error de red\n' + txt.slice(0,240));
      return;
    }
    const j = await r.json();
    if (!j || !j.ok){ alert(j && j.msg ? j.msg : 'No se pudo registrar el pago.'); return; }
    pagoClose();
    window.open('ticket_html.php?pedido_id='+PM_PEDIDO_ID, '_blank');
    const params = new URLSearchParams(window.location.search);
    const salaId = params.get('sala_id') || '';
    window.location.href = 'mesas.php' + (salaId ? ('?sala_id='+salaId) : '');
  }catch(e){
    alert('Error de red');
  }
}
</script>
