<?php
require __DIR__ . '/vendor/autoload.php';
$app = require __DIR__ . '/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
view()->share('errors', new Illuminate\Support\ViewErrorBag);

$c = app(App\Http\Controllers\Pld2026PendaftaranController::class);
$view = $c->form();
$data = $view->getData();

$ref = new ReflectionClass($c);
$m = $ref->getMethod('tanggalAcara'); $m->setAccessible(true);
$data['tanggalAcara'] = $m->invoke($c);
$data['pendaftaranDitutup'] = true;

echo "tanggalAcara: ", var_export($data['tanggalAcara'], true), PHP_EOL;

$html = view('pld2026.pendaftaran-baru', $data)->render();
$i = strpos($html, 'Pendaftaran sudah ditutup');
echo "TAMPILAN:\n", trim(preg_replace('/\s+/', ' ', substr($html, $i, 300))), PHP_EOL;
