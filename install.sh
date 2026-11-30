#!/usr/bin/env bash
set -Eeuo pipefail

APP_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
cd "$APP_DIR"

GREEN='\033[0;32m'; YELLOW='\033[1;33m'; RED='\033[0;31m'; NC='\033[0m'
info(){ echo -e "${GREEN}[INFO]${NC} $*"; }
warn(){ echo -e "${YELLOW}[PERINGATAN]${NC} $*"; }
die(){ echo -e "${RED}[ERROR]${NC} $*" >&2; exit 1; }
ask(){ local prompt="$1" default="${2:-}" value; if [[ -n "$default" ]]; then read -r -p "$prompt [$default]: " value; echo "${value:-$default}"; else read -r -p "$prompt: " value; echo "$value"; fi; }
ask_secret(){ local prompt="$1" value; read -r -s -p "$prompt: " value; echo; echo "$value"; }
env_quote(){ local value="$1"; value="${value//\\/\\\\}"; value="${value//\'/\\\'}"; printf "'%s'" "$value"; }

[[ $EUID -eq 0 ]] || die "Jalankan sebagai root agar dapat memeriksa konfigurasi server dan permission."
[[ -f composer.json && -f spark && -d app && -d public ]] || die "Jalankan script dari root repository Customer Portal (folder yang berisi composer.json dan spark)."
[[ ! -e .env ]] || { warn "File .env sudah ada. Installer tidak akan menimpanya."; die "Untuk keamanan, gunakan instalasi pada folder aplikasi baru atau konfigurasi .env secara manual."; }

