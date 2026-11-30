<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;
use CodeIgniter\CLI\CLI;

/**
 * Admin pertama dibuat melalui halaman setup satu kali (/setup).
 * Seeder ini dipertahankan untuk kompatibilitas perintah lama,
 * tetapi tidak lagi membaca kredensial admin dari environment.
 */
class PortalSeeder extends Seeder
{
    public function run()
    {
        CLI::write(
            'Pembuatan superadmin awal sekarang dilakukan melalui halaman /setup.',
            'yellow'
        );
    }
}
