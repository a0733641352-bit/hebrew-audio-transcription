#!/bin/sh
set -eu
mkdir -p "${DATA_DIR:-/var/data}/audio" "${DATA_DIR:-/var/data}/transcripts"
uvicorn app:app --host 127.0.0.1 --port 8011 &
exec php -S 0.0.0.0:${PORT:-10000} -t /app /app/router.php
