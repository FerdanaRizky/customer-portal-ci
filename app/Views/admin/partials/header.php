<header class="admin-topbar">
 <button type="button" class="mobile-menu" id="mobileMenu" aria-label="Buka menu">☰</button>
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
     <strong id="adminHeaderUsername">Administrator</strong>
     <small id="adminHeaderRole">Admin account</small>
     <span class="admin-account-online"><i></i> Online</span>
    </span>
    <span class="admin-account-chevron" aria-hidden="true">⌄</span>
   </button>
   <div class="admin-account-dropdown" id="adminAccountDropdown" hidden>
    <div class="admin-account-summary">
     <span class="admin-account-avatar admin-account-avatar-large" id="adminDropdownAvatar">A</span>
     <span>
      <strong id="adminDropdownUsername">Administrator</strong>
      <small><span id="adminDropdownRole">Admin account</span> · <span class="admin-account-online"><i></i> Online</span></small>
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
