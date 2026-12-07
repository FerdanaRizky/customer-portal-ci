#!/usr/bin/env bash
set -Eeuo pipefail

APP_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
CACHE_DIR="$APP_DIR/writable/cache"
QUEUE="$CACHE_DIR/application-update.request"
STATUS="$CACHE_DIR/application-update.status"
LOG="$CACHE_DIR/application-update.log"
LOCK="$CACHE_DIR/application-update-worker.lock"

[[ -d "$CACHE_DIR" ]] || exit 0
[[ -f "$QUEUE" ]] || exit 0
command -v flock >/dev/null 2>&1 || exit 1

exec 9>"$LOCK"
flock -n 9 || exit 0
[[ -f "$QUEUE" ]] || exit 0

REQUEST_TMP="$QUEUE.processing"
mv "$QUEUE" "$REQUEST_TMP" 2>/dev/null || exit 0
: > "$LOG"
printf 'running' > "$STATUS"
chmod 664 "$STATUS" 2>/dev/null || true
{
  printf '\n[%s] Worker memulai update dari antrean panel.\n' "$(date '+%Y-%m-%d %H:%M:%S')"
  if /bin/bash "$APP_DIR/scripts/update-aapanel.sh"; then
    git -C "$APP_DIR" -c safe.directory="$APP_DIR" rev-parse --short HEAD > "$CACHE_DIR/application-update.version"
    printf '0' > "$STATUS"
    printf '[%s] Update selesai dengan sukses.\n' "$(date '+%Y-%m-%d %H:%M:%S')"
  else
    code=$?
    printf '%s' "$code" > "$STATUS"
    printf '[%s] Update gagal dengan exit code %s.\n' "$(date '+%Y-%m-%d %H:%M:%S')" "$code"
  fi
} >> "$LOG" 2>&1
chmod 664 "$STATUS" "$LOG" 2>/dev/null || true
rm -f "$REQUEST_TMP"
