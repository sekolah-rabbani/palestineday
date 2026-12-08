<?php

use App\Http\Controllers\BotTelegramController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\PendaftaranController;
use App\Http\Controllers\Pld2026Controller;
use App\Http\Controllers\Pld2026GerbangController;
use App\Http\Controllers\Pld2026KolektifTiketController;
use App\Http\Controllers\Pld2026OtsController;
use App\Http\Controllers\Pld2026PanitiaController;
use App\Http\Controllers\Pld2026PendaftaranController;
use App\Http\Controllers\TripayCallbackController;
use App\Services\Pld2026Tampilan;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Di file ini hidup DUA acara sekaligus:
|   - Palestine Day 2025 (Fun Run 5K / Fun Walk 3K)  ->  /pld2025
|   - Palestine Day 2026 (Rekor MURI Macrame)        ->  /pld2026
|
| Ditambah satu halaman transisi di root yang mengantar dari yang lama ke
| yang baru. Pembagiannya sengaja lewat prefix + nama route berawalan sama,
| supaya promosi 2026 ke root nanti hanya perlu mengubah dekorasi satu group.
|
*/

/*
|--------------------------------------------------------------------------
| HALAMAN TRANSISI
|--------------------------------------------------------------------------
| Sejak 1 Oktober 2026 jam 13.01 WIB desain baru menempati alamat utama, jadi
| '/' TIDAK lagi dialihkan ke mana-mana: rute itu milik modul 2026 di bawah,
| dengan nama pld2026.index.
|
| Selama gerbangnya belum terbuka, Pld2026Controller::index() sendiri yang
| mengembalikan halaman ini alih-alih landing page — lihat pemeriksaan
| gerbang di controller itu. Karena itu rute '/' sengaja DIBEBASKAN dari
| middleware pld2026.gerbang: kalau middleware yang menanganinya lebih dulu,
| yang tampil halaman "belum dibuka" yang polos, dan modal kata kunci tester
| beserta hitungan mundurnya tidak akan pernah muncul.
|
| /home-transisi masih dipakai selama gerbangnya tertutup, dan HARUS tetap
| menyala sampai 1 Oktober 2026 jam 13.01 WIB: ia yang melayani pengunjung
| yang datang ke '/' sebelum waktunya.
|
|--------------------------------------------------------------------------
| LANGKAH MANUAL SESUDAH 1 OKTOBER 2026 JAM 13.01 WIB
|--------------------------------------------------------------------------
| Komentari baris /home-transisi di bawah. Halaman transisi dimatikan
| seluruhnya, tetapi berkasnya (intermezzo.blade.php) TIDAK dihapus.
|
| Rutenya tidak bisa dimatikan lebih awal — ia satu-satunya yang melayani
| pengunjung sebelum gerbangnya terbuka, karena rute '/' sendiri sudah
| dimiliki landing page 2026 dan hanya berpindah isi saat waktunya tiba.
|
| Setelah dikomentari, catatan "HALAMAN TRANSISI" di blok teratas
| resources/views/intermezzo.blade.php menjadi penjelas kenapa berkas itu
| masih ada padahal tidak ada rute yang menunjuknya. Baca dulu sebelum
| menghapus berkasnya.
*/
Route::get('/home-transisi', [HomeController::class, 'homeTransisi'])->name('home.transisi');

/*
|--------------------------------------------------------------------------
| Alamat lama desain baru — dialihkan, bukan dibiarkan mati
|--------------------------------------------------------------------------
| Desain baru sempat hidup di /pld2026 dan /pld2026/baru. Keduanya sudah
| tersebar di pesan panitia dan riwayat peramban, jadi keduanya harus tetap
| menuju ke tempat yang benar.
|
| 302, bukan 301: peramban menyimpan 301 secara permanen, dan alamat ini
| mungkin masih diperlukan lagi kalau rancangan berikutnya dikerjakan dengan
| cara yang sama.
|
| Didaftarkan di sini — di luar grup 2026 — supaya tidak ikut berubah prefix
| saat request datang ke /pld2026-old. Alamat ini harus tetap /pld2026 dan
| /pld2026/baru di pohon mana pun.
|
| Ditulis sebagai Route::get dengan closure, BUKAN Route::redirect: yang
| terakhir mendaftarkan dirinya lewat any(), sehingga POST dan DELETE ke
| /pld2026 juga akan dialihkan alih-alih dijawab 405. Tidak ada yang mengirim
| POST ke sana hari ini, tapi rute yang menerima metode yang tidak pernah
| dipakai adalah rute yang cepat atau lambat dipakai untuk hal yang tidak
| diduga.
*/
Route::get('/pld2026', function () {
    return redirect('/', 302);
});

