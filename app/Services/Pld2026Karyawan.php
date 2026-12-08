<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Palestine Day 2026 — lokasi kerja karyawan, dari API internal Sekolah Rabbani.
 *
 * MASALAH YANG DIPECAHKAN
 * -----------------------
 * Panitia yang menginput pendaftaran di lokasi acara sudah jelas unit
 * kerjanya — ia berdiri di unit itu. Memintanya memilih kota dan unit dari
 * dropdown setiap kali mendaftarkan orang bukan hanya lambat di depan antrean,
 * tetapi juga membuka peluang salah pilih: pendaftar di meja TK Cimahi bisa
 * tercatat di unit lain, dan kit Macrame-nya tidak sampai.
 *
 * Jadi unit dibaca dari akun panitia, lewat endpoint karyawan aplikasi
 * sekolah.
 *
 *--------------------------------------------------------------------------
 * BENTUK BALIKAN, DAN MENGAPA KUNCI YANG DIBACA HANYA SATU
 *--------------------------------------------------------------------------
 * Endpoint `gen/v1/karyawan/{nik}` (routes/api.php aplikasi sekolah) menjawab
 * dengan sampul yang tetap — `success`, `message`, `data` — dan isi `data`
 * bergantung pada siapa yang ditemukan:
 *
 *   {data: {unit_id, id_lokasi, nama, jenjang}}
 *       Karyawan yang punya baris di data kepegawaian. INI yang berisi lokasi.
 *
 *   {data: {…objek user…}}
 *       Akun yang dicocokkan ke `users.no_hp` — tidak memuat unit sama sekali.
 *       Bukan kegagalan: akun admin menyimpan nomor HP di no_hp, sedangkan
 *       panitia sekolah menyimpan NIK. Keduanya sah, dan hanya yang ber-NIK
 *       yang punya baris di data kepegawaian.
 *
 * Karena itu yang menentukan bukan ada-tidaknya `data`, melainkan ada-tidaknya
 * `unit_id` di dalamnya. `id_lokasi`, `nama`, dan `jenjang` ikut dikirim
 * endpoint, tetapi SENGAJA tidak dibaca: unit, nama unit, kode sekolah, dan
 * kota semuanya diambil dari master lokasi supaya halaman panitia menampilkan
 * hal yang persis sama dengan formulir online. Balikan API dipakai sebagai
 * KUNCI saja — lihat lokasi().
 *
 * CATATAN PERUBAHAN: kuncinya dulu bernama `lokasi_id`, dan `id_lokasi` tidak
 * ikut dikirim. Sekarang namanya `unit_id`. Kalau bentuknya berubah lagi, yang
 * perlu disesuaikan hanya pembacaan di lokasi() dan konstanta KUNCI_UNIT.
 *
 * Karena itu kelas ini mengembalikan STATUS, bukan sekadar null/isi. Pemanggil
 * harus bisa membedakan "API menjawab, memang tidak ada lokasinya" dari "API
 * tidak bisa dihubungi" — yang pertama berarti unit diisi manual, yang kedua
 * juga, tetapi hanya yang kedua yang perlu dicatat sebagai gangguan.
 *
 *--------------------------------------------------------------------------
 * TIGA HAL YANG MENENTUKAN BENTUK KELAS INI
 *--------------------------------------------------------------------------
 *   1. TIDAK PERNAH MELEMPAR EXCEPTION, dan tidak pernah menahan halaman.
 *      Panitia di lokasi acara tidak boleh gagal mendaftarkan orang karena
 *      sebuah API tidak bisa dihubungi. Kegagalan apa pun berakhir dengan unit
 *      diisi manual, dan halaman tetap ter-render.
 *
 *   2. TOKEN TIDAK PERNAH KE BROWSER. Pemanggilan dilakukan di sisi server;
 *      token dibaca dari .env lewat config/pld2026.php.
 *
 *   3. KEGAGALAN DI-CACHE SEBENTAR. Sama seperti Pld2026Kelas, dan dengan
 *      alasan yang sama: satu API yang mati jangan dipanggil ulang setiap kali
 *      panitia memuat ulang halaman.
 *
 *--------------------------------------------------------------------------
 * unit_id BUKAN id_lokasi
 *--------------------------------------------------------------------------
 * Balikannya memuat DUA kode yang mirip dan mudah tertukar:
 *
 *   unit_id   = 'UBRSMP'  -> mst_lokasi_sub.id        (menjadi kolom `unit`)
 *   id_lokasi = 'UBR'     -> mst_lokasi_sub.id_lokasi (kode sekolah induk)
 *
 * Keduanya dipakai, untuk hal yang berbeda: `unit_id` menunjuk unit tempat
 * pendaftar berada, sedangkan `id_lokasi` adalah kunci peta ujung kode unik
 * on-the-spot (lihat Pld2026KodeUnik::UJUNG_UNIT_OTS). Tertukar berarti ujung
 * kode unik tidak ketemu dan nominal pendaftar tidak lagi mencerminkan
 * unitnya — tanpa error apa pun yang menandainya.
 *
 * `id_lokasi` sengaja TIDAK dibaca langsung dari balikan, melainkan diambil
 * lewat master lokasi bersama `unit`. Kalau keduanya dibaca dari sumber yang
 * berbeda, satu baris master yang tidak sinkron dengan HR akan menghasilkan
 * pasangan unit–sekolah yang tidak pernah ada di dropdown mana pun.
 */
