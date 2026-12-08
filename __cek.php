<?php
require __DIR__ . "/vendor/autoload.php";
$app = require_once __DIR__ . "/bootstrap/app.php";
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use Illuminate\Support\Facades\Storage;

$disk = Storage::disk("public");
$berkas = collect($disk->files("pld2026/tiket"))->map(fn($p) => basename($p, ".png"))->all();

$ada = App\Models\Pld2026Pendaftaran::whereIn("id_pendaftaran", $berkas)->pluck("id_pendaftaran")->all();
$ada = array_flip($ada);

$yatim = array_values(array_filter($berkas, fn($id) => !isset($ada[$id])));

echo "total berkas tiket : " . count($berkas) . PHP_EOL;
echo "cocok dengan DB    : " . count($ada) . PHP_EOL;
echo "YATIM (tidak ada di DB): " . count($yatim) . PHP_EOL . PHP_EOL;

// hitung ukuran yatim
$bytes = 0;
foreach ($yatim as $id) {
    $bytes += (int) $disk->size("pld2026/tiket/" . $id . ".png");
}
echo "ukuran yatim: " . round($bytes / 1048576, 1) . " MB" . PHP_EOL . PHP_EOL;
echo "contoh 10 yatim:" . PHP_EOL;
foreach (array_slice($yatim, 0, 10) as $y) { echo "  $y" . PHP_EOL; }

file_put_contents(__DIR__ . "/__yatim.txt", implode("\n", $yatim));
