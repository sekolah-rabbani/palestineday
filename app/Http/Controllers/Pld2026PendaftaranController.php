<?php

namespace App\Http\Controllers;

use App\Models\Pld2026Akses;
use App\Models\Pld2026NotifUlangLog;
use App\Models\Pld2026Pendaftaran;
use App\Models\Pld2026Peserta;
use App\Services\Pld2026Email;
use App\Services\Pld2026Kelas;
use App\Services\Pld2026KodeUnik;
use App\Services\Pld2026Lokasi;
use App\Services\Pld2026Pengaturan;
use App\Services\Pld2026QrCode;
use App\Services\Pld2026Tampilan;
use App\Services\Pld2026Uang;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

/**
 * Palestine Day 2026 — pendaftaran & pembayaran.
 *
 * Terpisah penuh dari alur Palestine Day 2025 (PendaftaranController).
 * Tidak memakai Tripay, tidak memakai voucher, tidak memakai jersey.
 * Pembayaran diverifikasi manual oleh panitia.
 */
class Pld2026PendaftaranController extends Controller
{
    /** Berapa kali INSERT diulang saat kena tabrakan unique. */
    private const MAKS_PERCOBAAN = 5;

    /**
     * Bentuk nilai rupiah yang diterima dari formulir.
     *
     * Dua bentuk saja, dan tidak ada bentuk ketiga:
     *
     *     ^\d+$                  angka murni      100000, 250
     *     ^\d{1,3}(\.\d{3})*$    gaya Indonesia   100.000, 1.000.000
     *
     * Sengaja tidak memakai aturan `numeric` bawaan. `numeric` menerima
     * "100.000" (dan membacanya 100), juga menerima "1e5" dan "100.5" —
     * jadi meloloskannya berarti tidak ada penjaga yang sesungguhnya.
     *
     * Sengaja juga BUKAN "buang semua yang bukan angka". Aturan itu akan
     * mengubah "1.5" menjadi 15 — kesalahan sepuluh kali lipat, lebih buruk
     * daripada sekadar menolak dengan pesan galat.
     *
     * (?=.*[1-9]) menuntut ada minimal satu digit bukan nol — pengganti
     * `min:1`. Aturan `min` pada string yang tidak lagi ber-aturan `numeric`
     * ternyata hanya menghitung panjang, jadi "0" lolos karena panjangnya 1.
     * Sudah diuji: tanpa penjaga ini, donasi Rp 0 tersimpan tanpa pesan galat
     * apa pun. Aturan `min:1` di bawah karena itu memang tidak lagi dipakai.
     *
     * Bentuk "semua nol" apa pun ikut tertolak — "0", "00", "0.000" — bukan
     * hanya "0", sebab setelah pemisahnya dibuang ketiganya sama-sama nol.
     *
     * WAJIB dipakai dalam bentuk array, JANGAN disambung dengan tanda pipa:
     *
     *     ['required', 'regex:' . self::POLA_RUPIAH]      benar
     *     'required|regex:' . self::POLA_RUPIAH           SALAH
     *
     * Laravel memecah aturan pada karakter pipa, dan pola ini memakai pipa
     * untuk alternasinya. Bentuk string akan terbelah tepat di tengah pola,
     * lalu preg_match() menerima potongan tanpa delimiter penutup dan
     * melempar "No ending delimiter '/' found" saat formulir dikirim.
     *
     * Polanya sendiri kini tinggal di App\Services\Pld2026Uang, karena halaman
     * on-the-spot memakai aturan yang sama. Alias ini dipertahankan supaya
     * seluruh pemakaian `self::POLA_RUPIAH` di berkas ini tetap bekerja dan
     * tetap menunjuk satu sumber — bukan salinan yang bisa menyimpang.
     */
    private const POLA_RUPIAH = Pld2026Uang::POLA_RUPIAH;

    /**
     * @var Pld2026Lokasi
     */
    protected $lokasi;

    /**
     * @var Pld2026Kelas
     */
    protected $kelas;

    /**
     * Ditulis tanpa promotion constructor: composer.json modul ini masih
     * mengizinkan PHP 7.3, dan promotion baru ada di PHP 8.0.
     */
    public function __construct(Pld2026Lokasi $lokasi, Pld2026Kelas $kelas)
    {
        $this->lokasi = $lokasi;
        $this->kelas = $kelas;

        // config/app.php memakai locale 'en', jadi translatedFormat() akan
        // menulis "04 November 2026" gaya Inggris (dan "January", bukan
        // "Januari") walau seluruh halaman berbahasa Indonesia. Locale Carbon
        // diarahkan ke 'id' khusus di modul ini supaya tanggal di halaman
        // pendaftar cocok dengan kalimat di FAQ dan pengumuman panitia.
        //
        // Disetel di sini, bukan di config/app.php, karena modul 2025 punya
        // halaman sendiri yang belum diperiksa ulang — mengubah locale global
        // berarti mengubah tampilan modul itu juga.
        Carbon::setLocale('id');
    }

    /*
    |--------------------------------------------------------------------------
    | Data master lokasi
    |--------------------------------------------------------------------------
    */

    /**
     * Query kota & unit dipindahkan ke App\Services\Pld2026Lokasi supaya
     * landing page membaca daftar yang sama saat menyebut cakupan wilayah.
     * Dua pembungkus tipis di bawah menjaga pemanggil lama tetap bekerja.
     */
    private function daftarKota()
    {
        return $this->lokasi->kota();
    }

    private function daftarUnit($kota)
    {
        return $this->lokasi->unit($kota);
    }

    /**
     * Batas waktu pendaftaran, atau null bila panitia belum/ tidak memasangnya.
     */
    private function batasPendaftaran()
    {
        $batas = Pld2026Pengaturan::ambil('batas_pendaftaran');

        return filled($batas) ? Carbon::parse($batas) : null;
    }