class Pld2026Karyawan
{
    /**
     * Awalan NIK yang menandai karyawan punya baris di data kepegawaian.
     *
     * Disalin dari endpoint aplikasi sekolah, tempat percabangan yang sama
     * dipakai. Kalau aturan itu berubah di sana, di sini pun harus ikut —
     * itulah sebabnya nilainya tidak disebar ke beberapa tempat.
     */
    public const AWALAN_NIK_HR = 'Y20';

    /**
     * Kunci balikan API yang memuat id unit (mst_lokasi_sub.id).
     *
     * Dipisahkan jadi konstanta karena inilah SATU-SATUNYA penghubung antara
     * kelas ini dan bentuk balikan endpoint. Nama kuncinya sudah pernah
     * berubah sekali (`lokasi_id` -> `unit_id`), dan waktu itu yang harus
     * dicari adalah literal string yang tersebar — dengan konstanta ini,
     * perubahan berikutnya cukup di satu baris.
     */
    private const KUNCI_UNIT = 'unit_id';

    /**
     * Status balikan — sengaja berupa konstanta supaya pemanggil tidak
     * menulis string yang sama sebagai literal di beberapa tempat.
     */
    public const DAPAT_LOKASI = 'dapat_lokasi';
    public const TANPA_LOKASI = 'tanpa_lokasi';
    public const GAGAL        = 'gagal';

    /** Awalan kunci cache per-NIK. */
    private const CACHE_PREFIX = 'pld2026.karyawan.';

    /**
     * Namanya sengaja `$masterLokasi`, bukan `$lokasi`: kelas ini punya method
     * bernama lokasi(), dan PHP memang memisahkan properti dari method
     * sehingga keduanya bisa hidup berdampingan — tetapi `$this->lokasi` dan
     * `$this->lokasi()` yang berdampingan di satu berkas adalah jebakan bagi
     * siapa pun yang menyuntingnya nanti.
     */
    public function __construct(private Pld2026Lokasi $masterLokasi)
    {
    }