Route::get('/pld2026/baru', function () {
    return redirect('/', 302);
});

/*
|--------------------------------------------------------------------------
| Titik masuk pihak ketiga — JANGAN DIPINDAHKAN
|--------------------------------------------------------------------------
| /tripay-callback terdaftar di dashboard Tripay DAN ditulis sebagai literal
| di PendaftaranController::createTripayTransaction() serta di
| VerifyCsrfToken::$except. Memindahkannya tanpa mengubah ketiganya sekaligus
| membuat pembayaran berhenti terkonfirmasi tanpa pesan error apa pun.
|
| /message adalah titik masuk bot Telegram, bukan halaman acara.
*/
Route::post('/tripay-callback', [TripayCallbackController::class, 'handle'])->name('tripay.callback');
Route::get('message', [BotTelegramController::class, 'message'])->name('pesan');

/*
|--------------------------------------------------------------------------
| PALESTINE DAY 2025 — Fun Run 5K / Fun Walk 3K
|--------------------------------------------------------------------------
| Seluruh halaman acara 2025 tinggal di bawah /pld2025.
|
| Nama route WAJIB berawalan pld2025. — bukan sekadar kerapian: modul 2026
| punya route bernama pendaftaran.form, histori.form, dan index yang sama persis.
| Begitu 2026 dipromosikan ke root (prefix + name dilepas), nama-nama itu
| akan bertabrakan kalau milik 2025 belum dipindah lebih dulu.
|
| View 2025 memanggil route lewat nama, jadi group ini bisa dipindah tanpa
| menyentuh tautan navigasi di dalamnya. Pengecualiannya alamat API di
| bagian bawah: dulu ditulis sebagai literal di JS, sekarang diberi nama
| supaya tidak ikut patah saat prefix berubah.
*/
Route::prefix('pld2025')->name('pld2025.')->group(function () {
    // Halaman depan acara 2025. Sebelumnya berada di root dengan nama 'index';
    // dipindah ke sini sekaligus menambal tiga view yang masih memanggil
    // route('index') padahal definisinya sudah lama dikomentari.
    Route::get('/', [HomeController::class, 'index'])->name('home');

    Route::get('/index-test', function () {
        return redirect()->route('pld2025.home');
    })->name('index.test');

    Route::get('/index-test-asli', [HomeController::class, 'indexTEST'])->name('index.test.asli');

    // donasiOnly() tinggal di HomeController, bukan PendaftaranController.
    // Alamatnya dulu menunjuk controller yang salah sehingga selalu 500.
    Route::get('/donasi-only', [HomeController::class, 'donasiOnly'])->name('donasi');

    Route::get('/pendaftaran', [PendaftaranController::class, 'pendaftaran'])->name('pendaftaran.form');
    Route::get('/pendaftaran_closed', [PendaftaranController::class, 'pendaftaranClosed'])->name('pendaftaran.form.closed');
    Route::get('/pendaftaran_only', [PendaftaranController::class, 'pendaftaranOnly'])->name('pendaftaran.form.only');

    Route::get('/pendaftaran/histori', [PendaftaranController::class, 'histori'])->name('pendaftaran.histori');
    Route::post('/pendaftaran/check-histori', [PendaftaranController::class, 'checkHistori'])->name('pendaftaran.check.histori');

    // Didaftarkan SEBELUM /pendaftaran/histori/{id} supaya "test" tidak
    // pernah terbaca sebagai sebuah id pendaftaran.
    Route::get('/pendaftaran/histori/test/{id}', [PendaftaranController::class, 'dataPendaftaranTest'])->name('pendaftaran.histori.detail.test');
    Route::get('/pendaftaran/histori/{id}', [PendaftaranController::class, 'dataPendaftaran'])->name('pendaftaran.histori.detail');

    Route::post('/pendaftaran/simpan', [PendaftaranController::class, 'simpanPendaftaran'])->name('simpan_pendaftaran');
    Route::post('/bayar-pendaftaran', [PendaftaranController::class, 'processPayment'])->name('bayar.pendaftaran')->withoutMiddleware(['web']);

    Route::get('/tripay-detail/{reference}', [TripayCallbackController::class, 'getTripayTransactionDetail'])->name('tripay.detail');

    // API untuk melengkapi form pendaftaran. Dulu tidak punya nama, sehingga
    // JS terpaksa menulis alamatnya sebagai literal — persis yang membuatnya
    // patah begitu prefix berubah.
    Route::get('/api/ukuran-jersey/{jerseyId}', [PendaftaranController::class, 'getUkuranJersey'])->name('api.ukuran-jersey');
    Route::get('/api/jenis-jersey/{tipe}', [PendaftaranController::class, 'getJenisJersey'])->name('api.jenis-jersey');
    Route::get('/api/kategori-pendaftaran/{kode_lokasi}', [PendaftaranController::class, 'getKategoriPendaftaran'])->name('api.kategori-pendaftaran');

    Route::post('/validasi-voucher', [PendaftaranController::class, 'validasiVoucher'])->name('api.validasi-voucher');

    Route::get('/game10second', function () {
        return view('game10second');
    })->name('game10second');

    Route::post('/', [HomeController::class, 'simpan_donasi'])->name('simpan_donasi');
    Route::get('/berhasil/{id}', [HomeController::class, 'berhasil'])->name('berhasil');
});

