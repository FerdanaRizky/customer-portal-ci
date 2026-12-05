<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Move active vendor parameter paths into the Vendor Profile record.
 * Legacy mapping rows are retained as historical data; runtime no longer reads them.
 */
class AddParameterPathsToAcsVendorProfiles extends Migration
{
    public function up()
    {
        if (!$this->db->tableExists('acs_vendor_profiles')) {
            return;
        }

        if (!$this->db->fieldExists('parameter_paths', 'acs_vendor_profiles')) {
            $this->forge->addColumn('acs_vendor_profiles', [
                'parameter_paths' => ['type' => 'LONGTEXT', 'null' => true],
            ]);
        }

        if (!$this->db->tableExists('acs_vendor_parameter_mappings')
            || !$this->db->tableExists('acs_parameter_definitions')) {
            return;
        }

        $profiles = $this->db->table('acs_vendor_profiles')->get()->getResultArray();
        foreach ($profiles as $profile) {
            $existing = json_decode((string) ($profile['parameter_paths'] ?? ''), true);
            $paths = is_array($existing) ? $existing : [];
            $rows = $this->db->table('acs_vendor_parameter_mappings m')
                ->select('d.parameter_key, m.parameter_path, m.is_active')
                ->join('acs_parameter_definitions d', 'd.id = m.parameter_definition_id')
                ->where('m.vendor_profile_id', (int) $profile['id'])
                ->get()->getResultArray();

            foreach ($rows as $row) {
                $key = trim((string) ($row['parameter_key'] ?? ''));
                $path = trim((string) ($row['parameter_path'] ?? ''));
                if ($key === '' || $path === '' || !(int) ($row['is_active'] ?? 0)) {
                    continue;
                }
                if (!isset($paths[$key]) || trim((string) $paths[$key]) === '') {
                    $paths[$key] = $path;
                }
            }

            $encoded = $paths ? json_encode($paths, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) : null;
            $this->db->table('acs_vendor_profiles')
                ->where('id', (int) $profile['id'])
                ->update(['parameter_paths' => $encoded, 'updated_at' => date('Y-m-d H:i:s')]);
        }
    }

    public function down()
    {
        // Non-destructive: keep copied paths to avoid losing administrator configuration.
    }
}
