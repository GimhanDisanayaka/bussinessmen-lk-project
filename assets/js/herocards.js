(()=>{const s=document.getElementById('walk'),h=s&&s.querySelector('.hc');if(!h)return;
// fade out on scroll so the existing side cards can take over
function f(){const r=s.getBoundingClientRect(),p=Math.max(0,-r.top/(r.height-innerHeight||1)),o=Math.max(0,1-p*10);
h.style.opacity=o;h.style.visibility=o?'visible':'hidden';h.style.transform=`translateX(${(1-o)*80}px)`}
addEventListener('scroll',f,{passive:true});f()})();
