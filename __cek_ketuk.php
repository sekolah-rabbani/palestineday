<?php

/**
 * Alat bantu uji (SEMENTARA — hapus sesudah dipakai).
 *
 * Menguji dua hal yang tidak terlihat di tangkapan layar:
 *   1. mengetuk tombol "Lanjutkan" yang MATI melompat ke kolom pertama yang
 *      kurang — sebelumnya ketukan itu tidak melakukan apa pun;
 *   2. mengetuk tombol lain di bilah yang sama ("Peringatan") TIDAK ikut
 *      melompat, karena penangannya duduk di bilah, bukan di tombolnya.
 *
 * Pemakaian: php __cek_ketuk.php
 */

$_SERVER['REQUEST_URI'] = '/pld2026/pendaftaran-ots';
$_SERVER['REQUEST_METHOD'] = 'GET';

require __DIR__ . '/vendor/autoload.php';

$app = require __DIR__ . '/bootstrap/app.php';
$app->instance('request', Illuminate\Http\Request::create($_SERVER['REQUEST_URI']));
Illuminate\Support\Facades\Facade::clearResolvedInstance('request');
$app->make(Illuminate\Contracts\Http\Kernel::class)->bootstrap();

$gagal = 0;

function cek(string $nama, bool $benar, string $catatan = '')
{
    global $gagal;

    if ($benar) {
        echo "  OK    $nama\n";
        return;
    }

    $gagal++;
    echo "  GAGAL $nama" . ($catatan !== '' ? " — $catatan" : '') . "\n";
}

$app->forgetInstance('session.store');
$app->forgetInstance('redirect');
$app['auth']->forgetGuards();
$app['session']->forgetDrivers();

$store = $app['session']->driver();
$store->setId('ujiketuk0000000000000000000000000000000001');
$store->start();
$store->put('login_panitia_' . sha1(Illuminate\Auth\SessionGuard::class), 2428);
$store->put('_token', 'tokenuji');
$store->save();

$request = Request::create('/pld2026/pendaftaran-ots', 'GET');
$request->setLaravelSession($store);
$request->headers->set('X-CSRF-TOKEN', 'tokenuji');

$html = $app->make(Illuminate\Contracts\Http\Kernel::class)->handle($request)->getContent();

$penggerak = <<<'JS'
<script>
(function () {
  var lapor = [];

  var btn = document.getElementById('btn-lanjut');
  var bilah = btn.closest('.ots-bilah');
  var btnIngat = document.getElementById('btn-ingat');
  var kotak = document.getElementById('ringkas-galat');

  function tengah(el) {
    var r = el.getBoundingClientRect();
    return { x: r.left + r.width / 2, y: r.top + r.height / 2 };
  }

  function ketuk(el) {
    var t = tengah(el);
    // Klik disintesis di koordinatnya: penangan di bilah memang membaca
    // koordinat, jadi klik yang tidak membawa koordinat tidak mengujinya.
    el.dispatchEvent(new MouseEvent('click', {
      bubbles: true, cancelable: true, clientX: t.x, clientY: t.y, view: window
    }));
  }

  // Keadaan awal: hanya nomor yang diisi, jadi dua kolom kurang.
  var nomor = document.getElementById('no_kontak');
  nomor.value = '081320969090';
  nomor.dispatchEvent(new Event('input', { bubbles: true }));

  lapor.push('tombolMati=' + btn.disabled);
  lapor.push('daftarKurang=' + document.getElementById('ringkas-galat-daftar').children.length);

  // Fokus dijauhkan lebih dulu, supaya perpindahan fokus yang terukur memang
  // akibat ketukan, bukan sisa dari pengisian nomor di atas.
  /* blur(), bukan body.focus(): <body> tidak fokusable, jadi memanggil
     focus() padanya tidak memindahkan apa pun dan activeElement tetap kolom
     yang tadi difokuskan — probe-nya jadi tidak bisa membedakan "penangannya
     tidak jalan" dari "fokusnya memang tidak pernah berpindah". */
  if (document.activeElement) document.activeElement.blur();

  ketuk(btn);
  var aktif = document.activeElement;
  lapor.push('setelahKetukTombol=' + (aktif ? (aktif.name || aktif.id || aktif.tagName) : '-'));

  /* Sekarang ketuk tombol lain di bilah yang sama. Yang diperiksa BUKAN
     "fokus mendarat di tombol peringatan": dispatchEvent tidak menjalankan
     pemindahan fokus bawaan peramban, jadi tombol yang diketuk secara
     tersintesis memang tidak pernah menerima fokus — mengharapkannya di situ
     berarti memeriksa perilaku Chrome, bukan perilaku halaman ini. Yang
     diperiksa: fokusnya TIDAK melompat ke kolom yang kurang, karena itulah
     yang terjadi kalau penangan ketukan di bilah tidak memeriksa letak
     ketukan terhadap kotak tombolnya. */
  if (document.activeElement) document.activeElement.blur();
  ketuk(btnIngat);
  var aktif2 = document.activeElement;
  lapor.push('setelahKetukPeringatan='
    + (aktif2 ? (aktif2.name || aktif2.id || aktif2.tagName) : '-'));

  // Kotak daftarnya sendiri harus masih ada (tombol "Peringatan" membuka modal,
  // bukan menyembunyikan kotak ini).
  lapor.push('kotakTerlihat=' + !kotak.hidden);

  document.title = 'HASIL|' + lapor.join('|');
})();
</script>
JS;

$jalur = __DIR__ . '/public/__cek-ketuk.html';
file_put_contents($jalur, str_replace('</body>', $penggerak . '</body>', $html));

$chrome = 'C:\Program Files\Google\Chrome\Application\chrome.exe';

$keluaran = shell_exec(
    escapeshellarg($chrome)
    . ' --headless=new --disable-gpu --no-sandbox --virtual-time-budget=5000'
    . ' --window-size=1280,900'
    . ' --dump-dom ' . escapeshellarg('file:///' . str_replace('\\', '/', $jalur))
    . ' 2>&1'
);

preg_match('#<title>HASIL\|([^<]*)</title>#', (string) $keluaran, $m);
$hasil = $m[1] ?? 'tidak-terbaca';

echo "=== Ketukan pada tombol mati ===\n";
echo "  $hasil\n";

cek('tombol mati saat masih ada yang kurang', strpos($hasil, 'tombolMati=true') !== false);
cek('daftar kurang terisi', strpos($hasil, 'daftarKurang=2') !== false);
cek('ketukan pada tombol mati memindahkan fokus ke kolom pertama yang kurang',
    strpos($hasil, 'setelahKetukTombol=no_kontak') !== false
    || strpos($hasil, 'setelahKetukTombol=peserta') !== false);
cek('ketukan pada tombol lain TIDAK ikut melompat ke kolom yang kurang',
    strpos($hasil, 'setelahKetukPeringatan=no_kontak') === false
    && strpos($hasil, 'setelahKetukPeringatan=peserta') === false);
cek('kotak daftar tetap terlihat', strpos($hasil, 'kotakTerlihat=true') !== false);

@unlink($jalur);

echo "\n=== RINGKASAN: " . ($gagal === 0 ? 'semua lulus' : "$gagal gagal") . " ===\n";

exit($gagal === 0 ? 0 : 1);
