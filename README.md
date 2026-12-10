# Customer Portal CI — Pesona Wifi

Customer Portal berbasis PHP native dengan CodeIgniter 4. Aplikasi ini menggantikan Customer Portal Node.js/Docker dan berjalan tanpa Node.js, npm, atau Docker.

**Metode instalasi yang disarankan: ZIP release melalui aaPanel dan browser (tanpa SSH).** Alternatif instalasi melalui SSH tersedia khusus administrator server.

## 1. Persyaratan

- Linux server dengan aaPanel dan website/domain yang sudah dibuat.
- PHP 8.3 atau lebih baru (disarankan PHP 8.4).
- Ekstensi PHP: `curl`, `ctype`, `fileinfo`, `intl`, `mbstring`, `mysqli`, dan `openssl`.
- MySQL/MariaDB; siapkan database dan user khusus aplikasi.
- Domain sudah mengarah ke server dan SSL/HTTPS aktif.
- Layanan WhatsApp GOWA sudah berjalan, Basic Auth tersedia, dan device WhatsApp sudah login.
- GenieACS NBI tersedia dan dapat dijangkau oleh server aplikasi.

> Customer Portal tidak memasang GenieACS atau GOWA. Kedua layanan tersebut harus disiapkan secara terpisah.

## 2. Instalasi utama — aaPanel tanpa SSH

### Langkah 1 — Unduh release terbaru

