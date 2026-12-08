<?php

/**
 * Alat bantu uji (SEMENTARA — hapus sesudah dipakai).
 *
 * Menggerakkan radio cara bayar pada halaman konfirmasi yang SUNGGUHAN —
 * skrip halamannya ikut jalan, jadi yang diuji benar-benar gantiMetode() milik
 * halaman itu, bukan salinannya. Tiga hal yang diklaim:
 *
 *   1. mengganti metode tidak memuat ulang halaman (dulu
 *      onchange="this.form.submit()" — inilah akar keluhan "modalnya muncul
 *      terus");
 *   2. angka tagihan ikut berganti;
 *   3. nominal yang SUDAH DIKETIK panitia tidak tertimpa.
 *
 * Keadaan dibaca lewat document.title, karena --dump-dom menjalankan skrip
 * dan judul dokumennya ikut terlihat di keluaran.
 *
 * Pemakaian: php __cek_ganti_metode.php
 */

$_SERVER['REQUEST_URI'] = '/pld2026/pendaftaran-ots';
$_SERVER['REQUEST_METHOD'] = 'GET';

require __DIR__ . '/vendor/autoload.php';

$app = require __DIR__ . '/bootstrap/app.php';
$app->instance('request', Illuminate\Http\Request::create($_SERVER['REQUEST_URI']));
Illuminate\Support\Facades\Facade::clearResolvedInstance('request');
$app->make(Illuminate\Contracts\Http\Kernel::class)->bootstrap();

$ID_PANITIA = 2428;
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

function kirim(string $metode, string $uri, array $data = []): array
{
    global $app, $ID_PANITIA;

    $app->forgetInstance('session.store');
    $app->forgetInstance('redirect');
    $app['auth']->forgetGuards();
    $app['session']->forgetDrivers();

    $store = $app['session']->driver();
    $store->setId('ujigantimetode00000000000000000000000001');
    $store->start();
    $store->put('login_panitia_' . sha1(Illuminate\Auth\SessionGuard::class), $ID_PANITIA);
    $store->put('_token', 'tokenuji');
    $store->save();

    $request = Request::create($uri, $metode, $data);
    $request->setLaravelSession($store);
    $request->headers->set('X-CSRF-TOKEN', 'tokenuji');

    $response = $app->make(Illuminate\Contracts\Http\Kernel::class)->handle($request);

    return [$response->getStatusCode(), $response->headers->get('Location'), $response->getContent()];
}

function idDari(?string $lokasi): ?string
{
    return $lokasi !== null && preg_match('#/pendaftaran-ots/([A-Za-z0-9]+)#', $lokasi, $m)
        ? $m[1]
        : null;
}

$unit = app(App\Services\Pld2026Lokasi::class)->semuaUnit()[0]['id'];

[, $arah, ] = kirim('POST', '/pld2026/pendaftaran-ots', [
    'no_kontak' => '081234567890',
    'email' => 'ujigantimetode@contoh.test',
    'kategori_peserta' => 'eksternal',
    'unit' => $unit,
    'peserta' => [['nama_lengkap' => 'Uji Ganti Metode']],
    'donasi' => '100000',
    'setuju_kebenaran' => '1',
    'setuju_dokumentasi' => '1',
]);

$id = idDari($arah);

if ($id === null) {
    echo "GAGAL membuat draf\n";
    exit(1);
}

[, , $html] = kirim('GET', '/pld2026/pendaftaran-ots/' . $id);

$p = App\Models\Pld2026Pendaftaran::where('id_pendaftaran', $id)->first();
$teksQris = number_format((int) $p->total_pembayaran, 0, ',', '.');
$teksTunai = number_format((int) $p->total_tanpa_kode_unik, 0, ',', '.');

/* Penggeraknya disisipkan SESUDAH skrip halaman, jadi ia berjalan setelah
   seluruh listener terpasang. Peramban yang benar-benar memuat ulang halaman
   akan menghapus penanda di window — karena itu penandanya dipasang lebih
   dulu dan diperiksa di akhir. */
