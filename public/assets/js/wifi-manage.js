let sidebarCollapsed = false;
const themeStorageKey = 'wifi-manage-theme';
const isMobile = () => window.innerWidth <= 900;
const byId = (id) => document.getElementById(id);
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
function toggleSidebar(){const sidebar=byId('sidebar');if(!sidebar)return;if(isMobile()){toggleMobileSidebar();return;}sidebarCollapsed=!sidebarCollapsed;sidebar.classList.toggle('collapsed',sidebarCollapsed);byId('compactToggle')?.classList.toggle('on',sidebarCollapsed);}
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
function toggleCompactSidebar(){const sidebar=byId('sidebar');const btn=byId('compactToggle');if(!sidebar||!btn)return;sidebarCollapsed=!sidebarCollapsed;sidebar.classList.toggle('collapsed',sidebarCollapsed);btn.classList.toggle('on',sidebarCollapsed)}
function toggleAnimations(){byId('animToggle')?.classList.toggle('on')} function toggleHover(){byId('hoverToggle')?.classList.toggle('on')}
function resetSettings(){document.documentElement.removeAttribute('style');applyTheme('dark');byId('compactToggle')?.classList.remove('on');byId('animToggle')?.classList.add('on');byId('hoverToggle')?.classList.add('on');byId('sidebar')?.classList.remove('collapsed');document.querySelectorAll('.swatch').forEach((s,i)=>s.classList.toggle('active',i===0))}
function renderCharts(){document.querySelectorAll('[data-chart-values]').forEach((el)=>{const vals=(el.dataset.chartValues||'').split(',').map((v)=>Number(v.trim())).filter((v)=>!Number.isNaN(v));el.innerHTML='';vals.forEach((v)=>{const bar=document.createElement('div');bar.className='chart-bar';bar.style.height=`${v}%`;el.appendChild(bar)})})}
function copyPin(button,pin){const fallback=()=>{button.querySelector('i').className='fas fa-check';button.title='Copied';setTimeout(()=>{button.querySelector('i').className='fas fa-copy';button.title='Copy PIN'},1500)};if(navigator.clipboard&&window.isSecureContext){navigator.clipboard.writeText(pin).then(fallback).catch(fallback)}else{const ta=document.createElement('textarea');ta.value=pin;ta.style.position='fixed';ta.style.opacity='0';document.body.appendChild(ta);ta.select();try{document.execCommand('copy')}catch(error){}document.body.removeChild(ta);fallback()}}
window.toggleSidebar=toggleSidebar;window.toggleMobileSidebar=toggleMobileSidebar;window.toggleSubmenu=toggleSubmenu;window.openModal=openModal;window.closeModal=closeModal;window.toggleDropdown=toggleDropdown;window.toggleNotifications=toggleNotifications;window.openSettings=openSettings;window.closeSettings=closeSettings;window.toggleTheme=toggleTheme;window.setColor=setColor;window.setAccent=setAccent;window.toggleCompactSidebar=toggleCompactSidebar;window.toggleAnimations=toggleAnimations;window.toggleHover=toggleHover;window.resetSettings=resetSettings;
document.addEventListener('DOMContentLoaded',()=>{applyTheme(getStoredTheme()||document.documentElement.getAttribute('data-theme')||'dark',{persist:false});renderCharts();document.querySelectorAll('.modal-overlay').forEach((overlay)=>overlay.addEventListener('click',(e)=>{if(e.target===overlay)overlay.classList.remove('open')}));document.addEventListener('click',(e)=>{if(!e.target.closest('.dropdown'))document.querySelectorAll('.dropdown.open').forEach((el)=>el.classList.remove('open'))});document.addEventListener('keydown',(e)=>{if(e.key==='Escape'){document.querySelectorAll('.modal-overlay.open').forEach((el)=>el.classList.remove('open'));document.querySelectorAll('.dropdown.open').forEach((el)=>el.classList.remove('open'));byId('notifPanel')?.classList.remove('open');closeSettings()}})});
