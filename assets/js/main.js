'use strict';
const $=s=>document.querySelector(s),all=s=>Array.from(document.querySelectorAll(s));
for(const b of all('.copy')) b.onclick=async()=>{
 const code=b.parentElement.querySelector('code');let ok=false;
 try{await navigator.clipboard.writeText(code.textContent);ok=true}catch{}
 if(!ok){
   const r=document.createRange();r.selectNodeContents(code);const sel=window.getSelection();sel.removeAllRanges();sel.addRange(r);
   try{ok=document.execCommand('copy')}catch{}
   if(ok)sel.removeAllRanges();
 }
 b.textContent=ok?'已复制':'已选中 · Ctrl+C';setTimeout(()=>b.textContent='复制',2600);
};
const store='windows-guide-154',m=all('[data-module]'),tasks=all('[data-task]');
let initial={};
try{initial=JSON.parse(localStorage.getItem(store))||{}}catch{}
function preset(value){
 for(const e of m)e.checked=e.disabled||e.dataset.sets.split(' ').includes(value);
 $('#profile').value=value;refresh()
}
const states=['未开始','待验证','异常','不适用','已完成'];
for(const x of tasks){
 const y=document.createElement('select');x.state=y;y.setAttribute('aria-label',x.parentNode.textContent+' 验收状态');
 for(const st of states)y.add(new Option(st,st));
 x.parentNode.after(y);const row=document.createElement('div');row.className='taskRow';y.before(row);row.append(x.parentNode,y);
 const note=document.createElement('input');note.type='text';note.className='taskNote';note.placeholder='备注或跳过原因（可选）';note.setAttribute('aria-label',y.getAttribute('aria-label')+'备注');note.maxLength=300;note.oninput=refresh;x.note=note;row.append(note);
 x.onchange=()=>{y.value=x.checked?'已完成':'未开始';refresh()};
 y.onchange=()=>{x.checked=y.value==='已完成';refresh()};
}
function data(){return {version:'1.5.4',selected:m.filter(x=>x.checked).map(x=>x.value),profile:$('#profile').value,notes:Object.fromEntries(tasks.map(x=>[x.dataset.task,x.note.value])),items:Object.fromEntries(tasks.map(x=>[x.dataset.task,x.state.value]))}}
function apply(obj){
 if(obj.notes && !tasks.every(x=>typeof obj.notes[x.dataset.task]==='string'&&obj.notes[x.dataset.task].length<=300))throw Error();
 if(!['1.5.1','1.5.2','1.5.3','1.5.4'].includes(obj.version)||!Array.isArray(obj.selected)||!obj.selected.includes('0')||!obj.selected.every(i=>m.some(x=>x.value===i))||!['basic','full','web','custom'].includes(obj.profile)||!tasks.every(x=>states.includes(obj.items[x.dataset.task])))throw Error();
 for(const x of tasks){x.note.value=obj.notes?.[x.dataset.task]||"";x.state.value=obj.items[x.dataset.task];x.checked=x.state.value==='已完成'}
 for(const x of m)x.checked=obj.selected.includes(x.value);
 $('#profile').value=obj.profile;refresh()
}
function refresh(){
 const obj=data();let n=0,d=0,b=0,w=0,a=0;
 for(const x of tasks){
  const active=obj.selected.includes(x.dataset.group);x.closest('.taskRow').hidden=!active;
  if(!active)continue;
  const v=x.state.value;if(v==='不适用'){a++;continue}n++;if(x.checked)d++;if(v==='异常')b++;if(v==='待验证')w++;
 }
 $('#count').textContent='已完成 '+d+' / '+n+' 项 · 异常 '+b+' · 待验证 '+w+' · 不适用 '+a;
 $('#bar').style.width=(100*d/(n||1))+'%';
 try{localStorage.setItem(store,JSON.stringify(obj))}catch{$('#notice').textContent='未保存，请导出进度。'}
}
$('#saveProgress').onclick=()=>{const a=document.createElement('a');a.download='recovery-progress-154.json';a.href=URL.createObjectURL(new Blob([JSON.stringify(data(),null,2)],{type:'application/json'}));a.click();setTimeout(()=>URL.revokeObjectURL(a.href),2000)};
$('#loadProgress').onclick=()=>$('#progressFile').click();
$('#progressFile').onchange=async e=>{const f=e.target.files[0];if(!f)return;try{if(f.size>200000)throw Error();apply(JSON.parse(await f.text()));$('#progressMsg').textContent='已恢复进度'}catch{$('#progressMsg').textContent='进度格式无效，原清单已保留'}e.target.value=''};
for(const x of m)x.onchange=()=>{$('#profile').value='custom';refresh()};
$('#profile').onchange=e=>{if(e.target.value!=='custom')preset(e.target.value)};
$('#reset').onclick=()=>{for(const x of tasks){x.checked=false;x.state.selectedIndex=0;x.note.value=""}$('#progressMsg').textContent='';refresh()};
if(!initial.version){try{initial=JSON.parse(localStorage.getItem('windows-guide-153')||localStorage.getItem('windows-guide-152'))||{}}catch{}}
try{apply(initial)}catch{preset('full')}
const chapters=all('.chapter'),nav=all('nav a'),q=$('#query'),route=$('#route');
const routes={A:'数据盘保留 · 先核对第 02 章的盘符，第 09 章选 A/B。',B:'成套备份 · 先做第 03 章盘点，再在副本上迁移。',C:'全新重建 · 第 09 章选 C，先找回数据库及上传文件。'};
function filterGuide(){
 requestAnimationFrame(()=>syncReading(true));
 const key=q.value.trim().toLowerCase(),r=route.value;let n=0;
 chapters.forEach((ch,i)=>{
  const match=!key||ch.textContent.toLowerCase().includes(key);
  const on=match&&(key||!r||((i+1)!==14||$('#multiSite').checked)&&!(r!=='B'&&i===2));
  ch.hidden=!on;nav[i].hidden=!on;if(on)n++;
  for(const el of ch.querySelectorAll('article')){el.classList.toggle('hit',!!key&&el.textContent.toLowerCase().includes(key));el.hidden=!!key&&!el.classList.contains('hit')&&!ch.querySelector('h2').textContent.toLowerCase().includes(key)}
  for(const el of ch.querySelectorAll('article[id]'))if(el.id==='acceptance'&&!key)el.hidden=false;
 });
 for(const el of all('#xampp-php article')){const h=el.querySelector('h3').textContent;if(!key&&r&&r!=='B'&&h.startsWith('路线'))el.hidden=h.startsWith('路线 C')!==(r==='C')}
 $('#matches').textContent=(key?'搜索全部章节 · ':routes[r]||'')+'显示 '+n+' 章'+(r&&!key?' · 多站点可单独勾选，排障始终可访问。':'');
}
function clearFilters(){q.value=route.value='';$('#multiSite').checked=false;filterGuide()}
$('#multiSite').onchange=filterGuide;q.oninput=filterGuide;route.onchange=()=>{q.value='';filterGuide()};$('#clearSearch').onclick=clearFilters;
document.addEventListener('click',e=>{const a=e.target.closest('a[href^="#"]');if(a&&(q.value||document.getElementById(a.hash.slice(1))?.closest('[hidden]')))clearFilters()});
filterGuide();
// Reading position is independent of the acceptance checklist.
const readPref=key=>{try{return localStorage.getItem(key)}catch{return null}};
function savePref(key,value){try{if(value)localStorage.setItem(key,value);else localStorage.removeItem(key)}catch{}}
const wrapKey='dev-guide-wrap',lastKey='dev-guide-last-chapter';
const side=$('#contents'),menu=$('#tocButton'),small=matchMedia('(max-width:800px)');
const resume=$('#resume'),last=chapters.find(c=>c.id===readPref(lastKey));
if(last&&!location.hash){
 resume.querySelector('span').textContent='上次阅读至第 '+String(chapters.indexOf(last)+1).padStart(2,'0')+' 章 · '+last.querySelector('h2').textContent.replace(/^\d+\s*/,'');
 resume.querySelector('a').href='#'+last.id;
 resume.hidden=false;
 resume.querySelector('button').onclick=()=>{resume.hidden=true;savePref(lastKey,null)};
}
const toggles=all('.copy').map(copy=>{
 const button=document.createElement('button');
 button.className='wrapToggle';button.type='button';button.textContent='自动换行';
 button.title='切换所有代码框的视觉换行，不影响复制';
 copy.before(button);
 button.onclick=()=>{
  const y=button.getBoundingClientRect().top;
  setWrap(!document.body.classList.contains('codeWrap'));
  savePref(wrapKey,document.body.classList.contains('codeWrap')?'on':'off');
  const delta=button.getBoundingClientRect().top-y;
  if(delta)window.scrollBy({top:delta,behavior:'instant'});
  scheduleReading()
 };
 return button;
});
function setWrap(on){
 document.body.classList.toggle('codeWrap',on);
 for(const b of toggles)b.setAttribute('aria-pressed',String(on))
}
setWrap(readPref(wrapKey)!=='off');
let currentChapter=null,frame=0,lock=null,releaseTimer,manualUntil=0,followTimer;
function reveal(){
 const a=side.querySelector('a.current');
 if(!a||!side.getClientRects().length)return;
 if(performance.now()<manualUntil){
  clearTimeout(followTimer);followTimer=setTimeout(reveal,manualUntil-performance.now()+40);return
 }
 const box=side.getBoundingClientRect(),row=a.getBoundingClientRect();
 if(row.top<box.top+6)side.scrollTop-=box.top-row.top+18;
 else if(row.bottom>box.bottom-6)side.scrollTop+=row.bottom-box.bottom+18
}
function selectChapter(ch,force){
 if(currentChapter===ch&&!force)return;
 currentChapter=ch;
 nav.forEach((a,i)=>{
  const on=chapters[i]===ch;
  a.classList.toggle('current',on);
  if(on)a.setAttribute('aria-current','location');else a.removeAttribute('aria-current')
 });
 menu.textContent=(ch?String(chapters.indexOf(ch)+1).padStart(2,'0')+' · ':'')+'目录';
 if(ch&&!lock&&!q.value)savePref(lastKey,ch.id);
 reveal()
}
function syncReading(force=false){
 frame=0;
 const end=Math.max(0,document.documentElement.scrollHeight-innerHeight);
 $('#readingTrack i').style.transform='scaleX('+Math.max(0,Math.min(1,scrollY/(end||1)))+')';
 $('#backTop').hidden=scrollY<600;
 const visible=chapters.filter(c=>!c.hidden);
 let found=null;
 const line=Math.max(92,innerHeight*.20);
 for(const c of visible){if(c.getBoundingClientRect().top<=line)found=c;else break}
 if(end>0&&scrollY>=end-3)found=visible[visible.length-1]||null;
 selectChapter(lock&&!lock.hidden?lock:found,force)
}
function scheduleReading(){if(!frame)frame=requestAnimationFrame(()=>syncReading())}
function release(){if(lock){lock=null;clearTimeout(releaseTimer);syncReading(true)}}
function delayRelease(){clearTimeout(releaseTimer);releaseTimer=setTimeout(release,190)}
function showMenu(open){
 side.classList.toggle('open',open);
 menu.setAttribute('aria-expanded',String(open));
 if(open){manualUntil=0;reveal();(side.querySelector('a.current')||nav.find(a=>!a.hidden)||side.querySelector('.repo')).focus({preventScroll:true})}
}
menu.onclick=()=>showMenu(!side.classList.contains('open'));
document.addEventListener('keydown',e=>{
 if(e.key==='Escape'&&side.classList.contains('open')){showMenu(false);menu.focus({preventScroll:true})}
 if(['ArrowUp','ArrowDown','PageUp','PageDown','Home','End',' '].includes(e.key))release()
});
document.addEventListener('focusin',e=>{if(!side.contains(e.target)&&e.target!==menu)showMenu(false)});
document.addEventListener('click',e=>{
 const a=e.target.closest('a[href^="#"]');
 if(!a){if(!side.contains(e.target)&&e.target!==menu)showMenu(false);return}
 if(e.ctrlKey||e.metaKey||e.altKey||e.shiftKey)return;
 const target=document.getElementById(a.hash.slice(1));
 if(!target)return;
 const ch=target.closest('.chapter');
 if(ch){lock=ch;manualUntil=0;selectChapter(ch,true);delayRelease()}
 else if(a.hash==='#top'){lock=currentChapter;delayRelease()}else release();
 if(small.matches&&side.classList.contains('open')){
  showMenu(false);target.tabIndex=-1;target.focus({preventScroll:true})
 }
});
for(const event of ['wheel','touchstart','pointerdown']){
 window.addEventListener(event,e=>{
  if(side.contains(e.target)){manualUntil=performance.now()+1400;return}
  release()
 },{passive:true})
}
window.addEventListener('scroll',()=>{if(lock)delayRelease();scheduleReading()},{passive:true});
window.addEventListener('resize',()=>{if(!small.matches)showMenu(false);syncReading(true)});
window.addEventListener('hashchange',scheduleReading);
window.addEventListener('pageshow',scheduleReading);
if('ResizeObserver' in window)new ResizeObserver(scheduleReading).observe($('main'));
syncReading(true)
