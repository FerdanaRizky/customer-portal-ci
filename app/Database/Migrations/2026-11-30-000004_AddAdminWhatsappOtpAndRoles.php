<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddAdminWhatsappOtpAndRoles extends Migration
{
    public function up()
    {
        $this->forge->addColumn('admins', [
            'whatsapp_phone' => [
                'type' => 'VARCHAR',
                'constraint' => 24,
                'null' => true,
                'after' => 'password_hash',
            ],
            'whatsapp_verified_at' => [
                'type' => 'DATETIME',
                'null' => true,
                'after' => 'whatsapp_phone',
            ],
            'role' => [
                'type' => 'VARCHAR',
                'constraint' => 20,
                'default' => 'admin',
                'after' => 'whatsapp_verified_at',
            ],
            'is_active' => [
                'type' => 'BOOLEAN',
                'default' => true,
                'after' => 'role',
            ],
        ]);

        $this->db->query(
            "UPDATE admins SET role = 'superadmin'"
        );

        $this->forge->addKey('whatsapp_phone', false, true);
        $this->forge->processIndexes('admins');

        $this->forge->addField([
            'id' => [
                'type' => 'BIGINT',
                'unsigned' => true,
                'auto_increment' => true,
            ],
            'admin_id' => [
                'type' => 'INT',
                'constraint' => 11,
                'unsigned' => true,
            ],
            'otp_hash' => [
                'type' => 'VARCHAR',
                'constraint' => 255,
            ],
            'expires_at' => [
                'type' => 'DATETIME',
            ],
            'attempts' => [
                'type' => 'TINYINT',
                'default' => 0,
            ],
            'created_at' => [
                'type' => 'DATETIME',
            ],
            'ip_address' => [
                'type' => 'VARCHAR',
                'constraint' => 45,
                'null' => true,
            ],
        ]);

        $this->forge->addKey('id', true);
        $this->forge->addKey('admin_id');
        $this->forge->createTable('admin_otp_codes', true);
    }

    public function down()
    {
        $this->forge->dropTable('admin_otp_codes', true);

        $this->forge->dropColumn('admins', [
            'whatsapp_phone',
            'whatsapp_verified_at',
            'role',
            'is_active',
        ]);
    }
}
