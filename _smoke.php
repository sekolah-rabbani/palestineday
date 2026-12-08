<?php
require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
$kernel = $app->make(Illuminate\Contracts\Http\Kernel::class);
foreach (['/pld2026', '/pld2026/pendaftaran', '/pld2026/cek'] as $url) {
    $r = $kernel->handle(Illuminate\Http\Request::create($url, 'GET'));
    printf("%-24s %d\n", $url, $r->getStatusCode());
}
