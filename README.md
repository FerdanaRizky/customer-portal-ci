# Customer Portal CI — Pesona Wifi

Aplikasi Customer Portal berbasis PHP native menggunakan CodeIgniter 4, sebagai pengganti aplikasi Customer Portal Node.js/Docker.

Dokumen ini menjelaskan pemasangan dari nol pada **domain baru** maupun **server Ubuntu/aaPanel baru**, konfigurasi layanan GenieACS dan WhatsApp GOWA, pemeriksaan setelah instalasi, backup, update, dan pemulihan versi.

---

## 1. Ringkasan aplikasi

### Teknologi

- PHP 8.1 atau lebih baru (disarankan PHP 8.2+).
- CodeIgniter 4 melalui Composer.
- MySQL/MariaDB untuk data aplikasi.
- GenieACS NBI melalui HTTP API.
- WhatsApp menggunakan instance GOWA yang sudah berjalan.
- Nginx/Apache dengan document root diarahkan ke folder `public`.
- **Tidak membutuhkan Node.js, npm, Docker, atau container untuk menjalankan Customer Portal.**

> Customer Portal tidak memasang GenieACS atau GOWA. Kedua layanan tersebut harus sudah tersedia dan dapat dijangkau dari server aplikasi.

### Fitur dan integrasi utama

- Portal pelanggan dengan login OTP WhatsApp.
- Panel admin dan akun superadmin.
- Daftar ONT/ONU dan detail perangkat.
- Integrasi GenieACS untuk membaca data, refresh, tag, dan perintah perangkat.
- Konfigurasi ACS, Virtual Parameters, RX Power, refresh interval, serta Vendor Profile.
- Integrasi WhatsApp GOWA untuk pengiriman OTP dan kebutuhan notifikasi aplikasi.
- Log aplikasi, log OTP, status sistem, dan pengaturan aplikasi.

---

## 2. Persyaratan server

### Sistem operasi dan layanan

Disarankan:

- Ubuntu 22.04 LTS atau Ubuntu 24.04 LTS.
- aaPanel dengan Nginx dan PHP-FPM, atau server Nginx/Apache yang dikelola sendiri.
- MySQL 5.7+/MariaDB yang kompatibel dengan driver MySQLi.
- Composer 2.
- Git.
- DNS domain sudah diarahkan ke alamat IP server.

### PHP

Pilih PHP 8.2 atau lebih baru bila tersedia. Source project menetapkan PHP minimal 8.1; versi PHP CLI dan PHP-FPM website harus sama agar ekstensi dan perilaku aplikasi konsisten.

Ekstensi PHP yang harus aktif:

- `curl`
- `fileinfo`
- `intl`
- `json`
- `mbstring`
- `mysqli`
- `openssl`

Aktifkan ekstensi pada **PHP CLI dan PHP website/PHP-FPM**. Pada aaPanel, periksa versi PHP website dan menu ekstensi PHP. Jangan hanya mengaktifkan ekstensi pada versi PHP yang tidak digunakan website.

Periksa PHP CLI:

```bash
php -v
php --ini
php -m | grep -Ei 'curl|fileinfo|intl|json|mbstring|mysqli|openssl'
```

Jika aaPanel memiliki beberapa versi PHP, tentukan binary yang sesuai. Contoh PHP 8.4:

```bash
/www/server/php/84/bin/php -v
/www/server/php/84/bin/php -m
```

Composer harus dapat dijalankan dari terminal:

```bash
composer --version
git --version
```

### Layanan eksternal yang dibutuhkan

Siapkan sebelum instalasi:

1. URL GenieACS NBI, umumnya port `7557`, dan kredensial API jika autentikasi diaktifkan.
2. URL GOWA yang dapat diakses dari server Customer Portal.
3. Username dan password Basic Auth GOWA.
4. ID device GOWA yang akan dipakai Customer Portal. Device dipilih dari menu WhatsApp setelah konfigurasi tersimpan.

Pastikan firewall mengizinkan koneksi **keluar** dari server Customer Portal menuju GenieACS NBI dan GOWA. Jangan membuka MySQL atau GenieACS NBI ke internet publik tanpa pembatasan akses.

---

## 3. Persiapan domain dan database

Contoh nilai pada panduan ini (ganti sesuai server):

