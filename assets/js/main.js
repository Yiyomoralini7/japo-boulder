/* ── Navbar scroll ──────────────────────────────────── */
const nav=document.querySelector('.nav');
window.addEventListener('scroll',()=>{
  nav.style.borderBottomColor=window.scrollY>50?'rgba(255,85,0,.28)':'rgba(42,42,42,1)';
});

/* ── Smooth scroll ──────────────────────────────────── */
document.querySelectorAll('a[href^="#"]').forEach(a=>{
  a.addEventListener('click',e=>{
    const t=document.querySelector(a.getAttribute('href'));
    if(t){e.preventDefault();t.scrollIntoView({behavior:'smooth',block:'start'})}
  });
});

/* ── Generar días desde hoy ─────────────────────────── */
(()=>{
  const D=['Dom','Lun','Mar','Mié','Jue','Vie','Sáb'];
  const c=document.getElementById('days'), h=new Date();
  for(let i=0;i<7;i++){
    const d=new Date(h); d.setDate(h.getDate()+i);
    const b=document.createElement('button');
    b.className='day'+(i===0?' on':'');
    b.type='button';
    b.dataset.fecha=d.toLocaleDateString('es-CL',{day:'numeric',month:'long'});
    b.dataset.full=D[d.getDay()]+' '+d.getDate();
    b.innerHTML='<span class="day-name">'+D[d.getDay()]+'</span><span class="day-num">'+d.getDate()+'</span>';
    c.appendChild(b);
  }
  c.addEventListener('click',e=>{
    const b=e.target.closest('.day'); if(!b)return;
    c.querySelectorAll('.day').forEach(x=>x.classList.remove('on'));
    b.classList.add('on');
    actualizarResumen();
  });
})();

/* ── Selección de sesión ────────────────────────────── */
document.querySelectorAll('.session-card').forEach(s=>{
  s.addEventListener('click',()=>{
    document.querySelectorAll('.session-card').forEach(x=>x.classList.remove('on'));
    s.classList.add('on');
    actualizarResumen();
  });
});

/* ── Actualizar resumen en tiempo real ──────────────── */
function actualizarResumen(){
  const dia    = document.querySelector('.day.on');
  const sesion = document.querySelector('.session-card.on');
  const nombre = document.getElementById('inp-nombre').value.trim();
  const res    = document.getElementById('resumen');

  if(dia && sesion){
    document.getElementById('r-dia').textContent    = dia.dataset.full;
    document.getElementById('r-slot').textContent   = sesion.dataset.slot;
    document.getElementById('r-nombre').textContent = nombre || '—';
    document.getElementById('r-precio').textContent = '$'+parseInt(sesion.dataset.precio).toLocaleString('es-CL');
    res.classList.remove('hidden');
  }
}

document.getElementById('inp-nombre').addEventListener('input', actualizarResumen);
document.getElementById('inp-tel').addEventListener('input', actualizarResumen);

/* ── Abrir modal de pago ────────────────────────────── */
document.getElementById('confirmar').addEventListener('click',()=>{
  const dia    = document.querySelector('.day.on');
  const sesion = document.querySelector('.session-card.on');
  const nombre = document.getElementById('inp-nombre').value.trim();
  const tel    = document.getElementById('inp-tel').value.trim();

  if(!dia){     mostrarError('Por favor selecciona un día.'); return; }
  if(!sesion){  mostrarError('Por favor selecciona una sesión.'); return; }
  if(!nombre){  mostrarError('Por favor ingresa tu nombre.'); return; }
  if(!tel){     mostrarError('Por favor ingresa tu teléfono.'); return; }

  const precio = parseInt(sesion.dataset.precio);
  const slot   = sesion.dataset.slot;
  const diaStr = dia.dataset.full;

  // Guardar datos para WebPay
  window._reservaActual = { nombre, tel, dia: diaStr, slot, precio };

  // Rellenar modal
  document.getElementById('modal-sub').textContent       = diaStr+' · '+slot+' · '+nombre;
  document.getElementById('modal-total').textContent     = '$'+precio.toLocaleString('es-CL');
  document.getElementById('wp-monto-display').textContent= '$'+precio.toLocaleString('es-CL');

  // Reset estado WebPay
  const wpEstado = document.getElementById('webpay-estado');
  const wpBtn    = document.getElementById('btn-pagar-webpay');
  wpEstado.className='webpay-estado hidden'; wpEstado.textContent='';
  wpBtn.disabled=false;
  wpBtn.innerHTML='<svg viewBox="0 0 120 40" width="80" height="26" xmlns="http://www.w3.org/2000/svg"><rect width="120" height="40" rx="4" fill="#fff"/><text x="8" y="26" font-family="Arial" font-weight="bold" font-size="14" fill="#E8001C">Web</text><text x="42" y="26" font-family="Arial" font-weight="bold" font-size="14" fill="#002D62">pay</text><text x="74" y="26" font-family="Arial" font-weight="bold" font-size="10" fill="#002D62">PLUS</text></svg> Pagar con WebPay';

  // Links WhatsApp
  const msgComp = encodeURIComponent('✅ Hola Japo Bulder! Te envío mi comprobante de pago.\n'+'👤 Nombre: '+nombre+'\n'+'📅 Día: '+diaStr+'\n'+'🕐 Sesión: '+slot+'\n'+'💰 Monto: $'+precio.toLocaleString('es-CL'));
  document.getElementById('wa-comprobante').href = 'https://wa.me/56972510354?text='+msgComp;

  const msgDir = encodeURIComponent('¡Hola! Quiero reservar una sesión 🧗\n'+'👤 Nombre: '+nombre+'\n'+'📱 Teléfono: '+tel+'\n'+'📅 Día: '+diaStr+'\n'+'🕐 Sesión: '+slot+'\n'+'💰 Total: $'+precio.toLocaleString('es-CL'));
  document.getElementById('wa-directo').href = 'https://wa.me/56972510354?text='+msgDir;

  document.getElementById('modal-pago').classList.remove('hidden');
  document.body.style.overflow='hidden';
});

