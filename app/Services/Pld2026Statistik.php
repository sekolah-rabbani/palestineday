<?php

namespace App\Services;

use App\Models\Pld2026Pendaftaran;
use App\Models\Pld2026Peserta;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

/**
 * Palestine Day 2026 — angka statistik untuk landing page.
 *
 * MASALAH YANG DIPECAHKAN
 * -----------------------
 * Landing page 2026 dulunya sengaja TIDAK menyentuh database sama sekali,
 * supaya halaman depan tetap ter-render walau koneksi ke database live
 * sedang bermasalah. Statistik "jumlah peserta & donasi terkumpul" mau tidak
 * mau membacanya dari database.
 *
 * Dua hal yang membuat sifat itu tetap terjaga:
 *
 *   1. CACHE — angkanya diambil dari cache selama masa berlakunya. Selama
 *      cache masih segar, tidak ada query sama sekali.
 *   2. try/catch — kalau penghitungan tetap gagal, method ini mengembalikan
 *      null, bukan melempar exception. View memperlakukan null sebagai
 *      "belum bisa ditampilkan" dan menghilangkan blok angkanya, bukan
 *      menampilkan nol yang menyesatkan.
 *
 * Halaman depan yang 500 karena database mati jauh lebih buruk daripada
 * halaman depan yang tampil tanpa angka statistik.
 *
 * APA YANG DIHITUNG
 * -----------------
 * Hanya pendaftaran yang pembayarannya sudah beres — lihat
 * Pld2026Pendaftaran::scopeTerverifikasi(), yang mencakup `terverifikasi`
 * (transfer, dicocokkan panitia dengan mutasi) DAN `terverifikasi_ots`
 * (dibayar di tempat saat acara).
 *
 * Yang masih menunggu pembayaran atau menunggu verifikasi panitia BELUM masuk
 * hitungan, karena nominalnya belum tentu jadi. Ini pilihan yang sengaja:
 * angka yang ditampilkan ke publik lebih baik terlambat sedikit daripada
 * terlalu besar.
 *
 * Peserta on-the-spot ikut terhitung, dan itu justru penting: merekalah yang
 * akan mengisi sebagian besar target rekor MURI. Sebelum scope-nya diperluas,
 * seluruh pendaftar di lokasi tidak pernah muncul di angka mana pun.
 */
class Pld2026Statistik
{
    public const CACHE_KEY = 'pld2026.statistik';

    /**
     * Ringkasan angka landing page, atau null kalau tidak bisa dihitung.
     *
     * @return array{
     *     peserta:int,
     *     pendaftaran:int,
     *     donasi:int,
     *     hadir:int,
     *     target:int,
     *     persen:float|null,
     *     lengkap:bool
     * }|null
     */
    public function landingPage(): ?array
    {
        try {
            return Cache::remember(
                self::CACHE_KEY,
                (int) Pld2026Pengaturan::ambil('statistik_cache_detik', 300),
                function () {
                    return $this->hitung();
                }
            );
        } catch (\Throwable $e) {
            // Termasuk kegagalan cache store itu sendiri, bukan hanya query.
            Log::warning('Statistik Palestine Day 2026 tidak bisa dihitung: ' . $e->getMessage());

            return null;
        }
    }

    /**
     * Buang cache supaya angka dihitung ulang pada kunjungan berikutnya.
     *
     * Dipakai panitia lewat panel/console setelah memverifikasi pembayaran —
     * tanpa ini, angka baru menunggu masa cache habis lebih dulu.
     */
    public function segarkan(): void
    {
        try {
            Cache::forget(self::CACHE_KEY);
        } catch (\Throwable $e) {
            Log::warning('Gagal membuang cache statistik Palestine Day 2026: ' . $e->getMessage());
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Penghitungan
    |--------------------------------------------------------------------------
    | Dipanggil HANYA dari dalam Cache::remember(), jadi method ini boleh
    | melempar exception — penangkapnya ada di landingPage().
    */

    private function hitung(): array
    {
        // SUM(jumlah_peserta) dipakai, bukan COUNT(*) atas tabel peserta:
        // jumlah_peserta adalah angka yang dibekukan saat pendaftaran dibuat,
        // sehingga tidak berubah kalau baris peserta dirapikan menyusul.
        $ringkas = Pld2026Pendaftaran::query()
            ->terverifikasi()
            ->selectRaw('COUNT(*) AS pendaftaran, COALESCE(SUM(jumlah_peserta), 0) AS peserta, COALESCE(SUM(nominal_donasi), 0) AS donasi')
            ->first();

        $peserta = (int) ($ringkas->peserta ?? 0);
        $donasi = (int) round((float) ($ringkas->donasi ?? 0));
        $target = (int) Pld2026Pengaturan::ambil('target_peserta_muri', 0);

        return [
            'peserta' => $peserta,
            'pendaftaran' => (int) ($ringkas->pendaftaran ?? 0),
            'donasi' => $donasi,

            // Kehadiran hanya relevan saat hari-H, dan hanya bisa diisi panitia
            // lewat scan barcode. Nol di sini berarti belum ada yang dipresensi.
            'hadir' => (int) Pld2026Peserta::query()->hadir()->count(),

            'target' => $target,
            'persen' => $target > 0 ? round($peserta / $target * 100, 1) : null,

            // true kalau sudah ada sesuatu untuk ditampilkan. Dipakai view
            // supaya tidak menampilkan deretan angka nol di awal kampanye.
            'lengkap' => $peserta > 0 || $donasi > 0,
        ];
    }
}
