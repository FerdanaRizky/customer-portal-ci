# Customer Portal Version History

## v2.2.35 — Prioritas status koneksi ONT pada warna marker

- **Tanggal:** 13 Desember 2026
- **Perbaikan:** Logika warna marker dan status popup menggunakan sumber status koneksi yang sama, dengan normalisasi huruf kecil dan fallback ke status GenieACS pada node.
- **Status marker:** ONT tidak ditemukan dan offline ditampilkan merah; ACS tidak tersedia atau perangkat belum terhubung ditampilkan abu-abu; status tidak diketahui juga abu-abu. Hanya ONT yang terkonfirmasi online yang menggunakan warna RX Power (Excellent/Fair/Poor).
- **Pencegahan:** Nilai RX Power lama/tersimpan tidak dapat membuat ONT offline atau tidak ditemukan terlihat hijau.
- **Batas perubahan:** Hanya logika status Network Map dan informasi versi; layout, data, serta README.md tidak diubah.
- **Versi aplikasi:** `APP_VERSION=2.2.35`


## v2.2.34 — Sinkronisasi warna marker ONT dengan status GenieACS

- **Tanggal:** 13 Desember 2026
- **Penyebab:** Marker ONT masih mengikuti RX Power sehingga tetap hijau walaupun perangkat berstatus "Tidak ditemukan" di GenieACS.
- **Perbaikan:** Status GenieACS menjadi prioritas warna marker. ONT tidak ditemukan atau offline ditampilkan merah; ACS tidak tersedia ditampilkan abu-abu; ONT online mengikuti warna kualitas RX Power (Excellent/Fair/Poor/Data RX belum tersedia).
- **Tooltip marker:** Menampilkan status koneksi beserta nilai RX Power agar status aktual dan kualitas sinyal tidak tertukar.
- **Batas perubahan:** Hanya logika status/warna marker pada Network Map dan informasi versi; tidak mengubah layout, data perangkat, pengaturan peta, atau README.md.
- **Versi aplikasi:** `APP_VERSION=2.2.34`

## v2.2.33 — Perbaikan permission folder upload logo aaPanel

- **Tanggal:** 12 Desember 2026
- **Penyebab:** Folder `public/uploads/` yang sudah ada dapat memiliki owner/permission yang tidak mengizinkan PHP-FPM memindahkan file logo, meskipun ekstensi `fileinfo` dan batas upload sudah benar.
- **Perbaikan helper aaPanel:** Helper membuat folder `public/uploads/` bila belum tersedia, menetapkan owner ke user/group PHP-FPM, menerapkan permission terbatas `775`, lalu menguji operasi tulis nyata sebagai user PHP-FPM.
- **Perbaikan endpoint:** Endpoint upload logo memeriksa kemampuan tulis folder dan menangani kegagalan pemindahan file dengan pencatatan log serta respons JSON yang jelas, bukan membiarkan exception menjadi HTTP 500 generik.
- **Batas perubahan:** Tidak mengubah layout, tema, file README, atau permission seluruh root aplikasi.
- **Versi aplikasi:** `APP_VERSION=2.2.33`
- **Rilis:** Build paket aaPanel dan publikasi GitHub Release dijalankan dari commit ini.
- **Validasi:** Sintaks handler upload diperiksa ulang setelah koreksi kompatibilitas PHP.

## v2.2.32 — Validasi permission aaPanel menggunakan uji tulis nyata

- **Tanggal:** 11 Desember 2026
- **Penyebab:** Pada server aaPanel, `test -w`/faccessat mengembalikan status tidak dapat ditulis walaupun proses PHP-FPM berhasil membuat file di direktori melalui operasi filesystem biasa.
- **Perbaikan:** Helper `configure-aapanel-nginx.sh` tidak lagi mengandalkan `test -w` untuk memvalidasi root aplikasi dan `writable/`. Validasi dilakukan dengan membuat lalu menghapus file sementara menggunakan identitas worker PHP-FPM.
- **Keamanan:** File uji dihapus langsung setelah dibuat; owner root aplikasi tidak diubah, permission tidak dibuka untuk semua user, dan validasi akses Nginx tetap dilakukan.
- **README:** Tidak diubah.
- **Versi aplikasi:** `APP_VERSION=2.2.32`

## v2.2.31 — Perbaikan permission Nginx dan PHP-FPM aaPanel

