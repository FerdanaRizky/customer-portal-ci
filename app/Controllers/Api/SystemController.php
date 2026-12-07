<?php
namespace App\\Controllers\\Api;

use App\\Controllers\\BaseController;

class SystemController extends BaseController
{
    public function ping()
    {
        return $this->json(['success' => true, 'service' => 'customer-portal-ci']);
    }

    public function config()
    {
        // Helper CSRF tidak termasuk helper default aplikasi (Autoload hanya url/form).
        // Muat secara eksplisit sebelum memanggil csrf_token(), csrf_header(), dan csrf_hash().
        helper('security');

        // Login membutuhkan token CSRF walaupun database pengaturan belum siap.
        // Nilai appName/logo hanya pelengkap dan tidak boleh menggagalkan autentikasi.
        $payload = [
            'success' => true,
            'appName' => 'Pesona Wifi',
            'logoUrl' => null,
            'csrfName' => csrf_token(),
            'csrfHeader' => csrf_header(),
            'csrfHash' => csrf_hash(),
        ];

        try {
            $db = db_connect();
            if ($db->tableExists('settings')) {
                $rows = $db->table('settings')
                    ->whereIn('setting_key', ['app_name', 'logo_url'])
                    ->get()
                    ->getResultArray();

                foreach ($rows as $row) {
                    if ($row['setting_key'] === 'app_name' && trim((string) $row['setting_value']) !== '') {
                        $payload['appName'] = (string) $row['setting_value'];
                    } elseif ($row['setting_key'] === 'logo_url') {
                        $payload['logoUrl'] = $row['setting_value'];
                    }
                }
            }
        } catch (\\Throwable $e) {
            log_message('warning', 'Login config settings unavailable: {error}', [
                'error' => $e->getMessage(),
            ]);
        }

        return $this->response
            ->setContentType('application/json')
            ->setJSON($payload);
    }
}