Buka [GitHub Releases](https://github.com/FerdanaRizky/customer-portal-ci/releases/latest), lalu unduh file bernama `customer-portal-X.Y.Z-aapanel.zip`.

Atau unduh otomatis dari Terminal aaPanel (perintah ini hanya mengunduh paket, tidak memasangnya):

```bash
cd /www/wwwroot

URL="$(curl -fsSL https://api.github.com/repos/FerdanaRizky/customer-portal-ci/releases/latest \
  | grep -oE '"browser_download_url": "[^"]*customer-portal-[^"]*-aapanel\.zip"' \
  | head -1 | cut -d '"' -f 4)"

if [ -z "$URL" ]; then
  echo "Paket ZIP release terbaru tidak ditemukan."
  exit 1
fi

FILE="$(basename "$URL")"
curl -fL "$URL" -o "$FILE"
echo "Berhasil diunduh: /www/wwwroot/$FILE"
```

Paket release menyertakan dependency Composer di folder `vendor/`. Jangan gunakan tombol **Download ZIP** dari halaman source repository sebagai paket instalasi; ZIP source biasa tidak menyertakan dependency tersebut.

### Langkah 2 — Siapkan website dan database

1. Buat website/domain melalui **aaPanel → Website → Add site**.
2. Pilih PHP 8.3 atau lebih baru.
3. Aktifkan ekstensi PHP yang tercantum pada bagian Persyaratan.
4. Aktifkan SSL/HTTPS.
5. Buat database MySQL dan user khusus aplikasi melalui **aaPanel → Database**. Simpan host, nama database, username, dan password.

### Langkah 3 — Upload dan ekstrak paket

1. Buka **aaPanel → Files** dan masuk ke Site Directory website, misalnya `/www/wwwroot/portal.domainanda.com`.
2. Upload ZIP release dan ekstrak langsung di direktori tersebut.
3. Pastikan folder `app/`, `public/`, `vendor/`, `writable/`, dan file `spark` berada langsung di root aplikasi, bukan di dalam subfolder tambahan.
4. Atur website aaPanel sebagai berikut:

| Pengaturan | Nilai contoh |
|---|---|
| Site Directory | `/www/wwwroot/portal.domainanda.com` |
| Running Directory | `/public` |
| Document Root efektif | `/www/wwwroot/portal.domainanda.com/public` |

**Penting:** Site Directory tetap root aplikasi dan Running Directory adalah `/public`. Jangan jadikan root repository sebagai document root karena dapat mengekspos source, `.env`, `vendor/`, dan data internal.

5. Pastikan PHP-FPM dapat membaca source dan `vendor/`, serta dapat menulis `writable/`, `public/uploads/`, dan file `.env` saat setup.
6. Gunakan preset rewrite CodeIgniter 4 jika tersedia. Jika tidak, konfigurasi Nginx harus meneruskan URL yang bukan file/folder ke `/index.php?$query_string`.

Panduan teknis tambahan: [docs/WEB-INSTALL.md](docs/WEB-INSTALL.md).

### Langkah 4 — Jalankan wizard setup

1. Buka `https://portal.domainanda.com/setup`.
2. Isi URL aplikasi dan konfigurasi database.
3. Isi URL GOWA, username/password Basic Auth, serta Device ID yang sudah login.
4. Jalankan uji koneksi. Simpan konfigurasi jika valid.
5. Jalankan migrasi database dari wizard.
6. Buat akun Superadmin pertama melalui wizard.
7. Login ke panel admin, buka pengaturan ACS, isi URL GenieACS NBI dan kredensial API jika digunakan, lalu uji koneksi.

Setelah selesai, uji login, pengiriman OTP WhatsApp, koneksi GenieACS, dan pemuatan daftar perangkat.

## 3. Alternatif instalasi manual melalui SSH

Metode ini untuk administrator yang ingin memasang dari source GitHub. Jalankan sebagai `root` pada server aaPanel. Buat website/domain dan database terlebih dahulu melalui aaPanel.

Clone source:

```bash
cd /www/wwwroot
git clone https://github.com/FerdanaRizky/customer-portal-ci.git portal.domainanda.com
cd portal.domainanda.com
```

Jalankan installer interaktif:

```bash
bash install.sh
```

Jika PHP CLI aaPanel tidak terdeteksi otomatis, tentukan binary PHP yang digunakan:

```bash
PHP_BIN=/www/server/php/84/bin/php bash install.sh
```

Sesuaikan angka `84` dengan versi PHP aaPanel yang dipasang.

Installer akan:
- Memeriksa PHP minimal 8.3 dan ekstensi yang diperlukan.
- Menyiapkan Composer dan dependency produksi.
- Meminta domain, path login admin, konfigurasi database, serta kredensial dan Device ID GOWA.
- Memvalidasi koneksi database dan status device GOWA sebelum membuat `.env`.
- Menyiapkan permission, direktori writable, dan open_basedir untuk aaPanel.
- Mencoba mengatur Document Root dan rewrite Nginx aaPanel, dengan backup dan validasi konfigurasi.
- Menjalankan migrasi database.

Setelah installer selesai, pastikan website memakai PHP-FPM yang sesuai, Document Root efektif mengarah ke folder `public/`, SSL aktif, dan URL `https://domain-anda/setup` dapat dibuka. Buat akun Superadmin pertama melalui halaman setup.

**Jangan jalankan installer SSH pada aplikasi yang sudah aktif atau sudah memiliki konfigurasi produksi tanpa backup.** Installer membuat encryption key baru dan menyiapkan konfigurasi instalasi; jangan menimpa `.env` atau database yang sedang digunakan.

## 4. Update aplikasi

### Instalasi dari ZIP release

1. Backup database, file `.env`, dan file upload/logo.
2. Buka [release terbaru](https://github.com/FerdanaRizky/customer-portal-ci/releases/latest) dan unduh ZIP `customer-portal-X.Y.Z-aapanel.zip`.
3. Ikuti petunjuk update khusus pada catatan release sebelum mengganti file aplikasi.
4. Pertahankan `.env` dan data runtime. Jangan menimpa folder upload atau menghapus data `writable/` yang diperlukan.

### Instalasi berbasis Git

```bash
cd /www/wwwroot/portal.domainanda.com

git status
git fetch origin
git pull --ff-only origin main

composer install --no-dev --optimize-autoloader
php spark migrate --no-interaction
php spark cache:clear
```

Backup database dan `.env` sebelum update. Jangan menggunakan `git reset --hard` pada server produksi untuk update rutin.

## 5. Catatan penting dan troubleshooting singkat

- **404 pada halaman selain homepage:** periksa rewrite Nginx/Apache. Nginx harus menggunakan `try_files $uri $uri/ /index.php?$query_string;`.
- **HTTP 500:** periksa log CodeIgniter di `writable/logs/`, error log website, versi PHP-FPM, ekstensi, dan keberadaan `vendor/autoload.php`.
- **Error open_basedir:** allow-list harus mencakup seluruh root aplikasi dan `/tmp`, bukan hanya folder `public/`.
- **Database gagal terhubung:** periksa host, port, nama database, username, password, dan hak akses user.
- **OTP tidak terkirim:** periksa URL GOWA, Basic Auth, Device ID, status login device, dan log GOWA.
- **GenieACS tidak tersambung:** gunakan URL NBI yang dapat dijangkau dari proses PHP server, bukan URL halaman web GenieACS.

Untuk instalasi ZIP tanpa SSH, pemeriksaan log dan konfigurasi awal dapat dilakukan melalui aaPanel. Wizard web tidak memasang paket OS, mengubah konfigurasi Nginx/PHP-FPM, atau memasang layanan GOWA/GenieACS.

## 6. Keamanan dan backup

- Gunakan HTTPS dan password yang kuat.
- Jangan membagikan atau mengunggah file `.env` ke GitHub. File ini berisi password database dan encryption key.
- Simpan backup database, `.env`, dan file upload di lokasi aman di luar web root.
- Jangan mengganti `encryption.key` setelah kredensial GenieACS/GOWA disimpan, kecuali sudah menyiapkan migrasi data terenkripsi.
- Batasi akses SSH, aaPanel, MySQL, GenieACS NBI, dan GOWA.
- Jangan mengarahkan document root ke root repository; gunakan `public/`.

## Referensi

- [Repository Customer Portal](https://github.com/FerdanaRizky/customer-portal-ci)
- [Release terbaru](https://github.com/FerdanaRizky/customer-portal-ci/releases/latest)
- [Panduan instalasi web aaPanel](docs/WEB-INSTALL.md)
- [CodeIgniter 4 — Server Requirements](https://codeigniter4.github.io/userguide/intro/requirements.html)
