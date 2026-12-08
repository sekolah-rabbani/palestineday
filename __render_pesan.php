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

foreach (['pld2026.pembayaran' => 'public/__uji-a.html', 'pld2026.pembayaran-baru' => 'public/__uji-b.html'] as $nama => $berkas) {
    $html = view($nama, $data)->render();
    file_put_contents(__DIR__ . '/' . $berkas, $html);
    echo $nama, " -> ", strlen($html), " byte", PHP_EOL;
}
