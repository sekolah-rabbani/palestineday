# __sql_pld_2026

SQL mentah untuk **Palestine Day 2026 — Rekor MURI Macrame Bernuansa Palestina**.

Folder ini **bukan** migrasi Laravel. File di sini **tidak dijalankan otomatis** oleh
`php artisan migrate` — memang sengaja begitu, karena seluruh skema event di project
ini dikelola manual di database live.

## Target database

**`sekolah_db`** — yaitu koneksi `mysql_secondary` di `config/database.php`.

> ⚠️ **Bukan** `u2989710_sdr` (koneksi `mysql` default).

Kalau DDL dijalankan ke database yang salah, tabelnya memang terbentuk tapi
model Eloquent tidak akan pernah membacanya — dan gejalanya menyesatkan, muncul
sebagai "model mengembalikan kosong", bukan error koneksi.

## Urutan eksekusi

| # | File | Isi |
|---|------|-----|
| 1 | `01_create_pl_2026_pendaftaran.sql` | Tabel header — satu baris per pendaftar |
| 2 | `02_create_pl_2026_peserta.sql` | Tabel detail — banyak peserta per pendaftaran (ada FK, jalankan setelah 01) |
| 3 | `03_create_pl_2026_akses.sql` | Tautan akses email — satu baris per email |
| 4 | `99_drop_pl_2026_tables.sql` | **Rollback.** Hapus seluruh tabel `pl_2026_*` — tiga di atas, ditambah `pl_2026_pengaturan` dan `pl_2026_kit_scan` dari berkas penyesuaian |

File `01_`, `02_`, `03_` idempotent (`CREATE TABLE IF NOT EXISTS`), jadi aman
dijalankan ulang kalau eksekusi sebelumnya gagal di tengah.

## Penyesuaian (berkas `__pld2026_barulagi_*`)

Berkas di bawah ini bukan pembuatan tabel awal — isinya penyesuaian yang
dijalankan **setelah** `01_`–`03_` sudah ada dan sudah berisi data. Semuanya
idempotent dan **tidak ada yang destruktif**.

Karena tabelnya sudah berisi pendaftar sungguhan, berkas-berkas ini bekerja
secara **penambahan**: menambah kolom atau tabel, dan memberi nilai bawaan pada
baris yang sudah ada. Tidak ada yang menghapus data pendaftar.

Dua di antaranya memang menyentuh struktur yang sudah ada, dan itu disebut
terang-terangan supaya tidak mengejutkan:

- `_03_` memindahkan unique key `uq_pl2026_total_harian` ke bentuk baru. Index
  lama **memang dibuang** — tetapi penggantinya dipasang lebih dulu, sehingga
  tidak pernah ada saat di mana tabelnya tidak terlindungi.
- `_04_` me-`MODIFY` ENUM `status_bayar` untuk menambah satu nilai. `MODIFY`
  menulis ulang definisi kolomnya, jadi `NOT NULL` dan `DEFAULT` disebut ulang
  persis seperti aslinya.

| # | File | Isi |
|---|------|-----|
| 5 | `__pld2026_barulagi_01_tipe_pendaftaran.sql` | Menambah `tipe_pendaftaran`, `ots_by`, `ots_at` + index. Baris lama otomatis jadi `online` |
| 6 | `__pld2026_barulagi_02_pengaturan.sql` | Membuat `pl_2026_pengaturan` — nilai yang bisa diubah panitia, dengan `config/pld2026.php` tetap jadi nilai bawaan |
| 7 | `__pld2026_barulagi_03_kunci_unik_online.sql` | Kolom generated `total_kunci_unik`; unique key pindah ke `(tgl_daftar, total_kunci_unik)` sehingga hanya berlaku untuk jalur online |
| 8 | `__pld2026_barulagi_04_kit_scan.sql` | Menambah nilai ENUM `terverifikasi_ots`; membuat `pl_2026_kit_scan` |
| 9 | `__pld2026_barulagi_05_notif_ulang_log.sql` | Membuat `pl_2026_notif_ulang_log` — riwayat pengiriman email |
| 10 | `__pld2026_barulagi_06_gerbang.sql` | Menambah tiga baris gerbang pembukaan ke `pl_2026_pengaturan` (butuh `_02_` lebih dulu) |
| 11 | `__pld2026_barulagi_07_is_minus.sql` | Kolom `is_minus` + index — penanda baris yang kurang bayar saat verifikasi |
| 12 | `__pld2026_barulagi_08_verifikasi_log.sql` | Membuat `pl_2026_verifikasi_log` — riwayat verifikasi & pembatalan, dipakai `POST /api/pld2026/batal-verifikasi` |

