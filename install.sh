#!/usr/bin/env bash
set -Eeuo pipefail

APP_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
cd "$APP_DIR"

GREEN='\033[0;32m'; YELLOW='\033[1;33m'; RED='\033[0;31m'; NC='\033[0m'
info(){ echo -e "${GREEN}[INFO]${NC} $*"; }
warn(){ echo -e "${YELLOW}[PERINGATAN]${NC} $*"; }
die(){ echo -e "${RED}[ERROR]${NC} $*" >&2; exit 1; }
ask(){ local prompt="$1" default="${2:-}" value; if [[ -n "$default" ]]; then read -r -p "$prompt [$default]: " value; echo "${value:-$default}"; else read -r -p "$prompt: " value; echo "$value"; fi; }
ask_secret(){ local prompt="$1" value; read -r -s -p "$prompt: " value; echo; REPLY="$value"; }
env_quote(){ local value="$1"; value="${value//\\/\\\\}"; value="${value//\'/\\\'}"; printf "'%s'" "$value"; }

[[ $EUID -eq 0 ]] || die "Jalankan sebagai root agar dapat memeriksa konfigurasi server dan permission."
[[ -f composer.json && -f spark && -d app && -d public ]] || die "Jalankan script dari root repository Customer Portal."

# Pastikan template exception CodeIgniter tersedia sebelum proses instalasi.
# Tanpa file ini, error asli akan tertutup oleh pesan "The error view files were not found".
required_error_views=(
  "app/Views/errors/cli/error_404.php"
  "app/Views/errors/cli/error_exception.php"
  "app/Views/errors/cli/production.php"
  "app/Views/errors/html/error_400.php"
  "app/Views/errors/html/error_404.php"
  "app/Views/errors/html/error_exception.php"
  "app/Views/errors/html/production.php"
  "app/Views/errors/html/debug.css"
  "app/Views/errors/html/debug.js"
)
# Pulihkan template yang tidak sengaja terhapus dari working tree Git.
# File yang sudah ada tidak disentuh agar template kustom tetap dipertahankan.
if command -v git >/dev/null 2>&1 && git -C "$APP_DIR" rev-parse --is-inside-work-tree >/dev/null 2>&1; then
  for view_file in "${required_error_views[@]}"; do
    if [[ ! -s "$APP_DIR/$view_file" ]] && git -C "$APP_DIR" cat-file -e "HEAD:$view_file" 2>/dev/null; then
      mkdir -p "$APP_DIR/$(dirname "$view_file")"
      git -C "$APP_DIR" show "HEAD:$view_file" > "$APP_DIR/$view_file"
      info "Memulihkan template error: $view_file"
    fi
  done
fi

missing_error_views=()
for view_file in "${required_error_views[@]}"; do
  [[ -s "$APP_DIR/$view_file" ]] || missing_error_views+=("$view_file")
