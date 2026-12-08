<?php

namespace App\Http\Controllers;

use App\Models\Pld2026NotifUlangLog;
use App\Models\Pld2026Pendaftaran;
use App\Services\Pld2026Email;
use App\Services\Pld2026Pengaturan;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;

/**
 * API pengingat email Palestine Day 2026.
 *
 *     GET /api/pld2026/pengingat?token=<rahasia>&tipe_email=<jenis>
 *
 * Dua email yang sudah lama punya view dan method pengirimnya di Pld2026Email
 * — email 3 `pengingat-bayar` dan email 5 `pengingat-hari-h` — belum punya
 * pemicu sampai endpoint ini ada. Docblock kedua method itu menyebutnya
 * sendiri: "Belum ada pemicunya: panitia akan memanggilnya dari API/cron yang
 * dibuat menyusul."
 *
 * =============================================================================
 * BEDANYA DENGAN POST /api/pld2026/verifikasi
 * =============================================================================
 * Endpoint itu bekerja atas SATU id_pendaftaran yang dikirim pemanggil.
 * Endpoint ini bekerja atas SELEKSI WAKTU: pemanggil tidak menyebut siapa
 * penerimanya, cukup menyebut hari ini dan jenis pengingatnya — server yang
 * memutuskan siapa yang menerima. Pemanggilnya cukup satu cron harian dari
 * project sebelah, tanpa perlu tahu isi tabel pendaftaran.
 *
 * Karena itu ia GET, bukan POST, dan itu bukan pelanggaran aturan "GET tidak
 * boleh mengubah apa pun": yang diubahnya hanya riwayat pengiriman di
 * pl_2026_notif_ulang_log. Status pembayaran, nominal, dan pencatatan donasi
 * TIDAK PERNAH disentuh — mengirim pengingat tidak mungkin menandai pendaftar
 * lunas, sekalipun satu parameter salah isi. Itu sebabnya endpoint ini TIDAK
 * memakai mode verifikasi milik Pld2026VerifikasiController.
 *
 * Aman dipanggil berulang: seluruh jalurnya idempoten. Lihat DUA PENJAGA DI
 * BAWAH.
 *
 * =============================================================================
 * DUA PENJAGA, DAN KENAPA HARUS DUA
 * =============================================================================
 * 1. KECOCOKAN TANGGAL YANG PERSIS. Pengingat bayar memilih yang `tgl_daftar`
 *    = hari ini − 3 hari, bukan `<=`. Dengan `<=`, HIT tanggal 3 Oktober ikut
 *    mengirim ulang ke yang mendaftar 30 September dan sebelumnya, dan orang
 *    yang sudah diingatkan kemarin akan diingatkan lagi tiap hari sampai ia
 *    membayar.
 *
 * 2. RIWAYAT PENGIRIMAN. Penjaga pertama saja belum cukup: HIT dua kali di
 *    hari yang sama tetap mengirim dua kali, karena keduanya melihat tanggal
 *    yang sama. Jadi sebelum mengirim, id_pendaftaran yang sudah punya baris
 *    BERSTATUS TERKIRIM untuk jenis ini di pl_2026_notif_ulang_log dilewati.
 *
 *    Yang diperiksa hanya baris `terkirim`. Baris `gagal` justru harus dicoba
 *    lagi pada HIT berikutnya — itulah satu-satunya kesempatan pendaftar
 *    menerima suratnya, dan daftar kerja panitia juga dibaca dari sana.
 *
 * Kirim ulang untuk SATU orang yang tetap tidak menerima emailnya dilakukan
 * lewat POST /api/pld2026/verifikasi (tipe_email + id_pendaftaran), yang sudah
 * punya mode kirim-saja. Endpoint ini tidak menyediakan "paksa kirim ulang":
 * satu-satunya tugasnya adalah memutuskan siapa yang belum pernah dikirimi.
 *
 * =============================================================================
 * &uji=1 — DAFTAR PENERIMA TANPA MENGIRIM
 * =============================================================================
 * Endpoint ini mengirim surat ke banyak orang sekaligus lewat akun Gmail
 * panitia, yang dibatasi sekitar 500 penerima per hari. Tanpa mode uji,
 * satu-satunya cara memeriksa "siapa yang akan menerima" adalah mengirimnya.
 * Dengan `uji=1`, seluruh penyaringan tetap dikerjakan — termasuk penjaga
 * tanggal, gerbang batas, dan riwayat pengiriman — tetapi tidak ada satu pun
 * email yang keluar dan tidak ada baris log yang ditulis. Cocok dipakai
 * sehari sebelum cron yang sungguhan dipasang.
 *
 * =============================================================================
 * ARTI `dijalankan: false`
 * =============================================================================
 * Bukan kegagalan, dan pemanggil TIDAK perlu mengulang hari itu. Artinya
 * endpoint ini sengaja tidak melakukan apa pun, dan `alasan` menyebutkan
 * sebabnya dengan kata. Yang paling sering: HIT di luar jendela tanggal yang
 * memang sempit — pengingat H-1 hanya hidup di hari H-1, dan pengingat bayar
 * hanya sampai tiga hari setelah batas pendaftaran.
 *
 * Balasan selalu HTTP 200 kecuali masukannya salah (422) atau tokennya tidak
 * cocok (403, dari middleware). Endpoint yang membalas galat hanya karena
 * "hari ini bukan harinya" akan membuat cron mencatat kegagalan tiap hari.
 */
