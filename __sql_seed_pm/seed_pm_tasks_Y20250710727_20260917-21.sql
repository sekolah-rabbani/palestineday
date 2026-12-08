-- =====================================================================
--  SEED RIWAYAT AKTIVITAS — PROJECT BOARD (pm_tasks)
-- =====================================================================
--  Database target : sistem_sekolah_new
--  NIK             : Y20250710727
--  id_project      : 46   <-- GANTI KALAU SALAH, lihat PERINGATAN di bawah
--  Periode         : 2026-09-17 s/d 2026-09-21
--  Jumlah cluster  : 18  (12 'Selesai', 6 'On Progress')
--
--  Tabel yang disentuh:
--    - pm_tasks            (1 aktivitas = 1 baris)
--    - pm_task_assignees   (1 baris per task)
--    - pm_activity_logs    (1 baris CREATE_TASK per task)
--
--  ---------------------------------------------------------------------
--  !! TIDAK IDEMPOTENT — JALANKAN SEKALI SAJA !!
--  Menjalankan dua kali akan menggandakan seluruh 18 cluster.
--  Periksa duplikat dulu (query di bagian bawah file).
--  ---------------------------------------------------------------------
--
--  PERINGATAN id_project — BACA SEBELUM MENJALANKAN
--
--  Project 46 TIDAK ADA di sistem_sekolah_new (id tertinggi = 45), dan
--  pm_tasks.id_project punya foreign key ke pm_projects. Versi file
--  sebelumnya GAGAL dengan error 1452, sementara 18 baris di
--  pm_activity_logs tetap masuk karena tabel itu TIDAK punya FK.
--
--  File ini sudah diperbaiki agar kejadian itu tidak terulang:
--  setiap sisipan bergantung pada keberhasilan sisipan sebelumnya.
--  Kalau project tidak ada, SELURUH file jadi no-op (0 baris masuk
--  di ketiga tabel), bukan setengah jalan seperti sebelumnya.
--
--  Tetap JALANKAN PRASYARAT INI DULU:
--      SELECT id_project, nama_project FROM pm_projects WHERE id_project = 46;
--  Harus mengembalikan tepat 1 baris. Kalau 0 baris, ganti angka 46 di
--  bawah dengan id_project yang benar dari 13 project tempatmu terdaftar.
--  ---------------------------------------------------------------------
--
--  ASUMSI YANG DIAMBIL:
--
--  1. JAM KERJA = 17:00:00 (TEBAKAN). Tanggal aktivitas berasal dari
--     waktu modifikasi berkas, yang tidak merekam jam. Untuk tugas
--     'Selesai', tgl_selesai = tgl_diprogress + 1 jam -> 18:00:00.
--
--  2. TIDAK ADA BERKAS BUKTI. Tidak ada nama berkas bukti yang
--     disebutkan, dan tidak dikarang.
--
--  3. NAMA PROJECT TIDAK DI-HARDCODE. @pj dan @urutan dihitung dari
--     database, jadi nilainya benar di lokal maupun server target.
--
--  4. STATUS mengikuti aturan pemilik data: aktivitas yang tidak diubah
--     dalam 2 hari terakhir dianggap 'Selesai'. Hari ini 2026-09-21,
--     jadi 17 & 18 Sep = Selesai, 21 Sep = On Progress.
--     Tugas 'On Progress' memakai tgl_selesai = NULL (bukan
--     '0000-00-00'), karena MySQL 8 dengan NO_ZERO_DATE menolak nilai
--     nol dan file akan gagal jalan.
-- =====================================================================

SET @nik       = 'Y20250710727';
SET @project1  = 46;

SET @pj        = (SELECT nama_project FROM pm_projects WHERE id_project = @project1);
SET @urutan    = (SELECT IFNULL(MAX(urutan), 0) FROM pm_tasks WHERE id_project = @project1);


-- ---------------------------------------------------------------------
-- 1 | 2026-09-17 | Skema tabel modul PLD 2026 (SQL mentah) | Selesai
-- ---------------------------------------------------------------------
SET @urutan = @urutan + 1;
INSERT INTO pm_tasks
(id_project, judul, deskripsi, status, deadline, urutan, dibuat_oleh,
 dibuat_pada, tgl_diprogress, tgl_selesai, diperbarui_pada)
