let sidebarCollapsed = false;
const themeStorageKey = 'wifi-manage-theme';
const sidebarStorageKey = 'wifi-manage-sidebar-collapsed';
const motionStorageKey = 'wifi-manage-motion';
const hoverStorageKey = 'wifi-manage-hover';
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
  document.documentElement.setAttribute('data-theme-preference',normalized);
  if(persist){persistTheme(normalized);}
  syncThemeControls(normalized);
  document.dispatchEvent(new CustomEvent('wi-fi-theme-change',{detail:{theme:normalized}}));
}
function syncSidebarControls(){byId('compactToggle')?.classList.toggle('on',sidebarCollapsed);const icon=byId('sidebarIcon');if(!icon)return;icon.classList.toggle('fa-bars',!sidebarCollapsed);icon.classList.toggle('fa-indent',sidebarCollapsed);}
function toggleSidebar(){const sidebar=byId('sidebar');if(!sidebar)return;if(isMobile()){toggleMobileSidebar();return;}sidebarCollapsed=!sidebarCollapsed;sidebar.classList.toggle('collapsed',sidebarCollapsed);persistSidebarState();syncSidebarControls();}
function toggleMobileSidebar(){byId('sidebar')?.classList.toggle('mobile-open');byId('mobileOverlay')?.classList.toggle('active');}
function toggleSubmenu(id,e){if(e)e.stopPropagation();const item=byId(id);if(!item)return;const open=item.classList.contains('open');document.querySelectorAll('.nav-item.open').forEach((el)=>{if(el.id!==id)el.classList.remove('open')});item.classList.toggle('open',!open);}
function openModal(id){byId(id)?.classList.add('open')} function closeModal(id){byId(id)?.classList.remove('open')}
function openExtendModal(btn,id,name){const form=byId('extendSubscriptionForm');const label=byId('extendSubscriptionLabel');if(form)form.action=btn.dataset.url;if(label)label.textContent='Add a package duration to the subscription for '+(name||'this subscriber')+'.';openModal('extendSubscriptionModal')}
function toggleDropdown(id){const d=byId(id);if(!d)return;const open=d.classList.contains('open');document.querySelectorAll('.dropdown.open').forEach((el)=>el.classList.remove('open'));if(!open)d.classList.add('open')}
function toggleNotifications(){closeSettings();if(window.Notifications){window.Notifications.toggle();return;}byId('notifPanel')?.classList.toggle('open')}
function openSettings(){byId('settingsPanel')?.classList.add('open');byId('settingsOverlay')?.classList.add('open');byId('notifPanel')?.classList.remove('open')}
function closeSettings(){byId('settingsPanel')?.classList.remove('open');byId('settingsOverlay')?.classList.remove('open')}
function toggleTheme(){const dark=document.documentElement.getAttribute('data-theme')==='dark';applyTheme(dark?'light':'dark')}
function setColor(btn){if(!btn)return;document.documentElement.style.setProperty(btn.dataset.var,btn.dataset.val);btn.closest('.color-swatches')?.querySelectorAll('.swatch').forEach((s)=>s.classList.remove('active'));btn.classList.add('active')}
function setAccent(btn){if(!btn)return;document.documentElement.style.setProperty('--brand-primary',btn.dataset.val);document.documentElement.style.setProperty('--sidebar-active-text',btn.dataset.val);btn.closest('.color-swatches')?.querySelectorAll('.swatch').forEach((s)=>s.classList.remove('active'));btn.classList.add('active')}
function toggleCompactSidebar(){const sidebar=byId('sidebar');const btn=byId('compactToggle');if(!sidebar||!btn)return;sidebarCollapsed=!sidebarCollapsed;sidebar.classList.toggle('collapsed',sidebarCollapsed);persistSidebarState();syncSidebarControls()}
function toggleAnimations(){
  const button=byId('animToggle');
  const enabled=!button?.classList.contains('on');
  button?.classList.toggle('on',enabled);
  document.documentElement.classList.toggle('motion-reduced',!enabled);
  try{localStorage.setItem(motionStorageKey,enabled?'on':'off')}catch(error){}
}
function toggleHover(){
  const button=byId('hoverToggle');
  const enabled=!button?.classList.contains('on');
  button?.classList.toggle('on',enabled);
  document.documentElement.classList.toggle('hover-disabled',!enabled);
  try{localStorage.setItem(hoverStorageKey,enabled?'on':'off')}catch(error){}
}
function syncMotionPreferences(){
  let motion='on';
  let hover='on';
  try{motion=localStorage.getItem(motionStorageKey)||'on';hover=localStorage.getItem(hoverStorageKey)||'on'}catch(error){}
  byId('animToggle')?.classList.toggle('on',motion!=='off');
  byId('hoverToggle')?.classList.toggle('on',hover!=='off');
  document.documentElement.classList.toggle('motion-reduced',motion==='off');
  document.documentElement.classList.toggle('hover-disabled',hover==='off');
}
function resetSettings(){document.documentElement.removeAttribute('style');applyTheme('dark');byId('animToggle')?.classList.add('on');byId('hoverToggle')?.classList.add('on');document.documentElement.classList.remove('motion-reduced','hover-disabled');try{localStorage.removeItem(motionStorageKey);localStorage.removeItem(hoverStorageKey)}catch(error){}byId('sidebar')?.classList.remove('collapsed');sidebarCollapsed=false;persistSidebarState();syncSidebarControls();document.querySelectorAll('.swatch').forEach((s,i)=>s.classList.toggle('active',i===0))}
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
    if(window.AdvancedTables)window.AdvancedTables.refresh();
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
function applySavedPackagesView(){let savedPackagesView=null;try{savedPackagesView=localStorage.getItem('wifi-manage-packages-view')}catch(error){}if(savedPackagesView==='list'){setPackagesView('list')}}
document.addEventListener('DOMContentLoaded',()=>{syncSidebarControls();syncMotionPreferences();document.querySelectorAll('.nav-link.active,.submenu-item.active').forEach((el)=>{const item=el.closest('.nav-item');if(item)item.classList.add('is-active')});applyTheme(getStoredTheme()||document.documentElement.getAttribute('data-theme')||'dark',{persist:false});renderCharts();initPackageTable();applySavedPackagesView();document.addEventListener('click',(e)=>{const overlay=e.target.closest('.modal-overlay');if(overlay&&e.target===overlay)overlay.classList.remove('open');if(!e.target.closest('.dropdown'))document.querySelectorAll('.dropdown.open').forEach((el)=>el.classList.remove('open'))});document.addEventListener('keydown',(e)=>{if(e.key==='Escape'){document.querySelectorAll('.modal-overlay.open').forEach((el)=>el.classList.remove('open'));document.querySelectorAll('.dropdown.open').forEach((el)=>el.classList.remove('open'));byId('notifPanel')?.classList.remove('open');closeSettings()}})});

