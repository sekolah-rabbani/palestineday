<?php
/**
 * Skrip sementara — verifikasi refactor index.blade.php ke @extends.
 * Hapus setelah selesai.
 */

require __DIR__ . '/vendor/autoload.php';
$app = require __DIR__ . '/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$lulus = 0;
$gagal = 0;
function cek(string $nama, bool $ok, string $catatan = ''): void
{
    global $lulus, $gagal;
    if ($ok) { $lulus++; echo "  OK   $nama\n"; }
    else { $gagal++; echo "  GAGAL $nama" . ($catatan ? "  [$catatan]" : '') . "\n"; }
}

// --------------------------------------------------------------------------
echo "\n== 1. Semua view pld2026 lolos kompilasi ==\n";
$berkas = glob(__DIR__ . '/resources/views/pld2026/*.blade.php');
$compiler = $app->make('blade.compiler');
foreach ($berkas as $b) {
    $nama = basename($b);
    try {
        $compiler->compileString(file_get_contents($b));
        cek("compile: $nama", true);
    } catch (\Throwable $e) {
        cek("compile: $nama", false, $e->getMessage());
    }
}

// --------------------------------------------------------------------------
echo "\n== 2. Render halaman lewat HTTP kernel ==\n";
$kernel = $app->make(Illuminate\Contracts\Http\Kernel::class);
$routes = [
    '/pld2026'                      => 'landing',
    '/pld2026/pendaftaran'          => 'formulir',
    '/pld2026/histori'              => 'histori',
    '/pld2026/akses/token-palsu'    => 'akses',
];
$html = [];
foreach ($routes as $uri => $label) {
    try {
        $resp = $kernel->handle($req = Illuminate\Http\Request::create($uri, 'GET'));
        $kode = $resp->getStatusCode();
        $isi = $resp->getContent();
        $html[$label] = $isi;
        cek("$uri -> $kode", $kode === 200, "kode $kode");
    } catch (\Throwable $e) {
        cek("$uri", false, get_class($e) . ': ' . $e->getMessage());
    }
}

$landing = $html['landing'] ?? '';

// --------------------------------------------------------------------------
echo "\n== 3. Landing page: root tunggal ==\n";
if ($landing === '') {
    cek('landing ter-render', false, 'halaman kosong');
} else {
    cek('<html  tepat 1', substr_count($landing, '<html') === 1, substr_count($landing, '<html'));
    // '<header>' utuh, bukan '<header' — kata itu juga muncul di komentar CSS.
    cek('<header> tepat 1', substr_count($landing, '<header>') === 1, substr_count($landing, '<header>'));
    cek('<footer> tepat 1', substr_count($landing, '<footer') === 1, substr_count($landing, '<footer'));
    cek('meta description tepat 1', substr_count($landing, '<meta name="description"') === 1, substr_count($landing, '<meta name="description"'));
    cek('menu-utama (nav header) tepat 1', substr_count($landing, 'id="menu-utama"') === 1, substr_count($landing, 'id="menu-utama"'));
    cek('listener menu hanya 1x', substr_count($landing, "document.querySelector('.tombol-menu')") === 1, substr_count($landing, "document.querySelector('.tombol-menu')"));

    // urutan style: milik layout HARUS sebelum milik push
    $posLayout = strpos($landing, '.main-container{');
    $posPush   = strpos($landing, '[id]{scroll-margin-top:110px}');
    cek('style layout sebelum style push', $posLayout !== false && $posPush !== false && $posLayout < $posPush, "layout=$posLayout push=$posPush");

    cek('markup lama href="#faq" hilang dari header (jadi /pld2026#faq)', substr_count($landing, '>FAQ</a>') === 1, substr_count($landing, '>FAQ</a>'));
}

// --------------------------------------------------------------------------
echo "\n== 4. Tabrakan CSS ==\n";
cek('landing: class="tahap" 3x', substr_count($landing, 'class="tahap"') === 3, substr_count($landing, 'class="tahap"'));
cek('landing: class="langkah" tidak ada', substr_count($landing, 'class="langkah"') === 0, substr_count($landing, 'class="langkah"'));