SELECT @project1, 'Skema tabel modul PLD 2026 (SQL mentah)',
       'Menyusun skema tabel pl_2026_pendaftaran, pl_2026_peserta, dan pl_2026_akses sebagai berkas SQL mentah, bukan migration Laravel, supaya bisa dijalankan manual tanpa risiko menyentuh database live. Skema dipisah per tabel agar urutan eksekusi tidak bergantung pada migration runner.',
       'Selesai', '2026-09-17', @urutan, @nik,
       '2026-09-17 17:00:00', '2026-09-17 17:00:00', '2026-09-17 18:00:00', '2026-09-17 18:00:00'
FROM pm_projects WHERE id_project = @project1;
SET @id_task = LAST_INSERT_ID();
INSERT INTO pm_task_assignees (id_task, nik)
SELECT @id_task, @nik FROM pm_tasks WHERE id_task = @id_task AND id_project = @project1;
INSERT INTO pm_activity_logs (id_project, id_task, nik, aksi, keterangan, dibuat_pada)
SELECT @project1, @id_task, @nik, 'CREATE_TASK',
       CONCAT('Membuat tugas baru (seed riwayat ', @pj, '): ', 'Skema tabel modul PLD 2026 (SQL mentah)'),
       '2026-09-17 17:00:00'
FROM pm_tasks WHERE id_task = @id_task AND id_project = @project1;


-- ---------------------------------------------------------------------
-- 2 | 2026-09-17 | Model Eloquent modul PLD 2026 | Selesai
-- ---------------------------------------------------------------------
SET @urutan = @urutan + 1;
INSERT INTO pm_tasks
(id_project, judul, deskripsi, status, deadline, urutan, dibuat_oleh,
 dibuat_pada, tgl_diprogress, tgl_selesai, diperbarui_pada)
SELECT @project1, 'Model Eloquent modul PLD 2026',
       'Menulis model Pld2026Pendaftaran, Pld2026Peserta, dan Pld2026Akses yang diarahkan ke koneksi mysql_secondary agar modul 2026 terpisah dari database aplikasi utama. Termasuk pembuat nomor pendaftaran dengan format kategori, kode sekolah, tanggal, dan urutan.',
       'Selesai', '2026-09-17', @urutan, @nik,
       '2026-09-17 17:00:00', '2026-09-17 17:00:00', '2026-09-17 18:00:00', '2026-09-17 18:00:00'
FROM pm_projects WHERE id_project = @project1;
SET @id_task = LAST_INSERT_ID();
INSERT INTO pm_task_assignees (id_task, nik)
SELECT @id_task, @nik FROM pm_tasks WHERE id_task = @id_task AND id_project = @project1;
INSERT INTO pm_activity_logs (id_project, id_task, nik, aksi, keterangan, dibuat_pada)
SELECT @project1, @id_task, @nik, 'CREATE_TASK',
       CONCAT('Membuat tugas baru (seed riwayat ', @pj, '): ', 'Model Eloquent modul PLD 2026'),
       '2026-09-17 17:00:00'
FROM pm_tasks WHERE id_task = @id_task AND id_project = @project1;


-- ---------------------------------------------------------------------
-- 3 | 2026-09-17 | Service kode unik nominal transfer | Selesai
-- ---------------------------------------------------------------------
SET @urutan = @urutan + 1;
INSERT INTO pm_tasks
(id_project, judul, deskripsi, status, deadline, urutan, dibuat_oleh,
 dibuat_pada, tgl_diprogress, tgl_selesai, diperbarui_pada)
SELECT @project1, 'Service kode unik nominal transfer',
       'Membuat service penghasil kode unik pada nominal transfer sehingga dua pendaftar dengan nominal sama tetap dapat dibedakan saat rekonsiliasi mutasi bank.',
       'Selesai', '2026-09-17', @urutan, @nik,
       '2026-09-17 17:00:00', '2026-09-17 17:00:00', '2026-09-17 18:00:00', '2026-09-17 18:00:00'
FROM pm_projects WHERE id_project = @project1;
SET @id_task = LAST_INSERT_ID();
INSERT INTO pm_task_assignees (id_task, nik)
SELECT @id_task, @nik FROM pm_tasks WHERE id_task = @id_task AND id_project = @project1;
INSERT INTO pm_activity_logs (id_project, id_task, nik, aksi, keterangan, dibuat_pada)
SELECT @project1, @id_task, @nik, 'CREATE_TASK',
       CONCAT('Membuat tugas baru (seed riwayat ', @pj, '): ', 'Service kode unik nominal transfer'),
       '2026-09-17 17:00:00'
