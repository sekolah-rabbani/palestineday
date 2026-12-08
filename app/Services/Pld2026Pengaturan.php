<?php

namespace App\Services;

use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/*
|--------------------------------------------------------------------------
| Pengaturan Palestine Day 2026
|--------------------------------------------------------------------------
| Membaca nilai yang dulu hanya ada di config/pld2026.php — biaya pendaftaran,
| batas waktu, kontak panitia, info hari-H — dari tabel `pl_2026_pengaturan`,
| sehingga panitia bisa mengubahnya langsung lewat phpMyAdmin tanpa menyentuh
| kode dan tanpa deploy ulang.
|
| Tabelnya berbentuk kunci-nilai dengan metadata (grup, label, keterangan,
| urutan). Menambah pengaturan baru berarti menambah SATU BARIS, bukan
| mengubah skema — dan panel panitia nanti bisa membangun formulirnya sendiri
| hanya dari kolom grup/label/urutan itu.
|
|--------------------------------------------------------------------------
| KENAPA TIDAK ADA CACHE LINTAS-REQUEST
|--------------------------------------------------------------------------
| Ini keputusan yang disengaja, dan alasannya bukan soal performa.
|
| Panitia mengubah nilai LANGSUNG di phpMyAdmin. Mereka tidak punya akses
| terminal, jadi tidak ada cara bagi mereka menjalankan `php artisan
| cache:clear` setelah menyimpan. Cache lintas-request apa pun — berapa pun
| masa berlakunya — akan membuat nilai baru tidak terlihat sampai cache itu
| kedaluwarsa sendiri, dan gejalanya menyesatkan: seolah perubahan tidak
| tersimpan, padahal tersimpan.
|
| Sebagai gantinya dipakai memo PER-REQUEST (static di bawah). Satu request
| membaca pengaturan beberapa kali — layout, controller, view composer — dan
| semuanya dilayani satu query kecil. Request berikutnya membaca ulang, jadi
| perubahan selalu terlihat pada muat halaman berikutnya.
|
|--------------------------------------------------------------------------
| KALAU TABELNYA BELUM ADA
|--------------------------------------------------------------------------
| Seluruh pembacaan dibungkus try/catch dan jatuh ke config('pld2026.*').
| Jadi modul ini tetap berjalan normal sebelum berkas
| __pld2026_barulagi_02_pengaturan.sql dijalankan, dan tetap tampil — bukan
| error 500 — kalau suatu saat database-nya bermasalah.
|
| config/pld2026.php karena itu BUKAN sisa yang boleh dihapus: ia nilai
| bawaan sekaligus dokumentasi nilai awal.
*/
class Pld2026Pengaturan
{
    /** Tabelnya ikut koneksi mysql_secondary, sama seperti seluruh modul 2026. */
    private const KONEKSI = 'mysql_secondary';
    private const TABEL = 'pl_2026_pengaturan';

    /**
     * Memo per-request: kunci => nilai yang sudah dicast.
     *
     * @var array|null
     */
    private static $memo = null;

    /**
     * Apakah tabelnya sudah pernah gagal dibaca pada request ini.
     *
     * Disimpan supaya kegagalan yang sama tidak dicoba berulang kali — tanpa
     * ini, halaman yang membaca sepuluh pengaturan akan menulis sepuluh baris
     * log yang isinya sama.
     */
    private static $gagal = false;

    /**
     * Buang memo. Dipakai setelah set(), dan berguna di test.
     */
    public static function lupakan(): void
    {
        self::$memo = null;
        self::$gagal = false;
    }

    /**
     * Seluruh pengaturan, sudah dicast sesuai tipenya.
     *
     * @return array  kunci => nilai
     */
    public static function semua(): array
    {
        if (self::$memo !== null) {
            return self::$memo;
        }

        self::$memo = self::bacaTabel();

        return self::$memo;
    }

    /**
     * Satu nilai pengaturan.
     *
     * Mendukung dot-notation, jadi `ambil('hari_h.tanggal')` dan
     * `ambil('hari_h')` dua-duanya bekerja.
     *
     * Urutan pencariannya:
     *   1. baris di tabel pengaturan
     *   2. config('pld2026.*')
     *   3. $default dari pemanggil
     *
     * Baris yang SENGAJA dikosongkan panitia berhenti di langkah 1 dan
     * mengembalikan null/kosong — tidak jatuh ke config. Ini penting untuk
     * `batas_pendaftaran`: mengosongkannya berarti membuka pendaftaran tanpa
     * batas, dan itu justru akan gagal kalau nilainya kosong lalu dipungut
     * kembali dari config yang masih memuat tanggal lama.
     */
    public static function ambil(string $kunci, $default = null)
    {
        $pengaturan = self::semua();

        if (Arr::has($pengaturan, $kunci)) {
            return Arr::get($pengaturan, $kunci);
        }

        $config = config('pld2026', []);

        if (is_array($config) && Arr::has($config, $kunci)) {
            return Arr::get($config, $kunci);
        }

        return $default;
    }

    /**
     * Simpan satu nilai.
     *
     * Untuk panel panitia nanti dan untuk perbaikan darurat lewat tinker.
     * Tipe penyimpanannya mengikuti baris yang sudah ada; kalau barisnya belum
     * ada, dipakai 'string'.
     */
    public static function set(string $kunci, $nilai): void
    {
        $tipe = self::tipeBaris($kunci);

        try {
            DB::connection(self::KONEKSI)->table(self::TABEL)->updateOrInsert(
                ['kunci' => $kunci],
                [
                    'nilai' => self::keTeks($nilai, $tipe),
                    'updated_at' => now(),
                ]
            );
        } catch (\Throwable $e) {
            Log::error('PLD2026: gagal menyimpan pengaturan', [
                'kunci' => $kunci,
                'error' => $e->getMessage(),
            ]);

            return;
        }

        self::lupakan();
    }

