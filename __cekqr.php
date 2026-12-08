<?php
require __DIR__.'/vendor/autoload.php';
use BaconQrCode\Common\ErrorCorrectionLevel;
use BaconQrCode\Encoder\Encoder;

// Samakan dengan konstanta di Pld2026TiketGambar.
const KOTAK_X1 = 532; const KOTAK_Y1 = 2369; const KOTAK_X2 = 2028; const KOTAK_Y2 = 3748;
const QR_MARGIN = 4;  const QR_INSET = 80;

$berkas = $argv[1];
$muatan = $argv[2];

$im = imagecreatefrompng($berkas);
imagepalettetotruecolor($im);   // keluaran tiket adalah PNG palet

$m = Encoder::encode($muatan, ErrorCorrectionLevel::M())->getMatrix();
$modul = $m->getWidth();
$total = $modul + QR_MARGIN * 2;

$lw = KOTAK_X2 - KOTAK_X1 + 1; $lh = KOTAK_Y2 - KOTAK_Y1 + 1;
$tersedia = min($lw, $lh) - QR_INSET * 2;
$skala = (int) floor($tersedia / $total);
$sisi = $skala * $total;
$mulaiX = KOTAK_X1 + (int) round(($lw - $sisi) / 2);
$mulaiY = KOTAK_Y1 + (int) round(($lh - $sisi) / 2);

$salah = 0; $diperiksa = 0; $contohSalah = [];
for ($my = 0; $my < $modul; $my++) {
    for ($mx = 0; $mx < $modul; $mx++) {
        // titik tengah modul
        $px = $mulaiX + ($mx + QR_MARGIN) * $skala + intdiv($skala, 2);
        $py = $mulaiY + ($my + QR_MARGIN) * $skala + intdiv($skala, 2);
        $c = imagecolorat($im, $px, $py);
        $r = ($c>>16)&255; $g = ($c>>8)&255; $b = $c&255;
        $gelap = ($r + $g + $b) < 200;   // hitam vs kuning
        $harus = $m->get($mx, $my) === 1;
        $diperiksa++;
        if ($gelap !== $harus) {
            $salah++;
            if (count($contohSalah) < 5) $contohSalah[] = "($mx,$my) harap=".($harus?'gelap':'terang')." dapat=".($gelap?'gelap':'terang');
        }
    }
}

printf("%s\n  modul %dx%d  skala %d  sisi %d px  modul diperiksa %d\n",
    basename($berkas), $modul, $modul, $skala, $sisi, $diperiksa);
printf("  modul salah: %d %s\n", $salah, $salah ? '-> '.implode(', ', $contohSalah) : '(semua cocok)');

// zona tenang: periksa 4 modul di luar kode harus kuning (terang)
$pinggir = 0; $pinggirSalah = 0;
for ($i = 0; $i < $modul; $i++) {
    foreach ([[-1, $i], [$modul, $i], [$i, -1], [$i, $modul]] as [$ox, $oy]) {
        $px = $mulaiX + ($ox + QR_MARGIN) * $skala + intdiv($skala, 2);
        $py = $mulaiY + ($oy + QR_MARGIN) * $skala + intdiv($skala, 2);
        $c = imagecolorat($im, $px, $py);
        if ((($c>>16)&255) + (($c>>8)&255) + ($c&255) < 200) $pinggirSalah++;
        $pinggir++;
    }
}
printf("  zona tenang: %d dari %d titik pinggir gelap (harus 0)\n", $pinggirSalah, $pinggir);

// skala harus bilangan bulat -> tidak ada resampling
printf("  skala bilangan bulat: %s\n", $sisi === $skala * $total ? 'ya' : 'TIDAK');
