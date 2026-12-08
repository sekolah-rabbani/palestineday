<?php
require __DIR__ . "/vendor/autoload.php";
$app = require_once __DIR__ . "/bootstrap/app.php";
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Services\Pld2026Kolektif;
$k = app(Pld2026Kolektif::class);
$email = "uji.bagian@contoh.com";

echo "semua      : " . $k->pesertaTerverifikasi($email)->count() . PHP_EOL;
echo "Produksi   : " . $k->pesertaTerverifikasi($email, "", "Produksi")->count() . PHP_EOL;
echo "Gudang     : " . $k->pesertaTerverifikasi($email, "", "Gudang")->count() . PHP_EOL;
echo "Marketing  : " . $k->pesertaTerverifikasi($email, "", "Marketing")->count() . PHP_EOL;
echo "Tidak ada  : " . $k->pesertaTerverifikasi($email, "", "TidakAda")->count() . PHP_EOL;
echo "cari+bagian: " . $k->pesertaTerverifikasi($email, "Budi", "Produksi")->count() . PHP_EOL;
echo PHP_EOL . "daftarBagian: " . json_encode($k->daftarBagian($email)) . PHP_EOL;
