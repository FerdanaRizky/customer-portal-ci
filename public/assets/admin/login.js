async function readJsonResponse(response, endpointLabel) {
    const raw = await response.text();
    try {
        return JSON.parse(raw);
    } catch (error) {
        const contentType = response.headers.get('content-type') || '';
        console.error(endpointLabel + ' returned a non-JSON response', {
            status: response.status,
            contentType,
            response: raw.slice(0, 500)
        });
        throw new Error(
            endpointLabel + ' tidak mengembalikan JSON (HTTP ' + response.status +
            '). Periksa konfigurasi server atau log aplikasi.'
        );
    }
}

async function getCsrfHash() {
    const response = await fetch('/api/config', {
        credentials: 'same-origin',
        headers: { 'Accept': 'application/json' }
    });
    const data = await readJsonResponse(response, 'Konfigurasi keamanan');

    if (!response.ok || !data.csrfHash) {
        throw new Error(data.message || 'Gagal mengambil token keamanan (HTTP ' + response.status + ').');
    }

    return data.csrfHash;
}

async function postJson(url, payload) {
    const csrfHash = await getCsrfHash();

    const response = await fetch(url, {
        method: 'POST',
        credentials: 'same-origin',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': csrfHash
        },
        body: JSON.stringify(payload)
    });

    const data = await readJsonResponse(response, 'Permintaan login');
    return { response, data };
}

const loginForm = document.getElementById('loginForm');
const otpSection = document.getElementById('otpSection');
const otpForm = document.getElementById('otpForm');
const loginMessage = document.getElementById('loginMsg');

const loginSubmit = document.getElementById('loginSubmit');
const otpSubmit = document.getElementById('otpSubmit');
const resendButton = document.getElementById('resendOtp');

let resendTimer = null;
let resendRemaining = 0;

function showMessage(message, isError = false) {
    loginMessage.style.setProperty(
        'color',
        isError ? '#ef4444' : '#91A9CB',
        'important'
    );
    loginMessage.textContent = message;
}

function stopResendTimer() {
    if (resendTimer) {
        clearInterval(resendTimer);
        resendTimer = null;
    }
}

function startResendTimer(seconds = 60) {
    stopResendTimer();

    resendRemaining = seconds;
    resendButton.disabled = true;
    resendButton.textContent = `Kirim ulang OTP (${resendRemaining})`;

    resendTimer = setInterval(() => {
        resendRemaining--;

        if (resendRemaining <= 0) {
            stopResendTimer();
            resendButton.disabled = false;
            resendButton.textContent = 'Kirim ulang OTP';
            return;
        }

        resendButton.textContent =
            `Kirim ulang OTP (${resendRemaining})`;
    }, 1000);
}

function showOtpStage(data) {
    loginForm.hidden = true;
    otpSection.hidden = false;

    document.getElementById('otpPhone').textContent =
        data.phoneLast4 ? ` Nomor berakhiran ${data.phoneLast4}.` : '';

    document.getElementById('adminOtp').value = '';
    document.getElementById('adminOtp').focus();

    showMessage(data.message || 'OTP telah dikirim ke WhatsApp.');
    startResendTimer(60);
}

function redirectToDashboard() {
    const requested =
        new URLSearchParams(location.search).get('next') ||
        '/admin/dashboard';

    const next =
        requested.startsWith('/admin/') &&
        !requested.startsWith('/admin/login')
            ? requested
            : '/admin/dashboard';

    location.replace(next);
}

loginForm.addEventListener('submit', async event => {
    event.preventDefault();

    loginSubmit.disabled = true;
    showMessage('Memeriksa akun...');

    try {
        const { response, data } = await postJson(
            '/api/admin/auth/login',
            {
                username: document.getElementById('username').value,
                password: document.getElementById('password').value
            }
        );

        if (!response.ok || data.success === false) {
            showMessage(data.message || 'Login gagal.', true);
            return;
        }

        if (data.otpRequired) {
            showOtpStage(data);
            return;
        }

        showMessage('Respons login tidak valid.', true);
    } catch (error) {
        showMessage(error.message || 'Terjadi kesalahan saat login.', true);
    } finally {
        loginSubmit.disabled = false;
    }
});

otpForm.addEventListener('submit', async event => {
    event.preventDefault();

    otpSubmit.disabled = true;
    showMessage('Memverifikasi kode OTP...');

    try {
        const { response, data } = await postJson(
            '/api/admin/auth/verify-otp',
            {
                otp: document.getElementById('adminOtp').value.trim()
            }
        );

        if (!response.ok || data.success === false) {
            showMessage(data.message || 'Verifikasi OTP gagal.', true);

            if (data.attemptsRemaining === 0) {
                stopResendTimer();
                otpSection.hidden = true;
                loginForm.hidden = false;
                document.getElementById('password').value = '';
            }

            return;
        }

        stopResendTimer();
        showMessage('Verifikasi berhasil. Membuka dashboard...');
        redirectToDashboard();
    } catch (error) {
        showMessage(error.message || 'Gagal memverifikasi OTP.', true);
    } finally {
        otpSubmit.disabled = false;
    }
});

resendButton.addEventListener('click', async () => {
    resendButton.disabled = true;
    showMessage('Mengirim ulang OTP...');

    try {
        const { response, data } = await postJson(
            '/api/admin/auth/resend-otp',
            {}
        );

        if (!response.ok || data.success === false) {
            showMessage(data.message || 'Gagal mengirim ulang OTP.', true);

            if (data.retryAfter) {
                startResendTimer(data.retryAfter);
            } else if (response.status !== 429) {
                resendButton.disabled = false;
                resendButton.textContent = 'Kirim ulang OTP';
            }

            return;
        }

        document.getElementById('adminOtp').value = '';
        showMessage(data.message || 'OTP baru berhasil dikirim.');
        startResendTimer(60);
    } catch (error) {
        showMessage(error.message || 'Gagal mengirim ulang OTP.', true);
        resendButton.disabled = false;
        resendButton.textContent = 'Kirim ulang OTP';
    }
});

document.getElementById('backToLogin').addEventListener('click', () => {
    stopResendTimer();
    otpSection.hidden = true;
    loginForm.hidden = false;
    document.getElementById('password').value = '';
    document.getElementById('adminOtp').value = '';
    showMessage('Silakan login kembali.');
});

(async () => {
    try {
        const response = await fetch('/api/admin/status', {
            credentials: 'same-origin'
        });

        if (response.ok) {
            redirectToDashboard();
        }
    } catch (error) {
        // Status belum tersedia; pengguna tetap dapat login.
    }
})();
