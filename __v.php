<?php
require __DIR__ . "/vendor/autoload.php";
$app = require_once __DIR__ . "/bootstrap/app.php";
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
use App\Services\Pld2026KolektifPdf;

$ringkas = ["kode_bayar"=>"057","unit"=>"DOPITEST","kota"=>"Bandung","email"=>"a@b.c",
  "no_hp"=>"0812","jumlah"=>451,"total"=>6765057,"kode_unik"=>57,"nominal_dibayar"=>6765057,"tanggal"=>"2026-11-11"];
$peserta = [];
for ($i=1;$i<=451;$i++) $peserta[] = ["nama"=>"Peserta Nomor $i","bagian"=>"Produksi",
  "id_pendaftaran"=>"PLD26EXTDOPITEST20261111".str_pad((string)$i,4,"0",STR_PAD_LEFT),"tautan_tiket"=>"https://x/y"];

$t0=microtime(true); $d = Pld2026KolektifPdf::daftar($ringkas,$peserta); $t1=microtime(true);
$t0b=microtime(true); $t = Pld2026KolektifPdf::tiket($ringkas,$peserta); $t2=microtime(true);
printf("daftar 451: %6.2f MB, %.1f s\n", strlen($d)/1048576, $t1-$t0);
printf("tiket  451: %6.2f MB, %.1f s\n", strlen($t)/1048576, $t2-$t0b);
echo "sebelumnya : 1,80 MB / 2,5 s" . PHP_EOL;