PHP_BIN="${PHP_BIN:-$(command -v php || true)}"
if [[ -x /www/server/php/84/bin/php ]]; then PHP_BIN="${PHP_BIN:-/www/server/php/84/bin/php}"; fi
if [[ -z "$PHP_BIN" || ! -x "$PHP_BIN" ]]; then
  for candidate in /www/server/php/*/bin/php; do
    if [[ -x "$candidate" ]]; then PHP_BIN="$candidate"; break; fi
  done
fi
[[ -n "$PHP_BIN" && -x "$PHP_BIN" ]] || die "PHP CLI tidak ditemukan. Install PHP 8.1+ di aaPanel atau set PHP_BIN=/path/ke/php."
PHP_VERSION="$("$PHP_BIN" -r 'echo PHP_VERSION;')"
"$PHP_BIN" -r 'exit(version_compare(PHP_VERSION, "8.1.0", ">=") ? 0 : 1);' || die "PHP minimal 8.1 diperlukan. PHP terdeteksi: $PHP_VERSION"
info "PHP CLI: $PHP_BIN ($PHP_VERSION)"

for ext in curl fileinfo intl json mbstring mysqli openssl; do
  "$PHP_BIN" -r "exit(extension_loaded('$ext') ? 0 : 1);" || die "Ekstensi PHP '$ext' belum aktif pada PHP CLI $PHP_BIN."
done

COMPOSER_BIN="${COMPOSER_BIN:-$(command -v composer || true)}"
if [[ -z "$COMPOSER_BIN" && -x /www/server/php/84/bin/composer ]]; then COMPOSER_BIN="/www/server/php/84/bin/composer"; fi
[[ -n "$COMPOSER_BIN" ]] || die "Composer tidak ditemukan. Install Composer lalu jalankan ulang: bash install.sh"
"$COMPOSER_BIN" --version >/dev/null 2>&1 || die "Composer tidak dapat dijalankan."

echo
echo "=== KONFIGURASI CUSTOMER PORTAL ==="
DOMAIN="$(ask "Domain aplikasi (contoh portal.domainanda.com)")"
[[ "$DOMAIN" =~ ^[A-Za-z0-9.-]+$ ]] || die "Format domain tidak valid."
DOMAIN="${DOMAIN,,}"
BASE_URL="https://$DOMAIN/"

DB_HOST="$(ask "Database host" "localhost")"
DB_NAME="$(ask "Nama database")"
DB_USER="$(ask "Username database")"
DB_PASS="$(ask_secret "Password database")"
[[ -n "$DB_NAME" && -n "$DB_USER" && -n "$DB_PASS" ]] || die "Nama database, username, dan password wajib diisi."

ADMIN_USER="$(ask "Username superadmin awal" "admin")"
ADMIN_PASS="$(ask_secret "Password superadmin awal (minimal 12 karakter)")"
[[ ${#ADMIN_PASS} -ge 12 ]] || die "Password superadmin minimal 12 karakter."
ADMIN_PASS2="$(ask_secret "Ulangi password superadmin")"
[[ "$ADMIN_PASS" == "$ADMIN_PASS2" ]] || die "Konfirmasi password tidak sama."

GENIEACS_URL="$(ask "URL GenieACS NBI" "http://127.0.0.1:7557")"
GENIEACS_USER="$(ask "Username GenieACS (kosongkan jika tanpa autentikasi)")"
GENIEACS_PASS=""
if [[ -n "$GENIEACS_USER" ]]; then GENIEACS_PASS="$(ask_secret "Password GenieACS")"; fi
GOWA_URL="$(ask "URL GOWA" "https://wa.pesonawifi.my.id")"
GOWA_DEVICE="$(ask "GOWA Device ID" "billing")"
GOWA_USER="$(ask "Username Basic Auth GOWA (kosongkan jika tidak digunakan)")"
GOWA_PASS=""
if [[ -n "$GOWA_USER" ]]; then GOWA_PASS="$(ask_secret "Password Basic Auth GOWA")"; fi

ENC_KEY="$("$PHP_BIN" -r 'echo bin2hex(random_bytes(16));')"
{
  echo "CI_ENVIRONMENT = production"
  echo "app.baseURL = $(env_quote "$BASE_URL")"
  echo "app.forceGlobalSecureRequests = true"
  echo "encryption.key = $(env_quote "$ENC_KEY")"
  echo "database.default.hostname = $(env_quote "$DB_HOST")"
  echo "database.default.database = $(env_quote "$DB_NAME")"
  echo "database.default.username = $(env_quote "$DB_USER")"
  echo "database.default.password = $(env_quote "$DB_PASS")"
  echo "database.default.DBDriver = MySQLi"
  echo "database.default.port = 3306"
  echo
  echo "ADMIN_USERNAME = $(env_quote "$ADMIN_USER")"
  echo "ADMIN_PASSWORD = $(env_quote "$ADMIN_PASS")"
  echo
  echo "GENIEACS_URL = $(env_quote "$GENIEACS_URL")"
  echo "GENIEACS_USERNAME = $(env_quote "$GENIEACS_USER")"
  echo "GENIEACS_PASSWORD = $(env_quote "$GENIEACS_PASS")"
  echo
  echo "gowa.baseURL = $(env_quote "$GOWA_URL")"
  echo "gowa.deviceId = $(env_quote "$GOWA_DEVICE")"
  echo "gowa.username = $(env_quote "$GOWA_USER")"
  echo "gowa.password = $(env_quote "$GOWA_PASS")"
} > .env
chmod 640 .env
info "File .env dibuat. Kredensial tidak ditampilkan."

info "Memasang dependency Composer..."
"$COMPOSER_BIN" install --no-dev --optimize-autoloader --working-dir="$APP_DIR"

info "Menyiapkan writable directory..."
mkdir -p writable/cache writable/logs writable/session writable/uploads
chmod -R 775 writable

info "Memperbaiki open_basedir untuk PHP-FPM aaPanel..."
USER_INI="$APP_DIR/public/.user.ini"
mkdir -p "$APP_DIR/public"
if [[ -f "$USER_INI" ]]; then
  cp -a "$USER_INI" "$USER_INI.bak.$(date +%Y%m%d%H%M%S)"
  if grep -qE '^[[:space:]]*open_basedir[[:space:]]*=' "$USER_INI"; then
    sed -i -E "s|^[[:space:]]*open_basedir[[:space:]]*=.*|open_basedir=$APP_DIR/:/tmp/|" "$USER_INI"
  else
    printf '\nopen_basedir=%s/:/tmp/\n' "$APP_DIR" >> "$USER_INI"
  fi
else
  printf 'open_basedir=%s/:/tmp/\n' "$APP_DIR" > "$USER_INI"
fi

if ! grep -qF "open_basedir=$APP_DIR/:/tmp/" "$USER_INI"; then
  die "Gagal menulis open_basedir pada $USER_INI"
fi
chmod 644 "$USER_INI"

info "Memeriksa koneksi database..."
DB_CHECK_HOST="$DB_HOST" DB_CHECK_NAME="$DB_NAME" DB_CHECK_USER="$DB_USER" DB_CHECK_PASS="$DB_PASS" "$PHP_BIN" -r '
$h=getenv("DB_CHECK_HOST"); $n=getenv("DB_CHECK_NAME"); $u=getenv("DB_CHECK_USER"); $p=getenv("DB_CHECK_PASS");
$m=@new mysqli($h,$u,$p,$n);
if ($m->connect_errno) { fwrite(STDERR, "Koneksi database gagal: ".$m->connect_error.PHP_EOL); exit(1); }
echo "Koneksi database berhasil.".PHP_EOL; $m->close();
' || die "Periksa database, hak akses user, dan kredensial .env. Installer berhenti sebelum migrasi."

info "Menjalankan migrasi database..."
"$PHP_BIN" spark migrate --no-interaction

info "Membuat superadmin awal (Seeder aman jika username sudah ada)..."
"$PHP_BIN" spark db:seed PortalSeeder --no-interaction

echo
info "Instalasi dasar selesai."
echo
echo "PENTING UNTUK aaPanel:"
echo "1. Arahkan Document Root website ke: $APP_DIR/public"
echo "2. Pastikan website memakai PHP 8.1+ yang sama dengan PHP CLI: $PHP_BIN"
echo "3. Pastikan PHP-FPM mengizinkan .user.ini (user_ini.filename tidak kosong)."
echo "4. Jika open_basedir masih hanya mengizinkan folder public, hapus/ubah pembatasan open_basedir pada Website > Site directory / PHP configuration aaPanel."
echo "5. Reload PHP-FPM dari aaPanel agar konfigurasi baru terbaca (atau tunggu user_ini.cache_ttl)."
echo "6. Aktifkan SSL dan pastikan DNS domain mengarah ke server ini."
echo
echo "Uji autoload:"
if "$PHP_BIN" -r 'require $argv[1]; echo "vendor/autoload.php OK".PHP_EOL;' "$APP_DIR/vendor/autoload.php"; then
  info "Composer autoload dapat dibaca."
else
  die "Composer autoload gagal dibaca."
fi
echo
info "Selesai. Buka $BASE_URL"
