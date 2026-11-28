<?php

namespace App\Controllers\Api;

use App\Controllers\BaseController;
use App\Libraries\GenieAcsClient;
use App\Libraries\WhatsappGateway;

class AuthController extends BaseController
{
    private function normalizePhone(array $data): string
    {
        $phone = preg_replace('/[^0-9]/', '', (string) ($data['phone'] ?? ''));

        // Terima format lokal 08xxxxxxxxxx dan simpan/cari dengan format internasional 628xxxxxxxxxx.
        if (str_starts_with($phone, '0')) {
            $phone = '62' . substr($phone, 1);
        }

        return $phone;
    }

    private function auditAuth(string $event, string $phone): void
    {
        try {
            (new \App\Models\PortalModel())->log($event, $phone);
        } catch (\Throwable $e) {
            log_message('error', 'Customer auth audit write failed: {error}', [
                'error' => $e->getMessage(),
            ]);
        }
    }

    private function findCustomerDevice(string $phone): ?array
    {
        return (new GenieAcsClient())->findDeviceByPhone($phone);
    }

    private function logOtpDelivery(string $phone, string $status, ?string $message = null): void
    {
        try {
            $deviceId = (new \App\Libraries\ConfigStore())->get('gowa_device_id', 'billing');

            db_connect()->table('otp_delivery_logs')->insert([
                'phone' => $phone,
                'device_id' => $deviceId,
                'status' => $status,
                'message' => $message,
                'ip_address' => $this->request->getIPAddress(),
                'created_at' => date('Y-m-d H:i:s'),
            ]);
        } catch (\Throwable $e) {
            log_message('error', 'OTP delivery history write failed: {error}', [
                'error' => $e->getMessage(),
            ]);
        }
    }

    private function deviceName(array $device, string $phone): string
    {
        $info = $device['InternetGatewayDevice']['DeviceInfo'] ?? [];

        $manufacturer = $info['Manufacturer']['_value'] ?? '';
        $model = $info['ModelName']['_value'] ?? '';

        $name = trim($manufacturer . ' ' . $model);

        return $name !== '' ? $name : $phone;
    }

