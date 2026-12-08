<?php

namespace App\Http\Controllers;

use App\Services\Pld2026Gerbang;
use App\Services\Pld2026Lokasi;
use App\Services\Pld2026Pengaturan;
use App\Services\Pld2026Statistik;
use App\Services\Pld2026Tampilan;
use Illuminate\Http\Request;

/**
 * Palestine Day 2026 — Rekor MURI Macrame Bernuansa Palestina.
 *
 * Controller terpisah dari alur Palestine Day 2025 (PendaftaranController dkk).
 * Tidak ada shared state, model, maupun view dengan modul 2025.
 */
class Pld2026Controller extends Controller
{
    /**
     * @var Pld2026Statistik
     */
    protected $statistik;

    /**
     * @var Pld2026Lokasi
     */
    protected $lokasi;

    /**
     * Ditulis tanpa promotion constructor: composer.json modul ini masih
     * mengizinkan PHP 7.3, dan promotion baru ada di PHP 8.0.
     */
    public function __construct(Pld2026Statistik $statistik, Pld2026Lokasi $lokasi)
    {
        $this->statistik = $statistik;
        $this->lokasi = $lokasi;

        // Locale Carbon 'id' untuk modul 2026 — lihat penjelasan lengkapnya di
        // Pld2026PendaftaranController. Tanpa ini, batas pendaftaran tercetak
        // "04 November 2026" gaya Inggris, bukan "4 November 2026" seperti di
        // FAQ panitia.
        \Illuminate\Support\Carbon::setLocale('id');
    }

    /**
     * Landing page Palestine Day 2026.
     *
     * Halaman ini WAJIB tetap ter-render walau database live sedang tidak
     * tersedia. Satu-satunya sentuhan ke database adalah angka statistik, dan
     * itu dititipkan ke Pld2026Statistik yang mengembalikan null — bukan
     * melempar exception — kalau penghitungannya gagal. View memperlakukan
     * null sebagai "blok statistik disembunyikan".
     *
     * Nominal, tautan, dan nomor kontak seluruhnya dibaca dari
     * config/pld2026.php, mengikuti aturan modul ini: tidak ada nilai yang
     * mungkin berubah ditulis langsung di dalam view.
     */
    public function index(Request $request)
    {
        /*
         * Gerbang belum terbuka, dan pengunjung ini bukan tester: halaman depan
         * masih halaman transisi, bukan landing page 2026.
         *
         * Halaman transisi itu dirakit HomeController::homeTransisi(), dan
         * memang begitu — sengaja TIDAK disalin ke sini. Isinya menghitung
         * angka donasi dan peserta dari database, dan menyalinnya berarti dua
         * tempat yang harus dijaga tetap sama; kalau salah satu tertinggal,
         * halaman transisi akan menampilkan angka berbeda tergantung alamat
         * yang dipakai membukanya.
         *
         * Ini satu-satunya titik di mana modul 2026 menyentuh controller
         * 2025. Disadari dan diterima: halaman transisi bukan milik salah satu
         * acara — ia memang halaman persimpangan antara keduanya, dan kelas
         * yang mengurusnya kebetulan dinamai menurut acara yang lama.
         *
         * Dijalankan lewat container, bukan `new HomeController()`, supaya
         * kalau suatu saat controller itu punya dependensi, ia ikut terisi.
         */
        if (!Pld2026Tampilan::lama() && !Pld2026Gerbang::bolehMasuk()) {
            return app(HomeController::class)->homeTransisi();
        }

        // Daftar kota dibaca dari master lokasi, bukan ditulis di view: kalimat
        // cakupan wilayah di landing page harus selalu sama dengan pilihan yang
        // benar-benar tersedia di formulir pendaftaran. Kalau master lokasi
        // tidak terbaca, halaman tetap ter-render tanpa daftar kotanya.
        try {
            $daftarKota = $this->lokasi->kota();
        } catch (\Throwable $e) {
            $daftarKota = [];
        }
        
        return Pld2026Tampilan::view('index', [
            'statistik' => $this->statistik->landingPage(),

            'biayaPerOrang' => (int) Pld2026Pengaturan::ambil('biaya_pendaftaran'),
            'donasiCepat' => Pld2026Pengaturan::ambil('donasi_cepat'),
            'waPanitia' => Pld2026Pengaturan::ambil('wa_panitia'),
            'alamatSekretariat' => Pld2026Pengaturan::ambil('alamat_sekretariat'),
            'instagram' => Pld2026Pengaturan::ambil('instagram'),
            'wilayah' => Pld2026Pengaturan::ambil('wilayah'),
            'daftarKota' => $daftarKota,
            'batasPendaftaran' => filled(Pld2026Pengaturan::ambil('batas_pendaftaran'))
                ? \Illuminate\Support\Carbon::parse(Pld2026Pengaturan::ambil('batas_pendaftaran'))
                : null,
            'hariH' => filled(Pld2026Pengaturan::ambil('hari_h.tanggal'))
                ? \Illuminate\Support\Carbon::parse(Pld2026Pengaturan::ambil('hari_h.tanggal'))
                : null,
            'videoTutorial' => $this->idVideoTutorial(),
            'heroGambar' => $this->gambarHero($request),
        ]);
    }

