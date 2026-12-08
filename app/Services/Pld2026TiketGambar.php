<?php

namespace App\Services;

use BaconQrCode\Common\ErrorCorrectionLevel;
use BaconQrCode\Encoder\Encoder;
use Illuminate\Support\Facades\Log;

/*
|--------------------------------------------------------------------------
| Tiket kehadiran Palestine Day 2026
|--------------------------------------------------------------------------
| Tiket TIDAK lagi digambar dari nol. Panitia menyediakan satu templat jadi
| (assets/images/pld2026/tiket_kehadiran_template.png, 2501x4096) yang sudah
| memuat seluruh artwork — logo, judul, hiasan, label "ID PENDAFTARAN" dan
| "NAMA PESERTA", kotak QR kuning, dan kalimat penutup di bawahnya.
|
| Tugas kelas ini tinggal MENEMPELKAN empat hal ke atas templat itu:
|
|     1. nilai ID pendaftaran        (kolom kiri)
|     2. nilai nama peserta          (kolom kanan)
|     3. baris ringkas jumlah+unit   (tengah, di bawah keduanya)
|     4. kode QR                     (di dalam kotak kuning)
|
|--------------------------------------------------------------------------
| ANGKANYA DIAMBIL DARI MANA
|--------------------------------------------------------------------------
| Semua koordinat di bawah diukur dari contoh tata letak yang diberikan
| panitia, assets/images/pld2026/tiket_kehadiran_contoh.png (3078x5040).
| Contoh itu adalah templat yang sama dalam skala 3078/2501 = 1,230665,
| jadi setiap angka contoh dikali 2501/3078 = 0,812541 untuk mendapat
| koordinat templat. Pencocokannya persis: tepi tinta nilai ID di contoh
| (x 487..1483, y 2223..2281) jatuh di x 395..1204, y 1806..1853 pada
| templat — sama dengan hasil ukur langsung atas templat itu sendiri.
|
| Ukuran hurufnya juga direproduksi, bukan ditebak: pada ukuran 45/86/41
| tinggi kotak huruf yang dihitung imagettfbbox cocok dengan tinggi tinta
| contoh sampai 2 piksel.
|
|--------------------------------------------------------------------------
| FONT: HELLOMONDAY, DAN KENAPA PEMISAHNYA DASH
|--------------------------------------------------------------------------
| Contoh memakai HelloMonday untuk ketiga nilai — bukan arialbd yang
| dipakai tiket versi lama. Perlu diketahui: HelloMonday TIDAK punya glyph
| U+00B7 (titik tengah). Teks "3 peserta · SD Subang" akan tampil sebagai
| kotak tofu bergaris silang di tengah tiket. Karena itu gantiPemisah()
| menukarnya jadi en dash, yang di font ini tergambar sebagai garis pendek
| — persis seperti pada contoh panitia.
|
|--------------------------------------------------------------------------
| UKURAN BERKAS
|--------------------------------------------------------------------------
| Hasilnya disimpan sebagai PNG berpalet 256 warna, bukan PNG truecolor.
| Beda tampilannya tidak terlihat (selisih rata-rata 1,9 dari 255 per
| kanal, maksimum 3,7 pada artwork maupun logo), tapi berkasnya 379 KB
| bukan 1,1 MB — penting karena tiket dibuka pendaftar dari HP.
|
|--------------------------------------------------------------------------
| KALAU TEMPLATNYA HILANG
|--------------------------------------------------------------------------
| gambar() mengembalikan null, dan Pld2026QrCode::png() meneruskan null itu
| supaya view jatuh ke QR SVG cadangan. Halaman pendaftar jadi tidak pernah
| kosong — hanya kehilangan kartunya, bukan kodenya.
*/
class Pld2026TiketGambar
{
    /* -----------------------------------------------------------------
     | Berkas
     * ---------------------------------------------------------------- */

    /** Templat jadi dari panitia; hanya ada di pohon aset akar. */
    private const TEMPLATE = 'assets/images/pld2026/tiket_kehadiran_template.png';

    /**
     * Font utama. Dipakai karena inilah yang ada di contoh panitia.
     *
     * Ditaruh di pohon aset akar saja, mengikuti arial.ttf dan arialbd.ttf
     * yang sudah lebih dulu dipakai penggambar tiket lewat base_path() —
     * berkas ini tidak pernah disajikan ke browser, jadi tidak perlu ikut
     * dicerminkan ke public/.
     */
    private const FONT = 'assets/fonts/HelloMonday.ttf';

