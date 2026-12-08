<?php
require __DIR__ . "/vendor/autoload.php";
$app = require_once __DIR__ . "/bootstrap/app.php";
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

// Simulasi: SMTP gagal -> endpoint harus balas 422 dengan pesan asli
config(["pld2026.mail.mailer" => "smtp"]);
putenv("PLD2026_MAIL_HOST=host-tidak-ada.invalid");

$ctrl = app(App\Http\Controllers\Pld2026KolektifController::class);
$req = Illuminate\Http\Request::create("/api/pld2026/kolektif/email","POST",[
  "kode_bayar"=>"056","sent_by"=>"uji","ulangi"=>1,
]);
$res = $ctrl->email($req);
$body = json_decode($res->getContent(), true);
echo "HTTP: " . $res->getStatusCode() . " (harus 422, bukan 502)" . PHP_EOL;
echo "message: " . substr($body["message"] ?? "-", 0, 140) . PHP_EOL;
