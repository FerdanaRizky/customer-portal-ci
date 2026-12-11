#!/usr/bin/env bash
set -Eeuo pipefail
info(){ printf '[AAPANEL-NGINX] %s\n' "$*"; }
fail(){ printf '[AAPANEL-NGINX] ERROR: %s\n' "$*" >&2; exit 1; }
[[ "$EUID" -eq 0 ]] || fail "Jalankan dengan sudo/root."
[[ "$#" -ge 1 && -n "${1:-}" ]] || fail "Penggunaan: bash scripts/configure-aapanel-nginx.sh domain-anda.com [app-root]"
DOMAIN="$1"
if [[ "$#" -ge 2 && -n "${2:-}" ]]; then APP_DIR="$2"; else APP_DIR="$(cd "$(dirname "$0")/.." && pwd)"; fi
[[ "$DOMAIN" =~ ^[A-Za-z0-9.-]+$ ]] || fail "Penggunaan: bash scripts/configure-aapanel-nginx.sh domain-anda.com [app-root]"
DOMAIN="$(printf '%s' "$DOMAIN" | tr '[:upper:]' '[:lower:]')"
APP_DIR="$(realpath -e "$APP_DIR")"
[[ -s "$APP_DIR/public/index.php" ]] || fail "public/index.php tidak ditemukan di $APP_DIR"
VHOST="/www/server/panel/vhost/nginx/$DOMAIN.conf"
[[ -s "$VHOST" ]] || fail "Vhost aaPanel tidak ditemukan: $VHOST. Buat website di aaPanel dahulu."
NGINX_BIN=""
for candidate in /www/server/nginx/sbin/nginx "$(command -v nginx || true)"; do
  if [[ -n "$candidate" && -x "$candidate" ]]; then NGINX_BIN="$candidate"; break; fi
done
[[ -n "$NGINX_BIN" ]] || fail "Binary Nginx tidak ditemukan."
command -v python3 >/dev/null 2>&1 || fail "Python 3 diperlukan."
BACKUP="$VHOST.backup-customer-portal-$(date +%Y%m%d%H%M%S)"
TMP="$(mktemp)"
RESTORE_VHOST=0
cleanup() {
  local status=$?
  if [[ "$RESTORE_VHOST" -eq 1 && "$status" -ne 0 && -f "$BACKUP" ]]; then
    cp -a "$BACKUP" "$VHOST"
    "$NGINX_BIN" -t && "$NGINX_BIN" -s reload || true
    printf '[AAPANEL-NGINX] Konfigurasi vhost dipulihkan dari backup setelah proses gagal.\n' >&2
  fi
  rm -f "$TMP"
  exit "$status"
}
cp -a "$VHOST" "$BACKUP"
RESTORE_VHOST=1
trap cleanup EXIT
cp "$VHOST" "$TMP"
DOMAIN="$DOMAIN" APP_ROOT="$APP_DIR" VHOST_TMP="$TMP" python3 <<'PY'
import os, re
from pathlib import Path
path = Path(os.environ["VHOST_TMP"])
domain = os.environ["DOMAIN"]
root = os.environ["APP_ROOT"].rstrip("/") + "/public"
text = path.read_text()
def close_brace(source, opening):
    depth, quote, escaped, comment = 0, None, False, False
    for i in range(opening, len(source)):
        ch = source[i]
        if comment:
            if ch == "\n": comment = False
            continue
        if quote:
            if escaped: escaped = False
            elif ch == "\\": escaped = True
            elif ch == quote: quote = None
            continue
        if ch in ("'", '"'): quote = ch
        elif ch == "#": comment = True
        elif ch == "{": depth += 1
        elif ch == "}":
            depth -= 1
            if depth == 0: return i
    raise RuntimeError("Kurung kurawal konfigurasi Nginx tidak seimbang.")
servers = []
for m in re.finditer(r"\bserver\s*\{", text):
    op = text.find("{", m.start())
    cl = close_brace(text, op)
    block = text[m.start():cl + 1]
    if re.search(r"(?m)^\s*server_name\s+[^;]*\b" + re.escape(domain) + r"\b[^;]*;", block):
        servers.append((m.start(), op, cl, block))
if not servers:
    raise RuntimeError(f"Tidak ditemukan blok server untuk {domain}.")
route = "try_files $uri $uri/ /index.php?$query_string;"

