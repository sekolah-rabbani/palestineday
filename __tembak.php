<?php

/**
 * Alat bantu uji (SEMENTARA — hapus sesudah dipakai).
 *
 * Menangkap layar halaman OTS pada lebar laptop dan lebar ponsel, dengan
 * kolom-kolom penting sengaja dikosongkan supaya penjaga tombol menyala.
 * Tangkapannya untuk DILIHAT, bukan diukur: penanda wajib, kotak "belum
 * diisi", dan panel melayang dinilai dengan mata.
 *
 * Pemakaian: php __tembak.php <nama-berkas>
 */

$_SERVER['REQUEST_URI'] = '/pld2026/pendaftaran-ots';
$_SERVER['REQUEST_METHOD'] = 'GET';

require __DIR__ . '/vendor/autoload.php';

$app = require __DIR__ . '/bootstrap/app.php';
$app->instance('request', Illuminate\Http\Request::create($_SERVER['REQUEST_URI']));
Illuminate\Support\Facades\Facade::clearResolvedInstance('request');
$app->make(Illuminate\Contracts\Http\Kernel::class)->bootstrap();

$nama = $argv[1] ?? 'cek';

$app->forgetInstance('session.store');
$app->forgetInstance('redirect');
$app['auth']->forgetGuards();
$app['session']->forgetDrivers();

$store = $app['session']->driver();
$store->setId('ujitembak000000000000000000000000000000001');
$store->start();
$store->put('login_panitia_' . sha1(Illuminate\Auth\SessionGuard::class), 2428);
$store->put('_token', 'tokenuji');
$store->save();

$request = Request::create('/pld2026/pendaftaran-ots', 'GET');
$request->setLaravelSession($store);
$request->headers->set('X-CSRF-TOKEN', 'tokenuji');

$html = $app->make(Illuminate\Contracts\Http\Kernel::class)->handle($request)->getContent();

/* Pengatur keadaan: isi nomor saja, biarkan nama peserta dan donasi kosong —
   persis keadaan yang membuat tombol mati dan kotak peringatan muncul. */
$pengatur = <<<'JS'
<script>
(function () {
  document.documentElement.style.scrollBehavior = 'auto';

  var nomor = document.getElementById('no_kontak');
  nomor.value = '081320969090';
  nomor.dispatchEvent(new Event('input', { bubbles: true }));

  /* SENGAJA TIDAK menggulir. Chrome headless menembak dari ATAS dokumen dan
     mengabaikan posisi gulir, jadi menggulir hanya menghasilkan tangkapan
     bagian yang salah — seluruhnya latar lavender tanpa satu pun kartu.
     Panel melayangnya sendiri `position:fixed`, jadi ia muncul di tangkapan
     tanpa perlu digulir. */
})();
</script>
JS;

$chrome = 'C:\Program Files\Google\Chrome\Application\chrome.exe';

foreach (['laptop' => '1280,900', 'ponsel' => '500,900'] as $sebutan => $ukuran) {
    $jalur = __DIR__ . '/public/__tembak-' . $nama . '-' . $sebutan . '.html';
    $png = __DIR__ . '/public/__tembak-' . $nama . '-' . $sebutan . '.png';

    file_put_contents($jalur, str_replace('</body>', $pengatur . '</body>', $html));

    shell_exec(
        escapeshellarg($chrome)
        . ' --headless=new --disable-gpu --no-sandbox --virtual-time-budget=5000'
        . ' --window-size=' . $ukuran
        . ' --screenshot=' . escapeshellarg($png)
        . ' ' . escapeshellarg('file:///' . str_replace('\\', '/', $jalur))
        . ' 2>&1'
    );

    @unlink($jalur);

    echo (is_file($png) ? "OK    " : "GAGAL ") . $png . "\n";
}
