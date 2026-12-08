<?php
require __DIR__ . "/vendor/autoload.php";
$app = require_once __DIR__ . "/bootstrap/app.php";
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
$lok = app(App\Services\Pld2026Lokasi::class);
$kota = $lok->kota();
echo "kota: " . implode(", ", array_slice($kota, 0, 8)) . PHP_EOL;
$u = $lok->unit($kota[0]);
echo "unit " . $kota[0] . ": " . json_encode(array_slice($u->toArray(), 0, 2)) . PHP_EOL;
echo "biaya: " . App\Services\Pld2026Pengaturan::ambil("biaya_pendaftaran") . PHP_EOL;
echo "maks: " . App\Services\Pld2026Pengaturan::ambil("maks_peserta") . PHP_EOL;
