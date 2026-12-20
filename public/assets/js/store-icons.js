// Decorative icons only. Keep labels, URLs and event handlers intact.
(() => {
  const paths = {
    tag:'M3 4v8l9 9 9-9-9-9H4ZM8 7a1 1 0 1 0 0 2 1 1 0 1 0 0-2Z',
    categories:'M3 3h7v7H3ZM14 3h7v7h-7ZM3 14h7v7H3ZM14 14h7v7h-7Z',
    products:'M3 7l9-5 9 5v10l-9 5-9-5ZM3 7l9 5 9-5m-9 5v10M7.5 4.5l9 5',
    dashboard:'M3 3v18h18M8 16v-5m5 5V5m5 11V9',
    brands:'M12 2l9 5-2 10-7 5-7-5L3 7ZM8 12l3 3 5-6',
    attributes:'M3 6h4m4 0h10M3 17h10m4 0h4M7 3h4v6H7ZM13 14h4v6h-4Z',
    orders:'M5 5h3m8 0h3v16H5V5M8 3h8v4H8ZM9 12h6m-6 4h4',
    customers:'M12 8a4 4 0 1 1-8 0 4 4 0 1 1 8 0ZM2 20a6 5 0 0 1 12 0M16 4a4 4 0 0 1 0 8m1 3q5 0 5 5',
    inventory:'M2 21V8l10-5 10 5v13ZM6 21V11h12v10M6 14h12M6 17h12',
    datahub:'M7 3v17m-4-4 4 4 4-4M17 21V4m-4 4 4-4 4 4',
    reviews:'m12 2 3 6 7 1-5 5 1 7-6-3-6 3 1-7-5-5 7-1Z',
    users:'M16 7a4 4 0 1 1-8 0 4 4 0 1 1 8 0ZM4 21a8 6 0 0 1 16 0',
    roles:'M12 2 4 5v6q0 7 8 11 8-4 8-11V5ZM8 12l3 3 5-6',
    home:'M2 11 12 3l10 8m-17-2v12h5v-7h4v7h5V9',
  };
  const ns='http://www.w3.org/2000/svg';
  function add(node,key){
    if(!node || !Object.hasOwn(paths,key) || node.querySelector('svg:not(:last-child),i,img,.bs-line'))return;
    const svg=document.createElementNS(ns,'svg'),path=document.createElementNS(ns,'path');
    svg.setAttribute('aria-hidden','true');svg.setAttribute('focusable','false');
    svg.setAttribute('viewBox','0 0 24 24');svg.setAttribute('class','bs-line');
    path.setAttribute('d',paths[key]);svg.append(path);node.prepend(svg);
  }
  document.querySelectorAll('.admin-sidebar nav a').forEach(a=>{
    const key=new URLSearchParams(a.getAttribute('href').split('?').pop()).get('section')||'dashboard';
    add(a,key==='promotions'?'tag':key);
  });
  add(document.querySelector('.admin-sidebar .admin-store-link'),'home');
})();
