# Customer Portal CI — Pesona Wifi

Aplikasi Customer Portal berbasis PHP native menggunakan CodeIgniter 4, sebagai pengganti aplikasi Customer Portal Node.js/Docker.

**Metode instalasi utama: melalui aaPanel dan browser tanpa SSH.** Gunakan paket ZIP rilis yang sudah menyertakan dependency `vendor/`, unggah melalui File Manager aaPanel, lalu selesaikan konfigurasi melalui halaman `/setup`. Panduan SSH tetap tersedia sebagai metode alternatif untuk administrator server.

Dokumen ini menjelaskan persiapan server, instalasi tanpa SSH, konfigurasi GenieACS dan WhatsApp GOWA, pemeriksaan setelah instalasi, backup, update, dan pemulihan versi.

---

## 1. Ringkasan aplikasi

### Teknologi

- PHP 8.3 atau lebih baru (disarankan PHP 8.4).
- CodeIgniter 4; paket ZIP rilis sudah menyertakan dependency Composer produksi.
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

## 2. Persyaratan instalasi (aaPanel tanpa SSH)

- Domain sudah mengarah ke server dan website sudah dibuat melalui **aaPanel → Website**.
- PHP **8.3 atau lebih baru** (disarankan 8.4), dengan ekstensi `curl`, `ctype`, `fileinfo`, `intl`, `mbstring`, `mysqli`, dan `openssl` aktif pada PHP website.
- MySQL/MariaDB, database dan user khusus aplikasi (dibuat dari **aaPanel → Database**).
- SSL/HTTPS aktif.
- Layanan WhatsApp GOWA sudah berjalan, kredensial Basic Auth tersedia, dan device yang akan dipakai sudah login.
- GenieACS NBI sudah tersedia untuk dikonfigurasi dari panel admin setelah instalasi.

**Tidak perlu SSH, Git, Composer, Node.js, atau Docker untuk memasang Customer Portal dari paket ZIP rilis.** Pengaturan website, PHP, ekstensi, database, SSL, dan izin file awal tetap dilakukan melalui antarmuka aaPanel. Wizard web tidak menginstal atau mengubah layanan server.

## 3. Instalasi utama: ZIP rilis melalui aaPanel (tanpa SSH)

### 3.1 Unduh paket aplikasi

