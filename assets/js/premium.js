const still=matchMedia('(prefers-reduced-motion: reduce)').matches;

const boxes=[...document.querySelectorAll('[data-w]')];
if(boxes.length){
const score=()=>{const n=boxes.reduce((t,b)=>t+(b.checked?+b.dataset.w:0),0);
document.getElementById('score').textContent=n;document.getElementById('ring').style.setProperty('--p',n);
document.getElementById('verdict').textContent=n>=80?'Strong Match':n>=50?'Moderate Match':'Low Match';};
boxes.forEach(b=>b.addEventListener('change',score));score();}
const amt=document.getElementById('amt');
if(amt)amt.addEventListener('input',()=>document.getElementById('fee').textContent='LKR '+(Math.max(0,+amt.value)*0.02).toLocaleString('en-LK',{maximumFractionDigits:2}));

if(!still)document.querySelectorAll(document.body.classList.contains('home')?'.tilt':'[class*=card],[class*=stat],article').forEach(el=>{
el.addEventListener('pointermove',e=>{const r=el.getBoundingClientRect();el.style.transform=`perspective(900px) rotateY(${((e.clientX-r.left)/r.width-.5)*14}deg) rotateX(${(.5-(e.clientY-r.top)/r.height)*9}deg)`});
el.addEventListener('pointerleave',()=>el.style.transform='')});


