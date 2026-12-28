(()=>{
const calm=matchMedia('(prefers-reduced-motion: reduce)').matches;
const nav=document.querySelector('.home .nav'),btn=nav&&nav.querySelector('.menu');
if(btn){const set=o=>{nav.classList.toggle('open',o);btn.setAttribute('aria-expanded',o)};
btn.onclick=()=>set(!nav.classList.contains('open'));
nav.querySelector('nav').onclick=()=>set(false);
addEventListener('keydown',e=>e.key==='Escape'&&set(false))}
if(calm)return;
addEventListener('pointermove',e=>{document.body.style.setProperty('--sx',e.clientX+'px');document.body.style.setProperty('--sy',e.clientY+'px')},{passive:true});
const scene=document.querySelector('.scene');if(!scene)return;
const tilt=(x,y)=>{scene.style.setProperty('--ry',x*7+'deg');scene.style.setProperty('--rx',-y*4+'deg')};
scene.addEventListener('pointermove',e=>{if(e.pointerType!=='mouse')return;const r=scene.getBoundingClientRect();tilt((e.clientX-r.left)/r.width-.5,(e.clientY-r.top)/r.height-.5)});
scene.addEventListener('pointerleave',()=>tilt(0,0));
})();
(()=>{
const slots=[...document.querySelectorAll('.slot')];
slots.forEach((s,i)=>s.style.setProperty('--i',i));
if(!slots.length||matchMedia('(prefers-reduced-motion: reduce)').matches)return;
const clamp=v=>Math.min(1,Math.max(0,v));
function update(){
const tops=slots.map(s=>s.getBoundingClientRect().top),vh=innerHeight;
slots.forEach((s,i)=>{
const rise=clamp((tops[i]-vh*.35)/(vh*.6));// 1 = still below
let depth=0;// how many later cards cover this one
for(let j=i+1;j<slots.length;j++)depth+=clamp(1-(tops[j]-tops[i]-26*(j-i))/(vh*.5));
const c=s.firstElementChild;
c.style.transform=`translateZ(${-depth*90}px) rotateX(${depth*7-rise*38}deg) scale(${1-rise*.08})`;
c.style.filter=`brightness(${1-Math.min(.55,depth*.3)})`})}
addEventListener('scroll',()=>requestAnimationFrame(update),{passive:true});
addEventListener('resize',update);update();
})();
