(() => {
  'use strict';
  const motion = window.GlassMotion;
  if (!motion) return;
  const main = document.getElementById('main');
  const all = selector => document.querySelectorAll(selector);
  // Reuse the dashboard's selectors for counters, button ripples and page entry.
  all('.stepper button, .catalog-toggle, .filter-pill, .search-image-btn, .card-action, .mobile-menu')
    .forEach(button => button.classList.add('icon-btn'));
  all('.detail-price, .grand-total').forEach(row => row.classList.add('metric'));
  all('.surface,.purchase-panel,.promo,.benefit-bar,.guide-banner').forEach(card=>card.classList.add('glass-card'));
  main.querySelector('h1')?.classList.add('page-head');
  motion.mount(main,{enter:true});
  const price = document.querySelector('.detail-price');
  document.querySelector('[data-purchase]')?.addEventListener('change', e => {
    if (e.target.name === 'variant') motion.animateDetails(price.parentElement,{numbersAt:0});
  });
  const badge = document.querySelector('.cart-link b');
  if (badge && Number(badge.textContent)>0) {
    const count = document.createElement('strong');
    count.textContent = badge.textContent;
    badge.classList.add('metric');
    badge.replaceChildren(count);
    motion.animateDetails(badge.parentElement,{numbersAt:50});
  }

  const tabs = document.querySelector('.catalog-tabs');
  if (tabs) {
    // Adapt the vertical dock's stretch / settle keyframes to a horizontal strip.
    const pill = document.createElement('span');
    pill.className='shop-pill';
    pill.ariaHidden='true';
    tabs.prepend(pill);
    let animation;
    function place(animate=false) {
      const active=tabs.querySelector('[aria-pressed=true]');
      const left=active.offsetLeft, width=active.offsetWidth;
      const from=pill.offsetLeft, oldWidth=pill.offsetWidth;
      animation?.cancel();
      pill.style.left=left+'px';
      pill.style.width=width+'px';
      if (!animate || motion.reduced() || !pill.animate) return;
      const edge=Math.min(from,left);
      const spread={left:edge+'px',width:Math.max(from+oldWidth,left+width)-edge+'px'};
      const easing='cubic-bezier(.22,.8,.2,1)';
      animation=pill.animate([
        {left:from+'px',width:oldWidth+'px',easing},
        {...spread,offset:.46},{...spread,offset:.54,easing},
        {left:left+'px',width:width+'px'}
      ],{duration:480,easing:'linear'});
      const beyond=left+width-tabs.scrollLeft-tabs.clientWidth;
      if(left<tabs.scrollLeft || beyond>0) tabs.scrollTo({left:left+(width-tabs.clientWidth)/2,behavior:'smooth'});
    }
    tabs.classList.add('soft-tabs');
    place();
    tabs.addEventListener('click',e=>{
      if(!e.target.closest('[data-home-filter]'))return;
      place(true);
      if(motion.reduced()) tabs.querySelector('[aria-pressed=true]').scrollIntoView({block:'nearest',inline:'nearest',behavior:'instant'});
    });
    const resize=new ResizeObserver(()=>place());
    tabs.querySelectorAll('button').forEach(button=>resize.observe(button));
    all('[data-home-item]').forEach(card=>card.classList.add('glass-card'));
  }

  // Play the same 350 ms card entry only when the shopper reaches the row.
  if ('IntersectionObserver' in window && !motion.reduced()) {
    const observer=new IntersectionObserver(entries=>{
      let index=0;
      for(const {target,isIntersecting} of entries){
        if(!isIntersecting)continue;
        observer.unobserve(target);
        if(motion.reduced() || target.closest('[data-page-moving]') || target.matches(':focus-within'))continue;
        target.style.setProperty('--shop-delay',Math.min(index++,7)*34+'ms');
        target.classList.add('shop-arrive');
        target.addEventListener('animationend',()=>target.classList.remove('shop-arrive'),{once:true});
      }
    },{threshold:.08});
    all('[data-reveal-group] > *, .catalog-grid > *, .cart-line').forEach(card=>observer.observe(card));
  }
  all('[data-gallery-image]').forEach(button=>button.addEventListener('click',()=>{
    if(!motion.reduced()) all('[data-gallery-main]').forEach(img=>img.animate(
      [{opacity:0,transform:'translateY(8px)'},{opacity:1,transform:'translateY(0)'}],
      {duration:240,easing:'cubic-bezier(.2,.8,.2,1)'}));
  }));
})();

