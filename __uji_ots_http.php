<?php
/*
 * Uji alur pendaftaran on-the-spot lewat KERNEL HTTP SUNGGUHAN.
 *
 * ---------------------------------------------------------------------------
 * MENGAPA LEWAT KERNEL, BUKAN MEMANGGIL CONTROLLER LANGSUNG
 * ---------------------------------------------------------------------------
 * Yang diuji bukan isi method, melainkan hal-hal yang hanya ada di jalur HTTP:
 * apakah middleware panitia benar-benar menahan permintaan tanpa sesi, apakah
 * setiap POST benar-benar menjawab redirect (bukan halaman), apakah CSRF
 * lolos, dan apakah view kedua mode (-baru) benar-benar bisa dirender. Memanggil
 * controller langsung akan melewati semuanya dan tidak membuktikan apa pun.
 *
 * Sesi panitia disiapkan dengan menulis langsung kunci auth ke penyimpan sesi
 * berkas, karena kata sandi akun sekolah tidak dipegang skrip ini. Yang diuji
 * sesudahnya adalah middleware dan controllernya, bukan halaman masuknya —
 * halaman masuk sudah diuji terpisah di Tahap 2.
 *
 * SELURUH baris yang dibuat skrip ini dihapus lagi di akhir. Email dialihkan ke
 * transport `array` supaya tidak ada surat yang benar-benar terkirim.
 */

require __DIR__ . '/vendor/autoload.php';

$app = require_once __DIR__ . '/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\Pld2026Panitia;
use App\Models\Pld2026Pendaftaran;
use App\Models\Pld2026Peserta;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

// Email tidak boleh keluar sungguhan.
config(['mail.default' => 'array']);

$BASE = '/pld2026';
$hasil = [];
$gagal = 0;

function cek(string $judul, bool $lulus, string $catatan = ''): void
{
    global $hasil, $gagal;
    $hasil[] = sprintf('  %-58s %s %s', $judul, $lulus ? 'OK  ' : 'GAGAL', $catatan);
    if (! $lulus) {
        $gagal++;
    }
}

/* ---------------------------------------------------------------------------
 | Penyiapan sesi panitia
 * ------------------------------------------------------------------------ */
$panitia = Pld2026Panitia::where('is_aktif', 1)->orderBy('id')->get()
    ->first(fn ($u) => $u->bolehMasukPld2026());

if (! $panitia) {
    fwrite(STDERR, "Tidak ada akun panitia yang berhak. Uji dihentikan.\n");
    exit(1);
}

// Kunci sesi dihitung LANGSUNG, tanpa menyentuh Auth::guard().
//
// Menyentuh guard sebelum permintaan pertama membuat AuthManager membangun
// SessionGuard, dan konstruktornya menyalin `session.store` dari container.
// Setelah itu forgetDrivers() tidak lagi berpengaruh pada guard — ia memegang
// instance Store-nya sendiri, dan setiap permintaan sesudahnya membaca sesi
// yang sama. Akibatnya permintaan "anonim" tetap dijawab 200 dan uji penjagaan
// akses lulus tanpa membuktikan apa pun.
$namaKunci = 'login_panitia_' . sha1(\Illuminate\Auth\SessionGuard::class);

App::forgetInstance('session.store');
App::make('session')->forgetDrivers();

$toko = App::make('session')->driver();
$toko->start();
$toko->put($namaKunci, $panitia->getKey());
// token() dipanggil SEBELUM save(), bukan sesudah: ia membuat token lalu
// menyimpannya di store. Kalau dipanggil setelah save(), tokennya hanya ada di
// memori, berkas sesinya tetap kosong, dan setiap POST dijawab 419.
$tokenCsrf = $toko->token();
$toko->save();
$idSesi = $toko->getId();

// Cookie sesi harus DIENKRIPSI dan diawali CookieValuePrefix.
//
// EncryptCookies memeriksa apakah nilai hasil dekripsi diawali prefix turunan
// dari nama cookie + kunci aplikasi. Tanpa itu nilainya diganti null, dan
// sesi yang tidak terbaca diam-diam berubah jadi sesi baru — tanpa galat.
$enc = App::make('encrypter');
$cookieSesi = $enc->encrypt(
    \Illuminate\Cookie\CookieValuePrefix::create(config('session.cookie'), $enc->getKey()) . $idSesi,
    false
);

