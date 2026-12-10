<?php

namespace App\Controllers;

class SetupController extends BaseController
{
    private function adminLoginUrl(): string
    {
        $path = trim((string) env('admin.loginPath', 'admin/login'), '/');
        if (! preg_match('/^[A-Za-z0-9_-]{12,64}$/', $path)) {
            $path = 'admin/login';
        }

        return site_url($path);
    }

    private function setupAlreadyCompleted(): bool
    {
        try {
            $db = db_connect();

            return $db->tableExists('admins')
                && $db->table('admins')->countAllResults() > 0;
        } catch (\\Throwable $e) {
            return false;
        }
    }

    /**
     * Ringkasan prasyarat installer. Tidak mengekspos isi .env atau rahasia.
     */
    private function setupChecks(): array
    {
        $checks = [];
        foreach (['mysqli', 'curl', 'mbstring', 'intl', 'fileinfo', 'openssl', 'json'] as $extension) {
            $active = extension_loaded($extension);
            $checks[] = [
                'label' => 'Ekstensi PHP: ' . $extension,
                'ok' => $active,
                'detail' => $active ? 'Aktif pada PHP website' : 'Belum aktif pada PHP-FPM website',
                'manual' => ! $active,
            ];
        }

        $vendorReady = is_file(ROOTPATH . 'vendor/autoload.php');
        $checks[] = [
            'label' => 'Composer dependencies',
            'ok' => $vendorReady,
            'detail' => $vendorReady ? 'Dependency vendor tersedia' : 'Paket vendor belum tersedia',
            'manual' => ! $vendorReady,
        ];

        $encryptionKey = (string) env('encryption.key', '');
        $keyReady = strlen($encryptionKey) >= 32;
        $checks[] = [
            'label' => 'Encryption key',
            'ok' => $keyReady,
            'detail' => $keyReady ? 'Encryption key tersedia' : 'Encryption key belum dikonfigurasi',
            'manual' => ! $keyReady,
        ];

        $dbOk = false;
        $dbDetail = 'Konfigurasi database belum diuji';
        $adminsReady = false;
        $migrationsReady = false;
        $migrationCount = 0;
        $tableCount = 0;
        try {
            $db = db_connect();
            $db->initialize();
            $dbOk = $db->connID !== false;
            if ($dbOk) {
                $dbDetail = 'Koneksi MySQL berhasil';
                $tables = $db->listTables();
                $tableCount = count($tables);
                $adminsReady = $db->tableExists('admins');
                $migrationsReady = $db->tableExists('migrations');
                if ($migrationsReady) {
                    $migrationCount = (int) $db->table('migrations')->countAllResults();
                }
            }
        } catch (\Throwable $e) {
            log_message('error', 'Setup DB diagnostic failed: {error}', ['error' => $e->getMessage()]);
            $dbDetail = 'Koneksi gagal. Periksa konfigurasi database; detail teknis disimpan di log.';
        }

        $checks[] = [
            'label' => 'Koneksi MySQL',
            'ok' => $dbOk,
            'detail' => $dbDetail,
            'manual' => true,
        ];
        $checks[] = [
            'label' => 'Tabel inti aplikasi',
            'ok' => $dbOk && $adminsReady && $migrationsReady,
            'detail' => $dbOk
                ? ($adminsReady && $migrationsReady ? 'Tabel admins dan migrations tersedia' : 'Tabel aplikasi belum lengkap; jalankan migrasi')
                : 'Menunggu koneksi database',
            'manual' => false,
        ];
        $checks[] = [
            'label' => 'Status migrasi',
            'ok' => $dbOk && $adminsReady && $migrationsReady && $migrationCount > 0,
            'detail' => $dbOk
                ? ($migrationsReady ? $migrationCount . ' migrasi tercatat · ' . $tableCount . ' tabel terdeteksi' : 'Migrasi belum dijalankan')
                : 'Menunggu koneksi database',
            'manual' => false,
        ];

        $gowaReady = trim((string) env('gowa.baseURL', '')) !== ''
            && trim((string) env('gowa.username', '')) !== ''
            && trim((string) env('gowa.password', '')) !== ''
            && trim((string) env('gowa.deviceId', '')) !== '';
        $checks[] = [
            'label' => 'Konfigurasi WhatsApp Gateway',
            'ok' => $gowaReady,
            'detail' => $gowaReady ? 'Parameter koneksi GOWA tersimpan' : 'URL, Basic Auth, atau Device ID belum dikonfigurasi',
            'manual' => true,
        ];

        $envWritable = is_writable(ROOTPATH) || (is_file(ROOTPATH . '.env') && is_writable(ROOTPATH . '.env'));
        $checks[] = [
            'label' => 'Izin file konfigurasi',
            'ok' => $envWritable,
            'detail' => $envWritable ? 'PHP dapat memperbarui .env' : 'PHP-FPM belum memiliki izin menulis .env',
            'manual' => true,
        ];

        $writableReady = is_dir(WRITEPATH) && is_writable(WRITEPATH);
        $checks[] = [
            'label' => 'Folder writable',
            'ok' => $writableReady,
            'detail' => $writableReady ? 'Folder writable dapat ditulis' : 'Atur permission folder writable melalui aaPanel',
            'manual' => true,
        ];

        return $checks;
    }