| Pengaturan | Contoh |
|---|---|
| Domain | `portal.domainanda.com` |
| Folder aplikasi | `/www/wwwroot/portal.domainanda.com` |
| Document root | `/www/wwwroot/portal.domainanda.com/public` |
| Database | `customer_portal` |
| User database | `customer_portal_user` |
| Database host | `localhost` |
| HTTPS | Aktif |

### 3.1 Arahkan DNS

Buat record DNS domain atau subdomain:

- Type: `A`
- Name/Host: `portal` (atau nama subdomain yang digunakan)
- Value: IP publik server
- Proxy/CDN: boleh digunakan jika konfigurasi SSL dan akses API sudah sesuai.

Tunggu sampai DNS mengarah ke server yang benar.

### 3.2 Buat website di aaPanel

1. Masuk aaPanel.
2. Buka **Website → Add site**.
3. Masukkan domain, misalnya `portal.domainanda.com`.
4. Pilih PHP 8.2/8.3/8.4 yang sudah memiliki ekstensi wajib.
5. Buat website dan catat folder root yang dibuat aaPanel.
6. Aktifkan SSL pada website dan pastikan HTTPS dapat diakses.

Buat website terlebih dahulu sebelum menjalankan installer. Installer akan mencoba menemukan file virtual host Nginx aaPanel berdasarkan nama domain.

### 3.3 Buat database MySQL

Di aaPanel:

1. Buka **Database → Add database**.
2. Buat database, username, dan password khusus Customer Portal.
3. Host database umumnya `localhost`.
4. Berikan user tersebut hak akses penuh ke database Customer Portal saja.
5. Simpan nama database, username, dan password untuk dimasukkan ke installer.

Jangan memakai database aplikasi lain. Jangan memakai user MySQL root untuk koneksi aplikasi.

---

## 4. Instalasi otomatis (direkomendasikan untuk aaPanel)

Installer `install.sh` berada di root repository. Installer ini memeriksa PHP CLI dan ekstensi, memvalidasi koneksi MySQL, membuat file `.env`, memasang dependency Composer, menyiapkan folder writable, mengatur `open_basedir` pada `public/.user.ini`, mencoba menyesuaikan virtual host Nginx aaPanel, lalu menjalankan migrasi database.

### 4.1 Clone repository

Masuk SSH sebagai root:

```bash
cd /www/wwwroot
git clone https://github.com/FerdanaRizky/customer-portal-ci.git portal.domainanda.com
cd /www/wwwroot/portal.domainanda.com
```

Ganti `portal.domainanda.com` dengan domain/folder aplikasi yang sebenarnya.

Pastikan folder yang digunakan benar:

```bash
pwd
ls -la
```

Di root aplikasi harus terlihat antara lain `app/`, `public/`, `writable/`, `composer.json`, `spark`, dan `install.sh`.

### 4.2 Jalankan installer

```bash
bash install.sh
```

Installer harus dijalankan sebagai root karena perlu memeriksa dan menyesuaikan permission serta konfigurasi virtual host aaPanel.

Installer akan meminta:

1. Domain aplikasi, tanpa `https://` (contoh `portal.domainanda.com`).
2. Host database (umumnya `localhost`).
3. Nama database.
4. Username database.
5. Password database (diketik secara tersembunyi).

Installer akan menguji koneksi database sebelum membuat `.env`. Jika validasi gagal, periksa kembali host, nama database, username, password, port, dan hak akses user MySQL.

Jika PHP CLI tidak ditemukan atau versi yang dipilih tidak sesuai, jalankan dengan binary PHP yang benar. Contoh:

```bash
PHP_BIN=/www/server/php/84/bin/php bash install.sh
```

Jika Composer tidak ditemukan pada PATH, tentukan binary Composer:

```bash
PHP_BIN=/www/server/php/84/bin/php COMPOSER_BIN=/usr/bin/composer bash install.sh
```

Sesuaikan lokasi binary dengan hasil pemeriksaan server.

### 4.3 Proses yang dilakukan installer

Installer menjalankan proses berikut:

- Memeriksa struktur repository dan template error CodeIgniter.
- Memeriksa PHP minimal 8.1 dan ekstensi `curl`, `fileinfo`, `intl`, `json`, `mbstring`, `mysqli`, serta `openssl`.
- Memvalidasi koneksi database melalui PHP CLI.
- Membuat `.env` berisi environment production, URL HTTPS, encryption key acak, dan koneksi MySQL.
- Menjalankan `composer install --no-dev --optimize-autoloader`.
- Membuat folder cache, log, session, dan upload di `writable/`.
- Menulis konfigurasi `open_basedir` pada `public/.user.ini` agar mencakup seluruh direktori aplikasi dan `/tmp`.
- Jika virtual host Nginx aaPanel sudah tersedia, mencoba mengatur document root ke folder `public` dan aturan rewrite CodeIgniter. File virtual host dicadangkan sebelum perubahan.
- Menjalankan `php spark migrate --no-interaction`.

