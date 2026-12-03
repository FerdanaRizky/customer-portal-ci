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
            ->get()->getRowArray();
        if (!$admin || !(int) $admin['is_active']) {
            session()->remove('admin');
            return redirect()->to(site_url('admin/login'));
        }

        try {
            $client = new \App\Libraries\GenieAcsClient();
            $projection = '_id,_deviceId,_tags,_lastInform,InternetGatewayDevice,VirtualParameters';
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
                    ? $source[$key] : $fallback;
                $value = $normalize($value);
                return $value !== null ? $value : $normalize($fallback);
            };
            $slugify = static function ($value): string {
                $value = preg_replace('/[^a-zA-Z0-9-]+/', '-', trim((string) $value));
                return trim((string) preg_replace('/-+/', '-', $value), '-');
            };
            $flatten = static function ($node, string $prefix = '') use (&$flatten, $normalize): array {
                $result = [];
                if (is_array($node)) {
                    if (array_key_exists('_value', $node)) {
                        $value = $normalize($node);
                        if ($prefix !== '' && $value !== null) $result[$prefix] = $value;
                        return $result;
                    }
                    foreach ($node as $key => $value) {
                        if (is_string($key) && str_starts_with($key, '_')) continue;
                        $path = $prefix === '' ? (string) $key : $prefix . '.' . $key;
                        $result += $flatten($value, $path);
                    }
                } elseif ($prefix !== '' && is_scalar($node)) {
                    $result[$prefix] = $node;
                }
                return $result;
            };

            $requestedSlug = strtolower(trim($slug));
            if ($requestedSlug === '') {
                return $this->response->setStatusCode(404)->setBody('Perangkat ONT tidak ditemukan.');
            }

            $matched = null;
            foreach ($devices as $candidate) {
                if (!is_array($candidate)) continue;
                $tree = $candidate['InternetGatewayDevice'] ?? [];
                $info = is_array($tree['DeviceInfo'] ?? null) ? $tree['DeviceInfo'] : [];
                $idInfo = is_array($candidate['_deviceId'] ?? null) ? $candidate['_deviceId'] : [];
                $serial = (string) $read($info, 'SerialNumber', $idInfo['_SerialNumber'] ?? '');
                $productClass = (string) $read(
                    $info, 'ProductClass',
                    $idInfo['_ProductClass'] ?? $read($info, 'ModelName', '')
                );
                $phone = '';
                foreach (($candidate['_tags'] ?? []) as $tag) {
                    if (is_string($tag) && preg_match('/^customer:(.+)$/', $tag, $tagMatch)) {
                        $phone = preg_replace('/\D/', '', $tagMatch[1]);
                        break;
                    }
                }
                $candidateSlug = strtolower(
                    $slugify($serial) . '-' . $phone . '-' . $slugify($productClass)
                );
                if ($serial !== '' && $phone !== '' && $productClass !== ''
                    && hash_equals($candidateSlug, $requestedSlug)) {
                    $matched = $candidate;
                    break;
                }
            }

            if (!$matched) {
                return $this->response->setStatusCode(404)->setBody('Perangkat ONT tidak ditemukan.');
            }

            $tree = is_array($matched['InternetGatewayDevice'] ?? null)
                ? $matched['InternetGatewayDevice'] : [];
            $info = is_array($tree['DeviceInfo'] ?? null) ? $tree['DeviceInfo'] : [];
            $idInfo = is_array($matched['_deviceId'] ?? null) ? $matched['_deviceId'] : [];
            $virtual = is_array($matched['VirtualParameters'] ?? null)
                ? $matched['VirtualParameters'] : [];
            $flat = $flatten($tree);
            $virtualFlat = $flatten($virtual);
            $flat += array_map(
                static fn($value) => $value,
                array_combine(
                    array_map(static fn($key) => 'VirtualParameters.' . $key, array_keys($virtualFlat)),
                    array_values($virtualFlat)
                ) ?: []
            );

            $tags = [];
            foreach (($matched['_tags'] ?? []) as $tag) {
                if (is_scalar($tag)) {
                    $tag = (string) $tag;
                    $parts = explode(':', $tag, 2);
                    $tags[] = ['name' => count($parts) === 2 ? $parts[0] : 'Tag',
                        'value' => count($parts) === 2 ? $parts[1] : $tag];
                }
            }

            // Kumpulkan daftar host LAN dari parameter GenieACS yang tersedia.
            $hostMap = [];
            foreach ($flat as $path => $value) {
                if (preg_match('/(?:^|\.)Hosts\.Host\.(\d+)\.(HostName|IPAddress|MACAddress|Active)$/i', $path, $m)) {
                    $hostMap[$m[1]][$m[2]] = $value;
                }
            }
            $activeDevices = [];
            foreach ($hostMap as $host) {
                $active = strtolower((string) ($host['Active'] ?? 'true'));
                if (!in_array($active, ['false', '0', 'no'], true)) {
                    $activeDevices[] = [
                        'name' => $host['HostName'] ?? 'Unknown',
                        'ip' => $host['IPAddress'] ?? '',
                        'mac' => $host['MACAddress'] ?? '',
                        'status' => 'Active',
                    ];
                }
            }

            // Kelompok SSID dari WLANConfiguration.<index> jika tersedia.
            $ssidMap = [];
            foreach ($flat as $path => $value) {
                if (preg_match('/(?:^|\.)WLANConfiguration\.(\d+)\.(.+)$/i', $path, $m)) {
                    $ssidMap[$m[1]][$m[2]] = $value;
                }
            }
            $ssidItems = [];
            foreach ($ssidMap as $index => $params) {
                $ssidItems[] = [
                    'name' => 'SSID ' . $index,
                    'network_name' => $params['SSID'] ?? $params['X_CT-COM_SSID'] ?? '',
                    'security' => $params['BeaconType'] ?? $params['WPAAuthenticationMode'] ?? '',
                    'connected_devices' => $params['AssociatedDeviceNumberOfEntries'] ?? '0',
                    'active' => strtolower((string) ($params['Enable'] ?? $params['Status'] ?? 'true')) !== 'false',
                ];
            }

            // WAN diringkas menjadi kartu koneksi, bukan daftar semua parameter TR-069.
            // Hanya field ringkasan yang ditampilkan; parameter lain tetap ada di GenieACS.
            $wanItems = [];
            $wanConnectionGroups = [];
            foreach ($flat as $path => $value) {
                if (!preg_match(
                    '/(?:^|\\.)WANConnectionDevice\\.(\\d+)\\.(WAN(?:IP|PPP)Connection)\\.(\\d+)\\.(.+)$/i',
                    $path,
                    $match
                )) {
                    continue;
                }

                $connectionType = strtoupper($match[2]) === 'WANPPPCONNECTION' ? 'PPP' : 'IP';
                $instanceKey = $connectionType . ':' . $match[1] . ':' . $match[3];
                $wanConnectionGroups[$instanceKey]['kind'] = $connectionType;
                $wanConnectionGroups[$instanceKey]['name'] = $match[1] . '_' . $match[2] . '_' . $match[3];
                $wanConnectionGroups[$instanceKey]['fields'][$match[4]] = $value;
            }

            $wanFieldAliases = [
                'VLANID' => 'VLAN',
                'VLANIdentifier' => 'VLAN',
                'ExternalIPAddress' => 'IP Address',
                'Username' => 'Username',
                'Name' => 'Name',
                'ConnectionType' => 'Type',
                'NATEnabled' => 'NAT',
                'X_CT-COM_ServiceList' => 'Service',
                'X_CT-COM_ServiceName' => 'Service',
                'X_CT-COM_VLANID' => 'VLAN',
                'X_CT-COM_IPMode' => 'IP Mode',
            ];
            foreach ($wanConnectionGroups as $group) {
                $source = $group['fields'] ?? [];
                $summary = [];
                foreach ($wanFieldAliases as $parameter => $label) {
                    if (array_key_exists($parameter, $source)
                        && $source[$parameter] !== null && $source[$parameter] !== '') {
                        $summary[$label] = $source[$parameter];
                    }
                }

                // Ambil VLAN jika vendor menaruhnya di bawah path VLANID yang lebih dalam.
                if (!isset($summary['VLAN'])) {
                    foreach ($source as $parameter => $parameterValue) {
                        if (preg_match('/(?:^|\\.)VLAN(?:ID|Identifier)$/i', (string) $parameter)
                            && $parameterValue !== '') {
                            $summary['VLAN'] = $parameterValue;
                            break;
                        }
                    }
                }

                // Resolve status and management role from available values only.
                $statusValue = $source['ConnectionStatus'] ?? $source['Status'] ?? null;
                $active = $statusValue === null
                    ? true
                    : in_array(strtolower((string) $statusValue), ['connected', 'up', 'enabled', 'true', '1'], true);

                $wanItems[] = [
                    'kind' => $group['kind'],
                    'name' => $group['name'],
                    'fields' => $summary,
                    'active' => $active,
                    'management' => $group['kind'] === 'IP' && (
                        stripos($group['name'], 'TR069') !== false
                        || stripos((string) ($summary['Service'] ?? ''), 'TR069') !== false
                    ),
                ];
            }

            // Informasi sistem berasal dari DeviceInfo dan ManagementServer.
            $systemItems = [];
            foreach ($flat as $path => $value) {
                if (preg_match('/(?:^|\.)(DeviceInfo|ManagementServer)\./', $path)) {
                    $parts = explode('.', $path);
                    $systemItems[] = [
                        'label' => implode(' · ', array_slice($parts, -2)),
                        'value' => (string) $value,
                    ];
                }
            }

            $configStore = new \App\Libraries\ConfigStore();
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
            $configuredVirtual = json_decode((string) $configStore->get('genieacs_virtual_parameters', ''), true);
            $configuredVirtual = is_array($configuredVirtual) ? array_merge($virtualDefaults, $configuredVirtual) : $virtualDefaults;
            $getConfiguredVirtual = static function (string $key) use ($flat, $configuredVirtual) {
                $path = $configuredVirtual[$key] ?? '';
                return is_string($path) ? ($flat[$path] ?? null) : null;
            };

            $rx = $getConfiguredVirtual('rxPower');
            $activeCount = $getConfiguredVirtual('activeDevices');
            $temperature = $getConfiguredVirtual('temperature');
            $wanBridge = $getConfiguredVirtual('wanBridge');
            if ($wanBridge !== null && $wanBridge !== '') {
                $wanItems[] = ['label' => 'WAN Bridge', 'value' => $wanBridge];
            }
            $rxRanges = json_decode((string) $configStore->get('ont_rx_power_ranges', ''), true);
            $rxRanges = is_array($rxRanges) ? array_merge(['excellent' => -25, 'fair' => -26], $rxRanges) : ['excellent' => -25, 'fair' => -26];
            $lastInform = $normalize($matched['_lastInform'] ?? null);

            return view('devices/detail', [
                'device' => [
                    'serial_number' => $read($info, 'SerialNumber', $idInfo['_SerialNumber'] ?? ''),
                    'product_class' => $read($info, 'ProductClass',
                        $idInfo['_ProductClass'] ?? $read($info, 'ModelName', '')),
                    'parameter_prefix' => 'InternetGatewayDevice',
                    'tags' => $tags,
                    'active_devices' => $activeDevices,
                    'active_device_count' => count($activeDevices) > 0
                        ? count($activeDevices)
                        : (is_numeric($activeCount) ? (int) $activeCount : 0),
                    'temperature' => $temperature ?? $read($info, 'TemperatureStatus'),
                    'rx_power' => is_numeric($rx) ? (float) $rx : null,
                    'rx_excellent' => (float) $rxRanges['excellent'],
                    'rx_fair' => (float) $rxRanges['fair'],
                    'wan_bridge' => $wanBridge,
                    'last_inform' => $lastInform ?? '',
                    'wan' => $wanItems,
                    'ssid' => $ssidItems,
                    'system' => $systemItems,
                ],
            ]);
        } catch (\Throwable $e) {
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
