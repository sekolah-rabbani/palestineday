<?php
require __DIR__ . "/vendor/autoload.php";
$app = require_once __DIR__ . "/bootstrap/app.php";
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Services\Pld2026KolektifOtp;
use App\Models\Pld2026KolektifSesi;

$email = "idlofizahirrajaba@gmail.com";
$otp = app(Pld2026KolektifOtp::class);
Pld2026KolektifSesi::where("email",$email)->delete();
$tok = $otp->buatSesi($email);

$ctrl = app(App\Http\Controllers\Pld2026KolektifTiketController::class);
$req = Illuminate\Http\Request::create("/kolektif/zip/mulai", "POST");
$req->cookies->set("pld2026_kolektif", $tok);
$res = $ctrl->zipMulai($req);
$body = json_decode($res->getContent(), true);

echo "zipMulai: HTTP " . $res->getStatusCode() . PHP_EOL;
echo "  " . json_encode($body) . PHP_EOL;

if (!empty($body["token"])) {
    $m = new ReflectionMethod($ctrl, "folderZip"); $m->setAccessible(true);
    $folder = $m->invoke($ctrl, $body["token"]);
    echo "  folder : $folder" . PHP_EOL;
    echo "  TEMP   : " . (strpos($folder, sys_get_temp_dir()) === 0 ? "YA (fallback bekerja)" : "tidak") . PHP_EOL;
    echo "  daftar : " . (is_file($folder."/daftar.json") ? "ada" : "TIDAK") . PHP_EOL;
    echo "  keadaan: " . (is_file($folder."/keadaan.json") ? "ada" : "TIDAK") . PHP_EOL;

    // lanjut 1 putaran
    $req2 = Illuminate\Http\Request::create("/kolektif/zip/lanjut", "POST", ["token" => $body["token"]]);
    $req2->cookies->set("pld2026_kolektif", $tok);
    $res2 = $ctrl->zipLanjut($req2);
    echo "zipLanjut: HTTP " . $res2->getStatusCode() . " -> " . $res2->getContent() . PHP_EOL;

    // unduh
    $req3 = Illuminate\Http\Request::create("/kolektif/zip/unduh/".$body["token"], "GET");
    $req3->cookies->set("pld2026_kolektif", $tok);
    $res3 = $ctrl->zipUnduh($req3, $body["token"]);
    echo "zipUnduh: " . get_class($res3) . PHP_EOL;
}
Pld2026KolektifSesi::where("email",$email)->delete();
