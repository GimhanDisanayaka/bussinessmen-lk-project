(()=>{
const c=document.getElementById('lk');if(!c)return;
const x=c.getContext('2d'),info=document.getElementById('lkinfo'),list=document.getElementById('lkcities');
const still=matchMedia('(prefers-reduced-motion: reduce)').matches;
// simplified coastline: [longitude, latitude]
const coast=[[80.22,9.82],[80.55,9.55],[80.82,9.25],[81.22,8.62],[81.42,8.15],[81.72,7.72],[81.87,7.02],[81.8,6.55],[81.38,6.2],[80.85,6.02],[80.55,5.93],[80.2,6.02],[80,6.45],[79.86,6.93],[79.82,7.6],[79.72,8.05],[79.85,8.55],[79.92,8.95],[80.1,9.3],[80.05,9.62],[79.95,9.78]];
const cities=[
['Colombo',79.86,6.93,1,'Finance, IT and trade'],['Negombo',79.84,7.21,.6,'Fisheries and tourism'],
['Kandy',80.63,7.29,.75,'Crafts and hospitality'],['Nuwara Eliya',80.77,6.97,.55,'Ceylon tea and vegetables'],
['Ratnapura',80.4,6.68,.6,'Gems and jewellery'],['Galle',80.22,6.05,.7,'Tourism and cinnamon'],
['Kurunegala',80.36,7.49,.55,'Coconut products'],['Anuradhapura',80.41,8.31,.5,'Paddy and agriculture'],
['Jaffna',80.02,9.66,.65,'Food processing and palmyrah'],['Trincomalee',81.23,8.59,.6,'Harbour and marine business'],
['Batticaloa',81.69,7.73,.5,'Fisheries and dairy']];
let W,H,S,a=-.35,sel=0,drag=null,last=0,shown=true;
function size(){const d=Math.min(devicePixelRatio||1,2);W=c.clientWidth;H=c.clientHeight;c.width=W*d;c.height=H*d;x.setTransform(d,0,0,d,0,0);S=Math.min(H/4.5,W/3)}
// 3D point: rotate around vertical axis, tilt, then perspective
function p(lon,lat,h=0){const X=lon-80.77,Z=lat-7.87,co=Math.cos(a),si=Math.sin(a),rx=X*co-Z*si,rz=X*si+Z*co,k=9/(9+rz*.6);
return[W/2+rx*S*k,H*.54-(rz*.82+h*.95)*S*k]}
function path(h){x.beginPath();coast.forEach((q,i)=>{const[u,v]=p(q[0],q[1],h);i?x.lineTo(u,v):x.moveTo(u,v)});x.closePath()}
function draw(t){
x.clearRect(0,0,W,H);
for(let r=1;r<4;r++){x.beginPath();x.ellipse(W/2,H*.56,S*(1+r*.42),S*(.8+r*.34),0,0,7);x.strokeStyle=`rgba(226,192,141,${.2-r*.045})`;x.stroke()}
for(let i=0;i<=14;i++){path(i*.012);x.fillStyle=i<14?'#1a2540':'#2f4268';x.fill()}
x.strokeStyle='#e2c08d';x.lineWidth=1.6;x.stroke();x.lineWidth=1;
const top=.17,hub=p(cities[0][1],cities[0][2],top);
cities.slice(1).forEach((q,i)=>{const b=p(q[1],q[2],top),m=p((q[1]+79.86)/2,(q[2]+6.93)/2,1.1);
x.beginPath();x.moveTo(...hub);x.quadraticCurveTo(...m,...b);x.strokeStyle=sel===i+1?'#fff0d2':'rgba(226,192,141,.28)';x.stroke();
const f=still?.5:(t/2600+i*.13)%1,g=1-f;x.beginPath();x.arc(g*g*hub[0]+2*g*f*m[0]+f*f*b[0],g*g*hub[1]+2*g*f*m[1]+f*f*b[1],2,0,7);x.fillStyle='#e0f2fe';x.fill()});
cities.map((q,i)=>({q,i,b:p(q[1],q[2],top)})).sort((m,n)=>m.b[1]-n.b[1]).forEach(({q,i,b})=>{
const e=p(q[1],q[2],top+q[3]*.6),w=i===sel?6:4,g=x.createLinearGradient(0,e[1],0,b[1]);
g.addColorStop(0,i===sel?'#e0f2fe':'#f3dcb6');g.addColorStop(1,'#6d5231');
x.fillStyle=g;x.fillRect(e[0]-w,e[1],w,b[1]-e[1]);x.fillStyle='#a57f4e';x.fillRect(e[0],e[1],w*.7,b[1]-e[1]);
x.fillStyle='#e0f2fe';x.fillRect(e[0]-w,e[1]-3,w*1.7,3);q.hit=e;
if(i===sel){x.font='600 14px Manrope,sans-serif';x.textAlign='center';x.fillStyle='#f8fafc';x.fillText(q[0],e[0],e[1]-10)}});
}
function pick(i){sel=i;info.textContent=cities[i][0]+': '+cities[i][4];[...list.children].forEach((b,j)=>b.setAttribute('aria-pressed',j===i));draw(last)}
cities.forEach((q,i)=>{const b=document.createElement('button');b.type='button';b.textContent=q[0];b.onclick=()=>pick(i);list.append(b)});
c.onpointerdown=e=>{drag={x:e.clientX,a,moved:false};c.setPointerCapture(e.pointerId)};
c.onpointermove=e=>{if(!drag)return;const d=e.clientX-drag.x;if(Math.abs(d)>4)drag.moved=true;a=drag.a+d*.008;draw(last)};
c.onpointerup=e=>{if(drag&&!drag.moved){const r=c.getBoundingClientRect();let best=-1,m=28;cities.forEach((q,i)=>{const d=Math.hypot(q.hit[0]-(e.clientX-r.left),q.hit[1]-(e.clientY-r.top));if(d<m){m=d;best=i}});if(best>=0)pick(best)}drag=null};
c.onpointercancel=()=>drag=null;
new ResizeObserver(()=>{size();draw(last)}).observe(c);
new IntersectionObserver(e=>shown=e[0].isIntersecting).observe(c);
size();pick(0);
if(!still){let prev=0;requestAnimationFrame(function f(t){if(shown){if(!drag)a=-.1+Math.sin(t/5000)*.45;last=t;draw(t)}prev=t;requestAnimationFrame(f)})}
})();
