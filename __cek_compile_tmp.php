<?php
require __DIR__ . '/vendor/autoload.php';
$app = require_once __DIR__ . '/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$compiler = $app['blade.compiler'];
$gagal = 0;
$akar = str_replace('\\', '/', __DIR__ . '/resources/views/');

$iterator = new RecursiveIteratorIterator(
    new RecursiveDirectoryIterator(__DIR__ . '/resources/views/pld2026')
);

foreach ($iterator as $f) {
    if (!$f->isFile() || $f->getExtension() !== 'php') {
        continue;
    }

    $path = str_replace('\\', '/', $f->getPathname());
    $rel = str_replace($akar, '', $path);

    try {
        $compiler->compileString(file_get_contents($path));
        echo "  ok     {$rel}\n";
    } catch (\Throwable $e) {
        $gagal++;
        echo "  GAGAL  {$rel} : " . $e->getMessage() . "\n";
    }
}

echo $gagal === 0 ? "\nSEMUA BLADE LOLOS KOMPILASI\n" : "\n{$gagal} BLADE GAGAL\n";
exit($gagal === 0 ? 0 : 1);
