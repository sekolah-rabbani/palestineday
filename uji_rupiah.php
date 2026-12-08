<?php
/**
 * Skrip sementara — dihapus setelah dijalankan.
 * Tidak menyentuh database sama sekali.
 */

require __DIR__ . '/vendor/autoload.php';
$app = require __DIR__ . '/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use Illuminate\Support\Facades\Validator;

$ctrl = new App\Http\Controllers\Pld2026PendaftaranController(
    app(App\Services\Pld2026Lokasi::class),
    app(App\Services\Pld2026Kelas::class)
);

$ref = new ReflectionClass($ctrl);
$konst = $ref->getConstant('POLA_RUPIAH');
$m = $ref->getMethod('nominalRupiah');
$m->setAccessible(true);

echo "POLA_RUPIAH = {$konst}\n\n";

/* ---------------------------------------------------------------
 | 1 + 2. Kolom "diterima?" memakai Validator sungguhan, bukan
 |        panggilan regex langsung — justru itu yang mau diperiksa.
 * --------------------------------------------------------------- */

$kasus = [
    // nilai        wajib?   harapan
    ['100000',      true,  '100000'],
    ['100.000',     true,  '100000'],   // contoh pemilik
    ['1.000.000',   true,  '1000000'],
    ['100.000.000', true,  '100000000'],
    ['250',         true,  '250'],
    ['1.5',         false, null],
    ['1000.000',    false, null],
    ['100,50',      false, null],
    ['1e5',         false, null],
    ['abc',         false, null],
    ['-100',        false, null],
    // Kosong pada medan wajib (donasi, nominal_dibayar) -> ditolak `required`.
    ['',            true,  null],
    // Kosong pada medan opsional (operasional) -> boleh, dan bernilai 0.
    ['',            false, '0'],
    ['0',           false, null],       // <- yang mau saya pastikan
    ['00',          false, null],
    ['000',         false, null],
    ['0.000',       false, null],
    ['0.100',       true,  '100'],      // nol di depan tapi bukan nol
];

printf("%-14s %-9s %-11s %s\n", 'DIKIRIM', 'LOLOS?', 'TERBACA', 'HARAPAN');
echo str_repeat('-', 52), "\n";

$gagal = 0;

foreach ($kasus as [$nilai, $wajib, $harap]) {
    $aturan = $wajib
        ? ['required', 'regex:' . $konst]
        : ['nullable', 'regex:' . $konst];

    $v = Validator::make(['x' => $nilai], ['x' => $aturan]);
    $lolos = !$v->fails();
    $terbaca = $lolos ? $m->invoke($ctrl, $nilai) : '—';

    $cocok = $harap === null
        ? !$lolos
        : ($lolos && (string) $terbaca === $harap);

    if (!$cocok) $gagal++;

    printf(
        "%-14s %-9s %-11s %s%s\n",
        var_export($nilai, true),
        $lolos ? 'ya' : 'tidak',
        (string) $terbaca,
        $harap === null ? 'ditolak' : $harap,
        $cocok ? '' : '   <-- TIDAK COCOK'
    );
}

/* ---------------------------------------------------------------
 | Pembanding: jalur lama, untuk membuktikan masalahnya nyata.
 * --------------------------------------------------------------- */
echo "\nPembanding — jalur LAMA (numeric + (int) round((float))):\n";
foreach (['100000', '100.000', '1.000.000'] as $nilai) {
    $v = Validator::make(['x' => $nilai], ['x' => 'required|numeric|min:1']);
    printf(
        "  %-12s lolos=%-5s tersimpan=%s\n",
        var_export($nilai, true),
        $v->fails() ? 'tidak' : 'ya',
        $v->fails() ? '—' : (int) round((float) $nilai)
    );
}

echo "\n", $gagal === 0 ? "SEMUA COCOK\n" : "{$gagal} KASUS TIDAK COCOK\n";
