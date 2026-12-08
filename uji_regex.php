<?php
/**
 * Skrip sementara — dihapus setelah dijalankan.
 *
 * Membuktikan dua hal: pola regex yang memuat pipa memang terpecah bila
 * disambung dengan pipa (penyebab galat "No ending delimiter"), dan bentuk
 * array yang sekarang dipakai bekerja untuk nilai sah maupun rusak.
 */

require __DIR__ . '/vendor/autoload.php';
$app = require __DIR__ . '/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use Illuminate\Support\Facades\Validator;

$gagal = 0;
$sumber = file_get_contents(app_path('Http/Controllers/Pld2026PendaftaranController.php'));

preg_match("/POLA_RUPIAH = '([^']+)'/", $sumber, $m);
$pola = $m[1];

printf("Pola: %s\n\n", $pola);

/* ------------------------------------------------------------------
 | 1. Bukti bahwa bentuk string berpipa memang pecah.
 * ------------------------------------------------------------------ */
$adaPipa = strpos($pola, '|') !== false;
printf("%s pola memang memuat pipa\n", $adaPipa ? 'ok  ' : 'GAGAL');
if (!$adaPipa) $gagal++;

// Bentuk LAMA — persis yang tadi menimpa saat formulir dikirim.
try {
    Validator::make(['donasi' => '100000'], [
        'donasi' => 'required|regex:' . $pola,
    ])->fails();

    printf("GAGAL bentuk string berpipa tidak melempar apa-apa\n");
    $gagal++;
} catch (\Throwable $e) {
    $pesan = $e->getMessage();
    $sesuai = strpos($pesan, 'No ending delimiter') !== false;
    printf("%s bentuk string berpipa melempar: %s\n", $sesuai ? 'ok  ' : 'GAGAL', $pesan);
    if (!$sesuai) $gagal++;
}

// Bentuk BARU — array.
try {
    $lolos = !Validator::make(['donasi' => '100000'], [
        'donasi' => ['required', 'regex:' . $pola],
    ])->fails();

    printf("%s bentuk array bekerja (100000 lolos=%s)\n", $lolos ? 'ok  ' : 'GAGAL', $lolos ? 'ya' : 'tidak');
    if (!$lolos) $gagal++;
} catch (\Throwable $e) {
    printf("GAGAL bentuk array ikut melempar: %s\n", $e->getMessage());
    $gagal++;
}

/* ------------------------------------------------------------------
 | 2. Pemindaian sumber — tidak boleh ada lagi bentuk berpipa.
 * ------------------------------------------------------------------ */
echo "\nPemindaian sumber:\n";

$bermasalah = [];
foreach (explode("\n", $sumber) as $no => $isi) {
    // Baris yang menyambung regex dengan pipa pada aturan validasi.
    if (preg_match("/'[a-z_.]*'\s*=>\s*'[^']*regex:\s*'\s*\.\s*self::POLA_RUPIAH/", $isi)) {
        $bermasalah[] = ($no + 1) . ': ' . trim($isi);
    }
}

printf("%s tidak ada aturan regex berpipa\n", $bermasalah ? 'GAGAL' : 'ok  ');
foreach ($bermasalah as $b) echo "     {$b}\n";
if ($bermasalah) $gagal++;

// Setiap pemakaian POLA_RUPIAH sebagai aturan harus berbentuk array.
preg_match_all("/^.*self::POLA_RUPIAH.*$/m", $sumber, $pakai);
$sebagaiAturan = 0;
foreach ($pakai[0] as $baris) {
    if (strpos($baris, 'const POLA_RUPIAH') !== false) continue;
    if (strpos(trim($baris), '*') === 0 || strpos(trim($baris), '//') === 0) continue;
    if (strpos($baris, '=>') === false) continue;

    $sebagaiAturan++;
    $ok = (bool) preg_match("/=>\s*\[/", $baris);
    printf("%s aturan memakai bentuk array: %s\n", $ok ? 'ok  ' : 'GAGAL', trim($baris));
    if (!$ok) $gagal++;
}

printf("%s ketiga aturan diperiksa (%d)\n", $sebagaiAturan === 3 ? 'ok  ' : 'GAGAL', $sebagaiAturan);
if ($sebagaiAturan !== 3) $gagal++;

/* ------------------------------------------------------------------
 | 3. Bentuk array benar-benar bekerja, nilai sah dan rusak.
 * ------------------------------------------------------------------ */
echo "\nValidasi memakai bentuk array yang sekarang:\n";

$kasus = [
    ['100000',  true,  100000],
    ['100.000', true,  100000],   // contoh pemilik
    ['250',     true,  250],
    ['1.000.000', true, 1000000],
    ['1.5',     false, null],
    ['0',       false, null],
    ['00',      false, null],
    ['0.000',   false, null],
    ['abc',     false, null],
];

foreach ($kasus as [$nilai, $lolosHarap, $bacaHarap]) {
    $v = Validator::make(['donasi' => $nilai], [
        'donasi' => ['required', 'regex:' . $pola],
    ]);

    $lolos = !$v->fails();
    $cocok = $lolos === $lolosHarap
        && ($lolosHarap === false || (int) str_replace('.', '', $nilai) === $bacaHarap);

    if (!$cocok) $gagal++;
    printf("%s %-12s lolos=%-5s%s\n",
        $cocok ? 'ok  ' : 'GAGAL',
        var_export($nilai, true),
        $lolos ? 'ya' : 'tidak',
        $lolos ? '  terbaca=' . (int) str_replace('.', '', $nilai) : '');
}

echo "\n", $gagal === 0 ? "SEMUA COCOK\n" : "{$gagal} TIDAK COCOK\n";
