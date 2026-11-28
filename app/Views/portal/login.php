<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="theme-color" content="#0a1120">
<title>Login Pelanggan - Pesona WiFi</title>
<style>
:root{
    --bg:#0a1120;
    --surface:#121d32;
    --border:#223252;
    --teal:#16c4b0;
    --blue:#3985f4;
    --text:#e7eef7;
    --muted:#8a99b5;
}
*{box-sizing:border-box}
body{
    position:relative;
    isolation:isolate;
    margin:0;
    min-height:100vh;
    min-height:100svh;
    padding:42px 20px;
    display:flex;
    flex-direction:column;
    align-items:center;
    justify-content:center;
    gap:38px;
    overflow-x:hidden;
    background:
        radial-gradient(ellipse at 10% 0%,rgba(13,112,91,.23),transparent 32%),
        radial-gradient(ellipse at 100% 5%,rgba(26,91,160,.24),transparent 34%),
        var(--bg);
    color:var(--text);
    font:15px system-ui,-apple-system,"Segoe UI",sans-serif;
}
body::before,body::after{
    content:"";
    position:fixed;
    z-index:-1;
    pointer-events:none;
    width:125%;
    height:220px;
    left:-12%;
    border:1px solid rgba(30,139,193,.28);
    border-radius:50%;
}
body::before{
    top:9%;
    transform:rotate(-3deg);
    box-shadow:0 0 35px rgba(15,116,166,.04);
}
body::after{
    bottom:10%;
    transform:rotate(-5deg);
    border-color:rgba(22,164,190,.38);
}
.brand{
    width:min(290px,75vw);
    min-height:105px;
    display:flex;
    align-items:center;
    justify-content:center;
    text-align:center;
}
.brand img{
    display:block;
    width:100%;
    max-width:290px;
    max-height:125px;
    object-fit:contain;
}
.brand img[hidden]{display:none}
.brand-fallback{
    font-size:35px;
    font-weight:900;
    letter-spacing:-1px;
    color:#fff;
    text-shadow:0 2px 18px rgba(22,196,176,.25);
}
.brand-fallback[hidden]{display:none}
.card{
    width:min(100%,420px);
    padding:40px 34px;
    background:rgba(18,29,50,.96);
    border:1px solid rgba(43,62,94,.55);
    border-radius:21px;
    box-shadow:0 18px 55px rgba(0,0,0,.22);
}
h2{
    margin:0 0 5px;
    font-size:23px;
    font-weight:750;
    letter-spacing:-.4px;
}
.description{
    margin:0 0 28px;
    color:var(--muted);
    line-height:1.6;
}
label{
    display:block;
    margin:18px 0 9px;
    color:var(--muted);
    font-size:12px;
    font-weight:750;
    letter-spacing:.7px;
    text-transform:uppercase;
}
[hidden]{
    display:none!important;
}
input{
    display:block;
    width:100%;
    min-height:50px;
    padding:14px;
    border:1px solid var(--border);
    border-radius:10px;
    outline:none;
    background:var(--bg);
    color:var(--text);
    font-size:16px;
    transition:box-shadow .2s,border-color .2s;
}
input:focus{
    border-color:var(--teal);
    box-shadow:0 0 0 3px rgba(22,196,176,.16);
}
button{
    display:block;
    width:100%;
    min-height:49px;
    margin-top:20px;
    padding:13px 16px;
    border:0;
    border-radius:11px;
    background:linear-gradient(110deg,var(--teal),var(--blue));
    color:#061522;
    font-size:15px;
    font-weight:800;
    cursor:pointer;
    transition:filter .2s,transform .2s;
}
button:hover{filter:brightness(1.08)}
button:active{transform:scale(.99)}
button:disabled{opacity:.65;cursor:not-allowed}
.otp-hint{
    margin:9px 0 0;
    color:var(--muted);
    font-size:12px;
    line-height:1.6;
}
.msg{
    min-height:22px;
    margin-top:12px;
    color:#f87171;
    font-size:13px;
    line-height:1.5;
}
#otpTimer{color:var(--muted)}
#resendOtp{
    margin-top:12px;
    border:1px solid var(--border);
    background:#172640;
    color:var(--text);
}
.help{
    margin:24px 0 0;
    color:#607da8;
    font-size:13px;
    text-align:center;
}
@media(max-width:480px){
    body{gap:25px;padding:30px 18px}
    .brand{min-height:85px;width:min(250px,75vw)}
    .brand img{max-height:100px}
    .card{padding:30px 23px;border-radius:18px}
    h2{font-size:21px}
    body::before{top:13%}
    body::after{bottom:12%}
}
</style>
</head>
<body>
    <div class="brand">
        <img id="brandLogo" src="" alt="Logo aplikasi" hidden>
        <span class="brand-fallback" id="brandFallback">Pesona WiFi</span>
    </div>

    <main class="card">
        <h2>Login Pelanggan</h2>
        <p class="description">Masukkan nomor WhatsApp Anda.</p>

        <form id="f">
            <section id="phoneStep">
                <label for="phone">Nomor WhatsApp</label>
                <input id="phone" type="tel" placeholder="08xxxxxxxxxx"
                    autocomplete="tel" required>
            </section>

            <section id="otpStep" hidden>
                <label for="otp">Kode OTP</label>
                <input id="otp" inputmode="numeric" maxlength="6"
                    autocomplete="one-time-code">
                <p class="otp-hint">
                    Jika kode OTP salah 3 kali, kode tidak dapat digunakan lagi.
                    Silakan minta OTP baru.
                </p>
            </section>

            <button id="submit">Minta OTP</button>
            <div id="otpTimer" class="msg" hidden></div>
            <button type="button" id="resendOtp" hidden>
                Kirim Ulang Kode OTP
            </button>
            <div class="msg" id="msg"></div>
        </form>

        <p class="help">Butuh bantuan? Hubungi admin kami.</p>
    </main>
