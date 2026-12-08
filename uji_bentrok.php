<?php
/**
 * Skrip sementara — dihapus setelah dijalankan.
 * Membandingkan selector di blok gaya halaman dengan blok gaya layout,
 * mencari aturan yang kalah karena urutannya lebih dulu. Hanya membaca.
 */

require __DIR__ . '/vendor/autoload.php';
$app = require __DIR__ . '/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use Illuminate\Http\Request;
use App\Models\Pld2026Pendaftaran;

$p = Pld2026Pendaftaran::where('status_bayar','menunggu_pembayaran')->first();
$kernel = $app->make(Illuminate\Contracts\Http\Kernel::class);
$html = $kernel->handle(Request::create("/pld2026/pendaftaran/{$p->id_pendaftaran}/{$p->email}", 'GET'))->getContent();

preg_match_all('/<style\b[^>]*>(.*?)<\/style>/s', $html, $m);

// Kenali bloknya dari isinya, jangan dari urutannya — urutannya justru yang
// sedang diperiksa, jadi tidak boleh dipakai untuk menebak.
[$halaman, $layout] = [null, null];
foreach ($m[1] as $blok) {
    if (strpos($blok, '--c-amber') !== false) $halaman = $blok;
    if (strpos($blok, '.faq-item') !== false) $layout = $blok;
}

if ($halaman === null || $layout === null) {
    exit("Tidak bisa mengenali blok gaya — penandanya berubah.\n");
}

/**
 * Ambil daftar selector tingkat atas dari sebuah blok CSS.
 * Komentar, @media, dan blok bersarang dilewati seadanya — cukup untuk
 * membandingkan aturan biasa.
 */
function selector($css) {
    $css = preg_replace('#/\*.*?\*/#s', '', $css);
    $hasil = [];
    $kedalaman = 0;
    $buffer = '';
    $panjang = strlen($css);

    for ($i = 0; $i < $panjang; $i++) {
        $c = $css[$i];

        if ($c === '{') {
            $kedalaman++;
            // Selector di kedalaman 1 saja (bukan isi @media).
            if ($kedalaman === 1) {
                foreach (explode(',', $buffer) as $s) {
                    $s = trim(preg_replace('/\s+/', ' ', $s));
                    if ($s !== '' && $s[0] !== '@') $hasil[] = $s;
                }
            }
            $buffer = '';
        } elseif ($c === '}') {
            $kedalaman--;
            $buffer = '';
        } elseif ($kedalaman === 0) {
            $buffer .= $c;
        }
    }

    return $hasil;
}

$selHalaman = array_count_values(selector($halaman));
$selLayout  = array_count_values(selector($layout));

$bentrok = array_intersect_key($selHalaman, $selLayout);
ksort($bentrok);

echo "Selector halaman : ", count($selHalaman), " unik\n";
echo "Selector layout  : ", count($selLayout), " unik\n";
echo "Bentrok          : ", count($bentrok), "\n\n";

// Siapa yang menang ditentukan posisi byte, bukan dugaan.
$posHalaman = strpos($html, '--c-amber');
$posLayout  = strpos($html, '.faq-item');
$halamanMenang = $posHalaman > $posLayout;

printf("Blok halaman di byte %d, blok layout di byte %d\n", $posHalaman, $posLayout);
printf("Yang menang saat specificity sama: %s\n\n", $halamanMenang ? 'HALAMAN' : 'LAYOUT');

if ($bentrok) {
    printf("Selector yang bertabrakan (%d) — dimenangkan oleh %s:\n",
        count($bentrok), $halamanMenang ? 'halaman' : 'layout');
    foreach ($bentrok as $s => $n) {
        printf("  %-40s (halaman %dx, layout %dx)\n", $s, $n, $selLayout[$s]);
    }
} else {
    echo "Tidak ada selector yang bertabrakan langsung.\n";
}

/* ------------------------------------------------------------------
 | Aturan halaman yang memakai variabel dari :root/.pld-page —
 | periksa apakah variabelnya benar-benar terdefinisi.
 * ------------------------------------------------------------------ */
preg_match_all('/var\((--[a-z0-9-]+)/', $halaman, $var);
$dipakai = array_unique($var[1]);

preg_match_all('/(--[a-z0-9-]+)\s*:/', $halaman . $layout, $def);
$terdefinisi = array_unique($def[1]);

$hilang = array_diff($dipakai, $terdefinisi);
echo "\nVariabel dipakai halaman: ", count($dipakai), " — tidak terdefinisi: ", count($hilang), "\n";
foreach ($hilang as $v) echo "  {$v}\n";

/* ------------------------------------------------------------------
 | Kelas yang dipakai di HTML tapi tidak punya aturan sama sekali.
 * ------------------------------------------------------------------ */
preg_match_all('/class="([^"]+)"/', $html, $kls);
$dipakaiKelas = [];
foreach ($kls[1] as $daftar) {
    foreach (preg_split('/\s+/', trim($daftar)) as $k) {
        if ($k !== '' && strpos($k, 'pld-') === 0) $dipakaiKelas[$k] = true;
    }
}

$tanpaAturan = [];
foreach (array_keys($dipakaiKelas) as $k) {
    if (strpos($halaman, '.' . $k) === false) $tanpaAturan[] = $k;
}
sort($tanpaAturan);

echo "\nKelas pld-* dipakai di HTML tanpa aturan di blok halaman: ", count($tanpaAturan), "\n";
foreach ($tanpaAturan as $k) echo "  .{$k}\n";
