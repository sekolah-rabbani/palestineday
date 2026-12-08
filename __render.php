<?php
require __DIR__ . "/vendor/autoload.php";
$app = require_once __DIR__ . "/bootstrap/app.php";
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

// data tiruan
$daftar = collect();
for ($i = 1; $i <= 6; $i++) {
    $p = new App\Models\Pld2026Pendaftaran();
    $p->id_pendaftaran = "PLD26EXTSUHO20261110" . str_pad((string)$i, 4, "0", STR_PAD_LEFT);
    $p->nama_tampil = "Peserta Contoh Nomor $i Dengan Nama Panjang Sekali";
    $daftar->push($p);
}

$html = view("pld2026.kolektif-tiket", [
    "email" => "suho@rabbani.sch.id",
    "daftar" => $daftar,
    "ringkas" => ["batch"=>1,"unit"=>"SUHO","kota"=>"Bandung","peserta"=>12,"tiket"=>6,"status"=>"terverifikasi"],
    "cari" => "",
])->render();

echo "panjang html: " . round(strlen($html)/1024,1) . " KB" . PHP_EOL;
foreach ([
  "main-container koletif-lebar" => "wadah dilebarkan",
  "koletif-bungkus" => "bungkus responsif",
  "koletif-grid" => "grid ringkasan",
  "koletif-daftar" => "grid daftar tiket",
  "koletif-item" => "kartu tiket",
  "max-width: 1400px" => "batas lebar 1400",
  "auto-fit" => "grid dinamis",
  "formCari" => "form cari",
] as $t => $label) {
    echo "  $label: " . (strpos($html, $t) !== false ? "ada" : "TIDAK") . PHP_EOL;
}
file_put_contents(__DIR__ . "/__tiket.html", $html);