class Pld2026PengingatController extends Controller
{
    /**
     * Jenis email yang boleh diminta lewat endpoint ini.
     *
     * Keduanya adalah PENGINGAT — email yang penerimanya ditentukan waktu,
     * bukan id. Jenis lain sengaja ditolak:
     *
     *   pendaftaran / terverifikasi   dikirim untuk satu pendaftaran yang baru
     *                                 terjadi, bukan atas dasar tanggal.
     *                                 Jalurnya POST /api/pld2026/verifikasi.
     *   akses                         isinya daftar semua pendaftaran milik
     *                                 satu alamat email, tidak bisa dibangun
     *                                 dari sebaris pendaftaran mana pun.
     *
     * Daftarnya TIDAK diturunkan dari Pld2026Email::jenis() di sini, berbeda
     * dari jenisYangBoleh() di Pld2026VerifikasiController. Yang di sana
     * "jenis apa pun yang bisa dibangun dari id_pendaftaran"; yang di sini
     * "jenis apa yang penerimanya ditentukan waktu" — dan tidak ada penanda
     * itu di Pld2026Email::jenis(), jadi menurunkannya justru akan salah.
     */
    private const JENIS = ['pengingat-bayar', 'pengingat-hari-h'];

    /**
     * Jarak hari pengingat bayar dari tanggal pendaftaran.
     *
     * Kecocokannya PERSIS pada tanggal ini — lihat catatan panah `=` di
     * Pld2026Pendaftaran::scopeMenungguPembayaranPada().
     */
    private const JEDA_PENGINGAT_BAYAR = 3;

    /**
     * Berapa hari sesudah batas pendaftaran endpoint ini masih bekerja.
     *
     * Diukur dari tanggal batasnya, dan jendelanya TERMASUK hari batas itu
     * sendiri: batas 4 November berarti pengingat masih jalan pada 4, 5, dan
     * 6 November, lalu berhenti pada 7 November. Sesudah itu tidak ada lagi
     * pendaftar baru yang perlu diingatkan, dan surat yang datang setelah
     * acara mendekat hanya membingungkan.
     */
    private const TOLERANSI_LEWAT_BATAS = 3;