/** Nominal rupiah sebagaimana diketik panitia: "25.050", bukan "25050.00". */
function rupiah(int $nilai): string
{
    return number_format($nilai, 0, ',', '.');
}

echo 'Panitia uji   : ' . $panitia->nama_dan_identitas . ' (id ' . $panitia->getKey() . ')' . PHP_EOL;
echo 'Kunci sesi    : ' . $namaKunci . PHP_EOL;
echo 'Cookie sesi   : ' . config('session.cookie') . '=' . $idSesi . PHP_EOL;
echo PHP_EOL;

/* ---------------------------------------------------------------------------
 | Pemanggil HTTP
 * ------------------------------------------------------------------------ */
function panggil(string $metode, string $jalur, array $data = [], array $opsi = []): array
{
    global $cookieSesi, $tokenCsrf;

    // Tiga pembersihan ini WAJIB ada di SETIAP permintaan. Ketiganya menutup
    // tiga cache berbeda yang membuat permintaan kedua mewarisi keadaan
    // permintaan pertama — dan tanpa mereka uji di bawah ini akan hijau
    // padahal tidak membuktikan apa pun.
    //
    //   session.store — singleton yang menyalin instance Store dari manager.
    //                   Guard memakai salinan itu, bukan store yang sedang
    //                   dipakai request.
    //   guard         — menyimpan user yang sudah diresolusinya, sehingga
    //                   permintaan anonim berikutnya tetap dianggap masuk.
    //   driver        — Store::start() berhenti lebih awal bila store-nya
    //                   sudah pernah dijalankan, jadi store lama akan terus
    //                   dipakai ulang dengan sesi yang sama.
    App::forgetInstance('session.store');
    App::make('auth')->forgetGuards();
    App::make('session')->forgetDrivers();

    //   redirect      — Redirector adalah SINGLETON, dan ia menyalin
    //                   `session.store` SEKALI saja saat pertama kali dibuat
    //                   (RoutingServiceProvider memeriksa `isset($app['session.store'])`
    //                   lalu menyimpannya di properti). Di peramban hal ini
    //                   tidak terasa karena tiap permintaan punya container
    //                   sendiri; di sini container-nya satu untuk seluruh
    //                   skrip, jadi `withErrors()` pada permintaan kedua dan
    //                   seterusnya menulis ke store BASI yang tidak pernah
    //                   disimpan — dan setiap POST gagal validasi tampak
    //                   "302 tanpa galat".
    App::forgetInstance('redirect');

    // Ikutkan token CSRF pada setiap POST, persis seperti formulir sungguhan.
    if ($metode === 'POST') {
        $data['_token'] = $tokenCsrf;
    }

    $request = Request::create($jalur, $metode, $data);

    if ($metode === 'POST') {
        $request->headers->set('X-CSRF-TOKEN', $tokenCsrf);
    }

    // Permintaan anonim: cookie sesi tidak dipasang sama sekali, seperti
    // peramban yang belum pernah masuk.
    if (empty($opsi['tanpa_sesi'])) {
        $request->cookies->set(config('session.cookie'), $cookieSesi);
    }

    $jawaban = App::make(Illuminate\Contracts\Http\Kernel::class)->handle($request);

    return [
        'status' => $jawaban->getStatusCode(),
        'lokasi' => $jawaban->headers->get('Location'),
        'isi' => $jawaban->getContent(),
    ];
}

function bersih(string $html): string
{
    return html_entity_decode(strip_tags($html), ENT_QUOTES, 'UTF-8');
}

/**
 * Isi kantong galat yang baru saja di-flash ke sesi.
 *
 * Dipakai supaya kegagalan uji menjelaskan DIRINYA SENDIRI. Tanpa ini, satu
 * aturan validasi yang menolak hanya tampak sebagai "302 kembali ke formulir",
 * dan penyebabnya harus ditebak.
 */
