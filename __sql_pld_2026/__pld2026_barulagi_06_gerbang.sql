-- =============================================================================
-- Palestine Day 2026 — PENYESUAIAN: pengaturan gerbang pembukaan
-- Tabel : pl_2026_pengaturan  (sudah ada — dibuat oleh _02_pengaturan.sql)
-- Target: sekolah_db  (koneksi Laravel `mysql_secondary`)
-- Sifat : idempotent — aman dijalankan ulang TANPA menimpa nilai yang sudah
--         diubah panitia (lihat bagian ON DUPLICATE KEY UPDATE di bawah)
--
-- Dijalankan MANUAL, seperti berkas lain di folder ini.
--
-- PRASYARAT: __pld2026_barulagi_02_pengaturan.sql sudah dijalankan lebih dulu.
-- Berkas ini TIDAK membuat tabelnya; ia hanya menambah tiga baris ke dalamnya.
--
-- =============================================================================
-- KENAPA TIGA BARIS INI ADA
-- =============================================================================
-- Desain baru 2026 dipromosikan ke alamat utama (root), tetapi belum boleh
-- dilihat pengunjung sampai waktu yang ditentukan. Selama belum waktunya,
-- root menampilkan halaman intermezzo, dan alamat desain baru yang lain
-- menampilkan halaman "belum dibuka".
--
-- Tiga nilai yang mengatur gerbang itu ditaruh di sini, bukan di .env, supaya
-- panitia bisa membukanya lebih awal atau menutupnya kembali lewat phpMyAdmin
-- tanpa menelepon pemrogram dan tanpa deploy ulang.
--
--   gerbang_buka        — KAPAN desain baru terbuka untuk umum.
--   kata_kunci_tester   — jalan pintas: siapa pun yang mengetiknya di modal
--                         halaman intermezzo langsung masuk desain baru.
--   sandi_desain_lama   — penjaga halaman /pld2026-old (desain lama).
--
-- =============================================================================
-- PERINGATAN: DUA DI ANTARANYA RAHASIA, DAN TERSIMPAN SEBAGAI TEKS BIASA
-- =============================================================================
-- kata_kunci_tester dan sandi_desain_lama TIDAK di-hash. Siapa pun yang bisa
-- membaca tabel ini — lewat phpMyAdmin, lewat project lain yang berbagi
-- database sekolah_db, atau lewat cadangan (backup) — bisa membaca keduanya
-- apa adanya.
--
-- Ini disengaja, dan pertukarannya disadari: hashing akan membuat panitia
-- tidak bisa melihat nilainya lagi, sehingga menggantinya menuntut panel khusus
-- yang belum ada. Yang perlu dijaga karena itu bukan bentuk penyimpanannya,
-- melainkan siapa saja yang punya akses baca ke database ini.
--
-- Ini juga menyimpang dari aturan yang ditulis di _02_pengaturan.sql
-- ("rahasia harus tetap di .env"). Penyimpangannya sengaja dan sudah
-- diputuskan; jangan "diperbaiki" tanpa membicarakan akibatnya ke panitia.
--
-- =============================================================================
-- PERILAKU SAAT NILAI DIKOSONGKAN
-- =============================================================================
--   kata_kunci_tester kosong  -> tombol "Saya Tester" MATI. Kata kunci kosong
--                                tidak pernah dianggap cocok oleh siapa pun.
--   sandi_desain_lama kosong  -> /pld2026-old TERKUNCI untuk semua orang.
--   gerbang_buka kosong       -> gerbang TIDAK PERNAH terbuka.
--
-- Perhatikan bedanya "dikosongkan" dengan "barisnya dihapus":
--   * Kolom `nilai` DIKOSONGKAN, barisnya tetap ada  -> berhenti di situ,
--     TIDAK jatuh ke nilai bawaan. Itu perilaku Pld2026Pengaturan::ambil(),
--     ditulis sengaja untuk `batas_pendaftaran`, dan kolom ini mengikutinya.
--   * Barisnya DIHAPUS                               -> aplikasi kembali
--     memakai nilai bawaan dari config/pld2026.php.
--
-- Ketiganya sengaja "gagal ke arah tertutup": baik dikosongkan maupun dihapus,
-- tidak ada yang membuka desain baru lebih awal. Untuk membuka lebih awal, ISI
-- kolomnya dengan waktu yang sudah lewat — jangan dikosongkan.
--
-- =============================================================================
-- CARA MENGUBAH SETELAH BERKAS INI DIJALANKAN
-- =============================================================================
-- Cukup UPDATE satu baris, misalnya untuk membuka lebih awal:
--
--   UPDATE pl_2026_pengaturan SET nilai = '2026-09-30 08:00'
--    WHERE kunci = 'gerbang_buka';
--
-- Perubahannya langsung berlaku pada muat halaman berikutnya — service
-- pembacanya (App\Services\Pld2026Pengaturan) sengaja tidak memakai cache
-- lintas-request, dengan alasan yang sama seperti dijelaskan di _02.
--
-- Jangan lupa: kolom `kunci` memakai COLLATE utf8mb4_bin, jadi ejaannya harus
-- sama persis. 'Gerbang_Buka' bukan kunci yang sama dengan 'gerbang_buka'.
-- =============================================================================


