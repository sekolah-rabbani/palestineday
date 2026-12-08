<?php
require __DIR__ . "/vendor/autoload.php";
$app = require_once __DIR__ . "/bootstrap/app.php";
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$ctrl = app(App\Http\Controllers\Pld2026KolektifTiketController::class);
$m = new ReflectionMethod($ctrl, "folderZip");
$m->setAccessible(true);

echo "storage/app writable: " . (is_writable(storage_path("app")) ? "ya" : "TIDAK") . PHP_EOL;
echo "sys_get_temp_dir: " . sys_get_temp_dir() . PHP_EOL;
echo "temp writable: " . (is_writable(sys_get_temp_dir()) ? "ya" : "TIDAK") . PHP_EOL;

$folder = $m->invoke($ctrl, "uji" . bin2hex(random_bytes(4)));
echo "folder dipilih: $folder" . PHP_EOL;
echo "  ada: " . (is_dir($folder) ? "ya" : "tidak") . PHP_EOL;
echo "  writable: " . (is_writable($folder) ? "ya" : "tidak") . PHP_EOL;

// uji tulis
$ok = @file_put_contents($folder . "/uji.txt", "tes");
echo "  tulis berkas: " . ($ok !== false ? "berhasil" : "GAGAL") . PHP_EOL;
@unlink($folder . "/uji.txt");
@rmdir($folder);
