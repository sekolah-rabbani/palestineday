-- =============================================================================
-- Palestine Day 2026 — PENYESUAIAN: kunci unik total, dibatasi ke jalur online
-- Tabel : pl_2026_pendaftaran  (ALTER — menambah kolom & index, menggeser 1 unique)
-- Target: sekolah_db  (koneksi Laravel `mysql_secondary`)
-- Sifat : idempotent — aman dijalankan ulang
--
-- Dijalankan MANUAL. Folder ini bukan migrasi Laravel dan tidak pernah
-- dieksekusi otomatis oleh `php artisan migrate`.
--
-- =============================================================================
-- MASALAH YANG DIPECAHKAN
-- =============================================================================
-- Sampai sekarang pl_2026_pendaftaran dijaga UNIQUE KEY (tgl_daftar,
-- total_pembayaran). Kunci itu masuk akal selama SEMUA pendaftaran datang lewat
-- jalur online: pendaftar memilih donasinya sendiri, jadi dua orang nyaris tidak
-- pernah menghasilkan nominal yang persis sama.
--
-- Jalur on-the-spot merusak asumsi itu, dan bukan karena kelalaian — justru
-- karena rancangannya. Panitia di lokasi mengenali unit pendaftar dari TIGA
-- DIGIT TERAKHIR nominalnya (lihat Pld2026KodeUnik::UJUNG_UNIT_OTS):
--
--     ARC / CMH / CMB / UBR  ->  ...050
--     DPK                    ->  ...051
--     RMB                    ->  ...052
--     PWK                    ->  ...053
--     SBG                    ->  ...054
--     SMD                    ->  ...055
--
-- Ujung itu DIKUNCI, sehingga setiap pendaftar dari unit yang sama dengan
-- nominal dasar yang sama wajib menghasilkan total yang identik. Di meja
-- pendaftaran itu bukan pengecualian, melainkan kejadian biasa: hampir semua
-- orang membayar biaya pokok dengan donasi minimal.
--
-- Kalau kunci lama dibiarkan berlaku, pendaftar kedua dari unit yang sama
-- DITOLAK OLEH DATABASE — tepat di depan antrean, dan tanpa cara memperbaikinya
-- selain mengubah nominal, yang berarti ujungnya berhenti menunjukkan unitnya.
-- Jadi kuncinya harus berhenti berlaku untuk baris on-the-spot.
--
-- =============================================================================
-- KENAPA LEWAT KOLOM GENERATED, BUKAN MENGUBAH KUNCI MENJADI SEBAGIAN
-- =============================================================================
-- MySQL tidak punya "unique index bersyarat" (`... WHERE tipe_pendaftaran =
-- 'online'`) seperti PostgreSQL. Cara yang tersedia: sebuah kolom yang bernilai
-- total_pembayaran untuk baris online, dan NULL untuk baris on-the-spot. MySQL
-- mengizinkan NULL berulang di unique index, jadi baris on-the-spot tidak pernah
-- bertabrakan sementara proteksi jalur online tetap utuh.
--
-- Nilainya dihitung database (GENERATED ... STORED), bukan oleh aplikasi. Itu
-- disengaja: kolom yang diisi aplikasi bisa lupa diisi, dan kegagalan itu akan
-- muncul sebagai proteksi yang diam-diam mati. Yang dihitung database tidak bisa
-- lupa.
--
-- PERINGATAN UNTUK YANG MENYUNTING KODE NANTI:
--   `total_kunci_unik` TIDAK BOLEH masuk ke $fillable Pld2026Pendaftaran, dan
--   tidak boleh pernah ditulis dari aplikasi. MySQL menolak INSERT/UPDATE yang
--   menyebut kolom generated secara eksplisit, sehingga kesalahan ini muncul
--   sebagai error saat menyimpan pendaftaran — bukan sebagai bug yang senyap.
--
-- =============================================================================
-- YANG HILANG AKIBAT PERUBAHAN INI
-- =============================================================================
-- Baris on-the-spot tidak lagi dijaga keunikannya oleh database. Dua pendaftar
-- dari unit yang sama dengan nominal dasar yang sama akan BENAR-BENAR tersimpan
-- kembar, dan tidak ada lapisan mana pun yang menolaknya. Itu diterima dengan
-- sadar: memblokir meja pendaftaran lebih merugikan daripada satu nominal yang
-- tidak bisa dibedakan dari nominal lain.
--
-- Karena itu rekonsiliasi on-the-spot TIDAK boleh mengandalkan nominal. Yang
-- membedakan dua baris kembar adalah `nominal_dibayar` dan `catatan_bayar` yang
-- diisi panitia di meja, plus `ots_by` yang menunjuk siapa yang menginput.
--
-- =============================================================================
-- KENAPA BENTUKNYA BERBELIT
-- =============================================================================
-- MySQL 8.0 tidak mendukung `ADD COLUMN IF NOT EXISTS` maupun `DROP INDEX IF
-- EXISTS` (keduanya fitur MariaDB). Karena berkas ini harus aman dijalankan dua
-- kali, tiap langkah dibungkus penjaga information_schema + PREPARE/EXECUTE.
--
-- URUTANNYA PENTING dan tidak boleh ditukar:
--   1. tambah kolom generated
--   2. pasang unique BARU   <- proteksi sudah ganda di titik ini
--   3. baru buang unique lama
-- Dengan urutan ini tidak pernah ada saat di mana tabel tidak terlindungi.
-- Membalik langkah 2 dan 3 akan membuka jendela kosong yang bisa dilewati baris
-- kembar.
-- =============================================================================

