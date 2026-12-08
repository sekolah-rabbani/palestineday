<?php
require __DIR__ . "/vendor/autoload.php";
$app = require_once __DIR__ . "/bootstrap/app.php";
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

// Simulasi production: buat FILE bernama "kolektif-zip" supaya mkdir gagal
$induk = storage_path("app/kolektif-zip");
if (is_dir($induk)) { @rmdir($induk); }
$sudahAda = file_exists($induk);
if (!$sudahAda) { file_put_contents($induk, "penghalang"); }
echo "penghalang dibuat: " . (file_exists($induk) && !is_dir($induk) ? "ya" : "tidak") . PHP_EOL;

$ctrl = app(App\Http\Controllers\Pld2026KolektifTiketController::class);
$m = new ReflectionMethod($ctrl, "folderZip");
$m->setAccessible(true);
$token = "prod" . bin2hex(random_bytes(4));
$folder = $m->invoke($ctrl, $token);

echo "folder dipilih: $folder" . PHP_EOL;
echo "  pakai cadangan (temp): " . (strpos($folder, sys_get_temp_dir()) === 0 ? "YA" : "TIDAK") . PHP_EOL;
echo "  ada: " . (is_dir($folder) ? "ya" : "tidak") . PHP_EOL;
echo "  writable: " . (is_writable($folder) ? "ya" : "tidak") . PHP_EOL;
$ok = @file_put_contents($folder . "/uji.txt", "tes");
echo "  tulis: " . ($ok !== false ? "berhasil" : "GAGAL") . PHP_EOL;

// bersihkan
@unlink($folder . "/uji.txt"); @rmdir($folder);
@unlink($induk);
echo "dibersihkan" . PHP_EOL;
