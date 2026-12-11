<?php

namespace App\Controllers;

class SetupController extends BaseController
{
    private function requiredPhpExtensions(): array
    {
        return ['ctype', 'curl', 'fileinfo', 'intl', 'json', 'mbstring', 'mysqli', 'openssl'];
    }

    private function setupLocked(): bool
    {
        if (is_file(WRITEPATH . 'cache/setup.lock')) {
            return true;
        }
        try {
            $db = db_connect();
            return $db->tableExists('admins') && $db->table('admins')->countAllResults() > 0;
        } catch (\Throwable $e) {
            return false;
        }
    }

    private function pathAllowedByOpenBasedir(string $target, string $openBasedir): bool
    {
        if ($openBasedir === '') {
            return true;
        }
        $targetPath = @realpath($target) ?: $target;
        foreach (explode(PATH_SEPARATOR, $openBasedir) as $allowedPath) {
            $allowedPath = trim($allowedPath);
            if ($allowedPath === '') {
                continue;
            }
            $allowedReal = @realpath($allowedPath) ?: $allowedPath;
            $allowedReal = rtrim($allowedReal, DIRECTORY_SEPARATOR);
            if ($targetPath === $allowedReal || str_starts_with($targetPath, $allowedReal . DIRECTORY_SEPARATOR)) {
                return true;
            }
        }
        return false;
    }

    private function containsControlCharacters(string $value): bool
    {
        return preg_match('/[\\x00-\\x1F\\x7F]/', $value) === 1;
    }

    private function adminLoginUrl(): string
    {
        $path = trim((string) env('admin.loginPath', 'admin/login'), '/');
        if (!preg_match('/^[A-Za-z0-9_-]{8,64}$/', $path)) {
            $path = 'admin/login';
        }

        return site_url($path);
    }

