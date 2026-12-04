<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Admin Customer Portal</title>
<style>
:root{
 --bg:#0A1120;--surface:#121B2E;--surface2:#17243A;
 --border:#223252;--text:#E7EEF7;--muted:#8A99B5;
 --accent:#16C4B0;--danger:#ef4444;--success:#22c55e;
}
*{box-sizing:border-box}
body{margin:0;background:var(--bg);color:var(--text);font:14px system-ui,sans-serif}
button,input{font:inherit}
.wrap{max-width:1120px;margin:auto;padding:24px}
header{display:flex;align-items:center;justify-content:space-between;gap:15px;margin-bottom:22px}
h1{font-size:23px;margin:0}
h2{font-size:17px;margin:0 0 17px}
h3{font-size:15px;margin:0 0 10px}
.muted{color:var(--muted)}
.card{background:var(--surface);border:1px solid var(--border);border-radius:16px;padding:22px;margin:15px 0}
.row{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:16px}
.field{margin:13px 0}
label{display:block;color:var(--muted);font-size:13px;margin-bottom:7px}
input[type=text],input[type=url],input[type=password],input[type=number]{
 display:block;width:100%;padding:12px;background:var(--bg);
 border:1px solid var(--border);border-radius:9px;color:var(--text);outline:none
}
input[type=date],select{
 display:block;width:100%;min-width:0;padding:12px;background:var(--bg);
 border:1px solid var(--border);border-radius:9px;color:var(--text);
 color-scheme:dark;outline:none
}
input:focus,select:focus{border-color:var(--accent)}
.otp-table-wrap{width:100%;overflow-x:auto;border:1px solid var(--border);border-radius:10px;margin-top:14px}
.otp-table{width:100%;border-collapse:collapse;min-width:720px;font-size:13px}
.otp-table th,.otp-table td{padding:11px 12px;text-align:left;border-bottom:1px solid var(--border);vertical-align:top}
.otp-table th{background:var(--surface2);color:var(--muted);font-weight:700;white-space:nowrap}
.otp-table tr:last-child td{border-bottom:0}
.otp-table td{overflow-wrap:anywhere}
.otp-status{display:inline-block;padding:4px 9px;border-radius:20px;font-size:12px;font-weight:700;white-space:nowrap}
.otp-status.ok{background:#14532d;color:#bbf7d0}
.otp-status.fail{background:#7f1d1d;color:#fecaca}
.otp-empty{padding:16px;color:var(--muted);text-align:center}
button{border:0;border-radius:9px;padding:11px 16px;background:var(--accent);
 color:#07111f;font-weight:700;cursor:pointer}
button:disabled{opacity:.5;cursor:not-allowed}
button.secondary{background:var(--surface2);border:1px solid var(--border);color:var(--text)}
button.danger{background:var(--danger);color:white}
.actions{display:flex;gap:8px;flex-wrap:wrap;margin-top:15px}
.tabs{display:flex;gap:8px;overflow-x:auto;padding:5px 0 12px}
.tab{background:var(--surface);border:1px solid var(--border);color:var(--muted);white-space:nowrap}
.tab.active{background:var(--accent);color:#07111f;border-color:var(--accent)}
.tab-panel[hidden],[hidden]{display:none!important}
.status{display:flex;align-items:center;gap:10px;padding:13px;
 background:var(--surface2);border:1px solid var(--border);border-radius:11px;margin:12px 0}
.dot{width:10px;height:10px;border-radius:50%;background:var(--muted);flex:none}
.dot.ok{background:var(--success)}.dot.bad{background:var(--danger)}
.logo-preview,.logo-empty{width:110px;height:110px;object-fit:contain;
 background:var(--bg);border:1px solid var(--border);border-radius:12px;padding:9px}
.logo-empty{display:grid;place-items:center;color:var(--muted);border-style:dashed}
.logo-preview[hidden],.logo-empty[hidden]{display:none!important}
.checks{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:9px}
.check{display:flex;align-items:center;gap:8px;padding:10px;
 background:var(--surface2);border:1px solid var(--border);border-radius:9px}
.check input{accent-color:var(--accent)}
pre{white-space:pre-wrap;overflow-wrap:anywhere;color:var(--muted);font-size:12px}
#login{max-width:420px;margin:70px auto}
#login input{margin:10px 0}
.message{min-height:20px;color:var(--muted);margin:12px 0 0}
#newWaQrImage{max-width:320px}
small{color:var(--muted)}
@media(max-width:650px){
 .wrap{padding:14px}.row{grid-template-columns:1fr}
 .card{padding:17px}.checks{grid-template-columns:repeat(2,minmax(0,1fr))}
 header{align-items:flex-start}.actions button{flex:1}
 h1{font-size:19px}
}

/* Tahap 6B - Monitoring */
.monitor-grid{
 display:grid;
 grid-template-columns:repeat(2,minmax(0,1fr));
 gap:14px;
 margin-top:14px
}
.monitor-box{
 min-width:0;padding:16px;background:var(--surface2);
 border:1px solid var(--border);border-radius:12px
}
.monitor-value{font-size:25px;font-weight:800;margin:8px 0}
.monitor-track{
 height:9px;background:var(--bg);border-radius:20px;
 overflow:hidden;margin:12px 0 8px
}
.monitor-fill{
 height:100%;width:0;background:var(--success);
 border-radius:20px;transition:width .25s ease
}
.monitor-fill.warning{background:#f59e0b}
.monitor-fill.danger{background:var(--danger)}
.monitor-meta{
 display:flex;justify-content:space-between;gap:10px;
 flex-wrap:wrap;color:var(--muted);font-size:12px
}
.monitor-filters{
 display:grid;grid-template-columns:repeat(4,minmax(0,1fr));
 gap:10px;margin:14px 0
}
.monitor-filters input,.monitor-filters select{
 width:100%;min-width:0
}
.monitor-log-list{
 display:flex;flex-direction:column;gap:8px;margin-top:12px
}
.monitor-log{
 min-width:0;padding:12px;background:var(--surface2);
 border:1px solid var(--border);border-radius:9px;
 overflow-wrap:anywhere
}
.monitor-log-head{
 display:flex;align-items:center;gap:8px;
 flex-wrap:wrap;margin-bottom:7px
}
.monitor-log-level{
 font-size:11px;font-weight:800;text-transform:uppercase;
 padding:3px 8px;border-radius:20px;background:#334155;color:#e2e8f0
}
.monitor-log-level.error,.monitor-log-level.critical{
 background:#7f1d1d;color:#fecaca
}
.monitor-log-level.warning{background:#78350f;color:#fde68a}
.monitor-log-message{
 white-space:pre-wrap;overflow-wrap:anywhere;
 font:12px/1.6 ui-monospace,monospace;color:var(--text)
}
@media(max-width:650px){
 .monitor-grid{grid-template-columns:1fr}
 .monitor-filters{grid-template-columns:repeat(2,minmax(0,1fr))}
 .monitor-value{font-size:22px}
}


/* Admin sidebar */
#panel{max-width:none}
.admin-shell{
 display:grid;grid-template-columns:245px minmax(0,1fr);
 gap:22px;align-items:start;min-height:calc(100vh - 36px)
}
.admin-sidebar{
 position:sticky;top:18px;min-width:0;
 background:var(--surface);border:1px solid var(--border);
 border-radius:16px;padding:18px 12px
}
.sidebar-brand{padding:8px 12px 20px;border-bottom:1px solid var(--border);margin-bottom:14px}
.sidebar-brand strong{font-size:17px;display:block}
.sidebar-brand small{display:block;margin-top:5px}
.admin-sidebar .tabs{display:flex;flex-direction:column;gap:6px;padding:0;overflow:visible}
.admin-sidebar .tab{
 width:100%;display:flex;align-items:center;gap:12px;
 text-align:left;padding:12px 13px;border:1px solid transparent;
 background:transparent;color:var(--muted);border-radius:10px
}
.admin-sidebar .tab:hover{background:var(--surface2);color:var(--text)}
.admin-sidebar .tab.active{
 background:rgba(22,196,176,.13);color:var(--accent);
 border-color:rgba(22,196,176,.22)
}
.nav-icon{width:22px;text-align:center;font-size:18px;flex:none}
.admin-content{min-width:0}
.admin-content>header{margin:0 0 18px;padding:5px 0}
.mobile-menu{display:none}
@media(max-width:760px){
 .wrap{padding:12px}
 .admin-shell{display:block;min-height:0}
 .admin-sidebar{
  display:none;position:fixed;z-index:1000;top:12px;bottom:12px;
  left:12px;width:min(280px,calc(100vw - 48px));
  overflow-y:auto;box-shadow:0 12px 40px rgba(0,0,0,.45)
 }
 .admin-sidebar.open{display:block}
 .admin-content>header{align-items:center;gap:10px}
 .mobile-menu{
  display:inline-flex;align-items:center;justify-content:center;
  width:42px;height:42px;padding:0;flex:none;
  background:var(--surface2);border:1px solid var(--border);
  color:var(--text);font-size:20px
 }
 .admin-content>header>div{flex:1;min-width:0}
 .admin-content>header h1{font-size:18px}
 .admin-content .card{margin:12px 0}
}


/* Dashboard customer table */
.dashboard-customers{min-width:0}
.customer-heading{
 display:flex;align-items:center;justify-content:space-between;
 gap:14px;flex-wrap:wrap
}
.customer-heading h2{margin-bottom:5px}
.customer-heading p{margin:0}
.customer-summary{
 display:grid;grid-template-columns:repeat(2,minmax(0,1fr));
 gap:12px;margin:20px 0
}
.customer-summary>div{
 display:flex;flex-direction:column;gap:7px;
 padding:15px;background:var(--surface2);
 border:1px solid var(--border);border-radius:11px;min-width:0
}
.customer-summary strong{font-size:21px;color:var(--text)}
.customer-toolbar{margin:14px 0}
.customer-toolbar input{
 width:100%;min-width:0;padding:12px;
 background:var(--bg);border:1px solid var(--border);
 border-radius:9px;color:var(--text);outline:none
}
.customer-toolbar input:focus{border-color:var(--accent)}
.customer-table-wrap{
 width:100%;overflow-x:auto;border:1px solid var(--border);
 border-radius:10px;margin-top:12px
}
.customer-table{
 width:100%;min-width:760px;border-collapse:collapse;font-size:13px
}
.customer-table th,.customer-table td{
 padding:12px;text-align:left;vertical-align:middle;
 border-bottom:1px solid var(--border)
}
.customer-table th{
 background:var(--surface2);color:var(--muted);
 font-weight:700;white-space:nowrap
}
.customer-table tbody tr:last-child td{border-bottom:0}
.customer-table tbody tr:hover{background:rgba(22,196,176,.045)}
.customer-device{overflow-wrap:anywhere;max-width:220px}
.customer-status{
 display:inline-block;padding:4px 9px;border-radius:20px;
 font-size:12px;font-weight:700;white-space:nowrap
}
.customer-status.active{background:#14532d;color:#bbf7d0}
.customer-status.inactive{background:#7f1d1d;color:#fecaca}
.customer-table-info{font-size:12px;color:var(--muted);margin:12px 0}
.customer-empty{
 padding:22px;text-align:center;color:var(--muted);
 background:var(--surface2);border-radius:10px;margin-top:12px
}
.customer-error{color:#fca5a5}
@media(max-width:600px){
 .customer-summary{grid-template-columns:1fr 1fr}
 .customer-heading{align-items:flex-start}
 .customer-heading button{width:100%}
}


.customer-pagination{
 display:flex;align-items:center;justify-content:center;
 gap:14px;margin:16px 0;flex-wrap:wrap
}
.customer-pagination span{font-size:13px;color:var(--muted)}
.customer-pagination button:disabled{opacity:.45;cursor:not-allowed}


/* DASHBOARD GENIEACS TABLE RESPONSIVE */
.customer-table-wrap {
    width: 100%;
    max-width: 100%;
    overflow-x: auto;
    overflow-y: hidden;
    -webkit-overflow-scrolling: touch;
}

.customer-table {
    width: 100%;
    min-width: 950px;
    border-collapse: collapse;
}

.customer-table th,
.customer-table td {
    white-space: nowrap;
}

.customer-table td.customer-device {
    white-space: normal;
    min-width: 180px;
    max-width: 260px;
    overflow-wrap: anywhere;
}

.customer-table th:last-child,
.customer-table td:last-child {
    min-width: 190px;
}


/* GLOBAL TABLE ALIGNMENT: consistent centered headers and cell contents
   across every admin menu, including tables rendered dynamically by JavaScript. */
table th,
table td {
 text-align: center !important;
 vertical-align: middle !important;
}

/* Unified admin action icon system */
.ui-action-icon{width:36px!important;height:36px!important;min-width:36px!important;min-height:36px!important;padding:0!important;display:inline-flex!important;align-items:center!important;justify-content:center!important;gap:0!important;border:1px solid transparent!important;border-radius:9px!important;line-height:1!important;vertical-align:middle!important;box-shadow:none!important}
.ui-action-icon svg{width:17px!important;height:17px!important;display:block!important;fill:none!important;stroke:currentColor!important;stroke-width:2!important;stroke-linecap:round!important;stroke-linejoin:round!important;flex:none!important}
.ui-action-icon[data-ui-action="refresh"]{background:#7c3aed!important;color:#fff!important;border-color:#7c3aed!important}
.ui-action-icon[data-ui-action="view"],.ui-action-icon[data-ui-action="search"],.ui-action-icon[data-ui-action="zoom"],.ui-action-icon[data-ui-action="edit"]{background:#2563eb!important;color:#fff!important;border-color:#2563eb!important}
.ui-action-icon[data-ui-action="delete"]{background:#dc2626!important;color:#fff!important;border-color:#dc2626!important}
.ui-action-icon[data-ui-action="add"],.ui-action-icon[data-ui-action="save"]{background:#16a34a!important;color:#fff!important;border-color:#16a34a!important}
.ui-action-icon[data-ui-action="download"],.ui-action-icon[data-ui-action="export"],.ui-action-icon[data-ui-action="copy"]{background:#0d9488!important;color:#fff!important;border-color:#0d9488!important}
.ui-action-icon[data-ui-action="settings"],.ui-action-icon[data-ui-action="more"]{background:#475569!important;color:#fff!important;border-color:#475569!important}
.ui-action-icon:hover{filter:brightness(1.12)!important;transform:translateY(-1px)}
.ui-action-icon:focus-visible{outline:2px solid var(--accent,#16c4b0)!important;outline-offset:2px!important}
@media(max-width:640px){.ui-action-icon{width:34px!important;height:34px!important;min-width:34px!important;min-height:34px!important}.ui-action-icon svg{width:16px!important;height:16px!important}}
</style>
</head>
<body>
<main class="wrap">

<section class="card" id="login">
 <h2>Login Admin</h2>
 <form id="loginForm">
  <div class="field"><label>Username</label><input id="username" type="text" required autocomplete="username"></div>
  <div class="field"><label>Password</label><input id="password" type="password" required autocomplete="current-password"></div>
  <button type="submit">Masuk</button>
 </form>
 <p class="message" id="loginMsg"></p>
</section>

<div id="panel" hidden>
 <header>
  <div><h1>Customer Portal</h1><small>Administrator Panel</small></div>
  <button class="secondary" id="logout">Keluar</button>
 </header>

 <nav class="tabs" aria-label="Menu Admin">
   <button type="button" class="tab active" data-tab="dashboard"><span class="nav-icon">⌂</span> Dashboard</button>
   <button type="button" class="tab" data-tab="whatsapp"><span class="nav-icon">◉</span> WhatsApp</button>
   <button type="button" class="tab" data-tab="health"><span class="nav-icon">⌁</span> Status Sistem</button>
   <button type="button" class="tab" data-tab="settings"><span class="nav-icon">⚙</span> Pengaturan</button>
   <button type="button" class="tab" data-tab="account"><span class="nav-icon">♙</span> Akun</button>
  </nav>

 <section class="tab-panel" id="tab-health" hidden>
  <div class="card">
   <h2>Monitoring dan Health Check</h2>
   <p class="muted">Memeriksa koneksi database, API GenieACS, dan GOWA menggunakan device aktif Customer Portal. Pemeriksaan ini hanya membaca status dan tidak mengubah konfigurasi atau sesi WhatsApp.</p>
   <div class="status">
    <span class="dot" id="healthOverallDot"></span>
    <div><strong id="healthOverall">Belum diperiksa</strong><div class="muted" id="healthCheckedAt">Tekan tombol untuk memulai pemeriksaan.</div></div>
   </div>
   <div id="healthChecks" aria-live="polite">
    <p class="muted">Hasil pemeriksaan akan ditampilkan di sini.</p>
   </div>
   <div class="actions"><button type="button" id="refreshHealth">Periksa Ulang</button></div>
   <p class="message" id="healthRuntime"></p>
   <p class="message" id="healthMessage"></p>
  </div>


  <div class="card">
   <h2>Monitoring Server</h2>
   <p class="muted">Informasi kapasitas penyimpanan dan penggunaan memori PHP pada aplikasi.</p>
   <div id="monitoringMetrics" aria-live="polite">
    <p class="muted">Memuat metrik server...</p>
   </div>
   <div class="actions">
    <button type="button" class="secondary" id="refreshMetrics">Muat Ulang Metrik</button>
   </div>
   <p class="message" id="metricsMessage"></p>
  </div>

  <div class="card">
   <h2>Log Aplikasi</h2>
   <p class="muted">Melihat catatan aktivitas dan kesalahan aplikasi CodeIgniter. Data log hanya dibaca, tidak diubah atau dihapus.</p>

   <div class="monitor-filters">
    <div>
     <label for="appLogDate">Tanggal</label>
     <input type="date" id="appLogDate">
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
     <input type="text" id="appLogSearch" placeholder="Ketik kata kunci">
    </div>
    <div>
     <label for="appLogLimit">Jumlah baris</label>
     <select id="appLogLimit">
      <option value="20">20 baris</option>
      <option value="50" selected>50 baris</option>
      <option value="100">100 baris</option>
     </select>
    </div>
   </div>

   <div class="actions">
    <button type="button" id="searchAppLogs">Tampilkan Log</button>
    <button type="button" class="secondary" id="resetAppLogs">Reset Filter</button>
   </div>
   <p class="message" id="appLogMessage" aria-live="polite"></p>
   <div id="appLogResults" aria-live="polite">
    <p class="muted">Pilih tanggal untuk melihat log aplikasi.</p>
   </div>
  </div>
 </section>

 <section class="tab-panel" id="tab-whatsapp">
  <div class="card">
   <h2>Status WhatsApp Gateway</h2>
   <div class="status"><span class="dot" id="waDot"></span><div>
    <strong id="waState">Belum diperiksa</strong><div class="muted" id="waMessage">Tekan periksa status untuk memulai.</div>
   </div></div>
   <div class="row">
    <div><label>Device ID</label><input id="waStatusDevice" type="text" readonly></div>
    <div><label>URL Gateway</label><input id="waStatusUrl" type="text" readonly></div>
   </div>
   <div class="actions"><button id="checkWa">Periksa Status</button></div>
   <p class="message" id="waMsg"></p>
  </div>

  <div class="card">
   <h2>Daftar Device WhatsApp</h2>
   <p class="muted">Daftar disinkronkan langsung dari GOWA. Pilih device yang akan digunakan Portal untuk mengirim pesan.</p>
   <div class="field">
    <label for="waDeviceSelect">Device aktif untuk Customer Portal</label>
    <select id="waDeviceSelect" style="display:block;width:100%;padding:12px;background:var(--bg);border:1px solid var(--border);border-radius:9px;color:var(--text)">
     <option value="">Memuat daftar device...</option>
    </select>
   </div>
   <div class="actions">
    <button type="button" id="refreshWaDevices" class="secondary">Muat Ulang Daftar</button>
    <button type="button" id="saveWaDevice">Gunakan Device Ini</button>
   </div>
   <p class="message" id="waDevicesMsg"></p>
   <div id="waDevicesList" class="muted"></div>
   <div id="waPortalDevices" style="margin-top:12px"></div>
   <p class="muted">Memilih device hanya mengubah device pengiriman Portal. Device GOWA tidak dihapus, tidak logout, dan tidak dipasangkan ulang. Device <strong>billing</strong> tetap dibiarkan aktif untuk layanan lain.</p>
  </div>

  <div class="card" id="waPairingCard">
   <h2>Tambah Device WhatsApp Baru</h2>
   <p class="muted">Buat sesi WhatsApp khusus Customer Portal. Device baru akan memiliki ID dengan awalan <strong>portal-</strong> dan tidak mengubah device billing.</p>
   <div class="actions">
    <button type="button" id="createWaDevice">Buat Device &amp; Tampilkan QR</button>
   </div>
   <div class="field" id="waPairPhoneField" style="margin-top:16px;max-width:460px" hidden>
    <label for="waPairPhone">Nomor WhatsApp</label>
    <input id="waPairPhone" type="tel" inputmode="tel" autocomplete="tel" placeholder="Contoh: 6281234567890" style="display:block;width:100%;max-width:100%;box-sizing:border-box">
    <small style="display:block;margin-top:8px;line-height:1.5">Masukkan nomor WhatsApp aktif. Nomor 08 akan otomatis diubah menjadi 62.</small>
    <div class="actions"><button type="button" id="requestWaPairCode">Lanjutkan dengan nomor</button></div>
   </div>
   <div id="waPairCodePanel" hidden style="margin-top:16px;padding:16px;background:var(--surface2);border:1px solid var(--border);border-radius:12px">
    <strong id="waPairCodeDevice"></strong>
    <p class="muted">Masukkan kode berikut di WhatsApp pada ponsel yang menggunakan nomor tersebut.</p>
    <div id="waPairCodeValue" style="font-size:28px;font-weight:800;letter-spacing:4px;text-align:center;padding:18px;background:var(--bg);border-radius:10px;user-select:all"></div>
    <p class="muted">WhatsApp → Perangkat tertaut → Tautkan perangkat → Tautkan dengan nomor telepon.</p>
    <button type="button" class="secondary" id="copyWaPairCode">Salin Kode</button>
    <p style="margin:16px 0 0"><button type="button" id="backToWaQr" style="padding:0;border:0;background:none;color:var(--accent);text-decoration:underline;cursor:pointer">Kembali ke QR Code</button></p>
   </div>
   <p class="message" id="newWaDeviceMsg">Belum ada proses pairing.</p>
   <div id="newWaQrPanel" hidden style="margin-top:16px;padding:16px;background:var(--surface2);border:1px solid var(--border);border-radius:12px">
    <strong id="newWaDeviceId"></strong>
    <p class="muted">Pindai QR ini melalui WhatsApp di ponsel: Perangkat tertaut → Tautkan perangkat.</p>
    <img id="newWaQrImage" alt="QR WhatsApp untuk device baru" style="display:block;width:min(100%,320px);height:auto;margin:12px auto;background:#fff;padding:10px;border-radius:10px">
    <p class="muted" id="newWaQrCountdown"></p>
    <button type="button" class="secondary" id="refreshNewWaQr">Muat Ulang QR</button>
    <p style="margin:16px 0 0;text-align:center"><button type="button" id="showPhonePairing" style="padding:0;border:0;background:none;color:var(--accent);text-decoration:underline;cursor:pointer">Login dengan nomor telepon ›</button></p>
   </div>
  </div>
 </section>

 <section class="tab-panel" id="tab-settings" hidden>
  <div class="card">
   <h2>Identitas Aplikasi</h2>
   <div class="row">
    <div class="field"><label>Nama aplikasi</label><input id="appName" type="text"></div>
    <div class="field"><label>URL aplikasi</label><input id="appUrl" type="url"></div>
   </div>
   <div class="field"><label>Logo aplikasi</label>
    <div style="display:flex;align-items:center;gap:16px;flex-wrap:wrap">
     <img id="logoPreview" class="logo-preview" alt="Logo" hidden>
     <div id="logoEmpty" class="logo-empty">Belum ada logo</div>
     <div>
      <input id="logoFile" type="file" accept="image/png,image/jpeg,image/gif,image/webp">
      <small>PNG, JPG, GIF, WebP. Maksimal 2 MB.</small>
      <div class="actions">
       <button type="button" id="uploadLogo">Unggah Logo</button>
       <button type="button" class="danger" id="deleteLogo">Hapus Logo</button>
      </div>
     </div>
    </div>
    <p class="message" id="logoMsg"></p>
   </div>
  </div>

  <div class="card">
   <h2>GenieACS</h2>
   <div class="field"><label>URL GenieACS</label><input id="genieacsUrl" type="url" placeholder="https://acs.example.com:7557"></div>
   <div class="row">
    <div class="field"><label>Username API</label><input id="genieacsUsername" type="text" autocomplete="off" placeholder="Kosongkan jika tidak ingin mengubah"></div>
    <div class="field"><label>Password API</label><input id="genieacsPassword" type="password" autocomplete="new-password" placeholder="Kosongkan jika tidak ingin mengubah"></div>
   </div>
   <small id="genieacsSecretState"></small>
  </div>

  <div class="card">
   <h2>WhatsApp GOWA</h2>
   <div class="row">
    <div class="field"><label>URL GOWA</label><input id="gowaBaseUrl" type="url" placeholder="https://wa.example.com"></div>
    <div class="field"><label>Device aktif untuk Portal</label><input id="gowaDeviceId" type="text" readonly><small>Pilih device melalui tab WhatsApp.</small></div>
   </div>
   <div class="row">
    <div class="field"><label>Username GOWA</label><input id="gowaUsername" type="text" autocomplete="off" placeholder="Kosongkan jika tidak ingin mengubah"></div>
    <div class="field"><label>Password GOWA</label><input id="gowaPassword" type="password" autocomplete="new-password" placeholder="Kosongkan jika tidak ingin mengubah"></div>
   </div>
   <small id="gowaSecretState"></small>
  </div>

  <div class="card">
   <h2>Keamanan dan Jaringan</h2>
   <label class="check"><input id="forceHttps" type="checkbox"> Paksa HTTPS</label>
   <p class="muted">Pengaturan HTTPS tersimpan di database. Penerapan ke konfigurasi runtime masih memerlukan tahap integrasi tersendiri.</p>
  </div>

  <div class="card">
   <h2>Indeks SSID GenieACS</h2>
   <p class="muted">Pilih indeks SSID yang akan digunakan aplikasi.</p>
   <div class="checks" id="ssidChecks">
    <label class="check"><input type="checkbox" value="1"> SSID 1</label>
    <label class="check"><input type="checkbox" value="2"> SSID 2</label>
    <label class="check"><input type="checkbox" value="3"> SSID 3</label>
    <label class="check"><input type="checkbox" value="4"> SSID 4</label>
    <label class="check"><input type="checkbox" value="5"> SSID 5</label>
    <label class="check"><input type="checkbox" value="6"> SSID 6</label>
    <label class="check"><input type="checkbox" value="7"> SSID 7</label>
    <label class="check"><input type="checkbox" value="8"> SSID 8</label>
   </div>
  </div>

   <div class="card">
    <h2>Pengaturan Tampilan Portal User</h2>
    <p class="muted">Atur informasi yang ditampilkan kepada pelanggan, nama label, urutan informasi, dan fitur yang dapat digunakan.</p>

    <h3>Bagian Portal</h3>
    <div class="checks">
     <label class="check"><input type="checkbox" id="portalSectionDeviceInfo"> Tampilkan Informasi Perangkat</label>
     <label class="check"><input type="checkbox" id="portalSectionWifi"> Tampilkan Pengaturan WiFi</label>
    </div>

    <h3 style="margin-top:22px">Informasi Perangkat</h3>
    <p class="muted">Centang untuk menampilkan informasi. Ubah label dan angka urutan sesuai kebutuhan.</p>
    <div id="portalFieldSettings" style="display:grid;gap:10px"></div>

    <h3 style="margin-top:22px">Fitur Pelanggan</h3>
    <div class="checks">
     <label class="check"><input type="checkbox" id="portalFeatureRefresh"> Refresh data perangkat</label>
     <label class="check"><input type="checkbox" id="portalFeatureReboot"> Restart Modem</label>
     <label class="check"><input type="checkbox" id="portalFeatureUpdateSsid"> Ubah SSID WiFi</label>
     <label class="check"><input type="checkbox" id="portalFeatureUpdatePassword"> Ubah Password WiFi</label>
    </div>
   </div>

   <div class="card">
    <button id="saveSettings">Simpan Semua Pengaturan</button>
    <p class="message" id="settingsMsg"></p>
   </div>
 </section>

 <section class="tab-panel" id="tab-account" hidden>
  <div class="card">
   <h2>Akun Administrator</h2>
   <div class="field"><label>Username saat ini</label><input id="currentAdminUsername" type="text" readonly></div>
   <div class="field"><label>Username baru</label><input id="newUsername" type="text" autocomplete="username"></div>
   <div class="field"><label>Password saat ini (wajib)</label><input id="currentPassword" type="password" autocomplete="current-password"></div>
   <div class="field"><label>Password baru (opsional, minimal 8 karakter)</label><input id="newPassword" type="password" autocomplete="new-password"></div>
   <button id="saveCredentials">Ubah Akun</button>
   <p class="message" id="credentialMsg"></p>
  </div>
 </section>

 <section class="card dashboard-customers">
  <div class="customer-heading">
   <div>
    <h2>Data Pelanggan</h2>
    <p class="muted">Daftar perangkat yang terdaftar langsung di GenieACS.</p>
   </div>
   <button type="button" class="secondary" id="customers">↻ Muat Ulang</button>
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
   <input type="search" id="customerSearch"
    placeholder="Cari nomor WhatsApp, Device ID, model, atau serial number..."
    aria-label="Cari pelanggan">
  </div>


  <div class="customer-pagination">
   <button type="button" class="secondary" id="customerPrev" disabled>Sebelumnya</button>
   <span id="customerPageInfo">Halaman 1</span>
   <button type="button" class="secondary" id="customerNext" disabled>Berikutnya</button>
  </div>
  <div id="customerResult" aria-live="polite">
   <div class="customer-empty">Memuat data pelanggan...</div>
  </div>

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
 </section>

 <section class="card">
  <h2>Riwayat Pengiriman OTP WhatsApp</h2>
  <p class="muted">Menampilkan maksimal 100 percobaan OTP terbaru. Kode OTP tidak pernah disimpan di riwayat.</p>
  <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:12px;margin:14px 0">
   <div>
    <label for="otpLogFrom">Dari tanggal</label>
    <input type="date" id="otpLogFrom">
   </div>
   <div>
    <label for="otpLogTo">Sampai tanggal</label>
    <input type="date" id="otpLogTo">
   </div>
   <div>
    <label for="otpLogPhone">Nomor WhatsApp</label>
    <input type="text" id="otpLogPhone" inputmode="numeric" placeholder="Cari nomor WhatsApp">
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
  <div id="otpDeliveryLogsResult" aria-live="polite"></div>
 </section>

 <section class="card">
  <h2>Audit Log</h2>
  <button class="secondary" id="logs">Muat Audit Log</button>
  <pre id="logsResult"></pre>
 </section>
</div>
</main>

<script>
const $ = id => document.getElementById(id);
let csrfHash = null;
let settingsCache = {};

async function getCsrfHash(){
 if(!csrfHash){
  const r=await fetch('/api/config');
  const d=await r.json();
  if(!r.ok || !d.csrfHash) throw Error('Gagal mengambil token keamanan.');
  csrfHash=d.csrfHash;
 }
 return csrfHash;
}

async function api(url, options={}){
 const method=(options.method||'GET').toUpperCase();
 const isForm=options.body instanceof FormData;
 const headers={
  ...(isForm?{}:{'Content-Type':'application/json'}),
  ...(options.headers||{})
 };
 if(['POST','PUT','PATCH','DELETE'].includes(method)){
  headers['X-CSRF-TOKEN']=await getCsrfHash();
 }
 const r=await fetch(url,{...options,headers});
 let d={};
 try{d=await r.json()}catch(e){}
 if(!r.ok || d.success===false) throw Error(d.message||'Permintaan gagal.');
 return d;
}

function setLogo(url){
 const img=$('logoPreview'), empty=$('logoEmpty');
 if(url){
  img.src=url+(url.includes('?')?'&':'?')+'v='+Date.now();
  img.hidden=false;empty.hidden=true;$('deleteLogo').disabled=false;
 }else{
  img.removeAttribute('src');img.hidden=true;empty.hidden=false;
  $('deleteLogo').disabled=true;
 }
}

const adminRoutes={
 dashboard:'/admin/dashboard',
 whatsapp:'/admin/whatsapp',
 health:'/admin/status-sistem',
 settings:'/admin/pengaturan',
 account:'/admin/akun'
};

function activateTab(name, updateUrl=true){
 if(!adminRoutes[name]) name='dashboard';

 document.querySelectorAll('.tab').forEach(button=>{
  button.classList.toggle('active',button.dataset.tab===name);
 });

 document.querySelectorAll('.tab-panel').forEach(panel=>{
  panel.hidden=panel.id!=='tab-'+name;
 });

 if(updateUrl && location.pathname!==adminRoutes[name]){
  history.pushState({adminTab:name},'',adminRoutes[name]);
 }

 const sidebar=document.querySelector('.admin-sidebar');
 if(sidebar) sidebar.classList.remove('open');

 if(name==='health'){
  loadSystemHealth();
  loadMonitoringMetrics();
  loadApplicationLogs();
 }else if(name==='whatsapp'){
  loadWaDevices();
 }
}

function setupAdminLayout(){
 const panel=$('panel');
 if(!panel || panel.dataset.layoutReady==='1') return;

 const header=panel.querySelector(':scope > header');
 const nav=panel.querySelector(':scope > nav.tabs');
 if(!header || !nav) return;

 const shell=document.createElement('div');
 shell.className='admin-shell';

 const sidebar=document.createElement('aside');
 sidebar.className='admin-sidebar';

 const brand=document.createElement('div');
 brand.className='sidebar-brand';
 brand.innerHTML='<strong>Customer Portal</strong><small>Administrator Panel</small>';

 const content=document.createElement('div');
 content.className='admin-content';

 const menuButton=document.createElement('button');
 menuButton.type='button';
 menuButton.className='mobile-menu';
 menuButton.textContent='☰';
 menuButton.setAttribute('aria-label','Buka menu');

 header.insertBefore(menuButton,header.firstChild);

 sidebar.append(brand,nav);
 shell.append(sidebar,content);
 panel.appendChild(shell);
 content.appendChild(header);

 const dashboard=document.createElement('section');
 dashboard.className='tab-panel';
 dashboard.id='tab-dashboard';

 const dashboardCards=[...panel.querySelectorAll(':scope > section.card')];
 dashboardCards.forEach(section=>dashboard.appendChild(section));
 content.appendChild(dashboard);

 [...panel.children].forEach(element=>{
  if(element!==shell) content.appendChild(element);
 });

 menuButton.addEventListener('click',()=>{
  sidebar.classList.toggle('open');
 });

 document.addEventListener('click',event=>{
  if(window.innerWidth<=760 &&
     sidebar.classList.contains('open') &&
     !sidebar.contains(event.target) &&
     !menuButton.contains(event.target)){
   sidebar.classList.remove('open');
  }
 });

 nav.querySelectorAll('.tab').forEach(button=>{
  button.addEventListener('click',()=>{
   activateTab(button.dataset.tab);
  });
 });

 function tabFromPath(){
  const path=location.pathname.replace(/\/+$/,'');
  return Object.keys(adminRoutes).find(
   key=>adminRoutes[key]===path
  ) || 'dashboard';
 }

 if(location.pathname.replace(/\/+$/,'')==='/admin'){
  history.replaceState({adminTab:'dashboard'},'','/admin/dashboard');
 }

 activateTab(tabFromPath(),false);

 window.addEventListener('popstate',()=>{
  activateTab(tabFromPath(),false);
 });

 panel.dataset.layoutReady='1';
}

const portalDisplayFields=[
 {key:'phone',label:'WhatsApp'},
 {key:'product',label:'Product Class'},
 {key:'serial',label:'Serial Number'},
 {key:'lastInform',label:'Last Inform'},
 {key:'manufacturer',label:'Manufacturer'},
 {key:'accessType',label:'Jenis Koneksi'},
 {key:'connected',label:'Perangkat Terhubung'},
 {key:'rxPower',label:'Optical RX Power'}
];

function renderPortalDisplayConfig(config){
 const c=config||{};
 const sections=c.sections||{};
 const features=c.features||{};
 const fields=c.fields||{};

 $('portalSectionDeviceInfo').checked=sections.deviceInfo!==false;
 $('portalSectionWifi').checked=sections.wifi!==false;

 $('portalFeatureRefresh').checked=features.refresh!==false;
 $('portalFeatureReboot').checked=features.reboot!==false;
 $('portalFeatureUpdateSsid').checked=features.updateSsid!==false;
 $('portalFeatureUpdatePassword').checked=features.updatePassword!==false;

 const container=$('portalFieldSettings');
 container.replaceChildren();

 portalDisplayFields.forEach((item,index)=>{
  const value=fields[item.key]||{};
  const row=document.createElement('div');
  row.style.cssText='display:grid;grid-template-columns:minmax(0,1fr) minmax(110px,1.5fr) 85px;gap:10px;align-items:center;padding:12px;border:1px solid var(--border);border-radius:10px';

  const visibleWrap=document.createElement('label');
  visibleWrap.className='check';
  const visible=document.createElement('input');
  visible.type='checkbox';
  visible.dataset.portalVisible=item.key;
  visible.checked=value.visible!==false;
  visibleWrap.append(visible,document.createTextNode(' '+item.label));

  const label=document.createElement('input');
  label.type='text';
  label.maxLength=50;
  label.placeholder='Nama label';
  label.value=value.label||item.label;
  label.dataset.portalLabel=item.key;
  label.style.cssText='width:100%;min-width:0';

  const order=document.createElement('input');
  order.type='number';
  order.min='1';
  order.max='99';
  order.value=value.order??(index+1);
  order.dataset.portalOrder=item.key;
  order.setAttribute('aria-label','Urutan '+item.label);
  order.style.width='100%';

  row.append(visibleWrap,label,order);
  container.append(row);
 });
}

function collectPortalDisplayConfig(){
 const fields={};

 portalDisplayFields.forEach((item,index)=>{
  const visible=document.querySelector('[data-portal-visible="'+item.key+'"]');
  const label=document.querySelector('[data-portal-label="'+item.key+'"]');
  const order=document.querySelector('[data-portal-order="'+item.key+'"]');

  fields[item.key]={
   visible:visible.checked,
   label:label.value.trim()||item.label,
   order:Math.max(1,Math.min(99,Number(order.value)||index+1))
  };
 });

 return {
  sections:{
   deviceInfo:$('portalSectionDeviceInfo').checked,
   wifi:$('portalSectionWifi').checked
  },
  fields,
  features:{
   refresh:$('portalFeatureRefresh').checked,
   reboot:$('portalFeatureReboot').checked,
   updateSsid:$('portalFeatureUpdateSsid').checked,
   updatePassword:$('portalFeatureUpdatePassword').checked
  }
 };
}

async function loadSettings(){
 const d=await api('/api/admin/settings');
  settingsCache=d;
  renderPortalDisplayConfig(d.portalDisplayConfig);
  const refreshIntervals=d.ontRefreshIntervals||{};
  $('refreshDeviceData').value=refreshIntervals.deviceData??5;
  $('refreshMappingData').value=refreshIntervals.mappingData??5;
  $('refreshDashboardData').value=refreshIntervals.dashboardData??5;
  $('refreshDeviceStatus').value=refreshIntervals.deviceStatus??0.5;
  $('deviceOnlineThreshold').value=refreshIntervals.onlineThreshold??10;
  $('appName').value=d.appName||'';
 $('appUrl').value=d.appUrl||'';
 $('genieacsUrl').value=d.genieacsUrl||'';
 $('gowaBaseUrl').value=d.gowaBaseUrl||'';
 $('gowaDeviceId').value=d.gowaDeviceId||'';
 $('forceHttps').checked=!!d.forceHttps;
 $('genieacsSecretState').textContent=
  'Username: '+(d.genieacsUsernameConfigured?'tersimpan':'belum diatur')+
  ' · Password: '+(d.genieacsPasswordConfigured?'tersimpan':'belum diatur');
 $('gowaSecretState').textContent=
  'Username: '+(d.gowaUsernameConfigured?'tersimpan':'belum diatur')+
  ' · Password: '+(d.gowaPasswordConfigured?'tersimpan':'belum diatur');
 document.querySelectorAll('#ssidChecks input').forEach(c=>{
  c.checked=(d.ssidIndexes||[]).map(Number).includes(Number(c.value));
 });
 setLogo(d.logoUrl||'');
 $('waStatusDevice').value=d.gowaDeviceId||'';
 $('waStatusUrl').value=d.gowaBaseUrl||'';
}

async function saveOntRefreshIntervals(){
 const fields=[
  ['refreshDeviceData','deviceData',0.5,1440],
  ['refreshMappingData','mappingData',0.5,1440],
  ['refreshDashboardData','dashboardData',0.5,1440],
  ['refreshDeviceStatus','deviceStatus',0.5,1440],
  ['deviceOnlineThreshold','onlineThreshold',1,10080]
 ];
 const payload={};
 for(const [id,key,min,max] of fields){
  const input=$(id);
  const raw=input.value.trim();
  const value=Number(raw);
  if(raw===''||!Number.isFinite(value)||value<min||value>max){
   input.setCustomValidity('Masukkan nilai antara '+min+' dan '+max+' menit.');
   input.reportValidity();
   input.focus();
   input.setCustomValidity('');
   return;
  }
  payload[key]=value;
 }
 const button=$('saveOntRefreshIntervals');
 const message=$('ontRefreshIntervalsMsg');
 button.disabled=true;
 message.textContent='Menyimpan refresh intervals...';
 try{
  await api('/api/admin/settings',{
   method:'PUT',
   body:JSON.stringify({ontRefreshIntervals:payload})
  });
  message.textContent='Refresh intervals berhasil disimpan.';
  const d=await api('/api/admin/settings');
  const saved=d.ontRefreshIntervals||payload;
  $('refreshDeviceData').value=saved.deviceData??payload.deviceData;
  $('refreshMappingData').value=saved.mappingData??payload.mappingData;
  $('refreshDashboardData').value=saved.dashboardData??payload.dashboardData;
  $('refreshDeviceStatus').value=saved.deviceStatus??payload.deviceStatus;
  $('deviceOnlineThreshold').value=saved.onlineThreshold??payload.onlineThreshold;
 }catch(e){
  message.textContent=e.message||'Gagal menyimpan refresh intervals.';
 }
 finally{button.disabled=false;}
}
$('saveOntRefreshIntervals').addEventListener('click',saveOntRefreshIntervals);

// Interval fields can only be changed with the native number spinner or
// the Up/Down arrow keys. Text entry, paste, and drag/drop are disabled.
function setupRefreshSpinnerOnly(){
 const ids=[
  'refreshDeviceData',
  'refreshMappingData',
  'refreshDashboardData',
  'refreshDeviceStatus',
  'deviceOnlineThreshold'
 ];
 ids.forEach(id=>{
  const input=$(id);
  if(!input||input.dataset.spinnerOnlyReady==='1')return;
  input.dataset.spinnerOnlyReady='1';
  const min=Number(input.min);
  const max=Number(input.max);
  const clampValue=()=>{
   if(input.value==='')return;
   const value=input.valueAsNumber;
   if(!Number.isFinite(value))return;
   const safe=Math.min(max,Math.max(min,value));
   if(safe!==value)input.value=String(safe);
  };
  input.addEventListener('keydown',event=>{
   if(['ArrowUp','ArrowDown','Tab'].includes(event.key))return;
   event.preventDefault();
  });
  ['paste','drop','cut'].forEach(type=>{
   input.addEventListener(type,event=>event.preventDefault());
  });
  input.addEventListener('beforeinput',event=>{
   if(event.inputType==='insertText'||event.inputType==='insertFromPaste'
      ||event.inputType==='insertFromDrop'||event.inputType==='deleteContentBackward'
      ||event.inputType==='deleteContentForward'){
    event.preventDefault();
   }
  });
  input.addEventListener('input',clampValue);
  input.addEventListener('change',clampValue);
  input.addEventListener('blur',clampValue);
 });
}
setupRefreshSpinnerOnly();

async function init(){
 const d=await api('/api/admin/status');
 $('login').hidden=true;
 $('panel').hidden=false;
 $('currentAdminUsername').value=d.admin?.username||'';
 $('newUsername').value=d.admin?.username||'';
 await loadSettings();
  await loadCustomers();
 await loadSystemHealth();
 await loadWaDevices();
 await loadOtpDeliveryLogs();
}


async function loadWaDevices(){
 const select=$('waDeviceSelect');
 const msg=$('waDevicesMsg');
 select.replaceChildren(new Option('Memuat daftar device...', ''));
 msg.textContent='Mengambil daftar dari GOWA...';
 try{
  const data=await api('/api/admin/whatsapp/devices');
  const devices=Array.isArray(data.devices)?data.devices:[];
  const selected=data.selectedDeviceId||'';
  // Portal hanya mengizinkan satu sesi WhatsApp yang sudah login.
  // Device billing dan device non-Portal tidak memengaruhi aturan ini.
  const hasLoggedInPortalSession=!!data.hasLoggedInPortalSession;
  $('waPairingCard').hidden=hasLoggedInPortalSession;
  if(hasLoggedInPortalSession){
   stopNewWaPairing();
   $('newWaQrPanel').hidden=true;
   $('newWaDeviceMsg').textContent='Sesi WhatsApp Customer Portal sudah aktif. Menu pairing tersedia kembali setelah sesi Portal di-logout atau dihapus dari GOWA.';

   // Sesi sudah terhubung: tutup popup tanpa membatalkan atau menghapus sesi.
   const pairingModal=$('newWaPairModal');
   if(pairingModal && !pairingModal.hidden){
    pairingModal.hidden=true;
    document.body.classList.remove('wa-modal-open');
    newWaPairDeviceId='';
    newWaPairCompleted=false;
   }
  }
  select.replaceChildren();
  if(!devices.length){
   select.add(new Option('Tidak ada device ditemukan',''));
  }
  devices.forEach(device=>{
   const state=String(device.state||'unknown');
   const label=(device.displayName||device.id)+' ('+device.id+') — '+state;
   select.add(new Option(label,device.id));
  });
  select.value=selected;
  if(select.value!==selected && selected){
   select.add(new Option(selected+' (tidak ditemukan di GOWA)',selected));
   select.value=selected;
  }
  $('waDevicesList').textContent=(data.totalGowaDevices??devices.length)+' device ditemukan di GOWA. '
   +(data.hiddenDeviceIds?.length||0)+' device dilepas dari daftar Portal.';
  const portalBox=$('waPortalDevices');
  portalBox.replaceChildren();
  const portalDevices=devices.filter(device=>String(device.id||'').startsWith('portal-'));
  if(portalDevices.length){
   const heading=document.createElement('strong');
   heading.textContent='Device milik Customer Portal';
   portalBox.appendChild(heading);
   portalDevices.forEach(device=>{
    const row=document.createElement('div');
    row.style.cssText='display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap;padding:10px 0;border-top:1px solid var(--border)';
    const info=document.createElement('span');
    info.textContent=(device.displayName||device.id)+' — '+device.state;
    row.appendChild(info);
    if(device.id!==selected){
     const hide=document.createElement('button');
     hide.type='button';
     hide.className='secondary';
     hide.textContent='Hapus Device';
     hide.addEventListener('click',()=>hideWaDevice(device.id));
     row.appendChild(hide);
    }else{
     const active=document.createElement('span');
     active.className='muted';
     active.textContent='Sedang digunakan';
     row.appendChild(active);
    }
    portalBox.appendChild(row);
   });
  }
  const hiddenDevices=Array.isArray(data.hiddenDevices)?data.hiddenDevices:[];
  if(hiddenDevices.length){
   const hiddenHeading=document.createElement('strong');
   hiddenHeading.textContent='Device yang dilepas dari Portal';
   hiddenHeading.style.display='block';
   hiddenHeading.style.marginTop='14px';
   portalBox.appendChild(hiddenHeading);
   hiddenDevices.forEach(device=>{
    const row=document.createElement('div');
    row.style.cssText='display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap;padding:10px 0;border-top:1px solid var(--border)';
    const info=document.createElement('span');
    info.textContent=(device.displayName||device.id)+' — '+device.state;
    row.appendChild(info);
    const restore=document.createElement('button');
    restore.type='button';
    restore.className='secondary';
    restore.textContent='Pulihkan ke Portal';
    restore.addEventListener('click',()=>restoreWaDevice(device.id));
    row.appendChild(restore);
    portalBox.appendChild(row);
   });
  }
  msg.textContent='Daftar berhasil disinkronkan.';
 }catch(e){
  select.replaceChildren(new Option('Gagal memuat daftar device',''));
  $('waDevicesList').textContent='';
  msg.textContent=e.message;
 }
}

let newWaPairDeviceId='';
let newWaPairMode='qr';
let newWaPairTimer=null;
let newWaQrTimer=null;
let newWaQrSeconds=0;

function stopNewWaPairing(){
 if(newWaPairTimer!==null){clearInterval(newWaPairTimer);newWaPairTimer=null;}
 if(newWaQrTimer!==null){clearInterval(newWaQrTimer);newWaQrTimer=null;}
}

async function requestNewWaQr(){
 if(!newWaPairDeviceId)return;
 $('newWaDeviceMsg').textContent='Meminta QR dari GOWA...';
 $('refreshNewWaQr').disabled=true;
 try{
  const d=await api('/api/admin/whatsapp/qr',{
   method:'POST',
   body:JSON.stringify({deviceId:newWaPairDeviceId})
  });
  $('newWaQrImage').src=d.qrImage;
  newWaQrSeconds=Number(d.qrDuration)||20;
  $('newWaQrCountdown').textContent='QR berlaku sekitar '+newWaQrSeconds+' detik.';
  if(newWaQrTimer!==null)clearInterval(newWaQrTimer);
  newWaQrTimer=setInterval(()=>{
   newWaQrSeconds=Math.max(0,newWaQrSeconds-1);
   $('newWaQrCountdown').textContent=newWaQrSeconds>0
    ? 'QR berlaku sekitar '+newWaQrSeconds+' detik.'
    : 'Masa QR mungkin habis. Klik Muat Ulang QR jika belum berhasil dipindai.';
   if(newWaQrSeconds===0){clearInterval(newWaQrTimer);newWaQrTimer=null;}
  },1000);
  $('newWaDeviceMsg').textContent='QR siap. Pindai menggunakan WhatsApp di ponsel.';
 }catch(e){
  $('newWaDeviceMsg').textContent=e.message;
 }finally{
  $('refreshNewWaQr').disabled=false;
 }
}

async function checkNewWaPairing(){
 if(!newWaPairDeviceId)return;
 try{
  const d=await api('/api/admin/whatsapp/devices');
  const device=(d.devices||[]).find(x=>x.id===newWaPairDeviceId);
  if(device && String(device.state).toLowerCase()==='logged_in'){
   stopNewWaPairing();
   $('newWaDeviceMsg').textContent='Berhasil! Device '+newWaPairDeviceId+' sudah login. QR pairing telah ditutup dan tidak dapat digunakan kembali selama sesi ini aktif.';
   $('newWaQrImage').removeAttribute('src');
   $('newWaQrImage').hidden=true;
   $('refreshNewWaQr').hidden=true;
   $('newWaQrCountdown').textContent='Pairing selesai. Untuk memasangkan ulang, hapus sesi device ini terlebih dahulu.';
   $('waPairCodePanel').hidden=true;
   await loadWaDevices();
   return;
  }
  if(!device){
   $('newWaDeviceMsg').textContent='Menunggu device muncul di GOWA...';
  }else{
   $('newWaDeviceMsg').textContent=newWaPairMode==='phone'
    ? 'Menunggu konfirmasi kode pairing di WhatsApp. Status device: '+device.state
    : 'Menunggu pemindaian QR. Status device: '+device.state;
  }
 }catch(e){
  $('newWaDeviceMsg').textContent='Pemeriksaan pairing: '+e.message;
 }
}

async function createNewWaDevice(){
 if(newWaPairDeviceId){
  $('newWaDeviceMsg').textContent='Sesi device sudah dibuat. Gunakan pilihan metode pada panel ini; tidak perlu membuat device baru.';
  return;
 }
 if(!confirm('Buat satu sesi WhatsApp khusus Customer Portal dan tampilkan QR? Device billing tidak akan diubah.'))return;
 $('createWaDevice').disabled=true;
 $('newWaDeviceMsg').textContent='Membuat satu slot device baru di GOWA...';
 $('newWaQrPanel').hidden=true;
 $('waPairCodePanel').hidden=true;
 $('waPairPhoneField').hidden=true;
 newWaPairMode='qr';
 stopNewWaPairing();
 try{
  const created=await api('/api/admin/whatsapp/create',{
   method:'POST',
   body:JSON.stringify({})
  });
  newWaPairDeviceId=created.deviceId;
  $('newWaDeviceId').textContent='Device ID: '+newWaPairDeviceId;
  $('newWaDeviceMsg').textContent=created.reused
   ? 'Melanjutkan sesi device Portal yang sudah ada. Tidak membuat sesi GOWA baru.'
   : 'Satu sesi device Portal berhasil dibuat. QR dan pairing nomor akan menggunakan sesi yang sama.';
  $('newWaQrImage').hidden=false;
  $('refreshNewWaQr').hidden=false;
  $('newWaQrPanel').hidden=false;
  await requestNewWaQr();
  newWaPairTimer=setInterval(checkNewWaPairing,5000);
  await loadWaDevices();
 }catch(e){
  $('newWaDeviceMsg').textContent=e.message;
  newWaPairDeviceId='';
  await loadWaDevices();
 }finally{
  $('createWaDevice').disabled=false;
 }
}

async function showPhonePairing(){
 if(!newWaPairDeviceId){
  $('newWaDeviceMsg').textContent='Buat device terlebih dahulu dengan QR. Sesi yang sama akan digunakan untuk pairing nomor.';
  return;
 }
 $('newWaQrPanel').hidden=true;
 $('waPairCodePanel').hidden=true;
 $('waPairPhoneField').hidden=false;
 $('waPairPhone').focus();
 $('newWaDeviceMsg').textContent='Masukkan nomor WhatsApp untuk menggunakan device yang sama. Tidak ada sesi baru yang dibuat.';
}

async function requestWaPairCode(){
 const phone=$('waPairPhone').value.trim();
 if(!newWaPairDeviceId){
  $('newWaDeviceMsg').textContent='Device belum dibuat. Buat device terlebih dahulu melalui QR.';
  return;
 }
 if(!phone){
  $('newWaDeviceMsg').textContent='Masukkan nomor WhatsApp terlebih dahulu.';
  $('waPairPhone').focus();
  return;
 }
 $('requestWaPairCode').disabled=true;
 $('newWaDeviceMsg').textContent='Meminta kode pairing untuk device yang sama...';
 try{
  const result=await api('/api/admin/whatsapp/pair-code',{
   method:'POST',
   body:JSON.stringify({deviceId:newWaPairDeviceId,phone})
  });
  $('waPairCodeDevice').textContent='Device ID: '+newWaPairDeviceId;
  $('waPairCodeValue').textContent=result.pairCode;
  $('waPairCodePanel').hidden=false;
  $('waPairPhoneField').hidden=true;
  $('newWaDeviceMsg').textContent=result.message||'Kode pairing berhasil dibuat untuk sesi yang sama.';
  newWaPairMode='phone';
  if(newWaPairTimer===null)newWaPairTimer=setInterval(checkNewWaPairing,5000);
 }catch(e){
  $('newWaDeviceMsg').textContent=e.message;
 }finally{
  $('requestWaPairCode').disabled=false;
 }
}

async function backToWaQr(){
 if(!newWaPairDeviceId)return;
 $('waPairCodePanel').hidden=true;
 $('waPairPhoneField').hidden=true;
 $('newWaQrPanel').hidden=false;
 newWaPairMode='qr';
 await requestNewWaQr();
}

async function restoreWaDevice(deviceId){
 if(!confirm('Pulihkan '+deviceId+' ke daftar Customer Portal? Sesi GOWA tidak akan diubah.'))return;
 try{
  const result=await api('/api/admin/whatsapp/restore',{
   method:'POST',
   body:JSON.stringify({deviceId})
  });
  $('waDevicesMsg').textContent=result.message||'Device dipulihkan ke Portal.';
  await loadWaDevices();
 }catch(e){
  $('waDevicesMsg').textContent=e.message;
 }
}

async function hideWaDevice(deviceId){
 if(!confirm('Hapus '+deviceId+' beserta sesi WhatsApp-nya dari GOWA? Tindakan ini akan memutus sesi device tersebut. Device billing tidak akan terpengaruh.'))return;
 try{
  const result=await api('/api/admin/whatsapp/hide',{
   method:'POST',
   body:JSON.stringify({deviceId})
  });
  $('waDevicesMsg').textContent=result.message||'Device dan sesi WhatsApp berhasil dihapus dari GOWA.';
  await loadWaDevices();
 }catch(e){
  $('waDevicesMsg').textContent=e.message;
 }
}

async function saveWaDevice(){
 const deviceId=$('waDeviceSelect').value;
 if(!deviceId){$('waDevicesMsg').textContent='Pilih device terlebih dahulu.';return;}
 $('saveWaDevice').disabled=true;
 $('waDevicesMsg').textContent='Menyimpan pilihan device...';
 try{
  await api('/api/admin/whatsapp/select',{
   method:'POST',
   body:JSON.stringify({deviceId})
  });
  $('gowaDeviceId').value=deviceId;
  $('waStatusDevice').value=deviceId;
  $('waDevicesMsg').textContent='Device '+deviceId+' berhasil dipilih untuk Portal.';
  await refreshWa();
 }catch(e){
  $('waDevicesMsg').textContent=e.message;
 }finally{
  $('saveWaDevice').disabled=false;
 }
}

let waRefreshInFlight=false;
let waRefreshTimer=null;

async function refreshWa(){
 if(waRefreshInFlight || document.hidden)return;
 waRefreshInFlight=true;
 $('checkWa').disabled=true;
 $('waMessage').textContent='Memeriksa koneksi...';
 $('waDot').className='dot';
 try{
  const d=await api('/api/admin/whatsapp/status');
  $('waStatusDevice').value=d.deviceId||'';
  $('waState').textContent=d.loggedIn?'Terhubung':(d.connected?'GOWA aktif':'Tidak terhubung');
  $('waMessage').textContent=d.message||'';
  $('waDot').className='dot '+(d.loggedIn?'ok':'bad');
  $('waMsg').textContent=d.configured?'Pemeriksaan selesai.':'Konfigurasi belum lengkap.';
 }catch(e){
  $('waState').textContent='Gagal memeriksa';
  $('waMessage').textContent=e.message;
  $('waDot').className='dot bad';
  $('waMsg').textContent=e.message;
 }finally{
  waRefreshInFlight=false;
  $('checkWa').disabled=false;
 }
}

function startAutoWaRefresh(){
 refreshWa();
 if(waRefreshTimer===null){
  waRefreshTimer=setInterval(refreshWa,15000);
 }
}

$('loginForm').onsubmit=async e=>{
 e.preventDefault();
 $('loginMsg').textContent='Memeriksa akun...';
 try{
  await api('/api/admin/auth/login',{method:'POST',body:JSON.stringify({
   username:$('username').value,password:$('password').value
  })});
  await init();
  startAutoWaRefresh();
 }catch(e){$('loginMsg').textContent=e.message;}
};

$('saveSettings').onclick=async()=>{
 const indexes=[...document.querySelectorAll('#ssidChecks input:checked')].map(x=>Number(x.value));
 const payload={
  appName:$('appName').value,
  appUrl:$('appUrl').value,
  genieacsUrl:$('genieacsUrl').value,
  gowaBaseUrl:$('gowaBaseUrl').value,
  gowaDeviceId:$('gowaDeviceId').value,
  forceHttps:$('forceHttps').checked,
   ssidIndexes:indexes,
   portalDisplayConfig:collectPortalDisplayConfig()
 };
 const secretInputs={
  genieacsUsername:'genieacsUsername',
  genieacsPassword:'genieacsPassword',
  gowaUsername:'gowaUsername',
  gowaPassword:'gowaPassword'
 };
 Object.entries(secretInputs).forEach(([id,key])=>{
  if($(id).value.trim()) payload[key]=$(id).value;
 });
 $('saveSettings').disabled=true;
 $('settingsMsg').textContent='Menyimpan pengaturan...';
 try{
  await api('/api/admin/settings',{method:'PUT',body:JSON.stringify(payload)});
  Object.keys(secretInputs).forEach(id=>$(id).value='');
  await loadSettings();
  $('settingsMsg').textContent='Pengaturan berhasil disimpan.';
 }catch(e){$('settingsMsg').textContent=e.message;}
 finally{$('saveSettings').disabled=false;}
};

$('uploadLogo').onclick=async()=>{
 const file=$('logoFile').files[0];
 if(!file){$('logoMsg').textContent='Pilih file logo terlebih dahulu.';return;}
 if(file.size>2*1024*1024){$('logoMsg').textContent='Ukuran maksimal 2 MB.';return;}
 const form=new FormData();form.append('logo',file);
 $('uploadLogo').disabled=true;
 try{
  const d=await api('/api/admin/logo',{method:'POST',body:form});
  setLogo(d.logoUrl);$('logoFile').value='';
  $('logoMsg').textContent='Logo berhasil diperbarui.';
 }catch(e){$('logoMsg').textContent=e.message;}
 finally{$('uploadLogo').disabled=false;}
};

$('deleteLogo').onclick=async()=>{
 if(!confirm('Yakin ingin menghapus logo aplikasi?'))return;
 try{
  await api('/api/admin/logo',{method:'DELETE'});
  setLogo('');$('logoMsg').textContent='Logo berhasil dihapus.';
 }catch(e){$('logoMsg').textContent=e.message;}
};

$('saveCredentials').onclick=async()=>{
 $('saveCredentials').disabled=true;
 try{
  await api('/api/admin/credentials',{method:'PUT',body:JSON.stringify({
   username:$('newUsername').value,
   currentPassword:$('currentPassword').value,
   newPassword:$('newPassword').value
  })});
  $('currentAdminUsername').value=$('newUsername').value;
  $('credentialMsg').textContent='Akun berhasil diperbarui.';
  $('currentPassword').value='';$('newPassword').value='';
 }catch(e){$('credentialMsg').textContent=e.message;}
 finally{$('saveCredentials').disabled=false;}
};


function formatBytes(bytes){
 const value=Number(bytes);
 if(!Number.isFinite(value)||value<0)return '-';
 if(value===0)return '0 B';
 const units=['B','KB','MB','GB','TB'];
 const index=Math.min(Math.floor(Math.log(value)/Math.log(1024)),units.length-1);
 return (value/Math.pow(1024,index)).toFixed(index===0?0:2)+' '+units[index];
}

async function loadMonitoringMetrics(){
 const target=$('monitoringMetrics');
 const message=$('metricsMessage');
 const button=$('refreshMetrics');
 if(button)button.disabled=true;
 message.textContent='Mengambil metrik server...';

 try{
  const d=await api('/api/admin/monitoring/metrics');
  const disk=d.disk||{};
  const memory=d.phpMemory||{};
  target.replaceChildren();

  const grid=document.createElement('div');
  grid.className='monitor-grid';

  function addMetric(title,value,detail,percent,kind){
   const box=document.createElement('div');
   box.className='monitor-box';

   const heading=document.createElement('div');
   heading.className='muted';
   heading.textContent=title;

   const number=document.createElement('div');
   number.className='monitor-value';
   number.textContent=value;

   const track=document.createElement('div');
   track.className='monitor-track';

   const fill=document.createElement('div');
   fill.className='monitor-fill';
   fill.style.width=Math.max(0,Math.min(100,Number(percent)||0))+'%';
   if(kind)fill.classList.add(kind);
   track.appendChild(fill);

   const meta=document.createElement('div');
   meta.className='monitor-meta';
   meta.textContent=detail;

   box.append(heading,number,track,meta);
   grid.appendChild(box);
  }

  if(disk.available){
   const used=Number(disk.usedPercent)||0;
   addMetric(
    'Penyimpanan Disk',
    used.toFixed(2)+'% terpakai',
    formatBytes(disk.usedBytes)+' digunakan · '+formatBytes(disk.freeBytes)+' tersedia',
    used,
    used>=90?'danger':(used>=75?'warning':'')
   );
   const total=document.createElement('p');
   total.className='muted';
   total.textContent='Total kapasitas: '+formatBytes(disk.totalBytes);
   grid.lastChild.appendChild(total);
  }else{
   addMetric('Penyimpanan Disk','Tidak tersedia','Informasi disk tidak dapat dibaca.',0,'');
  }

  const used=Number(memory.usedBytes)||0;
  const limit=Number(memory.limitBytes)||0;
  const percent=limit>0?(used/limit)*100:0;
  addMetric(
   'Memori PHP',
   formatBytes(used),
   'Batas PHP: '+(memory.limit||'Tidak diketahui')+' · Puncak: '+formatBytes(memory.peakBytes),
   percent,
   percent>=90?'danger':(percent>=75?'warning':'')
  );

  target.appendChild(grid);

  const runtime=document.createElement('p');
  runtime.className='muted';
  runtime.style.marginTop='14px';
  runtime.textContent='PHP '+(d.runtime?.phpVersion||'-')+
   ' · SAPI '+(d.runtime?.sapi||'-')+
   ' · Pemeriksaan '+(d.checkedAt||'-');
  target.appendChild(runtime);

  message.textContent='Metrik berhasil diperbarui.';
 }catch(e){
  target.textContent='Gagal mengambil metrik: '+e.message;
  message.textContent='Periksa koneksi aplikasi dan coba kembali.';
 }finally{
  if(button)button.disabled=false;
 }
}

async function loadApplicationLogs(){
 const result=$('appLogResults');
 const message=$('appLogMessage');
 const button=$('searchAppLogs');
 if(button)button.disabled=true;

 message.textContent='Memuat log aplikasi...';
 result.replaceChildren();

 try{
  const params=new URLSearchParams();
  params.set('date',$('appLogDate').value);
  params.set('level',$('appLogLevel').value);
  params.set('q',$('appLogSearch').value.trim());
  params.set('limit',$('appLogLimit').value);

  const d=await api('/api/admin/monitoring/application-logs?'+params.toString());
  const logs=Array.isArray(d.logs)?d.logs:[];

  const summary=document.createElement('p');
  summary.className='muted';
  summary.textContent='Tanggal '+d.date+' · '+d.count+' baris ditemukan'+
   (d.truncated?' · Pembacaan dibatasi pada 512 KB terakhir':'');
  result.appendChild(summary);

  if(!logs.length){
   const empty=document.createElement('div');
   empty.className='otp-empty';
   empty.textContent=d.message||'Tidak ada log yang sesuai dengan filter.';
   result.appendChild(empty);
  }else{
   const list=document.createElement('div');
   list.className='monitor-log-list';

   logs.forEach(item=>{
    const card=document.createElement('div');
    card.className='monitor-log';

    const head=document.createElement('div');
    head.className='monitor-log-head';

    const level=document.createElement('span');
    level.className='monitor-log-level '+String(item.level||'info').toLowerCase();
    level.textContent=String(item.level||'info');

    head.appendChild(level);

    const content=document.createElement('div');
    content.className='monitor-log-message';
    content.textContent=String(item.message||'');

    card.append(head,content);
    list.appendChild(card);
   });

   result.appendChild(list);
  }

  message.textContent='Log berhasil dimuat.';
 }catch(e){
  result.textContent='Gagal membaca log: '+e.message;
  message.textContent='Pemeriksaan log gagal.';
 }finally{
  if(button)button.disabled=false;
 }
}

function resetApplicationLogFilters(){
 const now=new Date();
 const localDate=new Date(now.getTime()-now.getTimezoneOffset()*60000)
  .toISOString().slice(0,10);
 $('appLogDate').value=localDate;
 $('appLogLevel').value='all';
 $('appLogSearch').value='';
 $('appLogLimit').value='50';
 loadApplicationLogs();
}

function healthLabel(status){
 return status==='healthy'?'Normal':(status==='warning'?'Perlu perhatian':'Tidak tersedia');
}
async function loadSystemHealth(){
 const button=$('refreshHealth');
 const list=$('healthChecks');
 if(button)button.disabled=true;
 $('healthMessage').textContent='Memeriksa layanan...';
 try{
  const data=await api('/api/admin/health');
  const status=data.status||'down';
  $('healthOverall').textContent=status==='healthy'?'Semua layanan normal':(status==='warning'?'Ada layanan perlu perhatian':'Ada layanan tidak tersedia');
  $('healthOverallDot').className='dot '+(status==='healthy'?'ok':'bad');
  $('healthCheckedAt').textContent='Pemeriksaan: '+(data.checkedAt||'-');
  list.replaceChildren();
  const labels={database:'Database',genieacs:'GenieACS API',gowa:'WhatsApp GOWA'};
  Object.entries(data.checks||{}).forEach(([key,item])=>{
   const row=document.createElement('div');
   row.className='status';
   const dot=document.createElement('span');
   dot.className='dot '+(item.status==='healthy'?'ok':'bad');
   const body=document.createElement('div');
   const title=document.createElement('strong');
   title.textContent=labels[key]||key;
   const detail=document.createElement('div');
   detail.className='muted';
   detail.textContent=(item.message||healthLabel(item.status))+' · '+Number(item.durationMs||0)+' ms · '+healthLabel(item.status);
   body.append(title,detail);
   row.append(dot,body);
   list.appendChild(row);
  });
  $('healthRuntime').textContent='PHP '+(data.runtime?.phpVersion||'-')+' · Environment '+(data.runtime?.environment||'-');
  $('healthMessage').textContent='Pemeriksaan selesai.';
 }catch(e){
  $('healthOverall').textContent='Pemeriksaan gagal';
  $('healthOverallDot').className='dot bad';
  $('healthCheckedAt').textContent='Status tidak dapat dimuat.';
  list.textContent=e.message;
  $('healthRuntime').textContent='';
  $('healthMessage').textContent='Periksa koneksi aplikasi dan coba kembali.';
 }finally{
  if(button)button.disabled=false;
 }
}
$('checkWa').onclick=refreshWa;
$('refreshHealth').onclick=loadSystemHealth;
$('refreshMetrics').onclick=loadMonitoringMetrics;
$('searchAppLogs').onclick=loadApplicationLogs;
$('resetAppLogs').onclick=resetApplicationLogFilters;
$('appLogSearch').addEventListener('keydown',e=>{
 if(e.key==='Enter')loadApplicationLogs();
});
document.querySelectorAll('.tab').forEach(b=>{
 b.addEventListener('click',()=>{
  if(b.dataset.tab==='health'){
   loadMonitoringMetrics();
   loadApplicationLogs();
  }
 });
});

$('refreshWaDevices').onclick=loadWaDevices;
$('saveWaDevice').onclick=saveWaDevice;
$('createWaDevice').onclick=createNewWaDevice;
$('showPhonePairing').onclick=showPhonePairing;
$('requestWaPairCode').onclick=requestWaPairCode;
$('backToWaQr').onclick=backToWaQr;
$('copyWaPairCode').onclick=()=>GenUI.copy($('waPairCodeValue').textContent);
$('refreshNewWaQr').onclick=requestNewWaQr;
let customerCache=[];
let customerPage=1;
let customerHasMore=false;
const customerPerPage=25;

function renderCustomers(){
 const result=$('customerResult');
 const query=$('customerSearch').value.trim().toLowerCase();

 const filtered=customerCache.filter(item=>{
  const searchable=[
   item.phone,
   item.id,
   item.manufacturer,
   item.model,
   item.serialNumber
  ].join(' ').toLowerCase();

  return searchable.includes(query);
 });

 $('customerCount').textContent=customerCache.length;
 $('customerLoadStatus').textContent='Halaman '+customerPage;

 if(!filtered.length){
  result.innerHTML='<div class="customer-empty">'+
   (query?'Tidak ada perangkat yang cocok pada halaman ini.':
   'Belum ada perangkat pada halaman ini.')+
   '</div>';
 }else{
  const rows=filtered.map(item=>{
   let lastInform='-';
   if(item.lastInform){
    const date=new Date(item.lastInform);
    if(!Number.isNaN(date.getTime())){
     lastInform=date.toLocaleString('id-ID');
    }
   }

   return '<tr>'+
    '<td><strong>'+escapeOtpHtml(item.phone||'-')+'</strong></td>'+
    '<td class="customer-device">'+escapeOtpHtml(item.id||'-')+'</td>'+
    '<td>'+escapeOtpHtml(item.manufacturer||'-')+'</td>'+
    '<td>'+escapeOtpHtml(item.model||'-')+'</td>'+
    '<td>'+escapeOtpHtml(item.serialNumber||'-')+'</td>'+
    '<td>'+escapeOtpHtml(lastInform)+'</td>'+
   '</tr>';
  }).join('');

  result.innerHTML=
   '<div class="customer-table-info">Menampilkan '+
   filtered.length+' dari '+customerCache.length+
   ' perangkat pada halaman ini. Pencarian berlaku pada halaman aktif.</div>'+
   '<div class="customer-table-wrap">'+
    '<table class="customer-table">'+
     '<thead><tr>'+
      '<th>Nomor WhatsApp</th><th>Device ID</th>'+
      '<th>Manufacturer</th><th>Model</th>'+
      '<th>Serial Number</th><th>Last Inform</th>'+
     '</tr></thead>'+
     '<tbody>'+rows+'</tbody>'+
    '</table>'+
   '</div>';
 }

 $('customerPrev').disabled=customerPage<=1;
 $('customerNext').disabled=!customerHasMore;
 $('customerPageInfo').textContent='Halaman '+customerPage;
}

async function loadCustomers(page=1){
 const result=$('customerResult');
 const button=$('customers');

 customerPage=Math.max(1,page);
 button.disabled=true;
 $('customerLoadStatus').textContent='Memuat dari GenieACS...';
 result.innerHTML='<div class="customer-empty">Mengambil data perangkat dari GenieACS...</div>';

 try{
  const data=await api(
   '/api/admin/genieacs/devices?page='+customerPage+
   '&perPage='+customerPerPage
  );

  if(!data.success || !Array.isArray(data.devices)){
   throw new Error(data.message||'Respons daftar perangkat GenieACS tidak valid.');
  }

  customerCache=data.devices;
  customerHasMore=!!data.hasMore;
  renderCustomers();
 }catch(e){
  customerCache=[];
  customerHasMore=false;
  $('customerCount').textContent='0';
  $('customerLoadStatus').textContent='Gagal dimuat';
  result.innerHTML='<div class="customer-empty customer-error">'+
   escapeOtpHtml(e.message)+'</div>';
  $('customerPrev').disabled=customerPage<=1;
  $('customerNext').disabled=true;
  $('customerPageInfo').textContent='Halaman '+customerPage;
 }finally{
  button.disabled=false;
 }
}

$('customers').onclick=()=>loadCustomers(customerPage);
$('customerSearch').addEventListener('input',renderCustomers);
$('customerPrev').onclick=()=>loadCustomers(customerPage-1);
$('customerNext').onclick=()=>loadCustomers(customerPage+1);
$('logs').onclick=async()=>{
 try{$('logsResult').textContent=JSON.stringify(await api('/api/admin/logs'),null,2);}
 catch(e){$('logsResult').textContent=e.message;}
};
function escapeOtpHtml(value){
 return String(value??'').replace(/[&<>"']/g,char=>({
  '&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'
 }[char]));
}
async function loadOtpDeliveryLogs(){
 const result=$('otpDeliveryLogsResult');
 result.innerHTML='<p class="muted">Memuat riwayat OTP...</p>';
 try{
  const params=new URLSearchParams();
  const from=$('otpLogFrom').value;
  const to=$('otpLogTo').value;
  const phone=$('otpLogPhone').value.trim();
  const status=$('otpLogStatus').value;
  if(from) params.set('from',from);
  if(to) params.set('to',to);
  if(phone) params.set('phone',phone);
  if(status) params.set('status',status);
  const query=params.toString();
  const data=await api('/api/admin/otp-delivery-logs'+(query?'?'+query:''));
  const labels={sent:'Berhasil',failed:'Gagal',customer_not_found:'Nomor tidak ditemukan',system_error:'Gangguan sistem',rate_limited:'Dibatasi'};
  if(!data.logs.length){
   result.innerHTML='<div class="otp-empty">Tidak ada riwayat OTP yang sesuai dengan filter.</div>';
   return;
  }
  const rows=data.logs.map(item=>{
   const success=item.status==='sent';
   const statusLabel=labels[item.status]||item.status;
   return '<tr>'+
    '<td>#'+escapeOtpHtml(item.id)+'</td>'+
    '<td><span class="otp-status '+(success?'ok':'fail')+'">'+escapeOtpHtml(statusLabel)+'</span></td>'+
    '<td>'+escapeOtpHtml(item.phone)+'</td>'+
    '<td>'+escapeOtpHtml(item.device_id||'-')+'</td>'+
    '<td>'+escapeOtpHtml(item.created_at)+'</td>'+
    '<td>'+escapeOtpHtml(item.message||'-')+'</td>'+
   '</tr>';
  }).join('');
  result.innerHTML='<p class="muted">Ditemukan '+escapeOtpHtml(data.count)+' riwayat (maksimal 100 terbaru).</p>'+
   '<div class="otp-table-wrap"><table class="otp-table">'+
    '<thead><tr><th>ID</th><th>Status</th><th>Nomor WhatsApp</th><th>Device</th><th>Waktu</th><th>Keterangan</th></tr></thead>'+
    '<tbody>'+rows+'</tbody></table></div>';
 }catch(e){
  result.textContent=e.message;
 }
}
$('otpDeliveryLogs').onclick=loadOtpDeliveryLogs;
$('otpLogReset').onclick=()=>{
 $('otpLogFrom').value='';
 $('otpLogTo').value='';
 $('otpLogPhone').value='';
 $('otpLogStatus').value='';
 loadOtpDeliveryLogs();
};
$('logout').onclick=async()=>{
 try{await api('/api/admin/auth/logout',{method:'POST'});location.reload();}
 catch(e){alert(e.message);}
};

$('appLogDate').value=new Date(
 Date.now()-new Date().getTimezoneOffset()*60000
).toISOString().slice(0,10);

setupAdminLayout();
init().then(startAutoWaRefresh).catch(()=>{});

/* Apply consistent Lucide-like SVG action icons to action controls in every admin table/menu. */
(()=>{
 const paths={
  refresh:'<path d="M20 7v5h-5"/><path d="M4 17v-5h5"/><path d="M5.6 9A7 7 0 0 1 18 6l2 6M4 12l2 6a7 7 0 0 0 12.4-3"/>',
  edit:'<path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L8 18l-4 1 1-4Z"/>',
  delete:'<path d="M3 6h18"/><path d="M8 6V4h8v2"/><path d="m19 6-1 14H6L5 6"/><path d="M10 11v5M14 11v5"/>',
  view:'<path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/>',
  search:'<circle cx="10.8" cy="10.8" r="6.8"/><path d="m16 16 5 5"/>',
  zoom:'<circle cx="10.8" cy="10.8" r="6.8"/><path d="m16 16 5 5M10.8 7.8v6M7.8 10.8h6"/>',
  add:'<path d="M12 5v14M5 12h14"/>',
  save:'<path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2Z"/><path d="M17 21v-8H7v8M7 3v5h8"/>',
  download:'<path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><path d="m7 10 5 5 5-5M12 15V3"/>',
  export:'<path d="M14 3h7v7M10 14 21 3"/><path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"/>',
  copy:'<rect x="8" y="8" width="13" height="13" rx="2"/><path d="M16 8V5a2 2 0 0 0-2-2H5a2 2 0 0 0-2 2v9a2 2 0 0 0 2 2h3"/>',
  settings:'<circle cx="12" cy="12" r="3"/><path d="m19.4 15 .1.1 1.4 1.1-1.4 2.4-1.7-.6a8 8 0 0 1-1.5.9l-.3 1.8h-2.8l-.3-1.8a8 8 0 0 1-1.5-.9l-1.7.6-1.4-2.4 1.4-1.1a7 7 0 0 1 0-1.8l-1.4-1.1 1.4-2.4 1.7.6a8 8 0 0 1 1.5-.9l.3-1.8h2.8l.3 1.8a8 8 0 0 1 1.5.9l1.7-.6 1.4 2.4-1.4 1.1a7 7 0 0 1 0 1.8Z"/>',
  more:'<circle cx="5" cy="12" r="1"/><circle cx="12" cy="12" r="1"/><circle cx="19" cy="12" r="1"/>'
 };
 const infer=el=>{
  const meta=[el.getAttribute('data-ui-action'),el.getAttribute('data-action'),el.getAttribute('title'),el.getAttribute('aria-label'),el.textContent].filter(Boolean).join(' ').toLowerCase();
  if(/trash|delete|hapus|remove|\bdel\b|🗑|⌫/.test(meta))return 'delete';
  if(/refresh|reload|sync|↻|⟳|⟲/.test(meta))return 'refresh';
  if(/edit|ubah|pencil|✎|✏/.test(meta))return 'edit';
  if(/zoom|crosshair|⌖/.test(meta))return 'zoom';
  if(/search|cari|filter|⌕|🔍/.test(meta))return 'search';
  if(/view|detail|lihat|open|eye|👁/.test(meta))return 'view';
  if(/download|unduh/.test(meta))return 'download';
  if(/export|ekspor/.test(meta))return 'export';
  if(/copy|salin/.test(meta))return 'copy';
  if(/setting|pengaturan|gear|⚙/.test(meta))return 'settings';
  if(/add|tambah|create|plus|\+/.test(meta))return 'add';
  if(/save|simpan/.test(meta))return 'save';
  if(/more|lainnya|menu/.test(meta))return 'more';
  return null;
 };
 const apply=()=>{
  document.querySelectorAll('table tbody td:last-child button,table tbody td:last-child a,[data-icon-action]').forEach(el=>{
   if(el.dataset.uiIconDone==='1')return;
   let action=infer(el);
   if(!action&&/^[^a-z0-9]{1,4}$/i.test((el.textContent||'').trim())){
    const siblings=[...el.parentElement.querySelectorAll('button,a')];
    const position=siblings.indexOf(el);
    if(siblings.length===3)action=['refresh','view','delete'][position]||null;
    else if(position===siblings.length-1)action='delete';
   }
   if(!action||!paths[action])return;
   el.dataset.uiIconDone='1';el.dataset.uiAction=action;el.classList.add('ui-action-icon');
   if(!el.title)el.title=action.charAt(0).toUpperCase()+action.slice(1);
   if(!el.getAttribute('aria-label'))el.setAttribute('aria-label',el.title);
   el.innerHTML='<svg viewBox="0 0 24 24" aria-hidden="true">'+paths[action]+'</svg>';
  });
 };
 if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',apply);else apply();
 new MutationObserver(apply).observe(document.documentElement,{childList:true,subtree:true});
})();
</script>
</body>
</html>