/*
|--------------------------------------------------------------------------
| Tautan 2025 yang sudah beredar — dialihkan, bukan dibiarkan mati
|--------------------------------------------------------------------------
| Pesan WhatsApp yang sudah terkirim ke pendaftar memuat alamat-alamat ini
| sebagai literal di dalam controller, bukan lewat route(). Jadi tautan lama
| harus tetap menuju ke tempat yang benar, bukan 404.
|
| Tujuan dihitung dari request yang masuk, bukan ditulis ulang satu per satu,
| supaya alamat berparameter (mis. /pendaftaran/histori/{id}) ikut membawa
| nilainya tanpa perlu aturan tersendiri.
|
| Sengaja TANPA status 301: peramban — termasuk peramban-dalam-aplikasi
| WhatsApp — menyimpan 301 secara permanen, sehingga salah arah tidak bisa
| ditarik kembali. Naikkan ke 301 setelah beberapa minggu tenang.
|
| Hanya jalur GET. Alamat POST sengaja tidak didaftarkan: mengalihkan POST
| membuat peramban mengulangnya sebagai GET, yang tetap gagal dan justru
| menyamarkan sebab aslinya. Pendaftaran 2025 sudah tertutup, dan seluruh
| pemanggil POST-nya memakai route() yang ikut berpindah sendiri.
|
| /pendaftaran SENGAJA TIDAK ADA di daftar ini, dan itu keputusan, bukan
| kelalaian. Sejak desain 2026 pindah ke alamat utama, /pendaftaran adalah
| alamat formulir pendaftaran 2026 — satu-satunya jalur yang masih dipakai
| orang. Kalau jalur itu tetap dialihkan ke /pld2025/pendaftaran seperti
| sebelumnya, tautan pendaftaran 2026 akan mendarat di halaman yang sudah
| ditutup. Blok ini didaftarkan LEBIH DULU daripada grup 2026, jadi tanpa
| penghapusan itu grup 2026 tidak akan pernah kebagian alamatnya.
|
| Sisanya tetap dialihkan: /pendaftaran_closed dan /pendaftaran_only memang
| hanya pernah ada di 2025, /pendaftaran/histori dan /berhasil/{id} punya
| segmen yang membedakannya dari alamat 2026 mana pun.
*/
foreach ([
    '/index-test',
    '/index-test-asli',
    '/donasi-only',
    '/pendaftaran_closed',
    '/pendaftaran_only',
    '/pendaftaran/histori',
    '/pendaftaran/histori/test/{id}',
    '/pendaftaran/histori/{id}',
    '/berhasil/{id}',
    '/tripay-detail/{reference}',
    '/api/ukuran-jersey/{jerseyId}',
    '/api/jenis-jersey/{tipe}',
    '/api/kategori-pendaftaran/{kode_lokasi}',
    '/game10second',
] as $jalurLama) {
    Route::get($jalurLama, function () {
        $kueri = request()->getQueryString();

        return redirect('/pld2025/' . ltrim(request()->path(), '/') . ($kueri ? '?' . $kueri : ''));
    });
}