    /**
     * Font cadangan bila HelloMonday hilang. Hasilnya tidak semirip contoh,
     * tapi tetap terbaca dan tiketnya tidak gagal terbit.
     */
    private const FONT_CADANGAN = ['assets/fonts/arialbd.ttf', 'assets/fonts/arial.ttf'];

    /* -----------------------------------------------------------------
     | Tata letak — koordinat templat 2501x4096
     * ---------------------------------------------------------------- */

    // Nilai ID PENDAFTARAN (kolom kiri, rata kiri).
    private const ID_KIRI         = 395;   // tepi KIRI tinta, bukan titik pena
    private const ID_BASELINE     = 1852;
    private const ID_UKURAN       = 45;
    private const ID_LEBAR_MAKS   = 905;
    private const ID_UKURAN_MIN   = 26;

    /*
     | Nilai NAMA PESERTA (kolom kanan, rata kiri).
     |
     | Lebar maksnya 833 = tepi kanan kartu putih di bawahnya (x 2198) dikurangi
     | titik mulai kolom ini (x 1365). Contoh panitia tidak menetapkan batas
     | kanan apa pun — nama di contoh hanya 14 huruf dan berhenti di x 2044 —
     | jadi batasnya diambil dari satu-satunya acuan horizontal yang tegas di
     | tiket ini: tepi kartu. Nama panjang karena itu menyusut, bukan melebar
     | sampai mendekati hiasan titik-titik di tepi kanan (mulai x ~2400).
     |
     | Akibatnya pada data nyata: "Idlofi Zahir Rajaba" tetap di ukuran 83,
     | "Amel Maelani +1 lainnya" turun ke 63. Bila panitia lebih suka nama
     | besar dan rela teksnya lebih ke kanan, satu-satunya angka yang perlu
     | diubah adalah konstanta ini.
     */
    private const NAMA_KIRI       = 1365;
    private const NAMA_BASELINE   = 1879;
    private const NAMA_UKURAN     = 86;
    private const NAMA_LEBAR_MAKS = 833;
    private const NAMA_UKURAN_MIN = 40;

    /*
     | Baris ringkas (jumlah peserta + unit), terpusat.
     |
     | Pusatnya 1250 — tengah templat (2501/2), BUKAN tengah kartu putih
     | (1302,5). Contoh panitia menaruhnya di x 980..1518 yang titik
     | tengahnya 1249, jadi memang sengaja terpusat pada tiket.
     |
     | Lebar maks 1686 = 2 x (1250 - 407), yaitu dua kali jarak dari titik
     | pusat ke tepi kiri kartu di bawahnya. Angka ini membuat baris terpanjang
     | tetap berada di dalam rentang horizontal kartu, bukan menembus keluar.
     */
    private const RINGKAS_TENGAH      = 1250;
    private const RINGKAS_BASELINE    = 2096;
    private const RINGKAS_UKURAN      = 41;
    private const RINGKAS_LEBAR_MAKS  = 1686;
    private const RINGKAS_UKURAN_MIN  = 24;

    // Kotak QR kuning yang sudah tercetak di templat.
    private const KOTAK_X1 = 532;
    private const KOTAK_Y1 = 2369;
    private const KOTAK_X2 = 2028;
    private const KOTAK_Y2 = 3748;

    /**
     * Zona tenang di sekeliling QR, dalam satuan modul. Empat modul adalah
     * syarat baku pembaca barcode; kurang dari itu pemindaian jadi rewel.
     */
    private const QR_MARGIN = 4;

    /** Jarak QR dari tepi kotak kuning, supaya tidak menempel sudut. */
    private const QR_INSET = 80;

    /* -----------------------------------------------------------------
     | Warna — diukur dari contoh panitia
     * ---------------------------------------------------------------- */

    /** Coral #E35656, warna nilai ID dan nama di contoh. */
    private const C_NILAI = [0xE3, 0x56, 0x56];

    /** Hitam pekat untuk baris ringkas dan modul QR. */
    private const C_TINTA = [0x00, 0x00, 0x00];

    /**
     * Modul QR sengaja hitam di atas kuning kotaknya, bukan hitam di atas
     * plakat putih seperti tiket versi lama. Kontrasnya masih ~12:1 —
     * jauh di atas syarat pemindaian — dan hasilnya menyatu dengan desain
     * templat, bukan kotak putih yang menempel di atasnya.
     */

    /* -----------------------------------------------------------------
     | Keluaran
     * ---------------------------------------------------------------- */

