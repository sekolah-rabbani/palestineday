<?php
require __DIR__ . '/vendor/autoload.php';
$app = require_once __DIR__ . '/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

config(['pld2026.batas_pendaftaran' => null]);
view()->share('errors', new Illuminate\Support\ViewErrorBag);
$h = $app->make(App\Http\Controllers\Pld2026PendaftaranController::class)->form()->render();

echo "awal halaman: ", substr($h, 0, 15), "\n";

$n = 0; $o = 0;
while (($b = strpos($h, '<script', $o)) !== false) {
    $gt = strpos($h, '>', $b);
    $t = strpos($h, '</script>', $gt);
    $isi = substr($h, $gt + 1, $t - $gt - 1);
    $n++;
    file_put_contents(__DIR__ . "/__cek_js_{$n}.js", $isi);
    echo "skrip {$n}: ", strlen($isi), " byte\n";
    $o = $t + 1;
}
