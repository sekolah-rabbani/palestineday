<?php
require __DIR__ . '/vendor/autoload.php';
$app = require __DIR__ . '/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
config([
    'database.connections.mysql_secondary.host' => '10.66.66.1',
    'database.connections.mysql_secondary.database' => 'sekolah_db',
    'database.connections.mysql_secondary.username' => 'dnesur42',
    'database.connections.mysql_secondary.password' => '8RtiJ{77OtW,4V)jJr',
]);
Illuminate\Support\Facades\DB::purge('mysql_secondary');

use App\Models\Pld2026NotifUlangLog as L;
use Illuminate\Support\Carbon;

$hitung = function (Carbon $t) {
    return L::where('status','terkirim')->where('kanal','email')
        ->whereIn('jenis_notif', ['pendaftaran','terverifikasi'])
        ->where('created_at','>', $t->copy()->subDay())
        ->where('created_at','<=', $t)->count();
};

$now = Carbon::now();
$sekarang = $hitung($now);
echo "Terpakai dalam 24 jam terakhir : ", $sekarang, PHP_EOL;

foreach ([30, 60, 120, 180, 240, 300] as $mnt) {
    $t = $now->copy()->addMinutes($mnt);
    echo "  +{$mnt} mnt (", $t->format('d/m H:i'), ") bebas ≈ ", $sekarang - $hitung($t), PHP_EOL;
}

// Kapan bebas >= 10 dan >= 100 dan >= 300
foreach ([10, 100, 300] as $target) {
    for ($m = 5; $m <= 60*30; $m += 5) {
        $t = $now->copy()->addMinutes($m);
        if ($sekarang - $hitung($t) >= $target) {
            echo "Bebas >= {$target}: ", $t->format('d/m H:i'), PHP_EOL;
            break;
        }
    }
}