    /**
     * Tingkat kompresi PNG (0-9).
     *
     * DITURUNKAN dari 9 ke 6 setelah diukur pada templat 2501x4096:
     *
     *     level 9 : 2224 ms, 1155 KB
     *     level 6 :  501 ms, 1193 KB
     *     level 3 :  401 ms, 1511 KB
     *
     * Selisih ukurannya hanya 3% (38 KB) tetapi waktunya 4x lebih lama.
     * Untuk satu tiket itu tidak terasa; untuk ZIP 600 tiket, 1,7 detik x 600
     * = 17 menit yang dibuang hanya untuk menghemat ~23 MB.
     */
    private const KUALITAS_PNG = 6;

    /** Palet 256 warna; lihat catatan "UKURAN BERKAS" di atas. */
    private const WARNA_PALET = 256;

    /** @var string|null */
    private $font;

    private $sudahCariFont = false;

    /* ==================================================================
     | API
     * ================================================================== */

    /**
     * Apakah server ini bisa menggambar tiket, dan templatnya memang ada.
     *
     * Templat ikut diperiksa di sini — bukan hanya kemampuan GD — supaya
     * view memutuskan lebih awal antara gambar dan QR SVG cadangan, bukan
     * setelah satu request gagal menghasilkan gambar kosong.
     */
    public function tersedia(): bool
    {
        if (! function_exists('imagecreatetruecolor')) return false;
        if (! function_exists('imagepng') || ! function_exists('imagecreatefrompng')) return false;

        return is_file($this->template());
    }

    /**
     * Ukuran kanvas tiket, dibaca dari berkas templatnya.
     *
     * View memakai angka ini untuk atribut width/height pada <img> tiket.
     * Tanpa itu tinggi <img> nol sampai berkasnya selesai diunduh — tiketnya
     * PNG 2501x4096 sekitar 380 KB, jadi di jaringan seluler seluruh isi
     * halaman di bawahnya melompat turun pada saat tiket muncul.
     *
     * Dibaca dari berkas, bukan ditulis sebagai konstanta, supaya mengganti
     * templat dengan ukuran lain tidak perlu diikuti perubahan di view.
     *
     * @return array{0:int,1:int} [lebar, tinggi]; [0,0] bila tak terbaca.
     */
    public function ukuran(): array
    {
        $berkas = $this->template();
        if (! is_file($berkas)) return [0, 0];

        $info = @getimagesize($berkas);

        return is_array($info) ? [(int) $info[0], (int) $info[1]] : [0, 0];
    }

    /**
     * Byte PNG tiket, atau null bila templatnya tidak ada / penggambaran gagal.
     *
     * @param array{muatan:string, id_pendaftaran:string, nama_utama:string, baris_ringkas:string} $data
     */
    public function gambar(array $data): ?string
    {
        if (! $this->tersedia()) return null;

        $img = @imagecreatefrompng($this->template());
        if (! $img) return null;

        try {
            // Templat panitia adalah PNG berpalet. Semua fungsi gambar di
            // bawah ini butuh kanvas truecolor; tanpa konversi ini warna
            // hasilnya kacau karena indeks palet dibaca sebagai RGB.
            imagepalettetotruecolor($img);
            imagealphablending($img, true);
            imagesavealpha($img, true);

            $this->tulisKiri($img, $this->rapikan((string) ($data['id_pendaftaran'] ?? '')),
                self::ID_KIRI, self::ID_BASELINE, self::ID_UKURAN,
                self::ID_LEBAR_MAKS, self::ID_UKURAN_MIN, self::C_NILAI);

            $this->tulisKiri($img, $this->rapikan((string) ($data['nama_utama'] ?? '')),
                self::NAMA_KIRI, self::NAMA_BASELINE, self::NAMA_UKURAN,
                self::NAMA_LEBAR_MAKS, self::NAMA_UKURAN_MIN, self::C_NILAI);

            $this->tulisTengah($img, $this->rapikan((string) ($data['baris_ringkas'] ?? '')),
                self::RINGKAS_TENGAH, self::RINGKAS_BASELINE, self::RINGKAS_UKURAN,
                self::RINGKAS_LEBAR_MAKS, self::RINGKAS_UKURAN_MIN, self::C_TINTA);

            $this->gambarQr($img, (string) ($data['muatan'] ?? ''));

            return $this->kePaletPng($img);
        } catch (\Throwable $e) {
            Log::error('PLD2026: gagal menggambar tiket', [
                'id_pendaftaran' => $data['id_pendaftaran'] ?? null,
                'error' => $e->getMessage(),
            ]);

            return null;
        } finally {
            imagedestroy($img);
        }
    }

    /* ==================================================================
     | Menempel teks ke templat
     * ================================================================== */