    /**
     * Pemeriksaan read-only. Tidak menampilkan nilai rahasia dari .env.
     */
    private function setupChecks(): array
    {
        $checks = [];
        $phpVersionOk = version_compare(PHP_VERSION, '8.3.0', '>=');
        $checks[] = [
            'label' => 'Versi PHP',
            'ok' => $phpVersionOk,
            'detail' => 'PHP ' . PHP_VERSION . ($phpVersionOk ? ' memenuhi syarat minimal 8.3' : ' belum memenuhi syarat minimal 8.3'),
            'manual' => ! $phpVersionOk,
        ];

        foreach ($this->requiredPhpExtensions() as $extension) {
            $active = extension_loaded($extension);
            $checks[] = [
                'label' => 'Ekstensi PHP: ' . $extension,
                'ok' => $active,
                'detail' => $active ? 'Aktif pada PHP website' : 'Belum aktif pada PHP-FPM website',
                'manual' => ! $active,
            ];
        }

        $openBasedir = trim((string) ini_get('open_basedir'));
        $openBasedirPaths = [ROOTPATH, sys_get_temp_dir()];
        $uploadTemporaryPath = trim((string) ini_get('upload_tmp_dir'));
        if ($uploadTemporaryPath !== '') {
            $openBasedirPaths[] = $uploadTemporaryPath;
        }
        $openBasedirOk = true;
        foreach ($openBasedirPaths as $requiredPath) {
            if (! $this->pathAllowedByOpenBasedir($requiredPath, $openBasedir)) {
                $openBasedirOk = false;
                break;
            }
        }
        $userIniPath = FCPATH . '.user.ini';
        $userIniWritable = is_dir(FCPATH) && is_writable(FCPATH)
            && (! is_file($userIniPath) || is_writable($userIniPath));
        $checks[] = [
            'label' => 'Konfigurasi open_basedir',
            'ok' => $openBasedirOk,
            'detail' => $openBasedirOk
                ? ($openBasedir === '' ? 'Tidak dibatasi; root aplikasi dan temporary directory dapat diakses' : 'Root aplikasi dan temporary directory sudah diizinkan')
                : 'Pembatasan PHP belum mengizinkan root aplikasi dan temporary directory',
            'manual' => ! $userIniWritable,
        ];

        $writableOk = is_dir(WRITEPATH) && is_writable(WRITEPATH);
        $envPath = ROOTPATH . '.env';
        $envStorageOk = is_dir(ROOTPATH) && is_writable(ROOTPATH)
            && (! is_file($envPath) || is_readable($envPath));
        $checks[] = [
            'label' => 'Permission penyimpanan .env',
            'ok' => $envStorageOk,
            'detail' => $envStorageOk
                ? (is_file($envPath) ? 'File .env tersedia dan dapat dibaca aplikasi' : 'PHP-FPM dapat membuat file .env dengan aman')
                : 'PHP-FPM belum dapat membuat atau membaca .env. Jalankan helper konfigurasi aaPanel.',
            'manual' => ! $envStorageOk,
        ];
        $checks[] = [
            'label' => 'Permission direktori writable',
            'ok' => $writableOk,
            'detail' => $writableOk ? 'Direktori writable dapat ditulis PHP-FPM' : 'PHP-FPM belum dapat menulis direktori writable',
            'manual' => ! $writableOk,
        ];

        $documentRoot = isset($_SERVER['DOCUMENT_ROOT']) ? @realpath((string) $_SERVER['DOCUMENT_ROOT']) : false;
        $publicRoot = @realpath(FCPATH);
        $documentRootOk = $documentRoot !== false && $publicRoot !== false && $documentRoot === $publicRoot;
        $checks[] = [
            'label' => 'Document Root',
            'ok' => $documentRootOk,
            'detail' => $documentRootOk ? 'Document Root mengarah ke folder public' : 'Arahkan Document Root website ke folder aplikasi/public',
            'manual' => ! $documentRootOk,
        ];

        $autoload = ROOTPATH . 'vendor/autoload.php';
        $checks[] = [
            'label' => 'Composer dependencies',
            'ok' => is_file($autoload),
            'detail' => is_file($autoload) ? 'vendor/autoload.php tersedia' : 'Dependency Composer belum terpasang',
            'manual' => ! is_file($autoload),
        ];

        $key = (string) env('encryption.key', '');
        $keyOk = strlen($key) >= 32;
        $checks[] = [
            'label' => 'Encryption key',
            'ok' => $keyOk,
            'detail' => $keyOk ? 'Encryption key terkonfigurasi' : 'Key belum ada atau kurang dari 32 karakter',
            'manual' => ! $keyOk,
        ];

        $dbOk = false;
        $dbDetail = 'Koneksi database belum berhasil';
        $migrationsReady = false;
        $adminsReady = false;
        try {
            $db = db_connect();
            $db->initialize();
            $dbOk = $db->connID !== false;
            $dbDetail = $dbOk ? 'Koneksi database berhasil' : $dbDetail;
            $migrationsReady = $dbOk && $db->tableExists('migrations');
            $adminsReady = $dbOk && $db->tableExists('admins');
        } catch (\Throwable $e) {
            log_message('error', 'Setup database diagnostic failed: {error}', ['error' => $e->getMessage()]);
            $dbDetail = 'Gagal terhubung. Periksa konfigurasi database pada .env dan log aplikasi.';
        }

        $checks[] = ['label' => 'Koneksi MySQL', 'ok' => $dbOk, 'detail' => $dbDetail, 'manual' => true];
        $checks[] = [
            'label' => 'Tabel admins',
            'ok' => $adminsReady,
            'detail' => $adminsReady ? 'Tabel akun admin tersedia' : 'Struktur akun admin belum tersedia',
            'manual' => false,
        ];
        $checks[] = [
            'label' => 'Tabel pencatatan migrasi',
            'ok' => $migrationsReady,
            'detail' => $migrationsReady ? 'Tabel migrations tersedia' : 'Migrasi database belum dijalankan',
            'manual' => false,
        ];

        $gowa = trim((string) env('gowa.baseURL', '')) !== ''
            && trim((string) env('gowa.username', '')) !== ''
            && trim((string) env('gowa.password', '')) !== ''
            && trim((string) env('gowa.deviceId', '')) !== '';
        $checks[] = [
            'label' => 'Konfigurasi WhatsApp Gateway',
            'ok' => $gowa,
            'detail' => $gowa ? 'Konfigurasi GOWA terisi' : 'URL, Basic Auth, atau Device ID belum lengkap di .env',
            'manual' => true,
        ];

        return $checks;
    }

