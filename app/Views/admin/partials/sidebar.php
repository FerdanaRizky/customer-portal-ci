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
            <button type="button" class="sidebar-version-value" id="openVersionNotes" aria-haspopup="dialog" aria-controls="versionNotesModal">
                Versi <?= esc(defined('APP_VERSION') ? APP_VERSION : '2.2.1') ?> <span aria-hidden="true">ⓘ</span>
            </button>
        </div>
        <div class="sidebar-copyright">© 2026 Pesona Data Media</div>
    </div>
</aside>

<div class="version-notes-overlay" id="versionNotesModal" hidden>
    <section class="version-notes-dialog" role="dialog" aria-modal="true" aria-labelledby="versionNotesTitle" aria-describedby="versionNotesDescription">
        <div class="version-notes-header">
            <div>
                <span class="version-notes-eyebrow">PESONA DATA MEDIA</span>
                <h2 id="versionNotesTitle">Riwayat Pembaruan</h2>
                <p id="versionNotesDescription">Informasi fitur baru, perubahan, dan perbaikan Customer Portal.</p>
            </div>
            <button type="button" class="version-notes-close" id="closeVersionNotes" aria-label="Tutup">×</button>
        </div>
        <div class="version-notes-body">
            <article class="version-release latest">
                <div class="version-release-top">
                    <div><span class="version-release-number">Versi <?= esc(defined('APP_VERSION') ? APP_VERSION : '2.2.1') ?></span><span class="version-release-date">8 Desember 2026</span></div>
                    <span class="version-release-badge">Versi saat ini</span>
                </div>
                <h3>Penyempurnaan Customer Portal</h3>
                <div class="version-change-group">
                    <h4><span class="version-change-icon added">＋</span> Fitur baru</h4>
                    <ul>
                        <li>Update aplikasi langsung dari menu Pengaturan tanpa menjalankan perintah SSH setiap kali ada pembaruan.</li>
                        <li>Tombol tampilkan dan sembunyikan password pada halaman login admin.</li>
                    </ul>
                </div>
                <div class="version-change-group">
                    <h4><span class="version-change-icon fixed">✓</span> Perbaikan dan perubahan</h4>
                    <ul>
                        <li>Pembacaan PPPoE Username dilengkapi fallback parameter standar TR-098 dan TR-181.</li>
                        <li>Informasi versi aplikasi menggunakan satu nomor versi yang sama pada sidebar dan halaman update.</li>
                        <li>Proses update menjaga file bawaan dan data runtime pada direktori cache.</li>
                    </ul>
                </div>
            </article>
            <article class="version-release">
                <div class="version-release-top">
                    <div><span class="version-release-number">Versi 2.2.0</span><span class="version-release-date">5 Desember 2026</span></div>
                    <span class="version-release-badge archived">Versi sebelumnya</span>
                </div>
                <h3>Integrasi Telegram Bot dan Penyempurnaan ACS</h3>
                <div class="version-change-group">
                    <h4><span class="version-change-icon added">＋</span> Fitur baru</h4>
                    <ul>
                        <li>Integrasi Telegram Bot untuk notifikasi aktivitas dan pengelolaan ONT secara interaktif.</li>
                        <li>Bot mendukung penelusuran ONT, informasi ODP, status WiFi, refresh, serta alur perubahan konfigurasi WiFi.</li>
                        <li>Pengaturan Telegram Bot menyediakan penyimpanan token secara aman, uji konfigurasi, dan diagnostik webhook.</li>
                        <li>Vendor Profile menjadi sumber path parameter ACS untuk identifikasi perangkat, pembacaan WAN, SSID, dan operasi konfigurasi perangkat.</li>
                        <li>Editor SSID mendukung perubahan nama jaringan, channel, keamanan, status aktif, dan password melalui layanan penulisan ACS.</li>
                        <li>Network Map menampilkan kategori kualitas RX Power ONT berdasarkan ambang yang diatur pada ACS Settings.</li>
                    </ul>
                </div>
                <div class="version-change-group">
                    <h4><span class="version-change-icon fixed">✓</span> Perbaikan dan perubahan</h4>
                    <ul>
                        <li>Alur webhook Telegram dilengkapi validasi, penanganan callback, dan diagnostik kegagalan pengiriman.</li>
                        <li>Path parameter vendor lama dipusatkan pada Vendor Profile; ketergantungan runtime pada Vendor Parameter Mapping dihilangkan tanpa menghapus tabel lama.</li>
                        <li>Default / Generic digunakan sebagai profil cadangan, bukan sebagai pencocok vendor spesifik.</li>
                        <li>Pembacaan parameter WAN dan WiFi mendukung path alternatif serta wildcard yang dikonfigurasi.</li>
                        <li>Warna marker dan label kualitas RX Power pada popup menggunakan aturan kategori yang sama.</li>
                    </ul>
                </div>
            </article>
            <article class="version-release">
                <div class="version-release-top">
                    <div><span class="version-release-number">Versi 2.0.6</span><span class="version-release-date">4 Desember 2026</span></div>
                    <span class="version-release-badge archived">Versi sebelumnya</span>
                </div>
                <h3>Indikator RX Power pada Marker ONT</h3>
                <div class="version-change-group">
                    <h4><span class="version-change-icon added">＋</span> Fitur baru</h4>
                    <ul>
                        <li>Warna marker ONT mengikuti nilai RX Power dari data GenieACS atau nilai RX Power tersimpan pada node.</li>
                        <li>Hijau untuk RX Power ≥ -25 dBm, kuning untuk -27 sampai kurang dari -25 dBm, dan merah untuk di bawah -27 dBm.</li>
                        <li>Marker abu-abu menandakan nilai RX Power belum tersedia atau tidak dapat dibaca.</li>
                        <li>Legenda kondisi RX Power ditampilkan pada panel Filter Tampilan.</li>
                    </ul>
                </div>
            </article>
            <article class="version-release">
                <div class="version-release-top">
                    <div><span class="version-release-number">Versi 2.0.5</span><span class="version-release-date">4 Desember 2026</span></div>
                    <span class="version-release-badge archived">Versi sebelumnya</span>
                </div>
                <h3>Penyempurnaan Fiber Line dan Edit Lokasi</h3>
                <div class="version-change-group">
                    <h4><span class="version-change-icon fixed">✓</span> Perbaikan dan perubahan</h4>
                    <ul>
                        <li>Jalur Fiber Line memakai garis tepi putih dan garis warna utama yang lebih tebal agar terlihat jelas pada peta satelit maupun peta jalan.</li>
                        <li>Menggeser marker saat Edit Location hanya mengubah posisi sementara dan tidak langsung menyimpan.</li>
                        <li>Perubahan koordinat diterapkan setelah tombol Simpan Lokasi ditekan; tombol Batal mengembalikan marker ke koordinat sebelumnya.</li>
                    </ul>
                </div>
            </article>
            <article class="version-release">
                <div class="version-release-top">
                    <div><span class="version-release-number">Versi 2.0.4</span><span class="version-release-date">4 Desember 2026</span></div>
                    <span class="version-release-badge archived">Versi sebelumnya</span>
                </div>
                <h3>Perbaikan Simpan ONT Pemetaan Area</h3>
                <div class="version-change-group">
                    <h4><span class="version-change-icon fixed">✓</span> Perbaikan</h4>
                    <ul>
                        <li>Memperbaiki HTTP 500 saat menyimpan node ONT karena field status tidak dikirim oleh form.</li>
                        <li>Status node kini otomatis menggunakan nilai active jika tidak disertakan atau nilainya tidak valid.</li>
                    </ul>
                </div>
            </article>
            <article class="version-release">
                <div class="version-release-top">
                    <div><span class="version-release-number">Versi 2.0.3</span><span class="version-release-date">4 Desember 2026</span></div>
                    <span class="version-release-badge archived">Versi sebelumnya</span>
                </div>
                <h3>Perbaikan Penyimpanan dan Penghapusan ONT</h3>
                <div class="version-change-group">
                    <h4><span class="version-change-icon fixed">✓</span> Perbaikan</h4>
                    <ul>
                        <li>Penyimpanan ONT dari pilihan perangkat GenieACS lebih aman dengan memastikan Device ID dan nama node ikut dikirim.</li>
                        <li>Jika nama ONT kosong, sistem membentuk nama dari PPPoE, Serial Number, atau Device ID.</li>
                        <li>Menghapus ONT hanya menghapus Fiber Line yang terhubung langsung ke ONT tersebut.</li>
                        <li>Jalur upstream seperti Server ke ODC dan ODC ke ODP tetap dipertahankan saat ONT dihapus.</li>
                    </ul>
                </div>
            </article>
            <article class="version-release">
                <div class="version-release-top">
                    <div><span class="version-release-number">Versi 2.0.2</span><span class="version-release-date">4 Desember 2026</span></div>
                    <span class="version-release-badge archived">Versi sebelumnya</span>
                </div>
                <h3>Integrasi Pemetaan Area dengan GenieACS</h3>
                <div class="version-change-group">
                    <h4><span class="version-change-icon added">＋</span> Fitur baru</h4>
                    <ul>
                        <li>Tombol Sync GenieACS untuk menghubungkan node ONT lama ke perangkat GenieACS berdasarkan PPPoE atau Serial Number yang cocok secara unik.</li>
                        <li>Form tambah ONT menyediakan pilihan perangkat langsung dari daftar GenieACS yang belum terhubung.</li>
                        <li>Status hubungan ONT menampilkan kondisi terhubung, tidak ditemukan, belum terhubung, atau ACS tidak tersedia.</li>
                        <li>Informasi PPPoE, RX Power, dan temperatur diambil dari GenieACS menggunakan path konfigurasi.</li>
                    </ul>
                </div>
                <div class="version-change-group">
                    <h4><span class="version-change-icon fixed">✓</span> Perbaikan dan perubahan</h4>
                    <ul>
                        <li>GenieACS Device ID menjadi identitas utama; jika ID sudah tersimpan tetapi perangkat tidak ditemukan, sistem tidak mencari perangkat lain berdasarkan PPPoE atau Serial Number.</li>
                        <li>Pencocokan otomatis hanya dilakukan jika hasilnya unik. Data yang ambigu dilewati untuk pemeriksaan manual.</li>
                        <li>Memindahkan ONT melalui jalur Fiber Line memperbarui hubungan parent/ODP dan mengganti jalur masuk sebelumnya.</li>
                        <li>Jika perangkat tidak ditemukan di GenieACS, node lokasi tetap tersimpan di peta dan tidak dihapus otomatis.</li>
                    </ul>
                </div>
            </article>
            <article class="version-release">
                <div class="version-release-top">
                    <div><span class="version-release-number">Versi 2.0.1</span><span class="version-release-date">4 Desember 2026</span></div>
                    <span class="version-release-badge archived">Versi sebelumnya</span>
                </div>
                <h3>Riwayat versi dan catatan pembaruan</h3>
                <div class="version-change-group">
                    <h4><span class="version-change-icon added">＋</span> Fitur baru</h4>
                    <ul>
                        <li>Informasi riwayat pembaruan dapat dibuka dengan mengeklik nomor versi di bagian bawah sidebar.</li>
                        <li>Catatan versi menampilkan daftar fitur baru, perubahan, dan perbaikan aplikasi.</li>
                    </ul>
                </div>
                <div class="version-change-group">
                    <h4><span class="version-change-icon fixed">✓</span> Perubahan</h4>
                    <ul>
                        <li>Versi aplikasi ditampilkan dengan nomor versi yang jelas, bukan hanya kode commit.</li>
                        <li>Versi 1.0.0 dipertahankan sebagai baseline sebelum pengembangan Versi 2.x</li>
                    </ul>
                </div>
            </article>
            <article class="version-release">
                <div class="version-release-top">
                    <div><span class="version-release-number">Versi 1.0.0</span><span class="version-release-date">Baseline</span></div>
                    <span class="version-release-badge archived">Versi sebelumnya</span>
                </div>
                <p class="version-release-summary">Versi dasar Customer Portal sebelum rangkaian pengembangan Versi 2.x. Seluruh fitur yang sudah berjalan pada baseline ini dipertahankan sebagai acuan.</p>
            </article>
        </div>
        <div class="version-notes-footer">
            <span>Pesona Data Media · Customer Portal</span>
            <button type="button" class="version-notes-ok" id="versionNotesOk">Mengerti</button>
        </div>
    </section>
</div>
<script>
(function () {
    const modal = document.getElementById('versionNotesModal');
    const open = document.getElementById('openVersionNotes');
    const close = document.getElementById('closeVersionNotes');
    const ok = document.getElementById('versionNotesOk');
    if (!modal || !open || modal.dataset.ready === '1') return;
    modal.dataset.ready = '1';
    const hide = () => {
        modal.hidden = true;
        document.body.classList.remove('version-notes-open');
        open.focus();
    };
    open.addEventListener('click', () => {
        modal.hidden = false;
        document.body.classList.add('version-notes-open');
        close.focus();
    });
    close.addEventListener('click', hide);
    ok.addEventListener('click', hide);
    modal.addEventListener('click', event => { if (event.target === modal) hide(); });
    document.addEventListener('keydown', event => {
        if (event.key === 'Escape' && !modal.hidden) hide();
    });
})();
</script>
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
