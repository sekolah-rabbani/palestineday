<?php
/**
 * Skrip sementara — dihapus setelah dijalankan.
 * Hanya membaca; tidak menulis apa pun ke database.
 */

require __DIR__ . '/vendor/autoload.php';
$app = require __DIR__ . '/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$gagal = 0;
function cek($nama, $benar, $catatan = '')
{
    global $gagal;
    if (!$benar) $gagal++;
    printf("%s %-56s %s\n", $benar ? 'ok  ' : 'GAGAL', $nama, $catatan);
}

$blade = app('blade.compiler');

/* ------------------------------------------------------------------
 | 1. Partial benar-benar bisa dirender dan menghasilkan JS yang sah.
 |    Ini sekaligus membuktikan lokasinya ketemu oleh @include.
 * ------------------------------------------------------------------ */
$partial = view('pld2026._uang')->render();

cek('partial _uang dapat dirender', strpos($partial, 'function angkaUang') !== false);
cek('komentar Blade ikut terbuang', strpos($partial, '{{--') === false);
cek('tidak ada tag <script> di partial', stripos($partial, '<script') === false);
cek('tidak ada sisa directive @', strpos($partial, '@include') === false);

// Enam fungsi bernama + satu fungsi anonim di dalam pasangUang().
foreach (['angkaUang', 'rapikanUang', 'digitSebelumKursor', 'posisiSetelahDigit', 'pasangUang', 'kupasUang'] as $fn) {
    cek("fungsi {$fn} ada", strpos($partial, "function {$fn}(") !== false);
}

/* ------------------------------------------------------------------
 | 2. JS hasil render benar-benar bisa diurai.
 * ------------------------------------------------------------------ */
$tmp = tempnam(sys_get_temp_dir(), 'uang') . '.js';
file_put_contents($tmp, $partial . "\nconsole.log('terurai');");
exec('node ' . escapeshellarg($tmp) . ' 2>&1', $keluar, $kode);
cek('JS partial lolos parser Node', $kode === 0, implode(' / ', $keluar));
@unlink($tmp);

/* ------------------------------------------------------------------
 | 3. Kedua view terkompilasi tanpa sisa directive.
 * ------------------------------------------------------------------ */
foreach (['pld2026.pendaftaran', 'pld2026.pembayaran'] as $nama) {
    $sumber = file_get_contents(resource_path('views/' . str_replace('.', '/', $nama) . '.blade.php'));
    $hasil = $blade->compileString($sumber);

    cek("{$nama}: tidak ada sisa @include", strpos($hasil, '@include') === false);
    cek("{$nama}: tidak ada sisa @push/@endpush",
        strpos($hasil, '@push') === false && strpos($hasil, '@endpush') === false);
    cek("{$nama}: PHP hasil kompilasi seimbang", substr_count($hasil, '<?php') === substr_count($hasil, '?>'));
}

/* ------------------------------------------------------------------
 | 4. Markup ketiga medan.
 * ------------------------------------------------------------------ */
$pendaftaran = file_get_contents(resource_path('views/pld2026/pendaftaran.blade.php'));
$pembayaran  = file_get_contents(resource_path('views/pld2026/pembayaran.blade.php'));

foreach (['donasi' => $pendaftaran, 'operasional' => $pendaftaran, 'nominal_dibayar' => $pembayaran] as $id => $isi) {
    if (!preg_match('/<input\b[^>]*\bid="' . $id . '"[^>]*>/s', $isi, $m)) {
        cek("medan {$id} ditemukan", false);
        continue;
    }
    $tag = $m[0];
    cek("{$id}: type=text", strpos($tag, 'type="text"') !== false);
    cek("{$id}: inputmode=numeric", strpos($tag, 'inputmode="numeric"') !== false);
    cek("{$id}: tidak lagi type=number", strpos($tag, 'type="number"') === false);
    cek("{$id}: value mentah dari old()",
        strpos($tag, "old('{$id}')") !== false && strpos($tag, 'number_format') === false);
    cek("{$id}: tidak ada min/step yang sia-sia",
        strpos($tag, 'min=') === false && strpos($tag, 'step=') === false);
}

/* ------------------------------------------------------------------
 | 5. Tidak ada sisa Number() yang membaca medan uang.
 * ------------------------------------------------------------------ */
foreach ([['pendaftaran', $pendaftaran], ['pembayaran', $pembayaran]] as [$nama, $isi]) {
    $sisa = [];
    if (preg_match_all('/Number\(\s*(?:inputDonasi|inputOperasional|inpNominal)\.value/', $isi, $m)) {
        $sisa = $m[0];
    }
    cek("{$nama}: tidak ada Number() pada medan uang", $sisa === [],
        $sisa ? implode(', ', $sisa) : '');
}

/* ------------------------------------------------------------------
 | 6. Tanpa regresi — halaman masih membalas 200.
 * ------------------------------------------------------------------ */
$kernel = $app->make(Illuminate\Contracts\Http\Kernel::class);

foreach (['/pld2026', '/pld2026/pendaftaran', '/pld2026/histori'] as $jalur) {
    try {
        $respon = $kernel->handle(Illuminate\Http\Request::create($jalur, 'GET'));
        cek("GET {$jalur}", $respon->getStatusCode() === 200, 'status ' . $respon->getStatusCode());
    } catch (\Throwable $e) {
        cek("GET {$jalur}", false, get_class($e) . ': ' . $e->getMessage());
    }
}

echo "\n", $gagal === 0 ? "SEMUA COCOK\n" : "{$gagal} TIDAK COCOK\n";
