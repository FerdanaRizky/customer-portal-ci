<?php
$status = $status ?? 'invalid';

$messages = [
    'expired' => [
        'icon' => '⌛',
        'title' => 'Tautan Kedaluwarsa',
        'message' => 'Tautan login ini sudah melewati batas waktu 5 menit. Silakan minta tautan login baru melalui WhatsApp.',
    ],
    'used' => [
        'icon' => '✓',
        'title' => 'Tautan Sudah Digunakan',
        'message' => 'Tautan login ini sudah pernah digunakan dan tidak dapat digunakan kembali.',
    ],
    'invalid' => [
        'icon' => '!',
        'title' => 'Tautan Tidak Valid',
        'message' => 'Tautan login tidak ditemukan atau tidak valid. Silakan minta tautan login baru.',
    ],
    'error' => [
        'icon' => '!',
        'title' => 'Login Tidak Dapat Diproses',
        'message' => 'Terjadi kendala saat memproses tautan login. Silakan coba kembali dengan meminta tautan baru.',
    ],
];

$message = $messages[$status] ?? $messages['invalid'];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex,nofollow,noarchive">
    <title><?= esc($message['title']) ?> - Pesona WiFi</title>
    <style>
        *{box-sizing:border-box}
        body{
            margin:0;min-height:100vh;padding:24px;
            display:flex;align-items:center;justify-content:center;
            background:#0b172a;color:#fff;
            font-family:Arial,sans-serif;
        }
        .panel{
            width:100%;max-width:420px;padding:32px;
            border:1px solid #263d55;border-radius:20px;
            background:#142238;text-align:center;
            box-shadow:0 18px 50px rgba(0,0,0,.25);
        }
        .logo{
            width:58px;height:58px;margin:0 auto 18px;
            display:grid;place-items:center;border-radius:17px;
            background:rgba(19,197,180,.12);
            color:#13c5b4;font-size:30px;font-weight:bold;
        }
        h1{font-size:23px;margin:0 0 12px}
        p{font-size:14px;line-height:1.7;color:#b8c5d4;margin:0 0 24px}
        a{
            display:block;width:100%;padding:14px;border:0;
            border-radius:12px;background:#13c5b4;color:#062329;
            font-size:15px;font-weight:700;text-decoration:none;
        }
        a:hover{filter:brightness(1.08)}
    </style>
</head>
<body>
    <main class="panel" role="alert">
        <div class="logo"><?= esc($message['icon']) ?></div>
        <h1><?= esc($message['title']) ?></h1>
        <p><?= esc($message['message']) ?></p>
        <a href="<?= site_url('login?reauth=1') ?>">Minta OTP Baru</a>
    </main>
</body>
</html>
