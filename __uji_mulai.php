<?php
require __DIR__ . "/vendor/autoload.php";
$app = require_once __DIR__ . "/bootstrap/app.php";
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Services\Pld2026KolektifOtp;
use App\Models\Pld2026KolektifSesi;

$email = "uji.fallback@contoh.test";
$otp = app(Pld2026KolektifOtp::class);
Pld2026KolektifSesi::where("email",$email)->delete();
$tok = $otp->buatSesi($email);

$ctrl = app(App\Http\Controllers\Pld2026KolektifTiketController::class);

// Panggil zipMulai langsung
$req = Illuminate\Http\Request::create("/kolektif/zip/mulai", "POST");
$req->cookies->set("pld2026_kolektif", $tok);

$res = $ctrl->zipMulai($req);
$body = json_decode($res->getContent(), true);
echo "zipMulai: HTTP " . $res->getStatusCode() . PHP_EOL;
echo "  respons: " . json_encode($body) . PHP_EOL;

if (!empty($body["token"])) {
    // cek di mana foldernya
    $m = new ReflectionMethod($ctrl, "folderZip"); $m->setAccessible(true);
    $folder = $m->invoke($ctrl, $body["token"]);
    echo "  folder: $folder" . PHP_EOL;
    echo "  pakai TEMP: " . (strpos($folder, sys_get_temp_dir()) === 0 ? "YA (fallback)" : "tidak") . PHP_EOL;
    echo "  daftar.json ada: " . (is_file($folder."/daftar.json") ? "ya" : "TIDAK") . PHP_EOL;
    echo "  keadaan.json ada: " . (is_file($folder."/keadaan.json") ? "ya" : "TIDAK") . PHP_EOL;
}
Pld2026KolektifSesi::where("email",$email)->delete();
