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


    /**
     * Menampilkan detail ONT berdasarkan serial number dan PPPoE.
     * Slug dibuat dari serial-number + "-" + username-pppoe.
     */
    /**
     * Menampilkan detail ONT berdasarkan serial-number + nomor-WhatsApp + product-class.
     * Semua nilai GenieACS dinormalisasi agar struktur object/array tidak dikonversi
     * langsung menjadi string.
     */
    public function deviceDetail(string $slug = '')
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

        try {
            $client = new \\App\\Libraries\\GenieAcsClient();
            $projection = '_id,_deviceId,_tags,_lastInform,InternetGatewayDevice.DeviceInfo.SerialNumber,InternetGatewayDevice.DeviceInfo.ModelName,InternetGatewayDevice.DeviceInfo.ProductClass,InternetGatewayDevice.DeviceInfo.TemperatureStatus,VirtualParameters.RXPower,VirtualParameters.pppoeUsername2,VirtualParameters.activedevices';
            $devices = $client->request('GET', 'devices/?projection=' . $projection);

            $normalize = static function ($value) use (&$normalize) {
                if (is_array($value)) {
                    if (array_key_exists('_value', $value)) {
                        return $normalize($value['_value']);
                    }
                    return null;
                }

                return is_scalar($value) ? $value : null;
            };

            $read = static function ($source, string $key, $fallback = null) use ($normalize) {
                $value = is_array($source) && array_key_exists($key, $source)
                    ? $source[$key]
                    : $fallback;
                $value = $normalize($value);

                return $value !== null ? $value : $normalize($fallback);
            };

            // Format slug: SERIAL-NOMOR_WHATSAPP-PRODUCTCLASS.
            $parts = explode('-', $slug, 2);
            $requestedSerial = trim((string) ($parts[0] ?? ''));
            $requestedSuffix = trim((string) ($parts[1] ?? ''));

            if ($requestedSerial === '' || $requestedSuffix === '') {
                return $this->response->setStatusCode(404)->setBody('Perangkat ONT tidak ditemukan.');
            }

            $slugify = static function ($value): string {
                $value = preg_replace('/[^a-zA-Z0-9-]+/', '-', trim((string) $value));
                return trim((string) preg_replace('/-+/', '-', $value), '-');
            };

            $matched = null;
            foreach ($devices as $candidate) {
                if (!is_array($candidate)) {
                    continue;
                }

                $info = $candidate['InternetGatewayDevice']['DeviceInfo'] ?? [];
                $deviceIdInfo = $candidate['_deviceId'] ?? [];

                $serial = (string) $read(
                    $info,
                    'SerialNumber',
                    is_array($deviceIdInfo) ? ($deviceIdInfo['_SerialNumber'] ?? '') : ''
                );
                $productClass = (string) $read(
                    $info,
                    'ProductClass',
                    is_array($deviceIdInfo)
                        ? ($deviceIdInfo['_ProductClass'] ?? $read($info, 'ModelName', ''))
                        : $read($info, 'ModelName', '')
                );

                $phone = '';
                $tags = is_array($candidate['_tags'] ?? null) ? $candidate['_tags'] : [];
                foreach ($tags as $tag) {
                    if (is_string($tag) && preg_match('/^customer:(.+)$/', $tag, $matches)) {
                        $phone = preg_replace('/\\D/', '', $matches[1]);
                        break;
                    }
                }

                $expectedSuffix = $phone . '-' . $slugify($productClass);
                if (
                    $serial !== ''
                    && $phone !== ''
                    && $productClass !== ''
                    && hash_equals($requestedSerial, $serial)
                    && hash_equals($requestedSuffix, $expectedSuffix)
                ) {
                    $matched = $candidate;
                    break;
                }
            }

            if (!$matched) {
                return $this->response->setStatusCode(404)->setBody('Perangkat ONT tidak ditemukan.');
            }

            $info = $matched['InternetGatewayDevice']['DeviceInfo'] ?? [];
            $deviceIdInfo = $matched['_deviceId'] ?? [];
            $virtual = $matched['VirtualParameters'] ?? [];
            $rx = $read($virtual, 'RXPower');
            $activeCount = $read($virtual, 'activedevices', 0);

            $tags = [];
            foreach (($matched['_tags'] ?? []) as $tag) {
                if (is_scalar($tag)) {
                    $tags[] = ['name' => 'Tag', 'value' => (string) $tag];
                }
            }

            $lastInform = $normalize($matched['_lastInform'] ?? null);

            return view('devices/detail', [
                'device' => [
                    'serial_number' => $read(
                        $info,
                        'SerialNumber',
                        is_array($deviceIdInfo) ? ($deviceIdInfo['_SerialNumber'] ?? '') : ''
                    ),
                    'product_class' => $read(
                        $info,
                        'ProductClass',
                        is_array($deviceIdInfo)
                            ? ($deviceIdInfo['_ProductClass'] ?? $read($info, 'ModelName'))
                            : $read($info, 'ModelName')
                    ),
                    'parameter_prefix' => 'InternetGatewayDevice',
                    'tags' => $tags,
                    'active_devices' => [],
                    'active_device_count' => is_numeric($activeCount) ? (int) $activeCount : 0,
                    'temperature' => $read($info, 'TemperatureStatus'),
                    'rx_power' => is_numeric($rx) ? (float) $rx : null,
                    'last_inform' => $lastInform ?? '',
                    'wan' => [],
                    'ssid' => [],
                    'system' => [],
                ],
            ]);
        } catch (\\Throwable $e) {
            log_message('error', 'ONT detail failed: {error}', ['error' => $e->getMessage()]);
            return $this->response->setStatusCode(502)->setBody(
                '<h1>Data GenieACS tidak dapat dimuat</h1><p>Periksa koneksi GenieACS lalu coba kembali.</p>'
            );
        }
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
