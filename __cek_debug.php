<?php
require __DIR__ . '/vendor/autoload.php';
$app = require_once __DIR__ . '/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$bag = new Illuminate\Support\ViewErrorBag;
$bag->put('default', new Illuminate\Support\MessageBag(['peserta.0.nama_lengkap' => ['Nama lengkap peserta wajib diisi.']]));
view()->share('errors', $bag);

$c = $app->make(App\Http\Controllers\Pld2026PendaftaranController::class);
$h = $c->form()->render();

foreach (['const GALAT_PESERTA', 'const URL_UNIT'] as $cari) {
    $i = strpos($h, $cari);
    echo "--- {$cari}\n", substr($h, $i, 200), "\n\n";
}
echo "--- route api.unit = ", route('pld2026.api.unit', ['kota' => '__KOTA__']), "\n\n";
$i = strpos($h, 'class="field');
echo "--- potongan class field pertama:\n", substr($h, $i, 90), "\n\n";
$i = strpos($h, 'id="email"');
$j = strrpos(substr($h, 0, $i), 'class="field');
echo "--- pembungkus kolom email:\n", substr($h, $j, 70), "\n";
