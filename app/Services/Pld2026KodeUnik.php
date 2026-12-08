<?php

namespace App\Services;

use App\Models\Pld2026Pendaftaran;
use Illuminate\Support\Facades\Log;

/**
 * Palestine Day 2026 — alokasi kode unik pembayaran.
 *
 * MASALAH YANG DIPECAHKAN
 * -----------------------
 * Kode unik 3 digit dipakai panitia untuk mencocokkan transfer masuk dengan
 * pendaftaran secara manual. Jebakannya: keunikan kode saja TIDAK cukup.
 *
 *   Pendaftar A : 15.000 (biaya) + 1  (donasi) + 232 (kode) = 15.233
 *   Pendaftar B : 15.000 (biaya) + 10 (donasi) + 223 (kode) = 15.233
 *
 * Dua kode berbeda, tapi nominal transfer yang harus dicocokkan panitia
 * IDENTIK. Dari sisi mutasi rekening keduanya tidak bisa dibedakan.
 *
 * Karena itu yang dijaga unik bukan kode_unik, melainkan TOTAL AKHIRNYA —
 * dan hanya dalam lingkup satu hari (dua pendaftar di hari berbeda boleh
 * kebetulan sama, karena mutasi harian yang dicocokkan panitia juga berbeda).
 *
 * TIGA ANGKA YANG DISIMPAN
 * ------------------------
 * Setiap pendaftaran menyimpan tiga angka yang hubungannya harus selalu tepat:
 *
 *   total_tanpa_kode_unik  = biaya_pendaftaran + nominal_donasi + kontribusi_operasional
 *   kode_unik              = nominal yang DITAMBAHKAN di atasnya, 1..999
 *   total_pembayaran       = total_tanpa_kode_unik + kode_unik
 *
 * Ketiganya disimpan, bukan diturunkan saat dibaca, supaya panitia bisa
 * mencocokkan mutasi bank tanpa perlu menghitung ulang — dan supaya nominal
 * yang disetujui pendaftar tidak pernah berubah diam-diam kalau tarif di
 * config diperbarui nanti.
 *
 * CATATAN PENTING soal "3 digit terakhir"
 * ---------------------------------------
 * Kode unik BUKAN tiga digit terakhir total, dan memang tidak bisa keduanya
 * sekaligus: kode = total - total_tanpa_kode_unik dan kode = total % 1000
 * hanya bisa berlaku bersamaan kalau total_tanpa_kode_unik kelipatan 1000 —
 * tidak terpenuhi begitu donasi bernilai ganjil, misalnya donasi Rp 1.
 *
 * Yang dipilih di sini adalah hubungan yang bisa dijumlahkan pembaca:
 * total_tanpa_kode_unik + kode_unik = total_pembayaran. Dengan begitu rincian
 * di halaman pembayaran berjumlah persis, dan tidak ada angka yang muncul
 * tanpa penjelasan.
 *
 * UJUNG TIGA DIGIT YANG DILARANG
 * ------------------------------
 * Meski kode_unik dan tiga digit terakhir total bukan angka yang sama, ADA
 * ujung total yang tidak boleh muncul — dan ini diperiksa terpisah dari
 * keunikan:
 *
 *   001–025  dilarang di SEMUA jalur.
 *   050–055  dilarang di jalur ONLINE, karena ujung itu DIPESAN untuk
 *            pendaftaran on-the-spot: tiap unit Sekolah Rabbani punya
 *            ujungnya sendiri (lihat UJUNG_UNIT_OTS), sehingga panitia di
 *            lokasi bisa mengenali unit pendaftar langsung dari nominal
 *            transfernya. Karena itu jalur online justru harus MENGHINDARI
 *            ujung-ujung tersebut — kalau tidak, dua pendaftar dari jalur
 *            berbeda akan tampak berasal dari unit yang sama.
 *
 * Contoh yang ditolak: biaya 15.000 + donasi 900 = 15.900, kode 123 ->
 * total 16.023. Kodenya sendiri sah, tetapi berakhiran 023 dan 023 ada di
 * dalam 001–025.
 *
 * JAMINAN TERMINASI
 * -----------------
 * Ada 31 ujung yang dilarang (001–025 dan 050–055). Karena nilai dasar
 * menggeser pemetaan kode ke ujung, banyaknya kode yang terbuang bergantung
 * pada dasar itu sendiri — 30 atau 31 dari 999, tidak pernah lebih. Jadi
 * selalu tersedia paling sedikit 968 kandidat. Kalau hari itu sudah ada N
 * pendaftaran, himpunan total terpakai memblokir paling banyak N kandidat
 * lagi, sehingga sisanya paling sedikit 968 - N. Selama pendaftaran per hari
 * jauh di bawah angka itu, kode unik tidak akan pernah melebihi 3 digit dan
 * fungsi ini tidak akan pernah kehabisan kandidat.
 *
 * Jaring pengaman terakhir ada di database: UNIQUE KEY
 * (tgl_daftar, total_pembayaran). Kalau dua permintaan berjalan benar-benar
 * bersamaan dan memilih total yang sama, INSERT kedua ditolak database.
 * Controller menangkapnya dan mencoba ulang — lihat
 * Pld2026PendaftaranController::simpan().
 */
