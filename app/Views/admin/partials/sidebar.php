<aside class="admin-sidebar" id="adminSidebar">
 <div class="sidebar-brand"><strong>Customer Portal</strong><small>Administrator Panel</small></div>
 <nav class="tabs" aria-label="Menu Admin">
  <a class="tab <?= ($activeMenu ?? '') === 'dashboard' ? 'active' : '' ?>" href="<?= site_url('admin/dashboard') ?>"><span class="nav-icon">⌂</span> Dashboard</a>
  <a class="tab <?= ($activeMenu ?? '') === 'whatsapp' ? 'active' : '' ?>" href="<?= site_url('admin/whatsapp') ?>"><span class="nav-icon">◉</span> WhatsApp</a>
  <a class="tab <?= ($activeMenu ?? '') === 'health' ? 'active' : '' ?>" href="<?= site_url('admin/status-sistem') ?>"><span class="nav-icon">⌁</span> Status Sistem</a>
  <a class="tab <?= ($activeMenu ?? '') === 'settings' ? 'active' : '' ?>" href="<?= site_url('admin/pengaturan') ?>"><span class="nav-icon">⚙</span> Pengaturan</a>
  <a class="tab <?= ($activeMenu ?? '') === 'account' ? 'active' : '' ?>" href="<?= site_url('admin/akun') ?>"><span class="nav-icon">♙</span> Akun</a>
 </nav>
</aside>
