<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class ExtendNetworkMapForImportsAndForms extends Migration
{
    public function up()
    {
        $nodeColumns = [
            'external_id' => ['type' => 'VARCHAR', 'constraint' => 191, 'null' => true],
            'splitter_type' => ['type' => 'VARCHAR', 'constraint' => 20, 'null' => true],
            'pppoe_username' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'serial_number' => ['type' => 'VARCHAR', 'constraint' => 120, 'null' => true],
            'rx_power' => ['type' => 'VARCHAR', 'constraint' => 40, 'null' => true],
        ];
        foreach ($nodeColumns as $name => $definition) {
            if (!$this->db->fieldExists($name, 'network_map_nodes')) {
                $this->forge->addColumn('network_map_nodes', [$name => $definition]);
            }
        }

        $lineColumns = [
            'external_id' => ['type' => 'VARCHAR', 'constraint' => 191, 'null' => true],
            'source_node_id' => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true],
            'target_node_id' => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true],
            'distance_m' => ['type' => 'DECIMAL', 'constraint' => '12,3', 'null' => true],
            'is_offline' => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
        ];
        foreach ($lineColumns as $name => $definition) {
            if (!$this->db->fieldExists($name, 'network_map_lines')) {
                $this->forge->addColumn('network_map_lines', [$name => $definition]);
            }
        }
    }

    public function down()
    {
        foreach (['external_id', 'splitter_type', 'pppoe_username', 'serial_number', 'rx_power'] as $name) {
            if ($this->db->fieldExists($name, 'network_map_nodes')) $this->forge->dropColumn('network_map_nodes', $name);
        }
        foreach (['external_id', 'source_node_id', 'target_node_id', 'distance_m', 'is_offline'] as $name) {
            if ($this->db->fieldExists($name, 'network_map_lines')) $this->forge->dropColumn('network_map_lines', $name);
        }
    }
}