- **Tanggal:** 11 Desember 2026
- **Deteksi user terpisah:** Helper mendeteksi user worker Nginx dari konfigurasi/proses Nginx dan user worker PHP-FPM secara terpisah; tidak lagi mengasumsikan keduanya selalu sama.
- **ACL terarah:** Jika utilitas ACL belum tersedia, helper memasang paket `acl` pada sistem berbasis APT. Nginx hanya mendapat izin traverse pada root aplikasi serta read/traverse pada `public/`; PHP-FPM mendapat izin tulis root aplikasi untuk membuat `.env`.
- **Keamanan:** Tidak lagi mengganti owner root aplikasi menjadi user PHP-FPM dan tidak memakai permission `777`. File `.env` tetap dibatasi ke owner PHP-FPM dengan mode `640`; direktori `writable/` tetap dikelola khusus untuk PHP-FPM.
- **Validasi sebelum reload:** Helper menguji akses nyata menggunakan identitas Nginx dan PHP-FPM sebelum menjalankan validasi dan reload Nginx. Jika akses gagal, proses berhenti dengan pesan penyebab.
- **README:** Tidak diubah.
- **Versi aplikasi:** `APP_VERSION=2.2.31`

## v2.2.30 — Lebar halaman Setup responsif untuk desktop

- **Tanggal:** 11 Desember 2026
- **Desktop:** Area utama Setup diperlebar hingga maksimum 1280px agar tidak tampil seperti tampilan mobile pada monitor desktop.
- **Responsif:** Lebar mengikuti viewport dengan padding adaptif; tampilan HP tetap menggunakan lebar penuh yang tersedia dan padding ringkas.
- **Tata letak lain:** Kartu, formulir, grid pemeriksaan tiga kolom, warna, tombol, dan alur setup tetap dipertahankan.
- **Versi aplikasi:** `APP_VERSION=2.2.30`


## v2.2.29 — Pemeriksaan Setup dalam tiga kolom responsif

- **Tanggal:** 11 Desember 2026
- **Daftar pemeriksaan:** Item pemeriksaan instalasi ditampilkan dalam tiga kolom pada layar lebar agar halaman Setup lebih ringkas.
- **Responsif:** Tablet menggunakan dua kolom dan layar HP satu kolom agar label, detail, dan status tetap terbaca.
- **Batas perubahan:** Form konfigurasi, kartu, warna, tombol migrasi, alur setup, dan layout bagian lain tetap dipertahankan.
- **Versi aplikasi:** `APP_VERSION=2.2.29`


## v2.2.28 — Permission root aplikasi otomatis untuk penyimpanan .env

- **Tanggal:** 11 Desember 2026
- **Permission root aplikasi:** Helper aaPanel mendeteksi user dan group worker PHP-FPM, lalu mengatur folder root aplikasi menjadi milik user/group tersebut dengan permission 750. Tidak menggunakan permission 777.
- **File .env:** Jika sudah tersedia, helper mengatur owner PHP-FPM dan permission 640 agar dapat dibaca aplikasi tetapi tidak dapat diakses pengguna lain.
- **Pemeriksaan Setup:** Halaman Setup kini memeriksa kemampuan PHP-FPM membuat atau membaca .env dan menampilkan instruksi menjalankan helper jika permission belum sesuai.
- **Direktori writable:** Permission writable CodeIgniter tetap ditangani terpisah seperti sebelumnya.
- **Fileinfo:** Pemasangan melalui installer ekstensi bawaan aaPanel telah dikonfirmasi berhasil pada server.
- **Versi aplikasi:** `APP_VERSION=2.2.28`


## v2.2.27 — Footer copyright dan versi pada halaman Setup

- **Tanggal:** 11 Desember 2026
- **Footer Setup:** Menampilkan copyright Pesona Data Media dan nomor versi aplikasi pada bagian bawah halaman setup awal.
- **Sumber versi:** Footer mengambil nilai langsung dari konstanta `APP_VERSION`, sehingga selalu mengikuti versi aplikasi dan tidak perlu diperbarui manual pada view.
- **Tampilan:** Footer responsif dan mengikuti tema gelap halaman Setup tanpa mengubah alur pemeriksaan, migrasi, atau pembuatan superadmin.
- **Versi aplikasi:** `APP_VERSION=2.2.27`


## v2.2.26 — Instalasi fileinfo otomatis melalui installer aaPanel

