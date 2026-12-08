# Instalasi Customer Portal melalui aaPanel (tanpa SSH)

## Paket instalasi

Paket ZIP rilis dibuat oleh GitHub Actions dan sudah menyertakan folder `vendor/` hasil `composer install --no-dev`. Tidak perlu menjalankan Composer di server.

1. Buka tab **Actions** pada repository dan jalankan workflow **Build Web Installer Release**.
2. Setelah workflow berhasil, buka **Releases** dan unduh file `customer-portal-X.Y.Z-aapanel.zip`.
3. Di aaPanel, buat website/domain dan pilih PHP 8.3 atau lebih baru.
4. Aktifkan ekstensi PHP: `curl`, `ctype`, `fileinfo`, `intl`, `mbstring`, `mysqli`, dan `openssl`.
5. Buat database MySQL dan user database melalui menu Database aaPanel.
6. Upload ZIP melalui File Manager aaPanel ke direktori aplikasi, lalu ekstrak.
7. Atur Document Root website ke folder `public` di dalam direktori aplikasi.
8. Pastikan PHP-FPM dapat membaca file aplikasi dan menulis file `.env`, serta direktori `writable/` dan `public/uploads/`.
9. Pastikan layanan GOWA sudah berjalan, Basic Auth benar, dan device WhatsApp sudah login.
10. Buka `https://domain-anda/setup`, isi konfigurasi aplikasi, uji koneksi, jalankan migrasi, lalu buat akun Superadmin.

## Batasan yang memang membutuhkan aaPanel

Wizard web tidak menjalankan shell, Composer, APT, atau mengubah konfigurasi Nginx/PHP-FPM. Karena itu pembuatan website, pemilihan versi PHP, aktivasi ekstensi, pembuatan database/user, SSL, dan permission awal tetap dilakukan melalui antarmuka aaPanel. Langkah-langkah tersebut tidak membutuhkan SSH.

## Isi paket

- Source aplikasi dan file konfigurasi contoh.
- `vendor/` berisi dependency Composer produksi.
- Skrip aplikasi yang dibutuhkan saat runtime.

Paket tidak menyertakan `.env`, database, log, session, cache, maupun file upload. Jangan menghapus atau menimpa data aplikasi yang sudah berjalan saat melakukan instalasi atau pembaruan.
