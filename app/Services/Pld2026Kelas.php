<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Palestine Day 2026 — daftar kelas dari API internal Sekolah Rabbani.
 *
 * MASALAH YANG DIPECAHKAN
 * -----------------------
 * Kolom Kelas di formulir pendaftaran dulunya isian bebas, jadi panitia tidak
 * punya cara tahu apakah kelas yang diketik itu benar-benar ada. Kit Macrame
 * diserahkan lewat wali kelas, jadi kelas yang salah tulis berarti kit yang
 * tidak sampai. Sekarang pilihannya diambil dari API kelas Sekolah Rabbani.
 *
 * TIGA HAL YANG JADI PERHATIAN KELAS INI
 * --------------------------------------
 *   1. TOKEN TIDAK PERNAH KE BROWSER. Pemanggilan API dilakukan di sisi
 *      server; yang dikirim ke klien hanya nama kelasnya. Token dibaca dari
 *      .env lewat config/pld2026.php dan tidak pernah ikut ter-render.
 *
 *   2. GAGAL DENGAN TENANG. Token salah, jaringan putus, atau JSON rusak
 *      menghasilkan null — bukan exception yang menggagalkan seluruh halaman
 *      pendaftaran. View memperlakukan null sebagai "daftar tidak tersedia"
 *      dan kolom Kelas kembali jadi isian teks biasa. Pendaftar yang tidak
 *      bisa memuat daftar tidak boleh jadi tidak bisa mendaftar.
 *
 *   3. KEGAGALAN DI-CACHE SEBENTAR. Tanpa itu, satu API yang mati akan
 *      dipanggil ulang setiap kali pendaftar berpindah unit. Kegagalan
 *      disimpan lebih singkat daripada keberhasilan supaya gangguan sesaat
 *      tidak mematikan fitur ini selama satu jam penuh.
 *
 * Kelas ini SENGAJA tidak tahu apa-apa soal kota dan unit — ia hanya menerima
 * kode sekolah dan jenjang. Yang berurusan dengan data internal adalah
 * App\Services\Pld2026Lokasi, yang berurusan dengan dunia luar adalah kelas
 * ini.
 *
 * APA YANG DISARING
 * -----------------
 * Hanya baris yang memenuhi SEMUA ini:
 *
 *   - `status == 1`                          (instruksi panitia)
 *   - `id_sekolah` sama dengan kode sekolah unit terpilih
 *   - `tingkat.grup_jenjang` sama dengan jenjang unit terpilih
 *   - `tingkat.status == 1`, bila field itu ada
 *
 * Penyaringan jenjang itulah yang membuat ARCSD (SD Bandung) tidak melihat
 * kelas Kober dan TK Bandung — ketiganya berkode sekolah ARC, jadi tanpa
 * saringan ini pendaftar SD akan disuguhi daftar kelas Kober.
 *
 * Satu kelonggaran yang disengaja: kalau objek `tingkat` TIDAK ADA pada sebuah
 * baris (bentuk payload lama, sebelum `tingkat` ikut dikirim), baris itu tetap
 * dipakai dan hanya disaring per sekolah. AKIBATNYA baris seperti itu muncul
 * di SETIAP jenjang sekolah tersebut — unit KB ikut melihatnya, begitu juga
 * unit SD.
 *
 * Itu memang yang diinginkan: tanpa `tingkat` tidak ada cara tahu jenjang
 * sebuah kelas, dan memilih antara "tampilkan di semua jenjang" dengan
 * "buang" berarti memilih antara daftar agak panjang dengan daftar kosong.
 * Daftar kosong akan menjatuhkan kolom Kelas ke mode manual padahal datanya
 * sebenarnya ada. Selama API mengirim `tingkat` — dan sekarang ia mengirim —
 * cabang ini tidak pernah menyala.
 */
class Pld2026Kelas
{
    /**
     * Satu kunci untuk seluruh daftar, bukan satu kunci per sekolah: API-nya
     * mengembalikan semuanya sekaligus, dan penyaringan dilakukan di sini.
     */
    public const CACHE_KEY = 'pld2026.kelas_api.daftar';

