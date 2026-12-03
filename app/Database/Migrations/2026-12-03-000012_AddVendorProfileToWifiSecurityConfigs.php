<?php

namespace App\\Database\\Migrations;

use CodeIgniter\\Database\\Migration;

class AddVendorProfileToWifiSecurityConfigs extends Migration
{
    public function up()
    {
        if (!$this->db->tableExists('acs_vendor_wifi_security_configs')) {
            return;
        }

        if (!$this->db->fieldExists('vendor_profile_id', 'acs_vendor_wifi_security_configs')) {
            $this->forge->addColumn('acs_vendor_wifi_security_configs', [
                'vendor_profile_id' => [
                    'type' => 'BIGINT',
                    'unsigned' => true,
                    'null' => true,
                    'after' => 'id',
                ],
            ]);
            $this->db->query(
                'ALTER TABLE acs_vendor_wifi_security_configs ADD INDEX idx_wifi_security_vendor_profile (vendor_profile_id)'
            );
        }
    }

    public function down()
    {
        if ($this->db->fieldExists('vendor_profile_id', 'acs_vendor_wifi_security_configs')) {
            $this->forge->dropColumn('acs_vendor_wifi_security_configs', 'vendor_profile_id');
        }
    }
}
