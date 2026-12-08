-- =============================================================================
-- Palestine Day 2026 — Rekor MURI Macrame Bernuansa Palestina
-- Tabel : pl_2026_akses  (tautan akses yang dikirim lewat email)
-- Target: sekolah_db  (koneksi Laravel `mysql_secondary`)
-- Sifat : idempotent — aman dijalankan ulang
--
-- Satu baris = SATU EMAIL, bukan satu pendaftaran. Ini disengaja: kalau satu
-- orang mendaftar dua kali dengan email yang sama, keduanya harus tetap
-- terjangkau dari satu tautan — dan halaman akses menampilkan daftar, bukan
-- memilih salah satu.
-- =============================================================================

USE sekolah_db;

CREATE TABLE IF NOT EXISTS pl_2026_akses (
    id              BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    email           VARCHAR(150) NOT NULL,
    token           CHAR(64)     NOT NULL COMMENT 'random 32 byte hex, dibandingkan dengan hash_equals()',
    expired_at      DATETIME     NOT NULL,
    last_used_at    DATETIME     NULL,
    created_at      TIMESTAMP    NULL DEFAULT NULL,
    updated_at      TIMESTAMP    NULL DEFAULT NULL,

    PRIMARY KEY (id),

    -- Satu email hanya punya satu tautan aktif. Menerbitkan tautan baru
    -- (permintaan ulang) akan MENIMPA token lama, sehingga tautan lama mati
    -- dengan sendirinya -- tanpa perlu bersih-bersih baris kedaluwarsa.
    UNIQUE KEY uq_pl2026_akses_email (email),
    UNIQUE KEY uq_pl2026_akses_token (token),
    KEY        idx_pl2026_akses_expired (expired_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
