// public/assets/js/sound_prefs.js
const DEFAULTS = { type:'beep', vol:0.7, muted:false };
function key(k, role){ return `sound.${role}.${k}`; }
export function getPrefs(role='mozo'){
  const type = localStorage.getItem(key('type', role)) || DEFAULTS.type;
  const vol  = parseFloat(localStorage.getItem(key('vol', role)) || DEFAULTS.vol);
  const muted = (localStorage.getItem(key('muted', role)) === 'true') ? true : false;
  return {type, vol, muted};
}
export function setPrefs({type, vol, muted}, role='mozo'){
  if(type!=null) localStorage.setItem(key('type', role), type);
  if(vol!=null) localStorage.setItem(key('vol', role), String(vol));
  if(muted!=null) localStorage.setItem(key('muted', role), String(!!muted));
}
function tone(ctx, f=800, t=0, d=0.18, vol=0.5){
  const o=ctx.createOscillator(), g=ctx.createGain();
  o.type='square'; o.frequency.value=f; o.connect(g); g.connect(ctx.destination);
  g.gain.setValueAtTime(0.0001, t);
  g.gain.exponentialRampToValueAtTime(Math.max(0.0002, vol), t+0.02);
  o.start(t);
  g.gain.exponentialRampToValueAtTime(0.0001, t+d);
  o.stop(t+d+0.02);
}
function ding(ctx, t=0, vol=0.5){
  tone(ctx, 660, t, 0.15, vol*0.9);
  tone(ctx, 990, t+0.2, 0.15, vol*0.9);
}
export function playAlert(role='mozo', variant='incoming'){
  const prefs = getPrefs(role); if(prefs.muted) return;
  try{
    const ctx = new (window.AudioContext||window.webkitAudioContext)();
    const now = ctx.currentTime;
    if(prefs.type==='ding'){
      if(variant==='ready'){ ding(ctx, now, prefs.vol); ding(ctx, now+0.35, prefs.vol); ding(ctx, now+0.7, prefs.vol); }
      else { ding(ctx, now, prefs.vol); ding(ctx, now+0.35, prefs.vol); }
    }else{
      if(variant==='ready'){ tone(ctx,760,now,0.18,prefs.vol); tone(ctx,990,now+0.25,0.18,prefs.vol); tone(ctx,1200,now+0.5,0.18,prefs.vol); }
      else { tone(ctx,760,now,0.18,prefs.vol); tone(ctx,990,now+0.25,0.18,prefs.vol); }
    }
  }catch(e){}
}
export function attachSoundWidget(role='mozo'){
  const prefs = getPrefs(role);
  const wrap = document.createElement('div');
  wrap.style.cssText='position:fixed;right:12px;bottom:12px;background:#10151b;border:1px solid #263341;border-radius:14px;padding:10px 12px;color:#dbe7f3;font-size:12px;z-index:9999;box-shadow:0 4px 16px rgba(0,0,0,.35)';
  wrap.innerHTML=`
    <div style="display:flex;align-items:center;gap:8px;margin-bottom:6px">
      <strong>Sonido (${role})</strong>
      <label style="display:flex;align-items:center;gap:6px"><input type="checkbox" id="sndMute"> Silencio</label>
    </div>
    <div style="display:flex;gap:8px;align-items:center;margin-bottom:6px">
      <span>Tipo</span>
      <select id="sndType"><option value="beep">Beep</option><option value="ding">Ding</option></select>
      <span>Vol</span>
      <input id="sndVol" type="range" min="0" max="1" step="0.05" style="width:90px">
      <button id="sndTest" class="btn small" style="padding:2px 8px">Probar</button>
    </div>`;
  document.body.appendChild(wrap);
  const sel=wrap.querySelector('#sndType'), rng=wrap.querySelector('#sndVol'), chk=wrap.querySelector('#sndMute');
  sel.value=prefs.type; rng.value=prefs.vol; chk.checked=prefs.muted;
  sel.onchange=()=>setPrefs({type:sel.value},role);
  rng.oninput=()=>setPrefs({vol:parseFloat(rng.value)},role);
  chk.onchange=()=>setPrefs({muted:chk.checked},role);
  wrap.querySelector('#sndTest').onclick=()=>playAlert(role,'incoming');
}
