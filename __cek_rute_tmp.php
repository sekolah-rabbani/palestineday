<?php
require __DIR__ . '/vendor/autoload.php';
$app = require_once __DIR__ . '/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
$kernel = $app->make(Illuminate\Contracts\Http\Kernel::class);

$rute = [
  '/pld2026', '/pld2026/pendaftaran', '/pld2026/histori',
  '/pld2026/akses/token-palsu', '/pld2025',
];
$gagal = 0;
foreach ($rute as $u) {
    try {
        $r = $kernel->handle(Illuminate\Http\Request::create($u, 'GET'));
        $kode = $r->getStatusCode();
        $ok = in_array($kode, [200, 302], true);
        printf("%-32s %s %s\n", $u, $kode, $ok ? 'OK' : 'GAGAL');
        if (!$ok) $gagal++;
    } catch (\Throwable $e) {
        printf("%-32s EXCEPTION %s\n", $u, $e->getMessage());
        $gagal++;
    }
}
echo $gagal ? "\n$gagal gagal\n" : "\nsemua rute wajar\n";