def patch_server(block):
    body = block[block.find("{") + 1:-1]
    depth, line_start, roots = 0, 0, []
    for i, ch in enumerate(body):
        if ch == "\n": line_start = i + 1
        if depth == 0 and i == line_start:
            m = re.match(r"\s*root\s+[^;]+;", body[i:])
            if m: roots.append((i, i + m.end()))
        if ch == "{": depth += 1
        elif ch == "}": depth -= 1
    if roots:
        a, b = roots[0]
        body = body[:a] + "    root " + root + ";" + body[b:]
    else:
        body = "\n    root " + root + ";" + body
    lm = re.search(r"(?m)^[ \t]*location\s+/\s*\{", body)
    if lm:
        lo = body.find("{", lm.start())
        lc = close_brace(body, lo)
        loc = body[lm.start():lc + 1]
        if re.search(r"(?m)^\s*try_files\s+[^;]*;", loc):
            loc = re.sub(r"(?m)^([ \t]*)try_files\s+[^;]*;", lambda x: x.group(1) + route, loc, count=1)
        else:
            k = loc.rfind("}")
            loc = loc[:k] + "        " + route + "\n    " + loc[k:]
        body = body[:lm.start()] + loc + body[lc + 1:]
    else:
        body = body.rstrip() + "\n\n    location / {\n        " + route + "\n    }\n"
    return block[:block.find("{") + 1] + body + "}"

# aaPanel commonly creates separate HTTP and HTTPS server blocks for one domain.
# Patch every matching block, from bottom to top so earlier offsets remain valid.
for start, op, cl, block in reversed(servers):
    patched = patch_server(block)
    text = text[:start] + patched + text[cl + 1:]
path.write_text(text)
PY
# Perbaiki allow-list open_basedir pada file .user.ini yang dikunci aaPanel.
# Helper ini dijalankan sebagai root dan mempertahankan path yang sudah ada.
OPENBASEDIR_HELPER="$APP_DIR/scripts/configure-aapanel-openbasedir.sh"
[[ -s "$OPENBASEDIR_HELPER" ]] || fail "Helper open_basedir tidak ditemukan: $OPENBASEDIR_HELPER"
bash "$OPENBASEDIR_HELPER" "$APP_DIR"

# Aktifkan fileinfo saja pada PHP-FPM website. Kegagalan ekstensi tidak boleh
# membatalkan konfigurasi Nginx/open_basedir yang sudah berhasil.
PHP_HELPER="$APP_DIR/scripts/configure-aapanel-php.sh"
if [[ -s "$PHP_HELPER" ]]; then
  if bash "$PHP_HELPER" "$VHOST"; then
    info "Pemeriksaan/aktivasi ekstensi fileinfo selesai."
  else
    PHP_STATUS=$?
    info "PERINGATAN: fileinfo belum dapat diaktifkan otomatis (kode $PHP_STATUS)."
    info "Konfigurasi Nginx dan open_basedir tetap dilanjutkan; periksa pesan AAPANEL-PHP di atas."
  fi
else
  info "PERINGATAN: helper fileinfo tidak ditemukan: $PHP_HELPER"
fi

# Terapkan perubahan hasil patch ke vhost sebenarnya. Sebelumnya perubahan hanya
# ditulis ke file sementara sehingga rewrite tidak pernah aktif di Nginx.
cp "$TMP" "$VHOST"

# Deteksi user Nginx dan PHP-FPM secara terpisah. Pada beberapa server
# aaPanel keduanya sama-sama www; pada server lain bisa berbeda (mis. www-data).
NGINX_CONF="/www/server/nginx/conf/nginx.conf"
NGINX_USER=""
if [[ -s "$NGINX_CONF" ]]; then
  NGINX_USER="$(awk '$1 == "user" {gsub(/;/, "", $2); print $2; exit}' "$NGINX_CONF")"
fi
if [[ -z "$NGINX_USER" ]]; then
  NGINX_USER="$(ps -eo user=,args= | awk '$0 ~ /nginx: worker process/ {print $1; exit}')"
fi
[[ -n "$NGINX_USER" ]] && id "$NGINX_USER" >/dev/null 2>&1 || fail "User worker Nginx tidak dapat dideteksi dari $NGINX_CONF atau proses Nginx."

# Worker PHP-FPM dipakai untuk membuat .env dan menulis writable/.
FPM_USER="$(ps -eo user=,args= | awk '$2 ~ /php-fpm/ && $1 != "root" {print $1; exit}')"
if [[ -z "$FPM_USER" ]] && id www >/dev/null 2>&1; then FPM_USER="www"; fi
[[ -n "$FPM_USER" ]] && id "$FPM_USER" >/dev/null 2>&1 || fail "User worker PHP-FPM tidak dapat dideteksi."

# ACL diperlukan agar user Nginx tetap bisa menelusuri APP_DIR walaupun folder
# dimiliki user lain dengan mode 750. Pasang paket acl hanya bila belum tersedia.
if ! command -v setfacl >/dev/null 2>&1; then
  if command -v apt-get >/dev/null 2>&1; then
    info "Memasang paket acl yang diperlukan untuk permission Nginx/PHP-FPM..."
    DEBIAN_FRONTEND=noninteractive apt-get install -y acl || fail "Gagal memasang paket acl. Jalankan: apt-get update && apt-get install -y acl"
  else
    fail "Perintah setfacl tidak tersedia dan apt-get tidak ditemukan. Pasang paket acl terlebih dahulu."
  fi
