-- =============================================================================
-- Palestine Day 2026 — PENYESUAIAN: tipe pendaftaran
-- Tabel : pl_2026_pendaftaran  (ALTER — menambah kolom, tidak menghapus apa pun)
-- Target: sekolah_db  (koneksi Laravel `mysql_secondary`)
-- Sifat : idempotent — aman dijalankan ulang
--
-- Dijalankan MANUAL. Folder ini bukan migrasi Laravel dan tidak pernah
-- dieksekusi otomatis oleh `php artisan migrate`.
--
-- =============================================================================
-- KENAPA KOLOM INI ADA
-- =============================================================================
-- Sampai sekarang semua pendaftaran diperlakukan sama, padahal panitia akan
-- membuka DUA jalur:
--
--   online       — lewat formulir /pld2026/pendaftaran selama masa pendaftaran
--   on_the_spot  — di lokasi acara, kemungkinan besar diinput panitia sendiri
--
-- Tanpa penanda tipe, kedua jalur itu tercampur di satu tabel dan tidak ada cara
-- memisahkannya saat rekap. Kolom `tipe_pendaftaran` yang memisahkannya.
--
-- `ots_by` menyimpan NOMOR INDUK KARYAWAN (NIK) panitia yang menginput. Gunanya
-- bukan sekadar jejak audit: dari NIK bisa ditelusuri unit kerja, sehingga
-- ketahuan pendaftaran on-the-spot itu masuk dari lokasi mana dan oleh siapa.
-- Kolomnya sengaja VARCHAR bebas, bukan relasi ke tabel pegawai — modul ini
-- tidak boleh terkunci pada skema kepegawaian yang di luar kendalinya.
--
-- `ots_at` adalah waktu pencatatan di lokasi. Terpisah dari created_at karena
-- pendaftaran on-the-spot bisa saja disalin dari catatan kertas keesokan
-- harinya — yang dicatat di sini adalah kapan orangnya mendaftar, bukan kapan
-- barisnya dibuat.
--
-- CATATAN PENTING soal kolom ini:
--   Halaman pendaftar TIDAK menampilkan `ots_by` maupun `ots_at`. Keduanya data
--   internal panitia. Panel input on-the-spot belum dibuat — saat ini kolomnya
--   terisi lewat phpMyAdmin (atau menyusul lewat halaman panitia tersendiri).
--
-- =============================================================================
-- KENAPA BENTUKNYA BERBELIT
-- =============================================================================
-- MySQL 8.0 TIDAK mendukung `ALTER TABLE ... ADD COLUMN IF NOT EXISTS` (itu
-- fitur MariaDB). Karena berkas ini harus aman dijalankan dua kali, tiap
-- perubahan dibungkus penjaga `information_schema` + PREPARE/EXECUTE.
--
-- Tabelnya SUDAH BERISI DATA PENDAFTAR SUNGGUHAN. Karena itu berkas ini:
--   - hanya menambah kolom dan index, tidak pernah DROP atau MODIFY apa pun
--   - memberi DEFAULT 'online' pada baris yang sudah ada, yang memang benar:
--     seluruh pendaftaran yang sudah masuk semuanya lewat jalur online
--
-- =============================================================================

USE sekolah_db;

-- -----------------------------------------------------------------------------
-- 1. tipe_pendaftaran
-- -----------------------------------------------------------------------------
SET @ddl := (
    SELECT IF(
        COUNT(*) = 0,
        'ALTER TABLE pl_2026_pendaftaran
             ADD COLUMN tipe_pendaftaran ENUM(''online'',''on_the_spot'')
                 NOT NULL DEFAULT ''online''
                 COMMENT ''online = lewat formulir web; on_the_spot = diinput di lokasi acara''
                 AFTER kategori_peserta',
        'SELECT ''lewati: kolom tipe_pendaftaran sudah ada'' AS info'
    )
    FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME   = 'pl_2026_pendaftaran'
      AND COLUMN_NAME  = 'tipe_pendaftaran'
);
PREPARE stmt FROM @ddl;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- -----------------------------------------------------------------------------
-- 2. ots_by
-- -----------------------------------------------------------------------------
SET @ddl := (
    SELECT IF(
        COUNT(*) = 0,
        'ALTER TABLE pl_2026_pendaftaran
             ADD COLUMN ots_by VARCHAR(30) NULL
                 COMMENT ''NIK karyawan panitia yang menginput pendaftaran on-the-spot''
                 AFTER tipe_pendaftaran',
        'SELECT ''lewati: kolom ots_by sudah ada'' AS info'
    )
    FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME   = 'pl_2026_pendaftaran'
      AND COLUMN_NAME  = 'ots_by'
);
PREPARE stmt FROM @ddl;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- -----------------------------------------------------------------------------
-- 3. ots_at
-- -----------------------------------------------------------------------------
SET @ddl := (
    SELECT IF(
        COUNT(*) = 0,
        'ALTER TABLE pl_2026_pendaftaran
             ADD COLUMN ots_at DATETIME NULL
                 COMMENT ''Waktu pendaftaran di lokasi (bukan created_at barisnya)''
                 AFTER ots_by',
        'SELECT ''lewati: kolom ots_at sudah ada'' AS info'
    )
    FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME   = 'pl_2026_pendaftaran'
      AND COLUMN_NAME  = 'ots_at'
);
PREPARE stmt FROM @ddl;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- -----------------------------------------------------------------------------
-- 4. Index tipe
-- -----------------------------------------------------------------------------
-- Rekap panitia hampir selalu menyaring per tipe, dan nanti per tipe + tanggal
-- status. Tanpa index, penyaringan itu jadi full scan begitu pendaftar menembus
-- ratusan ribu baris.
SET @ddl := (
    SELECT IF(
        COUNT(*) = 0,
        'ALTER TABLE pl_2026_pendaftaran
             ADD KEY idx_pl2026_tipe (tipe_pendaftaran)',
        'SELECT ''lewati: index idx_pl2026_tipe sudah ada'' AS info'
    )
    FROM information_schema.STATISTICS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME   = 'pl_2026_pendaftaran'
      AND INDEX_NAME   = 'idx_pl2026_tipe'
);
PREPARE stmt FROM @ddl;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- =============================================================================
-- VERIFIKASI
-- =============================================================================

