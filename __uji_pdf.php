<?php
require __DIR__ . "/vendor/autoload.php";
$app = require_once __DIR__ . "/bootstrap/app.php";
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Services\Pld2026KolektifPdf;

$ringkas = [
  "kode_bayar" => "056", "unit" => "SUHO", "kota" => "Bandung",
  "email" => "suho@rabbani.sch.id", "no_hp" => "081200000009",
  "jumlah" => 2, "total" => 30056, "kode_unik" => 56,
];
$peserta = [
  ["nama" => "Ahmad Fauzi", "id_pendaftaran" => "PLD26EXTSUHO202611100001",
   "tautan_tiket" => "https://palestineday.sedekahrecehan.id/pendaftaran/PLD26EXTSUHO202611100001/suho@rabbani.sch.id/tiket.png"],
  ["nama" => "Siti Aminah", "id_pendaftaran" => "PLD26EXTSUHO202611100002",
   "tautan_tiket" => "https://palestineday.sedekahrecehan.id/pendaftaran/PLD26EXTSUHO202611100002/suho@rabbani.sch.id/tiket.png"],
];

$t0 = microtime(true);
$pdf = Pld2026KolektifPdf::daftar($ringkas, $peserta);
echo "PDF DAFTAR: " . ($pdf ? strlen($pdf) . " bytes" : "GAGAL") . " (" . round((microtime(true)-$t0),2) . "s)" . PHP_EOL;
if ($pdf) file_put_contents(__DIR__ . "/__pdf_daftar.pdf", $pdf);

$t0 = microtime(true);
$pdf2 = Pld2026KolektifPdf::tiket($ringkas + ["nominal_dibayar" => 30056], $peserta);
echo "PDF TIKET: " . ($pdf2 ? strlen($pdf2) . " bytes" : "GAGAL") . " (" . round((microtime(true)-$t0),2) . "s)" . PHP_EOL;
if ($pdf2) file_put_contents(__DIR__ . "/__pdf_tiket.pdf", $pdf2);
echo "PEAK: " . round(memory_get_peak_usage(true)/1048576) . " MB" . PHP_EOL;
