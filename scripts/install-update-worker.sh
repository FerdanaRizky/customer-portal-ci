#!/usr/bin/env bash
set -Eeuo pipefail

APP_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
[[ $EUID -eq 0 ]] || { echo "Jalankan sebagai root." >&2; exit 1; }
[[ -f "$APP_DIR/scripts/update-worker.sh" && -f "$APP_DIR/scripts/update-aapanel.sh" ]] || { echo "File updater tidak lengkap." >&2; exit 1; }

if ! command -v flock >/dev/null 2>&1; then
  echo "flock tidak tersedia. Pasang utilitas util-linux terlebih dahulu." >&2
  exit 1
fi
if ! command -v cron >/dev/null 2>&1 && ! command -v crond >/dev/null 2>&1; then
  if command -v apt-get >/dev/null 2>&1; then
    apt-get update
    DEBIAN_FRONTEND=noninteractive apt-get install -y cron
  else
    echo "Daemon cron tidak tersedia dan tidak dapat dipasang otomatis." >&2
    exit 1
  fi
fi
mkdir -p "$APP_DIR/writable/cache"
chmod +x "$APP_DIR/scripts/update-worker.sh" "$APP_DIR/scripts/update-aapanel.sh"

CRON_FILE="/etc/cron.d/customer-portal-app-update"
printf '* * * * * root /bin/bash %s/scripts/update-worker.sh >/dev/null 2>&1\n' "$APP_DIR" > "$CRON_FILE"
chmod 644 "$CRON_FILE"

if command -v systemctl >/dev/null 2>&1; then
  systemctl enable --now cron 2>/dev/null || systemctl enable --now crond 2>/dev/null || true
fi

if getent group www >/dev/null 2>&1; then
  chgrp www "$APP_DIR/writable/cache"
  chmod 775 "$APP_DIR/writable/cache"
fi

echo "Worker update Customer Portal berhasil dipasang."
echo "Cron akan memeriksa antrean setiap menit; PHP-FPM tidak memerlukan exec() atau proc_open()."
