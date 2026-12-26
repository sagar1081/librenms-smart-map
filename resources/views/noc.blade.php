<style>
/* Smart Map V1.2 - NOC wallboard (kiosk view for TV screens). Active only with ?smart_wall=1 / ?smart_wall=overview */
body.nst-wall-body{overflow:hidden!important}
body.nst-wall-body .navbar,body.nst-wall-body #nst-interface-inventory,body.nst-wall-body footer,body.nst-wall-body #toast-container{display:none!important}
#smart-map-root.nst-wall{position:fixed!important;inset:0;z-index:1040;margin:0!important;border:0;border-radius:0;background:#0b1220}
#smart-map-root.nst-wall>.panel-heading,#smart-map-root.nst-wall #nst-navigation,#smart-map-root.nst-wall #nst-mini-panel,#smart-map-root.nst-wall #nst-compact-settings,
#smart-map-root.nst-wall #nst-compact-bottom,#smart-map-root.nst-wall #nst-live-status,#smart-map-root.nst-wall #nst-msg,#smart-map-root.nst-wall #nst-display-panel,
#smart-map-root.nst-wall #nst-trail,#smart-map-root.nst-wall #nst-compact-tools,#smart-map-root.nst-wall #nst-detail{display:none!important}
#nst-wall-bar{display:none}
#smart-map-root.nst-wall #nst-wall-bar{display:flex;align-items:center;gap:14px;height:56px;padding:0 14px;background:#111827;color:#e5e7eb;font:600 14px/1.2 system-ui,-apple-system,Segoe UI,Roboto,sans-serif;border-bottom:1px solid #1f2937}
#nst-wall-title{font-size:20px;color:#fff;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;max-width:28vw}
#nst-wall-rot{color:#94a3b8;font-weight:500;white-space:nowrap}
#nst-wall-chips{display:flex;gap:6px;flex:1;justify-content:center;flex-wrap:wrap}
.nst-chip{display:inline-flex;align-items:center;gap:6px;padding:5px 10px;border-radius:14px;background:#1f2937;font-size:14px;white-space:nowrap}
.nst-chip b{font-size:18px}.nst-chip i{width:10px;height:10px;border-radius:50%;display:inline-block}
.nst-chip.nst-hot{animation:nstWallPulse 1s ease-in-out infinite}
#nst-wall-clock{font-size:20px;color:#fff;font-variant-numeric:tabular-nums}
#nst-wall-age{font-weight:500;color:#94a3b8;white-space:nowrap}#nst-wall-age.nst-bad{color:#f87171}
#nst-wall-bar button{background:#1f2937;color:#e5e7eb;border:1px solid #334155;border-radius:6px;padding:5px 9px;font-size:14px;cursor:pointer}
#nst-wall-overview{display:none}
#smart-map-root.nst-wall.nst-wall-ov #nst-wall-overview{display:grid;position:absolute;inset:56px 0 0 0;z-index:20;padding:18px;gap:14px;grid-template-columns:repeat(auto-fill,minmax(300px,1fr));align-content:start;overflow:auto;background:#0b1220}
.nst-tile{border-radius:10px;padding:16px 18px;color:#fff;cursor:pointer;border:3px solid transparent;box-shadow:0 4px 18px #0006;min-height:130px;display:flex;flex-direction:column;gap:8px}
.nst-tile h3{margin:0;font-size:22px;line-height:1.2}.nst-tile .nst-tile-state{font-size:15px;font-weight:700;opacity:.95}
.nst-tile .nst-tile-n{font-size:14px;opacity:.9}.nst-tile.nst-hot{animation:nstWallPulse 1s ease-in-out infinite}
#smart-map-root.nst-wall #nst-canvas rect[stroke="#ef4444"],#smart-map-root.nst-wall #nst-canvas path[stroke="#991b1b"],#smart-map-root.nst-wall #nst-canvas path[stroke="#ef4444"]{animation:nstWallBlink 1.2s steps(2,start) infinite}
#nst-canvas .nst-alarm{animation:nstBadgePulse 1.4s ease-in-out infinite}@keyframes nstBadgePulse{50%{opacity:.6}}
@keyframes nstWallBlink{to{opacity:.25}}@keyframes nstWallPulse{50%{filter:brightness(1.45)}}
@media (prefers-reduced-motion:reduce){#smart-map-root.nst-wall *{animation:none!important}}
#nst-wall-setup{border:1px solid #cbd5e1;border-radius:8px;padding:0;width:min(520px,94vw);color:#273449;background:#fff;position:fixed;inset:0;margin:auto;height:fit-content;max-height:90vh;box-shadow:0 10px 40px #0005}
#nst-wall-setup::backdrop{background:#0f172a80}
#nst-wall-setup input[type=number]{border:1px solid #cbd5e1;border-radius:4px;padding:3px 6px;margin-left:6px}
#nst-wall-setup header{padding:12px 16px;border-bottom:1px solid #e2e8f0;font-weight:700}#nst-wall-setup .nst-ws-body{padding:12px 16px;max-height:60vh;overflow:auto}
#nst-wall-setup label{display:block;font-weight:500;margin:3px 0}#nst-wall-setup footer{padding:10px 16px;border-top:1px solid #e2e8f0;display:flex;gap:6px;justify-content:flex-end}
#nst-wall-setup input[type=text]{width:100%;font:12px ui-monospace,monospace;border:1px solid #cbd5e1;border-radius:4px;padding:4px 6px;margin-top:3px}
</style>
<script>
document.addEventListener('DOMContentLoaded',()=>{
const api=window.NSTSmartMap,map=document.getElementById('smart-map-root');if(!api||!map)return;
const q=new URLSearchParams(location.search),wall=q.get('smart_wall');
const el=(tag,attrs={},text)=>{const e=document.createElement(tag);for(const [k,v] of Object.entries(attrs))e.setAttribute(k,v);if(text!=null)e.textContent=text;return e;};
const STATES=['Down','Critical','Degraded','Warning','Unknown','Stale','Normal'];

/* ---- setup dialog (normal page): pick maps + interval, start or copy the TV URL ---- */
function wallUrl(ids,overview,interval){const u=new URL(location.href);for(const k of [...u.searchParams.keys()])if(k.startsWith('smart_'))u.searchParams.delete(k);
u.searchParams.set('smart_wall',overview?'overview':'1');if(ids.length)u.searchParams.set('smart_rotate',ids.join(','));u.searchParams.set('smart_interval',String(interval));return u.href;}
function setup(){let d=document.getElementById('nst-wall-setup');if(d)d.remove();d=el('dialog',{id:'nst-wall-setup','aria-label':'NOC wallboard'});
d.append(el('header',{},'NOC wallboard (TV / kiosk)'));const body=el('div',{class:'nst-ws-body'});d.append(body);
body.append(el('p',{},'Full-screen status view: maps rotate automatically, problems blink. Best opened with a read-only (viewer) account on the TV.'));
const checks=api.maps().map(m=>{const l=el('label');const c=el('input',{type:'checkbox'});c.checked=true;l.append(c,document.createTextNode(' '+m.name));body.append(l);return [c,m.id];});
const ov=el('label');const ovc=el('input',{type:'checkbox'});ovc.checked=true;ov.append(ovc,document.createTextNode(' Include the Overview page (status tile per map)'));body.append(ov);
const il=el('label',{},'Seconds per page ');const iv=el('input',{type:'number',min:'10',max:'3600',value:'60',style:'width:90px'});il.append(iv);body.append(il);
const ul=el('label',{},'TV URL (bookmark this):');const url=el('input',{type:'text',readonly:''});ul.append(url);body.append(ul);
const upd=()=>{url.value=wallUrl(checks.filter(([c])=>c.checked).map(([,id])=>id),ovc.checked,Math.max(10,Math.min(3600,Number(iv.value)||60)));};
for(const [c] of checks)c.onchange=upd;ovc.onchange=upd;iv.oninput=upd;upd();
const f=el('footer');const copy=el('button',{type:'button',class:'btn btn-default btn-sm'},'Copy URL');copy.onclick=()=>{url.select();navigator.clipboard?.writeText(url.value).catch(()=>{});copy.textContent='Copied';};
const go=el('button',{type:'button',class:'btn btn-primary btn-sm'},'Start wallboard');go.onclick=()=>{location.href=url.value;};
const close=el('button',{type:'button',class:'btn btn-default btn-sm'},'Close');close.onclick=()=>d.close();f.append(copy,close,go);d.append(f);document.body.append(d);d.showModal();}
if(!wall){const head=map.querySelector('.panel-heading');if(head){const b=el('button',{type:'button',id:'nst-wall-open',class:'btn btn-default btn-xs',title:'NOC wallboard (TV view)'},'▣ Wallboard');b.onclick=setup;
const place=()=>{const mode=document.getElementById('nst-mode');b.hidden=map.classList.contains('nst-edit');if(mode&&mode.parentElement===head)head.insertBefore(b,mode);else head.append(b);};place();new MutationObserver(()=>{b.hidden=map.classList.contains('nst-edit');}).observe(map,{attributes:true,attributeFilter:['class']});}return;}

/* ---- wallboard ---- */
if(api.editing())document.getElementById('nst-mode')?.click();
const known=new Set(api.maps().map(m=>m.id));
let ids=(q.get('smart_rotate')||'').split(',').filter(id=>known.has(id));if(!ids.length)ids=api.maps().map(m=>m.id);
if(!ids.every(api.ready)&&!q.get('smart_rotate')&&ids.length){const u=new URL(location.href);u.searchParams.set('smart_rotate',ids.join(','));location.replace(u.href);return;}
const pages=(wall==='overview'?['__overview']:[]).concat(ids);
const interval=Math.max(10,Math.min(3600,Number(q.get('smart_interval'))||60))*1000;
document.body.classList.add('nst-wall-body');map.classList.add('nst-wall');
const bar=el('div',{id:'nst-wall-bar',role:'status'});const title=el('div',{id:'nst-wall-title'}),rot=el('div',{id:'nst-wall-rot'}),chips=el('div',{id:'nst-wall-chips'}),age=el('div',{id:'nst-wall-age'}),clock=el('div',{id:'nst-wall-clock'});
const btn=(t,label,fn)=>{const b=el('button',{type:'button',title:label,'aria-label':label},t);b.onclick=fn;return b;};
const pauseB=btn('❚❚ Pause','Pause rotation (Space)',()=>togglePause());
bar.append(title,rot,chips,age,clock,btn('◀','Previous (←)',()=>go(idx-1)),pauseB,btn('▶','Next (→)',()=>go(idx+1)),btn('✕','Exit wallboard (Esc)',exit));
map.prepend(bar);
const ov=el('div',{id:'nst-wall-overview'});map.append(ov);
let idx=Math.max(0,pages.indexOf(api.current())),paused=false,nextAt=Date.now()+interval;
if(wall==='overview')idx=0;
function chip(label,n,color,hot){const c=el('span',{class:'nst-chip'+(hot?' nst-hot':'')});const dot=el('i');dot.style.background=color;c.append(dot,document.createTextNode(label+' '));c.append(el('b',{},String(n)));return c;}
function paintBar(){const page=pages[idx];const col=api.stateColor;let t;
if(page==='__overview'){title.textContent='NOC overview';t=api.rollupMany(ids);}else{title.textContent=api.maps().find(m=>m.id===page)?.name||'';const c=api.counts();t={devices:c.devices,down:c.devicesDown,counts:{...Object.fromEntries(STATES.map(s=>[s,0])),...c.links}};}
chips.replaceChildren(chip('Devices',t.devices,'#38bdf8'),chip('Down',t.down,col.Down,t.down>0));
for(const s of ['Down','Critical','Degraded','Warning'])if(t.counts[s])chips.append(chip(s==='Down'?'Links down':s,t.counts[s],col[s],s==='Down'||s==='Critical'));
chips.append(chip('OK links',t.counts.Normal||0,col.Normal));for(const s of ['Unknown','Stale'])if(t.counts[s])chips.append(chip(s,t.counts[s],col[s]));
rot.textContent=pages.length>1?(idx+1)+'/'+pages.length+(paused?' · paused':' · next '+Math.max(0,Math.ceil((nextAt-Date.now())/1000))+'s'):'';}
function paintAge(){const last=api.lastFetch(),fail=api.refreshFailed();const s=last?Math.round((Date.now()-last)/1000):null;
age.textContent=fail?'⚠ refresh failed':s==null?'waiting for data':'updated '+(s<60?s+'s':Math.round(s/60)+'m')+' ago';age.classList.toggle('nst-bad',fail||(s!=null&&s>120));
clock.textContent=new Date().toLocaleTimeString([], {hour:'2-digit',minute:'2-digit'});}
function paintOverview(){if(pages[idx]!=='__overview')return;ov.replaceChildren();
for(const id of ids){const r=api.rollup(id);if(!r)continue;const tile=el('div',{class:'nst-tile'+(r.state==='Down'||r.state==='Critical'?' nst-hot':''),role:'button',tabindex:'0'});
tile.style.background=r.state==='Normal'?'#166534':api.stateColor[r.state];tile.style.borderColor=r.state==='Normal'?'transparent':'#fff';if(r.state==='Warning')tile.style.color='#1f2937';
tile.append(el('h3',{},r.name),el('div',{class:'nst-tile-state'},r.state),el('div',{class:'nst-tile-n'},r.devices+(r.devices===1?' device':' devices')+(r.down?' · '+r.down+' down':'')+' · '+r.links+(r.links===1?' link':' links')),
el('div',{class:'nst-tile-n'},STATES.filter(s=>s!=='Normal'&&r.counts[s]).map(s=>r.counts[s]+' '+s.toLowerCase()).join(' · ')||'all links normal'));
const open=()=>{go(pages.indexOf(id));};tile.onclick=open;tile.onkeydown=e=>{if(e.key==='Enter')open();};ov.append(tile);}}
function show(){const page=pages[idx];map.classList.toggle('nst-wall-ov',page==='__overview');
if(page!=='__overview'&&page!==api.current())api.open(page);if(page!=='__overview')requestAnimationFrame(()=>requestAnimationFrame(api.fit));
nextAt=Date.now()+interval;paintOverview();paintBar();}
function go(i){idx=(i+pages.length)%pages.length;show();}
function togglePause(){paused=!paused;pauseB.textContent=paused?'▶ Resume':'❚❚ Pause';nextAt=Date.now()+interval;paintBar();}
function exit(){const u=new URL(location.href);for(const k of ['smart_wall','smart_rotate','smart_interval'])u.searchParams.delete(k);location.href=u.href;}
document.addEventListener('keydown',e=>{if(e.ctrlKey||e.metaKey||e.altKey)return;if(e.key===' '){e.preventDefault();togglePause();}else if(e.key==='ArrowRight')go(idx+1);else if(e.key==='ArrowLeft')go(idx-1);else if(e.key==='Escape')exit();});
document.addEventListener('nst-render',()=>{paintBar();paintOverview();});
setInterval(()=>{if(!paused&&pages.length>1&&Date.now()>=nextAt)go(idx+1);paintAge();paintBar();},1000);
setTimeout(()=>location.reload(),Math.max(3600000,Number(q.get('smart_reload_min')||180)*60000));   // pick up new maps / plugin updates
try{navigator.wakeLock?.request('screen').catch(()=>{});document.addEventListener('visibilitychange',()=>{if(!document.hidden)navigator.wakeLock?.request('screen').catch(()=>{});});}catch(e){}
show();paintAge();
});
</script>
