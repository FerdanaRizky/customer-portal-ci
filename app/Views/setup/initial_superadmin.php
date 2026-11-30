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
body{min-height:100vh;margin:0;padding:28px 18px;display:flex;align-items:center;justify-content:center;background:#0A1120;color:#E7EEF7;font-family:system-ui,-apple-system,BlinkMacSystemFont,"Segoe UI",sans-serif}
.wrap{width:100%;max-width:480px}
.card{padding:34px;background:#121B2E;border:1px solid #223252;border-radius:20px;box-shadow:0 12px 35px rgba(0,0,0,.16)}
h1{margin:0 0 8px;font-size:25px}
.intro{margin:0 0 25px;color:#91A9CB;font-size:14px;line-height:1.6}
.field{margin:0 0 18px}
label{display:block;margin-bottom:8px;color:#91A9CB;font-size:13px;font-weight:700}
input{display:block;width:100%;height:50px;padding:0 14px;border:1px solid #30435F;border-radius:11px;outline:none;background:#0A1120;color:#F1F5F9;font-size:15px}
input:focus{border-color:#259BD8;box-shadow:0 0 0 3px rgba(37,155,216,.12)}
small{display:block;margin-top:7px;color:#7185A2;font-size:12px;line-height:1.5}
button{width:100%;height:52px;margin-top:8px;border:0;border-radius:11px;background:linear-gradient(110deg,#18C3B1,#3984F4);color:#071321;font-size:15px;font-weight:750;cursor:pointer}
.alert{margin:0 0 18px;padding:12px 14px;border:1px solid #8b4141;border-radius:10px;background:#3b2028;color:#ffd9df;font-size:13px;line-height:1.55}
@media(max-width:480px){.card{padding:26px 21px}}
</style>
</head>
<body>
<main class="wrap">
<section class="card">
<h1>Konfigurasi Awal</h1>
<p class="intro">Buat akun superadmin pertama untuk Customer Portal. Akun pertama otomatis memperoleh hak superadmin dan nomor WhatsApp ini digunakan untuk menerima OTP login.</p>

<?php if ($message = session()->getFlashdata('setup_error')): ?>
<div class="alert"><?= esc($message) ?></div>
<?php endif; ?>

<?php foreach ((array) session()->getFlashdata('setup_errors') as $error): ?>
<div class="alert"><?= esc($error) ?></div>
<?php endforeach; ?>

<form method="post" action="<?= site_url('setup') ?>" autocomplete="off">
<?= csrf_field() ?>
<div class="field">
<label for="username">Username superadmin</label>
<input id="username" name="username" type="text" minlength="3" maxlength="80" pattern="[A-Za-z0-9._-]+" value="<?= esc(old('username')) ?>" autocomplete="username" required>
</div>
<div class="field">
<label for="whatsapp_phone">Nomor WhatsApp untuk OTP</label>
<input id="whatsapp_phone" name="whatsapp_phone" type="tel" inputmode="tel" maxlength="24" placeholder="628xxxxxxxxxx" value="<?= esc(old('whatsapp_phone')) ?>" autocomplete="tel" required>
<small>Gunakan nomor WhatsApp aktif. Contoh: 628123456789. Nomor 08... juga akan dikonversi otomatis ke 62.</small>
</div>
<div class="field">
<label for="password">Password</label>
<input id="password" name="password" type="password" minlength="12" autocomplete="new-password" required>
<small>Minimal 12 karakter.</small>
</div>
<div class="field">
<label for="password_confirmation">Konfirmasi password</label>
<input id="password_confirmation" name="password_confirmation" type="password" minlength="12" autocomplete="new-password" required>
</div>
<button type="submit">Buat Akun Superadmin</button>
</form>
</section>
</main>
</body>
</html>