class Pld2026KodeUnik
{
    /**
     * Ujung tiga digit yang DIPESAN untuk pendaftaran on-the-spot, per kode
     * unit Sekolah Rabbani.
     *
     * Kuncinya kode sekolah (kolom `kode_sekolah` / `id_lokasi` pada master
     * lokasi), nilainya ujung tiga digit total pembayaran. Empat unit Bandung
     * berbagi satu ujung karena panitia di lokasi memang mengelompokkannya
     * begitu — yang dibedakan hanya kota/unit besar, bukan tiap gedung.
     *
     * Konstanta ini dipakai dua arah, dan keduanya HARUS memakai daftar yang
     * sama supaya tidak ada ujung yang diperebutkan dua jalur:
     *
     *   1. jalur online MENGHINDARI seluruh nilai di sini (lihat
     *      ujungDilarangOnline()) — ujung ini milik on-the-spot;
     *   2. halaman pendaftaran on-the-spot nanti MEMAKAI salah satu nilai di
     *      sini sesuai unit pendaftar.
     *
     * Halaman on-the-spot belum dibuat. Begitu dibuat, ia membaca daftar ini —
     * jangan menyalinnya ke tempat lain, karena salinan yang berbeda sedikit
     * saja berarti dua jalur bisa menghasilkan total yang sama.
     */
    public const UJUNG_UNIT_OTS = [
        // Bandung (ARC / Cimahi / CMB / UBR) — satu ujung untuk empat kode.
        'ARC' => 50,
        'CMH' => 50,
        'CMB' => 50,
        'UBR' => 50,
        'DPK' => 51,
        'RMB' => 52,
        'PWK' => 53,
        'SBG' => 54,
        'SMD' => 55,
    ];

    /**
     * Ujung tiga digit yang dilarang di SEMUA jalur, apa pun tipe
     * pendaftarannya. Tiap pasangan adalah rentang inklusif [dari, sampai].
     *
     * Terpisah dari UJUNG_UNIT_OTS karena alasan larangannya berbeda: yang ini
     * dilarang untuk seluruh jalur termasuk on-the-spot, sedangkan ujung unit
     * hanya dilarang di jalur online — di on-the-spot justru ia yang dipakai.
     */
    private const UJUNG_DILARANG_SEMUA = [[1, 25]];

    /**
     * Seluruh ujung tiga digit yang tidak boleh muncul pada total pembayaran
     * jalur ONLINE.
     *
     * = rentang yang dilarang semua jalur + setiap ujung yang dipesan untuk
     * on-the-spot. Diambil dari konstanta di atas, bukan ditulis ulang, supaya
     * menambah unit baru cukup di satu tempat.
     *
     * @return array<int, int>
     */
    public static function ujungDilarangOnline(): array
    {
        $dilarang = [];

        foreach (self::UJUNG_DILARANG_SEMUA as [$dari, $sampai]) {
            $dilarang = array_merge($dilarang, range($dari, $sampai));
        }

        return array_values(array_unique(array_merge(
            $dilarang,
            array_values(self::UJUNG_UNIT_OTS)
        )));
    }

    /**
     * Ujung tiga digit sebuah total pembayaran.
     *
     * Modulo, bukan pemotongan string: totalnya integer dan tidak pernah
     * negatif, jadi 16.023 mengembalikan 23 tanpa perlu mengubahnya jadi teks.
     */
    public static function ujung(int $total): int
    {
        return $total % 1000;
    }

