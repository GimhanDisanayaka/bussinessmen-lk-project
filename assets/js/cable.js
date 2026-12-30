(function(){
const $=s=>document.querySelector(s), sec=$('#cab'), stage=$('#cabstage');
if(!sec)return;
if(!window.THREE||matchMedia('(prefers-reduced-motion: reduce)').matches){sec.remove();return}
const T=THREE, R=new T.WebGLRenderer({antialias:true,alpha:true});
R.setPixelRatio(Math.min(devicePixelRatio,2));
R.outputEncoding=T.sRGBEncoding; R.toneMapping=T.ACESFilmicToneMapping;
stage.insertBefore(R.domElement,$('#names'));
const scene=new T.Scene(), cam=new T.PerspectiveCamera(35,1,.1,200);
// studio reflections painted on a canvas
const c=document.createElement('canvas');c.width=1024;c.height=512;
const g=c.getContext('2d');g.fillStyle='#1b222d';g.fillRect(0,0,1024,512);
[[80,60,260,120,'#ffffff'],[500,30,360,70,'#cfe0ff'],[780,180,120,180,'#ffd595'],[330,330,200,50,'#8c6a3a']].forEach(([x,y,w,h,f])=>{g.fillStyle=f;g.fillRect(x,y,w,h)});
const tex=new T.CanvasTexture(c);tex.mapping=T.EquirectangularReflectionMapping;tex.encoding=T.sRGBEncoding;
scene.environment=new T.PMREMGenerator(R).fromEquirectangular(tex).texture;
const key=new T.DirectionalLight(0xffffff,1.2);key.position.set(-4,6,8);scene.add(key);
const flash=new T.PointLight(0xffd080,0,9);flash.position.set(0,.5,2);scene.add(flash);
const mat=o=>new T.MeshStandardMaterial(o);
const gold=mat({color:0xe0ac55,metalness:1,roughness:.25});
const rubber=mat({color:0x17181b,roughness:.38,metalness:.35});
const clear=new T.MeshPhysicalMaterial({color:0xdbe8f5,roughness:.05,metalness:.1,transparent:true,opacity:.32,clearcoat:1,depthWrite:false});
function add(p,geo,m,x,y,z){const o=new T.Mesh(geo,m);o.position.set(x,y,z);p.add(o);return o}
const box=(p,w,h,d,m,x,y,z)=>add(p,new T.BoxGeometry(w,h,d),m,x,y,z);
function cable(p,x,dir){
  const curve=new T.CatmullRomCurve3([[0,0,0],[2,0,0],[5,-.7,-.5],[9,-.3,-1],[18,-1,-2],[40,-1,-2],[90,-1,-2]].map(v=>new T.Vector3(x+dir*v[0],v[1],v[2])));
  add(p,new T.TubeGeometry(curve,400,.24,24),rubber,0,0,0);
  const dots=[0,1,2].map(()=>add(p,new T.SphereGeometry(.27,16,12),new T.MeshBasicMaterial({color:0xffd27a,transparent:true,opacity:.85,blending:T.AdditiveBlending,depthWrite:false}),0,0,0));
  return {curve,dots};
}
// plug: tip at x=0
const P=new T.Group();scene.add(P);
const wires=[0xf4f4f4,0xe8862a,0xe9f3e9,0x2f6fd6,0xdde8fb,0x2f9e55,0xf1e6da,0x7a4a2b];
wires.forEach((col,i)=>{const z=(i-3.5)*.12;
  box(P,1.5,.08,.08,mat({color:col,roughness:.4}),-.9,0,z);
  box(P,.55,.22,.06,gold,-.32,.3,z)});
box(P,1.7,.8,1.15,clear,-.85,0,0);
box(P,1.1,.07,.5,clear,-.95,-.56,0).rotation.z=.16;
add(P,new T.CylinderGeometry(.56,.3,1,32),rubber,-2.2,0,0).rotation.z=-Math.PI/2;
for(let i=0;i<4;i++)add(P,new T.TorusGeometry(.5-i*.055,.035,12,32),rubber,-1.85-i*.2,0,0).rotation.y=Math.PI/2;
const a=cable(P,-2.65,-1);
// socket: opening at x=0
const S=new T.Group();scene.add(S);
const shell=mat({color:0xc9974a,metalness:1,roughness:.32});
box(S,1.8,.3,1.8,shell,.9,.63,0);box(S,1.8,.3,1.8,shell,.9,-.63,0);
box(S,1.8,.96,.28,shell,.9,0,.76);box(S,1.8,.96,.28,shell,.9,0,-.76);
box(S,.25,.96,1.24,mat({color:0x10141a}),1.7,0,0);
const led=mat({color:0x222222,emissive:0x000000});
[-.45,.45].forEach(z=>add(S,new T.SphereGeometry(.09,16,12),led,.4,.8,z));
add(S,new T.CylinderGeometry(.3,.55,.7,32),rubber,2.15,0,0).rotation.z=-Math.PI/2;
const b=cable(S,2.45,1);
const clamp=v=>Math.max(0,Math.min(1,v));
function size(){const w=stage.clientWidth,h=stage.clientHeight;R.setSize(w,h);cam.aspect=w/h;
  const d=Math.max(12,15/cam.aspect);cam.position.set(-d*.22,d*.24,d);cam.lookAt(0,-.7,0);cam.updateProjectionMatrix()}
addEventListener('resize',size);size();
const still=matchMedia('(prefers-reduced-motion: reduce)').matches;
let s=0;
(function frame(t){
  const r=sec.getBoundingClientRect(),p=clamp(-r.top/(r.height-innerHeight||1));
  document.body.classList.toggle('cabling',r.bottom>innerHeight*.5);
  if(r.bottom<0){requestAnimationFrame(frame);return}
  s=still?p:s+(p-s)*.1;
  const k=clamp(s/.6),e=k*k*(3-2*k),n=clamp((s-.6)/.08),on=n>.98;
  P.position.x=-4+3.6*e+n*n*1.7;S.position.x=4-4*e;
  P.rotation.x=(1-e)*1.2;S.rotation.x=-(1-e)*.9;
  P.position.y=S.position.y=still?0:Math.sin(t/700||0)*.08*(1-n);
  led.color.set(on?0x55ff99:0x222222);led.emissive.set(on?0x22cc66:0x000000);
  flash.intensity=on?1+4*clamp(1-(s-.68)/.15):0;
  [a,b].forEach((q,j)=>q.dots.forEach((d,i)=>{d.visible=on&&!still;
    let u=((t||0)/2500+i/3)%1;if(!j)u=1-u;d.position.copy(q.curve.getPoint(u*.45))}));
  $('#names').style.opacity=1-clamp((s-.6)/.1);
  $('#hint').style.opacity=1-clamp(s*8);
  stage.style.opacity=1-clamp((s-.82)/.16);
  R.render(scene,cam);requestAnimationFrame(frame);
})(0);
})();
