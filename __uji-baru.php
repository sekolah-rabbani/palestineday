<?php
require __DIR__ . '/vendor/autoload.php';
$app = require __DIR__ . '/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

view()->share('errors', new Illuminate\Support\ViewErrorBag);

use App\Models\Pld2026Pendaftaran;
use App\Models\Pld2026Panitia;
use App\Services\Pld2026Pengaturan;
use App\Services\Pld2026QrCode;

$p = Pld2026Pendaftaran::with('peserta')->where('tipe_pendaftaran','on_the_spot')
    ->where('email','!=','')->orderByDesc('id')->first();
$galat = App\Services\Pld2026Email::ringkasGalat('Failed to authenticate on SMTP server with username "x" using 2 possible authenticators. Authenticator LOGIN returned Expected response code 235 but got code "535", with message "535-5.7.8 Username and Password not accepted"');

foreach ([false, null] as $keadaan) {
    $label = $keadaan === false ? 'GAGAL' : 'NETRAL';
    try {
        $h = view('pld2026.pendaftaran-ots-baru', [
            'langkah' => 'hasil',
            'panitia' => (new Pld2026Panitia)->forceFill(['nama_dan_identitas' => 'Uji']),
            'pendaftaran' => $p,
            'peserta' => $p->peserta()->orderBy('id_urutan')->get(),
            'tiketSiap' => app(Pld2026QrCode::class)->tersedia(),
            'adaEmail' => true,
            'emailTerkirim' => $keadaan,
            'emailGalat' => $keadaan === false ? $galat : null,
        ])->render();
        echo "OTS-BARU $label: OK " . strlen($h) . ' byte, ' . (str_contains($h,'Tiket GAGAL dikirim') ? 'TAMPIL' : 'tidak tampil') . "\n";
    } catch (\Throwable $e) { echo "OTS-BARU $label: GAGAL — " . $e->getMessage() . "\n"; }

    try {
        $h = view('pld2026.pembayaran-baru', [
            'pendaftaran' => $p,
            'qrisAsset' => Pld2026Pengaturan::ambil('qris_asset'),
            'waPanitia' => Pld2026Pengaturan::ambil('wa_panitia'),
            'merchandiseUrl' => Pld2026Pengaturan::ambil('merchandise_url'),
            'hariH' => Pld2026Pengaturan::ambil('hari_h'),
            'emailTerkirim' => $keadaan,
            'emailGalat' => $keadaan === false ? $galat : null,
        ])->render();
        echo "BAYAR-BARU $label: OK " . strlen($h) . ' byte, ' . (str_contains($h,'Email pendaftaran gagal dikirim') ? 'TAMPIL' : 'tidak tampil') . "\n";
    } catch (\Throwable $e) { echo "BAYAR-BARU $label: GAGAL — " . $e->getMessage() . "\n"; }
}
echo "\nringkasGalat(auth) -> $galat\n";