FROM pm_tasks WHERE id_task = @id_task AND id_project = @project1;


-- ---------------------------------------------------------------------
-- 4 | 2026-09-17 | Mailer terpisah untuk modul 2026 | Selesai
-- ---------------------------------------------------------------------
SET @urutan = @urutan + 1;
INSERT INTO pm_tasks
(id_project, judul, deskripsi, status, deadline, urutan, dibuat_oleh,
 dibuat_pada, tgl_diprogress, tgl_selesai, diperbarui_pada)
SELECT @project1, 'Mailer terpisah untuk modul 2026',
       'Menyiapkan jalur pengiriman email tersendiri beserta konfigurasinya, supaya pengiriman email modul 2026 tidak mengganggu konfigurasi email modul 2025 yang sedang berjalan di produksi.',
       'Selesai', '2026-09-17', @urutan, @nik,
       '2026-09-17 17:00:00', '2026-09-17 17:00:00', '2026-09-17 18:00:00', '2026-09-17 18:00:00'
FROM pm_projects WHERE id_project = @project1;
SET @id_task = LAST_INSERT_ID();
INSERT INTO pm_task_assignees (id_task, nik)
SELECT @id_task, @nik FROM pm_tasks WHERE id_task = @id_task AND id_project = @project1;
INSERT INTO pm_activity_logs (id_project, id_task, nik, aksi, keterangan, dibuat_pada)
SELECT @project1, @id_task, @nik, 'CREATE_TASK',
       CONCAT('Membuat tugas baru (seed riwayat ', @pj, '): ', 'Mailer terpisah untuk modul 2026'),
       '2026-09-17 17:00:00'
FROM pm_tasks WHERE id_task = @id_task AND id_project = @project1;


-- ---------------------------------------------------------------------
-- 5 | 2026-09-17 | Penyiapan aset QRIS | Selesai
-- ---------------------------------------------------------------------
SET @urutan = @urutan + 1;
INSERT INTO pm_tasks
(id_project, judul, deskripsi, status, deadline, urutan, dibuat_oleh,
 dibuat_pada, tgl_diprogress, tgl_selesai, diperbarui_pada)
SELECT @project1, 'Penyiapan aset QRIS',
       'Menempatkan gambar QRIS pada folder aset publik modul 2026 agar halaman pembayaran dapat menampilkannya kepada pendaftar.',
       'Selesai', '2026-09-17', @urutan, @nik,
       '2026-09-17 17:00:00', '2026-09-17 17:00:00', '2026-09-17 18:00:00', '2026-09-17 18:00:00'
FROM pm_projects WHERE id_project = @project1;
SET @id_task = LAST_INSERT_ID();
INSERT INTO pm_task_assignees (id_task, nik)
SELECT @id_task, @nik FROM pm_tasks WHERE id_task = @id_task AND id_project = @project1;
INSERT INTO pm_activity_logs (id_project, id_task, nik, aksi, keterangan, dibuat_pada)
SELECT @project1, @id_task, @nik, 'CREATE_TASK',
       CONCAT('Membuat tugas baru (seed riwayat ', @pj, '): ', 'Penyiapan aset QRIS'),
       '2026-09-17 17:00:00'
FROM pm_tasks WHERE id_task = @id_task AND id_project = @project1;


-- ---------------------------------------------------------------------
-- 6 | 2026-09-18 | Migrasi halaman Palestine Day 2025 ke prefix pld2025 | Selesai
-- ---------------------------------------------------------------------
SET @urutan = @urutan + 1;
INSERT INTO pm_tasks
(id_project, judul, deskripsi, status, deadline, urutan, dibuat_oleh,
 dibuat_pada, tgl_diprogress, tgl_selesai, diperbarui_pada)
SELECT @project1, 'Migrasi halaman Palestine Day 2025 ke prefix pld2025',
       'Memindahkan seluruh rute dan tampilan Palestine Day 2025 ke prefix pld2025, mencakup penyesuaian berkas rute, pengendali halaman utama, dan sebelas berkas tampilan. Langkah ini menyiapkan agar modul 2026 kelak dapat menempati URL root.',
       'Selesai', '2026-09-18', @urutan, @nik,
       '2026-09-18 17:00:00', '2026-09-18 17:00:00', '2026-09-18 18:00:00', '2026-09-18 18:00:00'
