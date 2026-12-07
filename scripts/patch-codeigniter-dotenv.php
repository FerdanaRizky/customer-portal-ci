<?php

declare(strict_types=1);

/**
 * Make CodeIgniter 4 DotEnv compatible with PHP installations that disable
 * putenv(). CI4 still populates $_ENV and $_SERVER, so application config
 * remains available through the framework env() helper.
 */

$dotenvFile = dirname(__DIR__) . '/vendor/codeigniter4/framework/system/Config/DotEnv.php';

if (! is_file($dotenvFile)) {
    fwrite(STDERR, "[ERROR] CodeIgniter DotEnv.php tidak ditemukan: {$dotenvFile}\n");
    exit(1);
}

$source = file_get_contents($dotenvFile);

if ($source === false) {
    fwrite(STDERR, "[ERROR] Tidak dapat membaca CodeIgniter DotEnv.php.\n");
    exit(1);
}

$original = '            putenv("{$name}={$value}");';
$patched = "            if (function_exists('putenv')) {\n"
    . '                putenv("{$name}={$value}");' . "\n"
    . '            }';

if (str_contains($source, $patched)) {
    echo "[INFO] CodeIgniter DotEnv sudah kompatibel dengan putenv yang dinonaktifkan.\n";
    exit(0);
}

if (! str_contains($source, $original)) {
    fwrite(STDERR, "[ERROR] Pola DotEnv.php tidak dikenali; file vendor tidak diubah. Periksa versi CodeIgniter.\n");
    exit(1);
}

$updated = str_replace($original, $patched, $source, $count);

if ($count !== 1) {
    fwrite(STDERR, "[ERROR] Jumlah lokasi putenv tidak sesuai ({$count}); file vendor tidak diubah.\n");
    exit(1);
}

if (file_put_contents($dotenvFile, $updated, LOCK_EX) === false) {
    fwrite(STDERR, "[ERROR] Gagal menyimpan patch DotEnv.php.\n");
    exit(1);
}

$verify = file_get_contents($dotenvFile);

if ($verify === false || ! str_contains($verify, $patched)) {
    fwrite(STDERR, "[ERROR] Verifikasi patch DotEnv gagal.\n");
    exit(1);
}

echo '[INFO] CodeIgniter DotEnv diperbaiki: putenv opsional, $_ENV dan $_SERVER tetap diisi.' . PHP_EOL;
