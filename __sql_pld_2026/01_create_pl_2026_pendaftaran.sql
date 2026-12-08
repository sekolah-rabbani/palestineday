-- =============================================================================
-- Palestine Day 2026 — Rekor MURI Macrame Bernuansa Palestina
-- Tabel : pl_2026_pendaftaran  (header / satu baris = satu pendaftar)
-- Target: sekolah_db  (koneksi Laravel `mysql_secondary`)
-- Sifat : idempotent — aman dijalankan ulang
--
-- PENTING untuk Fase 2:
-- Bentuk Fase 1 tabel ini SUDAH PERNAH DIBUAT di sekolah_db (0 baris). Bentuk
-- lama itu tidak punya tgl_daftar, kode_unik, biaya_pendaftaran, kelas, unit_*,
-- kontribusi_operasional, kolom pernyataan, maupun uq_pl2026_total_harian —
-- sehingga modul pendaftaran 2026 akan gagal INSERT di atasnya.
--
-- CREATE TABLE IF NOT EXISTS di bawah TIDAK akan mengubah tabel yang sudah ada.
-- Jadi bila tabelnya sudah terlanjur dibuat dalam bentuk Fase 1, jalankan
-- 99_drop_pl_2026_tables.sql LEBIH DULU (aman: jumlah barisnya masih 0), baru
-- file ini. Cek dulu dengan:
--     SHOW COLUMNS FROM pl_2026_pendaftaran;
--     SELECT COUNT(*) FROM pl_2026_pendaftaran;
-- =============================================================================

USE sekolah_db;