> ⚠️ Sampai `_07_` ditambahkan, tabel di atas hanya memuat `_01_` sampai `_04_`
> sementara berkas `_05_` dan `_06_` sudah ada di folder ini tanpa pernah
> tercatat. Keduanya kini ikut terdaftar. Siapa pun yang membangun ulang
> database dari folder ini harus menjalankan **seluruh** barisnya, bukan hanya
> yang tercatat paling lama.

### Mengapa dua berkas terakhir tidak dinamai `02_` dan `03_`

Nomor `_02_` sudah dipakai `__pld2026_barulagi_02_pengaturan.sql`. Nomor di sini
menunjukkan **urutan menjalankan**, bukan urutan penulisan — jadi berkas baru
selalu memakai nomor berikutnya yang belum terpakai, walau rencananya disusun
belakangan.

### Berkas `_04_`, `_05_`, dan `_07_` akan melaporkan "lewati" di server yang sudah jalan

Itu memang hasil yang benar, bukan tanda gagal. Ketiganya menuliskan struktur
yang sudah lama ada di `sekolah_db` — dibuat langsung lewat phpMyAdmin saat
fiturnya masih dirancang, sebelum ada berkasnya di repo: nilai ENUM
`terverifikasi_ots` dan tabel `pl_2026_kit_scan` (`_04_`), tabel
`pl_2026_notif_ulang_log` (`_05_`), dan kolom `is_minus` (`_07_`).

Akibatnya repo dan database tidak sepakat: siapa pun yang membangun ulang
database dari folder ini akan mendapat struktur yang **beda** dari yang berjalan
sekarang, dan bedanya muncul sebagai bug, bukan sebagai pesan yang jelas.

Ketiganya menuliskan strukturnya apa adanya, tanpa mengubah apa pun di server
yang sudah punya. Itu berlaku juga untuk `_07_`: definisi kolom `is_minus`
disalin persis dari yang berjalan — termasuk sifatnya yang boleh `NULL`, tidak
diperketat menjadi `NOT NULL`. Yang benar-benar baru di `_07_` hanya index-nya.
Gunanya baru terasa di database yang dibangun ulang — dan di situlah ia
mencegah bug tadi.

> ⚠️ **`__pld2026_barulagi_02_pengaturan.sql` JANGAN dijalankan lewat `99_`.**
> Urutannya: rollback (`99_`) menghapus `pl_2026_pengaturan` sekaligus, supaya
> menjalankan ulang `01_`–`03_` benar-benar mengembalikan aplikasi ke keadaan
> awal. Kalau tabel pengaturan tertinggal, aplikasi akan terus membacanya
> padahal config dianggap sebagai sumber yang seharusnya dipakai — dan tidak
> ada galat yang muncul untuk memberi tahu.

Catatan soal `batas_pendaftaran` di tabel pengaturan: **mengosongkan** kolom
`nilai` berarti membuka pendaftaran tanpa batas waktu. Itu berbeda artinya dari
menghapus barisnya, yang berarti kembali ke batas bawaan di
`config/pld2026.php`.

