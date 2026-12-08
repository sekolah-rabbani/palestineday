#!/usr/bin/env bash
# Skrip sekali pakai: jalankan berkas __pld2026_barulagi_*.sql terhadap database
# sementara, dua kali, memakai klien mysql yang asli — sama seperti cara
# pemiliknya menjalankannya. Database sementaranya dibuang lagi di akhir.
# Hapus berkas ini setelah dipakai.

set -u

MYSQL="/c/laragon/bin/mysql/mysql-8.0.30-winx64/bin/mysql.exe"

# Ambil kredensial dari .env.
set -a
. <(grep -E '^DB_SECONDARY_(HOST|PORT|USERNAME|PASSWORD)=' .env | sed 's/DB_SECONDARY_/DB_/')
set +a

ARGS=(-h "${DB_HOST:-127.0.0.1}" -P "${DB_PORT:-3306}" -u "${DB_USERNAME:-root}")
[ -n "${DB_PASSWORD:-}" ] && ARGS+=("-p$DB_PASSWORD")

UJI="pld2026_uji_idempotent"

# Berkasnya diawali "USE sekolah_db;" supaya aman dijalankan tanpa argumen
# database. Di sini itu perlu dialihkan ke database uji — kalau tidak, seluruh
# ujinya justru menulis ke sekolah_db yang sungguhan.
alihkan() {
  sed "s/^USE[[:space:]]\+sekolah_db[[:space:]]*;/USE \`$UJI\`;/I" "$1"
}


echo "Database uji : $UJI"
"$MYSQL" "${ARGS[@]}" -e "DROP DATABASE IF EXISTS \`$UJI\`; CREATE DATABASE \`$UJI\` DEFAULT CHARSET utf8mb4 COLLATE utf8mb4_unicode_ci" || exit 1

# Tabel dasar 2026, supaya berkas barulagi punya sasaran seperti di produksi.
for f in 01_create_pl_2026_pendaftaran 02_create_pl_2026_peserta 03_create_pl_2026_akses; do
  alihkan "__sql_pld_2026/$f.sql" | "$MYSQL" "${ARGS[@]}" "$UJI" || { echo "GAGAL: $f"; exit 1; }
done
echo "Tabel dasar dibuat."

# Satu baris lama, untuk membuktikan ALTER-nya tidak merusak baris yang sudah
# ada dan baris itu ikut jadi 'online'.
"$MYSQL" "${ARGS[@]}" "$UJI" -e "
INSERT INTO pl_2026_pendaftaran
  (id_pendaftaran, tgl_daftar, email, no_kontak, kategori_peserta, kota, unit, jumlah_peserta,
   biaya_pendaftaran, nominal_donasi, kontribusi_operasional, total_tanpa_kode_unik, kode_unik,
   total_pembayaran, status_bayar, setuju_kebenaran, setuju_dokumentasi)
  VALUES ('PLD26INARC202609170001','2026-09-17','uji@contoh.com','62811','internal','Bandung','ARC',1,
          15000,25000,0,40000,123,40123,'terverifikasi',1,1)" || exit 1
echo "Satu baris lama disisipkan."

for putaran in 1 2; do
  echo
  echo "=== Putaran $putaran ==="
  for f in __pld2026_barulagi_01_tipe_pendaftaran __pld2026_barulagi_02_pengaturan; do
    if alihkan "__sql_pld_2026/$f.sql" | "$MYSQL" "${ARGS[@]}" "$UJI" > /tmp/sql-out.txt 2>&1; then
      echo "  OK   $f.sql"
    else
      echo "  GAGAL $f.sql"; cat /tmp/sql-out.txt; exit 1
    fi
  done
done

echo
echo "=== Hasil ==="
"$MYSQL" "${ARGS[@]}" "$UJI" -e "
SELECT COLUMN_NAME, COLUMN_TYPE, IS_NULLABLE, COLUMN_DEFAULT
  FROM information_schema.COLUMNS
 WHERE TABLE_SCHEMA='$UJI' AND TABLE_NAME='pl_2026_pendaftaran'
   AND COLUMN_NAME IN ('tipe_pendaftaran','ots_by','ots_at')
 ORDER BY COLUMN_NAME;
SELECT COUNT(*) AS jml_kolom_baru
  FROM information_schema.COLUMNS
 WHERE TABLE_SCHEMA='$UJI' AND TABLE_NAME='pl_2026_pendaftaran'
   AND COLUMN_NAME IN ('tipe_pendaftaran','ots_by','ots_at');
SELECT IFNULL(INDEX_NAME,'TIDAK ADA') AS index_tipe
  FROM information_schema.STATISTICS
 WHERE TABLE_SCHEMA='$UJI' AND TABLE_NAME='pl_2026_pendaftaran'
   AND INDEX_NAME='idx_pl2026_tipe' LIMIT 1;
SELECT id_pendaftaran, tipe_pendaftaran, ots_by, ots_at, total_pembayaran
  FROM pl_2026_pendaftaran;
SELECT COUNT(*) AS jml_pengaturan FROM pl_2026_pengaturan;
SELECT COUNT(*) AS jml_pengaturan_ganda FROM (
  SELECT kunci FROM pl_2026_pengaturan GROUP BY kunci HAVING COUNT(*) > 1) x;
SELECT COUNT(*) AS json_rusak FROM pl_2026_pengaturan
 WHERE tipe='json' AND nilai IS NOT NULL AND NOT JSON_VALID(nilai);
SELECT kunci, tipe, LEFT(nilai,60) AS nilai FROM pl_2026_pengaturan ORDER BY grup, urutan;"

echo
echo "=== Nilai panitia tidak boleh tertimpa saat berkas dijalankan ulang ==="
"$MYSQL" "${ARGS[@]}" "$UJI" -e "UPDATE pl_2026_pengaturan SET nilai='20000' WHERE kunci='biaya_pendaftaran'"
alihkan "__sql_pld_2026/__pld2026_barulagi_02_pengaturan.sql" | "$MYSQL" "${ARGS[@]}" "$UJI" > /dev/null 2>&1
"$MYSQL" "${ARGS[@]}" "$UJI" -e "SELECT IF(nilai='20000','OK — nilai panitia dipertahankan','BAHAYA — nilai tertimpa') AS hasil
                                  FROM pl_2026_pengaturan WHERE kunci='biaya_pendaftaran'"

echo
echo "=== Rollback 99_ ==="
alihkan "__sql_pld_2026/99_drop_pl_2026_tables.sql" | "$MYSQL" "${ARGS[@]}" "$UJI" > /dev/null 2>&1
"$MYSQL" "${ARGS[@]}" "$UJI" -e "SELECT COUNT(*) AS sisa_tabel_pl_2026
  FROM information_schema.TABLES WHERE TABLE_SCHEMA='$UJI' AND TABLE_NAME LIKE 'pl_2026%'"

"$MYSQL" "${ARGS[@]}" -e "DROP DATABASE \`$UJI\`"
echo
echo "Database uji sudah dibuang."