$layout = file_get_contents(__DIR__ . '/resources/views/pld2026/layout.blade.php');
$media = null;
if (preg_match('/@media \(min-width:900px\)\{.*?\n  \}/s', $layout, $m)) { $media = $m[0]; }
cek('layout punya @media (min-width:900px)', $media !== null);
if ($media !== null) {
    cek('blok media TIDAK memuat overflow', stripos($media, 'overflow') === false, $media);
    cek('blok media memuat header{border-radius:22px 22px 0 0}', strpos($media, 'header{border-radius:22px 22px 0 0}') !== false);
}
cek('layout: --flag-hitam ada', strpos($layout, '--flag-hitam:#000000') !== false);
cek('layout: main-container punya position:relative', (bool) preg_match('/\.main-container\{[^}]*position:relative/s', $layout));
cek('layout: @stack(\'kepala\') ada', strpos($layout, "@stack('kepala')") !== false);
cek('layout: stack kepala SEBELUM </head>', strpos($layout, "@stack('kepala')") < strpos($layout, '</head>'));

$index = file_get_contents(__DIR__ . '/resources/views/pld2026/index.blade.php');
cek('index: tidak ada <!DOCTYPE', strpos($index, '<!DOCTYPE') === false);
cek('index: tidak ada <html', strpos($index, '<html') === false);
cek('index: @extends pld2026.layout', strpos($index, "@extends('pld2026.layout')") !== false);
$nPush = substr_count($index, '@push(');
$nEndpush = substr_count($index, '@endpush');
cek('index: @push berpasangan @endpush', $nPush === 2 && $nPush === $nEndpush, "@push=$nPush @endpush=$nEndpush");
cek("index: @push('kepala') ada", substr_count($index, "@push('kepala')") === 1);
cek("index: @push('skrip') ada", substr_count($index, "@push('skrip')") === 1);
cek('index: @section konten ditutup @endsection', substr_count($index, "@section('konten')") === 1 && substr_count($index, '@endsection') === 1, '@endsection=' . substr_count($index, '@endsection'));
cek('index: tidak ada @media 900px lagi', strpos($index, 'min-width:900px') === false);
cek('index: tidak ada header CSS lagi', (bool) preg_match('/^\s*header\{/m', $index) === false);
cek('index: tidak ada <footer>', strpos($index, '<footer') === false);
cek('index: tidak ada @php waTampil', strpos($index, '$waTampil') === false);

// --------------------------------------------------------------------------
echo "\n== 5. TypeError ==\n";
cek('landing: id="ringkas-donasi" memang tidak ada di markup', strpos($landing, 'id="ringkas-donasi"') === false);
cek('landing: penjaga "if (!ringkas) return;" ada di skrip', strpos($landing, 'if (!ringkas) return;') !== false);
cek('landing: perbaruiRingkas(0) masih dipanggil', strpos($landing, 'perbaruiRingkas(0);') !== false);

// --------------------------------------------------------------------------
echo "\n== 6. Tombol kembali ==\n";
cek('landing: TIDAK ada tombol kembali', strpos($landing, 'Kembali ke Halaman Utama') === false);
foreach (['formulir', 'histori', 'akses'] as $label) {
    $h = $html[$label] ?? '';
    cek("$label: ADA tombol kembali", strpos($h, 'Kembali ke Halaman Utama') !== false);
}

// --------------------------------------------------------------------------
echo "\n== 7. Blok media tampil tepat 1x di tiap halaman ==\n";
foreach ($html as $label => $h) {
    $n = substr_count($h, '@media (min-width:900px)');
    cek("$label: @media 900px 1x", $n === 1, "dapat $n");
}

// --------------------------------------------------------------------------
echo "\n== 8. Bagian khas landing page masih utuh ==\n";
foreach (['bilah-mikro', 'class="hero"', 'id="daftar"', 'id="faq"', 'class="alur"', 'Pendaftaran Dibuka'] as $penanda) {
    cek("landing mengandung $penanda", strpos($landing, $penanda) !== false);
}
cek('landing: jumlah faq-item 11', substr_count($landing, 'class="faq-item"') === 11, substr_count($landing, 'class="faq-item"'));

echo "\n----------------------------------------\n";
echo "LULUS: $lulus   GAGAL: $gagal\n";
exit($gagal > 0 ? 1 : 0);
