<?php
require __DIR__ . '/vendor/autoload.php';
$app = require_once __DIR__ . '/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
$kernel = $app->make(Illuminate\Contracts\Http\Kernel::class);

$row = App\Models\Pld2026Pendaftaran::with('peserta')->first();
$req = Illuminate\Http\Request::create('/pld2026/pendaftaran/' . $row->id_pendaftaran . '/' . $row->email, 'GET');
$html = (string) $kernel->handle($req)->getContent();

echo "status baris : {$row->status_bayar}\n";
echo "jumlah peserta: " . $row->peserta->count() . "\n\n";

foreach ([
  '<div class="tiket"' => 'kartu tiket',
  '<div class="barcode"' => 'wadah barcode',
  '<svg' => 'SVG barcode',
  'qris_sederec.png' => 'QRIS (harusnya TIDAK ada)',
  'Saya telah membayar' => 'tombol bayar (harusnya TIDAK ada)',
  'Bayar harus tepat' => 'peringatan transfer (harusnya TIDAK ada)',
  'Cara Pembayaran' => 'blok cara bayar (harusnya TIDAK ada)',
  'belum ditetapkan panitia' => 'placeholder hari-H',
] as $jarum => $nama) {
    printf("  %-40s : %d\n", $nama, substr_count($html, $jarum));
}