1. Buka [GitHub Releases](https://github.com/FerdanaRizky/customer-portal-ci/releases).
2. Unduh paket `customer-portal-X.Y.Z-aapanel.zip` untuk versi yang ingin dipasang.
3. Jika paket belum tersedia, buka [GitHub Actions](https://github.com/FerdanaRizky/customer-portal-ci/actions), jalankan workflow **Build Web Installer Release** secara manual, tunggu hingga berhasil, lalu kembali ke Releases.
4. Paket rilis sudah memuat folder `vendor/`, sehingga **Composer tidak diperlukan pada server**.

**Catatan:** ZIP hanya tersedia setelah workflow build berhasil. Jangan mengunduh ZIP source otomatis GitHub sebagai pengganti paket rilis, karena ZIP source biasa tidak menyertakan `vendor/`.

### 3.2 Buat website dan database

1. Arahkan DNS domain/subdomain ke IP server.
2. Di **aaPanel → Website → Add site**, buat website, misalnya `portal.domainanda.com`.
3. Pilih PHP 8.3 atau lebih baru dan aktifkan ekstensi yang tercantum pada persyaratan.
4. Aktifkan SSL dan pastikan HTTPS berfungsi.
5. Di **aaPanel → Database**, buat database, username, dan password khusus Customer Portal. Simpan informasi ini untuk wizard setup. Jangan gunakan akun MySQL root.

### 3.3 Upload dan ekstrak ZIP

1. Buka **aaPanel → Files / File Manager**.
2. Masuk ke folder website, contoh `/www/wwwroot/portal.domainanda.com`.
3. Upload paket `customer-portal-X.Y.Z-aapanel.zip`, lalu ekstrak **isi paket** ke folder aplikasi tersebut.
4. Pastikan pada root aplikasi terdapat `app/`, `public/`, `writable/`, `vendor/`, dan `spark`. Jangan sampai seluruh isi berada dalam satu subfolder tambahan.
5. Pada pengaturan website aaPanel, ubah **Document Root** menjadi `/www/wwwroot/portal.domainanda.com/public`.
6. Pastikan aturan rewrite CodeIgniter mengarahkan URL yang bukan file/folder ke `/index.php?$query_string`.
7. Melalui aaPanel, pastikan PHP-FPM dapat membaca source dan menulis `.env`, `writable/`, serta `public/uploads/`. Jika open_basedir aktif, izinkan root aplikasi dan `/tmp`.

**Keamanan:** Jangan mengarahkan Document Root ke root repository. Folder `app/`, `vendor/`, `writable/`, dan file `.env` tidak boleh diakses langsung dari internet.

### 3.4 Selesaikan konfigurasi melalui browser

1. Buka `https://portal.domainanda.com/setup`.
2. Isi URL aplikasi, host/port/nama database, username dan password database.
3. Isi URL GOWA, Basic Auth, dan Device ID WhatsApp yang sudah terhubung.
4. Simpan konfigurasi setelah uji koneksi database dan GOWA berhasil. Wizard membuat `.env` dan encryption key.
5. Jalankan **migrasi database** dari halaman setup.
6. Setelah pemeriksaan persyaratan berhasil, buat akun **Superadmin pertama**.
7. Login ke panel admin, kemudian atur koneksi GenieACS dan uji OTP WhatsApp.

Jika muncul HTTP 500, periksa **aaPanel → Website → Logs** dan pengaturan PHP. Penyebab umum: `vendor/` tidak ada, ekstensi belum aktif, Document Root salah, atau izin tulis belum sesuai.

Panduan tambahan: [docs/WEB-INSTALL.md](docs/WEB-INSTALL.md).

## 4. Alternatif instalasi manual (SSH, untuk administrator server)

Metode ini **opsional**. Gunakan hanya jika ingin memasang langsung dari source GitHub dan mengelola server melalui terminal. Paket ZIP rilis dan wizard web pada bagian 3 tetap merupakan metode utama.

```bash
cd /www/wwwroot
git clone https://github.com/FerdanaRizky/customer-portal-ci.git portal.domainanda.com
cd portal.domainanda.com
bash install.sh
```

Installer CLI memerlukan PHP dan Composer yang sesuai serta dapat mengatur `.env`, permission, web server, dan migrasi. **Jangan jalankan installer CLI pada instalasi yang sudah dikonfigurasi melalui `/setup`**, dan jangan menimpa file `.env` atau database lama.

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

Untuk instalasi ZIP tanpa SSH, pengaturan permission dilakukan melalui **aaPanel → Files / File Manager** dan pengaturan website/PHP. Pastikan:

- User PHP-FPM dapat membaca seluruh source aplikasi dan folder `vendor/`.
- User PHP-FPM dapat membuat dan menulis file `.env` selama wizard setup dijalankan.
- Folder `writable/` dan `public/uploads/` dapat ditulis oleh PHP-FPM.
- Setelah setup selesai, permission `.env` dibatasi agar tidak dapat dibaca pengguna lain.
- Document Root tetap menunjuk ke folder `public/`, bukan root aplikasi.
- Jika `open_basedir` aktif, allow-list mencakup root aplikasi dan `/tmp`.

Nama user PHP-FPM pada aaPanel umumnya `www`, tetapi periksa konfigurasi website yang digunakan. Jangan mengubah permission seluruh root aplikasi menjadi writable; cukup berikan hak tulis pada file/folder yang memang diperlukan.

Jika pengaturan PHP atau open_basedir perlu diubah, lakukan melalui panel aaPanel. Restart/reload PHP-FPM dari aaPanel jika perubahan memerlukannya. Langkah ini tidak membutuhkan SSH.

**Alternatif melalui terminal (opsional):** jika administrator memilih metode SSH, contoh perintah untuk folder writable adalah:

```bash
cd /www/wwwroot/portal.domainanda.com
chown -R www:www writable public/uploads
find writable public/uploads -type d -exec chmod 775 {} \\;
find writable public/uploads -type f -exec chmod 664 {} \\;
```

File `.env` berisi password database dan encryption key. Jangan pernah meletakkannya di dalam folder `public/`, mengunggahnya ke GitHub, atau membagikannya melalui chat.

---

## 7. Buat akun superadmin pertama

Setelah konfigurasi database dan migrasi melalui `/setup` selesai:

1. Pastikan website sudah menggunakan HTTPS dan wizard `/setup` sudah menyelesaikan konfigurasi serta migrasi.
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

## 11. Update aplikasi dari GitHub (opsional untuk instalasi berbasis Git)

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

> Perintah berikut beralih ke snapshot source versi lama dalam mode detached HEAD. Pastikan working tree bersih dan buat backup terlebih dahulu. Perintah ini tidak mengembalikan database ke kondisi lama.

```bash
cd /www/wwwroot/portal.domainanda.com

git fetch origin
git status
git switch --detach origin/v1.0.0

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

Untuk instalasi ZIP melalui aaPanel, periksa log website/PHP dari panel dan pengaturan wizard terlebih dahulu. Contoh perintah terminal berikut hanya untuk instalasi manual yang memiliki akses SSH.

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

