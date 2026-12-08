<?php

/*
| Sementara — merender halaman panitia dengan sesi login, lalu menulis HTML-nya
| ke public/ supaya bisa dibuka Chrome headless dan ditangkap layarnya.
|
|   php __pratinjau.php <halaman> <unit-otomatis:ya|tidak>
|
|   halaman: masuk | masuk-baru | ots | ots-baru
|
| Request dibuat dan DIIKAT ke container SEBELUM bootstrap, karena
| Pld2026Tampilan::pratinjau() membaca request saat routes/web.php dimuat —
| kalau request belum ada, prefix yang terdaftar selalu prefix produksi dan
| alamat /pld2026/baru/... membalas 404.
|
| Dihapus setelah selesai; lihat catatan di memori "verifikasi-layout-headless".
*/

require __DIR__ . '/vendor/autoload.php';

$app = require_once __DIR__ . '/bootstrap/app.php';

use App\Services\Pld2026Lokasi;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

$ID_PANITIA = 2428;
$halaman = $argv[1] ?? 'ots';
$unitOtomatis = ($argv[2] ?? 'ya') === 'ya';
$perluMasuk = strpos($halaman, 'ots') === 0;

$uri = [
    'masuk' => '/pld2026/panitia/masuk',
    'masuk-baru' => '/pld2026/baru/panitia/masuk',
    'ots' => '/pld2026/pendaftaran-ots',
    'ots-baru' => '/pld2026/baru/pendaftaran-ots',
][$halaman] ?? '/pld2026/pendaftaran-ots';

$request = Request::create($uri, 'GET');
$app->instance('request', $request);

// Lewat kernel HTTP, BUKAN kernel console: bootstrapper kernel console memuat
// SetRequestForConsole, yang menimpa instance 'request' dengan alamat app.url
// — dan begitu itu terjadi, Pld2026Tampilan::pratinjau() membaca request yang
// salah dan prefix /pld2026/baru tidak pernah terdaftar.
$app->make(Illuminate\Contracts\Http\Kernel::class)->bootstrap();

// Balikan API karyawan yang baru — supaya jalur "unit terisi otomatis" bisa
// diperiksa tanpa bergantung pada jaringan.
if ($unitOtomatis) {
    $unit = app(Pld2026Lokasi::class)->semuaUnit()[0] ?? null;

    if ($unit !== null) {
        Http::fake(['*' => Http::response([
            'success' => true,
            'message' => 'Data lokasi karyawan ditemukan.',
            'data' => [
                'unit_id' => $unit['id'],
                'id_lokasi' => $unit['id_lokasi'],
                'nama' => $unit['nama'],
                'jenjang' => 'SMP',
            ],
        ], 200)]);
    }
} else {
    Http::fake(['*' => Http::response('', 500)]);
}

if ($perluMasuk) {
    $store = $app['session']->driver();
    $store->setId('pratinjausesi00000000000000000000000001');
    $store->start();
    $store->put('login_panitia_' . sha1(Illuminate\Auth\SessionGuard::class), $ID_PANITIA);
    $store->put('_token', 'tokenuji');
    $store->save();

    $request->setLaravelSession($store);
}

$respons = $app->make(Illuminate\Contracts\Http\Kernel::class)->handle($request);

echo 'status: ' . $respons->getStatusCode() . PHP_EOL;

if ($respons->getStatusCode() !== 200) {
    $teks = preg_replace('/\s+/', ' ', strip_tags($respons->getContent()));
    echo substr($teks, 0, 900) . PHP_EOL;
}

file_put_contents(__DIR__ . '/public/__pratinjau.html', $respons->getContent());