    /**
     * Daftar gambar untuk pita hero, atau array kosong kalau tidak ada satu pun.
     *
     * Isinya dibaca dari ISI FOLDER, bukan dari daftar yang ditulis di sini:
     * panitia cukup menaruh berkasnya di assets/images/pld2026/hero/ lalu
     * halaman berikutnya langsung ikut. Urutan tayangnya mengikuti nama
     * berkas secara natural, jadi awalan angka (01-, 02-, ...) menentukan
     * urutannya — dan berkas baru tinggal diselipkan di antaranya.
     *
     * Subfolder sengaja diabaikan. Itu jalan menyimpan berkas mentah atau
     * cadangan di sebelah gambar yang dipakai tanpa ikut tayang.
     *
     * Satu gambar boleh tersedia dalam dua format sekaligus (mis.
     * hero_bg_1.webp dan hero_bg_1.jpg). Yang dikirim cuma satu, dan yang
     * mana ditentukan oleh pilihFormat().
     *
     * @return array  daftar URL gambar, siap dipakai di atribut style
     */
    private function gambarHero(Request $request)
    {
        $folder = 'assets/images/pld2026/hero';
        $berkas = [];

        // public/ dicoba lebih dulu: itulah pohon yang dilayani saat docroot
        // diarahkan ke public/ (php artisan serve, dan hosting biasa). Kalau
        // kosong, akar project dicoba — di produksi docroot memang di sana,
        // dan salinan cerminnya bisa saja belum ikut dibuat.
        foreach ([public_path($folder), base_path($folder)] as $letak) {
            $berkas = $this->berkasGambar($letak);

            if ($berkas !== []) {
                break;
            }
        }

        if ($berkas === []) {
            return $this->gambarHeroLama($request);
        }

        // Peramban menyebutkan format gambar yang sanggup dibacanya di header
        // Accept. Yang menyebut image/webp mendapat versi WebP — sekitar 40%
        // lebih kecil daripada JPEG teroptimasi. Yang tidak menyebutkannya
        // tetap mendapat JPEG, jadi tidak ada perangkat yang kehilangan hero.
        $mintaWebp = strpos((string) $request->header('Accept'), 'image/webp') !== false;

        return array_map(function ($nama) use ($folder) {
            return asset($folder . '/' . $nama);
        }, $this->pilihFormat($berkas, $mintaWebp));
    }