/*
|--------------------------------------------------------------------------
| PALESTINE DAY 2026 — Rekor MURI Macrame (modul terisolasi)
|--------------------------------------------------------------------------
| Tidak berbagi controller, model, view, maupun nama route dengan acara
| Palestine Day 2025 di atas.
|
| Promosi ke route utama nanti cukup mengubah dekorasi group ini saja:
|   Sekarang  : prefix('pld2026')  name('pld2026.')
|   Saat promosi: hapus prefix + name
| Blok 2025 di atas sudah lebih dulu turun ke prefix('pld2025')
| name('pld2025.') sehingga tidak akan bertabrakan saat itu terjadi.
| View memanggil route lewat nama (route('pld2026.index')), jadi tidak ada
| yang perlu di-grep-replace saat promosi.
|
| Callback pihak ketiga (Watzap / Telegram / email) nanti masuk routes/api.php
| di group sendiri — bukan ke VerifyCsrfToken::$except, supaya file 2025 tetap
| tidak tersentuh.
|--------------------------------------------------------------------------
*/
/*
|--------------------------------------------------------------------------
| DUA POHON TAMPILAN: desain utama dan arsip desain lama
|--------------------------------------------------------------------------
| Sejak desain baru dipromosikan ke alamat utama, modul 2026 melayani DUA
| pohon tampilan sekaligus:
|
|   desain baru  ->  alamat utama (root)   berkas `*-baru.blade.php`
|   desain lama  ->  /pld2026-old          berkas tanpa akhiran
|
| Yang berbeda HANYA prefix URL-nya; nama route sengaja tetap sama
| (`pld2026.*`) di kedua pohon. Alasannya — berikut peringatan-peringatan yang
| mengikat berkas ini — ada lengkap di App\Services\Pld2026Tampilan. Dua yang
| paling mudah dilanggar tanpa sadar:
|
|   * Hanya SATU prefix yang boleh didaftarkan per request. Mendaftarkan
|     keduanya sekaligus dengan nama route yang sama akan membuat
|     RouteCollection::refreshNameLookups() memenangkan yang belakangan,
|     sehingga route('pld2026.index') menunjuk pohon yang salah.
|
|   * Berkas ini jadi bergantung pada path request, sehingga TIDAK boleh
|     di-`route:cache`. Cache akan membekukan prefix yang aktif saat cache
|     dibuat — dan dari artisan itu selalu alamat utama, jadi /pld2026-old
|     hilang diam-diam. Hari ini route:cache memang belum dipakai (dan belum
|     bisa, masih ada route closure di berkas ini).
|
| Aturan pemilihannya tinggal di satu tempat, Pld2026Tampilan::lama(), yang
| juga dipakai pemilih berkas view di controller — supaya prefix dan berkasnya
| tidak pernah menyimpang.
|
|--------------------------------------------------------------------------
| DUA PENJAGA, DUA CAKUPAN YANG BERBEDA
|--------------------------------------------------------------------------
|   pld2026.sandi-lama  (penjagaPohon)  dipasang pada SELURUH grup di bawah.
|       Menjaga arsip desain lama di balik sandi. Di pohon desain baru
|       middleware ini sengaja tidak melakukan apa pun — lihat kelasnya.
|
|   pld2026.gerbang     (penjagaWaktu)  hanya dipasang pada bagian 2 di bawah.
|       Gerbang tanggal 1 Oktober 2026 jam 13.01 WIB. Hanya berarti di pohon
|       desain baru; di pohon lama ia dilewatkan begitu saja, karena arsip
|       dijaga sandi, bukan waktu.
|
| Pembagian di dalam grup ini sengaja dibuat menurut penjaga, bukan menurut
| jenis halaman: apa pun yang TIDAK boleh tertutup gerbang waktu diletakkan di
| bagian 1, dan sisanya di bagian 2. Dengan begitu menambah halaman baru
| berarti memilih bagian, bukan menyalin daftar pengecualian.
|--------------------------------------------------------------------------
*/
$prefixPld2026 = Pld2026Tampilan::lama() ? Pld2026Tampilan::PREFIX_LAMA : '';