`99_` **destruktif** — jangan dijalankan kecuali memang mau menghapus semua data 2026.

> ⚠️ **Tabel `pl_2026_*` SUDAH PERNAH DIBUAT di `sekolah_db` dalam bentuk Fase 1.**
> `CREATE TABLE IF NOT EXISTS` tidak akan mengubah tabel yang sudah ada, jadi
> bentuk lama itu akan tetap terpakai dan modul pendaftaran **akan gagal INSERT**
> di atasnya.
>
> Jalankan **`99_` lebih dulu, baru `01_`/`02_`/`03_`**. Aman selama
> `pl_2026_pendaftaran` dan `pl_2026_peserta` masih 0 baris — cek dulu:
>
> ```sql
> SELECT COUNT(*) FROM pl_2026_pendaftaran;
> SELECT COUNT(*) FROM pl_2026_peserta;
> ```
>
> **Jangan** jalankan `99_` kalau salah satunya sudah berisi data pendaftar
> sungguhan. Kalau itu terjadi, hubungi dulu — perlu file ALTER tersendiri,
> bukan drop.

## Cara menjalankan

Dari root project:

```bash
mysql -h <DB_SECONDARY_HOST> -P <DB_SECONDARY_PORT> -u <DB_SECONDARY_USERNAME> -p sekolah_db < __sql_pld_2026/01_create_pl_2026_pendaftaran.sql
mysql -h <DB_SECONDARY_HOST> -P <DB_SECONDARY_PORT> -u <DB_SECONDARY_USERNAME> -p sekolah_db < __sql_pld_2026/02_create_pl_2026_peserta.sql
mysql -h <DB_SECONDARY_HOST> -P <DB_SECONDARY_PORT> -u <DB_SECONDARY_USERNAME> -p sekolah_db < __sql_pld_2026/03_create_pl_2026_akses.sql
```

Kredensialnya ada di `.env` pada `DB_SECONDARY_HOST` / `DB_SECONDARY_PORT` /
`DB_SECONDARY_USERNAME` / `DB_SECONDARY_PASSWORD`. Setiap file juga sudah diawali
`USE sekolah_db;`, jadi menyebut nama database di baris perintah maupun tidak,
hasilnya sama.

> **Periksa dulu `.env` menunjuk ke mana.** Berkas ini pernah menunjuk ke server
> live lewat VPN, dan sekarang menunjuk ke MySQL lokal. Pastikan arahnya memang
> yang Anda maksud — semua tulis DB modul 2026 mengikuti `.env`, bukan nilai
> yang ditulis di sini.

## Setelah dijalankan

Verifikasi bahwa model sudah menunjuk ke tabel yang benar (read-only):

```bash
php artisan tinker --execute="App\Models\Pld2026Pendaftaran::count(); App\Models\Pld2026Peserta::count(); App\Models\Pld2026Akses::count();"
```

Ketiganya harus mengembalikan `0`, bukan error "table doesn't exist".

> Di mesin ini `php` yang ada di PATH adalah 7.4, sedangkan project menuntut >= 8.1.
> Kalau muncul *"Composer detected issues in your platform"*, panggil PHP 8.1
> langsung: `C:\laragon\bin\php\php-8.1.10-Win32-vs16-x64\php artisan ...`
> (lebih baik lagi: arahkan Laragon ke PHP 8.1).

## Catatan

- **Tanpa foreign key ke tabel 2025.** Modul 2026 terisolasi sampai level skema,
  jadi data `pl_*` milik Palestine Day 2025 aman kalau nanti diarsipkan atau dihapus.
- `created_at` / `updated_at` sengaja `NULL DEFAULT NULL` tanpa
  `DEFAULT CURRENT_TIMESTAMP` karena Eloquent menulisnya sendiri, sama seperti
  yang diharapkan model-model 2025.