function galat(): string
{
    $kantong = App::make('session')->driver()->get('errors');

    if (! $kantong) {
        return '(tidak ada galat di sesi)';
    }

    $semua = [];
    foreach ($kantong->getBag('default')->all() as $pesan) {
        $semua[] = $pesan;
    }

    return $semua ? '"' . implode(' | ', $semua) . '"' : '(kantong galat kosong)';
}

/* ===========================================================================
 | TAHAP 6 — penjagaan & tampilan
 =========================================================================== */
echo 'TAHAP 6 — penjagaan akses & tampilan' . PHP_EOL;

// 1. Tanpa sesi: harus dialihkan, bukan 500 dan bukan 200.
$r = panggil('GET', $BASE . '/pendaftaran-ots', [], ['tanpa_sesi' => true]);
cek('tanpa sesi -> dialihkan (bukan 200/500)',
    in_array($r['status'], [301, 302], true), 'status ' . $r['status'] . ' -> ' . ($r['lokasi'] ?? '-'));

// 2. Dengan sesi: formulir terbuka.
$r = panggil('GET', $BASE . '/pendaftaran-ots');
cek('dengan sesi -> 200', $r['status'] === 200, 'status ' . $r['status']);
$formHtml = $r['isi'];
cek('formulir memuat nama panitia', str_contains($formHtml, $panitia->nama_tampil));
cek('CSS pelebaran ikut terkirim', str_contains($formHtml, 'max-width:1180px'));

// 3. Halaman pendaftar TIDAK boleh melebar — bukti override tidak bocor.
$r = panggil('GET', $BASE . '/pendaftaran');
cek('halaman pendaftar tetap 480px (tak bocor)',
    $r['status'] === 200 && ! str_contains($r['isi'], 'max-width:1180px'), 'status ' . $r['status']);

// 4. Mode pratinjau, diuji lewat SERVER SUNGGUHAN di 127.0.0.1:8123.
//
//    Tidak bisa lewat kernel dalam proses ini: prefix /pld2026/baru dipilih
//    routes/web.php dari segmen pertama URL, dan pilihan itu terjadi SAAT
//    ROUTE DIMUAT — sekali per proses. Proses ini sudah memuat route untuk
//    prefix biasa, sehingga /pld2026/baru/... selamanya tidak ada di tabel
//    route-nya dan pasti 404. Di server sungguhan tiap permintaan adalah
//    proses sendiri, jadi di sanalah pratinjau memang diuji.
$httpBaru = @file_get_contents('http://127.0.0.1:8123/pld2026/baru/pendaftaran-ots', false,
    stream_context_create(['http' => [
        'method' => 'GET',
        'header' => 'Cookie: ' . config('session.cookie') . '=' . $cookieSesi . "\r\n",
        'ignore_errors' => true,
        'timeout' => 20,
    ]]));

$statusBaru = 0;
foreach ($http_response_header ?? [] as $baris) {
    if (preg_match('#^HTTP/\S+\s+(\d{3})#', $baris, $m)) {
        $statusBaru = (int) $m[1];
    }
}

if ($statusBaru === 0) {
    cek('mode pratinjau /baru (server 8123 hidup?)', false,
        'server tidak menjawab — jalankan lebih dulu: php -S 127.0.0.1:8123 -t . server.php');
} else {
    cek('mode pratinjau /baru -> 200 (bukan 500)', $statusBaru === 200,
        'status ' . $statusBaru . ', ' . strlen((string) $httpBaru) . ' byte');
    cek('pratinjau memakai layout baru', str_contains((string) $httpBaru, 'layout-baru')
        || str_contains((string) $httpBaru, 'max-width:1180px'),
        'penanda layout baru ditemukan');
}

// 5. Submit tanpa setuju_* harus ditolak.
$r = panggil('POST', $BASE . '/pendaftaran-ots', [
    'email' => '', 'no_kontak' => '081234567890', 'donasi' => '10000',
    'peserta' => [['nama_lengkap' => 'Uji Tolak']],
]);
cek('tanpa setuju_* -> kembali ke formulir (302)',
    $r['status'] === 302 && str_contains((string) $r['lokasi'], 'pendaftaran-ots'), 'status ' . $r['status']);