    /**
     * Hitung nilai dasar pembayaran, yaitu total SEBELUM kode unik.
     *
     * Semua parameter diperlakukan sebagai rupiah bulat; nominal sen tidak
     * dipakai di event ini dan sengaja dibulatkan agar aritmetika kode unik
     * tetap eksak.
     */
    public static function hitungDasar(int $jumlahPeserta, int $donasi, int $operasional = 0): int
    {
        $biayaPerOrang = (int) Pld2026Pengaturan::ambil('biaya_pendaftaran', 15000);

        return ($biayaPerOrang * $jumlahPeserta) + $donasi + $operasional;
    }

    /**
     * Pilih kode unik untuk sebuah pendaftaran.
     *
     * @param  int     $dasar      total sebelum kode unik (lihat hitungDasar)
     * @param  string  $tglDaftar  tanggal 'Y-m-d' — lingkup keunikan
     * @return array{total_tanpa_kode_unik:int, kode_unik:int, total_pembayaran:int}
     *
     * @throws \RuntimeException kalau tidak ada kandidat tersisa (praktisnya
     *         hanya terjadi kalau satu hari sudah menembus ~998 pendaftaran)
     */
    public static function alokasikan(int $dasar, string $tglDaftar): array
    {
        $maks = (int) Pld2026Pengaturan::ambil('kode_unik_max', 999);

        // Ambil SELURUH total yang sudah dipakai hari itu, termasuk yang sudah
        // dibatalkan. Sengaja tidak difilter: index unik di database juga tidak
        // memfilter, jadi menyaring di sini justru akan menghasilkan kandidat
        // yang pasti ditolak saat INSERT.
        $terpakai = array_flip(
            Pld2026Pendaftaran::where('tgl_daftar', $tglDaftar)
                ->pluck('total_pembayaran')
                ->map(fn ($v) => (int) round((float) $v))
                ->all()
        );

        // Ujung yang dilarang, dibalik jadi kunci agar pemeriksaannya O(1) —
        // sama seperti $terpakai. Dihitung sekali di luar loop, bukan di dalam,
        // karena himpunannya tidak berubah sepanjang pencarian.
        $ujungTerlarang = array_flip(self::ujungDilarangOnline());

        $kandidat = [];

        for ($kode = 1; $kode <= $maks; $kode++) {
            $total = $dasar + $kode;

            if (isset($terpakai[$total])) {
                continue;
            }

            // Dua syarat berbeda: $terpakai menjaga nominal ini belum dipakai
            // pendaftar lain hari itu, sedangkan ujung menjaga nominalnya tidak
            // bertabrakan dengan rentang yang sudah dipesan jalur lain.
            if (isset($ujungTerlarang[self::ujung($total)])) {
                continue;
            }

            $kandidat[] = $kode;
        }

        if (empty($kandidat)) {
            throw new \RuntimeException(
                'Kode unik habis untuk tanggal ' . $tglDaftar . '. ' .
                'Jumlah pendaftaran hari itu sudah terlalu banyak; hubungi panitia.'
            );
        }

        // Diacak, bukan diambil terkecil. Kode unik yang berurutan membuat
        // orang bisa menebak nominal pendaftar lain hanya dari nomor urutnya.
        $kode = $kandidat[random_int(0, count($kandidat) - 1)];

        return [
            'total_tanpa_kode_unik' => $dasar,
            'kode_unik' => $kode,
            'total_pembayaran' => $dasar + $kode,
        ];
    }

    /**
     * Ujung tiga digit yang dipesan untuk sebuah kode unit Sekolah Rabbani.
     *
     * Mengembalikan null bila unitnya tidak ada di peta — termasuk saat
     * nilainya null atau kosong, yang berarti panitia belum berhasil
     * ditentukan unitnya (lihat Pld2026Karyawan).
     */
    public static function ujungUnit(?string $kodeSekolah): ?int
    {
        return self::UJUNG_UNIT_OTS[strtoupper(trim((string) $kodeSekolah))] ?? null;
    }