    /**
     * Nama bulan Indonesia -> Inggris.
     *
     * Perlu ada karena `hari_h.tanggal` diisi panitia sebagai teks bebas, dan
     * contoh pengisian yang tertulis di dokumentasi pengaturan — bahkan di
     * komentar view _acara.blade.php — adalah bentuk Indonesia:
     * "Sabtu, 14 Maret 2026". PHP tidak mengenal "Maret": DateTime akan
     * melemparkan galat pada string itu, sehingga tanpa pemetaan ini endpoint
     * H-1 mati diam-diam justru di hari yang paling penting.
     */
    private const BULAN_ID = [
        'januari'   => 'January',
        'februari'  => 'February',
        'maret'     => 'March',
        'april'     => 'April',
        'mei'       => 'May',
        'juni'      => 'June',
        'juli'      => 'July',
        'agustus'   => 'August',
        'september' => 'September',
        'oktober'   => 'October',
        'november'  => 'November',
        'desember'  => 'December',
    ];

    /**
     * Nama hari Indonesia yang dibuang sebelum tanggalnya dibaca.
     *
     * Ditulis sebagai satu pola, bukan array, karena 'Jum'at' memuat tanda
     * petik yang akan memotong batas kata kalau dipisah-pisah.
     */
    private const POLA_HARI_ID = "/\b(senin|selasa|rabu|kamis|jumat|jum'at|sabtu|minggu|ahad)\b/i";

    /** Nilai kolom `sumber` di pl_2026_notif_ulang_log untuk jalur ini. */
    private const SUMBER = 'api';

    /** @var Pld2026Email */
    private $email;

    public function __construct(Pld2026Email $email)
    {
        $this->email = $email;
    }

    /**
     * Terima dan proses satu permintaan.
     */
    public function kirim(Request $request)
    {
        $jenis = trim((string) $request->query('tipe_email', ''));

        if (!in_array($jenis, self::JENIS, true)) {
            return response()->json([
                'message' => 'tipe_email wajib diisi, dan harus salah satu dari daftar ini.',
                'tipe_email' => $jenis,
                'jenis_yang_ada' => self::JENIS,
            ], 422);
        }

        // Waktu diambil SEKALI di sini, bukan now() di dalam masing-masing
        // cabang. Satu permintaan yang melewati tengah malam WIB di sela
        // penyaringan akan memakai dua tanggal yang berbeda, dan itu cukup
        // untuk membuat daftar penerimanya tidak bisa dipertanggungjawabkan.
        $hariIni = Carbon::now()->startOfDay();
        $uji = $this->benar($request->query('uji'));

        return $jenis === 'pengingat-bayar'
            ? $this->pengingatBayar($hariIni, $uji)
            : $this->pengingatHariH($hariIni, $uji);
    }

    /* =================================================================
     | Email 3 — pengingat bayar
     ================================================================= */

    /**
     * Kirim pengingat ke yang mendaftar TEPAT tiga hari lalu dan belum bayar.
     */
    private function pengingatBayar(Carbon $hariIni, bool $uji): \Illuminate\Http\JsonResponse
    {
        $jenis = 'pengingat-bayar';

        // Sasaran dihitung SEBELUM gerbang batas, supaya `tanggal_sasaran` di
        // balasan tetap menjawab "HIT hari ini menyasar tanggal berapa" walau
        // pengirimannya dihentikan. Kalau dihitung sesudahnya, balasan yang
        // dihentikan akan mengisi kolom itu dengan tanggal hari ini — angka
        // yang tampak masuk akal tapi bukan jawaban dari pertanyaannya.
        $sasaran = $hariIni->copy()->subDays(self::JEDA_PENGINGAT_BAYAR);

        $lewat = $this->lewatBatasPendaftaran($hariIni);

        if ($lewat !== null) {
            return $this->balas($jenis, false, $lewat, $sasaran, $uji);
        }

        $kandidat = Pld2026Pendaftaran::with('peserta')
            ->menungguPembayaranPada($sasaran)
            ->get();

        // dd($kandidat);

        $hasil = $this->kirimKe($jenis, $kandidat, $uji);

        return $this->balas($jenis, true, null, $sasaran, $uji, $hasil);
    }

