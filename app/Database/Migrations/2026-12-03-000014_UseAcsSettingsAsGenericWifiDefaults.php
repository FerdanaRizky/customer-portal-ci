<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Move the previously seeded common GM220 TR-098 values into a normal
 * Default / Generic profile managed from ACS Settings.
 *
 * Values are copied, not invented here: existing administrator-visible
 * mappings and WiFi Security Config are preserved and reused as shared defaults.
 */
class UseAcsSettingsAsGenericWifiDefaults extends Migration
{
    public function up()
    {
        foreach (['acs_vendor_profiles', 'acs_parameter_definitions', 'acs_vendor_parameter_mappings'] as $table) {
            if (!$this->db->tableExists($table)) return;
        }

        $generic = $this->db->table('acs_vendor_profiles')
            ->where('vendor_name', 'Default / Generic')
            ->get()->getRowArray();

        if (!$generic) {
            $row = [
                'vendor_name' => 'Default / Generic',
                'manufacturer' => '',
                'oui' => '',
                'product_class' => '',
                'model' => '',
                'description' => 'Konfigurasi bersama yang dikelola melalui Pengaturan ACS. Digunakan jika profil vendor khusus tidak memiliki mapping.',
                'match_priority' => -999,
                'is_active' => 1,
                'created_at' => date('Y-m-d H:i:s'),
                'updated_at' => date('Y-m-d H:i:s'),
            ];
            foreach (['manufacturer_patterns', 'product_patterns', 'parameter_prefix', 'service_list_path', 'lan_binding_path', 'vlan_id_path', 'http_wan_enable_path', 'firewall_level_path'] as $field) {
                if ($this->db->fieldExists($field, 'acs_vendor_profiles')) {
                    $row[$field] = $field === 'parameter_prefix' ? 'InternetGatewayDevice' : '';
                }
            }
            $this->db->table('acs_vendor_profiles')->insert($row);
            $genericId = (int) $this->db->insertID();
        } else {
            $genericId = (int) $generic['id'];
            $this->db->table('acs_vendor_profiles')->where('id', $genericId)->update([
                'is_active' => 1,
                'updated_at' => date('Y-m-d H:i:s'),
            ]);
        }

        // Identify the legacy CIOT GM220 profile only as a one-time migration
        // source. Runtime PHP contains no vendor/model-specific parameter paths.
        $profiles = $this->db->table('acs_vendor_profiles')->get()->getResultArray();
        $legacyIds = [];
        foreach ($profiles as $profile) {
            if ((int) $profile['id'] === $genericId) continue;
            $manufacturer = (string) (($profile['manufacturer_patterns'] ?? '') ?: ($profile['manufacturer'] ?? ''));
            $products = (string) (($profile['product_patterns'] ?? '') ?: ($profile['product_class'] ?? ''));
            if (stripos($manufacturer, 'CIOT') !== false && stripos($products, 'GM220-S') !== false) {
                $legacyIds[] = (int) $profile['id'];
            }
        }

        $now = date('Y-m-d H:i:s');
        foreach ($legacyIds as $legacyId) {
            $legacyMappings = $this->db->table('acs_vendor_parameter_mappings')
                ->where('vendor_profile_id', $legacyId)->get()->getResultArray();

            foreach ($legacyMappings as $mapping) {
                $path = trim((string) ($mapping['parameter_path'] ?? ''));
                if ($path === '') continue;

                $existing = $this->db->table('acs_vendor_parameter_mappings')
                    ->where('vendor_profile_id', $genericId)
                    ->where('parameter_definition_id', (int) $mapping['parameter_definition_id'])
                    ->get()->getRowArray();

                if (!$existing) {
                    $this->db->table('acs_vendor_parameter_mappings')->insert([
                        'vendor_profile_id' => $genericId,
                        'parameter_definition_id' => (int) $mapping['parameter_definition_id'],
                        'parameter_path' => $path,
                        'is_active' => (int) $mapping['is_active'],
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);
                    $this->db->table('acs_vendor_parameter_mappings')
                        ->where('id', (int) $mapping['id'])
                        ->update(['parameter_path' => '', 'updated_at' => $now]);
                } elseif (trim((string) ($existing['parameter_path'] ?? '')) === '') {
                    $this->db->table('acs_vendor_parameter_mappings')
                        ->where('id', (int) $existing['id'])
                        ->update([
                            'parameter_path' => $path,
                            'is_active' => (int) $mapping['is_active'],
                            'updated_at' => $now,
                        ]);
                    $this->db->table('acs_vendor_parameter_mappings')
                        ->where('id', (int) $mapping['id'])
                        ->update(['parameter_path' => '', 'updated_at' => $now]);
                }
            }
        }

        // Bootstrap a reusable generic parameter template in the database.
        // Administrators can edit these values from ACS Settings; runtime PHP
        // never injects or assumes these parameter paths.
        $defaultPaths = [
            'ssid_enable' => 'InternetGatewayDevice.LANDevice.*.WLANConfiguration.*.Enable,Device.WiFi.SSID.*.Enable,Device.WiFi.AccessPoint.*.Enable',
            'ssid_name' => 'InternetGatewayDevice.LANDevice.*.WLANConfiguration.*.SSID,Device.WiFi.SSID.*.SSID,Device.WiFi.SSID.*.Name',
            'ssid_security' => 'InternetGatewayDevice.LANDevice.*.WLANConfiguration.*.BeaconType,Device.WiFi.AccessPoint.*.Security.ModeEnabled',
            'ssid_channel' => 'InternetGatewayDevice.LANDevice.*.WLANConfiguration.*.Channel',
            'ssid_connected_devices' => 'InternetGatewayDevice.LANDevice.*.WLANConfiguration.*.TotalAssociations,Device.WiFi.AccessPoint.*.AssociatedDeviceNumberOfEntries',
        ];
        foreach ($defaultPaths as $parameterKey => $parameterPath) {
            $definition = $this->db->table('acs_parameter_definitions')
                ->where('parameter_key', $parameterKey)->get()->getRowArray();
            if (!$definition) continue;
            $mapping = $this->db->table('acs_vendor_parameter_mappings')
                ->where('vendor_profile_id', $genericId)
                ->where('parameter_definition_id', (int) $definition['id'])
                ->get()->getRowArray();
            if (!$mapping) {
                $this->db->table('acs_vendor_parameter_mappings')->insert([
                    'vendor_profile_id' => $genericId,
                    'parameter_definition_id' => (int) $definition['id'],
                    'parameter_path' => $parameterPath,
                    'is_active' => 1,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            } elseif (trim((string) ($mapping['parameter_path'] ?? '')) === '') {
                $this->db->table('acs_vendor_parameter_mappings')
                    ->where('id', (int) $mapping['id'])
                    ->update(['parameter_path' => $parameterPath, 'is_active' => 1, 'updated_at' => $now]);
            }
        }

        // Convert the old GM220-only password config into a shared WiFi config.
        if ($this->db->tableExists('acs_vendor_wifi_security_configs')
            && $this->db->fieldExists('vendor_profile_id', 'acs_vendor_wifi_security_configs')) {
            $configs = $this->db->table('acs_vendor_wifi_security_configs')->get()->getResultArray();
            foreach ($configs as $config) {
                if (stripos((string) ($config['product_classes'] ?? ''), 'GM220-S') === false) continue;
                $this->db->table('acs_vendor_wifi_security_configs')
                    ->where('id', (int) $config['id'])
                    ->update([
                        'vendor_profile_id' => null,
                        'product_classes' => '',
                        'updated_at' => $now,
                    ]);
            }
        }

        // Create one shared security configuration only when none exists.
        // It is visible/editable in the WiFi Security Config section of ACS Settings.
        if ($this->db->tableExists('acs_vendor_wifi_security_configs')
            && $this->db->fieldExists('vendor_profile_id', 'acs_vendor_wifi_security_configs')) {
            $shared = $this->db->table('acs_vendor_wifi_security_configs')
                ->where('vendor_profile_id', null)
                ->where('product_classes', '')
                ->get()->getRowArray();
            if (!$shared) {
                $this->db->table('acs_vendor_wifi_security_configs')->insert([
                    'vendor_profile_id' => null,
                    'product_classes' => '',
                    'password_parameter_path' => implode(',', [
                        'InternetGatewayDevice.LANDevice.*.WLANConfiguration.*.KeyPassphrase',
                        'InternetGatewayDevice.LANDevice.*.WLANConfiguration.*.PreSharedKey.1.KeyPassphrase',
                        'InternetGatewayDevice.LANDevice.*.WLANConfiguration.*.PreSharedKey.1.PreSharedKey',
                        'Device.WiFi.AccessPoint.*.Security.KeyPassphrase',
                    ]),
                    'security_types_mapping' => 'None,WEP-64,WEP-128,WPA,WPA2,WPA/WPA2,WPAand11i',
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }
    }

    public function down()
    {
        // Non-destructive: do not move live administrator configuration backwards.
    }
}
