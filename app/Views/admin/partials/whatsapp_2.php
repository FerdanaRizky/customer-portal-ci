<div class="card wa-devices-card">
    <div class="wa-device-card-heading">
        <div>
            <h2>Manajemen Perangkat</h2>
            <p class="muted">Kelola perangkat WhatsApp yang terhubung dengan GOWA.</p>
        </div>
        <button class="secondary wa-icon-button" id="refreshWaDevices" type="button" title="Segarkan daftar" aria-label="Segarkan daftar">↻</button>
    </div>

    <select id="waDeviceSelect" class="wa-device-select-hidden" aria-label="Device aktif untuk Customer Portal">
        <option value="">Memuat daftar device...</option>
    </select>

    <div class="wa-active-device-bar">
        <div class="wa-active-device-label">
            <span class="wa-active-device-icon" aria-hidden="true">▣</span>
            <div>
                <strong>Perangkat Aktif: <span id="waActiveDeviceId">-</span></strong>
                <span id="waActiveDeviceLabel">Memuat perangkat...</span>
            </div>
        </div>
        <div class="wa-active-device-actions">
            <button id="createWaDevice" type="button" class="wa-gradient-action" title="Masuk dengan QR"><span aria-hidden="true">▦</span> Masuk QR</button>
            <button id="waPairByPhone" type="button" class="wa-gradient-action" title="Masuk dengan kode"><span aria-hidden="true">▣</span> Kode Masuk</button>
        </div>
    </div>

    <div class="wa-device-create">
        <strong><span aria-hidden="true">⊕</span> Buat Perangkat Baru</strong>
        <p class="muted">Buat sesi WhatsApp khusus Customer Portal tanpa mengubah perangkat billing.</p>
        <div class="wa-create-device-fields">
            <label for="waNewDevicePhone">Nomor WhatsApp untuk Kode Masuk <span class="muted">(opsional)</span></label>
            <div class="wa-create-device-controls">
                <input id="waNewDevicePhone" type="tel" inputmode="tel" autocomplete="tel" placeholder="Contoh: 6281234567890">
                <button type="button" id="waCreateDeviceAlt" class="wa-primary-action"><span aria-hidden="true">＋</span> Buat Perangkat</button>
            </div>
            <small class="muted">Kosongkan nomor untuk menggunakan QR. Jika diisi, kode masuk akan diminta untuk nomor tersebut.</small>
        </div>
    </div>

    <div class="wa-device-list-heading">
        <strong>Perangkat yang Terhubung</strong>
        <span class="muted" id="waDevicesList">Memuat daftar...</span>
    </div>
    <div class="wa-device-table-wrap">
        <table class="wa-device-table">
            <thead><tr>
                <th>Nama</th><th>ID Perangkat</th><th>Status</th><th>Tindakan</th>
            </tr></thead>
            <tbody id="waDeviceTableBody">
                <tr><td colspan="4" class="wa-device-empty">Memuat perangkat dari GOWA...</td></tr>
            </tbody>
        </table>
    </div>
    <div id="waHiddenDevices" class="wa-hidden-devices"></div>
    <p class="muted wa-device-note">Memilih perangkat hanya mengubah perangkat pengiriman Portal. Perangkat GOWA tidak dihapus atau dipasangkan ulang. Perangkat <strong>billing</strong> tetap dibiarkan aktif untuk layanan lain.</p>
    <p class="message" id="waDevicesMsg" aria-live="polite"></p>
</div>