$penjagaPohon = 'pld2026.sandi-lama';
$penjagaWaktu = 'pld2026.gerbang';

Route::prefix($prefixPld2026)->name('pld2026.')->middleware($penjagaPohon)->group(function () use ($penjagaPohon, $penjagaWaktu) {

    /*
    |======================================================================
    | BAGIAN 1 — yang TIDAK boleh tertutup gerbang waktu
    |======================================================================
    | Empat kelompok: pintu arsip, kata kunci tester, halaman depan, dan
    | panel panitia. Masing-masing punya alasan sendiri, dan alasannya
    | ditulis di kelompoknya.
    */

    /*
    | Pintu arsip desain lama — SATU-SATUNYA halaman yang bebas sandi.
    |
    | Kalau ketiga rute ini tidak dibebaskan dari $penjagaPohon, menjaga
    | halaman masuk dengan middleware yang mengalihkan ke halaman masuk itu
    | sendiri menghasilkan lingkaran pengalihan tanpa ujung.
    |
    | Rute-rutenya hanya ada di pohon desain lama; di pohon baru nama-namanya
    | tidak pernah terdaftar, sehingga tidak ada halaman yang bisa diakses
    | lewat alamat ini tanpa sengaja.
    */
    if (Pld2026Tampilan::lama()) {
        Route::withoutMiddleware($penjagaPohon)->group(function () {
            Route::get('/masuk', [Pld2026GerbangController::class, 'formMasukLama'])
                ->name('lama.masuk');

            // throttle:5,1 — sama seperti halaman masuk panitia, dan alasannya
            // sama: ini kolom sandi. Bedanya, yang dijaga di sini bukan satu
            // panel melainkan SELURUH arsip desain lama, jadi tanpa pembatas
            // halaman ini menjadi pintu yang bisa digedor sepuasnya.
            Route::post('/masuk', [Pld2026GerbangController::class, 'masukLama'])
                ->middleware('throttle:5,1')
                ->name('lama.masuk.kirim');

            Route::post('/keluar', [Pld2026GerbangController::class, 'keluarLama'])
                ->name('lama.keluar');
        });
    }

    // Blok di atas dijaga `if (lama())`, dan penjaganya bukan sekadar
    // kerapian. Di pohon desain baru prefixnya kosong, sehingga tanpa
    // penjaga itu ketiga rute tadi akan terdaftar sebagai /masuk dan
    // /keluar di ALAMAT UTAMA — halaman masuk arsip yang menyusup ke
    // tengah-tengah situs baru. Nama route-nya memang hanya dipanggil dari
    // layout desain lama, tapi rute yang terdaftar tidak peduli siapa yang
    // memanggilnya: siapa pun yang mengetik /masuk akan menemukannya.

    /*
    | Kata kunci tester — rute yang MEMBUKA gerbang waktu.
    |
    | Karena itu ia harus berada di luar bagian 2: menaruhnya di dalam sama
    | dengan mengunci pintunya sendiri.
    |
    | Didaftarkan di kedua pohon (tidak dipagari `lama()`): modalnya dirender
    | di halaman intermezzo, dan halaman itu dilayani pohon desain baru.
    | Alamat yang dihasilkan route() selalu mengikuti pohon tempat halaman itu
    | dibuka, jadi tidak ada satu pun panggilan yang perlu diubah.
    |
    | throttle:5,1 — kata kuncinya pendek dan mudah ditebak, jadi pembatas
    | percobaan bukan kemewahan di sini. Lima percobaan per menit masih jauh
    | lebih longgar daripada yang dibutuhkan penguji yang salah ketik.
    */
    Route::post('/gerbang/tester', [Pld2026GerbangController::class, 'tester'])
        ->middleware('throttle:5,1')
        ->name('gerbang.tester');

    /*
    | Halaman depan.
    |
    | Bukan "dikecualikan" dari gerbang waktu — halaman inilah gerbangnya.
    | Pld2026Controller::index() memutuskan sendiri: selama waktunya belum
    | tiba ia mengembalikan halaman transisi, dan sesudahnya landing page
    | 2026. Kalau middleware yang menangani lebih dulu, yang tampil halaman
    | "belum dibuka" yang polos, dan modal kata kunci tester di halaman
    | transisi tidak akan pernah muncul.
    */
    Route::get('/', [Pld2026Controller::class, 'index'])->name('index');

    /*
    | Panel panitia — pendaftaran on-the-spot.
    |
    | Bebas gerbang waktu. Panitia bekerja di lokasi acara dan harus bisa
    | menyiapkan pendaftaran sebelum halaman publiknya dibuka; mengunci panel
    | ini sampai jam 13.01 tanggal 1 Oktober justru mengunci orang yang
    | menyiapkannya.
    |
    | Terkunci oleh HALAMAN MASUKNYA sendiri (pld2026.panitia), bukan oleh
    | waktu. Halaman masuknya SENDIRI juga tidak ikut berganti berkas karena
    | Pld2026Tampilan::view() yang memilihnya.
    |
    | --- Publik: masuk & keluar
    */
    Route::get('/panitia/masuk', [Pld2026PanitiaController::class, 'formMasuk'])
        ->name('panitia.masuk');

    // throttle:5,1 — maksimal lima percobaan per menit per alamat IP.
    //
    // Tabel `users` dipakai bersama seluruh aplikasi sekolah (2.777 akun), dan
    // halaman ini menerima NIK/nomor HP sebagai nama pengguna. Tanpa pembatas,
    // ia menjadi alat yang nyaman untuk menebak kata sandi akun sekolah mana
    // pun. Batasnya sengaja ketat: panitia yang salah ketik tiga kali masih
    // punya sisa percobaan, sedangkan penebak otomatis langsung tersendat.
    Route::post('/panitia/masuk', [Pld2026PanitiaController::class, 'masuk'])
        ->middleware('throttle:5,1')
        ->name('panitia.masuk.kirim');

    Route::post('/panitia/keluar', [Pld2026PanitiaController::class, 'keluar'])
        ->name('panitia.keluar');

    // --- Terkunci: hanya untuk panitia yang berhak
    Route::middleware('pld2026.panitia')->group(function () {
        Route::get('/pendaftaran-ots', [Pld2026OtsController::class, 'form'])
            ->name('ots.form');

        Route::post('/pendaftaran-ots', [Pld2026OtsController::class, 'simpan'])
            ->name('ots.simpan');

        // Halaman hasil diletakkan SEBELUM pola {idPendaftaran} yang telanjang.
        // Keduanya sebenarnya tidak bertabrakan — yang satu punya segmen
        // ekstra — tetapi urutannya dibuat begini supaya penambahan pola
        // serupa nanti tidak diam-diam menutupi halaman ini.
        Route::get('/pendaftaran-ots/{idPendaftaran}/selesai', [Pld2026OtsController::class, 'hasil'])
            ->name('ots.hasil');

        Route::get('/pendaftaran-ots/{idPendaftaran}', [Pld2026OtsController::class, 'konfirmasi'])
            ->name('ots.konfirmasi');

        // Langkah yang mengubah data. POST, bukan GET: alamat yang dibuka ulang
        // lewat bilah alamat tidak boleh bisa menandai lunas sebuah pendaftaran.
        //
        // Dulu ada rute kedua, /metode, untuk menyimpan pilihan cara bayar ke
        // sesi setiap kali radio-nya berubah. Rute itu dibuang bersama
        // muat-ulang halaman yang ditimbulkannya: radio cara bayar sekarang
        // duduk di dalam formulir ini, jadi pilihannya terkirim bersama
        // penyimpanan yang sama — satu perjalanan lebih pendek, dan tidak ada
        // lagi sesi yang bisa bertentangan dengan baris pendaftarannya.
        Route::post('/pendaftaran-ots/{idPendaftaran}/selesai', [Pld2026OtsController::class, 'selesai'])
            ->name('ots.selesai');
    });

    /*
    |======================================================================
    | BAGIAN 2 — yang baru boleh dilihat pengguna 1 Oktober 2026, 13.01 WIB
    |======================================================================
    | Selama waktunya belum tiba, seluruh isi bagian ini menjawab dengan
    | halaman "belum dibuka" — kecuali bagi pengunjung yang sudah memasukkan
    | kata kunci tester di sesi perambannya.
    |
    | Menambah halaman publik 2026 di sini sudah cukup: tidak ada satu pun
    | hak akses yang perlu ditulis ulang per rute.
    */
    Route::middleware($penjagaWaktu)->group(function () {

    // Pendaftaran -----------------------------------------------------------
    Route::get('/pendaftaran', [Pld2026PendaftaranController::class, 'form'])
        ->name('pendaftaran.form');

    Route::post('/pendaftaran', [Pld2026PendaftaranController::class, 'simpan'])
        ->name('pendaftaran.simpan');

    // Cascade kota -> unit. Diletakkan SEBELUM /pendaftaran/{id} supaya tidak
    // tertangkap sebagai id pendaftaran.
    Route::get('/api/unit/{kota}', [Pld2026PendaftaranController::class, 'apiUnit'])
        ->name('api.unit');

    // Cascade unit -> kelas, dari API internal Sekolah Rabbani. Letaknya sama
    // seperti api.unit di atas: SEBELUM /pendaftaran/{id} supaya tidak
    // tertangkap sebagai id pendaftaran.
    //
    // Batas {unit} sengaja dipasang karena id unit adalah kode varchar(6)
    // (mis. ARCSD) — bukan angka seperti {idPendaftaran}, jadi tanpa batas ini
    // segmen apa pun akan cocok dan diteruskan ke query master lokasi.
    Route::get('/api/kelas/{unit}', [Pld2026PendaftaranController::class, 'apiKelas'])
        ->where('unit', '[A-Za-z0-9]{1,6}')
        ->name('api.kelas');

    // Halaman pendaftaran satu orang SELALU berpasangan nomor + email:
    //   /pendaftaran/PLD26INARC202609170001                    -> tanya email
    //   /pendaftaran/PLD26INARC202609170001/budi@example.com   -> buka datanya
    // Nomor registrasi berurutan dan gampang ditebak, sedangkan isi halaman ini
    // memuat nama anak dan nomor WhatsApp. Dengan email sebagai pasangan, nomor
    // yang ditebak-tebak tidak membuka apa pun.
    Route::get('/pendaftaran/{idPendaftaran}/{email}', [Pld2026PendaftaranController::class, 'pembayaran'])
        ->where('email', '[^/]+')
        ->name('pendaftaran.pembayaran');

    // Tiket PNG satu pendaftaran.
    //
    // Diletakkan SEBELUM pola di atas — walau sebenarnya tidak bertabrakan
    // (keduanya memakai segmen ekstra di belakang email), urutannya dibuat
    // begini supaya penambahan pola email lain nanti tidak diam-diam menutupi
    // route ini.
    //
    // Email tetap diminta, sama seperti halaman pembayaran: nomor pendaftaran
    // berurutan dan gampang ditebak, sedangkan tiket memuat nama anak-anak.
    Route::get('/pendaftaran/{idPendaftaran}/{email}/tiket.png', [Pld2026PendaftaranController::class, 'tiketGambar'])
        ->where('email', '[^/]+')
        ->name('tiket.gambar');

    Route::get('/pendaftaran/{idPendaftaran}/{email}/tiket/unduh', [Pld2026PendaftaranController::class, 'tiketUnduh'])
        ->where('email', '[^/]+')
        ->name('tiket.unduh');

    Route::get('/pendaftaran/{idPendaftaran}', [Pld2026PendaftaranController::class, 'pembayaran'])
        ->name('pendaftaran.minta-email');

    Route::post('/pendaftaran/{idPendaftaran}/konfirmasi', [Pld2026PendaftaranController::class, 'konfirmasi'])
        ->name('pendaftaran.konfirmasi');

    Route::post('/pendaftaran/{idPendaftaran}/permasalahan', [Pld2026PendaftaranController::class, 'permasalahan'])
        ->name('pendaftaran.permasalahan');

    // Histori pendaftaran & tautan akses --------------------------------------
    // Alamatnya /histori, bukan /cek: isi halaman ini memang daftar riwayat
    // pendaftaran milik satu email, dan nama itu yang dipakai tautan di header.
    Route::get('/histori', [Pld2026PendaftaranController::class, 'historiForm'])
        ->name('histori.form');

    Route::post('/histori', [Pld2026PendaftaranController::class, 'historiKirim'])
        ->name('histori.kirim');

    Route::get('/akses/{token}', [Pld2026PendaftaranController::class, 'akses'])
        ->name('akses');

    });   // penutup BAGIAN 2 — grup $penjagaWaktu
});       // penutup grup 2026

