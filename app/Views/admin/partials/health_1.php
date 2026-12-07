<style>.dot.warning{background:#f59e0b}</style>
<div class="card">
<h2>Monitoring dan Health Check</h2>
<p class="muted">Memeriksa koneksi database, GenieACS, GOWA, HIOSO OLT, dan Telegram. Pemeriksaan hanya membaca status; tidak mengubah konfigurasi, sesi WhatsApp, atau webhook.</p>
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
