<?php
/*
|--------------------------------------------------------------------------
| Skrip sementara: uji kirim email OTS dengan transport `log`
|--------------------------------------------------------------------------
|   php __uji-email-ots.php
|
| Membandingkan jalur online (pendaftaran) dan OTS (terverifikasi-ots)
| lewat service yang sama, tanpa menyentuh SMTP.
*/

require __DIR__ . '/vendor/autoload.php';

$app = require __DIR__ . '/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\Pld2026Pendaftaran;
use App\Services\Pld2026Email;

// Paksa transport log supaya tidak menyentuh jaringan.
config(['mail.mailers.pld2026.transport' => 'log']);

$rows = [
    'online (pendaftaran)' => Pld2026Pendaftaran::with('peserta')
        ->where('tipe_pendaftaran', '!=', 'on_the_spot')
        ->where('email', '!=', '')
        ->orderByDesc('id')
        ->first(),
    'ots (terverifikasi-ots)' => Pld2026Pendaftaran::with('peserta')
        ->where('tipe_pendaftaran', 'on_the_spot')
        ->where('email', '!=', '')
        ->orderByDesc('id')
        ->first(),
];

$email = app(Pld2026Email::class);

foreach ($rows as $label => $p) {
    echo "=== $label ===\n";

    if (! $p) {
        echo "  tidak ada baris di database\n\n";
        continue;
    }

    echo "  id={$p->id_pendaftaran} email={$p->email} status={$p->status_bayar}\n";

    $jenis = $label === 'online (pendaftaran)' ? 'pendaftaran' : 'terverifikasi-ots';

    try {
        $html = $email->render($jenis, ['p' => $p], new class {
            public function embedData($data, $name = null, $mime = null)
            {
                return 'data:' . $mime . ';base64,' . base64_encode($data);
            }
        });
        echo '  render OK, ' . strlen($html) . " byte\n";
    } catch (\Throwable $e) {
        echo '  RENDER GAGAL: ' . get_class($e) . ': ' . $e->getMessage() . "\n";
    }

    try {
        $ok = $email->kirimJenis($jenis, ['p' => $p], 'uji@contoh.test');
        echo '  kirim -> ' . var_export($ok, true) . "\n";
    } catch (\Throwable $e) {
        echo '  KIRIM MELEMPAR: ' . get_class($e) . ': ' . $e->getMessage() . "\n";
    }

    echo "\n";
}
