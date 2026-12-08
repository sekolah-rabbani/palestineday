<?php
/** Skrip sementara — dihapus setelah dijalankan. Hanya membaca. */

require __DIR__ . '/vendor/autoload.php';
$app = require __DIR__ . '/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use Illuminate\Http\Request;
use App\Models\Pld2026Pendaftaran;

$p = Pld2026Pendaftaran::where('status_bayar', 'menunggu_pembayaran')->first();

if (!$p) exit("Tidak ada pendaftaran berstatus menunggu_pembayaran.\n");
printf("Memakai %s (%s)\n\n", $p->id_pendaftaran, $p->status_bayar);
$kernel = $app->make(Illuminate\Contracts\Http\Kernel::class);
$html = $kernel->handle(Request::create("/pld2026/pendaftaran/{$p->id_pendaftaran}/{$p->email}", 'GET'))->getContent();

$gagal = 0;
function cek($nama, $benar, $catatan = '')
{
    global $gagal;
    if (!$benar) $gagal++;
    printf("%s %-52s %s\n", $benar ? 'ok  ' : 'GAGAL', $nama, $catatan);
}

/* 1. Keseimbangan tag div. */
$buka  = preg_match_all('/<div\b/i', $html);
$tutup = preg_match_all('/<\/div>/i', $html);
cek('tag <div> seimbang', $buka === $tutup, "buka {$buka}, tutup {$tutup}");

/* 2. <style> tidak boleh ada di dalam <body>. */
$body = substr($html, strpos($html, '<body'));
cek('tidak ada <style> di dalam <body>', stripos($body, '<style') === false);

/* 3. Blok gaya halaman ada dan lengkap. */
cek('blok gaya halaman terkirim', strpos($html, '--c-amber') !== false);
cek('blok gaya halaman ditutup', substr_count($html, '</style>') === 2,
    'jumlah </style>: ' . substr_count($html, '</style>'));

/* 4. Semua blok <script> inline bisa diurai Node. */
preg_match_all('/<script\b(?![^>]*\bsrc=)[^>]*>(.*?)<\/script>/is', $html, $m);
$no = 0;
foreach ($m[1] as $isi) {
    if (trim($isi) === '') continue;
    $no++;
    $tmp = tempnam(sys_get_temp_dir(), 's') . '.js';
    file_put_contents($tmp, $isi);
    exec('node --check ' . escapeshellarg($tmp) . ' 2>&1', $keluar, $kode);
    cek("blok skrip {$no} lolos parser Node", $kode === 0, implode(' / ', $keluar));
    @unlink($tmp);
}

/* 5. Elemen yang dirujuk skrip halaman benar-benar ada di HTML. */
$id = [];
preg_match_all('/getElementById\(\s*[\'"]([^\'"]+)[\'"]/', $html, $m2);
foreach ($m2[1] as $i) $id[$i] = true;

foreach (array_keys($id) as $i) {
    $ada = strpos($html, 'id="' . $i . '"') !== false;
    cek("elemen #{$i} ada", $ada);
}

/* 6. Query selector kelas yang dirujuk skrip. */
preg_match_all('/querySelector(?:All)?\(\s*[\'"]([^\'"]+)[\'"]/', $html, $m3);
foreach (array_unique($m3[1]) as $q) {
    if (strpos($q, '.') !== 0) continue;
    $kelas = substr($q, 1);
    $ada = strpos($html, 'class="') !== false && preg_match('/class="[^"]*\b' . preg_quote($kelas, '/') . '\b/', $html);
    cek("selector {$q} menemukan elemen", (bool) $ada);
}

/* 7. Atribut yang khas salah tulis. */
foreach (['data-status', 'pld-page'] as $tanda) {
    cek("penanda {$tanda} ada di HTML", strpos($html, $tanda) !== false);
}

/* 8. Gambar dengan src kosong / relatif aneh. */
preg_match_all('/<img\b[^>]*>/i', $html, $gi);
$rusak = [];
foreach ($gi[0] as $tag) {
    if (!preg_match('/src="([^"]*)"/i', $tag, $s)) { $rusak[] = $tag; continue; }
    if (trim($s[1]) === '' || strpos($s[1], '{{') !== false) $rusak[] = $s[1];
}
cek('tidak ada <img> tanpa src', $rusak === [], implode(', ', array_slice($rusak, 0, 3)));

echo "\n", $gagal === 0 ? "SEMUA COCOK\n" : "{$gagal} TIDAK COCOK\n";
