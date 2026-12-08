<?php

namespace App\Services;

/*
|--------------------------------------------------------------------------
| Tampilan Palestine Day 2026 — pemilih antara desain utama dan desain lama
|--------------------------------------------------------------------------
| Sejak desain baru dipromosikan ke alamat utama, modul 2026 melayani DUA
| pohon tampilan sekaligus:
|
|   desain baru  -> alamat utama (root), berkas  `*-baru.blade.php`
|   desain lama  -> /pld2026-old,        berkas tanpa akhiran
|
| Kelas ini satu-satunya tempat yang tahu bahwa kedua pohon itu ada, dan
| satu-satunya tempat yang memutuskan mana yang dipakai. Berkas desain lama
| sengaja TIDAK dihapus: ia masih dipakai sebagai arsip dan pembanding, dan
| dilindungi sandi (lihat App\Http\Middleware\PastikanSandiDesainLama).
|
|--------------------------------------------------------------------------
| KENAPA PREFIX URL-NYA YANG BERUBAH, BUKAN NAMA ROUTE-NYA
|--------------------------------------------------------------------------
| Godaannya adalah mendaftarkan grup route desain lama dengan nama sendiri
| (mis. `pld2026lama.*`). Itu salah, dan salahnya mahal: ada 19 pemanggilan
| route('pld2026.*') di dalam view dan 15 redirect()->route('pld2026.*') di
| controller. Begitu nama route-nya berbeda, semua tautan dan pengalihan itu
| melempar pengunjung keluar dari pohon tampilan tempat ia berada — dan
| menambalnya berarti menyentuh puluhan titik di kode yang sudah jalan.
|
| Karena itu nama route SENGAJA dibiarkan sama (`pld2026.*`) di kedua pohon.
| Yang berbeda hanya prefix URL-nya, dipilih sekali saat routes/web.php dimuat.
| Dengan begitu route() menghasilkan alamat yang benar di pohon mana pun tanpa
| satu pun pemanggilnya perlu diubah.
|
|--------------------------------------------------------------------------
| SATU-SATUNYA SUMBER KEBENARAN
|--------------------------------------------------------------------------
| lama() dipakai DUA tempat: routes/web.php untuk memilih prefix, dan namaView()
| di bawah untuk memilih berkas. Sengaja satu definisi — kalau string
| 'pld2026-old' ditulis ulang di dua tempat, cepat atau lambat keduanya
| menyimpang dan gejalanya sulit dilacak (prefix benar, berkas salah).
|
|--------------------------------------------------------------------------
| YANG PERLU DIINGAT SAAT MERAWAT
|--------------------------------------------------------------------------
|   * routes/web.php jadi bergantung pada path request, sehingga berkas itu
|     TIDAK boleh di-`route:cache`. Cache akan membekukan prefix yang aktif
|     saat cache dibuat — dan dari artisan itu selalu prefix desain baru, jadi
|     /pld2026-old akan hilang diam-diam. Hari ini route:cache memang belum
|     dipakai (dan belum bisa, ada route closure di web.php).
|
|   * Ini perancah sementara. Kalau suatu saat desain lama benar-benar tidak
|     dibutuhkan lagi: hapus berkas lamanya, hapus kelas ini, dan lepas
|     pemanggilan view() di controller dengan menggantinya jadi view() biasa
|     yang menunjuk berkas `-baru` — lalu ganti nama berkas `-baru` itu
|     kembali ke nama aslinya. Modul kembali seperti semula tanpa sisa.
*/
class Pld2026Tampilan
{
    /**
     * Prefix URL desain lama.
     *
     * Dipakai routes/web.php, dan HARUS sama dengan yang diperiksa lama() di
     * bawah. Perubahan di satu tempat saja akan menghasilkan situs yang
     * mendaftarkan prefix yang tidak pernah cocok dengan pemeriksanya.
     */
    public const PREFIX_LAMA = 'pld2026-old';

    /**
     * Apakah request yang sedang ditangani meminta desain lama?
     *
     * Diperiksa per-segmen, bukan dengan request()->is('pld2026-old*').
     * Wildcard itu ikut cocok pada '/pld2026-oldbanget', dan akibatnya prefix
     * yang didaftarkan jadi 'pld2026-old' sehingga route '/pld2026-oldbanget'
     * tidak pernah ketemu — halaman yang seharusnya 404 berubah jadi 404 yang
     * membingungkan, dan lebih buruk lagi, path lain yang berawalan sama akan
     * ikut tersedot ke desain lama.
     *
     * request()->segment() sudah menormalkan trailing slash dan membuang query
     * string. Di luar HTTP — artisan, queue, scheduler — segment(1) bernilai
     * null, sehingga hasilnya false: perintah CLI selalu bekerja di pohon
     * desain baru, dan tautan yang dibangun dari sana menunjuk alamat utama.
     *
     * @return bool
     */
    public static function lama()
    {
        return request()->segment(1) === self::PREFIX_LAMA;
    }

    /**
     * Nama view untuk satu halaman modul, mengikuti pohon yang sedang aktif.
     *
     *     Pld2026Tampilan::namaView('index')   -> pld2026.index-baru  (alamat utama)
     *                                          -> pld2026.index       (/pld2026-old)
     *
     * Dipisahkan dari view() supaya pemanggil yang butuh namanya saja — atau
     * yang merakit responsnya sendiri seperti middleware gerbang — tidak perlu
     * berpura-pura membuat objek View lebih dulu.
     *
     * Sengaja TIDAK ada fallback ke berkas pohon sebelahnya kalau berkas yang
     * diminta tidak ada. Berkas yang hilang akan melempar
     * InvalidArgumentException, dan itu memang yang diinginkan: kegagalan yang
     * berisik jauh lebih murah daripada kegagalan diam-diam, karena yang
     * terakhir membuat kita mengira desain baru sudah aktif padahal yang tampil
     * masih layout lama.
     *
     * @param  string  $nama  nama halaman tanpa awalan 'pld2026.', mis. 'index'
     * @return string
     */
    public static function namaView($nama)
    {
        return 'pld2026.' . $nama . (self::lama() ? '' : '-baru');
    }

    /**
     * View untuk satu halaman modul, mengikuti pohon yang sedang aktif.
     *
     * @param  string  $nama  nama halaman tanpa awalan 'pld2026.', mis. 'index'
     * @param  array   $data
     * @return \Illuminate\View\View
     */
    public static function view($nama, array $data = [])
    {
        return view(self::namaView($nama), $data);
    }
}
