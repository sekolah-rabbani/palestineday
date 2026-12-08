-- =============================================================================
-- Palestine Day 2026 — PENYESUAIAN: pengaturan pindah ke database
-- Tabel : pl_2026_pengaturan  (baru)
-- Target: sekolah_db  (koneksi Laravel `mysql_secondary`)
-- Sifat : idempotent — aman dijalankan ulang TANPA menimpa nilai yang sudah
--         diubah panitia (lihat bagian ON DUPLICATE KEY UPDATE di bawah)
--
-- Dijalankan MANUAL, seperti berkas lain di folder ini.
--
-- =============================================================================
-- KENAPA TABEL INI ADA
-- =============================================================================
-- Sebelumnya nominal biaya, batas waktu, kontak panitia, dan info hari-H
-- semuanya tinggal di config/pld2026.php — berkas yang ikut ter-commit, jadi
-- setiap perubahan menuntut orang menekan kode lalu deploy. Panitia tidak
-- seharusnya butuh itu.
--
-- Tabel ini memindahkan nilai-nilai yang MUNGKIN BERUBAH ke database.
--
-- config/pld2026.php TIDAK DIHAPUS. Ia turun peran menjadi nilai BAWAAN:
-- kalau satu kunci belum ada di tabel ini, aplikasi membacanya dari config.
-- Akibatnya:
--   - aplikasi tetap berjalan normal sebelum berkas ini dijalankan
--   - menghapus satu baris di sini = mengembalikan nilai bawaannya, bukan
--     membuat halaman error
--
-- YANG TIDAK PINDAH KE SINI, dan alasannya:
--   kelas_api.token, kelas_api.url  — rahasia, harus tetap di .env
--   mail.*                          — kredensial SMTP, idem
--   minimal_donasi, minimal_operasional
--       Keduanya dideklarasikan di config tapi TIDAK PERNAH DIBACA di mana pun.
--       Nilai mati tidak perlu dipindahkan; biarkan di config sampai dibersihkan.
--
-- =============================================================================
-- KENAPA NILAINYA TEKS, BUKAN KOLOM BERPOLA
-- =============================================================================
-- Satu tabel key-value, bukan tabel berkolom tetap. Alasannya: menambah
-- pengaturan baru nanti cukup dengan INSERT satu baris — tidak ada ALTER TABLE,
-- tidak ada perubahan kode. Kolom `tipe` yang memberi tahu PHP cara membacanya.
--
-- `nilai` sengaja LONGTEXT, BUKAN tipe JSON bawaan MySQL. Tipe JSON menormalkan
-- ulang isinya (mengurutkan kunci, membuang spasi) sehingga yang tersimpan tidak
-- lagi persis sama dengan yang diketik panitia. Dengan LONGTEXT, teksnya utuh
-- dan json_decode() di PHP yang menangani bentuknya.
--
-- `tipe` sengaja VARCHAR, bukan ENUM. Menambah tipe baru (mis. 'uang', 'url')
-- pada ENUM menuntut ALTER TABLE — justru melanggar alasan tabel ini ada.
-- Nilai yang sah sekarang: string, int, bool, json, tanggal.
--
-- `kunci` memakai COLLATE utf8mb4_bin, BUKAN collation tabelnya. Dengan
-- collation ci yang case-insensitive, 'Biaya_Pendaftaran' akan dianggap SAMA
-- dengan 'biaya_pendaftaran' oleh UNIQUE KEY — salah ketik huruf besar lalu
-- diam-diam membaca baris yang salah. Binary collation membuat typo gagal,
-- bukan berbohong.
--
-- `donasi_cepat` dan `hari_h` disimpan sebagai satu nilai JSON, bukan dipecah
-- per kolom. Alasannya: pembacanya menginginkan satu array utuh, jadi
-- memecahnya tidak menghilangkan kebutuhan JSON (daftar barang bawaan tetap
-- list) — hanya menambah baris yang harus dijaga.
--
-- =============================================================================
-- SOAL `tanggal` PADA batas_pendaftaran
-- =============================================================================
-- `batas_pendaftaran` adalah SATU-SATUNYA nilai yang boleh kosong secara sah,
-- dan kosong di sini berarti sesuatu: "pendaftaran dibuka tanpa batas waktu".
--
-- Kalau tipenya 'string' biasa, baris ber-nilai NULL akan menjadi string kosong,
-- dan string kosong itu tidak bisa dibedakan dari "baris belum ada" — sehingga
-- panitia yang SENGAJA mengosongkan batas akan diam-diam jatuh balik ke config
-- yang masih berisi tanggal. Batasnya hidup lagi, tepat saat panitia sedang
-- buru-buru menggeser jadwal. Karena itu ada tipe `tanggal`, yang memetakan
-- NULL tetap menjadi NULL.
--
-- =============================================================================

