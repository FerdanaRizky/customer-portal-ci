<section class="dashboard-olt-overview">
  <div class="dashboard-section-heading"><div><h2>Monitoring HIOSO OLT</h2><p class="muted">Ringkasan status ONU dari perangkat HIOSO OLT.</p></div><button type="button" class="secondary" id="dashboardOltRefresh">↻ Perbarui</button></div>
  <div class="dashboard-olt-chart" id="dashboardOltChart">
    <button type="button" class="dashboard-olt-stat total" data-onu-filter="all"><span class="dashboard-olt-stat-label">Total ONU</span><strong id="dashboardOltTotal">—</strong><span class="dashboard-olt-bar"><i id="dashboardOltTotalBar"></i></span><small>Lihat seluruh ONU</small></button>
    <button type="button" class="dashboard-olt-stat online" data-onu-filter="up"><span class="dashboard-olt-stat-label">ONU Online</span><strong id="dashboardOltOnline">—</strong><span class="dashboard-olt-bar"><i id="dashboardOltOnlineBar"></i></span><small>Lihat ONU online</small></button>
    <button type="button" class="dashboard-olt-stat offline" data-onu-filter="down"><span class="dashboard-olt-stat-label">ONU Offline</span><strong id="dashboardOltOffline">—</strong><span class="dashboard-olt-bar"><i id="dashboardOltOfflineBar"></i></span><small>Lihat ONU offline</small></button>
  </div>
  <p class="message" id="dashboardOltMessage" aria-live="polite">Mengambil data ONU...</p>
</section>
<section class="dashboard-ont-distribution" id="dashboardOntDistribution">
  <div class="dashboard-section-heading">
    <div><h2>Distribusi ONT · GenieACS, ODP &amp; Product Class</h2><p class="muted">Status online/offline dibaca dari Last Inform GenieACS, lalu dikelompokkan berdasarkan relasi ODP dan Vendor Profile.</p></div>
    <button type="button" class="secondary" id="dashboardOntDistributionRefresh">↻ Perbarui</button>
  </div>
  <div class="dashboard-ont-source" id="dashboardOntSource">Menunggu data GenieACS...</div>
  <div class="dashboard-ont-groups">
    <section class="dashboard-ont-group"><h3>Status GenieACS</h3><div id="dashboardOntGenieacs" class="dashboard-ont-bars"></div></section>
    <section class="dashboard-ont-group"><h3>Status berdasarkan ODP</h3><div id="dashboardOntByOdp" class="dashboard-ont-bars"></div></section>
    <section class="dashboard-ont-group"><h3>Status berdasarkan Product Class</h3><div id="dashboardOntByProductClass" class="dashboard-ont-bars"></div></section>
  </div>
  <p class="message" id="dashboardOntDistributionMessage" aria-live="polite">Mengambil data dari GenieACS dan Mapping Area...</p>
</section>
<div class="dashboard-ont-modal" id="dashboardOntModal" hidden>
  <div class="dashboard-ont-modal-backdrop" data-close-ont-modal></div>
  <section class="dashboard-ont-modal-dialog" role="dialog" aria-modal="true" aria-labelledby="dashboardOntModalTitle">
    <div class="dashboard-ont-modal-heading"><div><h2 id="dashboardOntModalTitle">Daftar ONT</h2><p class="muted" id="dashboardOntModalSubtitle">Perangkat sesuai diagram</p></div><button type="button" class="secondary" id="dashboardOntModalClose" aria-label="Tutup">×</button></div>
    <div class="dashboard-ont-modal-table-wrap"><table class="data-table"><thead><tr><th>Serial Number</th><th>Product Class</th><th>Vendor</th><th>ODP</th><th>Status</th><th>RX Power</th><th>Last Inform</th></tr></thead><tbody id="dashboardOntModalRows"></tbody></table></div>
    <p class="message" id="dashboardOntModalCount"></p>
  </section>
</div>
<div class="dashboard-onu-modal" id="dashboardOnuModal" hidden>
  <div class="dashboard-onu-backdrop" data-close-onu-modal></div>
  <section class="dashboard-onu-dialog" role="dialog" aria-modal="true" aria-labelledby="dashboardOnuTitle">
    <div class="dashboard-onu-dialog-heading"><div><h2 id="dashboardOnuTitle">Data ONU</h2><p class="muted" id="dashboardOnuSubtitle">Daftar perangkat ONU</p></div><button type="button" class="secondary dashboard-onu-close" id="dashboardOnuClose" aria-label="Tutup">×</button></div>
    <div class="dashboard-onu-table-wrap"><table class="data-table dashboard-onu-table"><colgroup><col class="onu-col-id"><col class="onu-col-name"><col class="onu-col-mac"><col class="onu-col-pon"><col class="onu-col-status"><col class="onu-col-version"><col class="onu-col-temp"><col class="onu-col-tx"><col class="onu-col-rx"></colgroup><thead><tr><th>ONU ID</th><th>Nama</th><th>MAC Address</th><th>Port PON</th><th>Status</th><th>Versi</th><th>Suhu</th><th>TX Power</th><th>RX Power</th></tr></thead><tbody id="dashboardOnuRows"><tr><td colspan="9" class="otp-empty">Memuat data...</td></tr></tbody></table></div>
    <p class="message" id="dashboardOnuCount"></p>
  </section>
</div>
