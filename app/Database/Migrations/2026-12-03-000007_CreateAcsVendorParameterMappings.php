<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateAcsVendorParameterMappings extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id' => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
            'vendor_profile_id' => ['type' => 'BIGINT', 'unsigned' => true],
            'parameter_definition_id' => ['type' => 'BIGINT', 'unsigned' => true],
            'parameter_path' => ['type' => 'TEXT'],
            'is_active' => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey(['vendor_profile_id', 'parameter_definition_id'], false, true);
        $this->forge->addKey('parameter_definition_id');
        $this->forge->addForeignKey('vendor_profile_id', 'acs_vendor_profiles', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('parameter_definition_id', 'acs_parameter_definitions', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('acs_vendor_parameter_mappings', true);
    }

    public function down()
    {
        $this->forge->dropTable('acs_vendor_parameter_mappings', true);
    }
}