// 6. Peserta ke-6 ditolak. Batasnya dari pengaturan, bukan angka karangan.
// Ditulis lengkap dengan garis miring depan: `use ... as App` di atas
// membuat `App\Services\...` tanpa garis miring dibaca sebagai
// Illuminate\Support\Facades\App\Services\... dan gagal.
$maks = (int) \App\Services\Pld2026Pengaturan::ambil('maks_peserta');

// Kota & unit sah, diambil dari sumber yang sama dengan yang dipakai server.
$lokasiSvc = App::make(\App\Services\Pld2026Lokasi::class);
$kotaUji = $lokasiSvc->kota()[0];
$unitUji = $lokasiSvc->unit($kotaUji)->first()->id;
$banyak = [];
for ($i = 1; $i <= $maks + 1; $i++) {
    $banyak[] = ['nama_lengkap' => 'Uji Batas ' . $i];
}

$r = panggil('POST', $BASE . '/pendaftaran-ots', [
    'email' => '', 'no_kontak' => '081234567890', 'donasi' => '10000',
    'peserta' => $banyak, 'setuju_kebenaran' => '1', 'setuju_dokumentasi' => '1',
]);
// Pesannya dicocokkan, bukan sekadar "ada galat": formulir ini punya banyak
// aturan, dan "ada galat" akan ikut hijau kalau yang ditolak ternyata kolom
// lain — mis. unit yang belum dipilih — sehingga batas peserta lolos tanpa uji.
$pesanBatas = galat();
cek('peserta ke-' . ($maks + 1) . ' ditolak',
    $r['status'] === 302 && str_contains($pesanBatas, 'Maksimal ' . $maks . ' peserta'),
    $pesanBatas);

// 6b. Kelas sudah tidak diminta lagi; mengirimnya pun harus diabaikan.
$r = panggil('POST', $BASE . '/pendaftaran-ots', [
    'email' => '', 'no_kontak' => '081234567890', 'donasi' => '10000',
    'kota' => $kotaUji, 'unit' => $unitUji, 'kategori_peserta' => 'internal',
    'kelas' => '', 'peserta' => [['nama_lengkap' => 'Uji Kelas Kosong']],
    'setuju_kebenaran' => '1', 'setuju_dokumentasi' => '1',
]);
$idKelas = null;
if ($r['status'] === 302 && preg_match('#/pendaftaran-ots/([A-Z0-9]+)$#', (string) $r['lokasi'], $m)) {
    $idKelas = $m[1];
}
cek('kategori internal tanpa kelas tetap lolos', $idKelas !== null,
    $idKelas ?: 'lokasi ' . ($r['lokasi'] ?? '-') . ' — ' . galat());

if ($idKelas !== null) {
    $nilaiKelas = Pld2026Pendaftaran::where('id_pendaftaran', $idKelas)->value('kelas');
    cek('kolom kelas terisi "-"', $nilaiKelas === '-', var_export($nilaiKelas, true));

    $noKelas = Pld2026Peserta::where('id_pendaftaran', $idKelas)->pluck('no_peserta')->all();
    DB::connection('mysql_secondary')->table('pl_2026_kit_scan')->whereIn('no_peserta', $noKelas)->delete();
    Pld2026Peserta::where('id_pendaftaran', $idKelas)->delete();
    Pld2026Pendaftaran::where('id_pendaftaran', $idKelas)->delete();
}