-- Harus menampilkan ketiga kolom, dengan tipe_pendaftaran NOT NULL DEFAULT online.
SHOW COLUMNS FROM pl_2026_pendaftaran
    WHERE Field IN ('tipe_pendaftaran', 'ots_by', 'ots_at');

-- Semua baris lama harus 'online'. Kalau ada yang NULL, ALTER di atas gagal
-- separuh dan perlu dijalankan ulang.
SELECT status_bayar, tipe_pendaftaran, COUNT(*) AS jumlah
FROM pl_2026_pendaftaran
GROUP BY status_bayar, tipe_pendaftaran;

-- =============================================================================
-- QUERY SIAP PAKAI UNTUK PANITIA
-- =============================================================================
-- Halaman daftar panitia belum dibuat, jadi rekap sementara lewat query ini.
-- Salin-tempel ke phpMyAdmin sesuai kebutuhan.

-- Rekap ringkas: berapa pendaftaran dan berapa peserta per tipe.
--   SELECT tipe_pendaftaran,
--          COUNT(*)                    AS pendaftaran,
--          COALESCE(SUM(jumlah_peserta), 0) AS peserta,
--          COALESCE(SUM(total_pembayaran), 0) AS nilai
--   FROM pl_2026_pendaftaran
--   GROUP BY tipe_pendaftaran;

-- Pendaftaran on-the-spot saja, terbaru dulu — inilah yang dibutuhkan panitia
-- di lokasi untuk memeriksa input yang masuk.
--   SELECT id_pendaftaran, ots_at, ots_by, unit, unit_nama,
--          jumlah_peserta, status_bayar
--   FROM pl_2026_pendaftaran
--   WHERE tipe_pendaftaran = 'on_the_spot'
--   ORDER BY ots_at DESC, id DESC;

-- Rekap per panitia penginput: dari NIK mana pendaftaran on-the-spot masuk.
-- Berguna untuk mencocokkan setoran uang tunai di lokasi dengan pencatatannya.
--   SELECT ots_by,
--          COUNT(*)                          AS pendaftaran,
--          COALESCE(SUM(jumlah_peserta), 0)  AS peserta,
--          COALESCE(SUM(total_pembayaran), 0) AS nilai,
--          MIN(ots_at) AS pertama,
--          MAX(ots_at) AS terakhir
--   FROM pl_2026_pendaftaran
--   WHERE tipe_pendaftaran = 'on_the_spot'
--   GROUP BY ots_by
--   ORDER BY pendaftaran DESC;

-- Yang tipe on_the_spot TAPI belum ada penginputnya — tanda datanya belum
-- lengkap, bukan tanda datanya tidak ada.
--   SELECT id_pendaftaran, ots_at, unit_nama, jumlah_peserta
--   FROM pl_2026_pendaftaran
--   WHERE tipe_pendaftaran = 'on_the_spot'
--     AND (ots_by IS NULL OR ots_by = '')
--   ORDER BY ots_at DESC;

-- Peserta dari pendaftaran on-the-spot, satu baris per anak — untuk pencocokan
-- dengan daftar hadir fisik.
--   SELECT p.id_pendaftaran, p.tipe_pendaftaran, p.unit_nama, p.ots_by,
--          s.id_urutan, s.no_peserta, s.nama_lengkap, s.is_hadir
--   FROM pl_2026_pendaftaran p
--   JOIN pl_2026_peserta s ON s.id_pendaftaran = p.id_pendaftaran
--   WHERE p.tipe_pendaftaran = 'on_the_spot'
--   ORDER BY p.ots_at, s.id_urutan;
