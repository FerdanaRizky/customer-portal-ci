<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddVendorSystemCredentialPaths extends Migration
{
    public function up()
    {
        $fields = [
            'super_admin_username_path' => ['type' => 'VARCHAR', 'constraint' => 500, 'default' => ''],
            'super_admin_password_path' => ['type' => 'VARCHAR', 'constraint' => 500, 'default' => ''],
            'user_admin_username_path' => ['type' => 'VARCHAR', 'constraint' => 500, 'default' => ''],
            'user_admin_password_path' => ['type' => 'VARCHAR', 'constraint' => 500, 'default' => ''],
        ];
        foreach ($fields as $name => $definition) {
            if (!$this->db->fieldExists($name, 'acs_vendor_profiles')) {
                $this->forge->addColumn('acs_vendor_profiles', [$name => $definition]);
            }
        }
    }

    public function down()
    {
        foreach ([
            'user_admin_password_path',
            'user_admin_username_path',
            'super_admin_password_path',
            'super_admin_username_path',
        ] as $field) {
            if ($this->db->fieldExists($field, 'acs_vendor_profiles')) {
                $this->forge->dropColumn('acs_vendor_profiles', $field);
            }
        }
    }
}
