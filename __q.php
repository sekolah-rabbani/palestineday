<?php
require __DIR__ . "/vendor/autoload.php";
$app = require_once __DIR__ . "/bootstrap/app.php";
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
use App\Services\Pld2026KolektifPdf;
use Barryvdh\DomPDF\Facade\Pdf;

function dataUri($rel) {
    $p = public_path($rel);
    if (!is_file($p)) return null;
    $i = @getimagesize($p);
    return "data:" . ($i["mime"] ?? "image/png") . ";base64," . base64_encode(file_get_contents($p));
}

$ringkas = ["kode_bayar"=>"057","unit"=>"DOPITEST","kota"=>"Bandung","email"=>"a@b.c",
  "no_hp"=>"0812","jumlah"=>10,"total"=>150057,"kode_unik"=>57,"nominal_dibayar"=>150057,"tanggal"=>"2026-11-11"];
$peserta = [];
for ($i=1;$i<=10;$i++) $peserta[] = ["nama"=>"Peserta $i","bagian"=>"Produksi",
  "id_pendaftaran"=>"PLD26EXTDOPITEST20261111".str_pad((string)$i,4,"0",STR_PAD_LEFT),"tautan_tiket"=>"https://x/y"];

$logo = dataUri("assets/images/pld2026/logo_all.png");
$qris = Pld2026KolektifPdf::gambarQris();
echo "ukuran sumber: logo=" . round(strlen($logo)/1024) . " KB, qris=" . round(strlen($qris)/1024) . " KB" . PHP_EOL;

foreach ([["logo"=>null,"qris"=>null,"label"=>"tanpa gambar"],
          ["logo"=>$logo,"qris"=>null,"label"=>"logo saja"],
          ["logo"=>null,"qris"=>$qris,"label"=>"QRIS saja"],
          ["logo"=>$logo,"qris"=>$qris,"label"=>"logo+QRIS"]] as $v) {
    $t0=microtime(true);
    $pdf = Pdf::loadView("pld2026.pdf.kolektif-daftar", [
      "ringkas"=>$ringkas,"peserta"=>$peserta,"judul"=>"Uji","adaTiket"=>false,
      "petunjukBayar"=>true,"logo"=>$v["logo"],"qris"=>$v["qris"],"ttd"=>null,"kolom"=>[],
    ])->setPaper("a4","portrait")->output();
    printf("%-14s : %6.2f MB, %.2f s\n", $v["label"], strlen($pdf)/1048576, microtime(true)-$t0);
}