    /**
     * Apakah pendaftaran sudah lewat batas waktu.
     *
     * Ditegakkan di server, bukan hanya disembunyikan di tampilan: tanggal
     * batas ada di HTML dan bisa dilihat siapa saja, jadi tombol yang
     * dinonaktifkan saja tidak cukup untuk menolak pendaftaran yang telat.
     */
    private function pendaftaranDitutup(): bool
    {
        $batas = $this->batasPendaftaran();

        return $batas !== null && now()->greaterThan($batas);
    }

    /*
    |--------------------------------------------------------------------------
    | Form
    |--------------------------------------------------------------------------
    */

    public function form()
    {
        return Pld2026Tampilan::view('pendaftaran', [
            'daftarKota' => $this->daftarKota(),
            'biayaPerOrang' => (int) Pld2026Pengaturan::ambil('biaya_pendaftaran'),            'maksPeserta' => (int) Pld2026Pengaturan::ambil('maks_peserta'),
            'donasiCepat' => Pld2026Pengaturan::ambil('donasi_cepat'),
            'merchandiseUrl' => Pld2026Pengaturan::ambil('merchandise_url'),
            'batasPendaftaran' => $this->batasPendaftaran(),
            'pendaftaranDitutup' => $this->pendaftaranDitutup(),
            // Tanggal puncak acara dalam bentuk siap baca ("Sabtu, 14 November
            // 2026"), dipakai pesan "pendaftaran sudah ditutup". Dihitung di
            // sini, bukan di view: dua pohon tampilan (baru & lama) memakai
            // kalimat yang sama, dan format tanggal tidak boleh ditulis dua kali.
            'tanggalAcara' => $this->tanggalAcara(),
        ]);
    }

    /**
     * Tanggal puncak acara dari pengaturan `hari_h`, siap ditampilkan.
     *
     * Locale aplikasi ini `en`, jadi translatedFormat() akan menghasilkan
     * "Saturday, 14 November 2026". Pesannya berbahasa Indonesia, jadi
     * tanggalnya dipaksa ber-locale `id` di sini — bukan di view, supaya tidak
     * ada dua tempat yang harus diingat saat locale aplikasi berubah.
     *
     * Null bila panitia belum mengisi tanggalnya; pemanggil yang memutuskan
     * kalimat tanpa tanggal, bukan menampilkan "di hari —".
     */
    private function tanggalAcara(): ?string
    {
        $hariH = (array) Pld2026Pengaturan::ambil('hari_h', []);
        $tanggal = trim((string) ($hariH['tanggal'] ?? ''));

        if ($tanggal === '') {
            return null;
        }

        try {
            return Carbon::parse($tanggal)->locale('id')->translatedFormat('l, j F Y');
        } catch (\Throwable $e) {
            // Tanggal yang tidak terbaca tetap ditampilkan apa adanya daripada
            // menghilang dari kalimat penutup.
            return $tanggal;
        }
    }

    /**
     * Endpoint cascade kota → unit.
     *
     * Dipanggil JavaScript saat dropdown kota berubah. Sengaja mengembalikan
     * data mentah saja; penyusunan tampilan ada di sisi klien.
     */
    public function apiUnit($kota)
    {
        return response()->json([
            'success' => true,
            'kota' => $kota,
            'unit' => $this->daftarUnit($kota)->map(function ($u) {
                return [
                    'id' => $u->id,
                    'nama' => $u->sublokasi,
                ];
            })->values(),
        ]);
    }