    /**
     * Pilih kode unik untuk pendaftaran ON-THE-SPOT.
     *
     *--------------------------------------------------------------------------
     * YANG DIPERJUANGKAN DI SINI BUKAN KEUNIKAN, MELAINKAN UJUNGNYA
     *--------------------------------------------------------------------------
     * Jalur online memakai alokasikan() dan menjauhi ujung 050–055, karena
     * ujung-ujung itu milik meja pendaftaran di lokasi. Fungsi ini adalah sisi
     * sebaliknya: ia justru MENGUNCI ujung total ke ujung unit pendaftar,
     * supaya panitia bisa mengenali unit seseorang langsung dari nominal yang
     * masuk — tanpa membuka data pendaftaran.
     *
     * Karena ujungnya terkunci, seluruh pendaftar dari unit yang sama dengan
     * nominal dasar yang sama akan menghasilkan total yang IDENTIK. Itu bukan
     * kelalaian: UNIQUE KEY (tgl_daftar, total_pembayaran) sengaja dibatasi ke
     * jalur online lewat kolom generated `total_kunci_unik`, sehingga baris
     * on-the-spot boleh kembar dan tersimpan apa adanya. Fungsi ini karena itu
     * TIDAK memeriksa total yang sudah terpakai, dan TIDAK PERNAH melempar —
     * memblokir meja pendaftaran di tengah antrean jauh lebih merugikan
     * daripada satu nominal yang tidak bisa dibedakan dari nominal lain.
     *
     * Yang membedakan dua pendaftar kembar bukan nominalnya, melainkan catatan
     * panitia di meja: `nominal_dibayar` dan `catatan_bayar`.
     *
     *--------------------------------------------------------------------------
     * KENAPA DETERMINISTIK
     *--------------------------------------------------------------------------
     * Hanya ada SATU kode di 1..999 yang membuat total berujung $ujung, jadi
     * hasilnya dihitung langsung — bukan dicari dengan mengacak seperti
     * alokasikan(). Akibatnya angka yang ditampilkan di layar panitia selalu
     * sama dengan angka yang tersimpan, walau halaman dimuat ulang berkali-kali
     * sebelum ditekan simpan. Pada alur berhadapan langsung dengan pembayar,
     * nominal yang berubah sendiri di layar adalah sumber keributan.
     *
     *--------------------------------------------------------------------------
     * DUA KEADAAN YANG TIDAK BISA MEMAKAI UJUNG UNIT
     *--------------------------------------------------------------------------
     *   1. Unitnya tidak ada di peta (mis. sekolah nonaktif, atau API gagal
     *      sehingga unit diisi manual dengan nilai yang tidak dikenal). Jalur
     *      online yang dipakai — lihat alokasikanTanpaGagal().
     *
     *   2. Nilai dasarnya SUDAH berujung tepat di ujung unit itu — mis.
     *      15.000 + donasi 50 = 15.050 untuk unit berujung 050. Satu-satunya
     *      kode yang mempertahankan ujung itu adalah 0, karena setiap kode lain
     *      yang kongruen (1.000, 2.000, …) sudah melewati batas tiga digit.
     *      Di sini kode 0 DIPAKAI, dan itu disengaja: janji "nominal menunjukkan
     *      unit" adalah alasan fitur ini ada, dan kode 0 tetap menjaganya utuh
     *      (15.050 + 0 = 15.050, berujung 050). Yang dikorbankan hanya tampilan
     *      "Kode unik: 000" — karena itu halaman dan email on-the-spot tidak
     *      menampilkan baris kode unik saat nilainya 0.
     *
     * @param  int         $dasar       total sebelum kode unik (lihat hitungDasar)
     * @param  string      $tglDaftar   tanggal 'Y-m-d'
     * @param  string|null $kodeSekolah kode sekolah induk unit pendaftar
     *                                  (kolom `id_lokasi`, mis. 'ARC' — BUKAN
     *                                  'ARCTK' yang merupakan id unitnya)
     * @return array{total_tanpa_kode_unik:int, kode_unik:int, total_pembayaran:int}
     */
    public static function alokasikanOts(int $dasar, string $tglDaftar, ?string $kodeSekolah): array
    {
        $ujung = self::ujungUnit($kodeSekolah);

        if ($ujung === null) {
            return self::alokasikanTanpaGagal($dasar, $tglDaftar);
        }

        // Satu-satunya kode di 1..999 yang membuat total berujung $ujung.
        // Modulo ganda supaya hasilnya tetap 0..999 walau $dasar lebih besar
        // maupun lebih kecil daripada $ujung — PHP memberi sisa negatif untuk
        // operand negatif, dan tanpa koreksi +1000 itu hasilnya bisa negatif.
        $kode = (($ujung - ($dasar % 1000)) % 1000 + 1000) % 1000;

        return [
            'total_tanpa_kode_unik' => $dasar,
            'kode_unik' => $kode,
            'total_pembayaran' => $dasar + $kode,
        ];
    }

