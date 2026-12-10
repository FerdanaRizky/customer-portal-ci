<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="robots" content="noindex,nofollow">
<meta name="theme-color" content="#0A1120">
<title>Instalasi Customer Portal</title>
<style>
*{box-sizing:border-box}body{min-height:100vh;margin:0;padding:28px 18px;background:#0A1120;color:#E7EEF7;font-family:system-ui,-apple-system,BlinkMacSystemFont,"Segoe UI",sans-serif}.wrap{width:100%;max-width:920px;margin:0 auto}.card{padding:clamp(22px,4vw,36px);background:#121B2E;border:1px solid #223252;border-radius:20px;box-shadow:0 12px 35px rgba(0,0,0,.16)}h1{margin:0 0 8px;font-size:clamp(23px,4vw,30px)}h2{margin:0 0 14px;font-size:18px}.intro{margin:0 0 25px;color:#91A9CB;font-size:14px;line-height:1.65}.steps{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:9px;margin:0 0 24px}.step{padding:12px;border:1px solid #30435F;border-radius:11px;background:#0A1120;color:#91A9CB;font-size:12px}.step strong{display:block;margin-bottom:5px;color:#E7EEF7}.step.active{border-color:#259BD8;background:#102941}.step.done{border-color:#287b61}.panel{margin:18px 0;padding:20px;border:1px solid #30435F;border-radius:14px;background:#0A1120}.grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:14px}.field{margin:0 0 15px}label{display:block;margin-bottom:7px;color:#91A9CB;font-size:13px;font-weight:700}.req{color:#FF647C;margin-left:3px}input{display:block;width:100%;height:46px;padding:0 12px;border:1px solid #30435F;border-radius:10px;outline:none;background:#0A1120;color:#F1F5F9;font-size:14px}input:focus{border-color:#259BD8;box-shadow:0 0 0 3px rgba(37,155,216,.12)}input:disabled{opacity:.65}.hint{display:block;margin-top:6px;color:#7185A2;font-size:11px;line-height:1.5}.btn{display:inline-flex;align-items:center;justify-content:center;min-height:45px;padding:0 18px;border:0;border-radius:10px;background:linear-gradient(110deg,#18C3B1,#3984F4);color:#071321;font-size:14px;font-weight:750;text-decoration:none;cursor:pointer}.btn.secondary{border:1px solid #3477A8;background:#163b59;color:#e7f4ff}.btn:disabled{opacity:.4;cursor:not-allowed}.actions{display:flex;gap:10px;flex-wrap:wrap;margin-top:16px}.alert{margin:0 0 16px;padding:13px 15px;border:1px solid #8b4141;border-radius:10px;background:#3b2028;color:#ffd9df;font-size:13px;line-height:1.55}.alert.success{border-color:#287b61;background:#15392f;color:#c9ffeb}.alert.info{border-color:#3477A8;background:#102941;color:#d6efff}.checks{display:grid;gap:8px}.check{display:flex;align-items:flex-start;justify-content:space-between;gap:16px;padding:12px 13px;border:1px solid #223252;border-radius:10px;background:#101a2c}.check strong{font-size:13px}.check small{display:block;margin-top:4px;color:#91A9CB;font-size:11px;line-height:1.45}.status{flex:none;font-size:11px;font-weight:800}.status.ok{color:#4ade80}.status.bad{color:#fbbf24}.progress{height:8px;margin:12px 0 7px;border-radius:99px;background:#25344c;overflow:hidden}.progress>span{display:block;height:100%;background:#18C3B1}.muted{color:#91A9CB;font-size:12px;line-height:1.6}.password{position:relative}.password input{padding-right:48px}.toggle{position:absolute;right:8px;top:50%;transform:translateY(-50%);width:34px;height:34px;border:0;border-radius:8px;background:transparent;color:#91A9CB;cursor:pointer}.toggle svg{width:18px;height:18px;fill:none;stroke:currentColor;stroke-width:1.8}.footer{margin-top:18px;text-align:center;color:#7185A2;font-size:11px}@media(max-width:680px){.steps{grid-template-columns:repeat(2,minmax(0,1fr))}.grid{grid-template-columns:1fr}.card{padding:22px 16px}.panel{padding:16px}.actions .btn{width:100%}}
</style>
</head>
<body>
<main class="wrap">
<section class="card">
<h1>Instalasi Customer Portal</h1>
<p class="intro">Wizard instalasi awal untuk memeriksa server, mengatur aplikasi dan database, menjalankan migrasi, serta membuat akun superadmin pertama. Tidak memerlukan login untuk konfigurasi. Informasi rahasia tidak ditampilkan pada ringkasan status.</p>
<?php if ($message = session()->getFlashdata('setup_error')): ?><div class="alert"><?= esc($message) ?></div><?php endif ?>
<?php foreach ((array) session()->getFlashdata('setup_errors') as $error): ?><div class="alert"><?= esc($error) ?></div><?php endforeach ?>
<?php if ($message = session()->getFlashdata('success')): ?><div class="alert success"><?= esc($message) ?></div><?php endif ?>
<?php
$checks = $setupChecks ?? [];
$okCount = count(array_filter($checks, static fn($item) => !empty($item['ok'])));
$totalChecks = count($checks);
$configReady = empty($needsConfiguration);
$step = !$configReady ? 1 : (empty($canCreateAdmin) ? 2 : 4);
?>
<div class="steps">
<div class="step <?= $step === 1 ? 'active' : ($step > 1 ? 'done' : '') ?>"><strong>01 · Konfigurasi</strong>Domain, database, gateway</div>
<div class="step <?= $step === 2 ? 'active' : ($step > 2 ? 'done' : '') ?>"><strong>02 · Pemeriksaan</strong>PHP, koneksi, dependensi</div>
<div class="step <?= $step === 3 ? 'active' : ($step > 3 ? 'done' : '') ?>"><strong>03 · Database</strong>Migrasi dan tabel aplikasi</div>
<div class="step <?= $step === 4 ? 'active' : '' ?>"><strong>04 · Selesai</strong>Akun superadmin</div>
</div>

<?php if (!empty($needsConfiguration)): ?>
<section class="panel">
<h2>Langkah 1 — Konfigurasi aplikasi</h2>
<p class="muted">Masukkan data database yang sudah dibuat melalui aaPanel dan endpoint GOWA. Sistem menguji koneksi sebelum menyimpan konfigurasi ke file .env. File konfigurasi sebelumnya akan dicadangkan.</p>
<form method="post" action="<?= site_url('setup/configure') ?>" autocomplete="off">
<?= csrf_field() ?>
<h3 style="font-size:14px;margin:18px 0 12px">Informasi aplikasi</h3>
<div class="field"><label for="base_url">URL aplikasi<span class="req">*</span></label><input id="base_url" name="base_url" type="url" placeholder="https://portal.domainanda.com" value="<?= esc(old('base_url', rtrim((string) env('app.baseURL', ''), '/'))) ?>" required></div>
<h3 style="font-size:14px;margin:18px 0 12px">Database MySQL</h3>
<div class="grid">
<div class="field"><label for="db_host">Host<span class="req">*</span></label><input id="db_host" name="db_host" value="<?= esc(old('db_host', 'localhost')) ?>" required></div>
<div class="field"><label for="db_port">Port<span class="req">*</span></label><input id="db_port" name="db_port" type="number" min="1" max="65535" value="<?= esc(old('db_port', '3306')) ?>" required></div>
<div class="field"><label for="db_name">Nama database<span class="req">*</span></label><input id="db_name" name="db_name" value="<?= esc(old('db_name')) ?>" required></div>
<div class="field"><label for="db_user">Username database<span class="req">*</span></label><input id="db_user" name="db_user" value="<?= esc(old('db_user')) ?>" required></div>
</div>
<div class="field"><label for="db_pass">Password database<span class="req">*</span></label><div class="password"><input id="db_pass" name="db_pass" type="password" autocomplete="new-password" required><button class="toggle" type="button" data-toggle="db_pass" aria-label="Tampilkan password"><svg viewBox="0 0 24 24"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/></svg></button></div></div>
<h3 style="font-size:14px;margin:18px 0 12px">WhatsApp Gateway (GOWA)</h3>
<div class="field"><label for="gowa_url">URL GOWA<span class="req">*</span></label><input id="gowa_url" name="gowa_url" type="url" placeholder="https://wa.domainanda.com" value="<?= esc(old('gowa_url')) ?>" required></div>
<div class="grid">
<div class="field"><label for="gowa_user">Username Basic Auth<span class="req">*</span></label><input id="gowa_user" name="gowa_user" value="<?= esc(old('gowa_user')) ?>" required></div>
<div class="field"><label for="gowa_pass">Password Basic Auth<span class="req">*</span></label><div class="password"><input id="gowa_pass" name="gowa_pass" type="password" autocomplete="new-password" required><button class="toggle" type="button" data-toggle="gowa_pass" aria-label="Tampilkan password"><svg viewBox="0 0 24 24"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/></svg></button></div></div>
</div>
<div class="field"><label for="gowa_device">Device ID<span class="req">*</span></label><input id="gowa_device" name="gowa_device" value="<?= esc(old('gowa_device')) ?>" required></div>
<div class="field"><label for="admin_login_path">Path login admin (opsional)</label><input id="admin_login_path" name="admin_login_path" value="<?= esc(old('admin_login_path')) ?>" placeholder="Kosongkan untuk dibuat otomatis"><small class="hint">Jika kosong, sistem membuat path acak. Simpan URL login admin setelah instalasi.</small></div>
<div class="actions"><button class="btn" type="submit">Uji Koneksi & Simpan Konfigurasi</button></div>
</form>
</section>
<?php endif ?>

<section class="panel">
<h2>Langkah 2 — Pemeriksaan sistem</h2>
<p class="muted">Pemeriksaan dilakukan langsung oleh PHP aplikasi. Komponen tingkat server yang tidak dapat dipasang dari browser akan ditandai agar diperbaiki melalui aaPanel.</p>
<div class="progress"><span style="width:<?= $totalChecks ? (int) round($okCount / $totalChecks * 100) : 0 ?>%"></span></div>
<p class="muted"><?= $okCount ?> dari <?= $totalChecks ?> pemeriksaan berhasil.</p>
<div class="checks">
<?php foreach ($checks as $check): ?>
<div class="check"><div><strong><?= esc($check['label']) ?></strong><small><?= esc($check['detail']) ?></small></div><span class="status <?= !empty($check['ok']) ? 'ok' : 'bad' ?>"><?= !empty($check['ok']) ? 'OK' : 'PERLU TINDAKAN' ?></span></div>
<?php endforeach ?>
</div>
</section>

<?php if ($configReady): ?>
<section class="panel">
<h2>Langkah 3 — Persiapan database</h2>
<p class="muted">Jalankan migrasi resmi CodeIgniter untuk membuat atau memperbarui struktur tabel aplikasi. Migrasi tidak melakukan reset database maupun menghapus data lama.</p>
<form method="post" action="<?= site_url('setup/repair') ?>">
<?= csrf_field() ?>
<button class="btn secondary" type="submit">Periksa & Jalankan Migrasi Database</button>
</form>
</section>
<?php endif ?>

<?php if ($configReady && !empty($canCreateAdmin)): ?>
<section class="panel">
<h2>Langkah 4 — Buat akun superadmin</h2>
<p class="muted">Akun pertama otomatis memiliki peran superadmin. Nomor WhatsApp digunakan untuk verifikasi OTP saat login ke panel admin.</p>
<form method="post" action="<?= site_url('setup') ?>" autocomplete="off">
<?= csrf_field() ?>
<div class="grid">
<div class="field"><label for="username">Username superadmin<span class="req">*</span></label><input id="username" name="username" minlength="3" maxlength="80" pattern="[A-Za-z0-9._-]+" value="<?= esc(old('username')) ?>" autocomplete="username" required></div>
<div class="field"><label for="whatsapp_phone">Nomor WhatsApp OTP<span class="req">*</span></label><input id="whatsapp_phone" name="whatsapp_phone" type="tel" inputmode="tel" maxlength="24" placeholder="628xxxxxxxxxx" value="<?= esc(old('whatsapp_phone')) ?>" autocomplete="tel" required></div>
<div class="field"><label for="password">Password<span class="req">*</span></label><div class="password"><input id="password" name="password" type="password" minlength="12" autocomplete="new-password" required><button class="toggle" type="button" data-toggle="password" aria-label="Tampilkan password"><svg viewBox="0 0 24 24"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/></svg></button></div><small class="hint">Minimal 12 karakter.</small></div>
<div class="field"><label for="password_confirmation">Konfirmasi password<span class="req">*</span></label><div class="password"><input id="password_confirmation" name="password_confirmation" type="password" minlength="12" autocomplete="new-password" required><button class="toggle" type="button" data-toggle="password_confirmation" aria-label="Tampilkan password"><svg viewBox="0 0 24 24"><path d="M2 12s3.6-7 10-7 10 7 10 7S2 19 2 12Z"/><circle cx="12" cy="12" r="3"/></svg></button></div></div>
</div>
<div class="actions"><button class="btn" type="submit">Buat Akun Superadmin</button></div>
</form>
<?php elseif ($configReady): ?>
<div class="alert info">Selesaikan pemeriksaan sistem dan migrasi database terlebih dahulu. Setelah seluruh komponen siap, formulir pembuatan akun superadmin akan ditampilkan.</div>
<?php endif ?>
<div class="footer">Customer Portal · Versi <?= esc(defined('APP_VERSION') ? APP_VERSION : '2.2.11') ?> · Setup awal tanpa login</div>
</section>
</main>
<script>
document.querySelectorAll('[data-toggle]').forEach((button) => button.addEventListener('click', () => {
 const field = document.getElementById(button.dataset.toggle); if (!field) return;
 const reveal = field.type === 'password'; field.type = reveal ? 'text' : 'password';
 button.setAttribute('aria-label', (reveal ? 'Sembunyikan' : 'Tampilkan') + ' password');
}));
</script>
</body>
</html>
