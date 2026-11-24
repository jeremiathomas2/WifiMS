let sidebarCollapsed = false;
const themeStorageKey = 'wifi-manage-theme';
const sidebarStorageKey = 'wifi-manage-sidebar-collapsed';
const isMobile = () => window.innerWidth <= 900;
const byId = (id) => document.getElementById(id);
try {
  sidebarCollapsed = localStorage.getItem(sidebarStorageKey) === '1' || !!document.getElementById('sidebar')?.classList.contains('collapsed');
} catch (error) {}
function persistSidebarState(){try{localStorage.setItem(sidebarStorageKey,sidebarCollapsed?'1':'0')}catch(error){}}
function getStoredTheme(){try{return localStorage.getItem(themeStorageKey);}catch(error){return null;}}
function persistTheme(theme){try{localStorage.setItem(themeStorageKey,theme);}catch(error){}}
function syncThemeControls(theme){
  document.querySelectorAll('[data-theme-toggle]').forEach((toggle)=>{
    const nextTheme = theme === 'dark' ? 'light' : 'dark';
    toggle.setAttribute('aria-label',`Switch to ${nextTheme} mode`);
    toggle.setAttribute('title',`Switch to ${nextTheme} mode`);
  });
  byId('themeTogglePanel')?.classList.toggle('on',theme==='light');
}
function applyTheme(theme,{persist=true}={}){
  const normalized = theme === 'light' ? 'light' : 'dark';
  document.documentElement.setAttribute('data-theme',normalized);
  if(persist){persistTheme(normalized);}
  syncThemeControls(normalized);
}
function syncSidebarControls(){byId('compactToggle')?.classList.toggle('on',sidebarCollapsed);const icon=byId('sidebarIcon');if(!icon)return;icon.classList.toggle('fa-bars',!sidebarCollapsed);icon.classList.toggle('fa-indent',sidebarCollapsed);}
function toggleSidebar(){const sidebar=byId('sidebar');if(!sidebar)return;if(isMobile()){toggleMobileSidebar();return;}sidebarCollapsed=!sidebarCollapsed;sidebar.classList.toggle('collapsed',sidebarCollapsed);persistSidebarState();syncSidebarControls();}
function toggleMobileSidebar(){byId('sidebar')?.classList.toggle('mobile-open');byId('mobileOverlay')?.classList.toggle('active');}
function toggleSubmenu(id,e){if(e)e.stopPropagation();const item=byId(id);if(!item)return;const open=item.classList.contains('open');document.querySelectorAll('.nav-item.open').forEach((el)=>{if(el.id!==id)el.classList.remove('open')});item.classList.toggle('open',!open);}
function openModal(id){byId(id)?.classList.add('open')} function closeModal(id){byId(id)?.classList.remove('open')}
function openExtendModal(btn,id,name){const form=byId('extendSubscriptionForm');const label=byId('extendSubscriptionLabel');if(form)form.action=btn.dataset.url;if(label)label.textContent='Add a package duration to the subscription for '+(name||'this subscriber')+'.';openModal('extendSubscriptionModal')}
function toggleDropdown(id){const d=byId(id);if(!d)return;const open=d.classList.contains('open');document.querySelectorAll('.dropdown.open').forEach((el)=>el.classList.remove('open'));if(!open)d.classList.add('open')}
function toggleNotifications(){byId('notifPanel')?.classList.toggle('open');closeSettings()}
function openSettings(){byId('settingsPanel')?.classList.add('open');byId('settingsOverlay')?.classList.add('open');byId('notifPanel')?.classList.remove('open')}
function closeSettings(){byId('settingsPanel')?.classList.remove('open');byId('settingsOverlay')?.classList.remove('open')}
function toggleTheme(){const dark=document.documentElement.getAttribute('data-theme')==='dark';applyTheme(dark?'light':'dark')}
function setColor(btn){if(!btn)return;document.documentElement.style.setProperty(btn.dataset.var,btn.dataset.val);btn.closest('.color-swatches')?.querySelectorAll('.swatch').forEach((s)=>s.classList.remove('active'));btn.classList.add('active')}
function setAccent(btn){if(!btn)return;document.documentElement.style.setProperty('--brand-primary',btn.dataset.val);document.documentElement.style.setProperty('--sidebar-active-text',btn.dataset.val);btn.closest('.color-swatches')?.querySelectorAll('.swatch').forEach((s)=>s.classList.remove('active'));btn.classList.add('active')}
function toggleCompactSidebar(){const sidebar=byId('sidebar');const btn=byId('compactToggle');if(!sidebar||!btn)return;sidebarCollapsed=!sidebarCollapsed;sidebar.classList.toggle('collapsed',sidebarCollapsed);persistSidebarState();syncSidebarControls()}
function toggleAnimations(){byId('animToggle')?.classList.toggle('on')} function toggleHover(){byId('hoverToggle')?.classList.toggle('on')}
function resetSettings(){document.documentElement.removeAttribute('style');applyTheme('dark');byId('animToggle')?.classList.add('on');byId('hoverToggle')?.classList.add('on');byId('sidebar')?.classList.remove('collapsed');sidebarCollapsed=false;persistSidebarState();syncSidebarControls();document.querySelectorAll('.swatch').forEach((s,i)=>s.classList.toggle('active',i===0))}
function renderCharts(){document.querySelectorAll('[data-chart-values]').forEach((el)=>{const vals=(el.dataset.chartValues||'').split(',').map((v)=>Number(v.trim())).filter((v)=>!Number.isNaN(v));el.innerHTML='';vals.forEach((v)=>{const bar=document.createElement('div');bar.className='chart-bar';bar.style.height=`${v}%`;el.appendChild(bar)})})}
function copyPin(button,pin){const fallback=()=>{button.querySelector('i').className='fas fa-check';button.title='Copied';setTimeout(()=>{button.querySelector('i').className='fas fa-copy';button.title='Copy PIN'},1500)};if(navigator.clipboard&&window.isSecureContext){navigator.clipboard.writeText(pin).then(fallback).catch(fallback)}else{const ta=document.createElement('textarea');ta.value=pin;ta.style.position='fixed';ta.style.opacity='0';document.body.appendChild(ta);ta.select();try{document.execCommand('copy')}catch(error){}document.body.removeChild(ta);fallback()}}
function togglePassword(inputId,btn){const input=document.getElementById(inputId);if(!input)return;const show=input.type==='password';input.type=show?'text':'password';if(btn){const icon=btn.querySelector('i');if(icon)icon.className=show?'fas fa-eye-slash':'fas fa-eye';btn.setAttribute('aria-label',show?'Hide password':'Show password');btn.setAttribute('title',show?'Hide password':'Show password')}}
function openEditPackageModal(btn){
  const form=document.getElementById('editPlanForm');
  if(!form||!btn)return;
  form.action=btn.dataset.url;
  const set=(name,val)=>{const el=form.querySelector('[name="'+name+'"]');if(el)el.value=(val==null?'':val)};
  set('package_id',btn.dataset.id);
  set('name',btn.dataset.name);
  set('price',btn.dataset.price);
  set('duration_value',btn.dataset.durationValue);
  set('speed_limit_mbps',btn.dataset.speed);
  set('device_limit',btn.dataset.deviceLimit);
  set('hotspot_profile',btn.dataset.profile);
  set('description',btn.dataset.description);
  const unit=form.querySelector('[name="duration_unit"]');
  if(unit&&btn.dataset.durationUnit){Array.prototype.forEach.call(unit.options,(o)=>{o.selected=o.value===btn.dataset.durationUnit})}
  const check=(id,on)=>{const el=document.getElementById(id);if(el)el.checked=!!on};
  check('edit_is_active',btn.dataset.active==='1');
  check('edit_is_featured',btn.dataset.featured==='1');
  openModal('editPlanModal');
}
function setPackagesView(view){
  const mode=view==='list'?'list':'card';
  const grid=document.getElementById('packagesGrid');
  const list=document.getElementById('packagesListView');
  if(grid)grid.hidden=mode!=='card';
  if(list)list.hidden=mode!=='list';
  document.querySelectorAll('.view-switch-btn').forEach((b)=>{b.classList.toggle('active',b.dataset.view===mode)});
  try{localStorage.setItem('wifi-manage-packages-view',mode)}catch(error){}
}
let packageSortKey=null,packageSortDir='asc';
function initPackageTable(){
  const wrap=document.getElementById('packagesListView');
  if(!wrap)return;
  const table=wrap.querySelector('.plan-table');
  const tbody=table?table.querySelector('tbody'):null;
  if(!tbody)return;
  const headers=Array.prototype.slice.call(wrap.querySelectorAll('th.sortable'));
  const rows=()=>Array.prototype.slice.call(tbody.querySelectorAll('tr'));
  const search=document.getElementById('packageTableSearch');
  const filter=document.getElementById('packageStatusFilter');
  const count=document.getElementById('packageTableCount');
  const empty=document.getElementById('packageTableEmpty');
  const total=rows().length;
  const numeric=['price','duration','speed','devices','subs'];
  const colIndex=(key)=>headers.findIndex((h)=>h.dataset.sort===key);
  const cellVal=(row,key)=>{const td=row.children[colIndex(key)];if(!td)return '';return td.dataset.val!=null?td.dataset.val:td.textContent.trim()};
  function applyFilters(){
    const q=search?(search.value||'').toLowerCase():'';
    const st=filter?filter.value:'all';
    let visible=0;
    rows().forEach((row)=>{
      let show=(row.dataset.search||'').indexOf(q)!==-1;
      if(show&&st!=='all'){
        show=st==='featured'?row.dataset.featured==='1':row.dataset.status===st;
      }
      row.style.display=show?'':'none';
      if(show)visible++;
    });
    if(count)count.textContent=visible+' of '+total+' packages';
    if(empty)empty.hidden=visible!==0;
    if(packageSortKey)applySort();
  }
  function applySort(){
    const key=packageSortKey;
    if(!key)return;
    const dir=packageSortDir==='asc'?1:-1;
    const visible=rows().filter((r)=>r.style.display!=='none');
    const isNum=numeric.indexOf(key)!==-1;
    visible.sort((a,b)=>{
      const av=cellVal(a,key),bv=cellVal(b,key);
      const c=isNum?(parseFloat(av)||0)-(parseFloat(bv)||0):String(av).localeCompare(String(bv));
      return c*dir;
    });
    visible.forEach((r)=>tbody.appendChild(r));
    headers.forEach((h)=>{
      const on=h.dataset.sort===key;
      h.classList.toggle('active',on);
      const ic=h.querySelector('i');
      if(ic)ic.className=on?'fas fa-sort-'+('asc'===packageSortDir?'up':'down'):'fas fa-sort';
    });
  }
  headers.forEach((h)=>{
    h.addEventListener('click',()=>{
      const key=h.dataset.sort;
      if(packageSortKey===key){packageSortDir=packageSortDir==='asc'?'desc':'asc'}
      else{packageSortKey=key;packageSortDir='asc'}
      applySort();
      try{localStorage.setItem('wifi-manage-packages-sort',key+':'+packageSortDir)}catch(error){}
    });
  });
  if(search)search.addEventListener('input',applyFilters);
  if(filter)filter.addEventListener('change',applyFilters);
  let savedSort=null;
  try{savedSort=localStorage.getItem('wifi-manage-packages-sort')}catch(error){}
  if(savedSort){
    const parts=savedSort.split(':');
    if(headers.some((h)=>h.dataset.sort===parts[0])){packageSortKey=parts[0];packageSortDir=parts[1]==='desc'?'desc':'asc'}
  }
  applyFilters();
}
window.toggleSidebar=toggleSidebar;window.toggleMobileSidebar=toggleMobileSidebar;window.toggleSubmenu=toggleSubmenu;window.openModal=openModal;window.closeModal=closeModal;window.toggleDropdown=toggleDropdown;window.toggleNotifications=toggleNotifications;window.openSettings=openSettings;window.closeSettings=closeSettings;window.toggleTheme=toggleTheme;window.setColor=setColor;window.setAccent=setAccent;window.toggleCompactSidebar=toggleCompactSidebar;window.toggleAnimations=toggleAnimations;window.toggleHover=toggleHover;window.resetSettings=resetSettings;window.togglePassword=togglePassword;window.openEditPackageModal=openEditPackageModal;window.setPackagesView=setPackagesView;
document.addEventListener('DOMContentLoaded',()=>{syncSidebarControls();document.querySelectorAll('.nav-link.active,.submenu-item.active').forEach((el)=>{const item=el.closest('.nav-item');if(item)item.classList.add('is-active')});applyTheme(getStoredTheme()||document.documentElement.getAttribute('data-theme')||'dark',{persist:false});renderCharts();initPackageTable();document.querySelectorAll('.modal-overlay').forEach((overlay)=>overlay.addEventListener('click',(e)=>{if(e.target===overlay)overlay.classList.remove('open')}));document.addEventListener('click',(e)=>{if(!e.target.closest('.dropdown'))document.querySelectorAll('.dropdown.open').forEach((el)=>el.classList.remove('open'))});document.addEventListener('keydown',(e)=>{if(e.key==='Escape'){document.querySelectorAll('.modal-overlay.open').forEach((el)=>el.classList.remove('open'));document.querySelectorAll('.dropdown.open').forEach((el)=>el.classList.remove('open'));byId('notifPanel')?.classList.remove('open');closeSettings()}});let savedPackagesView=null;try{savedPackagesView=localStorage.getItem('wifi-manage-packages-view')}catch(error){}if(savedPackagesView==='list'){setPackagesView('list')}});
