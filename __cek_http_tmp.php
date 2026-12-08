<?php
/* Uji regresi HTTP: benar-benar melewati kernel + middleware, bukan hanya
   merender view. Hanya membaca; tidak menulis apa pun ke database. */

require __DIR__ . '/vendor/autoload.php';
$app = require_once __DIR__ . '/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$kernel = $app->make(Illuminate\Contracts\Http\Kernel::class);

$gagal = 0;

foreach ([
    '/pld2026',
    '/pld2026/histori',
    '/pld2026/akses/token-yang-tidak-pernah-ada',
    '/pld2026/pendaftaran',
    '/pld2026/cek',
] as $uri) {
    $request = Illuminate\Http\Request::create($uri, 'GET');
    try {
        $response = $kernel->handle($request);
        $kode = $response->getStatusCode();
        $badan = (string) $response->getContent();
        $adaGalat = str_contains($badan, 'Whoops') || str_contains($badan, 'Fatal error');
        $tanda = $adaGalat ? 'GAGAL' : 'ok';
        if ($adaGalat) { $gagal++; }
        echo sprintf("  %-5s %-45s HTTP %s (%d byte)\n", $tanda, $uri, $kode, strlen($badan));
    } catch (\Throwable $e) {
        $gagal++;
        echo sprintf("  GAGAL %-45s %s\n", $uri, $e->getMessage());
    }
}

// Cari satu baris nyata untuk menguji halaman pembayaran apa adanya (baca saja).
try {
    $row = App\Models\Pld2026Pendaftaran::with('peserta')->first();
} catch (\Throwable $e) {
    $row = null;
    echo "\n  (database tidak terbaca: " . $e->getMessage() . ")\n";
}

if ($row) {
    echo "\n  baris nyata: {$row->id_pendaftaran} — status {$row->status_bayar}\n";
    $uri = '/pld2026/pendaftaran/' . $row->id_pendaftaran . '/' . $row->email;
    $request = Illuminate\Http\Request::create($uri, 'GET');
    try {
        $response = $kernel->handle($request);
        $badan = (string) $response->getContent();
        $adaGalat = str_contains($badan, 'Whoops') || str_contains($badan, 'Fatal error');
        if ($adaGalat) { $gagal++; }
        echo sprintf("  %-5s %-45s HTTP %s (%d byte)\n",
            $adaGalat ? 'GAGAL' : 'ok', 'pembayaran (baris nyata)', $response->getStatusCode(), strlen($badan));
    } catch (\Throwable $e) {
        $gagal++;
        echo "  GAGAL pembayaran: " . $e->getMessage() . "\n";
    }
} else {
    echo "\n  (tidak ada baris untuk diuji — halaman pembayaran dilewati)\n";
}

echo "\n" . ($gagal === 0 ? "SEMUA RUTE LOLOS\n" : "{$gagal} PEMERIKSAAN GAGAL\n");
exit($gagal === 0 ? 0 : 1);