/* ── WebPay: iniciar pago ───────────────────────────────── */
document.getElementById('btn-pagar-webpay').addEventListener('click', async () => {
  const r = window._reservaActual; if(!r) return;
  const btn=document.getElementById('btn-pagar-webpay');
  const estado=document.getElementById('webpay-estado');
  btn.disabled=true; btn.textContent='⏳ Iniciando pago seguro...';
  estado.className='webpay-estado cargando'; estado.textContent='🔒 Conectando con Transbank...';
  estado.classList.remove('hidden');
  try {
    const res = await fetch('pagos/webpay_init.php',{
      method:'POST', headers:{'Content-Type':'application/json'},
      body: JSON.stringify({nombre:r.nombre,telefono:r.tel,dia:r.dia,slot:r.slot,monto:r.precio})
    });
    const data = await res.json();
    if(data.error){
      estado.className='webpay-estado error';
      estado.innerHTML=data.instrucciones
        ? '<strong>⚠️ WebPay no está activo aún</strong><br><br>'+data.instrucciones.map(i=>'• '+i).join('<br>')+'<br><br>Usa <strong>Transferencia</strong> o <strong>WhatsApp</strong> mientras tanto.'
        : '❌ '+(data.mensaje||'Error al conectar con Transbank.');
      btn.disabled=false; btn.textContent='⚠️ Reintentar';
    } else {
      estado.className='webpay-estado ok'; estado.textContent='✅ Redirigiendo a Transbank...';
      const form=document.createElement('form');
      form.method='POST'; form.action=data.url;
      const inp=document.createElement('input');
      inp.type='hidden'; inp.name='token_ws'; inp.value=data.token;
      form.appendChild(inp); document.body.appendChild(form); form.submit();
    }
  } catch(err){
    estado.className='webpay-estado error';
    estado.textContent='❌ Sin conexión al servidor. Usa transferencia o WhatsApp.';
    btn.disabled=false; btn.textContent='Pagar con WebPay';
  }
});

/* ── Retorno exitoso WebPay ─────────────────────────────── */
(()=>{
  const p=new URLSearchParams(location.search);
  const pago=p.get('pago'), orden=p.get('orden'), auth=p.get('auth'), waLink=p.get('wa');
  if(pago==='exitoso'&&orden){
    const box=document.createElement('div'); box.className='pago-exitoso';
    box.innerHTML=`<div class="pago-exitoso-box">
      <div class="pago-check">✅</div>
      <div class="pago-titulo">¡Pago Confirmado!</div>
      <p class="pago-detalle">Tu sesión en Japo Bulder está reservada.<br>Guarda este código como comprobante.</p>
      <div class="pago-codigo">Orden: <strong>${orden}</strong><br>Auth: <strong>${auth||'—'}</strong></div>
      ${waLink?`<a href="${decodeURIComponent(waLink)}" target="_blank" rel="noopener" class="btn btn-wa" style="display:flex;align-items:center;justify-content:center;gap:8px;margin-bottom:12px">📲 Recibir confirmación por WhatsApp</a>`:''}
      <button onclick="this.closest('.pago-exitoso').remove();history.replaceState({},'',location.pathname)" class="btn btn-or" style="width:100%;justify-content:center">Volver al inicio</button>
    </div>`;
    document.body.appendChild(box);
    history.replaceState({},'',location.pathname);
  }
  if(pago==='rechazado') mostrarError('Pago rechazado por Transbank. Intenta con otro método.');
  if(pago==='cancelado') mostrarError('Pago cancelado. Tu reserva no fue confirmada.');
})();

