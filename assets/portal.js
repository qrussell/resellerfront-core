{
const $=(s,r=document)=>r.querySelector(s),$$=(s,r=document)=>[...r.querySelectorAll(s)],key=document.body.dataset.key;
const post=d=>{d.set('k',key);return fetch(location.pathname,{method:'POST',body:d,credentials:'same-origin'})};
let dirty=false,sending=false;
addEventListener('beforeunload',e=>{if(dirty&&!sending)e.preventDefault()});
document.addEventListener('submit',e=>{const b=e.submitter;if(b?.dataset.ask&&!confirm(b.dataset.ask)){e.preventDefault();return}sending=true});
addEventListener('pageshow',()=>sending=false);
document.addEventListener('input',e=>{if(e.target.closest('form')&&!e.target.closest('.filter'))dirty=true});
document.addEventListener('invalid',e=>{const d=e.target.closest('details');if(d)d.open=true},true);
// Copy
document.addEventListener('click',async e=>{const b=e.target.closest('[data-copy]');if(!b)return;const t=document.getElementById(b.dataset.copy),w=b.textContent;t.select();try{await navigator.clipboard.writeText(t.value)}catch{document.execCommand('copy')}b.textContent='✓';setTimeout(()=>b.textContent=w,1500)});
// Live preview: the real page, made from what is typed
const live=$('form[data-live]');let draw=()=>{};
if(live){$('[name=show]',live)?.addEventListener('input',e=>{e.stopPropagation();draw()});const frame=$('iframe',live),stage=$('.stage',live);let size=1200,wait,turn=0;
  const fit=()=>{const w=stage.clientWidth,h=stage.clientHeight,k=Math.min(1,w/size);frame.style.cssText=`width:${size}px;height:${h/k}px;transform:scale(${k});left:${Math.max(0,(w-size*k)/2)}px`};
  const now=async()=>{const n=++turn,d=new FormData(live);d.set('do','preview');try{const r=await post(d),h=await r.text();if(n!==turn)return;if(!r.ok||!/<meta name="?preview/.test(h))throw 0;stuck.hidden=true;const y=frame.contentWindow?.scrollY||0;frame.onload=()=>{frame.contentWindow.scrollTo({top:y,behavior:'instant'});if(moved){moved=false;reveal()}};frame.srcdoc=h}catch{if(n===turn)stuck.hidden=false}};
  // The preview goes to the section that is being edited
  let at='',moved=false;const stuck=$('[data-stuck]',live);
  const reveal=()=>{const w=frame.contentWindow,x=at&&frame.contentDocument?.querySelector(`[data-at="${CSS.escape(at)}"]`);if(!x)return;const r=x.getBoundingClientRect();
    if(r.top<0||r.top>w.innerHeight*.5)w.scrollTo({top:Math.max(0,w.scrollY+r.top-24),behavior:'instant'});
    x.style.outline='3px solid #1b7fd4';x.style.outlineOffset='-3px';setTimeout(()=>x.style.outline='',1400)};
  const from=e=>{const s=e.target.closest?.('.sec');if(!s)return'';return $('[name$="[type]"]',s)?.name.match(/^sec\[(.+?)\]/)?.[1]||''};
  live.addEventListener('focusin',e=>{const s=from(e);if(s&&s!==at){at=s;reveal()}});
  live.addEventListener('click',e=>{const s=from(e);if(s){const n=s!==at;at=s;moved=true;if(n||e.target.closest('summary'))reveal()}},true);
  live.addEventListener('input',e=>{const s=from(e);if(s){at=s;moved=true}},true);
  draw=()=>{clearTimeout(wait);wait=setTimeout(now,400)};
  new ResizeObserver(fit).observe(stage);fit();now();
  live.addEventListener('input',draw);live.addEventListener('change',draw);
  $$('[data-size]',live).forEach(b=>b.onclick=()=>{size=+b.dataset.size;$$('[data-size]',live).forEach(x=>x.setAttribute('aria-pressed',x===b));fit()})}
const changed=()=>{dirty=true;draw()};
// Ready-made designs and color sets fill in the fields below them; a set is marked while the fields still match it
if(live){const sets=$$('[data-set]',live).map(b=>[b,Object.entries(JSON.parse(b.dataset.set))]),mark=()=>sets.forEach(([b,v])=>b.setAttribute('aria-pressed',v.every(([k,x])=>live.elements[k].value===x)));
  sets.forEach(([b,v])=>b.onclick=()=>{v.forEach(([k,x])=>live.elements[k].value=x);mark();changed()});live.addEventListener('input',mark);live.addEventListener('change',mark);mark()}
// Moving, removing and adding blocks
document.addEventListener('click',e=>{const b=e.target.closest('[data-up],[data-down],[data-drop]');if(!b)return;const x=b.closest('.sec,.field');if(!x)return;
  if('up'in b.dataset)x.previousElementSibling?.before(x);else if('down'in b.dataset)x.nextElementSibling?.after(x);else x.remove();b.isConnected&&b.focus();number();changed()});
const addsec=$('[data-add]');
if(addsec)addsec.onclick=()=>{const t=$(`template[data-sec="${$('#addsec').value}"]`),id='n'+Math.random().toString(36).slice(2,9),d=document.createElement('div');d.innerHTML=t.innerHTML.replaceAll('__ID__',id).replaceAll('-ID-','-'+id+'-');const s=d.firstElementChild;$('.secs').append(s);$('summary',s).focus();s.scrollIntoView({block:'nearest'});changed()};
// Pictures
document.addEventListener('change',async e=>{if(e.target.type!=='file')return;const p=e.target.closest('[data-pic]'),say=$('[role=status]',p),f=e.target.files[0];if(!f)return;say.textContent='…';
  const d=new FormData();d.set('do','upload');d.set('file',f);try{const r=await post(d),j=await r.json();if(j.error)throw j.error;$('input[type=hidden]',p).value=j.id;const m=$('img',p);m.src=j.url;m.hidden=$('.lnk',p).hidden=false;say.textContent='';changed()}catch(x){say.textContent=typeof x==='string'?x:'×'}e.target.value=''});
document.addEventListener('click',e=>{const b=e.target.closest('[data-pic] .lnk');if(!b)return;const p=b.closest('[data-pic]');$('input[type=hidden]',p).value=0;$('img',p).hidden=b.hidden=true;changed()});
// The catalog's switches and prices travel in one field
const items=$('form[data-items]');
if(items){const pack=()=>items.elements.items.value=JSON.stringify(Object.fromEntries($$('.it',items).map(i=>[i.dataset.id,[+$('[type=checkbox]',i).checked,$('input:not([type])',i).value]])));items.addEventListener('submit',pack);
  $$('[data-all]',items).forEach(b=>b.onclick=()=>{const c=$$('[type=checkbox]',b.parentElement),on=c.some(x=>!x.checked);c.forEach(x=>x.checked=on);dirty=true})}
// Fields that show for one choice only
$$('[data-shows]').forEach(s=>{const go=()=>{const on=$$('[data-shows]').map(x=>x.value);$$('[data-for]').forEach(x=>x.hidden=!x.dataset.for.split(' ').every(v=>on.includes(v)))};s.onchange=go;go()});
// The request form's fields
const ff=$('form[data-fields]'),number=()=>ff&&$$('.field',ff).forEach((x,i)=>{$('legend',x).textContent=i+1;$$('[id]',x).forEach(e=>{const old=e.id;e.id=old.replace(/(-\d+)?$/,'-'+i);const l=$(`label[for="${old}"]`,x);if(l)l.htmlFor=e.id})});
if(ff){const box=$('#fields'),many=['select','radio','checks'];
  const make=v=>{const x=$('#field').content.firstElementChild.cloneNode(true);x.dataset.id=v.id||'';for(const n of['label','type','per','hint'])$(`[name=${n}]`,x).value=v[n]||{type:'text',per:'item'}[n]||'';$('[name=options]',x).value=(v.options||[]).join('\n');$('[name=req]',x).checked=!!v.req;const o=()=>$('[name=options]',x).closest('.f').hidden=!many.includes($('[name=type]',x).value);$('[name=type]',x).onchange=o;o();box.append(x);return x};
  JSON.parse(ff.elements.fields.value).forEach(make);number();
  $('#addfield').onclick=()=>{const x=make({});number();$('[name=label]',x).focus();dirty=true};
  ff.addEventListener('submit',()=>{const g=(x,n)=>$(`[name=${n}]`,x);ff.elements.fields.value=JSON.stringify($$('.field',box).map(x=>({id:x.dataset.id,label:g(x,'label').value,type:g(x,'type').value,per:g(x,'per').value,hint:g(x,'hint').value,options:g(x,'options').value.split('\n'),req:g(x,'req').checked?1:''})));$$('[name]',box).forEach(e=>e.disabled=true)})}
}
