<?php
require __DIR__ . "/vendor/autoload.php";
$app = require_once __DIR__ . "/bootstrap/app.php";
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Services\Pld2026KolektifPdf;

$qris = Pld2026KolektifPdf::gambarQris();
echo "QRIS bytes: " . ($qris !== null ? strlen($qris) . " (" . round(strlen($qris)/1024) . " KB)" : "TIDAK ADA") . PHP_EOL;

// render dengan message tiruan yang punya embedData
$ringkas = ["kode_bayar"=>"056","unit"=>"SUHO","kota"=>"Bandung","email"=>"suho@rabbani.sch.id",
  "no_hp"=>"081200000009","jumlah"=>600,"total"=>9000056,"kode_unik"=>56];
$untukEmail = [];
for ($i=1; $i<=15; $i++) {
  $untukEmail[] = ["nama"=>"Peserta $i","id_pendaftaran"=>"PLD26EXTSUHO20261110".str_pad((string)$i,4,"0",STR_PAD_LEFT)];
}

$palsu = new class {
    public function embedData($data, $nama = null, $mime = null) { return "cid:qris-uji"; }
};

$html = view("pld2026.emails.kolektif-daftar", [
  "ringkas" => $ringkas, "peserta" => $untukEmail, "jumlahTotal" => 600,
  "tautanTiket" => "https://x/kolektif",
  "rupiah" => fn($n) => "Rp " . number_format((float)$n, 0, ",", "."),
  "qris" => $qris,
  "message" => $palsu,
  "waPanitia" => "6285117795472", "nomorPanitia" => "085117795472",
  "alamatSekretariat" => "x", "hariH" => [],
])->render();

file_put_contents(__DIR__ . "/__email600.html", $html);
echo "badan email = " . round(strlen($html)/1024,1) . " KB" . PHP_EOL;
echo "baris peserta = " . substr_count($html, "PLD26EXTSUHO") . PHP_EOL;
echo "QRIS img = " . (strpos($html,"cid:qris-uji")!==false ? "ya":"tidak") . PHP_EOL;
echo "Cara Pembayaran = " . (strpos($html,"Cara Pembayaran")!==false ? "ya":"tidak") . PHP_EOL;
echo "peserta lainnya = " . (strpos($html,"peserta lainnya")!==false ? "ya":"tidak") . PHP_EOL;
echo "total Rp 9.000.056 = " . (strpos($html,"9.000.056")!==false ? "ya":"tidak") . PHP_EOL;
