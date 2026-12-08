<?php
require __DIR__ . "/vendor/autoload.php";
$app = require_once __DIR__ . "/bootstrap/app.php";
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\Pld2026KolektifBatch;
use App\Models\Pld2026Pendaftaran;
use App\Services\Pld2026KolektifPdf;
use App\Services\Pld2026Email;

$b = Pld2026KolektifBatch::where("kode_bayar","057")->first();
$pendaftaran = Pld2026Pendaftaran::where("id_kolektif_batch",$b->id)->with("peserta")->orderBy("id_pendaftaran")->get();
$peserta = $pendaftaran->map(fn($p) => [
  "nama" => (string) optional($p->peserta->first())->nama_lengkap,
  "bagian" => (string) optional($p->peserta->first())->bagian,
  "id_pendaftaran" => $p->id_pendaftaran,
  "tautan_tiket" => "https://x/tiket.png"])->all();
$ringkas = ["kode_bayar"=>$b->kode_bayar,"unit"=>$b->unit,"kota"=>$b->kota,"email"=>$b->email,
  "no_hp"=>$b->no_hp,"jumlah"=>count($peserta),"total"=>(float)$b->total_tagihan,
  "kode_unik"=>(int)$b->kode_unik,"nominal_dibayar"=>(float)$b->total_tagihan,
  "tanggal"=>$b->created_at->toDateString()];

$t0=microtime(true);
$pdf = Pld2026KolektifPdf::daftar($ringkas,$peserta);
$tPdf = microtime(true)-$t0;

echo "PDF: " . round(strlen($pdf)/1048576,2) . " MB, " . round($tPdf,1) . " s" . PHP_EOL;
echo "SMTP timeout di config: " . var_export(config("pld2026.mail.timeout"), true) . PHP_EOL;

$e = app(Pld2026Email::class);
$t0 = microtime(true);
$ok = $e->kolektifBaru($ringkas, $peserta, "uji-waktu@contoh.test", array_slice($peserta,0,15));
$tMail = microtime(true)-$t0;
echo "SMTP kirim: " . ($ok ? "berhasil" : "gagal: " . $e->galatTerakhir()) . " dalam " . round($tMail,1) . " s" . PHP_EOL;
echo "TOTAL: " . round($tPdf+$tMail,1) . " s" . PHP_EOL;
