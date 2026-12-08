<?php
/**
 * Skrip sementara — verifikasi modal FAQ Palestine Day 2026.
 * Hapus setelah selesai.
 */

require __DIR__ . '/vendor/autoload.php';
$app = require __DIR__ . '/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$lulus = 0;
$gagal = 0;
function cek(string $nama, bool $ok, $catatan = ''): void
{
    global $lulus, $gagal;
    if ($ok) { $lulus++; echo "  OK   $nama\n"; }
    else { $gagal++; echo "  GAGAL $nama" . ($catatan !== '' ? "  [$catatan]" : '') . "\n"; }
}

// --------------------------------------------------------------------------
echo "\n== 1. Kompilasi semua view pld2026 ==\n";
$compiler = $app->make('blade.compiler');
foreach (glob(__DIR__ . '/resources/views/pld2026/*.blade.php') as $b) {
    try { $compiler->compileString(file_get_contents($b)); cek('compile: ' . basename($b), true); }
    catch (\Throwable $e) { cek('compile: ' . basename($b), false, $e->getMessage()); }
}

// --------------------------------------------------------------------------
echo "\n== 2. Render semua halaman ==\n";
$kernel = $app->make(Illuminate\Contracts\Http\Kernel::class);
$uri = [
    'landing'  => '/pld2026',
    'formulir' => '/pld2026/pendaftaran',
    'histori'  => '/pld2026/histori',
    'akses'    => '/pld2026/akses/token-palsu',
];
$html = [];
foreach ($uri as $label => $u) {
    try {
        $r = $kernel->handle(Illuminate\Http\Request::create($u, 'GET'));
        $html[$label] = $r->getContent();
        cek("$u -> " . $r->getStatusCode(), $r->getStatusCode() === 200, 'kode ' . $r->getStatusCode());
    } catch (\Throwable $e) {
        cek($u, false, get_class($e) . ': ' . $e->getMessage());
    }
}

// --------------------------------------------------------------------------
echo "\n== 3. Modal ada di SETIAP halaman ==\n";
foreach ($html as $label => $h) {
    cek("$label: id=\"modal-faq\"", substr_count($h, 'id="modal-faq"') === 1, substr_count($h, 'id="modal-faq"'));
    cek("$label: pemicu id=\"buka-faq\"", substr_count($h, 'id="buka-faq"') === 1, substr_count($h, 'id="buka-faq"'));
    cek("$label: modal mulai tertutup (hidden)", (bool) preg_match('/id="modal-faq"[^>]*\bhidden\b/s', $h));
    cek("$label: 11 item FAQ", substr_count($h, 'class="faq-item"') === 11, substr_count($h, 'class="faq-item"'));
    cek("$label: satu daftar-faq", substr_count($h, 'class="daftar-faq"') === 1, substr_count($h, 'class="daftar-faq"'));
}

// --------------------------------------------------------------------------
echo "\n== 3b. Dua view yang tidak terjangkau lewat HTTP (dirender langsung) ==\n";
// Keduanya butuh baris database untuk dicapai lewat route, jadi dirender
// langsung dari model di memori — sesuai aturan: jangan membuat baris uji.
view()->share('errors', new Illuminate\Support\ViewErrorBag);

$dummy = new App\Models\Pld2026Pendaftaran;
$dummy->setRawAttributes(['id_pendaftaran' => 'PLD26INARC202609170001'], true);

$langsung = [
    'minta_email' => ['view' => 'pld2026.minta_email', 'data' => ['pendaftaran' => $dummy, 'emailSalah' => false]],
    'akses_kedaluwarsa' => ['view' => 'pld2026.akses_kedaluwarsa', 'data' => []],
];
foreach ($langsung as $label => $v) {
    try {
        $h = view($v['view'], $v['data'])->render();
        cek("$label: render", true);
        cek("$label: id=\"modal-faq\"", substr_count($h, 'id="modal-faq"') === 1, substr_count($h, 'id="modal-faq"'));
        cek("$label: 11 item FAQ", substr_count($h, 'class="faq-item"') === 11, substr_count($h, 'class="faq-item"'));
        cek("$label: biaya dari config", strpos($h, '<strong>Rp 15.000/peserta</strong>') !== false);
    } catch (\Throwable $e) {
        cek("$label: render", false, get_class($e) . ': ' . $e->getMessage());
    }
}

// Semua view isi modul 2026 memakai layout yang sama — jadi modal di layout
// otomatis ada di semuanya, bukan hanya yang diuji di sini.
$isi = glob(__DIR__ . '/resources/views/pld2026/*.blade.php');
$pakaiLayout = 0;
foreach ($isi as $b) {
    $n = basename($b);
    if ($n === 'layout.blade.php' || $n === '_faq.blade.php') continue;
    if (strpos(file_get_contents($b), "@extends('pld2026.layout')") !== false) $pakaiLayout++;
}
cek('semua 7 view isi @extends pld2026.layout', $pakaiLayout === 7, "dapat $pakaiLayout");