    public function index()
    {
        if ($this->setupLocked()) {
            return redirect()->to($this->adminLoginUrl());
        }

        $checks = $this->setupChecks();
        $databaseCheck = current(array_filter($checks, static fn (array $check): bool => $check['label'] === 'Koneksi MySQL'));
        $needsConfiguration = trim((string) env('app.baseURL', '')) === ''
            || trim((string) env('database.default.hostname', '')) === ''
            || trim((string) env('database.default.database', '')) === ''
            || trim((string) env('database.default.username', '')) === ''
            || trim((string) env('database.default.password', '')) === ''
            || strlen((string) env('encryption.key', '')) < 32
            || trim((string) env('gowa.baseURL', '')) === ''
            || trim((string) env('gowa.username', '')) === ''
            || trim((string) env('gowa.password', '')) === ''
            || trim((string) env('gowa.deviceId', '')) === ''
            || ! is_array($databaseCheck)
            || empty($databaseCheck['ok'])
            || session()->getFlashdata('show_setup_config') === true;

        return view('setup/initial_superadmin', [
            'needsConfiguration' => $needsConfiguration,
            'setupChecks' => $checks,
            'canCreateAdmin' => count(array_filter($checks, static fn ($check) => ! $check['ok'])) === 0
                && is_file(ROOTPATH . 'vendor/autoload.php')
                && extension_loaded('mysqli')
                && strlen((string) env('encryption.key', '')) >= 32,
        ]);
    }

