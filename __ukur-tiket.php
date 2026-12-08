<?php
require __DIR__ . '/vendor/autoload.php';
$app = require __DIR__ . '/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\Pld2026Pendaftaran;
use App\Services\Pld2026QrCode;

$p = Pld2026Pendaftaran::where('tipe_pendaftaran', 'on_the_spot')->whereNotNull('email')->orderByDesc('id')->first();
$qr = app(Pld2026QrCode::class);
$qr->pastikanAda($p);
$png = $qr->png($p);
echo 'path  : ' . $p->qrcode_path . "\n";
echo 'PNG   : ' . strlen($png) . " byte\n";
echo 'base64: ' . strlen(base64_encode($png)) . " byte\n";
