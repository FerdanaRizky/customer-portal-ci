<div class="card" id="waPairingCard">
<h2>Tambah Device WhatsApp Baru</h2>
<p class="muted">Buat sesi WhatsApp khusus Customer Portal. Device baru akan memiliki ID dengan awalan <strong>portal-</strong> dan tidak mengubah device billing.</p>
<div class="actions">
<button id="createWaDevice" type="button">Buat Device &amp; Tampilkan QR</button>
</div>
<div class="field" hidden="" id="waPairPhoneField" style="margin-top:16px;max-width:460px">
<label for="waPairPhone">Nomor WhatsApp</label>
<input autocomplete="tel" id="waPairPhone" inputmode="tel" placeholder="Contoh: 6281234567890" style="display:block;width:100%;max-width:100%;box-sizing:border-box" type="tel"/>
<small style="display:block;margin-top:8px;line-height:1.5">Masukkan nomor WhatsApp aktif. Nomor 08 akan otomatis diubah menjadi 62.</small>
<div class="actions"><button id="requestWaPairCode" type="button">Lanjutkan dengan nomor</button></div>
</div>
<div hidden="" id="waPairCodePanel" style="margin-top:16px;padding:16px;background:var(--surface2);border:1px solid var(--border);border-radius:12px">
<strong id="waPairCodeDevice"></strong>
<p class="muted">Masukkan kode berikut di WhatsApp pada ponsel yang menggunakan nomor tersebut.</p>
<div id="waPairCodeValue" style="font-size:28px;font-weight:800;letter-spacing:4px;text-align:center;padding:18px;background:var(--bg);border-radius:10px;user-select:all"></div>
<p class="muted">WhatsApp → Perangkat tertaut → Tautkan perangkat → Tautkan dengan nomor telepon.</p>
<button class="secondary" id="copyWaPairCode" type="button">Salin Kode</button>
<p style="margin:16px 0 0"><button id="backToWaQr" style="padding:0;border:0;background:none;color:var(--accent);text-decoration:underline;cursor:pointer" type="button">Kembali ke QR Code</button></p>
</div>
<p class="message" id="newWaDeviceMsg">Belum ada proses pairing.</p>
<div hidden="" id="newWaQrPanel" style="margin-top:16px;padding:16px;background:var(--surface2);border:1px solid var(--border);border-radius:12px">
<strong id="newWaDeviceId"></strong>
<p class="muted">Pindai QR ini melalui WhatsApp di ponsel: Perangkat tertaut → Tautkan perangkat.</p>
<img alt="QR WhatsApp untuk device baru" id="newWaQrImage" style="display:block;width:min(100%,320px);height:auto;margin:12px auto;background:#fff;padding:10px;border-radius:10px"/>
<p class="muted" id="newWaQrCountdown"></p>
<button class="secondary" id="refreshNewWaQr" type="button">Muat Ulang QR</button>
<p style="margin:16px 0 0;text-align:center"><button id="showPhonePairing" style="padding:0;border:0;background:none;color:var(--accent);text-decoration:underline;cursor:pointer" type="button">Login dengan nomor telepon ›</button></p>
</div>
</div>
