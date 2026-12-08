-- =============================================================================
-- Palestine Day 2026 — riwayat pengiriman email
-- Tabel : pl_2026_notif_ulang_log  (CREATE)
-- Target: sekolah_db  (koneksi Laravel `mysql_secondary`)
-- Sifat : idempotent — aman dijalankan ulang
--
-- Dijalankan MANUAL. Folder ini bukan migrasi Laravel dan tidak pernah
-- dieksekusi otomatis oleh `php artisan migrate`.
--
-- =============================================================================
-- SAMA SEPERTI BERKAS 04: MELUNASI UTANG REPO
-- =============================================================================
-- Tabel ini SUDAH ADA di database sekolah jauh sebelum berkas ini ditulis —
-- dibuat langsung untuk keperluan fitur ini, saat API pengiriman email masih
-- dirancang. Akibatnya repo dan database tidak sepakat: siapa pun yang
-- membangun ulang database dari folder ini akan mendapat struktur yang BEDA
-- dari yang berjalan sekarang.
--
-- Berkas ini menuliskan strukturnya APA ADANYA, TANPA mengubah apa pun di
-- database yang sudah berjalan. Seluruh langkahnya akan melaporkan "lewati" di
-- server sekarang, dan itu memang hasil yang benar. Gunanya baru terasa di
-- database yang dibangun ulang.
--
-- Kalau Anda menulis ulang berkas ini dari database yang sedang berjalan,
-- jangan mengarang strukturnya: jalankan `SHOW CREATE TABLE pl_2026_notif_ulang_log`
-- dan salin hasilnya. Kolom dan nama index di bawah disalin dari situ.
--
-- =============================================================================
-- KENAPA TABEL INI ADA
-- =============================================================================
-- Verifikasi pembayaran dikerjakan di project lain yang berbagi database ini.
-- Project itu bisa memperbarui sekolah_db sendiri, tetapi TIDAK bisa mengirim
-- email — server surat dan templatenya tinggal di project ini. Jadi panitia di
-- sana menitipkan pengiriman lewat API:
--
--     POST /api/pld2026/verifikasi
--     { id_pendaftaran, tipe_email, sent_by, request_id, ... }
--
-- Yang dicatat di sini bukan sifat pendaftarannya, melainkan PERISTIWA: notifikasi
-- apa yang dikirim ke tujuan mana, kapan, lewat kanal apa, berhasil atau tidak,
-- dan siapa yang memicunya. Karena itu tabelnya terpisah dari
-- pl_2026_pendaftaran, dan satu pendaftaran boleh punya banyak baris di sini.
--
-- =============================================================================
-- KENAPA TERPISAH DARI KOLOM notif_* DI pl_2026_pendaftaran
-- =============================================================================
-- pl_2026_pendaftaran sudah punya has_notif, ket_notif, notif_wa_at, notif_tg_at,
-- dan notif_email_at. Kelimanya menjawab "SUDAH PERNAH dikabari atau belum" —
-- satu nilai per kanal, selalu ditimpa yang terbaru.
--
-- Pertanyaan yang dijawab tabel ini berbeda: "notifikasi APA saja yang pernah
-- dikirim, dan berapa kali". Kirim ulang tiket tiga kali karena pendaftar
-- mengaku tidak menerimanya adalah kejadian yang perlu terlihat utuh, bukan
-- terangkum jadi satu tanda centang.
--
-- Keduanya dipakai bersama, dan pembagiannya jelas:
--
--   pl_2026_pendaftaran.notif_email_at  -> "SUDAH pernah dikabari belum"
--                                          (diisi sekali, tidak pernah ditimpa)
--   pl_2026_notif_ulang_log             -> "APA saja yang pernah dikirim"
--                                          (satu baris per percobaan)
--
-- notif_email_at diisi Pld2026VerifikasiController saat email verifikasi
-- benar-benar terkirim, lewat UPDATE bersyarat `WHERE notif_email_at IS NULL`.
-- Kalau pengirimannya gagal, kolomnya sengaja dibiarkan kosong supaya kirim
-- ulang berikutnya masih terbaca sebagai "belum pernah dikabari" — kegagalan
-- itu sendiri tetap tercatat di sini sebagai baris ber-status 'gagal'.
--
-- =============================================================================
-- TIDAK ADA KOLOM "ulang" — DAN ITU DISENGAJA
-- =============================================================================
-- Pertanyaan "ini pengiriman ulang atau bukan" terjawab dengan menghitung baris
-- sebelumnya yang (id_pendaftaran, jenis_notif)-nya sama. Index gabungan
-- (id_pendaftaran, created_at) membuat hitungan itu murah, dan jumlahnya selalu
-- benar dengan sendirinya — tidak bisa menyimpang dari kenyataan seperti kolom
-- penanda yang bisa lupa diperbarui.
--
-- =============================================================================
-- STATUS DISIMPAN APA ADANYA, TERMASUK SAAT GAGAL
-- =============================================================================
-- Kegagalan pengiriman TIDAK membatalkan verifikasi — status pendaftarannya
-- sudah benar dan donasinya sudah dicatat jauh sebelum emailnya dicoba. Yang
-- bisa dilakukan panitia hanyalah tahu bahwa suratnya tidak sampai, lalu
-- mengirim ulang atau menghubungi pendaftar. Baris ber-status 'gagal' itulah
-- daftar kerja itu, dan ia hanya berguna kalau kegagalannya ikut disimpan.
--
-- =============================================================================

