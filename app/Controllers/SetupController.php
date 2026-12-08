<?php

namespace App\\Controllers;

class SetupController extends BaseController
{
    private function adminLoginUrl(): string
    {
        $path = trim((string) env('admin.loginPath', 'admin/login'), '/');
        if (!preg_match('/^[A-Za-z0-9_-]{12,64}$/', $path)) {
            $path = 'admin/login';
        }

        return site_url($path);
    }

    /**
     * Pemeriksaan read-only. Tidak menampilkan nilai rahasia dari .env.
     */
    private function setupChecks(): array
    {
        $checks = [];
        foreach (['mysqli', 'curl', 'mbstring', 'intl', 'fileinfo', 'openssl', 'json'] as $extension) {
            $checks[] = [
                'label' => 'Ekstensi PHP: ' . $extension,
                'ok' => extension_loaded($extension),
                'detail' => extension_loaded($extension) ? 'Aktif' : 'Belum aktif pada PHP yang menjalankan website',
                'manual' => ! extension_loaded($extension),
            ];
        }

        $autoload = ROOTPATH . 'vendor/autoload.php';
        $checks[] = [
            'label' => 'Composer dependencies',
            'ok' => is_file($autoload),
            'detail' => is_file($autoload) ? 'vendor/autoload.php tersedia' : 'Dependency Composer belum terpasang',
            'manual' => ! is_file($autoload),
        ];

        $key = (string) env('encryption.key', '');
        $keyOk = strlen($key) >= 32;
        $checks[] = [
            'label' => 'Encryption key',
            'ok' => $keyOk,
            'detail' => $keyOk ? 'Encryption key terkonfigurasi' : 'Key belum ada atau kurang dari 32 karakter',
            'manual' => ! $keyOk,
        ];

        $dbOk = false;
        $dbDetail = 'Koneksi database belum berhasil';
        $migrationsReady = false;
        $adminsReady = false;
        try {
            $db = db_connect();
            $db->initialize();
            $dbOk = $db->connID !== false;
            $dbDetail = $dbOk ? 'Koneksi database berhasil' : $dbDetail;
            $migrationsReady = $dbOk && $db->tableExists('migrations');
            $adminsReady = $dbOk && $db->tableExists('admins');
        } catch (\\Throwable $e) {
            log_message('error', 'Setup database diagnostic failed: {error}', ['error' => $e->getMessage()]);
            $dbDetail = 'Gagal terhubung. Periksa konfigurasi database pada .env dan log aplikasi.';
        }

        $checks[] = ['label' => 'Koneksi MySQL', 'ok' => $dbOk, 'detail' => $dbDetail, 'manual' => true];
        $checks[] = [
            'label' => 'Tabel admins',
            'ok' => $adminsReady,
            'detail' => $adminsReady ? 'Tabel akun admin tersedia' : 'Struktur akun admin belum tersedia',
            'manual' => false,
        ];
        $checks[] = [
            'label' => 'Tabel pencatatan migrasi',
            'ok' => $migrationsReady,
            'detail' => $migrationsReady ? 'Tabel migrations tersedia' : 'Migrasi database belum dijalankan',
            'manual' => false,
        ];

        $gowa = trim((string) env('gowa.baseURL', '')) !== ''
            && trim((string) env('gowa.username', '')) !== ''
            && trim((string) env('gowa.password', '')) !== ''
            && trim((string) env('gowa.deviceId', '')) !== '';
        $checks[] = [
            'label' => 'Konfigurasi WhatsApp Gateway',
            'ok' => $gowa,
            'detail' => $gowa ? 'Konfigurasi GOWA terisi' : 'URL, Basic Auth, atau Device ID belum lengkap di .env',
            'manual' => true,
        ];

        return $checks;
    }

    private function setupIsAvailable(): bool
    {
        $db = db_connect();
        return $db->tableExists('admins') && $db->table('admins')->countAllResults() === 0;
    }

    public function index()
    {
        $checks = $this->setupChecks();
        try {
            $db = db_connect();
            if ($db->tableExists('admins') && $db->table('admins')->countAllResults() > 0) {
                return redirect()->to($this->adminLoginUrl());
            }
        } catch (\\Throwable $e) {
            // Tetap tampilkan halaman diagnostik agar masalah DB dapat dijelaskan.
        }

        return view('setup/initial_superadmin', [
            'setupChecks' => $checks,
            'canCreateAdmin' => count(array_filter($checks, static fn ($check) => ! $check['ok'] && ! $check['manual'])) === 0
                && is_file(ROOTPATH . 'vendor/autoload.php')
                && extension_loaded('mysqli')
                && strlen((string) env('encryption.key', '')) >= 32,
        ]);
    }