Installer **tidak** membuat akun superadmin, tidak memasang GenieACS/GOWA, dan tidak menghubungkan device WhatsApp. Langkah tersebut dilakukan setelah instalasi melalui browser dan panel admin.

> Installer menolak berjalan jika file `.env` sudah ada. Ini untuk mencegah konfigurasi lama tertimpa. Jika instalasi perlu diulang, cadangkan dan periksa `.env` terlebih dahulu; jangan menghapusnya tanpa memahami konfigurasi yang tersimpan.

---

## 5. Konfigurasi web server jika bukan aaPanel

Document root harus mengarah ke folder `public`, bukan ke root repository. Folder `app`, `writable`, `vendor`, dan file `.env` tidak boleh dapat diakses langsung dari web.

### Contoh Nginx

Sesuaikan domain, path aplikasi, dan socket PHP-FPM:

```nginx
server {
    listen 80;
    server_name portal.domainanda.com;
    return 301 https://$host$request_uri;
}

server {
    listen 443 ssl http2;
    server_name portal.domainanda.com;

    root /var/www/customer-portal/public;
    index index.php index.html;

    # Konfigurasi sertifikat SSL dikelola oleh server/ACME.

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location ~ \.php$ {
        include fastcgi_params;
        fastcgi_param SCRIPT_FILENAME $document_root$fastcgi_script_name;
        fastcgi_pass unix:/run/php/php8.2-fpm.sock;
    }

    location ~ /\. {
        deny all;
    }
}
```

Ganti `root` dan `fastcgi_pass` sesuai server. Uji konfigurasi lalu reload Nginx:

```bash
nginx -t
systemctl reload nginx
```

Untuk Apache, aktifkan `mod_rewrite` dan gunakan aturan rewrite pada `public/.htaccess` yang disediakan repository. Document root Apache tetap harus menunjuk ke folder `public`.

---

## 6. Permission dan konfigurasi PHP-FPM

Folder `writable/` harus dapat ditulis oleh user PHP-FPM. Pada instalasi aaPanel, user/group yang umum digunakan adalah `www`. Sesuaikan dengan user worker PHP-FPM server.

Contoh untuk aaPanel:

```bash
cd /www/wwwroot/portal.domainanda.com
chown -R www:www writable
find writable -type d -exec chmod 775 {} \;
find writable -type f -exec chmod 664 {} \;
```

File `.env` berisi password database dan encryption key. Batasi permission file tersebut. Installer mengatur permission berdasarkan group `www` bila group tersebut tersedia.

Periksa `public/.user.ini`:

```bash
cat public/.user.ini
```

Pastikan `open_basedir` mengizinkan direktori root aplikasi dan `/tmp`, bukan hanya folder `public`. Pastikan PHP-FPM mengizinkan pembacaan `.user.ini` (`user_ini.filename` tidak dinonaktifkan). Setelah mengubah konfigurasi PHP, reload/restart PHP-FPM dari aaPanel.

Jika aaPanel mengaktifkan pembatasan `open_basedir` di tingkat website/PHP-FPM, sesuaikan juga pembatasan tersebut. Pengaturan server yang lebih ketat dapat mengalahkan atau membatasi konfigurasi aplikasi.

---

## 7. Buat akun superadmin pertama

Setelah installer selesai:

1. Pastikan website sudah menggunakan HTTPS.
2. Buka `https://portal.domainanda.com/setup`.
3. Isi username superadmin (3–80 karakter; huruf, angka, titik, underscore, dan tanda hubung).
4. Buat password minimal 12 karakter dan konfirmasi password.
5. Masukkan nomor WhatsApp aktif. Nomor akan dinormalisasi ke format kode negara Indonesia jika diawali `0` atau `8`.
6. Simpan formulir.

Jika berhasil, aplikasi mengarahkan ke halaman login admin. Login menggunakan username dan password yang baru dibuat. OTP login admin akan dikirim ke WhatsApp setelah integrasi GOWA dikonfigurasi dan device aktif.

