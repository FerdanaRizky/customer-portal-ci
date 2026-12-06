<div class="wa-modal" id="waSettingsModal" hidden>
    <div class="wa-modal-backdrop" data-wa-settings-close></div>
    <section class="wa-modal-dialog wa-settings-dialog" role="dialog" aria-modal="true" aria-labelledby="waSettingsTitle">
      <header class="wa-modal-header"><div><h2 id="waSettingsTitle">Pengaturan Gerbang WhatsApp</h2><p class="muted">Konfigurasi koneksi GOWA untuk Customer Portal.</p></div><button type="button" class="wa-modal-close" data-wa-settings-close aria-label="Tutup">×</button></header>
      <div class="wa-modal-body">
<div class="card wa-config-card">
    <div class="wa-reference-heading">
        <div>
            <h2>Pengaturan Gerbang WhatsApp</h2>
        </div>
    </div>

    <div class="wa-config-form">
        <div class="wa-config-row">
            <label for="gowaBaseUrl">URL server</label>
            <div class="wa-config-control">
                <input id="gowaBaseUrl" type="url" placeholder="https://wa.example.com" autocomplete="url">
                <small>URL Server API Gerbang WhatsApp</small>
            </div>
        </div>
        <div class="wa-config-row">
            <label for="gowaDeviceId">ID Perangkat</label>
            <div class="wa-config-control">
                <div class="wa-status-value" id="gowaDeviceId">-</div>
                <small>ID perangkat aktif yang digunakan Customer Portal. Pilih perangkat pada bagian Manajemen Perangkat.</small>
            </div>
        </div>
        <div class="wa-config-row">
            <label for="gowaUsername">Nama Pengguna</label>
            <div class="wa-config-control">
                <input id="gowaUsername" type="text" autocomplete="off">
                <small>Nama pengguna Auth Dasar untuk server WhatsApp API (opsional)</small>
            </div>
        </div>
        <div class="wa-config-row">
            <label for="gowaPassword">Kata Sandi</label>
            <div class="wa-config-control">
                <div class="wa-password-field">
                    <input id="gowaPassword" type="password" autocomplete="new-password">
                    <button type="button" id="toggleGowaPassword" class="secondary" aria-label="Tampilkan password" title="Tampilkan password">◉</button>
                </div>
                <small>Kata sandi server WhatsApp API</small>
            </div>
        </div>
    </div>

    <div class="wa-config-submit">
        <button type="button" id="saveGowaSettings"><span aria-hidden="true">✓</span> Simpan Perubahan</button>
    </div>
    <p class="message" id="gowaSettingsMsg" aria-live="polite"></p>
    <p class="message" id="waMsg" aria-live="polite"></p>
</div>
      </div>
      <footer class="wa-modal-footer"><span class="muted">Perubahan konfigurasi berlaku setelah disimpan.</span><button type="button" class="secondary" data-wa-settings-close>Tutup</button></footer>
    </section>
</div>