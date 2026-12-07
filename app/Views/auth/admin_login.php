<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="theme-color" content="#0A1120">
<title>Admin Panel - Pesona WiFi</title>

<link rel="stylesheet" href="<?= base_url('assets/admin/admin.css') ?>">

<style>
.login-page {
    min-height: 100vh;
    margin: 0;
    padding: 28px 20px;
    display: flex;
    align-items: center;
    justify-content: center;
    background: #0A1120;
    color: #E7EEF7;
    font-family: system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
}

.login-container {
    width: 100%;
    max-width: 452px;
    margin: auto;
}

.login-brand {
    display: flex;
    justify-content: center;
    align-items: center;
    margin: 0 auto 28px;
    min-height: 110px;
}

.login-brand img {
    display: block;
    width: auto;
    max-width: 100%;
    max-height: 135px;
    object-fit: contain;
}

.login-card {
    width: 100%;
    padding: 38px 36px 40px;
    background: #121B2E;
    border: 1px solid #223252;
    border-radius: 22px;
    box-shadow: 0 12px 35px rgba(0,0,0,.12);
}

.login-title {
    margin: 0 0 24px;
    color: #F1F5F9;
    font-size: 24px;
    font-weight: 700;
    line-height: 1.3;
}

.login-field {
    margin-bottom: 21px;
}

.login-field label {
    display: block;
    margin-bottom: 9px;
    color: #91A9CB;
    font-size: 13px;
    font-weight: 700;
    letter-spacing: .5px;
    text-transform: uppercase;
}

.login-field input {
    display: block;
    width: 100%;
    height: 54px;
    margin: 0;
    padding: 0 16px;
    border: 1px solid #30435F;
    border-radius: 12px;
    outline: none;
    background: #0A1120;
    color: #F1F5F9;
    font-size: 16px;
    box-sizing: border-box;
    transition: border-color .2s, box-shadow .2s;
}

.login-field input::placeholder {
    color: #7185A2;
}

.login-password-wrap {
    position: relative;
}

.login-password-wrap input {
    padding-right: 58px;
}

.login-password-toggle {
    position: absolute;
    top: 50%;
    right: 12px;
    transform: translateY(-50%);
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 38px;
    height: 38px;
    padding: 0;
    border: 0;
    border-radius: 9px;
    background: transparent;
    color: #91A9CB;
    cursor: pointer;
}

.login-password-toggle:hover {
    background: rgba(145,169,203,.10);
    color: #E7EEF7;
}

.login-password-toggle:focus-visible {
    outline: 2px solid #259BD8;
    outline-offset: 2px;
}

.login-password-toggle svg {
    width: 21px;
    height: 21px;
    display: block;
}

.login-field input:focus {
    border-color: #259BD8;
    box-shadow: 0 0 0 3px rgba(37,155,216,.12);
}

.login-submit {
    display: block;
    width: 100%;
    height: 53px;
    margin-top: 23px;
    padding: 0 18px;
    border: 0;
    border-radius: 12px;
    background: linear-gradient(110deg, #18C3B1 0%, #3984F4 100%);
    color: #071321;
    font-size: 16px;
    font-weight: 750;
    cursor: pointer;
    transition: opacity .2s, transform .2s;
}

.login-submit:hover {
    opacity: .94;
}

.login-submit:active {
    transform: scale(.99);
}

.login-submit:disabled {
    opacity: .6;
    cursor: not-allowed;
}

.login-message {
    min-height: 20px;
    margin: 13px 0 0;
    color: #91A9CB;
    font-size: 13px;
    text-align: center;
}

@media(max-width:520px) {
    .login-page {
        padding: 24px 18px;
    }

    .login-brand {
        min-height: 85px;
        margin-bottom: 22px;
    }

    .login-brand img {
        max-height: 105px;
    }

    .login-card {
        padding: 30px 24px 32px;
        border-radius: 19px;
    }

    .login-title {
        font-size: 22px;
        margin-bottom: 23px;
    }

    .login-field input {
        height: 53px;
        font-size: 15px;
    }
}

@media(max-width:360px) {
    .login-card {
        padding: 26px 19px 28px;
    }
}
</style>
</head>

<body class="login-page">

<main class="login-container">

    <?php if (!empty($logoUrl)): ?>
    <div class="login-brand">
        <img src="<?= esc($logoUrl) ?>" alt="Logo Pesona WiFi">
    </div>
    <?php endif; ?>

    <section class="login-card" id="login">
        <h1 class="login-title">Admin Panel</h1>

        <?php if ($success = session()->getFlashdata('success')): ?>
        <p style="margin:0 0 18px;padding:12px 14px;border:1px solid #267b68;border-radius:10px;background:#12352f;color:#b9f5df;font-size:13px;line-height:1.5">
            <?= esc($success) ?>
        </p>
        <?php endif; ?>

        <form id="loginForm" autocomplete="off">
            <div class="login-field">
                <label for="username">Username</label>
                <input
                    id="username"
                    type="text"
                    placeholder="Masukkan username admin"
                    required
                    autocomplete="off" autocapitalize="off" spellcheck="false" data-lpignore="true" data-1p-ignore="true"
                >
            </div>

            <div class="login-field">
                <label for="password">Password Admin</label>
                <div class="login-password-wrap">
                    <input
                        id="password"
                        type="password"
                        placeholder="Masukkan password admin"
                        required
                        autocomplete="off" autocapitalize="off" spellcheck="false" data-lpignore="true" data-1p-ignore="true"
                    >
                    <button
                        type="button"
                        class="login-password-toggle"
                        id="toggleAdminPassword"
                        aria-label="Tampilkan password"
                        aria-pressed="false"
                        title="Tampilkan password"
                    >
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z"/>
                            <circle cx="12" cy="12" r="3"/>
                        </svg>
                    </button>
                </div>
            </div>

            <button type="submit" id="loginSubmit" class="login-submit">
                Masuk
            </button>
        </form>

        <section id="otpSection" hidden>
            <h2 class="login-title">Verifikasi WhatsApp</h2>
            <p style="color:#91A9CB;font-size:14px;line-height:1.6;margin-bottom:22px;text-align:center">
                Masukkan kode OTP 6 digit yang dikirim ke WhatsApp admin.
                <span id="otpPhone"></span>
            </p>

            <form id="otpForm">
                <div class="login-field">
                    <label for="adminOtp">Kode OTP</label>
                    <input
                        id="adminOtp"
                        type="text"
                        inputmode="numeric"
                        pattern="[0-9]{6}"
                        maxlength="6"
                        placeholder="Masukkan 6 digit OTP"
                        autocomplete="one-time-code"
                        required
                    >
                </div>

                <button type="submit" id="otpSubmit" class="login-submit">
                    Verifikasi OTP
                </button>
            </form>

            <button
                type="button"
                id="resendOtp"
                class="login-submit"
                style="margin-top:12px;background:#223252;color:#E7EEF7"
                disabled
            >Kirim ulang OTP (60)</button>

            <button
                type="button"
                id="backToLogin"
                style="display:block;width:100%;margin-top:16px;padding:8px;border:0;background:transparent;color:#91A9CB;cursor:pointer"
            >Kembali ke login</button>
        </section>

        <p class="login-message" id="loginMsg" aria-live="polite"></p>
    </section>

</main>

<script src="<?= base_url('assets/admin/login.js?v=20261208-password-toggle-v1') ?>"></script>
</body>
</html>
