#!/usr/bin/env bash
set -Eeuo pipefail
info(){ printf '[AAPANEL-PHP] %s\n' "$*"; }
fail(){ printf '[AAPANEL-PHP] ERROR: %s\n' "$*" >&2; exit 1; }
[[ "$EUID" -eq 0 ]] || fail "Jalankan sebagai root."
[[ "$#" -ge 1 && -s "$1" ]] || fail "Penggunaan: bash configure-aapanel-php.sh /path/vhost-domain.conf"
VHOST="$1"
PHP_INCLUDE="$(grep -Eo 'enable-php-[0-9]+\.conf' "$VHOST" | head -n1 || true)"
[[ -n "$PHP_INCLUDE" ]] || fail "Versi PHP website tidak dapat dideteksi dari $VHOST."
PHP_MM="$(sed -E 's/enable-php-([0-9]+)\.conf/\1/' <<< "$PHP_INCLUDE")"
PHP_PREFIX="/www/server/php/$PHP_MM"
PHP_BIN="$PHP_PREFIX/bin/php"
[[ -x "$PHP_BIN" ]] || fail "PHP website ($PHP_MM) tidak ditemukan."
PHP_VERSION="$("$PHP_BIN" -r 'echo PHP_MAJOR_VERSION.".".PHP_MINOR_VERSION;')"
info "PHP website terdeteksi: $PHP_VERSION"
FPM_INI="$PHP_PREFIX/etc/php.ini"
CLI_INI="$PHP_PREFIX/etc/php-cli.ini"
EXT_DIR="$("$PHP_BIN" -r 'echo ini_get("extension_dir");')"
[[ -n "$EXT_DIR" && "$EXT_DIR" == "$PHP_PREFIX/"* ]] || fail "extension_dir tidak mengarah ke PHP aaPanel: $EXT_DIR"
CLI_HAS_FILEINFO=0
if "$PHP_BIN" -r 'exit(extension_loaded("fileinfo") ? 0 : 1);' 2>/dev/null; then
  CLI_HAS_FILEINFO=1
fi
MODULE="$EXT_DIR/fileinfo.so"
if [[ "$CLI_HAS_FILEINFO" -eq 1 && ! -s "$MODULE" ]]; then
  info "fileinfo aktif sebagai modul bawaan PHP CLI. Tidak ada file .so yang perlu dipasang; verifikasi akhir tetap dilakukan melalui PHP-FPM website."
  exit 0
fi
if [[ ! -s "$MODULE" ]]; then
  for candidate in "$PHP_PREFIX/src/ext/fileinfo/modules/fileinfo.so" "$PHP_PREFIX/src/ext/fileinfo/.libs/fileinfo.so"; do
    if [[ -s "$candidate" ]]; then install -m 0644 "$candidate" "$MODULE"; info "Modul fileinfo yang sudah tersedia dipasang ke $MODULE"; break; fi
  done
fi
if [[ ! -s "$MODULE" ]]; then
  SOURCE="$PHP_PREFIX/src/ext/fileinfo"
  PHPIZE="$PHP_PREFIX/bin/phpize"
  PHP_CONFIG="$PHP_PREFIX/bin/php-config"
  if [[ -d "$SOURCE" && -x "$PHPIZE" && -x "$PHP_CONFIG" && -f "$SOURCE/config.m4" ]]; then
    FREE_MB="$(awk '/MemAvailable:/ {print int($2/1024)}' /proc/meminfo)"
    [[ "$FREE_MB" -ge 700 ]] || fail "Memori tersedia ${FREE_MB} MB. Minimal 700 MB disarankan untuk kompilasi ekstensi fileinfo saja. Tidak ada rebuild PHP."
    command -v make >/dev/null 2>&1 && command -v gcc >/dev/null 2>&1 || fail "Build tools belum tersedia. Jalankan: apt-get update && apt-get install -y build-essential autoconf"
    WORK="$(mktemp -d /tmp/customer-portal-fileinfo.XXXXXX)"
    trap 'rm -rf "$WORK"' EXIT
    cp -a "$SOURCE/." "$WORK/"
    cd "$WORK"
    "$PHPIZE"
    ./configure --with-php-config="$PHP_CONFIG"
    make -j1
    make install
    [[ -s "$MODULE" ]] || fail "Modul hasil kompilasi tidak ditemukan di $MODULE."
    info "Hanya ekstensi fileinfo yang dikompilasi; PHP tidak dibangun ulang."
  else
    cat >&2 <<EOF
fileinfo.so tidak ditemukan dan source/build tools PHP aaPanel tidak lengkap.
Tidak ada rebuild PHP yang dijalankan.
Pasang fileinfo melalui aaPanel:
  App Store > Installed > PHP $PHP_VERSION > Settings > Install extensions > fileinfo > Install
Dokumentasi resmi:
  https://www.aapanel.com/docs/faq/Service_Manage_Commands.html
EOF
    exit 2
  fi
fi
enable_module() {
  local ini="$1"
  [[ -f "$ini" ]] || return 0
  if grep -Eq '^[[:space:]]*extension[[:space:]]*=[[:space:]]*([^;]*\/)?fileinfo(\.so)?([[:space:]]*;.*)?$' "$ini"; then return 0; fi
  local backup="$ini.customer-portal-backup-$(date +%Y%m%d%H%M%S)"
  cp -a "$ini" "$backup"
  printf '\n; Customer Portal: enable fileinfo extension\nextension=%s\n' "$MODULE" >> "$ini"
  info "fileinfo diaktifkan pada $ini (backup: $backup)"
}
enable_module "$FPM_INI"
enable_module "$CLI_INI"
SERVICE="/etc/init.d/php-fpm-$PHP_MM"
if [[ -x "$SERVICE" ]]; then "$SERVICE" reload || "$SERVICE" restart || fail "Gagal reload/restart PHP-FPM $PHP_MM."
else systemctl reload "php-fpm-$PHP_MM" 2>/dev/null || systemctl restart "php-fpm-$PHP_MM" 2>/dev/null || fail "Service PHP-FPM $PHP_MM tidak ditemukan."
fi
"$PHP_BIN" -r 'exit(extension_loaded("fileinfo") ? 0 : 1);' 2>/dev/null || fail "fileinfo belum aktif pada PHP CLI. Periksa $FPM_INI."
info "fileinfo aktif pada PHP CLI; PHP-FPM $PHP_MM sudah direload."
info "Buka /setup untuk memverifikasi status PHP website."
