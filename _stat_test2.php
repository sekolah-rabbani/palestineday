<?php
require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

// 1. Hangatkan cache dengan DB sehat
Cache::forget(App\Services\Pld2026Statistik::CACHE_KEY);
$s = $app->make(App\Services\Pld2026Statistik::class);
echo "1) DB sehat          : "; var_export($s->landingPage()['lengkap']); echo "\n";

// 2. Paksa koneksi sekunder ke port mati, cache MASIH hangat
config(['database.connections.mysql_secondary.port' => 1]);
DB::purge('mysql_secondary');
echo "2) DB mati + cache ada: "; var_export($s->landingPage() !== null); echo " (harus true)\n";

// 3. DB mati DAN cache kosong -> harus null, bukan exception
Cache::forget(App\Services\Pld2026Statistik::CACHE_KEY);
try {
    $hasil = $s->landingPage();
    echo "3) DB mati + cache kosong: "; var_export($hasil); echo " (harus NULL, tanpa exception)\n";
} catch (\Throwable $e) {
    echo "3) GAGAL - exception lolos: ".get_class($e).": ".$e->getMessage()."\n";
}
