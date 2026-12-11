# Customer Portal — Pesona Wifi

Panduan singkat untuk memasang Customer Portal di server aaPanel.

**Disarankan:** gunakan ZIP release dan satu perintah konfigurasi otomatis melalui Terminal aaPanel. Server tidak membutuhkan Git, Composer, Node.js, atau Docker.

## 1. Yang perlu disiapkan

Sebelum mulai, pastikan sudah tersedia:

- Server dengan aaPanel.
- Domain yang sudah diarahkan ke IP server.
- PHP 8.3 atau lebih baru.
- Database MySQL/MariaDB.
- SSL/HTTPS.
- WhatsApp GOWA yang sudah aktif dan WhatsApp sudah login.
- GenieACS yang sudah aktif.

> Customer Portal hanya menghubungkan ke GOWA dan GenieACS. Aplikasi ini tidak memasang kedua layanan tersebut.

## 2. Cara instalasi (paling mudah — tanpa SSH)

### Langkah 1 — Download aplikasi

1. Buka [Download Customer Portal versi terbaru](https://github.com/FerdanaRizky/customer-portal-ci/releases/latest).
2. Download file **customer-portal-latest.zip**.
3. File tersebut selalu berisi paket dari release terbaru. Jangan download ZIP dari halaman utama repository.

### Langkah 2 — Siapkan website di aaPanel

1. Buka **aaPanel → Website → Add Site**.
2. Masukkan domain yang akan digunakan.
3. Pilih PHP **8.3 atau lebih baru**.
4. Aktifkan SSL.
5. Buka **aaPanel → Database**, lalu buat database dan user baru. Simpan nama database, username, dan password.

### Langkah 3 — Upload aplikasi

1. Buka **aaPanel → Files**.
2. Masuk ke folder website, contoh: `/www/wwwroot/portal.domainanda.com`.
3. Upload ZIP yang sudah di-download.
4. Klik Extract untuk mengekstrak ZIP di folder tersebut.
5. Pastikan folder `app`, `public`, `vendor`, dan `writable` terlihat langsung di folder website.

### Langkah 4 — Konfigurasi otomatis aaPanel (wajib satu kali)

Buka **aaPanel → Terminal**, lalu jalankan perintah berikut sebagai root. Ganti domain sesuai website yang dibuat:

```bash
bash /www/wwwroot/portal.domainanda.com/scripts/configure-aapanel-nginx.sh portal.domainanda.com
```

Script akan otomatis mengatur Document Root ke folder `public`, rewrite CodeIgniter Nginx, serta menambahkan folder aplikasi ke `open_basedir` pada `.user.ini` aaPanel. Konfigurasi `.user.ini` yang sudah ada dipertahankan dan dikunci kembali. Script membuat backup konfigurasi Nginx sebelum perubahan dan menguji konfigurasi sebelum reload.

**Tidak perlu mengubah Site Directory, Running Directory, URL Rewrite, atau `.user.ini` secara manual.** Website harus sudah dibuat di aaPanel dan menggunakan Nginx.

### Langkah 5 — Selesaikan instalasi

1. Buka browser dan akses `https://portal.domainanda.com/setup`.
2. Isi alamat aplikasi dan data database.
3. Isi alamat GOWA, username, password, dan Device ID WhatsApp.
4. Klik uji koneksi dan simpan pengaturan.
5. Jalankan migrasi database jika diminta.
6. Buat akun Superadmin pertama.
7. Setelah selesai, login ke Customer Portal.

Terakhir, buka pengaturan ACS untuk mengisi alamat GenieACS NBI dan uji koneksinya.

## 3. Instalasi melalui SSH

Gunakan cara ini jika ingin mengunduh dan mengekstrak aplikasi melalui Terminal. Pastikan website dan database sudah dibuat di aaPanel.

Jalankan perintah berikut sebagai root. Ganti `portal.domainanda.com` sesuai domain website:

```bash
cd /www/wwwroot

wget -O customer-portal-latest.zip https://github.com/FerdanaRizky/customer-portal-ci/releases/latest/download/customer-portal-latest.zip

mkdir -p domainanda.com
unzip -q customer-portal-latest.zip -d portal.domainanda.com
```
kemudian
```bash /www/wwwroot/my.pesonawifi.my.id/scripts/configure-aapanel-nginx.sh domainanda.com```
File ZIP tersebut selalu berisi paket dari release terbaru. Nama file tetap `customer-portal-latest.zip`, sedangkan nomor versi aplikasi di dalamnya mengikuti versi release.

Setelah selesai diekstrak, jalankan konfigurasi otomatis sebagai root:

```bash
bash /www/wwwroot/portal.domainanda.com/scripts/configure-aapanel-nginx.sh portal.domainanda.com
```

Script mengatur Document Root, rewrite Nginx, dan `open_basedir` aaPanel secara otomatis. Setelah berhasil, buka `https://portal.domainanda.com/setup`, isi konfigurasi database dan GOWA, jalankan migrasi jika diminta, lalu buat akun Superadmin. Isi alamat GenieACS NBI pada pengaturan ACS.

**Penting:** Cara ini untuk instalasi baru. Jangan mengekstrak paket di atas aplikasi yang sudah berjalan tanpa backup database, file `.env`, dan file upload. Untuk update aplikasi yang sudah digunakan, ikuti petunjuk update pada bagian 4.

## 4. Cara update ke versi terbaru

1. Backup database dan file `.env` terlebih dahulu.
2. Buka [halaman Release terbaru](https://github.com/FerdanaRizky/customer-portal-ci/releases/latest).
3. Download ZIP versi terbaru.
4. Ikuti petunjuk update yang disertakan pada release sebelum mengganti file aplikasi.
5. Jangan hapus atau timpa file `.env`, database, dan file upload.

## 5. Jika aplikasi tidak bisa dibuka

- **404:** jalankan kembali `scripts/configure-aapanel-nginx.sh` sebagai root untuk mengatur Document Root dan rewrite Nginx. Pastikan website menggunakan Nginx.
- **Error 500:** periksa log website di aaPanel dan log aplikasi di folder `writable/logs`.
- **Database gagal:** periksa kembali nama database, username, dan password.
- **OTP WhatsApp tidak terkirim:** pastikan GOWA aktif, Device ID benar, dan WhatsApp sudah login.
- **GenieACS tidak terhubung:** pastikan alamat NBI benar dan dapat diakses oleh server Customer Portal.

## 6. Hal penting

- Jangan membagikan file `.env` karena berisi password dan encryption key.
- Simpan backup database, `.env`, dan file upload di tempat aman.
- Jangan mengubah encryption key pada aplikasi yang sudah berjalan.
- Untuk aaPanel Nginx, jalankan helper konfigurasi sebagai root agar Document Root, rewrite, dan `open_basedir` disiapkan otomatis.

## Link

- [Download ZIP terbaru langsung](https://github.com/FerdanaRizky/customer-portal-ci/releases/latest/download/customer-portal-latest.zip)
- [Halaman release dan catatan versi](https://github.com/FerdanaRizky/customer-portal-ci/releases/latest)
- [Repository Customer Portal](https://github.com/FerdanaRizky/customer-portal-ci)
