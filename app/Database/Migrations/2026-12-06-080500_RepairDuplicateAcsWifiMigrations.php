<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Repairs schema side effects from historical migration files that shared
 * identical timestamp versions (000008 and 000009).
 *
 * This migration is deliberately additive and idempotent: it never drops
 * tables, columns, profiles, mappings, or administrator-entered values.
 */
class RepairDuplicateAcsWifiMigrations extends Migration
{
    public function up()
    {
        if ($this->hasTable('acs_vendor_profiles')) {
            $profileFields = [
                'parameter_prefix' => ['type' => 'VARCHAR', 'constraint' => 100, 'default' => ''],
                'manufacturer_patterns' => ['type' => 'TEXT', 'null' => true],
                'product_patterns' => ['type' => 'TEXT', 'null' => true],
                'service_list_path' => ['type' => 'VARCHAR', 'constraint' => 500, 'default' => ''],
                'lan_binding_path' => ['type' => 'VARCHAR', 'constraint' => 500, 'default' => ''],
                'vlan_id_path' => ['type' => 'VARCHAR', 'constraint' => 500, 'default' => ''],
                'http_wan_enable_path' => ['type' => 'VARCHAR', 'constraint' => 500, 'default' => ''],
                'firewall_level_path' => ['type' => 'VARCHAR', 'constraint' => 500, 'default' => ''],
                'parameter_paths' => ['type' => 'LONGTEXT', 'null' => true],
            ];

            foreach ($profileFields as $name => $definition) {
                if (!$this->hasColumn('acs_vendor_profiles', $name)) {
                    $this->forge->addColumn('acs_vendor_profiles', [$name => $definition]);
                }
            }

            if ($this->hasColumn('acs_vendor_profiles', 'manufacturer_patterns')
                && $this->hasColumn('acs_vendor_profiles', 'manufacturer')) {
                $this->db->query(
                    "UPDATE acs_vendor_profiles
                     SET manufacturer_patterns = manufacturer
                     WHERE (manufacturer_patterns IS NULL OR manufacturer_patterns = '')
                       AND manufacturer IS NOT NULL AND manufacturer <> ''"
                );
            }

            if ($this->hasColumn('acs_vendor_profiles', 'product_patterns')
                && $this->hasColumn('acs_vendor_profiles', 'product_class')
                && $this->hasColumn('acs_vendor_profiles', 'model')) {
                $this->db->query(
                    "UPDATE acs_vendor_profiles
                     SET product_patterns = CONCAT_WS(', ', NULLIF(product_class, ''), NULLIF(model, ''))
                     WHERE (product_patterns IS NULL OR product_patterns = '')
                       AND (COALESCE(product_class, '') <> '' OR COALESCE(model, '') <> '')"
                );
            }
        }

        if ($this->hasTable('acs_parameter_definitions')) {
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
        }

        // The old 000009 timestamp was shared by the definitions and WiFi
        // security table migrations. Ensure the table exists in either case.
        if (!$this->hasTable('acs_vendor_wifi_security_configs')) {
            $this->forge->addField([
                'id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
                'vendor_profile_id' => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true],
                'product_classes' => ['type' => 'TEXT'],
                'password_parameter_path' => ['type' => 'VARCHAR', 'constraint' => 1000],
                'security_types_mapping' => ['type' => 'TEXT', 'null' => true],
                'created_at' => ['type' => 'DATETIME', 'null' => true],
                'updated_at' => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addKey('vendor_profile_id');
            $this->forge->createTable('acs_vendor_wifi_security_configs', true);
        } elseif (!$this->hasColumn('acs_vendor_wifi_security_configs', 'vendor_profile_id')) {
            $this->forge->addColumn('acs_vendor_wifi_security_configs', [
                'vendor_profile_id' => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true],
            ]);
            $this->db->query(
                'ALTER TABLE acs_vendor_wifi_security_configs ADD INDEX idx_wifi_security_vendor_profile (vendor_profile_id)'
            );
        }

        if ($this->hasTable('acs_vendor_wifi_security_configs')
            && $this->db->fieldExists('vendor_profile_id', 'acs_vendor_wifi_security_configs')) {
            $shared = $this->db->table('acs_vendor_wifi_security_configs')
                ->where('vendor_profile_id', null)
                ->where('product_classes', '')
                ->get()->getRowArray();

            if (!$shared) {
                $now = date('Y-m-d H:i:s');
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



    private function hasTable(string $table): bool
    {
        return $this->db->query(
            'SELECT 1 FROM information_schema.TABLES
             WHERE TABLE_SCHEMA = DATABASE()
               AND TABLE_NAME = ?
             LIMIT 1',
            [$table]
        )->getNumRows() > 0;
    }

    private function hasColumn(string $table, string $column): bool
    {
        return $this->db->query(
            'SELECT 1 FROM information_schema.COLUMNS
             WHERE TABLE_SCHEMA = DATABASE()
               AND TABLE_NAME = ?
               AND COLUMN_NAME = ?
             LIMIT 1',
            [$table, $column]
        )->getNumRows() > 0;
    }

    public function down()
    {
        // Intentionally non-destructive. This migration repairs live schema
        // and preserves all existing administrator configuration and data.
    }
}
