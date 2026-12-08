-- =============================================================================
-- Palestine Day 2026 — PENYESUAIAN: nilai enum terverifikasi_ots & tabel kit scan
-- Tabel : pl_2026_pendaftaran  (ALTER — meluaskan satu ENUM)
--         pl_2026_kit_scan     (CREATE — tabel baru)
-- Target: sekolah_db  (koneksi Laravel `mysql_secondary`)
-- Sifat : idempotent — aman dijalankan ulang
--
-- Dijalankan MANUAL. Folder ini bukan migrasi Laravel dan tidak pernah
-- dieksekusi otomatis oleh `php artisan migrate`.
--
-- =============================================================================
-- BERKAS INI MELUNASI UTANG REPO
-- =============================================================================
-- Kedua hal di bawah SUDAH ADA di database sekolah jauh sebelum berkas ini
-- ditulis — diubah langsung lewat phpMyAdmin, saat alur on-the-spot masih
-- dirancang. Akibatnya repo dan database tidak sepakat: siapa pun yang membangun
-- ulang database dari folder ini akan mendapat struktur yang BEDA dari yang
-- berjalan sekarang, dan perbedaannya muncul sebagai bug, bukan sebagai pesan
-- yang jelas.
--
-- Berkas ini menuliskan keduanya apa adanya, TANPA mengubah apa pun di database
-- yang sudah berjalan. Perhatikan sifatnya yang tidak biasa: seluruh langkahnya
-- akan melaporkan "lewati" di server sekarang, dan itu memang hasil yang benar.
-- Gunanya baru terasa di database yang dibangun ulang.
--
-- =============================================================================
-- 1. NILAI ENUM terverifikasi_ots
-- =============================================================================
-- Baris on-the-spot TIDAK boleh berstatus 'terverifikasi' polos. Status itu
-- dipakai jalur transfer, dan laporan keuangan perlu memisahkan uang yang
-- berpindah tangan di meja dari uang yang masuk lewat rekening. Kalau keduanya
-- memakai nilai yang sama, pemisahan itu hanya bisa dilakukan lewat
-- `tipe_pendaftaran` — padahal yang ingin dipisahkan adalah CARA BAYARNYA, dan
-- satu baris OTS yang ternyata dibayar via QRIS tetap harus muncul di sisi QRIS.
--
-- Status 'terverifikasi_ots' juga yang membuat pencarian nominal kembar dan
-- selisih bayar (lihat bagian QUERY SIAP PAKAI di berkas 03) bisa dibatasi ke
-- baris OTS saja.
--
-- =============================================================================
-- 2. TABEL pl_2026_kit_scan
-- =============================================================================
-- Satu baris per peserta yang SUDAH MENERIMA KIT. Dipisah dari pl_2026_peserta
-- karena alasan yang sama seperti `nominal_dibayar` dipisah dari
-- `total_pembayaran`: yang dicatat di sini bukan sifat pesertanya, melainkan
-- PERISTIWA — kapan, oleh siapa, dan dengan catatan apa kit itu diserahkan.
--
-- Peristiwa bisa terjadi lebih dari sekali (kit hilang lalu diganti), dan
-- pemisahan ini membuat penyerahan ulang tercatat sebagai baris tersendiri alih-
-- alih menimpa jejak yang lama.
--
-- UNIQUE KEY pada `no_peserta` menegakkan aturan yang lebih ketat dari itu:
-- satu peserta, satu kit. Penyerahan ulang karena kit hilang saat ini TIDAK
-- didukung — constraint-nya akan menolaknya, dan penggantian kit harus dicatat
-- manual di luar tabel ini. Itu kondisi hari ini, bukan rancangan ideal, dan
-- sengaja dituliskan di sini supaya tidak ditemukan mendadak saat acara.
--
-- `kit_diambil_pada` adalah DATETIME NOT NULL tanpa nilai bawaan. Setiap INSERT
-- ke tabel ini WAJIB menyertakannya; lupa mengisi bukan menghasilkan kolom
-- kosong, melainkan error. Jalur OTS mengisinya bersamaan dengan is_hadir.
-- =============================================================================

