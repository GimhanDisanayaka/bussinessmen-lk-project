(()=>{
const sec=document.getElementById('walk');if(!sec)return;
const c=sec.querySelector('canvas'),x=c.getContext('2d'),text=sec.querySelector('.walktext');
const N=+sec.dataset.frames,still=matchMedia('(prefers-reduced-motion: reduce)').matches;
let cur=still?N-1:0,target=cur,busy=false;
const imgs=Array.from({length:N},(_,i)=>{const m=new Image();m.onload=()=>{if(Math.abs(i-cur)<2)draw()};m.src='assets/frames/f'+String(i+1).padStart(3,'0')+'.jpg?v=13';return m});
const cards=[...sec.querySelectorAll('[data-at]')];
function deck(p){cards.forEach(el=>{
let t=Math.min(1,Math.max(0,(p-el.dataset.at)/.12));t=t*t*(3-2*t);const d=+el.dataset.side,u=1-t;
el.style.opacity=t;el.style.visibility=t?'visible':'hidden';
el.style.setProperty('--move',`translate3d(${d*u*180}px,${u*60}px,${-u*300}px) rotateY(${-d*(u*70+t*9)}deg)`);
const n=el.querySelector('.count');if(n){n.textContent=Math.round(n.dataset.to*t);el.style.setProperty('--fill',n.dataset.to*t+'%')}})}
sec.querySelectorAll('.fc').forEach(el=>el.addEventListener('pointermove',e=>{const r=el.getBoundingClientRect();
el.style.setProperty('--mx',e.clientX-r.left+'px');el.style.setProperty('--my',e.clientY-r.top+'px')}));
function draw(){
deck(cur/(N-1));
let i=Math.round(cur);while(i>0&&!imgs[i].naturalWidth)i--;
const m=imgs[i];if(!m.naturalWidth)return;
// fill the screen, but on narrow phones keep both people in view
const W=c.width,H=c.height,p=cur/(N-1);
// start closer, ease out as they walk; when cropping, keep heads in view
const z=still?1:1+.18*Math.max(0,1-p*2);
const s=Math.min(Math.max(W/m.width,H/m.height),W/(m.width*.56))*z;
const w=m.width*s,h=m.height*s,L=(W-w)/2,T=h>H?Math.max(H-h,Math.min(0,(H/m.height*m.height-h)*.15)):(H-h)/2;
x.imageSmoothingQuality='high';x.clearRect(0,0,W,H);x.drawImage(m,L,T,w,h);c.style.backgroundImage="none";
if(T>0)[[T,T+h*.18],[T+h,T+h*.82]].forEach(([a,b])=>{const g=x.createLinearGradient(0,a,0,b);g.addColorStop(0,'#000');g.addColorStop(1,'#0000');x.fillStyle=g;x.fillRect(0,Math.min(a,b),W,Math.abs(b-a))})}
function tick(){cur+=(target-cur)*.18;if(Math.abs(target-cur)<.05){cur=target;busy=false}else requestAnimationFrame(tick);draw()}
function scroll(){if(still)return;
const r=sec.getBoundingClientRect(),p=Math.min(1,Math.max(0,-r.top/(r.height-innerHeight||1)));
target=p*(N-1);document.body.classList.toggle('walking',p>.04&&r.bottom>innerHeight*.5);text.style.opacity=Math.max(0,1-p*2.5);text.style.visibility=p<.4?'visible':'hidden';
if(!busy){busy=true;requestAnimationFrame(tick)}}
function size(){const d=Math.min(devicePixelRatio||1,2);c.width=c.clientWidth*d;c.height=c.clientHeight*d;draw()}
addEventListener('scroll',scroll,{passive:true});addEventListener('resize',()=>{size();scroll()});
size();scroll();
})();