    /**
     * Sudah lewat jendela sesudah batas pendaftaran? Pesan alasannya, atau null.
     *
     * Dua keadaan diperlakukan berbeda, dan bedanya disengaja:
     *
     *   batas_pendaftaran KOSONG -> gerbangnya tidak ada, jalur lanjut.
     *     Pengaturan yang sengaja dikosongkan panitia berarti pendaftaran
     *     dibuka tanpa tenggat (lihat Pld2026Pengaturan::ambil()), dan
     *     menahan pengingat karenanya akan mematikan fitur ini secara diam-diam
     *     justru ketika jadwalnya sedang digeser.
     *
     *   batas_pendaftaran ADA tapi tidak terbaca -> jalur BERHENTI.
     *     Kebalikannya yang benar di sini: nilai yang tidak bisa dibaca
     *     tanggalnya adalah tanda ada yang salah isi, dan menebak-nebak
     *     tanggalnya berarti mengirim pengingat ke seluruh pendaftar lama.
     */
    private function lewatBatasPendaftaran(Carbon $hariIni): ?string
    {
        $batas = trim((string) Pld2026Pengaturan::ambil('batas_pendaftaran', ''));

        if ($batas === '') {
            return null;
        }

        try {
            $batas = Carbon::parse($batas)->startOfDay();
        } catch (\Throwable $e) {
            Log::warning('PLD2026: batas_pendaftaran tidak bisa dibaca, pengingat bayar tidak dijalankan', [
                'nilai' => $batas,
                'error' => $e->getMessage(),
            ]);

            return 'batas_pendaftaran tidak bisa dibaca sebagai tanggal, jadi tidak ada yang '
                . 'dikirim. Perbaiki pengaturannya lebih dulu.';
        }

        // `>=`, bukan `>`: yang menghitung adalah tanggalnya, bukan jamnya.
        // Batas 4 November pukul 14.00 dan toleransi tiga hari menghasilkan
        // 7 November pukul 14.00; dibulatkan ke awal hari, itulah saat
        // jendelanya benar-benar tutup.
        if ($hariIni->greaterThanOrEqualTo($batas->copy()->addDays(self::TOLERANSI_LEWAT_BATAS))) {
            return 'Sudah lewat ' . self::TOLERANSI_LEWAT_BATAS . ' hari dari batas pendaftaran ('
                . $batas->format('d-m-Y') . '), jadi pengingat bayar tidak dijalankan lagi.';
        }

        return null;
    }

    /* =================================================================
     | Email 5 — pengingat H-1
     ================================================================= */

