<?php

/**
 * Alat bantu uji (SEMENTARA — hapus sesudah dipakai).
 *
 * Merender halaman pratinjau (-baru) lewat kernel HTTP yang sungguhan, supaya
 * pembuktiannya setara dengan halaman produksi: rute, middleware, sesi, dan
 * view-nya sama-sama berjalan. Kembaran yang tertinggal adalah kegagalan yang
 * tidak terlihat di halaman produksi — justru itu yang membuatnya mahal.
 *
 * KUNCINYA: berkas kembaran dipilih dari PREFIX URL, dan prefix itu diputuskan
 * sekali saat routes/web.php dimuat (lihat App\Services\Pld2026Tampilan).
 * Karena itu $_SERVER['REQUEST_URI'] dipalsukan SEBELUM bootstrap, bukan
 * sesudah — kalau tidak, rute /pld2026/baru tidak pernah terdaftar dan yang
 * diuji cuma 404.
 *
 * Pemakaian: php __cek_kembaran.php
 */

$_SERVER['REQUEST_URI'] = '/pld2026/baru/pendaftaran-ots';
$_SERVER['REQUEST_METHOD'] = 'GET';
$_SERVER['HTTP_HOST'] = 'localhost';

require __DIR__ . '/vendor/autoload.php';

$app = require __DIR__ . '/bootstrap/app.php';

/* SENGAJA tanpa Console Kernel. Bootstrap-nya memanggil SetRequestForConsole,
   yang mengganti request dengan "http://localhost" tanpa path — dan karena
   rute dimuat saat bootstrap (RouteServiceProvider::boot), request pengganti
   itulah yang terbaca, prefix pratinjau tidak pernah terdaftar, dan seluruh
   berkas ini cuma menguji 404.

   Jadi dua baris di bawah mengulang persis apa yang dilakukan
   HttpKernel::sendRequestThroughRouter() — pasang request lebih dulu, baru
   bootstrap — hanya saja request-nya sudah membawa /pld2026/baru. */
$app->instance('request', Illuminate\Http\Request::create($_SERVER['REQUEST_URI']));
Illuminate\Support\Facades\Facade::clearResolvedInstance('request');
$app->make(Illuminate\Contracts\Http\Kernel::class)->bootstrap();

$ID_PANITIA = 2428;
$lulus = 0;
$gagal = 0;

function cek(string $nama, bool $benar, string $catatan = '')
{
    global $lulus, $gagal;

    if ($benar) {
        $lulus++;
        echo "  OK    $nama\n";
        return;
    }

    $gagal++;
    echo "  GAGAL $nama" . ($catatan !== '' ? " — $catatan" : '') . "\n";
}

/**
 * Satu permintaan lewat kernel HTTP dengan sesi panitia.
 *
 * Empat singleton WAJIB dilupakan tiap permintaan — lihat catatan panjang di
 * __uji_ots.php. Yang paling mudah terlewat adalah `redirect`.
 */
function kirim(string $metode, string $uri, array $data = []): array
{
    global $app, $ID_PANITIA;

    $app->forgetInstance('session.store');
    $app->forgetInstance('redirect');
    $app['auth']->forgetGuards();
    $app['session']->forgetDrivers();

    /** @var \Illuminate\Session\Store $store */
    $store = $app['session']->driver();
    $store->setId('ujikembaran0000000000000000000000000001');
    $store->start();
    $store->put('login_panitia_' . sha1(Illuminate\Auth\SessionGuard::class), $ID_PANITIA);
    $store->put('_token', 'tokenuji');
    $store->save();

    $request = Request::create($uri, $metode, $data);
    $request->setLaravelSession($store);
    $request->headers->set('X-CSRF-TOKEN', 'tokenuji');

    $response = $app->make(Illuminate\Contracts\Http\Kernel::class)->handle($request);

    return [$response->getStatusCode(), $response->headers->get('Location'), $response->getContent()];
}

function idDari(?string $lokasi): ?string
{
    return $lokasi !== null && preg_match('#/pendaftaran-ots/([A-Za-z0-9]+)#', $lokasi, $m)
        ? $m[1]
        : null;
}

/* --- 1. Formulir OTS pratinjau ---------------------------------------- */
echo "\n=== Formulir OTS (-baru) ===\n";

[$kode, , $html] = kirim('GET', '/pld2026/baru/pendaftaran-ots');

/* Baru setelah permintaan pertama: `request` belum terikat sebelum itu, dan
   pemeriksaan ini gunanya menjaga kalau suatu saat bootstrap kembali memakai
   request kosong — gejalanya 404 di seluruh berkas, yang membingungkan. */