- **Tanggal:** 11 Desember 2026
- **Installer bawaan aaPanel:** Helper PHP mendeteksi dan menjalankan `/www/server/panel/install/fileinfo.sh install <versi>` untuk memasang ekstensi `fileinfo` pada versi PHP website.
- **Tanpa rebuild PHP:** Installer aaPanel membangun ekstensi fileinfo saja. Helper memeriksa keberadaan `fileinfo.so` sebelum melanjutkan aktivasi dan reload PHP-FPM.
- **Fallback aman:** Jika installer aaPanel tidak tersedia atau gagal menghasilkan modul, helper melanjutkan pemeriksaan source ekstensi mandiri dan menampilkan diagnostik bila prasyarat tidak terpenuhi.
- **Versi aplikasi:** `APP_VERSION=2.2.26`

## v2.2.25 — Petunjuk setup menggunakan satu helper aaPanel

- **Tanggal:** 11 Desember 2026
- **Perintah tunggal:** Petunjuk saat ekstensi `fileinfo` belum aktif kini menampilkan `configure-aapanel-nginx.sh DOMAIN` sebagai satu-satunya perintah helper. Helper utama menjalankan konfigurasi Nginx, `open_basedir`, permission, dan meneruskan proses ke helper PHP.
- **Panduan fallback:** Petunjuk App Store tetap tersedia jika pemasangan ekstensi otomatis tidak dapat dilakukan; helper PHP khusus tidak lagi ditampilkan sebagai perintah terpisah.
- **Versi aplikasi:** `APP_VERSION=2.2.25`

## v2.2.24 — Pemasangan fileinfo otomatis dalam satu perintah aaPanel

- **Tanggal:** 11 Desember 2026
- **Satu perintah:** Helper Nginx tetap memanggil helper PHP sehingga konfigurasi Nginx, `open_basedir`, permission, dan penanganan ekstensi fileinfo berjalan dalam satu eksekusi.
- **Source PHP cocok:** Jika source PHP aaPanel tidak tersedia dan versi runtime tepat PHP 8.4.28, helper mengambil source resmi PHP 8.4.28, memverifikasi SHA-256, lalu membangun ekstensi `fileinfo` saja menggunakan `phpize`, `php-config`, `autoconf`, compiler, dan make dari lingkungan server.
- **Tanpa rebuild PHP:** Tidak menjalankan installer PHP aaPanel, tidak mengganti binary PHP, dan tidak membangun ulang keseluruhan PHP. Versi lain yang source cocoknya belum dipetakan tetap menggunakan instruksi aman App Store.
- **Versi aplikasi:** `APP_VERSION=2.2.24`

## v2.2.23 — Diagnostik fileinfo untuk build PHP aaPanel

- **Tanggal:** 11 Desember 2026
- **Deteksi build:** Helper mengenali konfigurasi PHP yang menggunakan `--disable-fileinfo` dan membedakan kondisi source ekstensi tidak tersedia dari build tools yang tidak lengkap.
- **Instruksi pemasangan:** Pesan error menampilkan status `phpize` dan `php-config`, serta langkah memasang ekstensi `fileinfo` saja melalui App Store aaPanel.
- **Batas perubahan:** Tidak menjalankan rebuild, upgrade, atau instalasi ulang PHP; helper tidak mengunduh binary ekstensi dari sumber yang tidak cocok.
- **Versi aplikasi:** `APP_VERSION=2.2.23`

## v2.2.22 — Aktivasi fileinfo terpisah tanpa rebuild PHP

- **Tanggal:** 11 Desember 2026
- **Aktivasi ekstensi:** Helper aaPanel hanya mengaktifkan atau memasang ekstensi `fileinfo` untuk PHP website yang terdeteksi; tidak menjalankan rebuild, upgrade, atau instalasi ulang PHP.
- **Urutan konfigurasi:** Konfigurasi Nginx dan `open_basedir` tetap diterapkan meskipun ekstensi fileinfo belum dapat dipasang otomatis karena source/build tools tidak tersedia.
- **Kegagalan aman:** Jika fileinfo belum tersedia dan tidak dapat dikompilasi sebagai ekstensi mandiri, helper memberikan instruksi pemasangan ekstensi fileinfo melalui aaPanel tanpa mengubah build PHP.
- **Versi aplikasi:** `APP_VERSION=2.2.22`

## v2.2.21 — Instalasi fileinfo tanpa rebuild seluruh PHP

