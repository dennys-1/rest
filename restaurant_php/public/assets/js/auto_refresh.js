// public/assets/js/auto_refresh.js
export function setupAutoRefresh({containerId, url, interval=5000, onAfterReplace=null}){
  let lastHtml = "";
  async function tick(){
    try{
      const r = await fetch(url, {cache:'no-store'});
      if(!r.ok){ return; }
      const html = await r.text();
      if(html && html !== lastHtml){
        lastHtml = html;
        const el = document.getElementById(containerId);
        if(el){ el.innerHTML = html; if(onAfterReplace) onAfterReplace(); }
      }
    }catch(e){}
  }
  tick();
  return setInterval(tick, interval);
}