    /**
     * Perbaiki allow-list open_basedir melalui .user.ini tanpa shell/SSH.
     * Hanya menambahkan root aplikasi dan temporary directory yang dibutuhkan aplikasi.
     */
    public function repairOpenBasedir()
    {
        if ($this->setupLocked()) {
            return redirect()->to($this->adminLoginUrl());
        }

        $root = @realpath(ROOTPATH);
        $temporaryPath = @realpath(sys_get_temp_dir());
        $userIniPath = FCPATH . '.user.ini';

        if ($root === false || $temporaryPath === false || ! is_dir(FCPATH)) {
            return redirect()->to(site_url('setup'))->with('setup_error', 'Path aplikasi atau temporary directory tidak dapat diverifikasi.');
        }
        if (! is_writable(FCPATH) || (is_file($userIniPath) && ! is_writable($userIniPath))) {
            return redirect()->to(site_url('setup'))->with('setup_error', 'PHP-FPM tidak memiliki izin mengubah public/.user.ini. Gunakan aaPanel File Manager untuk memperbarui file tersebut.');
        }

        $currentContent = is_file($userIniPath) ? @file_get_contents($userIniPath) : '';
        if (! is_string($currentContent)) {
            return redirect()->to(site_url('setup'))->with('setup_error', 'File public/.user.ini tidak dapat dibaca. File asli tidak diubah.');
        }

        if (is_file($userIniPath)) {
            $backupPath = $userIniPath . '.backup-' . date('Ymd-His');
            if (! @copy($userIniPath, $backupPath)) {
                return redirect()->to(site_url('setup'))->with('setup_error', 'Backup .user.ini gagal dibuat. File asli tidak diubah.');
            }
        }

        $existingPaths = array_values(array_filter(array_map(
            'trim',
            explode(PATH_SEPARATOR, (string) ini_get('open_basedir'))
        ), static fn (string $path): bool => $path !== ''));
        $requiredPaths = [
            rtrim($root, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR,
            rtrim($temporaryPath, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR,
        ];
        $uploadTemporaryPath = trim((string) ini_get('upload_tmp_dir'));
        if ($uploadTemporaryPath !== '') {
            $requiredPaths[] = rtrim($uploadTemporaryPath, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR;
        }
        $allowList = implode(PATH_SEPARATOR, array_values(array_unique(array_merge($existingPaths, $requiredPaths))));
        $directive = 'open_basedir = "' . str_replace('"', '\\"', $allowList) . '"';
        $updatedContent = preg_replace('/^[ \\t]*open_basedir[ \\t]*=.*$/mi', '', $currentContent);
        if (! is_string($updatedContent)) {
            return redirect()->to(site_url('setup'))->with('setup_error', 'Konfigurasi open_basedir tidak dapat diproses. File asli tidak diubah.');
        }
        $updatedContent = rtrim($updatedContent) . PHP_EOL
            . PHP_EOL . '; Customer Portal: application root and PHP temporary directory' . PHP_EOL
            . $directive . PHP_EOL;

        $temporaryFile = $userIniPath . '.setup-' . bin2hex(random_bytes(6));
        if (@file_put_contents($temporaryFile, $updatedContent, LOCK_EX) === false || ! @rename($temporaryFile, $userIniPath)) {
            @unlink($temporaryFile);
            return redirect()->to(site_url('setup'))->with('setup_error', 'Gagal memperbarui public/.user.ini. File mungkin dikunci atau open_basedir ditetapkan pada konfigurasi PHP-FPM.');
        }

        @chmod($userIniPath, 0644);
        log_message('info', 'open_basedir allow-list updated through initial web setup.');
        return redirect()->to(site_url('setup'))->with('success', 'public/.user.ini berhasil diperbarui. Muat ulang setelah user_ini.cache_ttl berakhir atau reload PHP-FPM melalui aaPanel, lalu periksa kembali.');
    }

    /**
     * Jalankan migrasi resmi CodeIgniter dari halaman setup.
     * Tidak menghapus tabel atau data yang sudah ada.
     */
    public function repair()
    {
        if ($this->setupLocked()) {
            return redirect()->to($this->adminLoginUrl());
        }

        $checks = $this->setupChecks();
        $blocking = array_filter($checks, static fn ($check) =>
            (in_array($check['label'], ['Versi PHP', 'Konfigurasi open_basedir', 'Permission direktori writable', 'Permission penyimpanan .env', 'Document Root', 'Composer dependencies', 'Encryption key', 'Koneksi MySQL'], true)
                || str_starts_with($check['label'], 'Ekstensi PHP: '))
            && ! $check['ok']
        );

        if ($blocking !== []) {
            return redirect()->to(site_url('setup'))
                ->with('setup_error', 'Komponen wajib belum siap. Periksa versi PHP, ekstensi, open_basedir, Composer vendor, encryption key, dan koneksi database terlebih dahulu.');
        }

        try {
            service('migrations')->latest();
            log_message('info', 'Initial setup migration check completed.');
        } catch (\Throwable $e) {
            log_message('error', 'Initial setup migration failed: {error}', ['error' => $e->getMessage()]);
            return redirect()->to(site_url('setup'))
                ->with('setup_error', 'Migrasi gagal. Data tidak dihapus. Periksa log aplikasi dan pastikan user database memiliki izin CREATE, ALTER, INDEX, dan INSERT.');
        }

        return redirect()->to(site_url('setup'))
            ->with('success', 'Proses migrasi selesai. Muat ulang halaman untuk memeriksa status komponen.');
    }


    /**
     * Configure the application from the browser after validating MySQL and GOWA.
     */
    public function configure()
    {
        if ($this->setupLocked()) {
            return redirect()->to($this->adminLoginUrl());
        }

        $missingExtensions = array_values(array_filter(
            $this->requiredPhpExtensions(),
            static fn (string $extension): bool => ! extension_loaded($extension)
        ));
        if ($missingExtensions !== []) {
            return redirect()->to(site_url('setup'))->with('setup_error', 'Aktifkan ekstensi PHP berikut melalui aaPanel terlebih dahulu: ' . implode(', ', $missingExtensions) . '.');
        }
        $currentOpenBasedir = trim((string) ini_get('open_basedir'));
        $uploadTemporaryPath = trim((string) ini_get('upload_tmp_dir'));
        if (! $this->pathAllowedByOpenBasedir(ROOTPATH, $currentOpenBasedir)
            || ! $this->pathAllowedByOpenBasedir(sys_get_temp_dir(), $currentOpenBasedir)
            || ($uploadTemporaryPath !== '' && ! $this->pathAllowedByOpenBasedir($uploadTemporaryPath, $currentOpenBasedir))) {
            return redirect()->to(site_url('setup'))->with('setup_error', 'Perbaiki open_basedir terlebih dahulu sebelum menyimpan konfigurasi aplikasi.');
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

        // Simpan hanya nilai non-rahasia untuk mengisi ulang form jika validasi gagal.
        // Password database dan GOWA tidak pernah disimpan sebagai flash input.
        $safeConfigInput = [
            'base_url' => $baseUrl,
            'db_host' => $dbHost,
            'db_port' => $dbPort,
            'db_name' => $dbName,
            'db_user' => $dbUser,
            'gowa_url' => $gowaUrl,
            'gowa_user' => $gowaUser,
            'gowa_device' => $gowaDevice,
            'admin_login_path' => $loginPath,
        ];

        foreach ([$baseUrl, $dbHost, $dbName, $dbUser, $dbPass, $gowaUrl, $gowaUser, $gowaPass, $gowaDevice, $loginPath] as $configValue) {
            if ($this->containsControlCharacters($configValue)) {
                return redirect()->back()
                    ->with('setup_config_old', $safeConfigInput)
                    ->with('show_setup_config', true)
                    ->with('setup_error', 'Konfigurasi tidak boleh mengandung karakter kontrol atau baris baru.');
            }
        }

        $baseParts = parse_url($baseUrl);
        $gowaParts = parse_url($gowaUrl);
        if (! is_array($baseParts) || ! in_array(strtolower((string) ($baseParts['scheme'] ?? '')), ['https', 'http'], true) || empty($baseParts['host'])) {
            return redirect()->back()->with('setup_config_old', $safeConfigInput)->with('show_setup_config', true)->with('setup_error', 'URL aplikasi tidak valid. Gunakan alamat domain lengkap.');
        }
        if ($dbHost === '' || $dbName === '' || $dbUser === '' || $dbPass === '' || $dbPort < 1 || $dbPort > 65535) {
            return redirect()->back()->with('setup_config_old', $safeConfigInput)->with('show_setup_config', true)->with('setup_error', 'Seluruh kolom database wajib diisi dan port harus valid.');
        }
        if (! is_array($gowaParts) || ! in_array(strtolower((string) ($gowaParts['scheme'] ?? '')), ['https', 'http'], true) || empty($gowaParts['host']) || $gowaUser === '' || $gowaPass === '' || ! preg_match('/^[A-Za-z0-9._-]{1,64}$/', $gowaDevice) || str_contains($gowaUser, ':')) {
            return redirect()->back()->with('setup_config_old', $safeConfigInput)->with('show_setup_config', true)->with('setup_error', 'URL, Basic Auth, dan Device ID GOWA harus diisi dengan format yang benar.');
        }
        if ($loginPath === '') {
            $loginPath = 'panel-' . bin2hex(random_bytes(8));
        }
        if (! preg_match('/^[A-Za-z0-9_-]{8,64}$/', $loginPath)) {
            return redirect()->back()->with('setup_config_old', $safeConfigInput)->with('show_setup_config', true)->with('setup_error', 'Token akses admin harus 8–64 karakter.');
        }

        mysqli_report(MYSQLI_REPORT_OFF);
        $mysqli = @new \mysqli($dbHost, $dbUser, $dbPass, $dbName, $dbPort);
        if ($mysqli->connect_errno) {
            log_message('error', 'Setup DB validation failed: {code}', ['code' => $mysqli->connect_errno]);
            return redirect()->back()->with('setup_config_old', $safeConfigInput)->with('show_setup_config', true)->with('setup_error', 'Koneksi database gagal. Periksa host, port, nama database, username, password, dan hak akses user MySQL.');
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
        curl_close($ch);
        $gowaData = is_string($gowaBody) ? json_decode($gowaBody, true) : null;
        $gowaStatus = is_array($gowaData) && is_array($gowaData['results'] ?? null) ? $gowaData['results'] : $gowaData;
        $gowaLoggedIn = is_array($gowaStatus) && filter_var($gowaStatus['is_logged_in'] ?? false, FILTER_VALIDATE_BOOLEAN);
        if ($gowaHttp < 200 || $gowaHttp >= 300 || ! $gowaLoggedIn) {
            return redirect()->back()->with('setup_config_old', $safeConfigInput)->with('show_setup_config', true)->with('setup_error', 'GOWA belum berhasil diverifikasi atau device belum login. Periksa URL, Basic Auth, Device ID, dan status sesi WhatsApp.');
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
        if (! is_writable(ROOTPATH)) {
            return redirect()->back()->with('setup_config_old', $safeConfigInput)->with('show_setup_config', true)->with('setup_error', 'PHP-FPM belum memiliki izin menyimpan .env. Jalankan kembali helper scripts/configure-aapanel-nginx.sh melalui Terminal aaPanel sebagai root untuk mengatur permission folder aplikasi secara otomatis.');
        }
        if (is_file($envPath)) {
            $backup = $envPath . '.backup-' . date('Ymd-His');
            if (! @copy($envPath, $backup)) {
                return redirect()->back()->with('setup_config_old', $safeConfigInput)->with('show_setup_config', true)->with('setup_error', 'Konfigurasi lama gagal dicadangkan. File asli tidak diubah.');
            }
            @chmod($backup, 0600);
        }
        $temporary = $envPath . '.setup-' . bin2hex(random_bytes(6));
        if (file_put_contents($temporary, $envContent, LOCK_EX) === false || ! @rename($temporary, $envPath)) {
            @unlink($temporary);
            return redirect()->back()->with('setup_config_old', $safeConfigInput)->with('show_setup_config', true)->with('setup_error', 'Gagal menyimpan konfigurasi. Pastikan izin tulis PHP-FPM tersedia.');
        }
        @chmod($envPath, 0640);
        log_message('info', 'Initial application environment configured through web setup.');
        return redirect()->to(site_url('setup'))->with('success', 'Konfigurasi berhasil disimpan. Koneksi database dan GOWA tervalidasi. Lanjutkan pemeriksaan dan migrasi database.');
    }

    public function create()
    {
        if ($this->setupLocked()) {
            return redirect()->to($this->adminLoginUrl());
        }

        $db = db_connect();

        if (!$db->tableExists('admins')) {
            return redirect()->to(site_url('setup'))->with('setup_error', 'Database belum siap. Jalankan pemeriksaan dan migrasi terlebih dahulu.');
        }

        $notReady = array_filter($this->setupChecks(), static fn (array $check): bool => ! $check['ok']);
        if ($notReady !== []) {
            return redirect()->to(site_url('setup'))->with('setup_error', 'Pemeriksaan instalasi belum seluruhnya siap. Selesaikan komponen yang berstatus PERLU sebelum membuat Superadmin.');
        }

        $username = trim((string) $this->request->getPost('username'));
        $password = (string) $this->request->getPost('password');
        $passwordConfirmation = (string) $this->request->getPost('password_confirmation');
        $phoneInput = trim((string) $this->request->getPost('whatsapp_phone'));
        $phone = preg_replace('/\D+/', '', $phoneInput);

        // Hanya username dan nomor telepon yang boleh dipertahankan ketika validasi gagal.
        $safeSetupInput = ['username' => $username, 'whatsapp_phone' => $phoneInput];

        if (str_starts_with($phone, '0')) {
            $phone = '62' . substr($phone, 1);
        } elseif (str_starts_with($phone, '8')) {
            $phone = '62' . $phone;
        }

        $errors = [];
        if (!preg_match('/^[A-Za-z0-9._-]{3,80}$/', $username)) {
            $errors[] = 'Username harus 3–80 karakter dan hanya boleh berisi huruf, angka, titik, garis bawah, atau tanda hubung.';
        }
        if (strlen($password) < 12) {
            $errors[] = 'Password minimal 12 karakter.';
        }
        if (!hash_equals($password, $passwordConfirmation)) {
            $errors[] = 'Konfirmasi password tidak sama.';
        }
        if (strlen($phone) < 9 || strlen($phone) > 15) {
            $errors[] = 'Nomor WhatsApp tidak valid. Gunakan nomor aktif dengan kode negara, misalnya 628xxxxxxxxxx.';
        }
        if ($errors !== []) {
            return redirect()->back()->with('setup_old', $safeSetupInput)->with('setup_errors', $errors);
        }

        $lockName = 'customer_portal_initial_superadmin';
        $lock = $db->query('SELECT GET_LOCK(?, 10) AS acquired', [$lockName])->getRowArray();
        if ((int) ($lock['acquired'] ?? 0) !== 1) {
            return redirect()->back()->with('setup_old', $safeSetupInput)->with('setup_error', 'Setup sedang diproses. Silakan coba kembali.');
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
            @mkdir(WRITEPATH . 'cache', 0775, true);
            @file_put_contents(WRITEPATH . 'cache/setup.lock', 'completed_at=' . date(DATE_ATOM) . PHP_EOL, LOCK_EX);
            @chmod(WRITEPATH . 'cache/setup.lock', 0640);
            log_message('info', 'Initial superadmin account created and setup wizard locked.');
        } catch (\Throwable $e) {
            log_message('error', 'Initial superadmin creation failed: {error}', ['error' => $e->getMessage()]);
            return redirect()->back()->with('setup_old', $safeSetupInput)
                ->with('setup_error', 'Akun superadmin gagal dibuat. Periksa struktur database dan log aplikasi.');
        } finally {
            $db->query('SELECT RELEASE_LOCK(?)', [$lockName]);
        }

        return redirect()->to($this->adminLoginUrl())
            ->with('success', 'Superadmin berhasil dibuat. Silakan login menggunakan username dan password Anda; OTP akan dikirim ke WhatsApp yang didaftarkan.');
    }
}
