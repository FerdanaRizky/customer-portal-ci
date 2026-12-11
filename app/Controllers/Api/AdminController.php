<?php

namespace App\Controllers\Api;

use App\Controllers\BaseController;
use App\Models\PortalModel;
use App\Libraries\ConfigStore;
use App\Libraries\WhatsappGateway;
use App\Libraries\GenieAcsClient;
use App\Libraries\HiosoClient;

class AdminController extends BaseController
{
    private function guard()
    {
        $sessionAdmin = $this->requireAdmin();

        if (!$sessionAdmin || empty($sessionAdmin['id'])) {
            return $this->json([
                'success' => false,
                'message' => 'Unauthorized',
            ], 401);
        }

        $admin = db_connect()->table('admins')
            ->where('id', (int) $sessionAdmin['id'])
            ->get()
            ->getRowArray();

        if (!$admin || !(int) $admin['is_active']) {
            session()->remove('admin');

            return $this->json([
                'success' => false,
                'message' => 'Akun tidak aktif atau tidak ditemukan.',
            ], 401);
        }

        // Sinkronkan informasi akun terbaru ke session.
        $sessionAdmin['username'] = $admin['username'];
        $sessionAdmin['role'] = $admin['role'];
        session()->set('admin', $sessionAdmin);

        return null;
    }

    private function superadminGuard()
    {
        $sessionAdmin = $this->requireAdmin();

        if (!$sessionAdmin || empty($sessionAdmin['id'])) {
            return $this->json([
                'success' => false,
                'message' => 'Unauthorized',
            ], 401);
        }

        $admin = db_connect()->table('admins')
            ->where('id', (int) $sessionAdmin['id'])
            ->get()
            ->getRowArray();

        if (!$admin || !(int) $admin['is_active']) {
            session()->remove('admin');

            return $this->json([
                'success' => false,
                'message' => 'Akun tidak aktif atau tidak ditemukan.',
            ], 401);
        }

        if (($admin['role'] ?? '') !== 'superadmin') {
            return $this->json([
                'success' => false,
                'message' => 'Akses khusus superadmin.',
            ], 403);
        }

        return null;
    }

    private function audit(string $event, ?string $actor = null, array $detail = []): void
    {
        try {
            (new PortalModel())->log($event, $actor, $detail);
        } catch (\Throwable $e) {
            log_message('error', 'Admin audit write failed: {error}', ['error' => $e->getMessage()]);
        }
    }

    private function issueAdminOtp(array $admin): array
    {
        $db = db_connect();
        $now = time();
        $otp = (string) random_int(100000, 999999);
        $createdAt = date('Y-m-d H:i:s', $now);

        $db->table('admin_otp_codes')
            ->where('admin_id', $admin['id'])
            ->delete();

        $db->table('admin_otp_codes')->insert([
            'admin_id' => $admin['id'],
            'otp_hash' => password_hash($otp, PASSWORD_DEFAULT),
            'expires_at' => date('Y-m-d H:i:s', $now + 300),
            'attempts' => 0,
            'created_at' => $createdAt,
            'ip_address' => $this->request->getIPAddress(),
        ]);

        try {
            $message = "Kode OTP login Admin Pesona Wifi Anda: {$otp}\n"
                . "Berlaku selama 5 menit. Jangan berikan kode ini kepada siapa pun.";

            (new WhatsappGateway())->sendText(
                (string) $admin['whatsapp_phone'],
                $message
            );
        } catch (\Throwable $e) {
            $db->table('admin_otp_codes')
                ->where('admin_id', $admin['id'])
                ->delete();

            log_message('error', 'Admin OTP delivery failed: {error}', [
                'error' => $e->getMessage(),
            ]);

            throw new \RuntimeException(
                'OTP gagal dikirim. Periksa koneksi WhatsApp Gateway.'
            );
        }

        return [
            'expiresIn' => 300,
            'phoneLast4' => substr(
                preg_replace('/\D/', '', (string) $admin['whatsapp_phone']),
                -4
            ),
        ];
    }

