<aside class="admin-sidebar" id="adminSidebar">
    <nav class="tabs" aria-label="Menu Admin">

        <a class="tab <?= ($activeMenu ?? '') === 'dashboard' ? 'active' : '' ?>"
           href="<?= site_url('admin/dashboard') ?>">
            <span class="nav-icon">⌂</span> Dashboard
        </a>

        <a class="tab <?= ($activeMenu ?? '') === 'onu' ? 'active' : '' ?>"
           href="<?= site_url('admin/onu') ?>">
            <span class="nav-icon">♙</span> ONU
        </a>

        <a class="tab <?= ($activeMenu ?? '') === 'network-map' ? 'active' : '' ?>"
           href="<?= site_url('admin/network-map') ?>">
            <span class="nav-icon">⌖</span> Pemetaan Area
        </a>

        <a class="tab <?= ($activeMenu ?? '') === 'whatsapp' ? 'active' : '' ?>"
           href="<?= site_url('admin/whatsapp') ?>">
            <span class="nav-icon">◉</span> WhatsApp
        </a>

        <a class="tab <?= ($activeMenu ?? '') === 'monitoring-olt' ? 'active' : '' ?>"
           href="<?= site_url('admin/monitoring-olt') ?>">
            <span class="nav-icon">⌁</span> Monitoring OLT
        </a>

        <div class="sidebar-menu-group <?= ($activeMenu ?? '') === 'logs' ? 'expanded' : '' ?>" id="adminLogMenu">
            <button
                type="button"
                class="tab sidebar-menu-toggle <?= ($activeMenu ?? '') === 'logs' ? 'active' : '' ?>"
                id="adminLogMenuToggle"
                aria-expanded="<?= ($activeMenu ?? '') === 'logs' ? 'true' : 'false' ?>"
                aria-controls="adminLogSubmenu">
                <span class="nav-icon">▤</span>
                <span class="sidebar-menu-label">Log</span>
                <span class="sidebar-menu-arrow">⌄</span>
            </button>

            <div class="sidebar-submenu" id="adminLogSubmenu">
                <a class="sidebar-subtab <?= ($pageKey ?? '') === 'otp-logs' ? 'active' : '' ?>"
                   href="<?= site_url('admin/log-otp-wa') ?>">
                    <span class="nav-icon">◉</span> Log OTP WA
                </a>

                <a class="sidebar-subtab <?= ($pageKey ?? '') === 'app-logs' ? 'active' : '' ?>"
                   href="<?= site_url('admin/log-aplikasi') ?>">
                    <span class="nav-icon">▧</span> Log Aplikasi
                </a>
            </div>
        </div>

        <a class="tab <?= ($activeMenu ?? '') === 'health' ? 'active' : '' ?>"
           href="<?= site_url('admin/status-sistem') ?>">
            <span class="nav-icon">⌁</span> Status Sistem
        </a>

        <a class="tab <?= ($activeMenu ?? '') === 'settings' ? 'active' : '' ?>"
           href="<?= site_url('admin/pengaturan') ?>">
            <span class="nav-icon">⚙</span> Pengaturan
        </a>

        <?php if ((session('admin')['role'] ?? '') === 'superadmin'): ?>
        <a class="tab <?= ($activeMenu ?? '') === 'admin-management' ? 'active' : '' ?>"
           href="<?= site_url('admin/manajemen-admin') ?>">
            <span class="nav-icon">♙</span> Manajemen Admin
        </a>
        <?php endif; ?>

    </nav>

    <div class="sidebar-footer">
        <div class="sidebar-version">
            <span class="sidebar-version-label">Versi saat ini</span>
            <span class="sidebar-version-value">Versi 1</span>
        </div>
        <div class="sidebar-copyright">© 2026 Pesona Data Media</div>
    </div>
</aside>
<script>
(function () {
    const toggle = document.getElementById('adminLogMenuToggle');
    const group = document.getElementById('adminLogMenu');

    if (!toggle || !group || toggle.dataset.logMenuReady === '1') return;
    toggle.dataset.logMenuReady = '1';

    toggle.addEventListener('click', function (event) {
        event.preventDefault();
        event.stopPropagation();

        const expanded = group.classList.toggle('expanded');
        toggle.setAttribute('aria-expanded', expanded ? 'true' : 'false');
    });
})();
</script>