FROM pm_projects WHERE id_project = @project1;
SET @id_task = LAST_INSERT_ID();
INSERT INTO pm_task_assignees (id_task, nik)
SELECT @id_task, @nik FROM pm_tasks WHERE id_task = @id_task AND id_project = @project1;
INSERT INTO pm_activity_logs (id_project, id_task, nik, aksi, keterangan, dibuat_pada)
SELECT @project1, @id_task, @nik, 'CREATE_TASK',
       CONCAT('Membuat tugas baru (seed riwayat ', @pj, '): ', 'Migrasi halaman Palestine Day 2025 ke prefix pld2025'),
       '2026-09-18 17:00:00'
FROM pm_tasks WHERE id_task = @id_task AND id_project = @project1;


-- ---------------------------------------------------------------------
-- 7 | 2026-09-18 | Sistem akses berbasis token + kirim tautan lewat email | Selesai
-- ---------------------------------------------------------------------
SET @urutan = @urutan + 1;
INSERT INTO pm_tasks
(id_project, judul, deskripsi, status, deadline, urutan, dibuat_oleh,
 dibuat_pada, tgl_diprogress, tgl_selesai, diperbarui_pada)
SELECT @project1, 'Sistem akses berbasis token + kirim tautan lewat email',
       'Membangun mekanisme akses berbasis token: pendaftar yang lupa nomor registrasinya cukup memasukkan email, lalu sistem mengirim tautan berbatas waktu menuju halaman histori pendaftarannya. Mekanisme ini sekaligus menutup celah privasi karena nomor registrasi bersifat berurutan dan mudah ditebak.',
       'Selesai', '2026-09-18', @urutan, @nik,
       '2026-09-18 17:00:00', '2026-09-18 17:00:00', '2026-09-18 18:00:00', '2026-09-18 18:00:00'
FROM pm_projects WHERE id_project = @project1;
SET @id_task = LAST_INSERT_ID();
INSERT INTO pm_task_assignees (id_task, nik)
SELECT @id_task, @nik FROM pm_tasks WHERE id_task = @id_task AND id_project = @project1;
INSERT INTO pm_activity_logs (id_project, id_task, nik, aksi, keterangan, dibuat_pada)
SELECT @project1, @id_task, @nik, 'CREATE_TASK',
       CONCAT('Membuat tugas baru (seed riwayat ', @pj, '): ', 'Sistem akses berbasis token + kirim tautan lewat email'),
       '2026-09-18 17:00:00'
FROM pm_tasks WHERE id_task = @id_task AND id_project = @project1;


-- ---------------------------------------------------------------------
-- 8 | 2026-09-18 | Template email akses yang nyaman di klien mobile | Selesai
-- ---------------------------------------------------------------------
SET @urutan = @urutan + 1;
INSERT INTO pm_tasks
(id_project, judul, deskripsi, status, deadline, urutan, dibuat_oleh,
 dibuat_pada, tgl_diprogress, tgl_selesai, diperbarui_pada)
SELECT @project1, 'Template email akses yang nyaman di klien mobile',
       'Menulis ulang template email akses memakai tata letak berbasis tabel dan gaya inline agar tampil rapi di klien email mobile, termasuk target sentuh berukuran memadai dan teks preheader tersembunyi.',
       'Selesai', '2026-09-18', @urutan, @nik,
       '2026-09-18 17:00:00', '2026-09-18 17:00:00', '2026-09-18 18:00:00', '2026-09-18 18:00:00'
FROM pm_projects WHERE id_project = @project1;
SET @id_task = LAST_INSERT_ID();
INSERT INTO pm_task_assignees (id_task, nik)
SELECT @id_task, @nik FROM pm_tasks WHERE id_task = @id_task AND id_project = @project1;
INSERT INTO pm_activity_logs (id_project, id_task, nik, aksi, keterangan, dibuat_pada)
SELECT @project1, @id_task, @nik, 'CREATE_TASK',
       CONCAT('Membuat tugas baru (seed riwayat ', @pj, '): ', 'Template email akses yang nyaman di klien mobile'),
       '2026-09-18 17:00:00'
FROM pm_tasks WHERE id_task = @id_task AND id_project = @project1;


-- ---------------------------------------------------------------------
-- 9 | 2026-09-18 | Halaman histori & statistik pendaftaran | Selesai
-- ---------------------------------------------------------------------
SET @urutan = @urutan + 1;
INSERT INTO pm_tasks
(id_project, judul, deskripsi, status, deadline, urutan, dibuat_oleh,
 dibuat_pada, tgl_diprogress, tgl_selesai, diperbarui_pada)
