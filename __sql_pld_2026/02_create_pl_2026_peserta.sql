-- =============================================================================
-- Palestine Day 2026 — Rekor MURI Macrame Bernuansa Palestina
-- Tabel : pl_2026_peserta  (detail / banyak baris per pendaftaran)
-- Target: sekolah_db  (koneksi Laravel `mysql_secondary`)
-- Sifat : idempotent — aman dijalankan ulang
-- Jalankan SETELAH 01_create_pl_2026_pendaftaran.sql (ada foreign key)
-- =============================================================================

USE sekolah_db;

CREATE TABLE IF NOT EXISTS pl_2026_peserta (
    id                BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    id_pendaftaran    VARCHAR(30) NOT NULL,
    id_urutan         INT UNSIGNED NOT NULL DEFAULT 1 COMMENT 'Urutan input dalam satu pendaftaran',
    -- Lebar 40, bukan 20: nilainya dibentuk dari id_pendaftaran (22 karakter,
    -- mis. PLD26INARC202609170001) ditambah "-01", jadi totalnya 25 karakter.
    -- Pada VARCHAR(20) INSERT peserta PERTAMA langsung ditolak MySQL dengan
    -- "Data too long for column 'no_peserta'".
    no_peserta        VARCHAR(40) NULL COMMENT 'Nomor urut peserta — inti pencatatan rekor MURI',

    -- identitas peserta -----------------------------------------------------
    nama_lengkap      VARCHAR(150) NOT NULL,
    jenis_kelamin     ENUM('L','P') NULL,
    tanggal_lahir     DATE         NULL,
    usia              INT UNSIGNED NULL,
    no_kontak         VARCHAR(25)  NULL,
    kategori_peserta  VARCHAR(50)  NULL,
    kebutuhan_khusus  VARCHAR(255) NULL,

    -- detail karya macrame --------------------------------------------------
    -- TODO: konfirmasi panitia -- kolom di bawah ini masih placeholder
    jenis_karya       VARCHAR(100) NULL,
    ukuran_karya_cm   VARCHAR(50)  NULL,
    jumlah_simpul     INT UNSIGNED NULL,

    -- kehadiran / verifikasi rekor ------------------------------------------
    is_hadir          TINYINT(1)   NOT NULL DEFAULT 0,
    waktu_hadir       DATETIME     NULL,
    dicatat_oleh      VARCHAR(100) NULL,
    qrcode_path       VARCHAR(255) NULL,
    qrcode_url        VARCHAR(255) NULL,

    catatan           TEXT         NULL,
    created_at        TIMESTAMP    NULL DEFAULT NULL,
    updated_at        TIMESTAMP    NULL DEFAULT NULL,

    PRIMARY KEY (id),
    UNIQUE KEY uq_pl2026_peserta_no        (no_peserta),
    KEY        idx_pl2026_peserta_pendaftaran (id_pendaftaran),
    KEY        idx_pl2026_peserta_hadir       (is_hadir),
    KEY        idx_pl2026_peserta_nama        (nama_lengkap),

    CONSTRAINT fk_pl2026_peserta_pendaftaran
        FOREIGN KEY (id_pendaftaran) REFERENCES pl_2026_pendaftaran (id_pendaftaran)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