/* -------------------------------------------------------------------------
 * Advanced table pagination
 * ---------------------------------------------------------------------- */
(function () {
  var storageKey = 'wifi-manage-table-page-size';
  var allowedSizes = [10, 25, 50, 100];
  var tables = [];
  var defaultPageSize = 10;

  function storedPageSize() {
    var size = defaultPageSize;
    try {
      var saved = parseInt(localStorage.getItem(storageKey), 10);
      if (allowedSizes.indexOf(saved) !== -1) size = saved;
    } catch (error) {}
    return size;
  }

  function persistPageSize(size) {
    try { localStorage.setItem(storageKey, String(size)); } catch (error) {}
  }

  function isServerPaginated(table) {
    if (table.closest('.pagination-wrap')) return true;
    if (table.querySelector('#detailTableBody')) return true;
    var card = table.closest('.card');
    return !!(card && (card.querySelector('.pagination-wrap') || card.querySelector('.analytics-table-footer')));
  }

  function createPageButton(label, page, options) {
    options = options || {};
    var tag = options.disabled ? 'span' : 'button';
    var button = document.createElement(tag);
    button.className = 'adv-page-btn' + (options.active ? ' active' : '') + (options.disabled ? ' disabled' : '');
    button.innerHTML = label;
    if (tag === 'button') {
      button.type = 'button';
      button.dataset.page = String(page);
      button.setAttribute('aria-label', options.ariaLabel || ('Page ' + page));
    } else {
      button.setAttribute('aria-disabled', 'true');
      button.setAttribute('aria-label', options.ariaLabel || 'Unavailable');
    }
    if (options.active) button.setAttribute('aria-current', 'page');
    return button;
  }

  function initTable(table, index) {
    if (table.dataset.advReady === '1') return;
    if (isServerPaginated(table)) { table.dataset.advReady = '1'; return; }

    var tbody = table.tBodies && table.tBodies[0];
    if (!tbody) return;

    var rows = Array.prototype.slice.call(tbody.rows).filter(function (row) {
      return !row.classList.contains('adv-empty-row') && !row.querySelector('td[colspan]');
    });
    table.dataset.advReady = '1';
    if (!rows.length) return;

    var page = 1;
    var pageSize = storedPageSize();
    var wrapper = table.closest('.table-wrapper') || table;
    var toolbar = document.createElement('div');
    toolbar.className = 'adv-table-toolbar';
    toolbar.innerHTML = '<div class="adv-table-summary" aria-live="polite"></div>' +
      '<div class="adv-table-controls">' +
        '<label class="adv-table-page-size">Rows <select aria-label="Rows per page"></select></label>' +
        '<div class="adv-pagination" role="navigation" aria-label="Table pagination"></div>' +
      '</div>';

    var select = toolbar.querySelector('select');
    allowedSizes.forEach(function (size) {
      var option = document.createElement('option');
      option.value = String(size);
      option.textContent = String(size);
      select.appendChild(option);
    });
    select.value = String(pageSize);
    select.addEventListener('change', function () {
      pageSize = parseInt(select.value, 10) || defaultPageSize;
      page = 1;
      persistPageSize(pageSize);
      render();
    });

    var summary = toolbar.querySelector('.adv-table-summary');
    var pager = toolbar.querySelector('.adv-pagination');
    wrapper.insertAdjacentElement('afterend', toolbar);

    function render() {
      var currentRows = Array.prototype.slice.call(tbody.rows).filter(function (row) {
        return !row.querySelector('td[colspan]');
      });

      currentRows.forEach(function (row) {
        row.hidden = false;
      });

      var eligible = currentRows.filter(function (row) {
        return row.style.display !== 'none';
      });
      var total = eligible.length;
      var last = Math.max(1, Math.ceil(total / pageSize));
      if (page > last) page = last;
      if (page < 1) page = 1;

      var start = (page - 1) * pageSize;
      var end = Math.min(start + pageSize, total);

      eligible.forEach(function (row, position) {
        row.hidden = position < start || position >= end;
      });

      if (total === 0) {
        summary.innerHTML = 'No matching records';
      } else {
        summary.innerHTML = 'Showing <strong>' + (start + 1) + '</strong>&ndash;<strong>' + end + '</strong> of <strong>' + total + '</strong>';
      }

      pager.innerHTML = '';
      pager.appendChild(createPageButton('<i class="fas fa-chevron-left" aria-hidden="true"></i>', page - 1, {
        disabled: page <= 1,
        ariaLabel: 'Previous page'
      }));

      var windowStart = Math.max(1, page - 2);
      var windowEnd = Math.min(last, page + 2);

      if (windowStart > 1) {
        pager.appendChild(createPageButton('1', 1));
        if (windowStart > 2) {
          var leading = document.createElement('span');
          leading.className = 'adv-page-ellipsis';
          leading.setAttribute('aria-hidden', 'true');
          leading.innerHTML = '&hellip;';
          pager.appendChild(leading);
        }
      }

      for (var number = windowStart; number <= windowEnd; number += 1) {
        pager.appendChild(createPageButton(String(number), number, {
          active: number === page,
          ariaLabel: 'Page ' + number
        }));
      }

      if (windowEnd < last) {
        if (windowEnd < last - 1) {
          var trailing = document.createElement('span');
          trailing.className = 'adv-page-ellipsis';
          trailing.setAttribute('aria-hidden', 'true');
          trailing.innerHTML = '&hellip;';
          pager.appendChild(trailing);
        }
        pager.appendChild(createPageButton(String(last), last, { ariaLabel: 'Page ' + last }));
      }

      pager.appendChild(createPageButton('<i class="fas fa-chevron-right" aria-hidden="true"></i>', page + 1, {
        disabled: page >= last,
        ariaLabel: 'Next page'
      }));

      if (select.value !== String(pageSize)) select.value = String(pageSize);
    }

    pager.addEventListener('click', function (event) {
      var button = event.target.closest('[data-page]');
      if (!button) return;
      var nextPage = parseInt(button.dataset.page, 10);
      if (!nextPage || nextPage === page) return;
      page = nextPage;
      render();
    });

    tables.push({ table: table, render: render });
    render();
  }

  function init() {
    tables = tables.filter(function (entry) { return document.contains(entry.table); });
    Array.prototype.forEach.call(document.querySelectorAll('table'), initTable);
    refreshAll();
  }

  function refreshAll() {
    tables.forEach(function (entry) {
      if (!document.contains(entry.table)) return;
      try { entry.render(); } catch (error) {}
    });
  }

  var refreshTimer = null;
  function scheduleRefresh() {
    window.clearTimeout(refreshTimer);
    refreshTimer = window.setTimeout(refreshAll, 60);
  }

  window.AdvancedTables = { init: init, refresh: refreshAll, refreshAll: refreshAll };
  document.addEventListener('DOMContentLoaded', init);
  document.addEventListener('input', scheduleRefresh, true);
  document.addEventListener('change', scheduleRefresh, true);
}());