    /**
     * Satu gambar, satu berkas.
     *
     * Panitia boleh menaruh versi .webp dan .jpg untuk gambar yang sama —
     * namanya cukup sama sebelum titik. Tanpa penyaringan ini keduanya ikut
     * terkirim, dan gambar yang sama muncul dua kali dalam giliran.
     *
     * @return array
     */
    private function pilihFormat(array $berkas, $mintaWebp)
    {
        // Dikelompokkan per nama dasar, urutan kemunculan pertama dipertahankan
        // supaya urutan tayang tetap mengikuti nama berkas seperti semula.
        $peta = [];
        $urutan = [];

        foreach ($berkas as $nama) {
            $titik = strrpos($nama, '.');
            $dasar = $titik === false ? $nama : substr($nama, 0, $titik);
            $ext = $titik === false ? '' : strtolower(substr($nama, $titik + 1));

            if (!isset($peta[$dasar])) {
                $peta[$dasar] = [];
                $urutan[] = $dasar;
            }

            $peta[$dasar][$ext] = $nama;
        }

        $pilih = [];

        foreach ($urutan as $dasar) {
            $ada = $peta[$dasar];

            if ($mintaWebp && isset($ada['webp'])) {
                $pilih[] = $ada['webp'];
            } elseif (isset($ada['jpg'])) {
                $pilih[] = $ada['jpg'];
            } elseif (isset($ada['jpeg'])) {
                $pilih[] = $ada['jpeg'];
            } elseif (isset($ada['png'])) {
                $pilih[] = $ada['png'];
            } else {
                $pilih[] = reset($ada);
            }
        }

        return $pilih;
    }

    /**
     * Folder hero masih kosong: pakai gambar tunggal yang lama supaya pita
     * hero tidak mendadak hilang.
     *
     * Kedua pohon diperiksa seperti di gambarHero(), dan bukan cuma public/:
     * di produksi docroot-nya akar project, jadi public_path() saja bisa
     * menunjuk ke tempat yang tidak dilayani sama sekali.
     *
     * @return array
     */
    private function gambarHeroLama(Request $request)
    {
        $mintaWebp = strpos((string) $request->header('Accept'), 'image/webp') !== false;
        $nama = 'assets/images/pld2026/hero-bg.';

        foreach ($mintaWebp ? ['webp', 'jpg'] : ['jpg'] as $ext) {
            foreach ([public_path(), base_path()] as $akar) {
                if (is_file($akar . '/' . $nama . $ext)) {
                    return [asset($nama . $ext)];
                }
            }
        }

        return [];
    }

    /**
     * Nama berkas gambar di satu folder, terurut natural. Array kosong kalau
     * foldernya tidak ada atau tidak berisi gambar yang dikenali.
     *
     * Yang dianggap gambar hanya lima ekstensi di bawah. Daftar putih, bukan
     * daftar hitam: berkas lain apa pun yang kebetulan ada di situ — .psd,
     * .txt, .md — tidak akan pernah ikut terkirim ke peramban.
     *
     * @return array
     */
    private function berkasGambar(string $letak)
    {
        if (!is_dir($letak)) {
            return [];
        }

        $nama = [];

        foreach (scandir($letak) ?: [] as $berkas) {
            if (!is_file($letak . '/' . $berkas)) {
                continue;
            }

            if (!preg_match('/\.(jpe?g|png|webp|avif)$/i', $berkas)) {
                continue;
            }

            $nama[] = $berkas;
        }

        natcasesort($nama);

        return array_values($nama);
    }

    /**
     * ID video YouTube untuk blok tutorial, atau null kalau tidak ada.
     *
     * Panitia mengisi nilainya lewat phpMyAdmin, dan wajar menempelkan tautan
     * utuh hasil salin dari YouTube alih-alih ID-nya saja. Keduanya diterima
     * di sini.
     *
     * Nilai yang tidak berbentuk ID apa pun dikembalikan null, bukan dipaksa
     * masuk ke URL: ID yang salah menghasilkan pemutar rusak di halaman depan,
     * sedangkan null hanya membuat blok videonya hilang.
     *
     * @return string|null
     */
    private function idVideoTutorial()
    {
        $nilai = trim((string) Pld2026Pengaturan::ambil('video_tutorial', ''));

        if ($nilai === '') {
            return null;
        }

        // Tautan utuh: watch?v=..., youtu.be/..., /embed/..., /shorts/...
        if (preg_match('~(?:v=|youtu\.be/|/embed/|/shorts/)([A-Za-z0-9_-]{6,20})~', $nilai, $cocok)) {
            return $cocok[1];
        }

        // Sudah ID saja.
        if (preg_match('~^[A-Za-z0-9_-]{6,20}$~', $nilai)) {
            return $nilai;
        }

        return null;
    }
}