// 7. Email kosong tetap boleh lanjut.
// Kota & unit ikut dikirim karena akun uji ini TIDAK punya NIK di `no_hp`
// (isinya nomor HP), sehingga API lokasi menjawab "tanpa lokasi" dan
// formulirnya berpindah ke pengisian unit manual. Itu memang perilaku yang
// dirancang — lihat catatan temuan #3 di rencana — jadi yang diuji di sini
// adalah jalur manualnya.
$r = panggil('POST', $BASE . '/pendaftaran-ots', [
    'email' => '', 'no_kontak' => '081234567890', 'donasi' => '10000',
    'kota' => $kotaUji, 'unit' => $unitUji,
    'peserta' => [['nama_lengkap' => 'Uji Tanpa Email']],
    'setuju_kebenaran' => '1', 'setuju_dokumentasi' => '1',
]);
$idUji = null;
$idUji2 = null; // draft kedua, khusus menguji selisih nominal bercatatan
if ($r['status'] === 302 && preg_match('#/pendaftaran-ots/([A-Z0-9]+)$#', (string) $r['lokasi'], $m)) {
    $idUji = $m[1];
}
cek('email kosong + unit manual tetap boleh lanjut', $idUji !== null,
    $idUji ? 'draft ' . $idUji : 'lokasi ' . ($r['lokasi'] ?? '-') . ' — ' . galat());

/* ===========================================================================
 | TAHAP 7 — penyelesaian, idempotensi, keamanan
 =========================================================================== */
echo PHP_EOL . 'TAHAP 7 — penyelesaian & ketahanan' . PHP_EOL;