/* -------------------------------------------------------------------------
 * Three-dot row action menus (portal so table overflow cannot clip them)
 * ---------------------------------------------------------------------- */
(function () {
  var openMenu = null;
  var openButton = null;
  var openOrigin = null;

  function closeMenu() {
    if (!openMenu) return;
    openMenu.classList.remove('open', 'table-actions-popover');
    openMenu.removeAttribute('style');
    if (openOrigin) openOrigin.appendChild(openMenu);
    if (openButton) openButton.setAttribute('aria-expanded', 'false');
    openMenu = null;
    openButton = null;
    openOrigin = null;
  }

  function positionMenu(button, menu) {
    menu.classList.add('open', 'table-actions-popover');
    document.body.appendChild(menu);
    menu.querySelectorAll('a[href], .btn').forEach(function (item) {
      item.setAttribute('role', 'menuitem');
    });
    var rect = button.getBoundingClientRect();
    var width = menu.offsetWidth;
    var height = menu.offsetHeight;
    var left = Math.min(rect.right - width, window.innerWidth - width - 12);
    left = Math.max(12, left);
    var top = rect.bottom + 8;
    if (top + height > window.innerHeight - 12) {
      top = Math.max(12, rect.top - height - 8);
    }
    menu.style.left = left + 'px';
    menu.style.top = top + 'px';
  }

  function toggleMenu(button) {
    if (openMenu && openButton === button) {
      closeMenu();
      return;
    }

    var container = button.closest('.table-actions');
    var menu = container && container.querySelector('[data-table-actions-menu]');
    if (!menu) return;

    closeMenu();

    openMenu = menu;
    openButton = button;
    openOrigin = container;
    button.setAttribute('aria-expanded', 'true');
    positionMenu(button, menu);
  }

  document.addEventListener('click', function (event) {
    var button = event.target.closest('[data-table-actions-toggle]');
    if (button) {
      event.preventDefault();
      event.stopPropagation();
      toggleMenu(button);
      return;
    }
    if (openMenu && !event.target.closest('[data-table-actions-menu]')) closeMenu();
  });

  document.addEventListener('keydown', function (event) {
    if (event.key === 'Escape') closeMenu();
  });

  window.addEventListener('resize', closeMenu, { passive: true });
  window.addEventListener('scroll', closeMenu, { passive: true, capture: true });
  window.TableActions = { close: closeMenu };
}());

