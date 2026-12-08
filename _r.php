<?php
require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
$k = $app->make(Illuminate\Contracts\Http\Kernel::class);
$c = $app->make('blade.compiler');
$n=0; foreach (glob('resources/views/pld2026/**/*.blade.php') as $f) { $c->compileString(file_get_contents($f)); $n++; }
foreach (glob('resources/views/pld2026/*.blade.php') as $f) { $c->compileString(file_get_contents($f)); $n++; }
echo "  semua blade lolos compile: $n file\n";
foreach (['/pld2026','/pld2026/histori','/pld2026/pendaftaran'] as $u) {
  printf("  %-22s HTTP %d\n", $u, $k->handle(Illuminate\Http\Request::create($u,'GET'))->getStatusCode());
}
echo "  /pld2026/cek (lama)    HTTP ".$k->handle(Illuminate\Http\Request::create('/pld2026/cek','GET'))->getStatusCode()."\n";
