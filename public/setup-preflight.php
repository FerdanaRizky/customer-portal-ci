<?php

/**
 * Runs before Composer/CodeIgniter so a restrictive open_basedir setting
 * cannot prevent the browser setup wizard from starting.
 */

$projectRoot = rtrim(str_replace('\\', '/', dirname(__DIR__)), '/') . '/';
$openBasedir = trim((string) ini_get('open_basedir'));

if ($openBasedir === '') {
    return true;
}

$normalizePath = static function (string $path): string {
    $path = str_replace('\\', '/', trim($path));
    return rtrim($path, '/') . '/';
};

$isAllowed = static function (string $target, string $allowedList) use ($normalizePath): bool {
    $target = $normalizePath($target);
    foreach (explode(PATH_SEPARATOR, $allowedList) as $allowed) {
        $allowed = trim($allowed);
        if ($allowed === '') {
            continue;
        }
        $allowed = $normalizePath($allowed);
        if (str_starts_with($target, $allowed)) {
            return true;
        }
    }
    return false;
};

if ($isAllowed($projectRoot, $openBasedir)) {
    return true;
}

$userIniPath = __DIR__ . DIRECTORY_SEPARATOR . '.user.ini';
$userIniContent = is_file($userIniPath) ? @file_get_contents($userIniPath) : '';
$canEditUserIni = is_string($userIniContent)
    && is_dir(__DIR__)
    && is_writable(__DIR__)
    && (! is_file($userIniPath) || is_writable($userIniPath));

$configuredPaths = [];
foreach (explode(PATH_SEPARATOR, $openBasedir) as $path) {
    $path = trim($path);
    if ($path !== '') {
        $configuredPaths[] = $path;
    }
}

if (preg_match_all('/^\s*open_basedir\s*=\s*(.*?)\s*$/mi', $userIniContent, $matches)) {
    foreach ($matches[1] as $value) {
        $value = trim($value, " \t\n\r\0\x0B\"'");
        foreach (explode(PATH_SEPARATOR, $value) as $path) {
            $path = trim($path);
            if ($path !== '') {
                $configuredPaths[] = $path;
            }
        }
    }
}

$configuredPaths[] = $projectRoot;
$temporaryPath = trim((string) ini_get('upload_tmp_dir'));
if ($temporaryPath !== '') {
    $configuredPaths[] = $temporaryPath;
}
$configuredPaths[] = sys_get_temp_dir();
$configuredPaths = array_values(array_unique($configuredPaths));
$newOpenBasedir = implode(PATH_SEPARATOR, $configuredPaths);

$retryRequested = isset($_GET['setup_preflight_retry']) && (string) $_GET['setup_preflight_retry'] === '1';
$repairApplied = false;
$repairError = '';

if ($canEditUserIni && ! $retryRequested) {
    $updatedLines = preg_replace('/^\s*open_basedir\s*=.*(?:\r?\n|$)/mi', '', $userIniContent);
    $updatedLines = is_string($updatedLines) ? rtrim($updatedLines) : rtrim($userIniContent);
    $updatedContent = ($updatedLines !== '' ? $updatedLines . PHP_EOL . PHP_EOL : '')
        . 'open_basedir = "' . $newOpenBasedir . '"' . PHP_EOL;
    $temporaryFile = $userIniPath . '.setup-' . bin2hex(random_bytes(5));
    $writeOk = @file_put_contents($temporaryFile, $updatedContent, LOCK_EX) !== false;
    if ($writeOk && is_file($userIniPath)) {
        $mode = @fileperms($userIniPath);
        if ($mode !== false) {
            @chmod($temporaryFile, $mode & 0777);
        }
    }
    if ($writeOk && @rename($temporaryFile, $userIniPath)) {
        $repairApplied = true;
    } else {
        @unlink($temporaryFile);
        $repairError = 'PHP-FPM tidak dapat memperbarui public/.user.ini. Periksa izin tulis atau atribut immutable.';
    }
} elseif ($retryRequested) {
    $repairError = 'Konfigurasi .user.ini sudah diperbarui, tetapi PHP-FPM masih membatasi akses ke folder proyek. Kemungkinan open_basedir dikunci pada level pool/server atau perubahan belum diterapkan oleh PHP-FPM.';
} else {
    $repairError = 'PHP-FPM tidak memiliki izin menulis public/.user.ini. Pembatasan mungkin ditetapkan pada konfigurasi pool PHP-FPM.';
}

