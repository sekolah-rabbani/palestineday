<?php
require __DIR__ . "/vendor/autoload.php";
$app = require_once __DIR__ . "/bootstrap/app.php";
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
use App\Services\Pld2026KolektifPdf;

$ringkas = ["kode_bayar"=>"057","unit"=>"DOPITEST","kota"=>"Bandung","email"=>"a@b.c",
  "no_hp"=>"0812","jumlah"=>451,"total"=>6765057,"kode_unik"=>57,
  "nominal_dibayar"=>6765057,"tanggal"=>"2026-11-11"];

foreach ([10, 100, 451] as $n) {
    $peserta = [];
    for ($i=1;$i<=$n;$i++) $peserta[] = ["nama"=>"Peserta Nomor $i","bagian"=>"Produksi",
      "id_pendaftaran"=>"PLD26EXTDOPITEST20261111".str_pad((string)$i,4,"0",STR_PAD_LEFT),
      "tautan_tiket"=>"https://x/y"];
    $t0=microtime(true); $pdf = Pld2026KolektifPdf::daftar($ringkas,$peserta); $t=microtime(true)-$t0;
    printf("%4d baris: %6.2f MB, %.1f s\n", $n, strlen($pdf)/1048576, $t);
}