- **Tanggal:** 11 Desember 2026
- **Pemasangan ekstensi:** Helper aaPanel tidak lagi menawarkan atau menjalankan rebuild seluruh PHP. Jika modul fileinfo sudah tersedia pada folder build aaPanel, helper memasangnya ke extension_dir dan mengaktifkannya pada konfigurasi PHP yang sesuai.
- **Kompilasi terbatas:** Jika source fileinfo dan phpize/php-config aaPanel tersedia, helper hanya mengompilasi ekstensi fileinfo dengan satu job. Jika prasyarat tidak tersedia, helper berhenti tanpa mengubah build PHP dan menampilkan instruksi pemasangan melalui App Store aaPanel.
- **Wizard Setup:** Jika fileinfo belum aktif pada PHP-FPM website, halaman Setup menampilkan langkah pemasangan spesifik, tautan dokumentasi resmi aaPanel, dan perintah helper yang dapat disalin. Status hanya dianggap siap setelah PHP-FPM website memuat ekstensi.
- **Ekstensi lain:** Setup menampilkan daftar ekstensi lain yang kurang beserta jalur pemasangannya melalui pengelola ekstensi PHP aaPanel.
- **Keamanan:** Tidak ada rebuild PHP otomatis, tidak ada unduhan modul .so dari sumber pihak ketiga, dan konfigurasi PHP dicadangkan sebelum diubah.
- **Versi aplikasi:** `APP_VERSION=2.2.21`

## v2.2.20 — Otomatisasi ekstensi PHP aaPanel saat instalasi

- **Tanggal:** 11 Desember 2026
- **Deteksi PHP website:** Helper membaca versi PHP-FPM langsung dari konfigurasi vhost, bukan memilih PHP CLI secara acak.
- **Aktivasi fileinfo:** Helper membaca konfigurasi PHP-FPM dan PHP CLI secara terpisah. Jika modul sudah tersedia, helper mengaktifkannya pada `php.ini` PHP-FPM (serta `php-cli.ini` bila ada), mencadangkan file konfigurasi, lalu me-reload PHP-FPM versi website. Status CLI tidak dianggap sebagai bukti bahwa modul sudah aktif pada website.
- **Rebuild dengan persetujuan:** Jika fileinfo tidak tersedia karena build PHP menonaktifkannya, helper meminta konfirmasi eksplisit dengan mengetik `REBUILD`, memeriksa memori tersedia, lalu menggunakan installer resmi aaPanel dengan opsi fileinfo aktif. Tanpa persetujuan, proses berhenti tanpa mengubah build PHP.
- **Keamanan:** Tidak memasang paket PHP APT ke PHP aaPanel; konfigurasi php.ini dicadangkan sebelum perubahan.
- **Versi aplikasi:** `APP_VERSION=2.2.20`


## v2.2.19 — Penguatan instalasi ulang dan validasi paket aaPanel

- **Tanggal:** 11 Desember 2026
- **Helper Nginx transaksional:** Helper memvalidasi argumen, memeriksa Document Root dan aturan `try_files` yang benar-benar tertulis, serta memulihkan vhost otomatis jika proses konfigurasi, validasi, atau reload gagal.
- **Konsistensi instalasi:** Installer CLI kini menggunakan helper aaPanel resmi yang sama dengan paket ZIP sehingga pengaturan rewrite, open_basedir, dan permission `writable/` tidak memiliki dua implementasi yang berbeda.
- **Validasi paket rilis:** Workflow build memeriksa file inti wizard, helper aaPanel, template error CodeIgniter, direktori runtime, kelengkapan ZIP, dan memastikan `.env` tidak ikut terdistribusi.
- **Versi aplikasi:** `APP_VERSION=2.2.19`

## v2.2.18 — Perbaikan helper Nginx dan permission instalasi aaPanel

- **Tanggal:** 11 Desember 2026
- **Perbaikan rewrite:** Helper sekarang benar-benar menerapkan hasil perubahan file sementara ke virtual host Nginx. Sebelumnya helper hanya memodifikasi file sementara sehingga file rewrite tetap kosong meskipun proses melaporkan berhasil.
- **Permission runtime:** Helper mendeteksi user worker PHP-FPM dan menyiapkan kepemilikan serta permission direktori `writable/` agar CodeIgniter dapat membuat cache, session, dan log.
- **Keamanan:** Backup vhost tetap dibuat sebelum perubahan; validasi konfigurasi Nginx tetap dijalankan sebelum reload dan konfigurasi dipulihkan jika validasi gagal.
- **Versi aplikasi:** `APP_VERSION=2.2.18`

