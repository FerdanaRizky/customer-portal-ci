<?php

namespace App\\Database\\Migrations;

use CodeIgniter\\Database\\Migration;

class CreateAcsParameterDefinitions extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id' => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
            'parameter_key' => ['type' => 'VARCHAR', 'constraint' => 80],
            'group_key' => ['type' => 'VARCHAR', 'constraint' => 40, 'default' => 'wan'],
            'label' => ['type' => 'VARCHAR', 'constraint' => 100],
            'data_type' => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'string'],
            'is_active' => ['type' => 'BOOLEAN', 'default' => true],
            'sort_order' => ['type' => 'INT', 'default' => 0],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('parameter_key');
        $this->forge->addKey(['group_key', 'is_active']);
        $this->forge->createTable('acs_parameter_definitions', true);

        $rows = [
            ['parameter_key'=>'connection_name','group_key'=>'wan','label'=>'Connection Name','data_type'=>'string','is_active'=>1,'sort_order'=>10],
            ['parameter_key'=>'vlan','group_key'=>'wan','label'=>'VLAN','data_type'=>'string','is_active'=>1,'sort_order'=>20],
            ['parameter_key'=>'ip_address','group_key'=>'wan','label'=>'IP Address','data_type'=>'string','is_active'=>1,'sort_order'=>30],
            ['parameter_key'=>'username','group_key'=>'wan','label'=>'Username','data_type'=>'string','is_active'=>1,'sort_order'=>40],
            ['parameter_key'=>'service','group_key'=>'wan','label'=>'Service','data_type'=>'string','is_active'=>1,'sort_order'=>50],
            ['parameter_key'=>'connection_type','group_key'=>'wan','label'=>'Connection Type','data_type'=>'string','is_active'=>1,'sort_order'=>60],
            ['parameter_key'=>'nat','group_key'=>'wan','label'=>'NAT','data_type'=>'boolean','is_active'=>1,'sort_order'=>70],
            ['parameter_key'=>'connection_status','group_key'=>'wan','label'=>'Connection Status','data_type'=>'string','is_active'=>1,'sort_order'=>80],
            ['parameter_key'=>'lan_binding','group_key'=>'wan','label'=>'LAN Binding','data_type'=>'list','is_active'=>1,'sort_order'=>90],
            ['parameter_key'=>'wifi_binding','group_key'=>'wan','label'=>'WiFi Binding','data_type'=>'list','is_active'=>1,'sort_order'=>100],
        ];
        foreach ($rows as &$row) {
            $row['created_at'] = date('Y-m-d H:i:s');
            $row['updated_at'] = date('Y-m-d H:i:s');
        }
        unset($row);
        $this->db->table('acs_parameter_definitions')->insertBatch($rows);
    }

    public function down()
    {
        $this->forge->dropTable('acs_parameter_definitions', true);
    }
}
