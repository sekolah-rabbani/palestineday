<?php
require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

Illuminate\Support\Facades\Cache::forget(App\Services\Pld2026Statistik::CACHE_KEY);
config(['database.connections.mysql_secondary.port' => 1]);
Illuminate\Support\Facades\DB::purge('mysql_secondary');

$kernel = $app->make(Illuminate\Contracts\Http\Kernel::class);
$response = $kernel->handle(Illuminate\Http\Request::create('/pld2026', 'GET'));
$body = $response->getContent();
echo "HTTP (DB mati, cache kosong): ".$response->getStatusCode()."\n";
echo "BYTES: ".strlen($body)."\n";
echo strpos($body,'Statistik peserta dan donasi')!==false ? "Fallback statistik tampil OK\n" : "FALLBACK TIDAK TAMPIL\n";
echo (strpos($body,'Merajut Asa untuk Palestina')!==false && strpos($body,'DAFTAR SEKARANG')!==false && strpos($body,'Bantuan CS')!==false)
    ? "Konten utama utuh OK\n" : "KONTEN UTAMA RUSAK\n";
