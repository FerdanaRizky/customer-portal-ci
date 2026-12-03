<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateAcsVendorProfiles extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id' => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
            'vendor_name' => ['type' => 'VARCHAR', 'constraint' => 100],
            'manufacturer' => ['type' => 'VARCHAR', 'constraint' => 150, 'default' => ''],
            'oui' => ['type' => 'VARCHAR', 'constraint' => 12, 'default' => ''],
            'product_class' => ['type' => 'VARCHAR', 'constraint' => 150, 'default' => ''],
            'model' => ['type' => 'VARCHAR', 'constraint' => 150, 'default' => ''],
            'description' => ['type' => 'VARCHAR', 'constraint' => 255, 'default' => ''],
            'match_priority' => ['type' => 'INT', 'default' => 100],
            'is_active' => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey(['is_active', 'match_priority']);
        $this->forge->addKey('manufacturer');
        $this->forge->addKey('product_class');
        $this->forge->createTable('acs_vendor_profiles', true);
    }

    public function down()
    {
        $this->forge->dropTable('acs_vendor_profiles', true);
    }
}
