<?php
require __DIR__.'/vendor/autoload.php';
use BaconQrCode\Common\ErrorCorrectionLevel;
use BaconQrCode\Encoder\Encoder;

const TEMPLATE = __DIR__.'/assets/images/pld2026/tiket_kehadiran_template.png';
const FONT     = __DIR__.'/assets/fonts/HelloMonday.ttf';
const CORAL    = 0xE35656;
const TINTA    = 0x000000;

// Tata letak — semua dalam koordinat template 2501x4096
$L = [
    'id'      => ['x' => 395,  'baseline' => 1852, 'size' => 45, 'maks' => 905,  'min' => 26, 'warna' => CORAL],
    'nama'    => ['x' => 1365, 'baseline' => 1879, 'size' => 86, 'maks' => 1015, 'min' => 40, 'warna' => CORAL],
    'ringkas' => ['tengah'=> 1250, 'baseline' => 2096, 'size' => 41, 'maks' => 1800, 'min' => 24, 'warna' => TINTA],
    'kotakQr' => ['x1' => 532, 'y1' => 2369, 'x2' => 2028, 'y2' => 3748],
    'marginQr'=> 4,
    'insetQr' => 80,
];

function lebar($size, $teks) { $b = imagettfbbox($size, 0, FONT, $teks); return abs($b[2]-$b[0]); }
function muatkan($teks, $size, $maks, $min) {
    while ($size > $min && lebar($size, $teks) > $maks) $size -= 1;
    if (lebar($size, $teks) <= $maks) return [$teks, $size];
    $n = mb_strlen($teks, 'UTF-8');
    while ($n > 4) { $n--; $calon = rtrim(mb_substr($teks,0,$n,'UTF-8')).'...'; if (lebar($size,$calon) <= $maks) return [$calon, $size]; }
    return [$teks, $size];
}

$contoh = [
    'muatan' => 'PLD26INSBG202609230001',
    'id_pendaftaran' => 'PLD26INSBG202609230001',
    'nama_utama' => 'Tri +2 lainnya',
    'baris_ringkas' => '3 peserta · SD Subang',
];

$img = @imagecreatefrompng(TEMPLATE);
if (!$img) { fwrite(STDERR, "template gagal dibuka\n"); exit(1); }
imagepalettetotruecolor($img);
imagealphablending($img, true);
imagesavealpha($img, true);
$W = imagesx($img); $H = imagesy($img);
echo "kanvas {$W}x{$H}\n";

function warna($img, $hex) { return imagecolorallocate($img, ($hex>>16)&255, ($hex>>8)&255, $hex&255); }

// --- nilai ID
[$t,$s] = muatkan($contoh['id_pendaftaran'], $L['id']['size'], $L['id']['maks'], $L['id']['min']);
$b = imagettfbbox($s,0,FONT,$t);
imagettftext($img, $s, 0, $L['id']['x'] - $b[0], $L['id']['baseline'], warna($img,$L['id']['warna']), FONT, $t);
printf("ID      size %d lebar %d\n", $s, abs($b[2]-$b[0]));

// --- nilai NAMA
[$t,$s] = muatkan($contoh['nama_utama'], $L['nama']['size'], $L['nama']['maks'], $L['nama']['min']);
$b = imagettfbbox($s,0,FONT,$t);
imagettftext($img, $s, 0, $L['nama']['x'] - $b[0], $L['nama']['baseline'], warna($img,$L['nama']['warna']), FONT, $t);
printf("NAMA    size %d lebar %d\n", $s, abs($b[2]-$b[0]));

// --- baris ringkas
[$t,$s] = muatkan($contoh['baris_ringkas'], $L['ringkas']['size'], $L['ringkas']['maks'], $L['ringkas']['min']);
$b = imagettfbbox($s,0,FONT,$t);
$x = $L['ringkas']['tengah'] - (int)round(abs($b[2]-$b[0])/2) - $b[0];
imagettftext($img, $s, 0, $x, $L['ringkas']['baseline'], warna($img,$L['ringkas']['warna']), FONT, $t);
printf("RINGKAS size %d lebar %d\n", $s, abs($b[2]-$b[0]));

// --- QR di dalam kotak kuning, modul langsung di atas kuning
$m = Encoder::encode($contoh['muatan'], ErrorCorrectionLevel::M())->getMatrix();
$modul = $m->getWidth();
$total = $modul + $L['marginQr']*2;
$kx = $L['kotakQr']['x2'] - $L['kotakQr']['x1'] + 1;
$ky = $L['kotakQr']['y2'] - $L['kotakQr']['y1'] + 1;
$tersedia = min($kx, $ky) - $L['insetQr']*2;
$skala = (int) floor($tersedia / $total);
$sisi = $skala * $total;
$mulaiX = $L['kotakQr']['x1'] + (int)round(($kx - $sisi)/2);
$mulaiY = $L['kotakQr']['y1'] + (int)round(($ky - $sisi)/2);
$hitam = warna($img, TINTA);
for ($my=0;$my<$modul;$my++) for ($mx=0;$mx<$modul;$mx++) {
    if ($m->get($mx,$my) !== 1) continue;
    $px = $mulaiX + ($mx+$L['marginQr'])*$skala;
    $py = $mulaiY + ($my+$L['marginQr'])*$skala;
    imagefilledrectangle($img,$px,$py,$px+$skala-1,$py+$skala-1,$hitam);
}
printf("QR      modul %d total %d skala %d sisi %d di (%d,%d)  kotak %dx%d\n",$modul,$total,$skala,$sisi,$mulaiX,$mulaiY,$kx,$ky);

$t0 = microtime(true);
imagepng($img, __DIR__.'/__tiket-coba.png', 6);
printf("simpan %d KB dalam %.2f s\n", filesize(__DIR__.'/__tiket-coba.png')/1024, microtime(true)-$t0);
