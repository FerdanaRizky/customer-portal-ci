<div class="card wa-devices-card">
<h2>Manajemen Perangkat</h2>
<p class="muted">Daftar disinkronkan langsung dari GOWA. Pilih device yang akan digunakan Portal untuk mengirim pesan.</p>
<div class="field">
<label for="waDeviceSelect">Device aktif untuk Customer Portal</label>
<select id="waDeviceSelect" style="display:block;width:100%;padding:12px;background:var(--bg);border:1px solid var(--border);border-radius:9px;color:var(--text)">
<option value="">Memuat daftar device...</option>
</select>
</div>
<div class="actions">
<button class="secondary" id="refreshWaDevices" type="button">Muat Ulang Daftar</button>
<button id="saveWaDevice" type="button">Gunakan Device Ini</button>
</div>
<p class="message" id="waDevicesMsg"></p>
<div class="muted" id="waDevicesList"></div>
<div id="waPortalDevices" style="margin-top:12px"></div>
<div class="wa-pairing-actions">
    <div>
        <strong>Pairing WhatsApp</strong>
        <p class="muted">Hubungkan perangkat baru menggunakan QR atau kode masuk.</p>
    </div>
    <button id="createWaDevice" type="button">Masuk QR / Kode Masuk</button>
</div>
<p class="muted">Memilih device hanya mengubah device pengiriman Portal. Device GOWA tidak dihapus, tidak logout, dan tidak dipasangkan ulang. Device <strong>billing</strong> tetap dibiarkan aktif untuk layanan lain.</p>
</div>
