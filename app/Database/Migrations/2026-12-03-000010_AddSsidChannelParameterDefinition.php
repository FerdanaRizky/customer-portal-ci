<?php

namespace App\\Database\\Migrations;

use CodeIgniter\\Database\\Migration;

class AddSsidChannelParameterDefinition extends Migration
{
    public function up()
    {
        $table = $this->db->table('acs_parameter_definitions');
        $exists = $table->where('parameter_key', 'ssid_channel')->countAllResults();

        if ($exists) {
            return;
        }

        $now = date('Y-m-d H:i:s');
        $table->insert([
            'parameter_key' => 'ssid_channel',
            'group_key' => 'ssid',
            'label' => 'WiFi Channel',
            'data_type' => 'number',
            'is_active' => 1,
            'sort_order' => 50,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
    }

    public function down()
    {
        $definition = $this->db->table('acs_parameter_definitions')
            ->where('parameter_key', 'ssid_channel')
            ->get()
            ->getRowArray();

        if (!$definition) {
            return;
        }

        $this->db->table('acs_vendor_parameter_mappings')
            ->where('parameter_definition_id', (int) $definition['id'])
            ->delete();

        $this->db->table('acs_parameter_definitions')
            ->where('id', (int) $definition['id'])
            ->delete();
    }
}
