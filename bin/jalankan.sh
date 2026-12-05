#!/bin/sh
# Menjalankan MenfessHub di http://localhost:8000 (hanya dapat diakses dari komputer ini).
cd "$(dirname "$0")/.." || exit 1
PORT="${1:-8000}"
[ -f config/lokal.php ] || php bin/siapkan.php --demo || exit 1
echo "MenfessHub: http://localhost:$PORT  (Ctrl+C untuk berhenti)"
PHP_CLI_SERVER_WORKERS=4 exec php \
  -d upload_max_filesize=8M -d post_max_size=10M -d memory_limit=192M \
  -d expose_php=0 -d display_errors=0 -d log_errors=1 \
  -S "localhost:$PORT" -t public public/index.php
