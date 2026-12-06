<section class="customer-page">
 <div class="customer-signal-grid">
  <button type="button" class="customer-signal-card signal-excellent" data-signal-filter="excellent" aria-label="Lihat perangkat Excellent Signal"><div><span>Excellent Signal</span><strong id="customerExcellentCount">0</strong></div><span class="signal-icon">↑</span></button>
  <button type="button" class="customer-signal-card signal-fair" data-signal-filter="fair" aria-label="Lihat perangkat Fair Signal"><div><span>Fair Signal</span><strong id="customerFairCount">0</strong></div><span class="signal-icon">⚠</span></button>
  <button type="button" class="customer-signal-card signal-poor" data-signal-filter="poor" aria-label="Lihat perangkat Poor Signal"><div><span>Poor Signal</span><strong id="customerPoorCount">0</strong></div><span class="signal-icon">⚠</span></button>
  <button type="button" class="customer-signal-card signal-offline" data-signal-filter="offline" aria-label="Lihat perangkat Offline"><div><span>Offline</span><strong id="customerOfflineCount">0</strong></div><span class="signal-icon">⊗</span></button>
 </div>
 <section class="customer-ont-panel">
  <div class="customer-ont-heading">
   <h2>ONT Devices</h2>
   <div class="customer-filter-selects">
    <select id="customerStatusFilter" aria-label="Filter status"><option value="">All Status</option><option value="online">Online</option><option value="offline">Offline</option></select>
    <select id="customerOdpFilter" aria-label="Filter ODP"><option value="">All ODP</option></select>
   </div>
  </div>
  <div class="customer-ont-body">
   <div class="customer-toolbar customer-search-new">
    <input aria-label="Cari perangkat" id="customerSearch" placeholder="⌕  Search by serial, product, tags, PPPoE, SSID..." type="search"/>
    <button class="secondary customer-refresh" id="customers" type="button" title="Muat ulang" aria-label="Muat ulang">↻</button>
   </div>
   <div class="customer-bulk-actions" id="customerBulkActions" hidden>
    <label class="customer-bulk-count"><span id="customerSelectedCount">0</span> ONT dipilih</label>
    <div class="customer-bulk-buttons">
     <button type="button" class="customer-bulk-summon" id="customerBulkSummon" title="Summon ONT terpilih" aria-label="Summon ONT terpilih"><span aria-hidden="true">↻</span> Summon</button>
     <button type="button" class="customer-bulk-delete" id="customerBulkDelete" title="Hapus ONT terpilih" aria-label="Hapus ONT terpilih"><span aria-hidden="true">▣</span> Hapus</button>
    </div>
   </div>
   <div aria-live="polite" id="customerResult"><div class="customer-empty">Memuat data perangkat...</div></div>
   <div class="customer-footer">
    <div class="customer-footer-left"><span id="customerFooterInfo">Memuat perangkat...</span>
     <label class="customer-page-size-label"><select id="customerPageSize" aria-label="Jumlah perangkat per halaman"><option value="10" selected>10 / page</option><option value="25">25 / page</option><option value="50">50 / page</option><option value="100">100 / page</option></select></label>
    </div>
    <div class="customer-pagination">
     <button class="secondary" disabled id="customerPrev" type="button">‹ Prev</button>
     <span class="customer-current-page" id="customerPageInfo">1</span>
     <button class="secondary" disabled id="customerNext" type="button">Next ›</button>
    </div>
   </div>
  </div>
 </section>
<div class="customer-signal-modal" id="customerSignalModal" hidden aria-hidden="true">
 <div class="customer-signal-backdrop" data-signal-close></div>
 <section class="customer-signal-dialog" role="dialog" aria-modal="true" aria-labelledby="customerSignalModalTitle">
  <header class="customer-signal-modal-head"><h2 id="customerSignalModalTitle">Daftar Perangkat</h2><button type="button" class="customer-signal-close" data-signal-close aria-label="Tutup">×</button></header>
  <div class="customer-signal-modal-body" id="customerSignalModalBody"></div>
 </section>

<div class="ont-confirm-modal" id="ontDeleteConfirmModal" hidden aria-hidden="true">
 <div class="ont-confirm-backdrop"></div>
 <section class="ont-confirm-dialog" role="dialog" aria-modal="true" aria-labelledby="ontDeleteConfirmTitle">
  <div class="ont-confirm-icon" aria-hidden="true">!</div>
  <div class="ont-confirm-content">
   <h3 id="ontDeleteConfirmTitle">Hapus perangkat ONT?</h3>
   <p>Perangkat ini akan dihapus dari daftar Customer Portal dan database GenieACS.</p>
   <p class="ont-confirm-warning">Jika ONT mengirim Inform kembali, perangkat dapat terdaftar lagi secara otomatis.</p>
   <div class="ont-confirm-device">Device ID: <strong id="ontDeleteConfirmDevice">-</strong></div>
   <div class="ont-confirm-actions">
    <button type="button" class="secondary" id="ontDeleteConfirmCancel">Batal</button>
    <button type="button" class="danger" id="ontDeleteConfirmAccept">Ya, Hapus</button>
   </div>
  </div>
 </section>
</div>
</div>
</section>