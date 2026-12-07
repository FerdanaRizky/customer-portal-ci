<?php

namespace App\Controllers;

class AdminController extends BaseController
{
    private function adminLoginUrl(): string
    {
        $path = trim((string) env('admin.loginPath', 'admin/login'), '/');
        if (!preg_match('/^[A-Za-z0-9_-]{12,64}$/', $path)) {
            $path = 'admin/login';
        }

        return site_url($path);
    }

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
            return redirect()->to($this->adminLoginUrl());
        }

        $admin = db_connect()->table('admins')
            ->where('id', (int) $sessionAdmin['id'])
            ->get()->getRowArray();
        if (!$admin || !(int) $admin['is_active']) {
            session()->remove('admin');
            return redirect()->to($this->adminLoginUrl());
        }

        try {
            $client = new \App\Libraries\GenieAcsClient();
            $projection = '_id,_deviceId,_tags,_lastInform,InternetGatewayDevice,Device,VirtualParameters';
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

            $requestedSlug = trim($slug);
            if ($requestedSlug === '') {
                return $this->response->setStatusCode(404)->setBody('Perangkat ONT tidak ditemukan.');
            }

            // URL alternatif berbasis GenieACS _id agar detail tetap dapat dibuka
            // walaupun serial number, nomor WhatsApp, atau Product Class belum lengkap.
            $requestedDeviceId = null;
            if (str_starts_with($requestedSlug, 'device-')) {
                $encodedId = substr($requestedSlug, 7);
                $encodedId = strtr($encodedId, '-_', '+/');
                $encodedId .= str_repeat('=', (4 - strlen($encodedId) % 4) % 4);
                $decodedId = base64_decode($encodedId, true);
                if (is_string($decodedId) && $decodedId !== '' && mb_strlen($decodedId) <= 512) {
                    $requestedDeviceId = $decodedId;
                }
            }

            $matched = null;
            foreach ($devices as $candidate) {
                if (!is_array($candidate)) continue;
                if ($requestedDeviceId !== null
                    && hash_equals((string) ($candidate['_id'] ?? ''), $requestedDeviceId)) {
                    $matched = $candidate;
                    break;
                }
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
            $deviceTree = is_array($matched['Device'] ?? null) ? $matched['Device'] : [];
            $deviceFlat = $flatten($deviceTree, 'Device');
            // Satukan path TR-098 dan TR-181 agar konfigurasi Vendor Profile dapat memakai keduanya.
            $flat = array_replace($flat, $deviceFlat);

            // Resolusi profil vendor dan parameter dinamis untuk halaman detail ONT.
            $db = db_connect();
            $vendorProfiles = $db->table('acs_vendor_profiles')
                ->where('is_active', 1)
                ->orderBy('match_priority', 'DESC')
                ->orderBy('id', 'ASC')
                ->get()->getResultArray();
            // Ambil identitas dari tree TR-098 atau fallback TR-181 / _deviceId.
            $deviceInfoForVendor = $info;
            if (!$deviceInfoForVendor && is_array($deviceTree['DeviceInfo'] ?? null)) {
                $deviceInfoForVendor = $deviceTree['DeviceInfo'];
            }
            $deviceProductClass = (string) $read(
                $deviceInfoForVendor,
                'ProductClass',
                $idInfo['_ProductClass'] ?? ''
            );
            $manufacturer = (string) $read(
                $deviceInfoForVendor,
                'Manufacturer',
                $idInfo['_Manufacturer'] ?? ''
            );
            $deviceModel = (string) $read(
                $deviceInfoForVendor,
                'ModelName',
                $idInfo['_ModelName'] ?? ''
            );
            $deviceOui = strtoupper(preg_replace(
                '/[^A-Fa-f0-9]/',
                '',
                (string) ($idInfo['_OUI'] ?? '')
            ));
            $vendorProfile = \App\Libraries\AcsVendorProfileResolver::resolve(
                $vendorProfiles,
                $manufacturer,
                $deviceProductClass,
                $deviceModel,
                $deviceOui
            );

            // Parameter display dibaca dari JSON Vendor Profile. Metadata label/grup
            // tetap berasal dari acs_parameter_definitions; tabel mapping lama tidak
            // lagi menjadi sumber konfigurasi runtime.
            $mappedParameters = [];
            $mappingRows = [];
            $genericProfile = $db->table('acs_vendor_profiles')
                ->where('vendor_name', 'Default / Generic')
                ->where('is_active', 1)->get()->getRowArray();
            $profilePaths = json_decode((string) ($vendorProfile['parameter_paths'] ?? ''), true);
            $genericPaths = is_array($genericProfile)
                ? json_decode((string) ($genericProfile['parameter_paths'] ?? ''), true)
                : [];
            $profilePaths = is_array($profilePaths) ? $profilePaths : [];
            $genericPaths = is_array($genericPaths) ? $genericPaths : [];

            $definitions = $db->table('acs_parameter_definitions')
                ->where('is_active', 1)
                ->orderBy('sort_order', 'ASC')
                ->get()->getResultArray();
            foreach ($definitions as $definition) {
                $parameterKey = strtolower(trim((string) ($definition['parameter_key'] ?? '')));
                if ($parameterKey === '') continue;
                $parameterPath = trim((string) ($profilePaths[$parameterKey] ?? ''));
                if ($parameterPath === '') {
                    $parameterPath = trim((string) ($genericPaths[$parameterKey] ?? ''));
                }
                if ($parameterPath === '') continue;
                $mappingRows[] = [
                    'parameter_path' => $parameterPath,
                    'parameter_key' => $parameterKey,
                    'label' => (string) ($definition['label'] ?? $parameterKey),
                    'group_key' => (string) ($definition['group_key'] ?? ''),
                    'data_type' => (string) ($definition['data_type'] ?? 'string'),
                ];
            }

            foreach ($mappingRows as $mapping) {
                $resolved = null;
                foreach (array_filter(array_map('trim', explode(',', (string) $mapping['parameter_path']))) as $parameterPath) {
                    $candidates = [$parameterPath];
                    if (!str_starts_with($parameterPath, 'InternetGatewayDevice.')
                        && !str_starts_with($parameterPath, 'VirtualParameters.')
                        && !str_starts_with($parameterPath, 'Device.')) {
                        $candidates[] = 'InternetGatewayDevice.' . $parameterPath;
                    }
                    foreach ($candidates as $candidatePath) {
                        if (array_key_exists($candidatePath, $flat)) {
                            $resolved = $flat[$candidatePath];
                            break 2;
                        }
                        $virtualKey = str_starts_with($candidatePath, 'VirtualParameters.')
                            ? substr($candidatePath, strlen('VirtualParameters.'))
                            : $candidatePath;
                        if (array_key_exists($virtualKey, $virtualFlat)) {
                            $resolved = $virtualFlat[$virtualKey];
                            break 2;
                        }
                        if (str_contains($candidatePath, '*')) {
                            $pattern = '/^' . str_replace('\\*', '[^.]+', preg_quote($candidatePath, '/')) . '$/i';
                            foreach ($flat as $actualPath => $actualValue) {
                                if (preg_match($pattern, (string) $actualPath)) {
                                    $resolved = $actualValue;
                                    break 3;
                                }
                            }
                            foreach ($virtualFlat as $actualPath => $actualValue) {
                                if (preg_match($pattern, 'VirtualParameters.' . (string) $actualPath)
                                    || preg_match($pattern, (string) $actualPath)) {
                                    $resolved = $actualValue;
                                    break 3;
                                }
                            }
                        }
                    }
                }
                $mappedParameters[] = [
                    'key' => (string) $mapping['parameter_key'],
                    'label' => (string) $mapping['label'],
                    'group' => (string) $mapping['group_key'],
                    'type' => (string) $mapping['data_type'],
                    'value' => is_scalar($resolved) ? $resolved : null,
                ];
            }
            $mappedByKey = [];
            foreach ($mappedParameters as $parameter) {
                $mappedByKey[strtolower((string) ($parameter['key'] ?? ''))] = $parameter['value'] ?? null;
            }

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
                    $tags[] = [
                        'name' => count($parts) === 2 ? $parts[0] : 'Tag',
                        'value' => count($parts) === 2 ? $parts[1] : $tag,
                        'raw' => $tag,
                    ];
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

            // Temukan instance SSID dari seluruh tree TR-098/TR-181.
            // WLANConfiguration dapat berada di LANDevice.N (bukan hanya LANDevice.1).
            // Pada TR-181, sebagian vendor menyimpan parameter security di AccessPoint.N,
            // sehingga instance AccessPoint juga harus dapat memunculkan editor SSID.
            $ssidMap = [];
            foreach ($flat as $path => $value) {
                if (preg_match('/(?:^|\\.)WLANConfiguration\\.(\\d+)\\.(.+)$/i', (string) $path, $m)) {
                    $ssidMap['wlan:' . $m[1]][$m[2]] = $value;
                } elseif (preg_match('/(?:^|\\.)Device\\.WiFi\\.(?:SSID|AccessPoint)\\.(\\d+)\\.(.+)$/i', (string) $path, $m)) {
                    $ssidMap['wifi:' . $m[1]][$m[2]] = $value;
                }
            }
            $readMappedInstance = static function (array $keys, string $instancePattern, string $instanceIndex) use ($mappingRows, $flat, $virtualFlat, $profilePaths, $genericPaths) {
                // Baca langsung dari JSON Vendor Profile, bukan hanya dari
                // acs_parameter_definitions. Key SSID seperti ssid_channel
                // tetap harus berfungsi walau belum ada baris definisinya.
                $configuredPaths = [];
                foreach ($keys as $key) {
                    $configured = trim((string) ($profilePaths[$key] ?? ''));
                    if ($configured === '') {
                        $configured = trim((string) ($genericPaths[$key] ?? ''));
                    }
                    if ($configured !== '') {
                        $configuredPaths = array_merge($configuredPaths, array_filter(array_map('trim', explode(',', $configured))));
                    }
                }
                foreach ($mappingRows as $mapping) {
                    if (!in_array(strtolower((string) ($mapping['parameter_key'] ?? '')), $keys, true)) continue;
                    $configuredPaths = array_merge($configuredPaths, array_filter(array_map('trim', explode(',', (string) ($mapping['parameter_path'] ?? '')))));
                }
                foreach (array_values(array_unique($configuredPaths)) as $path) {
                        $path = preg_replace('/^(?:InternetGatewayDevice|Device)\\./i', '', $path);
                        $pattern = '/(?:^|.*\\.)' . str_replace('\\*', '([^.]+)', preg_quote($path, '/')) . '$/i';
                        foreach ($flat as $actualPath => $value) {
                            if (!preg_match($pattern, (string) $actualPath)) continue;
                            if (preg_match($instancePattern, (string) $actualPath, $instanceMatch)) {
                                // Pola WAN menangkap WANDevice index dan connection index.
                                // Bandingkan index terakhir agar mapping terikat ke koneksi yang benar.
                                $matchedIndexes = array_slice($instanceMatch, 1);
                                $matchedInstance = (string) end($matchedIndexes);
                                if ($matchedInstance === (string) $instanceIndex) {
                                    return $value;
                                }
                            }
                        }
                        foreach ($virtualFlat as $actualPath => $value) {
                            if (preg_match($pattern, 'VirtualParameters.' . (string) $actualPath)
                                && preg_match($instancePattern, 'VirtualParameters.' . (string) $actualPath, $instanceMatch)) {
                                $matchedIndexes = array_slice($instanceMatch, 1);
                                $matchedInstance = (string) end($matchedIndexes);
                                if ($matchedInstance === (string) $instanceIndex) {
                                    return $value;
                                }
                            }
                        }
                    }
                return null;
            };

            $hasVendorMapping = static function (array $keys) use ($mappingRows): bool {
                foreach ($mappingRows as $mapping) {
                    if (in_array(strtolower((string) ($mapping['parameter_key'] ?? '')), $keys, true)
                        && trim((string) ($mapping['parameter_path'] ?? '')) !== '') {
                        return true;
                    }
                }
                return false;
            };
            $ssidItems = [];
            // Pilih WiFi Security Config berdasarkan Product Class perangkat.
            $deviceProductClass = trim((string) $read($info, 'ProductClass', $idInfo['_ProductClass'] ?? ''));
            $wifiConfigs = $db->table('acs_vendor_wifi_security_configs')
                ->orderBy('id', 'DESC')->get()->getResultArray();
            $wifiSecurityConfig = \App\Libraries\AcsWifiSecurityConfigResolver::resolve(
                $wifiConfigs,
                $vendorProfile ? (int) $vendorProfile['id'] : null,
                $deviceProductClass
            );
            $resolveWifiPassword = static function (string $ssidIndex, string $ssidFamily) use ($wifiSecurityConfig, $flat, $virtualFlat) {
                if (!$wifiSecurityConfig) return null;
                $configuredPaths = array_filter(array_map('trim', explode(',', (string) ($wifiSecurityConfig['password_parameter_path'] ?? ''))));
                foreach ($configuredPaths as $configuredPath) {
                    // Perlakukan setiap wildcard sebagai satu segmen path. Ini penting
                    // untuk path seperti LANDevice.*.WLANConfiguration.*.KeyPassphrase,
                    // karena nomor LANDevice tidak selalu sama dengan nomor SSID.
                    $normalizedPath = preg_replace('/^(?:InternetGatewayDevice|Device)\\./i', '', $configuredPath);
                    $pattern = '/(?:^|.*\\.)' . str_replace('\\*', '([^.]+)', preg_quote($normalizedPath, '/')) . '$/i';
                    foreach ($flat as $actualPath => $actualValue) {
                        if (!is_scalar($actualValue) || !preg_match($pattern, (string) $actualPath)) continue;
                        $instancePattern = $ssidFamily === 'wifi'
                            ? '/(?:^|\\.)Device\\.WiFi\\.(?:SSID|AccessPoint)\\.' . preg_quote($ssidIndex, '/') . '\\./i'
                            : '/(?:^|\\.)WLANConfiguration\\.' . preg_quote($ssidIndex, '/') . '\\./i';
                        if (preg_match($instancePattern, (string) $actualPath)) return $actualValue;
                    }
                    foreach ($virtualFlat as $actualPath => $actualValue) {
                        if (!is_scalar($actualValue)) continue;
                        $fullPath = 'VirtualParameters.' . (string) $actualPath;
                        if (!preg_match($pattern, $fullPath)) continue;
                        $instancePattern = $ssidFamily === 'wifi'
                            ? '/(?:^|\\.)Device\\.WiFi\\.(?:SSID|AccessPoint)\\.' . preg_quote($ssidIndex, '/') . '\\./i'
                            : '/(?:^|\\.)WLANConfiguration\\.' . preg_quote($ssidIndex, '/') . '\\./i';
                        if (preg_match($instancePattern, $fullPath)) return $actualValue;
                    }
                }
                return null;
            };
            foreach ($ssidMap as $ssidKey => $params) {
                [$ssidFamily, $index] = array_pad(explode(':', (string) $ssidKey, 2), 2, '');
                // Pada TR-181, parameter SSID vendor dapat berada di objek SSID
                // maupun AccessPoint. Keduanya memakai nomor instance WiFi yang sama.
                $ssidPrefixPattern = $ssidFamily === 'wifi'
                    ? '/(?:^|\\.)Device\\.WiFi\\.(?:SSID|AccessPoint)\\.(' . preg_quote((string) $index, '/') . ')\\./i'
                    : '/(?:^|\\.)WLANConfiguration\\.(' . preg_quote((string) $index, '/') . ')\\./i';
                $ssidSecurityPattern = $ssidPrefixPattern;
                $mappedSsidName = $readMappedInstance(['ssid_name', 'network_name', 'ssid'], $ssidPrefixPattern, (string) $index);
                $mappedSsidSecurity = $readMappedInstance(['ssid_security', 'security'], $ssidSecurityPattern, (string) $index);
                $mappedSsidClients = $readMappedInstance(['ssid_connected_devices', 'associated_device_count'], $ssidPrefixPattern, (string) $index);
                $mappedSsidEnabled = $readMappedInstance(['ssid_enable', 'ssid_status', 'wireless_enable'], $ssidPrefixPattern, (string) $index);
                $mappedSsidChannel = $readMappedInstance(['ssid_channel', 'channel'], $ssidPrefixPattern, (string) $index);
                // Jangan biarkan mapping kosong menutupi nilai Channel aktual
                // yang sudah ada pada instance SSID. Nilai numerik 0 tetap valid
                // (misalnya mode Auto), sedangkan null/string kosong berarti tidak terbaca.
                $ssidChannelValue = is_scalar($mappedSsidChannel) && trim((string) $mappedSsidChannel) !== ''
                    ? $mappedSsidChannel
                    : ($params['Channel'] ?? $params['X_CT-COM_Channel'] ?? null);
                if (is_string($ssidChannelValue)) {
                    $ssidChannelValue = trim($ssidChannelValue);
                    if ($ssidChannelValue === '') $ssidChannelValue = null;
                }

                // Pada TR-181, mode keamanan berada di AccessPoint.Security,
                // bukan di objek SSID. Baca berdasarkan nomor instance yang sama.
                $tr181Security = null;
                if ($ssidFamily === 'wifi') {
                    foreach ([
                        'Device.WiFi.AccessPoint.' . $index . '.Security.ModeEnabled',
                        'Device.WiFi.AccessPoint.' . $index . '.Security.ModesSupported',
                    ] as $securityPath) {
                        if (isset($flat[$securityPath]) && is_scalar($flat[$securityPath]) && trim((string) $flat[$securityPath]) !== '') {
                            $tr181Security = $flat[$securityPath];
                            break;
                        }
                    }
                }
                $enabledValue = $mappedSsidEnabled ?? $params['Enable'] ?? $params['Status'] ?? null;
                $enabledText = strtolower(trim((string) ($enabledValue ?? '')));

                // Jangan anggap SSID aktif hanya karena nilai Enable/Status tidak
                // ditemukan. Status harus dibuktikan oleh nilai aktual dari ACS.
                // Beberapa vendor mengirim boolean/numerik, lainnya mengirim teks.
                $ssidIsActive = in_array($enabledText, [
                    '1', 'true', 'yes', 'on', 'enabled', 'enable',
                    'up', 'active', 'available',
                ], true);

                // Gunakan counter perangkat terkait jika tersedia; bila tidak, hitung
                // instance AssociatedDevice dari tree GenieACS untuk SSID yang sama.
                $connectedValue = $mappedSsidClients ?? $params['AssociatedDeviceNumberOfEntries'] ?? null;
                if ($connectedValue === null && $ssidFamily === 'wifi') {
                    $connectedValue = $flat['Device.WiFi.AccessPoint.' . $index . '.AssociatedDeviceNumberOfEntries'] ?? null;
                }
                if ($connectedValue === null) {
                    // TR-098 sering memiliki prefix InternetGatewayDevice.LANDevice.N,
                    // sedangkan TR-181 memakai Device.WiFi.AccessPoint.N.
                    // Cocokkan keduanya dan hitung hanya instance AssociatedDevice.
                    $associatedPattern = $ssidFamily === 'wifi'
                        ? '/(?:^|\\.)Device\\.WiFi\\.AccessPoint\\.' . preg_quote((string) $index, '/') . '\\.AssociatedDevice\\.(\\d+)(?:\\.|$)/i'
                        : '/(?:^|\\.)WLANConfiguration\\.' . preg_quote((string) $index, '/') . '\\.AssociatedDevice\\.(\\d+)(?:\\.|$)/i';
                    $associatedInstances = [];
                    foreach ($flat as $candidatePath => $candidateValue) {
                        if (preg_match($associatedPattern, (string) $candidatePath, $associatedMatch)) {
                            $associatedInstances[$associatedMatch[1]] = true;
                        }
                    }
                    $connectedValue = count($associatedInstances);
                }

                $ssidItems[] = [
                    'name' => 'SSID ' . $index,
                    'index' => (string) $index,
                    'family' => $ssidFamily,
                    'network_name' => $mappedSsidName ?? $params['SSID'] ?? $params['Name'] ?? $params['X_CT-COM_SSID'] ?? '',
                    'security' => $mappedSsidSecurity ?? $tr181Security ?? $params['BeaconType'] ?? $params['WPAAuthenticationMode'] ?? $params['IEEE11iAuthenticationMode'] ?? '',
                    'password' => $resolveWifiPassword((string) $index, (string) $ssidFamily),
                    'channel' => $ssidChannelValue,
                    'security_options' => array_values(array_filter(array_map('trim', explode(',', (string) ($wifiSecurityConfig['security_types_mapping'] ?? ''))))),
                    'field_mappings' => [
                        'ssid_enable' => $hasVendorMapping(['ssid_enable', 'ssid_status', 'wireless_enable']),
                        'ssid_channel' => $hasVendorMapping(['ssid_channel', 'channel']),
                        'ssid_name' => $hasVendorMapping(['ssid_name', 'network_name', 'ssid']),
                        'ssid_security' => $hasVendorMapping(['ssid_security', 'security'])
                            && trim((string) ($wifiSecurityConfig['security_types_mapping'] ?? '')) !== '',
                        'ssid_password' => $wifiSecurityConfig !== null
                            && trim((string) ($wifiSecurityConfig['password_parameter_path'] ?? '')) !== '',
                    ],
                    'connected_devices' => is_numeric($connectedValue) ? (int) $connectedValue : 0,
                    'active' => $ssidIsActive,
                ];
            }

            // WAN diringkas menjadi kartu koneksi, bukan daftar semua parameter TR-069.
            // Hanya field ringkasan yang ditampilkan; parameter lain tetap ada di GenieACS.
            $wanItems = [];
            $wanConnectionGroups = [];
            $wanConnectionDeviceFields = [];
            foreach ($flat as $path => $value) {
                // Parameter VLAN pada sejumlah vendor berada di level WANConnectionDevice,
                // bukan di dalam WANIPConnection/WANPPPConnection.
                if (preg_match('/(?:^|\\.)WANConnectionDevice\\.(\\d+)\\.(.+)$/i', (string) $path, $parentMatch)
                    && !preg_match('/^WAN(?:IP|PPP)Connection\\./i', $parentMatch[2])) {
                    $parentSegments = explode('.', $parentMatch[2]);
                    $parentLeaf = (string) end($parentSegments);
                    $wanConnectionDeviceFields[$parentMatch[1]][$parentLeaf] = $value;
                }
                if (!preg_match(
                    '/(?:^|\\.)WANConnectionDevice\\.(\\d+)\\.(WAN(?:IP|PPP)Connection)\\.(\\d+)\\.(.+)$/i',
                    (string) $path,
                    $match
                )) {
                    continue;
                }

                $connectionType = strtoupper($match[2]) === 'WANPPPCONNECTION' ? 'PPP' : 'IP';
                $instanceKey = $connectionType . ':' . $match[1] . ':' . $match[3];
                $wanConnectionGroups[$instanceKey]['kind'] = $connectionType;
                $wanConnectionGroups[$instanceKey]['wan_device_index'] = $match[1];
                $wanConnectionGroups[$instanceKey]['connection_device_index'] = $match[1];
                $wanConnectionGroups[$instanceKey]['name'] = $match[1] . '_' . $match[2] . '_' . $match[3];
                $wanConnectionGroups[$instanceKey]['fields'][$match[4]] = $value;
            }

            // Seluruh path WAN mengikuti Vendor Profile yang cocok dengan perangkat.
            // Jika path vendor kosong, gunakan path pada Default / Generic.
            // Tidak ada alias parameter vendor/TR-069 yang ditanam sebagai fallback PHP.
            $wanPathKeys = [
                'name' => 'wan_name',
                'vlan' => 'wan_vlan',
                'ipAddress' => 'wan_ip_address',
                'username' => 'wan_username',
                'service' => 'wan_service',
                'type' => 'wan_connection_type',
                'nat' => 'wan_nat',
                'status' => 'wan_status',
                'lanBindings' => 'wan_lan_bindings',
                'wifiBindings' => 'wan_wifi_bindings',
            ];
            $wanAliases = static function (string $key) use (
                $wanPathKeys,
                $profilePaths,
                $genericPaths,
                $vendorProfile,
                $genericProfile
            ): array {
                $pathKey = $wanPathKeys[$key] ?? '';
                $configured = trim((string) ($profilePaths[$pathKey] ?? ''));
                if ($configured === '') {
                    $configured = trim((string) ($genericPaths[$pathKey] ?? ''));
                }

                // Pertahankan tiga field WAN yang sudah tersedia pada form Vendor Profile.
                if ($configured === '' && $key === 'service') {
                    $configured = trim((string) ($vendorProfile['service_list_path'] ?? ''));
                    if ($configured === '') $configured = trim((string) ($genericProfile['service_list_path'] ?? ''));
                } elseif ($configured === '' && $key === 'lanBindings') {
                    $configured = trim((string) ($vendorProfile['lan_binding_path'] ?? ''));
                    if ($configured === '') $configured = trim((string) ($genericProfile['lan_binding_path'] ?? ''));
                } elseif ($configured === '' && $key === 'vlan') {
                    $configured = trim((string) ($vendorProfile['vlan_id_path'] ?? ''));
                    if ($configured === '') $configured = trim((string) ($genericProfile['vlan_id_path'] ?? ''));
                }

                // Parameter standar TR-098 tetap dapat dibaca tanpa mengunci nomor instance.
                // Path vendor-spesifik tetap harus berasal dari Vendor Profile.
                $standardAliases = [
                    'name' => 'Name',
                    'ipAddress' => 'ExternalIPAddress',
                    'username' => 'Username',
                    'type' => 'ConnectionType',
                    'nat' => 'NATEnabled',
                    'status' => 'ConnectionStatus',
                ];
                if ($configured === '' && isset($standardAliases[$key])) {
                    $configured = $standardAliases[$key];
                }
                $paths = array_values(array_filter(array_map('trim', explode(',', $configured))));
                $aliases = [];
                foreach ($paths as $path) {
                    $segments = explode('.', trim($path, '.'));
                    $leaf = trim((string) end($segments));
                    if ($leaf !== '' && $leaf !== '*') $aliases[] = $leaf;
                }
                return array_values(array_unique($aliases));
            };
            $readWanParameter = static function (array $source, array $aliases) {
                foreach ($aliases as $alias) {
                    foreach ($source as $parameter => $value) {
                        if (
                            strcasecmp((string) $parameter, $alias) === 0
                            || str_ends_with(strtolower((string) $parameter), '.' . strtolower($alias))
                        ) {
                            if ($value !== null && $value !== '') return $value;
                        }
                    }
                }
                return null;
            };
            $parseWanBindings = static function ($raw, string $prefix): array {
                if (is_array($raw)) {
                    $tokens = $raw;
                } elseif (is_scalar($raw) && trim((string) $raw) !== '') {
                    $text = trim((string) $raw);
                    $decoded = null;
                    if (str_starts_with($text, '[')) {
                        $decoded = json_decode($text, true);
                    }
                    $tokens = is_array($decoded)
                        ? $decoded
                        : preg_split('/[,;|\\s]+/', $text, -1, PREG_SPLIT_NO_EMPTY);
                } else {
                    return [];
                }

                $result = [];
                foreach ($tokens as $token) {
                    if (!is_scalar($token)) continue;
                    $token = trim((string) $token);
                    if ($token === '' || in_array(strtolower($token), ['0', 'false', 'none', 'null', 'off'], true)) continue;

                    // Sejumlah ONT mengirim binding sebagai full TR-069 object path,
                    // bukan angka port. Ubah path WLANConfiguration menjadi SSIDn
                    // dan LANEthernetInterfaceConfig menjadi LANn untuk UI.
                    if (preg_match('/(?:^|\\.)WLANConfiguration\\.(\\d+)(?:\\.|$)/i', $token, $pathMatch)
                        || preg_match('/(?:^|\\.)SSID\\.(\\d+)(?:\\.|$)/i', $token, $pathMatch)) {
                        $token = 'SSID' . $pathMatch[1];
                    } elseif (preg_match('/(?:^|\\.)LANEthernetInterfaceConfig\\.(\\d+)(?:\\.|$)/i', $token, $pathMatch)
                        || preg_match('/(?:^|\\.)Ethernet\\.Interface\\.(\\d+)(?:\\.|$)/i', $token, $pathMatch)) {
                        $token = 'LAN' . $pathMatch[1];
                    } elseif (preg_match('/^\\d+$/', $token)) {
                        $token = $prefix . $token;
                    } elseif (preg_match('/^(?:LAN|SSID)\\s*\\d+$/i', $token)) {
                        $token = strtoupper(preg_replace('/\\s+/', '', $token));
                    }
                    $result[] = $token;
                }
                return array_values(array_unique($result));
            };

            $wanFieldMap = [
                'vlan' => 'VLAN',
                'ipAddress' => 'IP Address',
                'username' => 'Username',
                'service' => 'Service',
                'type' => 'Type',
                'nat' => 'NAT',
            ];
            foreach ($wanConnectionGroups as $group) {
                // Gabungkan parameter milik koneksi dan parent WANConnectionDevice agar VLAN
                // vendor seperti X_CT-COM_WANEponLinkConfig.VLANIDMark ikut dapat dibaca.
                $parentKey = (string) ($group['connection_device_index'] ?? '');
                $source = array_merge(
                    $wanConnectionDeviceFields[$parentKey] ?? [],
                    $group['fields'] ?? []
                );
                $summary = [];
                unset($wanIndexPattern, $groupParts);
                foreach ($wanFieldMap as $key => $label) {
                    $value = $readWanParameter($source, $wanAliases($key));
                    if ($value !== null) $summary[$label] = $value;
                }

                // Service fallback dari Name hanya jika vendor tidak menyediakan field service.
                // Contoh Name: 2_INTERNET_R_VID_ dan 3_IPTV_B_VID_105.
                if (empty($summary['Service'])) {
                    $connectionNameForService = (string) ($group['fields']['Name'] ?? '');
                    if (preg_match('/(?:^|_)(TR069|INTERNET|IPTV)(?:_|$)/i', $connectionNameForService, $serviceMatch)) {
                        $summary['Service'] = strtoupper($serviceMatch[1]);
                    }
                }
                if (empty($summary['VLAN'])) {
                    $connectionNameForVlan = (string) ($group['fields']['Name'] ?? '');
                    if (preg_match('/(?:^|_)VID_(\\d+)(?:_|$)/i', $connectionNameForVlan, $vlanMatch)) {
                        $summary['VLAN'] = $vlanMatch[1];
                    }
                }

                // Konfigurasi Vendor Profile mengoverride field WAN pada instance yang tepat,
                // tanpa mengambil nilai dari koneksi WAN lain.
                $groupName = (string) ($group['name'] ?? '');
                if (preg_match('/^(\\d+)_WAN(IP|PPP)Connection_(\\d+)$/i', $groupName, $groupParts)) {
                    $wanIndexPattern = '/(?:^|\\.)WANConnectionDevice\\.' . preg_quote($groupParts[1], '/') .
                        '\\.(?:WAN(?:IP|PPP)Connection)\\.(' . preg_quote($groupParts[3], '/') . ')\\./i';
                    $wanMappedKeys = [
                        'connection_name' => 'Name', 'vlan' => 'VLAN', 'ip_address' => 'IP Address',
                        'username' => 'Username', 'service' => 'Service', 'connection_type' => 'Type',
                        'nat' => 'NAT',
                    ];
                    foreach ($wanMappedKeys as $mappedKey => $label) {
                        $mappedValue = $readMappedInstance([$mappedKey], $wanIndexPattern, $groupParts[3]);
                        if ($mappedValue !== null && $mappedValue !== '') $summary[$label] = $mappedValue;
                    }
                }

                $mappedWanStatus = null;
                $mappedLanBinding = null;
                $mappedWifiBinding = null;
                if (isset($wanIndexPattern, $groupParts)) {
                    $mappedWanStatus = $readMappedInstance(['connection_status'], $wanIndexPattern, $groupParts[3]);
                    $mappedLanBinding = $readMappedInstance(['lan_binding'], $wanIndexPattern, $groupParts[3]);
                    $mappedWifiBinding = $readMappedInstance(['wifi_binding'], $wanIndexPattern, $groupParts[3]);
                }
                $rawLanBinding = $mappedLanBinding ?? $readWanParameter($source, $wanAliases('lanBindings'));
                $rawWifiBinding = $mappedWifiBinding ?? $readWanParameter($source, $wanAliases('wifiBindings'));
                $parsedBindings = array_values(array_unique(array_merge(
                    $parseWanBindings($rawLanBinding, 'LAN'),
                    $parseWanBindings($rawWifiBinding, 'SSID')
                )));
                // Beberapa vendor menaruh referensi WLAN di parameter bernama LanInterface.
                // Klasifikasikan berdasarkan objek yang dirujuk, bukan nama parameter.
                $lanBindings = array_values(array_filter(
                    $parsedBindings,
                    static fn(string $binding): bool => str_starts_with(strtoupper($binding), 'LAN')
                ));
                $wifiBindings = array_values(array_filter(
                    $parsedBindings,
                    static fn(string $binding): bool => str_starts_with(strtoupper($binding), 'SSID')
                ));

                // Hindari kartu kosong untuk instance WAN yang tidak mempunyai data ringkasan.
                $hasConnectionData = count(array_filter(
                    $summary,
                    static function ($value): bool {
                        if ($value === null || !is_scalar($value)) return false;
                        $normalized = strtolower(trim((string) $value));
                        return $normalized !== ''
                            && !in_array($normalized, ['n/a', 'na', 'null', 'none', 'unknown', '-', '--'], true);
                    }
                )) > 0;
                if (!$hasConnectionData && !$lanBindings && !$wifiBindings) continue;

                // Referensi menampilkan VLAN N/A jika perangkat tidak menyediakan nilai VLAN.
                if (!isset($summary['VLAN'])) $summary['VLAN'] = 'N/A';

                $statusValue = $mappedWanStatus ?? $readWanParameter($source, $wanAliases('status'));
                $statusText = strtolower(trim((string) ($statusValue ?? '')));
                $active = $statusText === ''
                    ? null
                    : in_array($statusText, ['connected', 'up', 'enabled', 'true', '1'], true);

                $serviceValue = (string) ($summary['Service'] ?? '');
                $connectionName = $mappedByKey['connection_name'] ?? $readWanParameter($source, $wanAliases('name'));
                if (isset($wanIndexPattern, $groupParts)) {
                    $connectionName = $readMappedInstance(['connection_name'], $wanIndexPattern, $groupParts[3]) ?? $connectionName;
                }
                $displayName = is_scalar($connectionName) && trim((string) $connectionName) !== ''
                    ? trim((string) $connectionName)
                    : $group['name'];
                $wanItems[] = [
                    'kind' => $group['kind'],
                    'name' => $displayName,
                    'fields' => $summary,
                    'active' => $active,
                    'management' => $group['kind'] === 'IP' && (
                        stripos($group['name'], 'TR069') !== false
                        || stripos($serviceValue, 'TR069') !== false
                    ),
                    'bindings' => [
                        'lan' => $lanBindings,
                        'wifi' => $wifiBindings,
                    ],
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
            $configuredVirtual = is_array($configuredVirtual) ? $configuredVirtual : [];
            // Vendor Profile overrides Default / Generic; explicitly saved ACS Virtual Parameters
            // remain the final compatibility fallback for profiles without a configured path.
            foreach (['pppoe','wanBridge','rxPower','temperature','activeDevices','superAdmin','superPassword','userAdmin','userPassword'] as $virtualKey) {
                $vendorPath = trim((string) ($profilePaths[$virtualKey] ?? ''));
                $genericPath = trim((string) ($genericPaths[$virtualKey] ?? ''));
                $globalPath = trim((string) ($configuredVirtual[$virtualKey] ?? ''));
                $configuredVirtual[$virtualKey] = $vendorPath !== '' ? $vendorPath : ($genericPath !== '' ? $genericPath : $globalPath);
            }
            $getConfiguredVirtual = static function (string $key) use ($flat, $virtualFlat, $configuredVirtual) {
                $configured = trim((string) ($configuredVirtual[$key] ?? ''));
                if ($configured === '') return null;
                foreach (array_filter(array_map('trim', explode(',', $configured))) as $path) {
                    $candidates = [$path];
                    if (!str_starts_with($path, 'InternetGatewayDevice.')
                        && !str_starts_with($path, 'Device.')
                        && !str_starts_with($path, 'VirtualParameters.')) {
                        $candidates[] = 'VirtualParameters.' . $path;
                        $candidates[] = 'InternetGatewayDevice.' . $path;
                    }
                    foreach ($candidates as $candidate) {
                        if (array_key_exists($candidate, $flat)) return $flat[$candidate];
                        if (str_starts_with($candidate, 'VirtualParameters.')) {
                            $virtualKey = substr($candidate, strlen('VirtualParameters.'));
                            if (array_key_exists($virtualKey, $virtualFlat)) return $virtualFlat[$virtualKey];
                        }
                        if (str_contains($candidate, '*')) {
                            $pattern = '/^' . str_replace('\\*', '[^.]+', preg_quote($candidate, '/')) . '$/i';
                            foreach ($flat as $actualPath => $value) {
                                if (preg_match($pattern, (string) $actualPath) && $value !== null && $value !== '') return $value;
                            }
                            foreach ($virtualFlat as $actualPath => $value) {
                                $fullPath = 'VirtualParameters.' . (string) $actualPath;
                                if ((preg_match($pattern, $fullPath) || preg_match($pattern, (string) $actualPath))
                                    && $value !== null && $value !== '') return $value;
                            }
                        }
                    }
                }
                return null;
            };

            // Mapping vendor menjadi sumber utama; konfigurasi virtual lama tetap
            // menjadi fallback agar perangkat/profil yang belum dimapping tidak rusak.
            $rx = $mappedByKey['rx_power']
                ?? $mappedByKey['optical_rx_power']
                ?? $mappedByKey['rxpower']
                ?? $getConfiguredVirtual('rxPower');
            $activeCount = $mappedByKey['active_devices']
                ?? $mappedByKey['connected_devices']
                ?? $getConfiguredVirtual('activeDevices');
            $temperature = $mappedByKey['temperature']
                ?? $mappedByKey['ont_temperature']
                ?? $getConfiguredVirtual('temperature');
            // PPPoE username: Vendor Profile / Virtual Parameter tetap prioritas.
            // Jika tidak tersedia, baca parameter standar dari WANPPPConnection (TR-098)
            // atau Device.PPP.Interface (TR-181), tanpa bergantung pada nomor instance.
            $pppoeUsername = $getConfiguredVirtual('pppoe');
            if (!is_scalar($pppoeUsername) || trim((string) $pppoeUsername) === '') {
                $pppoeUsername = null;
                foreach ($flat as $parameterPath => $parameterValue) {
                    if (!is_scalar($parameterValue)) continue;
                    $parameterValue = trim((string) $parameterValue);
                    if ($parameterValue === '') continue;

                    if (preg_match(
                        '/(?:^|\\.)WANPPPConnection\\.\\d+\\.Username$/i',
                        (string) $parameterPath
                    ) || preg_match(
                        '/^Device\\.PPP\\.Interface\\.\\d+\\.Username$/i',
                        (string) $parameterPath
                    )) {
                        $pppoeUsername = $parameterValue;
                        break;
                    }
                }
            }
            if (!is_scalar($pppoeUsername)) $pppoeUsername = null;

            $wanBridge = $getConfiguredVirtual('wanBridge');
            if ($wanBridge !== null && $wanBridge !== '') {
                // WAN Bridge adalah Virtual Parameter ringkasan, bukan instance koneksi WAN.
                // Simpan pada tab System agar tidak dirender sebagai kartu IP Connection kosong.
                $systemItems[] = [
                    'key' => 'wan_bridge',
                    'label' => 'WAN Bridge',
                    'value' => (string) $wanBridge,
                ];
            }

            // Kredensial admin ONT mengikuti Vendor Profile yang dipilih untuk perangkat.
            // Konfigurasi Virtual Parameters lama tetap menjadi fallback kompatibilitas.
            $readVendorCredentialPath = static function (string $configuredPath) use ($flat, $virtualFlat) {
                // Credential paths support comma-separated alternatives and wildcard
                // instances, matching the same syntax used by Vendor Profile paths.
                foreach (array_filter(array_map('trim', explode(',', $configuredPath))) as $path) {
                    if ($path === '') continue;
                    $candidates = [$path];
                    if (!str_starts_with($path, 'InternetGatewayDevice.')
                        && !str_starts_with($path, 'Device.')
                        && !str_starts_with($path, 'VirtualParameters.')) {
                        $candidates[] = 'InternetGatewayDevice.' . $path;
                        $candidates[] = 'Device.' . $path;
                        $candidates[] = 'VirtualParameters.' . $path;
                    }
                    foreach ($candidates as $candidate) {
                        if (!str_contains($candidate, '*')) {
                            if (array_key_exists($candidate, $flat)) return $flat[$candidate];
                            if (str_starts_with($candidate, 'VirtualParameters.')) {
                                $key = substr($candidate, strlen('VirtualParameters.'));
                                if (array_key_exists($key, $virtualFlat)) return $virtualFlat[$key];
                            }
                            continue;
                        }
                        $pattern = '/^' . str_replace('\\*', '[^.]+', preg_quote($candidate, '/')) . '$/i';
                        if (str_starts_with($candidate, 'VirtualParameters.')) {
                            foreach ($virtualFlat as $actualPath => $value) {
                                if (preg_match($pattern, 'VirtualParameters.' . (string) $actualPath)
                                    && $value !== null && $value !== '') return $value;
                            }
                        } else {
                            foreach ($flat as $actualPath => $value) {
                                if (preg_match($pattern, (string) $actualPath)
                                    && $value !== null && $value !== '') return $value;
                            }
                        }
                    }
                }
                return null;
            };
            $configuredSystemValues = [
                ['key' => 'superAdmin', 'label' => 'Super Admin Username', 'path' => 'super_admin_username_path'],
                ['key' => 'superPassword', 'label' => 'Super Admin Password', 'path' => 'super_admin_password_path'],
                ['key' => 'userAdmin', 'label' => 'User Admin Username', 'path' => 'user_admin_username_path'],
                ['key' => 'userPassword', 'label' => 'User Admin Password', 'path' => 'user_admin_password_path'],
            ];
            foreach ($configuredSystemValues as $configuredItem) {
                $value = $vendorProfile
                    ? $readVendorCredentialPath((string) ($vendorProfile[$configuredItem['path']] ?? ''))
                    : null;
                if ($value === null || $value === '') {
                    $value = $getConfiguredVirtual($configuredItem['key']);
                }
                if ($value !== null && $value !== '') {
                    $systemItems[] = [
                        'key' => $configuredItem['key'],
                        'label' => $configuredItem['label'],
                        'value' => (string) $value,
                    ];
                }
            }

            // Security paths yang disimpan pada Profil Vendor juga ikut ditampilkan
            // pada tab System agar konfigurasi profil menjadi sumber data perangkat.
            if ($vendorProfile) {
                foreach ([
                    'http_wan_enable_path' => 'HTTP WAN Enable',
                    'firewall_level_path' => 'Firewall Level',
                ] as $profilePathKey => $profileLabel) {
                    $profilePath = trim((string) ($vendorProfile[$profilePathKey] ?? ''));
                    if ($profilePath === '') continue;
                    $candidatePaths = [$profilePath];
                    if (!str_starts_with($profilePath, 'InternetGatewayDevice.')
                        && !str_starts_with($profilePath, 'VirtualParameters.')) {
                        $candidatePaths[] = 'InternetGatewayDevice.' . $profilePath;
                    }
                    foreach ($candidatePaths as $candidatePath) {
                        $value = $flat[$candidatePath] ?? null;
                        if ($value === null && str_starts_with($candidatePath, 'VirtualParameters.')) {
                            $value = $virtualFlat[substr($candidatePath, strlen('VirtualParameters.'))] ?? null;
                        }
                        if ($value !== null) {
                            $systemItems[] = ['key' => $profilePathKey, 'label' => $profileLabel, 'value' => (string) $value];
                            break;
                        }
                    }
                }
            }

            $rxRanges = json_decode((string) $configStore->get('ont_rx_power_ranges', ''), true);
            $rxRanges = is_array($rxRanges) ? array_merge(['excellent' => -25, 'fair' => -26], $rxRanges) : ['excellent' => -25, 'fair' => -26];
            $refreshDefaults = ['deviceData' => 5, 'mappingData' => 5, 'dashboardData' => 5, 'deviceStatus' => 0.5, 'onlineThreshold' => 10];
            $refreshIntervals = json_decode((string) $configStore->get('ont_refresh_intervals', ''), true);
            $refreshIntervals = is_array($refreshIntervals) ? array_merge($refreshDefaults, $refreshIntervals) : $refreshDefaults;
            $lastInform = $normalize($matched['_lastInform'] ?? null);

            return view('devices/detail', [
                'device' => [
                    'serial_number' => $read($info, 'SerialNumber', $idInfo['_SerialNumber'] ?? ''),
                    'manufacturer' => $manufacturer,
                    'oui' => $deviceOui,
                    'model' => $deviceModel,
                    'hardware_version' => $read($info, 'HardwareVersion', ''),
                    'software_version' => $read($info, 'SoftwareVersion', ''),
                    'device_id' => (string) ($matched['_id'] ?? ''),
                    'product_class' => $read($info, 'ProductClass',
                        $idInfo['_ProductClass'] ?? $read($info, 'ModelName', '')),
                    'pppoe_username' => $pppoeUsername,
                    'parameter_prefix' => (string) ($vendorProfile['parameter_prefix'] ?? 'InternetGatewayDevice'),
                    'auto_refresh_intervals' => $refreshIntervals,
                    'vendor_profile' => $vendorProfile ? [
                        'id' => (int) $vendorProfile['id'],
                        'name' => (string) $vendorProfile['vendor_name'],
                    ] : null,
                    'mapped_parameters' => $mappedParameters,
                    'tags' => $tags,
                    'active_devices' => $activeDevices,
                    'active_device_count' => count($activeDevices) > 0
                        ? count($activeDevices)
                        : (is_numeric($activeCount) ? (int) $activeCount : 0),
                    'temperature' => $temperature ?? $read($info, 'TemperatureStatus'),
                    'rx_power' => is_numeric($rx)
                        ? (float) $rx
                        : (is_scalar($rx) && preg_match('/-?\\d+(?:\\.\\d+)?/', (string) $rx, $rxMatch)
                            ? (float) $rxMatch[0] : null),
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

    public function networkMap()
    {
        return $this->adminPage(
            'admin/network_map',
            'network-map',
            'network-map',
            'Pemetaan Area'
        );
    }

    public function onu()
    {
        return $this->adminPage(
            'admin/data_pelanggan',
            'onu',
            'onu',
            'ONU'
        );
    }

    // Kompatibilitas internal untuk pemanggil lama.
    public function dataPelanggan()
    {
        return redirect()->to(site_url('admin/onu'), 301);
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
            return redirect()->to($this->adminLoginUrl());
        }

        $admin = db_connect()->table('admins')
            ->where('id', (int) $sessionAdmin['id'])
            ->get()
            ->getRowArray();

        if (!$admin || !(int) $admin['is_active']) {
            session()->remove('admin');
            return redirect()->to($this->adminLoginUrl());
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
        return redirect()->to($this->adminLoginUrl());
    }

    $admin = db_connect()->table('admins')
        ->where('id', (int) $sessionAdmin['id'])
        ->get()
        ->getRowArray();

    if (!$admin || !(int) $admin['is_active']) {
        session()->remove('admin');
        return redirect()->to($this->adminLoginUrl());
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
