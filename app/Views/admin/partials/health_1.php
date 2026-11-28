<div class="card">
<h2>Monitoring dan Health Check</h2>
<p class="muted">Memeriksa koneksi database, API GenieACS, dan GOWA menggunakan device aktif Customer Portal. Pemeriksaan ini hanya membaca status dan tidak mengubah konfigurasi atau sesi WhatsApp.</p>
<div class="status">
<span class="dot" id="healthOverallDot"></span>
<div><strong id="healthOverall">Belum diperiksa</strong><div class="muted" id="healthCheckedAt">Tekan tombol untuk memulai pemeriksaan.</div></div>
</div>
<div aria-live="polite" id="healthChecks">
<p class="muted">Hasil pemeriksaan akan ditampilkan di sini.</p>
</div>
<div class="actions"><button id="refreshHealth" type="button">Periksa Ulang</button></div>
<p class="message" id="healthRuntime"></p>
<p class="message" id="healthMessage"></p>
</div>
