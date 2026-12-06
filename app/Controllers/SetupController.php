<?php

namespace App\Controllers;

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

    private function setupIsAvailable(): bool
    {
        $db = db_connect();

        if (!$db->tableExists('admins')) {
            return false;
        }

        return $db->table('admins')->countAllResults() === 0;
    }

    public function index()
    {
        try {
            if (!$this->setupIsAvailable()) {
                return redirect()->to($this->adminLoginUrl());
            }
        } catch (\Throwable $e) {
            log_message('error', 'Initial setup availability check failed: {error}', [
                'error' => $e->getMessage(),
            ]);

            return response()
                ->setStatusCode(503)
                ->setBody('Database belum siap. Jalankan migrasi aplikasi terlebih dahulu.');
        }

        return view('setup/initial_superadmin');
    }

    public function create()
    {
        $db = db_connect();

        if (!$db->tableExists('admins')) {
            return redirect()->back()->with('setup_error', 'Database belum siap. Jalankan migrasi terlebih dahulu.');
        }

        $username = trim((string) $this->request->getPost('username'));
        $password = (string) $this->request->getPost('password');
        $passwordConfirmation = (string) $this->request->getPost('password_confirmation');
        $phoneInput = trim((string) $this->request->getPost('whatsapp_phone'));
        $phone = preg_replace('/\D+/', '', $phoneInput);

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
            return redirect()->back()
                ->withInput()
                ->with('setup_errors', $errors);
        }

        $lockName = 'customer_portal_initial_superadmin';
        $lock = $db->query('SELECT GET_LOCK(?, 10) AS acquired', [$lockName])->getRowArray();

        if ((int) ($lock['acquired'] ?? 0) !== 1) {
            return redirect()->back()
                ->withInput()
                ->with('setup_error', 'Setup sedang diproses. Silakan coba kembali.');
        }

        try {
            // Periksa ulang setelah memperoleh lock agar hanya satu akun pertama yang dibuat.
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
        } catch (\Throwable $e) {
            log_message('error', 'Initial superadmin creation failed: {error}', [
                'error' => $e->getMessage(),
            ]);

            return redirect()->back()
                ->withInput()
                ->with('setup_error', 'Akun superadmin gagal dibuat. Periksa struktur database dan log aplikasi.');
        } finally {
            $db->query('SELECT RELEASE_LOCK(?)', [$lockName]);
        }

        return redirect()->to($this->adminLoginUrl())
            ->with('success', 'Superadmin berhasil dibuat. Silakan login menggunakan username dan password Anda; OTP akan dikirim ke WhatsApp yang didaftarkan.');
    }
}
