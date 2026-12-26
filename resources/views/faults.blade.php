<style>
/* Smart Map V1.3 - NOC fault center: every problem on the open map in one list, worst first */
/* V1.4 big map readability (semantic zoom, hover highlight, stale visibility) */
#nst-canvas.nst-low-detail .nst-nsub{display:none}
#nst-canvas.nst-low-detail .nst-nlabel{transform-box:fill-box;transform-origin:50% 0;transform:scale(max(1, var(--nst-ks,1) / var(--nst-ns,1)));paint-order:stroke;stroke:var(--nst-halo,#101827);stroke-width:4px;stroke-linejoin:round;font-weight:600}
#nst-canvas.nst-low-detail .nst-lpath{vector-effect:non-scaling-stroke}
#nst-canvas.nst-hovering g[data-a]:not(.nst-hl),#nst-canvas.nst-hovering g[data-nst-id]:not(.nst-hl){opacity:.13;transition:opacity .15s}
#nst-canvas.nst-hovering g.nst-hl .nst-cap-label,#nst-canvas.nst-hovering g.nst-hl .nst-nsub{display:inline}
#nst-canvas.nst-low-detail .nst-cap-label>*{transform-box:fill-box;transform-origin:center;transform:scale(min(5, var(--nst-ks,1) * 1.1))}
#nst-canvas.nst-low-detail.nst-hovering g.nst-hl .nst-cap-label>*{transform:scale(min(4, var(--nst-ks,1)))}
#nst-canvas.nst-clean g[data-a]:hover .nst-lpath{filter:drop-shadow(0 0 4px #e2e8f0)}
#nst-canvas g[data-a]:hover .nst-cap-label.nst-lhide{display:inline}
#nst-link-tip{position:fixed;z-index:3000;max-width:430px;min-width:260px;background:#0f172af5;color:#e2e8f0;border:1px solid #334155;border-radius:8px;padding:9px 11px;box-shadow:0 8px 28px #0008;font:12.5px/1.4 system-ui,-apple-system,'Segoe UI',Roboto,sans-serif;pointer-events:none}
#nst-link-tip .t{font-weight:700;font-size:13.5px;color:#f8fafc;margin-bottom:3px}#nst-link-tip .s{display:flex;align-items:center;gap:6px;color:#cbd5e1;margin-bottom:6px}
#nst-link-tip .s i{width:9px;height:9px;border-radius:50%;display:inline-block}#nst-link-tip .e{border-top:1px solid #1f2937;padding:5px 0}
#nst-link-tip .n{font-weight:600;color:#f1f5f9}#nst-link-tip .r{display:flex;gap:12px;flex-wrap:wrap}#nst-link-tip .rx{color:#fbbf24}#nst-link-tip .tx{color:#38bdf8}
#nst-link-tip .m{color:#94a3b8}#nst-link-tip .o{color:#a7f3d0;font-size:11.5px}#nst-link-tip .w{color:#fca5a5;font-size:11.5px}#nst-link-tip .f{color:#64748b;font-size:11px;margin-top:4px}
#nst-canvas.nst-hovering g[data-a].nst-hl .nst-lpath{vector-effect:non-scaling-stroke;filter:drop-shadow(0 0 3px #e2e8f0)}
#nst-canvas g[data-nst-dev=stale] rect[width="104"]{stroke:#64748b!important;stroke-dasharray:6 4}
#nst-canvas g[data-nst-dev=stale]{opacity:.75}
#smart-map-root.nst-monitor #nst-workspace:has(#nst-detail:not(:empty)) #nst-faults{right:calc(clamp(250px,23vw,340px) + 70px)}
#nst-stale-banner{position:absolute;left:50%;bottom:18px;transform:translateX(-50%);z-index:13;max-width:min(620px,60%);background:#334155f2;color:#f1f5f9;border:1px solid #64748b;border-radius:8px;padding:7px 14px;font:600 13px/1.35 system-ui,-apple-system,Segoe UI,Roboto,sans-serif;text-align:center;box-shadow:0 4px 16px #0006;pointer-events:none}
#smart-map-root.nst-edit #nst-stale-banner{display:none}
/* V1.5.10: no status boxes in Monitor mode unless they report a problem */
#smart-map-root.nst-monitor #nst-msg:not(.nst-st-err),body:has(#smart-map-root.nst-monitor) #nst-live-status:not(.nst-st-err){display:none!important}
#smart-map-root.nst-monitor #nst-msg.nst-st-err,body:has(#smart-map-root.nst-monitor) #nst-live-status.nst-st-err{color:#fff!important;background:#b91c1c!important;border-color:#7f1d1d!important}
/* V1.5.6 lighter Edit mode */
#smart-map-root.nst-edit #nst-canvas .nst-traffic-detail{display:none}#smart-map-root.nst-edit #nst-canvas g[data-a]:hover .nst-traffic-detail{display:inline}
#nst-canvas g.nst-picked .nst-symi{filter:drop-shadow(0 0 5px #38bdf8) drop-shadow(0 0 9px #38bdf8)}
#nst-canvas g.nst-picked .nst-nlabel{fill:#38bdf8}
#nst-canvas .nst-rubber{stroke:#38bdf8;stroke-width:2px;stroke-dasharray:6 5;vector-effect:non-scaling-stroke}
/* V1.5 clean NOC style (Monitor mode) */
#nst-canvas text{font-family:system-ui,-apple-system,'Segoe UI',Roboto,Arial,sans-serif}
#nst-canvas .nst-sym{display:none}#nst-canvas.nst-clean .nst-sym{display:inline}
#nst-canvas.nst-clean g.nst-builtin>g[pointer-events="none"]:not(.nst-sym):not(.nst-alert-badge){display:none}
#nst-canvas.nst-clean g.nst-builtin>rect[width="104"]{fill:transparent!important;stroke:none!important}
#nst-canvas.nst-clean .nst-sdot{fill:#22c55e;stroke:var(--nst-halo,#101827);stroke-width:2px}
#nst-canvas.nst-clean g[data-nst-dev=down] .nst-sdot{fill:#ef4444}#nst-canvas.nst-clean g[data-nst-dev=stale] .nst-sdot{fill:#94a3b8}
#nst-canvas.nst-clean g[data-nst-dev=stale]{opacity:1}
#nst-canvas.nst-clean g[data-nst-dev=down] .nst-symi{animation:nstDownPulse 1.6s ease-in-out infinite}@keyframes nstDownPulse{50%{opacity:.55}}
#nst-canvas.nst-clean .nst-nlabel{font-size:12px;font-weight:600;transform:translateY(-14px)}
#nst-canvas.nst-clean .nst-nsub{font-size:10.5px;font-weight:400;fill:#94a3b8}
#nst-canvas.nst-clean .nst-lpath{stroke-width:2.5px;vector-effect:non-scaling-stroke}#nst-canvas.nst-clean g[data-cap=s] .nst-lpath{stroke-width:1.5px}#nst-canvas.nst-clean g[data-cap=m] .nst-lpath{stroke-width:2.5px}#nst-canvas.nst-clean g[data-cap=l] .nst-lpath{stroke-width:3.5px}#nst-canvas.nst-clean g[data-cap=xl] .nst-lpath{stroke-width:4.5px}#nst-canvas.nst-clean g[data-cap=xxl] .nst-lpath{stroke-width:6.5px}
#nst-canvas.nst-clean g[data-nst-state=Stale] .nst-lpath,#nst-canvas.nst-clean g[data-nst-state=Unknown] .nst-lpath{stroke:#94a3b8;stroke-dasharray:1.5 4;stroke-linecap:round}
#nst-canvas.nst-clean g[data-nst-state=Down] .nst-lpath{stroke:#ef4444;stroke-dasharray:7 4}
#nst-canvas.nst-clean .nst-cap-label rect{fill:var(--nst-halo,#101827);stroke:none}#nst-canvas.nst-clean .nst-cap-label text{fill:#94a3b8}