Halaman `/setup` hanya dapat membuat akun pertama ketika tabel admin masih kosong. Jika akun admin sudah ada, halaman setup mengarahkan ke login. Jangan menghapus akun admin untuk mengulang setup.

**Penting:** Seeder `PortalSeeder` tidak lagi membuat akun superadmin. Pembuatan akun pertama dilakukan melalui halaman web `/setup`.

---

## 8. Konfigurasi GenieACS

GenieACS harus sudah terpasang dan berjalan pada server yang dapat dijangkau oleh Customer Portal.

1. Login ke panel admin Customer Portal.
2. Buka **Pengaturan → ACS**.
3. Isi **URL GenieACS** dengan alamat NBI, contoh `http://127.0.0.1:7557` jika GenieACS berada pada server yang sama, atau URL/IP internal yang dapat dijangkau aplikasi.
4. Isi Username API dan Password API jika NBI menggunakan autentikasi. Jika tidak memakai autentikasi, biarkan kosong.
5. Klik **Uji Koneksi GenieACS**.
6. Jika status koneksi sesuai, klik **Simpan Pengaturan GenieACS**.

Gunakan URL yang dapat diakses dari proses PHP server, bukan URL yang hanya dapat diakses dari browser komputer admin. Jangan menambahkan kredensial ke dalam URL.

### 8.1 Konfigurasi ACS lanjutan

Pada tab ACS, lengkapi pengaturan sesuai struktur data GenieACS dan perangkat:

- Virtual Parameters Configuration.
- WAN Connection Parameter Mapping.
- Range RX Power Configuration.
- Auto Refresh Intervals Configuration.

### 8.2 Vendor Profile

Buka menu Vendor dan siapkan Vendor Profile sesuai vendor, model, dan firmware ONT yang digunakan. Parameter WiFi/SSID berbeda antar vendor dan model; pastikan parameter yang dikonfigurasi benar-benar tersedia pada perangkat sebelum menjalankan perubahan massal.

Periksa beberapa perangkat uji terlebih dahulu. Jangan mengasumsikan seluruh model ONT memakai path parameter yang sama.

---

## 9. Konfigurasi WhatsApp GOWA

Customer Portal menggunakan instance GOWA yang sudah berjalan. **Jangan memasang GOWA baru hanya untuk Customer Portal** jika server sudah memiliki instance bersama.

1. Pastikan URL GOWA dapat diakses dari server aplikasi.
2. Pastikan Basic Auth GOWA aktif dan kredensialnya tersedia.
3. Login ke panel admin Customer Portal.
4. Buka pengaturan WhatsApp/GOWA.
5. Isi URL GOWA, Username GOWA, dan Password GOWA.
6. Simpan pengaturan.
7. Buka menu **WhatsApp** untuk melihat daftar device GOWA.
8. Pilih device yang memang disediakan untuk Customer Portal sebagai device aktif Portal.
9. Pastikan device berstatus terhubung dan WhatsApp sudah login.
10. Uji pengiriman OTP ke nomor admin yang terdaftar.

Integrasi pengiriman pesan menggunakan:

- Method: `POST`
- Endpoint: `/send/message`
- Header autentikasi: HTTP Basic Auth
- Header device: `X-Device-Id`
- Body JSON: nomor tujuan dan isi pesan.

GOWA harus menerima request dengan respons sukses. HTTP sukses saja belum tentu berarti pesan sudah diterima oleh penerima; periksa juga status device dan log GOWA bila pesan tidak sampai.

### Kredensial dan enkripsi

Kredensial GenieACS dan GOWA yang disimpan melalui pengaturan aplikasi dienkripsi menggunakan encryption key pada `.env`. Karena itu:

- Jangan membagikan file `.env`.
- Jangan mengunggah `.env` ke GitHub.
- Cadangkan `.env` bersama database.
- Jangan mengganti `encryption.key` setelah konfigurasi rahasia disimpan, kecuali memahami proses migrasi ulang kredensial.

Jika encryption key hilang atau berubah, data rahasia terenkripsi yang tersimpan di database mungkin tidak dapat dibaca kembali.

---

## 10. Pemeriksaan setelah instalasi

Lakukan pemeriksaan berikut sebelum aplikasi digunakan pelanggan:

### 10.1 Pemeriksaan URL

- `https://portal.domainanda.com/` — halaman portal/login.
- `https://portal.domainanda.com/setup` — setup superadmin hanya jika belum ada admin.
- `https://portal.domainanda.com/admin/login` — login admin.
- `https://portal.domainanda.com/api/ping` — endpoint health check.

