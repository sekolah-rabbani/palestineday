-- =============================================================================
-- Palestine Day 2026 — PENYESUAIAN: penanda kurang bayar
-- Tabel : pl_2026_pendaftaran  (ALTER — menambah kolom & index)
-- Target: sekolah_db  (koneksi Laravel `mysql_secondary`)
-- Sifat : idempotent — aman dijalankan ulang
--
-- Dijalankan MANUAL. Folder ini bukan migrasi Laravel dan tidak pernah
-- dieksekusi otomatis oleh `php artisan migrate`.
--
-- =============================================================================
-- SAMA SEPERTI BERKAS 04 DAN 05: MELUNASI UTANG REPO
-- =============================================================================
-- Kolom `is_minus` SUDAH ADA di sekolah_db jauh sebelum berkas ini ditulis —
-- dibuat langsung lewat phpMyAdmin saat aturan kurang bayar masih dirancang,
-- bersamaan dengan baris-baris uji yang memakainya. Akibatnya repo dan database
-- tidak sepakat: siapa pun yang membangun ulang database dari folder ini akan
-- mendapat struktur yang BEDA dari yang berjalan sekarang.
--
-- Berkas ini menuliskan strukturnya APA ADANYA, TANPA mengubah apa pun di
-- database yang sudah berjalan. Langkah 1 akan melaporkan "lewati" di server
-- sekarang, dan itu memang hasil yang benar. Gunanya baru terasa di database
-- yang dibangun ulang.
--
-- Kalau Anda menulis ulang berkas ini dari database yang sedang berjalan,
-- jangan mengarang strukturnya — jalankan `SHOW FULL COLUMNS FROM
-- pl_2026_pendaftaran` dan salin hasilnya. Definisi dan komentar di bawah
-- disalin dari situ, termasuk sifatnya yang boleh NULL.
--
-- Yang BENAR-BENAR baru di berkas ini adalah langkah 2: index-nya belum
-- pernah dipasang di database mana pun.
--
-- =============================================================================
-- MASALAH YANG DIPECAHKAN
-- =============================================================================
-- API verifikasi pembayaran (POST /api/pld2026/verifikasi) menghitung angka
-- donasi dari uang yang BENAR-BENAR masuk — kolom `nominal_dibayar` — bukan
-- lagi selalu dari `nominal_donasi + kode_unik`.
--
-- Selama selisih kurangnya masih bisa diserap `kode_unik`, semuanya beres:
-- pendaftar yang membayar `total_tanpa_kode_unik` (melewatkan ujung ganjilnya)
-- cukup dicatat dengan kode unik yang tersisa. Yang TIDAK bisa diserap adalah
-- kurang bayar yang sungguhan — dan di situlah barisnya berhenti.
--
-- Baris seperti itu TIDAK boleh dicatat sebagai terverifikasi: uangnya belum
-- cukup, dan mencatat donasinya berarti membukukan angka yang tidak pernah
-- masuk rekening. Endpoint-nya karena itu MENURUNKAN status_bayar kembali ke
-- `menunggu_verifikasi` (online) / `terverifikasi_ots` (on-the-spot) dan
-- menandai barisnya lewat kolom ini, supaya panitia bisa menyaringnya dan
-- memutuskan sendiri.
--
-- =============================================================================
-- KENAPA PERLU PENANDA, PADAHAL SUDAH ADA nominal_dibayar
-- =============================================================================
-- `nominal_dibayar` sendiri sudah bisa dipakai untuk menghitung selisihnya
-- (query rekonsiliasinya ada di akhir `_03_`). Yang belum ada adalah penanda
-- bahwa selisih itu SUDAH DIPUTUSKAN panitia — dibiarkan menunggu, atau
-- memang disengaja.
--
-- Bedanya nyata, dan sudah terbukti di data yang berjalan: salah satu baris
-- ber-`is_minus` 1 sudah kembali `terverifikasi` dengan nominal_dibayar yang
-- sama persis dengan total_pembayaran. Tanpa kolom ini, query rekonsiliasi
-- akan terus memunculkannya sebagai masalah yang belum ditangani, padahal
-- sudah.
--
-- PERILAKU YANG DISENGAJA: kolom ini TIDAK PERNAH dikembalikan ke 0 oleh
-- aplikasi. Ia catatan fakta bahwa baris itu pernah kurang bayar — bukan
-- daftar kerja. Yang menutup kasusnya adalah keputusan panitia, bukan
-- penghapusan jejak.
--
-- =============================================================================
-- KENAPA BENTUKNYA BERBELIT
-- =============================================================================
-- Sama seperti `_03_` sampai `_05_`: MySQL 8.0 tidak mendukung `ADD COLUMN IF
-- NOT EXISTS` maupun `ADD INDEX IF NOT EXISTS` (keduanya fitur MariaDB),
-- sedangkan berkas ini harus aman dijalankan dua kali. Karena itu tiap langkah
-- dibungkus penjaga information_schema + PREPARE/EXECUTE.
-- =============================================================================

