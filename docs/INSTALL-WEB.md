# Instalasi via Browser (aaPanel)

## Persiapan server
1. Buat website di aaPanel. Site Directory menunjuk root proyek dan Running Directory/Document Root diarahkan ke folder `public` sesuai pengaturan virtual host.
2. Pilih PHP 8.3 atau lebih baru dan aktifkan ekstensi `ctype`, `curl`, `fileinfo`, `intl`, `json`, `mbstring`, `mysqli`, dan `openssl` pada PHP-FPM website.
3. Buat database MySQL serta user melalui aaPanel dan aktifkan SSL.
4. Upload dan ekstrak paket ZIP release aaPanel di root proyek. Paket mencakup `vendor/`; tidak perlu Composer, Node.js, atau `install.sh` di server.

## Wizard browser
1. Buka `https://domain-anda/setup`.
2. Entry point menjalankan preflight open_basedir sebelum Composer dimuat. Jika pembatasan berasal dari `public/.user.ini` dan file dapat ditulis oleh PHP-FPM, sistem otomatis menambahkan root proyek dan temporary directory ke allow-list, mempertahankan directive lain, lalu memuat ulang pemeriksaan setelah cache PHP-FPM.
3. Jika pembatasan ditetapkan sebagai nilai PHP-FPM pool/server atau file tidak dapat ditulis, halaman preflight menjelaskan bahwa aturan tersebut tidak dapat diubah oleh aplikasi. Ini adalah batas keamanan PHP, bukan error aplikasi.
4. Selesaikan pemeriksaan PHP, ekstensi, permission, Document Root, Composer, encryption key, MySQL, tabel dan GOWA.
5. Isi URL aplikasi, database MySQL, URL GOWA, Basic Auth dan Device ID. Wizard memeriksa koneksi MySQL dan status login GOWA sebelum menyimpan `.env`.
6. Jalankan migrasi dari halaman setup. Migrasi CodeIgniter tidak menghapus tabel atau data yang ada.
7. Buat akun Superadmin. Setelah akun pertama berhasil dibuat, wizard terkunci dan mengarahkan pengunjung ke login admin.

## Catatan
- Instalasi aplikasi dilakukan melalui browser. Modul ekstensi PHP yang belum tersedia tetap harus dipasang lewat App Store aaPanel.
- Jangan menggunakan permission 777. Berikan akses tulis hanya kepada worker PHP pada direktori yang memerlukannya.
- Jangan membagikan `.env`, password database, Basic Auth GOWA, atau password Superadmin.
