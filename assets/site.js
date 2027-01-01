{
const $=(s,r=document)=>r.querySelector(s),$$=(s,r=document)=>[...r.querySelectorAll(s)];
document.documentElement.classList.add('js');
// Menu on small screens
const burger=$('.burger'),menu=$('#menu');
if(burger){const mq=matchMedia('(max-width:760px)'),fit=()=>burger.hidden=!mq.matches;fit();mq.addEventListener('change',fit);burger.onclick=()=>burger.setAttribute('aria-expanded',menu.classList.toggle('open'))}
// Search in the catalog
const find=$('.find:has(#find)');
if(find){find.hidden=false;const box=find.closest('.w'),say=$('[role=status]',find);$('input',find).oninput=e=>{const q=e.target.value.trim().toLowerCase();let n=0;$$('.grp',box).forEach(g=>{let m=0;$$('li',g).forEach(l=>{const on=l.textContent.toLowerCase().includes(q);l.hidden=!on;m+=on});g.hidden=!m;n+=m});say.textContent=q?String(n):''}}
// "Something else" opens a text field
const sync=s=>{const i=s.nextElementSibling;i.hidden=s.value!=='other';i.required=!i.hidden&&s.required};
document.addEventListener('change',e=>{if(e.target.matches('select.other')){sync(e.target);if(e.target.value==='other')e.target.nextElementSibling.focus();else e.target.nextElementSibling.value=''}});
$$('select.other').forEach(sync);
const form=$('#req'),box=$('#rows'),add=$('#add');
if(form){
  // Several items in one request: number the rows again after one is added or removed.
  const number=()=>{const all=$$('.row',box),on=all.map(r=>$$('input[type=radio]:checked',r));
    all.forEach((r,i)=>{$('legend',r).textContent=form.dataset.noun+' '+(i+1);
      $$('[id],[for],[name],[aria-describedby]',r).forEach(e=>{for(const a of['id','for','aria-describedby']){const v=e.getAttribute(a);if(v)e.setAttribute(a,v.replace(/^i\d+-/,'i'+i+'-'))}if(e.name)e.name=e.name.replace(/^i\[\d+\]/,'i['+i+']')});
      $('.drop',r).hidden=all.length<2});
    on.flat().forEach(x=>x.checked=true);add.hidden=all.length>=+add.dataset.max};
  if(add){add.onclick=()=>{const r=$('.row',box).cloneNode(true);
      $$('input,select,textarea',r).forEach(e=>{e.removeAttribute('aria-invalid');if(e.name)e.name=e.name.replace(/^i\[\d+\]/,'i[99]');if(/radio|checkbox/.test(e.type))e.checked=false;else e.value=''});
      $$('select.other',r).forEach(sync);box.append(r);number();$('input,select,textarea',r).focus()};
    box.onclick=e=>{if(e.target.matches('.drop')){e.target.closest('.row').remove();number();add.focus()}};number()}
  const b=$('.send .btn'),t=b.textContent;form.onsubmit=()=>{b.disabled=true;b.textContent=form.dataset.wait};addEventListener('pageshow',()=>{b.disabled=false;b.textContent=t});
  $('#errors')?.focus();
}
// Search: every word has to appear in the title or the extra words. wlrs_find() follows the same rule.
const words=t=>(t.toLowerCase().replace(/['’]/g,'').match(/[\p{L}\p{N}]+/gu)||[]).filter(w=>!/^(the|a|an|is|my|it|to|and|or|on|in|not|of)$/.test(w));
const hit=(t,q)=>{const h=words(t).join(' ');return words(q).every(w=>h.includes(w)||w.length>4&&h.includes(w.replace(/(ing|ed|es|s)$/,'')))};
$$('.look').forEach(f=>{const all=JSON.parse($('script',f).textContent),box=$('.hits',f),i=$('input',f);
  i.oninput=()=>{box.textContent='';if(!words(i.value).length)return;const r=all.filter(x=>hit(x.t+' '+x.w,i.value)).slice(0,7);
    for(const x of r){const a=document.createElement('a'),s=document.createElement('span'),m=document.createElement('small');a.href=x.u;s.textContent=x.t;m.textContent=x.k;a.append(s,m);box.append(a)}
    if(!r.length){const p=document.createElement('p');p.textContent=box.dataset.none;box.append(p)}}});
// Buttons and a search box that narrow a list down
const press=(c,b)=>$$('button',c).forEach(x=>x.setAttribute('aria-pressed',x===b));
$$('.filter').forEach(f=>{const c=$('.chips',f),i=$('input[type=search]',f),none=$('.none',f);let g='';
  const run=()=>{let n=0;$$('[data-g]',f).forEach(e=>{if(e.tagName==='BUTTON')return;const on=(!g||e.dataset.g===g)&&(!i||hit(e.textContent+' '+(e.dataset.w||''),i.value));e.hidden=!on;n+=on});if(none)none.hidden=n>0};
  if(c){c.hidden=false;c.onclick=e=>{const b=e.target.closest('button');if(b){g=b.dataset.g;press(c,b);run()}}}
  if(i){i.closest('p').hidden=false;i.oninput=run}});
// Checklists: one group at a time, with the checkmarks remembered on this device
$$('.checks').forEach(f=>{const c=$('.chips',f),all=$$('.chk input',f),key='checks:'+location.pathname;let on=[];
  try{on=JSON.parse(localStorage[key]||'[]')}catch{}
  const save=()=>{try{localStorage[key]=JSON.stringify(all.filter(x=>x.checked).map(x=>x.dataset.k))}catch{}},names=y=>$$('.cl h3',f).forEach(x=>x.hidden=!y);
  all.forEach(x=>{x.checked=on.includes(x.dataset.k);x.onchange=save});$('.acts',f).hidden=false;
  if(c){c.hidden=false;names(false);const pick=b=>{press(c,b);$$('.cl',f).forEach(x=>x.hidden=x.dataset.g!==b.dataset.g)};c.onclick=e=>{const b=e.target.closest('button');b&&pick(b)};pick($('button',c))}
  $('[data-clear]',f).onclick=()=>{all.forEach(x=>x.checked=false);save()};
  $('[data-print]',f).onclick=()=>{document.body.classList.add('pc');names(true);print();document.body.classList.remove('pc');c&&names(false)}});
// Open the answer that a link leads to
const reveal=()=>{let e;try{e=location.hash&&document.getElementById(decodeURIComponent(location.hash.slice(1)))}catch{}if(e){if(e.tagName==='DETAILS')e.open=true;e.hidden=false;e.scrollIntoView()}};
addEventListener('hashchange',reveal);reveal();
const p=$('#print');if(p){p.hidden=false;p.onclick=()=>print()}
}
