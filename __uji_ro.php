<?php
require __DIR__ . "/vendor/autoload.php";
$app = require_once __DIR__ . "/bootstrap/app.php";
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$ctrl = app(App\Http\Controllers\Pld2026KolektifTiketController::class);
$m = new ReflectionMethod($ctrl, "folderZip");
$m->setAccessible(true);

// Buat folder induk yang TIDAK bisa ditulisi (mode 0555)
$induk = storage_path("app/uji-readonly");
if (is_dir($induk)) { @chmod($induk, 0777); @rmdir($induk); }
mkdir($induk, 0555, true);
@chmod($induk, 0555);

echo "induk: $induk" . PHP_EOL;
echo "  writable: " . (is_writable($induk) ? "ya (tidak bisa diuji di Windows)" : "tidak") . PHP_EOL;

// Uji pastikanFolder pada folder yang tidak bisa dibuat
$pm = new ReflectionMethod($ctrl, "pastikanFolder");
$pm->setAccessible(true);
$tujuan = $induk . "/anak";
echo "pastikanFolder(anak): " . ($pm->invoke($ctrl, $tujuan) ? "true" : "false") . PHP_EOL;

@chmod($induk, 0777);
@rmdir($tujuan);
@rmdir($induk);