    /**
     * Kirim pengingat sehari sebelum acara, ke yang pembayarannya terverifikasi.
     *
     * Penerimanya HANYA status_bayar 'terverifikasi'. Peserta on-the-spot
     * (status 'terverifikasi_ots') tidak ikut: mereka membayar di meja pada
     * hari acara, dan pengingat sehari sebelumnya tidak berlaku untuk mereka.
     * Karena itu di sini dipakai `where('status_bayar', ...)`, BUKAN
     * Pld2026Pendaftaran::scopeTerverifikasi() yang mencakup keduanya.
     *
     * MATI SECARA BAWAAN. Karena penerimanya seluruh pendaftar terverifikasi
     * dalam satu HIT, email ini bisa melampaui kuota harian akun Gmail panitia
     * (±500 penerima/hari) dan ikut mematikan email pendaftaran serta
     * verifikasi. Saklarnya `pld2026.pengingat_hari_h_aktif` di
     * config/pld2026.php; selama false, endpoint membalas `dijalankan: false`
     * dengan alasan yang menyebut saklar itu.
     */
    private function pengingatHariH(Carbon $hariIni, bool $uji): \Illuminate\Http\JsonResponse
    {
        $jenis = 'pengingat-hari-h';

        // Tanggal acara dibaca lebih dulu, juga saat pengirimannya dimatikan,
        // supaya `tanggal_sasaran` tetap menjawab "H-1-nya tanggal berapa"
        // saat panitia menyetel cron.
        $acara = $this->tanggalHariH();

        // Saklar di config/pld2026.php. Dinonaktifkan secara bawaan karena
        // email ini mengirim ke SELURUH pendaftar terverifikasi sekaligus,
        // sementara akun Gmail panitia dibatasi sekitar 500 penerima per hari.
        // Balasannya tetap HTTP 200 dengan `dijalankan: false` supaya cron
        // tidak mencatatnya sebagai kegagalan tiap hari.
        if (!config('pld2026.pengingat_hari_h_aktif', false)) {
            return $this->balas($jenis, false, 'Pengingat H-1 sedang dinonaktifkan '
                . '(pengingat_hari_h_aktif = false di config/pld2026.php), jadi tidak ada '
                . 'yang dikirim. Email ini mengirim ke seluruh pendaftar terverifikasi '
                . 'sekaligus dan melampaui kuota harian akun email panitia.', $acara !== null
                ? $acara->copy()->subDay()
                : null, $uji);
        }

        if ($acara === null) {
            // tanggal_sasaran sengaja null di sini: tanggalnya memang yang
            // tidak diketahui, dan mengisinya dengan tanggal hari ini akan
            // terbaca sebagai "H-1-nya hari ini" oleh siapa pun yang membaca
            // balasan ini untuk menyetel cron.
            return $this->balas($jenis, false, 'Tanggal hari-H belum ditetapkan panitia '
                . '(pengaturan hari_h.tanggal kosong atau tidak bisa dibaca), jadi tidak ada '
                . 'yang dikirim.', null, $uji);
        }

        $hMinSatu = $acara->copy()->subDay();

        if (!$hariIni->isSameDay($hMinSatu)) {
            return $this->balas($jenis, false, 'Pengingat H-1 hanya dijalankan pada '
                . $hMinSatu->format('d-m-Y') . ' (sehari sebelum acara ' . $acara->format('d-m-Y')
                . '). Hari ini tidak ada yang dikirim.', $hMinSatu, $uji);
        }

        $kandidat = Pld2026Pendaftaran::with('peserta')
            ->where('status_bayar', 'terverifikasi')
            ->get();

        $hasil = $this->kirimKe($jenis, $kandidat, $uji);

        return $this->balas($jenis, true, null, $hMinSatu, $uji, $hasil);
    }

    /**
     * Tanggal acara dari pengaturan `hari_h.tanggal`, atau null.
     *
     * Nilainya teks bebas — panitia mengisinya lewat phpMyAdmin — jadi dibaca
     * bertahap dari yang paling tegas ke yang paling longgar:
     *
     *   1. format angka yang tidak ambigu: 14-11-2026, 2026-11-14, 14/11/2026
     *   2. apa adanya, untuk bentuk yang sudah dikenali PHP (14 November 2026)
     *   3. nama bulan Indonesia diterjemahkan lebih dulu (14 Maret 2026,
     *      "Sabtu, 14 Maret 2026") — lihat BULAN_ID
     *
     * Urutannya penting: '14-11-2026' ambigu bagi PHP kalau diserahkan ke
     * langkah 2 (bisa terbaca 11 Februari 2026), sedangkan langkah 1
     * mengunci artinya ke hari-bulan-tahun seperti yang ditulis panitia.
     *
     * Yang tidak terbaca sama sekali dikembalikan null, BUKAN ditebak. Untuk
     * endpoint ini menebak tanggal sama dengan mengirim pengingat di hari yang
     * salah, dan itu lebih buruk daripada tidak mengirim sama sekali.
     */
    private function tanggalHariH(): ?Carbon
    {
        $nilai = trim((string) Pld2026Pengaturan::ambil('hari_h.tanggal', ''));

        if ($nilai === '') {
            return null;
        }

        foreach (['d-m-Y', 'Y-m-d', 'd/m/Y'] as $format) {
            try {
                $tanggal = Carbon::createFromFormat($format, $nilai);

                // Diperiksa ulang lewat format yang sama: createFromFormat
                // menerima '32-13-2026' dengan menggeser harinya ke bulan
                // berikutnya, dan tanpa pemeriksaan ini tanggal yang salah
                // tulis akan terbaca sebagai tanggal yang sah.
                if ($tanggal !== false && $tanggal->format($format) === $nilai) {
                    return $tanggal->startOfDay();
                }
            } catch (\Throwable $e) {
                // Coba format berikutnya.
            }
        }

        try {
            return Carbon::parse($nilai)->startOfDay();
        } catch (\Throwable $e) {
            // Coba jalur Indonesia di bawah.
        }

        $inggris = $this->inggriskanTanggal($nilai);

        if ($inggris !== null) {
            try {
                return Carbon::parse($inggris)->startOfDay();
            } catch (\Throwable $e) {
                // Jatuh ke peringatan di bawah.
            }
        }

        Log::warning('PLD2026: hari_h.tanggal tidak bisa dibaca sebagai tanggal', [
            'nilai' => $nilai,
        ]);

        return null;
    }

