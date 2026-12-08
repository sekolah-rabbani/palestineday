<?php
require __DIR__ . "/vendor/autoload.php";
$app = require_once __DIR__ . "/bootstrap/app.php";
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
use App\Services\Pld2026KolektifPdf;

$bagian = ["Produksi","Gudang","Marketing","Keuangan","SDM","IT"];
$peserta = [];
for ($i=1;$i<=600;$i++) {
  $id = "PLD26EXTSUHO20261110" . str_pad((string)$i,4,"0",STR_PAD_LEFT);
  $peserta[] = ["nama"=>"Peserta Nomor $i","bagian"=>$bagian[$i%6],"id_pendaftaran"=>$id,
    "tautan_tiket"=>"https://x/pendaftaran/{$id}/e@c.id/tiket.png"];
}
$ringkas = ["kode_bayar"=>"099","unit"=>"UJI600","kota"=>"Bandung","email"=>"e@c.id",
  "no_hp"=>"0812","jumlah"=>600,"total"=>(15000*600)+99,"kode_unik"=>99,
  "nominal_dibayar"=>(15000*600)+99,"tanggal"=>"2026-11-10"];

$t0=microtime(true);
$d = Pld2026KolektifPdf::daftar($ringkas,$peserta);
$t1=microtime(true);
$t = Pld2026KolektifPdf::tiket($ringkas,$peserta);
echo "daftar 600: " . round(strlen($d)/1024) . " KB, " . round($t1-$t0,2) . "s" . PHP_EOL;
echo "tiket  600: " . round(strlen($t)/1024) . " KB" . PHP_EOL;
file_put_contents(__DIR__."/__p600d.pdf", $d);
file_put_contents(__DIR__."/__p600t.pdf", $t);