- **Proteksi nominal kembar sekarang hanya berlaku untuk jalur online.**
  Index `uq_pl2026_total_harian` **sudah dihapus** oleh `_03_` dan digantikan
  `uq_pl2026_total_harian_online` pada `(tgl_daftar, total_kunci_unik)` — sebuah
  kolom generated yang bernilai `total_pembayaran` untuk baris online dan `NULL`
  untuk baris on-the-spot. MySQL mengizinkan `NULL` berulang di unique key, jadi
  baris OTS tidak pernah bertabrakan sementara proteksi online tetap utuh.

  **Jangan menghidupkan kembali index lama.** Ia bukan lagi jaring pengaman,
  melainkan penghalang: jalur on-the-spot sengaja mengunci tiga digit terakhir
  nominal ke kode unit (050–055), sehingga setiap pendaftar dari unit yang sama
  dengan biaya pokok yang sama **wajib** menghasilkan total yang identik. Dengan
  index lama, pendaftar kedua di antrean itu ditolak database di depan meja.
  Uraian lengkapnya ada di berkas `_03_`.

  Konsekuensinya: **nominal kembar di jalur OTS tidak bisa lagi dideteksi
  database.** Rekonsiliasinya mengandalkan `nominal_dibayar` + `catatan_bayar`
  yang diisi panitia di meja, plus `ots_by`. Query siap pakainya ada di bagian
  akhir `_03_`.
- **Kurang bayar sekarang ditandai `is_minus`, bukan hanya tersirat.**
  `Pld2026VerifikasiController` membandingkan `nominal_dibayar` dengan
  `total_pembayaran` sebelum mencatat donasi. Selisih lebih ikut dicatat
  sebagai donasi; selisih kurang diserap `kode_unik` lebih dulu, dan selama
  masih terserap semuanya berjalan seperti biasa.

  Yang **tidak** terserap membalikkan `status_bayar` ke `menunggu_verifikasi`
  (online) atau `terverifikasi_ots` (on-the-spot), mengisi `is_minus = 1`, dan
  tidak mencatat donasi maupun mengirim email sama sekali.

  Jadi daftar kerja panitia untuk kasus ini **tidak lagi** query selisih
  manual seperti di akhir `_03_` — cukup menyaring `is_minus = 1` (index
  `ix_pl2026_is_minus` ada untuk itu, dan query siap pakainya ada di bagian
  akhir `_07_`). Query `_03_` tetap berguna untuk hal yang berbeda: menemukan
  baris **lama** yang telanjur tercatat sebelum aturan ini berlaku.

  `is_minus` **tidak pernah dikembalikan ke 0** oleh aplikasi. Ia catatan
  fakta bahwa baris itu pernah kurang bayar — bukan daftar kerja.
- `nominal_donasi` **wajib di jalur online** (minimal 1), tetapi **opsional di
  jalur on-the-spot** — di lokasi acara ada pendaftar yang memang hanya membayar
  biaya pendaftaran. `kontribusi_operasional` **opsional** di kedua jalur.
  Semuanya ditegakkan di validasi controller, bukan di skema.

  Dua konsekuensinya, keduanya di `Pld2026VerifikasiController::catatDonasi()`:

  - Baris yang angka donasinya nol tidak dicatat ke `tbl_daftar_donasi`. Satu
    pun yang berisi sudah cukup — dan pendaftar QRIS tanpa donasi memang masih
    punya `kode_unik` (ujung unitnya). Angka yang diperiksa **hasil
    perhitungan**, bukan kedua kolom mentahnya: kode unik yang terserap habis
    oleh kurang bayar juga berujung nol, dan itu sebab yang berbeda.
  - Di `_sdr`, `nominal_donasi` dan `kode_unik` **disatukan** menjadi satu
    angka: `nominal` dan `amount_received` di `tbl_daftar_donasi` sama-sama
    berisi donasi + kode unik, dengan `total_fee` 0. Pemisahan keduanya hanya
    berlaku di `sekolah_db`; di `_sdr` tidak ada gunanya, karena yang dicatat di
    sana cuma berapa yang masuk sebagai donasi. `Pld2026Statistik` tetap
    menjumlahkan `nominal_donasi` saja, jadi angka donasi di landing page akan
    lebih kecil daripada jumlah di `_sdr` — selisihnya adalah kode unik.

    Sejak aturan kurang bayar berlaku, angka itu **disesuaikan lagi** dengan
    uang yang benar-benar masuk sebelum dicatat — kelebihan bayar ikut
    menyumbang, kekurangan menyerap kode uniknya. Jadi `nominal` di
    `tbl_daftar_donasi` bukan lagi selalu `nominal_donasi + kode_unik` yang
    mentah; yang menjamin keduanya cocok adalah `nominal_dibayar` yang sama
    dengan `total_pembayaran`.
