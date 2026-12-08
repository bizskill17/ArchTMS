(function(){
 const reduced=window.matchMedia('(prefers-reduced-motion: reduce)');
 function init(track){
  if(track.dataset.atwReviewsInit)return;track.dataset.atwReviewsInit='1';
  let direction=1,position=track.scrollLeft,last=0,until=0,focused=false;
  function pause(){until=performance.now()+2200;position=track.scrollLeft;}
  track.addEventListener('pointerdown',pause,{passive:true});
  track.addEventListener('pointerup',pause,{passive:true});
  track.addEventListener('touchmove',pause,{passive:true});
  track.addEventListener('wheel',pause,{passive:true});
  track.addEventListener('keydown',pause);
  track.addEventListener('focusin',()=>{focused=true;});
  track.addEventListener('focusout',()=>{focused=false;pause();});
  function tick(now){
   const dt=last?Math.min(now-last,50):0;last=now;
   const max=Math.max(0,track.scrollWidth-track.clientWidth);
   if(!reduced.matches&&!document.hidden&&!focused&&now>=until&&max>1){
    position=Math.max(0,Math.min(max,position+direction*dt*0.045));
    track.scrollLeft=Math.round(position);
    if(position>=max)direction=-1;else if(position<=0)direction=1;
   }else{position=track.scrollLeft;}
   requestAnimationFrame(tick);
  }
  requestAnimationFrame(tick);
 }
 function start(){document.querySelectorAll('.atw-review-track').forEach(init);}
 if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',start,{once:true});else start();
})();
