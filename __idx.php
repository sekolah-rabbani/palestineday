<?php
require __DIR__ . '/vendor/autoload.php';
$app = require __DIR__ . '/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
view()->share('errors', new Illuminate\Support\ViewErrorBag);

$req = Illuminate\Http\Request::create('/', 'GET');
$c = app(App\Http\Controllers\Pld2026Controller::class);
$data = $c->index($req)->getData();

echo "batasPendaftaran: ", optional($data['batasPendaftaran'])->toDateTimeString() ?? 'null', PHP_EOL;

// Paksa keadaan "sudah ditutup" untuk melihat redaksi barunya.
$data['batasPendaftaran'] = Illuminate\Support\Carbon::now()->subHour();
$html = view('pld2026.index-baru', $data)->render();
file_put_contents(__DIR__ . '/public/__uji-landing.html', $html);

foreach (['Pendaftaran Ditutup', 'Info Acara', 'PENDAFTARAN DITUTUP', 'Puncak Palestine Day'] as $cari) {
    echo str_pad($cari, 24), ": ", substr_count($html, $cari), "x", PHP_EOL;
}
