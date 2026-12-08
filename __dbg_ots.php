<?php

/**
 * Alat bantu uji (sementara) — mencetak ekor respons 500 halaman konfirmasi.
 * Pemakaian: php __dbg_ots.php <idPendaftaran>
 */

require __DIR__ . '/vendor/autoload.php';

$app = require __DIR__ . '/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use Illuminate\Http\Request;

$id = $_SERVER['argv'][1];

$app->forgetInstance('session.store');
$app->forgetInstance('redirect');
$app['auth']->forgetGuards();
$app['session']->forgetDrivers();

$store = $app['session']->driver();
$store->setId('ujiotssesi000000000000000000000000000001');
$store->start();
$store->put('login_panitia_' . sha1(Illuminate\Auth\SessionGuard::class), 2428);
$store->save();

$request = Request::create("/pld2026/pendaftaran-ots/$id", 'GET');
$request->setLaravelSession($store);

$response = $app->make(Illuminate\Contracts\Http\Kernel::class)->handle($request);

echo "KODE: " . $response->getStatusCode() . "\n";
$isi = $response->getContent();
echo "PANJANG: " . strlen($isi) . "\n";

// Cari jejak galat di dalam badan respons.
if (preg_match('#<title>(.*?)</title>#s', $isi, $m)) {
    echo "JUDUL: " . trim($m[1]) . "\n";
}
if (preg_match_all('#(Undefined variable[^<\n]{0,120}|Undefined property[^<\n]{0,120}|Call to [^<\n]{0,120}|syntax error[^<\n]{0,120})#', $isi, $m)) {
    foreach (array_unique($m[1]) as $g) {
        echo "PETUNJUK: $g\n";
    }
}

echo "--- 600 huruf terakhir ---\n";
echo substr($isi, -600) . "\n";
