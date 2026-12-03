<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddWifiParameterDefinitions extends Migration
{
    public function up()
    {
        $rows = [
            ['parameter_key' => 'ssid_name', 'group_key' => 'ssid', 'label' => 'SSID Network Name', 'data_type' => 'string', 'is_active' => 1, 'sort_order' => 10],
            ['parameter_key' => 'ssid_security', 'group_key' => 'ssid', 'label' => 'SSID Security Mode', 'data_type' => 'string', 'is_active' => 1, 'sort_order' => 20],
            ['parameter_key' => 'ssid_enable', 'group_key' => 'ssid', 'label' => 'SSID Enable Status', 'data_type' => 'boolean', 'is_active' => 1, 'sort_order' => 30],
            ['parameter_key' => 'ssid_connected_devices', 'group_key' => 'ssid', 'label' => 'SSID Connected Devices', 'data_type' => 'number', 'is_active' => 1, 'sort_order' => 40],
        ];

        $table = $this->db->table('acs_parameter_definitions');
        foreach ($rows as $row) {
            $exists = $table->where('parameter_key', $row['parameter_key'])->countAllResults();
            if ($exists) {
                continue;
            }
            $row['created_at'] = date('Y-m-d H:i:s');
            $row['updated_at'] = date('Y-m-d H:i:s');
            $table->insert($row);
        }
    }

    public function down()
    {
        $this->db->table('acs_parameter_definitions')
            ->whereIn('parameter_key', ['ssid_name', 'ssid_security', 'ssid_enable', 'ssid_connected_devices'])
            ->delete();
    }
}