    /**
     * Kelas milik satu sekolah dan satu jenjang, terurut dari jenjang terendah.
     *
     * @param  string      $idSekolah  kode sekolah, mis. 'ARC'
     * @param  string      $jenjang    'KB' | 'TK' | 'SD' | 'SMP'
     * @return array<int, array{nama:string, tingkat:string}>|null
     *         null  = daftar tidak bisa dimuat (token kosong/salah, jaringan,
     *                 JSON rusak) — pemanggil harus menyediakan isian manual.
     *         array = daftar berhasil dimuat. Boleh KOSONG, dan kosong berarti
     *                 unit ini memang belum punya kelas terdaftar.
     */
    public function untukSekolah($idSekolah, $jenjang): ?array
    {
        $semua = $this->daftar();

        if ($semua === null) {
            return null;
        }

        $idSekolah = trim((string) $idSekolah);
        $jenjang   = trim((string) $jenjang);

        if ($idSekolah === '') {
            return [];
        }

        $cocok = [];

        foreach ($semua as $baris) {
            if (! is_array($baris)) {
                continue;
            }

            if ((int) ($baris['status'] ?? 0) !== 1) {
                continue;
            }

            if (strcasecmp(trim((string) ($baris['id_sekolah'] ?? '')), $idSekolah) !== 0) {
                continue;
            }

            $nama = trim((string) ($baris['nama_kelas'] ?? ''));

            if ($nama === '') {
                continue;
            }

            $tingkat = (isset($baris['tingkat']) && is_array($baris['tingkat']))
                ? $baris['tingkat']
                : null;

            if ($tingkat !== null) {
                if (isset($tingkat['status']) && (int) $tingkat['status'] !== 1) {
                    continue;
                }

                $grup = trim((string) ($tingkat['grup_jenjang'] ?? ''));

                // Dua-duanya harus terisi sebelum dibandingkan: jenjang yang
                // kosong di master unit bukan alasan untuk membuang seluruh
                // daftar.
                if ($grup !== '' && $jenjang !== '' && strcasecmp($grup, $jenjang) !== 0) {
                    continue;
                }
            }

            $cocok[] = [
                'nama'    => $nama,
                'tingkat' => $tingkat !== null ? trim((string) ($tingkat['nama_tingkat'] ?? '')) : '',
                'seq'     => $tingkat !== null ? (int) ($tingkat['seq'] ?? 0) : 0,
            ];
        }

        // Terurut dari jenjang terendah (Kober → TK A → Kelas 1 → …). `seq`
        // datang dari API; kalau tidak ada, urutan abjad jadi cadangan supaya
        // daftarnya tetap stabil antar pemuatan.
        usort($cocok, function ($a, $b) {
            if ($a['seq'] !== $b['seq']) {
                return $a['seq'] <=> $b['seq'];
            }

            return strcasecmp($a['nama'], $b['nama']);
        });

        // Dua kelas boleh punya nama sama (mis. dua "Abu Bakar Ash-Shiddiq" di
        // jenjang yang sama). Bagi pendaftar keduanya tidak bisa dibedakan,
        // dan yang disimpan ke kolom `kelas` memang hanya namanya — jadi
        // tampilkan sekali saja.
        $hasil = [];
        $sudah = [];

        foreach ($cocok as $item) {
            $kunci = mb_strtolower($item['nama']);

            if (isset($sudah[$kunci])) {
                continue;
            }

            $sudah[$kunci] = true;
            $hasil[] = ['nama' => $item['nama'], 'tingkat' => $item['tingkat']];
        }

        return $hasil;
    }

    /**
     * Seluruh daftar kelas dari API, atau null bila tidak bisa diambil.
     *
     * @return array<int, array>|null
     */
    public function daftar(): ?array
    {
        try {
            $data = Cache::get(self::CACHE_KEY);

            // null di sini berarti "belum pernah di-cache", bukan "gagal
            // diambil" — kegagalan disimpan sebagai false supaya keduanya
            // bisa dibedakan. Cache::remember tidak bisa membedakan ini.
            if ($data === null) {
                $data = $this->ambil() ?? false;

                Cache::put(
                    self::CACHE_KEY,
                    $data,
                    $data === false
                        ? (int) config('pld2026.kelas_api.cache_gagal_detik', 60)
                        : (int) config('pld2026.kelas_api.cache_detik', 3600)
                );
            }
        } catch (\Throwable $e) {
            // Termasuk kegagalan cache store itu sendiri, bukan hanya HTTP.
            Log::warning('Daftar kelas Palestine Day 2026 tidak bisa dimuat: ' . $e->getMessage());

            return null;
        }

        return $data === false ? null : $data;
    }

    /**
     * Panggilan HTTP sesungguhnya. Dipanggil HANYA dari daftar(), jadi
     * kegagalannya sudah ditangani di sana.
     *
     * @return array<int, array>|null
     */
    private function ambil(): ?array
    {
        $konfig = (array) config('pld2026.kelas_api', []);
        $token  = trim((string) ($konfig['token'] ?? ''));

        if ($token === '') {
            // Bukan kesalahan: ini keadaan yang memang disiapkan. Panitia
            // memakai kolom Kelas sebagai isian manual selama tokennya belum
            // dipasang.
            Log::warning('Token API kelas Palestine Day 2026 belum diisi — kolom Kelas memakai isian manual.');

            return null;
        }

        try {
            $respons = Http::withHeaders([
                'X-GenInternal-Token' => $token,
                'Accept'              => 'application/json',
            ])->timeout((int) ($konfig['timeout'] ?? 8))->get((string) $konfig['url']);

            if (! $respons->successful()) {
                Log::warning('API kelas Palestine Day 2026 menolak permintaan: HTTP ' . $respons->status());

                return null;
            }

            $data = $respons->json('data');

            return is_array($data) ? $data : null;
        } catch (\Throwable $e) {
            Log::warning('API kelas Palestine Day 2026 tidak terjangkau: ' . $e->getMessage());

            return null;
        }
    }
}