// Keep a single moving surface across the entire desktop navigation row.
(() => {
  const rail = document.querySelector('.desktop-nav .nav-inner');
  if (!rail) return;
  const toggle = rail.querySelector('.catalog-toggle');
  const items = [...rail.querySelectorAll(':scope > a, :scope > .catalog-toggle')];
  const current = rail.querySelector('.nav-active') ||
    (new URLSearchParams(location.search).get('sale') === '1' && rail.querySelector('.deals-link'));
  if(current) current.setAttribute('aria-current','page');
  const indicator = document.createElement('span');
  indicator.className = 'nav-glider';
  indicator.setAttribute('aria-hidden','true');
  rail.prepend(indicator);
  const reduced = matchMedia('(prefers-reduced-motion: reduce)');
  let hovered, selected, movement;
  function sync(instant=false) {
    const focused = items.find(item=>item.matches(':focus-visible'));
    const next = toggle.getAttribute('aria-expanded')==='true' ? toggle :
      hovered || focused || current || toggle;
    if (!rail.offsetWidth || (selected===next && !instant)) return;
    const before = indicator.getBoundingClientRect();
    const target = next.getBoundingClientRect();
    const origin = rail.getBoundingClientRect();
    const x = target.left-origin.left, y = target.top-origin.top+4;
    const transform = (a,b,s=1)=>'translate3d('+a+'px,'+b+'px,0) scaleX('+s+')';
    movement?.cancel();
    selected?.classList.remove('nav-target');
    next.classList.add('nav-target');
    selected=next;
    Object.assign(indicator.style,{
      width:target.width+'px',height:(target.height-8)+'px',transform:transform(x,y)
    });
    if(instant || !before.width || reduced.matches || !indicator.animate)return;
    const dx=before.left-origin.left-x;
    const duration=Math.min(360,240+Math.abs(dx)*.25);
    // Sample the dashboard's cubic ease. Retarget from the rendered position,
    // including the current stretch, when the pointer changes direction.
    const frames=Array.from({length:25},(_,i)=>{
      const t=i/24, remaining=(1-t)**3;
      const width=target.width+(before.width-target.width)*remaining;
      const stretch=Math.min(28,Math.abs(dx)*.12)*Math.sin(Math.PI*t)**2;
      return {transform:transform(x+dx*remaining-stretch/2,
        y+(before.top-origin.top-y)*remaining,(width+stretch)/target.width)};
    });
    movement=indicator.animate(frames,{duration});
  }
  for(const item of items){
    item.addEventListener('pointerenter',e=>{
      if(e.pointerType==='touch')return;
      hovered=item;
      sync();
    });
    item.addEventListener('focus',()=>{if(item.matches(':focus-visible')) hovered=null;sync()});
    item.addEventListener('blur',()=>queueMicrotask(()=>sync()));
  }
  rail.addEventListener('pointerleave',()=>{hovered=null;sync()});
  new MutationObserver(()=>sync()).observe(toggle,{attributes:true,attributeFilter:['aria-expanded']});
  const resize=new ResizeObserver(()=>sync(true));
  [rail,...items].forEach(item=>resize.observe(item));
  reduced.addEventListener('change',()=>sync(true));
  window.addEventListener('pageshow',()=>{hovered=null;sync(true)});
  rail.classList.add('soft-rail');
  sync(true);
})();