SELECT @project1, 'Halaman histori & statistik pendaftaran',
       'Membuat halaman histori pendaftaran beserta service agregat statistik untuk menampilkan ringkasan angka pendaftaran pada modul 2026.',
       'Selesai', '2026-09-18', @urutan, @nik,
       '2026-09-18 17:00:00', '2026-09-18 17:00:00', '2026-09-18 18:00:00', '2026-09-18 18:00:00'
FROM pm_projects WHERE id_project = @project1;
SET @id_task = LAST_INSERT_ID();
INSERT INTO pm_task_assignees (id_task, nik)
SELECT @id_task, @nik FROM pm_tasks WHERE id_task = @id_task AND id_project = @project1;
INSERT INTO pm_activity_logs (id_project, id_task, nik, aksi, keterangan, dibuat_pada)
SELECT @project1, @id_task, @nik, 'CREATE_TASK',
       CONCAT('Membuat tugas baru (seed riwayat ', @pj, '): ', 'Halaman histori & statistik pendaftaran'),
       '2026-09-18 17:00:00'
FROM pm_tasks WHERE id_task = @id_task AND id_project = @project1;


-- ---------------------------------------------------------------------
-- 10 | 2026-09-18 | Generator QR code peserta | Selesai
-- ---------------------------------------------------------------------
SET @urutan = @urutan + 1;
INSERT INTO pm_tasks
(id_project, judul, deskripsi, status, deadline, urutan, dibuat_oleh,
 dibuat_pada, tgl_diprogress, tgl_selesai, diperbarui_pada)
SELECT @project1, 'Generator QR code peserta',
       'Membuat service pembuat QR code untuk keperluan tiket dan kartu peserta pada modul 2026.',
       'Selesai', '2026-09-18', @urutan, @nik,
       '2026-09-18 17:00:00', '2026-09-18 17:00:00', '2026-09-18 18:00:00', '2026-09-18 18:00:00'
FROM pm_projects WHERE id_project = @project1;
SET @id_task = LAST_INSERT_ID();
INSERT INTO pm_task_assignees (id_task, nik)
SELECT @id_task, @nik FROM pm_tasks WHERE id_task = @id_task AND id_project = @project1;
INSERT INTO pm_activity_logs (id_project, id_task, nik, aksi, keterangan, dibuat_pada)
SELECT @project1, @id_task, @nik, 'CREATE_TASK',
       CONCAT('Membuat tugas baru (seed riwayat ', @pj, '): ', 'Generator QR code peserta'),
       '2026-09-18 17:00:00'
FROM pm_tasks WHERE id_task = @id_task AND id_project = @project1;


-- ---------------------------------------------------------------------
-- 11 | 2026-09-18 | FAQ sebagai view composer | Selesai
-- ---------------------------------------------------------------------
SET @urutan = @urutan + 1;
INSERT INTO pm_tasks
(id_project, judul, deskripsi, status, deadline, urutan, dibuat_oleh,
 dibuat_pada, tgl_diprogress, tgl_selesai, diperbarui_pada)
SELECT @project1, 'FAQ sebagai view composer',
       'Memindahkan konten FAQ ke sebuah view composer agar isinya dapat dipakai ulang lintas halaman modul 2026 tanpa duplikasi kode.',
       'Selesai', '2026-09-18', @urutan, @nik,
       '2026-09-18 17:00:00', '2026-09-18 17:00:00', '2026-09-18 18:00:00', '2026-09-18 18:00:00'
FROM pm_projects WHERE id_project = @project1;
SET @id_task = LAST_INSERT_ID();
INSERT INTO pm_task_assignees (id_task, nik)
SELECT @id_task, @nik FROM pm_tasks WHERE id_task = @id_task AND id_project = @project1;
INSERT INTO pm_activity_logs (id_project, id_task, nik, aksi, keterangan, dibuat_pada)
SELECT @project1, @id_task, @nik, 'CREATE_TASK',
       CONCAT('Membuat tugas baru (seed riwayat ', @pj, '): ', 'FAQ sebagai view composer'),
       '2026-09-18 17:00:00'
FROM pm_tasks WHERE id_task = @id_task AND id_project = @project1;


-- ---------------------------------------------------------------------
-- 12 | 2026-09-18 | Konfigurasi deploy SFTP | Selesai
-- ---------------------------------------------------------------------
SET @urutan = @urutan + 1;
INSERT INTO pm_tasks
(id_project, judul, deskripsi, status, deadline, urutan, dibuat_oleh,
 dibuat_pada, tgl_diprogress, tgl_selesai, diperbarui_pada)