<script>
const $=x=>document.getElementById(x);
let csrfHash=null;
async function readApiResponse(response){
    const body=await response.text();
    let data;
    try {
        data=JSON.parse(body);
    } catch (_) {
        console.error('API returned non-JSON response', response.status, body.slice(0,500));
        if(response.status===404) throw Error('Nomor WhatsApp atau data yang Anda masukkan tidak ditemukan. Harap periksa kembali nomor WhatsApp yang terdaftar.');
        if(response.status===403) throw Error('Permintaan ditolak oleh sistem keamanan. Muat ulang halaman, lalu coba lagi. Jika masih terjadi, hubungi administrator.');
        if(response.status>=500) throw Error('Terjadi gangguan pada sistem/server (HTTP '+response.status+'). Silakan coba beberapa saat lagi atau hubungi administrator.');
        if(response.status===400 || response.status===422) throw Error('Nomor WhatsApp atau data yang Anda masukkan tidak valid. Periksa kembali data Anda.');
        throw Error('Terjadi kesalahan saat memproses permintaan (HTTP '+response.status+'). Silakan coba lagi.');
    }
    if(!response.ok && (!data || typeof data!=='object')) {
        throw Error('Permintaan gagal (HTTP '+response.status+').');
    }
    return data;
}
async function getCsrfHash(){
    if(!csrfHash){
        const response=await fetch('/api/config',{headers:{'Accept':'application/json'}});
        const data=await readApiResponse(response);
        if(!response.ok || !data.csrfHash) throw Error('Gagal mengambil token keamanan. Muat ulang halaman.');
        csrfHash=data.csrfHash;
    }
    return csrfHash;
}
let stage=0, otpExpiryTimer=null, otpSeconds=0;
function startOtpCountdown(seconds){
    if(otpExpiryTimer) clearInterval(otpExpiryTimer);
    otpSeconds=seconds;
    $('otpTimer').hidden=false;
    $('resendOtp').hidden=true;
    const tick=()=>{
        if(otpSeconds<=0){
            clearInterval(otpExpiryTimer);
            otpExpiryTimer=null;
            $('otpTimer').textContent='Waktu OTP sudah habis. Silakan kirim ulang kode OTP.';
            $('resendOtp').hidden=false;
            return;
        }
        const min=Math.floor(otpSeconds/60), sec=otpSeconds%60;
        $('otpTimer').textContent='Kode OTP berlaku '+min+':'+String(sec).padStart(2,'0')+'.';
        otpSeconds--;
    };
    tick();
    otpExpiryTimer=setInterval(tick,1000);
}
async function sendOtpAgain(){
    $('resendOtp').disabled=true;
    $('msg').textContent='';
    try{
        const response=await fetch('/api/auth/request-otp',{
            method:'POST',
            headers:{
                'Content-Type':'application/json',
                'Accept':'application/json',
                'X-CSRF-TOKEN':await getCsrfHash()
            },
            body:JSON.stringify({phone:$('phone').value})
        });
        const data=await readApiResponse(response);
        if(!response.ok || !data.success) throw Error(data.message||'Gagal mengirim ulang OTP.');
        $('otp').value='';
        $('otp').disabled=false;
        $('submit').disabled=false;
        $('submit').textContent='Verifikasi OTP';
        $('otpStep').hidden=false;
        $('phoneStep').hidden=true;
        $('msg').textContent='';
        startOtpCountdown(Number(data.expiresIn)||300);
        $('msg').textContent='Kode OTP baru berhasil dikirim ke WhatsApp.';
        $('otp').focus();
    }catch(error){
        $('msg').textContent=error.message||'Terjadi kesalahan saat mengirim ulang OTP.';
    }finally{
        $('resendOtp').disabled=false;
    }
}
$('resendOtp').onclick=sendOtpAgain;
$('f').onsubmit=async e=>{
    e.preventDefault();
    $('submit').disabled=true;
    try{
        const response=await fetch(stage?'/api/auth/verify-otp':'/api/auth/request-otp',{
            method:'POST',
            headers:{
                'Content-Type':'application/json',
                'Accept':'application/json',
                'X-CSRF-TOKEN':await getCsrfHash()
            },
            body:JSON.stringify({phone:$('phone').value,otp:$('otp').value})
        });
        const data=await readApiResponse(response);
        if(!response.ok || !data.success){
            if(data.code==='OTP_EXPIRED'){
                if(otpExpiryTimer) clearInterval(otpExpiryTimer);
                $('otpTimer').hidden=false;
                $('otpTimer').textContent='Kode OTP sudah kedaluwarsa.';
                $('resendOtp').hidden=false;
            }

            if(data.code==='OTP_INVALID'){
                const remaining=Number(data.remainingAttempts);
                $('msg').textContent='Kode OTP salah. Sisa percobaan: '+remaining+' kali.';
                $('otp').value='';
                $('otp').focus();
                return;
            }

            if(data.code==='OTP_ATTEMPTS_EXCEEDED'){
                if(otpExpiryTimer) clearInterval(otpExpiryTimer);
                $('otpTimer').hidden=false;
                $('otpTimer').textContent='Kesempatan memasukkan OTP sudah habis.';
                $('resendOtp').hidden=false;
                $('submit').disabled=true;
                $('otp').disabled=true;
                $('msg').textContent='OTP terkunci. Silakan minta OTP baru.';
                return;
            }

            throw Error(data.message||'Permintaan gagal. Periksa data Anda.');
        }
        if(!stage){
            stage=1;
            $('phoneStep').hidden=true;
            $('otpStep').hidden=false;
            $('submit').textContent='Verifikasi OTP';
            startOtpCountdown(Number(data.expiresIn)||300);
            $('msg').textContent=data.message||'OTP dikirim ke WhatsApp.';
        }else{
            if(otpExpiryTimer) clearInterval(otpExpiryTimer);
            location.href=data.redirect||'/dashboard';
        }
    }catch(error){
        const message=error instanceof TypeError
            ? 'Tidak dapat terhubung ke server. Periksa koneksi internet Anda, lalu coba lagi.'
            : (error.message||'Terjadi kesalahan pada sistem. Silakan coba lagi.');
        $('msg').textContent=message;
    }finally{
        $('submit').disabled=false;
    }
};
fetch('/api/config',{headers:{'Accept':'application/json'}})
    .then(readApiResponse)
    .then(data=>{
        $('brandFallback').textContent=data.appName||'Pesona WiFi';

        if(data.logoUrl){
            $('brandLogo').src=data.logoUrl;
            $('brandLogo').hidden=false;
            $('brandFallback').hidden=true;
        }else{
            $('brandLogo').hidden=true;
            $('brandFallback').hidden=false;
        }
    })
    .catch(error=>console.error('Portal config:',error));
</script></body></html>