USE sekolah_db;

-- CREATE TABLE IF NOT EXISTS sudah idempoten dengan sendirinya, jadi tidak perlu
-- dibungkus penjaga information_schema. Yang TIDAK dijaga cara ini adalah tabel
-- yang sudah ada dengan struktur berbeda — dan itu justru disengaja: kalau
-- strukturnya berbeda, kita ingin tahu, bukan ingin ditimpa.
--
-- ⚠️ PERSIS INI YANG TERJADI SAAT BERKAS INI PERTAMA DITULIS. Rancangan awal
--    berkas ini memakai nama kolom yang berbeda (tipe_email, ke, terkirim,
--    galat, ulang, asal), dan karena tabelnya sudah ada, CREATE di bawah
--    melaporkan sukses TANPA mengubah apa pun — lalu kode aplikasinya menunjuk
--    kolom yang tidak ada. Yang menyelamatkan bukan CREATE-nya, melainkan
--    pemeriksaan "apakah kolomnya benar-benar ada" di bagian VERIFIKASI di
--    bawah. Jangan dihapus.
CREATE TABLE IF NOT EXISTS pl_2026_notif_ulang_log (
    id              BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    id_pendaftaran  VARCHAR(30)     COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'Menunjuk pl_2026_pendaftaran.id_pendaftaran — sengaja tanpa foreign key, karena tabelnya dibaca juga oleh project lain tanpa ikut memikul constraint di sini',
    jenis_notif     VARCHAR(40)     COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'Jenis notifikasi, senilai Pld2026Email::jenis(): pendaftaran, pengingat-bayar, terverifikasi, pengingat-hari-h, terverifikasi-ots. Jenis akses ditolak lewat API karena butuh token, bukan cukup id',
    sumber          VARCHAR(20)     COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'panel_admin' COMMENT 'Pemicunya: api, panel_admin, web (formulir pendaftaran), atau cron',
    status          VARCHAR(20)     COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'terkirim atau gagal. Baris gagal TETAP disimpan — lihat catatan di kepala berkas',
    kanal           VARCHAR(20)     COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'email' COMMENT 'email, wa, atau telegram',
    tujuan          VARCHAR(150)    COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'Alamat tujuan yang benar-benar dipakai. Bisa berbeda dari pl_2026_pendaftaran.email kalau dialihkan',
    kode_respons    VARCHAR(40)     COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'Kode balasan server surat, mis. 550 atau 535. NULL kalau tidak terbaca',
    respons_ringkas TEXT            COLLATE utf8mb4_unicode_ci COMMENT 'Ringkasan galat dalam bahasa Indonesia (Pld2026Email::ringkasGalat). NULL kalau terkirim',
    catatan         TEXT            COLLATE utf8mb4_unicode_ci COMMENT 'Catatan bebas. Belum diisi oleh API',
    request_id      VARCHAR(100)    COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'Penanda permintaan dari project sebelah, supaya satu kejadian bisa dilacak lintas project',
    dikirim_oleh    VARCHAR(100)    COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'Diisi dari input sent_by — siapa di project sebelah yang memicu pengiriman',
    created_at      TIMESTAMP       NULL DEFAULT NULL,
    updated_at      TIMESTAMP       NULL DEFAULT NULL,
    PRIMARY KEY (id),
    KEY pl_2026_notif_ulang_log_id_pendaftaran_created_at_index (id_pendaftaran, created_at),
    KEY pl_2026_notif_ulang_log_jenis_notif_index (jenis_notif),
    KEY pl_2026_notif_ulang_log_created_at_index (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- =============================================================================
-- VERIFIKASI
-- =============================================================================
-- Bagian ini bukan pelengkap. Pada berkas inilah ia yang menangkap bahwa tabel
-- yang sudah ada TIDAK sama dengan yang dirancang — sesuatu yang tidak bisa
-- dilihat dari pesan sukses CREATE TABLE IF NOT EXISTS mana pun.

-- Harus menampilkan keempat belas kolom.
SHOW COLUMNS FROM pl_2026_notif_ulang_log;

-- Harus menampilkan keempat index: PRIMARY, (id_pendaftaran, created_at),
-- (jenis_notif), dan (created_at). Index gabungan itulah yang membuat
-- pertanyaan "notifikasi ini sudah pernah dikirim belum" murah — dan pertanyaan
-- itu tidak lagi dijalankan oleh API sejak kolom `ulang` dihapus dari rancangan.
SHOW INDEX FROM pl_2026_notif_ulang_log;

-- Pemeriksaan yang menangkap ketidakcocokan: tiap nama kolom yang dipakai
-- aplikasi harus muncul. Kalau ada yang tidak muncul, kodenya akan gagal saat
-- dijalankan — jadi lebih baik ketahuan di sini.
SELECT COLUMN_NAME
FROM information_schema.COLUMNS
WHERE TABLE_SCHEMA = DATABASE()
  AND TABLE_NAME   = 'pl_2026_notif_ulang_log'
  AND COLUMN_NAME IN (
      'id', 'id_pendaftaran', 'jenis_notif', 'sumber', 'status', 'kanal',
      'tujuan', 'kode_respons', 'respons_ringkas', 'catatan', 'request_id',
      'dikirim_oleh', 'created_at', 'updated_at'
  )
ORDER BY ORDINAL_POSITION;
-- ^ Harus empat belas baris. Kurang satu berarti ada kolom yang hilang.

-- Tabelnya harus benar-benar kosong setelah dibuat. Baris yang muncul di sini
-- sebelum ada satu pun panggilan API berarti ada yang menulis ke tabel ini dari
-- jalur lain — dan itu perlu diketahui sebelum menyalahkan API-nya.
SELECT COUNT(*) AS jumlah_baris FROM pl_2026_notif_ulang_log;

-- Riwayat pengiriman terbaru. Sesudah API dipakai, query inilah yang menjawab
-- "tiket si X sudah dikirim berapa kali, dan yang terakhir berhasil atau tidak".
SELECT
    id_pendaftaran,
    jenis_notif,
    status,
    kanal,
    tujuan,
    kode_respons,
    sumber,
    dikirim_oleh,
    created_at
FROM pl_2026_notif_ulang_log
ORDER BY id DESC
LIMIT 50;

-- Daftar kerja panitia: pengiriman yang GAGAL. Idealnya kosong; kalau tidak,
-- pendaftar di baris-baris ini belum menerima suratnya dan perlu dihubungi
-- atau dikirimi ulang.
SELECT
    id_pendaftaran,
    jenis_notif,
    tujuan,
    kode_respons,
    LEFT(respons_ringkas, 120) AS respons_ringkas,
    created_at
FROM pl_2026_notif_ulang_log
WHERE status = 'gagal'
ORDER BY id DESC
LIMIT 50;

-- Berapa kali tiap pendaftaran dikirimi tiap jenis notifikasi. Angka di atas 1
-- berarti pernah dikirim ulang — inilah pengganti kolom `ulang` yang sengaja
-- tidak ada.
SELECT
    id_pendaftaran,
    jenis_notif,
    COUNT(*)                                    AS jumlah_kirim,
    SUM(status = 'terkirim')                    AS berhasil,
    SUM(status = 'gagal')                       AS gagal,
    MAX(created_at)                             AS terakhir_dikirim
FROM pl_2026_notif_ulang_log
GROUP BY id_pendaftaran, jenis_notif
HAVING COUNT(*) > 1
ORDER BY terakhir_dikirim DESC
LIMIT 50;

-- =============================================================================
-- UJI SEGERA (opsional — dibungkus transaksi, tidak meninggalkan jejak)
-- =============================================================================
-- Jalankan blok di bawah untuk membuktikan constraint-nya bekerja. Semua
-- perubahan dibatalkan di akhir, jadi database tidak ikut berubah.
--
--   START TRANSACTION;
--
--   -- (a) baris gagal boleh disimpan, dan respons_ringkas boleh panjang.
--   INSERT INTO pl_2026_notif_ulang_log
--       (id_pendaftaran, jenis_notif, sumber, status, tujuan, kode_respons, respons_ringkas)
--   VALUES ('UJI-NOTIF', 'terverifikasi', 'api', 'gagal', 'uji@example.com',
--           '550', 'Alamat pengirim ditolak server surat.');
--
--   -- (b) sumber dan kanal punya nilai bawaan kalau tidak disebut.
--   INSERT INTO pl_2026_notif_ulang_log
--       (id_pendaftaran, jenis_notif, status, tujuan)
--   VALUES ('UJI-NOTIF', 'pengingat-bayar', 'terkirim', 'uji@example.com');
--   -- ^ sumber = 'panel_admin', kanal = 'email'
--
--   -- (c) id_pendaftaran, jenis_notif, dan status WAJIB diisi.
--   INSERT INTO pl_2026_notif_ulang_log (tujuan) VALUES ('uji@example.com');
--   -- ^ harus gagal: Field 'id_pendaftaran' doesn't have a default value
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
--   __pld2026_barulagi_04_kit_scan.sql
--   __pld2026_barulagi_05_notif_ulang_log.sql    <- berkas ini
--
-- Tabel ini TIDAK punya ketergantungan urutan: ia tidak menunjuk tabel lain
-- lewat foreign key, hanya lewat nilai id_pendaftaran. Boleh dijalankan kapan
-- saja sesudah 01.
-- =============================================================================
