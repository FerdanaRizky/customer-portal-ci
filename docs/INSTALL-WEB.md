# Instalasi aaPanel

## Persiapan
1. Buat website/domain di aaPanel dan arahkan DNS ke server.
2. Upload dan ekstrak ZIP release ke root aplikasi, misalnya `/www/wwwroot/domain-anda`.
3. Pastikan PHP 8.3+ dipilih untuk website dan ekstensi `ctype`, `curl`, `fileinfo`, `intl`, `json`, `mbstring`, `mysqli`, dan `openssl` aktif.
4. Buat database MySQL beserta user melalui aaPanel dan aktifkan SSL.

## Konfigurasi Nginx otomatis
Nginx virtual host berada di area sistem dan hanya dapat diubah oleh root. Setelah paket diekstrak, jalankan satu perintah berikut dari Terminal aaPanel (ganti domain dan path aplikasi):

```bash
cd /www/wwwroot/domain-anda
bash scripts/configure-aapanel-nginx.sh domain-anda
```

Helper akan memastikan vhost aaPanel untuk domain tersedia, mengatur Document Root ke folder `public`, dan memasang aturan rewrite CodeIgniter. Sebelum perubahan, helper membuat backup, menjalankan `nginx -t`, lalu reload hanya jika valid. Jika validasi atau reload gagal, file vhost dipulihkan dari backup. Jangan jalankan helper sebagai user PHP-FPM.

## Wizard browser
1. Buka `https://domain-anda/setup`.
2. Entry point menjalankan preflight open_basedir sebelum Composer dimuat. Jika pembatasan berasal dari `public/.user.ini` dan file dapat ditulis oleh PHP-FPM, sistem otomatis menambahkan root proyek dan temporary directory ke allow-list, mempertahankan directive lain, lalu memeriksa ulang setelah cache PHP-FPM.
3. Jika pembatasan ditetapkan sebagai nilai PHP-FPM pool/server atau file tidak dapat ditulis, halaman preflight menjelaskan bahwa aturan tersebut tidak dapat diubah oleh aplikasi.
4. Selesaikan pemeriksaan PHP, ekstensi, permission, Document Root, Composer, encryption key, MySQL, tabel dan GOWA.
5. Isi URL aplikasi, database MySQL, URL GOWA, Basic Auth dan Device ID.
6. Jalankan migrasi dari halaman setup, kemudian buat akun Superadmin.

## Catatan
- Paket menyertakan `vendor/`; tidak perlu Composer atau Node.js di server.
- Ekstensi PHP yang belum tersedia tetap dipasang melalui App Store aaPanel.
- Jangan menggunakan permission 777.
- Jangan membagikan `.env`, password database, Basic Auth GOWA, atau password Superadmin.
