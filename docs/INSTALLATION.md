# Customer Portal — Instalasi aaPanel

Dokumen ini adalah panduan instalasi baru tanpa mengubah `README.md`.

## Persyaratan server

- Ubuntu 22.04 LTS atau 24.04 LTS.
- aaPanel sudah terpasang dan dapat diakses.
- PHP 8.3 atau 8.4; versi PHP CLI dan PHP-FPM website harus sama.
- Ekstensi PHP: `curl`, `ctype`, `fileinfo`, `intl`, `mbstring`, `mysqli`, dan `openssl`.
- Composer 2 dan Git.
- MySQL/MariaDB dengan database dan user khusus aplikasi.
- Nginx aaPanel, DNS domain sudah mengarah ke server, dan SSL aktif.
- Untuk backup/restore: `mysql`, `mysqldump`, `tar`, dan utilitas Bash standar.

Customer Portal menggunakan CodeIgniter 4.7.6 dan dependency terkunci pada `composer.lock`. PHP di bawah 8.3 tidak didukung oleh dependency yang saat ini dikunci.

## Persiapan aaPanel

1. Tambahkan website untuk domain baru melalui aaPanel.
2. Aktifkan PHP 8.3 atau 8.4 dan ekstensi yang tercantum di atas.
3. Buat database MySQL/MariaDB dan user khusus. Berikan hak akses penuh hanya ke database aplikasi tersebut.
4. Pastikan DNS domain sudah mengarah ke IP server dan terbitkan SSL sebelum membuka aplikasi.
5. Catat host, port, nama database, username, dan password database.

## Unduh repository

Contoh lokasi aplikasi:

```bash
mkdir -p /www/wwwroot/portal.domainanda.com/app-src
cd /www/wwwroot/portal.domainanda.com/app-src
git clone https://github.com/FerdanaRizky/customer-portal-ci.git .
```

Jangan menaruh repository lain di direktori aplikasi ini. Jalankan installer dari root repository:

```bash
bash install.sh
```

Installer SSH hanya menyiapkan kebutuhan teknis aplikasi: memeriksa PHP dan ekstensi, memasang dependency Composer, menyiapkan folder writable/upload, membuat placeholder `.env` kosong yang dapat ditulis PHP-FPM, mengatur open_basedir lokal, mencoba mengatur Document Root dan rewrite Nginx aaPanel, serta memasang worker update. Installer **tidak meminta atau menyimpan** domain, kredensial database, kredensial GOWA, encryption key, maupun akun Superadmin. Installer juga tidak menjalankan migrasi database.

Setelah script selesai, buka `https://portal.domainanda.com/setup` melalui browser. Masukkan URL aplikasi, host/port/nama database/user/password MySQL, URL dan Basic Auth GOWA, serta Device ID. Wizard menguji koneksi sebelum menyimpan konfigurasi ke `.env`, membuat encryption key secara otomatis, menjalankan migrasi CodeIgniter, lalu menyediakan formulir pembuatan akun Superadmin. Tidak diperlukan login untuk membuka wizard konfigurasi pertama.

Jika konfigurasi web gagal, wizard menampilkan status komponen tanpa menampilkan isi rahasia. Periksa permission file `.env` dan folder `writable/` melalui aaPanel; jangan menghapus atau mengganti encryption key setelah aplikasi mulai menyimpan konfigurasi terenkripsi.

## Konfigurasi website

- Document Root: `/www/wwwroot/portal.domainanda.com/app-src/public`
- PHP-FPM: gunakan versi yang sama dengan PHP CLI yang dipakai installer.
- Pastikan PHP-FPM dapat membaca `.env` dan menulis ke `writable/` serta `public/uploads/`.
- Pastikan `public/.user.ini` diizinkan oleh konfigurasi PHP-FPM.
- Jika aaPanel memiliki open_basedir global yang lebih ketat, tambahkan root aplikasi dan `/tmp` pada allow-list website.
- Aktifkan SSL dan pastikan domain dapat diakses melalui HTTPS.

