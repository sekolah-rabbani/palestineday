<?php
require __DIR__ . "/vendor/autoload.php";
$app = require_once __DIR__ . "/bootstrap/app.php";
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
use Barryvdh\DomPDF\Facade\Pdf;

$ringkas = ["kode_bayar"=>"057","unit"=>"DOPITEST","kota"=>"Bandung","email"=>"a@b.c",
  "no_hp"=>"0812","jumlah"=>451,"total"=>6765057,"kode_unik"=>57,"nominal_dibayar"=>6765057,"tanggal"=>"2026-11-11"];
$peserta = [];
for ($i=1;$i<=451;$i++) $peserta[] = ["nama"=>"Peserta Nomor $i","bagian"=>"Produksi",
  "id_pendaftaran"=>"PLD26EXTDOPITEST20261111".str_pad((string)$i,4,"0",STR_PAD_LEFT),"tautan_tiket"=>"https://x/y"];

$data = ["ringkas"=>$ringkas,"peserta"=>$peserta,"judul"=>"Uji","adaTiket"=>false,
  "petunjukBayar"=>true,"logo"=>null,"qris"=>null,"ttd"=>null,"kolom"=>[]];

// 1. default
$t0=microtime(true);
$pdf = Pdf::loadView("pld2026.pdf.kolektif-daftar",$data)->setPaper("a4","portrait")->output();
printf("default          : %6.2f MB, %.2f s\n", strlen($pdf)/1048576, microtime(true)-$t0);

// 2. font subsetting
$t0=microtime(true);
$p = Pdf::loadView("pld2026.pdf.kolektif-daftar",$data)->setPaper("a4","portrait");
$p->getDomPDF()->set_option("isFontSubsettingEnabled", true);
$pdf2 = $p->output();
printf("font subsetting  : %6.2f MB, %.2f s\n", strlen($pdf2)/1048576, microtime(true)-$t0);

// 3. subsetting + compress
$t0=microtime(true);
$p = Pdf::loadView("pld2026.pdf.kolektif-daftar",$data)->setPaper("a4","portrait");
$p->getDomPDF()->set_option("isFontSubsettingEnabled", true);
$p->getDomPDF()->set_option("isHtml5ParserEnabled", true);
$pdf3 = $p->output();
printf("subsetting ulang : %6.2f MB, %.2f s\n", strlen($pdf3)/1048576, microtime(true)-$t0);