    /**
     * Ubah tanggal berbulan Indonesia menjadi bentuk yang dikenali PHP.
     *
     * "Sabtu, 14 Maret 2026" -> "14 March 2026". Nama harinya ikut dibuang:
     * PHP tidak mengenal "Sabtu" sama sekali, dan sisanya yang berupa kata
     * asing ("pukul", "WIB") juga, jadi hanya bulan yang diterjemahkan dan
     * seluruh kata lain dibuang.
     *
     * Yang dikembalikan adalah pola tanggalnya saja, disusun ulang dari
     * tangkapan regex — bukan hasil pembersihan yang diserahkan apa adanya ke
     * Carbon::parse. Bedanya penting: string bebas yang masih memuat sisa
     * kata bisa membuat Carbon::parse menebak bagian yang tidak ada
     * hubungannya dengan tanggal, sedangkan pola ini hanya cocok kalau
     * tanggalnya benar-benar utuh.
     */
    private function inggriskanTanggal(string $nilai): ?string
    {
        $terjemah = preg_replace_callback('/\b[a-z]+\b/i', function ($cocok) {
            return self::BULAN_ID[strtolower($cocok[0])] ?? $cocok[0];
        }, $nilai);

        $tanpaHari = preg_replace(self::POLA_HARI_ID, ' ', (string) $terjemah);

        // "14 March 2026" — tanggal, nama bulan, dan tahunnya. Nama bulannya
        // harus yang sudah diterjemahkan; kalau masih Indonesia, berarti
        // bulannya tidak ada di BULAN_ID dan tebakannya akan salah.
        if (!preg_match('/(\d{1,2})\s+([A-Za-z]+)\s+(\d{4})/', (string) $tanpaHari, $bagian)) {
            return null;
        }

        if (!in_array($bagian[2], self::BULAN_ID, true)) {
            return null;
        }

        return $bagian[1] . ' ' . $bagian[2] . ' ' . $bagian[3];
    }

    /* =================================================================
     | Pengiriman
     ================================================================= */

