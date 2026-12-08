<?php

namespace App\Http\Controllers;

use App\Models\Pld2026Akses;
use App\Models\Pld2026Pendaftaran;
use App\Models\Pld2026Peserta;
use App\Services\Pld2026Email;
use App\Services\Pld2026Karyawan;
use App\Services\Pld2026KodeUnik;
use App\Services\Pld2026Lokasi;
use App\Services\Pld2026Pengaturan;
use App\Services\Pld2026QrCode;
use App\Services\Pld2026Tampilan;
use App\Services\Pld2026Uang;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

/**
 * Palestine Day 2026 — pendaftaran on-the-spot (di lokasi acara).
 *
 *--------------------------------------------------------------------------
 * BEDA DENGAN JALUR ONLINE
 *--------------------------------------------------------------------------
 * Formulir online diisi CALON PESERTA, sendirian, dari jauh, dan ia memilih
 * sendiri kota serta unitnya. Halaman ini diisi PANITIA, di depan antrean,
 * untuk orang yang berdiri di depannya. Perbedaan itu mengubah hampir semua
 * keputusan di halaman ini:
 *
 *   * Kota dan unit TIDAK dipilih — keduanya dibaca dari akun panitia, karena
 *     panitia sudah berada di unit itu. Lihat Pld2026Karyawan. Bila data
 *     kepegawaian tidak bisa membacanya, panitia memilih UNIT-nya saja dan
 *     kotanya diturunkan server — lihat tentukanUnit().
 *   * Batas waktu pendaftaran TIDAK berlaku. `batas_pendaftaran` justru jatuh
 *     TEPAT SAAT acara dimulai; menegakkannya di sini akan mematikan halaman
 *     ini persis ketika ia paling dibutuhkan.
 *   * Pembayaran terjadi di depan mata, bukan lewat transfer. Karena itu
 *     nominal yang diterima dicatat apa adanya (`nominal_dibayar`), terpisah
 *     dari nominal yang seharusnya (`total_pembayaran`).
 *   * Baris yang dihasilkan berstatus `terverifikasi_ots`, bukan `terverifikasi`,
 *     supaya rekonsiliasi uang tunai bisa dipisahkan dari uang transfer.
 *
 *--------------------------------------------------------------------------
 * MENGAPA HARUS PANITIA YANG BERHAK
 *--------------------------------------------------------------------------
 * Halaman ini menulis ke tabel pendaftaran tanpa perantara pembayaran apa pun,
 * dan langsung menandai pendaftar sebagai sudah menerima kit. Karena itu
 * seluruh route-nya berada di belakang middleware `pld2026.panitia` — bukan
 * sekadar disembunyikan tautannya. Lihat app/Http/Middleware/PastikanPanitia.php.
 *
 *--------------------------------------------------------------------------
 * URUTAN TULIS
 *--------------------------------------------------------------------------
 * Seluruh alur — dari data peserta sampai kit dan kehadiran — hanya menyentuh
 * satu database (`sekolah_db`). Donasi OTS sengaja tidak menulis ke
 * `tbl_daftar_donasi` yang tinggal di database lain, supaya tidak ada
 * transaksi yang menyeberang koneksi dan tidak ada pola kompensasi yang perlu
 * dirawat. Konsekuensinya dicatat untuk panitia, bukan dibiarkan diam-diam.
 *
 *--------------------------------------------------------------------------
 * BENTUK ALUR: POST -> REDIRECT -> GET DI SETIAP LANGKAH
 *--------------------------------------------------------------------------
 * Tidak ada langkah yang menjawab POST dengan halaman. Alasannya bukan gaya:
 * panitia memegang tablet di depan antrean, dan tombol Back maupun Refresh
 * adalah dua gerakan yang pasti terjadi. Kalau POST menjawab halaman, Back
 * lalu Refresh akan mengirim ulang formulir — dan itu berarti pendaftaran
 * kedua untuk orang yang sama, atau kit kedua untuk peserta yang sama.
 *
 * Karena itu setiap langkah berakhir dengan redirect, dan setiap langkah punya
 * alamatnya sendiri yang bisa dimuat ulang dengan aman.
 *
 *--------------------------------------------------------------------------
 * KENAPA NOMINAL TIDAK PERNAH DIBACA DARI REQUEST
 *--------------------------------------------------------------------------
 * `total_pembayaran` dihitung di server dari biaya + donasi + kode unik, dan
 * request TIDAK PERNAH bisa menentukannya. Nominal yang benar-benar diterima di
 * meja dicatat di kolom LAIN (`nominal_dibayar`), sehingga selisihnya terekam
 * sebagai selisih — bukan menyamar sebagai harga yang disepakati.
 */
class Pld2026OtsController extends Controller
{
    /**
     * Berapa kali INSERT diulang saat kena tabrakan id pendaftaran.
     *
     * Lebih kecil dari jalur online (5) karena penyebabnya berbeda: di sini
     * yang bisa bertabrakan hanya nomor registrasi, bukan nominal. Nominal
     * kembar pada jalur on-the-spot memang diizinkan dan bukan tabrakan —
     * lihat berkas SQL `__pld2026_barulagi_03_kunci_unik_online.sql`.
     */
    private const MAKS_PERCOBAAN = 3;

    public function __construct(
        private Pld2026Karyawan $karyawan,
        private Pld2026Lokasi $lokasi,
        private Pld2026QrCode $qrCode,
    ) {
    }

    /*
    |--------------------------------------------------------------------------
    | Langkah 1 — formulir
    |--------------------------------------------------------------------------
    */

