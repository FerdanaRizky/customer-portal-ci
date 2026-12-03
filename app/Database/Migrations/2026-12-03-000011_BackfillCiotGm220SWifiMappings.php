<?php

namespace App\\Database\\Migrations;

use CodeIgniter\\Database\\Migration;

class BackfillCiotGm220SWifiMappings extends Migration
{
    /**
     * Backfill the known TR-098 WiFi parameter paths for CIOT GM220-S.
     * Existing non-empty administrator mappings are never overwritten.
     */
    public function up()
    {
        if (!$this->db->tableExists('acs_vendor_profiles')
            || !$this->db->tableExists('acs_parameter_definitions')
            || !$this->db->tableExists('acs_vendor_parameter_mappings')) {
            return;
        }

        $matches = static function (string $value, string $patterns): bool {
            foreach (array_filter(array_map('trim', explode(',', $patterns))) as $pattern) {
                $regex = '/^' . str_replace('\\\\*', '.*', preg_quote($pattern, '/')) . '$/i';
                if (preg_match($regex, $value)) {
                    return true;
                }
            }
            return false;
        };

        $profiles = $this->db->table('acs_vendor_profiles')
            ->where('is_active', 1)
            ->get()->getResultArray();

        $targetProfiles = [];
        foreach ($profiles as $profile) {
            $manufacturerPatterns = (string) (($profile['manufacturer_patterns'] ?? '') ?: ($profile['manufacturer'] ?? ''));
            $productPatterns = (string) (($profile['product_patterns'] ?? '') ?: ($profile['product_class'] ?? ''));
            if ($matches('CIOT', $manufacturerPatterns) && $matches('GM220-S', $productPatterns)) {
                $targetProfiles[] = (int) $profile['id'];
            }
        }

        if (!$targetProfiles) {
            return;
        }

        $paths = [
            'ssid_enable' => 'InternetGatewayDevice.LANDevice.1.WLANConfiguration.*.Enable',
            'ssid_name' => 'InternetGatewayDevice.LANDevice.1.WLANConfiguration.*.SSID',
            'ssid_security' => 'InternetGatewayDevice.LANDevice.1.WLANConfiguration.*.BeaconType',
            'ssid_channel' => 'InternetGatewayDevice.LANDevice.1.WLANConfiguration.*.Channel',
            'ssid_connected_devices' => 'InternetGatewayDevice.LANDevice.1.WLANConfiguration.*.TotalAssociations',
        ];

        $definitions = $this->db->table('acs_parameter_definitions')
            ->whereIn('parameter_key', array_keys($paths))
            ->get()->getResultArray();

        $now = date('Y-m-d H:i:s');
        foreach ($targetProfiles as $profileId) {
            foreach ($definitions as $definition) {
                $key = (string) $definition['parameter_key'];
                $path = $paths[$key] ?? '';
                $existing = $this->db->table('acs_vendor_parameter_mappings')
                    ->where('vendor_profile_id', $profileId)
                    ->where('parameter_definition_id', (int) $definition['id'])
                    ->get()->getRowArray();

                if ($existing) {
                    if (trim((string) ($existing['parameter_path'] ?? '')) === '') {
                        $this->db->table('acs_vendor_parameter_mappings')
                            ->where('id', (int) $existing['id'])
                            ->update([
                                'parameter_path' => $path,
                                'is_active' => 1,
                                'updated_at' => $now,
                            ]);
                    }
                    continue;
                }

                $this->db->table('acs_vendor_parameter_mappings')->insert([
                    'vendor_profile_id' => $profileId,
                    'parameter_definition_id' => (int) $definition['id'],
                    'parameter_path' => $path,
                    'is_active' => 1,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }

        // Password mapping is stored separately in WiFi Security Config.
        // Fill only an empty path for a ProductClass entry covering GM220-S.
        if ($this->db->tableExists('acs_vendor_wifi_security_configs')) {
            $configs = $this->db->table('acs_vendor_wifi_security_configs')
                ->get()->getResultArray();

            foreach ($configs as $config) {
                $classes = (string) ($config['product_classes'] ?? '');
                if (!$matches('GM220-S', $classes)
                    || trim((string) ($config['password_parameter_path'] ?? '')) !== '') {
                    continue;
                }

                $this->db->table('acs_vendor_wifi_security_configs')
                    ->where('id', (int) $config['id'])
                    ->update([
                        'password_parameter_path' => 'InternetGatewayDevice.LANDevice.1.WLANConfiguration.*.KeyPassphrase',
                        'updated_at' => $now,
                    ]);
            }
        }
    }

    public function down()
    {
        // Intentionally non-destructive: do not remove vendor mappings or
        // password paths that an administrator may have edited after migration.
    }
}
