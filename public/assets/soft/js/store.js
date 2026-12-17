(() => {
  const page = document.querySelector('.admin-body #page-content') || document.querySelector('main');
  if (!page) return;
  // Attach the original motion selectors without changing server-rendered forms.
  function prepare() {
    for (const [selector, name] of [
      ['.admin-panel,.surface,.product-card,.promo,.benefit-bar,.category-grid>a,.purchase-panel','glass-card'],
      ['.admin-table','data-table'],['.admin-kpi','metric'],['.admin-kpis','metric-grid']
    ]) page.querySelectorAll(selector).forEach(el=>el.classList.add(name));
    const chart = page.querySelector('.admin-chart');
    if(chart && !chart.querySelector('svg')) {
      const points = [...chart.children];
      const signed = chart.classList.contains('admin-chart-signed');
      const coords = points.map((point,i)=>{
        const fill=point.querySelector('.admin-chart-fill');
        const y=(signed?50:100)-parseFloat(fill.style.height)*(fill.classList.contains('is-negative')?-1:1);
        const x=(i+.5)*100/points.length;
        const dot=document.createElement('i');
        dot.className='chart-dot';
        dot.style.left=x+'%';
        dot.style.top=y+'%';
        dot.title=point.title;
        return [x,y,dot];
      });
      const graph=document.createElement('div');
      graph.className='sales-graph';
      graph.style.setProperty('--chart-end',points.length+1);
      const path='M'+coords.map(([x,y])=>x+' '+y).join(' L');
      const zero=signed?50:100;
      graph.innerHTML='<svg class="glass-sales-plot" viewBox="0 0 100 100" preserveAspectRatio="none"><defs><linearGradient id="sales-tint" x2="0" y2="1"><stop stop-color="currentColor" stop-opacity=".36"/><stop offset="1" stop-color="currentColor" stop-opacity=".02"/></linearGradient></defs><path class="sales-area" fill="url(#sales-tint)" d="'+path+' V'+zero+' H'+coords[0][0]+' Z"/><path class="sales-line" stroke="currentColor" stroke-width="3" vector-effect="non-scaling-stroke" fill="none" d="'+path+'"/></svg>';
      graph.append(...coords.map(row=>row[2]));
      chart.prepend(graph);
      chart.classList.add('line-mode');
    }
  }
  prepare();
  if (!document.body.classList.contains('admin-body')) {
    GlassMotion.mount(page,{enter:true});
    return;
  }
  const workspace=document.getElementById('workspace');
  const {groups,navigate}=GlassNavigation;
  workspace.addEventListener('account:editprofile',()=>location.assign('./'));
  let request;
  workspace.addEventListener('viewchange', async ({detail})=>{
    const url=groups[detail.view].find(row=>row[0]===detail.subview)[2];
    request?.abort();
    // The Campaign dashboard uses its own full-page layout.
    if (new URL(url, location.href).searchParams.get('section') === 'dashboard') {
      location.assign(url);
      return;
    }
    GlassMotion.finish();
    const controller=request=new AbortController();
    try {
      const response=await fetch(url,{signal:controller.signal,cache:'no-store'});
      const doc=new DOMParser().parseFromString(await response.text(),'text/html');
      const next=doc.querySelector('.admin-body #page-content');
      if(!response.ok || !next || doc.body.dataset.groups!==document.body.dataset.groups) {
        location.assign(url);
        return;
      }
      GlassMotion.swap(page,()=>{
        history.pushState(null,'',url);
        document.body.dataset.section=doc.body.dataset.section;
        document.title=doc.title;
        page.replaceChildren(...next.childNodes);
        page.scrollTop=0;
        prepare();
        GlassMotion.mount(page,{enter:true});
      },{enter:true});
    } catch(error) { if(!controller.signal.aborted) location.assign(url); }
  });
  window.addEventListener('popstate',()=>location.reload());
  const input=document.getElementById('global-search-input');
  const results=document.getElementById('global-search-results');
  const search=input.closest('.global-search');
  const normalize=s=>s.toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g,'').replaceAll('đ','d');
  function close() {
    results.hidden=true;
    input.setAttribute('aria-expanded','false');
    search.classList.remove('is-open');
  }
  function show() {
    search.classList.add('is-open');
    results.replaceChildren();
    for(const [view,entries] of Object.entries(groups)) for(const [label,icon] of entries) {
      if(!normalize(label).includes(normalize(input.value.trim())))continue;
      const option=document.createElement('div');
      option.className='global-search-option';
      option.role='option';
      option.innerHTML=GlassNavigation.icon(icon);
      option.append(label);
      option.onclick=()=>{close();input.value='';input.blur();navigate(view,label)};
      results.append(option);
    }
    if(!results.childElementCount) results.textContent='Không tìm thấy mục phù hợp';
    results.hidden=false;
    input.setAttribute('aria-expanded','true');
  }
  input.onfocus=input.oninput=input.onclick=show;
  document.addEventListener('click',e=>{if(!search.contains(e.target))close()});
  document.addEventListener('keydown',e=>{
    if((e.ctrlKey||e.metaKey)&&e.key.toLowerCase()==='k'){e.preventDefault();input.focus();show()}
    if(e.key==='Escape'){close();input.blur()}
    if(e.target!==input || results.hidden)return;
    const options=[...results.children];
    const current=options.findIndex(o=>o.ariaSelected==='true');
    if(e.key==='Enter')options[Math.max(0,current)]?.click();
    if(['ArrowDown','ArrowUp'].includes(e.key)&&options.length){
      e.preventDefault();
      const index=(current+(e.key==='ArrowDown'?1:-1)+options.length)%options.length;
      options.forEach((o,i)=>o.ariaSelected=String(i===index));
      options[index].scrollIntoView({block:'nearest'});
    }
  });
})();