fi
command -v setfacl >/dev/null 2>&1 || fail "Paket acl terpasang tetapi setfacl tetap tidak tersedia."

FPM_GROUP="$(id -gn "$FPM_USER")"
# Jangan mengubah owner root aplikasi atau membuka akses untuk semua user.
# Nginx hanya mendapat hak traverse pada root aplikasi dan read/traverse public.
setfacl -m "u:$NGINX_USER:--x" "$APP_DIR"
setfacl -m "u:$NGINX_USER:rx" "$APP_DIR/public"
# PHP-FPM membutuhkan write pada root hanya untuk membuat/memperbarui .env.
setfacl -m "u:$FPM_USER:rwx" "$APP_DIR"

if [[ -f "$APP_DIR/.env" ]]; then
  chown "$FPM_USER:$FPM_GROUP" "$APP_DIR/.env"
  chmod 640 "$APP_DIR/.env"
  info "Permission .env diamankan untuk PHP-FPM: $FPM_USER:$FPM_GROUP (640)"
fi
if [[ -d "$APP_DIR/writable" ]]; then
  chown -R "$FPM_USER:$FPM_GROUP" "$APP_DIR/writable"
  find "$APP_DIR/writable" -type d -exec chmod 775 {} +
  find "$APP_DIR/writable" -type f -exec chmod 664 {} +
  info "Permission writable disiapkan untuk PHP-FPM: $FPM_USER:$FPM_GROUP"
fi

# Folder uploads harus dapat ditulis PHP-FPM. Folder ini mungkin sudah ada
# dari ekstraksi paket/instalasi lama dengan owner root sehingga mkdir() di
# controller tidak memperbaiki permission yang sudah ada.
UPLOAD_DIR="$APP_DIR/public/uploads"
mkdir -p "$UPLOAD_DIR"
chown "$FPM_USER:$FPM_GROUP" "$UPLOAD_DIR"
chmod 775 "$UPLOAD_DIR"
info "Folder public/uploads disiapkan untuk PHP-FPM: $FPM_USER:$FPM_GROUP (775)"

# Verifikasi dengan identitas proses sebenarnya sebelum Nginx direload.
if ! runuser -u "$NGINX_USER" -- test -x "$APP_DIR"; then
  fail "Nginx ($NGINX_USER) tidak dapat menelusuri root aplikasi: $APP_DIR"
fi
if ! runuser -u "$NGINX_USER" -- test -r "$APP_DIR/public/index.php"; then
  # Beri akses baca hanya pada entry point jika permission arsip terlalu ketat.
  setfacl -m "u:$NGINX_USER:r--" "$APP_DIR/public/index.php"
fi
runuser -u "$NGINX_USER" -- test -r "$APP_DIR/public/index.php" || fail "Nginx ($NGINX_USER) tidak dapat membaca public/index.php."
# Jangan memakai test -w/faccessat sebagai satu-satunya validasi. Pada
# filesystem/ACL tertentu hasilnya dapat berbeda dari operasi create sebenarnya.
# Uji dengan membuat lalu menghapus file sementara sebagai user PHP-FPM.
can_write_as_fpm() {
  local target_dir="$1"
  runuser -u "$FPM_USER" -- sh -c '
    probe="$(mktemp "$1/.customer-portal-write-test.XXXXXX")" || exit 1
    rm -f "$probe"
  ' sh "$target_dir"
}
can_write_as_fpm "$APP_DIR" || fail "PHP-FPM ($FPM_USER) benar-benar tidak dapat membuat file sementara di root aplikasi."
if [[ -d "$APP_DIR/writable" ]]; then
  can_write_as_fpm "$APP_DIR/writable" || fail "PHP-FPM ($FPM_USER) benar-benar tidak dapat membuat file sementara di writable/."
fi
can_write_as_fpm "$APP_DIR/public/uploads" || fail "PHP-FPM ($FPM_USER) tidak dapat menulis ke public/uploads/."
info "Akses filesystem tervalidasi: Nginx=$NGINX_USER, PHP-FPM=$FPM_USER"

# Pastikan perubahan yang hendak diterapkan benar-benar ada di vhost.
grep -Fq "root $APP_DIR/public;" "$VHOST" || fail "Document Root belum berhasil ditulis ke vhost."
grep -Fq 'try_files $uri $uri/ /index.php?$query_string;' "$VHOST" || fail "Aturan try_files CodeIgniter belum berhasil ditulis ke vhost."

"$NGINX_BIN" -t || fail "Validasi Nginx gagal; konfigurasi vhost akan dipulihkan otomatis."
"$NGINX_BIN" -s reload || fail "Reload Nginx gagal; konfigurasi vhost akan dipulihkan otomatis."
RESTORE_VHOST=0
info "Document Root: $APP_DIR/public"
info "Rewrite CodeIgniter aktif untuk $DOMAIN"
info "Backup: $BACKUP"
info "Uji: https://$DOMAIN/setup"