SELECT @project1, 'Konfigurasi deploy SFTP',
       'Menyiapkan konfigurasi SFTP untuk kebutuhan unggah berkas ke server staging.',
       'Selesai', '2026-09-18', @urutan, @nik,
       '2026-09-18 17:00:00', '2026-09-18 17:00:00', '2026-09-18 18:00:00', '2026-09-18 18:00:00'
FROM pm_projects WHERE id_project = @project1;
SET @id_task = LAST_INSERT_ID();
INSERT INTO pm_task_assignees (id_task, nik)
SELECT @id_task, @nik FROM pm_tasks WHERE id_task = @id_task AND id_project = @project1;
INSERT INTO pm_activity_logs (id_project, id_task, nik, aksi, keterangan, dibuat_pada)
SELECT @project1, @id_task, @nik, 'CREATE_TASK',
       CONCAT('Membuat tugas baru (seed riwayat ', @pj, '): ', 'Konfigurasi deploy SFTP'),
       '2026-09-18 17:00:00'
FROM pm_tasks WHERE id_task = @id_task AND id_project = @project1;


-- ---------------------------------------------------------------------
-- 13 | 2026-09-21 | Format nomor registrasi + verifikasi email pemilik | On Progress
-- ---------------------------------------------------------------------
SET @urutan = @urutan + 1;
INSERT INTO pm_tasks
(id_project, judul, deskripsi, status, deadline, urutan, dibuat_oleh,
 dibuat_pada, tgl_diprogress, tgl_selesai, diperbarui_pada)
SELECT @project1, 'Format nomor registrasi + verifikasi email pemilik',
       'Menerapkan format nomor registrasi yang memuat kategori, kode sekolah, tanggal, dan urutan, serta menambahkan verifikasi email pada alur akses supaya data pendaftar tidak dapat dibuka hanya dengan menebak nomor urut. Penyesuaian alur masih berjalan dan belum seluruh skenario uji terlewati.',
       'On Progress', '2026-09-21', @urutan, @nik,
       '2026-09-21 17:00:00', '2026-09-21 17:00:00', NULL, '2026-09-21 17:00:00'
FROM pm_projects WHERE id_project = @project1;
SET @id_task = LAST_INSERT_ID();
INSERT INTO pm_task_assignees (id_task, nik)
SELECT @id_task, @nik FROM pm_tasks WHERE id_task = @id_task AND id_project = @project1;
INSERT INTO pm_activity_logs (id_project, id_task, nik, aksi, keterangan, dibuat_pada)
SELECT @project1, @id_task, @nik, 'CREATE_TASK',
       CONCAT('Membuat tugas baru (seed riwayat ', @pj, '): ', 'Format nomor registrasi + verifikasi email pemilik'),
       '2026-09-21 17:00:00'
FROM pm_tasks WHERE id_task = @id_task AND id_project = @project1;


-- ---------------------------------------------------------------------
-- 14 | 2026-09-21 | Halaman cek dua jalur (nomor pendaftaran atau email) | On Progress
-- ---------------------------------------------------------------------
SET @urutan = @urutan + 1;
INSERT INTO pm_tasks
(id_project, judul, deskripsi, status, deadline, urutan, dibuat_oleh,
 dibuat_pada, tgl_diprogress, tgl_selesai, diperbarui_pada)
SELECT @project1, 'Halaman cek dua jalur (nomor pendaftaran atau email)',
       'Mengubah halaman cek agar menerima nomor pendaftaran maupun email, termasuk mengirimkan daftar nomor dan tautannya lewat email bila pengguna hanya mengisi email. Masih dalam tahap penyempurnaan, terutama pada penanganan masukan yang tidak cocok.',
       'On Progress', '2026-09-21', @urutan, @nik,
       '2026-09-21 17:00:00', '2026-09-21 17:00:00', NULL, '2026-09-21 17:00:00'
FROM pm_projects WHERE id_project = @project1;
SET @id_task = LAST_INSERT_ID();
INSERT INTO pm_task_assignees (id_task, nik)
SELECT @id_task, @nik FROM pm_tasks WHERE id_task = @id_task AND id_project = @project1;
INSERT INTO pm_activity_logs (id_project, id_task, nik, aksi, keterangan, dibuat_pada)
SELECT @project1, @id_task, @nik, 'CREATE_TASK',
       CONCAT('Membuat tugas baru (seed riwayat ', @pj, '): ', 'Halaman cek dua jalur (nomor pendaftaran atau email)'),
       '2026-09-21 17:00:00'