### 10.2 Pemeriksaan CLI

Jalankan dari root project menggunakan PHP CLI yang sama dengan PHP website:

```bash
cd /www/wwwroot/portal.domainanda.com

php -v
composer check-platform-reqs --no-dev
php spark migrate:status
php spark routes
```

### 10.3 Pemeriksaan log

```bash
tail -n 100 writable/logs/log-$(date +%Y-%m-%d).log
```

Jika file log belum ada, periksa daftar file di `writable/logs/`. Periksa juga error log Nginx dan PHP-FPM melalui aaPanel.

### 10.4 Uji fungsi aplikasi

- Login superadmin.
- Uji koneksi GenieACS.
- Pastikan daftar device dapat dimuat.
- Pastikan Vendor Profile tersedia dan sesuai perangkat.
- Uji refresh pada satu ONT.
- Uji OTP WhatsApp.
- Periksa log OTP dan log aplikasi.
- Uji akses dari desktop dan perangkat mobile.

---

## 11. Update aplikasi dari GitHub

Sebelum update:

1. Backup database.
2. Backup file `.env`.
3. Backup file upload/logo atau data lokal lain yang tidak berada di Git.
4. Catat commit yang sedang digunakan.

Update source:

```bash
cd /www/wwwroot/portal.domainanda.com

git status
git fetch origin
git pull --ff-only origin main

composer install --no-dev --optimize-autoloader
php spark migrate --no-interaction
php spark cache:clear
```

Jika Composer menggunakan PHP tertentu, jalankan Composer dengan binary yang sesuai. Jangan menjalankan `git reset --hard` pada instalasi aktif kecuali memang ingin membuang perubahan lokal.

Setelah update, periksa halaman login, dashboard, ONT, pengaturan ACS, dan log aplikasi. Jika perubahan menyentuh konfigurasi PHP, reload PHP-FPM.

---

## 12. Versi stabil dan pemulihan

Versi stabil awal yang ditetapkan pada repository adalah:

- Versi: `v1.0.0`
- Branch pemulihan: `v1.0.0`
- Commit dasar: `b3e4dabad6d3d8741b9fa177cff465aacbf695bb`

Branch `v1.0.0` disiapkan sebagai titik pemulihan. Lakukan pengembangan normal pada branch `main`; jangan mengembangkan langsung pada branch pemulihan.

### Kembali ke versi stabil v1.0.0

> Perintah berikut mengembalikan source code dan membuang perubahan lokal yang belum dicadangkan. Backup terlebih dahulu. Perintah ini tidak mengembalikan database ke kondisi lama.

```bash
cd /www/wwwroot/portal.domainanda.com

git fetch origin
git status
git reset --hard origin/v1.0.0

composer install --no-dev --optimize-autoloader
php spark cache:clear
```

Jika versi stabil dipakai pada server baru, clone branch tersebut secara langsung:

```bash
git clone --branch v1.0.0 --single-branch https://github.com/FerdanaRizky/customer-portal-ci.git portal.domainanda.com
```

Pemulihan database harus dilakukan secara terpisah dari backup database yang cocok dengan versi aplikasi. Jangan menjalankan migrasi mundur atau mengembalikan database produksi tanpa backup dan pemeriksaan.

---

## 13. Backup yang wajib disimpan

Untuk dapat memulihkan aplikasi secara lengkap, simpan backup berikut di lokasi aman di luar web root:

1. Dump database MySQL Customer Portal.
2. File `.env` (termasuk encryption key).
3. File upload/logo yang tersimpan secara lokal.
4. File konfigurasi khusus server seperti virtual host Nginx dan aturan PHP-FPM bila telah disesuaikan manual.
5. Catatan commit/branch aplikasi yang sedang berjalan.

Contoh dump database:

```bash
mysqldump --single-transaction -u customer_portal_user -p customer_portal \
  > customer_portal-$(date +%Y%m%d-%H%M%S).sql
```

Masukkan password saat diminta. Jangan menulis password database langsung pada command line.

**Jangan menyimpan backup di dalam folder `public` atau direktori yang dapat diakses melalui browser.** Uji proses restore pada database terpisah secara berkala.

---

## 14. Troubleshooting

### A. Installer mengatakan PHP CLI tidak ditemukan

Periksa lokasi PHP aaPanel:

```bash
ls -d /www/server/php/*/bin/php
```

Jalankan installer dengan PHP yang benar:

