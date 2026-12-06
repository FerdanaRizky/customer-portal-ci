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
            if (!$this->hasColumn($name)) {
                $this->forge->addColumn('acs_vendor_profiles', [$name => $definition]);
            }
        }
    }

    private function hasColumn(string $name): bool
    {
        return $this->db->query(
            'SELECT 1 FROM information_schema.COLUMNS
             WHERE TABLE_SCHEMA = DATABASE()
               AND TABLE_NAME = ?
               AND COLUMN_NAME = ?
             LIMIT 1',
            ['acs_vendor_profiles', $name]
        )->getNumRows() > 0;
    }

    public function down()
    {
        foreach ([
            'user_admin_password_path',
            'user_admin_username_path',
            'super_admin_password_path',
            'super_admin_username_path',
        ] as $field) {
            if ($this->hasColumn($field)) {
                $this->forge->dropColumn('acs_vendor_profiles', $field);
            }
        }
    }
}
