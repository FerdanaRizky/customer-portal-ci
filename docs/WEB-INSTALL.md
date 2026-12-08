# Instalasi Customer Portal melalui aaPanel (tanpa SSH)

## Target instalasi

Alur instalasi yang didukung:

1. Buat website/domain di aaPanel.
2. Upload ZIP rilis melalui File Manager aaPanel ke direktori website.
3. Ekstrak ZIP langsung di direktori website.
4. Buka `https://domain-anda/setup` dan ikuti wizard.

Paket sudah menyertakan `vendor/`; server tidak perlu menjalankan Composer, Node.js, atau SSH.

## Pengaturan website aaPanel (penting untuk open_basedir)

Jangan jadikan folder `public/` sebagai **Site Directory**. Folder proyek harus menjadi Site Directory, sedangkan `public` dipilih sebagai **Running Directory**.

Contoh jika domain `cust.pesonawifi.my.id`:

| Pengaturan aaPanel | Nilai |
|---|---|
| Site Directory | `/www/wwwroot/cust.pesonawifi.my.id` |
| Running Directory | `/public` |
| Document Root efektif | `/www/wwwroot/cust.pesonawifi.my.id/public` |

Dengan susunan ini, PHP dapat membaca `vendor/`, `app/`, `.env`, dan `writable/` di bawah Site Directory, sementara web root tetap hanya `public/`. Ini menghindari kasus `open_basedir` yang hanya mengizinkan `public/` dan `/tmp/`.

**Jangan** mengubah Document Root menjadi folder proyek tanpa Running Directory `/public`, karena itu dapat mengekspos file konfigurasi dan source aplikasi.

## Langkah instalasi

1. Buka tab **Actions** pada repository dan jalankan workflow **Build Web Installer Release**.
2. Setelah workflow berhasil, buka **Releases** dan unduh `customer-portal-X.Y.Z-aapanel.zip`.
3. Di aaPanel, buat website/domain dengan Site Directory di direktori proyek dan Running Directory `/public` seperti contoh di atas.
4. Pilih PHP 8.3 atau lebih baru.
5. Aktifkan ekstensi PHP: `curl`, `ctype`, `fileinfo`, `intl`, `mbstring`, `mysqli`, dan `openssl`.
6. Buat database MySQL dan user database melalui menu Database aaPanel.
7. Upload ZIP melalui File Manager ke **Site Directory** (folder proyek), lalu ekstrak di sana. Pastikan hasil ekstraksi memiliki `app/`, `public/`, `vendor/`, dan `writable/` pada tingkat yang sama.
8. Pastikan PHP-FPM dapat membaca source aplikasi dan menulis file `.env`, serta direktori `writable/` dan `public/uploads/`. Gunakan pengaturan permission aaPanel; jangan menggunakan permission 777.
9. Pastikan layanan GOWA sudah berjalan, Basic Auth benar, dan device WhatsApp sudah login.
10. Buka `https://domain-anda/setup`, isi konfigurasi aplikasi, uji koneksi, jalankan migrasi, lalu buat akun Superadmin.

## Rewrite URL

Gunakan preset rewrite CodeIgniter 4 jika tersedia pada aaPanel. Jika tidak tersedia, konfigurasi Nginx website harus meneruskan URL yang bukan file/folder ke `/index.php?$query_string`. Ini adalah konfigurasi virtual host Nginx yang dikelola aaPanel, bukan file yang bisa diterapkan oleh ZIP secara otomatis. Jangan membuat blok `server` atau `location /` duplikat.

## Batasan yang memang membutuhkan aaPanel

Wizard web tidak menjalankan shell, Composer, APT, atau mengubah konfigurasi Nginx/PHP-FPM. Karena itu pembuatan website, Site Directory/Running Directory, pemilihan versi PHP, aktivasi ekstensi, pembuatan database/user, SSL, dan permission awal tetap dilakukan melalui antarmuka aaPanel. Setelah website dibuat dengan struktur direktori di atas, instalasi aplikasi berikutnya dilakukan melalui File Manager dan browser tanpa SSH.

## Isi paket

- Source aplikasi dan file konfigurasi contoh.
- `vendor/` berisi dependency Composer produksi.
- Skrip aplikasi yang dibutuhkan saat runtime.

Paket tidak menyertakan `.env`, database, log, session, cache, maupun file upload. Jangan menghapus atau menimpa data aplikasi yang sudah berjalan saat melakukan instalasi atau pembaruan.
