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

// Robot mascot in place of the man at the table; arms open as you scroll
(()=>{
const img=document.querySelector('.boardroom img.host');if(!img)return;
const N=53,F=Array.from({length:N},(_,i)=>{const m=new Image();m.src='assets/robot/r'+String(i).padStart(2,'0')+'.webp';return m});
const c=document.createElement('canvas'),x=c.getContext('2d'),world=img.parentNode;
const still=matchMedia('(prefers-reduced-motion: reduce)').matches;
let shown=-1,queued=false;
function draw(){queued=false;
  const top=world.getBoundingClientRect().top,p=still?1:Math.min(1,Math.max(0,(innerHeight*.7-top)/(innerHeight*.7)));
  const i=Math.round(p*(N-1)),m=F[i];
  if(i!==shown&&m.complete&&m.naturalWidth){x.clearRect(0,0,c.width,c.height);x.drawImage(m,0,0);shown=i}}
const ask=()=>{if(!queued){queued=true;requestAnimationFrame(draw)}};
// height matches the man's area; the desk hides the legs as before
function size(){const h=innerWidth>900?556:innerWidth>600?470:400;c.style.width=Math.min(h*c.width/c.height,world.clientWidth)+'px'}
F[0].onload=()=>{c.width=F[0].naturalWidth;c.height=F[0].naturalHeight;c.className='host';
  c.setAttribute('role','img');c.setAttribute('aria-label','A robot mascot opening its arms to present Sri Lankan industries');
  img.replaceWith(c);size();draw();
  F.forEach(m=>m.addEventListener('load',ask));
  addEventListener('scroll',ask,{passive:true});addEventListener('resize',()=>{size();ask()})};
})();

// Category cards lift off the table like loose papers, one after another (reversible)
(()=>{
const world=document.querySelector('.boardroom .world');if(!world)return;
if(matchMedia('(prefers-reduced-motion: reduce)').matches)return;
const cards=[1,2,3,4,5,6,7,8].map(n=>world.querySelector('.ind'+n)).filter(Boolean);
// order: tea, apparel, spices, gems, tourism, IT, fisheries, coconut
const order=['ind1','ind3','ind2','ind4','ind5','ind6','ind7','ind8'];
// resting spot on the table (share of width, y in px) and z-spin, by .ind number
const spot={ind1:[.20,500],ind2:[.33,575],ind3:[.80,500],ind4:[.67,575],ind5:[.11,645],ind6:[.39,665],ind7:[.61,660],ind8:[.89,645]};
const spin={ind1:-.34,ind2:.26,ind3:.36,ind4:-.24,ind5:.2,ind6:-.14,ind7:.17,ind8:-.22};
const clamp=v=>Math.max(0,Math.min(1,v));
/* ---- sound ---- */
const Ctx=window.AudioContext||window.webkitAudioContext,ac=Ctx&&new Ctx(),buf={};
const ready=ac?Promise.all([...order.map((_,i)=>'lift'+(i+1)),'place1','place2','place3'].map(n=>
  fetch('assets/audio/'+n+'.wav').then(r=>r.ok?r.arrayBuffer():Promise.reject(r.status))
  .then(a=>new Promise((ok,no)=>ac.decodeAudioData(a,ok,no))).then(b=>buf[n]=b)
  .catch(e=>console.warn('Card sound not loaded:',n,e)))):Promise.resolve();
let loaded=false;ready.then(()=>loaded=true);
let on=false;try{on=localStorage.getItem('cardSound')==='1'}catch(e){}
function play(name){
  if(!on||!ac||ac.state!=='running'||!buf[name])return null;
  const s=ac.createBufferSource();s.buffer=buf[name];s.connect(ac.destination);s.start();return s;
}
// browsers only start audio after a click, tap or key press (scrolling does not count)
const unlock=()=>{if(on&&ac&&ac.state==='suspended')ac.resume()};
addEventListener('pointerdown',unlock);addEventListener('keydown',unlock);
const btn=document.createElement('button');btn.type='button';
btn.style.cssText='position:fixed;right:18px;bottom:18px;z-index:40;min-height:44px;padding:10px 18px;border-radius:999px;border:1px solid #e3b87388;background:#0b0b0de6;color:#ffe2ae;font:600 .85rem Manrope,sans-serif;cursor:pointer;display:none';
const label=()=>{btn.textContent=on?'Sound on':'Sound off';btn.setAttribute('aria-pressed',on)};
btn.onclick=()=>{on=!on;try{localStorage.setItem('cardSound',on?'1':'0')}catch(e){}unlock();label()};
label();if(ac)document.body.appendChild(btn);

const cued=[],landed=[];
let cur=null,seen=false,running=false;
function frame(now){
  const vh=innerHeight,top=world.getBoundingClientRect().top,desk=innerWidth>900;
  const goal=clamp((vh*.68-top)/(vh*.5));
  cur=cur===null?goal:cur+(goal-cur)*.12;
  cards.forEach(el=>{
    const id=order.find(k=>el.classList.contains(k)),i=order.indexOf(id);
    let t=clamp((cur-i*.06)/.58);
    // cue follows the raw scroll, which runs a little ahead of the smoothed motion
    const lead=clamp((goal-i*.06)/.58);
    if(cur!==goal||seen){
      if(lead>.005&&!cued[i]){cued[i]=true;if(t<.5)play('lift'+(i+1))}
      else if(lead===0&&t<.05)cued[i]=false;
      if(t>.99&&!landed[i]){landed[i]=true;play('place'+(i%3+1))}
      else if(t<.9)landed[i]=false;
    }
    t=t*t*(3-2*t);
    const u=1-t,[sx,sy]=spot[id];
    const dx=(sx*world.clientWidth-(el.offsetLeft+el.offsetWidth/2))*u;
    const table=world.querySelector('.desk'),ry=desk?sy:table.offsetTop+(sy-450)/284*table.offsetHeight; // resting spot on the table
    const dy=(ry-(el.offsetTop+el.offsetHeight/2))*u;
    const float=Math.sin(now/1100+i*1.7)*4*t, arc=-Math.sin(Math.PI*t)*28;
    el.style.animation='none';
    el.style.translate=`${dx}px ${dy+arc+float}px 0px`;
    el.style.rotate=u>.002?`1 0 ${spin[id]*1.4} ${52*u}deg`:'none';
    el.style.scale=1-.18*u;
    el.style.opacity=.82+.18*t;
  });
  if(seen)requestAnimationFrame(frame);else running=false;
}
new IntersectionObserver(([e])=>{seen=e.isIntersecting;btn.style.display=seen?'block':'none';if(seen&&!running){running=true;requestAnimationFrame(frame)}},{rootMargin:'300px'}).observe(world);
frame(0);
})();
