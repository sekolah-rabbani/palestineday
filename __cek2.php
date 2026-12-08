<?php
require __DIR__ . '/vendor/autoload.php';
$app = require_once __DIR__ . '/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

echo 'cache store: ' . config('cache.default') . PHP_EOL;
echo 'api url: ' . config('pld2026.karyawan_api.url') . PHP_EOL;
echo 'token set: ' . (config('pld2026.karyawan_api.token') ? 'ya' : 'tidak') . PHP_EOL;

Cache::flush();
Http::fake(['*' => Http::response(['data' => ['unit_id' => 'AAA']], 200)]);
$r = Http::get('https://contoh.test/x');
echo 'fake body: ' . $r->body() . PHP_EOL;

Cache::put('uji.kunci', 'pertama', 60);
echo 'cache baca: ' . var_export(Cache::get('uji.kunci'), true) . PHP_EOL;
Cache::flush();
echo 'setelah flush: ' . var_export(Cache::get('uji.kunci'), true) . PHP_EOL;