    /**
     * Kirim ke seluruh kandidat, lewati yang sudah pernah terkirim.
     *
     * Mengembalikan ringkasan yang langsung dipakai balasan JSON:
     * jumlah per hasil, dan daftar per orang.
     *
     * @param  \Illuminate\Support\Collection  $kandidat
     * @return array{terkirim:int, gagal:int, dilewati:int, detail:array}
     */
    private function kirimKe(string $jenis, $kandidat, bool $uji): array
    {
        $kandidat = $kandidat->values();
        $sudah = $this->sudahTerkirim($jenis, $kandidat->pluck('id_pendaftaran')->all());

        $terkirim = 0;
        $gagal = 0;
        $dilewati = 0;
        $detail = [];

        foreach ($kandidat as $pendaftaran) {
            $id = $pendaftaran->id_pendaftaran;

            if (isset($sudah[$id])) {
                $dilewati++;
                $detail[] = $this->baris($id, $pendaftaran->email, 'dilewati');

                continue;
            }

            if ($uji) {
                $detail[] = $this->baris($id, $pendaftaran->email, 'akan-dikirim');

                continue;
            }

            // Lewat kirimJenis(), bukan pengingatBayar()/pengingatHariH()
            // langsung: nama jenisnya dengan begitu cuma punya satu sumber
            // (Pld2026Email::jenis()), sama seperti di Pld2026VerifikasiController.
            $berhasil = $this->email->kirimJenis($jenis, ['p' => $pendaftaran]);

            // Dibaca dari objek yang SAMA dengan yang mengirim — Pld2026Email
            // bukan singleton, jadi app() yang kedua kalinya akan memberi
            // instance baru yang tidak tahu apa-apa soal kegagalan ini.
            $galat = $berhasil ? null : $this->email->galatTerakhir();

            $this->catatLog($jenis, $id, $pendaftaran->email, $berhasil, $galat);

            if ($berhasil) {
                $terkirim++;
            } else {
                $gagal++;

                Log::warning('PLD2026: pengingat gagal terkirim', [
                    'id_pendaftaran' => $id,
                    'tipe_email' => $jenis,
                    'email' => $pendaftaran->email,
                    'galat' => $galat,
                ]);
            }

            $detail[] = $this->baris(
                $id,
                $pendaftaran->email,
                $berhasil ? 'terkirim' : 'gagal',
                $berhasil ? null : Pld2026Email::ringkasGalat($galat)
            );
        }

        return [
            'terkirim' => $terkirim,
            'gagal' => $gagal,
            'dilewati' => $dilewati,
            'detail' => $detail,
        ];
    }

    /**
     * Id pendaftaran yang SUDAH pernah menerima email jenis ini dengan berhasil.
     *
     * Dikembalikan sebagai peta id => indeks supaya pemeriksaannya `isset()`,
     * bukan `in_array()` yang menelusuri daftarnya satu per satu untuk tiap
     * kandidat.
     *
     * Yang dihitung hanya baris berstatus 'terkirim'. Baris 'gagal' sengaja
     * tidak ikut: pendaftar yang suratnya gagal belum menerima apa pun, dan
     * ia justru yang paling perlu dicoba lagi pada HIT berikutnya.
     *
     * Kalau riwayatnya tidak bisa dibaca sama sekali, yang dikembalikan adalah
     * daftar kosong — artinya "belum ada yang pernah dikirimi" — dan
     * pengirimannya jalan terus. Kegagalan membaca tabel riwayat tidak boleh
     * mematikan pengingatnya; risikonya hanya satu orang menerima surat
     * kedua, dan itu jauh lebih ringan daripada seluruh pendaftar tidak
     * menerima apa-apa.
     *
     * @param  array<int, string>  $id
     * @return array<string, int>
     */
    private function sudahTerkirim(string $jenis, array $id): array
    {
        if ($id === []) {
            return [];
        }

        try {
            return Pld2026NotifUlangLog::where('jenis_notif', $jenis)
                ->whereIn('id_pendaftaran', $id)
                ->where('status', Pld2026NotifUlangLog::STATUS_TERKIRIM)
                ->pluck('id_pendaftaran')
                ->flip()
                ->all();
        } catch (\Throwable $e) {
            Log::warning('PLD2026: riwayat pengiriman tidak bisa dibaca, pengingat dikirim tanpa penyaringan', [
                'jenis_notif' => $jenis,
                'error' => $e->getMessage(),
            ]);

            return [];
        }
    }

