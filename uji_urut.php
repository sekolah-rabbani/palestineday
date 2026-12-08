<?php
/**
 * Skrip sementara — dihapus setelah dijalankan.
 * Membaca satu pendaftaran yang sudah ada, merender halaman pembayarannya,
 * lalu memeriksa URUTAN <style> di dalam <head>. Hanya membaca.
 */

require __DIR__ . '/vendor/autoload.php';
$app = require __DIR__ . '/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use Illuminate\Http\Request;
use App\Models\Pld2026Pendaftaran;

$p = Pld2026Pendaftaran::first();

if (!$p) {
    exit("Tidak ada pendaftaran untuk diuji.\n");
}

$jalur = "/pld2026/pendaftaran/{$p->id_pendaftaran}/{$p->email}";
echo "Membuka {$jalur}\n\n";

$kernel = $app->make(Illuminate\Contracts\Http\Kernel::class);
$respon = $kernel->handle(Request::create($jalur, 'GET'));

echo "status = ", $respon->getStatusCode(), "\n\n";

if ($respon->getStatusCode() !== 200) {
    exit("Halaman tidak 200, urutan gaya tidak bisa diperiksa.\n");
}

$html = $respon->getContent();

// Potong bagian <head> saja.
$head = substr($html, 0, strpos($html, '</head>'));

preg_match_all('/<style\b[^>]*>|<\/style>/', $head, $m, PREG_OFFSET_CAPTURE);

echo "Blok <style> di dalam <head>:\n";
foreach ($m[0] as $i => $cocok) {
    $teks = $cocok[0];
    $pos  = $cocok[1];
    $sisa = substr($head, $pos, 90);
    $kunci = '';

    if (strpos($teks, '</style>') !== false) {
        echo "  {$i}. </style> di byte {$pos}\n";
        continue;
    }

    // Cari penanda isi supaya jelas blok mana ini.
    foreach (['--c-amber' => 'GAYA HALAMAN (pembayaran)', '.faq-item' => 'GAYA LAYOUT', '--fiber' => 'GAYA LAYOUT'] as $tanda => $nama) {
        if (strpos(substr($head, $pos, 4000), $tanda) !== false) { $kunci = $nama; break; }
    }

    printf("  %d. <style> di byte %-6d %s\n", $i, $pos, $kunci);
}

// Yang paling menentukan: blok mana yang muncul lebih dulu.
$posHalaman = strpos($head, '--c-amber');
$posLayout  = strpos($head, '.faq-item');

echo "\n";
if ($posHalaman === false) {
    echo "GAYA HALAMAN tidak ditemukan di <head> — push-nya tidak mendarat.\n";
} elseif ($posLayout === false) {
    echo "Gaya layout tidak ditemukan (penanda berubah).\n";
} else {
    printf("gaya halaman di byte %d\n", $posHalaman);
    printf("gaya layout  di byte %d\n", $posLayout);

    if ($posHalaman < $posLayout) {
        echo "\nBERMASALAH: gaya halaman datang LEBIH DULU daripada gaya layout.\n";
        echo "Saat specificity sama, aturan layout yang menang.\n";
    } else {
        echo "\nBAIK: gaya halaman datang sesudah gaya layout.\n";
    }
}

// Berapa banyak aturan .pld-* yang kalah oleh aturan layout?
preg_match_all('/^\s*([a-z][a-z0-9-]*)\s*\{/m', $head, $gayaLayout);
echo "\nAturan elemen polos di <head> (berpotensi menimpa kelas halaman):\n";
foreach (array_slice(array_unique($gayaLayout[1]), 0, 0) as $x) {}
$polos = array_count_values($gayaLayout[1]);
foreach (['input', 'button', 'p', 'h1', 'h2', 'a', 'label', 'div'] as $sel) {
    if (isset($polos[$sel])) printf("  %-8s %d aturan\n", $sel, $polos[$sel]);
}