-- -----------------------------------------------------------------------------
-- 1. Kapan desain baru terbuka untuk umum
-- -----------------------------------------------------------------------------
-- Waktu lokal (WIB), tanpa zona. Aplikasi membandingkannya memakai jam server
-- yang memang sudah disetel Asia/Jakarta (config/app.php), bukan jam peramban
-- pengunjung — memundurkan jam komputer tidak bisa menembus gerbang ini.
--
-- Ditulis TANPA detik mengikuti gaya `batas_pendaftaran` di _02. Kalau perlu
-- presisi detik, tulis lengkap: '2026-10-01 13:01:30'.
INSERT INTO pl_2026_pengaturan
    (kunci, nilai, tipe, grup, label, keterangan, urutan, bisa_diubah, created_at, updated_at)
VALUES
    ('gerbang_buka', '2026-10-01 13:01', 'tanggal', 'gerbang',
     'Waktu pembukaan desain baru',
     'Desain baru 2026 terbuka untuk umum mulai waktu ini (WIB). Sebelumnya, alamat utama menampilkan halaman intermezzo dan alamat desain baru yang lain menampilkan halaman "belum dibuka". Ditegakkan di server memakai jam server, jadi memundurkan jam komputer pengunjung tidak berpengaruh. MENGOSONGKAN nilai ini membuat gerbang TIDAK PERNAH terbuka. Untuk membuka sekarang juga, ISI dengan waktu yang sudah lewat (mis. 2026-09-30 08:00) — jangan dikosongkan.',
     10, 1, NOW(), NOW())
ON DUPLICATE KEY UPDATE
    tipe = VALUES(tipe), grup = VALUES(grup), label = VALUES(label),
    keterangan = VALUES(keterangan), urutan = VALUES(urutan),
    bisa_diubah = VALUES(bisa_diubah), updated_at = NOW();


-- -----------------------------------------------------------------------------
-- 2. Kata kunci tester
-- -----------------------------------------------------------------------------
-- Dimasukkan lewat tombol "Saya Tester" di modal halaman intermezzo, dan
-- berlaku selama sesi peramban itu saja — menutup peramban berarti harus
-- mengetiknya ulang.
--
-- Nilai bawaannya sengaja pendek dan mudah ditebak: ini jalan pintas untuk
-- panitia dan tester internal selama 24 jam menjelang pembukaan, bukan
-- pengamanan. Kalau alamat staging ini bisa dijangkau publik, ketahuilah bahwa
-- siapa pun yang menebak kata kunci ini bisa melihat desain baru lebih awal.
--
-- MENGOSONGKAN nilai ini mematikan tombol "Saya Tester" sepenuhnya.
INSERT INTO pl_2026_pengaturan
    (kunci, nilai, tipe, grup, label, keterangan, urutan, bisa_diubah, created_at, updated_at)
VALUES
    ('kata_kunci_tester', 'pld2026', 'string', 'gerbang',
     'Kata kunci tester',
     'Masuk lewat tombol "Saya Tester" di modal halaman intermezzo. Kata kunci yang benar membuka SELURUH halaman desain baru untuk sesi peramban itu saja. Kata kunci ini BUKAN sandi halaman desain lama — keduanya sengaja berbeda. MENGOSONGKAN nilai ini mematikan tombol "Saya Tester"; kata kunci kosong tidak pernah dianggap cocok.',
     20, 1, NOW(), NOW())
ON DUPLICATE KEY UPDATE
    tipe = VALUES(tipe), grup = VALUES(grup), label = VALUES(label),
    keterangan = VALUES(keterangan), urutan = VALUES(urutan),
    bisa_diubah = VALUES(bisa_diubah), updated_at = NOW();


-- -----------------------------------------------------------------------------
-- 3. Sandi halaman desain lama (/pld2026-old)
-- -----------------------------------------------------------------------------
-- Desain lama tetap bisa dibuka setelah promosi, dengan sandi ini, kapan saja —
-- ia TIDAK ikut gerbang tanggal di atas. Gunanya sebagai arsip dan pembanding
-- kalau ada keluhan soal tampilan baru.
--
-- Masuknya lewat form sendiri, dan setelah benar disimpan di sesi.
--
-- MENGOSONGKAN nilai ini mengunci halaman desain lama untuk SEMUA orang,
-- termasuk panitia.
INSERT INTO pl_2026_pengaturan
    (kunci, nilai, tipe, grup, label, keterangan, urutan, bisa_diubah, created_at, updated_at)
VALUES
    ('sandi_desain_lama', 'antechasync2026', 'string', 'gerbang',
     'Sandi halaman desain lama',
     'Penjaga halaman /pld2026-old, yaitu desain 2026 sebelum perombakan. Berlaku kapan saja, tidak ikut gerbang tanggal pembukaan. BERBEDA dari kata kunci tester dan sengaja begitu: kata kunci tester membuka desain BARU, sandi ini membuka desain LAMA. MENGOSONGKAN nilai ini mengunci halaman desain lama untuk semua orang, termasuk panitia.',
     30, 1, NOW(), NOW())
ON DUPLICATE KEY UPDATE
    tipe = VALUES(tipe), grup = VALUES(grup), label = VALUES(label),
    keterangan = VALUES(keterangan), urutan = VALUES(urutan),
    bisa_diubah = VALUES(bisa_diubah), updated_at = NOW();


-- =============================================================================
-- PEMERIKSAAN — jalankan setelah ketiga INSERT di atas
-- =============================================================================
-- Harus mengembalikan tepat 3 baris, dengan grup 'gerbang'.
--
-- SELECT kunci, nilai, tipe, urutan, bisa_diubah
--   FROM pl_2026_pengaturan
--  WHERE grup = 'gerbang'
--  ORDER BY urutan;
--
-- Perhatikan: kolom `kunci` memakai COLLATE utf8mb4_bin sehingga pencocokannya
-- peka huruf besar-kecil. Tiga baris harus muncul; kalau kurang, berarti ada
-- kunci yang salah eja.