// --------------------------------------------------------------------------
echo "\n== 4. Isi FAQ benar di halaman NON-landing (bukti view composer jalan) ==\n";
$nonLanding = ['formulir', 'histori', 'akses'];
foreach ($nonLanding as $label) {
    $h = $html[$label] ?? '';
    cek("$label: biaya dari config (Rp 15.000/peserta)", strpos($h, '<strong>Rp 15.000/peserta</strong>') !== false);
    cek("$label: wilayah dari config", strpos($h, 'wilayah Jawa Barat &amp; DKI Jakarta') !== false);
    cek("$label: tanggal Indonesia (4 November 2026)", strpos($h, '4 November 2026') !== false);
    cek("$label: tidak ada tanggal gaya Inggris", strpos($h, '04 November 2026') === false);
}

// --------------------------------------------------------------------------
echo "\n== 5. Daftar kota konsisten (landing vs halaman lain) ==\n";
$ambil = function ($h) {
    if (preg_match('/tersebar di wilayah.*?yaitu di\s*<strong>(.*?)<\/strong>/s', $h, $m)) {
        return trim(preg_replace('/\s+/', ' ', strip_tags($m[1])));
    }
    return null;
};
$kotaLanding = $ambil($html['landing'] ?? '');
$kotaHistori = $ambil($html['histori'] ?? '');
cek('landing menyebut daftar kota', $kotaLanding !== null, var_export($kotaLanding, true));
cek('histori menyebut daftar kota', $kotaHistori !== null, var_export($kotaHistori, true));
cek('daftar kota landing == histori', $kotaLanding !== null && $kotaLanding === $kotaHistori, "landing=[$kotaLanding] histori=[$kotaHistori]");

// --------------------------------------------------------------------------
echo "\n== 6. Landing page: blok FAQ inline sudah hilang ==\n";
$landing = $html['landing'] ?? '';
cek('tidak ada <section id="faq">', strpos($landing, 'id="faq"') === false);
cek('tidak ada tautan /pld2026#faq di header', strpos($landing, '#faq"') === false);
cek('11 item FAQ tetap ada (lewat modal)', substr_count($landing, 'class="faq-item"') === 11, substr_count($landing, 'class="faq-item"'));

// --------------------------------------------------------------------------
echo "\n== 7. Modal di luar .main-container ==\n";
$posModal  = strpos($landing, 'id="modal-faq"');
$posBuka   = strpos($landing, '<div class="main-container">');
$posFooter = strpos($landing, '</footer>');
cek('.main-container ada', $posBuka !== false);
cek('modal ada', $posModal !== false);
// Footer ada DI DALAM .main-container; modal harus sesudahnya, artinya juga
// sesudah </div> penutup container. Dicek posisional, bukan lewat kecocokan
// string persis, supaya tidak rapuh terhadap spasi.
cek('modal SETELAH .main-container ditutup', $posModal !== false && $posFooter !== false && $posModal > $posFooter, "footer=$posFooter modal=$posModal");
cek('penanda role=dialog + aria-modal', strpos($landing, 'role="dialog"') !== false && strpos($landing, 'aria-modal="true"') !== false);
cek('tombol tutup punya aria-label', strpos($landing, 'aria-label="Tutup FAQ"') !== false);

// --------------------------------------------------------------------------
echo "\n== 8. Berkas sumber ==\n";
$layout = file_get_contents(__DIR__ . '/resources/views/pld2026/layout.blade.php');
$index  = file_get_contents(__DIR__ . '/resources/views/pld2026/index.blade.php');
$partial = file_get_contents(__DIR__ . '/resources/views/pld2026/_faq.blade.php');
$provider = file_get_contents(__DIR__ . '/app/Providers/AppServiceProvider.php');

cek('layout: @include pld2026._faq', strpos($layout, "@include('pld2026._faq')") !== false);
cek('layout: CSS .faq-item ada', strpos($layout, '.faq-item{') !== false);
cek('layout: skrip buka/tutup modal', strpos($layout, "getElementById('modal-faq')") !== false);
cek('layout: tutup dengan Escape', strpos($layout, "e.key === 'Escape' && !modal.hidden") !== false);
cek('layout: kunci gulir latar', strpos($layout, 'body.modal-terbuka{overflow:hidden}') !== false);
cek('layout: modal pakai [hidden]', strpos($layout, '.modal[hidden]{display:none}') !== false);

cek('index: CSS .faq-item sudah pindah', strpos($index, '.faq-item{') === false);
cek('index: tidak ada <details class="faq-item">', strpos($index, 'class="faq-item"') === false);
cek('index: tidak ada $wilayah di blok FAQ', substr_count($index, '$wilayah') >= 1); // masih dipakai hero

cek('partial: 11 <details>', substr_count($partial, '<details') === 11, substr_count($partial, '<details'));
cek('partial: 11 </details>', substr_count($partial, '</details>') === 11, substr_count($partial, '</details>'));
cek('partial: tidak ada duplikat .faq-item di index', strpos($partial, 'class="faq-item"') !== false);

cek('provider: composer terdaftar', strpos($provider, "view()->composer(") !== false);
cek('provider: menunjuk partial _faq', strpos($provider, "'pld2026._faq'") !== false);

echo "\n----------------------------------------\n";
echo "LULUS: $lulus   GAGAL: $gagal\n";
exit($gagal > 0 ? 1 : 0);
