<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex,nofollow,noarchive">
    <title>Konfirmasi Login - Pesona WiFi</title>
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
            color:#13c5b4;font-size:30px;
        }
        h1{font-size:23px;margin:0 0 12px}
        p{font-size:14px;line-height:1.7;color:#b8c5d4;margin:0 0 24px}
        button{
            width:100%;padding:14px;border:0;border-radius:12px;
            background:#13c5b4;color:#062329;
            font-size:15px;font-weight:700;cursor:pointer;
        }
        button:hover{filter:brightness(1.08)}
        .note{font-size:12px;color:#91a2b7;margin-top:18px}
    </style>
</head>
<body>
    <main class="panel">
        <div class="logo">✓</div>
        <h1>Konfirmasi Login</h1>
        <p>
            Tautan login Pesona WiFi berhasil dibuka.
            Tekan tombol di bawah untuk masuk ke Portal Pelanggan.
            Tautan hanya dapat digunakan satu kali dan berlaku selama 5 menit.
        </p>
        <form method="post" action="<?= site_url('auth') ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="token" value="<?= esc($token, 'attr') ?>">
            <button type="submit">Login Sekarang</button>
        </form>
        <div class="note">Jika Anda tidak meminta login ini, abaikan halaman ini.</div>
    </main>
</body>
</html>