    /**
     * Jalankan migrasi resmi CodeIgniter dari halaman setup.
     * Tidak menghapus tabel atau data yang sudah ada.
     */
    public function repair()
    {
        $checks = $this->setupChecks();
        $blocking = array_filter($checks, static fn ($check) =>
            in_array($check['label'], ['Composer dependencies', 'Ekstensi PHP: mysqli', 'Encryption key', 'Koneksi MySQL'], true)
            && ! $check['ok']
        );

        if ($blocking !== []) {
            return redirect()->to(site_url('setup'))
                ->with('setup_error', 'Komponen wajib belum siap. Perbaiki Composer, ekstensi PHP, encryption key, atau koneksi database terlebih dahulu.');
        }

        try {
            service('migrations')->latest();
            log_message('info', 'Initial setup migration check completed.');
        } catch (\\Throwable $e) {
            log_message('error', 'Initial setup migration failed: {error}', ['error' => $e->getMessage()]);
            return redirect()->to(site_url('setup'))
                ->with('setup_error', 'Migrasi gagal. Data tidak dihapus. Periksa log aplikasi dan pastikan user database memiliki izin CREATE, ALTER, INDEX, dan INSERT.');
        }

        return redirect()->to(site_url('setup'))
            ->with('success', 'Proses migrasi selesai. Muat ulang halaman untuk memeriksa status komponen.');
    }

    public function create()
    {
        $db = db_connect();

        if (!$db->tableExists('admins')) {
            return redirect()->to(site_url('setup'))->with('setup_error', 'Database belum siap. Jalankan pemeriksaan dan migrasi terlebih dahulu.');
        }

        $username = trim((string) $this->request->getPost('username'));
        $password = (string) $this->request->getPost('password');
        $passwordConfirmation = (string) $this->request->getPost('password_confirmation');
        $phoneInput = trim((string) $this->request->getPost('whatsapp_phone'));
        $phone = preg_replace('/\\D+/', '', $phoneInput);

        if (str_starts_with($phone, '0')) {
            $phone = '62' . substr($phone, 1);
        } elseif (str_starts_with($phone, '8')) {
            $phone = '62' . $phone;
        }

        $errors = [];
        if (!preg_match('/^[A-Za-z0-9._-]{3,80}$/', $username)) {
            $errors[] = 'Username harus 3–80 karakter dan hanya boleh berisi huruf, angka, titik, garis bawah, atau tanda hubung.';
        }
        if (strlen($password) < 12) {
            $errors[] = 'Password minimal 12 karakter.';
        }
        if (!hash_equals($password, $passwordConfirmation)) {
            $errors[] = 'Konfirmasi password tidak sama.';
        }
        if (strlen($phone) < 9 || strlen($phone) > 15) {
            $errors[] = 'Nomor WhatsApp tidak valid. Gunakan nomor aktif dengan kode negara, misalnya 628xxxxxxxxxx.';
        }
        if ($errors !== []) {
            return redirect()->back()->withInput()->with('setup_errors', $errors);
        }

        $lockName = 'customer_portal_initial_superadmin';
        $lock = $db->query('SELECT GET_LOCK(?, 10) AS acquired', [$lockName])->getRowArray();
        if ((int) ($lock['acquired'] ?? 0) !== 1) {
            return redirect()->back()->withInput()->with('setup_error', 'Setup sedang diproses. Silakan coba kembali.');
        }

        try {
            if ($db->table('admins')->countAllResults() > 0) {
                return redirect()->to($this->adminLoginUrl());
            }
            $db->table('admins')->insert([
                'username' => $username,
                'password_hash' => password_hash($password, PASSWORD_DEFAULT),
                'whatsapp_phone' => $phone,
                'whatsapp_verified_at' => null,
                'role' => 'superadmin',
                'is_active' => 1,
                'created_at' => date('Y-m-d H:i:s'),
            ]);
            log_message('info', 'Initial superadmin account created.');
        } catch (\\Throwable $e) {
            log_message('error', 'Initial superadmin creation failed: {error}', ['error' => $e->getMessage()]);
            return redirect()->back()->withInput()
                ->with('setup_error', 'Akun superadmin gagal dibuat. Periksa struktur database dan log aplikasi.');
        } finally {
            $db->query('SELECT RELEASE_LOCK(?)', [$lockName]);
        }

        return redirect()->to($this->adminLoginUrl())
            ->with('success', 'Superadmin berhasil dibuat. Silakan login menggunakan username dan password Anda; OTP akan dikirim ke WhatsApp yang didaftarkan.');
    }
}
