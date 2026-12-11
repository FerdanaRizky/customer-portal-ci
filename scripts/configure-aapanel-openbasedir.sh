#!/usr/bin/env bash
set -Eeuo pipefail

info(){ printf '[AAPANEL-SETUP] %s\n' "$*"; }
fail(){ printf '[AAPANEL-SETUP] ERROR: %s\n' "$*" >&2; exit 1; }

[[ "$EUID" -eq 0 ]] || fail "Jalankan dengan root."
APP_DIR="$(realpath -e "${1:-$(cd "$(dirname "$0")/.." && pwd)}")"
PUBLIC_DIR="$APP_DIR/public"
[[ -s "$PUBLIC_DIR/index.php" ]] || fail "public/index.php tidak ditemukan di $APP_DIR"
command -v python3 >/dev/null 2>&1 || fail "Python 3 diperlukan."
command -v chattr >/dev/null 2>&1 || fail "Perintah chattr tidak tersedia pada server."

# aaPanel biasanya mengunci .user.ini dengan atribut immutable. Perbarui
# allow-list secara aman sebagai root, pertahankan path yang sudah ada,
# lalu kunci kembali file agar perilaku keamanan aaPanel tetap aktif.
APP_ROOT="$APP_DIR" python3 <<'PY'
import os, re, shutil, subprocess, tempfile
from pathlib import Path

root = Path(os.environ["APP_ROOT"]).resolve()
targets = [root / ".user.ini", root / "public" / ".user.ini"]
required = [str(root) + "/", "/tmp/"]

def immutable(path):
    try:
        out = subprocess.run(["lsattr", "-d", str(path)], check=False, text=True,
                             stdout=subprocess.PIPE, stderr=subprocess.DEVNULL).stdout
        return bool(out and len(out.split()) > 0 and "i" in out.split()[0])
    except FileNotFoundError:
        return False

for path in targets:
    existed = path.exists()
    old_immutable = immutable(path) if existed else False
    if old_immutable:
        subprocess.run(["chattr", "-i", str(path)], check=True)

    original = path.read_text(errors="replace") if existed else ""
    allowed = []
    for match in re.finditer(r"(?im)^\s*open_basedir\s*=\s*(.*?)\s*$", original):
        value = match.group(1).strip().strip("\"'")
        allowed.extend(x.strip() for x in value.split(os.pathsep) if x.strip())
    for item in required:
        if item not in allowed:
            allowed.append(item)

    cleaned = re.sub(r"(?im)^\s*open_basedir\s*=.*(?:\r?\n|$)", "", original).rstrip()
    content = (cleaned + "\n\n" if cleaned else "") + 'open_basedir = "' + os.pathsep.join(dict.fromkeys(allowed)) + '"\n'

    path.parent.mkdir(parents=True, exist_ok=True)
    fd, temp_name = tempfile.mkstemp(prefix=".customer-portal-", dir=str(path.parent))
    try:
        with os.fdopen(fd, "w") as handle:
            handle.write(content)
            handle.flush()
            os.fsync(handle.fileno())
        os.chown(temp_name, 0, 0)
        os.chmod(temp_name, 0o644)
        os.replace(temp_name, path)
    finally:
        if os.path.exists(temp_name):
            os.unlink(temp_name)

    # aaPanel uses root-owned, read-only/immutable .user.ini files.
    os.chown(path, 0, 0)
    os.chmod(path, 0o644)
    subprocess.run(["chattr", "+i", str(path)], check=True)
    print(f"[AAPANEL-SETUP] open_basedir diperbarui: {path}")
PY

info "Folder proyek diizinkan pada .user.ini aaPanel."
info "Konfigurasi keamanan .user.ini dikunci kembali."