    /**
     * Catat satu percobaan kirim ke pl_2026_notif_ulang_log.
     *
     * Berhasil MAUPUN gagal — baris gagal justru daftar kerja panitia.
     *
     * Bentuknya mengikuti Pld2026VerifikasiController::catatLog(), termasuk
     * pemakaian ringkasGalat() supaya kolom respons_ringkas berisi kalimat
     * berbahasa Indonesia untuk panitia, bukan pesan SMTP mentah.
     *
     * Ditulis ulang di sini, bukan diangkat jadi service bersama: catatLog()
     * di sana privat, dan mengekstraknya berarti menyentuh jalur verifikasi
     * pembayaran yang sudah berjalan. Yang berbeda di sini hanya kolom jejak
     * (request_id, dikirim_oleh) yang tidak dikirim endpoint ini.
     *
     * Kegagalan menulis log TIDAK PERNAH menggagalkan permintaan: emailnya
     * mungkin sudah terkirim, dan menggagalkan seluruh HIT karenanya akan
     * membuat cron mengulang dan pendaftar menerima surat kedua.
     */
    private function catatLog(
        string $jenis,
        ?string $id,
        ?string $tujuan,
        bool $terkirim,
        ?string $galat
    ): void {
        try {
            Pld2026NotifUlangLog::create([
                'id_pendaftaran' => $id,
                'jenis_notif' => $jenis,
                'sumber' => self::SUMBER,
                'status' => $terkirim
                    ? Pld2026NotifUlangLog::STATUS_TERKIRIM
                    : Pld2026NotifUlangLog::STATUS_GAGAL,
                'kanal' => Pld2026NotifUlangLog::KANAL_EMAIL,
                'tujuan' => $tujuan,
                'respons_ringkas' => Pld2026Email::ringkasGalat($galat),
            ]);
        } catch (\Throwable $e) {
            Log::warning('PLD2026: gagal mencatat riwayat pengiriman pengingat', [
                'id_pendaftaran' => $id,
                'jenis_notif' => $jenis,
                'error' => $e->getMessage(),
            ]);
        }
    }

    /* =================================================================
     | Balasan
     ================================================================= */

    /**
     * Susun balasan untuk kedua mode.
     *
     * Satu bentuk untuk semuanya supaya cron di project sebelah cukup punya
     * satu pembaca. Yang membedakan hanya isinya.
     *
     * `tanggal_sasaran` selalu ikut dikirim, termasuk saat tidak ada yang
     * dijalankan: ia menjawab pertanyaan yang paling sering muncul saat
     * menyetel cron — "HIT hari ini seharusnya menyasar tanggal berapa?".
     * Nilainya null HANYA pada satu keadaan: tanggal hari-H belum ditetapkan
     * panitia, sehingga tidak ada tanggal yang bisa disebut.
     *
     * @param  array{terkirim:int, gagal:int, dilewati:int, detail:array}|null  $hasil
     */
    private function balas(
        string $jenis,
        bool $dijalankan,
        ?string $alasan,
        ?Carbon $tanggalSasaran,
        bool $uji,
        ?array $hasil = null
    ): \Illuminate\Http\JsonResponse {
        $hasil = $hasil ?? ['terkirim' => 0, 'gagal' => 0, 'dilewati' => 0, 'detail' => []];

        return response()->json([
            'tipe_email' => $jenis,
            'dijalankan' => $dijalankan,
            'uji' => $uji,
            'alasan' => $alasan,
            'tanggal_sasaran' => $tanggalSasaran === null ? null : $tanggalSasaran->format('Y-m-d'),
            'jumlah_kandidat' => count($hasil['detail']),
            'terkirim' => $hasil['terkirim'],
            'gagal' => $hasil['gagal'],
            'dilewati' => $hasil['dilewati'],
            'detail' => $hasil['detail'],
        ]);
    }

    /**
     * Satu baris daftar penerima di balasan.
     */
    private function baris(string $id, ?string $email, string $hasil, ?string $galat = null): array
    {
        $baris = [
            'id_pendaftaran' => $id,
            'email' => $email,
            'hasil' => $hasil,
        ];

        if ($galat !== null) {
            $baris['galat'] = $galat;
        }

        return $baris;
    }

    /**
     * Baca penanda boolean dari query string.
     *
     * `uji=1`, `uji=true`, dan `uji=ya` sama-sama berarti ya — cron yang
     * disetel orang lain tidak selalu memakai bentuk yang sama, dan menolak
     * satu ejaan berarti mode ujinya diam-diam berubah jadi pengiriman
     * sungguhan. Itu kesalahan yang mahal untuk parameter seperti ini.
     */
    private function benar($nilai): bool
    {
        return in_array(strtolower(trim((string) $nilai)), ['1', 'true', 'on', 'yes', 'ya'], true);
    }
}
