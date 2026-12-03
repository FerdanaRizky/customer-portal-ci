<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddVendorProfileParameterSettings extends Migration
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
            if (!$this->db->fieldExists($name, 'acs_vendor_profiles')) {
                $this->forge->addColumn('acs_vendor_profiles', [$name => $definition]);
            }
        }

        // Backfill pattern columns from legacy exact-match fields so existing
        // vendor profiles continue matching after the new form is deployed.
        $this->db->query(
            "UPDATE acs_vendor_profiles
             SET manufacturer_patterns = manufacturer
             WHERE (manufacturer_patterns IS NULL OR manufacturer_patterns = '')
               AND manufacturer IS NOT NULL AND manufacturer <> ''"
        );
        $this->db->query(
            "UPDATE acs_vendor_profiles
             SET product_patterns = CONCAT_WS(', ', NULLIF(product_class, ''), NULLIF(model, ''))
             WHERE (product_patterns IS NULL OR product_patterns = '')
               AND (COALESCE(product_class, '') <> '' OR COALESCE(model, '') <> '')"
        );
    }

    public function down()
    {
        foreach ([
            'firewall_level_path',
            'http_wan_enable_path',
            'vlan_id_path',
            'lan_binding_path',
            'service_list_path',
            'product_patterns',
            'manufacturer_patterns',
            'parameter_prefix',
        ] as $field) {
            if ($this->db->fieldExists($field, 'acs_vendor_profiles')) {
                $this->forge->dropColumn('acs_vendor_profiles', $field);
            }
        }
    }
}
