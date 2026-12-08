<?php
require __DIR__ . "/vendor/autoload.php";
$app = require_once __DIR__ . "/bootstrap/app.php";
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$ctrl = app(App\Http\Controllers\Pld2026KolektifTiketController::class);
$m = new ReflectionMethod($ctrl, "folderZip"); $m->setAccessible(true);

echo "storage/app/kolektif-zip writable: " . (is_writable(storage_path("app/kolektif-zip")) ? "ya" : "TIDAK") . PHP_EOL;

$token = "prod" . bin2hex(random_bytes(4));
$folder = $m->invoke($ctrl, $token);
echo "folder dipilih: $folder" . PHP_EOL;
echo "  pakai TEMP: " . (strpos($folder, sys_get_temp_dir()) === 0 ? "YA (fallback bekerja)" : "TIDAK") . PHP_EOL;
echo "  writable: " . (is_writable($folder) ? "ya" : "tidak") . PHP_EOL;
$ok = @file_put_contents($folder . "/daftar.json", '{"email":"uji"}');
echo "  tulis daftar.json: " . ($ok !== false ? "BERHASIL" : "GAGAL") . PHP_EOL;
@unlink($folder . "/daftar.json"); @rmdir($folder);