$cacheTtl = max(1, (int) ini_get('user_ini.cache_ttl'));
$waitSeconds = $cacheTtl + 2;
$retryUrl = strtok((string) ($_SERVER['REQUEST_URI'] ?? '/setup'), '?');
if ($retryUrl === false || $retryUrl === '') {
    $retryUrl = '/setup';
}
$retryUrl .= '?setup_preflight_retry=1';

http_response_code(503);
header('Content-Type: text/html; charset=UTF-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

$title = $retryRequested ? 'Konfigurasi PHP belum diterapkan' : 'Menyiapkan konfigurasi PHP';
$message = $retryRequested
    ? $repairError
    : ($repairApplied
        ? 'Sistem telah menambahkan folder utama aplikasi ke allow-list open_basedir pada public/.user.ini. Menunggu PHP-FPM membaca konfigurasi baru.'
        : $repairError);

echo '<!doctype html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">';
echo '<meta name="robots" content="noindex,nofollow"><title>' . htmlspecialchars($title, ENT_QUOTES, 'UTF-8') . '</title>';
echo '<style>body{margin:0;background:#f4f6fa;color:#172033;font:15px/1.6 system-ui,sans-serif;display:grid;min-height:100vh;place-items:center}.card{box-sizing:border-box;width:min(92%,620px);background:#fff;border:1px solid #e2e8f0;border-radius:16px;padding:28px;box-shadow:0 12px 36px #17203312}h1{font-size:22px;margin:0 0 12px}.muted{color:#64748b}.status{padding:14px;border-radius:10px;background:#eff6ff;color:#1e40af;margin:18px 0}.error{background:#fff7ed;color:#9a3412}.small{font-size:13px}.bar{height:6px;background:#e2e8f0;border-radius:9px;overflow:hidden}.bar span{display:block;height:100%;width:0;background:#2563eb;animation:load ' . (int) $waitSeconds . 's linear forwards}@keyframes load{to{width:100%}}</style></head><body><main class="card">';
echo '<h1>' . htmlspecialchars($title, ENT_QUOTES, 'UTF-8') . '</h1>';
echo '<p class="muted">Pemeriksaan awal dilakukan sebelum Composer dan CodeIgniter dimuat agar wizard instalasi tetap dapat dibuka.</p>';
echo '<div class="status' . ($retryRequested || ! $repairApplied ? ' error' : '') . '">' . htmlspecialchars($message, ENT_QUOTES, 'UTF-8') . '</div>';

if (! $retryRequested && $repairApplied) {
    echo '<p>Halaman akan memeriksa ulang secara otomatis setelah cache konfigurasi PHP (' . $waitSeconds . ' detik).</p><div class="bar"><span></span></div>';
    echo '<p class="small muted">Jangan tutup halaman ini. Jika PHP-FPM menerapkan perubahan, wizard setup akan terbuka otomatis.</p>';
    echo '<script>setTimeout(function(){location.href=' . json_encode($retryUrl) . ';},' . ($waitSeconds * 1000) . ');</script>';
} else {
    $domain = preg_replace('/[^A-Za-z0-9.-]/', '', (string) ($_SERVER['HTTP_HOST'] ?? ''));
    $helper = $projectRoot . 'scripts/configure-aapanel-nginx.sh';
    $command = 'bash ' . $helper . ' ' . ($domain !== '' ? $domain : 'DOMAIN-ANDA');
    echo '<p>PHP-FPM tidak dapat memperbaiki file ini sendiri. Pada aaPanel, buka Terminal sebagai root lalu jalankan perintah berikut satu kali untuk mengatur Document Root, rewrite Nginx, dan open_basedir sekaligus:</p>';
    echo '<pre style="white-space:pre-wrap;overflow-wrap:anywhere;background:#0f172a;color:#e2e8f0;padding:14px;border-radius:10px">' . htmlspecialchars($command, ENT_QUOTES, 'UTF-8') . '</pre>';
    echo '<p>Setelah perintah berhasil, tunggu beberapa detik lalu buka kembali <strong>/setup</strong>. Jangan menghapus atribut immutable atau mengedit pool PHP-FPM secara manual; helper resmi akan memperbarui .user.ini sebagai root dan memvalidasi Nginx.</p>';
    echo '<p class="small muted">Folder proyek: ' . htmlspecialchars($projectRoot, ENT_QUOTES, 'UTF-8') . '</p>';
}
echo '</main></body></html>';
exit;
