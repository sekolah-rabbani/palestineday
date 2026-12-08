-- =============================================================================
-- Palestine Day 2026 — ROLLBACK
-- Target: sekolah_db
--
-- PERINGATAN: file ini MENGHAPUS SELURUH DATA Palestine Day 2026.
-- Tidak idempotent dalam arti "aman diulang tanpa dampak" — mengulangnya
-- setelah data masuk berarti data itu hilang. Pastikan sudah ada backup.
--
-- Tidak menyentuh tabel `pl_*` milik Palestine Day 2025 sama sekali.
-- =============================================================================

USE sekolah_db;

-- Peserta dulu (dia punya foreign key ke pendaftaran)
DROP TABLE IF EXISTS pl_2026_peserta;
DROP TABLE IF EXISTS pl_2026_pendaftaran;
DROP TABLE IF EXISTS pl_2026_akses;

-- Pengaturan ikut dihapus. Kalau tertinggal, ia jadi sumber kebingungan yang
-- sulit didiagnosis: aplikasi akan terus membaca nilai dari tabel ini, padahal
-- orang mengira semuanya sudah kembali ke config/pld2026.php — dan tidak ada
-- satu pun galat yang muncul untuk memberi tahu.
DROP TABLE IF EXISTS pl_2026_pengaturan;

-- Kit scan ikut dihapus; ia menyimpan catatan penyerahan kit milik acara ini.
-- Ia tidak punya foreign key ke pl_2026_pendaftaran, jadi urutannya tidak
-- menjadi masalah — tetapi ia tetap harus ikut, karena baris kit yang tertinggal
-- akan tampak sah padahal pendaftarannya sudah tidak ada lagi.
DROP TABLE IF EXISTS pl_2026_kit_scan;

-- Riwayat verifikasi ikut dihapus. Isinya hanya keterangan tentang baris
-- pendaftaran yang sudah tidak ada, jadi menyisakannya berarti meninggalkan
-- catatan yang tidak bisa dibaca siapa pun.
DROP TABLE IF EXISTS pl_2026_verifikasi_log;
