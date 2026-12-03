<?php

namespace App\\Database\\Migrations;

use CodeIgniter\\Database\\Migration;

class EnsureSsidDefinitionsAndCiotMappings extends Migration
{
    public function up()
    {
        if (!$this->db->tableExists('acs_parameter_definitions')) {
            return;
        }

        // Ensure definitions even if an earlier migration shared a version prefix.
        $definitions = [
            ['parameter_key' => 'ssid_name', 'group_key' => 'ssid', 'label' => 'SSID Network Name', 'data_type' => 'string', 'sort_order' => 10],
            ['parameter_key' => 'ssid_security', 'group_key' => 'ssid', 'label' => 'SSID Security Mode', 'data_type' => 'string', 'sort_order' => 20],
            ['parameter_key' => 'ssid_enable', 'group_key' => 'ssid', 'label' => 'SSID Enable Status', 'data_type' => 'boolean', 'sort_order' => 30],
            ['parameter_key' => 'ssid_connected_devices', 'group_key' => 'ssid', 'label' => 'SSID Connected Devices', 'data_type' => 'number', 'sort_order' => 40],
            ['parameter_key' => 'ssid_channel', 'group_key' => 'ssid', 'label' => 'WiFi Channel', 'data_type' => 'number', 'sort_order' => 50],
        ];

        foreach ($definitions as $definition) {
            $existing = $this->db->table('acs_parameter_definitions')
                ->where('parameter_key', $definition['parameter_key'])
                ->get()->getRowArray();
            if ($existing) {
                if (!(int) ($existing['is_active'] ?? 0)) {
                    $this->db->table('acs_parameter_definitions')
                        ->where('id', (int) $existing['id'])
                        ->update(['is_active' => 1, 'updated_at' => date('Y-m-d H:i:s')]);
                }
                continue;
            }
            $definition['is_active'] = 1;
            $definition['created_at'] = date('Y-m-d H:i:s');
            $definition['updated_at'] = date('Y-m-d H:i:s');
            $this->db->table('acs_parameter_definitions')->insert($definition);
        }

        if (!$this->db->tableExists('acs_vendor_profiles')
            || !$this->db->tableExists('acs_vendor_parameter_mappings')) {
            return;
        }

        $profiles = $this->db->table('acs_vendor_profiles')
            ->where('is_active', 1)->get()->getResultArray();

        $ciotProfiles = [];
        foreach ($profiles as $profile) {
            $manufacturer = (string) (($profile['manufacturer_patterns'] ?? '') ?: ($profile['manufacturer'] ?? ''));
            $products = (string) (($profile['product_patterns'] ?? '') ?: ($profile['product_class'] ?? ''));
            if (stripos($manufacturer, 'CIOT') !== false && stripos($products, 'GM220-S') !== false) {
                $ciotProfiles[] = $profile;
            }
        }

        $paths = [
            'ssid_enable' => 'InternetGatewayDevice.LANDevice.1.WLANConfiguration.*.Enable',
            'ssid_name' => 'InternetGatewayDevice.LANDevice.1.WLANConfiguration.*.SSID',
            'ssid_security' => 'InternetGatewayDevice.LANDevice.1.WLANConfiguration.*.BeaconType',
            'ssid_channel' => 'InternetGatewayDevice.LANDevice.1.WLANConfiguration.*.Channel',
            'ssid_connected_devices' => 'InternetGatewayDevice.LANDevice.1.WLANConfiguration.*.TotalAssociations',
        ];

        foreach ($ciotProfiles as $profile) {
            foreach ($paths as $key => $path) {
                $definition = $this->db->table('acs_parameter_definitions')
                    ->where('parameter_key', $key)->get()->getRowArray();
                if (!$definition) continue;

                $existing = $this->db->table('acs_vendor_parameter_mappings')
                    ->where('vendor_profile_id', (int) $profile['id'])
                    ->where('parameter_definition_id', (int) $definition['id'])
                    ->get()->getRowArray();

                if ($existing) {
                    if (trim((string) ($existing['parameter_path'] ?? '')) === '') {
                        $this->db->table('acs_vendor_parameter_mappings')
                            ->where('id', (int) $existing['id'])
                            ->update(['parameter_path' => $path, 'is_active' => 1, 'updated_at' => date('Y-m-d H:i:s')]);
                    }
                    continue;
                }

                $this->db->table('acs_vendor_parameter_mappings')->insert([
                    'vendor_profile_id' => (int) $profile['id'],
                    'parameter_definition_id' => (int) $definition['id'],
                    'parameter_path' => $path,
                    'is_active' => 1,
                    'created_at' => date('Y-m-d H:i:s'),
                    'updated_at' => date('Y-m-d H:i:s'),
                ]);
            }

            if ($this->db->tableExists('acs_vendor_wifi_security_configs')) {
                $configQuery = $this->db->table('acs_vendor_wifi_security_configs');
                if ($this->db->fieldExists('vendor_profile_id', 'acs_vendor_wifi_security_configs')) {
                    $configQuery->groupStart()
                        ->where('vendor_profile_id', (int) $profile['id'])
                        ->orLike('product_classes', 'GM220-S')
                        ->groupEnd();
                } else {
                    $configQuery->like('product_classes', 'GM220-S');
                }
                $configs = $configQuery->get()->getResultArray();
                foreach ($configs as $config) {
                    if (trim((string) ($config['password_parameter_path'] ?? '')) !== '') continue;
                    $this->db->table('acs_vendor_wifi_security_configs')
                        ->where('id', (int) $config['id'])
                        ->update([
                            'password_parameter_path' => 'InternetGatewayDevice.LANDevice.1.WLANConfiguration.*.KeyPassphrase',
                            'updated_at' => date('Y-m-d H:i:s'),
                        ]);
                }
            }
        }
    }

    public function down()
    {
        // Non-destructive: preserve vendor mappings and definitions used by live devices.
    }
}