FROM pm_tasks WHERE id_task = @id_task AND id_project = @project1;


-- ---------------------------------------------------------------------
-- 15 | 2026-09-21 | Service lokasi & kelas peserta | On Progress
-- ---------------------------------------------------------------------
SET @urutan = @urutan + 1;
INSERT INTO pm_tasks
(id_project, judul, deskripsi, status, deadline, urutan, dibuat_oleh,
 dibuat_pada, tgl_diprogress, tgl_selesai, diperbarui_pada)
SELECT @project1, 'Service lokasi & kelas peserta',
       'Menambahkan service pendataan lokasi dan pemetaan kelas peserta untuk kebutuhan validasi saat pendaftaran. Penyesuaian aturan pemetaan kelas masih berlangsung.',
       'On Progress', '2026-09-21', @urutan, @nik,
       '2026-09-21 17:00:00', '2026-09-21 17:00:00', NULL, '2026-09-21 17:00:00'
FROM pm_projects WHERE id_project = @project1;
SET @id_task = LAST_INSERT_ID();
INSERT INTO pm_task_assignees (id_task, nik)
SELECT @id_task, @nik FROM pm_tasks WHERE id_task = @id_task AND id_project = @project1;
INSERT INTO pm_activity_logs (id_project, id_task, nik, aksi, keterangan, dibuat_pada)
SELECT @project1, @id_task, @nik, 'CREATE_TASK',
       CONCAT('Membuat tugas baru (seed riwayat ', @pj, '): ', 'Service lokasi & kelas peserta'),
       '2026-09-21 17:00:00'
FROM pm_tasks WHERE id_task = @id_task AND id_project = @project1;


-- ---------------------------------------------------------------------
-- 16 | 2026-09-21 | Perbaikan CSS halaman pembayaran | On Progress
-- ---------------------------------------------------------------------
SET @urutan = @urutan + 1;
INSERT INTO pm_tasks
(id_project, judul, deskripsi, status, deadline, urutan, dibuat_oleh,
 dibuat_pada, tgl_diprogress, tgl_selesai, diperbarui_pada)
SELECT @project1, 'Perbaikan CSS halaman pembayaran',
       'Memperbaiki tombol yang tampak tanpa warna, bilah lengket yang melebar keluar kolom, serta modal yang terlalu lebar. Akar masalahnya adalah variabel CSS yang dipasang pada wadah halaman sehingga tidak terbaca oleh elemen position:fixed yang menjadi saudaranya. Perbaikan sudah diterapkan, namun pemeriksaan akhir belum tuntas.',
       'On Progress', '2026-09-21', @urutan, @nik,
       '2026-09-21 17:00:00', '2026-09-21 17:00:00', NULL, '2026-09-21 17:00:00'
FROM pm_projects WHERE id_project = @project1;
SET @id_task = LAST_INSERT_ID();
INSERT INTO pm_task_assignees (id_task, nik)
SELECT @id_task, @nik FROM pm_tasks WHERE id_task = @id_task AND id_project = @project1;
INSERT INTO pm_activity_logs (id_project, id_task, nik, aksi, keterangan, dibuat_pada)
SELECT @project1, @id_task, @nik, 'CREATE_TASK',
       CONCAT('Membuat tugas baru (seed riwayat ', @pj, '): ', 'Perbaikan CSS halaman pembayaran'),
       '2026-09-21 17:00:00'
FROM pm_tasks WHERE id_task = @id_task AND id_project = @project1;


-- ---------------------------------------------------------------------
-- 17 | 2026-09-21 | Bilah tombol konfirmasi muncul saat digulir | On Progress
-- ---------------------------------------------------------------------
SET @urutan = @urutan + 1;
INSERT INTO pm_tasks
(id_project, judul, deskripsi, status, deadline, urutan, dibuat_oleh,
 dibuat_pada, tgl_diprogress, tgl_selesai, diperbarui_pada)
SELECT @project1, 'Bilah tombol konfirmasi muncul saat digulir',
       'Mengubah bilah tombol konfirmasi pembayaran agar muncul hanya setelah halaman digulir, dengan pengecualian tetap tampil bila halaman tidak dapat digulir supaya tombolnya tidak hilang. Hasil pengukuran pada peramban headless masih saling bertentangan, dan pengujian di perangkat seluler sungguhan belum dilakukan, sehingga bagian ini masih menunggu penyelesaian.',
       'On Progress', '2026-09-21', @urutan, @nik,
       '2026-09-21 17:00:00', '2026-09-21 17:00:00', NULL, '2026-09-21 17:00:00'