USE sekolah_db;

-- -----------------------------------------------------------------------------
-- 1. Kolom is_minus
-- -----------------------------------------------------------------------------
-- Definisi dan komentarnya disalin dari yang berjalan, TERMASUK `NULL` yang
-- diperbolehkan. Berkas ini tidak memperketatnya menjadi NOT NULL: mengubah
-- kolom yang sudah berisi data dan sudah dibaca panel admin bukan urusan
-- berkas pelengkap, dan NULL di sini tidak merugikan — aplikasi membacanya
-- lewat cast integer, sehingga NULL dan 0 sama-sama berarti "tidak ditandai".
SET @ddl := (
    SELECT IF(
        COUNT(*) = 0,
        'ALTER TABLE pl_2026_pendaftaran
             ADD COLUMN is_minus TINYINT(1) NULL DEFAULT 0
                 COMMENT ''Bernilai 1 jika ternyata nominal_dibayar itu kurang dari yang seharusnya dibayar dan kode_unik tidak bisa menutup kekurangan bayar tersebut''
                 AFTER catatan_bayar',
        'SELECT ''lewati: kolom is_minus sudah ada'' AS info'
    )
    FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME   = 'pl_2026_pendaftaran'
      AND COLUMN_NAME  = 'is_minus'
);
PREPARE stmt FROM @ddl;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- -----------------------------------------------------------------------------
-- 2. Index untuk menyaring barisnya
-- -----------------------------------------------------------------------------
-- Ini satu-satunya langkah yang benar-benar mengubah sesuatu di server yang
-- sudah berjalan: index-nya belum pernah dipasang.
--
-- Query "baris mana saja yang masih menunggu keputusan panitia" akan sering
-- dijalankan, dan ia menyaring kolom yang bernilai 0 (atau NULL) untuk hampir
-- seluruh tabel — bentuk yang tepat untuk index.
SET @ddl := (
    SELECT IF(
        COUNT(*) = 0,
        'ALTER TABLE pl_2026_pendaftaran
             ADD INDEX ix_pl2026_is_minus (is_minus)',
        'SELECT ''lewati: index ix_pl2026_is_minus sudah ada'' AS info'
    )
    FROM information_schema.STATISTICS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME   = 'pl_2026_pendaftaran'
      AND INDEX_NAME   = 'ix_pl2026_is_minus'
);
PREPARE stmt FROM @ddl;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- =============================================================================
-- VERIFIKASI
-- =============================================================================
-- Keduanya harus menampilkan barisnya. `Null` pada is_minus bernilai YES, dan
-- `Default` bernilai 0 — persis seperti yang berjalan.
--
--   SHOW FULL COLUMNS FROM pl_2026_pendaftaran LIKE 'is_minus';
--   SHOW INDEX      FROM pl_2026_pendaftaran WHERE Key_name = 'ix_pl2026_is_minus';
--
-- Untuk melihat baris yang MENUNGGU KEPUTUSAN PANITIA:
--
--   SELECT id_pendaftaran, tipe_pendaftaran, status_bayar,
--          total_pembayaran, nominal_dibayar, kode_unik,
--          (nominal_dibayar - total_pembayaran) AS selisih,
--          catatan_bayar
--     FROM pl_2026_pendaftaran
--    WHERE is_minus = 1
--    ORDER BY tgl_konfirmasi DESC;
--
-- `selisih` negatif = kurang bayar. Baris yang `selisih`-nya 0 atau positif
-- berarti sudah dibereskan sesudah ditandai — dan itu memang keadaannya,
-- karena penandanya tidak pernah dihapus. Lihat catatan "PERILAKU YANG
-- DISENGAJA" di atas.
-- =============================================================================