    /**
     * Lokasi kerja satu karyawan.
     *
     * Selalu mengembalikan array dengan kunci yang sama, apa pun hasilnya,
     * supaya pemanggil tidak perlu memeriksa keberadaan kunci satu per satu:
     *
     *   status       salah satu dari DAPAT_LOKASI / TANPA_LOKASI / GAGAL
     *   unit         mst_lokasi_sub.id  (mis. 'UBRSMP') — untuk kolom `unit`
     *   kode_sekolah mst_lokasi_sub.id_lokasi (mis. 'ARC') — kunci ujung kode unik
     *   unit_nama    nama unit yang bisa dibaca manusia (mis. 'TK Bandung')
     *   kota         kota yang harus DISIMPAN, sudah lewat KOTA_GABUNGAN
     *   pesan        penjelasan singkat untuk ditampilkan ke panitia
     *
     * @param  string $nik  NIK karyawan. Untuk panitia sekolah, nilainya ada di
     *                      kolom users.no_hp — lihat Pld2026Panitia::identitas().
     */
    public function lokasi(string $nik): array
    {
        $kosong = $this->kosong();

        $nik = trim($nik);

        if ($nik === '') {
            return $kosong + [
                'status' => self::TANPA_LOKASI,
                'pesan'  => 'Akun ini tidak punya NIK/nomor HP yang bisa dicari, jadi unit diisi manual.',
            ];
        }

        $jawaban = $this->cache($nik);

        if ($jawaban === null) {
            return $kosong + [
                'status' => self::GAGAL,
                'pesan'  => 'Data kepegawaian tidak bisa dihubungi — unit diisi manual.',
            ];
        }

        // Cabang "tanpa lokasi": API menjawab, tetapi jawabannya tidak memuat
        // unit (akun tanpa baris di data kepegawaian). Bukan gangguan.
        //
        // `isset`, bukan `array_key_exists`: `unit_id` yang bernilai null
        // artinya sama saja dengan tidak ada, dan keduanya lebih tepat jatuh
        // ke pesan "tidak terhubung ke unit" daripada ke pesan master lokasi
        // di bawah — yang akan menuduh master tidak punya unit yang sebenarnya
        // belum pernah disebut.
        $data = $jawaban['data'] ?? null;

        if (! is_array($data) || ! isset($data[self::KUNCI_UNIT])) {
            return $kosong + [
                'status' => self::TANPA_LOKASI,
                'pesan'  => 'Akun ini tidak terhubung ke unit mana pun di data kepegawaian, jadi unit diisi manual.',
            ];
        }

        $unit = trim((string) $data[self::KUNCI_UNIT]);

        // Unitnya diperiksa ke master lokasi, bukan dipercaya begitu saja.
        // Dua sebabnya: API bisa mengembalikan unit yang sudah dinonaktifkan,
        // dan kolom `unit` di tabel pendaftaran divalidasi max:6 sehingga
        // nilai yang aneh akan ditolak saat menyimpan — lebih baik ketahuan
        // sekarang, selagi masih bisa jatuh ke pengisian manual.
        $detail = $this->masterLokasi->detail($unit);

        if ($detail === null) {
            Log::warning('PLD2026: API karyawan mengembalikan unit yang tidak dikenal atau tidak aktif', [
                'nik'  => $nik,
                'unit' => $unit,
            ]);

            return $kosong + [
                'status' => self::TANPA_LOKASI,
                'pesan'  => 'Unit kerja pada data kepegawaian tidak terdaftar di master lokasi, jadi unit diisi manual.',
            ];
        }

        return [
            'status'       => self::DAPAT_LOKASI,
            'unit'         => (string) $detail->id,
            'kode_sekolah' => (string) $detail->id_lokasi,
            'unit_nama'    => (string) $detail->sublokasi,

            // Kotanya diturunkan dari unit, BUKAN diambil dari balikan API —
            // balikannya memang tidak memuat kota. Lihat
            // Pld2026Lokasi::kotaDariUnit() untuk alasan nilainya harus sama
            // dengan yang dicatat formulir online.
            'kota'         => $this->masterLokasi->kotaDariUnit($detail->id),

            'pesan'        => 'Unit kerja terisi otomatis dari data kepegawaian.',
        ];
    }