done
if (( ${#missing_error_views[@]} > 0 )); then
  printf '[ERROR] Template error CodeIgniter tidak lengkap:\n' >&2
  printf ' - %s\n' "${missing_error_views[@]}" >&2
  die "File aplikasi tidak lengkap. Unduh ulang repository Customer Portal sebelum instalasi."
fi
if [[ -e .env ]]; then
  warn "File .env sudah ada. Installer akan membuat salinan cadangan sebelum menulis konfigurasi baru."
fi

PHP_BIN="${PHP_BIN:-}"
if [[ -z "$PHP_BIN" ]]; then
  for candidate in /www/server/php/*/bin/php; do
    if [[ -x "$candidate" ]]; then PHP_BIN="$candidate"; fi
  done
fi
PHP_BIN="${PHP_BIN:-$(command -v php || true)}"
[[ -n "$PHP_BIN" && -x "$PHP_BIN" ]] || die "PHP CLI tidak ditemukan. Install PHP 8.3+ di aaPanel atau set PHP_BIN=/path/ke/php."
PHP_VERSION="$("$PHP_BIN" -r 'echo PHP_VERSION;')"
"$PHP_BIN" -r 'exit(version_compare(PHP_VERSION, "8.3.0", ">=") ? 0 : 1);' || die "PHP minimal 8.3 diperlukan. PHP terdeteksi: $PHP_VERSION"
info "PHP CLI: $PHP_BIN ($PHP_VERSION)"

# Deteksi lingkungan: aaPanel memakai PHP terpisah di /www/server/php/<versi>,
# sedangkan Ubuntu/Debian biasa umumnya memakai PHP dari APT.
AAPANEL_PHP=0
if [[ "$PHP_BIN" == /www/server/php/*/bin/php ]]; then
  AAPANEL_PHP=1
fi
PHP_MM="$("$PHP_BIN" -r 'echo PHP_MAJOR_VERSION.".".PHP_MINOR_VERSION;')"
info "Lingkungan PHP: $([[ "$AAPANEL_PHP" -eq 1 ]] && echo aaPanel || echo Ubuntu/Debian/system)"
info "Memeriksa ekstensi PHP yang diperlukan..."

required_extensions=(ctype curl fileinfo intl json mbstring mysqli openssl)
missing_extensions=()
for ext in "${required_extensions[@]}"; do
  if ! "$PHP_BIN" -r "exit(extension_loaded('$ext') ? 0 : 1);" 2>/dev/null; then
    missing_extensions+=("$ext")
  else
    info "Ekstensi PHP $ext: OK"
  fi
done

if (( ${#missing_extensions[@]} > 0 )); then
  warn "Ekstensi PHP belum aktif: ${missing_extensions[*]}"
  if [[ "$AAPANEL_PHP" -eq 0 ]]; then
    # Pada instalasi Ubuntu/Debian standar, pasang paket yang cocok dengan
    # versi PHP aktif. Beberapa ekstensi (ctype/fileinfo/json/openssl) biasanya
    # sudah dikompilasi sebagai core; hanya paket modular yang dipetakan di sini.
    command -v apt-get >/dev/null 2>&1 || die "Ekstensi PHP belum lengkap dan APT tidak tersedia. Pasang ekstensi untuk PHP $PHP_MM secara manual."
    info "Memasang ekstensi PHP untuk PHP $PHP_MM melalui APT..."
    apt-get update
    apt_packages=()
    for ext in "${missing_extensions[@]}"; do
      case "$ext" in
        curl) package_suffix="curl" ;;
        intl) package_suffix="intl" ;;
        mbstring) package_suffix="mbstring" ;;
        mysqli) package_suffix="mysql" ;;
        ctype|fileinfo|json|openssl) continue ;;
        *) continue ;;
      esac
      versioned_package="php$PHP_MM-$package_suffix"
      generic_package="php-$package_suffix"
      if apt-cache show "$versioned_package" 2>/dev/null | grep -q '^Package:'; then
        apt_packages+=("$versioned_package")
      elif apt-cache show "$generic_package" 2>/dev/null | grep -q '^Package:'; then
        apt_packages+=("$generic_package")
      else
        die "Paket APT untuk ekstensi '$ext' tidak ditemukan (PHP $PHP_MM). Periksa repository PHP/OS."
      fi
    done
    if (( ${#apt_packages[@]} > 0 )); then
      # Hilangkan duplikasi tanpa mengubah urutan.
      mapfile -t apt_packages < <(printf '%s\n' "${apt_packages[@]}" | awk '!seen[$0]++')
      DEBIAN_FRONTEND=noninteractive apt-get install -y "${apt_packages[@]}"
    fi
    missing_after_install=()
    for ext in "${required_extensions[@]}"; do
      if ! "$PHP_BIN" -r "exit(extension_loaded('$ext') ? 0 : 1);" 2>/dev/null; then
        missing_after_install+=("$ext")
      else
        info "Ekstensi PHP $ext: OK"
      fi
    done
    (( ${#missing_after_install[@]} == 0 )) || die "Ekstensi masih belum aktif setelah pemasangan APT: ${missing_after_install[*]}. Pastikan PHP CLI dan PHP-FPM memakai versi yang sama."
  else
    # aaPanel memiliki PHP build dan ABI sendiri. Jangan memasang paket APT
    # php-<ext> karena paket tersebut untuk PHP sistem, bukan PHP aaPanel.
    PHP_PREFIX="$(dirname "$(dirname "$PHP_BIN")")"
    PHP_EXT_DIR="$("$PHP_BIN" -r 'echo ini_get("extension_dir");')"
    ini_files=()
    [[ -f "$PHP_PREFIX/etc/php.ini" ]] && ini_files+=("$PHP_PREFIX/etc/php.ini")
    [[ -f "$PHP_PREFIX/etc/php-cli.ini" ]] && ini_files+=("$PHP_PREFIX/etc/php-cli.ini")
    [[ -f "$PHP_PREFIX/etc/php-fpm.conf" ]] || true

    for ext in "${missing_extensions[@]}"; do
      so_file="$PHP_EXT_DIR/$ext.so"
      if [[ -s "$so_file" ]]; then
        for ini_file in "${ini_files[@]}"; do
          if ! grep -Eq "^[[:space:]]*(zend_)?extension[[:space:]]*=[[:space:]]*['\"]?([^'\"]*/)?$ext\.so['\"]?[[:space:]]*(;.*)?$" "$ini_file"; then
            printf '\n; Added by Customer Portal installer\nextension=%s.so\n' "$ext" >> "$ini_file"
            info "Mengaktifkan $ext pada $ini_file"
          fi
        done
      else
        die "Ekstensi '$ext' tidak tersedia pada PHP aaPanel $PHP_MM (file tidak ditemukan: $so_file). Installer tidak akan memasang paket APT yang salah atau rebuild PHP aaPanel secara paksa. Buka aaPanel > App Store > Installed > PHP $PHP_MM > Install extensions, pasang: $ext, lalu jalankan ulang bash install.sh."
      fi
    done

    # Uji ulang setelah mengaktifkan modul pada konfigurasi PHP aaPanel.
    missing_after_enable=()
    for ext in "${required_extensions[@]}"; do
      if ! "$PHP_BIN" -r "exit(extension_loaded('$ext') ? 0 : 1);" 2>/dev/null; then
        missing_after_enable+=("$ext")
      else
        info "Ekstensi PHP $ext: OK"
      fi
    done
    (( ${#missing_after_enable[@]} == 0 )) || die "Ekstensi PHP aaPanel masih belum aktif: ${missing_after_enable[*]}. Periksa php.ini/php-cli.ini dan restart PHP-FPM dari aaPanel."
  fi
fi

# Peringatan konfigurasi PHP ganda bersifat nonfatal; jangan mengubah php.ini server otomatis.
if "$PHP_BIN" -r 'exit(0);' 2> >(grep -qi 'already loaded' && warn "PHP CLI memuat ekstensi lebih dari sekali. Periksa file php.ini tambahan; instalasi tetap dapat dilanjutkan." || true); then :; fi

# Paksa Composer memakai PHP aaPanel yang sudah dipilih di atas. Pada aaPanel,
# shebang /usr/bin/env php sering menunjuk ke PHP sistem yang berbeda/tidak ada.
COMPOSER_BIN="${COMPOSER_BIN:-$(command -v composer || true)}"
if [[ -z "$COMPOSER_BIN" && -x "$(dirname "$PHP_BIN")/composer" ]]; then
  COMPOSER_BIN="$(dirname "$PHP_BIN")/composer"
fi

# Composer memerlukan putenv(). Pada sebagian instalasi aaPanel, fungsi ini
# masuk disable_functions untuk PHP CLI. Jangan ubah php.ini global atau PHP-FPM:
# buka hanya putenv untuk proses Composer ini, sambil mempertahankan daftar fungsi
# lain yang dinonaktifkan. Proses PHP aplikasi tetap memakai konfigurasi aslinya.
COMPOSER_DISABLE_FUNCTIONS=""
if ! "$PHP_BIN" -r 'exit(function_exists("putenv") ? 0 : 1);' 2>/dev/null; then
  COMPOSER_DISABLE_FUNCTIONS="$("$PHP_BIN" -r '
    $disabled = array_filter(array_map("trim", explode(",", (string) ini_get("disable_functions"))));
    $disabled = array_values(array_filter($disabled, static fn ($name) => strcasecmp($name, "putenv") !== 0));
    echo implode(",", $disabled);
  ' 2>/dev/null)" || die "Tidak dapat membaca konfigurasi disable_functions PHP."
  if ! "$PHP_BIN" -d "disable_functions=$COMPOSER_DISABLE_FUNCTIONS" -r 'exit(function_exists("putenv") ? 0 : 1);' 2>/dev/null; then
    die "Composer membutuhkan putenv(), tetapi PHP CLI tidak dapat mengaktifkannya hanya untuk proses Composer. Periksa konfigurasi PHP aaPanel."
  fi
  warn "Fungsi putenv() dinonaktifkan pada PHP CLI. Installer hanya mengaktifkannya untuk proses Composer; php.ini global dan PHP-FPM tidak diubah."
fi

# Composer lama (mis. 2.0.x) menghasilkan banyak Deprecated pada PHP 8.4.
# Jangan bergantung pada Composer global aaPanel: bila tidak ada/terlalu lama,
# unduh PHAR stable resmi ke /tmp dan jalankan dengan PHP_BIN yang sudah dipilih.
composer_run() {
  COMPOSER_ALLOW_SUPERUSER=1 "$PHP_BIN" -d "disable_functions=$COMPOSER_DISABLE_FUNCTIONS" -d error_reporting=8191 -d display_errors=stderr "$COMPOSER_BIN" "$@"
}

COMPOSER_MIN_VERSION="2.8.2"
COMPOSER_VERSION=""
COMPOSER_TMP=""
trap '[[ -z "${COMPOSER_TMP:-}" ]] || rm -f "$COMPOSER_TMP"' EXIT
if [[ -n "$COMPOSER_BIN" && -f "$COMPOSER_BIN" ]]; then
  COMPOSER_VERSION_OUTPUT="$(composer_run --version --no-ansi 2>&1 || true)"
  COMPOSER_VERSION="$(printf '%s\n' "$COMPOSER_VERSION_OUTPUT" | sed -nE 's/^Composer version ([0-9]+\.[0-9]+\.[0-9]+).*/\1/p' | head -n 1)"
fi

if [[ -z "$COMPOSER_VERSION" ]] || ! "$PHP_BIN" -r 'exit(version_compare($argv[1], $argv[2], ">=") ? 0 : 1);' "$COMPOSER_VERSION" "$COMPOSER_MIN_VERSION"; then
  if [[ -z "$COMPOSER_VERSION" ]]; then
    warn "Composer belum tersedia atau tidak dapat dijalankan. Mengunduh Composer stable resmi..."
  else
    warn "Composer $COMPOSER_VERSION terlalu lama untuk PHP $PHP_VERSION. Mengunduh Composer stable resmi..."
  fi

  COMPOSER_TMP="$(mktemp /tmp/customer-portal-composer.XXXXXX.phar)"
  if ! "$PHP_BIN" -r '
    $url = "https://getcomposer.org/download/latest-stable/composer.phar";
    $path = $argv[1];
    $out = fopen($path, "wb");
    if ($out === false) { fwrite(STDERR, "Tidak dapat membuat file Composer sementara.\n"); exit(1); }
    $ch = curl_init($url);
    curl_setopt_array($ch, [
      CURLOPT_FILE => $out,
      CURLOPT_FOLLOWLOCATION => true,
      CURLOPT_MAXREDIRS => 5,
      CURLOPT_CONNECTTIMEOUT => 20,
      CURLOPT_TIMEOUT => 180,
      CURLOPT_FAILONERROR => true,
      CURLOPT_SSL_VERIFYPEER => true,
      CURLOPT_SSL_VERIFYHOST => 2,
      CURLOPT_USERAGENT => "CustomerPortal-Installer",
    ]);
    $ok = curl_exec($ch);
    $http = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    $error = curl_error($ch);
    curl_close($ch);
    fclose($out);
    if (!$ok || $http !== 200 || !is_file($path) || filesize($path) < 100000) {
      @unlink($path);
      fwrite(STDERR, "Unduhan Composer gagal (HTTP {$http}): {$error}\\n");
      exit(1);
    }

    // Verifikasi PHAR dengan checksum SHA-256 resmi dari domain Composer.
    $check = curl_init("https://getcomposer.org/download/latest-stable/composer.phar.sha256");
    curl_setopt_array($check, [
      CURLOPT_RETURNTRANSFER => true,
      CURLOPT_FOLLOWLOCATION => true,
      CURLOPT_CONNECTTIMEOUT => 20,
      CURLOPT_TIMEOUT => 30,
      CURLOPT_FAILONERROR => true,
      CURLOPT_SSL_VERIFYPEER => true,
      CURLOPT_SSL_VERIFYHOST => 2,
      CURLOPT_USERAGENT => "CustomerPortal-Installer",
    ]);
    $expected = curl_exec($check);
    $checkHttp = (int) curl_getinfo($check, CURLINFO_RESPONSE_CODE);
    $checkError = curl_error($check);
    curl_close($check);
    $expected = is_string($expected) ? strtolower(trim($expected)) : "";
    $actual = hash_file("sha256", $path);
    if ($checkHttp !== 200 || !preg_match("/^[a-f0-9]{64}$/", $expected) || !is_string($actual) || !hash_equals($expected, strtolower($actual))) {
      @unlink($path);
      fwrite(STDERR, "Verifikasi SHA-256 Composer gagal (HTTP {$checkHttp}): {$checkError}\\n");
      exit(1);
    }
  ' "$COMPOSER_TMP"; then
    rm -f "$COMPOSER_TMP"
    die "Tidak dapat mengunduh Composer stable dari getcomposer.org. Periksa DNS, koneksi internet, dan sertifikat SSL server."
  fi

  COMPOSER_BIN="$COMPOSER_TMP"
  COMPOSER_VERSION_OUTPUT="$(composer_run --version --no-ansi 2>&1)" || {
    rm -f "$COMPOSER_TMP"
    die "Composer PHAR hasil unduhan tidak dapat dijalankan: $COMPOSER_VERSION_OUTPUT"
  }
  COMPOSER_VERSION="$(printf '%s\n' "$COMPOSER_VERSION_OUTPUT" | sed -nE 's/^Composer version ([0-9]+\.[0-9]+\.[0-9]+).*/\1/p' | head -n 1)"
  [[ -n "$COMPOSER_VERSION" ]] || { rm -f "$COMPOSER_TMP"; die "Versi Composer hasil unduhan tidak dapat dikenali."; }
  "$PHP_BIN" -r 'exit(version_compare($argv[1], $argv[2], ">=") ? 0 : 1);' "$COMPOSER_VERSION" "$COMPOSER_MIN_VERSION" || {
    rm -f "$COMPOSER_TMP"
    die "Composer hasil unduhan ($COMPOSER_VERSION) masih di bawah versi minimum $COMPOSER_MIN_VERSION."
  }
fi

info "Composer siap: $COMPOSER_VERSION (dijalankan dengan PHP $PHP_VERSION)"

echo
echo "=== KONFIGURASI CUSTOMER PORTAL ==="
DOMAIN="$(ask "Domain aplikasi (contoh sub.domainanda.com)")"
[[ "$DOMAIN" =~ ^[A-Za-z0-9.-]+$ ]] || die "Format domain tidak valid."
DOMAIN="${DOMAIN,,}"
BASE_URL="https://$DOMAIN/"

echo
info "Tentukan URL rahasia untuk halaman login admin."
ADMIN_LOGIN_PATH_DEFAULT="$("$PHP_BIN" -r 'echo "panel-" . bin2hex(random_bytes(8));')"
ADMIN_LOGIN_PATH="$(ask "Kode URL login admin (tanpa slash), simpan baik-baik" "$ADMIN_LOGIN_PATH_DEFAULT")"
[[ "$ADMIN_LOGIN_PATH" =~ ^[A-Za-z0-9_-]{12,64}$ ]] || die "Kode URL login harus 12-64 karakter dan hanya berisi huruf, angka, _ atau -."
[[ "$ADMIN_LOGIN_PATH" != "admin" && "$ADMIN_LOGIN_PATH" != "admin-login" ]] || die "Kode URL tidak boleh menggunakan path standar."

DB_HOST="$(ask "Database host" "localhost")"
DB_PORT="$(ask "Database port" "3306")"
DB_NAME="$(ask "Nama database")"
DB_USER="$(ask "Username database")"
ask_secret "Password database"; DB_PASS="$REPLY"
[[ "$DB_PORT" =~ ^[0-9]{1,5}$ ]] && (( DB_PORT >= 1 && DB_PORT <= 65535 )) || die "Port database harus berupa angka antara 1 dan 65535."
[[ -n "$DB_HOST" && -n "$DB_NAME" && -n "$DB_USER" && -n "$DB_PASS" ]] || die "Host, nama database, username, dan password wajib diisi."

# Validasi kredensial memakai mysqli dari PHP yang sama dengan migrasi.
# Jangan membuat .env sebelum validasi berhasil, agar instalasi gagal dapat diulang dengan aman.
DB_OK=0
for attempt in 1 2 3; do
  if DB_CHECK_HOST="$DB_HOST" DB_CHECK_PORT="$DB_PORT" DB_CHECK_NAME="$DB_NAME" DB_CHECK_USER="$DB_USER" DB_CHECK_PASS="$DB_PASS" "$PHP_BIN" -r '
mysqli_report(MYSQLI_REPORT_OFF);
$h=getenv("DB_CHECK_HOST"); $port=(int)getenv("DB_CHECK_PORT"); $n=getenv("DB_CHECK_NAME"); $u=getenv("DB_CHECK_USER"); $p=getenv("DB_CHECK_PASS");
$m=@new mysqli($h,$u,$p,$n,$port);
if ($m->connect_errno) { fwrite(STDERR, "Koneksi ditolak oleh MySQL (kode ".$m->connect_errno."). Periksa host, user, password, port, dan hak akses.\n"); exit(1); }
if (!$m->query("SELECT 1")) { fwrite(STDERR, "Login berhasil tetapi query uji gagal.\n"); exit(1); }
$m->close();
echo "Koneksi database berhasil melalui PHP CLI.\n";
'; then
    DB_OK=1
    break
  fi

  if [[ "$attempt" -lt 3 ]]; then
    warn "Validasi database gagal (percobaan $attempt dari 3). .env belum dibuat."
    DB_HOST="$(ask "Database host" "$DB_HOST")"
    DB_PORT="$(ask "Database port" "$DB_PORT")"
    [[ "$DB_PORT" =~ ^[0-9]{1,5}$ ]] && (( DB_PORT >= 1 && DB_PORT <= 65535 )) || die "Port database harus berupa angka antara 1 dan 65535."
    DB_NAME="$(ask "Nama database" "$DB_NAME")"
    DB_USER="$(ask "Username database" "$DB_USER")"
    ask_secret "Masukkan ulang password database"; DB_PASS="$REPLY"
    [[ -n "$DB_HOST" && -n "$DB_NAME" && -n "$DB_USER" && -n "$DB_PASS" ]] || die "Seluruh konfigurasi database wajib diisi."
  fi
done
[[ "$DB_OK" -eq 1 ]] || die "Koneksi database belum berhasil setelah 3 percobaan. Perbaiki kredensial/hak akses, lalu jalankan ulang installer."

echo
info "Konfigurasi WhatsApp Gateway diperlukan untuk OTP login superadmin pertama. Saran saya menggunakan gowa"
GOWA_BASE_URL="$(ask "URL GOWA (contoh https://wa.domainanda.com)")"
GOWA_BASE_URL="${GOWA_BASE_URL%/}"
GOWA_USERNAME="$(ask "Username Basic Auth GOWA")"
ask_secret "Password Basic Auth GOWA"; GOWA_PASSWORD="$REPLY"
GOWA_DEVICE_ID="$(ask "ID device GOWA yang sudah login")"
[[ -n "$GOWA_BASE_URL" && -n "$GOWA_USERNAME" && -n "$GOWA_PASSWORD" && -n "$GOWA_DEVICE_ID" ]] || die "URL, username, password, dan device ID GOWA wajib diisi agar OTP admin dapat dikirim."
[[ "$GOWA_USERNAME" != *:* ]] || die "Username GOWA tidak boleh mengandung tanda titik dua."
[[ "$GOWA_DEVICE_ID" =~ ^[A-Za-z0-9._-]{1,64}$ ]] || die "Format ID device GOWA tidak valid."
"$PHP_BIN" -r '$u=parse_url($argv[1]); exit(is_array($u) && in_array(strtolower($u["scheme"] ?? ""), ["http", "https"], true) && !empty($u["host"]) ? 0 : 1);' "$GOWA_BASE_URL" || die "URL GOWA harus menggunakan HTTP/HTTPS dan memiliki hostname yang valid."
info "Memverifikasi koneksi dan status device WhatsApp GOWA..."
GOWA_CHECK_URL="$GOWA_BASE_URL" GOWA_CHECK_USER="$GOWA_USERNAME" GOWA_CHECK_PASS="$GOWA_PASSWORD" GOWA_CHECK_DEVICE="$GOWA_DEVICE_ID" "$PHP_BIN" -r '
$base = rtrim((string) getenv("GOWA_CHECK_URL"), "/");
$device = (string) getenv("GOWA_CHECK_DEVICE");
$url = $base . "/devices/" . rawurlencode($device) . "/status";
$ch = curl_init($url);
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_HTTPGET => true,
    CURLOPT_CONNECTTIMEOUT => 8,
    CURLOPT_TIMEOUT => 15,
    CURLOPT_USERPWD => (string) getenv("GOWA_CHECK_USER") . ":" . (string) getenv("GOWA_CHECK_PASS"),
    CURLOPT_HTTPAUTH => CURLAUTH_BASIC,
    CURLOPT_HTTPHEADER => ["Accept: application/json", "X-Device-Id: " . $device],
]);
$body = curl_exec($ch);
$http = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
curl_close($ch);
$data = is_string($body) ? json_decode($body, true) : null;
$status = is_array($data) && is_array($data["results"] ?? null) ? $data["results"] : $data;
$loggedIn = is_array($status) && filter_var($status["is_logged_in"] ?? false, FILTER_VALIDATE_BOOLEAN);
if (!is_string($body) || $http < 200 || $http >= 300 || !is_array($data) || !$loggedIn) {
    fwrite(STDERR, "GOWA tidak dapat diverifikasi atau device belum login (HTTP " . $http . "). Pastikan URL, Basic Auth, dan device ID benar serta sesi WhatsApp sudah login.\n");
    exit(1);
}
echo "GOWA device aktif dan sudah login.\n";
' || die "GOWA wajib aktif sebelum login superadmin pertama. Perbaiki konfigurasi GOWA lalu jalankan ulang installer."

# Simpan konfigurasi sebelumnya agar instalasi ulang setelah kegagalan tetap aman.
# Backup dibuat hanya setelah seluruh input dan koneksi DB/GOWA tervalidasi.
if [[ -e "$APP_DIR/.env" ]]; then
  ENV_BACKUP="$APP_DIR/.env.backup.$(date +%Y%m%d%H%M%S)"
  cp -a "$APP_DIR/.env" "$ENV_BACKUP"
  info "Konfigurasi .env sebelumnya dicadangkan ke: $ENV_BACKUP"
fi

ENC_KEY="$("$PHP_BIN" -r 'echo bin2hex(random_bytes(16));')"
{
  echo "CI_ENVIRONMENT = production"
  echo "app.baseURL = $(env_quote "$BASE_URL")"
  echo "app.forceGlobalSecureRequests = true"
  echo "admin.loginPath = $(env_quote "$ADMIN_LOGIN_PATH")"
  echo "encryption.key = $(env_quote "$ENC_KEY")"
  echo "database.default.hostname = $(env_quote "$DB_HOST")"
  echo "database.default.database = $(env_quote "$DB_NAME")"
  echo "database.default.username = $(env_quote "$DB_USER")"
  echo "database.default.password = $(env_quote "$DB_PASS")"
  echo "database.default.DBDriver = MySQLi"
  echo "database.default.port = $DB_PORT"
  echo "gowa.baseURL = $(env_quote "$GOWA_BASE_URL")"
  echo "gowa.username = $(env_quote "$GOWA_USERNAME")"
  echo "gowa.password = $(env_quote "$GOWA_PASSWORD")"
  echo "gowa.deviceId = $(env_quote "$GOWA_DEVICE_ID")"
} > .env
# PHP-FPM aaPanel umumnya berjalan sebagai user/group www. Pastikan .env
# dapat dibaca worker PHP tanpa membuka file ke seluruh user server.
if getent group www >/dev/null 2>&1; then
  chgrp www .env
  chmod 640 .env
  if id www >/dev/null 2>&1; then
    su -s /bin/sh www -c "test -r '$APP_DIR/.env'" || die "User www tidak dapat membaca .env. Periksa permission direktori aplikasi."
  fi
else
  warn "Group www tidak ditemukan; .env diberi permission 644 agar PHP-FPM dapat membacanya. Pastikan akses shell server dibatasi."
  chmod 644 .env
fi
info "File .env dibuat setelah koneksi database terverifikasi. Kredensial tidak ditampilkan."

# Hindari Git 'dubious ownership' hanya untuk proses installer ini; tidak mengubah ownership folder.
if git -C "$APP_DIR" rev-parse --is-inside-work-tree >/dev/null 2>&1; then
  GIT_CONFIG_COUNT="${GIT_CONFIG_COUNT:-0}"
  export "GIT_CONFIG_KEY_${GIT_CONFIG_COUNT}=safe.directory"
  export "GIT_CONFIG_VALUE_${GIT_CONFIG_COUNT}=$APP_DIR"
  export GIT_CONFIG_COUNT="$((GIT_CONFIG_COUNT + 1))"
fi

info "Memasang dependency Composer menggunakan PHP $PHP_VERSION..."
composer_run install --no-interaction --no-dev --prefer-dist --optimize-autoloader --no-scripts --working-dir="$APP_DIR"
info "Memastikan CodeIgniter kompatibel dengan konfigurasi PHP server..."
"$PHP_BIN" "$APP_DIR/scripts/patch-codeigniter-dotenv.php"

info "Menyiapkan writable dan upload directory..."
mkdir -p writable/cache writable/logs writable/session writable/uploads public/uploads
if id www >/dev/null 2>&1 && getent group www >/dev/null 2>&1; then
  chown -R www:www writable public/uploads
  find writable public/uploads -type d -exec chmod 775 {} +
  find writable public/uploads -type f -exec chmod 664 {} +
else
  warn "User/group www tidak ditemukan. Atur ownership writable dan public/uploads ke user PHP-FPM aaPanel secara manual."
  find writable public/uploads -type d -exec chmod 775 {} +
  find writable public/uploads -type f -exec chmod 664 {} +
fi

info "Memperbaiki open_basedir untuk PHP-FPM aaPanel..."
USER_INI="$APP_DIR/public/.user.ini"
mkdir -p "$APP_DIR/public"

# aaPanel kadang memberi atribut immutable pada .user.ini. Lepas sementara
# agar installer dapat memperbaiki allow-list dengan aman.
if [[ -f "$USER_INI" ]]; then
  cp -a "$USER_INI" "$USER_INI.bak.$(date +%Y%m%d%H%M%S)"
  if command -v chattr >/dev/null 2>&1; then
    chattr -i "$USER_INI" 2>/dev/null || true
  fi
fi

# Hapus definisi lama (termasuk allow-list public/ saja), lalu tulis satu
# allow-list yang mencakup root aplikasi, vendor, .env, dan /tmp.
touch "$USER_INI"
if command -v chattr >/dev/null 2>&1; then
  chattr -i "$USER_INI" 2>/dev/null || true
fi
sed -i -E '/^[[:space:]]*open_basedir[[:space:]]*=/Id' "$USER_INI"
printf '\n; Customer Portal: allow the full application tree, not only /public\nopen_basedir=%s/:/tmp/\n' "$APP_DIR" >> "$USER_INI"
chmod 644 "$USER_INI"
EXPECTED_BASEDIR="$APP_DIR/:/tmp/"
grep -Fqx "open_basedir=$EXPECTED_BASEDIR" "$USER_INI" || die "Gagal menulis open_basedir pada $USER_INI"
if command -v chattr >/dev/null 2>&1; then
  chattr -i "$USER_INI" 2>/dev/null || true
fi
info "open_basedir disetel ke seluruh direktori aplikasi: $EXPECTED_BASEDIR"

# Pastikan file inti benar-benar dapat dibaca oleh worker aaPanel.
if id www >/dev/null 2>&1; then
  su -s /bin/sh www -c "test -r '$APP_DIR/.env' && test -r '$APP_DIR/vendor/autoload.php'" \
    || die "User www tidak dapat membaca .env atau vendor/autoload.php. Periksa permission direktori aplikasi."
fi

# Configure aaPanel Nginx vhost for CodeIgniter front-controller routing.
configure_aapanel_nginx() {
  local vhost="/www/server/panel/vhost/nginx/$DOMAIN.conf"
  local nginx_bin backup tmp
  [[ -d /www/server/panel/vhost/nginx ]] || { warn "Folder vhost aaPanel tidak ditemukan; lewati konfigurasi Nginx otomatis."; return 0; }
  [[ -f "$vhost" ]] || { warn "Vhost $vhost belum ditemukan. Buat website di aaPanel terlebih dahulu."; return 0; }
  nginx_bin="$(command -v nginx || true)"
  [[ -x /www/server/nginx/sbin/nginx ]] && nginx_bin="/www/server/nginx/sbin/nginx"
  [[ -n "$nginx_bin" && -x "$nginx_bin" ]] || { warn "Binary Nginx tidak ditemukan; konfigurasi vhost tidak diubah."; return 0; }

  backup="$vhost.backup-customer-portal-$(date +%Y%m%d%H%M%S)"
  tmp="$(mktemp)"
  cp -a "$vhost" "$backup"
  cp "$vhost" "$tmp"
  if ! grep -qE '^[[:space:]]*root[[:space:]]+[^;]+;' "$tmp"; then
    rm -f "$tmp"
    warn "Directive root tidak ditemukan. File asli aman; atur Document Root ke $APP_DIR/public."
    return 0
  fi
  sed -i -E "0,/^[[:space:]]*root[[:space:]]+[^;]+;/s|^[[:space:]]*root[[:space:]]+[^;]+;|    root $APP_DIR/public;|" "$tmp"

  if ! grep -qE 'try_files[^;]*index[.]php' "$tmp"; then
    if grep -qE 'location[[:space:]]+/[[:space:]]*[{]' "$tmp"; then
      sed -i -E '/location[[:space:]]+[/][[:space:]]*[{]/a\        try_files $uri $uri/ /index.php?$query_string;' "$tmp"
    else
      if [[ "$(tail -n 1 "$tmp" | tr -d '[:space:]')" != "}" ]]; then
        rm -f "$tmp"
        warn "Struktur akhir vhost tidak standar. File asli aman; aturan try_files perlu ditambahkan manual."
        return 0
      fi
      sed -i '$i\    location / {\n        try_files $uri $uri/ /index.php?$query_string;\n    }\n' "$tmp"
    fi
  fi

  cp "$tmp" "$vhost"
  rm -f "$tmp"
  if "$nginx_bin" -t; then
    "$nginx_bin" -s reload
    info "Vhost Nginx diperbarui: Document Root $APP_DIR/public dan rewrite CodeIgniter aktif."
    info "Backup konfigurasi: $backup"
  else
    cp -a "$backup" "$vhost"
    "$nginx_bin" -t || true
    warn "Validasi Nginx gagal. Konfigurasi asli dipulihkan dari backup."
  fi
}

configure_aapanel_nginx

# Pasang worker cron agar tombol update panel tidak bergantung pada exec()/proc_open() PHP-FPM.
if [[ -f "$APP_DIR/scripts/install-update-worker.sh" ]]; then
  info "Memasang worker update otomatis untuk tombol Pengaturan > App..."
  /bin/bash "$APP_DIR/scripts/install-update-worker.sh" || die "Worker update otomatis gagal dipasang. Instalasi dihentikan agar tombol update tidak tampil tanpa worker."
fi

info "Menjalankan migrasi database..."
MIGRATION_LOG="$(mktemp /tmp/customer-portal-migrate.XXXXXX.log)"
if ! "$PHP_BIN" spark migrate --no-interaction 2>&1 | tee "$MIGRATION_LOG"; then
  cat "$MIGRATION_LOG" >&2
  rm -f "$MIGRATION_LOG"
  die "Perintah migrasi database gagal. Periksa error di atas; installer dihentikan dan tidak akan menyatakan instalasi berhasil."
fi
if grep -Eq 'APPLICATION ERROR|CRITICAL[[:space:]]+-|Migration failed|Migrating:[[:space:]].*FAILED' "$MIGRATION_LOG"; then
  rm -f "$MIGRATION_LOG"
  die "CodeIgniter melaporkan error saat migrasi. Installer dihentikan; perbaiki error sebelum membuka halaman setup."
fi
rm -f "$MIGRATION_LOG"
info "Migrasi database berhasil. Akun superadmin dibuat melalui halaman setup web."

echo
info "Instalasi dasar selesai."
echo
echo "PENTING UNTUK aaPanel:"
echo "1. Installer mencoba mengatur Document Root dan rewrite Nginx aaPanel otomatis. Jika vhost belum ada, arahkan Document Root ke: $APP_DIR/public"
echo "2. Pastikan website memakai PHP 8.3+ yang sama dengan PHP CLI: $PHP_BIN"
echo "3. Pastikan PHP-FPM mengizinkan .user.ini (user_ini.filename tidak kosong)."
echo "4. Jika open_basedir masih hanya mengizinkan folder public, ubah pembatasan pada aaPanel."
echo "5. Reload PHP-FPM dari aaPanel agar konfigurasi baru terbaca."
echo "6. Aktifkan SSL dan pastikan DNS domain mengarah ke server ini."
echo "7. Pastikan URL https://$DOMAIN/ dan https://$DOMAIN/setup dapat dibuka sebelum membuat superadmin."
echo
"$PHP_BIN" -r 'require $argv[1]; echo "vendor/autoload.php OK".PHP_EOL;' "$APP_DIR/vendor/autoload.php" || die "Composer autoload gagal dibaca."
info "Selesai. Buka ${BASE_URL%/}/setup untuk registrasi superadmin pertama."