USE sekolah_db;

-- -----------------------------------------------------------------------------
-- 1. Luaskan ENUM status_bayar
-- -----------------------------------------------------------------------------
-- MODIFY menulis ulang seluruh definisi kolom, jadi NOT NULL, DEFAULT, dan
-- urutan nilainya harus disebut ulang persis. Kalau salah satu terlewat,
-- kolomnya berubah perilaku tanpa peringatan apa pun — dan karena itu seluruh
-- definisi di bawah disalin dari definisi aslinya, bukan disingkat.
SET @ddl := (
    SELECT IF(
        LOCATE('terverifikasi_ots', COLUMN_TYPE) = 0,
        'ALTER TABLE pl_2026_pendaftaran
             MODIFY COLUMN status_bayar ENUM(
                 ''menunggu_pembayaran'',''menunggu_verifikasi'',''terverifikasi'',
                 ''ditolak'',''dibatalkan'',''terverifikasi_ots'')
                 NOT NULL DEFAULT ''menunggu_pembayaran'''
        ,
        'SELECT ''lewati: nilai terverifikasi_ots sudah ada di ENUM status_bayar'' AS info'
    )
    FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME   = 'pl_2026_pendaftaran'
      AND COLUMN_NAME  = 'status_bayar'
);
PREPARE stmt FROM @ddl;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- -----------------------------------------------------------------------------
-- 2. Tabel pl_2026_kit_scan
-- -----------------------------------------------------------------------------
-- CREATE TABLE IF NOT EXISTS sudah idempoten dengan sendirinya, jadi tidak perlu
-- dibungkus penjaga information_schema. Yang TIDAK dijaga cara ini adalah tabel
-- yang sudah ada dengan struktur berbeda — dan itu justru disengaja: kalau
-- strukturnya berbeda, kita ingin tahu, bukan ingin ditimpa.
CREATE TABLE IF NOT EXISTS pl_2026_kit_scan (
    id               BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    id_pendaftaran   VARCHAR(30)     NOT NULL,
    id_peserta       BIGINT UNSIGNED NULL,
    no_peserta       VARCHAR(40)     NOT NULL,
    kit_diambil_pada DATETIME        NOT NULL COMMENT 'Waktu kit diserahkan — WAJIB diisi, tidak ada nilai bawaan',
    dicatat_oleh     VARCHAR(100)    NULL COMMENT 'Panitia yang menyerahkan, ditulis "nama (NIK)"',
    catatan          TEXT            NULL,
    created_at       TIMESTAMP       NULL DEFAULT NULL,
    updated_at       TIMESTAMP       NULL DEFAULT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY pl_2026_kit_scan_no_peserta_unique (no_peserta),
    KEY pl_2026_kit_scan_id_pendaftaran_index (id_pendaftaran)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================================================
-- VERIFIKASI
-- =============================================================================

-- Harus memuat keenam nilai, dengan terverifikasi_ots di urutan terakhir.
SELECT COLUMN_TYPE AS enum_status_bayar
FROM information_schema.COLUMNS
WHERE TABLE_SCHEMA = DATABASE()
  AND TABLE_NAME   = 'pl_2026_pendaftaran'
  AND COLUMN_NAME  = 'status_bayar';

-- Harus menampilkan delapan kolom. Kolom `catatan` yang NULL diperbolehkan;
-- `kit_diambil_pada` yang NULL tidak — dan itu memang yang diinginkan.
SHOW COLUMNS FROM pl_2026_kit_scan;

-- Harus menampilkan dua index: PRIMARY dan pl_2026_kit_scan_no_peserta_unique.
SHOW INDEX FROM pl_2026_kit_scan;

-- Berapa peserta yang statusnya sudah OTS, dan berapa yang kit-nya sudah
-- tercatat. Angka pertama yang lebih besar dari kedua BUKAN kerusakan: panitia
-- boleh menyerahkan kit belakangan lewat halaman scan. Yang perlu ditelusuri
-- justru sebaliknya — kit tercatat untuk pendaftaran yang tidak berstatus OTS.
SELECT
    (SELECT COUNT(*) FROM pl_2026_pendaftaran WHERE status_bayar = 'terverifikasi_ots') AS pendaftaran_ots,
    (SELECT COUNT(*) FROM pl_2026_kit_scan)                                              AS kit_tercatat;

-- Kit yang tercatat tetapi pendaftarannya BUKAN OTS. Idealnya kosong; kalau
-- tidak, ada jalur lain yang menulis ke pl_2026_kit_scan tanpa lewat alur OTS.
--   SELECT k.* FROM pl_2026_kit_scan k
--   JOIN pl_2026_pendaftaran p ON p.id_pendaftaran = k.id_pendaftaran
--   WHERE p.status_bayar <> 'terverifikasi_ots';

-- =============================================================================
-- UJI YANG WAJIB DILEWATI SEBELUM DIPERCAYA
-- =============================================================================
-- Dijalankan di dalam transaksi yang di-ROLLBACK, supaya tabelnya tidak kotor.
--
--   START TRANSACTION;
--
--   -- (a) Status baru diterima database.
--   INSERT INTO pl_2026_pendaftaran
--       (id_pendaftaran, tgl_daftar, email, jumlah_peserta, kategori_peserta,
--        total_tanpa_kode_unik, kode_unik, total_pembayaran,
--        tipe_pendaftaran, status_bayar)
--   VALUES
--       ('UJI-OTS', '2026-11-04', 'ots@contoh.id', 1, 'eksternal',
--        15000, 50, 15050, 'on_the_spot', 'terverifikasi_ots');
--   -- ^ harus berhasil
--
--   -- (b) no_peserta kembar ditolak.
--   INSERT INTO pl_2026_kit_scan
--       (id_pendaftaran, no_peserta, kit_diambil_pada, dicatat_oleh)
--   VALUES ('UJI-OTS', 'PLD26-UJI-1', NOW(), 'Uji (Y20160710007)');
--   INSERT INTO pl_2026_kit_scan
--       (id_pendaftaran, no_peserta, kit_diambil_pada, dicatat_oleh)
--   VALUES ('UJI-OTS', 'PLD26-UJI-1', NOW(), 'Uji (Y20160710007)');
--   -- ^ harus gagal: Duplicate entry 'PLD26-UJI-1' for key
--   --   'pl_2026_kit_scan_no_peserta_unique'
--
--   -- (c) kit_diambil_pada tanpa nilai ditolak.
--   INSERT INTO pl_2026_kit_scan (id_pendaftaran, no_peserta)
--   VALUES ('UJI-OTS', 'PLD26-UJI-2');
--   -- ^ harus gagal: Field 'kit_diambil_pada' doesn't have a default value
--
--   ROLLBACK;
--
-- =============================================================================
-- CATATAN UNTUK PEMBANGUNAN ULANG DATABASE
-- =============================================================================
-- Urutan menjalankan berkas di folder ini:
--
--   01_create_pl_2026_pendaftaran.sql      <- skema dasar, TANPA kolom OTS
--   02_create_pl_2026_peserta.sql
--   03_create_pl_2026_akses.sql
--   __pld2026_barulagi_01_tipe_pendaftaran.sql   <- menambah tipe_pendaftaran, ots_by, ots_at
--   __pld2026_barulagi_02_pengaturan.sql
--   __pld2026_barulagi_03_kunci_unik_online.sql  <- kolom generated + unique online-only
--   __pld2026_barulagi_04_kit_scan.sql           <- berkas ini
--
-- Berkas 01 sengaja TIDAK diubah untuk memuat kolom OTS. Ia adalah potret
-- skema pada saat ditulis, dan potret yang diedit belakangan berhenti menjadi
-- potret: database yang dibangun bulan lalu tidak bisa lagi dibandingkan dengan
-- yang dibangun hari ini. Perubahan sesudahnya masuk lewat berkas barulagi.
-- =============================================================================
