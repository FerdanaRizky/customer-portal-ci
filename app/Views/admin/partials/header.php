<header class="admin-topbar admin-global-header">
 <button type="button" class="mobile-menu" id="mobileMenu" aria-label="Buka menu">☰</button>
 <?php if (!empty($logoUrl)): ?>
  <img
   src="<?= esc(base_url(ltrim($logoUrl, '/')), 'attr') ?>"
   alt="Logo <?= esc($appName ?? 'Customer Portal', 'attr') ?>"
   class="admin-header-logo"
  >
 <?php endif; ?>
 <div class="admin-header-title">
  <h1>Customer Portal</h1>
  <small>Administrator Panel</small>
 </div>
 <div class="admin-header-actions">
  <button type="button" class="theme-toggle secondary" id="adminThemeToggle" aria-label="Ganti tema" title="Ganti tema">
   <span class="theme-sun" aria-hidden="true">☀</span>
   <span class="theme-moon" aria-hidden="true">☾</span>
  </button>
  <div class="admin-account-menu" id="adminAccountMenu">
   <button type="button" class="admin-account-trigger" id="adminAccountTrigger"
           aria-expanded="false" aria-controls="adminAccountDropdown">
    <span class="admin-account-avatar" id="adminHeaderAvatar">A</span>
    <span class="admin-account-trigger-copy">
     <strong id="adminHeaderUsername"><?= esc($adminUsername ?? "Administrator") ?></strong>
     <small id="adminHeaderRole"><?= ($adminRole ?? "admin") === "superadmin" ? "Superadmin" : "Admin" ?></small>
     <span class="admin-account-online"><i></i> Online</span>
    </span>
    <span class="admin-account-chevron" aria-hidden="true">⌄</span>
   </button>
   <div class="admin-account-dropdown" id="adminAccountDropdown" hidden>
    <div class="admin-account-summary">
     <span class="admin-account-avatar admin-account-avatar-large" id="adminDropdownAvatar">A</span>
     <span>
      <strong id="adminDropdownUsername"><?= esc($adminUsername ?? "Administrator") ?></strong>
      <small><span id="adminDropdownRole"><?= ($adminRole ?? "admin") === "superadmin" ? "Superadmin" : "Admin" ?></span> · <span class="admin-account-online"><i></i> Online</span></small>
     </span>
    </div>
    <a class="admin-account-item" href="/admin/akun">
     <span class="admin-account-item-icon">♙</span>
     <span><strong>Profil Pengguna</strong><small>Kelola informasi akun Anda</small></span>
     <span class="admin-account-item-arrow">›</span>
    </a>
    <div class="admin-account-divider"></div>
    <button type="button" class="admin-account-logout" id="logout">
     <span class="admin-account-item-icon">↪</span>
     <strong>Keluar dari akun</strong>
    </button>
   </div>
  </div>
 </div>
</header>
<script>
(function(){
 const menu=document.getElementById('adminAccountMenu');
 const trigger=document.getElementById('adminAccountTrigger');
 const dropdown=document.getElementById('adminAccountDropdown');
 if(!menu||!trigger||!dropdown||trigger.dataset.menuReady==='1')return;
 trigger.dataset.menuReady='1';

 function closeMenu(){
  dropdown.hidden=true;
  trigger.setAttribute('aria-expanded','false');
 }
 trigger.addEventListener('click',function(event){
  event.preventDefault();
  event.stopPropagation();
  const open=dropdown.hidden;
  dropdown.hidden=!open;
  trigger.setAttribute('aria-expanded',open?'true':'false');
 });
 dropdown.addEventListener('click',function(event){
  event.stopPropagation();
 });
 document.addEventListener('click',function(event){
  if(!menu.contains(event.target))closeMenu();
 });
 document.addEventListener('keydown',function(event){
  if(event.key==='Escape'&&!dropdown.hidden){
   closeMenu();
   trigger.focus();
  }
 });
})();
</script>
