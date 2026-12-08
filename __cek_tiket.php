<?php
/**
 * Skrip sekali pakai: buktikan QR di dalam PNG tiket benar-benar SAMA PERSIS
 * dengan matriks yang dihasilkan BaconQrCode — bukan sekadar "kelihatan
 * seperti QR".
 *
 * Caranya: hitung ulang letak tiap modul memakai konstanta yang sama seperti
 * Pld2026TiketGambar, lalu sampel warna di titik tengah modul. Satu modul
 * meleset saja sudah menandakan gambarnya tidak bisa dipindai.
 *
 * Hapus berkas ini setelah dipakai.
 */

require __DIR__ . '/vendor/autoload.php';

use BaconQrCode\Common\ErrorCorrectionLevel;
use BaconQrCode\Encoder\Encoder;

$berkas = $argv[1] ?? null;
$muatan = $argv[2] ?? null;

if (! $berkas || ! $muatan) {
    fwrite(STDERR, "pakai: php __cek_tiket.php <berkas.png> <muatan>\n");
    exit(2);
}

// --- Konstanta, disalin dari Pld2026TiketGambar ---
const LEBAR        = 720;
const SISI_BLOK_QR = 360;
const MARGIN_QR    = 2;
const QR_X1        = (LEBAR - SISI_BLOK_QR) / 2;   // 180
const QR_Y1        = 760;
const INSET        = 14;

$img = imagecreatefrompng($berkas);
if (! $img) {
    fwrite(STDERR, "tidak bisa membuka {$berkas}\n");
    exit(1);
}

$i = getimagesize($berkas);
echo "berkas : {$berkas}\n";
echo "ukuran : {$i[0]}x{$i[1]}\n\n";

$matriks = Encoder::encode($muatan, ErrorCorrectionLevel::M())->getMatrix();
$modul   = $matriks->getWidth();

$total   = $modul + MARGIN_QR * 2;
$skala   = (int) floor((SISI_BLOK_QR - INSET * 2) / $total);
$sisi    = $skala * $total;
$mulaiX  = QR_X1 + (int) round((SISI_BLOK_QR - $sisi) / 2);
$mulaiY  = QR_Y1 + (int) round((SISI_BLOK_QR - $sisi) / 2);

printf("muatan : %s\n", $muatan);
printf("matriks: %d x %d modul, skala %d px, mulai (%d,%d)\n\n", $modul, $modul, $skala, $mulaiX, $mulaiY);

$salah = 0;
$gelap = 0;

for ($my = 0; $my < $modul; $my++) {
    for ($mx = 0; $mx < $modul; $mx++) {
        // Titik tengah modul — jauh dari tepi, jadi aman dari pembulatan.
        $px = $mulaiX + ($mx + MARGIN_QR) * $skala + (int) ($skala / 2);
        $py = $mulaiY + ($my + MARGIN_QR) * $skala + (int) ($skala / 2);

        $rgb = imagecolorat($img, $px, $py);
        // Modul dianggap gelap kalau kecerahannya rendah.
        $terang = (($rgb >> 16 & 0xFF) + ($rgb >> 8 & 0xFF) + ($rgb & 0xFF)) / 3;
        $gelapDiGambar = $terang < 128;

        $harusGelap = $matriks->get($mx, $my) === 1;
        if ($harusGelap) {
            $gelap++;
        }

        if ($gelapDiGambar !== $harusGelap) {
            $salah++;
            if ($salah <= 5) {
                printf("  beda di modul (%d,%d): gambar=%s seharusnya=%s\n",
                    $mx, $my,
                    $gelapDiGambar ? 'gelap' : 'terang',
                    $harusGelap ? 'gelap' : 'terang');
            }
        }
    }
}

printf("modul gelap : %d dari %d\n", $gelap, $modul * $modul);
printf("modul salah : %d  %s\n", $salah, $salah === 0 ? '— OK, QR sama persis' : '— TIDAK COCOK');

// Zona tenang: 2 modul putih mengelilingi QR harus benar-benar putih.
$tenangBersih = true;
$q0x = $mulaiX;
$q0y = $mulaiY;
for ($t = 0; $t < MARGIN_QR * $skala; $t++) {
    foreach ([[$q0x + $t, $q0y + $t], [$mulaiX + $sisi - 1 - $t, $q0y + $t],
              [$q0x + $t, $mulaiY + $sisi - 1 - $t], [$mulaiX + $sisi - 1 - $t, $mulaiY + $sisi - 1 - $t]] as $p) {
        $rgb = imagecolorat($img, $p[0], $p[1]);
        if ((($rgb >> 16 & 0xFF) + ($rgb >> 8 & 0xFF) + ($rgb & 0xFF)) / 3 < 128) {
            $tenangBersih = false;
        }
    }
}
echo "zona tenang : " . ($tenangBersih ? "putih bersih — OK\n" : "ADA TINTA — QR bisa gagal dipindai\n");

imagedestroy($img);
exit($salah === 0 && $tenangBersih ? 0 : 1);
