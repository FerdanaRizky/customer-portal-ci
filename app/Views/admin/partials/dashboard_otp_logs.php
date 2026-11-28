<section class="card">
<h2>Riwayat Pengiriman OTP WhatsApp</h2>
<p class="muted">Menampilkan maksimal 100 percobaan OTP terbaru. Kode OTP tidak pernah disimpan di riwayat.</p>
<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:12px;margin:14px 0">
<div>
<label for="otpLogFrom">Dari tanggal</label>
<input id="otpLogFrom" type="date"/>
</div>
<div>
<label for="otpLogTo">Sampai tanggal</label>
<input id="otpLogTo" type="date"/>
</div>
<div>
<label for="otpLogPhone">Nomor WhatsApp</label>
<input id="otpLogPhone" inputmode="numeric" placeholder="Cari nomor WhatsApp" type="text"/>
</div>
<div>
<label for="otpLogStatus">Status pengiriman</label>
<select id="otpLogStatus">
<option value="">Semua status</option>
<option value="success">Berhasil</option>
<option value="failed">Gagal</option>
</select>
</div>
</div>
<button class="secondary" id="otpDeliveryLogs">Terapkan Filter</button>
<button class="secondary" id="otpLogReset">Reset Filter</button>
<div aria-live="polite" id="otpDeliveryLogsResult"></div>
</section>
