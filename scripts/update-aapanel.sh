#!/usr/bin/env bash
set -Eeuo pipefail

APP_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
cd "$APP_DIR"

LOG_PREFIX="[UPDATE]"
info(){ printf '%s %s\\n' "$LOG_PREFIX" "$*"; }
fail(){ printf '%s ERROR: %s\\n' "$LOG_PREFIX" "$*" >&2; exit 1; }

[[ -f .env && -f composer.json && -f spark && -d .git ]] || fail "Direktori aplikasi tidak lengkap atau bukan working tree Git."
command -v git >/dev/null 2>&1 || fail "Git tidak tersedia pada server."
command -v flock >/dev/null 2>&1 || fail "flock tidak tersedia pada server."

mkdir -p writable/cache
exec 9>"writable/cache/application-update.lock"
flock -n 9 || fail "Proses update lain sedang berjalan."

# Jangan menimpa perubahan lokal pada source code.
if [[ -n "$(git -c safe.directory="$APP_DIR" status --porcelain --untracked-files=no)" ]]; then
  fail "Ada perubahan lokal pada file aplikasi. Update dibatalkan agar perubahan tidak tertimpa."
fi

PHP_BIN="${APP_PHP_BIN:-}"
if [[ -z "$PHP_BIN" ]]; then
  for candidate in /www/server/php/*/bin/php; do
    [[ -x "$candidate" ]] && PHP_BIN="$candidate"
  done
fi
PHP_BIN="${PHP_BIN:-$(command -v php || true)}"
[[ -n "$PHP_BIN" && -x "$PHP_BIN" ]] || fail "PHP CLI tidak ditemukan."
"$PHP_BIN" -r 'exit(version_compare(PHP_VERSION, "8.3.0", ">=") ? 0 : 1);' || fail "PHP 8.3 atau lebih baru diperlukan."

COMPOSER_BIN="${APP_COMPOSER_BIN:-$(command -v composer || true)}"
if [[ -z "$COMPOSER_BIN" ]]; then
  for candidate in /www/server/php/*/bin/composer /usr/local/bin/composer /usr/bin/composer; do
    [[ -f "$candidate" && -r "$candidate" ]] && COMPOSER_BIN="$candidate" && break
  done
fi
[[ -n "$COMPOSER_BIN" && -f "$COMPOSER_BIN" ]] || fail "Composer tidak ditemukan. Update dibatalkan."

DISABLED="$("$PHP_BIN" -r '
  $items = array_filter(array_map("trim", explode(",", (string) ini_get("disable_functions"))));
  $items = array_values(array_filter($items, static fn($item) => strcasecmp($item, "putenv") !== 0));
  echo implode(",", $items);
')"
info "PHP CLI: $PHP_BIN ($("$PHP_BIN" -r 'echo PHP_VERSION;'))"
info "Mengambil informasi update dari GitHub..."
git -c safe.directory="$APP_DIR" fetch --prune origin main
CURRENT="$(git -c safe.directory="$APP_DIR" rev-parse HEAD)"
TARGET="$(git -c safe.directory="$APP_DIR" rev-parse origin/main)"
if [[ "$CURRENT" == "$TARGET" ]]; then
  info "Aplikasi sudah menggunakan versi terbaru ($CURRENT)."
  exit 0
fi
git -c safe.directory="$APP_DIR" merge-base --is-ancestor "$CURRENT" "$TARGET" || fail "Update bukan fast-forward. Tidak ada file yang diubah."
info "Memperbarui source code: $CURRENT -> $TARGET"
git -c safe.directory="$APP_DIR" merge --ff-only origin/main

info "Memasang dependency Composer..."
COMPOSER_ALLOW_SUPERUSER=1 "$PHP_BIN" -d "disable_functions=$DISABLED" "$COMPOSER_BIN" install --no-dev --no-interaction --prefer-dist --optimize-autoloader --no-scripts --working-dir="$APP_DIR"

info "Memeriksa kompatibilitas CodeIgniter..."
"$PHP_BIN" "$APP_DIR/scripts/patch-codeigniter-dotenv.php"

info "Menjalankan migrasi database..."
"$PHP_BIN" "$APP_DIR/spark" migrate --no-interaction

info "Membersihkan cache aplikasi..."
if [[ -d writable/cache ]]; then
  find writable/cache -mindepth 1 -maxdepth 1 -type f ! -name 'application-update*' -delete
fi

info "UPDATE BERHASIL. Versi aktif: $(git -c safe.directory="$APP_DIR" rev-parse --short HEAD)"