if ($idUji === null) {
    echo '  (dilewati: draft tidak terbentuk)' . PHP_EOL;
} else {
    $draft = Pld2026Pendaftaran::where('id_pendaftaran', $idUji)->first();

    cek('draft tersimpan sebagai on_the_spot', $draft->tipe_pendaftaran === 'on_the_spot',
        (string) $draft->tipe_pendaftaran);
    cek('draft belum lunas', $draft->status_bayar === 'menunggu_pembayaran', (string) $draft->status_bayar);
    cek('ots_by terisi identitas panitia', $draft->ots_by === $panitia->identitas(), (string) $draft->ots_by);
    cek('email disimpan sebagai string kosong', $draft->email === '', var_export($draft->email, true));
    cek('peserta belum ditandai hadir',
        (int) Pld2026Peserta::where('id_pendaftaran', $idUji)->where('is_hadir', 1)->count() === 0);

    // --- Panitia lain tidak boleh membuka draft ini.
    $lain = Pld2026Panitia::where('is_aktif', 1)->where('id', '!=', $panitia->getKey())
        ->orderBy('id')->get()->first(fn ($u) => $u->bolehMasukPld2026());

    if ($lain) {
        $asli = $toko->get($namaKunci);
        $toko->put($namaKunci, $lain->getKey());
        $toko->save();

        $r = panggil('GET', $BASE . '/pendaftaran-ots/' . $idUji);
        cek('panitia lain ditolak membuka draft', $r['status'] === 404 || $r['status'] === 403,
            'status ' . $r['status']);

        $toko->put($namaKunci, $asli);
        $toko->save();
    }

    // --- Metode: nilai liar ditolak.
    $r = panggil('POST', $BASE . '/pendaftaran-ots/' . $idUji . '/metode', ['metode' => 'transfer']);
    cek('metode di luar daftar ditolak', $r['status'] === 302, 'status ' . $r['status']);

    $r = panggil('POST', $BASE . '/pendaftaran-ots/' . $idUji . '/metode', ['metode' => 'tunai']);
    cek('metode tunai tersimpan di sesi', $r['status'] === 302, 'status ' . $r['status']);

    // Nominal ditulis seperti panitia mengetiknya ("25.050"), bukan seperti
    // kolom DECIMAL mengembalikannya ("25050.00") — pola rupiah menolak bentuk
    // yang kedua, dan itu memang benar: titik di situ pemisah desimal, bukan
    // pemisah ribuan.
    $totalAngka = (int) $draft->total_pembayaran;

    // --- Selesai dengan nominal BERBEDA tanpa catatan: harus ditolak.
    $r = panggil('POST', $BASE . '/pendaftaran-ots/' . $idUji . '/selesai', [
        'nominal_dibayar' => rupiah($totalAngka + 500),
    ]);
    $masihDraft = Pld2026Pendaftaran::where('id_pendaftaran', $idUji)->value('status_bayar');
    cek('nominal beda tanpa catatan ditolak', $masihDraft === 'menunggu_pembayaran', (string) $masihDraft);

    // --- Selesai dengan nominal PAS. `total_pembayaran` yang dikirim request
    //     sengaja diisi '1' untuk membuktikan nilainya diabaikan.
    $r = panggil('POST', $BASE . '/pendaftaran-ots/' . $idUji . '/selesai', [
        'nominal_dibayar' => rupiah($totalAngka),
        'nominal_sama' => '1',
        'total_pembayaran' => '1',
    ]);
    $setelah = Pld2026Pendaftaran::where('id_pendaftaran', $idUji)->first();

    cek('status jadi terverifikasi_ots', $setelah->status_bayar === 'terverifikasi_ots',
        (string) $setelah->status_bayar . ' — ' . galat());
    cek('via_bayar terisi dari sesi', $setelah->via_bayar === 'tunai', (string) $setelah->via_bayar);
    cek('nominal_dibayar terisi', (int) $setelah->nominal_dibayar === $totalAngka,
        (string) $setelah->nominal_dibayar);
    cek('total_pembayaran dari request diabaikan',
        (int) $setelah->total_pembayaran === $totalAngka,
        $totalAngka . ' -> ' . $setelah->total_pembayaran);
    cek('ots_at terisi', $setelah->ots_at !== null);
    cek('dialihkan ke halaman hasil',
        str_contains((string) $r['lokasi'], '/selesai'), (string) $r['lokasi']);

    // --- Peserta & kit.
    $jumlahPeserta = Pld2026Peserta::where('id_pendaftaran', $idUji)->count();
    $hadir = Pld2026Peserta::where('id_pendaftaran', $idUji)->where('is_hadir', 1)->count();
    cek('semua peserta ditandai hadir', $hadir === $jumlahPeserta, $hadir . '/' . $jumlahPeserta);

    $kit = DB::connection('mysql_secondary')->table('pl_2026_kit_scan')
        ->whereIn('no_peserta', Pld2026Peserta::where('id_pendaftaran', $idUji)->pluck('no_peserta'))
        ->count();
    cek('kit_scan sejumlah peserta', $kit === $jumlahPeserta, $kit . '/' . $jumlahPeserta);

    // --- IDEMPOTENSI: tekan "Selesai" lagi, dan muat ulang halaman hasil.
    $r = panggil('GET', $BASE . '/pendaftaran-ots/' . $idUji . '/selesai');
    cek('halaman hasil bisa dimuat ulang', $r['status'] === 200, 'status ' . $r['status']);

    $kitSebelum = $kit;
    $r = panggil('POST', $BASE . '/pendaftaran-ots/' . $idUji . '/selesai', [
        'nominal_dibayar' => rupiah($totalAngka), 'nominal_sama' => '1',
    ]);
    $kitSesudah = DB::connection('mysql_secondary')->table('pl_2026_kit_scan')
        ->whereIn('no_peserta', Pld2026Peserta::where('id_pendaftaran', $idUji)->pluck('no_peserta'))
        ->count();
    $statusAkhir = Pld2026Pendaftaran::where('id_pendaftaran', $idUji)->value('status_bayar');
    cek('selesai dua kali tidak menambah kit', $kitSesudah === $kitSebelum,
        $kitSebelum . ' -> ' . $kitSesudah);
    cek('selesai dua kali tidak mengubah status', $statusAkhir === 'terverifikasi_ots', (string) $statusAkhir);
    cek('draft lunas tidak bisa dibuka ulang lewat konfirmasi',
        panggil('GET', $BASE . '/pendaftaran-ots/' . $idUji)['status'] === 404);

    // --- Nominal BERBEDA **dengan** catatan: harus diterima.
    //     Diuji di draft terpisah supaya draft utama tetap bersih untuk
    //     pemeriksaan di atas — kalau diselesaikan di draft yang sama, seluruh
    //     pemeriksaan "status jadi terverifikasi_ots" di atas kehilangan makna.
    $r = panggil('POST', $BASE . '/pendaftaran-ots', [
        'email' => '', 'no_kontak' => '081234567891', 'donasi' => '10000',
        'kota' => $kotaUji, 'unit' => $unitUji,
        'peserta' => [['nama_lengkap' => 'Uji Selisih']],
        'setuju_kebenaran' => '1', 'setuju_dokumentasi' => '1',
    ]);
    if ($r['status'] === 302 && preg_match('#/pendaftaran-ots/([A-Z0-9]+)$#', (string) $r['lokasi'], $m)) {
        $idUji2 = $m[1];
    }

    if ($idUji2 === null) {
        cek('draft kedua terbentuk untuk uji selisih', false, (string) ($r['lokasi'] ?? '-'));
    } else {
        panggil('POST', $BASE . '/pendaftaran-ots/' . $idUji2 . '/metode', ['metode' => 'qris']);

        $draft2 = Pld2026Pendaftaran::where('id_pendaftaran', $idUji2)->first();
        $total2 = (int) $draft2->total_pembayaran;

        $r = panggil('POST', $BASE . '/pendaftaran-ots/' . $idUji2 . '/selesai', [
            'nominal_dibayar' => rupiah($total2 + 500),
            'catatan_bayar' => 'dibulatkan ke atas',
        ]);
        $setelah2 = Pld2026Pendaftaran::where('id_pendaftaran', $idUji2)->first();

        cek('nominal beda dengan catatan diterima',
            $setelah2->status_bayar === 'terverifikasi_ots',
            (string) $setelah2->status_bayar . ' — ' . galat());
        cek('catatan_bayar tersimpan', $setelah2->catatan_bayar === 'dibulatkan ke atas',
            (string) $setelah2->catatan_bayar);
        cek('nominal_dibayar mencatat yang benar-benar diterima',
            (int) $setelah2->nominal_dibayar === $total2 + 500, (string) $setelah2->nominal_dibayar);
        cek('selisih tidak mengubah total_pembayaran',
            (int) $setelah2->total_pembayaran === $total2,
            $total2 . ' -> ' . $setelah2->total_pembayaran);
        cek('via_bayar ikut metode yang dipilih', $setelah2->via_bayar === 'qris',
            (string) $setelah2->via_bayar);
        cek('draft kedua tetap tercatat punya panitia',
            $setelah2->ots_by === $panitia->identitas(), (string) $setelah2->ots_by);
    }

    // --- Statistik: baris OTS harus dihitung sebagai terverifikasi.
    $terhitung = Pld2026Pendaftaran::terverifikasi()->where('id_pendaftaran', $idUji)->exists();
    cek('masuk hitungan terverifikasi (statistik MURI)', $terhitung);

    // --- Log tidak boleh memuat error untuk OTS tanpa email.
    $log = @file_get_contents(storage_path('logs/laravel.log')) ?: '';
    $adaError = str_contains($log, 'PLD2026 OTS: gagal');
    cek('log bersih dari galat OTS', ! $adaError);
}

