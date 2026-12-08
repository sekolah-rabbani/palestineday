<?php
require __DIR__ . "/vendor/autoload.php";
$app = require_once __DIR__ . "/bootstrap/app.php";
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\Pld2026KolektifBatch;
use App\Models\Pld2026Pendaftaran;
use App\Services\Pld2026KolektifPdf;

$b = Pld2026KolektifBatch::where("kode_bayar","057")->first();
echo "batch {$b->kode_bayar} | peserta={$b->jumlah_peserta}" . PHP_EOL;

$t0 = microtime(true);
$pendaftaran = Pld2026Pendaftaran::where("id_kolektif_batch",$b->id)->with("peserta")->orderBy("id_pendaftaran")->get();
echo "query: " . round((microtime(true)-$t0)*1000) . " ms, " . $pendaftaran->count() . " baris" . PHP_EOL;

$peserta = $pendaftaran->map(fn($p) => [
  "nama" => (string) optional($p->peserta->first())->nama_lengkap,
  "bagian" => (string) optional($p->peserta->first())->bagian,
  "id_pendaftaran" => $p->id_pendaftaran,
  "tautan_tiket" => route("pld2026.tiket.gambar", ["idPendaftaran"=>$p->id_pendaftaran,"email"=>$p->email]),
])->all();

$ringkas = ["kode_bayar"=>$b->kode_bayar,"unit"=>$b->unit,"kota"=>$b->kota,"email"=>$b->email,
  "no_hp"=>$b->no_hp,"jumlah"=>count($peserta),"total"=>(float)$b->total_tagihan,
  "kode_unik"=>(int)$b->kode_unik,"nominal_dibayar"=>(float)$b->total_tagihan,
  "tanggal"=>$b->created_at->toDateString()];

$m0 = memory_get_peak_usage(true);
$t0 = microtime(true);
$pdf = Pld2026KolektifPdf::tiket($ringkas, $peserta);
$t1 = microtime(true);

echo "PDF " . count($peserta) . " baris: " . ($pdf ? round(strlen($pdf)/1048576,2) . " MB" : "GAGAL") . " dalam " . round($t1-$t0,2) . "s" . PHP_EOL;
echo "PEAK MEMORY: " . round(memory_get_peak_usage(true)/1048576,1) . " MB (limit " . ini_get("memory_limit") . ")" . PHP_EOL;