$penggerak = <<<'JS'
<script>
(function () {
  var hasil = [];

  // Penanda "halaman tidak dimuat ulang".
  window.__sebelum = Math.random().toString(36).slice(2);
  var penandaAwal = window.__sebelum;

  var radio = document.querySelectorAll('input[name="metode"]');
  var nominal = document.getElementById('nominal_dibayar');
  var panelQris = document.querySelector('.ots-qris');
  var modal = document.getElementById('modal-konfirmasi');

  function pilih(nilai) {
    for (var i = 0; i < radio.length; i++) {
      if (radio[i].value === nilai) {
        radio[i].checked = true;
        radio[i].dispatchEvent(new Event('change', { bubbles: true }));
      }
    }
  }

  function tampil(el) {
    return el && getComputedStyle(el).display !== 'none';
  }

  // 1. Pindah ke tunai.
  pilih('tunai');
  hasil.push('keTunai=' + nominal.value);
  hasil.push('panelQrisSaatTunai=' + tampil(panelQris));

  // 2. Pindah lagi ke qris.
  pilih('qris');
  hasil.push('keQris=' + nominal.value);
  hasil.push('panelQrisSaatQris=' + tampil(panelQris));

  // 3. Nominal yang SUDAH DIKETIK panitia tidak boleh tertimpa.
  nominal.value = '123.456';
  nominal.dispatchEvent(new Event('input', { bubbles: true }));
  pilih('tunai');
  hasil.push('setelahDiketik=' + nominal.value);

  // 4. Modal tidak boleh dibuka ulang oleh pergantian metode.
  //
  //    Urutannya penting: pada kunjungan pertama modalnya memang TERBUKA —
  //    itu yang diminta ("dibuka sekali di awal"). Yang dikeluhkan panitia
  //    dulu adalah modal yang muncul LAGI setiap kali radio cara bayar
  //    disentuh. Jadi yang benar diukur adalah: tutup dulu seperti panitia
  //    menutupnya, baru ganti metode, lalu pastikan ia tetap tertutup.
  hasil.push('modalTerbukaDiAwal=' + !modal.hidden);
  document.getElementById('btn-konfirmasi-setuju').click();
  hasil.push('modalTertutupSetelahDitekan=' + modal.hidden);

  pilih('tunai');
  pilih('qris');
  hasil.push('modalTetapTertutup=' + modal.hidden);

  hasil.push('tanpaMuatUlang=' + (window.__sebelum === penandaAwal));

  document.title = 'HASIL|' + hasil.join('|');
})();
</script>
JS;

$jalur = __DIR__ . '/public/__cek-ganti-metode.html';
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

echo "=== Ganti metode tanpa muat ulang ===\n";
echo "  $hasil\n";

cek('QRIS → Tunai: nominal menjadi tagihan tunai ' . $teksTunai,
    strpos($hasil, 'keTunai=' . $teksTunai) !== false);
cek('Tunai → QRIS: nominal menjadi tagihan QRIS ' . $teksQris,
    strpos($hasil, 'keQris=' . $teksQris) !== false);
cek('panel QRIS tersembunyi saat tunai', strpos($hasil, 'panelQrisSaatTunai=false') !== false);
cek('panel QRIS tampil saat QRIS', strpos($hasil, 'panelQrisSaatQris=true') !== false);
cek('nominal yang sudah diketik TIDAK tertimpa',
    strpos($hasil, 'setelahDiketik=123.456') !== false);
cek('modal memang terbuka sekali di awal', strpos($hasil, 'modalTerbukaDiAwal=true') !== false);
cek('modal tertutup saat tombol tutupnya ditekan',
    strpos($hasil, 'modalTertutupSetelahDitekan=true') !== false);
cek('modal TIDAK dibuka ulang oleh pergantian metode',
    strpos($hasil, 'modalTetapTertutup=true') !== false);
cek('tidak ada muat ulang halaman', strpos($hasil, 'tanpaMuatUlang=true') !== false);

@unlink($jalur);
$p->delete();

echo "\n=== RINGKASAN: " . ($gagal === 0 ? 'semua lulus' : "$gagal gagal") . " ===\n";

exit($gagal === 0 ? 0 : 1);