echo PHP_EOL . implode(PHP_EOL, $hasil) . PHP_EOL;
echo PHP_EOL . ($gagal === 0 ? 'SEMUA LULUS' : $gagal . ' PEMERIKSAAN GAGAL') . PHP_EOL;

/* ---------------------------------------------------------------------------
 | Pembersihan
 * ---------------------------------------------------------------------------
 | Baris uji dihapus seluruhnya — pendaftaran, peserta, dan kit — supaya angka
 | MURI di landing page tidak ikut naik karena pekerjaan uji. Peserta diambil
 | lebih dulu karena nomornya dipakai untuk mencari baris kit.
 */
foreach (array_filter([$idUji, $idUji2]) as $idBersih) {
    $noPeserta = Pld2026Peserta::where('id_pendaftaran', $idBersih)->pluck('no_peserta')->all();

    DB::connection('mysql_secondary')->transaction(function () use ($idBersih, $noPeserta) {
        if ($noPeserta) {
            DB::connection('mysql_secondary')->table('pl_2026_kit_scan')
                ->whereIn('no_peserta', $noPeserta)->delete();
        }

        Pld2026Peserta::where('id_pendaftaran', $idBersih)->delete();
        Pld2026Pendaftaran::where('id_pendaftaran', $idBersih)->delete();
    });

    echo PHP_EOL . 'Dibersihkan: ' . $idBersih . ' (' . count($noPeserta) . ' peserta)' . PHP_EOL;
}