CREATE TABLE IF NOT EXISTS pl_2026_pendaftaran (
    id                      BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,

    -- identitas pendaftaran -------------------------------------------------
    id_pendaftaran          VARCHAR(30)  NOT NULL COMMENT 'Format: PLD26 + IN|EXT + kode sekolah + YYYYMMDD + urutan 4 digit. Contoh: PLD26INARC202609170001 (22 karakter)',
    tgl_daftar              DATE         NOT NULL COMMENT 'Lingkup harian kode unik. Sengaja kolom sendiri, bukan DATE(created_at), supaya bisa di-index',
    email                   VARCHAR(150) NOT NULL COMMENT 'Satu email per pendaftaran. Dipakai juga untuk tautan akses',
    no_kontak               VARCHAR(25)  NOT NULL COMMENT 'Nomor WA, dinormalisasi 62xxxx',

    -- kategori + sub-lokasi sekolah ----------------------------------------
    kategori_peserta        ENUM('internal','eksternal') NOT NULL DEFAULT 'internal',
    kota                    VARCHAR(100) NULL COMMENT 'Label kota, mis. "Bandung" (hasil gabung ARC/CMB/UBR)',
    unit                    VARCHAR(6)   NULL COMMENT 'FK lunak ke mst_lokasi_sub.id, mis. ARCSD',
    unit_nama               VARCHAR(150) NULL COMMENT 'Snapshot nama unit, agar tampilan lama tidak rusak bila master berubah',
    kelas                   VARCHAR(50)  NULL COMMENT 'Input manual. HANYA diisi untuk kategori internal',

    jumlah_peserta          INT UNSIGNED NOT NULL DEFAULT 0 COMMENT 'Denormalisasi dari pl_2026_peserta',

    -- pembukuan (tanpa gateway pembayaran; verifikasi manual panitia) -------
    biaya_pendaftaran       DECIMAL(12,2) NOT NULL DEFAULT 0.00 COMMENT 'biaya_per_orang x jumlah_peserta',
    nominal_donasi          DECIMAL(12,2) NOT NULL DEFAULT 0.00 COMMENT 'Berikan Donasi Terbaik untuk Palestina.',
    kontribusi_operasional  DECIMAL(12,2) NOT NULL DEFAULT 0.00 COMMENT 'OPSIONAL, berkontribusi akan sangat membantu.',
    -- Tiga angka pembukuan. Hubungan ketiganya dijaga tepat oleh
    -- Pld2026KodeUnik dan diverifikasi ulang di view:
    --     total_pembayaran = total_tanpa_kode_unik + kode_unik
    -- Ketiganya SENGAJA disimpan, bukan diturunkan saat dibaca, supaya panitia
    -- bisa mencocokkan mutasi bank tanpa menghitung ulang, dan supaya nominal
    -- yang sudah disetujui pendaftar tidak berubah kalau tarif di config
    -- diperbarui di kemudian hari.
    total_tanpa_kode_unik   DECIMAL(12,2) NOT NULL DEFAULT 0.00 COMMENT 'biaya_pendaftaran + nominal_donasi + kontribusi_operasional',
    kode_unik               SMALLINT UNSIGNED NOT NULL COMMENT 'Nominal yang ditambahkan di atas total_tanpa_kode_unik, 1..999',
    total_pembayaran        DECIMAL(12,2) NOT NULL DEFAULT 0.00 COMMENT 'total_tanpa_kode_unik + kode_unik. IMMUTABLE setelah tersimpan',

    status_bayar            ENUM('menunggu_pembayaran','menunggu_verifikasi','terverifikasi','ditolak','dibatalkan')
                            NOT NULL DEFAULT 'menunggu_pembayaran',
    via_bayar               VARCHAR(30)  NULL COMMENT 'qris|cash|none',

    -- klaim bayar oleh pendaftar vs verifikasi oleh panitia ----------------
    konfirmasi_bayar_at     DATETIME     NULL COMMENT 'Diisi saat pendaftar menekan "Saya telah membayar"',
    tgl_konfirmasi          DATETIME     NULL COMMENT 'Diisi saat PANITIA memverifikasi (admin)',
    nominal_dibayar         DECIMAL(12,2) NULL COMMENT 'Diisi lewat jalur "Permasalahan Saat Pembayaran" bila nominal tidak sama persis',
    catatan_bayar           TEXT         NULL COMMENT 'Catatan pendaftar saat melaporkan masalah pembayaran',

    -- pernyataan peserta (dua checkbox, keduanya wajib) --------------------
    setuju_kebenaran        TINYINT(1)   NOT NULL DEFAULT 0,
    setuju_dokumentasi      TINYINT(1)   NOT NULL DEFAULT 0,

    -- QR presensi kehadiran di acara puncak -------------------------------
    qrcode_path             VARCHAR(255) NULL,
    qrcode_url              VARCHAR(255) NULL,

    -- pelacakan notifikasi: satu timestamp per kanal -----------------------
    has_notif               TINYINT(1)   NOT NULL DEFAULT 0,
    ket_notif               VARCHAR(255) NULL,
    notif_wa_at             DATETIME     NULL,
    notif_tg_at             DATETIME     NULL,
    notif_email_at          DATETIME     NULL,

    catatan                 TEXT         NULL,
    created_at              TIMESTAMP    NULL DEFAULT NULL,
    updated_at              TIMESTAMP    NULL DEFAULT NULL,

    PRIMARY KEY (id),
    UNIQUE KEY uq_pl2026_pendaftaran_kode   (id_pendaftaran),

    -- Inti pencegahan tabrakan pembayaran.
    -- Unik pada TOTAL AKHIR per hari, bukan pada kode_unik saja.
    -- Inilah yang menutup kasus 15.001+232 vs 15.010+223 yang dua-duanya
    -- menjadi 15.233. Lihat app/Services/Pld2026KodeUnik.php.
    UNIQUE KEY uq_pl2026_total_harian       (tgl_daftar, total_pembayaran),

    KEY        idx_pl2026_pendaftaran_kontak (no_kontak),
    KEY        idx_pl2026_pendaftaran_email  (email),
    KEY        idx_pl2026_status_tgl        (tgl_daftar, status_bayar),
    KEY        idx_pl2026_pendaftaran_created(created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
