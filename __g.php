<?php
require __DIR__ . "/vendor/autoload.php";
$app = require_once __DIR__ . "/bootstrap/app.php";
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\Pld2026KolektifBatch;
use App\Models\Pld2026Pendaftaran;
use App\Services\Pld2026KolektifPdf;

$b = Pld2026KolektifBatch::where("unit","UJIBAG2")->first();
$pendaftaran = Pld2026Pendaftaran::where("id_kolektif_batch",$b->id)->with("peserta")->get();
$peserta = $pendaftaran->map(fn($p) => [
  "nama" => (string) optional($p->peserta->first())->nama_lengkap,
  "bagian" => (string) optional($p->peserta->first())->bagian,
  "id_pendaftaran" => $p->id_pendaftaran,
  "tautan_tiket" => "https://x/tiket.png",
])->all();

$ringkas = ["kode_bayar"=>$b->kode_bayar,"unit"=>$b->unit,"kota"=>$b->kota,
  "email"=>$b->email,"no_hp"=>$b->no_hp,"jumlah"=>count($peserta),
  "total"=>(float)$b->total_tagihan,"kode_unik"=>(int)$b->kode_unik,
  "nominal_dibayar"=>(float)$b->total_tagihan,"tanggal"=>$b->created_at->toDateString()];

file_put_contents(__DIR__."/__pdf.pdf", Pld2026KolektifPdf::daftar($ringkas, $peserta));
echo "PDF dibuat" . PHP_EOL;