    /**
     * Baris-baris lengkap dengan metadatanya, terurut menurut grup lalu urutan.
     *
     * Dipakai panel panitia nanti. Halaman pendaftar cukup memakai ambil().
     *
     * @return array  daftar baris: kunci, nilai, tipe, grup, label, keterangan, urutan
     */
    public static function daftar(): array
    {
        try {
            $baris = DB::connection(self::KONEKSI)->table(self::TABEL)
                ->orderBy('grup')
                ->orderBy('urutan')
                ->orderBy('kunci')
                ->get();
        } catch (\Throwable $e) {
            self::catatGagal($e);

            return [];
        }

        return $baris->map(function ($row) {
            return [
                'kunci' => $row->kunci,
                'nilai' => self::cast($row->nilai, $row->tipe),
                'nilai_mentah' => $row->nilai,
                'tipe' => $row->tipe,
                'grup' => $row->grup,
                'label' => $row->label,
                'keterangan' => $row->keterangan,
                'urutan' => (int) $row->urutan,
                'bisa_diubah' => (bool) $row->bisa_diubah,
            ];
        })->all();
    }

    /*
    |--------------------------------------------------------------------------
    | Pembacaan & casting
    |--------------------------------------------------------------------------
    */

    /**
     * @return array  kunci => nilai
     */
    private static function bacaTabel(): array
    {
        if (self::$gagal) {
            return [];
        }

        try {
            $baris = DB::connection(self::KONEKSI)->table(self::TABEL)
                ->get(['kunci', 'nilai', 'tipe']);
        } catch (\Throwable $e) {
            self::catatGagal($e);

            return [];
        }

        $hasil = [];

        foreach ($baris as $row) {
            $hasil[$row->kunci] = self::cast($row->nilai, $row->tipe);
        }

        return $hasil;
    }

    /**
     * Ubah isi kolom `nilai` menjadi bentuk yang dipakai aplikasi.
     *
     * Kolomnya LONGTEXT, jadi setiap tipe harus dikembalikan sendiri-sendiri —
     * tanpa ini, `biaya_pendaftaran` akan menjadi string dan penjumlahannya
     * ikut salah diam-diam.
     */
    private static function cast($nilai, $tipe)
    {
        switch ($tipe) {
            // Tiga ejaan untuk satu maksud: 'angka' dipakai kode PHP-nya,
            // sementara 'int' yang tertulis di berkas SQL. Keduanya harus
            // dikenali — kalau tidak, `biaya_pendaftaran` lolos sebagai string
            // dan penjumlahannya salah tanpa suara.
            case 'angka':
            case 'int':
            case 'integer':
                return (int) $nilai;

            case 'desimal':
            case 'float':
                return (float) $nilai;

            case 'ya_tidak':
            case 'bool':
                // Sengaja memakai daftar kata, bukan (bool) — casting PHP
                // menganggap string "0" sebagai false tapi "tidak" sebagai
                // true, dan itu akan mengejutkan siapa pun yang mengisi kolom
                // ini lewat phpMyAdmin.
                return in_array(strtolower(trim((string) $nilai)), ['1', 'true', 'ya', 'yes', 'on'], true);

            case 'json':
                if ($nilai === null || $nilai === '') {
                    return null;
                }

                $hasil = json_decode((string) $nilai, true);

                // JSON yang rusak dikembalikan null, bukan array kosong:
                // pemanggil yang memeriksa `filled()` jadi ikut tahu ada yang
                // salah, sedangkan array kosong akan terbaca sebagai
                // "sengaja dikosongkan".
                if (json_last_error() !== JSON_ERROR_NONE) {
                    Log::error('PLD2026: nilai pengaturan bukan JSON yang sah', [
                        'nilai' => $nilai,
                        'error' => json_last_error_msg(),
                    ]);

                    return null;
                }

                return $hasil;

            case 'tanggal':
                // Lihat catatan di ambil(): kosong berarti SENGAJA kosong,
                // bukan "pakai nilai bawaan".
                $teks = trim((string) $nilai);

                return $teks === '' ? null : $teks;

            case 'string':
            default:
                return $nilai;
        }
    }

    private static function keTeks($nilai, string $tipe): ?string
    {
        if ($nilai === null) {
            return null;
        }

        switch ($tipe) {
            case 'json':
                return json_encode($nilai, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

            case 'ya_tidak':
            case 'bool':
                return $nilai ? '1' : '0';

            default:
                return (string) $nilai;
        }
    }

    /**
     * Tipe penyimpanan satu kunci, atau 'string' kalau barisnya belum ada.
     */
    private static function tipeBaris(string $kunci): string
    {
        foreach (self::daftar() as $baris) {
            if ($baris['kunci'] === $kunci) {
                return $baris['tipe'] ?: 'string';
            }
        }

        return 'string';
    }

    private static function catatGagal(\Throwable $e): void
    {
        self::$gagal = true;

        // Peringatan, bukan error: tabelnya memang belum ada sebelum berkas
        // SQL dijalankan, dan itu keadaan yang sah. Aplikasinya tetap jalan
        // dengan nilai dari config/pld2026.php.
        Log::warning('PLD2026: pengaturan tidak bisa dibaca dari database, memakai config/pld2026.php', [
            'error' => $e->getMessage(),
        ]);
    }
}