    public function index()
    {
        $checks = $this->setupChecks();

        try {
            $db = db_connect();
            if ($db->tableExists('admins') && $db->table('admins')->countAllResults() > 0) {
                return redirect()->to($this->adminLoginUrl());
            }
        } catch (\Throwable $e) {
            // Halaman setup tetap menjelaskan kegagalan koneksi DB.
        }

        $needsConfiguration = trim((string) env('app.baseURL', '')) === ''
            || trim((string) env('database.default.database', '')) === ''
            || trim((string) env('database.default.username', '')) === ''
            || strlen((string) env('encryption.key', '')) < 32
            || trim((string) env('gowa.baseURL', '')) === '';

        $blocking = array_filter($checks, static fn ($check) => in_array($check['label'], [
            'Ekstensi PHP: mysqli',
            'Ekstensi PHP: curl',
            'Composer dependencies',
            'Encryption key',
            'Koneksi MySQL',
            'Izin file konfigurasi',
            'Folder writable',
        ], true) && ! $check['ok']);

        $dbSchemaReady = false;
        try {
            $db = db_connect();
            $dbSchemaReady = $db->tableExists('admins')
                && $db->tableExists('migrations')
                && (int) $db->table('migrations')->countAllResults() > 0;
        } catch (\Throwable $e) {
            // Tetap nonaktif sampai skema dapat diverifikasi.
        }

        return view('setup/initial_superadmin', [
            'needsConfiguration' => $needsConfiguration,
            'setupChecks' => $checks,
            'canCreateAdmin' => $blocking === [] && $dbSchemaReady,
        ]);
    }

    /**
     * Jalankan migrasi resmi CodeIgniter; tidak mereset atau menghapus database.
     */
    public function repair()
    {
        if ($this->setupAlreadyCompleted()) {
            return redirect()->to($this->adminLoginUrl());
        }

        $checks = $this->setupChecks();
        $blocking = array_filter($checks, static fn ($check) => in_array($check['label'], [
            'Ekstensi PHP: mysqli',
            'Composer dependencies',
            'Encryption key',
            'Koneksi MySQL',
            'Izin file konfigurasi',
            'Folder writable',
        ], true) && ! $check['ok']);

        if ($blocking !== []) {
            return redirect()->to(site_url('setup'))
                ->with('setup_error', 'Komponen wajib belum siap. Perbaiki ekstensi PHP, dependency, encryption key, koneksi database, dan permission terlebih dahulu.');
        }

        try {
            service('migrations')->latest();
            log_message('info', 'Initial setup migration check completed.');
        } catch (\Throwable $e) {
            log_message('error', 'Initial setup migration failed: {error}', ['error' => $e->getMessage()]);
            return redirect()->to(site_url('setup'))
                ->with('setup_error', 'Migrasi gagal. Data tidak dihapus. Periksa log aplikasi dan hak akses database (CREATE, ALTER, INDEX, INSERT).');
        }

        return redirect()->to(site_url('setup'))
            ->with('success', 'Migrasi database selesai. Muat ulang halaman untuk memeriksa tabel dan melanjutkan setup.');
    }