    public function login()
    {
        $d = $this->request->getJSON(true) ?: $this->request->getPost();
        $username = substr(trim((string) ($d['username'] ?? '')), 0, 80);
        $ip = $this->request->getIPAddress();
        $db = db_connect();

        $windowStart = date('Y-m-d H:i:s', time() - 900);

        $failedQuery = $db->table('audit_logs')
            ->where('event', 'admin.login_failed')
            ->where('actor', $username)
            ->where('created_at >', $windowStart);

        $failedAttempts = (clone $failedQuery)->countAllResults();

        $latestFailure = $failedQuery
            ->select('created_at')
            ->orderBy('id', 'DESC')
            ->get(1)
            ->getRowArray();

        $lockUntil = $latestFailure
            ? strtotime($latestFailure['created_at']) + 300
            : 0;

        if ($failedAttempts >= 5 && $lockUntil > time()) {
            $remaining = $lockUntil - time();

            $this->audit('admin.login_throttled', $username, [
                'windowSeconds' => 900,
                'lockSecondsRemaining' => $remaining,
            ]);

            return $this->json([
                'success' => false,
                'message' => 'Terlalu banyak percobaan login. Coba kembali dalam '
                    . (int) ceil($remaining / 60) . ' menit.',
            ], 429);
        }

        $admin = $db->table('admins')
            ->where('username', $username)
            ->get()
            ->getRowArray();

        if (
            !$admin ||
            !password_verify(
                (string) ($d['password'] ?? ''),
                $admin['password_hash']
            )
        ) {
            $this->audit('admin.login_failed', $username, [
                'reason' => 'invalid_credentials',
            ]);

            $remainingAttempts = max(0, 5 - ($failedAttempts + 1));

            return $this->json([
                'success' => false,
                'remainingAttempts' => $remainingAttempts,
                'message' => 'Username atau password salah. Sisa percobaan: '
                    . $remainingAttempts . ' dari 5.',
            ], 401);
        }

        if (!(int) $admin['is_active']) {
            $this->audit('admin.login_blocked', $username, [
                'reason' => 'inactive_account',
            ]);

            return $this->json([
                'success' => false,
                'message' => 'Akun admin tidak aktif. Hubungi superadmin.',
            ], 403);
        }

        $phone = preg_replace(
            '/\D/',
            '',
            (string) ($admin['whatsapp_phone'] ?? '')
        );

        if (strlen($phone) < 9 || strlen($phone) > 15) {
            return $this->json([
                'success' => false,
                'message' => 'Nomor WhatsApp admin belum terdaftar dengan benar.',
            ], 422);
        }

        // Batasi seluruh pengiriman OTP, termasuk login ulang,
        // minimal 60 detik sejak OTP terakhir dibuat.
        $latestOtp = $db->table('admin_otp_codes')
            ->where('admin_id', (int) $admin['id'])
            ->orderBy('id', 'DESC')
            ->get(1)
            ->getRowArray();

        if ($latestOtp) {
            $nextAllowed = strtotime($latestOtp['created_at']) + 60;
            $otpExpiresAt = strtotime($latestOtp['expires_at']);
            $now = time();

            // Jika OTP sebelumnya masih berlaku, pulihkan tahap verifikasi.
            // Tidak mengirim OTP baru selama cooldown.
            if (
                $otpExpiresAt > $now &&
                (int) $latestOtp['attempts'] < 3
            ) {
                session()->regenerate(true);

                session()->set('admin_otp_pending', [
                    'id' => (int) $admin['id'],
                    'username' => $admin['username'],
                    'expires_at' => $otpExpiresAt,
                ]);

                $remaining = max(0, $nextAllowed - $now);

                return $this->json([
                    'success' => true,
                    'otpRequired' => true,
                    'message' => 'OTP sebelumnya masih berlaku. Silakan masukkan kode OTP yang telah dikirim ke WhatsApp.',
                    'expiresIn' => max(0, $otpExpiresAt - $now),
                    'retryAfter' => $remaining,
                    'phoneLast4' => substr($phone, -4),
                ]);
            }

            if ($nextAllowed > $now) {
                $remaining = $nextAllowed - $now;

                return $this->json([
                    'success' => false,
                    'message' => 'Tunggu ' . $remaining
                        . ' detik sebelum meminta OTP baru.',
                    'retryAfter' => $remaining,
                ], 429);
            }
        }

        try {
            session()->regenerate(true);

            $delivery = $this->issueAdminOtp($admin);

            session()->set('admin_otp_pending', [
                'id' => (int) $admin['id'],
                'username' => $admin['username'],
                'expires_at' => time() + 300,
            ]);

            $this->audit('admin.otp_sent', $admin['username'], [
                'ip' => $ip,
            ]);

            return $this->json([
                'success' => true,
                'otpRequired' => true,
                'message' => 'Kode OTP telah dikirim ke WhatsApp admin.',
                'expiresIn' => $delivery['expiresIn'],
                'phoneLast4' => $delivery['phoneLast4'],
            ]);
        } catch (\Throwable $e) {
            session()->remove('admin_otp_pending');

            $this->audit('admin.otp_send_failed', $admin['username']);

            return $this->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 502);
        }
    }

    public function verifyOtp()
    {
        $d = $this->request->getJSON(true) ?: $this->request->getPost();
        $otp = trim((string) ($d['otp'] ?? ''));
        $pending = session('admin_otp_pending');

        if (
            !is_array($pending) ||
            empty($pending['id']) ||
            empty($pending['expires_at']) ||
            time() > (int) $pending['expires_at']
        ) {
            session()->remove('admin_otp_pending');

            return $this->json([
                'success' => false,
                'message' => 'Sesi OTP berakhir. Silakan login kembali.',
            ], 401);
        }

        $db = db_connect();

        $admin = $db->table('admins')
            ->where('id', (int) $pending['id'])
            ->get()
            ->getRowArray();

        if (!$admin || !(int) $admin['is_active']) {
            session()->remove('admin_otp_pending');

            return $this->json([
                'success' => false,
                'message' => 'Akun admin tidak aktif atau tidak ditemukan.',
            ], 403);
        }

        // Lock the active OTP row so simultaneous requests cannot consume
        // the same code or bypass the three-attempt limit.
        $db->transBegin();
        try {
            $record = $db->query(
                'SELECT * FROM admin_otp_codes WHERE admin_id = ? ORDER BY id DESC LIMIT 1 FOR UPDATE',
                [(int) $pending['id']]
            )->getRowArray();

            if (!$record) {
                $db->transRollback();
                return $this->json([
                    'success' => false,
                    'message' => 'OTP tidak ditemukan. Silakan kirim ulang.',
                ], 401);
            }

            if ((int) $record['attempts'] >= 3) {
                $db->transCommit();
                session()->remove('admin_otp_pending');

                return $this->json([
                    'success' => false,
                    'message' => 'Batas percobaan OTP habis. Login kembali setelah cooldown.',
                ], 401);
            }

            if (strtotime($record['expires_at']) < time()) {
                $db->table('admin_otp_codes')
                    ->where('id', $record['id'])
                    ->delete();
                $db->transCommit();
                session()->remove('admin_otp_pending');

                return $this->json([
                    'success' => false,
                    'message' => 'OTP kedaluwarsa. Silakan login kembali.',
                ], 401);
            }

            if (
                !preg_match('/^\\d{6}$/', $otp) ||
                !password_verify($otp, $record['otp_hash'])
            ) {
                $attempts = (int) $record['attempts'] + 1;

                $db->table('admin_otp_codes')
                    ->where('id', $record['id'])
                    ->update(['attempts' => $attempts]);
                $db->transCommit();

                $this->audit('admin.otp_failed', $admin['username'], [
                    'attempts' => $attempts,
                ]);

                if ($attempts >= 3) {
                    session()->remove('admin_otp_pending');

                    return $this->json([
                        'success' => false,
                        'message' => 'Batas percobaan OTP habis. Silakan login kembali.',
                        'attemptsRemaining' => 0,
                    ], 401);
                }

                return $this->json([
                    'success' => false,
                    'message' => 'Kode OTP salah.',
                    'attemptsRemaining' => 3 - $attempts,
                ], 401);
            }

            $db->table('admin_otp_codes')
                ->where('id', $record['id'])
                ->delete();
            $db->transCommit();
        } catch (\Throwable $e) {
            $db->transRollback();
            log_message('error', 'Admin OTP verification transaction failed: {error}', [
                'error' => $e->getMessage(),
            ]);

            return $this->json([
                'success' => false,
                'message' => 'Terjadi gangguan saat memverifikasi OTP. Silakan coba kembali.',
            ], 503);
        }

        if (empty($admin['whatsapp_verified_at'])) {
            $db->table('admins')
                ->where('id', $admin['id'])
                ->update([
                    'whatsapp_verified_at' => date('Y-m-d H:i:s'),
                ]);
        }

        session()->regenerate(true);
        session()->remove('admin_otp_pending');
        session()->set('admin', [
            'id' => (int) $admin['id'],
            'username' => $admin['username'],
            'role' => $admin['role'],
        ]);

        $this->audit('admin.login_success', $admin['username']);

        return $this->json(['success' => true]);
    }

    public function resendOtp()
    {
        $pending = session('admin_otp_pending');

        if (
            !is_array($pending) ||
            empty($pending['id']) ||
            empty($pending['expires_at']) ||
            time() > (int) $pending['expires_at']
        ) {
            session()->remove('admin_otp_pending');

            return $this->json([
                'success' => false,
                'message' => 'Sesi OTP berakhir. Silakan login kembali.',
            ], 401);
        }

        $db = db_connect();

        $admin = $db->table('admins')
            ->where('id', (int) $pending['id'])
            ->get()
            ->getRowArray();

        if (!$admin || !(int) $admin['is_active']) {
            session()->remove('admin_otp_pending');

            return $this->json([
                'success' => false,
                'message' => 'Akun admin tidak aktif atau tidak ditemukan.',
            ], 403);
        }

        $latest = $db->table('admin_otp_codes')
            ->where('admin_id', (int) $pending['id'])
            ->orderBy('id', 'DESC')
            ->get(1)
            ->getRowArray();

        if ($latest) {
            $nextAllowed = strtotime($latest['created_at']) + 60;

            if ($nextAllowed > time()) {
                return $this->json([
                    'success' => false,
                    'message' => 'Tunggu ' . ($nextAllowed - time())
                        . ' detik sebelum meminta OTP baru.',
                    'retryAfter' => $nextAllowed - time(),
                ], 429);
            }
        }

        try {
            $delivery = $this->issueAdminOtp($admin);

            session()->set('admin_otp_pending', [
                'id' => (int) $admin['id'],
                'username' => $admin['username'],
                'expires_at' => time() + 300,
            ]);

            $this->audit('admin.otp_resent', $admin['username']);

            return $this->json([
                'success' => true,
                'otpRequired' => true,
                'message' => 'OTP baru berhasil dikirim.',
                'expiresIn' => $delivery['expiresIn'],
                'phoneLast4' => $delivery['phoneLast4'],
            ]);
        } catch (\Throwable $e) {
            $this->audit('admin.otp_resend_failed', $admin['username']);

            return $this->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 502);
        }
    }

    public function logout()
    {
        $admin = session('admin');
        $this->audit('admin.logout', is_array($admin) ? (string) ($admin['username'] ?? '') : null);
        session()->remove('admin');
        session()->regenerate(true);

        return $this->json(['success' => true]);
    }

    public function status()
    {
        try {
            $response = $this->guard();
            if ($response) return $response;

            return $this->json([
                'success' => true,
                'admin' => session('admin'),
            ]);
        } catch (\Throwable $e) {
            log_message('error', 'Admin status endpoint gagal: {error}', [
                'error' => $e->getMessage(),
            ]);

            return $this->json([
                'success' => false,
                'message' => 'Pemeriksaan sesi admin gagal. Periksa tabel admins dan koneksi database.',
            ], 500);
        }
    }

    public function adminManagementList()
    {
        if ($response = $this->superadminGuard()) {
            return $response;
        }

        $admins = db_connect()->table('admins')
            ->select([
                'id',
                'username',
                'whatsapp_phone',
                'whatsapp_verified_at',
                'role',
                'is_active',
                'created_at',
                'updated_at',
            ])
            ->orderBy('id', 'ASC')
            ->get()
            ->getResultArray();

        return $this->json([
            'success' => true,
            'admins' => $admins,
        ]);
    }

    public function adminManagementCreate()
    {
        if ($response = $this->superadminGuard()) {
            return $response;
        }

        $data = $this->request->getJSON(true) ?: $this->request->getPost();

        $username = trim((string) ($data['username'] ?? ''));
        $phone = preg_replace('/\D/', '', (string) ($data['whatsapp_phone'] ?? ''));
        $password = (string) ($data['password'] ?? '');
        if (!preg_match('/^[A-Za-z0-9._-]{3,80}$/', $username)) {
            return $this->json([
                'success' => false,
                'message' => 'Username harus 3-80 karakter dan hanya boleh berisi huruf, angka, titik, garis bawah, atau tanda hubung.',
            ], 422);
        }

        if (strlen($phone) < 9 || strlen($phone) > 15) {
            return $this->json([
                'success' => false,
                'message' => 'Nomor WhatsApp harus terdiri dari 9-15 digit.',
            ], 422);
        }

        if (strlen($password) < 8) {
            return $this->json([
                'success' => false,
                'message' => 'Password minimal 8 karakter.',
            ], 422);
        }

        $db = db_connect();

        $duplicateUsername = $db->table('admins')
            ->where('username', $username)
            ->countAllResults();

        if ($duplicateUsername > 0) {
            return $this->json([
                'success' => false,
                'message' => 'Username sudah digunakan.',
            ], 409);
        }

        $duplicatePhone = $db->table('admins')
            ->where('whatsapp_phone', $phone)
            ->countAllResults();

        if ($duplicatePhone > 0) {
            return $this->json([
                'success' => false,
                'message' => 'Nomor WhatsApp sudah digunakan oleh akun admin lain.',
            ], 409);
        }

        $now = date('Y-m-d H:i:s');

        $db->table('admins')->insert([
            'username' => $username,
            'password_hash' => password_hash($password, PASSWORD_DEFAULT),
            'whatsapp_phone' => $phone,
            'whatsapp_verified_at' => null,
            'role' => 'admin',
            'is_active' => 1,
            'created_at' => $now,
            'updated_at' => null,
        ]);

        $newId = (int) $db->insertID();

        $this->audit('admin.account_created', session('admin.username'), [
            'adminId' => $newId,
            'username' => $username,
            'role' => 'admin',
        ]);

        return $this->json([
            'success' => true,
            'message' => 'Akun admin berhasil dibuat.',
            'adminId' => $newId,
        ], 201);
    }

    public function adminManagementUpdate($id)
    {
        if ($response = $this->superadminGuard()) {
            return $response;
        }

        $db = db_connect();
        $targetId = (int) $id;
        $data = $this->request->getJSON(true) ?: $this->request->getRawInput();

        $target = $db->table('admins')
            ->where('id', $targetId)
            ->get()
            ->getRowArray();

        if (!$target) {
            return $this->json([
                'success' => false,
                'message' => 'Akun admin tidak ditemukan.',
            ], 404);
        }

        if (!in_array((string) ($target['role'] ?? ''), ['admin', 'superadmin'], true)) {
            return $this->json([
                'success' => false,
                'message' => 'Role akun tidak valid.',
            ], 403);
        }

        $username = trim((string) ($data['username'] ?? $target['username']));
        $phone = preg_replace(
            '/\D/',
            '',
            (string) ($data['whatsapp_phone'] ?? $target['whatsapp_phone'])
        );
        $password = (string) ($data['password'] ?? '');
        $role = (string) ($data['role'] ?? $target['role']);

        if (!in_array($role, ['admin', 'superadmin'], true)) {
            return $this->json([
                'success' => false,
                'message' => 'Role administrator tidak valid.',
            ], 422);
        }

        if (
            $role !== (string) $target['role'] &&
            $targetId === (int) (session('admin.id') ?? 0)
        ) {
            return $this->json([
                'success' => false,
                'message' => 'Role akun yang sedang digunakan tidak dapat diubah sendiri.',
            ], 403);
        }

        if (
            (string) $target['role'] === 'superadmin' &&
            $role === 'admin' &&
            (int) $target['is_active'] === 1
        ) {
            $activeSuperadmins = $db->table('admins')
                ->where('role', 'superadmin')
                ->where('is_active', 1)
                ->countAllResults();

            if ($activeSuperadmins <= 1) {
                return $this->json([
                    'success' => false,
                    'message' => 'Minimal harus ada satu superadmin aktif.',
                ], 403);
            }
        }


        if (!preg_match('/^[A-Za-z0-9._-]{3,80}$/', $username)) {
            return $this->json([
                'success' => false,
                'message' => 'Username harus 3-80 karakter dan hanya boleh berisi huruf, angka, titik, garis bawah, atau tanda hubung.',
            ], 422);
        }

        if (strlen($phone) < 9 || strlen($phone) > 15) {
            return $this->json([
                'success' => false,
                'message' => 'Nomor WhatsApp harus terdiri dari 9-15 digit.',
            ], 422);
        }

        if ($password !== '' && strlen($password) < 8) {
            return $this->json([
                'success' => false,
                'message' => 'Password baru minimal 8 karakter.',
            ], 422);
        }

        $duplicateUsername = $db->table('admins')
            ->where('username', $username)
            ->where('id !=', $targetId)
            ->countAllResults();

        if ($duplicateUsername > 0) {
            return $this->json([
                'success' => false,
                'message' => 'Username sudah digunakan oleh admin lain.',
            ], 409);
        }

        $duplicatePhone = $db->table('admins')
            ->where('whatsapp_phone', $phone)
            ->where('id !=', $targetId)
            ->countAllResults();

        if ($duplicatePhone > 0) {
            return $this->json([
                'success' => false,
                'message' => 'Nomor WhatsApp sudah digunakan oleh admin lain.',
            ], 409);
        }

        $update = [
            'username' => $username,
            'whatsapp_phone' => $phone,
            'role' => $role,
            'updated_at' => date('Y-m-d H:i:s'),
        ];

        if ($phone !== (string) $target['whatsapp_phone']) {
            // Nomor baru wajib diverifikasi melalui OTP saat login berikutnya.
            $update['whatsapp_verified_at'] = null;
        }

        if ($password !== '') {
            $update['password_hash'] = password_hash(
                $password,
                PASSWORD_DEFAULT
            );
        }

        if (array_key_exists('is_active', $data)) {
            $active = filter_var(
                $data['is_active'],
                FILTER_VALIDATE_BOOLEAN,
                FILTER_NULL_ON_FAILURE
            );

            if ($active === null) {
                return $this->json([
                    'success' => false,
                    'message' => 'Status akun tidak valid.',
                ], 422);
            }

            if (
                !$active &&
                $targetId === (int) (session('admin.id') ?? 0)
            ) {
                return $this->json([
                    'success' => false,
                    'message' => 'Anda tidak dapat menonaktifkan akun sendiri.',
                ], 403);
            }

            $update['is_active'] = $active ? 1 : 0;
        }

        $db->table('admins')
            ->where('id', $targetId)
            ->update($update);

        $this->audit('admin.account_updated', session('admin.username'), [
            'adminId' => $targetId,
            'username' => $username,
            'phoneChanged' => $phone !== (string) $target['whatsapp_phone'],
            'passwordChanged' => $password !== '',
            'roleChanged' => $role !== (string) $target['role'],
            'role' => $role,
            'statusChanged' => array_key_exists('is_active', $data),
            'isActive' => $update['is_active'] ?? (int) $target['is_active'],
        ]);

        return $this->json([
            'success' => true,
            'message' => 'Data admin berhasil diperbarui.',
        ]);
    }

    /**
     * Jalankan updater dari halaman pengaturan. Hanya superadmin yang diizinkan.
     * Proses berjalan di background agar request web tidak timeout.
     */
    public function startApplicationUpdate()
    {
        if ($r = $this->superadminGuard()) {
            return $r;
        }

        $cacheDir = WRITEPATH . 'cache/';
        $queueFile = $cacheDir . 'application-update.request';
        $statusFile = $cacheDir . 'application-update.status';
        $logFile = $cacheDir . 'application-update.log';

        if (!is_dir($cacheDir) || !is_writable($cacheDir)) {
            return $this->json([
                'success' => false,
                'message' => 'Folder writable/cache tidak dapat ditulis oleh PHP-FPM.',
            ], 500);
        }

        $status = is_file($statusFile) ? trim((string) file_get_contents($statusFile)) : '';
        if ($status === 'running' || is_file($queueFile)) {
            return $this->json([
                'success' => true,
                'message' => 'Permintaan update sudah berjalan atau sedang menunggu worker server.',
                'status' => $status === 'running' ? 'running' : 'queued',
            ]);
        }

        if (is_file($statusFile) && ctype_digit($status)) {
            @unlink($statusFile);
        }

        $request = json_encode([
            'requestedAt' => date(DATE_ATOM),
            'requestedBy' => (string) (session('admin.username') ?? 'superadmin'),
        ], JSON_UNESCAPED_SLASHES);

        if (file_put_contents($queueFile, $request, LOCK_EX) === false) {
            return $this->json([
                'success' => false,
                'message' => 'Gagal memasukkan permintaan update ke antrean.',
            ], 500);
        }

        $this->audit('admin.application_update_queued');

        return $this->json([
            'success' => true,
            'message' => 'Permintaan update masuk antrean. Worker server akan memprosesnya otomatis.',
            'status' => 'queued',
        ]);
    }

    public function applicationUpdateStatus()
    {
        if ($r = $this->superadminGuard()) {
            return $r;
        }

        $statusFile = WRITEPATH . 'cache/application-update.status';
        $status = is_file($statusFile) ? trim((string) file_get_contents($statusFile)) : 'idle';
        $version = defined('APP_VERSION') ? APP_VERSION : '2.2.1';

        return $this->json([
            'success' => true,
            'status' => $status === '0' ? 'success' : ($status !== '' && ctype_digit($status) ? 'failed' : $status),
            'exitCode' => ctype_digit($status) ? (int) $status : null,
            'version' => $version !== '' ? $version : null,
        ]);
    }

    public function settings()
    {
        if ($r = $this->guard()) {
            return $r;
        }

        $m = new PortalModel();
        $store = new ConfigStore();

        $virtualParameterDefaults = [
            'pppoe' => 'VirtualParameters.pppoeUsername2',
            'wanBridge' => 'VirtualParameters.WANBridge',
            'rxPower' => 'VirtualParameters.RXPower',
            'temperature' => 'VirtualParameters.gettemp',
            'activeDevices' => 'VirtualParameters.activedevices',
            'superAdmin' => 'VirtualParameters.superAdmin',
            'superPassword' => 'VirtualParameters.superPassword',
            'userAdmin' => 'VirtualParameters.userAdmin',
            'userPassword' => 'VirtualParameters.userPassword',
        ];
        $rxPowerDefaults = ['excellent' => -25, 'fair' => -26];
        $refreshDefaults = [
            'deviceData' => 5,
            'mappingData' => 5,
            'dashboardData' => 5,
            'deviceStatus' => 0.5,
            'onlineThreshold' => 10,
        ];
        $wanParameterDefaults = [
            'name' => 'Name',
            'vlan' => 'X_CT-COM_VLANID,X_HW_VLAN,VLANID,VLANIdentifier',
            'ipAddress' => 'ExternalIPAddress',
            'username' => 'Username',
            'service' => 'X_CT-COM_ServiceList,X_HW_SERVICELIST,X_CT-COM_ServiceName',
            'type' => 'ConnectionType',
            'nat' => 'NATEnabled',
            'status' => 'ConnectionStatus',
            'lanBindings' => 'X_CT-COM_LANBIND,X_HW_LANBIND,X_CT-COM_LANInterface,X_CT-COM_LANBinding',
            'wifiBindings' => 'X_CT-COM_WLANBIND,X_HW_WLANBIND,X_CT-COM_WLANInterface,X_CT-COM_WLANBinding',
        ];

        $virtualParameters = json_decode((string) $store->get('genieacs_virtual_parameters', ''), true);
        $rxPowerRanges = json_decode((string) $store->get('ont_rx_power_ranges', ''), true);
        $ontRefreshIntervals = json_decode((string) $store->get('ont_refresh_intervals', ''), true);
        $wanParameters = json_decode((string) $store->get('genieacs_wan_parameters', ''), true);
        $acsParameterDefinitions = db_connect()->table('acs_parameter_definitions')
            ->orderBy('group_key', 'ASC')->orderBy('sort_order', 'ASC')->orderBy('id', 'ASC')
            ->get()->getResultArray();
        $virtualParameters = is_array($virtualParameters) ? array_merge($virtualParameterDefaults, $virtualParameters) : $virtualParameterDefaults;
        $wanParameters = is_array($wanParameters) ? array_merge($wanParameterDefaults, $wanParameters) : $wanParameterDefaults;
        $rxPowerRanges = is_array($rxPowerRanges) ? array_merge($rxPowerDefaults, $rxPowerRanges) : $rxPowerDefaults;
        $ontRefreshIntervals = is_array($ontRefreshIntervals) ? array_merge($refreshDefaults, $ontRefreshIntervals) : $refreshDefaults;

        return $this->json([
            'virtualParameters' => $virtualParameters,
            'rxPowerRanges' => $rxPowerRanges,
            'ontRefreshIntervals' => $ontRefreshIntervals,
            'wanParameters' => $wanParameters,
            'acsParameterDefinitions' => $acsParameterDefinitions,
            'appName' => $m->setting('app_name', 'Pesona Wifi'),
            'appUrl' => $m->setting('app_url', ''),
            'logoUrl' => $m->setting('logo_url'),
            'genieacsUrl' => $m->setting('genieacs_url', ''),
            'ssidIndexes' => json_decode(
                $m->setting('ssid_indexes', '[1,5]'),
                true
            ),
            'forceHttps' => filter_var(
                $store->get('force_https', 'false'),
                FILTER_VALIDATE_BOOLEAN
            ),
            'gowaBaseUrl' => $store->get('gowa_base_url', ''),
            'hiosoUrl' => $store->get('hioso_url', ''),
            'hiosoUsernameConfigured' => $store->hasSecret('hioso_username'),
            'hiosoPasswordConfigured' => $store->hasSecret('hioso_password'),
            'gowaDeviceId' => $m->setting('gowa_device_id', (string) env('gowa.deviceId', 'billing')),
            'portalDisplayConfig' => \App\Libraries\PortalDisplayConfig::normalize(
                $m->setting('portal_display_config')
            ),
            'genieacsUsernameConfigured' => $store->hasSecret('genieacs_username'),
            'genieacsPasswordConfigured' => $store->hasSecret('genieacs_password'),
            'gowaUsernameConfigured' => $store->hasSecret('gowa_username'),
            'gowaPasswordConfigured' => $store->hasSecret('gowa_password'),

            // Kredensial hanya dikirim melalui endpoint admin terautentikasi.
            'genieacsUsername' => $store->getSecret('genieacs_username', ''),
            'genieacsPassword' => $store->getSecret('genieacs_password', ''),
            'gowaUsername' => $store->getSecret('gowa_username', ''),
            'gowaPassword' => $store->getSecret('gowa_password', ''),
            'telegramBotEnabled' => filter_var($store->get('telegram_bot_enabled', 'false'), FILTER_VALIDATE_BOOLEAN),
            'telegramBotTokenConfigured' => $store->hasSecret('telegram_bot_token'),
            'telegramAuthorizedChatIds' => $store->get('telegram_authorized_chat_ids', ''),
        ]);
    }

    public function saveSettings()
    {
        if ($r = $this->guard()) {
            return $r;
        }

        $d = $this->request->getJSON(true) ?: $this->request->getPost();

        if (!is_array($d)) {
            return $this->json([
                'success' => false,
                'message' => 'Format pengaturan tidak valid.',
            ], 422);
        }

        if (array_key_exists('portalDisplayConfig', $d)
            && !is_array($d['portalDisplayConfig'])) {
            return $this->json([
                'success' => false,
                'message' => 'Format konfigurasi Portal User tidak valid.',
            ], 422);
        }

        $m = new PortalModel();
        $store = new ConfigStore();

        if (array_key_exists('virtualParameters', $d)) {
            $defaults = [
                'pppoe' => 'VirtualParameters.pppoeUsername2',
                'wanBridge' => 'VirtualParameters.WANBridge',
                'rxPower' => 'VirtualParameters.RXPower',
                'temperature' => 'VirtualParameters.gettemp',
                'activeDevices' => 'VirtualParameters.activedevices',
                'superAdmin' => 'VirtualParameters.superAdmin',
                'superPassword' => 'VirtualParameters.superPassword',
                'userAdmin' => 'VirtualParameters.userAdmin',
                'userPassword' => 'VirtualParameters.userPassword',
            ];
            $values = $d['virtualParameters'];
            if (!is_array($values)) {
                return $this->json(['success' => false, 'message' => 'Format Virtual Parameters tidak valid.'], 422);
            }
            foreach ($defaults as $key => $default) {
                $value = trim((string) ($values[$key] ?? ''));
                if ($value === '' || !preg_match('/^[A-Za-z0-9_.-]+$/', $value)) {
                    return $this->json(['success' => false, 'message' => 'Nama parameter ' . $key . ' wajib diisi dan hanya boleh berisi huruf, angka, titik, garis bawah, atau tanda hubung.'], 422);
                }
                $values[$key] = $value;
            }
            $store->set('genieacs_virtual_parameters', json_encode(array_intersect_key($values, $defaults), JSON_UNESCAPED_SLASHES));
        }

        if (array_key_exists('wanParameters', $d)) {
            $defaults = [
                'name' => 'Name',
                'vlan' => 'X_CT-COM_VLANID,X_HW_VLAN,VLANID,VLANIdentifier',
                'ipAddress' => 'ExternalIPAddress',
                'username' => 'Username',
                'service' => 'X_CT-COM_ServiceList,X_HW_SERVICELIST,X_CT-COM_ServiceName',
                'type' => 'ConnectionType',
                'nat' => 'NATEnabled',
                'status' => 'ConnectionStatus',
                'lanBindings' => 'X_CT-COM_LANBIND,X_HW_LANBIND,X_CT-COM_LANInterface,X_CT-COM_LANBinding',
                'wifiBindings' => 'X_CT-COM_WLANBIND,X_HW_WLANBIND,X_CT-COM_WLANInterface,X_CT-COM_WLANBinding',
            ];
            $values = $d['wanParameters'];
            if (!is_array($values)) {
                return $this->json(['success' => false, 'message' => 'Format WAN Parameter Mapping tidak valid.'], 422);
            }

            $clean = [];
            foreach ($defaults as $key => $default) {
                $raw = trim((string) ($values[$key] ?? $default));
                if ($raw === '' || !preg_match('/^[A-Za-z0-9_.,-]+$/', $raw)) {
                    return $this->json([
                        'success' => false,
                        'message' => 'Mapping WAN ' . $key . ' tidak valid. Gunakan nama parameter GenieACS, pisahkan beberapa alternatif dengan koma.',
                    ], 422);
                }
                $aliases = array_values(array_unique(array_filter(array_map('trim', explode(',', $raw)))));
                if (!$aliases) {
                    return $this->json(['success' => false, 'message' => 'Mapping WAN ' . $key . ' wajib diisi.'], 422);
                }
                $clean[$key] = implode(',', $aliases);
            }

            $store->set('genieacs_wan_parameters', json_encode($clean, JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR));
        }

        if (array_key_exists('acsParameterDefinitions', $d)) {
            $definitions = $d['acsParameterDefinitions'];
            if (!is_array($definitions) || count($definitions) > 200) {
                return $this->json(['success' => false, 'message' => 'Daftar master parameter ACS tidak valid (maksimal 200 field).'], 422);
            }
            $allowedGroups = ['wan', 'ssid', 'system', 'rx_power', 'custom'];
            $allowedTypes = ['string', 'number', 'boolean', 'list', 'object'];
            $db = db_connect();
            $db->transStart();
            foreach ($definitions as $index => $item) {
                if (!is_array($item)) {
                    $db->transRollback();
                    return $this->json(['success' => false, 'message' => 'Format field master parameter tidak valid.'], 422);
                }
                $key = strtolower(trim((string) ($item['parameter_key'] ?? '')));
                $group = strtolower(trim((string) ($item['group_key'] ?? 'custom')));
                $label = trim((string) ($item['label'] ?? ''));
                $type = strtolower(trim((string) ($item['data_type'] ?? 'string')));
                $active = filter_var($item['is_active'] ?? true, FILTER_VALIDATE_BOOLEAN);
                if (!preg_match('/^[a-z][a-z0-9_]{1,79}$/', $key)
                    || !in_array($group, $allowedGroups, true)
                    || $label === '' || mb_strlen($label) > 100
                    || !in_array($type, $allowedTypes, true)) {
                    $db->transRollback();
                    return $this->json(['success' => false, 'message' => 'Key, grup, label, atau tipe data master parameter tidak valid pada baris ' . ($index + 1) . '.'], 422);
                }
                $existing = $db->table('acs_parameter_definitions')->where('parameter_key', $key)->get()->getRowArray();
                $row = [
                    'parameter_key' => $key,
                    'group_key' => $group,
                    'label' => $label,
                    'data_type' => $type,
                    'is_active' => $active ? 1 : 0,
                    'sort_order' => (int) ($item['sort_order'] ?? (($index + 1) * 10)),
                    'updated_at' => date('Y-m-d H:i:s'),
                ];
                if ($existing) {
                    $db->table('acs_parameter_definitions')->where('id', $existing['id'])->update($row);
                } else {
                    $row['created_at'] = date('Y-m-d H:i:s');
                    $db->table('acs_parameter_definitions')->insert($row);
                }
            }
            $db->transComplete();
            if ($db->transStatus() === false) {
                return $this->json(['success' => false, 'message' => 'Gagal menyimpan master parameter ACS ke database.'], 500);
            }
        }

        if (array_key_exists('rxPowerRanges', $d)) {
            $ranges = $d['rxPowerRanges'];
            if (!is_array($ranges) || !isset($ranges['excellent'], $ranges['fair'])
                || !is_numeric($ranges['excellent']) || !is_numeric($ranges['fair'])
                || (float) $ranges['excellent'] <= (float) $ranges['fair']) {
                return $this->json(['success' => false, 'message' => 'Batas Excellent harus lebih tinggi daripada batas Fair dan keduanya harus berupa angka.'], 422);
            }
            $store->set('ont_rx_power_ranges', json_encode([
                'excellent' => (float) $ranges['excellent'],
                'fair' => (float) $ranges['fair'],
            ]));
        }

        if (array_key_exists('ontRefreshIntervals', $d)) {
            $intervals = $d['ontRefreshIntervals'];
            $keys = ['deviceData', 'mappingData', 'dashboardData', 'deviceStatus', 'onlineThreshold'];
            if (!is_array($intervals)) {
                return $this->json(['success' => false, 'message' => 'Format interval refresh tidak valid.'], 422);
            }
            $clean = [];
            foreach ($keys as $key) {
                $value = $intervals[$key] ?? null;
                $minimum = $key === 'onlineThreshold' ? 1 : 0.5;
                $maximum = $key === 'onlineThreshold' ? 10080 : 1440;

                if (
                    !is_numeric($value)
                    || !is_finite((float) $value)
                    || (float) $value < $minimum
                    || (float) $value > $maximum
                ) {
                    $minimumLabel = $key === 'onlineThreshold' ? '1' : '0.5';
                    $maximumLabel = $key === 'onlineThreshold' ? '10080' : '1440';
                    return $this->json([
                        'success' => false,
                        'message' => 'Nilai ' . $key . ' minimal ' . $minimumLabel
                            . ' menit dan maksimal ' . $maximumLabel . ' menit.',
                    ], 422);
                }

                $clean[$key] = (float) $value;
            }
            $store->set('ont_refresh_intervals', json_encode($clean, JSON_THROW_ON_ERROR));
        }

        $plainFields = [
            'appName' => 'app_name',
            'appUrl' => 'app_url',
            'genieacsUrl' => 'genieacs_url',
            'gowaBaseUrl' => 'gowa_base_url',
            'gowaDeviceId' => 'gowa_device_id',
            'telegramAuthorizedChatIds' => 'telegram_authorized_chat_ids'
        ];

        if (array_key_exists('hiosoUrl', $d)) {
            $hiosoUrl = trim((string) $d['hiosoUrl']);
            $urlParts = $hiosoUrl !== '' ? parse_url($hiosoUrl) : false;

            if (
                !$urlParts ||
                !in_array(strtolower($urlParts['scheme'] ?? ''), ['http', 'https'], true) ||
                empty($urlParts['host']) ||
                isset($urlParts['user']) ||
                isset($urlParts['pass'])
            ) {
                return $this->json([
                    'success' => false,
                    'message' => 'URL HIOSO tidak valid. Gunakan alamat HTTP atau HTTPS.'
                ], 422);
            }

            $store->set('hioso_url', rtrim($hiosoUrl, '/'));
        }

        foreach ($plainFields as $input => $key) {
            if (array_key_exists($input, $d)) {
                $value = trim((string) $d[$input]);
                $m->saveSetting($key, $value);
            }
        }

        if (array_key_exists('ssidIndexes', $d)) {
            $indexes = is_array($d['ssidIndexes']) ? $d['ssidIndexes'] : [];

            $indexes = array_values(array_unique(array_filter(
                array_map('intval', $indexes),
                static fn ($v) => $v >= 1 && $v <= 8
            )));

            $m->saveSetting(
                'ssid_indexes',
                json_encode($indexes)
            );
        }

        if (array_key_exists('telegramBotEnabled', $d)) {
            $enabled = filter_var($d['telegramBotEnabled'], FILTER_VALIDATE_BOOLEAN);
            $chatIdsRaw = trim((string) ($d['telegramAuthorizedChatIds'] ?? $store->get('telegram_authorized_chat_ids', '')));
            $chatIdParts = array_values(array_unique(array_map(
                'trim',
                preg_split('/[,;\\s]+/', $chatIdsRaw, -1, PREG_SPLIT_NO_EMPTY) ?: []
            )));
            $invalidChatIds = array_filter($chatIdParts, static fn ($id) => preg_match('/^-?\\d{1,20}$/', $id) !== 1);
            if ($invalidChatIds) {
                return $this->json(['success' => false, 'message' => 'Authorized Chat IDs harus berupa angka dan dipisahkan dengan koma.'], 422);
            }
            $chatIds = $chatIdParts;
            if (count($chatIds) > 10) {
                return $this->json(['success' => false, 'message' => 'Maksimal 10 Authorized Chat IDs.'], 422);
            }
            if (isset($d['telegramBotToken']) && trim((string) $d['telegramBotToken']) !== ''
                && !preg_match('/^\\d{5,15}:[A-Za-z0-9_-]{20,}$/', trim((string) $d['telegramBotToken']))) {
                return $this->json(['success' => false, 'message' => 'Format Bot Token tidak valid. Periksa kembali token dari @BotFather.'], 422);
            }
            $hasToken = $store->hasSecret('telegram_bot_token')
                || (isset($d['telegramBotToken']) && trim((string) $d['telegramBotToken']) !== '');
            if ($enabled && (!$hasToken || !$chatIds)) {
                return $this->json(['success' => false, 'message' => 'Bot Token dan minimal satu Authorized Chat ID wajib tersedia sebelum bot diaktifkan.'], 422);
            }
            $store->set('telegram_bot_enabled', $enabled ? 'true' : 'false');
            $store->set('telegram_authorized_chat_ids', implode(',', $chatIds));
        }
        if (!empty($d['clearTelegramBotToken'])) {
            $store->setSecret('telegram_bot_token', null);
            $store->set('telegram_bot_enabled', 'false');
        }

        if (array_key_exists('forceHttps', $d)) {
            $value = filter_var(
                $d['forceHttps'],
                FILTER_VALIDATE_BOOLEAN
            ) ? 'true' : 'false';

            $store->set('force_https', $value);
        }

        $secretFields = [
            'genieacsUsername' => 'genieacs_username',
            'genieacsPassword' => 'genieacs_password',
            'gowaUsername' => 'gowa_username',
            'gowaPassword' => 'gowa_password',
            'hiosoUsername' => 'hioso_username',
            'hiosoPassword' => 'hioso_password',
            'telegramBotToken' => 'telegram_bot_token'
        ];

        foreach ($secretFields as $input => $key) {
            if (isset($d[$input]) && trim((string) $d[$input]) !== '') {
                $store->setSecret($key, trim((string) $d[$input]));
            }
        }

        if (array_key_exists('portalDisplayConfig', $d)) {
            $config = \App\Libraries\PortalDisplayConfig::normalize(
                json_encode($d['portalDisplayConfig'], JSON_UNESCAPED_UNICODE)
            );

            $m->saveSetting(
                'portal_display_config',
                json_encode(
                    $config,
                    JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR
                )
            );
        }

        // Audit log hanya menyimpan nama pengaturan yang diubah.
        // Tidak pernah mencatat password atau kredensial.
        $safeChanges = array_values(array_intersect(
            array_keys($d),
            [
                'appName',
                'appUrl',
                'genieacsUrl',
                'ssidIndexes',
                'forceHttps',
                'gowaBaseUrl',
                'gowaDeviceId',
                'hiosoUrl',
                'portalDisplayConfig',
                'telegramBotEnabled',
                'telegramAuthorizedChatIds'
            ]
        ));

        foreach (array_keys($secretFields) as $secretInput) {
            if (isset($d[$secretInput]) && trim((string) $d[$secretInput]) !== '') {
                $safeChanges[] = $secretInput . ':updated';
            }
        }

        $m->log(
            'settings.updated',
            session('admin.username'),
            ['changed' => $safeChanges]
        );

        return $this->json(['success' => true]);
    }

    public function testTelegramBot()
    {
        if ($r = $this->guard()) {
            return $r;
        }

        try {
            $result = (new \App\Libraries\TelegramBot())->test();
            return $this->json([
                'success' => true,
                'message' => 'Token valid dan webhook berhasil dipasang. Bot @' . $result['botUsername'] . ' siap menerima interaksi dari ' . $result['authorizedChats'] . ' Chat ID.',
                'botUsername' => $result['botUsername'],
                'webhookUrl' => $result['webhookUrl'],
                'authorizedChats' => $result['authorizedChats'],
                'webhookInfo' => $result['webhookInfo'] ?? [],
            ]);
        } catch (\Throwable $e) {
            log_message('error', 'Telegram bot webhook setup failed: {error}', ['error' => $e->getMessage()]);
            return $this->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        }
    }

    public function telegramBotToken()
    {
        if ($r = $this->guard()) {
            return $r;
        }

        $token = (new \App\Libraries\ConfigStore())->getSecret('telegram_bot_token', '');
        if ($token === '') {
            return $this->json(['success' => false, 'message' => 'Bot Token belum tersimpan.'], 404);
        }

        return $this->json(['success' => true, 'token' => $token]);
    }

    public function vendorProfiles()
    {
        if ($r = $this->guard()) {
            return $r;
        }

        $rows = db_connect()->table('acs_vendor_profiles')
            ->orderBy('match_priority', 'ASC')
            ->orderBy('vendor_name', 'ASC')
            ->get()->getResultArray();

        return $this->json(['success' => true, 'profiles' => $rows]);
    }

    public function saveVendorProfile()
    {
        if ($r = $this->guard()) return $r;
        $d = $this->request->getJSON(true) ?: $this->request->getPost();
        if (!is_array($d)) return $this->json(['success' => false, 'message' => 'Format profil vendor tidak valid.'], 422);

        $vendor = trim((string) ($d['vendor_name'] ?? ''));
        $manufacturer = trim((string) ($d['manufacturer'] ?? ''));
        $oui = strtoupper(preg_replace('/[^0-9A-F]/i', '', (string) ($d['oui'] ?? '')));
        $productClass = trim((string) ($d['product_class'] ?? ''));
        $model = trim((string) ($d['model'] ?? ''));
        $manufacturerPatterns = trim((string) ($d['manufacturer_patterns'] ?? $manufacturer));
        $productPatterns = trim((string) ($d['product_patterns'] ?? $productClass . ($model !== '' ? ', ' . $model : '')));
        $description = trim((string) ($d['description'] ?? ''));
        $priority = (int) ($d['match_priority'] ?? 100);
        $active = filter_var($d['is_active'] ?? true, FILTER_VALIDATE_BOOLEAN);
        $parameterPathsInput = $d['parameter_paths'] ?? [];
        if (is_string($parameterPathsInput)) {
            $parameterPathsInput = trim($parameterPathsInput) === '' ? [] : json_decode($parameterPathsInput, true);
        }
        if (!is_array($parameterPathsInput)) {
            return $this->json(['success' => false, 'message' => 'Format Parameter Paths harus berupa objek JSON yang valid.'], 422);
        }
        $parameterPaths = [];
        foreach ($parameterPathsInput as $key => $pathValue) {
            $key = (string) $key;
            if (!is_string($pathValue)) {
                return $this->json(['success' => false, 'message' => 'Nilai Parameter Paths harus berupa teks pada field ' . $key . '.'], 422);
            }
            $pathValue = trim($pathValue);
            if (!preg_match('/^[a-z][a-z0-9_]{0,79}$/', $key) || mb_strlen($pathValue) > 2000
                || ($pathValue !== '' && !preg_match('/^[A-Za-z0-9_.*-]+(?:\\.[A-Za-z0-9_.*-]+)*(?:,[A-Za-z0-9_.*-]+(?:\\.[A-Za-z0-9_.*-]+)*)*$/', $pathValue))) {
                return $this->json(['success' => false, 'message' => 'Parameter Paths tidak valid pada field ' . $key . '. Gunakan path GenieACS dipisahkan koma.'], 422);
            }
            $parameterPaths[$key] = $pathValue;
        }
        $parameterPathsJson = $parameterPaths
            ? json_encode($parameterPaths, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)
            : null;

        $fields = [
            'parameter_prefix' => 100,
            'manufacturer_patterns' => 2000,
            'product_patterns' => 2000,
            'service_list_path' => 500,
            'lan_binding_path' => 500,
            'vlan_id_path' => 500,
            'http_wan_enable_path' => 500,
            'firewall_level_path' => 500,
            'super_admin_username_path' => 500,
            'super_admin_password_path' => 500,
            'user_admin_username_path' => 500,
            'user_admin_password_path' => 500,
        ];
        $extra = [];
        foreach ($fields as $key => $max) {
            $value = trim((string) ($d[$key] ?? ''));
            if (mb_strlen($value) > $max) return $this->json(['success' => false, 'message' => 'Field ' . $key . ' melebihi batas karakter.'], 422);
            $extra[$key] = $value;
        }
        if ($vendor === '' || mb_strlen($vendor) > 100
            || mb_strlen($manufacturer) > 150 || mb_strlen($productClass) > 150
            || mb_strlen($model) > 150 || mb_strlen($description) > 255
            || mb_strlen($manufacturerPatterns) > 2000 || mb_strlen($productPatterns) > 2000
            || ($oui !== '' && !preg_match('/^[0-9A-F]{6,12}$/', $oui))
            || $priority < 0 || $priority > 9999) {
            return $this->json(['success' => false, 'message' => 'Nama vendor, panjang data, format OUI, atau prioritas tidak valid.'], 422);
        }

        $db = db_connect();
        $id = (int) ($d['id'] ?? 0);
        $row = array_merge([
            'vendor_name' => $vendor, 'manufacturer' => $manufacturer, 'oui' => $oui,
            'product_class' => $productClass, 'model' => $model, 'description' => $description,
            'match_priority' => $priority, 'is_active' => $active ? 1 : 0,
            'updated_at' => date('Y-m-d H:i:s'),
            'parameter_paths' => $parameterPathsJson,
        ], $extra, [
            'manufacturer_patterns' => $manufacturerPatterns,
            'product_patterns' => $productPatterns,
        ]);
        if ($id > 0) {
            $existingProfile = $db->table('acs_vendor_profiles')->where('id', $id)->get()->getRowArray();
            if (!$existingProfile) {
                return $this->json(['success' => false, 'message' => 'Profil vendor tidak ditemukan.'], 404);
            }
            if (strcasecmp((string) ($existingProfile['vendor_name'] ?? ''), 'Default / Generic') === 0
                && $vendor !== 'Default / Generic') {
                return $this->json(['success' => false, 'message' => 'Nama profil Default / Generic adalah identitas sistem dan tidak dapat diganti.'], 422);
            }
            $db->table('acs_vendor_profiles')->where('id', $id)->update($row);
        } else {
            $row['created_at'] = date('Y-m-d H:i:s');
            $db->table('acs_vendor_profiles')->insert($row);
            $id = (int) $db->insertID();
        }

        $this->audit('acs.vendor_profile_saved', session('admin.username'), [
            'profileId' => $id, 'vendor' => $vendor, 'manufacturerPatterns' => $manufacturerPatterns,
            'productPatterns' => $productPatterns, 'active' => $active,
        ]);
        return $this->json(['success' => true, 'id' => $id, 'message' => 'Profil vendor berhasil disimpan.']);
    }

    public function deleteVendorProfile($id)
    {
        if ($r = $this->guard()) {
            return $r;
        }

        $id = (int) $id;
        $db = db_connect();
        $profile = $db->table('acs_vendor_profiles')->where('id', $id)->get()->getRowArray();
        if (!$profile) {
            return $this->json(['success' => false, 'message' => 'Profil vendor tidak ditemukan.'], 404);
        }
        if (strcasecmp((string) ($profile['vendor_name'] ?? ''), 'Default / Generic') === 0) {
            return $this->json(['success' => false, 'message' => 'Profil Default / Generic tidak dapat dihapus karena menjadi konfigurasi bersama perangkat.'], 422);
        }

        $db->table('acs_vendor_profiles')->where('id', $id)->delete();
        $this->audit('acs.vendor_profile_deleted', session('admin.username'), [
            'profileId' => $id,
            'vendor' => $profile['vendor_name'],
        ]);

        return $this->json(['success' => true, 'message' => 'Profil vendor berhasil dihapus.']);
    }


    public function vendorWifiSecurityConfigs()
    {
        if ($r = $this->guard()) return $r;
        $rows = db_connect()->table('acs_vendor_wifi_security_configs w')
            ->select('w.*, v.vendor_name')
            ->join('acs_vendor_profiles v', 'v.id = w.vendor_profile_id', 'left')
            ->orderBy('w.id', 'DESC')->get()->getResultArray();
        return $this->json(['success' => true, 'configs' => $rows]);
    }

    public function saveVendorWifiSecurityConfig()
    {
        if ($r = $this->guard()) return $r;
        $d = $this->request->getJSON(true) ?: $this->request->getPost();
        if (!is_array($d)) return $this->json(['success' => false, 'message' => 'Format konfigurasi tidak valid.'], 422);

        $id = (int) ($d['id'] ?? 0);
        $vendorProfileId = (int) ($d['vendor_profile_id'] ?? 0);
        $classes = trim((string) ($d['product_classes'] ?? ''));
        $path = trim((string) ($d['password_parameter_path'] ?? ''));
        $security = trim((string) ($d['security_types_mapping'] ?? ''));
        $db = db_connect();
        $vendorProfile = null;
        if ($vendorProfileId > 0) {
            $vendorProfile = $db->table('acs_vendor_profiles')->where('id', $vendorProfileId)->where('is_active', 1)->get()->getRowArray();
            if (!$vendorProfile) return $this->json(['success' => false, 'message' => 'Profil vendor tidak ditemukan atau tidak aktif.'], 422);
            if ($classes === '') {
                $classes = trim((string) (($vendorProfile['product_patterns'] ?? '') ?: ($vendorProfile['product_class'] ?? '')));
            }
        }
        // Product Class is optional for a shared/default WiFi Security Config.
        // When a vendor profile is selected, the profile itself scopes the config.
        if (($vendorProfileId > 0 && $classes === '') || $path === ''
            || mb_strlen($classes) > 3000 || mb_strlen($path) > 1000 || mb_strlen($security) > 1000
            || ($classes !== '' && !preg_match('/^[A-Za-z0-9_.*:,()\/+ -]+$/', $classes))
            || !preg_match('/^[A-Za-z0-9_.*:, -]+$/', $path)
            || ($security !== '' && !preg_match('/^[A-Za-z0-9_.*+\/,(): -]+$/', $security))) {
            return $this->json(['success' => false, 'message' => 'Product Class, path, atau security mapping tidak valid.'], 422);
        }

        $row = [
            'vendor_profile_id' => $vendorProfileId > 0 ? $vendorProfileId : null,
            'product_classes' => $classes,
            'password_parameter_path' => $path,
            'security_types_mapping' => $security,
            'updated_at' => date('Y-m-d H:i:s'),
        ];
        if ($id > 0) {
            if (!$db->table('acs_vendor_wifi_security_configs')->where('id', $id)->countAllResults()) {
                return $this->json(['success' => false, 'message' => 'WiFi Security Config tidak ditemukan.'], 404);
            }
            $db->table('acs_vendor_wifi_security_configs')->where('id', $id)->update($row);
        } else {
            $row['created_at'] = date('Y-m-d H:i:s');
            $db->table('acs_vendor_wifi_security_configs')->insert($row);
            $id = (int) $db->insertID();
        }
        $this->audit('acs.vendor_wifi_security_saved', session('admin.username'), ['configId' => $id, 'productClasses' => $classes]);
        return $this->json(['success' => true, 'id' => $id, 'message' => 'WiFi Security Config berhasil disimpan.']);
    }

    public function deleteVendorWifiSecurityConfig($id)
    {
        if ($r = $this->guard()) return $r;
        $id = (int) $id;
        $db = db_connect();
        $config = $db->table('acs_vendor_wifi_security_configs')->where('id', $id)->get()->getRowArray();
        if (!$config) return $this->json(['success' => false, 'message' => 'WiFi Security Config tidak ditemukan.'], 404);
        $db->table('acs_vendor_wifi_security_configs')->where('id', $id)->delete();
        $this->audit('acs.vendor_wifi_security_deleted', session('admin.username'), ['configId' => $id]);
        return $this->json(['success' => true, 'message' => 'WiFi Security Config berhasil dihapus.']);
    }

    /**
     * Menguji koneksi HIOSO dengan request GET read-only.
     */
    public function testHiosoConnection()
    {
        if ($r = $this->guard()) {
            return $r;
        }

        // Lepaskan lock session sebelum request jaringan ke HIOSO agar AJAX lain tidak ikut tertahan.
        session()->close();

        try {
            $client = new HiosoClient();
            $result = $client->testConnection();

            return $this->json($result);
        } catch (\Throwable $e) {
            log_message(
                'error',
                'HIOSO connection test failed: {error}',
                ['error' => $e->getMessage()]
            );

            return $this->json([
                'success' => false,
                'status' => 0,
                'message' => 'Pengujian koneksi HIOSO gagal. Periksa konfigurasi dan log server.'
            ], 500);
        }
    }

    /**
     * Mengambil daftar ONU dari kedua port PON HIOSO.
     * Seluruh komunikasi ke OLT hanya menggunakan GET.
     */
    public function hiosoOnus()
    {
        if ($r = $this->guard()) {
            return $r;
        }

        // HIOSO dapat merespons lambat; jangan tahan lock session selama I/O jaringan.
        session()->close();

        try {
            $client = new HiosoClient();
            $onus = [];

            foreach (['0/1/1', '0/1/2'] as $pon) {
                $onus = array_merge($onus, $client->getOnuList($pon));
            }

            $online = count(array_filter(
                $onus,
                static fn ($onu) => $onu['status'] === 'up'
            ));

            $offline = count(array_filter(
                $onus,
                static fn ($onu) => $onu['status'] === 'down'
            ));

            return $this->json([
                'success' => true,
                'summary' => [
                    'total' => count($onus),
                    'online' => $online,
                    'offline' => $offline,
                ],
                'onus' => $onus,
            ]);
        } catch (\Throwable $e) {
            log_message(
                'error',
                'HIOSO ONU list failed: {error}',
                ['error' => $e->getMessage()]
            );

            return $this->json([
                'success' => false,
                'message' => 'Gagal mengambil daftar ONU dari HIOSO. Periksa koneksi dan log server.'
            ], 502);
        }
    }

    public function uploadLogo()
    {
        if ($r = $this->guard()) {
            return $r;
        }

        $f = $this->request->getFile('logo');

        if (!$f || !$f->isValid() || $f->getSizeByUnit('mb') > 2) {
            return $this->json([
                'success' => false,
                'message' => 'File tidak valid atau lebih dari 2 MB.'
            ], 422);
        }

        $mime = $f->getMimeType();
        $sizeBytes = $f->getSize();
        $extensions = [
            'image/png' => ['extension' => 'png', 'type' => IMAGETYPE_PNG],
            'image/jpeg' => ['extension' => 'jpg', 'type' => IMAGETYPE_JPEG],
            'image/gif' => ['extension' => 'gif', 'type' => IMAGETYPE_GIF],
            'image/webp' => ['extension' => 'webp', 'type' => IMAGETYPE_WEBP],
        ];

        // Periksa isi file sebagai gambar sungguhan, bukan hanya MIME dari header.
        $imageInfo = @getimagesize($f->getTempName());
        if (
            !isset($extensions[$mime]) ||
            !is_array($imageInfo) ||
            ($imageInfo[2] ?? null) !== ($extensions[$mime]['type'] ?? null) ||
            (int) ($imageInfo[0] ?? 0) < 1 ||
            (int) ($imageInfo[1] ?? 0) < 1 ||
            (int) ($imageInfo[0] ?? 0) > 4096 ||
            (int) ($imageInfo[1] ?? 0) > 4096
        ) {
            return $this->json([
                'success' => false,
                'message' => 'File harus berupa gambar PNG, JPG, GIF, atau WEBP yang valid dengan ukuran dimensi maksimal 4096 x 4096 piksel.'
            ], 422);
        }

        $uploadDir = FCPATH . 'uploads';
        if (!is_dir($uploadDir) && !mkdir($uploadDir, 0755, true) && !is_dir($uploadDir)) {
            return $this->json([
                'success' => false,
                'message' => 'Direktori upload logo tidak tersedia.'
            ], 500);
        }

        if (!is_writable($uploadDir)) {
            log_message('error', 'Logo upload directory is not writable: {path}', [
                'path' => $uploadDir,
            ]);

            return $this->json([
                'success' => false,
                'message' => 'Folder penyimpanan logo tidak dapat ditulis oleh PHP-FPM. Jalankan helper konfigurasi aaPanel.',
            ], 500);
        }

        $n = 'logo_' . bin2hex(random_bytes(8)) . '.' . $extensions[$mime]['extension'];
        try {
            $f->move($uploadDir, $n);
        } catch (\\Throwable $e) {
            log_message('error', 'Logo upload move failed: {error}', [
                'error' => $e->getMessage(),
                'path' => $uploadDir,
            ]);

            return $this->json([
                'success' => false,
                'message' => 'Logo gagal disimpan. Periksa permission folder public/uploads/.',
            ], 500);
        }

        $url = '/uploads/' . $n;
        (new PortalModel())->saveSetting('logo_url', $url);
        $this->audit('admin.logo_uploaded', session('admin.username'), [
            'filename' => $n,
            'mime' => $mime,
            'sizeBytes' => $sizeBytes,
        ]);

        return $this->json([
            'success' => true,
            'logoUrl' => $url
        ]);
    }

    public function deleteLogo()
    {
        if ($r = $this->guard()) {
            return $r;
        }

        $m = new PortalModel();
        $old = $m->setting('logo_url');

        if ($old && str_starts_with($old, '/uploads/')) {
            $filename = basename($old);
            $uploadDir = realpath(FCPATH . 'uploads');
            $oldPath = $uploadDir !== false
                ? realpath($uploadDir . DIRECTORY_SEPARATOR . $filename)
                : false;

            if (
                $oldPath !== false &&
                dirname($oldPath) === $uploadDir &&
                is_file($oldPath)
            ) {
                @unlink($oldPath);
            }
        }

        $m->saveSetting('logo_url', null);
        $this->audit('admin.logo_deleted', session('admin.username'));

        return $this->json(['success' => true]);
    }

    public function credentials()
    {
        if ($r = $this->guard()) {
            return $r;
        }

        $d = $this->request->getJSON(true) ?: $this->request->getPost();
        $a = session('admin');

        $row = db_connect()->table('admins')
            ->where('id', $a['id'])
            ->get()->getRowArray();

        if (!$row || !password_verify(
            (string) ($d['currentPassword'] ?? ''),
            $row['password_hash']
        )) {
            return $this->json([
                'success' => false,
                'message' => 'Password saat ini salah.'
            ], 422);
        }

        $u = trim((string) ($d['username'] ?? $row['username']));

        if (!preg_match('/^[A-Za-z0-9._-]{3,80}$/', $u)) {
            return $this->json([
                'success' => false,
                'message' => 'Username harus 3-80 karakter dan hanya boleh berisi huruf, angka, titik, garis bawah, atau tanda hubung.'
            ], 422);
        }

        $duplicate = db_connect()->table('admins')
            ->where('username', $u)
            ->where('id !=', $row['id'])
            ->countAllResults();

        if ($duplicate > 0) {
            return $this->json([
                'success' => false,
                'message' => 'Username sudah digunakan. Silakan pilih username lain.'
            ], 409);
        }

        $up = ['username' => $u];

        if (!empty($d['newPassword'])) {
            if (strlen($d['newPassword']) < 8) {
                return $this->json([
                    'success' => false,
                    'message' => 'Password minimal 8 karakter.'
                ], 422);
            }

            $up['password_hash'] = password_hash(
                $d['newPassword'],
                PASSWORD_DEFAULT
            );
        }

        db_connect()->table('admins')->where('id', $row['id'])->update($up);
        session()->set('admin.username', $u);
        $this->audit('admin.credentials_updated', $u, [
            'usernameChanged' => $u !== (string) $row['username'],
            'passwordChanged' => !empty($d['newPassword']),
        ]);

        return $this->json(['success' => true]);
    }

    /**
     * Meminta GenieACS mengambil ulang parameter perangkat dari ONT.
     * Device ID diverifikasi terlebih dahulu agar aksi tidak dikirim ke ID kosong.
     */
    public function refreshDeviceDetail()
    {
        if ($response = $this->guard()) return $response;
        $data = $this->request->getJSON(true) ?: $this->request->getPost();
        $deviceId = trim((string) ($data['deviceId'] ?? ''));
        $objectName = trim((string) ($data['objectName'] ?? ''));

        if ($deviceId === '' || mb_strlen($deviceId) > 512
            || ($objectName !== '' && !preg_match('/^[A-Za-z0-9_.-]+$/', $objectName))) {
            return $this->json(['success' => false, 'message' => 'Identitas perangkat atau objek refresh tidak valid.'], 422);
        }

        try {
            // Kirim task langsung ke NBI GenieACS; hindari lookup terpisah
            // yang dapat false-negative akibat perbedaan encoding _id.
            $client = new GenieAcsClient();
            $result = $client->refreshObject($deviceId, $objectName, true);

            $this->audit('acs.device_detail_refresh_requested', session('admin.username'), [
                'deviceId' => $deviceId, 'objectName' => $objectName,
            ]);

            return $this->json([
                'success' => true,
                'message' => 'Permintaan Summon berhasil dikirim ke GenieACS.',
                'taskId' => $result['taskId'] ?? '',
                'httpStatus' => $result['httpStatus'] ?? null,
            ]);
        } catch (\Throwable $e) {
            log_message('error', 'Device detail refresh gagal: {error}', ['error' => $e->getMessage()]);
            return $this->json([
                'success' => false,
                'message' => 'GenieACS gagal menerima Summon: ' . $e->getMessage(),
            ], 502);
        }
    }

    /**
     * Mengirim Summon All untuk banyak ONT melalui satu request portal.
     * Task ke NBI GenieACS diproses paralel dengan concurrency terbatas.
     */
    public function summonDevicesBulk()
    {
        if ($response = $this->guard()) return $response;

        $data = $this->request->getJSON(true) ?: $this->request->getPost();
        $rawIds = $data['deviceIds'] ?? null;
        $objectName = trim((string) ($data['objectName'] ?? ''));

        if (!is_array($rawIds) || count($rawIds) < 1 || count($rawIds) > 100
            || ($objectName !== '' && !preg_match('/^[A-Za-z0-9_.-]+$/', $objectName))) {
            return $this->json([
                'success' => false,
                'message' => 'Daftar ONT tidak valid. Pilih 1 sampai 100 perangkat.',
            ], 422);
        }

        $deviceIds = [];
        foreach ($rawIds as $rawId) {
            if (!is_string($rawId) && !is_numeric($rawId)) {
                return $this->json(['success' => false, 'message' => 'Device ID tidak valid.'], 422);
            }

            $deviceId = trim((string) $rawId);
            if ($deviceId === '' || mb_strlen($deviceId) > 512) {
                return $this->json(['success' => false, 'message' => 'Device ID tidak valid.'], 422);
            }
            $deviceIds[] = $deviceId;
        }

        $deviceIds = array_values(array_unique($deviceIds));
        if (count($deviceIds) < 1 || count($deviceIds) > 100) {
            return $this->json([
                'success' => false,
                'message' => 'Jumlah ONT yang dipilih tidak valid.',
            ], 422);
        }

        try {
            $client = new GenieAcsClient();
            $results = $client->refreshObjectsBulk($deviceIds, $objectName, true, 5);
            $successCount = count(array_filter(
                $results,
                static fn ($item) => !empty($item['success'])
            ));
            $failedCount = count($results) - $successCount;

            $this->audit('acs.device_detail_bulk_refresh_requested', session('admin.username'), [
                'requestedCount' => count($deviceIds),
                'successCount' => $successCount,
                'failedCount' => $failedCount,
                'objectName' => $objectName,
            ]);

            return $this->json([
                'success' => true,
                'complete' => $failedCount === 0,
                'message' => $successCount . ' dari ' . count($deviceIds) . ' ONT berhasil dikirim untuk Summon.',
                'requestedCount' => count($deviceIds),
                'successCount' => $successCount,
                'failedCount' => $failedCount,
                'results' => $results,
            ]);
        } catch (\Throwable $e) {
            log_message('error', 'Bulk Summon GenieACS gagal: {error}', ['error' => $e->getMessage()]);
            return $this->json([
                'success' => false,
                'message' => 'Bulk Summon gagal diproses: ' . $e->getMessage(),
            ], 502);
        }
    }

    /**
     * Menghapus perangkat ONT dari database GenieACS.
     * Perangkat dapat muncul kembali setelah ONT mengirim inform berikutnya.
     */
    public function deleteGenieacsDevice()
    {
        if ($response = $this->guard()) return $response;
        $data = $this->request->getJSON(true) ?: $this->request->getPost();
        $deviceId = trim((string) ($data['deviceId'] ?? ''));

        if ($deviceId === '' || mb_strlen($deviceId) > 512) {
            return $this->json(['success' => false, 'message' => 'Device ID tidak valid.'], 422);
        }

        try {
            $client = new GenieAcsClient();
            $query = rawurlencode(json_encode(['_id' => $deviceId], JSON_THROW_ON_ERROR));
            $matches = $client->request('GET', 'devices/?query=' . $query . '&projection=_id&limit=1');

            if (empty($matches)) {
                return $this->json(['success' => false, 'message' => 'Perangkat tidak ditemukan di GenieACS.'], 404);
            }

            $client->request('DELETE', 'devices/' . rawurlencode($deviceId));

            $this->audit('acs.device_deleted', session('admin.username'), [
                'deviceId' => $deviceId,
                'source' => 'customer_portal_ont_list',
            ]);

            return $this->json([
                'success' => true,
                'message' => 'Perangkat berhasil dihapus dari GenieACS.',
                'deviceId' => $deviceId,
            ]);
        } catch (\Throwable $e) {
            log_message('error', 'Penghapusan perangkat GenieACS gagal: {error}', ['error' => $e->getMessage()]);
            return $this->json([
                'success' => false,
                'message' => 'Gagal menghapus perangkat dari GenieACS. Periksa koneksi ACS dan log aplikasi.',
            ], 502);
        }
    }

    /**
     * Mengirim perubahan kredensial admin ONT berdasarkan path pada Vendor Profile.
     */
    public function updateDeviceSystemCredentials()
    {
        if ($response = $this->guard()) return $response;
        $data = $this->request->getJSON(true) ?: $this->request->getPost();
        $deviceId = trim((string) ($data['deviceId'] ?? ''));
        $account = strtolower(trim((string) ($data['account'] ?? '')));
        $username = trim((string) ($data['username'] ?? ''));
        $password = (string) ($data['password'] ?? '');

        if ($deviceId === '' || mb_strlen($deviceId) > 512
            || !in_array($account, ['super_admin', 'user_admin'], true)
            || $username === '' || mb_strlen($username) > 128
            || mb_strlen($password) > 128) {
            return $this->json(['success' => false, 'message' => 'Data akun perangkat tidak valid.'], 422);
        }

        try {
            $db = db_connect();
            $client = new GenieAcsClient();
            $query = rawurlencode(json_encode(['_id' => $deviceId], JSON_THROW_ON_ERROR));
            $devices = $client->request('GET', 'devices/?query=' . $query . '&projection=_id,_deviceId,InternetGatewayDevice,Device&limit=1');
            $device = $devices[0] ?? null;
            if (!is_array($device)) return $this->json(['success' => false, 'message' => 'Perangkat tidak ditemukan di GenieACS.'], 404);

            $read = static function ($value): string {
                if (is_array($value)) $value = $value['_value'] ?? $value['value'] ?? '';
                return is_scalar($value) ? trim((string) $value) : '';
            };
            $info = $device['InternetGatewayDevice']['DeviceInfo'] ?? $device['Device']['DeviceInfo'] ?? [];
            $identity = is_array($device['_deviceId'] ?? null) ? $device['_deviceId'] : [];
            $manufacturer = $read($info['Manufacturer'] ?? $identity['_Manufacturer'] ?? '');
            $productClass = $read($info['ProductClass'] ?? $identity['_ProductClass'] ?? '');
            $model = $read($info['ModelName'] ?? $identity['_ModelName'] ?? '');
            $oui = strtoupper(preg_replace('/[^A-Fa-f0-9]/', '', $read($identity['_OUI'] ?? '')));
            $profiles = $db->table('acs_vendor_profiles')->where('is_active', 1)
                ->orderBy('match_priority', 'DESC')->orderBy('id', 'ASC')->get()->getResultArray();
            $profile = \App\Libraries\AcsVendorProfileResolver::resolve($profiles, $manufacturer, $productClass, $model, $oui);
            if (!$profile) return $this->json(['success' => false, 'message' => 'Vendor Profile aktif untuk perangkat ini tidak ditemukan.'], 422);

            $prefix = $account === 'super_admin' ? 'super_admin' : 'user_admin';
            $usernamePath = trim((string) ($profile[$prefix . '_username_path'] ?? ''));
            $passwordPath = trim((string) ($profile[$prefix . '_password_path'] ?? ''));
            $validPath = static fn (string $path): bool =>
                $path !== '' && mb_strlen($path) <= 500
                && preg_match('/^[A-Za-z0-9_.-]+$/', $path)
                && (str_starts_with($path, 'InternetGatewayDevice.')
                    || str_starts_with($path, 'Device.')
                    || str_starts_with($path, 'VirtualParameters.'));
            $accountLabel = $account === 'super_admin' ? 'Super Admin' : 'User Admin';
            $missingPaths = [];
            if (!$validPath($usernamePath)) $missingPaths[] = $accountLabel . ' Username Path';
            if ($password !== '' && !$validPath($passwordPath)) $missingPaths[] = $accountLabel . ' Password Path';
            if ($missingPaths) {
                return $this->json([
                    'success' => false,
                    'message' => 'Konfigurasi ' . implode(' dan ', $missingPaths)
                        . ' belum diisi dengan path GenieACS yang valid pada Vendor Profile "' . ($profile['vendor_name'] ?? '') . '".'
                        . ($password === '' ? ' Password tidak dikirim karena kolom Password Baru dikosongkan.' : ''),
                ], 422);
            }

            $parameters = [[$usernamePath, $username, 'xsd:string']];
            if ($password !== '') $parameters[] = [$passwordPath, $password, 'xsd:string'];
            $result = $client->command($deviceId, 'setParameterValues', $parameters);
            $this->audit('acs.device_system_credentials_update_requested', session('admin.username'), [
                'deviceId' => $deviceId, 'vendorProfileId' => (int) $profile['id'],
                'account' => $account, 'updatedFields' => $password !== '' ? ['username', 'password'] : ['username'],
            ]);
            return $this->json([
                'success' => true,
                'message' => 'Perubahan kredensial ' . ($account === 'super_admin' ? 'Super Admin' : 'User Admin') . ' dikirim ke GenieACS.',
                'taskId' => (string) ($result['_id'] ?? ''),
            ]);
        } catch (\Throwable $e) {
            log_message('error', 'Update system credentials ONT gagal: {error}', ['error' => $e->getMessage()]);
            return $this->json(['success' => false, 'message' => 'Gagal mengirim perubahan kredensial ke GenieACS. Periksa koneksi ACS dan log aplikasi.'], 502);
        }
    }

    /**
     * Mengirim perintah reboot ke perangkat ONT dari tab System.
     */
    public function rebootDeviceDetail()
    {
        if ($response = $this->guard()) return $response;
        $data = $this->request->getJSON(true) ?: $this->request->getPost();
        $deviceId = trim((string) ($data['deviceId'] ?? ''));
        if ($deviceId === '' || mb_strlen($deviceId) > 512) {
            return $this->json(['success' => false, 'message' => 'Device ID tidak valid.'], 422);
        }
        try {
            $client = new GenieAcsClient();
            $query = rawurlencode(json_encode(['_id' => $deviceId], JSON_THROW_ON_ERROR));
            $matches = $client->request('GET', 'devices/?query=' . $query . '&projection=_id&limit=1');
            if (empty($matches)) return $this->json(['success' => false, 'message' => 'Perangkat tidak ditemukan di GenieACS.'], 404);
            $result = $client->command($deviceId, 'reboot');
            $this->audit('acs.device_detail_reboot_requested', session('admin.username'), ['deviceId' => $deviceId]);
            return $this->json([
                'success' => true,
                'message' => 'Perintah reboot berhasil dikirim ke GenieACS. Perangkat akan terputus sementara.',
                'taskId' => (string) ($result['_id'] ?? ''),
            ]);
        } catch (\Throwable $e) {
            log_message('error', 'Device detail reboot gagal: {error}', ['error' => $e->getMessage()]);
            return $this->json(['success' => false, 'message' => 'GenieACS gagal menerima perintah reboot. Periksa koneksi ACS dan log aplikasi.'], 502);
        }
    }

    /**
     * Menambah atau menghapus tag pada perangkat GenieACS.
     */
    public function updateDeviceTag()
    {
        if ($response = $this->guard()) return $response;
        $data = $this->request->getJSON(true) ?: $this->request->getPost();
        $deviceId = trim((string) ($data['deviceId'] ?? ''));
        $tag = trim((string) ($data['tag'] ?? ''));
        $action = strtolower(trim((string) ($data['action'] ?? 'add')));
        if ($deviceId === '' || mb_strlen($deviceId) > 512
            || $tag === '' || mb_strlen($tag) > 128
            || !preg_match('/^[A-Za-z0-9_.-]+(?::[A-Za-z0-9_. -]+)?$/', $tag)
            || !in_array($action, ['add', 'remove'], true)) {
            return $this->json(['success' => false, 'message' => 'Device ID, tag, atau aksi tidak valid.'], 422);
        }
        try {
            $client = new GenieAcsClient();
            $query = rawurlencode(json_encode(['_id' => $deviceId], JSON_THROW_ON_ERROR));
            $matches = $client->request('GET', 'devices/?query=' . $query . '&projection=_id&limit=1');
            if (empty($matches)) return $this->json(['success' => false, 'message' => 'Perangkat tidak ditemukan di GenieACS.'], 404);
            $method = $action === 'add' ? 'POST' : 'DELETE';
            $client->request($method, 'devices/' . rawurlencode($deviceId) . '/tags/' . rawurlencode($tag));
            $this->audit('acs.device_tag_' . $action, session('admin.username'), [
                'deviceId' => $deviceId, 'tag' => $tag,
            ]);
            return $this->json([
                'success' => true,
                'message' => $action === 'add' ? 'Tag berhasil ditambahkan.' : 'Tag berhasil dihapus.',
            ]);
        } catch (\Throwable $e) {
            log_message('error', 'Perubahan tag perangkat gagal: {error}', ['error' => $e->getMessage()]);
            return $this->json(['success' => false, 'message' => 'Gagal mengubah tag di GenieACS.'], 502);
        }
    }

    /**
     * Ubah field SSID melalui Device & WiFi Parameter Paths pada Vendor Profile dan WiFi Security Config.
     */
    public function updateDeviceSsid()
    {
        if ($response = $this->guard()) return $response;
        $data = $this->request->getJSON(true) ?: $this->request->getPost();
        $deviceId = trim((string) ($data['deviceId'] ?? ''));
        $family = strtolower(trim((string) ($data['family'] ?? '')));
        $index = trim((string) ($data['index'] ?? ''));
        $values = is_array($data['values'] ?? null) ? $data['values'] : [];
        $allowed = ['ssid_name', 'ssid_enable', 'ssid_security', 'ssid_password', 'ssid_channel'];
        if ($deviceId === '' || mb_strlen($deviceId) > 512
            || !in_array($family, ['wlan', 'wifi'], true)
            || !preg_match('/^\d{1,4}$/', $index) || !$values || count($values) > 4) {
            return $this->json(['success' => false, 'message' => 'Data SSID tidak valid.'], 422);
        }
        foreach ($values as $key => $value) {
            if (!in_array($key, $allowed, true) || !is_scalar($value)) {
                return $this->json(['success' => false, 'message' => 'Field SSID tidak diizinkan.'], 422);
            }
            if ($key === 'ssid_name' && (trim((string) $value) === '' || mb_strlen((string) $value) > 32)) {
                return $this->json(['success' => false, 'message' => 'Nama SSID harus 1-32 karakter.'], 422);
            }
            if ($key === 'ssid_enable' && !in_array(strtolower((string) $value), ['true', 'false'], true)) {
                return $this->json(['success' => false, 'message' => 'Status SSID tidak valid.'], 422);
            }
            if ($key === 'ssid_password' && (mb_strlen((string) $value) < 8 || mb_strlen((string) $value) > 63)) {
                return $this->json(['success' => false, 'message' => 'Password WiFi harus 8-63 karakter.'], 422);
            }
            if ($key === 'ssid_security' && mb_strlen((string) $value) > 80) {
                return $this->json(['success' => false, 'message' => 'Mode keamanan terlalu panjang.'], 422);
            }
            if ($key === 'ssid_channel'
                && (!preg_match('/^\\d{1,3}$/', (string) $value) || (int) $value < 0 || (int) $value > 196)) {
                return $this->json(['success' => false, 'message' => 'Channel WiFi harus berupa angka 0-196.'], 422);
            }
        }

        try {
            $db = db_connect();
            $client = new GenieAcsClient();
            $query = rawurlencode(json_encode(['_id' => $deviceId], JSON_THROW_ON_ERROR));
            $devices = $client->request('GET', 'devices/?query=' . $query . '&projection=_id,_deviceId,_lastInform,InternetGatewayDevice,Device,VirtualParameters&limit=1');
            $device = $devices[0] ?? null;
            if (!is_array($device)) return $this->json(['success' => false, 'message' => 'Perangkat tidak ditemukan.'], 404);

            $info = $device['InternetGatewayDevice']['DeviceInfo'] ?? $device['Device']['DeviceInfo'] ?? [];

            // GenieACS values may be plain scalars or parameter nodes such as
            // ['_value' => '...']. Never cast a parameter node/array directly
            // to string: that caused "Array to string conversion" for some ONTs.
            $readDeviceValue = static function ($value): string {
                if (is_array($value)) {
                    $value = $value['_value'] ?? $value['value'] ?? '';
                }
                return is_scalar($value) ? trim((string) $value) : '';
            };

            $deviceIdentity = is_array($device['_deviceId'] ?? null) ? $device['_deviceId'] : [];
            $productClass = $readDeviceValue($info['ProductClass'] ?? null);
            if ($productClass === '') $productClass = $readDeviceValue($deviceIdentity['_ProductClass'] ?? null);

            $manufacturer = $readDeviceValue($info['Manufacturer'] ?? null);
            if ($manufacturer === '') $manufacturer = $readDeviceValue($deviceIdentity['_Manufacturer'] ?? null);

            $model = $readDeviceValue($info['ModelName'] ?? null);
            if ($model === '') $model = $readDeviceValue($deviceIdentity['_ModelName'] ?? null);

            $oui = strtoupper(preg_replace('/[^A-Fa-f0-9]/', '', $readDeviceValue($deviceIdentity['_OUI'] ?? null)));
            $profiles = $db->table('acs_vendor_profiles')
                ->where('is_active', 1)
                ->orderBy('match_priority', 'DESC')
                ->orderBy('id', 'ASC')
                ->get()->getResultArray();
            $profile = \App\Libraries\AcsVendorProfileResolver::resolve(
                $profiles,
                $manufacturer,
                $productClass,
                $model,
                $oui
            );
            if (!$profile) return $this->json(['success' => false, 'message' => 'Profil vendor aktif untuk perangkat ini tidak ditemukan.'], 422);

            $genericProfile = $db->table('acs_vendor_profiles')
                ->where('vendor_name', 'Default / Generic')
                ->where('is_active', 1)->get()->getRowArray();
            $profileParameterPaths = json_decode((string) ($profile['parameter_paths'] ?? ''), true);
            $genericParameterPaths = is_array($genericProfile)
                ? json_decode((string) ($genericProfile['parameter_paths'] ?? ''), true)
                : [];
            $profileParameterPaths = is_array($profileParameterPaths) ? $profileParameterPaths : [];
            $genericParameterPaths = is_array($genericParameterPaths) ? $genericParameterPaths : [];
            $mappedPaths = [];
            foreach (['ssid_name', 'ssid_enable', 'ssid_security', 'ssid_channel'] as $parameterKey) {
                $configured = trim((string) ($profileParameterPaths[$parameterKey] ?? ''));
                if ($configured === '') $configured = trim((string) ($genericParameterPaths[$parameterKey] ?? ''));
                if ($configured !== '') {
                    $mappedPaths[$parameterKey] = array_values(array_filter(array_map('trim', explode(',', $configured))));
                }
            }

            $flatten = static function ($node, string $prefix = '') use (&$flatten): array {
                $result = [];
                if (!is_array($node)) return $result;
                foreach ($node as $key => $value) {
                    if ($key === '_value') {if ($prefix !== '') $result[$prefix] = $value; continue;}
                    if (in_array($key, ['_timestamp', '_type', '_writable'], true)) continue;
                    $path = $prefix === '' ? (string) $key : $prefix . '.' . $key;
                    if (is_array($value)) $result += $flatten($value, $path);
                    elseif (is_scalar($value)) $result[$path] = $value;
                }
                return $result;
            };
            $flat = $flatten($device);
            $wifiConfigs = $db->table('acs_vendor_wifi_security_configs')
                ->orderBy('id', 'DESC')->get()->getResultArray();
            $wifiSecurityConfig = \App\Libraries\AcsWifiSecurityConfigResolver::resolve(
                $wifiConfigs,
                (int) $profile['id'],
                $productClass
            );
            $valuesToSet = [];
            foreach ($values as $key => $value) {
                if ($key === 'ssid_security') {
                    $allowedSecurity = array_filter(array_map('trim', explode(',', (string) ($wifiSecurityConfig['security_types_mapping'] ?? ''))));
                    if (!$allowedSecurity || !in_array((string) $value, $allowedSecurity, true)) {
                        return $this->json(['success' => false, 'message' => 'Security Type tidak didukung oleh konfigurasi WiFi perangkat ini.'], 422);
                    }
                }
                if ($key === 'ssid_password') {
                    $paths = array_filter(array_map('trim', explode(',', (string) ($wifiSecurityConfig['password_parameter_path'] ?? ''))));
                } else {
                    $paths = $mappedPaths[$key] ?? [];
                }

                // All writable parameter paths are read from the selected vendor
                // profile or the Default / Generic profile configured in ACS Settings.
                $paths = array_values(array_unique($paths));
                if (!$paths) return $this->json(['success' => false, 'message' => 'Parameter ' . $key . ' tidak ditemukan pada Vendor Profile maupun Default / Generic.'], 422);
                $resolved = null;
                foreach ($paths as $configuredPath) {
                    $pattern = str_replace('\*', '([^.]+)', preg_quote($configuredPath, '/'));
                    foreach ($flat as $actualPath => $actualValue) {
                        if (!preg_match('/(?:^|.*\.)' . $pattern . '$/i', (string) $actualPath)) continue;
                                                // Scope memakai instance LANDevice yang benar dari tree ACS,
                        // bukan asumsi LANDevice.1. Parameter tetap harus cocok dengan
                        // mapping aktif milik Vendor Profile perangkat.
                        $scope = $family === 'wifi'
                            ? preg_match('/^Device\\.WiFi\\.(?:SSID|AccessPoint)\\.' . preg_quote($index, '/') . '\\./i', (string) $actualPath)
                            : preg_match('/^InternetGatewayDevice\\.(?:LANDevice\\.\\d+\\.)?WLANConfiguration\\.' . preg_quote($index, '/') . '\\./i', (string) $actualPath);
                        if ($scope) {$resolved = $actualPath; break 2;}
                    }
                }
                if (!$resolved) return $this->json(['success' => false, 'message' => 'Path parameter ' . $key . ' tidak ditemukan pada data perangkat.'], 422);
                $xsdType = $key === 'ssid_enable' ? 'boolean' : ($key === 'ssid_channel' ? 'unsignedInt' : 'string');
                $valuesToSet[] = [$resolved, (string) $value, 'xsd:' . $xsdType];
            }
            $result = $client->command($deviceId, 'setParameterValues', $valuesToSet);
            $this->audit('acs.device_ssid_updated', session('admin.username'), ['deviceId' => $deviceId, 'ssidIndex' => $index, 'fields' => array_keys($values)]);
            return $this->json(['success' => true, 'message' => 'Perintah perubahan SSID dikirim ke GenieACS.', 'taskId' => (string) ($result['_id'] ?? '')]);
        } catch (\Throwable $e) {
            // Catat lokasi dan stack trace agar error pada perangkat/vendor tertentu
            // dapat ditelusuri tanpa menampilkan detail internal kepada pengguna.
            log_message('error', 'Update SSID device gagal: {error} | file={file} | line={line}', [
                'error' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
            ]);
            log_message('error', 'Update SSID device stack trace: {trace}', [
                'trace' => $e->getTraceAsString(),
            ]);
            return $this->json(['success' => false, 'message' => 'Gagal mengirim perubahan SSID ke GenieACS. Periksa log aplikasi.'], 502);
        }
    }

    public function genieacsDevices()
    {
        if ($response = $this->guard()) {
            return $response;
        }

        // GenieACS dapat memerlukan waktu untuk membaca banyak perangkat. Tutup session
        // setelah autentikasi agar request admin lain tetap dapat berjalan paralel.
        session()->close();

        $page = max(1, (int) $this->request->getGet('page'));
        $perPage = (int) $this->request->getGet('perPage');
        $perPage = max(10, min(100, $perPage ?: 25));
        $skip = ($page - 1) * $perPage;
        $searchQuery = trim((string) $this->request->getGet('q'));
        $searchQuery = mb_substr($searchQuery, 0, 100);
        $statusFilter = strtolower(trim((string) $this->request->getGet('status')));
        $odpFilter = trim((string) $this->request->getGet('odp'));
        if (!in_array($statusFilter, ['', 'online', 'offline'], true)) {
            return $this->json(['success' => false, 'message' => 'Filter status tidak valid.'], 400);
        }
        $odpFilter = mb_substr($odpFilter, 0, 120);

        try {
            $client = new GenieAcsClient();
            $store = new ConfigStore();
            $virtualDefaults = [
                'pppoe' => 'VirtualParameters.pppoeUsername2',
                'wanBridge' => 'VirtualParameters.WANBridge',
                'rxPower' => 'VirtualParameters.RXPower',
                'temperature' => 'VirtualParameters.gettemp',
                'activeDevices' => 'VirtualParameters.activedevices',
                'superAdmin' => 'VirtualParameters.superAdmin',
                'superPassword' => 'VirtualParameters.superPassword',
                'userAdmin' => 'VirtualParameters.userAdmin',
                'userPassword' => 'VirtualParameters.userPassword',
            ];
            $virtualParameters = json_decode((string) $store->get('genieacs_virtual_parameters', ''), true);
            $virtualParameters = is_array($virtualParameters) ? array_merge($virtualDefaults, $virtualParameters) : $virtualDefaults;
            $rxRanges = json_decode((string) $store->get('ont_rx_power_ranges', ''), true);
            $rxRanges = is_array($rxRanges) ? array_merge(['excellent' => -25, 'fair' => -26], $rxRanges) : ['excellent' => -25, 'fair' => -26];
            $refreshIntervals = json_decode((string) $store->get('ont_refresh_intervals', ''), true);
            $refreshIntervals = is_array($refreshIntervals) ? array_merge(['onlineThreshold' => 10], $refreshIntervals) : ['onlineThreshold' => 10];
            // Ambil parameter path langsung dari Vendor Profile. Profil generic
            // menjadi fallback untuk parameter yang belum dioverride vendor khusus.
            $db = db_connect();
            $vendorProfiles = $db->table('acs_vendor_profiles')
                ->where('is_active', 1)
                ->orderBy('match_priority', 'DESC')
                ->orderBy('id', 'ASC')
                ->get()->getResultArray();
            $vendorProjectionPaths = [];
            foreach ($vendorProfiles as $vendorProfile) {
                $configuredPaths = json_decode((string) ($vendorProfile['parameter_paths'] ?? ''), true);
                if (!is_array($configuredPaths)) continue;
                foreach ($configuredPaths as $configuredValue) {
                    foreach (explode(',', (string) $configuredValue) as $candidatePath) {
                        $candidatePath = trim($candidatePath);
                        if ($candidatePath === '' || !preg_match('/^[A-Za-z0-9_.*-]+(?:\\.[A-Za-z0-9_.*-]+)*$/', $candidatePath)) {
                            continue;
                        }
                        if (str_contains($candidatePath, '*')) {
                            $wildcardAt = strpos($candidatePath, '*');
                            $parentPath = rtrim(substr($candidatePath, 0, $wildcardAt), '.');
                            if ($parentPath !== '') $vendorProjectionPaths[] = $parentPath;
                        } else {
                            $vendorProjectionPaths[] = $candidatePath;
                        }
                    }
                }
            }

            $parameterPaths = array_values(array_unique(array_filter(
                $virtualParameters,
                static fn ($path) => is_string($path) && preg_match('/^[A-Za-z0-9_.-]+$/', $path)
            )));
            $parameterDefinitions = $db->table('acs_parameter_definitions')
                ->where('is_active', 1)->get()->getResultArray();
            $parameterDefinitionByKey = [];
            foreach ($parameterDefinitions as $definition) {
                $parameterDefinitionByKey[(string) $definition['parameter_key']] = $definition;
            }
            $projectionFields = array_merge(
                [
                    '_id',
                    '_deviceId',
                    '_tags',
                    '_lastInform',
                    'InternetGatewayDevice.DeviceInfo.*',
                ],
                $parameterPaths,
                $vendorProjectionPaths
            );
            $projection = implode(',', array_values(array_unique($projectionFields)));
            $onlineThresholdSeconds = max(60, (float) ($refreshIntervals['onlineThreshold'] ?? 10) * 60);
            $batchSize = 500;
            $allDevices = [];
            $offset = 0;
            $now = time();

            $readValue = static function ($source, string $key, $fallback = null) {
                if (!is_array($source) || !array_key_exists($key, $source)) {
                    return $fallback;
                }

                $item = $source[$key];
                if (is_array($item) && array_key_exists('_value', $item)) {
                    return $item['_value'];
                }

                return $item ?? $fallback;
            };

            $readConfigured = static function (array $source, string $path, $fallback = null) {
                $value = $source;
                foreach (explode('.', $path) as $segment) {
                    if (!is_array($value) || !array_key_exists($segment, $value)) {
                        return $fallback;
                    }
                    $value = $value[$segment];
                }
                if (is_array($value) && array_key_exists('_value', $value)) {
                    return $value['_value'];
                }
                return $value ?? $fallback;
            };

            $readMappedPath = static function (array $source, string $path) use ($readConfigured) {
                $path = trim($path);
                if ($path === '') return null;
                // Mendukung path penuh dan path relatif ke root TR-069/VirtualParameters.
                $candidates = [$path];
                if (!str_starts_with($path, 'InternetGatewayDevice.')
                    && !str_starts_with($path, 'Device.')
                    && !str_starts_with($path, 'VirtualParameters.')) {
                    $candidates[] = 'InternetGatewayDevice.' . $path;
                }
                foreach ($candidates as $candidate) {
                    if (!str_contains($candidate, '*')) {
                        $value = $readConfigured($source, $candidate);
                        if ($value !== null && $value !== '') return $value;
                        continue;
                    }
                    // Resolve wildcard mapping against real GenieACS instance indexes.
                    // This is essential for LANDevice.* / WLANConfiguration.* and
                    // Device.WiFi.SSID.* paths; reading a literal '*' returns nothing.
                    $flat = [];
                    $flatten = static function ($node, string $prefix = '') use (&$flatten, &$flat): void {
                        if (!is_array($node)) return;
                        foreach ($node as $key => $item) {
                            if (in_array((string) $key, ['_timestamp', '_type', '_writable'], true)) continue;
                            $actual = $prefix === '' ? (string) $key : $prefix . '.' . $key;
                            if ($key === '_value') {
                                if ($prefix !== '') $flat[$prefix] = $item;
                            } elseif (is_array($item) && array_key_exists('_value', $item)) {
                                $flat[$actual] = $item['_value'];
                            } elseif (is_array($item)) {
                                $flatten($item, $actual);
                            } elseif (is_scalar($item)) {
                                $flat[$actual] = $item;
                            }
                        }
                    };
                    $flatten($source);
                    $pattern = '/^' . str_replace('\\*', '[^.]+', preg_quote($candidate, '/')) . '$/i';
                    foreach ($flat as $actualPath => $actualValue) {
                        if (preg_match($pattern, (string) $actualPath) && $actualValue !== null && $actualValue !== '') {
                            return $actualValue;
                        }
                    }
                }
                return null;
            };

            $matchVendorProfile = static function (
                array $device,
                array $profiles,
                callable $readValue
            ): ?array {
                $deviceInfo = $device['InternetGatewayDevice']['DeviceInfo'] ?? [];
                $deviceId = $device['_deviceId'] ?? [];
                $identity = [
                    'manufacturer' => trim((string) $readValue($deviceInfo, 'Manufacturer', $deviceId['_Manufacturer'] ?? '')),
                    'oui' => strtoupper(preg_replace('/[^A-Fa-f0-9]/', '', (string) ($deviceId['_OUI'] ?? $readValue($deviceInfo, 'OUI', '')))),
                    'product_class' => trim((string) $readValue($deviceInfo, 'ProductClass', $deviceId['_ProductClass'] ?? '')),
                    'model' => trim((string) $readValue($deviceInfo, 'ModelName', '')),
                ];
                $productText = trim($identity['product_class'] . ' ' . $identity['model']);

                foreach ($profiles as $profile) {
                    $manufacturerPatterns = array_values(array_filter(array_map(
                        'trim',
                        explode(',', (string) ($profile['manufacturer_patterns'] ?? ''))
                    )));
                    $productPatterns = array_values(array_filter(array_map(
                        'trim',
                        explode(',', (string) ($profile['product_patterns'] ?? ''))
                    )));

                    // Pola comma-separated menjadi mekanisme utama yang sama
                    // dengan halaman Detail Device; kolom lama tetap fallback.
                    if (!$manufacturerPatterns && trim((string) ($profile['manufacturer'] ?? '')) !== '') {
                        $manufacturerPatterns[] = trim((string) $profile['manufacturer']);
                    }
                    if (!$productPatterns) {
                        foreach (['product_class', 'model'] as $legacyKey) {
                            $legacyValue = trim((string) ($profile[$legacyKey] ?? ''));
                            if ($legacyValue !== '') $productPatterns[] = $legacyValue;
                        }
                    }

                    $manufacturerMatched = !$manufacturerPatterns;
                    foreach ($manufacturerPatterns as $pattern) {
                        if ($identity['manufacturer'] !== '' && stripos($identity['manufacturer'], $pattern) !== false) {
                            $manufacturerMatched = true;
                            break;
                        }
                    }

                    $productMatched = !$productPatterns;
                    foreach ($productPatterns as $pattern) {
                        if ($productText !== '' && stripos($productText, $pattern) !== false) {
                            $productMatched = true;
                            break;
                        }
                    }

                    $ouiExpected = strtoupper(preg_replace('/[^A-Fa-f0-9]/', '', (string) ($profile['oui'] ?? '')));
                    $ouiMatched = $ouiExpected === ''
                        || ($identity['oui'] !== '' && strcasecmp($identity['oui'], $ouiExpected) === 0);

                    if ($manufacturerMatched && $productMatched && $ouiMatched
                        && ($manufacturerPatterns || $productPatterns || $ouiExpected !== '')) {
                        return $profile;
                    }
                }
                // Fall back to the administrator-configured generic profile only
                // after no vendor-specific profile matched the device identity.
                foreach ($profiles as $profile) {
                    if (strcasecmp(trim((string) ($profile['vendor_name'] ?? '')), 'Default / Generic') === 0) {
                        return $profile;
                    }
                }
                return null;
            };

            // Ambil seluruh perangkat secara bertahap agar ringkasan tidak
            // hanya menghitung perangkat pada halaman tabel yang sedang dibuka.
            do {
                $batch = $client->request(
                    'GET',
                    'devices/?projection=' . $projection .
                    '&limit=' . $batchSize . '&skip=' . $offset
                );

                foreach ($batch as $device) {
                    if (!is_array($device)) {
                        continue;
                    }

                    $deviceInfo = $device['InternetGatewayDevice']['DeviceInfo'] ?? [];
                    $deviceIdInfo = $device['_deviceId'] ?? [];
                    $virtual = $device['VirtualParameters'] ?? [];

                    $phone = null;
                    $odp = null;
                    foreach (($device['_tags'] ?? []) as $tag) {
                        if (!is_string($tag)) continue;
                        if ($phone === null && preg_match('/^customer:(.+)$/i', $tag, $matches)) {
                            $phone = trim($matches[1]);
                        }
                        // Tag ODP menggunakan format odp:NAMA_ODP pada GenieACS.
                        if ($odp === null && preg_match('/^odp:(.+)$/i', $tag, $matches)) {
                            $odp = trim($matches[1]);
                        }
                    }

                    $vendorProfile = $matchVendorProfile($device, $vendorProfiles, $readValue);
                    $genericProfile = null;
                    foreach ($vendorProfiles as $candidateProfile) {
                        if (strcasecmp(trim((string) ($candidateProfile['vendor_name'] ?? '')), 'Default / Generic') === 0) {
                            $genericProfile = $candidateProfile;
                            break;
                        }
                    }
                    $vendorVirtualPaths = json_decode((string) ($vendorProfile['parameter_paths'] ?? ''), true);
                    $genericVirtualPaths = json_decode((string) ($genericProfile['parameter_paths'] ?? ''), true);
                    $vendorVirtualPaths = is_array($vendorVirtualPaths) ? $vendorVirtualPaths : [];
                    $genericVirtualPaths = is_array($genericVirtualPaths) ? $genericVirtualPaths : [];

                    // Vendor Profile paths may be saved as a string or as a list
                    // of alternatives. Normalize both formats without casting an
                    // array to string (which otherwise turns this endpoint into HTTP 502).
                    $normalizeConfiguredPaths = static function ($value): string {
                        $paths = [];
                        $collect = static function ($item) use (&$collect, &$paths): void {
                            if (is_string($item) || is_numeric($item)) {
                                $candidate = trim((string) $item);
                                if ($candidate !== '') $paths[] = $candidate;
                                return;
                            }
                            if (is_array($item)) {
                                foreach ($item as $nested) $collect($nested);
                            }
                        };
                        $collect($value);
                        return implode(',', array_values(array_unique($paths)));
                    };

                    $effectiveVirtualPaths = [];
                    foreach (['pppoe','wanBridge','rxPower','temperature','activeDevices','superAdmin','superPassword','userAdmin','userPassword'] as $virtualKey) {
                        $vendorPath = $normalizeConfiguredPaths($vendorVirtualPaths[$virtualKey] ?? '');
                        $genericPath = $normalizeConfiguredPaths($genericVirtualPaths[$virtualKey] ?? '');
                        $globalPath = $normalizeConfiguredPaths($virtualParameters[$virtualKey] ?? '');
                        $effectiveVirtualPaths[$virtualKey] = $vendorPath !== '' ? $vendorPath : ($genericPath !== '' ? $genericPath : $globalPath);
                    }
                    $mappedParameters = [];
                    if ($vendorProfile) {
                        $genericProfile = null;
                        foreach ($vendorProfiles as $candidateProfile) {
                            if (strcasecmp(trim((string) ($candidateProfile['vendor_name'] ?? '')), 'Default / Generic') === 0) {
                                $genericProfile = $candidateProfile;
                                break;
                            }
                        }
                        $effectivePaths = json_decode((string) ($vendorProfile['parameter_paths'] ?? ''), true);
                        $genericPaths = is_array($genericProfile)
                            ? json_decode((string) ($genericProfile['parameter_paths'] ?? ''), true)
                            : [];
                        $effectivePaths = is_array($effectivePaths) ? $effectivePaths : [];
                        $genericPaths = is_array($genericPaths) ? $genericPaths : [];
                        foreach ($genericPaths as $key => $pathValue) {
                            if (trim((string) ($effectivePaths[$key] ?? '')) === '') {
                                $effectivePaths[$key] = $pathValue;
                            }
                        }
                        foreach ($effectivePaths as $parameterKey => $parameterPathValue) {
                            $definition = $parameterDefinitionByKey[(string) $parameterKey] ?? null;
                            $resolved = null;
                            foreach (array_filter(array_map('trim', explode(',', $normalizeConfiguredPaths($parameterPathValue)))) as $configuredPath) {
                                $resolved = $readMappedPath($device, $configuredPath);
                                if ($resolved !== null && $resolved !== '') break;
                            }
                            $mappedParameters[(string) $parameterKey] = [
                                'label' => (string) ($definition['label'] ?? $parameterKey),
                                'group' => (string) ($definition['group_key'] ?? 'other'),
                                'type' => (string) ($definition['data_type'] ?? 'string'),
                                'value' => is_scalar($resolved) ? $resolved : null,
                            ];
                        }
                    }

                    // Samakan sumber RX dengan Device Detail: parameter path Vendor Profile aktif
                    // (termasuk alias optical_rx_power/rxpower) mengoverride Virtual Parameter.
                    $rxPowerRaw = $readMappedPath($device, (string) $effectiveVirtualPaths['rxPower']);
                    foreach (['rx_power', 'optical_rx_power', 'rxpower'] as $rxKey) {
                        if (($mappedParameters[$rxKey]['value'] ?? null) !== null
                            && $mappedParameters[$rxKey]['value'] !== '') {
                            $rxPowerRaw = $mappedParameters[$rxKey]['value'];
                            break;
                        }
                    }
                    // GenieACS/vendor kadang mengirim nilai dengan satuan, misalnya "-24.5 dBm".
                    $rxPower = is_numeric($rxPowerRaw)
                        ? (float) $rxPowerRaw
                        : (is_scalar($rxPowerRaw) && preg_match('/-?\\d+(?:\\.\\d+)?/', (string) $rxPowerRaw, $rxMatch)
                            ? (float) $rxMatch[0] : null);
                    $lastInform = $device['_lastInform'] ?? null;
                    $lastInformTime = is_string($lastInform) ? strtotime($lastInform) : false;
                    $isOnline = $lastInformTime !== false && ($now - $lastInformTime) <= $onlineThresholdSeconds;

                    $allDevices[] = [
                        // Indeks pencarian sementara mencakup seluruh parameter hasil projection
                        // GenieACS, termasuk serial, tags, PPPoE, SSID dan parameter vendor.
                        '_searchText' => (string) json_encode($device, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE),
                        'id' => (string) ($device['_id'] ?? ''),
                        'phone' => $phone,
                        'odp' => $odp,
                        'manufacturer' => $readValue($deviceInfo, 'Manufacturer', $deviceIdInfo['_Manufacturer'] ?? null),
                        'model' => $deviceIdInfo['_ProductClass'] ?? $readValue($deviceInfo, 'ModelName'),
                        'serialNumber' => $readValue($deviceInfo, 'SerialNumber', $deviceIdInfo['_SerialNumber'] ?? null),
                        'vendorProfile' => $vendorProfile ? [
                            'id' => (int) $vendorProfile['id'],
                            'name' => (string) $vendorProfile['vendor_name'],
                        ] : null,
                        'mappedParameters' => $mappedParameters,
                        'ssid' => $mappedParameters['ssid_name']['value'] ?? null,
                        'rxPower' => $rxPower,
                        'status' => $isOnline ? 'online' : 'offline',
                        'pppoe' => $readMappedPath($device, (string) $effectiveVirtualPaths['pppoe']),
                        'device' => $readMappedPath($device, (string) $effectiveVirtualPaths['activeDevices']),
                        'wanBridge' => $readMappedPath($device, (string) $effectiveVirtualPaths['wanBridge']),
                        'temperature' => $readMappedPath($device, (string) $effectiveVirtualPaths['temperature']),
                        'superAdmin' => $readMappedPath($device, (string) $effectiveVirtualPaths['superAdmin']),
                        'superPassword' => $readMappedPath($device, (string) $effectiveVirtualPaths['superPassword']),
                        'userAdmin' => $readMappedPath($device, (string) $effectiveVirtualPaths['userAdmin']),
                        'userPassword' => $readMappedPath($device, (string) $effectiveVirtualPaths['userPassword']),
                        'lastInform' => $lastInform,
                    ];
                }

                $received = count($batch);
                $offset += $received;
            } while ($received === $batchSize);

            // Ambil relasi ONT -> ODP dari Network Map. Daftar GenieACS tidak
            // selalu memiliki tag odp:, sementara relasi parent_id sudah tersimpan di DB.
            $ontMapRows = db_connect()->table('network_map_nodes ont')
                ->select('ont.genieacs_device_id, ont.pppoe_username, parent.name AS odp_name')
                ->join('network_map_nodes parent', 'parent.id = ont.parent_id', 'left')
                ->where('ont.node_type', 'ont')
                ->where('parent.node_type', 'odp')
                ->get()->getResultArray();
            $odpByDeviceId = [];
            $odpByPppoe = [];
            foreach ($ontMapRows as $mapRow) {
                $odpName = trim((string) ($mapRow['odp_name'] ?? ''));
                if ($odpName === '') continue;
                $linkedDeviceId = trim((string) ($mapRow['genieacs_device_id'] ?? ''));
                $linkedPppoe = mb_strtolower(trim((string) ($mapRow['pppoe_username'] ?? '')));
                if ($linkedDeviceId !== '') $odpByDeviceId[$linkedDeviceId] = $odpName;
                if ($linkedPppoe !== '') $odpByPppoe[$linkedPppoe] = $odpName;
            }
            foreach ($allDevices as &$listedDevice) {
                $mappedOdp = $odpByDeviceId[(string) ($listedDevice['id'] ?? '')] ?? null;
                if ($mappedOdp === null || $mappedOdp === '') {
                    $pppoeKey = mb_strtolower(trim((string) ($listedDevice['pppoe'] ?? '')));
                    $mappedOdp = $pppoeKey !== '' ? ($odpByPppoe[$pppoeKey] ?? null) : null;
                }
                if ($mappedOdp !== null && $mappedOdp !== '') {
                    $listedDevice['odp'] = $mappedOdp;
                }
            }
            unset($listedDevice);

            $signalSummary = [
                'excellent' => 0,
                'fair' => 0,
                'poor' => 0,
                'offline' => 0,
            ];

            foreach ($allDevices as $device) {
                if ($device['status'] === 'offline') {
                    $signalSummary['offline']++;
                } elseif ($device['rxPower'] !== null && $device['rxPower'] >= (float) $rxRanges['excellent']) {
                    $signalSummary['excellent']++;
                } elseif ($device['rxPower'] !== null && $device['rxPower'] >= (float) $rxRanges['fair']) {
                    $signalSummary['fair']++;
                } elseif ($device['rxPower'] !== null) {
                    $signalSummary['poor']++;
                }
            }

            // Ringkasan dan kartu signal tetap memakai seluruh perangkat.
            // Pencarian dilakukan di server SEBELUM pagination, bukan hanya pada 10/20/50/100 baris.
            $signalDevices = $allDevices;
            if ($searchQuery !== '' || $statusFilter !== '' || $odpFilter !== '') {
                $allDevices = array_values(array_filter(
                    $allDevices,
                    static function (array $item) use ($searchQuery, $statusFilter, $odpFilter): bool {
                        if ($searchQuery !== ''
                            && mb_stripos((string) ($item['_searchText'] ?? ''), $searchQuery) === false) {
                            return false;
                        }
                        if ($statusFilter !== '' && strtolower((string) ($item['status'] ?? 'offline')) !== $statusFilter) {
                            return false;
                        }
                        if ($odpFilter !== '' && strcasecmp(trim((string) ($item['odp'] ?? '')), $odpFilter) !== 0) {
                            return false;
                        }
                        return true;
                    }
                ));
            }

            $total = count($allDevices);
            $pagedDevices = array_slice($allDevices, $skip, $perPage);

            // Jangan kirim indeks pencarian internal ke browser.
            foreach ($signalDevices as &$signalDevice) {
                unset($signalDevice['_searchText']);
            }
            unset($signalDevice);
            foreach ($pagedDevices as &$pagedDevice) {
                unset($pagedDevice['_searchText']);
            }
            unset($pagedDevice);

            return $this->json([
                'success' => true,
                'devices' => $pagedDevices,
                'signalDevices' => $signalDevices,
                'summary' => $signalSummary,
                'rxPowerRanges' => [
                    'excellent' => (float) $rxRanges['excellent'],
                    'fair' => (float) $rxRanges['fair'],
                ],
                'total' => $total,
                'page' => $page,
                'perPage' => $perPage,
                'hasMore' => ($skip + $perPage) < $total,
            ]);
        } catch (\Throwable $e) {
            log_message('error', 'Admin GenieACS device listing failed: {error}', [
                'error' => $e->getMessage(),
            ]);

            return $this->json([
                'success' => false,
                'message' => 'Gagal mengambil daftar perangkat dari GenieACS.',
            ], 502);
        }
    }

    public function customers()
    {
        if ($r = $this->guard()) {
            return $r;
        }

        return $this->json([
            'success' => true,
            'customers' => db_connect()->table('customers')
                ->orderBy('id', 'DESC')
                ->get()->getResultArray()
        ]);
    }

    public function logs()
    {
        if ($r = $this->guard()) {
            return $r;
        }

        return $this->json([
            'success' => true,
            'logs' => db_connect()->table('audit_logs')
                ->orderBy('id', 'DESC')
                ->limit(100)
                ->get()->getResultArray()
        ]);
    }


    public function otpDeliveryLogs()
    {
        if ($r = $this->guard()) {
            return $r;
        }

        $from = trim((string) $this->request->getGet('from'));
        $to = trim((string) $this->request->getGet('to'));
        $phone = trim((string) $this->request->getGet('phone'));
        $status = trim((string) $this->request->getGet('status'));

        foreach (['from' => $from, 'to' => $to] as $field => $date) {
            if ($date !== '') {
                $parts = explode('-', $date);
                if (count($parts) !== 3
                    || !checkdate((int) ($parts[1] ?? 0), (int) ($parts[2] ?? 0), (int) ($parts[0] ?? 0))
                    || !preg_match('/^\\d{4}-\\d{2}-\\d{2}$/', $date)
                ) {
                    return $this->json([
                        'success' => false,
                        'message' => 'Format tanggal filter tidak valid.',
                    ], 400);
                }
            }
        }

        if ($status !== '' && !in_array($status, ['success', 'failed'], true)) {
            return $this->json([
                'success' => false,
                'message' => 'Filter status tidak valid.',
            ], 400);
        }

        $builder = db_connect()->table('otp_delivery_logs');

        if ($from !== '') {
            $builder->where('created_at >=', $from . ' 00:00:00');
        }
        if ($to !== '') {
            $builder->where('created_at <=', $to . ' 23:59:59');
        }
        if ($phone !== '') {
            $builder->like('phone', $phone);
        }
        if ($status === 'success') {
            $builder->where('status', 'sent');
        } elseif ($status === 'failed') {
            $builder->whereIn('status', [
                'failed',
                'customer_not_found',
                'system_error',
                'rate_limited',
            ]);
        }

        $logs = $builder->orderBy('id', 'DESC')
            ->limit(100)
            ->get()->getResultArray();

        return $this->json([
            'success' => true,
            'logs' => $logs,
            'count' => count($logs),
        ]);
    }

    public function whatsappDevices()
    {
        if ($r = $this->guard()) {
            return $r;
        }

        // Request daftar device GOWA adalah I/O eksternal; lepaskan session lock lebih dulu.
        session()->close();

        try {
            $model = new PortalModel();
            $allDevices = (new WhatsappGateway())->listDevices();
            $hidden = json_decode((string) $model->setting('gowa_hidden_devices', '[]'), true);
            $hidden = is_array($hidden) ? array_values(array_filter($hidden, 'is_string')) : [];
            $selected = $model->setting('gowa_device_id', (string) env('gowa.deviceId', 'billing'));
            $hasLoggedInPortalSession = false;

            foreach ($allDevices as $device) {
                if (str_starts_with($device['id'], 'portal-')
                    && strtolower($device['state']) === 'logged_in') {
                    $hasLoggedInPortalSession = true;
                    break;
                }
            }

            $visibleDevices = array_values(array_filter(
                $allDevices,
                static fn ($device) => !in_array($device['id'], $hidden, true)
            ));

            return $this->json([
                'success' => true,
                'devices' => $visibleDevices,
                'hiddenDeviceIds' => $hidden,
                'hiddenDevices' => array_values(array_filter(
                    $allDevices,
                    static fn ($device) => in_array($device['id'], $hidden, true)
                )),
                'selectedDeviceId' => $selected,
                'hasLoggedInPortalSession' => $hasLoggedInPortalSession,
                'totalGowaDevices' => count($allDevices),
            ]);
        } catch (\Throwable $e) {
            return $this->json(['success' => false, 'message' => $e->getMessage()], 502);
        }
    }

    public function whatsappHideDevice()
    {
        if ($r = $this->guard()) {
            return $r;
        }

        $data = $this->request->getJSON(true) ?: $this->request->getPost();
        $deviceId = trim((string) ($data['deviceId'] ?? ''));

        if (!preg_match('/^portal-[a-f0-9]{16}$/', $deviceId)) {
            return $this->json(['success' => false, 'message' => 'Hanya device milik Customer Portal yang dapat dihapus.'], 422);
        }

        try {
            $model = new PortalModel();
            $selected = (string) $model->setting('gowa_device_id', (string) env('gowa.deviceId', 'billing'));
            if (hash_equals($selected, $deviceId)) {
                return $this->json(['success' => false, 'message' => 'Device ini masih dipilih sebagai pengirim Portal. Pilih device lain terlebih dahulu sebelum menghapusnya.'], 422);
            }

            $gateway = new WhatsappGateway();
            $exists = false;
            foreach ($gateway->listDevices() as $device) {
                if (hash_equals($device['id'], $deviceId)) {
                    $exists = true;
                    break;
                }
            }
            if (!$exists) {
                return $this->json(['success' => false, 'message' => 'Device tidak ditemukan di GOWA atau sudah dihapus.'], 404);
            }

            // Hapus sesi/device sungguhan di GOWA. Jika GOWA gagal, jangan ubah daftar lokal.
            $gateway->deletePortalDevice($deviceId);

            $hidden = json_decode((string) $model->setting('gowa_hidden_devices', '[]'), true);
            $hidden = is_array($hidden) ? array_values(array_filter($hidden, 'is_string')) : [];
            $hidden = array_values(array_filter($hidden, static fn ($id) => $id !== $deviceId));
            $model->saveSetting('gowa_hidden_devices', json_encode($hidden, JSON_THROW_ON_ERROR));

            $model->log('whatsapp.device_deleted', session('admin.username'), [
                'deviceId' => $deviceId,
                'action' => 'delete_from_gowa',
            ]);

            return $this->json([
                'success' => true,
                'message' => 'Device dan sesi WhatsApp berhasil dihapus dari GOWA. Menu pairing tersedia kembali setelah daftar disinkronkan.',
            ]);
        } catch (\Throwable $e) {
            return $this->json(['success' => false, 'message' => $e->getMessage()], 422);
        }
    }

    public function whatsappCancelPairing()
    {
    if ($r = $this->guard()) {
        return $r;
    }

    $data = $this->request->getJSON(true) ?: $this->request->getPost();
    $deviceId = trim((string) ($data['deviceId'] ?? ''));

    if (!preg_match('/^portal-[a-f0-9]{16}$/', $deviceId)) {
        return $this->json([
            'success' => false,
            'message' => 'ID device pairing tidak valid.',
        ], 422);
    }

    // Hanya boleh menghapus sesi yang dibuat oleh proses pairing ini.
    $ownedDeviceId = (string) session('wa_pairing_device_id');

    if ($ownedDeviceId === '' || !hash_equals($ownedDeviceId, $deviceId)) {
        return $this->json([
            'success' => false,
            'message' => 'Sesi ini bukan sesi pairing yang dibuat oleh popup saat ini. Sesi tidak dihapus.',
        ], 409);
    }

    try {
        $model = new PortalModel();
        $selected = (string) $model->setting('gowa_device_id', (string) env('gowa.deviceId', 'billing'));

        if (hash_equals($selected, $deviceId)) {
            return $this->json([
                'success' => false,
                'message' => 'Device sedang digunakan sebagai pengirim Portal. Sesi tidak dihapus.',
            ], 409);
        }

        $gateway = new WhatsappGateway();
        $exists = false;

        foreach ($gateway->listDevices() as $device) {
            if (hash_equals((string) $device['id'], $deviceId)) {
                $exists = true;

                if (strtolower((string) $device['state']) === 'logged_in') {
                    session()->remove('wa_pairing_device_id');

                    return $this->json([
                        'success' => true,
                        'loggedIn' => true,
                        'message' => 'Device sudah terhubung. Sesi dipertahankan dan tidak dihapus.',
                    ]);
                }

                break;
            }
        }

        if ($exists) {
            $gateway->deletePortalDevice($deviceId);
        }

        session()->remove('wa_pairing_device_id');

        $model->log(
            'whatsapp.pairing_cancelled',
            session('admin.username'),
            ['deviceId' => $deviceId]
        );

        return $this->json([
            'success' => true,
            'message' => 'Pairing dibatalkan dan sesi sementara berhasil dihapus.',
        ]);
    } catch (\Throwable $e) {
        return $this->json([
            'success' => false,
            'message' => $e->getMessage(),
        ], 422);
    }
    }

    public function whatsappRestoreDevice()
    {
        if ($r = $this->guard()) {
            return $r;
        }

        $data = $this->request->getJSON(true) ?: $this->request->getPost();
        $deviceId = trim((string) ($data['deviceId'] ?? ''));

        if (!preg_match('/^portal-[a-f0-9]{16}$/', $deviceId)) {
            return $this->json(['success' => false, 'message' => 'Hanya device milik Customer Portal yang dapat dipulihkan.'], 422);
        }

        try {
            $model = new PortalModel();
            $allDevices = (new WhatsappGateway())->listDevices();
            $exists = false;
            foreach ($allDevices as $device) {
                if (hash_equals($device['id'], $deviceId)) {
                    $exists = true;
                    break;
                }
            }
            if (!$exists) {
                return $this->json(['success' => false, 'message' => 'Device sudah tidak ada di GOWA. Sesi yang dihapus tidak dapat dipulihkan.'], 404);
            }

            $hidden = json_decode((string) $model->setting('gowa_hidden_devices', '[]'), true);
            $hidden = is_array($hidden) ? array_values(array_filter($hidden, 'is_string')) : [];
            if (!in_array($deviceId, $hidden, true)) {
                return $this->json(['success' => false, 'message' => 'Device ini sudah tampil di daftar Portal.'], 422);
            }

            $hidden = array_values(array_filter($hidden, static fn ($id) => $id !== $deviceId));
            $model->saveSetting('gowa_hidden_devices', json_encode($hidden, JSON_THROW_ON_ERROR));
            $model->log('whatsapp.device_restored', session('admin.username'), [
                'deviceId' => $deviceId,
                'action' => 'local_restore_only',
            ]);

            return $this->json([
                'success' => true,
                'message' => 'Device dipulihkan ke daftar Customer Portal. Sesi GOWA tidak diubah.',
            ]);
        } catch (\Throwable $e) {
            return $this->json(['success' => false, 'message' => $e->getMessage()], 422);
        }
    }

    public function whatsappSelectDevice()
    {
        if ($r = $this->guard()) {
            return $r;
        }

        $data = $this->request->getJSON(true) ?: $this->request->getPost();
        $deviceId = trim((string) ($data['deviceId'] ?? ''));
        if ($deviceId === '') {
            return $this->json(['success' => false, 'message' => 'Pilih device WhatsApp terlebih dahulu.'], 422);
        }

        try {
            $devices = (new WhatsappGateway())->listDevices();
            $hidden = json_decode((string) (new PortalModel())->setting('gowa_hidden_devices', '[]'), true);
            $hidden = is_array($hidden) ? array_values(array_filter($hidden, 'is_string')) : [];
            if (in_array($deviceId, $hidden, true)) {
                return $this->json(['success' => false, 'message' => 'Device sudah dilepas dari daftar Portal. Sinkronkan atau buat sesi Portal baru.'], 422);
            }
            $exists = false;
            foreach ($devices as $device) {
                if (hash_equals($device['id'], $deviceId)) {
                    $exists = true;
                    break;
                }
            }

            if (!$exists) {
                return $this->json(['success' => false, 'message' => 'Device tidak ditemukan di GOWA. Muat ulang daftar device.'], 422);
            }

            (new PortalModel())->saveSetting('gowa_device_id', $deviceId);
            (new PortalModel())->log('whatsapp.device_selected', session('admin.username'), ['deviceId' => $deviceId]);

            return $this->json(['success' => true, 'selectedDeviceId' => $deviceId]);
        } catch (\Throwable $e) {
            return $this->json(['success' => false, 'message' => $e->getMessage()], 502);
        }
    }

    /**
     * Tes koneksi GenieACS secara terpisah dari pemeriksaan seluruh sistem.
     * Endpoint ini dipakai halaman Pengaturan agar tes GenieACS tidak ikut
     * menunggu layanan GOWA.
     */
    public function testGenieacsConnection()
    {
        if ($r = $this->guard()) {
            return $r;
        }

        // Lepaskan session sebelum request jaringan agar worker lain tidak tertahan.
        session()->close();

        $started = hrtime(true);

        try {
            (new GenieAcsClient())->request(
                'GET',
                'devices/?query=%7B%7D&projection=_id&limit=1'
            );

            $status = 'healthy';
            $message = 'API GenieACS merespons.';
        } catch (\Throwable $e) {
            log_message('error', 'Tes koneksi GenieACS gagal.');
            $status = 'down';
            $message = 'API GenieACS tidak dapat diakses atau belum dikonfigurasi.';
        }

        return $this->json([
            'success' => true,
            'checks' => [
                'genieacs' => [
                    'status' => $status,
                    'message' => $message,
                    'durationMs' => (int) round((hrtime(true) - $started) / 1e6),
                ],
            ],
        ]);
    }

    /**
     * Pemeriksaan kesehatan dependensi aplikasi untuk administrator.
     * Hanya mengembalikan status dan durasi; tidak pernah mengirim kredensial
     * atau data perangkat ke browser.
     */
    public function health()
    {
        if ($r = $this->guard()) {
            return $r;
        }

        // Health check menghubungi beberapa layanan. Jangan mengunci session selama pemeriksaan.
        session()->close();

        $checks = [];
        $overall = 'healthy';

        $record = static function (string $name, string $status, string $message, int $durationMs) use (&$checks, &$overall): void {
            $checks[$name] = [
                'status' => $status,
                'message' => $message,
                'durationMs' => $durationMs,
            ];

            if ($status === 'down') {
                $overall = 'down';
            } elseif ($status === 'warning' && $overall === 'healthy') {
                $overall = 'warning';
            }
        };

        $started = hrtime(true);
        try {
            db_connect()->query('SELECT 1');
            $record('database', 'healthy', 'Database dapat diakses.', (int) round((hrtime(true) - $started) / 1e6));
        } catch (\Throwable $e) {
            log_message('error', 'Health check database gagal.');
            $record('database', 'down', 'Koneksi database gagal.', (int) round((hrtime(true) - $started) / 1e6));
        }

        if (($checks['database']['status'] ?? 'down') === 'healthy') {
            $started = hrtime(true);
            try {
                (new GenieAcsClient())->request(
                    'GET',
                    'devices/?query=%7B%7D&projection=_id&limit=1'
                );
                $record('genieacs', 'healthy', 'API GenieACS merespons.', (int) round((hrtime(true) - $started) / 1e6));
            } catch (\Throwable $e) {
                log_message('error', 'Health check GenieACS gagal.');
                $record('genieacs', 'down', 'API GenieACS tidak dapat diakses atau belum dikonfigurasi.', (int) round((hrtime(true) - $started) / 1e6));
            }

            $started = hrtime(true);
            try {
                $status = (new WhatsappGateway())->status();
                if (!empty($status['loggedIn'])) {
                    $record('gowa', 'healthy', 'GOWA aktif dan device WhatsApp Portal sudah login.', (int) round((hrtime(true) - $started) / 1e6));
                } elseif (!empty($status['configured']) && !empty($status['connected'])) {
                    $record('gowa', 'warning', 'GOWA aktif, tetapi sesi WhatsApp belum login.', (int) round((hrtime(true) - $started) / 1e6));
                } else {
                    $record('gowa', 'down', 'GOWA atau device WhatsApp Portal tidak dapat diakses.', (int) round((hrtime(true) - $started) / 1e6));
                }
            } catch (\Throwable $e) {
                log_message('error', 'Health check GOWA gagal.');
                $record('gowa', 'down', 'Pemeriksaan GOWA gagal atau konfigurasi belum lengkap.', (int) round((hrtime(true) - $started) / 1e6));
            }
        } else {
            $record('genieacs', 'warning', 'Tidak diperiksa karena database tidak tersedia.', 0);
            $record('gowa', 'warning', 'Tidak diperiksa karena database tidak tersedia.', 0);
        }

        if (($checks['database']['status'] ?? 'down') === 'healthy') {
            $started = hrtime(true);
            try {
                $config = new \App\Libraries\ConfigStore();
                if (
                    trim((string) $config->get('hioso_url', '')) === '' ||
                    !$config->hasSecret('hioso_username') ||
                    !$config->hasSecret('hioso_password')
                ) {
                    $record('hioso', 'warning', 'URL atau kredensial HIOSO belum lengkap.', (int) round((hrtime(true) - $started) / 1e6));
                } else {
                    $result = (new \App\Libraries\HiosoClient())->testConnection();
                    $record(
                        'hioso',
                        !empty($result['success']) ? 'healthy' : 'down',
                        !empty($result['success']) ? 'Koneksi dan autentikasi HIOSO berhasil.' : 'HIOSO tidak dapat diakses atau autentikasi gagal.',
                        (int) round((hrtime(true) - $started) / 1e6)
                    );
                }
            } catch (\Throwable $e) {
                log_message('error', 'Health check HIOSO gagal: {error}', ['error' => $e->getMessage()]);
                $record('hioso', 'down', 'Pemeriksaan koneksi HIOSO gagal.', (int) round((hrtime(true) - $started) / 1e6));
            }

            $started = hrtime(true);
            try {
                $telegram = (new \App\Libraries\TelegramBot())->healthCheck();
                $record(
                    'telegram',
                    (string) ($telegram['status'] ?? 'down'),
                    (string) ($telegram['message'] ?? 'Status Telegram tidak diketahui.'),
                    (int) round((hrtime(true) - $started) / 1e6)
                );
            } catch (\Throwable $e) {
                log_message('error', 'Health check Telegram gagal: {error}', ['error' => $e->getMessage()]);
                $record('telegram', 'down', 'Pemeriksaan Telegram gagal.', (int) round((hrtime(true) - $started) / 1e6));
            }
        } else {
            $record('hioso', 'warning', 'Tidak diperiksa karena database tidak tersedia.', 0);
            $record('telegram', 'warning', 'Tidak diperiksa karena database tidak tersedia.', 0);
        }

        return $this->json([
            'success' => true,
            'status' => $overall,
            'checkedAt' => date('c'),
            'checks' => $checks,
            'runtime' => [
                'phpVersion' => PHP_VERSION,
                'environment' => ENVIRONMENT,
            ],
        ]);
    }


    /**
     * Metrik lokal aplikasi. Tidak membutuhkan akses shell atau /proc.
     */
    public function monitoringMetrics()
    {
        if ($r = $this->guard()) {
            return $r;
        }

        $path = WRITEPATH;
        $total = @disk_total_space($path);
        $free = @disk_free_space($path);

        $memoryLimit = trim((string) ini_get('memory_limit'));
        $limitBytes = null;

        if ($memoryLimit !== '' && $memoryLimit !== '-1') {
            $unit = strtolower(substr($memoryLimit, -1));
            $number = (float) $memoryLimit;
            $factor = match ($unit) {
                'g' => 1024 ** 3,
                'm' => 1024 ** 2,
                'k' => 1024,
                default => 1,
            };
            $limitBytes = (int) ($number * $factor);
        }

        $diskValid = is_numeric($total) && is_numeric($free) && $total > 0;

        return $this->json([
            'success' => true,
            'checkedAt' => date(DATE_ATOM),
            'disk' => [
                'available' => $diskValid,
                'totalBytes' => $diskValid ? (int) $total : null,
                'freeBytes' => $diskValid ? (int) $free : null,
                'usedBytes' => $diskValid ? (int) ($total - $free) : null,
                'usedPercent' => $diskValid
                    ? round((($total - $free) / $total) * 100, 2)
                    : null,
            ],
            'phpMemory' => [
                'usedBytes' => memory_get_usage(true),
                'peakBytes' => memory_get_peak_usage(true),
                'limitBytes' => $limitBytes,
                'limit' => $memoryLimit !== '' ? $memoryLimit : 'unknown',
            ],
            'runtime' => [
                'phpVersion' => PHP_VERSION,
                'sapi' => PHP_SAPI,
            ],
        ]);
    }

    /**
     * Membaca potongan log CodeIgniter secara read-only.
     * Nama file hanya menerima format tanggal yang valid.
     */
    public function applicationLogs()
    {
        if ($r = $this->guard()) {
            return $r;
        }

        $date = trim((string) $this->request->getGet('date'));
        if ($date === '') {
            $date = date('Y-m-d');
        }

        $parts = explode('-', $date);
        if (
            !preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)
            || count($parts) !== 3
            || !checkdate((int) $parts[1], (int) $parts[2], (int) $parts[0])
        ) {
            return $this->json([
                'success' => false,
                'message' => 'Tanggal log tidak valid.',
            ], 400);
        }

        $level = strtolower(trim((string) $this->request->getGet('level')));
        $allowedLevels = ['all', 'error', 'critical', 'warning', 'info', 'debug'];

        if ($level === '') {
            $level = 'all';
        }
        if (!in_array($level, $allowedLevels, true)) {
            return $this->json([
                'success' => false,
                'message' => 'Filter level tidak valid.',
            ], 400);
        }

        $query = trim((string) $this->request->getGet('q'));
        $query = mb_substr($query, 0, 100);
        $limit = (int) $this->request->getGet('limit');
        $limit = max(1, min(100, $limit ?: 50));

        $fileName = 'log-' . $date . '.log';
        $logDirectory = realpath(WRITEPATH . 'logs');
        $filePath = $logDirectory
            ? realpath($logDirectory . DIRECTORY_SEPARATOR . $fileName)
            : false;

        if (
            !$logDirectory
            || !$filePath
            || !is_file($filePath)
            || !str_starts_with($filePath, $logDirectory . DIRECTORY_SEPARATOR)
            || !is_readable($filePath)
        ) {
            return $this->json([
                'success' => true,
                'date' => $date,
                'logs' => [],
                'count' => 0,
                'message' => 'File log untuk tanggal tersebut tidak tersedia.',
            ]);
        }

        $size = filesize($filePath);
        $maxBytes = 512 * 1024;
        $handle = fopen($filePath, 'rb');

        if (!$handle) {
            return $this->json([
                'success' => false,
                'message' => 'File log tidak dapat dibaca.',
            ], 500);
        }

        if ($size > $maxBytes) {
            fseek($handle, -$maxBytes, SEEK_END);
        }

        $content = stream_get_contents($handle);
        fclose($handle);

        $lines = preg_split('/\r\n|\r|\n/', (string) $content);
        $lines = array_reverse($lines ?: []);
        $results = [];

        foreach ($lines as $line) {
            $line = trim($line);
            if ($line === '') {
                continue;
            }

            $detected = 'info';
            if (preg_match('/\b(critical|emergency|alert)\b/i', $line)) {
                $detected = 'critical';
            } elseif (preg_match('/\b(error|exception|fatal|parseerror)\b/i', $line)) {
                $detected = 'error';
            } elseif (preg_match('/\bwarning\b/i', $line)) {
                $detected = 'warning';
            } elseif (preg_match('/\bdebug\b/i', $line)) {
                $detected = 'debug';
            }

            if ($level !== 'all' && $level !== $detected) {
                continue;
            }

            if ($query !== '' && stripos($line, $query) === false) {
                continue;
            }

            // Samarkan nilai yang berpotensi mengandung rahasia.
            $safeLine = preg_replace(
                '/((?:password|passwd|token|secret|api[_-]?key|authorization)\s*[=:]\s*)("[^"]*"|\'[^\']*\'|[^\s,;]+)/i',
                '$1[REDACTED]',
                $line
            );

            $results[] = [
                'level' => $detected,
                'message' => mb_substr((string) $safeLine, 0, 2000),
            ];

            if (count($results) >= $limit) {
                break;
            }
        }

        return $this->json([
            'success' => true,
            'date' => $date,
            'level' => $level,
            'count' => count($results),
            'truncated' => $size > $maxBytes,
            'logs' => $results,
        ]);
    }

    public function whatsappStatus()
    {
        if ($r = $this->guard()) {
            return $r;
        }

        // Pemeriksaan status GOWA tidak mengubah session dan dapat menunggu jaringan.
        session()->close();
        return $this->json((new WhatsappGateway())->status());
    }

    public function whatsappCreateDevice()
    {
        if ($r = $this->guard()) {
	            return $r;
        }

        try {
            $gateway = new WhatsappGateway();
            $devices = $gateway->listDevices();

            // Sesi Portal yang sudah login boleh tetap aktif saat membuat device baru.
            // Pairing ulang pada device yang sama tetap dicegah oleh validasi gateway.
            // Pakai kembali slot Portal yang masih menunggu pairing.
            // Jangan membuat device baru hanya karena halaman dimuat ulang atau metode diganti.
            foreach ($devices as $device) {
                if (str_starts_with($device['id'], 'portal-')
                    && strtolower($device['state']) !== 'logged_in') {
                    session()->set('wa_pairing_device_id', $device['id']);

                    return $this->json([
                        'success' => true,
                        'deviceId' => $device['id'],
                        'reused' => true,
                        'message' => 'Melanjutkan sesi Portal yang sudah ada. Tidak ada device baru dibuat.',
                    ]);
                }
            }

            $deviceId = 'portal-' . bin2hex(random_bytes(8));
            $result = $gateway->createPortalDevice($deviceId);
            session()->set('wa_pairing_device_id', $result['deviceId']);
		(new PortalModel())->log(
                'whatsapp.device_created',
                session('admin.username'),
                ['deviceId' => $result['deviceId']]
            );

            return $this->json([
                'success' => true,
                'deviceId' => $result['deviceId'],
                'reused' => false,
                'message' => 'Slot device Portal berhasil dibuat satu kali. Pilih metode pairing.',
            ]);
        } catch (\Throwable $e) {
            return $this->json(['success' => false, 'message' => $e->getMessage()], 422);
        }
    }

    public function whatsappPairCode()
    {
        if ($r = $this->guard()) {
            return $r;
        }

        $data = $this->request->getJSON(true) ?: $this->request->getPost();
        $deviceId = trim((string) ($data['deviceId'] ?? ''));
        $phone = trim((string) ($data['phone'] ?? ''));

        if (!preg_match('/^portal-[a-f0-9]{16}$/', $deviceId)) {
            return $this->json(['success' => false, 'message' => 'ID device Portal tidak valid. Buat satu device terlebih dahulu.'], 422);
        }

        try {
            $gateway = new WhatsappGateway();
            // Pairing code hanya divalidasi terhadap deviceId yang diminta
            // oleh WhatsappGateway::requestPairCode(), bukan device Portal lain.
            $pairing = $gateway->requestPairCode($deviceId, $phone);
            (new PortalModel())->log('whatsapp.device_pair_code_requested', session('admin.username'), [
                'deviceId' => $deviceId,
                'phoneSuffix' => substr($pairing['phone'], -4),
            ]);

            return $this->json([
                'success' => true,
                'deviceId' => $deviceId,
                'pairCode' => $pairing['pairCode'],
                'message' => 'Kode pairing berhasil dibuat untuk device yang sama. Masukkan kode tersebut di WhatsApp pada ponsel.',
            ]);
        } catch (\Throwable $e) {
            return $this->json(['success' => false, 'message' => $e->getMessage()], 422);
        }
    }

    public function whatsappQr()
    {
        if ($r = $this->guard()) {
            return $r;
        }

        $data = $this->request->getJSON(true) ?: $this->request->getPost();
        $deviceId = trim((string) ($data['deviceId'] ?? ''));

        try {
            return $this->json([
                'success' => true,
                ...(new WhatsappGateway())->requestQr($deviceId),
            ]);
        } catch (\Throwable $e) {
            return $this->json(['success' => false, 'message' => $e->getMessage()], 422);
        }
    }


    /**
     * Network map: independent infrastructure inventory for Server/OLT, ODC,
     * ODP and ONT/customer locations. It does not write to GenieACS.
     */
    public function networkMapData()
    {
        if ($r = $this->guard()) return $r;
        try {
            $db = db_connect();
            $nodes = $db->table('network_map_nodes')->orderBy('node_type', 'ASC')->orderBy('name', 'ASC')->get()->getResultArray();
            $lines = $db->table('network_map_lines')->orderBy('name', 'ASC')->get()->getResultArray();
            $configStore = new ConfigStore();
            $rxPowerRanges = json_decode((string) $configStore->get('ont_rx_power_ranges', ''), true);
            $rxPowerRanges = is_array($rxPowerRanges)
                ? array_merge(['excellent' => -25, 'fair' => -26], $rxPowerRanges)
                : ['excellent' => -25, 'fair' => -26];
            $settings = $db->table('network_map_settings')->orderBy('id', 'ASC')->get()->getRowArray() ?: [
                'center_latitude' => -7.4572112,
                'center_longitude' => 112.646278,
                'max_zoom_in' => 22,
                'max_zoom_out' => 15,
                'default_zoom' => 18,
            ];
            // GenieACS is read-only for the map: use this list only to associate ONT records with coordinates.
            $genieacsDevices = [];
            $genieacsAvailable = false;
            try {
                $store = new ConfigStore();
                $virtualParameters = json_decode((string) $store->get('genieacs_virtual_parameters', ''), true);
                $virtualParameters = is_array($virtualParameters) ? $virtualParameters : [];
                $vendorProfiles = $db->table('acs_vendor_profiles')->where('is_active', 1)
                    ->orderBy('match_priority', 'DESC')->orderBy('id', 'ASC')->get()->getResultArray();
                $profileProjectionPaths = [];
                foreach ($vendorProfiles as $profileRow) {
                    $profilePaths = json_decode((string) ($profileRow['parameter_paths'] ?? ''), true);
                    if (!is_array($profilePaths)) continue;
                    foreach (['pppoe','rxPower','temperature'] as $key) {
                        foreach (explode(',', (string) ($profilePaths[$key] ?? '')) as $path) {
                            $path = trim($path);
                            if ($path !== '' && preg_match('/^[A-Za-z0-9_.*-]+(?:\\.[A-Za-z0-9_.*-]+)*$/', $path)) {
                                $profileProjectionPaths[] = str_contains($path, '*') ? rtrim(substr($path, 0, strpos($path, '*')), '.') : $path;
                            }
                        }
                    }
                }
                $readPath = static function (array $source, string $path) {
                    $path = trim($path);
                    if ($path === '') return null;
                    $candidates = [$path];
                    if (!str_starts_with($path, 'InternetGatewayDevice.')
                        && !str_starts_with($path, 'Device.')
                        && !str_starts_with($path, 'VirtualParameters.')) $candidates[] = 'InternetGatewayDevice.' . $path;
                    foreach ($candidates as $candidate) {
                        if (!str_contains($candidate, '*')) {
                            $value = $source;
                            foreach (explode('.', $candidate) as $segment) {
                                if (!is_array($value) || !array_key_exists($segment, $value)) { $value = null; break; }
                                $value = $value[$segment];
                            }
                            if (is_array($value)) $value = $value['_value'] ?? null;
                            if (is_scalar($value) && (string) $value !== '') return (string) $value;
                            continue;
                        }
                        $flat = [];
                        $flatten = static function ($node, string $prefix = '') use (&$flatten, &$flat): void {
                            if (!is_array($node)) return;
                            foreach ($node as $key => $item) {
                                if (in_array((string) $key, ['_timestamp','_type','_writable'], true)) continue;
                                $actual = $prefix === '' ? (string) $key : $prefix . '.' . $key;
                                if ($key === '_value') { if ($prefix !== '') $flat[$prefix] = $item; }
                                elseif (is_array($item) && array_key_exists('_value', $item)) $flat[$actual] = $item['_value'];
                                elseif (is_array($item)) $flatten($item, $actual);
                                elseif (is_scalar($item)) $flat[$actual] = $item;
                            }
                        };
                        $flatten($source);
                        $pattern = '/^' . str_replace('\\*', '[^.]+', preg_quote($candidate, '/')) . '$/i';
                        foreach ($flat as $actualPath => $actualValue) {
                            if (preg_match($pattern, (string) $actualPath) && is_scalar($actualValue) && (string) $actualValue !== '') return (string) $actualValue;
                        }
                    }
                    return null;
                };
                $refreshIntervals = json_decode((string) $store->get('ont_refresh_intervals', ''), true);
                $onlineThreshold = max(60, (float) (is_array($refreshIntervals) ? ($refreshIntervals['onlineThreshold'] ?? 5) : 5) * 60);
                $projectionPaths = array_values(array_unique([
                    '_id','_deviceId','_tags','_lastInform','DeviceID','InternetGatewayDevice.DeviceInfo','Device.DeviceInfo',
                    'InternetGatewayDevice.DeviceInfo.SerialNumber','InternetGatewayDevice.DeviceInfo.ProductClass',
                    'Device.DeviceInfo.SerialNumber','Device.DeviceInfo.ProductClass',
                    'InternetGatewayDevice.WANDevice.1.WANConnectionDevice.1.WANPPPConnection.1.Username',
                    'Device.PPP.Interface.1.Username','VirtualParameters.*',
                    ...$profileProjectionPaths,
                    ...array_values(array_filter($virtualParameters, static fn ($path) => is_string($path) && $path !== '')),
                ]));
                $client = new \App\Libraries\GenieAcsClient();
                $rawDevices = $client->request('GET', 'devices/?projection=' . implode(',', $projectionPaths));
                $genieacsAvailable = is_array($rawDevices);
                foreach (is_array($rawDevices) ? $rawDevices : [] as $device) {
                    if (!is_array($device)) continue;
                    $idInfo = is_array($device['_deviceId'] ?? null) ? $device['_deviceId'] : [];
                    $info = $device['InternetGatewayDevice']['DeviceInfo'] ?? $device['Device']['DeviceInfo'] ?? [];
                    $read = static function ($value): string {
                        if (is_array($value)) $value = $value['_value'] ?? null;
                        return is_scalar($value) ? (string) $value : '';
                    };
                    $phone = '';
                    foreach (($device['_tags'] ?? []) as $tag) {
                        if (is_string($tag) && preg_match('/^customer:(.+)$/', $tag, $match)) {
                            $phone = preg_replace('/\\D/', '', $match[1]);
                            break;
                        }
                    }
                    $deviceInfoForProfile = $device['InternetGatewayDevice']['DeviceInfo'] ?? $device['Device']['DeviceInfo'] ?? [];
                    $vendorProfile = \App\Libraries\AcsVendorProfileResolver::resolve(
                        $vendorProfiles,
                        $read($deviceInfoForProfile['Manufacturer'] ?? $idInfo['_Manufacturer'] ?? ''),
                        $read($deviceInfoForProfile['ProductClass'] ?? $idInfo['_ProductClass'] ?? ''),
                        $read($deviceInfoForProfile['ModelName'] ?? $idInfo['_ModelName'] ?? ''),
                        (string) ($idInfo['_OUI'] ?? $read($deviceInfoForProfile['OUI'] ?? ''))
                    );
                    $genericProfile = null;
                    foreach ($vendorProfiles as $candidateProfile) {
                        if (strcasecmp(trim((string) ($candidateProfile['vendor_name'] ?? '')), 'Default / Generic') === 0) { $genericProfile = $candidateProfile; break; }
                    }
                    $vendorPaths = json_decode((string) ($vendorProfile['parameter_paths'] ?? ''), true);
                    $genericPaths = json_decode((string) ($genericProfile['parameter_paths'] ?? ''), true);
                    $vendorPaths = is_array($vendorPaths) ? $vendorPaths : [];
                    $genericPaths = is_array($genericPaths) ? $genericPaths : [];
                    $effectivePaths = [];
                    foreach (['pppoe','rxPower','temperature'] as $key) {
                        $vp = trim((string) ($vendorPaths[$key] ?? ''));
                        $gp = trim((string) ($genericPaths[$key] ?? ''));
                        $global = trim((string) ($virtualParameters[$key] ?? ''));
                        $effectivePaths[$key] = $vp !== '' ? $vp : ($gp !== '' ? $gp : $global);
                    }
                    $pppoeValue = $readPath($device, $effectivePaths['pppoe']);
                    $rxValue = $readPath($device, $effectivePaths['rxPower']);
                    $temperatureValue = $readPath($device, $effectivePaths['temperature']);
                    // Identity fields may be exposed differently by TR-069 and TR-181 devices.
                    // Read explicit parameter paths first, then GenieACS identity metadata.
                    $serialNumber = '';
                    foreach ([
                        'InternetGatewayDevice.DeviceInfo.SerialNumber',
                        'Device.DeviceInfo.SerialNumber',
                        'DeviceID.SerialNumber',
                        'InternetGatewayDevice.DeviceInfo.X_HW_SerialNumber',
                        'Device.DeviceInfo.X_HW_SerialNumber',
                    ] as $identityPath) {
                        $serialNumber = (string) ($readPath($device, $identityPath) ?? '');
                        if ($serialNumber !== '') break;
                    }
                    if ($serialNumber === '') $serialNumber = $read($idInfo['_SerialNumber'] ?? '');
                    $productClass = '';
                    foreach ([
                        'InternetGatewayDevice.DeviceInfo.ProductClass',
                        'Device.DeviceInfo.ProductClass',
                        'DeviceID.ProductClass',
                    ] as $identityPath) {
                        $productClass = (string) ($readPath($device, $identityPath) ?? '');
                        if ($productClass !== '') break;
                    }
                    if ($productClass === '') $productClass = $read($idInfo['_ProductClass'] ?? '');

                    $genieacsDevices[] = [
                        'device_id' => (string) ($device['_id'] ?? ''),
                        'serial_number' => $serialNumber,
                        'product_class' => $productClass,
                        'manufacturer' => $read($info['Manufacturer'] ?? $idInfo['_Manufacturer'] ?? ''),
                        'vendor_name' => (string) ($vendorProfile['vendor_name'] ?? ($genericProfile['vendor_name'] ?? 'Belum teridentifikasi')),
                        'vendor_profile_id' => (int) ($vendorProfile['id'] ?? 0),
                        'customer_phone' => $phone,
                        'pppoe_username' => $pppoeValue ?? '',
                        'last_inform' => (string) ($device['_lastInform'] ?? ''),
                        'status' => !empty($device['_lastInform']) && strtotime((string) $device['_lastInform']) !== false && (time() - strtotime((string) $device['_lastInform'])) <= $onlineThreshold ? 'Online' : 'Offline',
                        'rx_power' => $rxValue ?? '',
                        'temperature' => $temperatureValue ?? $read($info['Temperature'] ?? ''),
                    ];
                }
            } catch (\Throwable $e) {
                log_message('warning', 'Network map GenieACS overlay unavailable: {error}', ['error' => $e->getMessage()]);
            }
            $deviceIndex = [];
            foreach ($genieacsDevices as $acsDevice) {
                if (($acsDevice['device_id'] ?? '') !== '') $deviceIndex[(string) $acsDevice['device_id']] = $acsDevice;
            }
            foreach ($nodes as &$mapNode) {
                if (($mapNode['node_type'] ?? '') !== 'ont') continue;
                $linkedId = trim((string) ($mapNode['genieacs_device_id'] ?? ''));
                $matched = $linkedId !== '' ? ($deviceIndex[$linkedId] ?? null) : null;
                if (!$genieacsAvailable) {
                    $mapNode['genieacs_sync_status'] = 'unavailable';
                } elseif ($linkedId === '') {
                    $mapNode['genieacs_sync_status'] = 'unlinked';
                } elseif ($matched === null) {
                    $mapNode['genieacs_sync_status'] = 'not_found';
                } else {
                    $mapNode['genieacs_sync_status'] = 'linked';
                    $mapNode['genieacs_status'] = $matched['status'];
                    $mapNode['genieacs_last_inform'] = $matched['last_inform'];
                    $mapNode['genieacs_rx_power'] = $matched['rx_power'] ?? '';
                }
            }
            unset($mapNode);

            return $this->json([
                'success' => true,
                'nodes' => $nodes,
                'lines' => $lines,
                'settings' => $settings,
                'rx_power_ranges' => $rxPowerRanges,
                'genieacs_devices' => $genieacsDevices,
                'genieacs_available' => $genieacsAvailable,
            ]);
        } catch (\Throwable $e) {
            log_message('error', 'Network map data failed: {error}', ['error' => $e->getMessage()]);
            return $this->json([
                'success' => false,
                'message' => 'Data pemetaan belum tersedia. Jalankan migrasi database terlebih dahulu.',
            ], 500);
        }
    }

    /**
     * Bind legacy map ONT records to GenieACS using unique PPPoE/serial matches.
     * Existing device IDs are never overwritten and ambiguous matches are skipped.
     */
    public function syncNetworkMapGenieacs()
    {
        if ($r = $this->guard()) return $r;

        try {
            $store = new ConfigStore();
            $virtualDefaults = ['pppoe' => 'VirtualParameters.pppoeUsername2'];
            $virtualParameters = json_decode((string) $store->get('genieacs_virtual_parameters', ''), true);
            $virtualParameters = is_array($virtualParameters) ? array_merge($virtualDefaults, $virtualParameters) : $virtualDefaults;
            $pppoePath = is_string($virtualParameters['pppoe'] ?? null)
                && preg_match('/^[A-Za-z0-9_.-]+$/', $virtualParameters['pppoe'])
                ? $virtualParameters['pppoe'] : $virtualDefaults['pppoe'];
            $client = new \App\Libraries\GenieAcsClient();
            $projection = implode(',', array_unique([
                '_id','_deviceId','_lastInform','InternetGatewayDevice.DeviceInfo','Device.DeviceInfo',
                'InternetGatewayDevice.WANDevice.1.WANConnectionDevice.1.WANPPPConnection.1.Username',
                'Device.PPP.Interface.1.Username',$pppoePath,
            ]));
            $rawDevices = $client->request('GET', 'devices/?projection=' . $projection);
            if (!is_array($rawDevices)) {
                return $this->json(['success' => false, 'message' => 'GenieACS tidak mengembalikan daftar perangkat yang valid.'], 502);
            }

            $read = static function ($value): string {
                if (is_array($value)) $value = $value['_value'] ?? null;
                return is_scalar($value) ? trim((string) $value) : '';
            };
            $readPath = static function (array $source, string $path) use ($read): string {
                $value = $source;
                foreach (explode('.', $path) as $segment) {
                    if (!is_array($value) || !array_key_exists($segment, $value)) return '';
                    $value = $value[$segment];
                }
                return $read($value);
            };
            $acsDevices = [];
            foreach ($rawDevices as $device) {
                if (!is_array($device) || trim((string) ($device['_id'] ?? '')) === '') continue;
                $info = $device['InternetGatewayDevice']['DeviceInfo'] ?? $device['Device']['DeviceInfo'] ?? [];
                $idInfo = is_array($device['_deviceId'] ?? null) ? $device['_deviceId'] : [];
                $acsDevices[] = [
                    'id' => (string) $device['_id'],
                    'pppoe' => $readPath($device, $pppoePath) ?: $read($device['InternetGatewayDevice']['WANDevice']['1']['WANConnectionDevice']['1']['WANPPPConnection']['1']['Username'] ?? $device['Device']['PPP']['Interface']['1']['Username'] ?? ''),
                    'serial' => $read($info['SerialNumber'] ?? $idInfo['_SerialNumber'] ?? ''),
                ];
            }

            $db = db_connect();
            $nodes = $db->table('network_map_nodes')->where('node_type', 'ont')->get()->getResultArray();
            $alreadyLinked = [];
            foreach ($nodes as $node) {
                $id = trim((string) ($node['genieacs_device_id'] ?? ''));
                if ($id !== '') $alreadyLinked[$id] = true;
            }

            $linked = 0;
            $ambiguous = 0;
            $notMatched = 0;
            foreach ($nodes as $node) {
                if (trim((string) ($node['genieacs_device_id'] ?? '')) !== '') continue;
                $pppoe = mb_strtolower(trim((string) ($node['pppoe_username'] ?? '')));
                $serial = mb_strtolower(trim((string) ($node['serial_number'] ?? '')));
                $matches = [];
                if ($pppoe !== '') {
                    $matches = array_values(array_filter($acsDevices, static fn ($device) => mb_strtolower($device['pppoe']) === $pppoe));
                }
                if (!$matches && $serial !== '') {
                    $matches = array_values(array_filter($acsDevices, static fn ($device) => mb_strtolower($device['serial']) === $serial));
                }
                if (count($matches) > 1) {
                    $ambiguous++;
                    continue;
                }
                if (count($matches) === 1) {
                    $deviceId = $matches[0]['id'];
                    if (isset($alreadyLinked[$deviceId])) {
                        $ambiguous++;
                        continue;
                    }
                    $db->table('network_map_nodes')->where('id', (int) $node['id'])->update([
                        'genieacs_device_id' => $deviceId,
                        'updated_at' => date('Y-m-d H:i:s'),
                    ]);
                    $alreadyLinked[$deviceId] = true;
                    $linked++;
                } else {
                    $notMatched++;
                }
            }

            $this->audit('network_map.genieacs_synced', session('admin.username'), [
                'linked' => $linked, 'ambiguous' => $ambiguous, 'not_matched' => $notMatched,
            ]);
            return $this->json([
                'success' => true,
                'linked' => $linked,
                'ambiguous' => $ambiguous,
                'not_matched' => $notMatched,
                'message' => 'Sinkronisasi selesai. ' . $linked . ' ONT berhasil dihubungkan, ' . $ambiguous . ' perlu pencocokan manual, ' . $notMatched . ' belum ditemukan.',
            ]);
        } catch (\Throwable $e) {
            log_message('error', 'Network map GenieACS sync failed: {error}', ['error' => $e->getMessage()]);
            return $this->json(['success' => false, 'message' => 'Gagal menyinkronkan data dengan GenieACS. Periksa koneksi ACS dan log aplikasi.'], 502);
        }
    }

    public function saveNetworkMapNode()
    {
        if ($r = $this->guard()) return $r;
        $d = $this->request->getJSON(true) ?: $this->request->getPost();
        return $this->saveNetworkMapNodeWithData(is_array($d) ? $d : []);
    }

    private function saveNetworkMapNodeWithData(array $d)
    {
        $type = strtolower(trim((string) ($d['node_type'] ?? '')));
        $deviceId = trim((string) ($d['genieacs_device_id'] ?? ''));
        $name = trim((string) ($d['name'] ?? ''));
        if ($type === 'ont' && $name === '') {
            $name = trim((string) ($d['pppoe_username'] ?? ''));
        }
        if ($type === 'ont' && trim((string) ($d['pppoe_username'] ?? '')) === '') {
            return $this->json(['success' => false, 'message' => 'Akun PPPoE wajib diisi untuk ONT.'], 422);
        }
        $lat = $d['latitude'] ?? null;
        $lng = $d['longitude'] ?? null;
        $allowedTypes = ['server', 'odc', 'odp', 'ont'];
        if (!in_array($type, $allowedTypes, true) || $name === '' || mb_strlen($name) > 160
            || !is_numeric($lat) || !is_numeric($lng)
            || (float) $lat < -90 || (float) $lat > 90
            || (float) $lng < -180 || (float) $lng > 180) {
            return $this->json(['success' => false, 'message' => 'Tipe, nama, atau koordinat lokasi tidak valid.'], 422);
        }
        $parentId = null;
        if (array_key_exists('parent_id', $d)) {
            $parentId = isset($d['parent_id']) && $d['parent_id'] !== '' ? (int) $d['parent_id'] : null;
        } elseif ((int) ($d['id'] ?? 0) > 0) {
            $existingNode = db_connect()->table('network_map_nodes')->select('parent_id')->where('id', (int) $d['id'])->get()->getRowArray();
            $parentId = !empty($existingNode['parent_id']) ? (int) $existingNode['parent_id'] : null;
        }
        if ($parentId !== null) {
            $parent = db_connect()->table('network_map_nodes')->where('id', $parentId)->get()->getRowArray();
            if (!$parent || !in_array($parent['node_type'], ['server', 'odc', 'odp'], true)
                || (int) $parent['id'] === (int) ($d['id'] ?? 0)) {
                return $this->json(['success' => false, 'message' => 'Parent ODC/ODP tidak valid.'], 422);
            }
            if ($type === 'ont' && !in_array($parent['node_type'], ['odp', 'odc'], true)) {
                return $this->json(['success' => false, 'message' => 'Lokasi ONT hanya dapat dihubungkan ke ODP atau ODC.'], 422);
            }
            if ($type === 'odp' && !in_array($parent['node_type'], ['odc', 'server'], true)) {
                return $this->json(['success' => false, 'message' => 'ODP hanya dapat dihubungkan ke ODC atau Server/OLT.'], 422);
            }
        }
        $customerId = isset($d['customer_id']) && $d['customer_id'] !== '' ? (int) $d['customer_id'] : null;
        $capacity = isset($d['capacity']) && $d['capacity'] !== '' ? (int) $d['capacity'] : null;
        $usedPorts = (int) ($d['used_ports'] ?? 0);
        $status = (string) ($d['status'] ?? 'active');
        if (!in_array($status, ['active', 'inactive', 'maintenance'], true)) {
            $status = 'active';
        }
        if ($usedPorts < 0 || $usedPorts > 100000 || ($capacity !== null && ($capacity < 0 || $usedPorts > $capacity))) {
            return $this->json(['success' => false, 'message' => 'Kapasitas atau port terpakai tidak valid.'], 422);
        }
        $row = [
            'node_type' => $type, 'name' => $name,
            'code' => trim((string) ($d['code'] ?? '')) ?: null,
            'latitude' => (float) $lat, 'longitude' => (float) $lng,
            'parent_id' => $parentId, 'genieacs_device_id' => $type === 'ont' && $deviceId !== '' ? $deviceId : null,
            'customer_id' => $customerId,
            'address' => trim((string) ($d['address'] ?? '')) ?: null,
            'status' => $status,
            'capacity' => $capacity, 'used_ports' => $usedPorts,
            'splitter_type' => in_array($type, ['odc', 'odp'], true) ? (trim((string) ($d['splitter_type'] ?? '')) ?: null) : null,
            // Identitas pelanggan dan data optik hanya relevan untuk node ONT.
            'pppoe_username' => $type === 'ont' ? (trim((string) ($d['pppoe_username'] ?? '')) ?: null) : null,
            'serial_number' => null,
            'rx_power' => $type === 'ont' ? (trim((string) ($d['rx_power'] ?? '')) ?: null) : null,
            'notes' => trim((string) ($d['notes'] ?? '')) ?: null,
            'updated_at' => date('Y-m-d H:i:s'),
        ];
        try {
            $db = db_connect();
            $id = (int) ($d['id'] ?? 0);
            if ($id > 0) {
                if (!$db->table('network_map_nodes')->where('id', $id)->countAllResults()) {
                    return $this->json(['success' => false, 'message' => 'Node tidak ditemukan.'], 404);
                }
                $previousNode = $db->table('network_map_nodes')->where('id', $id)->get()->getRowArray();
                $db->table('network_map_nodes')->where('id', $id)->update($row);
                if ($previousNode && ((float) $previousNode['latitude'] !== (float) $row['latitude'] || (float) $previousNode['longitude'] !== (float) $row['longitude'])) {
                    $connectedLines = $db->table('network_map_lines')
                        ->groupStart()->where('source_node_id', $id)->orWhere('target_node_id', $id)->groupEnd()
                        ->get()->getResultArray();
                    foreach ($connectedLines as $connectedLine) {
                        $points = json_decode((string) ($connectedLine['coordinates'] ?? ''), true);
                        if (!is_array($points) || count($points) < 2) continue;
                        $lastIndex = count($points) - 1;
                        if ((int) ($connectedLine['source_node_id'] ?? 0) === $id) {
                            $points[0]['lat'] = (float) $row['latitude'];
                            $points[0]['lng'] = (float) $row['longitude'];
                        }
                        if ((int) ($connectedLine['target_node_id'] ?? 0) === $id) {
                            $points[$lastIndex]['lat'] = (float) $row['latitude'];
                            $points[$lastIndex]['lng'] = (float) $row['longitude'];
                        }
                        $distance = 0.0;
                        for ($i = 1; $i < count($points); $i++) {
                            $lat1 = deg2rad((float) ($points[$i - 1]['lat'] ?? 0));
                            $lat2 = deg2rad((float) ($points[$i]['lat'] ?? 0));
                            $dLat = $lat2 - $lat1;
                            $dLng = deg2rad((float) ($points[$i]['lng'] ?? 0) - (float) ($points[$i - 1]['lng'] ?? 0));
                            $h = sin($dLat / 2) ** 2 + cos($lat1) * cos($lat2) * sin($dLng / 2) ** 2;
                            $distance += 6371000 * 2 * atan2(sqrt($h), sqrt(max(0, 1 - $h)));
                        }
                        $db->table('network_map_lines')->where('id', (int) $connectedLine['id'])->update([
                            'coordinates' => json_encode(array_values($points), JSON_THROW_ON_ERROR),
                            'distance_m' => round($distance, 3),
                            'updated_at' => date('Y-m-d H:i:s'),
                        ]);
                    }
                }
            } else {
                $row['created_by'] = (int) (session('admin.id') ?? 0) ?: null;
                $row['created_at'] = date('Y-m-d H:i:s');
                $db->table('network_map_nodes')->insert($row);
                $id = (int) $db->insertID();
            }
            $this->audit('network_map.node_saved', session('admin.username'), ['id' => $id, 'type' => $type, 'name' => $name]);
            return $this->json(['success' => true, 'id' => $id, 'message' => 'Lokasi berhasil disimpan.']);
        } catch (\Throwable $e) {
            log_message('error', 'Network map node save failed: {error}', ['error' => $e->getMessage()]);
            return $this->json(['success' => false, 'message' => 'Gagal menyimpan lokasi.'], 500);
        }
    }

    public function updateNetworkMapNode(int $id)
    {
        if ($r = $this->guard()) return $r;
        $d = $this->request->getJSON(true) ?: $this->request->getPost();
        if (!is_array($d)) return $this->json(['success' => false, 'message' => 'Data lokasi tidak valid.'], 422);
        $d['id'] = $id;
        // Reuse the same validation and persistence path as create.
        return $this->saveNetworkMapNodeWithData($d);
    }

    public function deleteNetworkMapNode(int $id)
    {
        if ($r = $this->guard()) return $r;
        $db = db_connect();
        $node = $db->table('network_map_nodes')->where('id', $id)->get()->getRowArray();
        if (!$node) return $this->json(['success' => false, 'message' => 'Lokasi tidak ditemukan.'], 404);
        if ($db->table('network_map_nodes')->where('parent_id', $id)->countAllResults() > 0) {
            return $this->json(['success' => false, 'message' => 'Node masih menjadi induk lokasi lain. Pindahkan relasinya terlebih dahulu.'], 409);
        }
        $db->transBegin();
        try {
            // Hapus hanya Fiber Line yang benar-benar berujung/berawal pada node yang dihapus.
            // Jalur upstream seperti Server→ODC dan ODC→ODP tidak boleh ikut terhapus saat ONT dihapus.
            $db->table('network_map_lines')
                ->groupStart()->where('source_node_id', $id)->orWhere('target_node_id', $id)->groupEnd()
                ->delete();
            $db->table('network_map_nodes')->where('id', $id)->delete();
            if ($db->transStatus() === false) throw new \RuntimeException('Gagal menghapus node Pemetaan Area.');
            $db->transCommit();
            $this->audit('network_map.node_deleted', session('admin.username'), ['id' => $id, 'type' => $node['node_type']]);
            return $this->json(['success' => true, 'message' => 'Lokasi dan jalur yang terhubung langsung berhasil dihapus.']);
        } catch (\Throwable $e) {
            $db->transRollback();
            log_message('error', 'Network map node delete failed: {error}', ['error' => $e->getMessage()]);
            return $this->json(['success' => false, 'message' => 'Gagal menghapus lokasi. Periksa log aplikasi.'], 500);
        }
    }

    public function saveNetworkMapLine()
    {
        if ($r = $this->guard()) return $r;
        $d = $this->request->getJSON(true) ?: $this->request->getPost();
        $name = trim((string) ($d['name'] ?? ''));
        $coords = $d['coordinates'] ?? null;
        if ($name === '' || mb_strlen($name) > 160 || !is_array($coords) || count($coords) < 2 || count($coords) > 500) {
            return $this->json(['success' => false, 'message' => 'Nama jalur dan minimal dua koordinat wajib diisi.'], 422);
        }
        foreach ($coords as $point) {
            if (!is_array($point) || !is_numeric($point['lat'] ?? null) || !is_numeric($point['lng'] ?? null)
                || (float) $point['lat'] < -90 || (float) $point['lat'] > 90
                || (float) $point['lng'] < -180 || (float) $point['lng'] > 180) {
                return $this->json(['success' => false, 'message' => 'Koordinat jalur fiber tidak valid.'], 422);
            }
        }
        $type = in_array(($d['path_type'] ?? 'fiber'), ['feeder', 'distribution', 'drop', 'fiber'], true) ? $d['path_type'] : 'fiber';
        $sourceId = isset($d['source_node_id']) && $d['source_node_id'] !== '' ? (int) $d['source_node_id'] : null;
        $targetId = isset($d['target_node_id']) && $d['target_node_id'] !== '' ? (int) $d['target_node_id'] : null;
        $sourceNode = $sourceId ? db_connect()->table('network_map_nodes')->where('id', $sourceId)->get()->getRowArray() : null;
        $targetNode = $targetId ? db_connect()->table('network_map_nodes')->where('id', $targetId)->get()->getRowArray() : null;
        if (($sourceId && !$sourceNode) || ($targetId && !$targetNode) || ($sourceId && $targetId && $sourceId === $targetId)) {
            return $this->json(['success' => false, 'message' => 'Node sumber atau tujuan jalur tidak valid.'], 422);
        }
        if ($sourceNode && $targetNode) {
            $validHierarchy = ($sourceNode['node_type'] === 'server' && $targetNode['node_type'] === 'odc')
                || ($sourceNode['node_type'] === 'odc' && $targetNode['node_type'] === 'odp')
                || ($sourceNode['node_type'] === 'odp' && $targetNode['node_type'] === 'ont')
                || ($sourceNode['node_type'] === 'odc' && $targetNode['node_type'] === 'ont');
            if (!$validHierarchy) return $this->json(['success' => false, 'message' => 'Hubungan jalur harus Server → ODC, ODC → ODP, atau ODP → ONT.'], 422);
        }
        $row = [
            'name' => $name, 'path_type' => $type,
            'color' => trim((string) ($d['color'] ?? '')) ?: null,
            'coordinates' => json_encode(array_values($coords), JSON_THROW_ON_ERROR),
            'source_node_id' => $sourceId,
            'target_node_id' => $targetId,
            'distance_m' => isset($d['distance_m']) && is_numeric($d['distance_m']) ? max(0, (float) $d['distance_m']) : null,
            'is_offline' => !empty($d['is_offline']) ? 1 : 0,
            'notes' => trim((string) ($d['notes'] ?? '')) ?: null,
            'updated_at' => date('Y-m-d H:i:s'),
        ];
        $db = db_connect();
        $id = (int) ($d['id'] ?? 0);
        if ($id > 0) {
            if (!$db->table('network_map_lines')->where('id', $id)->countAllResults()) {
                return $this->json(['success' => false, 'message' => 'Fiber Line tidak ditemukan.'], 404);
            }
            $db->table('network_map_lines')->where('id', $id)->update($row);
        } else {
            $row['created_by'] = (int) (session('admin.id') ?? 0) ?: null;
            $row['created_at'] = date('Y-m-d H:i:s');
            $db->table('network_map_lines')->insert($row);
            $id = (int) $db->insertID();
        }
        if ($sourceNode && $targetNode) {
            // Satu node hanya boleh memiliki satu jalur masuk/parent aktif.
            // Saat ONT dipindahkan ke ODP lain, jalur drop lama dilepas agar
            // topologi dan daftar "Connected from" tidak menunjuk dua ODP.
            $db->table('network_map_lines')
                ->where('target_node_id', $targetId)
                ->where('id !=', $id)
                ->delete();
            $db->table('network_map_nodes')->where('id', $targetId)->update(['parent_id' => $sourceId]);
        }
        return $this->json(['success' => true, 'id' => $id, 'message' => 'Jalur fiber berhasil disimpan.']);
    }

    public function deleteNetworkMapLine(int $id)
    {
        if ($r = $this->guard()) return $r;
        $db = db_connect();
        $line = $db->table('network_map_lines')->where('id', $id)->get()->getRowArray();
        if (!$line) {
            return $this->json(['success' => false, 'message' => 'Fiber Line tidak ditemukan.'], 404);
        }
        $db->transBegin();
        try {
            $db->table('network_map_lines')->where('id', $id)->delete();
            // Lepaskan relasi parent pada node tujuan agar tidak tersisa koneksi palsu.
            $targetId = (int) ($line['target_node_id'] ?? 0);
            $sourceId = (int) ($line['source_node_id'] ?? 0);
            if ($targetId > 0 && $sourceId > 0) {
                $db->table('network_map_nodes')
                    ->where('id', $targetId)
                    ->where('parent_id', $sourceId)
                    ->update(['parent_id' => null]);
            }
            if ($db->transStatus() === false) {
                throw new \RuntimeException('Database transaction failed while deleting fiber line.');
            }
            $db->transCommit();
            return $this->json(['success' => true, 'message' => 'Jalur fiber berhasil dihapus.']);
        } catch (\Throwable $e) {
            $db->transRollback();
            log_message('error', 'Network map fiber line delete failed: {error}', ['error' => $e->getMessage()]);
            return $this->json(['success' => false, 'message' => 'Gagal menghapus Fiber Line. Periksa log aplikasi.'], 500);
        }
    }

    public function saveNetworkMapSettings()
    {
        if ($r = $this->guard()) return $r;
        $d = $this->request->getJSON(true) ?: $this->request->getPost();
        $lat = $d['center_latitude'] ?? null;
        $lng = $d['center_longitude'] ?? null;
        $maxIn = (int) ($d['max_zoom_in'] ?? 22);
        $maxOut = (int) ($d['max_zoom_out'] ?? 15);
        $zoom = (int) ($d['default_zoom'] ?? 18);
        if (!is_numeric($lat) || !is_numeric($lng) || (float) $lat < -90 || (float) $lat > 90
            || (float) $lng < -180 || (float) $lng > 180
            || $maxOut < 1 || $maxIn > 22 || $maxIn < $maxOut || $zoom < $maxOut || $zoom > $maxIn) {
            return $this->json(['success' => false, 'message' => 'Koordinat tengah atau level zoom tidak valid.'], 422);
        }
        $db = db_connect();
        $row = [
            'center_latitude' => (float) $lat, 'center_longitude' => (float) $lng,
            'max_zoom_in' => $maxIn, 'max_zoom_out' => $maxOut, 'default_zoom' => $zoom,
            'updated_by' => (int) (session('admin.id') ?? 0) ?: null, 'updated_at' => date('Y-m-d H:i:s'),
        ];
        $existing = $db->table('network_map_settings')->orderBy('id', 'ASC')->get()->getRowArray();
        if ($existing) $db->table('network_map_settings')->where('id', (int) $existing['id'])->update($row);
        else $db->table('network_map_settings')->insert($row);
        return $this->json(['success' => true, 'message' => 'Pengaturan peta berhasil disimpan.']);
    }

    public function importNetworkMap()
    {
        if ($r = $this->guard()) return $r;
        $d = $this->request->getJSON(true) ?: [];
        $nodes = $d['nodes'] ?? [];
        $edges = $d['edges'] ?? $d['lines'] ?? [];
        if (!is_array($nodes) || !is_array($edges) || count($nodes) > 5000 || count($edges) > 2000) {
            return $this->json(['success' => false, 'message' => 'Format atau jumlah data impor tidak valid.'], 422);
        }

        $db = db_connect();
        $db->transBegin();
        try {
            $nodeMap = [];
            $nodeCount = 0;
            foreach ($nodes as $node) {
                if (!is_array($node)) continue;
                $sourceData = is_array($node['data'] ?? null) ? $node['data'] : $node;
                $type = strtolower(trim((string) ($node['node_type'] ?? $node['type'] ?? $sourceData['node_type'] ?? $sourceData['type'] ?? '')));
                $name = trim((string) ($sourceData['name'] ?? $node['name'] ?? ''));
                $lat = $sourceData['latitude'] ?? $node['latitude'] ?? null;
                $lng = $sourceData['longitude'] ?? $node['longitude'] ?? null;
                if (!in_array($type, ['server', 'odc', 'odp', 'ont'], true) || $name === ''
                    || !is_numeric($lat) || !is_numeric($lng) || abs((float) $lat) > 90 || abs((float) $lng) > 180) {
                    throw new \RuntimeException('Data node impor tidak valid: ' . ($name ?: 'nama kosong'));
                }

                $externalId = trim((string) ($node['id'] ?? $sourceData['external_id'] ?? ''));
                if ($externalId === '') $externalId = 'legacy-' . hash('sha256', $type . '|' . $name . '|' . $lat . '|' . $lng);
                $nodeStatus = $sourceData['status'] ?? 'active';
                if (!in_array($nodeStatus, ['active', 'inactive', 'maintenance'], true)) $nodeStatus = 'active';
                $row = [
                    'node_type' => $type, 'name' => $name,
                    'code' => trim((string) ($sourceData['code'] ?? '')) ?: null,
                    'latitude' => (float) $lat, 'longitude' => (float) $lng,
                    'parent_id' => null,
                    'genieacs_device_id' => $type === 'ont' ? (trim((string) ($sourceData['genieacs_device_id'] ?? '')) ?: null) : null,
                    'customer_id' => isset($sourceData['customer_id']) && $sourceData['customer_id'] !== '' ? (int) $sourceData['customer_id'] : null,
                    'address' => trim((string) ($sourceData['address'] ?? '')) ?: null,
                    'status' => $nodeStatus,
                    'capacity' => isset($sourceData['capacity']) && $sourceData['capacity'] !== '' ? (int) $sourceData['capacity'] : null,
                    'used_ports' => (int) ($sourceData['used_ports'] ?? 0),
                    'splitter_type' => in_array($type, ['odc', 'odp'], true) ? (trim((string) ($sourceData['splitter'] ?? $sourceData['splitter_type'] ?? '')) ?: null) : null,
                    'pppoe_username' => $type === 'ont' ? (trim((string) ($sourceData['pppoe'] ?? $sourceData['pppoe_username'] ?? '')) ?: null) : null,
                    'serial_number' => null,
                    'rx_power' => $type === 'ont' ? (trim((string) ($sourceData['rxpower'] ?? $sourceData['rx_power'] ?? '')) ?: null) : null,
                    'notes' => trim((string) ($sourceData['notes'] ?? '')) ?: null,
                    'external_id' => $externalId,
                    'updated_at' => date('Y-m-d H:i:s'),
                ];
                $existing = $db->table('network_map_nodes')->where('external_id', $externalId)->get()->getRowArray();
                if (!$existing && ctype_digit($externalId)) {
                    $existing = $db->table('network_map_nodes')->where('id', (int) $externalId)->get()->getRowArray();
                }
                if (!$existing) {
                    $existing = $db->table('network_map_nodes')
                        ->where('node_type', $type)->where('name', $name)
                        ->where('latitude', (float) $lat)->where('longitude', (float) $lng)
                        ->get()->getRowArray();
                }
                if ($existing) {
                    $db->table('network_map_nodes')->where('id', (int) $existing['id'])->update($row);
                    $dbId = (int) $existing['id'];
                } else {
                    $row['created_by'] = (int) (session('admin.id') ?? 0) ?: null;
                    $row['created_at'] = date('Y-m-d H:i:s');
                    $db->table('network_map_nodes')->insert($row);
                    $dbId = (int) $db->insertID();
                }
                $nodeMap[(string) ($node['id'] ?? $externalId)] = $dbId;
                $nodeCount++;
            }

            $lineCount = 0;
            foreach ($edges as $edge) {
                if (!is_array($edge)) continue;
                $edgeData = is_array($edge['data'] ?? null) ? $edge['data'] : $edge;
                // Native Network Map exports store endpoint IDs as source_node_id / target_node_id.
                // Also accept graph-style source / target fields from legacy exports.
                $sourceKey = (string) ($edge['source'] ?? $edgeData['source'] ?? $edge['source_node_id'] ?? $edgeData['source_node_id'] ?? '');
                $targetKey = (string) ($edge['target'] ?? $edgeData['target'] ?? $edge['target_node_id'] ?? $edgeData['target_node_id'] ?? '');
                $sourceId = $nodeMap[$sourceKey] ?? null;
                $targetId = $nodeMap[$targetKey] ?? null;
                $sourceNode = $sourceId ? $db->table('network_map_nodes')->where('id', $sourceId)->get()->getRowArray() : null;
                $targetNode = $targetId ? $db->table('network_map_nodes')->where('id', $targetId)->get()->getRowArray() : null;

                $rawPoints = $edgeData['waypoints'] ?? $edge['coordinates'] ?? [];
                if (is_string($rawPoints)) {
                    $decodedPoints = json_decode($rawPoints, true);
                    $rawPoints = is_array($decodedPoints) ? $decodedPoints : [];
                }
                $coords = [];
                if (is_array($rawPoints)) {
                    foreach ($rawPoints as $point) {
                        if (is_array($point) && isset($point[0], $point[1]) && is_numeric($point[0]) && is_numeric($point[1])) {
                            $coords[] = ['lat' => (float) $point[0], 'lng' => (float) $point[1]];
                        } elseif (is_array($point) && is_numeric($point['lat'] ?? null) && is_numeric($point['lng'] ?? null)) {
                            $coords[] = ['lat' => (float) $point['lat'], 'lng' => (float) $point['lng']];
                        }
                    }
                }
                if ($sourceNode && $targetNode) {
                    array_unshift($coords, ['lat' => (float) $sourceNode['latitude'], 'lng' => (float) $sourceNode['longitude']]);
                    $coords[] = ['lat' => (float) $targetNode['latitude'], 'lng' => (float) $targetNode['longitude']];
                    if (($sourceNode['node_type'] === 'server' && $targetNode['node_type'] === 'odc')
                        || ($sourceNode['node_type'] === 'odc' && $targetNode['node_type'] === 'odp')
                        || ($sourceNode['node_type'] === 'odp' && $targetNode['node_type'] === 'ont')) {
                        $db->table('network_map_nodes')->where('id', $targetId)->update(['parent_id' => $sourceId]);
                    }
                    if ($sourceNode['node_type'] === 'odp' && $targetNode['node_type'] === 'ont') {
                        $db->table('network_map_nodes')->where('id', $targetId)->update(['parent_id' => $sourceId]);
                    }
                }
                if (count($coords) < 2) continue;

                $pathType = (string) ($edgeData['fiberType'] ?? $edge['label'] ?? $edge['path_type'] ?? 'fiber');
                if (!in_array($pathType, ['feeder', 'distribution', 'drop', 'fiber'], true)) $pathType = 'fiber';
                $externalId = trim((string) ($edge['id'] ?? ''));
                if ($externalId === '') $externalId = 'legacy-line-' . hash('sha256', json_encode($coords));
                $styleColor = $edge['style']['stroke'] ?? $edge['color'] ?? null;
                $row = [
                    'name' => trim((string) ($edgeData['name'] ?? $edge['name'] ?? $edge['label'] ?? 'Fiber Line')) ?: 'Fiber Line',
                    'path_type' => $pathType,
                    'color' => is_string($styleColor) && preg_match('/^#[0-9a-fA-F]{6}$/', $styleColor) ? $styleColor : null,
                    'coordinates' => json_encode($coords, JSON_THROW_ON_ERROR),
                    'source_node_id' => $sourceId,
                    'target_node_id' => $targetId,
                    'distance_m' => isset($edgeData['distance']) && is_numeric($edgeData['distance']) ? max(0, (float) $edgeData['distance']) : null,
                    'is_offline' => !empty($edgeData['isOffline']) ? 1 : 0,
                    'notes' => trim((string) ($edgeData['notes'] ?? '')) ?: null,
                    'external_id' => $externalId,
                    'updated_at' => date('Y-m-d H:i:s'),
                ];
                $existingLine = $db->table('network_map_lines')->where('external_id', $externalId)->get()->getRowArray();
                if (!$existingLine && $sourceId && $targetId) {
                    $existingLine = $db->table('network_map_lines')->where('name', $row['name'])
                        ->where('path_type', $pathType)->where('source_node_id', $sourceId)
                        ->where('target_node_id', $targetId)->get()->getRowArray();
                }
                if (!$existingLine) {
                    $candidates = $db->table('network_map_lines')->where('name', $row['name'])->where('path_type', $pathType)->get()->getResultArray();
                    foreach ($candidates as $candidate) {
                        $candidatePoints = json_decode((string) ($candidate['coordinates'] ?? ''), true);
                        if (!is_array($candidatePoints) || count($candidatePoints) !== count($coords)) continue;
                        $same = true;
                        foreach ($coords as $index => $point) {
                            $oldPoint = $candidatePoints[$index] ?? [];
                            if (!is_array($oldPoint)
                                || abs((float) ($oldPoint['lat'] ?? 999) - $point['lat']) > 0.000001
                                || abs((float) ($oldPoint['lng'] ?? 999) - $point['lng']) > 0.000001) {
                                $same = false;
                                break;
                            }
                        }
                        if ($same) { $existingLine = $candidate; break; }
                    }
                }
                if ($existingLine) {
                    $db->table('network_map_lines')->where('id', (int) $existingLine['id'])->update($row);
                } else {
                    $row['created_by'] = (int) (session('admin.id') ?? 0) ?: null;
                    $row['created_at'] = date('Y-m-d H:i:s');
                    $db->table('network_map_lines')->insert($row);
                }
                $lineCount++;
            }

            $settings = is_array($d['settings'] ?? null) ? $d['settings'] : [];
            if ($settings) {
                $settingRow = [
                    'center_latitude' => (float) ($settings['center_latitude'] ?? $settings['centerLat'] ?? -7.4572112),
                    'center_longitude' => (float) ($settings['center_longitude'] ?? $settings['centerLng'] ?? 112.646278),
                    'max_zoom_in' => (int) ($settings['max_zoom_in'] ?? $settings['maxZoomIn'] ?? 22),
                    'max_zoom_out' => (int) ($settings['max_zoom_out'] ?? $settings['maxZoomOut'] ?? 15),
                    'default_zoom' => (int) ($settings['default_zoom'] ?? $settings['defaultZoom'] ?? 18),
                    'updated_by' => (int) (session('admin.id') ?? 0) ?: null,
                    'updated_at' => date('Y-m-d H:i:s'),
                ];
                $existingSettings = $db->table('network_map_settings')->orderBy('id', 'ASC')->get()->getRowArray();
                if ($existingSettings) $db->table('network_map_settings')->where('id', (int) $existingSettings['id'])->update($settingRow);
                else $db->table('network_map_settings')->insert($settingRow);
            }

            $db->transCommit();
            $this->audit('network_map.imported', session('admin.username'), ['nodes' => $nodeCount, 'lines' => $lineCount]);
            return $this->json(['success' => true, 'message' => 'Impor selesai. ' . $nodeCount . ' lokasi dan ' . $lineCount . ' jalur diproses; data yang memiliki ID sama diperbarui, bukan digandakan.', 'nodes' => $nodeCount, 'lines' => $lineCount]);
        } catch (\Throwable $e) {
            $db->transRollback();
            log_message('error', 'Network map import failed: {error}', ['error' => $e->getMessage()]);
            return $this->json(['success' => false, 'message' => $e->getMessage()], 422);
        }
    }

}