    /**
     * Formulir pendaftaran on-the-spot.
     *
     * Panitia yang sudah masuk TIDAK mungkin sampai ke sini tanpa peran yang
     * benar: middleware sudah memeriksanya, dan ia memeriksanya ulang di
     * setiap request, sehingga pencabutan peran di tengah acara langsung
     * berlaku tanpa menunggu panitia keluar sendiri.
     *
     * Lokasi kerja panitia diambil dari API karyawan. Kegagalannya BUKAN
     * kegagalan halaman: `Pld2026Karyawan::lokasi()` selalu mengembalikan
     * bentuk yang sama, dan saat unitnya tidak bisa ditentukan, formulirnya
     * berpindah ke pengisian unit manual. Panitia di depan antrean tidak boleh
     * terhalang oleh API yang tidak bisa dihubungi.
     */
    public function form()
    {
        return Pld2026Tampilan::view('pendaftaran-ots', [
            'langkah' => 'form',
            'panitia' => $this->panitia(),
            'lokasi' => $this->lokasiPanitia(),

            'biayaPerOrang' => (int) Pld2026Pengaturan::ambil('biaya_pendaftaran'),
            'maksPeserta' => (int) Pld2026Pengaturan::ambil('maks_peserta'),
            'donasiCepat' => Pld2026Pengaturan::ambil('donasi_cepat'),

            // Dipakai HANYA saat unit tidak bisa ditentukan otomatis: panitia
            // memilih unitnya sendiri, seperti pada formulir online.
            //
            // Seluruh unit dikirim sekaligus, bukan per-kota lewat permintaan
            // terpisah: jumlahnya belasan, dan memilih kota lebih dulu berarti
            // dua kali sentuh plus satu putaran jaringan di depan antrean —
            // lihat Pld2026Lokasi::semuaUnit().
            'daftarUnit' => $this->lokasi->semuaUnit(),

            // Draft yang belum selesai milik panitia ini, kalau ada. Formulir
            // menawarkannya untuk dilanjutkan alih-alih membuat baris kedua —
            // panitia yang menutup tab di tengah pengisian akan menemukan
            // pekerjaannya masih ada.
            'draftBerjalan' => $this->draftBerjalan(),
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Langkah 2 — simpan draft
    |--------------------------------------------------------------------------
    */

    /**
     * Menyimpan draft pendaftaran, lalu mengalihkan ke halaman konfirmasi.
     *
     * Baris yang dihasilkan BELUM lunas: statusnya `menunggu_pembayaran`, dan
     * pendaftar belum dianggap hadir. Pelunasan terjadi di langkah terakhir,
     * sesudah panitia memastikan uangnya benar-benar diterima.
     */
    public function simpan(Request $request)
    {
        // TIDAK ada pemeriksaan batas_pendaftaran di sini, dan itu disengaja.
        // Lihat catatan di docblock kelas.
        $panitia = $this->panitia();
        $lokasi = $this->lokasiPanitia();

        $maksPeserta = (int) Pld2026Pengaturan::ambil('maks_peserta');

        $validator = Validator::make($request->all(), [
            // Email OPSIONAL di jalur ini, berbeda dari jalur online.
            //
            // Pendaftar di lokasi sering tidak bisa menyebutkan emailnya, dan
            // menolak mendaftarkannya karena itu akan menghentikan antrean
            // demi satu kolom yang bisa diisi belakangan. Yang hilang bila
            // kosong adalah kanal informasi — dan itu diberitahukan panitia
            // di modal peringatan, bukan disembunyikan.
            'email' => 'nullable|email|max:150',

            // Formatnya diperiksa lewat pemeriksa yang MENORMALKAN dulu, bukan
            // lewat `regex:` — lihat Pld2026Uang::pesanKontak(). Bentuk yang
            // paling sering diketik panitia ("0813-2096-9090") justru ditolak
            // oleh `regex:` biasa, padahal nomornya benar.
            'no_kontak' => ['required', 'string', 'max:25', function ($atribut, $nilai, $fail) {
                $pesan = Pld2026Uang::pesanKontak($nilai);
                if ($pesan !== null) {
                    $fail($pesan);
                }
            }],
            'kategori_peserta' => ['nullable', Rule::in(['internal', 'eksternal'])],

            // Hanya UNIT yang dibaca dari request, dan hanya saat auto-isi
            // GAGAL. Ketika auto-isi berhasil, nilainya ditimpa dan apa pun
            // yang dikirim request diabaikan.
            //
            // `kota` TIDAK divalidasi karena tidak pernah dibaca: formulir
            // tidak lagi mengirimnya, dan tentukanUnit() menurunkannya sendiri
            // dari unitnya. Memvalidasinya di sini hanya akan menyiratkan
            // browser boleh menentukan kota.
            'unit' => 'nullable|string|max:6',

            // `kelas` sengaja TIDAK diminta di sini. Panitia di meja tidak
            // selalu bisa menyebutkan kelas pendaftar, dan menahan antrean demi
            // satu kolom yang tidak dipakai di lokasi membuat pendaftaran
            // gagal karena hal yang tidak penting. Nilainya diisi '-' saat
            // disimpan — bukan null, supaya kolom yang dibaca laporan tidak
            // pernah kosong dan tidak ada yang perlu menafsirkan null sebagai
            // "tidak berlaku" versus "belum diisi".

            'peserta' => 'required|array|min:1|max:' . $maksPeserta,
            'peserta.*.nama_lengkap' => 'required|string|max:150',

            // Polanya dipakai sebagai elemen array, bukan disambung dengan
            // pipa — POLA_RUPIAH memuat pipa untuk alternasinya. Lihat
            // Pld2026Uang.
            // Donasi OPSIONAL, sama seperti kontribusi operasional di bawahnya.
            //
            // Sebelumnya wajib, dan di lokasi acara ternyata ada pendaftar yang
            // memang hanya membayar biaya pendaftaran — menahan antrean demi
            // donasi yang tidak ada membuat pendaftarannya batal tersimpan.
            //
            // Kosong berarti NOL: Pld2026Uang::nominalRupiah(null) mengembalikan
            // 0, dan angka itulah yang tersimpan di nominal_donasi.
            //
            // Pendaftar tanpa donasi yang membayar TUNAI karena itu
            // meninggalkan baris bernominal_donasi 0 DAN kode_unik 0 — baris
            // seperti itu sengaja TIDAK dicatat ke tbl_daftar_donasi, lihat
            // Pld2026VerifikasiController::catatDonasi(). Yang QRIS tidak:
            // kode uniknya tetap berisi ujung unitnya, dan di _sdr kode unik
            // itu ikut terhitung sebagai donasi.
            'donasi' => ['nullable', 'regex:' . Pld2026Uang::POLA_RUPIAH],
            'operasional' => ['nullable', 'regex:' . Pld2026Uang::POLA_RUPIAH],

            'setuju_kebenaran' => 'accepted',
            'setuju_dokumentasi' => 'accepted',
        ], [
            /* SETIAP aturan di atas punya pesannya di sini — termasuk yang
             * tampak mustahil dilanggar formulir.
             *
             * Sebabnya bukan kehati-hatian berlebihan: pesan yang tidak
             * diterjemahkan jatuh ke bawaan Laravel, dan bawaannya berbahasa
             * Inggris sekaligus MENYEBUT KUNCI KOLOMNYA ("The
             * peserta.0.nama_lengkap must not be greater than 150
             * characters."). Pesan itu sekarang muncul di bilah dan di kotak
             * yang melayang — tempat paling menonjol di layar — sehingga satu
             * nilai yang lolos dari formulir akan menampilkan kalimat Inggris
             * berkunci kolom tepat di depan pendaftar. Lebih murah menulisnya
             * sekarang daripada menemukannya di meja pendaftaran. */
            'email.email' => 'Format email belum benar.',
            'email.max' => 'Email terlalu panjang, maksimal 150 karakter.',
            'email.string' => 'Email harus berupa teks.',
            'no_kontak.required' => 'Nomor WhatsApp wajib diisi.',
            'no_kontak.string' => 'Nomor WhatsApp harus berupa teks.',
            'no_kontak.max' => 'Nomor WhatsApp terlalu panjang.',
            'kategori_peserta.in' => 'Kategori peserta tidak dikenal.',
            'unit.string' => 'Unit Sekolah Rabbani harus berupa teks.',
            'unit.max' => 'Unit Sekolah Rabbani yang dipilih tidak dikenal.',
            'peserta.required' => 'Minimal satu peserta harus diisi.',
            'peserta.array' => 'Daftar peserta tidak terbaca.',
            'peserta.min' => 'Minimal satu peserta harus diisi.',
            'peserta.max' => 'Maksimal ' . $maksPeserta . ' peserta per pendaftaran.',
            'peserta.*.nama_lengkap.required' => 'Nama lengkap peserta wajib diisi.',
            'peserta.*.nama_lengkap.string' => 'Nama lengkap peserta harus berupa teks.',
            'peserta.*.nama_lengkap.max' => 'Nama peserta terlalu panjang, maksimal 150 karakter.',
            'donasi.regex' => 'Donasi harus berupa angka lebih dari nol, mis. 100000 atau 100.000. '
                . 'Kosongkan saja bila memang tidak ada donasi.',
            'operasional.regex' => 'Kontribusi operasional harus berupa angka lebih dari nol, mis. 100000 atau 100.000.',
            'setuju_kebenaran.accepted' => 'Pernyataan kebenaran data harus disetujui.',
            'setuju_dokumentasi.accepted' => 'Pernyataan dokumentasi kegiatan harus disetujui.',
        ]);

        if ($validator->fails()) {
            return redirect()->route('pld2026.ots.form')
                ->withErrors($validator)
                ->withInput();
        }

        $unit = $this->tentukanUnit($request, $lokasi);

        if ($unit === null) {
            return redirect()->route('pld2026.ots.form')
                ->withErrors(['unit' => 'Unit Sekolah Rabbani wajib dipilih.'])
                ->withInput();
        }

        $pesertaBersih = collect($request->peserta)
            ->pluck('nama_lengkap')
            ->map(fn ($n) => trim((string) $n))
            ->filter(fn ($n) => $n !== '')
            ->values();

        if ($pesertaBersih->isEmpty()) {
            return redirect()->route('pld2026.ots.form')
                ->withErrors(['peserta' => 'Minimal satu peserta harus diisi.'])
                ->withInput();
        }

        // Kategori default 'eksternal', bukan 'internal'. Peserta on-the-spot
        // hampir selalu tamu dari luar: panitia mendaftarkan pengunjung, bukan
        // murid sekolahnya sendiri. Kategori internal tetap bisa dipilih saat
        // memang itu yang terjadi, tetapi nilai bawaannya harus yang paling
        // sering dipakai — kalau terbalik, setiap pendaftar internal harus
        // diperbaiki sesudah tersimpan.
        $kategori = $request->input('kategori_peserta') ?: 'eksternal';

        $jumlahPeserta = $pesertaBersih->count();
        $donasi = Pld2026Uang::nominalRupiah($request->input('donasi'));
        $operasional = Pld2026Uang::nominalRupiah($request->input('operasional'));

        $biaya = (int) Pld2026Pengaturan::ambil('biaya_pendaftaran') * $jumlahPeserta;
        $dasar = Pld2026KodeUnik::hitungDasar($jumlahPeserta, $donasi, $operasional);
        $tglDaftar = now()->toDateString();

        $payload = [
            'tanggal' => $tglDaftar,
            'email' => strtolower(trim((string) $request->input('email'))),
            'no_kontak' => Pld2026Uang::normalisasiKontak($request->input('no_kontak')),
            'kategori' => $kategori,
            'kota' => $unit['kota'],
            'unit' => $unit['unit'],
            'unit_nama' => $unit['unit_nama'],
            'kode_sekolah' => $unit['kode_sekolah'],
            // Selalu '-'. Jalur on-the-spot tidak menanyakan kelas sama sekali —
            // lihat catatan di aturan validasi simpan().
            'kelas' => '-',
            'jumlah_peserta' => $jumlahPeserta,
            'biaya' => $biaya,
            'donasi' => $donasi,
            'operasional' => $operasional,
            'dasar' => $dasar,
            'peserta' => $pesertaBersih->all(),
            'ots_by' => $panitia->identitas(),
            'ots_at' => now(),
        ];

        try {
            $pendaftaran = $this->simpanDenganPercobaanUlang($payload);
        } catch (\Throwable $e) {
            Log::error('PLD2026 OTS: gagal menyimpan draft', [
                'panitia' => $panitia->identitas(),
                'error' => $e->getMessage(),
            ]);

            return redirect()->route('pld2026.ots.form')
                ->withErrors(['umum' => 'Pendaftaran gagal disimpan: ' . $e->getMessage()])
                ->withInput();
        }

        return redirect()->route('pld2026.ots.konfirmasi', $pendaftaran->id_pendaftaran);
    }

    /*
    |--------------------------------------------------------------------------
    | Langkah 3 — konfirmasi data & metode bayar
    |--------------------------------------------------------------------------
    */

    /**
     * Halaman yang ditunjukkan panitia ke pendaftar untuk dicocokkan.
     *
     * Di sinilah pendaftar memastikan namanya benar dan menyetujui nominalnya,
     * SEBELUM uang berpindah. Urutan itu yang membuat selisih di langkah
     * berikutnya berarti sesuatu: kalau nominal sudah terlanjur dibayar lalu
     * baru ditunjukkan, tidak ada lagi yang bisa diperbaiki.
     */
    public function konfirmasi(Request $request, string $idPendaftaran)
    {
        $pendaftaran = $this->draftMilik($idPendaftaran);

        // Pilihan cara bayar TIDAK lagi disimpan di sesi lewat rute tersendiri.
        // Radio-nya sekarang duduk di dalam formulir terakhir, jadi nilainya
        // ikut terkirim saat panitia menekan "Konfirmasi Selesai" — satu
        // perjalanan lebih pendek, dan tidak ada lagi keadaan di mana sesi dan
        // baris pendaftaran saling bertentangan.
        //
        // Saat halaman ini dibuka kembali karena validasi gagal, withInput()
        // memulihkan pilihan terakhir panitia. Bawaan untuk pendaftaran yang
        // benar-benar baru adalah TUNAI, dan itu disengaja: yang lebih
        // berbahaya adalah menampilkan QRIS untuk pendaftaran yang sebenarnya
        // dibayar tunai — pendaftar akan memindai kode yang salah. Sebaliknya,
        // panitia yang memang memakai QRIS tinggal memilihnya; ia sedang
        // memegang layarnya.
        $metode = old('metode', 'tunai');
        $metode = $metode === 'qris' ? 'qris' : 'tunai';

        return Pld2026Tampilan::view('pendaftaran-ots', [
            'langkah' => 'konfirmasi',
            'panitia' => $this->panitia(),
            'pendaftaran' => $pendaftaran,
            'peserta' => $pendaftaran->peserta()->orderBy('id_urutan')->get(),
            'metode' => $metode,

            // Ketiga angka tagihan disiapkan SERVER, bukan dihitung skrip di
            // peramban. Uang yang dibacakan panitia ke pendaftar tidak boleh
            // bergantung pada aritmetika yang bisa gagal diam-diam; skrip di
            // halaman hanya menukar di antara angka-angka yang sudah pasti ini.
            'totalTagih' => Pld2026KodeUnik::tagihanUntukMetode($pendaftaran, $metode),
            'totalQris' => (int) $pendaftaran->total_pembayaran,
            'totalTunai' => (int) $pendaftaran->total_tanpa_kode_unik,

            // Dibaca dari PENGATURAN, sumber yang sama dengan halaman
            // pembayaran online — bukan dari config. Sebelumnya di sini
            // dibaca dari config, dan karena keduanya menunjuk berkas yang
            // BERBEDA, halaman on-the-spot menampilkan QRIS lama sementara
            // halaman online sudah memakai yang baru. Satu QR untuk dua
            // halaman: panitia yang menggantinya di tengah acara mengganti
            // keduanya sekaligus. Config tetap dipakai sebagai cadangan bila
            // pengaturannya belum diisi.
            'qrisAsset' => Pld2026Pengaturan::ambil('qris_asset') ?: config('pld2026.qris_asset'),
            'donasiCepat' => Pld2026Pengaturan::ambil('donasi_cepat'),
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Langkah 4 — selesai
    |--------------------------------------------------------------------------
    */

    /**
     * Menutup pendaftaran: menandai lunas, hadir, dan kit terserahkan.
     *
     * IDEMPOTEN DENGAN SENGAJA. Tekan tombolnya dua kali, muat ulang halaman
     * hasilnya, atau kembali lalu kirim ulang — semuanya harus menghasilkan
     * keadaan yang sama, bukan kit kedua. Dua penjaga yang dipakai:
     *
     *   1. UPDATE bersyarat `where('status_bayar','!=','terverifikasi_ots')`.
     *      Bila barisnya sudah lunas, UPDATE-nya tidak mengenai apa pun, dan
     *      seluruh blok di dalam transaksi dilewati.
     *   2. `insertOrIgnore` untuk baris kit, dengan UNIQUE KEY pada
     *      `no_peserta` di database sebagai penjaga terakhir — lihat
     *      `__pld2026_barulagi_04_kit_scan.sql`.
     *
     * Penjaga kedua penting karena penjaga pertama hanya menutup jalur yang
     * masuk lewat sini. Kalau nanti ada halaman scan kit yang menulis ke tabel
     * yang sama, tabrakan tetap tertangkap database, bukan lolos.
     */
    public function selesai(Request $request, string $idPendaftaran)
    {
        $pendaftaran = $this->draftMilik($idPendaftaran);
        $panitia = $this->panitia();

        $maksPeserta = (int) Pld2026Pengaturan::ambil('maks_peserta');

        $validator = Validator::make($request->all(), [
            // Nominal yang BENAR-BENAR diterima di meja. Boleh berbeda dari
            // total tagihan — pembulatan, kembalian, atau donasi tambahan
            // memang terjadi di depan antrean.
            'nominal_dibayar' => ['required', 'regex:' . Pld2026Uang::POLA_RUPIAH],

            // Catatan TIDAK diwajibkan di sini, dan itu disengaja.
            //
            // Aturannya dulu berbunyi `required_without:nominal_sama`, dengan
            // maksud "wajib bila nominalnya berbeda". Maksudnya benar, tetapi
            // aturannya tidak pernah bisa menyala: `nominal_sama` adalah penanda
            // yang seharusnya dikirim formulir, dan tidak ada satu pun view yang
            // mengirimnya. Akibatnya syaratnya selalu dianggap terpenuhi, dan
            // catatan menjadi WAJIB untuk SEMUA pendaftaran — termasuk yang
            // nominalnya pas, yang justru mayoritas.
            //
            // Bersamanya, formulir menyembunyikan kolom catatan selama
            // nominalnya cocok. Panitia yang mengetik angka pas karena itu
            // ditolak ke sebuah kolom yang tidak terlihat di layarnya, tanpa
            // cara mengetahui apa yang kurang.
            //
            // Yang menegakkan aturan sebenarnya adalah pemeriksaan $adaSelisih
            // di bawah: di sana nominalnya sudah dibandingkan dengan
            // `total_pembayaran` milik barisnya sendiri, sehingga pertanyaannya
            // dijawab dengan data yang benar — bukan oleh penanda dari browser
            // yang bisa tidak dikirim.
            'catatan_bayar' => 'nullable|string|max:500',

            // Cara bayar ikut terkirim bersama formulir ini, bukan lagi disimpan
            // ke sesi lewat rute tersendiri. Lihat catatan di konfirmasi().
            'metode' => ['required', Rule::in(['qris', 'tunai'])],
        ], [
            'nominal_dibayar.required' => 'Nominal yang diterima wajib diisi.',
            'nominal_dibayar.regex' => 'Nominal harus berupa angka lebih dari nol, mis. 150000 atau 150.000.',
            'catatan_bayar.max' => 'Catatan terlalu panjang, maksimal 500 karakter.',
            'metode.required' => 'Pilih cara bayar terlebih dahulu.',
            'metode.in' => 'Cara bayar yang dipilih tidak dikenal.',
        ]);

        if ($validator->fails()) {
            return redirect()->route('pld2026.ots.konfirmasi', $idPendaftaran)
                ->withErrors($validator)
                ->withInput();
        }

        $nominalDibayar = Pld2026Uang::nominalRupiah($request->input('nominal_dibayar'));
        $catatanBayar = trim((string) $request->input('catatan_bayar'));
        $metode = $validator->validated()['metode'];

        // Selisih terhadap tagihan dihitung di sini HANYA untuk memutuskan
        // apakah catatan wajib — nilainya sendiri tidak disimpan, karena
        // selalu bisa dihitung ulang dari dua kolom yang tersimpan dan
        // menyimpannya berarti ada dua sumber yang bisa berselisih.
        //
        // Pembandingnya adalah tagihan MENURUT CARA BAYARNYA, bukan selalu
        // total_pembayaran. Untuk tunai keduanya memang berbeda — lihat
        // Pld2026KodeUnik::tagihanUntukMetode(). Memakai total_pembayaran
        // begitu saja akan membuat SETIAP pembayaran tunai terbaca berselisih
        // (150.000 vs 150.050) dan menuntut catatan yang tidak ada sebabnya.
        $adaSelisih = $nominalDibayar !== Pld2026KodeUnik::tagihanUntukMetode($pendaftaran, $metode);

        if ($adaSelisih && $catatanBayar === '') {
            return redirect()->route('pld2026.ots.konfirmasi', $idPendaftaran)
                ->withErrors([
                    'catatan_bayar' => 'Nominal yang diterima berbeda dari tagihan. '
                        . 'Tuliskan sebabnya, mis. "dibulatkan ke atas" atau "kurang Rp 500".',
                ])
                ->withInput();
        }

        try {
            DB::connection('mysql_secondary')->transaction(function () use (
                $pendaftaran, $panitia, $nominalDibayar, $catatanBayar, $metode
            ) {
                $terbaru = Pld2026Pendaftaran::where('id_pendaftaran', $pendaftaran->id_pendaftaran)
                    ->where('status_bayar', '!=', 'terverifikasi_ots')
                    ->first();

                // Sudah pernah diselesaikan. Bukan kesalahan: panitia menekan
                // tombolnya dua kali, atau memuat ulang halaman. Tidak ada
                // yang perlu ditulis lagi.
                if ($terbaru === null) {
                    return;
                }

                // TUNAI MENANGGALKAN KODE UNIK YANG TADI DIALOKASIKAN.
                //
                // Kode unik terpaksa dialokasikan saat draf dibuat di simpan(),
                // jauh sebelum panitia memilih cara bayar — dan pada saat itu
                // belum ada cara mengetahui apakah kode itu akan berguna.
                // Sekarang jawabannya sudah pasti, dan untuk tunai jawabannya
                // tidak: uangnya berpindah di meja, di depan panitia yang baru
                // saja mengetik pendaftarannya, jadi tidak ada mutasi apa pun
                // yang perlu dicocokkan tiga digit.
                //
                // Ditolkan sampai KEDUA kolom, bukan hanya kode_unik-nya:
                // `total_pembayaran` inilah yang dibaca laporan dan halaman
                // hasil, dan baris yang menyimpan 150.050 padahal uang yang
                // diterima 150.000 akan tercatat sebagai selisih Rp 50 yang
                // tidak pernah terjadi.
                //
                // AMAN terhadap kunci unik harian: kunci yang berlaku sekarang
                // adalah uq_pl2026_total_harian_online (tgl_daftar,
                // total_kunci_unik), dan kolom generated itu bernilai NULL untuk
                // seluruh baris on-the-spot — lihat
                // __sql_pld_2026/__pld2026_barulagi_03_kunci_unik_online.sql.
                // Dua pendaftaran tunai bertotal sama di hari yang sama tetap
                // bisa tersimpan berdampingan.
                $tambahan = $metode === 'tunai'
                    ? [
                        'kode_unik' => 0,
                        'total_pembayaran' => (int) $terbaru->total_tanpa_kode_unik,
                    ]
                    : [];

                $terbaru->update($tambahan + [
                    'status_bayar' => 'terverifikasi_ots',
                    'via_bayar' => $metode,
                    'nominal_dibayar' => $nominalDibayar,
                    'catatan_bayar' => $catatanBayar !== '' ? $catatanBayar : null,
                    'tgl_konfirmasi' => now(),
                    'konfirmasi_bayar_at' => $terbaru->konfirmasi_bayar_at ?: now(),
                ]);

                // Seluruh peserta dianggap HADIR dan sudah menerima kit.
                //
                // Di jalur online, dua hal itu dicatat belakangan di pintu
                // masuk. Di sini orangnya sedang berdiri di depan panitia,
                // memegang kitnya — jadi tidak ada gunanya mencatatnya nanti,
                // dan menunda berarti kehilangan kesempatan mencatatnya sama
                // sekali.
                //
                // JAM kedatangannya TIDAK diambil dari `now()` begitu saja —
                // lihat waktuHadirOts(). Mendaftar lebih awal bukan berarti
                // hadir hari itu.
                Pld2026Peserta::where('id_pendaftaran', $terbaru->id_pendaftaran)
                    ->update([
                        'is_hadir' => 1,
                        'waktu_hadir' => $this->waktuHadirOts($terbaru),
                        'dicatat_oleh' => $panitia->nama_dan_identitas,
                    ]);

                $this->catatKit($terbaru, $panitia);
            });
        } catch (\Throwable $e) {
            Log::error('PLD2026 OTS: gagal menyelesaikan pendaftaran', [
                'id_pendaftaran' => $idPendaftaran,
                'error' => $e->getMessage(),
            ]);

            return redirect()->route('pld2026.ots.konfirmasi', $idPendaftaran)
                ->withErrors(['umum' => 'Pendaftaran gagal diselesaikan: ' . $e->getMessage()]);
        }

        // Tiket dan email di LUAR transaksi, dengan alasan yang sama seperti
        // jalur online: kegagalan mengirim email tidak boleh membatalkan
        // pendaftaran yang datanya sudah tersimpan.
        $segar = Pld2026Pendaftaran::where('id_pendaftaran', $idPendaftaran)->first();

        $emailTerkirim = null;
        $emailGalat = null;

        if ($segar !== null) {
            $this->siapkanTiket($segar);

            $hasil = $this->kirimEmail($segar);

            $emailTerkirim = $hasil['terkirim'];
            $emailGalat = $hasil['galat'];
        }

        // Hasil pengiriman DIBUAT TERLIHAT, bukan sekadar dicatat di log.
        //
        // Halaman hasil dulu menulis "Tiket dikirim ke <email>" hanya dari
        // fakta bahwa kolom emailnya terisi. Kalimat itu tidak pernah tahu
        // apakah suratnya benar-benar keluar — dan saat SMTP-nya tidak bisa
        // dihubungi, panitia tetap diberi tahu bahwa tiket sudah terkirim,
        // lalu menunggu pendaftar yang tidak akan pernah menerima apa pun.
        //
        // Dibawa lewat sesi, bukan ditulis ke barisnya, karena pertanyaannya
        // cuma "apakah percobaan barusan berhasil". Setelah halaman dimuat
        // ulang penandanya hilang, dan halaman hasil kembali bersikap netral.
        //
        // Sebab kegagalannya ikut dibawa, bukan hanya kata "gagal". Di meja
        // on-the-spot panitia harus memutuskan SEKARANG: mencatat nomor
        // pendaftar lalu melanjutkan antrean, atau menunggu orang teknis
        // memperbaiki .env. Dua keputusan itu menuntut keterangan yang
        // berbeda, dan "Tiket GAGAL dikirim" tidak bisa membedakannya —
        // lihat Pld2026Email::ringkasGalat().
        return redirect()->route('pld2026.ots.hasil', $idPendaftaran)
            ->with('email_terkirim', $emailTerkirim)
            ->with('email_galat', $emailGalat);
    }

    /*
    |--------------------------------------------------------------------------
    | Langkah 5 — hasil
    |--------------------------------------------------------------------------
    */

    /**
     * Halaman penutup: pendaftaran selesai, tiket siap dicetak.
     *
     * Halaman ini SENGAJA bisa dibuka berkali-kali dan tidak mengubah apa pun.
     * Panitia memakainya untuk mencetak ulang tiket, atau mengecek kembali apa
     * yang tadi dicatat — dan keduanya harus aman dilakukan.
     */
    public function hasil(string $idPendaftaran)
    {
        $pendaftaran = $this->pendaftaranMilik($idPendaftaran);

        return Pld2026Tampilan::view('pendaftaran-ots', [
            'langkah' => 'hasil',
            'panitia' => $this->panitia(),
            'pendaftaran' => $pendaftaran,
            'peserta' => $pendaftaran->peserta()->orderBy('id_urutan')->get(),
            'tiketSiap' => $this->qrCode->tersedia(),
            // Email yang benar-benar dicatat, supaya panitia bisa memastikan
            // sendiri apakah pendaftar ini akan menerima informasi atau tidak.
            'adaEmail' => trim((string) $pendaftaran->email) !== '',

            // Hasil percobaan kirim barusan — lihat selesai(). Bernilai
            // true/false hanya pada pemuatan PERTAMA setelah konfirmasi;
            // setelah dimuat ulang nilainya null, dan halaman hasil tidak
            // mengklaim apa-apa lagi tentang pengirimannya.
            'emailTerkirim' => session('email_terkirim'),

            // Sebab kegagalannya, dalam satu kalimat yang bisa dibaca panitia.
            // Ikut hilang saat halaman dimuat ulang, dengan alasan yang sama
            // seperti di atas: yang ditampilkan hanyalah percobaan barusan.
            'emailGalat' => session('email_galat'),
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Penjaga kepemilikan
    |--------------------------------------------------------------------------
    */

    /**
     * Pendaftaran on-the-spot yang boleh dibuka panitia ini.
     *
     * DUA syarat, dan keduanya harus terpenuhi:
     *
     *   * `ots_by` sama dengan identitas panitia yang sedang masuk. Nomor
     *     registrasi berurutan dan mudah ditebak (`PLD26EXTSMD202611040001`),
     *     jadi tanpa pemeriksaan ini seorang panitia bisa membuka — dan
     *     menyelesaikan — pendaftaran yang diinput panitia lain di unit lain.
     *     Yang lebih buruk: ia bisa menandai lunas pendaftaran yang belum
     *     dibayar.
     *
     *   * `tipe_pendaftaran` = on_the_spot. Halaman ini tidak boleh dipakai
     *     membaca pendaftar jalur online, yang berisi data anak-anak dan
     *     nomor WhatsApp mereka.
     *
     * Yang TIDAK diperiksa di sini adalah status pembayarannya; itu urusan
     * pemanggilnya. `hasil()` justru harus bisa membuka baris yang sudah lunas.
     */
    private function pendaftaranMilik(string $idPendaftaran): Pld2026Pendaftaran
    {
        $pendaftaran = Pld2026Pendaftaran::where('id_pendaftaran', $idPendaftaran)
            ->where('tipe_pendaftaran', 'on_the_spot')
            ->where('ots_by', $this->panitia()->identitas())
            ->first();

        abort_if($pendaftaran === null, 404);

        return $pendaftaran;
    }

    /**
     * Sama seperti di atas, tetapi hanya menerima draft yang BELUM selesai.
     *
     * Dipakai langkah-langkah yang mengubah data. Pendaftaran yang sudah lunas
     * tidak boleh dilanjutkan lagi: nominalnya sudah dicatat, kitnya sudah
     * tercatat, dan mengubahnya berarti menyunting catatan yang sudah sah.
     */
    private function draftMilik(string $idPendaftaran): Pld2026Pendaftaran
    {
        $pendaftaran = $this->pendaftaranMilik($idPendaftaran);

        abort_unless(
            $pendaftaran->status_bayar === 'menunggu_pembayaran',
            404
        );

        return $pendaftaran;
    }

    /*
    |--------------------------------------------------------------------------
    | Pembantu
    |--------------------------------------------------------------------------
    */

    private function panitia()
    {
        /** @var \App\Models\Pld2026Panitia $panitia */
        $panitia = Auth::guard('panitia')->user();

        return $panitia;
    }

    /**
     * Waktu hadir yang dicatat untuk peserta on-the-spot.
     *
     * Baris OTS ditandai hadir seketika panitia menutup pembayarannya, tetapi
     * pendaftaran bisa terjadi JAUH sebelum acaranya berlangsung. Bila jamnya
     * diambil dari `now()`, seorang pendaftar tanggal 5 November tercatat
     * hadir 5 November — dan laporan kehadiran per hari, juga rekap "berapa
     * orang hadir di hari puncak", ikut salah tanpa ada yang menyadarinya.
     *
     * Karena itu:
     *
     *   * mendaftar SEBELUM tanggal puncak  -> hari puncak pukul 00:00, satu-
     *     satunya waktu yang pasti benar karena hari itulah acaranya;
     *   * mendaftar PADA atau SETELAH tanggal puncak -> `now()`, karena pada
     *     saat itu pendaftarannya memang terjadi di lokasi, di depan panitia.
     *
     * Yang dibandingkan adalah `tgl_daftar` (hari draf dibuat), BUKAN
     * `tgl_konfirmasi`: aturannya tentang kapan orangnya mendaftar, dan
     * pembayaran yang baru dilunasi belakangan tidak mengubah fakta itu.
     *
     * Tanggal puncaknya dibaca dari pengaturan `tanggal_puncak` — lihat
     * config/pld2026.php. Bila nilainya tidak terbaca sebagai tanggal, jam
     * konfirmasi dipakai apa adanya: menebak tanggal berarti menulis
     * kehadiran di hari yang salah, dan itu lebih buruk daripada tidak
     * memakai aturan ini sama sekali. Kegagalannya dicatat, bukan didiamkan.
     */
    private function waktuHadirOts(Pld2026Pendaftaran $pendaftaran): Carbon
    {
        $sekarang = Carbon::now();
        $teks = trim((string) Pld2026Pengaturan::ambil('tanggal_puncak', ''));

        // Nilai kosong TIDAK diumpamakan "hari ini": Carbon membacanya sebagai
        // sekarang, dan aturannya lalu berlaku untuk semua pendaftaran —
        // diam-diam, tanpa satu pun tanggal yang benar-benar ditetapkan.
        if ($teks === '') {
            Log::warning('PLD2026 OTS: tanggal_puncak kosong, waktu hadir memakai jam konfirmasi');

            return $sekarang;
        }

        try {
            $puncak = Carbon::parse($teks)->startOfDay();
        } catch (\Throwable $e) {
            Log::warning('PLD2026 OTS: tanggal_puncak tidak bisa dibaca, waktu hadir memakai jam konfirmasi', [
                'nilai' => $teks,
            ]);

            return $sekarang;
        }

        $tglDaftar = $pendaftaran->tgl_daftar;

        if ($tglDaftar === null || $tglDaftar->copy()->startOfDay()->gte($puncak)) {
            return $sekarang;
        }

        return $puncak;
    }

    /**
     * Lokasi kerja panitia yang sedang masuk.
     *
     * Dipanggil di lebih dari satu tempat, dan sengaja TIDAK di-cache di sini:
     * Pld2026Karyawan sudah menyimpan jawaban API-nya sendiri selama 60 detik,
     * sehingga pemanggilan berulang tidak menambah satu pun permintaan HTTP.
     */
    private function lokasiPanitia(): array
    {
        return $this->karyawan->lokasi($this->panitia()->identitas());
    }

    /**
     * Menentukan unit yang dipakai, dari dua sumber dengan urutan yang tegas.
     *
     * Bila API karyawan BERHASIL, nilainya dipakai dan request diabaikan
     * sepenuhnya. Itu bukan sekadar kenyamanan: unit inilah yang menentukan
     * ujung kode unik, dan kode unik itulah yang memberi tahu panitia unit
     * pendaftar. Request yang bisa menimpanya berarti nominal pendaftar bisa
     * dibuat menunjuk unit mana pun hanya dengan menyunting HTML.
     *
     * Bila API GAGAL, unit diambil dari request dan diperiksa ke master lokasi
     * — sama seperti formulir online.
     *
     * Yang dikirim browser HANYA id unitnya; kotanya diturunkan di sini lewat
     * kotaDariUnit(). Sebelumnya kota ikut dikirim dari browser dan dicocokkan,
     * sehingga request yang disunting bisa mengirim pasangan kota–unit yang
     * berbeda dari yang dipilih — sekarang ketidakcocokan itu mustahil, bukan
     * sekadar ditolak. Efek sampingnya: formulir tidak perlu lagi memilih kota
     * lebih dulu, dan satu putaran jaringan untuk memuat daftar unit hilang.
     */
    private function tentukanUnit(Request $request, array $lokasi): ?array
    {
        if (($lokasi['status'] ?? null) === Pld2026Karyawan::DAPAT_LOKASI
            && $lokasi['unit'] !== null
            && $lokasi['kota'] !== null
        ) {
            return [
                'unit' => $lokasi['unit'],
                'unit_nama' => $lokasi['unit_nama'],
                'kode_sekolah' => $lokasi['kode_sekolah'],
                'kota' => $lokasi['kota'],
            ];
        }

        $idUnit = (string) $request->input('unit');

        if ($idUnit === '') {
            return null;
        }

        // detail() sudah menyaring unit yang tidak dikenal DAN yang sekolah
        // induknya tidak aktif, jadi satu pemeriksaan ini menutup keduanya.
        $detail = $this->lokasi->detail($idUnit);

        if (! $detail) {
            return null;
        }

        $kota = $this->lokasi->kotaDariUnit($detail->id);

        if ($kota === null) {
            return null;
        }

        return [
            'unit' => (string) $detail->id,
            'unit_nama' => (string) $detail->sublokasi,
            'kode_sekolah' => (string) $detail->id_lokasi,
            'kota' => $kota,
        ];
    }

    /**
     * Draft milik panitia ini yang belum selesai, kalau ada.
     *
     * Dipakai formulir untuk menawarkan "lanjutkan yang tadi", supaya panitia
     * yang tabnya tertutup di tengah pengisian tidak membuat baris kedua untuk
     * orang yang sama.
     *
     * Yang dicari adalah baris PALING BARU saja. Kalau panitia punya beberapa
     * draft menggantung, yang lama sengaja dibiarkan — menawarkan pilihan di
     * depan antrean justru memperlambat, dan draft lama tetap bisa
     * diselesaikan lewat alamatnya sendiri.
     */
    private function draftBerjalan(): ?Pld2026Pendaftaran
    {
        return Pld2026Pendaftaran::where('tipe_pendaftaran', 'on_the_spot')
            ->where('ots_by', $this->panitia()->identitas())
            ->where('status_bayar', 'menunggu_pembayaran')
            ->orderByDesc('id')
            ->first();
    }

    /*
    |--------------------------------------------------------------------------
    | Penyimpanan
    |--------------------------------------------------------------------------
    */

    /**
     * Simpan header + peserta, ulangi bila nomor registrasi bertabrakan.
     *
     * PERBEDAAN PENTING DARI JALUR ONLINE: alokasi kode unik di sini
     * DETERMINISTIK — `alokasikanOts()` menghasilkan tepat satu jawaban untuk
     * satu unit, bukan pilihan acak. Karena itu mengulang transaksi tidak
     * mengubah nominalnya, dan nominal yang ditampilkan ke pendaftar di layar
     * konfirmasi tetap sama sampai barisnya tersimpan.
     *
     * Nominal kembar TIDAK ditangani di sini dan memang tidak bisa: jalur
     * on-the-spot sengaja mengunci ujung nominal ke kode unit, sehingga dua
     * pendaftar dari unit yang sama dengan biaya pokok yang sama WAJIB
     * menghasilkan total yang identik. Unique key di database sudah dibatasi
     * ke jalur online untuk itu — lihat berkas SQL
     * `__pld2026_barulagi_03_kunci_unik_online.sql`.
     */
    private function simpanDenganPercobaanUlang(array $p): Pld2026Pendaftaran
    {
        $percobaanTerakhir = null;

        for ($percobaan = 1; $percobaan <= self::MAKS_PERCOBAAN; $percobaan++) {
            try {
                return DB::connection('mysql_secondary')->transaction(function () use ($p) {
                    $idPendaftaran = Pld2026Pendaftaran::generateIdPendaftaran(
                        $p['tanggal'],
                        $p['kategori'],
                        $p['kode_sekolah']
                    );

                    $alokasi = Pld2026KodeUnik::alokasikanOts(
                        $p['dasar'],
                        $p['tanggal'],
                        $p['kode_sekolah']
                    );

                    $pendaftaran = Pld2026Pendaftaran::create([
                        'id_pendaftaran' => $idPendaftaran,
                        'tgl_daftar' => $p['tanggal'],
                        // Email kosong disimpan sebagai string kosong, BUKAN
                        // null: kolomnya NOT NULL tanpa nilai bawaan, jadi
                        // null akan ditolak database. Pendaftar tanpa email
                        // tetap boleh didaftarkan.
                        'email' => $p['email'],
                        'no_kontak' => $p['no_kontak'],
                        'kategori_peserta' => $p['kategori'],

                        // Ditulis EKSPLISIT, bukan mengandalkan DEFAULT kolom,
                        // supaya request yang disunting tidak bisa menentukan
                        // tipe pendaftarannya sendiri.
                        'tipe_pendaftaran' => 'on_the_spot',
                        'ots_by' => $p['ots_by'],
                        'ots_at' => $p['ots_at'],

                        'kota' => $p['kota'],
                        'unit' => $p['unit'],
                        'unit_nama' => $p['unit_nama'],
                        'kelas' => $p['kelas'],
                        'jumlah_peserta' => $p['jumlah_peserta'],

                        'biaya_pendaftaran' => $p['biaya'],
                        'nominal_donasi' => $p['donasi'],
                        'kontribusi_operasional' => $p['operasional'],
                        'total_tanpa_kode_unik' => $alokasi['total_tanpa_kode_unik'],
                        'kode_unik' => $alokasi['kode_unik'],
                        'total_pembayaran' => $alokasi['total_pembayaran'],

                        'status_bayar' => 'menunggu_pembayaran',

                        // `via_bayar` sengaja TIDAK diisi di sini. Metodenya
                        // baru pasti di langkah terakhir — lihat metode().

                        // Panitia sudah menyaksikan sendiri datanya diisi dan
                        // pendaftar menyetujuinya di layar konfirmasi. Karena
                        // itu keduanya langsung bernilai 1, berbeda dari jalur
                        // online yang meminta pendaftar mencentangnya sendiri.
                        'setuju_kebenaran' => 1,
                        'setuju_dokumentasi' => 1,
                    ]);

                    foreach ($p['peserta'] as $urutan => $nama) {
                        Pld2026Peserta::create([
                            'id_pendaftaran' => $idPendaftaran,
                            'id_urutan' => $urutan + 1,
                            'no_peserta' => $idPendaftaran . '-' . str_pad((string) ($urutan + 1), 2, '0', STR_PAD_LEFT),
                            'nama_lengkap' => $nama,
                            'kategori_peserta' => $p['kategori'] === 'internal' ? 'internal' : 'eksternal',
                        ]);
                    }

                    return $pendaftaran;
                });
            } catch (QueryException $e) {
                // 23000 = pelanggaran constraint. Di jalur ini yang bisa
                // bertabrakan hanya nomor registrasi, karena nominal kembar
                // memang diizinkan. Selain 23000 bukan tabrakan, jangan
                // ditelan.
                if ((string) $e->getCode() !== '23000') {
                    throw $e;
                }

                $percobaanTerakhir = $e;

                Log::warning('PLD2026 OTS: tabrakan nomor registrasi, mengulang', [
                    'percobaan' => $percobaan,
                ]);
            }
        }

        throw $percobaanTerakhir;
    }

    /**
     * Mencatat penyerahan kit untuk setiap peserta pendaftaran ini.
     *
     * `insertOrIgnore`, bukan `insert`: UNIQUE KEY pada `no_peserta` membuat
     * pengulangan tidak menghasilkan baris kedua, tanpa melempar exception
     * yang harus ditangkap. Inilah yang membuat tombol "Selesai" boleh ditekan
     * dua kali.
     *
     * `kit_diambil_pada` WAJIB diisi — kolomnya NOT NULL tanpa nilai bawaan,
     * dan lupa mengisinya bukan menghasilkan kolom kosong melainkan error.
     *
     * `sumber` dan `id_unit` juga WAJIB diisi. Dulu keduanya dibiarkan kosong:
     * `sumber` jatuh ke DEFAULT 'lainnya' dan `id_unit` menjadi NULL. Akibatnya
     * laporan distribusi KIT di sekolah salah — semua scan OTS dari seluruh
     * sekolah dianggap milik satu unit, sehingga stok unit itu tampak habis
     * dan distribusi ke kelas/SDM ditolak. `insertOrIgnore` melewati model
     * Eloquent, jadi pengisian otomatis di PL2026KitScan tidak berlaku di
     * sini; nilainya harus ditulis eksplisit.
     */
    private function catatKit(Pld2026Pendaftaran $pendaftaran, $panitia): void
    {
        $sekarang = now();
        $idUnit   = strtoupper(trim((string) $pendaftaran->unit));

        $baris = Pld2026Peserta::where('id_pendaftaran', $pendaftaran->id_pendaftaran)
            ->orderBy('id_urutan')
            ->get()
            ->map(fn ($peserta) => [
                'id_pendaftaran' => $pendaftaran->id_pendaftaran,
                'id_peserta' => $peserta->id,
                'no_peserta' => (string) $peserta->no_peserta,
                'kit_diambil_pada' => $sekarang,
                // Pintu keluar KIT: didaftarkan & diserahkan saat acara.
                'sumber' => 'ots',
                'id_unit' => $idUnit !== '' ? $idUnit : null,
                'dicatat_oleh' => $panitia->nama_dan_identitas,
                'catatan' => 'Kit diserahkan saat pendaftaran on-the-spot.',
                'created_at' => $sekarang,
                'updated_at' => $sekarang,
            ])
            // Peserta tanpa no_peserta dilewati: kolomnya NOT NULL dan
            // UNIQUE, jadi baris seperti itu pasti ditolak database dan akan
            // menggagalkan seluruh INSERT batch-nya.
            ->filter(fn ($b) => $b['no_peserta'] !== '')
            ->values()
            ->all();

        if ($baris === []) {
            return;
        }

        DB::connection('mysql_secondary')->table('pl_2026_kit_scan')->insertOrIgnore($baris);
    }

    /**
     * Menyiapkan tiket PNG. Kegagalannya tidak boleh membatalkan apa pun.
     */
    private function siapkanTiket(Pld2026Pendaftaran $pendaftaran): void
    {
        try {
            $this->qrCode->pastikanAda($pendaftaran);
        } catch (\Throwable $e) {
            Log::warning('PLD2026 OTS: tiket gagal disiapkan', [
                'id_pendaftaran' => $pendaftaran->id_pendaftaran,
                'error' => $e->getMessage(),
            ]);
        }
    }

    /**
     * Mengirim email pendaftaran on-the-spot.
     *
     * DILEWATI SEPENUHNYA saat emailnya kosong. Bukan hanya karena tidak ada
     * alamat tujuan: Pld2026Email mencatat setiap penolakan ke log, dan
     * memanggilnya untuk pendaftar tanpa email akan menghasilkan satu baris
     * peringatan per pendaftar — log yang penuh peringatan normal adalah log
     * yang tidak lagi dibaca saat ada peringatan sungguhan.
     *
     * Tautan akses juga hanya diterbitkan saat ada email. `terbitkan('')` akan
     * membuat SATU token yang berlaku untuk SEMUA pendaftaran ber-email
     * kosong — satu tautan yang membuka data orang lain.
     *
     * @return array{terkirim: bool|null, galat: string|null} `terkirim` bernilai
     *               true surat keluar, false gagal dikirim, null tidak dicoba
     *               sama sekali karena emailnya kosong. Ketiganya dibedakan
     *               supaya halaman hasil bisa mengatakan yang sebenarnya,
     *               bukan menebak dari kolom yang terisi. `galat` berisi satu
     *               kalimat untuk panitia, dan hanya terisi saat `terkirim`
     *               bernilai false.
     */
    private function kirimEmail(Pld2026Pendaftaran $pendaftaran): array
    {
        $email = trim((string) $pendaftaran->email);

        if ($email === '') {
            return ['terkirim' => null, 'galat' => null];
        }

        // Objeknya dipegang di variabel, bukan dipanggil ulang lewat app():
        // Pld2026Email bukan singleton, jadi app() yang kedua akan memberi
        // instance baru yang galatTerakhir()-nya kosong — dan sebab
        // kegagalannya hilang justru di saat paling dibutuhkan.
        $pengirim = app(Pld2026Email::class);

        try {
            Pld2026Akses::terbitkan($email);

            $terkirim = $pengirim->terverifikasiOts($pendaftaran);

            return [
                'terkirim' => $terkirim,
                'galat' => $terkirim ? null : Pld2026Email::ringkasGalat($pengirim->galatTerakhir()),
            ];
        } catch (\Throwable $e) {
            Log::error('PLD2026 OTS: gagal kirim email', [
                'id_pendaftaran' => $pendaftaran->id_pendaftaran,
                'email' => $email,
                'error' => $e->getMessage(),
            ]);

            return [
                'terkirim' => false,
                'galat' => Pld2026Email::ringkasGalat($e->getMessage()),
            ];
        }
    }
}
