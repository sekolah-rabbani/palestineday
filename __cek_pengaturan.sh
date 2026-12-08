#!/usr/bin/env bash
# Skrip sekali pakai. Lihat __cek_pengaturan.php.
set -eu
MYSQL="/c/laragon/bin/mysql/mysql-8.0.30-winx64/bin/mysql.exe"
set -a; . <(grep -E '^DB_SECONDARY_(HOST|PORT|USERNAME|PASSWORD)=' .env | sed 's/DB_SECONDARY_/DB_/'); set +a
ARGS=(-h "${DB_HOST:-127.0.0.1}" -P "${DB_PORT:-3306}" -u "${DB_USERNAME:-root}")
[ -n "${DB_PASSWORD:-}" ] && ARGS+=("-p$DB_PASSWORD")

UJI=pld2026_uji_pengaturan
"$MYSQL" "${ARGS[@]}" -e "DROP DATABASE IF EXISTS \`$UJI\`; CREATE DATABASE \`$UJI\` DEFAULT CHARSET utf8mb4 COLLATE utf8mb4_unicode_ci"
sed "s/^USE[[:space:]]\+sekolah_db[[:space:]]*;/USE \`$UJI\`;/I" __sql_pld_2026/__pld2026_barulagi_02_pengaturan.sql \
  | "$MYSQL" "${ARGS[@]}" "$UJI"
"C:/laragon/bin/php/php-8.1.10-Win32-vs16-x64/php.exe" __cek_pengaturan.php