    public function requestOtp()
    {
        $data = $this->request->getJSON(true) ?: $this->request->getPost();
        $phone = $this->normalizePhone($data);

        if (strlen($phone) < 9 || strlen($phone) > 15) {
            return $this->json([
                'success' => false,
                'message' => 'Nomor WhatsApp tidak valid.',
            ], 422);
        }

        // Pastikan nomor memiliki tag customer:<nomor> di GenieACS.
        try {
            $device = $this->findCustomerDevice($phone);
        } catch (\Throwable $e) {
            log_message('error', 'GenieACS request OTP error: {error}', [
                'error' => $e->getMessage(),
            ]);

            if (str_contains($e->getMessage(), 'lebih dari satu pemetaan perangkat')) {
                $this->logOtpDelivery($phone, 'mapping_conflict', 'Nomor memiliki lebih dari satu pemetaan perangkat.');
                return $this->json([
                    'success' => false,
                    'code' => 'CUSTOMER_MAPPING_CONFLICT',
                    'message' => 'Nomor WhatsApp terhubung ke lebih dari satu perangkat. Silakan hubungi administrator untuk memperbaiki pemetaan.',
                ], 409);
            }

            $this->logOtpDelivery($phone, 'system_error', 'GenieACS tidak dapat dihubungi.');
            return $this->json([
                'success' => false,
                'message' => 'Layanan GenieACS sedang tidak dapat dihubungi. Silakan coba lagi.',
            ], 503);
        }

        if (!$device || empty($device['_id'])) {
            $this->logOtpDelivery($phone, 'customer_not_found', 'Nomor tidak ditemukan di GenieACS.');
            return $this->json([
                'success' => false,
                'code' => 'CUSTOMER_NOT_FOUND',
                'message' => 'Nomor WhatsApp atau data yang Anda masukkan tidak ditemukan. Harap periksa kembali nomor WhatsApp yang terdaftar.',
            ], 422);
        }

        $db = db_connect();
        $now = date('Y-m-d H:i:s');

        // Cooldown dihitung dari upaya pengiriman nyata, bukan log penolakan
        // agar klik berulang saat cooldown tidak memperpanjang waktu tunggu.
        $recentPhoneRequest = $db->table('otp_delivery_logs')
            ->where('phone', $phone)
            ->whereIn('status', ['sent', 'failed'])
            ->where('created_at >', date('Y-m-d H:i:s', time() - 60))
            ->countAllResults();

        if ($recentPhoneRequest > 0) {
            $this->logOtpDelivery($phone, 'rate_limited', 'Permintaan OTP untuk nomor ini terlalu sering.');
            return $this->json([
                'success' => false,
                'message' => 'Tunggu 60 detik sebelum meminta OTP lagi.',
            ], 429);
        }

        $otp = (string) random_int(100000, 999999);
        $loginToken = bin2hex(random_bytes(32));
        $expiresAt = date('Y-m-d H:i:s', time() + 300);

        // Hanya satu OTP dan satu tautan aktif per nomor.
        $db->table('otp_codes')->where('phone', $phone)->delete();
        $db->table('login_link_tokens')->where('phone', $phone)->delete();

        $db->table('otp_codes')->insert([
            'phone' => $phone,
            'otp_hash' => password_hash($otp, PASSWORD_DEFAULT),
            'expires_at' => $expiresAt,
            'attempts' => 0,
            'created_at' => $now,
        ]);

        $otpId = $db->insertID();

        $db->table('login_link_tokens')->insert([
            'phone' => $phone,
            'token_hash' => hash('sha256', $loginToken),
            'expires_at' => $expiresAt,
            'used_at' => null,
            'created_at' => $now,
        ]);

        $loginTokenId = $db->insertID();
        $loginUrl = rtrim((string) config('App')->baseURL, '/')
            . '/auth?token=' . rawurlencode($loginToken);

        try {
            (new WhatsappGateway())->sendText(
                $phone,
                'Pesona Wifi — Portal Pelanggan' . "\n\n" .
                'Kode OTP Customer Portal Anda: ' . $otp . '.' . "\n" .
                'Berlaku 5 menit. Jangan bagikan kode ini kepada siapa pun.' . "\n\n" .
                'Atau login langsung via tautan:' . "\n" .
                $loginUrl . "\n\n" .
                'Jangan bagikan kode atau tautan ini kepada siapa pun.'
            );
        } catch (\Throwable $e) {
            // OTP yang gagal dikirim tidak boleh tetap bisa digunakan.
            if ($otpId) {
                $db->table('otp_codes')->where('id', $otpId)->delete();
            }
            if ($loginTokenId) {
                $db->table('login_link_tokens')->where('id', $loginTokenId)->delete();
            }

            $this->logOtpDelivery($phone, 'failed', 'Pengiriman WhatsApp gagal: ' . substr($e->getMessage(), 0, 170));
            log_message('error', 'GOWA OTP delivery error: {error}', [
                'error' => $e->getMessage(),
            ]);

            return $this->json([
                'success' => false,
                'message' => 'Gagal mengirim OTP melalui WhatsApp. Silakan coba lagi.',
            ], 503);
        }

        $this->logOtpDelivery($phone, 'sent', 'OTP berhasil dikirim melalui WhatsApp.');

        return $this->json([
            'success' => true,
            'message' => 'OTP dikirim ke WhatsApp.',
            'expiresIn' => 300,
        ]);
    }

