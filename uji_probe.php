<?php
/** Skrip sementara — dihapus setelah dijalankan. Hanya membaca. */

require __DIR__ . '/vendor/autoload.php';
$app = require __DIR__ . '/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use Illuminate\Http\Request;

echo "batas_pendaftaran = ", var_export(config('pld2026.batas_pendaftaran'), true), "\n";
echo "sekarang          = ", now()->toDateTimeString(), "\n\n";

$session = $app['session']->driver();
$session->start();

$request = Request::create('/pld2026/pendaftaran', 'POST', [
    '_token' => $session->token(),
    'kategori_peserta' => 'eksternal',
    'kota' => 'jakarta',
    'unit' => '1',
    'donasi' => '100.000',
    'operasional' => '1.000',
]);
$request->setLaravelSession($session);

$kernel = $app->make(Illuminate\Contracts\Http\Kernel::class);
$respon = $kernel->handle($request);

echo "status   = ", $respon->getStatusCode(), "\n";
echo "location = ", var_export($respon->headers->get('Location'), true), "\n\n";

// Kantong galat bisa saja berada di penyimpanan sesi yang dipakai aplikasi.
foreach ([
    'session saya'        => $session,
    'app(session)->driver' => $app['session']->driver(),
] as $nama => $s) {
    $galat = $s->get('errors');
    echo "{$nama}: ";
    if (!$galat) {
        echo "tidak ada\n";
        continue;
    }
    echo get_class($galat), "\n";
    print_r($galat instanceof \Illuminate\Support\MessageBag ? $galat->getMessages() : $galat);
}