FROM pm_projects WHERE id_project = @project1;
SET @id_task = LAST_INSERT_ID();
INSERT INTO pm_task_assignees (id_task, nik)
SELECT @id_task, @nik FROM pm_tasks WHERE id_task = @id_task AND id_project = @project1;
INSERT INTO pm_activity_logs (id_project, id_task, nik, aksi, keterangan, dibuat_pada)
SELECT @project1, @id_task, @nik, 'CREATE_TASK',
       CONCAT('Membuat tugas baru (seed riwayat ', @pj, '): ', 'Bilah tombol konfirmasi muncul saat digulir'),
       '2026-09-21 17:00:00'
FROM pm_tasks WHERE id_task = @id_task AND id_project = @project1;


-- ---------------------------------------------------------------------
-- 18 | 2026-09-21 | SweetAlert2 untuk dialog konfirmasi | On Progress
-- ---------------------------------------------------------------------
SET @urutan = @urutan + 1;
INSERT INTO pm_tasks
(id_project, judul, deskripsi, status, deadline, urutan, dibuat_oleh,
 dibuat_pada, tgl_diprogress, tgl_selesai, diperbarui_pada)
SELECT @project1, 'SweetAlert2 untuk dialog konfirmasi',
       'Mengganti dialog konfirmasi bawaan peramban dengan SweetAlert2, disertai fallback ke dialog bawaan bila pustaka gagal dimuat. Penyesuaian tampilan pada beberapa titik masih berlangsung.',
       'On Progress', '2026-09-21', @urutan, @nik,
       '2026-09-21 17:00:00', '2026-09-21 17:00:00', NULL, '2026-09-21 17:00:00'
FROM pm_projects WHERE id_project = @project1;
SET @id_task = LAST_INSERT_ID();
INSERT INTO pm_task_assignees (id_task, nik)
SELECT @id_task, @nik FROM pm_tasks WHERE id_task = @id_task AND id_project = @project1;
INSERT INTO pm_activity_logs (id_project, id_task, nik, aksi, keterangan, dibuat_pada)
SELECT @project1, @id_task, @nik, 'CREATE_TASK',
       CONCAT('Membuat tugas baru (seed riwayat ', @pj, '): ', 'SweetAlert2 untuk dialog konfirmasi'),
       '2026-09-21 17:00:00'
FROM pm_tasks WHERE id_task = @id_task AND id_project = @project1;


-- =====================================================================
--  PEMERIKSA HASIL (jalankan setelah apply — harapan: 18 / 18 / 18)
-- =====================================================================
--   SELECT
--     (SELECT COUNT(*) FROM pm_tasks          WHERE id_project = @project1) AS tasks,
--     (SELECT COUNT(*) FROM pm_task_assignees WHERE id_task IN
--        (SELECT id_task FROM pm_tasks WHERE id_project = @project1))       AS assignees,
--     (SELECT COUNT(*) FROM pm_activity_logs  WHERE id_project = @project1) AS logs,
--     (SELECT COUNT(*) FROM pm_tasks WHERE id_project = @project1
--        AND status = 'Selesai'     AND tgl_selesai IS NOT NULL)            AS selesai_ok,
--     (SELECT COUNT(*) FROM pm_tasks WHERE id_project = @project1
--        AND status = 'On Progress' AND tgl_selesai IS NULL)                AS onprogress_ok;
--
--  PEMERIKSA DUPLIKAT (jalankan SEBELUM apply — harapan: 0)
--   SELECT COUNT(*) FROM pm_tasks
--    WHERE id_project = 46
--      AND dibuat_pada BETWEEN '2026-09-17 00:00:00' AND '2026-09-21 23:59:59';
--
--  PEMBERSIH (hanya kalau file ini sudah terlanjur dijalankan)
--    DELETE FROM pm_activity_logs WHERE id_log BETWEEN <awal> AND <akhir>;
--    DELETE FROM pm_task_assignees WHERE id_task IN
--      (SELECT id_task FROM pm_tasks WHERE id_project = 46 AND dibuat_oleh = 'Y20250710727');
--    DELETE FROM pm_tasks WHERE id_project = 46 AND dibuat_oleh = 'Y20250710727';
-- =====================================================================
