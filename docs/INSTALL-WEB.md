# Instalasi via Browser (aaPanel)

## Persiapan server
1. Buat website di aaPanel. Site Directory menunjuk root proyek dan Running Directory/Document Root diarahkan ke folder `public` sesuai pengaturan virtual host.
2. Pilih PHP 8.3 atau lebih baru dan aktifkan ekstensi `ctype`, `curl`, `fileinfo`, `intl`, `json`, `mbstring`, `mysqli`, dan `openssl` pada PHP-FPM website.
3. Buat database MySQL serta user melalui aaPanel dan aktifkan SSL.
4. Upload dan ekstrak paket ZIP release aaPanel di root proyek. Paket mencakup `vendor/`; tidak perlu Composer, Node.js, atau `install.sh` di server.

## Wizard browser
1. Buka `https://domain-anda/setup`.
2. Selesaikan pemeriksaan PHP, ekstensi, open_basedir, permission, Document Root, Composer, encryption key, MySQL, tabel dan GOWA.
3. Jika open_basedir membatasi akses, tombol perbaikan menambahkan root proyek dan direktori temporary ke `public/.user.ini`; file lama dicadangkan terlebih dahulu. Bila tidak dapat ditulis atau kebijakan ditetapkan oleh PHP-FPM, ubah melalui aaPanel.
4. Isi URL aplikasi, database MySQL, URL GOWA, Basic Auth dan Device ID. Wizard memeriksa koneksi MySQL dan status login GOWA sebelum menyimpan `.env`.
5. Jalankan migrasi dari halaman setup. Migrasi CodeIgniter tidak menghapus tabel atau data yang ada.
6. Buat akun Superadmin. Setelah akun pertama berhasil dibuat, wizard terkunci dan mengarahkan pengunjung ke login admin.

## Catatan
- Instalasi aplikasi dilakukan melalui browser. Modul ekstensi PHP yang belum tersedia tetap harus dipasang lewat App Store aaPanel.
- Jangan menggunakan permission 777. Berikan akses tulis hanya kepada worker PHP pada direktori yang memerlukannya.
- Jangan membagikan `.env`, password database, Basic Auth GOWA, atau password Superadmin.
- Bila CodeIgniter belum dapat dimuat karena batas PHP/open_basedir yang sangat ketat, perbaiki konfigurasi PHP website melalui aaPanel terlebih dahulu.