    public function verifyOtp()
    {
        $data = $this->request->getJSON(true) ?: $this->request->getPost();

        $phone = $this->normalizePhone($data);
        $otp = preg_replace('/[^0-9]/', '', (string) ($data['otp'] ?? ''));

        if (strlen($phone) < 9 || strlen($phone) > 15 || !preg_match('/^\d{6}$/', $otp)) {
            return $this->json([
                'success' => false,
                'message' => 'Nomor WhatsApp atau kode OTP tidak valid.',
            ], 422);
        }

        $db = db_connect();

        // Lock the newest OTP row so simultaneous verification requests cannot reuse it.
        $db->transBegin();
        try {
            $record = $db->query(
                'SELECT * FROM otp_codes WHERE phone = ? ORDER BY id DESC LIMIT 1 FOR UPDATE',
                [$phone]
            )->getRowArray();

            if (!$record) {
                $db->transRollback();
                return $this->json([
                    'success' => false,
                    'message' => 'OTP tidak ditemukan. Silakan minta kode baru.',
                ], 422);
            }

            $attempts = (int) $record['attempts'];

            if ($attempts >= 3) {
                $db->transCommit();
                return $this->json([
                    'success' => false,
                    'code' => 'OTP_ATTEMPTS_EXCEEDED',
                    'remainingAttempts' => 0,
                    'message' => 'Batas percobaan OTP habis. Silakan minta OTP baru.',
                ], 422);
            }

            $isExpired = strtotime($record['expires_at']) <= time();

            if ($isExpired) {
                $db->transCommit();
                return $this->json([
                    'success' => false,
                    'code' => 'OTP_EXPIRED',
                    'remainingAttempts' => max(0, 3 - $attempts),
                    'message' => 'Kode OTP sudah kedaluwarsa. Silakan kirim ulang kode OTP.',
                ], 422);
            }

            $isCorrect = password_verify($otp, $record['otp_hash']);

            if (!$isCorrect) {
                $newAttempts = $attempts + 1;
                $remainingAttempts = max(0, 3 - $newAttempts);

                $db->table('otp_codes')
                    ->where('id', $record['id'])
                    ->update(['attempts' => $newAttempts]);

                $db->transCommit();

                return $this->json([
                    'success' => false,
                    'code' => $remainingAttempts === 0
                        ? 'OTP_ATTEMPTS_EXCEEDED'
                        : 'OTP_INVALID',
                    'remainingAttempts' => $remainingAttempts,
                    'message' => $remainingAttempts === 0
                        ? 'Batas percobaan OTP habis. Silakan minta OTP baru.'
                        : 'Kode OTP salah. Sisa percobaan: ' . $remainingAttempts . ' kali.',
                ], 422);
            }

            // Consume OTP atomically before proceeding; a second request cannot reuse it.
            $db->table('otp_codes')->where('id', $record['id'])->delete();
            $db->transCommit();
        } catch (\Throwable $e) {
            $db->transRollback();
            log_message('error', 'OTP verification transaction failed: {error}', [
                'error' => $e->getMessage(),
            ]);
            return $this->json([
                'success' => false,
                'message' => 'Terjadi gangguan saat memverifikasi OTP. Silakan coba kembali.',
            ], 503);
        }

        // Re-check the GenieACS customer mapping after the OTP has been consumed.
        try {
            $device = $this->findCustomerDevice($phone);
        } catch (\Throwable $e) {
            log_message('error', 'GenieACS OTP verification error: {error}', [
                'error' => $e->getMessage(),
            ]);

            if (str_contains($e->getMessage(), 'lebih dari satu pemetaan perangkat')) {
                return $this->json([
                    'success' => false,
                    'code' => 'CUSTOMER_MAPPING_CONFLICT',
                    'message' => 'Nomor WhatsApp terhubung ke lebih dari satu perangkat. Silakan hubungi administrator.',
                ], 409);
            }

            return $this->json([
                'success' => false,
                'message' => 'Tidak dapat memverifikasi perangkat di GenieACS. Silakan coba lagi.',
            ], 503);
        }

        if (!$device || empty($device['_id'])) {
            return $this->json([
                'success' => false,
                'message' => 'Nomor tidak lagi terdaftar di GenieACS.',
            ], 403);
        }

        $deviceId = (string) $device['_id'];
        $name = $this->deviceName($device, $phone);

        session()->regenerate(true);
        session()->set('customer', [
            'id' => $deviceId,
            'phone' => $phone,
            'name' => $name,
            'deviceId' => $deviceId,
        ]);

        $this->auditAuth('customer.login_success', $phone);

        return $this->json([
            'success' => true,
            'message' => 'Login berhasil.',
            'redirect' => '/dashboard',
        ]);
    }

