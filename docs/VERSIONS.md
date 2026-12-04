# Customer Portal Version History

Dokumen ini mencatat setiap versi stabil yang dijadikan titik pemulihan (rollback). Setiap rilis berikutnya wajib menambahkan entri baru tanpa menghapus riwayat versi sebelumnya.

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