USE sekolah_db;

CREATE TABLE IF NOT EXISTS pl_2026_pengaturan (
    id           BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,

    kunci        VARCHAR(100)   NOT NULL COLLATE utf8mb4_bin
                 COMMENT 'Nama pengaturan. Cocok dengan key di config/pld2026.php supaya fallback-nya lurus',
    nilai        LONGTEXT       NULL
                 COMMENT 'Nilai mentah; cara membacanya ditentukan kolom tipe',
    tipe         VARCHAR(20)    NOT NULL DEFAULT 'string'
                 COMMENT 'string | int | bool | json | tanggal',
    grup         VARCHAR(50)    NOT NULL DEFAULT 'umum'
                 COMMENT 'Pengelompokan untuk panel panitia nanti',
    label        VARCHAR(150)   NOT NULL DEFAULT ''
                 COMMENT 'Nama yang dibaca panitia, bukan nama teknis',
    keterangan   TEXT           NULL
                 COMMENT 'Penjelasan singkat: apa akibat mengubah nilai ini',
    urutan       SMALLINT UNSIGNED NOT NULL DEFAULT 0 COMMENT 'Urutan tampil dalam satu grup',
    bisa_diubah  TINYINT(1)     NOT NULL DEFAULT 1
                 COMMENT '0 = kunci teknis, ditampilkan tapi tidak boleh diubah panitia',

    created_at   TIMESTAMP      NULL DEFAULT NULL,
    updated_at   TIMESTAMP      NULL DEFAULT NULL,

    PRIMARY KEY (id),
    UNIQUE KEY uq_pl2026_pengaturan_kunci (kunci),
    KEY        idx_pl2026_pengaturan_grup  (grup, urutan)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================================================
-- SEED
-- =============================================================================
-- Nilainya SAMA PERSIS dengan config/pld2026.php sekarang, sehingga menjalankan
-- berkas ini tidak mengubah perilaku aplikasi sedikit pun.
--
-- KENAPA ON DUPLICATE KEY UPDATE, DAN KENAPA `nilai` TIDAK IKUT DIUPDATE:
--
--   INSERT IGNORE ditolak sebagai pilihan. Ia tidak hanya mengabaikan bentrokan
--   UNIQUE — ia mengabaikan SEMUA galat (nilai terpotong, nama kolom salah,
--   JSON rusak) tanpa jejak apa pun. Menjalankannya lalu "berhasil tanpa pesan"
--   padahal tidak menulis apa pun adalah kegagalan senyap; ON DUPLICATE KEY
--   UPDATE hanya menangani bentrokan kunci dan membiarkan galat sungguhan
--   terlempar.
--
--   Sementara itu `nilai` SENGAJA tidak ikut di-update. Menjalankan berkas ini
--   dua kali TIDAK BOLEH mengembalikan tarif yang sudah diubah panitia ke angka
--   bawaan. Yang ikut diperbarui hanya metadata (tipe, label, keterangan,
--   urutan) — supaya kalau versi pertama berkas ini ternyata salah menulis
--   label atau tipe, memperbaikinya di sini lalu menjalankan ulang benar-benar
--   memperbaiki baris yang sudah ada.
-- =============================================================================

-- --- grup: pendaftaran -------------------------------------------------------

INSERT INTO pl_2026_pengaturan
    (kunci, nilai, tipe, grup, label, keterangan, urutan, bisa_diubah, created_at, updated_at)
VALUES
    ('biaya_pendaftaran', '15000', 'int', 'pendaftaran',
     'Biaya pendaftaran per orang',
     'Sudah termasuk Kit Macrame, dikalikan jumlah peserta. PERHATIAN: mengubah nilai ini TIDAK mengubah pendaftaran yang sudah masuk — nominalnya sudah tersalin ke baris masing-masing pendaftaran dan memang sengaja dibekukan. Selama masa transisi akan ada dua nominal yang beredar bersamaan.',
     10, 1, NOW(), NOW())
ON DUPLICATE KEY UPDATE
    tipe = VALUES(tipe), grup = VALUES(grup), label = VALUES(label),
    keterangan = VALUES(keterangan), urutan = VALUES(urutan),
    bisa_diubah = VALUES(bisa_diubah), updated_at = NOW();

INSERT INTO pl_2026_pengaturan
    (kunci, nilai, tipe, grup, label, keterangan, urutan, bisa_diubah, created_at, updated_at)
VALUES
    ('maks_peserta', '5', 'int', 'pendaftaran',
     'Maksimum peserta per pendaftaran',
     'Batas atas jumlah peserta dalam satu kali pendaftaran. Ditegakkan di server, bukan hanya di tampilan.',
     20, 1, NOW(), NOW())
ON DUPLICATE KEY UPDATE
    tipe = VALUES(tipe), grup = VALUES(grup), label = VALUES(label),
    keterangan = VALUES(keterangan), urutan = VALUES(urutan),
    bisa_diubah = VALUES(bisa_diubah), updated_at = NOW();

INSERT INTO pl_2026_pengaturan
    (kunci, nilai, tipe, grup, label, keterangan, urutan, bisa_diubah, created_at, updated_at)
VALUES
    ('batas_pendaftaran', '2026-11-04 14:00', 'tanggal', 'pendaftaran',
     'Batas waktu pendaftaran',
     'Ditegakkan di server: setelah lewat, formulir ditolak walau tombolnya dipaksa aktif. KOSONGKAN kolom nilai untuk membuka pendaftaran tanpa batas waktu — kosong berbeda artinya dengan "baris ini tidak ada".',
     30, 1, NOW(), NOW())
ON DUPLICATE KEY UPDATE
    tipe = VALUES(tipe), grup = VALUES(grup), label = VALUES(label),
    keterangan = VALUES(keterangan), urutan = VALUES(urutan),
    bisa_diubah = VALUES(bisa_diubah), updated_at = NOW();

INSERT INTO pl_2026_pengaturan
    (kunci, nilai, tipe, grup, label, keterangan, urutan, bisa_diubah, created_at, updated_at)
VALUES
    ('kode_unik_max', '999', 'int', 'pendaftaran',
     'Batas atas kode unik',
     'TIDAK PERLU DIUBAH. 999 membuat kode unik selalu tiga digit. Menurunkannya di tengah hari bisa membuat kode unik habis dan pendaftar gagal menyimpan sama sekali — naikkan saja, jangan turunkan.',
     40, 0, NOW(), NOW())
ON DUPLICATE KEY UPDATE
    tipe = VALUES(tipe), grup = VALUES(grup), label = VALUES(label),
    keterangan = VALUES(keterangan), urutan = VALUES(urutan),
    bisa_diubah = VALUES(bisa_diubah), updated_at = NOW();

INSERT INTO pl_2026_pengaturan
    (kunci, nilai, tipe, grup, label, keterangan, urutan, bisa_diubah, created_at, updated_at)
VALUES
    ('akses_expired_days', '30', 'int', 'pendaftaran',
     'Masa berlaku tautan email (hari)',
     'Dihitung dari saat tautan diminta. Memperpanjangnya TIDAK memperpanjang tautan yang sudah terbit — masa berlakunya sudah tersalin saat tautan itu dibuat.',
     50, 1, NOW(), NOW())
ON DUPLICATE KEY UPDATE
    tipe = VALUES(tipe), grup = VALUES(grup), label = VALUES(label),
    keterangan = VALUES(keterangan), urutan = VALUES(urutan),
    bisa_diubah = VALUES(bisa_diubah), updated_at = NOW();

-- --- grup: donasi ------------------------------------------------------------

INSERT INTO pl_2026_pengaturan
    (kunci, nilai, tipe, grup, label, keterangan, urutan, bisa_diubah, created_at, updated_at)
VALUES
    ('donasi_cepat', '[25000,50000,100000]', 'json', 'donasi',
     'Tombol donasi cepat',
     'Daftar angka dalam format JSON, mis. [25000,50000,100000]. Hanya untuk tombol pilihan cepat di formulir; pendaftar tetap boleh mengetik nominal lain.',
     10, 1, NOW(), NOW())
ON DUPLICATE KEY UPDATE
    tipe = VALUES(tipe), grup = VALUES(grup), label = VALUES(label),
    keterangan = VALUES(keterangan), urutan = VALUES(urutan),
    bisa_diubah = VALUES(bisa_diubah), updated_at = NOW();

-- --- grup: konten ------------------------------------------------------------

INSERT INTO pl_2026_pengaturan
    (kunci, nilai, tipe, grup, label, keterangan, urutan, bisa_diubah, created_at, updated_at)
VALUES
    ('target_peserta_muri', '1000', 'int', 'konten',
     'Target peserta rekor MURI',
     'Dipakai progress bar "menuju rekor" di landing page. Isi 0 untuk menyembunyikan blok progresnya sama sekali — bukan menampilkan bar nol persen.',
     10, 1, NOW(), NOW())
ON DUPLICATE KEY UPDATE
    tipe = VALUES(tipe), grup = VALUES(grup), label = VALUES(label),
    keterangan = VALUES(keterangan), urutan = VALUES(urutan),
    bisa_diubah = VALUES(bisa_diubah), updated_at = NOW();

INSERT INTO pl_2026_pengaturan
    (kunci, nilai, tipe, grup, label, keterangan, urutan, bisa_diubah, created_at, updated_at)
VALUES
    ('hari_h', '{"tanggal":null,"jam":null,"lokasi":null,"dibawa":[],"catatan":null}',
     'json', 'konten',
     'Info hari-H',
     'Objek JSON. Selama seluruh isinya kosong, halaman pendaftar menampilkan "Menunggu penetapan panitia" — bukan mengosongkan barisnya, dan bukan mengarang tanggal. Contoh: {"tanggal":"Sabtu, 14 Maret 2026","jam":"07.00 - 11.00 WIB","lokasi":"Lapangan Sekolah Rabbani","dibawa":["Botol minum","Alas duduk"],"catatan":"Datang 30 menit lebih awal."}',
     20, 1, NOW(), NOW())
ON DUPLICATE KEY UPDATE
    tipe = VALUES(tipe), grup = VALUES(grup), label = VALUES(label),
    keterangan = VALUES(keterangan), urutan = VALUES(urutan),
    bisa_diubah = VALUES(bisa_diubah), updated_at = NOW();

-- --- grup: identitas ---------------------------------------------------------

INSERT INTO pl_2026_pengaturan
    (kunci, nilai, tipe, grup, label, keterangan, urutan, bisa_diubah, created_at, updated_at)
VALUES
    ('wilayah', 'Jawa Barat & DKI Jakarta', 'string', 'identitas',
     'Cakupan wilayah',
     'Dipakai landing page supaya kalimatnya tidak mengklaim lebih luas daripada kenyataan. Daftar kotanya sendiri TIDAK di sini — itu dibaca dari master lokasi sekolah.',
     10, 1, NOW(), NOW())
ON DUPLICATE KEY UPDATE
    tipe = VALUES(tipe), grup = VALUES(grup), label = VALUES(label),
    keterangan = VALUES(keterangan), urutan = VALUES(urutan),
    bisa_diubah = VALUES(bisa_diubah), updated_at = NOW();

INSERT INTO pl_2026_pengaturan
    (kunci, nilai, tipe, grup, label, keterangan, urutan, bisa_diubah, created_at, updated_at)
VALUES
    ('wa_panitia', '6285117795472', 'string', 'identitas',
     'Nomor WhatsApp panitia',
     'Format internasional TANPA tanda plus dan tanpa angka nol di depan, mis. 6285117795472. Dipakai tombol bantuan pembayaran, footer, dan email.',
     20, 1, NOW(), NOW())
ON DUPLICATE KEY UPDATE
    tipe = VALUES(tipe), grup = VALUES(grup), label = VALUES(label),
    keterangan = VALUES(keterangan), urutan = VALUES(urutan),
    bisa_diubah = VALUES(bisa_diubah), updated_at = NOW();

INSERT INTO pl_2026_pengaturan
    (kunci, nilai, tipe, grup, label, keterangan, urutan, bisa_diubah, created_at, updated_at)
VALUES
    ('alamat_sekretariat',
     'Jln. A.H. Nasution No. 285, Pasirwangi, Kec. Ujung Berung, Kota Bandung, Jawa Barat',
     'string', 'identitas',
     'Alamat sekretariat',
     'Ditampilkan di footer semua halaman modul 2026.',
     30, 1, NOW(), NOW())
ON DUPLICATE KEY UPDATE
    tipe = VALUES(tipe), grup = VALUES(grup), label = VALUES(label),
    keterangan = VALUES(keterangan), urutan = VALUES(urutan),
    bisa_diubah = VALUES(bisa_diubah), updated_at = NOW();

INSERT INTO pl_2026_pengaturan
    (kunci, nilai, tipe, grup, label, keterangan, urutan, bisa_diubah, created_at, updated_at)
VALUES
    ('instagram', 'sekolahrabbani', 'string', 'identitas',
     'Akun Instagram',
     'Nama akun saja, tanpa tanda @ dan tanpa alamat lengkap.',
     40, 1, NOW(), NOW())
ON DUPLICATE KEY UPDATE
    tipe = VALUES(tipe), grup = VALUES(grup), label = VALUES(label),
    keterangan = VALUES(keterangan), urutan = VALUES(urutan),
    bisa_diubah = VALUES(bisa_diubah), updated_at = NOW();

INSERT INTO pl_2026_pengaturan
    (kunci, nilai, tipe, grup, label, keterangan, urutan, bisa_diubah, created_at, updated_at)
VALUES
    ('merchandise_url', '#', 'string', 'identitas',
     'Tautan merchandise',
     'Masih placeholder. Merchandise dijual di web terpisah, jadi ini hanya tautan keluar.',
     50, 1, NOW(), NOW())
ON DUPLICATE KEY UPDATE
    tipe = VALUES(tipe), grup = VALUES(grup), label = VALUES(label),
    keterangan = VALUES(keterangan), urutan = VALUES(urutan),
    bisa_diubah = VALUES(bisa_diubah), updated_at = NOW();

-- --- grup: teknis ------------------------------------------------------------

INSERT INTO pl_2026_pengaturan
    (kunci, nilai, tipe, grup, label, keterangan, urutan, bisa_diubah, created_at, updated_at)
VALUES
    ('statistik_cache_detik', '300', 'int', 'teknis',
     'Lama cache statistik (detik)',
     'Angka landing page tidak perlu real-time. Menghitungnya tiap kali halaman dibuka hanya membebani database tanpa menambah manfaat.',
     10, 1, NOW(), NOW())
ON DUPLICATE KEY UPDATE
    tipe = VALUES(tipe), grup = VALUES(grup), label = VALUES(label),
    keterangan = VALUES(keterangan), urutan = VALUES(urutan),
    bisa_diubah = VALUES(bisa_diubah), updated_at = NOW();

INSERT INTO pl_2026_pengaturan
    (kunci, nilai, tipe, grup, label, keterangan, urutan, bisa_diubah, created_at, updated_at)
VALUES
    ('qris_asset', 'assets/images/pld2026/qris_sederec.png', 'string', 'teknis',
     'Path aset QRIS',
     'Path relatif terhadap public/. Berkasnya wajib ada di KEDUA pohon aset (public/assets/... dan assets/...).',
     20, 1, NOW(), NOW())
ON DUPLICATE KEY UPDATE
    tipe = VALUES(tipe), grup = VALUES(grup), label = VALUES(label),
    keterangan = VALUES(keterangan), urutan = VALUES(urutan),
    bisa_diubah = VALUES(bisa_diubah), updated_at = NOW();

-- Nilai sengaja string kosong, BUKAN NULL. Keduanya menghasilkan muatan QR yang
-- sama, tapi maknanya berbeda dan pembaca berikutnya akan bingung.
INSERT INTO pl_2026_pengaturan
    (kunci, nilai, tipe, grup, label, keterangan, urutan, bisa_diubah, created_at, updated_at)
VALUES
    ('barcode_prefix', '', 'string', 'teknis',
     'Awalan muatan barcode',
     'Sengaja kosong: yang dipindai adalah id_pendaftaran apa adanya, dan itu sudah unik. Isi hanya bila panel pemindai menuntut penanda versi, mis. PLD26:. Panel pemindai HARUS membuang awalan itu sebelum mencocokkan.',
     30, 0, NOW(), NOW())
ON DUPLICATE KEY UPDATE
    tipe = VALUES(tipe), grup = VALUES(grup), label = VALUES(label),
    keterangan = VALUES(keterangan), urutan = VALUES(urutan),
    bisa_diubah = VALUES(bisa_diubah), updated_at = NOW();

-- =============================================================================
-- VERIFIKASI
-- =============================================================================

-- Harus 16. Kalau kurang, ada INSERT di atas yang gagal — jalankan ulang dan
-- baca pesan galatnya, bukan menambah baris secara manual.
SELECT COUNT(*) AS jumlah_baris FROM pl_2026_pengaturan;

-- Harus KOSONG. Kalau ada isinya, nilai JSON-nya rusak dan pembacaannya di PHP
-- akan mengembalikan null tanpa penjelasan.
SELECT kunci FROM pl_2026_pengaturan
WHERE tipe = 'json' AND JSON_VALID(nilai) = 0;

-- Sekilas isi seed.
SELECT grup, kunci, tipe, LEFT(nilai, 60) AS nilai
FROM pl_2026_pengaturan
ORDER BY grup, urutan;

-- Dua kunci JSON, dibaca apa adanya. `hari_h` harus tampil sebagai objek dengan
-- kelima kuncinya, bukan string berisi tanda kutip yang rusak.
SELECT kunci, nilai FROM pl_2026_pengaturan
WHERE kunci IN ('donasi_cepat', 'hari_h');

-- =============================================================================
-- CATATAN SETELAH DIJALANKAN
-- =============================================================================
-- 1. `php artisan config:clear` TIDAK diperlukan untuk perubahan tabel ini.
--    Nilai di sini tidak melewati config(), jadi cache config tidak
--    memengaruhinya. Yang MASIH butuh config:clear adalah perubahan .env —
--    yaitu PLD2026_MAIL_* dan PLD2026_GEN_TOKEN. Membedakan keduanya penting:
--    orang mengubah .env, tidak menjalankan config:clear, lalu menyimpulkan
--    datanya tidak terbaca.
--
-- 2. Mengubah nilai lewat UPDATE di sini langsung terlihat pada permintaan
--    berikutnya — service pembacanya sengaja tidak memakai cache lintas-request,
--    justru supaya panitia tidak perlu menjalankan perintah apa pun.
--
-- 3. Ada satu pengecualian pada poin 2: `statistik_cache_detik` mengatur
--    berapa lama ANGKA landing page di-cache. Angka yang sudah ter-cache
--    bertahan sampai masa berlakunya habis (paling lama 300 detik, nilai
--    bawaannya). Jadi perubahan angka statistik bisa terasa beberapa menit
--    kemudian — itu memang perilaku yang diinginkan.
--
-- 4. Menghapus satu baris di sini BUKAN kesalahan. Aplikasi akan kembali
--    memakai nilai bawaan dari config/pld2026.php, dan halaman tetap tampil.