## v2.2.17 — Diagnostik dan panduan perbaikan instalasi aaPanel

- **Tanggal:** 11 Desember 2026
- **Perbaikan wizard:** Jika `open_basedir` menghalangi folder proyek atau `.user.ini` tidak dapat ditulis PHP-FPM (termasuk karena atribut immutable aaPanel), halaman preflight sekarang menampilkan perintah root yang tepat untuk menjalankan helper resmi.
- **Perbaikan URL setup:** Instruksi mengarahkan pengguna menjalankan helper Nginx yang sekaligus memperbaiki Document Root, rewrite CodeIgniter, dan allow-list `open_basedir`; tidak lagi hanya menampilkan pesan bahwa PHP-FPM tidak bisa menulis file.
- **Keamanan:** Wizard tidak mencoba mengubah konfigurasi pool PHP-FPM atau menonaktifkan perlindungan immutable dari proses web. Perubahan tetap dilakukan oleh helper CLI sebagai root.
- **Versi aplikasi:** `APP_VERSION=2.2.17`

## v2.2.16 — Otomatisasi konfigurasi awal aaPanel

- **Tanggal:** 11 Desember 2026
- **Perbaikan instalasi aaPanel:** Menambahkan helper root untuk menyiapkan `open_basedir` pada `.user.ini` website dan folder `public`, termasuk menangani atribut immutable yang biasa dipasang aaPanel.
- **Konfigurasi web:** Helper konfigurasi Nginx kini sekaligus mengatur Document Root ke `public`, rewrite CodeIgniter, dan allow-list `open_basedir`; konfigurasi lama dicadangkan/dipertahankan dan Nginx diuji sebelum reload.
- **Panduan:** README diperbarui agar instalasi baru cukup menjalankan satu perintah konfigurasi otomatis setelah website dibuat dan ZIP diekstrak.
- **Versi aplikasi:** `APP_VERSION=2.2.16`

## v2.2.15 — Penyempurnaan wizard instalasi dan tampilan aplikasi

- **Tanggal:** 10 Desember 2026
- **Setup bertahap:** Form konfigurasi awal dipisah menjadi tahap Database, WhatsApp GOWA, dan Simpan. Tahap terakhir tetap dapat dibuka kembali jika pemeriksaan gagal; posisi tahap dipertahankan saat halaman kembali setelah validasi.
- **Form:** Menambahkan tombol intip password pada kolom password setup dan form admin, serta tanda bintang merah pada label kolom wajib.
- **Akses admin:** Panjang minimum token/path akses login admin diturunkan dari 12 menjadi 8 karakter; batas maksimum tetap 64 karakter.
- **Pengaturan:** Menghapus kartu Update Aplikasi dari menu Pengaturan.
- **Footer:** Menampilkan copyright Pesona Data Media dan versi aplikasi di bagian bawah halaman admin.
- **Versi aplikasi:** `APP_VERSION=2.2.15`


## v2.2.14 — Base URL otomatis mengikuti domain instalasi

