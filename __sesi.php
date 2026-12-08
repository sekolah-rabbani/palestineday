<?php
require __DIR__ . "/vendor/autoload.php";
$app = require_once __DIR__ . "/bootstrap/app.php";
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Services\Pld2026KolektifOtp;
use App\Models\Pld2026KolektifSesi;

$email = "uji.fallback@contoh.test";
Pld2026KolektifSesi::where("email",$email)->delete();
$otp = app(Pld2026KolektifOtp::class);
$tok = $otp->buatSesi($email);
$name = "pld2026_kolektif";
$prefix = Illuminate\Cookie\CookieValuePrefix::create($name, app("encrypter")->getKey());
file_put_contents(__DIR__ . "/__ck.txt", app("encrypter")->encrypt($prefix . $tok, false));
echo "sesi siap" . PHP_EOL;
