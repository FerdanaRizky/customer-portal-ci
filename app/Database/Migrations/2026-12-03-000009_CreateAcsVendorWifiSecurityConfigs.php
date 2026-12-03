<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateAcsVendorWifiSecurityConfigs extends Migration
{
    public function up()
    {
        if ($this->db->tableExists('acs_vendor_wifi_security_configs')) {
            return;
        }

        $this->forge->addField([
            'id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'product_classes' => ['type' => 'TEXT'],
            'password_parameter_path' => ['type' => 'VARCHAR', 'constraint' => 1000],
            'security_types_mapping' => ['type' => 'TEXT', 'null' => true],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->createTable('acs_vendor_wifi_security_configs', true);
    }

    public function down()
    {
        if ($this->db->tableExists('acs_vendor_wifi_security_configs')) {
            $this->forge->dropTable('acs_vendor_wifi_security_configs', true);
        }
    }
}
