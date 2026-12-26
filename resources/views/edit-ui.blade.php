<style>
/* Smart Map V0.9E.4 — compact edit layout. Scoped to .nst-edit (plugin admin in edit mode); monitor mode is untouched. */
#smart-map-root.nst-edit{margin-bottom:0}
#smart-map-root.nst-edit>.panel-heading{padding:4px 8px;gap:3px;min-height:36px}
#smart-map-root.nst-edit>.panel-heading>strong{font-size:13px;margin-right:auto}
#smart-map-root.nst-edit>.panel-heading .btn{padding:2px 9px;margin:1px!important}
#smart-map-root.nst-edit #nst-save{background:#2563eb;border-color:#1d4ed8;color:#fff;font-weight:600}
#smart-map-root.nst-edit #nst-multi-tools{padding:3px 8px!important;gap:2px!important;background:#f8fafc;border-bottom:1px solid #e2e8f0;font-size:12px}
#smart-map-root.nst-edit #nst-multi-tools .btn{padding:1px 7px;margin:0!important}
#smart-map-root.nst-edit #nst-multi-count{color:#475569;margin-right:6px}
#smart-map-root.nst-edit>.panel-body{padding:5px 8px 8px!important;display:flex;flex-wrap:wrap;align-items:center;gap:4px 12px}
#smart-map-root.nst-edit>.panel-body>div:first-child,#smart-map-root.nst-edit #nst-link-tools,#smart-map-root.nst-edit #nst-link-tools+div{margin:0!important;display:flex;flex-wrap:wrap;align-items:center;gap:3px}
#smart-map-root.nst-edit>.panel-body .form-control{height:28px;padding:2px 6px;font-size:12px}
#smart-map-root.nst-edit>.panel-body>div:first-child>button,#smart-map-root.nst-edit #nst-link-tools+div>button{border:1px solid #cbd5e1;border-radius:4px;background:#fff;color:#273449;padding:3px 8px;font-size:12px;margin:0!important}
#smart-map-root.nst-edit #nst-link-tools .btn{padding:3px 10px;font-size:12px;margin:0!important}
#smart-map-root.nst-edit #nst-maps{width:200px!important}
#smart-map-root.nst-edit #nst-a,#smart-map-root.nst-edit #nst-b{width:clamp(170px,18vw,260px)!important}
#smart-map-root.nst-edit #nst-cap-label{font-weight:400;font-size:12px;margin:0}
#smart-map-root.nst-edit #nst-cap{height:26px;border:1px solid #cbd5e1;border-radius:4px;padding:2px 6px;background:#fff;color:#273449}
#smart-map-root.nst-edit #nst-display-toggle{margin-left:0!important}
#smart-map-root.nst-edit #nst-msg{font-size:12px;color:#475569}
/* zoom / fit / fullscreen live in the floating canvas toolbar while editing */
#smart-map-root.nst-edit #nst-link-tools+div>#nst-zoom-in,#smart-map-root.nst-edit #nst-link-tools+div>#nst-zoom-out,#smart-map-root.nst-edit #nst-link-tools+div>#nst-zoom-label,#smart-map-root.nst-edit #nst-link-tools+div>#nst-fit,#smart-map-root.nst-edit #nst-link-tools+div>#nst-full{display:none!important}
#smart-map-root.nst-edit #nst-help{display:none;flex-basis:100%;margin:0;font-size:12px;color:#475569;background:#f1f5f9;border-radius:4px;padding:6px 8px}
#smart-map-root.nst-edit.nst-e4-help #nst-help{display:block}
#smart-map-root.nst-edit #nst-health{display:none!important}
#smart-map-root.nst-edit.nst-e4-health #nst-health{display:flex!important;flex-basis:100%;margin:0!important;font-size:12px}
#smart-map-root.nst-edit #nst-workspace{flex-basis:100%;position:relative;margin:0!important;gap:0!important;height:var(--nst-edit-height,70vh);overflow:hidden}
#smart-map-root.nst-edit #nst-workspace>div:not([id]){flex:1 1 100%;min-width:0}
#smart-map-root.nst-edit #nst-canvas{height:var(--nst-edit-height,70vh)!important;margin:0!important;border-radius:6px;display:block}
#smart-map-root.nst-edit #nst-sidebar{position:absolute;left:8px;top:52px;bottom:8px;width:250px!important;max-height:none!important;z-index:8;box-shadow:0 4px 16px #0003;border:1px solid #cbd5e1;font-size:12px}
#smart-map-root.nst-edit #nst-sidebar button{font-size:12px;margin:2px!important}
#smart-map-root.nst-edit.nst-e4-noinv #nst-sidebar{display:none!important}
#smart-map-root.nst-edit #nst-detail:not(:empty){position:absolute;right:8px;top:52px;width:clamp(260px,24vw,340px)!important;max-height:calc(var(--nst-edit-height,70vh) - 60px)!important;z-index:8;background:#fff;color:#273449;border:1px solid #cbd5e1;border-radius:6px;box-shadow:0 4px 16px #0003;resize:none}
#smart-map-root.nst-edit.nst-e4-noprops #nst-detail{display:none!important}
#nst-e4-float{display:none}
#smart-map-root.nst-edit #nst-e4-float{display:flex;position:absolute;top:8px;left:50%;transform:translateX(-50%);z-index:9;gap:2px;align-items:center;background:#fff;color:#273449;border:1px solid #cbd5e1;border-radius:8px;padding:3px;box-shadow:0 2px 10px #0002;white-space:nowrap;max-width:calc(100% - 16px);overflow-x:auto}
#nst-e4-float button{border:0;background:transparent;color:#273449;border-radius:4px;padding:4px 8px;font-size:12px;margin:0!important;line-height:18px}
#nst-e4-float button:hover{background:#e2e8f0}
#nst-e4-float button[aria-pressed=true]{background:#dbeafe;color:#1d4ed8}
#nst-e4-float .nst-e4-sep{width:1px;align-self:stretch;background:#e2e8f0;margin:2px 3px}
#nst-e4-zoom{min-width:44px;text-align:center;font-size:12px;color:#475569}
#smart-map-root.nst-edit.nst-e4-max>.panel-body>:not(#nst-workspace),#smart-map-root.nst-edit.nst-e4-max #nst-multi-tools{display:none!important}
#smart-map-root.nst-edit.nst-e4-max>.panel-body{padding:4px!important}
#smart-map-root.nst-edit .nst-resize-handle:hover{fill:#bfdbfe}
@media(max-width:900px){#smart-map-root.nst-edit #nst-sidebar{width:min(250px,70vw)!important}#smart-map-root.nst-edit #nst-detail:not(:empty){width:min(320px,80vw)!important}}
</style>
<script>
document.addEventListener('DOMContentLoaded',()=>{
const get=id=>document.getElementById(id),map=get('smart-map-root'),work=get('nst-workspace'),detail=get('nst-detail');
if(!map||!work||!detail||!get('nst-canvas'))return;
const prefKey='SmartMap:e4ui';let pref={inv:true,props:true,help:false,health:false};
try{const v=JSON.parse(localStorage.getItem(prefKey)||'{}');for(const k of Object.keys(pref))if(typeof v[k]==='boolean')pref[k]=v[k];}catch(e){}
let maxed=false;
const bar=document.createElement('div');bar.id='nst-e4-float';bar.setAttribute('role','toolbar');bar.setAttribute('aria-label','Canvas tools');work.append(bar);
const buttons={};
function btn(id,text,title,fn,toggle){const b=document.createElement('button');b.type='button';b.textContent=text;b.title=title;b.setAttribute('aria-label',title);b.onclick=fn;if(toggle)b.setAttribute('aria-pressed','false');bar.append(b);buttons[id]=b;return b;}
const sep=()=>{const s=document.createElement('span');s.className='nst-e4-sep';bar.append(s);};
const press=id=>get(id)?.click();
btn('inv','☰ Inventory','Device inventory (I)',()=>set('inv',!pref.inv),true);sep();
btn('out','−','Zoom out',()=>press('nst-zoom-out'));
const zoom=document.createElement('span');zoom.id='nst-e4-zoom';bar.append(zoom);
btn('in','+','Zoom in',()=>press('nst-zoom-in'));
btn('fit','Fit','Fit to screen',()=>press('nst-fit'));sep();
btn('max','⤢ Maximize','Maximize canvas (M, Esc to exit)',()=>maximize(!maxed),true);
btn('full','⛶','Fullscreen',()=>press('nst-full'));sep();
btn('props','Properties ▤','Properties panel (P)',()=>set('props',!pref.props),true);
btn('health','Health','Health summary',()=>set('health',!pref.health),true);
btn('help','?','Editing help (H)',()=>set('help',!pref.help),true);
const zl=get('nst-zoom-label');function syncZoom(){zoom.textContent=(zl?.textContent||'').replace(/^Zoom:\s*/i,'')||'—';}
if(zl)new MutationObserver(syncZoom).observe(zl,{childList:true,characterData:true,subtree:true});syncZoom();
function store(){try{localStorage.setItem(prefKey,JSON.stringify(pref));}catch(e){}}
function apply(){const inv=maxed?false:pref.inv,props=pref.props;map.classList.toggle('nst-e4-noinv',!inv);map.classList.toggle('nst-e4-noprops',!props);map.classList.toggle('nst-e4-help',pref.help&&!maxed);map.classList.toggle('nst-e4-health',pref.health&&!maxed);map.classList.toggle('nst-e4-max',maxed);
for(const [k,on] of [['inv',inv],['props',props],['help',pref.help],['health',pref.health],['max',maxed]])buttons[k].setAttribute('aria-pressed',String(on));fit();}
function set(k,v){pref[k]=v;if(maxed&&(k==='inv'||k==='help'||k==='health'))maxed=false;store();apply();}
function maximize(on){maxed=on;apply();}
let last=0;function fit(){if(!map.classList.contains('nst-edit'))return;requestAnimationFrame(()=>{const r=work.getBoundingClientRect(),fs=!!document.fullscreenElement;const h=Math.max(380,Math.floor(innerHeight-(fs?r.top:r.top+window.scrollY)-10));if(h!==last){last=h;map.style.setProperty('--nst-edit-height',h+'px');window.dispatchEvent(new Event('resize'));}});}
/* re-open properties when a new object is selected, even after the panel was closed */
new MutationObserver(()=>{if(detail.childNodes.length&&!pref.props&&map.classList.contains('nst-edit')){pref.props=true;store();apply();}}).observe(detail,{childList:true});
let wasEdit=null;new MutationObserver(()=>{const on=map.classList.contains('nst-edit');if(on===wasEdit)return;wasEdit=on;if(!on){maxed=false;map.classList.remove('nst-e4-max','nst-e4-noinv','nst-e4-noprops','nst-e4-help','nst-e4-health');map.style.removeProperty('--nst-edit-height');last=0;}else{apply();syncZoom();}}).observe(map,{attributes:true,attributeFilter:['class']});
document.addEventListener('keydown',e=>{if(!map.classList.contains('nst-edit')||e.ctrlKey||e.metaKey||e.altKey||e.target.closest?.('input,textarea,select,[contenteditable]'))return;if(document.querySelector('dialog[open],.nst-il,#nst-icon-picker,#nst-device-menu'))return;const k=e.key.toLowerCase();
if(k==='escape'&&maxed){maximize(false);return;}if(k==='i')set('inv',!pref.inv);else if(k==='p')set('props',!pref.props);else if(k==='m')maximize(!maxed);else if(k==='h')set('help',!pref.help);else return;e.preventDefault();});
window.addEventListener('resize',fit);document.addEventListener('fullscreenchange',fit);
wasEdit=map.classList.contains('nst-edit');if(wasEdit)apply();
});
</script>
