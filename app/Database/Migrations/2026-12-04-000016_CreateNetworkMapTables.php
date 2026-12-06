<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateNetworkMapTables extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id' => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
            'node_type' => ['type' => 'VARCHAR', 'constraint' => 20],
            'name' => ['type' => 'VARCHAR', 'constraint' => 160],
            'code' => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true],
            'latitude' => ['type' => 'DECIMAL', 'constraint' => '10,7'],
            'longitude' => ['type' => 'DECIMAL', 'constraint' => '10,7'],
            'parent_id' => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true],
            'genieacs_device_id' => ['type' => 'VARCHAR', 'constraint' => 512, 'null' => true],
            'customer_id' => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'address' => ['type' => 'VARCHAR', 'constraint' => 500, 'null' => true],
            'status' => ['type' => 'VARCHAR', 'constraint' => 30, 'default' => 'active'],
            'capacity' => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'used_ports' => ['type' => 'INT', 'unsigned' => true, 'default' => 0],
            'notes' => ['type' => 'TEXT', 'null' => true],
            'created_by' => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey('node_type');
        $this->forge->addKey('parent_id');
        $this->forge->addKey('genieacs_device_id');
        $this->forge->addKey('customer_id');
        $this->forge->createTable('network_map_nodes', true);

        $this->forge->addField([
            'id' => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
            'name' => ['type' => 'VARCHAR', 'constraint' => 160],
            'path_type' => ['type' => 'VARCHAR', 'constraint' => 30, 'default' => 'fiber'],
            'color' => ['type' => 'VARCHAR', 'constraint' => 20, 'null' => true],
            'coordinates' => ['type' => 'LONGTEXT'],
            'notes' => ['type' => 'TEXT', 'null' => true],
            'created_by' => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey('path_type');
        $this->forge->createTable('network_map_lines', true);

        $this->forge->addField([
            'id' => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'center_latitude' => ['type' => 'DECIMAL', 'constraint' => '10,7', 'default' => -7.4572112],
            'center_longitude' => ['type' => 'DECIMAL', 'constraint' => '10,7', 'default' => 112.646278],
            'max_zoom_in' => ['type' => 'TINYINT', 'default' => 22],
            'max_zoom_out' => ['type' => 'TINYINT', 'default' => 15],
            'default_zoom' => ['type' => 'TINYINT', 'default' => 18],
            'updated_by' => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->createTable('network_map_settings', true);
        if ($this->db->table('network_map_settings')->countAllResults() === 0) {
            $this->db->table('network_map_settings')->insert([
                'center_latitude' => -7.4572112,
                'center_longitude' => 112.646278,
                'max_zoom_in' => 22,
                'max_zoom_out' => 15,
                'default_zoom' => 18,
                'updated_at' => date('Y-m-d H:i:s'),
            ]);
        }
    }

    public function down()
    {
        $this->forge->dropTable('network_map_settings', true);
        $this->forge->dropTable('network_map_lines', true);
        $this->forge->dropTable('network_map_nodes', true);
    }
}