/*
|--------------------------------------------------------------------------
| AKSES TIKET KOLEKTIF  ->  /kolektif
|--------------------------------------------------------------------------
| Halaman terpisah dari pohon /pld2026: ia bukan bagian alur pendaftaran
| perorangan, dan harus tetap terbuka walau gerbang acara belum dibuka —
| yang memakainya adalah unit yang sudah mendaftar kolektif, bukan pengunjung
| landing page.
|
| Karena itu sengaja TIDAK memakai middleware pld2026.gerbang maupun
| pld2026.sandi-lama. Yang menjaganya adalah OTP: tanpa kode yang dikirim ke
| email unit, tidak ada data yang bisa dibuka.
|
| Route /akses/{token} yang lama tetap di tempatnya — halaman itu melayani
| pendaftar perorangan dan tidak diubah.
*/
Route::prefix('kolektif')->name('pld2026.kolektif.')->group(function () {
    Route::get('/', [Pld2026KolektifTiketController::class, 'index'])->name('index');
    Route::post('/', [Pld2026KolektifTiketController::class, 'kirimKode'])
        ->middleware('throttle:6,1')
        ->name('kirim-kode');

    Route::get('/kode', [Pld2026KolektifTiketController::class, 'formKode'])->name('kode');
    Route::post('/kode', [Pld2026KolektifTiketController::class, 'periksaKode'])
        ->middleware('throttle:20,1')
        ->name('periksa-kode');

    Route::get('/tiket', [Pld2026KolektifTiketController::class, 'tiket'])->name('tiket');
    Route::get('/tiket/{idPendaftaran}/unduh', [Pld2026KolektifTiketController::class, 'unduhTiket'])
        ->name('tiket.unduh');

    // Unduh semua tiket sebagai ZIP. Dibuat BERTAHAP karena 600 tiket butuh
    // ~4 menit bila digambar sekaligus — melewati batas waktu gateway.
    Route::get('/zip', [Pld2026KolektifTiketController::class, 'unduhZip'])->name('zip');
    Route::post('/zip/mulai', [Pld2026KolektifTiketController::class, 'zipMulai'])
        ->middleware('throttle:30,1')
        ->name('zip.mulai');
    Route::post('/zip/lanjut', [Pld2026KolektifTiketController::class, 'zipLanjut'])
        ->middleware('throttle:300,1')
        ->name('zip.lanjut');
    Route::get('/zip/unduh/{token}', [Pld2026KolektifTiketController::class, 'zipUnduh'])
        ->name('zip.unduh');
    Route::post('/keluar', [Pld2026KolektifTiketController::class, 'keluar'])->name('keluar');
});