cek('prefix pratinjau benar-benar aktif (kalau tidak, semua di bawah cuma 404)',
    App\Services\Pld2026Tampilan::pratinjau());

cek('GET formulir OTS pratinjau 200', $kode === 200, "kode=$kode");

$unit = app(App\Services\Pld2026Lokasi::class)->semuaUnit()[0]['id'];

foreach ([
    'Eksternal Sekolah Rabbani' => 'redaksi kategori eksternal',
    'Internal Sekolah Rabbani' => 'redaksi kategori internal',
    'id="ringkas-galat"' => 'kotak ringkasan galat',
    'id="tombol-terkunci"' => 'tempat teks alasan terkunci',
    'function periksaIsian()' => 'penjaga tombol Lanjutkan',
    'id="petunjuk-kontak"' => 'tempat petunjuk nomor',
    'name="no_kontak"' => 'kolom nomor WA',
    'nilai-tunai' => 'tampilan uang mengikuti metode',
] as $teks => $nama) {
    cek($nama, strpos($html, $teks) !== false);
}

cek('pernyataan kebenaran tercentang bawaan',
    (bool) preg_match('/name="setuju_kebenaran"[^>]*checked/', $html));
cek('tombol Lanjutkan TIDAK dirender disabled',
    (bool) preg_match('/<button type="submit" class="btn btn-utama" id="btn-lanjut">/', $html));

/* --- 2. Konfirmasi OTS pratinjau -------------------------------------- */
echo "\n=== Konfirmasi OTS (-baru) ===\n";

[, $arah, ] = kirim('POST', '/pld2026/baru/pendaftaran-ots', [
    'no_kontak' => '081234567890',
    'email' => 'ujikembaran@contoh.test',
    'kategori_peserta' => 'eksternal',
    'unit' => $unit,
    'peserta' => [['nama_lengkap' => 'Uji Kembaran']],
    'donasi' => '100000',
    'setuju_kebenaran' => '1',
    'setuju_dokumentasi' => '1',
]);

$id = idDari($arah);
cek('draf pratinjau dibuat', $id !== null, "arah=$arah");

if ($id !== null) {
    $p = App\Models\Pld2026Pendaftaran::where('id_pendaftaran', $id)->first();

    [$k2, , $html2] = kirim('GET', '/pld2026/baru/pendaftaran-ots/' . $id);
    cek('GET konfirmasi pratinjau 200', $k2 === 200, "kode=$k2");

    foreach ([
        'id="form-selesai"' => 'form selesai',
        'id="btn-perlihatkan"' => 'tombol Perlihatkan ke pendaftar',
        'id="modal-konfirmasi"' => 'modal konfirmasi',
        'id="modal-qris"' => 'modal perbesar QR',
        'nilai-qris' => 'angka QRIS',
        'nilai-tunai' => 'angka tunai',
    ] as $teks => $nama) {
        cek($nama, strpos($html2, $teks) !== false);
    }

    cek('radio metode DI DALAM #form-selesai',
        (bool) preg_match('/id="form-selesai".*?name="metode"/s', $html2));
    cek('tanpa onchange submit', strpos($html2, 'onchange="this.form.submit()"') === false);
    cek('angka QRIS benar',
        strpos($html2, 'Rp ' . number_format((int) $p->total_pembayaran, 0, ',', '.')) !== false);
    cek('angka tunai benar',
        strpos($html2, 'Rp ' . number_format((int) $p->total_tanpa_kode_unik, 0, ',', '.')) !== false);

    // Bersihkan draf uji supaya tidak menumpuk di daftar panitia.
    $p->delete();
}

/* --- 3. Formulir online pratinjau ------------------------------------- */
echo "\n=== Formulir online (-baru) ===\n";

[$k3, , $html3] = kirim('GET', '/pld2026/baru/pendaftaran');
cek('GET formulir online pratinjau 200', $k3 === 200, "kode=$k3");
cek('penjaga nomor WA ada di skrip', strpos($html3, 'function kontakSah(') !== false);
cek('tempat petunjuk nomor ada', strpos($html3, 'id="petunjuk-kontak"') !== false);
cek('redaksi kategori baru dipakai',
    strpos($html3, 'Eksternal Sekolah Rabbani') !== false
    && strpos($html3, 'Internal Sekolah Rabbani') !== false);

echo "\n=== RINGKASAN: $lulus lulus, $gagal gagal ===\n";

exit($gagal === 0 ? 0 : 1);
