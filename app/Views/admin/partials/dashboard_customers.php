<section class="card dashboard-customers">
<div class="customer-heading">
<div>
<h2>Data Pelanggan</h2>
<p class="muted">Daftar perangkat yang terdaftar langsung di GenieACS.</p>
</div>
<button class="secondary" id="customers" type="button">↻ Muat Ulang</button>
</div>
<div class="customer-summary">
<div>
<span class="muted">Perangkat pada halaman</span>
<strong id="customerCount">0</strong>
</div>
<div>
<span class="muted">Status data</span>
<strong id="customerLoadStatus">Belum dimuat</strong>
</div>
</div>
<div class="customer-toolbar">
<input aria-label="Cari pelanggan" id="customerSearch" placeholder="Cari nomor WhatsApp, Device ID, model, atau serial number..." type="search"/>
</div>
<div class="customer-pagination">
<button class="secondary" disabled="" id="customerPrev" type="button">Sebelumnya</button>
<span id="customerPageInfo">Halaman 1</span>
<button class="secondary" disabled="" id="customerNext" type="button">Berikutnya</button>
</div>
<div aria-live="polite" id="customerResult">
<div class="customer-empty">Memuat data pelanggan...</div>
</div>
</section>
