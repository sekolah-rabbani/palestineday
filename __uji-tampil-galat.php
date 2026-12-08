<?php
/*
|--------------------------------------------------------------------------
| Skrip sementara: uji tampilan pesan galat email
|--------------------------------------------------------------------------
|   php __uji-tampil-galat.php
|
| Merender dua halaman yang baru diberi pemberitahuan kegagalan kirim email,
| dalam dua keadaan: gagal (dengan sebab) dan netral (tanpa sebab).
*/

require __DIR__ . '/vendor/autoload.php';

$app = require __DIR__ . '/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\Pld2026Pendaftaran;
use App\Models\Pld2026Panitia;
use App\Services\Pld2026Pengaturan;
use App\Services\Pld2026QrCode;

view()->share('errors', new Illuminate\Support\ViewErrorBag);

$pendaftaran = Pld2026Pendaftaran::with('peserta')
    ->where('tipe_pendaftaran', 'on_the_spot')
    ->where('email', '!=', '')
    ->orderByDesc('id')
    ->first();

if (! $pendaftaran) {
    fwrite(STDERR, "Tidak ada pendaftaran OTS ber-email di database.\n");
    exit(1);
}

$galat = App\Services\Pld2026Email::ringkasGalat(
    'Connection could not be established with host smtp.gmail.com :stream_socket_client(): '
    . 'Unable to connect to tcp://smtp.gmail.com:587 (A connection attempt failed because the '
    . 'connected party did not properly respond after a period of time, or established '
    . 'connection failed because connected host has failed to respond)'
);

echo "ringkasGalat -> $galat\n\n";

$hasil = [];

foreach ([false, null] as $keadaan) {
    $label = $keadaan === false ? 'GAGAL' : 'NETRAL';

    try {
        $html = view('pld2026.pendaftaran-ots', [
            'langkah' => 'hasil',
            'panitia' => (new Pld2026Panitia)->forceFill(['nama_dan_identitas' => 'Uji']),
            'pendaftaran' => $pendaftaran,
            'peserta' => $pendaftaran->peserta()->orderBy('id_urutan')->get(),
            'tiketSiap' => app(Pld2026QrCode::class)->tersedia(),
            'adaEmail' => true,
            'emailTerkirim' => $keadaan,
            'emailGalat' => $keadaan === false ? $galat : null,
        ])->render();

        $hasil[] = "OTS $label: OK " . strlen($html) . ' byte, '
            . (strpos($html, 'Tiket GAGAL dikirim') !== false ? 'pemberitahuan TAMPIL' : 'pemberitahuan TIDAK tampil');
    } catch (\Throwable $e) {
        $hasil[] = "OTS $label: GAGAL RENDER — " . $e->getMessage();
    }

    try {
        $html = view('pld2026.pembayaran', array_merge(
            app(App\Http\Controllers\Pld2026PendaftaranController::class)
                ? [] : [],
            [
                'pendaftaran' => $pendaftaran,
                'qrisAsset' => Pld2026Pengaturan::ambil('qris_asset'),
                'waPanitia' => Pld2026Pengaturan::ambil('wa_panitia'),
                'merchandiseUrl' => Pld2026Pengaturan::ambil('merchandise_url'),
                'hariH' => Pld2026Pengaturan::ambil('hari_h'),
                'emailTerkirim' => $keadaan,
                'emailGalat' => $keadaan === false ? $galat : null,
            ]
        ))->render();

        $hasil[] = "BAYAR $label: OK " . strlen($html) . ' byte, '
            . (strpos($html, 'Email pendaftaran gagal dikirim') !== false ? 'pemberitahuan TAMPIL' : 'pemberitahuan TIDAK tampil');
    } catch (\Throwable $e) {
        $hasil[] = "BAYAR $label: GAGAL RENDER — " . $e->getMessage();
    }
}

echo implode("\n", $hasil) . "\n";
