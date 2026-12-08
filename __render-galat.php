<?php
require __DIR__ . '/vendor/autoload.php';
$app = require __DIR__ . '/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
view()->share('errors', new Illuminate\Support\ViewErrorBag);

use App\Models\Pld2026Pendaftaran;
use App\Services\Pld2026Pengaturan;
use App\Services\Pld2026Email;

$pendaftaran = Pld2026Pendaftaran::with('peserta')->whereNotNull('email')->orderByDesc('id')->first();
if (!$pendaftaran) { fwrite(STDERR, "kosong\n"); exit(1); }

$data = [
    'pendaftaran'     => $pendaftaran,
    'qrisAsset'       => Pld2026Pengaturan::ambil('qris_asset'),
    'waPanitia'       => Pld2026Pengaturan::ambil('wa_panitia'),
    'merchandiseUrl'  => Pld2026Pengaturan::ambil('merchandise_url'),
    'hariH'           => Pld2026Pengaturan::ambil('hari_h'),
    'emailTerkirim'   => false,
    'emailGalat'      => Pld2026Email::ringkasGalatPublik('Expected response code 250 but got code "550", with message "550 5.4.5 Daily user sending limit exceeded."'),
];

$html = view('pld2026.pembayaran', $data)->render();
file_put_contents(__DIR__ . '/public/__uji-galat.html', $html);
echo strlen($html), " byte\n";
echo $data['emailGalat'], "\n";
