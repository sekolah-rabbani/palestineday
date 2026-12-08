<?php
/**
 * Skrip sementara — dihapus setelah dijalankan.
 *
 * Halaman pembayaran hanya bisa dibuka dengan nomor pendaftaran sungguhan,
 * jadi blok skripnya tidak terjangkau lewat HTTP. Sebagai gantinya blok itu
 * diambil apa adanya, @include-nya diganti isi partial, lalu diurai Node.
 * Ini membuktikan gabungannya tetap JS yang sah di dalam IIFE.
 */

require __DIR__ . '/vendor/autoload.php';
$app = require __DIR__ . '/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$berkas = resource_path('views/pld2026/pembayaran.blade.php');
$baris  = file($berkas);

// Blok di antara (function () { dan })();
$mulai = null;
$akhir = null;
foreach ($baris as $i => $isi) {
    if ($mulai === null && strpos($isi, '(function () {') !== false) $mulai = $i;
    if ($mulai !== null && strpos($isi, '})();') !== false) { $akhir = $i; break; }
}

if ($mulai === null || $akhir === null) {
    exit("GAGAL: blok IIFE tidak ditemukan\n");
}

$blok = implode('', array_slice($baris, $mulai, $akhir - $mulai + 1));

$gagal = 0;

printf("Blok IIFE: baris %d–%d\n\n", $mulai + 1, $akhir + 1);

// 1. @include benar-benar berada di dalam blok.
$adaInclude = strpos($blok, "@include('pld2026._uang')") !== false;
printf("%s @include berada di dalam IIFE\n", $adaInclude ? 'ok  ' : 'GAGAL');
if (!$adaInclude) $gagal++;

// 2. Ganti @include dengan isi partial yang sudah dirender.
$partial = view('pld2026._uang')->render();
$js = str_replace("@include('pld2026._uang')", $partial, $blok);

// 3. Buang sisa directive Blade (blok @if session(...)).
$js = preg_replace('/^\s*@(if|else|elseif|endif)\b.*$/m', '', $js);
$js = preg_replace('/\{\{--[\s\S]*?--\}\}/', '', $js);

$sisa = [];
preg_match_all('/@\w+/', $js, $m);
if ($m[0]) $sisa = array_unique($m[0]);
printf("%s tidak ada sisa directive Blade%s\n",
    $sisa ? 'GAGAL' : 'ok  ', $sisa ? ' — ' . implode(', ', $sisa) : '');
if ($sisa) $gagal++;

// 4. Node mengurai hasil gabungannya.
$tmp = tempnam(sys_get_temp_dir(), 'bayar') . '.js';
file_put_contents($tmp, $js . "\nconsole.log('terurai');");
exec('node --check ' . escapeshellarg($tmp) . ' 2>&1', $keluar, $kode);
printf("%s gabungan JS lolos parser Node%s\n",
    $kode === 0 ? 'ok  ' : 'GAGAL', $kode === 0 ? '' : ' — ' . implode(' / ', $keluar));
if ($kode !== 0) $gagal++;
@unlink($tmp);

// 5. Urutannya benar: helper dulu, baru dipakai.
$posHelper = strpos($js, 'function pasangUang');
$posPakai  = strpos($js, 'pasangUang(inpNominal)');
$urut = $posHelper !== false && $posPakai !== false && $posHelper < $posPakai;
printf("%s pasangUang didefinisikan sebelum dipanggil\n", $urut ? 'ok  ' : 'GAGAL');
if (!$urut) $gagal++;

// 6. kupasUang terpasang pada submit formulir nominal, bukan di tempat lain.
$ok = (bool) preg_match('/inpNominal\.form\.addEventListener\(\s*\'submit\'[\s\S]{0,120}?kupasUang\(inpNominal\)/', $js);
printf("%s pemisah dikupas tepat saat formulir dikirim\n", $ok ? 'ok  ' : 'GAGAL');
if (!$ok) $gagal++;

echo "\n", $gagal === 0 ? "SEMUA COCOK\n" : "{$gagal} TIDAK COCOK\n";
