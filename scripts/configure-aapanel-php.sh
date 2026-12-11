#!/usr/bin/env bash
set -Eeuo pipefail

info(){ printf '[AAPANEL-PHP] %s\n' "$*"; }
warn(){ printf '[AAPANEL-PHP] PERINGATAN: %s\n' "$*" >&2; }
fail(){ printf '[AAPANEL-PHP] ERROR: %s\n' "$*" >&2; exit 1; }

[[ "$EUID" -eq 0 ]] || fail "Jalankan sebagai root."
[[ "$#" -ge 1 && -s "$1" ]] || fail "Penggunaan: bash configure-aapanel-php.sh /path/vhost-domain.conf"
VHOST="$1"
PHP_INCLUDE="$(grep -Eo 'enable-php-[0-9]+\.conf' "$VHOST" | head -n1 || true)"
[[ -n "$PHP_INCLUDE" ]] || fail "Versi PHP website tidak dapat dideteksi dari $VHOST. Pastikan website memakai PHP-FPM aaPanel."
PHP_MM="$(sed -E 's/enable-php-([0-9]+)\.conf/\1/' <<< "$PHP_INCLUDE")"
PHP_PREFIX="/www/server/php/$PHP_MM"
PHP_BIN="$PHP_PREFIX/bin/php"
[[ -x "$PHP_BIN" ]] || fail "PHP website ($PHP_MM) tidak ditemukan di $PHP_PREFIX."
PHP_VERSION="$("$PHP_BIN" -r 'echo PHP_MAJOR_VERSION.".".PHP_MINOR_VERSION;')"
info "PHP website terdeteksi: $PHP_VERSION ($PHP_BIN)"

EXT_DIR="$("$PHP_BIN" -r 'echo ini_get("extension_dir");')"
MODULE=""
for candidate in "$EXT_DIR/fileinfo.so" "$PHP_PREFIX/lib/php/extensions/"*/fileinfo.so "$PHP_PREFIX/src/ext/fileinfo/modules/fileinfo.so"; do
  if [[ -s "$candidate" ]]; then MODULE="$candidate"; break; fi
done

# PHP-FPM membaca php.ini, sedangkan CLI aaPanel dapat membaca php-cli.ini.
# Karena itu, jangan menyimpulkan status website hanya dari PHP CLI.
FPM_INI="$PHP_PREFIX/etc/php.ini"
CLI_INI="$PHP_PREFIX/etc/php-cli.ini"
if [[ -n "$MODULE" ]]; then
  if [[ -f "$FPM_INI" ]] && ! grep -Eq '^[[:space:]]*extension[[:space:]]*=.*fileinfo(\\.so)?([[:space:]]*;.*)?$' "$FPM_INI"; then
    cp -a "$FPM_INI" "$FPM_INI.customer-portal-backup-$(date +%Y%m%d%H%M%S)"
    printf '\\n; Enabled by Customer Portal installer\\nextension=%s\\n' "$MODULE" >> "$FPM_INI"
    info "fileinfo diaktifkan pada konfigurasi PHP-FPM: $FPM_INI"
  fi
  if [[ -f "$CLI_INI" ]] && ! grep -Eq '^[[:space:]]*extension[[:space:]]*=.*fileinfo(\\.so)?([[:space:]]*;.*)?$' "$CLI_INI"; then
    cp -a "$CLI_INI" "$CLI_INI.customer-portal-backup-$(date +%Y%m%d%H%M%S)"
    printf '\\n; Enabled by Customer Portal installer\\nextension=%s\\n' "$MODULE" >> "$CLI_INI"
    info "fileinfo diaktifkan pada konfigurasi PHP CLI: $CLI_INI"
  fi
elif ! "$PHP_BIN" -r 'exit(extension_loaded("fileinfo") ? 0 : 1);' 2>/dev/null; then
  echo
  warn "fileinfo tidak tersedia pada build PHP aaPanel $PHP_VERSION."
  warn "Solusi resmi aaPanel adalah rebuild PHP dengan fileinfo aktif. Proses ini dapat memerlukan waktu, memori besar, dan menyebabkan website lain yang memakai PHP $PHP_VERSION mengalami downtime sementara."
  read -r -p "Ketik REBUILD untuk menyetujui rebuild PHP $PHP_VERSION, atau selain itu untuk berhenti: " APPROVAL
  [[ "$APPROVAL" == "REBUILD" ]] || fail "Rebuild dibatalkan. Tidak ada perubahan pada build PHP."
  FREE_MB="$(awk '/MemAvailable:/ {print int($2/1024)}' /proc/meminfo)"
  [[ "$FREE_MB" -ge 1500 ]] || fail "Memori tersedia hanya ${FREE_MB} MB. Minimal 1500 MB disyaratkan sebelum rebuild; tambah RAM/SWAP lalu ulangi."
  command -v wget >/dev/null 2>&1 || fail "wget diperlukan untuk mengambil installer resmi aaPanel."
  WORK="$(mktemp -d /tmp/customer-portal-fileinfo.XXXXXX)"
  trap 'rm -rf "$WORK"' EXIT
  SCRIPT="$WORK/php.sh"
  wget -q --https-only -O "$SCRIPT" https://node.aapanel.com/install/0/php.sh || fail "Gagal mengunduh installer PHP aaPanel melalui HTTPS."
  grep -q -- '--disable-fileinfo' "$SCRIPT" || fail "Opsi --disable-fileinfo tidak ditemukan pada installer aaPanel. Rebuild dihentikan demi keamanan."
  sed -i 's/--disable-fileinfo/--enable-fileinfo/g' "$SCRIPT"
  grep -q -- '--enable-fileinfo' "$SCRIPT" || fail "Gagal mengaktifkan opsi fileinfo pada installer PHP."
  cp -a "$FPM_INI" "$FPM_INI.customer-portal-backup-$(date +%Y%m%d%H%M%S)" 2>/dev/null || true
  info "Memulai rebuild PHP aaPanel $PHP_VERSION. Jangan matikan server atau hentikan proses ini."
  bash "$SCRIPT" install "$PHP_VERSION"
else
  info "fileinfo sudah aktif pada binary PHP; tidak perlu memasang ulang modul."
fi

# Restart hanya PHP-FPM yang digunakan website ini.
SERVICE="/etc/init.d/php-fpm-$PHP_MM"
if [[ -x "$SERVICE" ]]; then
  "$SERVICE" reload || "$SERVICE" restart || fail "Gagal reload/restart PHP-FPM $PHP_MM."
else
  systemctl reload "php-fpm-$PHP_MM" 2>/dev/null || systemctl restart "php-fpm-$PHP_MM" 2>/dev/null || fail "Service PHP-FPM $PHP_MM tidak ditemukan atau gagal direstart."
fi

if ! "$PHP_BIN" -r 'exit(extension_loaded("fileinfo") ? 0 : 1);' 2>/dev/null; then
  fail "fileinfo masih belum aktif pada PHP CLI setelah konfigurasi/rebuild. Periksa log PHP aaPanel."
fi
info "fileinfo aktif pada PHP $PHP_VERSION. PHP-FPM sudah direload."
info "Pemeriksaan akhir dari browser akan dilakukan oleh halaman /setup."
