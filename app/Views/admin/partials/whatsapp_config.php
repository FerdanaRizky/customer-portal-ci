<div class="card wa-config-card">
    <div class="wa-section-heading">
        <div>
            <h2>Alternative WhatsApp Gateway Plugin</h2>
            <p class="muted">Pengaturan Gerbang WhatsApp Alternatif</p>
        </div>
        <div class="wa-gateway-live status">
            <span class="dot" id="waDot"></span>
            <div>
                <strong id="waState">Belum diperiksa</strong>
                <div class="muted" id="waMessage">Tekan Periksa Status untuk memeriksa koneksi Gateway.</div>
            </div>
            <button class="secondary" id="checkWa" type="button">Periksa Status</button>
        </div>
    </div>

    <div class="wa-config-grid">
        <div class="field">
            <label for="gowaBaseUrl">URL server</label>
            <input id="gowaBaseUrl" type="url" placeholder="https://wa.example.com" autocomplete="url">
            <small>URL Server API Gerbang WhatsApp</small>
        </div>
        <div class="field">
            <label for="gowaDeviceId">ID Perangkat</label>
            <div class="wa-status-value" id="gowaDeviceId">-</div>
            <small>ID perangkat aktif yang digunakan Customer Portal. Pilih perangkat pada bagian Manajemen Perangkat.</small>
        </div>
        <div class="field">
            <label for="gowaUsername">Nama Pengguna</label>
            <input id="gowaUsername" type="text" autocomplete="off">
            <small>Nama pengguna Auth Dasar untuk server WhatsApp API (opsional)</small>
        </div>
        <div class="field">
            <label for="gowaPassword">Kata Sandi</label>
            <div class="wa-password-field">
                <input id="gowaPassword" type="password" autocomplete="new-password">
                <button type="button" id="toggleGowaPassword" class="secondary" aria-label="Tampilkan password">👁</button>
            </div>
            <small>Kata sandi Auth Dasar untuk server WhatsApp API (opsional)</small>
        </div>
    </div>

    <div class="actions">
        <button type="button" id="saveGowaSettings">Simpan Perubahan</button>
    </div>
    <p class="message" id="gowaSettingsMsg" aria-live="polite"></p>
    <p class="message" id="waMsg" aria-live="polite"></p>
</div>