    public function showLoginWithToken()
    {
        $this->response
            ->setHeader('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0')
            ->setHeader('Pragma', 'no-cache')
            ->setHeader('Referrer-Policy', 'no-referrer');

        $token = trim((string) $this->request->getGet('token'));

        if (!preg_match('/^[a-f0-9]{64}$/i', $token)) {
            return view('portal/login_link_status', ['status' => 'invalid']);
        }

        $record = db_connect()->table('login_link_tokens')
            ->where('token_hash', hash('sha256', $token))
            ->get()
            ->getRowArray();

        if (!$record) {
            return view('portal/login_link_status', ['status' => 'invalid']);
        }

        if (!empty($record['used_at'])) {
            return view('portal/login_link_status', ['status' => 'used']);
        }

        if (strtotime($record['expires_at']) <= time()) {
            return view('portal/login_link_status', ['status' => 'expired']);
        }

        return view('portal/login_link_confirm', ['token' => $token]);
    }

    public function loginWithToken()
    {
        $token = trim((string) $this->request->getPost('token'));

        if (!preg_match('/^[a-f0-9]{64}$/i', $token)) {
            return view('portal/login_link_status', ['status' => 'invalid']);
        }

        $db = db_connect();
        $db->transBegin();

        try {
            // Lock token agar dua permintaan bersamaan tidak dapat memakainya dua kali.
            $record = $db->query(
                'SELECT * FROM login_link_tokens WHERE token_hash = ? LIMIT 1 FOR UPDATE',
                [hash('sha256', $token)]
            )->getRowArray();

            if (!$record) {
                $db->transRollback();
                return view('portal/login_link_status', ['status' => 'invalid']);
            }

            if (!empty($record['used_at'])) {
                $db->transRollback();
                return view('portal/login_link_status', ['status' => 'used']);
            }

            if (strtotime($record['expires_at']) <= time()) {
                $db->transRollback();
                return view('portal/login_link_status', ['status' => 'expired']);
            }

            $phone = (string) $record['phone'];

            // Periksa kembali pemetaan pelanggan ke perangkat GenieACS.
            $device = $this->findCustomerDevice($phone);

            if (!$device || empty($device['_id'])) {
                $db->transRollback();
                return redirect()->to('/login');
            }

            $db->table('login_link_tokens')
                ->where('id', $record['id'])
                ->update(['used_at' => date('Y-m-d H:i:s')]);

            if ($db->transStatus() === false) {
                $db->transRollback();
                return redirect()->to('/login');
            }

            $db->transCommit();

            $deviceId = (string) $device['_id'];
            $name = $this->deviceName($device, $phone);

            session()->regenerate(true);
            session()->set('customer', [
                'id' => $deviceId,
                'phone' => $phone,
                'name' => $name,
                'deviceId' => $deviceId,
            ]);

            $this->auditAuth('customer.login_link_success', $phone);

            return redirect()->to('/dashboard');
        } catch (\Throwable $e) {
            $db->transRollback();

            log_message('error', 'Customer login link error: {error}', [
                'error' => $e->getMessage(),
            ]);

            return view('portal/login_link_status', ['status' => 'error']);
        }
    }

    public function logout()
    {
        $customer = session('customer');
        if (is_array($customer) && !empty($customer['phone'])) {
            $this->auditAuth('customer.logout', (string) $customer['phone']);
        }

        session()->remove('customer');
        session()->regenerate(true);

        return $this->json([
            'success' => true,
            'redirect' => '/',
        ]);
    }
}
