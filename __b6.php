<?php
require __DIR__ . "/vendor/autoload.php";
$app = require_once __DIR__ . "/bootstrap/app.php";
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
use App\Services\Pld2026KolektifPdf;

$nama = ["Ahmad Fauzi","Siti Aminah","Muhammad Rizki Pratama","Nurul Hidayah",
    "Dimas Aditya Nugraha","Rina Marlina","Fajar Ramadhan","Dewi Lestari",
    "Hendra Gunawan","Ayu Puspita Sari","Bayu Setiawan","Fitri Handayani"];
$peserta = [];
foreach ($nama as $i => $n) {
    $id = "PLD26EXTSUHO20261110" . str_pad((string)($i+1), 4, "0", STR_PAD_LEFT);
    $peserta[] = ["nama"=>$n,"id_pendaftaran"=>$id,
      "tautan_tiket"=>"https://palestineday.sedekahrecehan.id/pendaftaran/{$id}/suho@rabbani.sch.id/tiket.png"];
}
$ringkas = ["kode_bayar"=>"056","unit"=>"SUHO","kota"=>"Bandung","email"=>"suho@rabbani.sch.id",
  "no_hp"=>"0812-3456-7890","jumlah"=>count($peserta),"total"=>(15000*count($peserta))+56,
  "kode_unik"=>56,"nominal_dibayar"=>(15000*count($peserta))+56,"tanggal"=>"2026-11-10"];

$d = Pld2026KolektifPdf::daftar($ringkas, $peserta);
$t = Pld2026KolektifPdf::tiket($ringkas, $peserta);
echo "daftar: " . ($d ? round(strlen($d)/1024)." KB" : "GAGAL") . PHP_EOL;
echo "tiket : " . ($t ? round(strlen($t)/1024)." KB" : "GAGAL") . PHP_EOL;
if ($d) file_put_contents(__DIR__."/_contoh/1-daftar-pendaftar-kolektif.pdf", $d);
if ($t) file_put_contents(__DIR__."/_contoh/2-daftar-tiket-kolektif.pdf", $t);
