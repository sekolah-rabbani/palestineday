<?php
// Sementara: menguji bayarDiMeja() dan catatanAkhir() tanpa menyentuh database.
require __DIR__ . '/vendor/autoload.php';
$app = require_once __DIR__ . '/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Http\Controllers\Pld2026VerifikasiController;
use App\Models\Pld2026Pendaftaran;
use App\Services\Pld2026Email;

$c = new Pld2026VerifikasiController(app(Pld2026Email::class));

$bayarDiMeja = new ReflectionMethod($c, 'bayarDiMeja');
$bayarDiMeja->setAccessible(true);
$catatanAkhir = new ReflectionMethod($c, 'catatanAkhir');
$catatanAkhir->setAccessible(true);

$ots = new Pld2026Pendaftaran();
$ots->tipe_pendaftaran = 'on_the_spot';

$online = new Pld2026Pendaftaran();
$online->tipe_pendaftaran = 'online';

echo "bayarDiMeja(on_the_spot) = " . var_export($bayarDiMeja->invoke($c, $ots), true) . "\n";
echo "bayarDiMeja(online)      = " . var_export($bayarDiMeja->invoke($c, $online), true) . "\n\n";

$kasus = [
    'OTS, email dilewati'        => [true,  null,  null,          []],
    'OTS, donasi nol'            => [true,  null,  null,          ['alasan' => 'tanpa-nominal']],
    'OTS, insert dimatikan'      => [true,  null,  null,          ['alasan' => 'dimatikan']],
    'Online, terkirim'           => [true,  true,  null,          []],
    'Online, terkirim (ulang)'   => [false, true,  null,          []],
    'Online, gagal'              => [true,  false, 'SMTP timeout', []],
];

foreach ($kasus as $nama => $k) {
    $hasil = $catatanAkhir->invoke($c, $k[0], $k[1], $k[2], $k[3]);
    echo str_pad($nama, 28) . '=> ' . var_export($hasil, true) . "\n";
}
