-- =============================================================================
-- Palestine Day 2026 — PENYESUAIAN: riwayat verifikasi & pembatalan pembayaran
-- Tabel : pl_2026_verifikasi_log  (CREATE)
-- Target: sekolah_db  (koneksi Laravel `mysql_secondary`)
-- Sifat : idempotent — aman dijalankan ulang
--
-- Dijalankan MANUAL. Folder ini bukan migrasi Laravel dan tidak pernah
-- dieksekusi otomatis oleh `php artisan migrate`.
--
-- =============================================================================
-- MASALAH YANG DIPECAHKAN
-- =============================================================================
-- Verifikasi pembayaran menaikkan status_bayar ke 'terverifikasi' dan menulis
-- satu baris PAID ke tbl_daftar_donasi (database lain). Kalau ternyata itu
-- salah input (human error), tidak ada satu pun tempat yang menyimpan keadaan
-- SEBELUM verifikasi:
--
--   * status_bayar hanya berisi nilai sekarang, sehingga status tujuan saat
--     pembatalan harus ditebak — 'menunggu_verifikasi' untuk pendaftaran
--     online, 'terverifikasi_ots' untuk on-the-spot;
--   * tbl_daftar_donasi hanya menyimpan angka yang sudah tercatat, bukan
--     angka sebelumnya maupun alasan perubahannya.
--
-- Tabel ini menjawab keduanya. Ia ditulis oleh:
--
--   Pld2026VerifikasiLog::catat()  — dari API verifikasi dan API batal
--   POST /api/pld2026/batal-verifikasi — endpoint pembatalan resmi
--
-- =============================================================================
-- KENAPA `status` TIGA NILAI, BUKAN SATU BARIS PER KEJADIAN SAJA
-- =============================================================================
-- Pembatalan menyentuh dua database yang tidak bisa satu transaksi. Baris
-- `proses` ditulis SEBELUM perubahan pertama, lalu diperbarui menjadi `selesai`
-- atau `gagal` di akhir. Baris yang berhenti di `proses` karena server mati di
-- tengah jalan adalah satu-satunya cara mengetahui bahwa ada pembatalan yang
-- belum tuntas — tanpa itu, keadaannya tidak bisa dibedakan dari pembatalan
-- yang tidak pernah diminta.
-- =============================================================================

USE sekolah_db;

CREATE TABLE IF NOT EXISTS pl_2026_verifikasi_log (
    id               BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,

    -- Tanpa foreign key: pl_2026_pendaftaran boleh dihapus/dibersihkan, dan
    -- riwayatnya justru yang menjelaskan apa yang pernah terjadi padanya.
    id_pendaftaran   VARCHAR(30)  NOT NULL,

    -- verifikasi | batal | koreksi  (lihat konstanta di model)
    aksi             VARCHAR(20)  NOT NULL,

    -- proses | selesai | gagal
    status           VARCHAR(20)  NOT NULL DEFAULT 'selesai',

    status_sebelum   VARCHAR(30)  NULL,
    status_sesudah   VARCHAR(30)  NULL,

    -- Diambil dari tbl_daftar_donasi (database lain). NULL = tidak ada baris
    -- donasi yang tersentuh oleh perubahan ini.
    nominal_sebelum  DOUBLE(12,0) NULL,
    nominal_sesudah  DOUBLE(12,0) NULL,
    donasi_id        BIGINT UNSIGNED NULL,

    alasan           VARCHAR(500) NULL,
    oleh             VARCHAR(100) NULL,

    -- Asal penulisan: api | panel | cron
    sumber           VARCHAR(20)  NOT NULL DEFAULT 'api',

    request_id       VARCHAR(100) NULL,

    created_at       TIMESTAMP    NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at       TIMESTAMP    NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

    PRIMARY KEY (id),

    -- Pertanyaan yang paling sering: "riwayat pendaftaran ini apa saja,
    -- urut waktu?" — bentuk yang tepat untuk index gabungan.
    KEY ix_pl2026_verif_log_pendaftaran (id_pendaftaran, created_at),

    -- "Pembatalan mana yang belum tuntas?" menyaring kolom ini.
    KEY ix_pl2026_verif_log_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================================================
-- VERIFIKASI
-- =============================================================================
--   SHOW CREATE TABLE pl_2026_verifikasi_log;
--
-- Riwayat satu pendaftaran:
--
--   SELECT aksi, status, status_sebelum, status_sesudah,
--          nominal_sebelum, nominal_sesudah, oleh, alasan, created_at
--     FROM pl_2026_verifikasi_log
--    WHERE id_pendaftaran = '<ID>'
--    ORDER BY created_at;
--
-- Pembatalan yang belum tuntas (harus kosong; kalau tidak, jalankan ulang
-- endpoint batal-verifikasi untuk id yang sama):
--
--   SELECT id_pendaftaran, aksi, status, alasan, oleh, created_at
--     FROM pl_2026_verifikasi_log
--    WHERE status = 'proses'
--    ORDER BY created_at DESC;
-- =============================================================================