    /**
     * Tulis teks rata kiri, ditambatkan pada tepi KIRI TINTA-nya.
     *
     * imagettftext() menempatkan teks berdasarkan titik pena, dan tiap
     * huruf punya bantalan kiri yang berbeda-beda ('T' lebih melebar ke
     * kiri daripada 'N'). Menambatkan pada titik pena membuat nilai ID dan
     * nilai nama bisa tampak tidak sejajar dengan label di atasnya. Karena
     * itu x digeser sebanyak bantalan kiri huruf pertama ($box[0]).
     *
     * BaselinE sengaja tidak ikut bergeser saat huruf menyusut: teks yang
     * mengecil tetap duduk di garis yang sama, bukan melayang naik.
     */
    private function tulisKiri($img, string $teks, int $kiri, int $baseline,
                               int $ukuran, int $lebarMaks, int $ukuranMin, array $warna): void
    {
        if ($teks === '') return;

        $font = $this->font();
        if ($font === null) return;

        [$teks, $ukuran] = $this->muatkan($teks, $ukuran, $ukuranMin, $font, $lebarMaks);

        $box = imagettfbbox($ukuran, 0, $font, $teks);
        imagettftext($img, $ukuran, 0, $kiri - $box[0], $baseline,
            $this->warna($img, $warna), $font, $teks);
    }

    /**
     * Tulis teks terpusat pada $tengah — juga ditambatkan pada tinta,
     * supaya benar-benar seimbang terhadap lebar templat.
     */
    private function tulisTengah($img, string $teks, int $tengah, int $baseline,
                                 int $ukuran, int $lebarMaks, int $ukuranMin, array $warna): void
    {
        if ($teks === '') return;

        $font = $this->font();
        if ($font === null) return;

        [$teks, $ukuran] = $this->muatkan($teks, $ukuran, $ukuranMin, $font, $lebarMaks);

        $box = imagettfbbox($ukuran, 0, $font, $teks);
        $lebar = abs($box[2] - $box[0]);

        imagettftext($img, $ukuran, 0, $tengah - (int) round($lebar / 2) - $box[0], $baseline,
            $this->warna($img, $warna), $font, $teks);
    }

    /**
     * Susutkan huruf sampai muat, lalu potong dengan elipsis bila masih
     * kepanjangan pada ukuran minimum.
     *
     * @return array{0:string,1:int}
     */
    private function muatkan(string $teks, int $ukuran, int $ukuranMin, string $font, int $lebarMaks): array
    {
        while ($ukuran > $ukuranMin && $this->lebarTeks($ukuran, $font, $teks) > $lebarMaks) {
            $ukuran--;
        }

        if ($this->lebarTeks($ukuran, $font, $teks) <= $lebarMaks) {
            return [$teks, $ukuran];
        }

        $panjang = function_exists('mb_strlen') ? mb_strlen($teks, 'UTF-8') : strlen($teks);

        while ($panjang > 4) {
            $panjang--;
            $potong = function_exists('mb_substr')
                ? mb_substr($teks, 0, $panjang, 'UTF-8')
                : substr($teks, 0, $panjang);
            $calon = rtrim($potong) . '...';

            if ($this->lebarTeks($ukuran, $font, $calon) <= $lebarMaks) {
                return [$calon, $ukuran];
            }
        }

        return [$teks, $ukuran];
    }

    /**
     * Siapkan teks dari database sebelum digambar.
     *
     * Dua hal, keduanya muncul dari pengujian nyata:
     *
     *   1. Titik tengah (·) ditukar jadi en dash. HelloMonday tidak punya
     *      glyph U+00B7, jadi tanpa ini "3 peserta · SD Subang" tampil
     *      sebagai kotak tofu bergaris silang. En dash tergambar sebagai
     *      garis pendek — sama seperti contoh panitia. Titik dua (•) dan
     *      bullet (∙) diperlakukan sama karena sama-sama di luar font ini.
     *   2. Spasi dirapikan. Nama dari formulir kerap punya spasi ganda
     *      atau spasi di ujung; keduanya menggeser posisi di tiket.
     */
    private function rapikan(string $teks): string
    {
        $teks = str_replace(['·', '•', '∙'], '–', $teks);
        $teks = preg_replace('/\s+/u', ' ', $teks) ?? $teks;

        return trim($teks);
    }

    private function lebarTeks(int $ukuran, string $font, string $teks): float
    {
        $box = imagettfbbox($ukuran, 0, $font, $teks);

        return (float) abs($box[2] - $box[0]);
    }

    /* ==================================================================
     | Kode QR
     * ================================================================== */

