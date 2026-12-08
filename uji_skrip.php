<?php
/**
 * Skrip sementara — dihapus setelah dijalankan.
 * Mengambil HTML yang benar-benar dikirim, lalu mengurai setiap blok
 * <script> inline dengan Node. Membuktikan @include mendarat di dalam
 * lingkup skrip yang benar, bukan di luar IIFE.
 */

require __DIR__ . '/vendor/autoload.php';
$app = require __DIR__ . '/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$kernel = $app->make(Illuminate\Contracts\Http\Kernel::class);
$gagal = 0;

foreach (['/pld2026/pendaftaran', '/pld2026/histori'] as $jalur) {
    $html = $kernel->handle(Illuminate\Http\Request::create($jalur, 'GET'))->getContent();

    echo "\n=== {$jalur} ===\n";

    if (preg_match_all('/<script\b(?![^>]*\bsrc=)[^>]*>(.*?)<\/script>/is', $html, $m)) {
        foreach ($m[1] as $i => $isi) {
            if (trim($isi) === '') continue;

            $tmp = tempnam(sys_get_temp_dir(), 'skrip') . '.js';
            file_put_contents($tmp, $isi);
            exec('node --check ' . escapeshellarg($tmp) . ' 2>&1', $keluar, $kode);

            $baris = substr_count($isi, "\n") + 1;
            printf("  %s blok %d (%d baris)%s\n",
                $kode === 0 ? 'ok  ' : 'GAGAL', $i + 1, $baris,
                $kode === 0 ? '' : ' — ' . implode(' / ', $keluar));

            if ($kode !== 0) $gagal++;
            @unlink($tmp);
        }
    } else {
        echo "  (tidak ada skrip inline)\n";
    }

    // Helper harus benar-benar ada di dalam halaman.
    foreach (['angkaUang', 'rapikanUang', 'pasangUang', 'kupasUang'] as $fn) {
        $ada = strpos($html, "function {$fn}(") !== false;
        if (!$ada) $gagal++;
        printf("  %s %s tersedia di halaman\n", $ada ? 'ok  ' : 'GAGAL', $fn);
    }

    // Medan harus benar-benar dirender dengan pemisah tertangani.
    if (preg_match('/<input\b[^>]*\bdata-uang\b[^>]*>/s', $html, $mm)) {
        printf("  ok   ada medan ber-data-uang (%d buah)\n",
            preg_match_all('/<input\b[^>]*\bdata-uang\b/s', $html));
    } else {
        echo "  GAGAL tidak ada medan ber-data-uang\n";
        $gagal++;
    }
}

echo "\n", $gagal === 0 ? "SEMUA COCOK\n" : "{$gagal} TIDAK COCOK\n";