    /**
     * Nominal yang harus dibayar pendaftar menurut cara bayarnya.
     *
     * KODE UNIK HANYA BERGUNA UNTUK QRIS, dan tidak untuk tunai.
     *
     * Tiga digit itu ada supaya panitia bisa mencocokkan uang yang MASUK tanpa
     * pendaftarnya hadir — mutasi bank atau notifikasi QRIS datang sebagai
     * deretan nominal, dan ujung yang berbeda-beda membuat tiap baris bisa
     * dipasangkan ke pendaftarannya. Untuk tunai tidak ada yang perlu
     * dicocokkan: uangnya berpindah di depan mata, di meja yang sama, kepada
     * panitia yang baru saja mengetik pendaftarannya. Menambahkan 50 rupiah di
     * ujung nominal tunai tidak membeli apa pun, dan hanya membuat pendaftar
     * mengira ada biaya tersembunyi — atau, lebih buruk, panitia membulatkan
     * sendiri angkanya dan barisnya tercatat sebagai berselisih.
     *
     * Karena itu tunai memakai total SEBELUM kode unik ditambahkan.
     *
     * Aturan ini tinggal di sini, bukan diulang di view dan controller, supaya
     * angka yang dibacakan panitia dan angka yang dibandingkan server saat
     * memutuskan "ada selisih?" tidak pernah bisa berbeda.
     */
    public static function tagihanUntukMetode(Pld2026Pendaftaran $pendaftaran, string $metode): int
    {
        return $metode === 'qris'
            ? (int) $pendaftaran->total_pembayaran
            : (int) $pendaftaran->total_tanpa_kode_unik;
    }

    /**
     * Jalur online, tetapi tidak pernah melempar.
     *
     * alokasikan() melempar RuntimeException begitu kandidatnya habis, dan itu
     * perilaku yang benar untuk pendaftar online: ia bisa diminta mencoba lagi
     * nanti. Di meja on-the-spot tidak ada "nanti" — orangnya sedang berdiri di
     * depan panitia. Karena itu kegagalannya ditangkap di sini dan diganti kode
     * darurat yang dijamin ada, supaya pendaftarannya tetap tercatat sekarang
     * dan bisa dibetulkan panitia setelah antrean surut.
     */
    private static function alokasikanTanpaGagal(int $dasar, string $tglDaftar): array
    {
        try {
            return self::alokasikan($dasar, $tglDaftar);
        } catch (\Throwable $e) {
            $kode = self::kodeDarurat($dasar);

            Log::warning('PLD2026: kode unik on-the-spot memakai kode darurat', [
                'dasar' => $dasar,
                'tgl' => $tglDaftar,
                'kode' => $kode,
                'sebab' => $e->getMessage(),
            ]);

            return [
                'total_tanpa_kode_unik' => $dasar,
                'kode_unik' => $kode,
                'total_pembayaran' => $dasar + $kode,
            ];
        }
    }

    /**
     * Kode paling awal yang ujungnya tidak dipesan jalur mana pun.
     *
     * Memakai ujungDilarangOnline(), bukan hanya UJUNG_DILARANG_SEMUA, dan itu
     * disengaja lebih ketat daripada yang sebenarnya diwajibkan bagi on-the-spot.
     * Alasannya: jalur ini dipakai justru ketika ujung unit sudah tidak bisa
     * dipertahankan, sehingga barisnya TIDAK LAGI bisa dikenali unitnya dari
     * nominal. Membiarkannya berujung 050–055 akan membuatnya tampak seperti
     * pendaftar dari unit tertentu — salah satu unit akan "mengklaim" nominal
     * yang bukan miliknya saat rekap harian dicocokkan.
     *
     * Dari 999 kemungkinan hanya 31 yang terlarang, jadi kode ini selalu ketemu.
     * Dipakai HANYA saat alokasikan() kehabisan kandidat — keadaan yang
     * praktisnya berarti satu hari sudah menembus ~968 pendaftaran.
     */
    private static function kodeDarurat(int $dasar): int
    {
        $terlarang = array_flip(self::ujungDilarangOnline());

        for ($kode = 1; $kode <= 999; $kode++) {
            if (! isset($terlarang[self::ujung($dasar + $kode)])) {
                return $kode;
            }
        }

        // Tidak mungkin tercapai: hanya 31 ujung terlarang dari 1.000.
        return 1;
    }

    /**
     * Format kode unik jadi tiga digit untuk ditampilkan.
     *
     * Nilainya disimpan sebagai integer di database; padding hanya urusan
     * tampilan supaya "7" terbaca sebagai "007" dan tidak disangka salah tulis.
     */
    public static function format(int $kodeUnik): string
    {
        return str_pad((string) $kodeUnik, 3, '0', STR_PAD_LEFT);
    }
}
