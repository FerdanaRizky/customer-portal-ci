# Instalasi Customer Portal melalui Browser (aaPanel)

Panduan ini berlaku untuk paket rilis Customer Portal 2.2.9 atau lebih baru. Instalasi aplikasi tidak memerlukan SSH, Composer, atau perintah terminal di server.

## 1. Siapkan website di aaPanel

1. Tambahkan domain website melalui menu **Website**.
2. Pilih PHP 8.3 atau lebih baru.
3. Buat database MySQL dan user database melalui menu **Database**.
4. Aktifkan SSL/HTTPS dan pastikan domain mengarah ke server.
5. Pastikan layanan GOWA sudah aktif, device WhatsApp sudah login, dan URL GOWA dapat diakses dari server.

## 2. Upload paket aplikasi

1. Unduh ZIP Customer Portal dari GitHub Releases.
2. Buka **Files** di aaPanel, masuk ke folder website, lalu upload dan ekstrak ZIP.
3. Atur Document Root website ke folder `public` di dalam folder aplikasi. Contoh: `/www/wwwroot/portal.domainanda.com/public`.
4. Pastikan folder `vendor` tersedia. Paket rilis sudah membawa dependency Composer produksi.

Jangan mengunggah file `.env`, database, session, cache, atau data dari instalasi lama ke paket instalasi baru.

## 3. Buka wizard

Akses `https://domain-anda/setup`. Wizard memeriksa:

- PHP minimal 8.3.
- Ekstensi wajib: `ctype`, `curl`, `fileinfo`, `intl`, `json`, `mbstring`, `mysqli`, dan `openssl`.
- Dependency Composer di `vendor/autoload.php`.
- Document Root ke folder `public`.
- Permission direktori `writable`.
- Pembatasan `open_basedir` untuk root aplikasi dan direktori temporary.

## 4. Perbaiki ekstensi PHP dari aaPanel

Jika wizard menampilkan ekstensi yang belum aktif:

1. Buka **App Store → Installed**.
2. Pilih PHP yang sedang digunakan website.
3. Buka **Settings → Install extensions**.
4. Pasang ekstensi yang disebutkan wizard.
5. Reload/restart PHP melalui aaPanel.
6. Kembali ke `/setup` dan muat ulang pemeriksaan.

Ekstensi PHP merupakan modul biner yang harus cocok dengan versi/ABI PHP. Karena itu, aplikasi tidak mengunduh atau memasang file `.so` dari request web; pemasangan dilakukan melalui antarmuka aaPanel, bukan SSH.

## 5. Perbaiki open_basedir

Jika wizard dapat dibuka dan tombol **Perbaiki open_basedir dari Web** tersedia, gunakan tombol tersebut. Sistem membuat backup `public/.user.ini`, lalu menambahkan root aplikasi, direktori temporary, dan path temporary upload (jika dikonfigurasi).

Jika PHP tidak dapat memuat aplikasi sama sekali karena pembatasan `open_basedir`, gunakan **aaPanel → Files**:

1. Buka folder `public`.
2. Edit atau buat file `.user.ini`.
3. Pastikan direktif `open_basedir` mengizinkan folder root aplikasi dan direktori temporary. Contoh (sesuaikan path):
   `open_basedir=/www/wwwroot/portal.domainanda.com/:/tmp/`
4. Jika aaPanel menetapkan nilai melalui konfigurasi PHP-FPM, perbaiki dari pengaturan website/PHP aaPanel.
5. Tunggu `user_ini.cache_ttl` atau reload PHP melalui aaPanel, lalu buka kembali `/setup`.

Wizard tidak mengubah konfigurasi PHP global atau mematikan pembatasan server secara luas. Jika file `.user.ini` dikunci/immutable atau nilai ditetapkan sebagai `php_admin_value`, perubahan harus dilakukan melalui aaPanel.

## 6. Konfigurasi aplikasi dan selesaikan instalasi

1. Isi URL aplikasi, host/port/nama database/user/password MySQL, serta URL dan kredensial Basic Auth GOWA dan Device ID.
2. Wizard menguji koneksi database dan status device GOWA sebelum menyimpan `.env`.
3. Jalankan migrasi database dari halaman setup.
4. Setelah semua pemeriksaan siap, buat akun Superadmin pertama.
5. Wizard dikunci setelah akun pertama berhasil dibuat.

## Catatan keamanan

- Jangan mengunggah `.env`, kredensial database/GOWA, atau data pengguna ke GitHub.
- Jangan arahkan Document Root ke folder root proyek; gunakan folder `public`.
- Jangan memberikan permission 777 ke seluruh proyek.
- Setup hanya untuk instalasi pertama. Setelah Superadmin dibuat, endpoint setup dialihkan ke halaman login admin.
- File `install.sh` tidak disertakan dalam paket rilis web; paket rilis tidak memerlukan SSH atau Composer di server.
