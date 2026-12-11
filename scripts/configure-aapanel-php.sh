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
if [[ ! -s "$MODULE" ]]; then
  for candidate in "$PHP_PREFIX/src/ext/fileinfo/modules/fileinfo.so" "$PHP_PREFIX/src/ext/fileinfo/.libs/fileinfo.so"; do
    if [[ -s "$candidate" ]]; then install -m 0644 "$candidate" "$MODULE"; info "Modul fileinfo yang sudah tersedia dipasang ke $MODULE"; break; fi
  done
fi
if [[ ! -s "$MODULE" ]]; then
  # Utamakan installer ekstensi resmi aaPanel; hanya membangun fileinfo.
  AAPANEL_FILEINFO_INSTALLER="/www/server/panel/install/fileinfo.sh"
  if [[ -s "$AAPANEL_FILEINFO_INSTALLER" && "$PHP_MM" =~ ^[0-9]{2}$ ]]; then
    info "Mencoba installer resmi aaPanel untuk ekstensi fileinfo PHP $PHP_VERSION."
    AAPANEL_INSTALL_LOG=""
    if AAPANEL_INSTALL_LOG="$(bash "$AAPANEL_FILEINFO_INSTALLER" install "$PHP_MM" 2>&1)"; then
      [[ -n "$AAPANEL_INSTALL_LOG" ]] && printf '%s\n' "$AAPANEL_INSTALL_LOG"
    else
      [[ -n "$AAPANEL_INSTALL_LOG" ]] && printf '%s\n' "$AAPANEL_INSTALL_LOG" >&2
    fi
    if [[ -s "$MODULE" ]]; then
      info "Installer aaPanel menghasilkan modul: $MODULE"
    else
      info "Installer aaPanel belum menghasilkan fileinfo.so; memeriksa opsi kompilasi ekstensi mandiri."
    fi
  else
    info "Installer fileinfo aaPanel tidak ditemukan; mencoba mekanisme source ekstensi yang tersedia."
  fi
fi
if [[ ! -s "$MODULE" ]]; then
  SOURCE="$PHP_PREFIX/src/ext/fileinfo"
  PHPIZE="$PHP_PREFIX/bin/phpize"
  PHP_CONFIG="$PHP_PREFIX/bin/php-config"
  SOURCE_WORK=""
  # Ambil source resmi yang versinya persis sama bila source aaPanel tidak ada.
  # Yang dikompilasi hanya ekstensi fileinfo, bukan PHP secara keseluruhan.
  if [[ ! -f "$SOURCE/config.m4" && "$PHP_VERSION" == "8.4.28" ]]; then
    command -v curl >/dev/null 2>&1 || fail "curl diperlukan untuk mengambil source resmi PHP $PHP_VERSION."
    command -v sha256sum >/dev/null 2>&1 || fail "sha256sum tidak tersedia untuk verifikasi source PHP."
    SOURCE_WORK="$(mktemp -d /tmp/customer-portal-fileinfo-source.XXXXXX)"
    trap 'rm -rf "${SOURCE_WORK:-}"' EXIT
    ARCHIVE="$SOURCE_WORK/php-$PHP_VERSION.tar.xz"
    info "Mengunduh source resmi PHP $PHP_VERSION untuk membangun ekstensi fileinfo saja."
    curl -fL --retry 3 --connect-timeout 20 "https://www.php.net/distributions/php-$PHP_VERSION.tar.xz" -o "$ARCHIVE"
    echo "0c8ec360e5dd8154f270b2fd50cd44ecc824e6ee39c85f911312b80d4daecd72  $ARCHIVE" | sha256sum -c -
    tar -xJf "$ARCHIVE" -C "$SOURCE_WORK"
    SOURCE="$SOURCE_WORK/php-$PHP_VERSION/ext/fileinfo"
    [[ -f "$SOURCE/config.m4" ]] || fail "Source fileinfo tidak ditemukan di arsip resmi PHP $PHP_VERSION."
  fi
  if [[ -d "$SOURCE" && -x "$PHPIZE" && -x "$PHP_CONFIG" && -f "$SOURCE/config.m4" ]]; then
    FREE_MB="$(awk '/MemAvailable:/ {print int($2/1024)}' /proc/meminfo)"
    [[ "$FREE_MB" -ge 700 ]] || fail "Memori tersedia ${FREE_MB} MB. Minimal 700 MB disarankan untuk kompilasi ekstensi fileinfo saja. Tidak ada rebuild PHP."
    command -v make >/dev/null 2>&1 && command -v gcc >/dev/null 2>&1 && command -v autoconf >/dev/null 2>&1 || fail "Build tools belum tersedia. Jalankan: apt-get update && apt-get install -y build-essential autoconf"
    WORK="$(mktemp -d /tmp/customer-portal-fileinfo.XXXXXX)"
    trap 'rm -rf "$WORK" "${SOURCE_WORK:-}"' EXIT
    cp -a "$SOURCE/." "$WORK/"
    cd "$WORK"
    "$PHPIZE"
    ./configure --with-php-config="$PHP_CONFIG"
    make -j1
    make install
    [[ -s "$MODULE" ]] || fail "Modul hasil kompilasi tidak ditemukan di $MODULE."
    info "Hanya ekstensi fileinfo yang dikompilasi; PHP tidak dibangun ulang."
  else
    [[ -n "$SOURCE_WORK" ]] && rm -rf "$SOURCE_WORK"
    BUILD_CONFIG="$("$PHP_BIN" -i 2>/dev/null | sed -n 's/^Configure Command => //p' | head -n1)"
    if grep -q -- '--disable-fileinfo' <<< "$BUILD_CONFIG"; then
      FILEINFO_BUILD_NOTE="Build PHP $PHP_VERSION secara eksplisit menggunakan --disable-fileinfo."
    else
      FILEINFO_BUILD_NOTE="Build PHP $PHP_VERSION belum menyediakan modul fileinfo.so."
    fi
    if [[ ! -d "$SOURCE" ]]; then
      SOURCE_NOTE="Source ekstensi tidak tersedia di $SOURCE."
    else
      SOURCE_NOTE="Source ekstensi tersedia, tetapi prasyarat kompilasi ekstensi mandiri belum lengkap."
    fi
    cat >&2 <<EOF
$FILEINFO_BUILD_NOTE
$SOURCE_NOTE
phpize: $([[ -x "$PHPIZE" ]] && echo tersedia || echo tidak tersedia)
php-config: $([[ -x "$PHP_CONFIG" ]] && echo tersedia || echo tidak tersedia)
Tidak ada rebuild, upgrade, atau instalasi ulang PHP yang dijalankan.
Helper mengutamakan installer ekstensi resmi aaPanel; tidak mengunduh binary .so secara terpisah atau membangun ulang PHP.
Pasang ekstensi fileinfo saja melalui:
  aaPanel > App Store > Installed > PHP $PHP_VERSION > Settings > Install extensions > fileinfo
Setelah pemasangan, jalankan ulang helper ini untuk mengaktifkan dan memverifikasi fileinfo.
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
if "$PHP_BIN" -r 'exit(extension_loaded("fileinfo") ? 0 : 1);' 2>/dev/null; then
  info "fileinfo aktif pada PHP CLI; PHP-FPM $PHP_MM sudah direload."
else
  fail "fileinfo belum aktif pada PHP CLI. Periksa $CLI_INI dan $FPM_INI."
fi
info "Buka /setup untuk memverifikasi status PHP website."
