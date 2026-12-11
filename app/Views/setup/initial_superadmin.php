<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="robots" content="noindex,nofollow">
<meta name="theme-color" content="#0A1120">
<title>Setup Awal - Customer Portal</title>
<style>
*{box-sizing:border-box}
body{min-height:100vh;margin:0;padding:28px clamp(16px,3vw,48px);display:flex;align-items:flex-start;justify-content:center;background:#0A1120;color:#E7EEF7;font-family:system-ui,-apple-system,BlinkMacSystemFont,"Segoe UI",sans-serif}
.wrap{width:100%;max-width:1280px;margin:0 auto}
.setup-footer{display:flex;flex-wrap:wrap;justify-content:center;gap:6px 14px;margin:16px 8px 0;color:#7185A2;font-size:11px;line-height:1.5;text-align:center}
.setup-footer span+span:before{content:'•';margin-right:14px;color:#405574}
@media(max-width:480px){.setup-footer{font-size:10px}}
.card{padding:34px;background:#121B2E;border:1px solid #223252;border-radius:20px;box-shadow:0 12px 35px rgba(0,0,0,.16)}
h1{margin:0 0 8px;font-size:25px}
.intro{margin:0 0 25px;color:#91A9CB;font-size:14px;line-height:1.6}
.field{margin:0 0 18px}
label{display:block;margin-bottom:8px;color:#91A9CB;font-size:13px;font-weight:700}
.required-star{color:#FF647C;font-weight:800;margin-left:3px}
input{display:block;width:100%;height:50px;padding:0 14px;border:1px solid #30435F;border-radius:11px;outline:none;background:#0A1120;color:#F1F5F9;font-size:15px}
.password-wrap{position:relative}
.password-wrap input{padding-right:50px}
.password-toggle{position:absolute;top:50%;right:10px;transform:translateY(-50%);display:flex;align-items:center;justify-content:center;width:34px;height:34px;margin:0;padding:0;border:0;border-radius:8px;background:transparent;color:#91A9CB;cursor:pointer}
.password-toggle:hover{background:rgba(145,169,203,.12);color:#F1F5F9}
.password-toggle:focus-visible{outline:2px solid #259BD8;outline-offset:2px}
.password-toggle svg{width:19px;height:19px;fill:none;stroke:currentColor;stroke-width:1.8;stroke-linecap:round;stroke-linejoin:round}
input:focus{border-color:#259BD8;box-shadow:0 0 0 3px rgba(37,155,216,.12)}
small{display:block;margin-top:7px;color:#7185A2;font-size:12px;line-height:1.5}
button[type="submit"]{width:100%;height:52px;margin-top:8px;border:0;border-radius:11px;background:linear-gradient(110deg,#18C3B1,#3984F4);color:#071321;font-size:15px;font-weight:750;cursor:pointer}
.alert{margin:0 0 18px;padding:12px 14px;border:1px solid #8b4141;border-radius:10px;background:#3b2028;color:#ffd9df;font-size:13px;line-height:1.55}
@media(min-width:1100px){.card{padding:38px 42px}}\n@media(max-width:480px){body{padding:16px 10px}.card{padding:26px 21px}}
.checks-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:8px}
.check-item{min-width:0;padding:10px;border:1px solid #223252;border-radius:9px;background:#101a2c;font-size:12px}
.check-heading{display:flex;align-items:flex-start;justify-content:space-between;gap:6px}
.check-heading strong{min-width:0;line-height:1.4;overflow-wrap:anywhere}
.check-status{flex:none;font-size:10px;font-weight:800}
.check-detail{margin-top:5px;color:#91A9CB;font-size:11px;line-height:1.45;overflow-wrap:anywhere}
@media(max-width:720px){.checks-grid{grid-template-columns:repeat(2,minmax(0,1fr))}}
@media(max-width:480px){.checks-grid{grid-template-columns:minmax(0,1fr)}}
</style>
</head>
<body>
<main class="wrap">
<section class="card">
<?php
$setupConfigOld = (array) session()->getFlashdata('setup_config_old');
$setupOld = (array) session()->getFlashdata('setup_old');
?>
<h1>Konfigurasi Awal</h1>
<p class="intro">Buat akun superadmin pertama untuk Customer Portal. Akun pertama otomatis memperoleh hak superadmin dan nomor WhatsApp ini digunakan untuk menerima OTP login.</p>

<?php if ($message = session()->getFlashdata('setup_error')): ?>
<div class="alert"><?= esc($message) ?></div>
<?php endif; ?>

<?php foreach ((array) session()->getFlashdata('setup_errors') as $error): ?>
<div class="alert"><?= esc($error) ?></div>
<?php endforeach; ?>

<?php if (session()->getFlashdata('success')): ?>
<div class="alert" style="border-color:#287b61;background:#15392f;color:#c9ffeb"><?= esc(session()->getFlashdata('success')) ?></div>
<?php endif; ?>


<?php if (! empty($needsConfiguration)): ?>
<section style="margin:0 0 24px;padding:18px;border:1px solid #3477A8;border-radius:12px;background:#0A1120">
<h2 style="margin:0 0 8px;font-size:17px">Langkah 1 — Konfigurasi aplikasi</h2>
<p style="margin:0 0 16px;color:#91A9CB;font-size:12px;line-height:1.6">Isi database yang sudah dibuat di aaPanel dan kredensial GOWA. Sistem menguji koneksi sebelum menyimpan .env.</p>
<form method="post" action="<?= site_url('setup/configure') ?>" autocomplete="off">
<?= csrf_field() ?>
<div class="field"><label for="base_url">URL aplikasi *</label><input id="base_url" name="base_url" type="url" value="<?= esc($setupConfigOld['base_url'] ?? '') ?>" placeholder="https://portal.domainanda.com" required></div>
<h3 style="font-size:14px">Database MySQL</h3>
<div class="field"><label for="db_host">Host *</label><input id="db_host" name="db_host" value="<?= esc($setupConfigOld['db_host'] ?? 'localhost') ?>" required></div>
<div class="field"><label for="db_port">Port *</label><input id="db_port" name="db_port" type="number" min="1" max="65535" value="<?= esc($setupConfigOld['db_port'] ?? '3306') ?>" required></div>
<div class="field"><label for="db_name">Nama database *</label><input id="db_name" name="db_name" value="<?= esc($setupConfigOld['db_name'] ?? '') ?>" required></div>
<div class="field"><label for="db_user">Username database *</label><input id="db_user" name="db_user" value="<?= esc($setupConfigOld['db_user'] ?? '') ?>" required></div>
<div class="field"><label for="db_pass">Password database *</label><input id="db_pass" name="db_pass" type="password" autocomplete="new-password" required></div>
<h3 style="font-size:14px">WhatsApp Gateway (GOWA)</h3>
<div class="field"><label for="gowa_url">URL GOWA *</label><input id="gowa_url" name="gowa_url" type="url" value="<?= esc($setupConfigOld['gowa_url'] ?? '') ?>" placeholder="https://wa.domainanda.com" required></div>
<div class="field"><label for="gowa_user">Username Basic Auth *</label><input id="gowa_user" name="gowa_user" value="<?= esc($setupConfigOld['gowa_user'] ?? '') ?>" required></div>
<div class="field"><label for="gowa_pass">Password Basic Auth *</label><input id="gowa_pass" name="gowa_pass" type="password" autocomplete="new-password" required></div>
<div class="field"><label for="gowa_device">Device ID *</label><input id="gowa_device" name="gowa_device" value="<?= esc($setupConfigOld['gowa_device'] ?? '') ?>" required></div>
<div class="field"><label for="admin_login_path">Token akses admin / URL login (opsional)</label><input id="admin_login_path" name="admin_login_path" value="<?= esc($setupConfigOld['admin_login_path'] ?? '') ?>" placeholder="Kosongkan untuk dibuat otomatis"><small>8–64 karakter. Simpan URL login yang dibuat.</small></div>
<button type="submit">Uji Koneksi & Simpan Konfigurasi</button>
</form>
</section>
<?php endif; ?>

<section style="margin:0 0 24px;padding:16px;border:1px solid #30435F;border-radius:12px;background:#0A1120">
<h2 style="margin:0 0 12px;font-size:16px">Pemeriksaan instalasi</h2>
<p style="margin:0 0 14px;color:#91A9CB;font-size:12px;line-height:1.5">Halaman ini memeriksa komponen aplikasi dan database. Password maupun isi rahasia .env tidak pernah ditampilkan.</p>
<div class="checks-grid">
<?php foreach (($setupChecks ?? []) as $check): ?>
<div class="check-item">
<div class="check-heading">
<strong><?= esc($check['label']) ?></strong>
<span class="check-status" style="color:<?= $check['ok'] ? '#4ade80' : '#fbbf24' ?>"><?= $check['ok'] ? 'SIAP' : 'PERLU' ?></span>
</div>
<div class="check-detail"><?= esc($check['detail']) ?></div>
</div>
<?php endforeach; ?>
</div>

<?php
$missingPhpExtensions = [];
$openBasedirCheck = null;
$documentRootCheck = null;
$writableCheck = null;
$vendorCheck = null;
$phpVersionCheck = null;
foreach (($setupChecks ?? []) as $setupCheck) {
    if (str_starts_with($setupCheck['label'], 'Ekstensi PHP: ') && empty($setupCheck['ok'])) {
        $missingPhpExtensions[] = substr($setupCheck['label'], strlen('Ekstensi PHP: '));
    }
    if ($setupCheck['label'] === 'Konfigurasi open_basedir') {
        $openBasedirCheck = $setupCheck;
    } elseif ($setupCheck['label'] === 'Document Root') {
        $documentRootCheck = $setupCheck;
    } elseif ($setupCheck['label'] === 'Permission direktori writable') {
        $writableCheck = $setupCheck;
    } elseif ($setupCheck['label'] === 'Composer dependencies') {
        $vendorCheck = $setupCheck;
    } elseif ($setupCheck['label'] === 'Versi PHP') {
        $phpVersionCheck = $setupCheck;
    }
}
?>

<?php if ($openBasedirCheck && empty($openBasedirCheck['ok'])): ?>
<div style="margin-top:14px;padding:15px;border:1px solid #8b6b36;border-radius:11px;background:#302817">
<strong style="font-size:13px">Perbaikan open_basedir</strong>
<p style="margin:8px 0 12px;color:#e8d8b5;font-size:12px;line-height:1.6">PHP belum diizinkan membaca seluruh folder aplikasi. Sistem dapat mencoba memperbarui <code>public/.user.ini</code> agar root aplikasi dan folder temporary diizinkan. File lama akan dicadangkan terlebih dahulu.</p>
<?php if (empty($openBasedirCheck['manual'])): ?>
<form method="post" action="<?= site_url('setup/repair-open-basedir') ?>">
<?= csrf_field() ?>
<button type="submit" style="width:100%;height:44px;border:1px solid #9a7b42;border-radius:9px;background:#59451f;color:#fff2d2;font-weight:750;cursor:pointer">Perbaiki open_basedir dari Web</button>
</form>
<?php else: ?>
<p style="margin:0;color:#ffd9a3;font-size:12px;line-height:1.6">PHP-FPM tidak memiliki izin mengubah <code>public/.user.ini</code>. Buka aaPanel &gt; Files, edit file tersebut, dan pastikan <code>open_basedir</code> mengizinkan folder root aplikasi serta <code>/tmp/</code>. Jika pengaturan berasal dari konfigurasi PHP-FPM, ubah dari aaPanel Website &gt; Site Directory.</p>
<?php endif; ?>
</div>
<?php endif; ?>

<?php if ($missingPhpExtensions !== []): ?>
<?php
$setupHost = preg_replace('/[^A-Za-z0-9.-]/', '', (string) ($_SERVER['HTTP_HOST'] ?? ''));
$phpHelperCommand = 'bash ' . ROOTPATH . 'scripts/configure-aapanel-nginx.sh ' . ($setupHost !== '' ? $setupHost : 'DOMAIN-ANDA');
?>
<div style="margin-top:14px;padding:15px;border:1px solid #8b4141;border-radius:11px;background:#321f29">
<strong style="font-size:13px">Ekstensi PHP belum aktif</strong>
<p style="margin:8px 0;color:#ffd9df;font-size:12px;line-height:1.6">PHP website yang sedang berjalan belum memuat: <strong><?= esc(implode(', ', $missingPhpExtensions)) ?></strong>.</p>
<?php if (in_array('fileinfo', $missingPhpExtensions, true)): ?>
<div style="margin:12px 0;padding:12px;border:1px solid #8b6b36;border-radius:9px;background:#302817;color:#f5e5c5">
<strong>Petunjuk khusus fileinfo</strong>
<ol style="margin:8px 0 8px;padding-left:19px;font-size:12px;line-height:1.8">
<li>Buka <strong>aaPanel &gt; App Store &gt; Installed &gt; PHP <?= esc(PHP_MAJOR_VERSION . '.' . PHP_MINOR_VERSION) ?> &gt; Settings &gt; Install extensions</strong>.</li>
<li>Cari <strong>fileinfo</strong>, klik Install, lalu tunggu sampai selesai.</li>
<li>Kembali ke halaman ini dan muat ulang untuk memeriksa PHP-FPM website.</li>
</ol>
<a href="https://www.aapanel.com/docs/faq/Service_Manage_Commands.html" target="_blank" rel="noopener noreferrer" style="color:#8bd5ff;text-decoration:underline">Buka dokumentasi resmi aaPanel tentang pemasangan ekstensi PHP</a>
<p style="margin:10px 0 5px;font-size:12px">Jalankan satu perintah berikut melalui Terminal aaPanel sebagai root. Helper utama akan mengatur Nginx, open_basedir, permission, sekaligus menangani ekstensi <code>fileinfo</code> untuk PHP website yang terdeteksi.</p>
<pre style="white-space:pre-wrap;overflow-wrap:anywhere;background:#0f172a;color:#e2e8f0;padding:10px;border-radius:8px;font-size:11px"><?= esc($phpHelperCommand) ?></pre>
<p style="margin:0;font-size:11px;line-height:1.5">Helper mencoba mengaktifkan modul yang tersedia atau mengompilasi ekstensi <code>fileinfo</code> saja menggunakan source PHP yang cocok dan build tools. Helper tidak membangun ulang atau mengganti seluruh PHP. Jika pemasangan otomatis tidak dapat dilakukan, gunakan petunjuk App Store di atas.</p>
</div>
<?php endif; ?>
<?php
$otherMissingExtensions = array_values(array_diff($missingPhpExtensions, ['fileinfo']));
?>
<?php if ($otherMissingExtensions !== []): ?>
<p style="margin:10px 0 0;color:#ffd9df;font-size:12px">Ekstensi lain yang masih kurang: <strong><?= esc(implode(', ', $otherMissingExtensions)) ?></strong>.</p>
<ol style="margin:8px 0 0;padding-left:19px;color:#e7d5dc;font-size:12px;line-height:1.8">
<li>Buka aaPanel &gt; App Store &gt; Installed &gt; PHP <?= esc(PHP_MAJOR_VERSION . '.' . PHP_MINOR_VERSION) ?>.</li>
<li>Pilih Settings &gt; Install extensions dan pasang ekstensi yang tercantum.</li>
<li>Reload/restart PHP-FPM, lalu muat ulang halaman Setup.</li>
</ol>
<?php endif; ?>
</div>
<?php endif; ?>

<?php if ($phpVersionCheck && empty($phpVersionCheck['ok'])): ?>
<div style="margin-top:14px;padding:14px;border:1px solid #8b4141;border-radius:10px;background:#321f29;color:#ffd9df;font-size:12px;line-height:1.6">
<strong>Versi PHP belum didukung.</strong> Pilih PHP 8.3 atau lebih baru pada pengaturan website di aaPanel, kemudian muat ulang halaman ini.
</div>
<?php endif; ?>

<?php if ($documentRootCheck && empty($documentRootCheck['ok'])): ?>
<div style="margin-top:14px;padding:14px;border:1px solid #8b6b36;border-radius:10px;background:#302817;color:#e8d8b5;font-size:12px;line-height:1.6">
<strong>Document Root belum tepat.</strong> Di aaPanel &gt; Website &gt; Settings &gt; Site Directory, arahkan Document Root ke:
<code style="display:block;margin-top:7px;overflow-wrap:anywhere;color:#fff2d2"><?= esc(FCPATH) ?></code>
Jangan arahkan Document Root ke root proyek.
</div>
<?php endif; ?>

<?php if ($writableCheck && empty($writableCheck['ok'])): ?>
<div style="margin-top:14px;padding:14px;border:1px solid #8b6b36;border-radius:10px;background:#302817;color:#e8d8b5;font-size:12px;line-height:1.6">
<strong>Permission direktori belum siap.</strong> Melalui aaPanel &gt; Files, pastikan PHP-FPM dapat menulis folder:
<code style="display:block;margin-top:7px;overflow-wrap:anywhere;color:#fff2d2"><?= esc(WRITEPATH) ?></code>
Gunakan pemilik/grup worker PHP website (umumnya <code>www</code>) dan permission direktori yang sesuai; jangan memberi permission 777 ke seluruh proyek.
</div>
<?php endif; ?>

<?php if ($vendorCheck && empty($vendorCheck['ok'])): ?>
<div style="margin-top:14px;padding:14px;border:1px solid #8b4141;border-radius:10px;background:#321f29;color:#ffd9df;font-size:12px;line-height:1.6">
<strong>Dependency aplikasi tidak lengkap.</strong> Upload dan ekstrak ulang paket rilis lengkap yang menyertakan folder <code>vendor</code>:
<code style="display:block;margin-top:7px;overflow-wrap:anywhere;color:#fff2d2"><?= esc(ROOTPATH . 'vendor/autoload.php') ?></code>
Tidak perlu menjalankan Composer melalui SSH.
</div>
<?php endif; ?>

<form method="post" action="<?= site_url('setup/repair') ?>" style="margin-top:14px">
<?= csrf_field() ?>
<button type="submit" style="width:100%;height:46px;border:1px solid #3477A8;border-radius:10px;background:#163b59;color:#e7f4ff;font-weight:700;cursor:pointer">Periksa & Jalankan Migrasi Database</button>
</form>
<p style="margin:12px 0 0;color:#7185A2;font-size:11px;line-height:1.5">Paket rilis sudah membawa dependency Composer di dalam folder vendor. Tidak perlu menjalankan Composer atau install.sh melalui SSH. Semua pemeriksaan dan konfigurasi aplikasi dilakukan dari halaman web; komponen PHP tingkat server dipasang melalui antarmuka aaPanel.</p>
</section>

<?php if (empty($canCreateAdmin)): ?>
<div class="alert">Akun superadmin belum dapat dibuat. Selesaikan pemeriksaan komponen dan jalankan migrasi database di atas, lalu muat ulang halaman ini.</div>
<?php endif; ?>

<?php if (empty($needsConfiguration) && ! empty($canCreateAdmin)): ?>
<form method="post" action="<?= site_url('setup') ?>" autocomplete="off">
<?= csrf_field() ?>
<div class="field">
<label for="username">Username superadmin <span class="required-star" aria-label="wajib diisi">*</span></label>
<input id="username" name="username" type="text" minlength="3" maxlength="80" pattern="[A-Za-z0-9._-]+" value="<?= esc($setupOld['username'] ?? '') ?>" autocomplete="username" required>
</div>
<div class="field">
<label for="whatsapp_phone">Nomor WhatsApp untuk OTP <span class="required-star" aria-label="wajib diisi">*</span></label>
<input id="whatsapp_phone" name="whatsapp_phone" type="tel" inputmode="tel" maxlength="24" placeholder="628xxxxxxxxxx" value="<?= esc($setupOld['whatsapp_phone'] ?? '') ?>" autocomplete="tel" required>
<small>Gunakan nomor WhatsApp aktif. Contoh: 628123456789. Nomor 08... juga akan dikonversi otomatis ke 62.</small>
</div>
<div class="field">
<label for="password">Password <span class="required-star" aria-label="wajib diisi">*</span></label>
<div class="password-wrap">
<input id="password" name="password" type="password" minlength="12" autocomplete="new-password" required>
<button class="password-toggle" type="button" data-password-toggle="password" aria-label="Tampilkan password" aria-pressed="false" title="Tampilkan password">
<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/></svg>
</button>
</div>
<small>Minimal 12 karakter.</small>
</div>
<div class="field">
<label for="password_confirmation">Konfirmasi password <span class="required-star" aria-label="wajib diisi">*</span></label>
<div class="password-wrap">
<input id="password_confirmation" name="password_confirmation" type="password" minlength="12" autocomplete="new-password" required>
<button class="password-toggle" type="button" data-password-toggle="password_confirmation" aria-label="Tampilkan konfirmasi password" aria-pressed="false" title="Tampilkan password">
<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/></svg>
</button>
</div>
</div>
<button type="submit" <?= empty($canCreateAdmin) ? 'disabled style="opacity:.45;cursor:not-allowed"' : '' ?>>Buat Akun Superadmin</button>
</form>
<?php elseif (empty($needsConfiguration)): ?>
<div class="alert">Selesaikan seluruh pemeriksaan instalasi dan migrasi database sebelum membuat akun superadmin.</div>
<?php endif; ?>
<style>
.setup-stepper{display:flex;gap:8px;margin:0 0 18px}
.setup-step{flex:1;padding:10px 8px;border:1px solid #30435F;border-radius:10px;text-align:center;color:#7185A2;font-size:12px;font-weight:700}
.setup-step.active{border-color:#259BD8;background:#102d45;color:#e7f4ff}
.setup-step.done{border-color:#287b61;color:#9af0c8}
.setup-step-panel[hidden]{display:none!important}
.setup-step-actions{display:flex;gap:10px;margin-top:18px}
.setup-step-actions button{flex:1;height:46px;margin:0;border:1px solid #30435F;border-radius:10px;background:#1b2940;color:#e7eef7;font-weight:700;cursor:pointer}
.setup-step-actions button.primary{border:0;background:linear-gradient(110deg,#18C3B1,#3984F4);color:#071321}
.password-wrap{position:relative}
.password-wrap input{padding-right:50px}
.password-toggle{position:absolute;top:50%;right:10px;transform:translateY(-50%);display:flex;align-items:center;justify-content:center;width:34px;height:34px;margin:0;padding:0;border:0;border-radius:8px;background:transparent;color:#91A9CB;cursor:pointer}
.password-toggle svg{width:19px;height:19px;fill:none;stroke:currentColor;stroke-width:1.8;stroke-linecap:round;stroke-linejoin:round}
.required-star{color:#FF647C;font-weight:800;margin-left:3px}
</style>
<script>
(function(){
 const form=document.querySelector('form[action*="setup/configure"]');
 if(form){
  form.noValidate=true;
  const nodes=[...form.children];
  const panels=[0,1,2].map(()=>document.createElement('div'));
  panels.forEach((panel,i)=>{panel.className='setup-step-panel';panel.hidden=i!==0;});
  let stage=0;
  nodes.forEach(node=>{
   if(node.matches('input[type="hidden"]')){form.insertBefore(node,form.firstChild);return;}
   const text=(node.textContent||'').trim().toLowerCase();
   if(node.tagName==='H3'&&text.includes('whatsapp'))stage=1;
   if(node.tagName==='BUTTON'&&node.type==='submit'){panels[2].appendChild(node);return;}
   const field=node.querySelector?.('input,select,textarea');
   const id=field?.id||'';
   if(id.startsWith('gowa_')||id==='admin_login_path')stage=1;
   panels[stage].appendChild(node);
  });
  const stepper=document.createElement('div');stepper.className='setup-stepper';
  ['1. Database','2. WhatsApp','3. Simpan'].forEach((label,i)=>{
   const item=document.createElement('div');item.className='setup-step';item.textContent=label;stepper.appendChild(item);
  });
  const actions=document.createElement('div');actions.className='setup-step-actions';
  const back=document.createElement('button');back.type='button';back.textContent='Kembali';
  const next=document.createElement('button');next.type='button';next.className='primary';next.textContent='Lanjut';
  actions.append(back,next);
  form.append(stepper,...panels,actions);
  const indicators=[...stepper.children];
  function show(index){
   stage=Math.max(0,Math.min(2,index));
   try{sessionStorage.setItem('customerPortalSetupStage',String(stage));}catch(e){}
   panels.forEach((panel,i)=>panel.hidden=i!==stage);
   indicators.forEach((item,i)=>{item.classList.toggle('active',i===stage);item.classList.toggle('done',i<stage);});
   back.hidden=stage===0;next.hidden=stage===2;
   actions.hidden=false;
   form.appendChild(actions);
  }
  function validate(panel){
   for(const input of panel.querySelectorAll('input,select,textarea')){
    if(!input.checkValidity()){input.reportValidity();input.focus();return false;}
   }
   return true;
  }
  back.addEventListener('click',()=>show(stage-1));
  next.addEventListener('click',()=>{if(validate(panels[stage]))show(stage+1);});
  form.addEventListener('submit',event=>{
   for(let i=0;i<2;i++){
    const invalid=[...panels[i].querySelectorAll('input,select,textarea')].find(input=>!input.checkValidity());
    if(invalid){event.preventDefault();show(i);invalid.reportValidity();invalid.focus();return;}
   }
  });
  let savedStage=0;
  try{savedStage=Number(sessionStorage.getItem('customerPortalSetupStage')||0);}catch(e){}
  show(Number.isFinite(savedStage)?savedStage:0);
 }
 // Tambahkan tanda wajib pada semua label field required yang belum memilikinya.
 document.querySelectorAll('input[required],select[required],textarea[required]').forEach(input=>{
  const label=input.id?document.querySelector('label[for="'+CSS.escape(input.id)+'"]'):null;
  if(label&&!label.querySelector('.required-star')){
   const star=document.createElement('span');star.className='required-star';star.textContent='*';label.appendChild(star);
  }
 });
 // Tombol intip password untuk semua field password pada halaman setup.
 document.querySelectorAll('input[type="password"]').forEach(input=>{
  if(input.closest('.password-wrap'))return;
  const wrap=document.createElement('div');wrap.className='password-wrap';
  input.parentNode.insertBefore(wrap,input);wrap.appendChild(input);
  const toggle=document.createElement('button');toggle.type='button';toggle.className='password-toggle';
  toggle.setAttribute('aria-label','Tampilkan password');toggle.innerHTML='<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/></svg>';
  toggle.addEventListener('click',()=>{const reveal=input.type==='password';input.type=reveal?'text':'password';toggle.setAttribute('aria-label',reveal?'Sembunyikan password':'Tampilkan password');});
  wrap.appendChild(toggle);
 });
})();
</script>
<script>
document.querySelectorAll('[data-password-toggle]').forEach((toggle) => {
    toggle.addEventListener('click', () => {
        const input = document.getElementById(toggle.dataset.passwordToggle);
        if (!input) return;

        const reveal = input.type === 'password';
        input.type = reveal ? 'text' : 'password';
        toggle.setAttribute('aria-pressed', reveal ? 'true' : 'false');
        const label = toggle.dataset.passwordToggle === 'password'
            ? 'password'
            : 'konfirmasi password';
        toggle.setAttribute('aria-label', (reveal ? 'Sembunyikan ' : 'Tampilkan ') + label);
        toggle.title = reveal ? 'Sembunyikan password' : 'Tampilkan password';
        toggle.innerHTML = reveal
            ? '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 3l18 18M10.6 10.6a2 2 0 002.8 2.8"/><path d="M9.9 5.2A10.8 10.8 0 0112 5c6.4 0 10 7 10 7a15.8 15.8 0 01-3.2 3.8M6.2 6.2C3.5 8 2 12 2 12s3.6 7 10 7a10.8 10.8 0 004-.8"/></svg>'
            : '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/></svg>';
    });
});
</script>
</section>
    <footer class="setup-footer">
        <span>&copy; <?= date('Y') ?> Pesona Data Media. All rights reserved.</span>
        <span>Customer Portal v<?= esc(defined('APP_VERSION') ? APP_VERSION : '—') ?></span>
    </footer>
</main>
</body>
</html>