USE sekolah_db;

-- -----------------------------------------------------------------------------
-- 1. Kolom generated total_kunci_unik
-- -----------------------------------------------------------------------------
-- DECIMAL(12,2) disamakan persis dengan total_pembayaran supaya perbandingan di
-- index tidak perlu konversi tipe.
SET @ddl := (
    SELECT IF(
        COUNT(*) = 0,
        'ALTER TABLE pl_2026_pendaftaran
             ADD COLUMN total_kunci_unik DECIMAL(12,2)
                 GENERATED ALWAYS AS (IF(tipe_pendaftaran = ''online'', total_pembayaran, NULL)) STORED
                 COMMENT ''total_pembayaran utk baris online, NULL utk on-the-spot — supaya unique hanya berlaku online''',
        'SELECT ''lewati: kolom total_kunci_unik sudah ada'' AS info'
    )
    FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME   = 'pl_2026_pendaftaran'
      AND COLUMN_NAME  = 'total_kunci_unik'
);
PREPARE stmt FROM @ddl;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- -----------------------------------------------------------------------------
-- 2. Unique key BARU (dipasang sebelum yang lama dibuang)
-- -----------------------------------------------------------------------------
SET @ddl := (
    SELECT IF(
        COUNT(*) = 0,
        'ALTER TABLE pl_2026_pendaftaran
             ADD UNIQUE KEY uq_pl2026_total_harian_online (tgl_daftar, total_kunci_unik)',
        'SELECT ''lewati: unique uq_pl2026_total_harian_online sudah ada'' AS info'
    )
    FROM information_schema.STATISTICS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME   = 'pl_2026_pendaftaran'
      AND INDEX_NAME   = 'uq_pl2026_total_harian_online'
);
PREPARE stmt FROM @ddl;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- -----------------------------------------------------------------------------
-- 3. Buang unique key LAMA
-- -----------------------------------------------------------------------------
-- Dijalankan paling akhir, sesudah penggantinya terpasang.
SET @ddl := (
    SELECT IF(
        COUNT(*) > 0,
        'ALTER TABLE pl_2026_pendaftaran DROP INDEX uq_pl2026_total_harian',
        'SELECT ''lewati: unique uq_pl2026_total_harian sudah tidak ada'' AS info'
    )
    FROM information_schema.STATISTICS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME   = 'pl_2026_pendaftaran'
      AND INDEX_NAME   = 'uq_pl2026_total_harian'
);
PREPARE stmt FROM @ddl;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- =============================================================================
-- VERIFIKASI
-- =============================================================================

-- Harus menampilkan total_kunci_unik dengan Extra = 'STORED GENERATED'.
SHOW COLUMNS FROM pl_2026_pendaftaran LIKE 'total_kunci_unik';

-- Harus menyisakan uq_pl2026_total_harian_online, dan TIDAK lagi
-- uq_pl2026_total_harian.
SHOW INDEX FROM pl_2026_pendaftaran
    WHERE Key_name IN ('uq_pl2026_total_harian', 'uq_pl2026_total_harian_online');

-- Seluruh baris lama harus online, sehingga total_kunci_unik = total_pembayaran.
-- Kalau ada baris online yang total_kunci_unik-nya NULL, kolom generated-nya
-- salah rumus — dan proteksi jalur online sedang mati tanpa tanda apa pun.
--
-- Perbandingannya memakai <=> (NULL-safe equal), bukan <> atau =. Dengan <> ,
-- baris on-the-spot menghasilkan NULL — bukan 0 — karena membandingkan NULL
-- dengan apa pun hasilnya NULL. Angka NULL itu mudah dibaca sebagai "ada yang
-- salah" padahal justru sebaliknya: NULL berarti kolomnya bekerja.
--
-- Bacaan yang benar untuk baris online:
--   kunci_null = 0  -> tidak ada baris online yang lolos dari proteksi
--   kunci_beda = 0  -> nilai kolomnya memang menyalin total_pembayaran
SELECT tipe_pendaftaran,
       COUNT(*)                                    AS jumlah,
       SUM(total_kunci_unik IS NULL)               AS kunci_null,
       SUM(NOT (total_kunci_unik <=> total_pembayaran)) AS kunci_beda
FROM pl_2026_pendaftaran
GROUP BY tipe_pendaftaran;

-- =============================================================================
-- UJI YANG WAJIB DILEWATI SEBELUM DIPERCAYA
-- =============================================================================
-- Dijalankan di dalam transaksi yang di-ROLLBACK, supaya tabelnya tidak
-- kotor. Ganti nilai kolom wajibnya sesuai struktur tabel.
--
--   START TRANSACTION;
--
--   -- (a) Dua baris ONLINE dengan total sama -> HARUS DITOLAK database.
--   INSERT INTO pl_2026_pendaftaran
--       (id_pendaftaran, tgl_daftar, email, jumlah_peserta, kategori_peserta,
--        unit, unit_nama, kota, total_tanpa_kode_unik, kode_unik,
--        total_pembayaran, tipe_pendaftaran)
--   VALUES
--       ('UJI-A', '2026-11-04', 'uji@contoh.id', 1, 'eksternal', 'ARCSD',
--        'SD Bandung', 'Bandung', 15000, 50, 15050, 'online');
--   INSERT INTO pl_2026_pendaftaran
--       (id_pendaftaran, tgl_daftar, email, jumlah_peserta, kategori_peserta,
--        unit, unit_nama, kota, total_tanpa_kode_unik, kode_unik,
--        total_pembayaran, tipe_pendaftaran)
--   VALUES
--       ('UJI-B', '2026-11-04', 'uji@contoh.id', 1, 'eksternal', 'ARCSD',
--        'SD Bandung', 'Bandung', 15000, 50, 15050, 'online');
--   -- ^ harus gagal: Duplicate entry '2026-11-04-15050' for key
--   --   'uq_pl2026_total_harian_online'
--
--   -- (b) Dua baris ON-THE-SPOT dengan total sama -> HARUS DITERIMA.
--   INSERT INTO pl_2026_pendaftaran
--       (id_pendaftaran, tgl_daftar, email, jumlah_peserta, kategori_peserta,
--        unit, unit_nama, kota, total_tanpa_kode_unik, kode_unik,
--        total_pembayaran, tipe_pendaftaran, ots_by)
--   VALUES
--       ('UJI-C', '2026-11-04', 'ots@contoh.id', 1, 'eksternal', 'ARCSD',
--        'SD Bandung', 'Bandung', 15000, 50, 15050, 'on_the_spot', 'Y20160710007');
--   INSERT INTO pl_2026_pendaftaran
--       (id_pendaftaran, tgl_daftar, email, jumlah_peserta, kategori_peserta,
--        unit, unit_nama, kota, total_tanpa_kode_unik, kode_unik,
--        total_pembayaran, tipe_pendaftaran, ots_by)
--   VALUES
--       ('UJI-D', '2026-11-04', 'ots@contoh.id', 1, 'eksternal', 'ARCSD',
--        'SD Bandung', 'Bandung', 15000, 50, 15050, 'on_the_spot', 'Y20160710007');
--   -- ^ harus BERHASIL, walau totalnya identik dengan UJI-C
--
--   ROLLBACK;
--
-- =============================================================================
-- QUERY SIAP PAKAI UNTUK PANITIA
-- =============================================================================

-- Nominal kembar di jalur on-the-spot — inilah yang TIDAK bisa lagi dicegah
-- database, jadi perlu diperiksa manusia. Dikelompokkan per tanggal & unit.
--   SELECT tgl_daftar, total_pembayaran, COUNT(*) AS jumlah,
--          GROUP_CONCAT(ots_by)    AS diinput_oleh,
--          GROUP_CONCAT(id_pendaftaran) AS pendaftaran
--   FROM pl_2026_pendaftaran
--   WHERE tipe_pendaftaran = 'on_the_spot'
--   GROUP BY tgl_daftar, total_pembayaran
--   HAVING COUNT(*) > 1
--   ORDER BY tgl_daftar, total_pembayaran;

-- Selisih antara nominal yang seharusnya dan yang benar-benar diterima di meja.
-- Baris dengan selisih WAJIB punya catatan_bayar; yang tidak punya berarti
-- panitia lupa menjelaskan sebabnya.
--   SELECT id_pendaftaran, unit_nama, total_pembayaran, nominal_dibayar,
--          (nominal_dibayar - total_pembayaran) AS selisih, catatan_bayar, ots_by
--   FROM pl_2026_pendaftaran
--   WHERE tipe_pendaftaran = 'on_the_spot'
--     AND nominal_dibayar IS NOT NULL
--     AND nominal_dibayar <> total_pembayaran
--   ORDER BY ots_at DESC;
