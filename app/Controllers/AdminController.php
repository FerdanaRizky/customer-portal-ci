<?php

namespace App\Controllers;

class AdminController extends BaseController
{
    public function index()
    {
        return redirect()->to(site_url(
            $this->requireAdmin() ? 'admin/dashboard' : 'admin/login'
        ));
    }

    public function login()
    {
        // Admin yang sudah login tidak perlu melihat halaman login.
        if ($this->requireAdmin()) {
            return redirect()->to(site_url('admin/dashboard'));
        }

        $model = new \App\Models\PortalModel();

        return view('auth/admin_login', [
            'logoUrl' => $model->setting('logo_url', ''),
        ]);
    }

    public function dashboard()
    {
        return $this->adminPage(
            'admin/dashboard',
            'dashboard',
            'dashboard',
            'Dashboard'
        );
    }

    public function dataPelanggan()
    {
        return $this->adminPage(
            'admin/data_pelanggan',
            'customers',
            'customers',
            'Data Pelanggan'
        );
    }

    public function logOtpWa()
    {
        return $this->adminPage(
            'admin/log_otp_wa',
            'otp-logs',
            'logs',
            'Log OTP WhatsApp'
        );
    }

    public function logAplikasi()
    {
        return $this->adminPage(
            'admin/log_aplikasi',
            'app-logs',
            'logs',
            'Log Aplikasi'
        );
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

    try {
        $model = new PortalModel();

        // Jangan menghapus device yang sedang dipakai Portal.
        $selected = (string) $model->setting('gowa_device_id', 'billing');

        if (hash_equals($selected, $deviceId)) {
            return $this->json([
                'success' => false,
                'message' => 'Device sedang dipilih sebagai pengirim Portal dan tidak dapat dibatalkan.',
            ], 409);
        }

        $gateway = new WhatsappGateway();
        $exists = false;

        foreach ($gateway->listDevices() as $device) {
            if (hash_equals($device['id'], $deviceId)) {
                $exists = true;

                if (strtolower($device['state']) === 'logged_in') {
                    return $this->json([
                        'success' => false,
                        'message' => 'Device sudah berhasil terhubung. Sesi dipertahankan.',
                        'loggedIn' => true,
                    ], 409);
                }

                break;
            }
        }

        if (!$exists) {
            return $this->json([
                'success' => true,
                'message' => 'Sesi pairing sudah tidak ditemukan.',
            ]);
        }

        $gateway->deletePortalDevice($deviceId);

        $model->log(
            'whatsapp.pairing_cancelled',
            session('admin.username'),
            ['deviceId' => $deviceId]
        );

        return $this->json([
            'success' => true,
            'message' => 'Pairing dibatalkan dan sesi sementara dihapus dari GOWA.',
        ]);
    } catch (\Throwable $e) {
        return $this->json([
            'success' => false,
            'message' => 'Gagal membatalkan pairing: ' . $e->getMessage(),
        ], 422);
    }
}

    public function whatsapp()
    {
        return $this->adminPage(
            'admin/whatsapp',
            'whatsapp',
            'whatsapp',
            'WhatsApp'
        );
    }

    public function monitoringOlt()
    {
        return $this->adminPage(
            'admin/monitoring_olt',
            'monitoring-olt',
            'monitoring-olt',
            'Monitoring OLT'
        );
    }

    public function statusSistem()
    {
        return $this->adminPage(
            'admin/status_sistem',
            'health',
            'health',
            'Status Sistem'
        );
    }

    public function pengaturan()
    {
        return $this->adminPage(
            'admin/pengaturan',
            'settings',
            'settings',
            'Pengaturan'
        );
    }

    public function akun()
    {
        return $this->adminPage(
            'admin/akun',
            'account',
            'account',
            'Akun'
        );
    }

    public function manajemenAdmin()
    {
        $sessionAdmin = $this->requireAdmin();

        if (!$sessionAdmin || empty($sessionAdmin['id'])) {
            return redirect()->to(site_url('admin/login'));
        }

        $admin = db_connect()->table('admins')
            ->where('id', (int) $sessionAdmin['id'])
            ->get()
            ->getRowArray();

        if (!$admin || !(int) $admin['is_active']) {
            session()->remove('admin');
            return redirect()->to(site_url('admin/login'));
        }

        if (($admin['role'] ?? '') !== 'superadmin') {
            return redirect()->to(site_url('admin/dashboard'));
        }

        return $this->adminPage(
            'admin/manajemen_admin',
            'admin-management',
            'admin-management',
            'Manajemen Admin'
        );
    }

    /**
     * Pemeriksaan autentikasi untuk seluruh halaman admin.
     */
    private function adminPage(
    string $view,
    string $pageKey,
    string $activeMenu,
    string $title
    ) {
    $sessionAdmin = $this->requireAdmin();

    if (!$sessionAdmin || empty($sessionAdmin['id'])) {
        return redirect()->to(site_url('admin/login'));
    }

    $admin = db_connect()->table('admins')
        ->where('id', (int) $sessionAdmin['id'])
        ->get()
        ->getRowArray();

    if (!$admin || !(int) $admin['is_active']) {
        session()->remove('admin');
        return redirect()->to(site_url('admin/login'));
    }

    // Sinkronkan informasi akun terbaru ke session.
    $sessionAdmin['username'] = $admin['username'];
    $sessionAdmin['role'] = $admin['role'];
    session()->set('admin', $sessionAdmin);

    $model = new \App\Models\PortalModel();

    return view($view, [
        'pageKey' => $pageKey,
        'activeMenu' => $activeMenu,
        'pageTitle' => $title . ' - Admin Customer Portal',
        'appName' => $model->setting('app_name', 'Pesona Wifi'),
        'logoUrl' => $model->setting('logo_url', ''),
        'adminUsername' => (string) ($admin['username'] ?? 'Administrator'),
        'adminRole' => (string) ($admin['role'] ?? 'admin'),
    ]);
    }
}
