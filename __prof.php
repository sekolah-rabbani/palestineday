<?php
require __DIR__ . "/vendor/autoload.php";
$app = require_once __DIR__ . "/bootstrap/app.php";
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\Pld2026KolektifBatch;
use App\Models\Pld2026Pendaftaran;
use App\Services\Pld2026KolektifPdf;
use App\Services\Pld2026Email;

$b = Pld2026KolektifBatch::where("kode_bayar","057")->first();

$t0 = microtime(true);
$pendaftaran = Pld2026Pendaftaran::where("id_kolektif_batch",$b->id)->with("peserta")->orderBy("id_pendaftaran")->get();
$tQ = microtime(true)-$t0;

$peserta = $pendaftaran->map(fn($p) => [
  "nama" => (string) optional($p->peserta->first())->nama_lengkap,
  "bagian" => (string) optional($p->peserta->first())->bagian,
  "id_pendaftaran" => $p->id_pendaftaran,
  "tautan_tiket" => "https://x/tiket.png",
])->all();
$ringkas = ["kode_bayar"=>$b->kode_bayar,"unit"=>$b->unit,"kota"=>$b->kota,"email"=>$b->email,
  "no_hp"=>$b->no_hp,"jumlah"=>count($peserta),"total"=>(float)$b->total_tagihan,
  "kode_unik"=>(int)$b->kode_unik,"nominal_dibayar"=>(float)$b->total_tagihan,
  "tanggal"=>$b->created_at->toDateString()];

$t0 = microtime(true);
$pdf = Pld2026KolektifPdf::daftar($ringkas, $peserta);
$tPdf = microtime(true)-$t0;

$t0 = microtime(true);
$html = view("pld2026.emails.kolektif-daftar", [
  "ringkas"=>$ringkas,"peserta"=>array_slice($peserta,0,15),"jumlahTotal"=>count($peserta),
  "tautanTiket"=>route("pld2026.kolektif.index"),"qris"=>Pld2026KolektifPdf::gambarQris(),
  "message"=>new class { public function embedData($d,$n=null,$m=null){ return "cid:q"; } },
  "waPanitia"=>"6285117795472","nomorPanitia"=>"085117795472","alamatSekretariat"=>"x","hariH"=>[],
])->render();
$tHtml = microtime(true)-$t0;

printf("query DB   : %.1f s\n", $tQ);
printf("PDF %d br : %.1f s (%s MB)\n", count($peserta), $tPdf, round(strlen($pdf)/1048576,2));
printf("render body: %.2f s (%d KB)\n", $tHtml, round(strlen($html)/1024));
echo "TOTAL sebelum SMTP: " . round($tQ+$tPdf+$tHtml,1) . " s" . PHP_EOL;
echo "-> sisa waktu untuk SMTP upload " . round(strlen($pdf)/1048576,2) . " MB attachment" . PHP_EOL;