    /**
     * Bentuk balikan saat tidak ada lokasi yang bisa dipakai.
     *
     * Ditaruh di satu tempat supaya keenam jalur keluar di atas menghasilkan
     * kunci yang persis sama — kalau salah satu lupa menyertakan sebuah kunci,
     * view akan mengaksesnya dan memunculkan warning, bukan pesan yang jelas.
     */
    private function kosong(): array
    {
        return [
            'unit'         => null,
            'kode_sekolah' => null,
            'unit_nama'    => null,
            'kota'         => null,
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Cache
    |--------------------------------------------------------------------------
    */

    /**
     * Jawaban API untuk satu NIK, dari cache bila masih segar.
     *
     * Mengembalikan null HANYA untuk kegagalan. Pembedaannya sama seperti
     * Pld2026Kelas: null berarti "belum pernah di-cache", false berarti "sudah
     * dicoba dan gagal" — Cache::remember tidak bisa membedakan keduanya,
     * sehingga kegagalan akan ikut disimpan selama masa cache keberhasilan.
     */
    private function cache(string $nik): ?array
    {
        $kunci = self::CACHE_PREFIX . $nik;

        try {
            $data = Cache::get($kunci);

            if ($data === null) {
                $data = $this->ambil($nik) ?? false;

                Cache::put(
                    $kunci,
                    $data,
                    $data === false
                        ? (int) config('pld2026.karyawan_api.cache_gagal_detik', 60)
                        : (int) config('pld2026.karyawan_api.cache_detik', 300)
                );
            }
        } catch (\Throwable $e) {
            // Termasuk kegagalan cache store itu sendiri, bukan hanya HTTP.
            Log::warning('PLD2026: data karyawan tidak bisa dimuat — ' . $e->getMessage());

            return null;
        }

        return $data === false ? null : $data;
    }

    /**
     * Panggilan HTTP sesungguhnya. Dipanggil HANYA dari cache(), jadi
     * kegagalannya sudah ditangani di sana.
     *
     * @return array|null null untuk setiap kegagalan, tanpa terkecuali
     */
    private function ambil(string $nik): ?array
    {
        $konfig = (array) config('pld2026.karyawan_api', []);
        $token  = trim((string) ($konfig['token'] ?? ''));

        if ($token === '') {
            // Bukan kesalahan: ini keadaan yang memang disiapkan. Halaman
            // on-the-spot memakai pengisian unit manual selama tokennya belum
            // dipasang. Karena itu warning, bukan error — kalau dicatat
            // sebagai error, ia akan menutupi error sungguhan di log.
            Log::warning('Token API karyawan Palestine Day 2026 belum diisi — unit diisi manual.');

            return null;
        }

        $url = rtrim((string) ($konfig['url'] ?? ''), '/');

        if ($url === '') {
            Log::warning('Alamat API karyawan Palestine Day 2026 kosong — unit diisi manual.');

            return null;
        }

        try {
            $respons = Http::withHeaders([
                'X-GenInternal-Token' => $token,
                'Accept'              => 'application/json',
            ])
                ->timeout((int) ($konfig['timeout'] ?? 8))
                // NIK di-encode, bukan ditempel apa adanya: nilainya datang
                // dari kolom no_hp yang bisa berisi karakter apa saja, dan
                // tanpa ini satu karakter ganjil membuat URL-nya rusak.
                ->get($url . '/' . rawurlencode($nik));

            // 404 bukan gangguan: endpoint-nya memang menjawab begitu untuk
            // NIK yang tidak terdaftar. Dibedakan dari kegagalan supaya
            // pesannya tidak berbunyi "tidak bisa dihubungi" padahal API-nya
            // menjawab dengan jelas.
            if ($respons->status() === 404) {
                return ['data' => null];
            }

            if (! $respons->successful()) {
                Log::warning('API karyawan Palestine Day 2026 menolak permintaan: HTTP ' . $respons->status());

                return null;
            }

            $data = $respons->json();

            return is_array($data) ? $data : null;
        } catch (\Throwable $e) {
            Log::warning('API karyawan Palestine Day 2026 tidak terjangkau: ' . $e->getMessage());

            return null;
        }
    }
}