- **Tanggal:** 10 Desember 2026
- **Perbaikan:** Konfigurasi App mengutamakan \`app.baseURL\` dari \`.env\`. Jika belum tersedia pada instalasi baru, URL dibentuk dari host dan skema request yang tervalidasi.
- **Instalasi aaPanel:** Wizard \`/setup\` dan redirect terkait tidak lagi memakai URL bawaan \`http://localhost:8080/\` ketika diakses melalui domain server.
- **Keamanan:** Nilai Host diperiksa sebelum digunakan; host tidak valid kembali ke localhost. URL eksplisit dari \`.env\` tetap menjadi sumber utama setelah wizard menyimpan konfigurasi.
- **Rilis:** Build dan publikasi release dijalankan otomatis untuk commit yang pesannya memuat marker \`[release]\`.
- **Versi aplikasi:** \`APP_VERSION=2.2.14\`

## v2.2.13 — Konfigurasi Nginx aaPanel untuk URL Rewrite

- **Tanggal:** 10 Desember 2026
- **Perbaikan:** Menambahkan helper root-only untuk mengatur Document Root ke `public/` dan memasang `try_files` CodeIgniter pada virtual host Nginx aaPanel.
- **Keamanan:** Helper hanya mengubah vhost yang cocok dengan domain, membuat backup sebelum perubahan, menguji konfigurasi dengan `nginx -t`, dan memulihkan backup jika validasi atau reload gagal.
- **Paket aaPanel:** Menyertakan `scripts/configure-aapanel-nginx.sh`. Helper dijalankan satu kali dari Terminal aaPanel setelah paket diekstrak; wizard web tetap menangani konfigurasi database, GOWA, migrasi, dan Superadmin.
- **Batasan:** Konfigurasi Nginx membutuhkan hak root sehingga tidak dijalankan dari PHP-FPM/browser. Website/domain harus sudah dibuat di aaPanel.
- **Versi aplikasi:** `APP_VERSION=2.2.13`


## v2.2.12 — Preflight open_basedir sebelum Composer

- **Tanggal:** 10 Desember 2026
- **Perubahan:** Pemeriksaan open_basedir dijalankan dari entry point publik sebelum Composer dan CodeIgniter dimuat.
- **Perbaikan otomatis:** Jika folder proyek terhalang dan PHP-FPM dapat menulis `public/.user.ini`, preflight mencadangkan konfigurasi yang ada secara implisit dengan mempertahankan directive lain, menambahkan root proyek ke allow-list, lalu menunggu cache PHP-FPM dan memeriksa ulang.
- **Fallback aman:** Jika konfigurasi tidak dapat diubah atau open_basedir dikunci pada level pool/server, tampilkan halaman diagnostik yang menjelaskan penyebab; aplikasi tidak mencoba melewati batas keamanan server.
- **Paket aaPanel:** Memuat preflight agar wizard tidak fatal sebelum Composer.
- **Versi aplikasi:** `APP_VERSION=2.2.12`

## v2.2.11 — Wizard instalasi browser dan diagnostik server

- **Tanggal:** 10 Desember 2026
- **Perubahan:** Wizard setup memeriksa PHP 8.3+, ekstensi PHP, open_basedir, permission, Document Root, dependency Composer, encryption key, koneksi MySQL, tabel, dan konfigurasi GOWA.
- **Instalasi:** Konfigurasi database/GOWA, migrasi, serta pembuatan Superadmin dilakukan dari browser. Wizard dikunci setelah Superadmin pertama dibuat.
- **Paket aaPanel:** ZIP menyertakan dependency Composer produksi dan tidak menyertakan `install.sh`. Build menghasilkan artifact untuk diperiksa sebelum publikasi release.
- **Keamanan:** Kredensial rahasia tidak dipertahankan sebagai input flash. Perbaikan open_basedir mencadangkan `.user.ini`.
- **Versi aplikasi:** `APP_VERSION=2.2.11`

## v2.2.10 — Penyesuaian paket instalasi aaPanel dan open_basedir

- **Tanggal:** 9 Desember 2026
- **Perubahan:** Panduan dan catatan paket ZIP menetapkan Site Directory ke root proyek serta Running Directory ke `/public`.
- **Perbaikan instalasi:** Menghindari pembatasan `open_basedir` yang hanya mengizinkan folder `public/` sehingga Composer `vendor/autoload.php` gagal dimuat.
- **Catatan:** Website, PHP, ekstensi, database, SSL, permission, dan rewrite tetap disiapkan melalui aaPanel. Paket tidak mengubah konfigurasi virtual host panel.
- **Versi aplikasi:** `APP_VERSION=2.2.10`

# Customer Portal Version History

## v2.2.9 — Panduan instalasi utama tanpa SSH

- **Tanggal:** 9 Desember 2026
- **Perubahan:** README mengutamakan paket ZIP GitHub Releases, upload dan ekstraksi melalui aaPanel, serta konfigurasi `/setup` di browser.
- **Dokumentasi:** Metode `git clone` dan `bash install.sh` tetap tersedia sebagai alternatif manual; persyaratan PHP disesuaikan dengan PHP 8.3+.
- **Versi aplikasi:** `APP_VERSION=2.2.9`


## v2.2.8 — Paket distribusi aaPanel tanpa Composer di server

- **Tanggal rilis:** 9 Desember 2026
- **Ringkasan:** Menambahkan workflow GitHub Actions untuk membangun paket ZIP rilis dengan dependency Composer produksi di dalam `vendor/`, sehingga server tidak perlu menjalankan Composer atau SSH.
- **Validasi paket:** Composer manifest, instalasi dependency terkunci, keberadaan `vendor/autoload.php`, dan syntax PHP diperiksa sebelum paket diterbitkan.
- **Isi paket:** Source aplikasi dan vendor produksi. File `.env`, cache, log, session, uploads, serta direktori `.git` tidak disertakan.
- **Instalasi:** ZIP diunggah dan diekstrak melalui File Manager aaPanel; website, PHP, ekstensi, database, SSL, dan permission awal tetap disiapkan melalui aaPanel.
- **Versi aplikasi:** `APP_VERSION=2.2.8`

## v2.2.7 — Konfigurasi awal melalui web setup

- **Tanggal rilis:** 9 Desember 2026
- **Ringkasan:** Wizard `/setup` menerima URL aplikasi, kredensial MySQL, dan konfigurasi GOWA melalui browser. Koneksi database dan status device GOWA diuji sebelum file `.env` dibuat.
- **Keamanan:** Encryption key dibuat otomatis; `.env` ditulis atomik, permission dibatasi, dan file konfigurasi lama dicadangkan. Browser tidak menjalankan shell atau Composer.
- **Prasyarat:** Website/PHP dan ekstensi PHP, database beserta user, serta `vendor/autoload.php` harus tersedia dari aaPanel/paket aplikasi.
- **Versi aplikasi:** `APP_VERSION=2.2.7`

## v2.2.6 — Wizard pemeriksaan instalasi pertama

- **Tanggal rilis:** 9 Desember 2026
- **Ringkasan:** Halaman `/setup` kini menampilkan pemeriksaan ekstensi PHP, Composer, encryption key, koneksi MySQL, tabel inti, dan konfigurasi WhatsApp Gateway tanpa membocorkan kredensial.
- **Migrasi:** Menambahkan aksi migrasi CodeIgniter dari halaman setup. Migrasi menggunakan sistem migrasi aplikasi dan tidak menjalankan penghapusan tabel atau data.
- **Keamanan:** Pembuatan superadmin ditahan sampai dependency, encryption key, dan skema akun admin siap. Komponen tingkat server yang tidak aman dipasang melalui browser tetap diarahkan ke aaPanel atau installer CLI.
- **Versi aplikasi:** `APP_VERSION=2.2.6`

## v2.2.5 — Perbaikan status webhook Telegram setelah pemulihan

- **Tanggal rilis:** 8 Desember 2026
- **Ringkasan:** Aplikasi mencatat waktu update webhook terakhir yang berhasil diproses. Monitoring tidak lagi menampilkan error Telegram lama sebagai gangguan aktif apabila ada pemrosesan webhook yang berhasil setelah waktu error tersebut.
- **Keamanan dan perilaku:** Tidak mengubah token, URL webhook, secret header, atau antrean Telegram. Error baru tetap ditampilkan sebagai warning sampai ada update berikutnya yang berhasil diproses.
- **Versi aplikasi:** `APP_VERSION=2.2.5`

## v2.2.4 — Stabilitas koneksi Telegram melalui IPv4

- **Tanggal rilis:** 8 Desember 2026
- **Ringkasan:** Memaksa seluruh permintaan PHP cURL ke Telegram Bot API menggunakan IPv4 pada layanan bot/notifikasi dan pemrosesan webhook, karena pengujian server menunjukkan IPv4 berhasil sedangkan IPv6 tidak dapat tersambung.
- **Keamanan:** Verifikasi sertifikat TLS tetap aktif. Bot Token, Authorized Chat ID, URL webhook, dan konfigurasi Telegram tidak diubah.
- **Versi aplikasi:** `APP_VERSION=2.2.4`

## v2.2.3 — Diagnostik detail webhook Telegram

- **Tanggal rilis:** 8 Desember 2026
- **Commit implementasi:** `f5af3277360afab7930dce74bfceed9e9397060e`
- **Ringkasan:** Monitoring Telegram kini menampilkan pesan error webhook yang dilaporkan Telegram, waktu kegagalan terakhir, jumlah pending updates, dan ketidaksesuaian URL webhook dengan URL aplikasi.
- **Perilaku pemeriksaan:** Tetap read-only; hanya memanggil getMe dan getWebhookInfo. Tidak mengirim pesan, memasang ulang webhook, menghapus antrean, atau mengubah token.
- **Tampilan:** Indikator warning menggunakan warna kuning yang berbeda dari status gagal; cache CSS dan JavaScript diperbarui.
- **Versi aplikasi:** `APP_VERSION=2.2.3`

## v2.2.2 — Monitoring OLT dan Telegram

- **Tanggal rilis:** 8 Desember 2026
- **Commit implementasi:** `56603420cbcd07f1c06c1eba3764fc83f78fe751`
- **Ringkasan:** Memperluas Monitoring dan Health Check dengan pemeriksaan koneksi HIOSO OLT dan Telegram Bot, serta tombol Konfigurasi langsung menuju pengaturan masing-masing layanan.
- **Perilaku pemeriksaan:** HIOSO menggunakan request GET read-only. Telegram hanya memanggil getMe dan getWebhookInfo; pemeriksaan tidak mengirim pesan, memasang ulang webhook, atau mengubah konfigurasi.
- **Tampilan:** Status warning dibedakan dari normal dan gagal. Tombol Konfigurasi tetap tersedia saat layanan belum terhubung.
- **Versi aplikasi:** `APP_VERSION=2.2.2`

Dokumen ini mencatat setiap versi stabil yang dijadikan titik pemulihan (rollback). Setiap rilis berikutnya wajib menambahkan entri baru tanpa menghapus riwayat versi sebelumnya.

## v2.2.0 — Integrasi Telegram Bot dan penyempurnaan ACS

- **Tanggal rilis:** 5 Desember 2026
- **Commit pembaruan catatan versi:** `eb5bf607c12d95aecc392ffbc171c9effab6aecd`
- **Branch pemulihan rilis:** `release/v2.2.0`
- **Ringkasan:** Rilis ini menggabungkan integrasi Telegram Bot untuk notifikasi dan pengelolaan ONT, pemusatan path parameter ACS pada Vendor Profile, penyempurnaan pembacaan dan pengaturan WiFi/SSID, serta indikator kualitas RX Power pada Network Map.
- **Fitur utama:**
  - Telegram Bot dengan pengaturan token, notifikasi aktivitas, webhook interaktif, informasi ONT/ODP, status dan refresh WiFi, serta alur perubahan konfigurasi WiFi.
  - Vendor Profile menjadi sumber path parameter untuk perangkat ACS, termasuk parameter WAN, virtual parameters, dan SSID. Default / Generic berfungsi sebagai fallback.
  - Editor SSID mendukung pengaturan nama jaringan, channel, security type, status aktif, dan password melalui layanan penulisan ACS.
  - Network Map menggunakan ambang RX Power dari ACS Settings untuk warna marker dan label kualitas sinyal ONT pada popup.
- **Perubahan penting:** Ketergantungan runtime pada Vendor Parameter Mapping dihentikan; tabel lama tetap dipertahankan untuk menjaga data historis.
- **Catatan validasi:** Perbaikan tampilan RX Power, pembacaan kategori sinyal, editor SSID, dan syntax controller telah diperiksa pada server. Integrasi Telegram tetap perlu dipantau melalui diagnostik webhook dan log server.
- **Catatan:** Branch pemulihan rilis menunjuk ke snapshot rilis; jangan dipindahkan atau dihapus.

## v2.1.0 — Baseline sebelum integrasi Telegram Bot

- **Tanggal baseline:** 4 Desember 2026
- **Commit:** `20e16b6d6ad0ed043aa83d23c01a519009b70041`
- **Branch pemulihan:** `v2.1.0`
- **Branch baseline:** `release/v2.1.0-baseline`
- **Ringkasan:** Kondisi Customer Portal sebelum penambahan fitur Telegram Bot. Dijadikan titik rollback jika pengembangan setelah versi ini menyebabkan gangguan berat.
- **Catatan:** Branch versi ini menunjuk langsung ke commit baseline; jangan dipindahkan atau dihapus.

## Kebijakan pencatatan versi berikutnya

1. Setiap update yang dinyatakan stabil harus memiliki nomor versi baru dan entri di dokumen ini.
2. Catat tanggal, ringkasan perubahan, commit SHA, dan branch/tag rilis.
3. Jangan menimpa atau menghapus entri versi terdahulu.
4. Buat titik pemulihan (tag atau branch rilis) pada commit yang sudah diperiksa sebelum update besar diterapkan.
5. README.md tidak diubah sebagai bagian dari pencatatan versi.
