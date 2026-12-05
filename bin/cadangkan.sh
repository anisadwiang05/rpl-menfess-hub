#!/bin/sh
# Cadangan basis data dan foto (NFR-03). Jadwalkan harian lewat cron atau launchd pada server.
cd "$(dirname "$0")/.." || exit 1
umask 077
CAP=$(date +%Y%m%d-%H%M%S)
mkdir -p storage/cadangan
mysqldump -u "${MYSQL_ADMIN_USER:-root}" -h 127.0.0.1 --single-transaction --triggers menfesshub > "storage/cadangan/db-$CAP.sql" || exit 1
tar -czf "storage/cadangan/berkas-$CAP.tar.gz" -C storage foto profil ktm || exit 1
echo "Cadangan tersimpan di storage/cadangan/ ($CAP). Pemulihan: mysql menfesshub < db-$CAP.sql lalu ekstrak arsip ke storage/."