    /**
     * Gambar modul QR langsung di dalam kotak kuning templat.
     *
     * Skalanya bilangan bulat — floor() lalu dikalikan kembali — supaya
     * setiap modul jatuh persis pada grid piksel. Skala pecahan membuat
     * tepi modul kabur dan itu cukup untuk membuat pemindai gagal pada
     * tiket yang dicetak kecil.
     *
     * Titik awal dihitung dari selisih, bukan dari tengah kotak, supaya
     * sisa pembagian yang tidak habis terbagi rata ke dua sisi.
     */
    private function gambarQr($img, string $muatan): void
    {
        if ($muatan === '') return;

        $matriks = $this->matriksQr($muatan);
        if ($matriks === null) return;

        $modul = $matriks->getWidth();
        $total = $modul + self::QR_MARGIN * 2;

        $lebarKotak  = self::KOTAK_X2 - self::KOTAK_X1 + 1;
        $tinggiKotak = self::KOTAK_Y2 - self::KOTAK_Y1 + 1;

        // Kotak bisa saja tidak persegi; QR harus, jadi ambil sisi terpendek.
        $tersedia = min($lebarKotak, $tinggiKotak) - self::QR_INSET * 2;

        $skala = (int) floor($tersedia / $total);
        if ($skala < 1) {
            Log::warning('PLD2026: kotak QR templat terlalu kecil untuk muatan ini', [
                'modul' => $modul,
                'tersedia' => $tersedia,
            ]);

            return;
        }

        $sisi   = $skala * $total;
        $mulaiX = self::KOTAK_X1 + (int) round(($lebarKotak - $sisi) / 2);
        $mulaiY = self::KOTAK_Y1 + (int) round(($tinggiKotak - $sisi) / 2);

        $tinta = $this->warna($img, self::C_TINTA);

        for ($my = 0; $my < $modul; $my++) {
            for ($mx = 0; $mx < $modul; $mx++) {
                if ($matriks->get($mx, $my) !== 1) continue;

                $px = $mulaiX + ($mx + self::QR_MARGIN) * $skala;
                $py = $mulaiY + ($my + self::QR_MARGIN) * $skala;

                imagefilledrectangle($img, $px, $py, $px + $skala - 1, $py + $skala - 1, $tinta);
            }
        }
    }

    private function matriksQr(string $muatan)
    {
        try {
            return Encoder::encode($muatan, ErrorCorrectionLevel::M())->getMatrix();
        } catch (\Throwable $e) {
            Log::error('PLD2026: muatan tiket tidak bisa dikodekan jadi QR', [
                'muatan' => $muatan,
                'error' => $e->getMessage(),
            ]);

            return null;
        }
    }

    /* ==================================================================
     | Alat
     * ================================================================== */

    /**
     * PNG berpalet, bukan truecolor — lihat catatan "UKURAN BERKAS".
     *
     * DIKONVERSI DI TEMPAT (in-place), tanpa kanvas kedua.
     *
     * Versi sebelumnya menyalin $img ke kanvas baru lalu mengonversi
     * salinannya. Untuk templat 2501x4096 itu berarti DUA kanvas truecolor
     * sekaligus — 39 MB masing-masing, 78 MB hanya untuk satu tiket.
     * imagetruecolortopalette() bekerja di tempat, jadi salinan itu memang
     * tidak pernah dibutuhkan: hasilnya sama persis, waktunya 30% lebih
     * cepat, dan puncak memori turun hampir separuh.
     *
     * Ini yang membuat unduhan ZIP 600 tiket bisa selesai sama sekali.
     */
    private function kePaletPng($img): string
    {
        imagetruecolortopalette($img, false, self::WARNA_PALET);

        ob_start();
        imagepng($img, null, self::KUALITAS_PNG);
        $isi = ob_get_clean();

        return $isi === false ? '' : $isi;
    }

    private function warna($img, array $rgb)
    {
        return imagecolorallocate($img, $rgb[0], $rgb[1], $rgb[2]);
    }

    private function template(): string
    {
        return base_path(self::TEMPLATE);
    }

    /* ==================================================================
     | Font
     * ================================================================== */

    private function font(): ?string
    {
        if ($this->sudahCariFont) return $this->font;

        $this->sudahCariFont = true;
        $this->font = $this->fontPertamaAda(array_merge([self::FONT], self::FONT_CADANGAN));

        return $this->font;
    }

    private function fontPertamaAda(array $kandidat): ?string
    {
        foreach ($kandidat as $relatif) {
            $penuh = base_path($relatif);
            if (is_file($penuh)) return $penuh;
        }

        return null;
    }
}
