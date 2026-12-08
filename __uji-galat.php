<?php
require __DIR__ . '/vendor/autoload.php';
$app = require __DIR__ . '/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\Pld2026Pendaftaran;
use App\Services\Pld2026Email;
use Illuminate\Support\Facades\Mail;

$p = Pld2026Pendaftaran::with('peserta')->where('tipe_pendaftaran', 'on_the_spot')
    ->where('email', '!=', '')->orderByDesc('id')->first();

// 1. Sukses lewat transport log.
config(['mail.mailers.pld2026.transport' => 'log']);
Mail::forgetMailers();

$e = app(Pld2026Email::class);
var_dump($e->terverifikasiOts($p, 'uji@contoh.test'));
echo 'galat setelah sukses: ' . var_export($e->galatTerakhir(), true) . "\n";

// 2. Gagal: arahkan ke port yang pasti mati.
config([
    'mail.mailers.pld2026.transport' => 'smtp',
    'mail.mailers.pld2026.port' => 1,
    'mail.mailers.pld2026.timeout' => 3,
]);
Mail::forgetMailers();

$e2 = app(Pld2026Email::class);
var_dump($e2->terverifikasiOts($p, 'uji@contoh.test'));
echo 'galat setelah gagal  : ' . var_export($e2->galatTerakhir(), true) . "\n";
echo 'ringkas              : ' . Pld2026Email::ringkasGalat($e2->galatTerakhir()) . "\n";

// 3. Objek berbeda tidak mewarisi galat objek sebelumnya.
$e3 = app(Pld2026Email::class);
echo 'instance baru bersih : ' . var_export($e3->galatTerakhir(), true) . "\n";
