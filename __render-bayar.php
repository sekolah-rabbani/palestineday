<?php
/*
|--------------------------------------------------------------------------
| Skrip sementara: render halaman pembayaran jadi HTML statis
|--------------------------------------------------------------------------
| Dipakai untuk mengukur tata letak secara headless. Bukan bagian aplikasi —
| boleh dihapus kapan saja.
|
|   php __render-bayar.php
|
| Hasilnya: public/__uji-bayar.html dan public/__uji-bayar-baru.html
*/

require __DIR__ . '/vendor/autoload.php';

$app = require __DIR__ . '/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\Pld2026Pendaftaran;
use App\Services\Pld2026Pengaturan;

// Di luar middleware ShareErrorsFromSession, $errors tidak dibagikan dan view
// gagal dengan "Call to a member function any() on null".
view()->share('errors', new Illuminate\Support\ViewErrorBag);

$pendaftaran = Pld2026Pendaftaran::with('peserta')
    ->where('status_bayar', 'terverifikasi')
    ->whereNotNull('email')
    ->first();

if (! $pendaftaran) {
    fwrite(STDERR, "Tidak ada pendaftaran terverifikasi di database.\n");
    exit(1);
}

$data = [
    'pendaftaran'     => $pendaftaran,
    'qrisAsset'       => Pld2026Pengaturan::ambil('qris_asset'),
    'waPanitia'       => Pld2026Pengaturan::ambil('wa_panitia'),
    'merchandiseUrl'  => Pld2026Pengaturan::ambil('merchandise_url'),
    'hariH'           => Pld2026Pengaturan::ambil('hari_h'),
];

$keluaran = [
    'public/__uji-bayar.html'      => 'pld2026.pembayaran',
    'public/__uji-bayar-baru.html' => 'pld2026.pembayaran-baru',
];

foreach ($keluaran as $berkas => $namaView) {
    try {
        $html = view($namaView, $data)->render();
    } catch (\Throwable $e) {
        fwrite(STDERR, $namaView . ' GAGAL: ' . $e->getMessage() . "\n");
        exit(1);
    }

    file_put_contents(__DIR__ . '/' . $berkas, $html);

    echo str_pad($berkas, 34) . strlen($html) . " byte\n";
}

echo "\nPendaftaran : {$pendaftaran->id_pendaftaran}\n";
echo "Email       : {$pendaftaran->email}\n";
echo "Ukuran tiket: " . implode('x', app(App\Services\Pld2026QrCode::class)->ukuranTiket()) . "\n";