    /**
     * Endpoint daftar kelas untuk satu unit.
     *
     * Dipanggil JavaScript saat dropdown unit berubah. Yang dikembalikan hanya
     * NAMA kelas — token API Sekolah Rabbani tetap di sisi server dan tidak
     * pernah ikut terkirim ke browser.
     *
     * SELALU HTTP 200, termasuk saat API eksternalnya menolak atau mati.
     * Kegagalan di sana adalah keadaan yang sudah diperhitungkan, bukan galat
     * HTTP: klien membacanya lewat `success`, dan kolom Kelas kembali jadi
     * isian teks biasa. Membalas 4xx/5xx akan membuat klien gagal membaca
     * JSON-nya di tengah jalan — sama seperti apiUnit() di atas.
     */
    public function apiKelas($unit)
    {
        // Tanpa penjaga ini, id unit yang salah ketik akan lolos sebagai null
        // dan penyaringan di Pld2026Kelas akan dibandingkan dengan null —
        // berpotensi menampilkan kelas milik sekolah lain.
        $detail = $this->lokasi->detail($unit);

        if (! $detail) {
            return response()->json([
                'success' => false,
                'unit' => $unit,
                'kelas' => [],
            ]);
        }

        $kelas = $this->kelas->untukSekolah($detail->id_lokasi, $detail->grup_jenjang);

        return response()->json([
            'success' => $kelas !== null,
            'unit' => $unit,
            'kelas' => $kelas ?: [],
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Simpan pendaftaran
    |--------------------------------------------------------------------------
    */

    public function simpan(Request $request)
    {
        // Diperiksa SEBELUM validasi apa pun: pendaftaran yang telat tidak perlu
        // diberi tahu kolom mana yang salah, ia perlu tahu bahwa waktunya habis.
        if ($this->pendaftaranDitutup()) {
            return redirect()->route('pld2026.pendaftaran.form')
                ->withErrors(['umum' => 'Pendaftaran sudah ditutup pada '
                    . $this->batasPendaftaran()->translatedFormat('j F Y, H.i') . ' WIB. '
                    . 'Hubungi panitia bila Anda merasa ini keliru.'])
                ->withInput();
        }

        $maksPeserta = (int) Pld2026Pengaturan::ambil('maks_peserta');

        $validator = Validator::make($request->all(), [
            'email' => 'required|email|max:150',

            // Formatnya diperiksa lewat pemeriksa yang MENORMALKAN dulu, bukan
            // lewat `regex:` — lihat Pld2026Uang::pesanKontak(). "0813-2096-9090"
            // dan "+62 813 2096 9090" adalah bentuk yang paling sering
            // diketik, dan keduanya akan ditolak `regex:` biasa padahal
            // nomornya benar.
            'no_kontak' => ['required', 'string', 'max:25', function ($atribut, $nilai, $fail) {
                $pesan = Pld2026Uang::pesanKontak($nilai);
                if ($pesan !== null) {
                    $fail($pesan);
                }
            }],
            'kategori_peserta' => ['required', Rule::in(['internal', 'eksternal'])],

            'kota' => ['required', Rule::in($this->daftarKota())],
            'unit' => 'required|string|max:6',

            // Kelas HANYA untuk internal. Untuk eksternal fieldnya tidak
            // dirender, jadi jangan sampai nilai sisa dari request ikut lolos.
            'kelas' => 'required_if:kategori_peserta,internal|nullable|string|max:50',

            'peserta' => 'required|array|min:1|max:' . $maksPeserta,
            'peserta.*.nama_lengkap' => 'required|string|max:150',

            // POLA_RUPIAH, bukan `numeric`. `numeric` menerima "100.000"
            // (is_numeric bernilai benar) padahal nilainya 100, dan menerima
            // "1e5" maupun "100.5" yang bukan rupiah bulat. Polanya menerima
            // angka murni dan bentuk berlabel ribuan, lalu nominalRupiah()
            // membacanya dengan benar. Lihat catatan di method itu.
            //
            // Ditulis sebagai array, bukan string berpipa: pola ini memuat
            // karakter pipa untuk alternasinya, dan Laravel memecah aturan
            // pada pipa. Lihat catatan di POLA_RUPIAH.
            'donasi' => ['required', 'regex:' . self::POLA_RUPIAH],
            'operasional' => ['nullable', 'regex:' . self::POLA_RUPIAH],

            // Dua pernyataan ini WAJIB. Di modul 2025 checkbox serupa hanya
            // dicek di sisi klien, sehingga bisa dilewati; di sini ditegakkan
            // di server.
            'setuju_kebenaran' => 'accepted',
            'setuju_dokumentasi' => 'accepted',
        ], [
            // Formulir pendaftaran menampilkan galat ini tepat di bawah
            // kolomnya, jadi bahasanya harus konsisten Indonesia — tanpa
            // entri di bawah, Laravel memakai pesan bawaannya yang Inggris
            // untuk email, no_kontak, kategori_peserta, dan kelas.
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email belum benar.',
            'email.max' => 'Email terlalu panjang, maksimal 150 karakter.',
            'no_kontak.required' => 'Nomor WhatsApp wajib diisi.',
            'no_kontak.max' => 'Nomor WhatsApp terlalu panjang.',
            'kategori_peserta.required' => 'Kategori peserta wajib dipilih.',
            'kategori_peserta.in' => 'Kategori peserta yang dipilih tidak dikenal.',
            'kota.required' => 'Kota/Sekolah Rabbani wajib dipilih.',
            'kota.in' => 'Kota/Sekolah Rabbani yang dipilih tidak dikenal.',
            'unit.required' => 'Unit Sekolah Rabbani wajib dipilih.',
            'unit.max' => 'Unit Sekolah Rabbani yang dipilih tidak dikenal.',
            'kelas.required_if' => 'Kelas wajib diisi untuk peserta internal.',
            'kelas.max' => 'Kelas terlalu panjang, maksimal 50 karakter.',
            'peserta.required' => 'Minimal satu peserta harus diisi.',
            'peserta.max' => 'Maksimal ' . $maksPeserta . ' peserta per pendaftaran.',
            'peserta.*.nama_lengkap.required' => 'Nama lengkap peserta wajib diisi.',
            // .regex menangani dua hal sekaligus: bentuk yang tidak dikenal
            // ("1.5", "abc") DAN nominal nol. Pesannya karena itu menyebut
            // keduanya, supaya yang mengetik "0" tidak bingung membaca
            // "hanya boleh berisi angka" padahal yang diketiknya angka.
            'donasi.required' => 'Donasi Palestine Day wajib diisi, berikan donasi terbaikmu.',
            'donasi.regex' => 'Donasi harus berupa angka lebih dari nol, mis. 100000 atau 100.000.',
            'operasional.regex' => 'Kontribusi operasional harus berupa angka lebih dari nol, mis. 100000 atau 100.000.',
            'setuju_kebenaran.accepted' => 'Anda harus menyetujui pernyataan kebenaran data.',
            'setuju_dokumentasi.accepted' => 'Anda harus menyetujui pernyataan dokumentasi kegiatan.',
        ]);

        if ($validator->fails()) {
            return redirect()->route('pld2026.pendaftaran.form')
                ->withErrors($validator)
                ->withInput();
        }

        // Unit harus benar-benar milik kota yang dipilih. Ini menutup kasus
        // seseorang menyunting HTML dan mengirim unit dari kota lain.
        $unit = $this->daftarUnit($request->kota)->firstWhere('id', $request->unit);
        if (!$unit) {
            return redirect()->route('pld2026.pendaftaran.form')
                ->withErrors(['unit' => 'Unit yang dipilih tidak terdaftar pada kota tersebut.'])
                ->withInput();
        }

        $pesertaBersih = collect($request->peserta)
            ->pluck('nama_lengkap')
            ->map(fn ($n) => trim((string) $n))
            ->filter(fn ($n) => $n !== '')
            ->values();

        $jumlahPeserta = $pesertaBersih->count();
        $donasi = $this->nominalRupiah($request->donasi);
        $operasional = $this->nominalRupiah($request->operasional);
        $kategori = $request->kategori_peserta;

        $biaya = (int) Pld2026Pengaturan::ambil('biaya_pendaftaran') * $jumlahPeserta;
        $dasar = Pld2026KodeUnik::hitungDasar($jumlahPeserta, $donasi, $operasional);
        $tglDaftar = now()->toDateString();

        $payload = [
            'tanggal' => $tglDaftar,
            'email' => strtolower(trim($request->email)),
            'no_kontak' => $this->normalisasiKontak($request->no_kontak),
            'kategori' => $kategori,
            'kota' => $request->kota,
            'unit' => $unit->id,
            'unit_nama' => $unit->sublokasi,
            // Kode sekolah INDUK dari unit yang dipilih — dipakai menyusun
            // nomor registrasi (PLD26IN|EXT + kode + tanggal + urutan).
            'kode_sekolah' => (string) $unit->id_lokasi,
            // Kelas hanya disimpan untuk internal — untuk eksternal dipaksa
            // null walau request mengirim sesuatu.
            'kelas' => $kategori === 'internal' ? trim((string) $request->kelas) : null,
            'jumlah_peserta' => $jumlahPeserta,
            'biaya' => $biaya,
            'donasi' => $donasi,
            'operasional' => $operasional,
            'dasar' => $dasar,
            'peserta' => $pesertaBersih->all(),
        ];

        try {
            $pendaftaran = $this->simpanDenganPercobaanUlang($payload);
        } catch (\RuntimeException $e) {
            // Kode unik habis untuk hari ini — praktisnya hanya terjadi kalau
            // satu hari menembus ~998 pendaftaran.
            Log::error('PLD2026: alokasi kode unik gagal', ['pesan' => $e->getMessage()]);
            return redirect()->route('pld2026.pendaftaran.form')
                ->withErrors(['umum' => $e->getMessage()])
                ->withInput();
        }

        // Tautan akses + email. Dibungkus try/catch: kegagalan kirim email
        // TIDAK BOLEH membatalkan pendaftaran yang sudah tersimpan — datanya
        // sudah masuk database dan panitia tetap melihatnya.
        //
        // Tautan akses tetap diterbitkan walau emailnya kini email pendaftaran,
        // bukan email tautan: halaman /pld2026/akses/{token} masih hidup, dan
        // tautan lama dari email sebelumnya harus tetap bekerja.
        //
        // HASILNYA DIBUAT TERLIHAT, tidak lagi dibuang seperti sebelumnya.
        //
        // `kirim()` tidak pernah melempar exception — kegagalan dikembalikan
        // sebagai false dan ditulis ke log. Jadi selama hasilnya diabaikan di
        // sini, satu-satunya tempat kegagalan itu terlihat adalah berkas log
        // di server: pendaftar menunggu email yang tidak akan datang, halaman
        // pembayaran tampil normal, dan tidak ada satu pun tanda di layar
        // bahwa ada yang salah. Jalur on-the-spot sudah lebih dulu berlaku
        // jujur (lihat Pld2026OtsController::selesai()); di sinilah jalur
        // online menyusul.
        $emailTerkirim = null;
        $galatMentah = null;

        try {
            Pld2026Akses::terbitkan($payload['email']);

            // Objeknya dipegang di variabel, bukan dipanggil ulang lewat
            // app(): Pld2026Email bukan singleton, jadi app() yang kedua akan
            // memberi instance baru yang galatTerakhir()-nya kosong.
            $pengirim = app(Pld2026Email::class);

            $emailTerkirim = $pengirim->pendaftaranBaru($pendaftaran);
            $galatMentah = $emailTerkirim ? null : $pengirim->galatTerakhir();
        } catch (\Throwable $e) {
            $emailTerkirim = false;
            $galatMentah = $e->getMessage();

            Log::error('PLD2026: gagal kirim email pendaftaran', [
                'email' => $payload['email'],
                'error' => $e->getMessage(),
            ]);
        }

        // Percobaan ini dicatat supaya panel admin (project sebelah) bisa
        // menjawab "siapa yang belum menerima email pendaftaran" dari data,
        // bukan menebak dari jam pendaftaran. Hanya baris `terkirim` yang
        // menghapus pendaftar dari daftar halaman
        // pl2026/pendaftaran/email-pendaftaran di panel itu.
        Pld2026NotifUlangLog::catat(
            Pld2026NotifUlangLog::JENIS_PENDAFTARAN,
            (string) $pendaftaran->id_pendaftaran,
            $payload['email'],
            $emailTerkirim === true,
            $galatMentah,
            'web'
        );

        return $this->keHalamanPembayaran($pendaftaran)
            ->with('email_terkirim', $emailTerkirim);
    }

    /**
     * Simpan header + peserta, ulangi bila kena tabrakan unique.
     *
     * Dua permintaan yang berjalan benar-benar bersamaan bisa sama-sama memilih
     * total pembayaran yang sama; UNIQUE KEY (tgl_daftar, total_pembayaran) di
     * database yang menangkapnya. Saat itu terjadi, seluruh transaksi diulang
     * dari awal sehingga kode unik dipilih ulang.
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
                    $alokasi = Pld2026KodeUnik::alokasikan($p['dasar'], $p['tanggal']);

                    $pendaftaran = Pld2026Pendaftaran::create([
                        'id_pendaftaran' => $idPendaftaran,
                        'tgl_daftar' => $p['tanggal'],
                        'email' => $p['email'],
                        'no_kontak' => $p['no_kontak'],
                        'kategori_peserta' => $p['kategori'],
                        // Ditulis EKSPLISIT, bukan mengandalkan DEFAULT kolom.
                        // Formulir ini adalah jalur online; kalau nilainya
                        // dibiarkan kosong, request yang disunting bisa ikut
                        // menentukan tipe pendaftarannya sendiri. `ots_by` dan
                        // `ots_at` sengaja tidak diisi di sini — keduanya hanya
                        // berlaku untuk jalur on-the-spot.
                        'tipe_pendaftaran' => 'online',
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
                        'via_bayar' => 'qris',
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
                // 23000 = pelanggaran constraint (di sini: total harian atau id
                // pendaftaran sudah dipakai). Selain itu bukan tabrakan, jadi
                // jangan ditelan.
                if ((string) $e->getCode() !== '23000') {
                    throw $e;
                }

                $percobaanTerakhir = $e;

                Log::warning('PLD2026: tabrakan unique saat menyimpan, mengulang', [
                    'percobaan' => $percobaan,
                ]);
            }
        }

        throw $percobaanTerakhir;
    }

    /*
    |--------------------------------------------------------------------------
    | Halaman pembayaran
    |--------------------------------------------------------------------------
    */

    /**
     * Halaman pembayaran satu pendaftaran.
     *
     * Alamatnya /pendaftaran/{idPendaftaran}/{email} — nomor registrasi saja
     * TIDAK cukup. Nomor registrasi berurutan dan gampang ditebak
     * (…202609170001, 0002, 0003), sedangkan isi halaman ini memuat nama anak,
     * unit sekolah, dan nomor WhatsApp pendaftar. Tanpa email sebagai pasangan,
     * nomor yang ditebak-tebak akan membuka data anak orang lain.
     *
     * Alamat /pendaftaran/{idPendaftaran} tanpa email tetap berlaku, tapi hanya
     * menampilkan permintaan email — bukan datanya.
     */
    public function pembayaran(Request $request, $idPendaftaran, $email = null)
    {
        // Email boleh datang dari dua tempat: segmen alamat (/{nomor}/{email})
        // saat tautan dibagikan, atau query string (?email=…) saat diketik di
        // halaman perantara yang tidak memakai JavaScript.
        $email = $email ?: $request->query('email');

        $pendaftaran = Pld2026Pendaftaran::with('peserta')
            ->where('id_pendaftaran', $idPendaftaran)
            ->first();

        if (!$pendaftaran) {
            return redirect()->route('pld2026.histori.form')
                ->withErrors(['umum' => 'Pendaftaran dengan nomor tersebut tidak ditemukan.']);
        }

        if (blank($email)) {
            return Pld2026Tampilan::view('minta_email', ['pendaftaran' => $pendaftaran]);
        }

        if (!$this->emailCocok($pendaftaran->email, $email)) {
            return Pld2026Tampilan::view('minta_email', [
                'pendaftaran' => $pendaftaran,
                'emailSalah' => true,
            ]);
        }

        // Tiket baru dibuat di sini, dan hanya untuk pendaftaran yang sudah
        // terverifikasi. Halaman inilah satu-satunya tempat berkasnya dibuat,
        // jadi pendaftar yang belum membayar tidak pernah menghasilkan berkas
        // tiket sama sekali.
        if ($pendaftaran->status_bayar === 'terverifikasi') {
            app(Pld2026QrCode::class)->pastikanAda($pendaftaran);
        }

        return Pld2026Tampilan::view('pembayaran', [
            'pendaftaran' => $pendaftaran,
            'qrisAsset' => Pld2026Pengaturan::ambil('qris_asset'),
            'waPanitia' => Pld2026Pengaturan::ambil('wa_panitia'),
            'merchandiseUrl' => Pld2026Pengaturan::ambil('merchandise_url'),
            // Info hari-H dikirim apa adanya (boleh null) — view yang memutuskan
            // menampilkan "Menunggu penetapan panitia" selama isinya kosong.
            'hariH' => Pld2026Pengaturan::ambil('hari_h'),

            // Hasil percobaan kirim email pendaftaran — lihat store(). Bernilai
            // true/false hanya pada pemuatan PERTAMA setelah formulir dikirim;
            // setelah dimuat ulang nilainya null, dan halaman ini tidak
            // mengklaim apa-apa lagi soal pengirimannya. Kunjungan dari jalur
            // lain (ubah data, minta tautan) juga null, karena jalur-jalur itu
            // memang tidak mengirim email pendaftaran.
            'emailTerkirim' => session('email_terkirim'),
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Tiket
    |--------------------------------------------------------------------------
    | Berkasnya disajikan lewat route, bukan lewat asset('storage/...'):
    | `storage:link` belum pernah dijalankan di server ini, jadi public/storage
    | tidak ada dan tautan gaya itu akan mati begitu saja.
    |
    | Keduanya memakai pasangan nomor + email seperti halaman pembayaran —
    | lihat catatan panjang di routes/web.php soal kenapa email tidak boleh
    | dilepas dari alamat mana pun yang memuat data pendaftar.
    */

    /**
     * Tampilkan tiket sebagai gambar di halaman pembayaran.
     */
    public function tiketGambar(Request $request, $idPendaftaran, $email = null)
    {
        $pendaftaran = $this->pendaftaranUntukTiket($idPendaftaran, $email ?: $request->query('email'));

        if (! $pendaftaran instanceof Pld2026Pendaftaran) {
            return $pendaftaran; // sudah berupa respons pengalihan
        }

        $qr = app(Pld2026QrCode::class);
        $qr->pastikanAda($pendaftaran);

        $isi = $this->bacaTiket($qr, $pendaftaran);

        if ($isi !== null) {
            return response($isi, 200, [
                'Content-Type' => 'image/png',
                'Content-Length' => (string) strlen($isi),
                // Tidak di-cache browser: tiket bisa dibuat ulang setelah data
                // peserta diperbaiki panitia, dan salinan lama yang tersangkut
                // di HP pendaftar akan terus menampilkan nama yang salah.
                'Cache-Control' => 'no-store, max-age=0',
            ]);
        }

        // GD tidak ada atau penggambaran gagal. Kirim SVG QR-nya saja supaya
        // kartunya masih bisa dipindai — halaman pendaftar tidak boleh kosong
        // hanya karena satu ekstensi PHP tidak terpasang.
        $svg = $qr->svg($pendaftaran);

        if (blank($svg)) {
            abort(404, 'Tiket tidak bisa dibuat.');
        }

        return response($svg, 200, [
            'Content-Type' => 'image/svg+xml',
            'Cache-Control' => 'no-store, max-age=0',
        ]);
    }

    /**
     * Unduh tiket sebagai berkas.
     *
     * Tanpa GD, yang bisa diunduh cuma SVG QR — bukan kartu lengkapnya. Itu
     * memang disengaja: lebih baik panitia menerima berkas yang jujur berisi
     * apa, daripada PNG kosong tanpa gambar yang dikira tiket lengkap.
     */
    public function tiketUnduh(Request $request, $idPendaftaran, $email = null)
    {
        $pendaftaran = $this->pendaftaranUntukTiket($idPendaftaran, $email ?: $request->query('email'));

        if (! $pendaftaran instanceof Pld2026Pendaftaran) {
            return $pendaftaran;
        }

        $qr = app(Pld2026QrCode::class);
        $qr->pastikanAda($pendaftaran);

        $isi = $this->bacaTiket($qr, $pendaftaran);
        $nama = 'tiket-palestine-day-2026-' . $pendaftaran->id_pendaftaran;

        if ($isi !== null) {
            return response($isi, 200, [
                'Content-Type' => 'image/png',
                'Content-Length' => (string) strlen($isi),
                'Content-Disposition' => 'attachment; filename="' . $nama . '.png"',
                'Cache-Control' => 'no-store, max-age=0',
            ]);
        }

        $svg = $qr->svg($pendaftaran);

        if (blank($svg)) {
            abort(404, 'Tiket tidak bisa dibuat.');
        }

        return response($svg, 200, [
            'Content-Type' => 'image/svg+xml',
            'Content-Disposition' => 'attachment; filename="' . $nama . '.svg"',
            'Cache-Control' => 'no-store, max-age=0',
        ]);
    }

    /**
     * Ambil pendaftaran untuk keperluan tiket, sekaligus periksa emailnya.
     *
     * Mengembalikan Pld2026Pendaftaran kalau boleh dibuka, atau respons
     * pengalihan kalau tidak. Bentuk kembalian ganda begini dipakai supaya
     * tiketGambar() dan tiketUnduh() tidak menduplikasi aturan yang sama.
     *
     * Sengaja TIDAK membedakan "nomor tidak ada" dari "email tidak cocok":
     * keduanya dijawab dengan halaman yang sama, supaya nomor pendaftaran
     * yang ditebak-tebak tidak bisa dipakai memastikan nomor itu memang ada.
     */
    private function pendaftaranUntukTiket($idPendaftaran, $email)
    {
        $pendaftaran = Pld2026Pendaftaran::with('peserta')
            ->where('id_pendaftaran', $idPendaftaran)
            ->first();

        if (! $pendaftaran || ! $this->emailCocok($pendaftaran->email, $email)) {
            return redirect()->route('pld2026.histori.form')
                ->withErrors(['umum' => 'Tiket dengan nomor pendaftaran dan email tersebut tidak ditemukan.']);
        }

        return $pendaftaran;
    }

    /**
     * Isi berkas tiket: dari disk kalau ada, atau digambar ulang kalau hilang.
     *
     * Membaca dari disk lebih dulu supaya panitia bisa memeriksa (atau
     * mengganti) berkasnya langsung — kalau tiap permintaan digambar ulang,
     * berkas di disk cuma jadi hiasan yang tidak pernah dipakai.
     *
     * @return string|null  null bila PNG tidak bisa didapat sama sekali
     */
    private function bacaTiket(Pld2026QrCode $qr, Pld2026Pendaftaran $pendaftaran): ?string
    {
        $path = $pendaftaran->qrcode_path;

        if (filled($path)) {
            try {
                if (Storage::disk('public')->exists($path)) {
                    return Storage::disk('public')->get($path);
                }
            } catch (\Throwable $e) {
                Log::warning('PLD2026: gagal membaca berkas tiket', [
                    'id_pendaftaran' => $pendaftaran->id_pendaftaran,
                    'path' => $path,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        $gambar = $qr->png($pendaftaran);

        return ($gambar === null || $gambar === '') ? null : $gambar;
    }

    /**
     * Pendaftar menekan "Saya telah membayar pendaftaran".
     *
     * Ini hanya KLAIM, bukan verifikasi. Status naik ke menunggu_verifikasi dan
     * panitia yang memutuskan lewat verifikasi manual.
     */
    public function konfirmasi(Request $request, $idPendaftaran)
    {
        $pendaftaran = Pld2026Pendaftaran::where('id_pendaftaran', $idPendaftaran)->first();

        if (!$pendaftaran) {
            return redirect()->route('pld2026.histori.form')
                ->withErrors(['umum' => 'Pendaftaran tidak ditemukan.']);
        }

        // Email ikut diverifikasi, tidak hanya nomor registrasi — kalau tidak,
        // siapa pun yang menebak nomor urut bisa mengubah status pendaftaran
        // orang lain lewat POST langsung ke alamat ini.
        if (!$this->emailCocok($pendaftaran->email, $request->email)) {
            return redirect()->route('pld2026.histori.form')
                ->withErrors(['umum' => 'Email tidak cocok dengan nomor pendaftaran tersebut.']);
        }

        if ($pendaftaran->status_bayar === 'menunggu_pembayaran') {
            $pendaftaran->update([
                'status_bayar' => 'menunggu_verifikasi',
                'konfirmasi_bayar_at' => now(),
            ]);

            return $this->keHalamanPembayaran($pendaftaran)
                ->with('sukses', 'Terima kasih. Konfirmasi Anda sudah kami terima dan sedang menunggu verifikasi panitia.');
        }

        return $this->keHalamanPembayaran($pendaftaran);
    }

    /**
     * "Permasalahan Saat Pembayaran" — catat nominal yang benar-benar dibayar,
     * lalu antar pendaftar ke WhatsApp panitia dengan pesan yang sudah terisi.
     *
     * Bukti bayar sengaja TIDAK diunggah lewat aplikasi: pendaftar melampirkan
     * fotonya langsung di percakapan WhatsApp, dan panitia menyesuaikan dari sisi
     * admin. Karena itu di sini hanya ada redirect, bukan upload file.
     */
    public function permasalahan(Request $request, $idPendaftaran)
    {
        $pendaftaran = Pld2026Pendaftaran::with('peserta')
            ->where('id_pendaftaran', $idPendaftaran)
            ->first();

        if (!$pendaftaran) {
            return redirect()->route('pld2026.histori.form')
                ->withErrors(['umum' => 'Pendaftaran tidak ditemukan.']);
        }

        // Sama seperti konfirmasi(): email ikut diverifikasi, karena mengubah
        // nominal_dibayar orang lain lewat POST langsung harus tetap tertutup.
        if (!$this->emailCocok($pendaftaran->email, $request->email)) {
            return redirect()->route('pld2026.histori.form')
                ->withErrors(['umum' => 'Email tidak cocok dengan nomor pendaftaran tersebut.']);
        }

        $validator = Validator::make($request->all(), [
            // Array, bukan string berpipa — alasannya sama seperti di atas.
            'nominal_dibayar' => ['required', 'regex:' . self::POLA_RUPIAH],
            'catatan_bayar' => 'nullable|string|max:500',
        ], [
            'nominal_dibayar.required' => 'Mohon isi berapa nominal yang benar-benar Anda bayarkan.',
            'nominal_dibayar.regex' => 'Nominal yang dibayarkan harus berupa angka lebih dari nol, mis. 100000 atau 100.000.',
        ]);

        if ($validator->fails()) {
            return $this->keHalamanPembayaran($pendaftaran)
                ->withErrors($validator)
                ->with('buka_form_masalah', true);
        }

        $pendaftaran->update([
            'nominal_dibayar' => $this->nominalRupiah($request->nominal_dibayar),
            'catatan_bayar' => $request->catatan_bayar,
            'konfirmasi_bayar_at' => $pendaftaran->konfirmasi_bayar_at ?: now(),
        ]);

        // Nomor registrasi + nominal seharusnya + nominal yang dibayar ikut
        // terbawa otomatis, supaya pendaftar tidak perlu mengetik ulang dan
        // panitia langsung melihat konteksnya.
        $pesan = $this->susunPesanPermasalahan($pendaftaran);

        return redirect()->away(
            'https://wa.me/' . Pld2026Pengaturan::ambil('wa_panitia') . '?text=' . rawurlencode($pesan)
        );
    }

    private function susunPesanPermasalahan(Pld2026Pendaftaran $pendaftaran)
    {
        $peserta1 = $pendaftaran->peserta->first();
        $rupiah = fn ($n) => 'Rp ' . number_format((float) $n, 0, ',', '.');

        $baris = [
            'Assalamualaikum, Panitia Palestine Day 2026.',
            '',
            'Saya mengalami kendala saat pembayaran pendaftaran.',
            '',
            'No. Registrasi       : ' . $pendaftaran->id_pendaftaran,
            'Nama Peserta 1       : ' . ($peserta1 ? $peserta1->nama_lengkap : '-'),
            'Jumlah Peserta       : ' . $pendaftaran->jumlah_peserta,
            // Ketiga angka dikirim sekaligus supaya panitia bisa mencocokkan
            // langsung dari percakapan, tanpa membuka admin.
            'Total tanpa kode unik: ' . $rupiah($pendaftaran->total_tanpa_kode_unik),
            'Kode unik            : ' . $pendaftaran->kode_unik_format,
            'Nominal seharusnya   : ' . $rupiah($pendaftaran->total_pembayaran),
            'Nominal yang dibayar : ' . $rupiah($pendaftaran->nominal_dibayar),
        ];

        if (filled($pendaftaran->catatan_bayar)) {
            $baris[] = 'Catatan              : ' . $pendaftaran->catatan_bayar;
        }

        $baris[] = '';
        $baris[] = 'Bukti pembayaran saya lampirkan di percakapan ini. Mohon dibantu penyesuaiannya. Terima kasih.';

        return implode("\n", $baris);
    }

    /*
    |--------------------------------------------------------------------------
    | Histori pendaftaran & tautan akses
    |--------------------------------------------------------------------------
    */

    public function historiForm()
    {
        return Pld2026Tampilan::view('histori');
    }

    /**
     * Cari pendaftaran, lalu kirim tautan akses ke emailnya.
     *
     * Dua jalur:
     *
     * 1. **ID Daftar + Email lengkap** — kalau keduanya cocok, pendaftar
     *    langsung diarahkan ke halaman pendaftarannya. Tidak perlu menunggu
     *    email, karena dia sudah membuktikan tahu keduanya.
     * 2. **Email saja (ID Daftar lupa)** — sistem mengirim email berisi daftar
     *    ID Daftar milik email itu beserta tautan aksesnya.
     *
     * Respons jalur 2 SELALU sama, baik email itu terdaftar maupun tidak. Kalau
     * berbeda, halaman ini berubah jadi alat untuk memeriksa email siapa saja
     * yang pernah mendaftar.
     */
    public function historiKirim(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'email' => 'required|email|max:150',
            'id_daftar' => 'nullable|string|max:30',
        ], [
            'email.required' => 'Mohon isi email yang Anda pakai saat mendaftar.',
            'email.email' => 'Format email tidak valid.',
        ]);

        if ($validator->fails()) {
            return redirect()->route('pld2026.histori.form')->withErrors($validator)->withInput();
        }

        $email = strtolower(trim($request->email));
        $idDaftar = strtoupper(trim((string) $request->id_daftar));

        // Jalur 1 — ID Daftar diisi. Kalau pasangannya benar, langsung buka
        // halaman pendaftarannya.
        if ($idDaftar !== '') {
            $pendaftaran = Pld2026Pendaftaran::where('id_pendaftaran', $idDaftar)->first();

            if ($pendaftaran && $this->emailCocok($pendaftaran->email, $email)) {
                return $this->keHalamanPembayaran($pendaftaran);
            }

            // Tidak cocok. Jangan bilang yang mana yang salah — cukup arahkan
            // ke jalur email saja, yang memang selalu tersedia.
            return redirect()->route('pld2026.histori.form')
                ->withErrors(['id_daftar' => 'Nomor pendaftaran dan email itu tidak cocok. Coba isi email saja, kami akan mengirimkan nomor pendaftarannya ke kotak masuk Anda.'])
                ->withInput();
        }

        // Jalur 2 — email saja.
        $milik = Pld2026Pendaftaran::milikEmail($email)->get(['id_pendaftaran']);
        $tautan = null;

        if ($milik->isNotEmpty()) {
            try {
                $akses = Pld2026Akses::terbitkan($email);
                app(Pld2026Email::class)->tautanAkses($email, $akses->token, $milik);
            } catch (\Throwable $e) {
                Log::error('PLD2026: gagal kirim tautan akses dari halaman histori', [
                    'email' => $email,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        // Jalur bantu HANYA untuk pengembangan. Di produksi (APP_DEBUG=false)
        // tautan tidak pernah dirender, karena kalau terbuka siapa pun yang
        // mengetik email orang lain akan langsung mendapat akses ke data anak
        // orang tersebut.
        if (config('app.debug') && $milik->isNotEmpty()) {
            $tautan = route('pld2026.akses', Pld2026Akses::where('email', $email)->value('token'));
        }

        return redirect()->route('pld2026.histori.form')
            ->with('sukses', 'Kalau email tersebut terdaftar, kami sudah mengirimkan nomor pendaftaran dan tautan akses ke kotak masuknya. Mohon periksa juga folder spam.')
            ->with('tautan_debug', $tautan);
    }

    /**
     * Halaman daftar pendaftaran milik satu email.
     *
     * Menampilkan SEMUA pendaftaran email tersebut. Kalau seseorang mendaftar
     * dua kali dengan email yang sama, keduanya muncul — tidak ada yang dipilih
     * diam-diam oleh sistem.
     */
    public function akses($token)
    {
        $akses = Pld2026Akses::cariDariToken($token);

        if (!$akses) {
            return Pld2026Tampilan::view('akses_kedaluwarsa');
        }

        $akses->tandaiDipakai();

        return Pld2026Tampilan::view('akses', [
            'email' => $akses->email,
            'daftarPendaftaran' => Pld2026Pendaftaran::with('peserta')
                ->milikEmail($akses->email)
                ->get(),
            'hariH' => Pld2026Pengaturan::ambil('hari_h'),
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Helper
    |--------------------------------------------------------------------------
    */

    /**
     * Bandingkan email tersimpan dengan yang diketik pendaftar.
     *
     * Dibandingkan tanpa peduli huruf besar/kecil dan spasi tepi, karena
     * keduanya ditulis manusia dan email di database sudah dinormalkan
     * (lihat Pld2026Akses::terbitkan).
     */
    private function emailCocok($emailTersimpan, $emailDiminta): bool
    {
        return strtolower(trim((string) $emailTersimpan)) === strtolower(trim((string) $emailDiminta));
    }

    /**
     * Alamat halaman pembayaran satu pendaftaran: nomor + email.
     *
     * Selalu dipakai lewat helper ini supaya email tidak pernah lupa
     * disertakan — halaman pembayaran tanpa email berubah jadi pintu yang
     * cukup dibuka dengan nomor urut.
     */
    private function keHalamanPembayaran(Pld2026Pendaftaran $pendaftaran)
    {
        return redirect()->route('pld2026.pendaftaran.pembayaran', [
            'idPendaftaran' => $pendaftaran->id_pendaftaran,
            'email' => $pendaftaran->email,
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Pembungkus tipis ke App\Services\Pld2026Uang
    |--------------------------------------------------------------------------
    | Keduanya PINDAH ke sana, bukan disalin: halaman on-the-spot membutuhkan
    | pembacaan nominal yang sama persis, dan dua salinan aturan rupiah akan
    | berbeda diam-diam di sebagian bentuk input — tanpa satu pun galat muncul.
    |
    | Pembungkus ini dipertahankan supaya tidak ada pemanggil di berkas ini yang
    | perlu diubah, sehingga perpindahannya tidak menyentuh logika apa pun.
    | Uraian lengkapnya ada di docblock Pld2026Uang.
    */

    private function normalisasiKontak($nomor)
    {
        return Pld2026Uang::normalisasiKontak($nomor);
    }

    private function nominalRupiah($nilai): int
    {
        return Pld2026Uang::nominalRupiah($nilai);
    }
}
