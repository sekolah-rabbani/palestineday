<?php
require __DIR__ . '/vendor/autoload.php';
$app = require __DIR__ . '/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
$kernel = $app->make(Illuminate\Contracts\Http\Kernel::class);
$html = $kernel->handle(Illuminate\Http\Request::create('/pld2026','GET'))->getContent();
echo "=== <head> ===\n";
echo substr($html, 0, strpos($html, '<style>')) . "\n";
$p = strpos($html, '</style>');
echo substr($html, $p+8, 420) . "\n";
echo "\n=== subjudul header ===\n";
preg_match('/<span class="sub">([^<]*)<\/span>/', $html, $m);
echo 'sub = ' . ($m[1] ?? 'TIDAK ADA') . "\n";
echo "\n=== awal @section konten ===\n";
$k = strpos($html, '<div class="main-container">');
echo substr($html, $k, 400) . "\n";
echo "\n=== sekitar bilah mikro ===\n";
$k = strpos($html, 'bilah-mikro');
echo substr($html, $k-60, 380) . "\n";