    /**
     * Uji database dan GOWA dahulu, baru simpan konfigurasi .env secara atomik.
     */
    public function configure()
    {
        if ($this->setupAlreadyCompleted()) {
            return redirect()->to($this->adminLoginUrl());
        }

        if (! extension_loaded('mysqli') || ! extension_loaded('curl')) {
            return redirect()->to(site_url('setup'))->with('setup_error', 'Ekstensi mysqli dan curl harus diaktifkan melalui aaPanel terlebih dahulu.');
        }

        $baseUrl = rtrim(trim((string) $this->request->getPost('base_url')), '/') . '/';
        $dbHost = trim((string) $this->request->getPost('db_host'));
        $dbPort = (int) $this->request->getPost('db_port');
        $dbName = trim((string) $this->request->getPost('db_name'));
        $dbUser = trim((string) $this->request->getPost('db_user'));
        $dbPass = (string) $this->request->getPost('db_pass');
        $gowaUrl = rtrim(trim((string) $this->request->getPost('gowa_url')), '/');
        $gowaUser = trim((string) $this->request->getPost('gowa_user'));
        $gowaPass = (string) $this->request->getPost('gowa_pass');
        $gowaDevice = trim((string) $this->request->getPost('gowa_device'));
        $loginPath = trim((string) $this->request->getPost('admin_login_path'));

        $baseParts = parse_url($baseUrl);
        $gowaParts = parse_url($gowaUrl);
        if (! is_array($baseParts) || ! in_array(strtolower((string) ($baseParts['scheme'] ?? '')), ['https', 'http'], true) || empty($baseParts['host'])) {
            return redirect()->back()->withInput()->with('setup_error', 'URL aplikasi tidak valid. Gunakan domain lengkap dengan http atau https.');
        }
        if ($dbHost === '' || $dbName === '' || $dbUser === '' || $dbPass === '' || $dbPort < 1 || $dbPort > 65535) {
            return redirect()->back()->withInput()->with('setup_error', 'Seluruh kolom database wajib diisi dan port harus valid.');
        }
        if (! is_array($gowaParts) || ! in_array(strtolower((string) ($gowaParts['scheme'] ?? '')), ['https', 'http'], true) || empty($gowaParts['host']) || $gowaUser === '' || $gowaPass === '' || ! preg_match('/^[A-Za-z0-9._-]{1,64}$/', $gowaDevice) || str_contains($gowaUser, ':')) {
            return redirect()->back()->withInput()->with('setup_error', 'URL, Basic Auth, dan Device ID GOWA harus diisi dengan format yang benar.');
        }
        if ($loginPath === '') {
            $loginPath = 'panel-' . bin2hex(random_bytes(8));
        }
        if (! preg_match('/^[A-Za-z0-9_-]{12,64}$/', $loginPath)) {
            return redirect()->back()->withInput()->with('setup_error', 'Path login admin harus 12–64 karakter.');
        }

        mysqli_report(MYSQLI_REPORT_OFF);
        $mysqli = @new \mysqli($dbHost, $dbUser, $dbPass, $dbName, $dbPort);
        if ($mysqli->connect_errno) {
            log_message('error', 'Setup DB validation failed: {code}', ['code' => $mysqli->connect_errno]);
            return redirect()->back()->withInput()->with('setup_error', 'Koneksi database gagal. Periksa host, port, database, username, password, dan hak akses user.');
        }
        $mysqli->close();

        $ch = curl_init($gowaUrl . '/devices/' . rawurlencode($gowaDevice) . '/status');
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 8,
            CURLOPT_TIMEOUT => 15,
            CURLOPT_USERPWD => $gowaUser . ':' . $gowaPass,
            CURLOPT_HTTPAUTH => CURLAUTH_BASIC,
            CURLOPT_HTTPHEADER => ['Accept: application/json', 'X-Device-Id: ' . $gowaDevice],
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
        ]);
        $gowaBody = curl_exec($ch);
        $gowaHttp = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        $gowaError = curl_error($ch);
        curl_close($ch);
        $gowaData = is_string($gowaBody) ? json_decode($gowaBody, true) : null;
        $gowaStatus = is_array($gowaData) && is_array($gowaData['results'] ?? null) ? $gowaData['results'] : $gowaData;
        $gowaLoggedIn = is_array($gowaStatus) && filter_var($gowaStatus['is_logged_in'] ?? false, FILTER_VALIDATE_BOOLEAN);
        if ($gowaHttp < 200 || $gowaHttp >= 300 || ! $gowaLoggedIn) {
            log_message('warning', 'Setup GOWA validation failed; HTTP={status}; cURL={error}', ['status' => $gowaHttp, 'error' => $gowaError]);
            return redirect()->back()->withInput()->with('setup_error', 'GOWA belum dapat diverifikasi atau device belum login. Periksa URL, Basic Auth, Device ID, dan status sesi WhatsApp.');
        }

        $quote = static fn (string $value): string => "'" . str_replace(["\\", "'"], ["\\\\", "\\'"], $value) . "'";
        $envContent = implode(PHP_EOL, [
            'CI_ENVIRONMENT = production',
            'app.baseURL = ' . $quote($baseUrl),
            'app.forceGlobalSecureRequests = true',
            'admin.loginPath = ' . $quote($loginPath),
            'encryption.key = ' . $quote(bin2hex(random_bytes(32))),
            'database.default.hostname = ' . $quote($dbHost),
            'database.default.database = ' . $quote($dbName),
            'database.default.username = ' . $quote($dbUser),
            'database.default.password = ' . $quote($dbPass),
            'database.default.DBDriver = MySQLi',
            'database.default.port = ' . $dbPort,
            'gowa.baseURL = ' . $quote($gowaUrl),
            'gowa.username = ' . $quote($gowaUser),
            'gowa.password = ' . $quote($gowaPass),
            'gowa.deviceId = ' . $quote($gowaDevice),
            '',
        ]);

        $envPath = ROOTPATH . '.env';
        if (! is_writable(ROOTPATH) && (! is_file($envPath) || ! is_writable($envPath))) {
            return redirect()->back()->withInput()->with('setup_error', 'PHP-FPM tidak memiliki izin menulis file konfigurasi. Atur permission melalui aaPanel.');
        }
        if (! is_dir(WRITEPATH) || ! is_writable(WRITEPATH)) {
            return redirect()->back()->withInput()->with('setup_error', 'Folder writable tidak dapat ditulis PHP-FPM. Periksa permission melalui aaPanel.');
        }

        $backup = WRITEPATH . 'setup-env-backup-' . date('Ymd-His') . '-' . bin2hex(random_bytes(3));
        $hadExistingEnv = is_file($envPath);
        if ($hadExistingEnv && ! @copy($envPath, $backup)) {
            return redirect()->back()->withInput()->with('setup_error', 'Konfigurasi lama gagal dicadangkan. File asli tidak diubah.');
        }
        if ($hadExistingEnv) {
            @chmod($backup, 0600);
        }

        // .env sudah disiapkan installer dan dimiliki user PHP-FPM. Tulis langsung
        // ke file agar PHP tidak perlu memiliki izin membuat file di root source code.
        if (file_put_contents($envPath, $envContent, LOCK_EX) === false) {
            if ($hadExistingEnv && is_file($backup)) {
                @copy($backup, $envPath);
            }
            return redirect()->back()->withInput()->with('setup_error', 'Gagal menyimpan konfigurasi. Pastikan file .env dapat ditulis oleh PHP-FPM.');
        }
        @chmod($envPath, 0640);
        log_message('info', 'Initial application environment configured through web setup.');

        return redirect()->to(site_url('setup'))
            ->with('success', 'Konfigurasi berhasil disimpan. Database dan GOWA sudah berhasil divalidasi. Lanjutkan migrasi database.');
    }

    public function create()
    {
        $db = db_connect();

        if (! $db->tableExists('admins') || ! $db->tableExists('migrations')
            || (int) $db->table('migrations')->countAllResults() === 0) {
            return redirect()->to(site_url('setup'))->with('setup_error', 'Database belum siap. Jalankan migrasi terlebih dahulu.');
        }

        $username = trim((string) $this->request->getPost('username'));
        $password = (string) $this->request->getPost('password');
        $passwordConfirmation = (string) $this->request->getPost('password_confirmation');
        $phone = preg_replace('/\D+/', '', trim((string) $this->request->getPost('whatsapp_phone')));

        if (str_starts_with($phone, '0')) {
            $phone = '62' . substr($phone, 1);
        } elseif (str_starts_with($phone, '8')) {
            $phone = '62' . $phone;
        }

        $errors = [];
        if (! preg_match('/^[A-Za-z0-9._-]{3,80}$/', $username)) {
            $errors[] = 'Username harus 3–80 karakter dan hanya boleh berisi huruf, angka, titik, garis bawah, atau tanda hubung.';
        }
        if (strlen($password) < 12) {
            $errors[] = 'Password minimal 12 karakter.';
        }
        if (! hash_equals($password, $passwordConfirmation)) {
            $errors[] = 'Konfirmasi password tidak sama.';
        }
        if (strlen($phone) < 9 || strlen($phone) > 15) {
            $errors[] = 'Nomor WhatsApp tidak valid. Gunakan nomor aktif dengan kode negara.';
        }
        if ($errors !== []) {
            return redirect()->back()->withInput()->with('setup_errors', $errors);
        }

        $lockName = 'customer_portal_initial_superadmin';
        $lock = $db->query('SELECT GET_LOCK(?, 10) AS acquired', [$lockName])->getRowArray();
        if ((int) ($lock['acquired'] ?? 0) !== 1) {
            return redirect()->back()->withInput()->with('setup_error', 'Setup sedang diproses. Silakan coba kembali.');
        }

        try {
            if ($db->table('admins')->countAllResults() > 0) {
                return redirect()->to($this->adminLoginUrl());
            }
            $db->table('admins')->insert([
                'username' => $username,
                'password_hash' => password_hash($password, PASSWORD_DEFAULT),
                'whatsapp_phone' => $phone,
                'whatsapp_verified_at' => null,
                'role' => 'superadmin',
                'is_active' => 1,
                'created_at' => date('Y-m-d H:i:s'),
            ]);
            log_message('info', 'Initial superadmin account created.');
        } catch (\Throwable $e) {
            log_message('error', 'Initial superadmin creation failed: {error}', ['error' => $e->getMessage()]);
            return redirect()->back()->withInput()
                ->with('setup_error', 'Akun superadmin gagal dibuat. Periksa struktur database dan log aplikasi.');
        } finally {
            $db->query('SELECT RELEASE_LOCK(?)', [$lockName]);
        }

        return redirect()->to($this->adminLoginUrl())
            ->with('success', 'Superadmin berhasil dibuat. Login admin menggunakan username dan password; OTP dikirim ke WhatsApp yang didaftarkan.');
    }
}