```bash
PHP_BIN=/www/server/php/84/bin/php bash install.sh
```

### B. Ekstensi PHP belum aktif

Periksa modul dari PHP CLI yang dipakai installer:

```bash
/www/server/php/84/bin/php -m
```

Aktifkan ekstensi yang kurang pada versi PHP yang sama melalui aaPanel, lalu ulangi pemeriksaan. Pastikan PHP-FPM website juga memakai versi dan ekstensi yang sama.

### C. Koneksi database gagal

Periksa:

- Host database (umumnya `localhost`).
- Nama database dan username.
- Password.
- Port MySQL (umumnya `3306`).
- Hak akses user terhadap database.
- MySQL/MariaDB sedang berjalan.

Installer tidak membuat `.env` sampai validasi database berhasil.

### D. HTTP 500 atau halaman error CodeIgniter

Periksa log aplikasi:

```bash
tail -n 150 writable/logs/log-$(date +%Y-%m-%d).log
```

Kemudian periksa error log PHP-FPM dan Nginx. Pastikan:

- `vendor/autoload.php` tersedia.
- `.env` terbaca oleh user PHP-FPM.
- `encryption.key` ada dan tidak kosong.
- Koneksi database valid.
- Folder `writable/` dapat ditulis oleh PHP-FPM.
- Document root menunjuk ke folder `public`.
- `open_basedir` mencakup root project dan `/tmp`.
- Template error CodeIgniter pada `app/Views/errors/` tersedia.

Jangan menampilkan stack trace atau kredensial produksi kepada pengguna publik.

### E. Error open_basedir

Periksa:

```bash
cat public/.user.ini
```

Pastikan allow-list mencakup path lengkap project dan `/tmp`. Periksa juga pembatasan open_basedir pada konfigurasi website di aaPanel. Reload PHP-FPM setelah perubahan.

### F. URL selain homepage menghasilkan 404

Pastikan rewrite Nginx/Apache mengarahkan request yang bukan file/folder ke:

```text
/index.php?$query_string
```

Untuk Nginx gunakan `try_files $uri $uri/ /index.php?$query_string;`.

### G. GenieACS tidak tersambung

- Pastikan URL menggunakan alamat NBI, bukan halaman web GenieACS.
- Pastikan port NBI dapat dijangkau dari server aplikasi.
- Periksa firewall dan autentikasi NBI.
- Uji koneksi dari menu Pengaturan → ACS.
- Periksa log aplikasi dan log GenieACS.

### H. WhatsApp OTP tidak terkirim

- Pastikan URL GOWA dan Basic Auth benar.
- Pastikan device aktif Portal sudah dipilih.
- Pastikan sesi WhatsApp device sudah login.
- Pastikan server dapat mengakses endpoint GOWA.
- Periksa log OTP aplikasi dan log GOWA.

### I. Halaman setup mengarahkan ke login

Ini normal jika akun admin sudah ada. Setup hanya tersedia saat tabel admin kosong. Gunakan halaman login admin; jangan menghapus data admin hanya untuk membuka halaman setup.

### J. Installer berhenti karena file .env sudah ada

Installer sengaja tidak menimpa konfigurasi lama. Cadangkan file `.env`, periksa isi dan koneksi database, lalu jalankan langkah perbaikan secara terencana. Jangan membuat encryption key baru untuk instalasi yang sudah memiliki kredensial rahasia tersimpan tanpa menyiapkan migrasi kredensial.

---

## 15. Catatan keamanan produksi

- Wajib aktifkan HTTPS dan gunakan sertifikat SSL yang valid.
- Gunakan password admin dan database yang kuat.
- Batasi akses SSH, aaPanel, MySQL, GenieACS NBI, dan GOWA.
- Jangan expose folder root repository sebagai document root.
- Jangan commit `.env`, token, password, atau file backup.
- Simpan backup database dan encryption key secara terpisah dari server produksi.
- Batasi hak akses folder dan file sesuai kebutuhan PHP-FPM.
- Jangan menjalankan perintah rollback source tanpa backup.
- Setelah instalasi, pastikan halaman setup tidak lagi dapat membuat akun baru.

---

## 16. Referensi

- Repository: https://github.com/FerdanaRizky/customer-portal-ci
- CodeIgniter 4 — Server Requirements: https://codeigniter4.github.io/userguide/intro/requirements.html
- CodeIgniter 4 — Deployment: https://codeigniter.com/user_guide/installation/deployment.html

