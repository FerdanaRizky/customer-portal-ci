<?php

namespace App\Libraries;

final class AcsWifiWriteService
{
    public function update(string $deviceId, string $family, string $index, string $field, string $value): string
    {
        if ($deviceId === '' || !in_array($family, ['wlan', 'wifi'], true)
            || !preg_match('/^\d{1,4}$/', $index)
            || !in_array($field, ['ssid_name', 'ssid_password'], true)) {
            throw new \InvalidArgumentException('Data perubahan WiFi tidak valid.');
        }
        if ($field === 'ssid_name' && (trim($value) === '' || mb_strlen($value) > 32)) {
            throw new \InvalidArgumentException('Nama SSID harus 1-32 karakter.');
        }
        if ($field === 'ssid_password' && (mb_strlen($value) < 8 || mb_strlen($value) > 63)) {
            throw new \InvalidArgumentException('Password WiFi harus 8-63 karakter.');
        }

        $client = new GenieAcsClient();
        $query = rawurlencode(json_encode(['_id' => $deviceId], JSON_THROW_ON_ERROR));
        $rows = $client->request('GET', 'devices/?query=' . $query . '&projection=_id,_deviceId,InternetGatewayDevice,Device,VirtualParameters&limit=1');
        $device = $rows[0] ?? null;
        if (!is_array($device)) throw new \RuntimeException('Perangkat tidak ditemukan.');

        $read = static function ($v): string {
            if (is_array($v)) $v = $v['_value'] ?? $v['value'] ?? '';
            return is_scalar($v) ? trim((string) $v) : '';
        };
        $info = $device['InternetGatewayDevice']['DeviceInfo'] ?? $device['Device']['DeviceInfo'] ?? [];
        $identity = is_array($device['_deviceId'] ?? null) ? $device['_deviceId'] : [];
        $productClass = $read($info['ProductClass'] ?? null) ?: $read($identity['_ProductClass'] ?? null);
        $manufacturer = $read($info['Manufacturer'] ?? null) ?: $read($identity['_Manufacturer'] ?? null);
        $model = $read($info['ModelName'] ?? null) ?: $read($identity['_ModelName'] ?? null);
        $oui = strtoupper(preg_replace('/[^A-Fa-f0-9]/', '', $read($identity['_OUI'] ?? null)));

        $db = db_connect();
        $profiles = $db->table('acs_vendor_profiles')->where('is_active', 1)
            ->orderBy('match_priority', 'DESC')->orderBy('id', 'ASC')->get()->getResultArray();
        $profile = AcsVendorProfileResolver::resolve($profiles, $manufacturer, $productClass, $model, $oui);
        if (!$profile) throw new \RuntimeException('Profil vendor aktif untuk perangkat ini tidak ditemukan.');

        $paths = [];
        if ($field === 'ssid_password') {
            $configs = $db->table('acs_vendor_wifi_security_configs')->orderBy('id', 'DESC')->get()->getResultArray();
            $config = AcsWifiSecurityConfigResolver::resolve($configs, (int) $profile['id'], $productClass);
            $paths = array_filter(array_map('trim', explode(',', (string) ($config['password_parameter_path'] ?? ''))));
        } else {
            $definition = $db->table('acs_parameter_definitions')->where('parameter_key', 'ssid_name')->get()->getRowArray();
            if ($definition) {
                $profileRows = $db->table('acs_vendor_parameter_mappings')->where('vendor_profile_id', (int) $profile['id'])
                    ->where('parameter_definition_id', (int) $definition['id'])->where('is_active', 1)->get()->getResultArray();
                $generic = $db->table('acs_vendor_profiles')->where('vendor_name', 'Default / Generic')->where('is_active', 1)->get()->getRowArray();
                if ($generic && (int) $generic['id'] !== (int) $profile['id']) {
                    $fallback = $db->table('acs_vendor_parameter_mappings')->where('vendor_profile_id', (int) $generic['id'])
                        ->where('parameter_definition_id', (int) $definition['id'])->where('is_active', 1)->get()->getResultArray();
                    if (!$profileRows || trim((string) ($profileRows[0]['parameter_path'] ?? '')) === '') $profileRows = $fallback;
                }
                foreach ($profileRows as $row) {
                    foreach (explode(',', (string) ($row['parameter_path'] ?? '')) as $path) if (trim($path) !== '') $paths[] = trim($path);
                }
            }
        }
        $paths = array_values(array_unique($paths));
        if (!$paths) throw new \RuntimeException('Parameter ' . $field . ' belum dikonfigurasi pada Vendor Profile / WiFi Security Config.');

        $flatten = static function ($node, string $prefix = '') use (&$flatten): array {
            $out = [];
            if (!is_array($node)) return $out;
            foreach ($node as $key => $v) {
                if ($key === '_value') { if ($prefix !== '') $out[$prefix] = $v; continue; }
                if (in_array($key, ['_timestamp', '_type', '_writable'], true)) continue;
                $path = $prefix === '' ? (string) $key : $prefix . '.' . $key;
                if (is_array($v)) $out += $flatten($v, $path);
                elseif (is_scalar($v)) $out[$path] = $v;
            }
            return $out;
        };
        $flat = $flatten($device);
        $resolved = null;
        foreach ($paths as $configured) {
            $pattern = str_replace('\*', '([^.]+)', preg_quote($configured, '/'));
            foreach ($flat as $actual => $unused) {
                if (!preg_match('/(?:^|.*\.)' . $pattern . '$/i', (string) $actual)) continue;
                $scope = $family === 'wifi'
                    ? preg_match('/^Device\.WiFi\.(?:SSID|AccessPoint)\.' . preg_quote($index, '/') . '\./i', (string) $actual)
                    : preg_match('/^InternetGatewayDevice\.(?:LANDevice\.\d+\.)?WLANConfiguration\.' . preg_quote($index, '/') . '\./i', (string) $actual);
                if ($scope) { $resolved = $actual; break 2; }
            }
        }
        if (!$resolved) throw new \RuntimeException('Path parameter ' . $field . ' tidak ditemukan pada instance SSID yang dipilih.');
        $result = $client->command($deviceId, 'setParameterValues', [[$resolved, $value, 'xsd:string']]);
        return (string) ($result['_id'] ?? '');
    }
}
