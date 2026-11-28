<div class="card">
<h2>Log Aplikasi</h2>
<p class="muted">Melihat catatan aktivitas dan kesalahan aplikasi CodeIgniter. Data log hanya dibaca, tidak diubah atau dihapus.</p>
<div class="monitor-filters">
<div>
<label for="appLogDate">Tanggal</label>
<input id="appLogDate" type="date"/>
</div>
<div>
<label for="appLogLevel">Level</label>
<select id="appLogLevel">
<option value="all">Semua level</option>
<option value="error">Error</option>
<option value="critical">Critical</option>
<option value="warning">Warning</option>
<option value="info">Info</option>
<option value="debug">Debug</option>
</select>
</div>
<div>
<label for="appLogSearch">Cari pesan</label>
<input id="appLogSearch" placeholder="Ketik kata kunci" type="text"/>
</div>
<div>
<label for="appLogLimit">Jumlah baris</label>
<select id="appLogLimit">
<option value="20">20 baris</option>
<option selected="" value="50">50 baris</option>
<option value="100">100 baris</option>
</select>
</div>
</div>
<div class="actions">
<button id="searchAppLogs" type="button">Tampilkan Log</button>
<button class="secondary" id="resetAppLogs" type="button">Reset Filter</button>
</div>
<p aria-live="polite" class="message" id="appLogMessage"></p>
<div aria-live="polite" id="appLogResults">
<p class="muted">Pilih tanggal untuk melihat log aplikasi.</p>
</div>
</div>
