<?php
require __DIR__ . '/vendor/autoload.php';
$app = require __DIR__ . '/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
view()->share('errors', new Illuminate\Support\ViewErrorBag);
use App\Models\Pld2026Pendaftaran;
use App\Services\Pld2026Pengaturan;

$p = Pld2026Pendaftaran::with('peserta')->where('status_bayar', 'menunggu_pembayaran')->orderByDesc('id')->first();
if (!$p) { fwrite(STDERR, "kosong\n"); exit(1); }
$data = [
    'pendaftaran'    => $p,
    'qrisAsset'      => Pld2026Pengaturan::ambil('qris_asset'),
    'waPanitia'      => Pld2026Pengaturan::ambil('wa_panitia'),
    'merchandiseUrl' => Pld2026Pengaturan::ambil('merchandise_url'),
    'hariH'          => Pld2026Pengaturan::ambil('hari_h'),
    'emailTerkirim'  => false,
];
foreach (['pld2026.pembayaran', 'pld2026.pembayaran-baru'] as $nama) {
    $html = view($nama, $data)->render();
    $i = strpos($html, 'Pendaftaran sudah tercatat');
    echo $nama, ': ', preg_replace('/\s+/', ' ', substr($html, $i, 340)), PHP_EOL, PHP_EOL;
}
