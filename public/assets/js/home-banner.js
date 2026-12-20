(() => {
  const root=document.querySelector('.bs-rotator');
  if (!root) return;
  const slides=[...root.querySelectorAll(':scope > section')];
  const dots=[...root.querySelectorAll('[data-dot]')];
  const motion=matchMedia('(prefers-reduced-motion: reduce)');
  let current=0, timer, paused=motion.matches, start=null;
  function schedule(){
    clearTimeout(timer);
    if(!paused && !document.hidden && !start && !slides[current].contains(document.activeElement))
      timer=setTimeout(()=>show(current+1),Number(root.dataset.delay)||4500);
  }
  function show(index){
    current=(index+slides.length)%slides.length;
    slides.forEach((slide,i)=>{
      slide.toggleAttribute('inert',i!==current);
      slide.setAttribute('aria-hidden',String(i!==current));
      dots[i].setAttribute('aria-current',String(i===current));
    });
    schedule();
  }
  root.querySelector('.bs-controls').hidden=false;
  dots.forEach((dot,i)=>dot.onclick=()=>show(i));
  root.querySelectorAll('[data-arrow]').forEach(b=>b.onclick=()=>show(current+Number(b.dataset.arrow)));
  document.addEventListener('visibilitychange',schedule);
  root.addEventListener('focusin',schedule);
  root.addEventListener('focusout',()=>queueMicrotask(schedule));
  motion.addEventListener('change',()=>{paused=motion.matches;schedule()});
  root.addEventListener('touchstart',e=>{
    if(e.touches.length===1 && !e.target.closest('button'))start=e.touches[0];
    else start=null;
    schedule();
  },{passive:true});
  root.addEventListener('touchend',e=>{
    if(!start)return;
    const x=e.changedTouches[0].clientX-start.clientX,y=e.changedTouches[0].clientY-start.clientY;
    start=null;
    if(Math.abs(x)>48 && Math.abs(x)>Math.abs(y)*1.5)show(current+(x<0?1:-1));
    else schedule();
  },{passive:true});
  root.addEventListener('touchcancel',()=>{start=null;schedule()});
  show(0);
})();

(() => {
  const track = matchMedia('(hover:hover) and (pointer:fine) and (prefers-reduced-motion:no-preference)');
  document.querySelectorAll('.home-campaign .bs-rotator,.home-campaign .promo').forEach(area=>{
    let frame=0;
    area.addEventListener('pointermove',event=>{
      if(!track.matches || event.pointerType!=='mouse' || frame) return;
      frame=requestAnimationFrame(()=>{
        frame=0;
        const rect=area.getBoundingClientRect();
        area.style.setProperty('--beam-x',(event.clientX-rect.left)+'px');
        area.style.setProperty('--beam-y',(event.clientY-rect.top)+'px');
      });
    });
    area.addEventListener('pointerleave',()=>{
      cancelAnimationFrame(frame);
      frame=0;
      area.style.removeProperty('--beam-x');
      area.style.removeProperty('--beam-y');
    });
  });
})();