/* -------------------------------------------------------------------------
 * PJAX navigation: the sidebar/header stay mounted while page content swaps.
 * ---------------------------------------------------------------------- */
(function () {
  var controller = null;
  var progress = null;
  var progressTimer = null;

  function beginProgress() {
    progress = progress || document.getElementById('pjaxProgress');
    if (!progress) return;
    window.clearTimeout(progressTimer);
    progress.classList.add('active');
    progress.style.width = '18%';
    progressTimer = window.setTimeout(function () { progress.style.width = '72%'; }, 160);
  }

  function endProgress() {
    if (!progress) return;
    window.clearTimeout(progressTimer);
    progress.style.width = '100%';
    progressTimer = window.setTimeout(function () {
      progress.classList.remove('active');
      progress.style.width = '0';
    }, 260);
  }

  function skipPath(pathname) {
    return pathname.indexOf('/portal') === 0 ||
      pathname.indexOf('/hotspot') === 0 ||
      pathname.indexOf('/auth/') === 0 ||
      pathname === '/logout' ||
      pathname.indexOf('/export') !== -1 ||
      pathname.indexOf('/pdf') !== -1;
  }

  function eligibleLink(link) {
    if (!link || !link.getAttribute('href')) return false;
    if (link.target && link.target !== '_self') return false;
    if (link.hasAttribute('download')) return false;
    if (link.dataset.pjax === 'false' || link.dataset.noPjax !== undefined) return false;
    if (link.closest('[data-pjax-ignore]')) return false;

    var url = new URL(link.href, window.location.href);
    if (url.origin !== window.location.origin) return false;
    if (skipPath(url.pathname)) return false;
    if (url.hash && url.pathname === window.location.pathname && url.search === window.location.search) return false;
    if (/\.(pdf|csv|xlsx?|zip|png|jpe?g|gif|svg|ico|woff2?|ttf)$/i.test(url.pathname)) return false;
    return true;
  }

  function syncPageStyles(doc) {
    var incoming = new Set();
    doc.querySelectorAll('link[rel="stylesheet"]').forEach(function (link) {
      var href = link.getAttribute('href');
      if (href) incoming.add(new URL(href, window.location.href).href);
    });

    document.querySelectorAll('link[data-pjax-asset]').forEach(function (link) {
      if (!incoming.has(link.href)) link.remove();
    });

    var current = new Set();
    document.querySelectorAll('link[rel="stylesheet"]').forEach(function (link) {
      current.add(link.href);
    });

    incoming.forEach(function (href) {
      if (current.has(href)) return;
      var link = document.createElement('link');
      link.rel = 'stylesheet';
      link.href = href;
      link.dataset.pjaxAsset = '1';
      document.head.appendChild(link);
    });
  }

  function loadPageScripts(doc) {
    return new Promise(function (resolve) {
      var container = document.getElementById('pageScripts');
      if (!container) { resolve(); return; }
      container.innerHTML = '';
      var incoming = doc.getElementById('pageScripts');
      if (!incoming) { resolve(); return; }

      var scripts = Array.prototype.slice.call(incoming.querySelectorAll('script'));
      var index = 0;

      function next() {
        if (index >= scripts.length) { resolve(); return; }
        var source = scripts[index];
        index += 1;
        var script = document.createElement('script');
        Array.prototype.forEach.call(source.attributes, function (attribute) {
          script.setAttribute(attribute.name, attribute.value);
        });

        if (source.src) {
          script.onload = next;
          script.onerror = next;
        } else {
          script.text = source.textContent || source.text || '';
        }

        container.appendChild(script);
        if (!source.src) next();
      }

      next();
    });
  }

  function updateActiveNavigation(url) {
    document.querySelectorAll('.sidebar a[href]').forEach(function (link) {
      var linkUrl = new URL(link.href, window.location.href);
      var active = linkUrl.pathname === url.pathname;
      link.classList.toggle('active', active);
      if (active) {
        var item = link.closest('.nav-item');
        if (item && item.classList.contains('has-submenu')) {
          document.querySelectorAll('.nav-item.open').forEach(function (other) {
            if (other !== item) other.classList.remove('open');
          });
          item.classList.add('open');
        }
      }
    });
    document.querySelectorAll('.nav-item.is-active').forEach(function (item) {
      item.classList.remove('is-active');
    });
    document.querySelectorAll('.sidebar .active').forEach(function (element) {
      var item = element.closest('.nav-item');
      if (item) item.classList.add('is-active');
    });
    document.querySelectorAll('.nav-item.has-submenu').forEach(function (item) {
      var button = Array.prototype.find.call(item.children, function (child) {
        return child.classList && child.classList.contains('nav-link');
      });
      if (!button) return;
      button.classList.toggle('active', !!item.querySelector('.submenu-item.active'));
    });
  }

  function updateChrome(doc, url) {
    var incomingBreadcrumb = doc.getElementById('pageBreadcrumb');
    var currentBreadcrumb = document.getElementById('pageBreadcrumb');
    if (incomingBreadcrumb && currentBreadcrumb) currentBreadcrumb.innerHTML = incomingBreadcrumb.innerHTML;
    if (doc.title) document.title = doc.title;
    updateActiveNavigation(url);
    syncPageStyles(doc);
  }

  function cleanupPage() {
    if (typeof window.__pjaxLeave === 'function') {
      try { window.__pjaxLeave(); } catch (error) {}
    }
    window.__pjaxLeave = null;
    if (window.TableActions) window.TableActions.close();
    if (typeof closeSettings === 'function') closeSettings();
    var panel = document.getElementById('notifPanel');
    if (panel) panel.classList.remove('open');
    document.querySelectorAll('.modal-overlay.open').forEach(function (element) { element.classList.remove('open'); });
    document.querySelectorAll('.dropdown.open').forEach(function (element) { element.classList.remove('open'); });
  }

  function navigate(url, options) {
    options = options || {};
    if (controller) controller.abort();
    var requestController = new AbortController();
    controller = requestController;
    document.documentElement.classList.remove('is-navigating');
    beginProgress();

    return fetch(url, {
      method: 'GET',
      credentials: 'same-origin',
      headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'text/html' },
      signal: requestController.signal
    }).then(function (response) {
      var contentType = response.headers.get('content-type') || '';
      if (!response.ok || contentType.indexOf('text/html') === -1) {
        window.location.href = response.url || url;
        return null;
      }
      return response.text().then(function (html) {
        return { html: html, finalUrl: response.url || url };
      });
    }).then(function (result) {
      if (!result) return;
      var doc = new DOMParser().parseFromString(result.html, 'text/html');
      var incomingContent = doc.getElementById('pageContent');
      var currentContent = document.getElementById('pageContent');
      if (!incomingContent || !currentContent) {
        window.location.href = result.finalUrl;
        return;
      }

      cleanupPage();
      document.documentElement.classList.remove('is-navigating');
      currentContent.innerHTML = incomingContent.innerHTML;
      updateChrome(doc, new URL(result.finalUrl, window.location.href));
      applyTheme(getStoredTheme() || document.documentElement.getAttribute('data-theme') || 'dark', { persist: false });
      renderCharts();
      initPackageTable();
      applySavedPackagesView();

      return loadPageScripts(doc).then(function () {
        if (window.AdvancedTables) window.AdvancedTables.init();
        if (window.TableActions) window.TableActions.close();
        if (options.push !== false) {
          history.pushState({ pjax: true }, '', result.finalUrl);
        }
        window.scrollTo({ top: 0, behavior: 'auto' });
        document.dispatchEvent(new CustomEvent('wi-fi:page-loaded', { detail: { url: result.finalUrl } }));
        currentContent.setAttribute('tabindex', '-1');
        currentContent.focus({ preventScroll: true });
      });
    }).catch(function (error) {
      if (error && error.name === 'AbortError') return;
      window.location.href = url;
    }).then(function () {
      if (controller === requestController) {
        endProgress();
        controller = null;
      }
    });
  }

  document.addEventListener('click', function (event) {
    if (event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
    var link = event.target.closest('a[href]');
    if (!link || !eligibleLink(link)) return;
    event.preventDefault();
    navigate(link.href);
  });

  document.addEventListener('submit', function (event) {
    if (event.defaultPrevented) return;
    var form = event.target;
    if (!form || !form.matches || !form.matches('form')) return;
    if ((form.method || 'get').toLowerCase() !== 'get') return;
    if (form.target && form.target !== '_self') return;
    if (form.dataset.pjax === 'false' || form.closest('[data-pjax-ignore]')) return;

    var action = new URL(form.getAttribute('action') || window.location.href, window.location.href);
    if (skipPath(action.pathname)) return;

    event.preventDefault();
    var data = new FormData(form, event.submitter || undefined);
    var url = new URL(action.pathname, window.location.origin);
    data.forEach(function (value, key) {
      if (value !== '') url.searchParams.append(key, value);
    });
    navigate(url.toString());
  });

  window.addEventListener('popstate', function () {
    navigate(window.location.href, { push: false });
  });

  window.Pjax = { navigate: navigate };
}());
