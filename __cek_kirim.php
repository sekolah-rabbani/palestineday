<?php

/**
 * Alat bantu uji (SEMENTARA — hapus sesudah dipakai).
 *
 * Menjawab: apa yang SEBENARNYA dikirim peramban saat "Lanjutkan ke
 * Konfirmasi" ditekan, dan apa jawaban server atas kiriman itu?
 *
 * Caranya dua tahap, karena berkas uji ini dimuat lewat `file://` sehingga
 * tidak boleh benar-benar menyeberang ke `http://`:
 *   1. di peramban, isi seluruh kolom wajib seperti panitia mengisinya, lalu
 *      bekukan kiriman (`preventDefault`) dan laporkan isi `FormData`;
 *   2. di PHP, kirim pasangan itu apa adanya ke kernel HTTP dan laporkan ke
 *      mana server mengalihkan, beserta galat yang ia titipkan.
 *
 * Pemakaian: php __cek_kirim.php
 */

$_SERVER['REQUEST_URI'] = '/pld2026/pendaftaran-ots';
$_SERVER['REQUEST_METHOD'] = 'GET';

require __DIR__ . '/vendor/autoload.php';

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Facade;
use Illuminate\Auth\SessionGuard;
use Illuminate\Contracts\Http\Kernel;

$app = require __DIR__ . '/bootstrap/app.php';
$app->instance('request', Request::create($_SERVER['REQUEST_URI']));
Facade::clearResolvedInstance('request');
$app->make(Kernel::class)->bootstrap();

$app->forgetInstance('session.store');
$app->forgetInstance('redirect');
$app['auth']->forgetGuards();
$app['session']->forgetDrivers();

$store = $app['session']->driver();
$store->setId('ujikirim0000000000000000000000000000001');
$store->start();
$store->put('login_panitia_' . sha1(SessionGuard::class), 2428);
$store->save();

$request = Request::create('/pld2026/pendaftaran-ots', 'GET');
$request->setLaravelSession($store);
$html = $app->make(Kernel::class)->handle($request)->getContent();

$penggerak = <<<'JS'
<script>
(function () {
  var form = document.getElementById('form-ots');
  var btn = document.getElementById('btn-lanjut');
  var lapor = [];

  function isi(nama, nilai) {
    var k = form.querySelector('[name="' + nama + '"]');
    if (!k) { lapor.push('TIDAK-ADA:' + nama); return; }
    if (k.type === 'checkbox' || k.type === 'radio') { k.checked = true; }
    else { k.value = nilai; }
    k.dispatchEvent(new Event('input', { bubbles: true }));
    k.dispatchEvent(new Event('change', { bubbles: true }));
  }

  // Diisi seperti panitia mengisi: apa adanya, tanpa menormalkan apa pun.
  isi('no_kontak', '081320969090');
  isi('peserta[0][nama_lengkap]', 'Uji Kirim Satu');
  isi('donasi', '10000');
  isi('setuju_kebenaran', '1');
  isi('setuju_dokumentasi', '1');

  lapor.push('tombolMati=' + btn.disabled);
  lapor.push('kurang=' + document.getElementById('ringkas-galat-daftar').children.length);

  // Bekukan kiriman supaya halaman tidak menyeberang, lalu laporkan isinya.
  var isiKiriman = '';
  form.addEventListener('submit', function (e) {
    e.preventDefault();
    var fd = new FormData(form);
    var pasangan = [];
    fd.forEach(function (v, k) { pasangan.push(k + '=' + v); });
    /* Pemisahnya '@@', bukan ' & ': --dump-dom meng-escape tanda
    dan menjadi &amp;, sehingga pemisah berspasi tidak pernah cocok dan
    seluruh kiriman terbaca sebagai SATU pasangan. */
    document.title = 'HASIL|' + lapor.join('|') + '|KIRIMAN|' + pasangan.join('@@');
  });

  btn.click();
})();
</script>
JS;

$jalur = __DIR__ . '/public/__cek-kirim.html';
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

echo "=== Yang dikirim peramban ===\n";
echo "  $hasil\n\n";

// Pisahkan kiriman dari laporan keadaan.
$bagian = explode('|KIRIMAN|', $hasil);
$kiriman = [];
if (isset($bagian[1])) {
    /* Lewat parse_str(), bukan dengan memasang kunci apa adanya: nama kolom
     * bersarang ("peserta[0][nama_lengkap]") hanya menjadi array bersarang
     * kalau diuraikan dari rangkaian kueri. Dipasang sebagai kunci literal, ia
     * sampai ke server sebagai kunci datar dan `$request->peserta` menjadi
     * null — server lalu mengeluh "Minimal satu peserta harus diisi" padahal
     * peramban mengirim namanya dengan benar. */
    $kueri = str_replace('@@', '&', $bagian[1]);
    parse_str($kueri, $kiriman);
}

if (! $kiriman) {
    echo "Tidak ada kiriman yang terbaca — penangan submit tidak pernah jalan.\n";
    @unlink($jalur);
    exit(1);
}

// Kirim pasangan itu apa adanya ke server.
$store2 = $app['session']->driver();
$store2->setId('ujikirim0000000000000000000000000000002');
$store2->start();
$store2->put('login_panitia_' . sha1(SessionGuard::class), 2428);
$store2->save();

$kiriman['_token'] = $store2->token();

$app->forgetInstance('redirect');
$app['auth']->forgetGuards();

$req = Request::create('/pld2026/pendaftaran-ots', 'POST', $kiriman);
$req->setLaravelSession($store2);
$balas = $app->make(Kernel::class)->handle($req);

echo "=== Jawaban server atas kiriman itu ===\n";
echo "  HTTP " . $balas->getStatusCode()
    . "  ke " . ($balas->headers->get('Location') ?: '(tanpa Location)') . "\n";

$kantong = $store2->get('errors');
$kantong = $kantong ? $kantong->getBag('default') : null;
echo "  galat: " . ($kantong ? implode(' | ', $kantong->all()) : '(tidak ada)') . "\n";

@unlink($jalur);
