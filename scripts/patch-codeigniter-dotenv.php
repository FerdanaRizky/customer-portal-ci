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
    echo "[INFO] CodeIgniter DotEnv sudah kompatibel dengan putenv yang dinonaktifkan.\\n";
} else {
    if (! str_contains($source, $original)) {
        fwrite(STDERR, "[ERROR] Pola DotEnv.php tidak dikenali; file vendor tidak diubah. Periksa versi CodeIgniter.\\n");
        exit(1);
    }

    $updated = str_replace($original, $patched, $source, $count);

    if ($count !== 1) {
        fwrite(STDERR, "[ERROR] Jumlah lokasi putenv tidak sesuai ({$count}); file vendor tidak diubah.\\n");
        exit(1);
    }

    if (file_put_contents($dotenvFile, $updated, LOCK_EX) === false) {
        fwrite(STDERR, "[ERROR] Gagal menyimpan patch DotEnv.php.\\n");
        exit(1);
    }

    $verify = file_get_contents($dotenvFile);

    if ($verify === false || ! str_contains($verify, $patched)) {
        fwrite(STDERR, "[ERROR] Verifikasi patch DotEnv gagal.\\n");
        exit(1);
    }
}

// Some aaPanel PHP CLI builds load PCNTL but disable individual PCNTL functions.
// CI4 4.7.6 checks only extension_loaded('pcntl') before calling these functions,
// which can cause a fatal error during migrations. Treat PCNTL as unavailable
// unless every function required by SignalTrait is callable.
$signalTraitFile = dirname(__DIR__) . '/vendor/codeigniter4/framework/system/CLI/SignalTrait.php';

if (is_file($signalTraitFile)) {
    $signalSource = file_get_contents($signalTraitFile);
    if ($signalSource === false) {
        fwrite(STDERR, "[ERROR] Tidak dapat membaca CodeIgniter SignalTrait.php.\\n");
        exit(1);
    }

    $signalOriginal = "self::\$isPcntlAvailable = extension_loaded('pcntl');";
    $signalPatched = "self::\$isPcntlAvailable = extension_loaded('pcntl')"
        . " && function_exists('pcntl_async_signals')"
        . " && function_exists('pcntl_signal')"
        . " && function_exists('pcntl_sigprocmask');";

    if (! str_contains($signalSource, $signalPatched)) {
        if (! str_contains($signalSource, $signalOriginal)) {
            fwrite(STDERR, "[ERROR] Pola SignalTrait.php tidak dikenali; file vendor tidak diubah.\\n");
            exit(1);
        }

        $signalUpdated = str_replace($signalOriginal, $signalPatched, $signalSource, $signalCount);
        if ($signalCount !== 1 || file_put_contents($signalTraitFile, $signalUpdated, LOCK_EX) === false) {
            fwrite(STDERR, "[ERROR] Gagal menerapkan patch kompatibilitas PCNTL.\\n");
            exit(1);
        }
    }

    $signalVerify = file_get_contents($signalTraitFile);
    if ($signalVerify === false || ! str_contains($signalVerify, $signalPatched)) {
        fwrite(STDERR, "[ERROR] Verifikasi patch PCNTL gagal.\\n");
        exit(1);
    }

    echo "[INFO] CodeIgniter SignalTrait kompatibel: fungsi PCNTL yang dinonaktifkan akan dilewati.\\n";
} else {
    fwrite(STDERR, "[ERROR] CodeIgniter SignalTrait.php tidak ditemukan: {$signalTraitFile}\\n");
    exit(1);
}

echo '[INFO] CodeIgniter DotEnv diperbaiki: putenv opsional, $_ENV dan $_SERVER tetap diisi.' . PHP_EOL;
