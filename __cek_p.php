<?php
require __DIR__ . '/vendor/autoload.php';
$app = require __DIR__ . '/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
$k = $app->make(Illuminate\Contracts\Http\Kernel::class);
$h = $k->handle(Illuminate\Http\Request::create('/pld2026','GET'))->getContent();
preg_match('/Berapa biaya pendaftarannya\?.*?<\/div>/s', $h, $m);
echo "--- cuplikan biaya ---\n" . preg_replace('/\s+/', ' ', $m[0] ?? '(tidak ketemu)') . "\n";
$p = strpos($h, 'id="modal-faq"');
echo "\n--- 120 char sebelum modal ---\n" . json_encode(substr($h, $p-120, 120)) . "\n";
