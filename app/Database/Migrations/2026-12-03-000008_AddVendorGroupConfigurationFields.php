<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddVendorGroupConfigurationFields extends Migration
{
    public function up()
    {
        $fields = [
            'parameter_prefix' => ['type' => 'VARCHAR', 'constraint' => 100, 'default' => ''],
            'manufacturer_patterns' => ['type' => 'TEXT', 'null' => true],
            'product_patterns' => ['type' => 'TEXT', 'null' => true],
            'service_list_path' => ['type' => 'VARCHAR', 'constraint' => 500, 'default' => ''],
            'lan_binding_path' => ['type' => 'VARCHAR', 'constraint' => 500, 'default' => ''],
            'vlan_id_path' => ['type' => 'VARCHAR', 'constraint' => 500, 'default' => ''],
            'http_wan_enable_path' => ['type' => 'VARCHAR', 'constraint' => 500, 'default' => ''],
            'firewall_level_path' => ['type' => 'VARCHAR', 'constraint' => 500, 'default' => ''],
        ];
        foreach ($fields as $name => $definition) {
            $exists = $this->db->query(
                'SELECT 1 FROM information_schema.COLUMNS
                 WHERE TABLE_SCHEMA = DATABASE()
                   AND TABLE_NAME = ?
                   AND COLUMN_NAME = ?
                 LIMIT 1',
                ['acs_vendor_profiles', $name]
            )->getNumRows() > 0;
            if (!$exists) {
                $this->forge->addColumn('acs_vendor_profiles', [$name => $definition]);
            }
        }
    }

    public function down()
    {
        // Shared vendor-profile fields are retained to protect administrator data.
    }
}
