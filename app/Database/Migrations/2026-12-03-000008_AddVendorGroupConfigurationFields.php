<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddVendorGroupConfigurationFields extends Migration
{
    public function up()
    {
        $this->forge->addColumn('acs_vendor_profiles', [
            'parameter_prefix' => ['type' => 'VARCHAR', 'constraint' => 100, 'default' => ''],
            'manufacturer_patterns' => ['type' => 'TEXT', 'null' => true],
            'product_patterns' => ['type' => 'TEXT', 'null' => true],
            'service_list_path' => ['type' => 'VARCHAR', 'constraint' => 500, 'default' => ''],
            'lan_binding_path' => ['type' => 'VARCHAR', 'constraint' => 500, 'default' => ''],
            'vlan_id_path' => ['type' => 'VARCHAR', 'constraint' => 500, 'default' => ''],
            'http_wan_enable_path' => ['type' => 'VARCHAR', 'constraint' => 500, 'default' => ''],
            'firewall_level_path' => ['type' => 'VARCHAR', 'constraint' => 500, 'default' => ''],
        ]);
    }

    public function down()
    {
        $this->forge->dropColumn('acs_vendor_profiles', [
            'parameter_prefix', 'manufacturer_patterns', 'product_patterns',
            'service_list_path', 'lan_binding_path', 'vlan_id_path',
            'http_wan_enable_path', 'firewall_level_path',
        ]);
    }
}