- **Tiga angka pembukuan disimpan sekaligus** di `pl_2026_pendaftaran`, dengan
  hubungan yang harus selalu tepat:
  `total_pembayaran = total_tanpa_kode_unik + kode_unik`.
  Ketiganya sengaja tidak diturunkan saat dibaca, supaya panitia bisa mencocokkan
  mutasi bank tanpa menghitung ulang dan nominal yang sudah disetujui pendaftar
  tidak berubah kalau tarif di `config/pld2026.php` diperbarui nanti.
  View memverifikasi ulang hubungan ini (`angka_pembayaran['pas']`) dan berhenti
  menampilkan instruksi bayar kalau tidak cocok.
- **`kode_unik` bukan tiga digit terakhir `total_pembayaran`**, dan memang tidak
  bisa keduanya sekaligus: `kode = total - total_tanpa_kode_unik` dan
  `kode = total % 1000` hanya setara kalau `total_tanpa_kode_unik` kelipatan
  1000 — tidak terpenuhi begitu donasi bernilai ganjil, misalnya donasi Rp 1.
  Yang dipakai adalah hubungan yang bisa dijumlahkan pembaca. Uraian lengkapnya
  ada di `app/Services/Pld2026KodeUnik.php`. **Yang menjamin keunikan tetap
  `total_pembayaran`, bukan `kode_unik`** — dan sejak `_03_`, jaminan itu
  berlaku untuk baris online saja.

  Untuk jalur on-the-spot, `kode_unik` justru **bukan** pencocok per-pendaftar:
  semua pembayar dari unit yang sama berujung sama. Yang membedakan mereka
  hanya unitnya, dan memang itu gunanya.
- `pl_2026_peserta.no_peserta` lebarnya **VARCHAR(40)**, bukan 20. Nilainya
  dibentuk dari `id_pendaftaran` (22 karakter) ditambah `-01`, jadi 25 karakter;
  pada lebar 20 INSERT peserta pertama langsung ditolak MySQL.
- **Format `id_pendaftaran`: `PLD26` + `IN`/`EXT` + kode sekolah + `YYYYMMDD` +
  urutan 4 digit** — contoh `PLD26INARC202609170001`. Kode sekolah diambil dari
  `m_lokasi_sekolah.kode_sekolah` milik unit yang dipilih (`mst_lokasi_sub.id_lokasi`),
  jadi dua sekolah di kota yang sama bernomor beda. Urutannya berjalan
  sendiri per kombinasi kategori + sekolah + tanggal, mulai dari `0001`.
  Karenanya **nomor ini berurutan dan mudah ditebak** — jangan pernah memakainya
  sendirian sebagai kunci akses; halaman pembayaran selalu meminta email
  pasangannya (`/pendaftaran/{id}/{email}`).
- Kolom `unit` adalah **FK lunak** ke `mst_lokasi_sub.id` — sengaja tanpa
  constraint, karena `mst_lokasi_sub` adalah tabel milik sekolah yang dipakai
  bersama dan tidak boleh ikut terkunci oleh modul event.
