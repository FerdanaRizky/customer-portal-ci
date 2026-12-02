<section class="customer-page">
 <div class="customer-signal-grid">
  <article class="customer-signal-card signal-excellent"><div><span>Excellent Signal</span><strong id="customerExcellentCount">0</strong></div><span class="signal-icon">↑</span></article>
  <article class="customer-signal-card signal-fair"><div><span>Fair Signal</span><strong id="customerFairCount">0</strong></div><span class="signal-icon">⚠</span></article>
  <article class="customer-signal-card signal-poor"><div><span>Poor Signal</span><strong id="customerPoorCount">0</strong></div><span class="signal-icon">⚠</span></article>
  <article class="customer-signal-card signal-offline"><div><span>Offline</span><strong id="customerOfflineCount">0</strong></div><span class="signal-icon">⊗</span></article>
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
</section>