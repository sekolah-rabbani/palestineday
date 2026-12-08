<?php
/**
 * Alat bantu uji (SEMENTARA — hapus sesudah dipakai).
 *
 * Membandingkan normalisasi + pemeriksaan nomor WA di sisi PHP dengan salinan
 * JavaScript-nya di halaman OTS. Keduanya HARUS menjawab sama untuk setiap
 * masukan; kalau berbeda, halaman mengizinkan kiriman yang akan ditolak server
 * — dan panitia hanya melihat halamannya kembali tanpa penjelasan.
 *
 * Pemakaian: php __cek_kontak.php
 */
require __DIR__ . '/vendor/autoload.php';

$masukan = [
    '081320969090', '81320969090', '+62 813 2096 9090', '0813-2096-9090',
    '6281320969090', '62081320969090', '+62 0813 2096 9090', '620813-2096-9090',
    '0211234567', '12345', '0813209690901', '',
];

$js = <<<'JS'
<script>
(function () {
  var POLA_KONTAK = @json(\App\Services\Pld2026Uang::POLA_KONTAK);
  function normalisasiKontak(nomor) {
    var angka = String(nomor).replace(/[^0-9]/g, '');
    if (angka.indexOf('0') === 0) return '62' + angka.slice(1);
    if (angka.indexOf('8') === 0) return '62' + angka;
    if (angka.indexOf('620') === 0) return '62' + angka.slice(3);
    if (angka.indexOf('628') === 0) return angka;
    return angka;
  }
  function kontakSah(nomor) {
    return new RegExp(POLA_KONTAK.replace(/^\//, '').replace(/\/$/, '')).test(normalisasiKontak(nomor));
  }
  var masuk = @json($masukan);
  var keluar = [];
  for (var i = 0; i < masuk.length; i++) {
    keluar.push(normalisasiKontak(masuk[i]) + '|' + (kontakSah(masuk[i]) ? 'sah' : 'tolak'));
  }
  document.title = 'HASIL|' + keluar.join('@@');
})();
</script>
JS;

/* KEDUA placeholder harus diganti. Kalau hanya daftar masukannya yang diganti,
 * direktif @json milik POLA_KONTAK tertinggal apa adanya di dalam <script> dan
 * menjadi galat sintaks JavaScript — skripnya berhenti sebelum melapor, dan
 * yang terlihat hanya kolom JS yang kosong. */
$sumber = '<!doctype html><html><head><meta charset="utf-8"><title>x</title></head><body>'
    . str_replace(
        ['@json(\App\Services\Pld2026Uang::POLA_KONTAK)', '@json($masukan)'],
        [json_encode(App\Services\Pld2026Uang::POLA_KONTAK), json_encode($masukan)],
        $js
    )
    . '</body></html>';
$jalur = __DIR__ . '/public/__cek-kontak.html';
file_put_contents($jalur, $sumber);

$chrome = 'C:\Program Files\Google\Chrome\Application\chrome.exe';
$keluaran = shell_exec(
    escapeshellarg($chrome)
    . ' --headless=new --disable-gpu --no-sandbox --virtual-time-budget=5000'
    . ' --dump-dom ' . escapeshellarg('file:///' . strtr($jalur, DIRECTORY_SEPARATOR, '/'))
    . ' 2>&1'
);

preg_match('#<title>HASIL\|([^<]*)</title>#', (string) $keluaran, $m);
$keluarJs = explode('@@', $m[1] ?? '');

echo str_pad('masukan', 20) . str_pad('JS', 28) . str_pad('PHP', 28) . "beda?\n";
echo str_repeat('-', 88) . "\n";

$beda = 0;

foreach ($masukan as $i => $nilai) {
    $normPhp = App\Services\Pld2026Uang::normalisasiKontak($nilai);
    $sahPhp = App\Services\Pld2026Uang::pesanKontak($nilai) === null;

    [$normJs, $sahJs] = array_pad(explode('|', $keluarJs[$i] ?? '|'), 2, '?');

    $kolomJs = $normJs . ' ' . $sahJs;
    $kolomPhp = $normPhp . ' ' . ($sahPhp ? 'sah' : 'tolak');
    $sama = $kolomJs === $kolomPhp;

    if (! $sama) $beda++;

    echo str_pad($nilai === '' ? '(kosong)' : $nilai, 20)
        . str_pad($kolomJs, 28)
        . str_pad($kolomPhp, 28)
        . ($sama ? '' : '  <<< BEDA') . "\n";
}

@unlink($jalur);
echo "\n" . ($beda === 0 ? 'semua sama' : "$beda masukan berbeda") . "\n";