Installer mencoba mengubah vhost Nginx yang sudah ada dan membuat backup konfigurasi sebelum perubahan. Jika vhost belum dibuat, arahkan Document Root secara manual seperti di atas.

## Setup awal

Setelah migrasi berhasil, buka:

`https://portal.domainanda.com/setup`

Buat akun superadmin pertama. Halaman setup hanya tersedia ketika tabel admin belum memiliki akun. Setelah akun dibuat, halaman setup akan mengarahkan pengguna ke halaman login admin.

Konfigurasikan koneksi GenieACS, Telegram, HIOSO, dan Vendor Profile dari menu pengaturan aplikasi sesuai layanan yang digunakan. GOWA sudah disiapkan oleh installer untuk mengaktifkan OTP superadmin; pastikan device ID yang dimasukkan benar-benar sudah login dan terhubung. URL dan kredensial layanan tidak disimpan di repository.

## Update aplikasi

Sebelum update, buat backup database dan file konfigurasi:

```bash
cd /www/wwwroot/portal.domainanda.com
bash scripts/backup.sh
git pull --ff-only origin main
composer install --no-dev --optimize-autoloader --no-interaction
php spark migrate --no-interaction
chown -R www:www writable public/uploads
find writable public/uploads -type d -exec chmod 775 {} +
find writable public/uploads -type f -exec chmod 664 {} +
```

Gunakan PHP CLI yang sama dengan PHP-FPM website. Jika Composer tidak menggunakan PHP yang sama, perbaiki konfigurasi Composer/PATH sebelum update.

Jangan menghapus atau menimpa `.env`, `writable/`, `public/uploads/`, maupun database saat update. Jangan menjalankan `git reset --hard` sebagai prosedur update normal. Periksa hasil migrasi dan log aplikasi sebelum menyatakan update selesai.

## Validasi setelah instalasi/update

- Buka halaman login pelanggan dan admin.
- Pastikan `/setup` sudah terkunci setelah superadmin dibuat.
- Uji koneksi GenieACS, GOWA, Telegram, dan HIOSO dari menu status/pengaturan.
- Uji pencarian perangkat, detail ONT, refresh/SUMMON, tag, dan task status.
- Uji pembacaan serta perubahan WiFi TR-098 dan TR-181 menggunakan perangkat uji.
- Uji Vendor Profile, konfigurasi WiFi Security, dan parameter ACS.
- Uji Network Map: marker, lokasi, RX Power, Fiber Line, simpan/edit/hapus, dan import.
- Uji OTP pelanggan/admin, tautan login, dan notifikasi WhatsApp.
- Jalankan backup dan uji restore hanya ke database uji terpisah sebelum mengandalkan backup untuk pemulihan produksi.

## Data dan rahasia

- `.env` berisi kredensial database dan kunci enkripsi; jangan commit atau unggah ke GitHub.
- Kunci `encryption.key` harus tetap sama untuk membaca kredensial layanan yang telah dienkripsi di database.
- Arsip backup menyertakan `.env`; simpan di luar document root dengan akses terbatas.
- Jangan gunakan database produksi untuk uji restore.
- Jangan menghapus tabel atau record konfigurasi lama hanya karena fitur tertentu tidak sedang digunakan.

## URL login admin unik

Pada langkah konfigurasi web `/setup`, path login admin dapat dikosongkan agar sistem membuat kode acak, atau diisi dengan kode 12-64 karakter (huruf, angka, tanda hubung, atau garis bawah). Simpan URL tersebut dengan aman karena menjadi satu-satunya alamat untuk membuka halaman login admin.

Nilai disimpan pada `.env` sebagai `admin.loginPath`. Contoh: `admin.loginPath = 'panel-xxxxxxxxxxxxxxxx'`, sehingga halaman login berada di `https://domain-anda/panel-xxxxxxxxxxxxxxxx`. Alamat lama `/admin/login` dan `/admin` tidak lagi menampilkan halaman login. Halaman dan API admin lainnya tetap menggunakan autentikasi admin seperti biasa.
