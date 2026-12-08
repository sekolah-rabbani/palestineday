<?php

/**
 * Alat bantu uji (SEMENTARA — hapus sesudah dipakai).
 *
 * Menjawab: saat panitia berada di bawah, dekat tombol "Lanjutkan" yang mati,
 * apakah kotak "belum diisi" ikut terlihat? Diukur pada lebar laptop dan
 * lebar ponsel, dengan halaman digulir sampai dasar formulir.
 *
 * Pemakaian: php __cek_letak.php
 */

$_SERVER['REQUEST_URI'] = '/pld2026/pendaftaran-ots';
$_SERVER['REQUEST_METHOD'] = 'GET';

require __DIR__ . '/vendor/autoload.php';

$app = require __DIR__ . '/bootstrap/app.php';
$app->instance('request', Illuminate\Http\Request::create($_SERVER['REQUEST_URI']));
Illuminate\Support\Facades\Facade::clearResolvedInstance('request');
$app->make(Illuminate\Contracts\Http\Kernel::class)->bootstrap();

$ID_PANITIA = 2428;

$app->forgetInstance('session.store');
$app->forgetInstance('redirect');
$app['auth']->forgetGuards();
$app['session']->forgetDrivers();

$store = $app['session']->driver();
$store->setId('ujiletak0000000000000000000000000000000001');
$store->start();
$store->put('login_panitia_' . sha1(Illuminate\Auth\SessionGuard::class), $ID_PANITIA);
$store->put('_token', 'tokenuji');
$store->save();

$request = Request::create('/pld2026/pendaftaran-ots', 'GET');
$request->setLaravelSession($store);
$request->headers->set('X-CSRF-TOKEN', 'tokenuji');

$response = $app->make(Illuminate\Contracts\Http\Kernel::class)->handle($request);
$html = $response->getContent();

$pengukur = <<<'JS'
<script>
(function () {
  // Matikan gulir halus: di headless, scroll-behavior:smooth membuat scrollTo()
  // tidak pernah selesai dan angkanya selalu terbaca 0.
  document.documentElement.style.scrollBehavior = 'auto';

  var lapor = [];

  function kotak(el) {
    if (!el) return null;
    var r = el.getBoundingClientRect();
    return {
      atas: Math.round(r.top),
      bawah: Math.round(r.bottom),
      tinggi: Math.round(r.height)
    };
  }

  function keadaan(tahap) {
    var k = document.getElementById('ringkas-galat');
    var b = document.getElementById('btn-lanjut');
    var t = document.getElementById('tombol-terkunci');
    var rk = kotak(k);
    var rb = kotak(b);
    var terlihat = function (r) {
      return r && r.bawah > 0 && r.atas < window.innerHeight;
    };
    lapor.push(tahap
      + ' | tinggiLayar=' + window.innerHeight
      + ' | ringkas=' + (rk ? rk.atas + '..' + rk.bawah : '-')
      + ' terlihat=' + terlihat(rk)
      + ' | tombol=' + (rb ? rb.atas + '..' + rb.bawah : '-')
      + ' terlihat=' + terlihat(rb)
      + ' | teksTerkunci=' + (t ? JSON.stringify(t.textContent) : '-'));
  }

  // Nomor diisi, nama peserta dan donasi sengaja dibiarkan kosong — keadaan
  // yang paling sering terjadi di depan antrean.
  var nomor = document.getElementById('no_kontak');
  nomor.value = '081320969090';
  nomor.dispatchEvent(new Event('input', { bubbles: true }));

  // Geometri: berapa lebar layar, seberapa lebar kolom isinya, dan berapa sisa
  // ruang kosong di kanan — itulah tempat panel melayang boleh duduk.
  var kepala = document.querySelector('header, .site-header, .kepala');
  var isi = document.getElementById('form-ots');
  var kartu = isi ? (isi.closest('.main-container') || isi.parentElement) : null;
  var r = function (x) { return x ? x.getBoundingClientRect() : null; };
  var rk = r(kartu);
  var rh = r(kepala);
  lapor.push('GEOMETRI lebar=' + window.innerWidth
    + ' el=' + (kartu ? (kartu.tagName + '.' + (kartu.className || '-')) : '-')
    + ' maxWidth=' + (kartu ? getComputedStyle(kartu).maxWidth : '-')
    + ' kolomKiri=' + (rk ? Math.round(rk.left) : '-')
    + ' kolomKanan=' + (rk ? Math.round(rk.right) : '-')
    + ' sisaKanan=' + (rk ? Math.round(window.innerWidth - rk.right) : '-'));

  // Seberapa lebar kartu isi yang sesungguhnya (tempat kolom-kolom berada).
  var contoh = document.getElementById('no_kontak');
  if (contoh) {
    var rc = contoh.closest('.kartu') || contoh;
    var rcc = rc.getBoundingClientRect();
    lapor.push('KARTU kiri=' + Math.round(rcc.left)
      + ' kanan=' + Math.round(rcc.right)
      + ' lebar=' + Math.round(rcc.width)
      + ' sisaKanan=' + Math.round(window.innerWidth - rcc.right));
  }

  keadaan('DI-ATAS');

  window.scrollTo(0, document.body.scrollHeight);
  keadaan('DI-BAWAH');

  document.title = 'HASIL|' + lapor.join(' || ');
})();
</script>
JS;

$chrome = 'C:\Program Files\Google\Chrome\Application\chrome.exe';

function ukur(string $chrome, string $html, string $pengukur, string $lebar): string
{
    $jalur = __DIR__ . '/public/__cek-letak-' . $lebar . '.html';
    file_put_contents($jalur, str_replace('</body>', $pengukur . '</body>', $html));

    $keluaran = shell_exec(
        escapeshellarg($chrome)
        . ' --headless=new --disable-gpu --no-sandbox --virtual-time-budget=5000'
        . ' --window-size=' . $lebar . ',900'
        . ' --dump-dom ' . escapeshellarg('file:///' . str_replace('\\', '/', $jalur))
        . ' 2>&1'
    );

    @unlink($jalur);

    return preg_match('#<title>HASIL\|([^<]*)</title>#', (string) $keluaran, $m)
        ? $m[1]
        : 'tidak-terbaca';
}

echo "=== Laptop (1280) ===\n";
echo ukur($chrome, $html, $pengukur, '1280') . "\n\n";
echo "=== Ponsel (390) ===\n";
echo ukur($chrome, $html, $pengukur, '390') . "\n";