/* ── Cerrar modal ───────────────────────────────────── */
document.getElementById('modal-cerrar').addEventListener('click', cerrarModal);
document.getElementById('modal-pago').addEventListener('click',e=>{
  if(e.target===e.currentTarget) cerrarModal();
});
document.addEventListener('keydown',e=>{ if(e.key==='Escape') cerrarModal(); });

function cerrarModal(){
  document.getElementById('modal-pago').classList.add('hidden');
  document.body.style.overflow='';
}

/* ── Tabs de pago ───────────────────────────────────── */
document.querySelectorAll('.pay-tab').forEach(tab=>{
  tab.addEventListener('click',()=>{
    document.querySelectorAll('.pay-tab').forEach(t=>t.classList.remove('on'));
    document.querySelectorAll('.pay-content').forEach(c=>c.classList.add('hidden'));
    tab.classList.add('on');
    document.getElementById('tab-'+tab.dataset.tab).classList.remove('hidden');
  });
});

/* ── Menú hamburguesa ───────────────────────────────── */
const hbg = document.getElementById('hamburger');
const nmb = document.getElementById('nav-mobile');
hbg.addEventListener('click',()=>{
  hbg.classList.toggle('open');
  nmb.classList.toggle('open');
  document.body.style.overflow = nmb.classList.contains('open')?'hidden':'';
});
function cerrarMenu(){
  hbg.classList.remove('open');
  nmb.classList.remove('open');
  document.body.style.overflow='';
}
// Cerrar al hacer scroll
window.addEventListener('scroll',()=>{ if(nmb.classList.contains('open')) cerrarMenu(); },{passive:true});

/* ── Error helper ───────────────────────────────────── */
function mostrarError(msg){
  const el=document.createElement('div');
  el.style.cssText='position:fixed;bottom:32px;left:50%;transform:translateX(-50%);background:#c0392b;color:#fff;padding:14px 24px;border-radius:4px;font-size:13px;font-weight:700;letter-spacing:1px;z-index:999;box-shadow:0 4px 20px rgba(0,0,0,.4);animation:fadeIn .2s ease';
  el.textContent='⚠️  '+msg;
  document.body.appendChild(el);
  setTimeout(()=>el.remove(), 3000);
}

/* ══════════════════════════════════════════════════
   FORMULARIO DE CONTACTO
══════════════════════════════════════════════════ */
const formContacto = document.getElementById('form-contacto');

if (formContacto) {
  formContacto.addEventListener('submit', async (e) => {
    e.preventDefault();

    const btn    = document.getElementById('btn-contacto');
    const estado = document.getElementById('fc-estado');

    // Recoger valores
    const nombre   = document.getElementById('fc-nombre').value.trim();
    const email    = document.getElementById('fc-email').value.trim();
    const telefono = document.getElementById('fc-tel').value.trim();
    const asunto   = document.getElementById('fc-asunto').value;
    const mensaje  = document.getElementById('fc-mensaje').value.trim();

    // Validación básica
    if (!nombre || !email || !asunto || !mensaje) {
      mostrarEstadoForm('error', '⚠️ Por favor completa todos los campos requeridos.');
      return;
    }

    const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    if (!emailRegex.test(email)) {
      mostrarEstadoForm('error', '⚠️ El correo ingresado no es válido.');
      return;
    }

    // Enviar
    btn.disabled    = true;
    btn.textContent = 'Enviando...';
    mostrarEstadoForm('cargando', '📨 Enviando tu mensaje...');

    try {
      const res = await fetch('contacto/enviar.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ nombre, email, telefono, asunto, mensaje })
      });

      const data = await res.json();

      if (data.ok) {
        mostrarEstadoForm('ok', '✅ ¡Mensaje enviado! Te responderemos pronto.');
        formContacto.reset();
      } else {
        throw new Error(data.error || 'Error desconocido');
      }

    } catch (err) {
      // Sin servidor PHP: abrir WhatsApp como fallback
      const msgWA = encodeURIComponent(
        `Hola Japo Bulder, me contacto desde el sitio web:\n\n` +
        `👤 Nombre: ${nombre}\n` +
        `📧 Correo: ${email}\n` +
        `📌 Asunto: ${asunto}\n\n` +
        `💬 ${mensaje}`
      );
      mostrarEstadoForm(
        'ok',
        `✅ Sin servidor de correo activo. ` +
        `<a href="https://wa.me/56972510354?text=${msgWA}" target="_blank" rel="noopener" ` +
        `style="color:#25D366;font-weight:700;">Enviar por WhatsApp →</a>`
      );
    } finally {
      btn.disabled    = false;
      btn.textContent = 'Enviar mensaje →';
    }
  });
}

function mostrarEstadoForm(tipo, html) {
  const el = document.getElementById('fc-estado');
  el.className  = `fc-estado ${tipo}`;
  el.innerHTML  = html;
  el.classList.remove('hidden');
  el.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
}
