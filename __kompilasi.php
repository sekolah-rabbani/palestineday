<?php
require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
$c = app('blade.compiler');
$lines = explode("\n", file_get_contents(__DIR__.'/resources/views/pld2026/pendaftaran-ots.blade.php'));
$src = implode("\n", array_slice($lines, 0, 297));

echo "sebelum: {{-- = ", substr_count($src, '{{--'), "\n";
$ref = new ReflectionMethod($c, 'compileComments');
$ref->setAccessible(true);
$sesudah = $ref->invoke($c, $src);
echo "sesudah compileComments: {{-- = ", substr_count($sesudah, '{{--'), "\n";

// Cari sisa {{-- yang tidak terhapus
$pos = 0;
while (($pos = strpos($sesudah, '{{--', $pos)) !== false) {
    echo "--- sisa pada offset $pos:\n", substr($sesudah, max(0,$pos-90), 200), "\n";
    $pos += 4;
    break;
}
