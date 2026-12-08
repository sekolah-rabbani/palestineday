<?php
// Pengukur tepi tinta. WAJIB imagepalettetotruecolor() dulu: keluaran tiket
// disimpan sebagai PNG palet, dan imagecolorat() pada PNG palet mengembalikan
// INDEKS palet, bukan RGB — angka yang keluar kalau lupa akan tampak masuk
// akal tapi sepenuhnya salah.
function buka($berkas) { $im = imagecreatefrompng($berkas); imagepalettetotruecolor($im); return $im; }

function tepi($im, $x0, $y0, $x1, $y1) {
    $minx = PHP_INT_MAX; $maxx = -1; $miny = PHP_INT_MAX; $maxy = -1; $n = 0;
    for ($y = $y0; $y <= $y1; $y++) for ($x = $x0; $x <= $x1; $x++) {
        $c = imagecolorat($im, $x, $y);
        $r = ($c >> 16) & 255; $g = ($c >> 8) & 255; $b = $c & 255;
        $coral = $r > 170 && $g < 130 && $b < 130;
        $hitam = $r < 90 && $g < 90 && $b < 90;
        if ($coral || $hitam) {
            $n++;
            if ($x < $minx) $minx = $x; if ($x > $maxx) $maxx = $x;
            if ($y < $miny) $miny = $y; if ($y > $maxy) $maxy = $y;
        }
    }
    return $n ? [$minx, $miny, $maxx, $maxy, $n] : null;
}

// Jendela ukur sengaja dipendekkan sebelum dekorasi tepi kanan templat.
$target = [
    'nilai ID'      => [[340, 1780, 1330, 1880], [395, 1806, 1204, 1853]],
    'nilai NAMA'    => [[1345, 1765, 2200, 1935], [1365, 1786, 2044, 1915]],
    'baris ringkas' => [[600, 2035, 1950, 2130], [980, 2051, 1518, 2116]],
];

foreach ($argv as $i => $berkas) {
    if ($i === 0) continue;
    $im = buka($berkas);
    echo "== " . basename($berkas) . "\n";
    foreach ($target as $nama => $t) {
        [$jendela, $acu] = $t;
        $u = tepi($im, $jendela[0], $jendela[1], $jendela[2], $jendela[3]);
        if (!$u) { echo "   $nama: tidak ada tinta\n"; continue; }
        printf("   %-14s kita x %4d..%4d y %4d..%4d  | contoh x %4d..%4d y %4d..%4d | delta kiri %+3d atas %+3d lebar %+4d\n",
            $nama, $u[0], $u[2], $u[1], $u[3], $acu[0], $acu[2], $acu[1], $acu[3],
            $u[0] - $acu[0], $u[1] - $acu[1], ($u[2] - $u[0]) - ($acu[2] - $acu[0]));
    }
}
