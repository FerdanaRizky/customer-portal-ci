<div class="card wa-devices-card">
    <div class="wa-device-card-heading">
        <div class="wa-device-heading-copy">
            <h2>Manajemen WA Gateway</h2>
            <p class="muted">Kelola perangkat WhatsApp yang terhubung dengan GOWA.</p>
            <div class="wa-gateway-live wa-device-gateway-status">
                <span class="wa-gateway-status-pill is-checking" id="waStatusPill">
                    <span class="dot" id="waDot"></span>
                    <strong id="waState">Belum diperiksa</strong>
                </span>
                <small id="waMessage" hidden>Memeriksa koneksi Gateway...</small>
                <button class="secondary wa-gateway-refresh" id="checkWa" type="button"
                        title="Periksa koneksi Gateway WhatsApp" aria-label="Periksa koneksi Gateway WhatsApp">
                    <span aria-hidden="true">↻</span>
                </button>
                <button class="secondary wa-settings-open" id="openWaSettings" type="button" title="Konfigurasi WhatsApp" aria-label="Konfigurasi WhatsApp"><span aria-hidden="true">⚙</span><span>Konfigurasi WA</span></button>
            </div>
        </div>
    </div>

    <select id="waDeviceSelect" class="wa-device-select-hidden" aria-label="Device aktif untuk Customer Portal">
        <option value="">Memuat daftar device...</option>
    </select>

    <div class="wa-device-create">
        <strong><span aria-hidden="true">⊕</span> Buat Perangkat Baru</strong>
        <div class="wa-create-device-controls">
            <button type="button" id="waCreateDeviceAlt" class="wa-primary-action">
                <span aria-hidden="true">＋</span> Buat Perangkat
            </button>
        </div>
    </div>

    <div class="wa-device-list-heading">
        <strong>Perangkat yang Terhubung</strong>
        <div class="wa-device-list-actions">
            <span class="muted" id="waDevicesList">Memuat daftar...</span>
            <button class="secondary wa-icon-button" id="refreshWaDevices" type="button" title="Segarkan daftar" aria-label="Segarkan daftar">↻</button>
        </div>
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
    <p class="message" id="waDevicesMsg" aria-live="polite"></p>
</div>