#nst-canvas.nst-low-detail .nst-symi{transform-box:fill-box;transform-origin:center;transform:scale(max(1, var(--nst-ks,1) / var(--nst-ns,1)))}
#nst-canvas.nst-low-detail .nst-break{transform-box:fill-box}
#nst-canvas.nst-clean.nst-low-detail .nst-nlabel{transform:translateY(max(-14px, calc(20px * max(1, var(--nst-ks,1) / var(--nst-ns,1)) - 29px))) scale(max(1, var(--nst-ks,1) / var(--nst-ns,1)))!important}
#nst-canvas .nst-lhide{display:none}#nst-canvas g.nst-hl .nst-lhide{display:inline}
#nst-canvas.nst-clean g[data-nst-state=Stale] .nst-traffic-detail,#nst-canvas.nst-clean g[data-nst-state=Unknown] .nst-traffic-detail,#nst-canvas.nst-clean g[data-nst-state=Down] .nst-traffic-detail{display:none}
#nst-stale-banner{top:10px;bottom:auto!important;background:#fffbeb!important;color:#78350f!important;border:1px solid #f59e0b!important;font-weight:500!important}
#nst-stale-banner b{display:block;font-weight:700}
#nst-faults{position:absolute;right:10px;top:52px;z-index:14;width:min(330px,34vw);max-height:calc(100% - 110px);display:flex;flex-direction:column;background:#0f172af2;color:#e5e7eb;border:1px solid #334155;border-radius:8px;box-shadow:0 6px 24px #0007;font:13px/1.35 system-ui,-apple-system,Segoe UI,Roboto,sans-serif}
#nst-faults.nst-collapsed{max-height:none;width:auto;max-width:min(330px,34vw)}#nst-faults.nst-collapsed .nst-fl-head{padding:3px 7px;gap:4px}#nst-faults.nst-collapsed .nst-fl-head b{font-size:13px;color:#fbbf24}#nst-faults.nst-collapsed .nst-fl-pill{min-width:18px;text-align:center;padding:0 5px}#nst-faults.nst-collapsed .nst-fl-sp{display:none}#nst-faults.nst-collapsed .nst-fl-list,#nst-faults.nst-collapsed .nst-fl-tools{display:none}
#smart-map-root.nst-edit #nst-faults{display:none}
.nst-fl-head{display:flex;align-items:center;gap:5px;padding:4px 8px;cursor:pointer;user-select:none;border-bottom:1px solid #1f2937}
.nst-fl-head b{font-size:12.5px}.nst-fl-pill{border-radius:9px;padding:0 6px;font-weight:700;font-size:11px;line-height:17px;color:#fff;white-space:nowrap}#nst-faults{font-size:12px}.nst-fl-item{padding:5px 8px!important}.nst-fl-tools label{font-size:11px!important}
.nst-fl-head .nst-fl-sp{flex:1}.nst-fl-tools{display:flex;gap:6px;padding:6px 10px;border-bottom:1px solid #1f2937;flex-wrap:wrap}
.nst-fl-tools label{font-weight:500;font-size:12px;display:flex;align-items:center;gap:4px;margin:0;color:#cbd5e1}
.nst-fl-list{overflow:auto;padding:4px 0}
.nst-fl-item{display:grid;grid-template-columns:10px 1fr;gap:2px 9px;padding:7px 10px;border-left:4px solid transparent;cursor:pointer}
.nst-fl-item:hover{background:#1e293b}.nst-fl-item i{width:10px;height:10px;border-radius:50%;margin-top:4px}
.nst-fl-item .t{font-weight:600;color:#f8fafc;overflow:hidden;text-overflow:ellipsis}.nst-fl-item .d{grid-column:2;color:#cbd5e1;font-size:12px}
.nst-fl-item .m{grid-column:2;color:#94a3b8;font-size:11px}.nst-fl-new{background:#2563eb;color:#fff;border-radius:4px;padding:0 5px;font-size:10px;font-weight:700;margin-left:6px}
.nst-fl-item.nst-ack{opacity:.6}.nst-fl-empty{padding:14px 12px;color:#86efac;font-weight:600}
#smart-map-root.nst-fault-focus #nst-canvas g[data-nst-state=Normal],#smart-map-root.nst-fault-focus #nst-canvas g[data-nst-state=Stale],#smart-map-root.nst-fault-focus #nst-canvas g[data-nst-dev=ok]{opacity:.15;transition:opacity .3s}
#nst-canvas .nst-flash{animation:nstFlash 1s ease-out 3}@keyframes nstFlash{from{stroke-opacity:1;stroke-width:10}to{stroke-opacity:0;stroke-width:1}}
#smart-map-root.nst-wall #nst-faults{top:66px;width:min(440px,30vw);max-height:calc(100% - 80px);font-size:15px}
#smart-map-root.nst-wall #nst-faults .nst-fl-item .d{font-size:14px}
</style>
<script>
document.addEventListener('DOMContentLoaded',()=>{
const api=window.NSTSmartMap,map=document.getElementById('smart-map-root'),work=document.getElementById('nst-workspace');if(!api||!api.faults||!map||!work)return;
const COLOR={Down:'#dc2626',Critical:'#ef4444',Degraded:'#f97316',Warning:'#eab308',Alert:'#f59e0b',Unknown:'#94a3b8',Stale:'#64748b'};
const KEY='SmartMap:faults';let pref={open:true,focus:false,sound:false,acked:true};try{Object.assign(pref,JSON.parse(localStorage.getItem(KEY)||'{}'));}catch(e){}
const store=()=>{try{localStorage.setItem(KEY,JSON.stringify(pref));}catch(e){}};
const seen=new Map();try{for(const [k,v] of Object.entries(JSON.parse(sessionStorage.getItem(KEY+':seen')||'{}')))seen.set(k,v);}catch(e){}
const mk=(t,a={},x)=>{const e=document.createElement(t);for(const [k,v] of Object.entries(a))e.setAttribute(k,v);if(x!=null)e.textContent=x;return e;};
const box=mk('section',{id:'nst-faults','aria-label':'Faults'});const head=mk('div',{class:'nst-fl-head',role:'button',tabindex:'0','aria-expanded':'true'});
const title=mk('b',{},'Faults'),pills=mk('span'),sp=mk('span',{class:'nst-fl-sp'}),caret=mk('span',{},'▾');head.append(title,pills,sp,caret);
const tools=mk('div',{class:'nst-fl-tools'});const opt=(k,label)=>{const l=mk('label');const c=mk('input',{type:'checkbox'});c.checked=!!pref[k];c.onchange=()=>{pref[k]=c.checked;store();if(k==='sound'&&c.checked)beep(660,.08);paint();};l.append(c,document.createTextNode(label));tools.append(l);};
opt('focus','Focus faults (dim healthy)');opt('acked','Show acknowledged');opt('sound','Sound on new Down/Critical');
const list=mk('div',{class:'nst-fl-list',role:'list'});box.append(head,tools,list);work.append(box);
const banner=mk('div',{id:'nst-stale-banner',role:'status'});banner.hidden=true;work.append(banner);
head.onclick=()=>{pref.open=!pref.open;store();paint();};head.onkeydown=e=>{if(e.key==='Enter'||e.key===' '){e.preventDefault();head.click();}};
let ac=null;function beep(f,d){try{ac=ac||new (window.AudioContext||window.webkitAudioContext)();const o=ac.createOscillator(),g=ac.createGain();o.frequency.value=f;g.gain.value=.08;o.connect(g);g.connect(ac.destination);o.start();o.stop(ac.currentTime+d);}catch(e){}}
function age(v){if(!v)return '';const t=Date.parse(String(v).includes('T')?v:String(v).replace(' ','T'));if(!Number.isFinite(t))return '';const s=Math.max(0,(Date.now()-t)/1000);return s<90?Math.round(s)+' s':s<5400?Math.round(s/60)+' min':s<172800?Math.round(s/3600)+' h':Math.round(s/86400)+' d';}
let lastKeys=null;
function place(){title.title='Faults';title.textContent=pref.open?'Faults':(pills.textContent.trim()==='all OK'?'✓':'⚠');title.style.color=pref.open?'':(pills.textContent.trim()==='all OK'?'#4ade80':'');const z=document.getElementById('nst-zoom-label');const bar=z&&z.closest('div,nav,section');if(pref.open||!bar||map.classList.contains('nst-wall')||map.classList.contains('nst-edit')){box.style.top='';box.style.right='';return;}const w=work.getBoundingClientRect(),r=bar.getBoundingClientRect();if(!r.width){box.style.top='';box.style.right='';return;}box.style.top=Math.round(r.top-w.top+(r.height-box.offsetHeight)/2)+'px';box.style.right=Math.round(w.right-r.left+8)+'px';}window.addEventListener('resize',()=>place());
function paint(){map.classList.toggle('nst-fault-focus',!!pref.focus&&!map.classList.contains('nst-edit'));box.classList.toggle('nst-collapsed',!pref.open);head.setAttribute('aria-expanded',String(!!pref.open));caret.textContent=pref.open?'▾':'▸';
let all=api.faults();const items=pref.acked?all:all.filter(f=>!f.ack);
const counts={};for(const f of all)if(f.sev!=='Stale')counts[f.sev]=(counts[f.sev]||0)+1;
pills.replaceChildren();const order=['Down','Critical','Degraded','Warning','Alert'];let any=false;
for(const s of order)if(counts[s]){any=true;const full=counts[s]+' '+(s==='Alert'?'alert'+(counts[s]>1?'s':''):s.toLowerCase());const p=mk('span',{class:'nst-fl-pill',title:full},pref.open?full:String(counts[s]));p.style.background=COLOR[s];if(s==='Warning')p.style.color='#1f2937';pills.append(p,document.createTextNode(' '));}
const st=all.find(f=>f.sev==='Stale');
if(st){const n=parseInt(st.title,10)||0;const p=mk('span',{class:'nst-fl-pill',title:n+' stale - devices with old data'},pref.open?n+' stale':String(n));p.style.background=COLOR.Stale;pills.append(p);}
if(!any&&!st){const p=mk('span',{class:'nst-fl-pill'},'all OK');p.style.background='#15803d';pills.append(p);}place();
const ls=all.linkStale||0,lt=all.linkTotal||0;banner.hidden=!((lt&&ls/lt>=.25)||(st&&st.share>=.5));if(!banner.hidden){banner.replaceChildren(mk('b',{},ls?'⚠ No recent data for '+ls+' of '+lt+' link'+(lt===1?'':'s'):'⚠ No recent data for '+(parseInt(st.title,10)||0)+' devices'),document.createTextNode('Dotted links may show out-of-date traffic and status'+(all.lastPoll?' · last LibreNMS poll '+age(new Date(all.lastPoll).toISOString())+' ago':'')));}
const now=Date.now();const keys=new Set(items.map(f=>f.key));
if(lastKeys&&pref.sound&&items.some(f=>!lastKeys.has(f.key)&&(f.sev==='Down'||f.sev==='Critical')&&!f.ack))beep(880,.25);
lastKeys=keys;for(const f of items)if(!seen.has(f.key))seen.set(f.key,now);for(const k of [...seen.keys()])if(!keys.has(k))seen.delete(k);
try{sessionStorage.setItem(KEY+':seen',JSON.stringify(Object.fromEntries(seen)));}catch(e){}
if(!pref.open)return;list.replaceChildren();
if(!items.length){list.append(mk('div',{class:'nst-fl-empty'},'✓ No faults on this map'));return;}
for(const f of items.slice(0,300)){const row=mk('div',{class:'nst-fl-item'+(f.ack?' nst-ack':''),role:'listitem',tabindex:'0',title:'Show on map'});row.style.borderLeftColor=COLOR[f.sev]||'#64748b';
const dot=mk('i');dot.style.background=COLOR[f.sev]||'#64748b';const t=mk('div',{class:'t'},(f.alert?'🔔 ':'')+f.title);
const s0=seen.get(f.key);if(s0&&now-s0<300000&&f.sev!=='Stale')t.append(mk('span',{class:'nst-fl-new'},'NEW'));
row.append(dot,t,mk('div',{class:'d'},f.detail||''),mk('div',{class:'m'},[f.sev,f.ports,f.since?age(f.since)+' ago':''].filter(Boolean).join(' · ')));
const go=()=>api.focus(f);row.onclick=go;row.onkeydown=e=>{if(e.key==='Enter')go();};list.append(row);}}
// first paint: everything already present counts as seen at page load (no NEW tags on load)
for(const f of api.faults())if(!seen.has(f.key))seen.set(f.key,0);
document.addEventListener('nst-render',paint);setInterval(paint,30000);paint();
});
</script>
