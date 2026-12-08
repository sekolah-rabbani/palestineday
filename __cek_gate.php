<?php

/**
 * Alat bantu uji (SEMENTARA — hapus sesudah dipakai).
 *
 * Menjawab satu pertanyaan: kenapa tombol "Lanjutkan ke Konfirmasi" tidak bisa
 * ditekan. Halaman OTS yang SUNGGUHAN dibuka di Chrome headless, diisi persis
 * seperti panitia mengisinya, lalu dilaporkan: apa saja isi daftar "belum
 * diisi", apakah tombolnya nonaktif, dan apakah kotak ringkasannya terlihat.
 *
 * Sengaja mengukur, bukan membaca kode: penjaga ini memeriksa enam kelompok
 * kolom, dan satu saja yang keliru membuat tombolnya mati sementara daftarnya
 * berbunyi hal yang tidak terduga.
 *
 * Pemakaian: php __cek_gate.php
 */

$_SERVER['REQUEST_URI'] = '/pld2026/pendaftaran-ots';
$_SERVER['REQUEST_METHOD'] = 'GET';

require __DIR__ . '/vendor/autoload.php';

$app = require __DIR__ . '/bootstrap/app.php';
$app->instance('request', Illuminate\Http\Request::create($_SERVER['REQUEST_URI']));
Illuminate\Support\Facades\Facade::clearResolvedInstance('request');
$app->make(Illuminate\Contracts\Http\Kernel::class)->bootstrap();

$ID_PANITIA = 2428;

function kirim(string $metode, string $uri, array $data = []): array
{
    global $app, $ID_PANITIA;

    $app->forgetInstance('session.store');
    $app->forgetInstance('redirect');
    $app['auth']->forgetGuards();
    $app['session']->forgetDrivers();

    $store = $app['session']->driver();
    $store->setId('ujigate0000000000000000000000000000000001');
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

[, , $html] = kirim('GET', '/pld2026/pendaftaran-ots');

/* Pengisi formulir. Meniru urutan panitia: ketik nomor, ketik nama peserta,
   lalu berhenti — supaya terlihat apa yang masih dianggap kurang. */
$pengisi = <<<'JS'
<script>
(function () {
  var lapor = [];

  function ketik(id, nilai) {
    var x = document.getElementById(id);
    if (!x) { lapor.push('TIDAK-ADA=' + id); return; }
    x.value = nilai;
    x.dispatchEvent(new Event('input', { bubbles: true }));
    x.dispatchEvent(new Event('change', { bubbles: true }));
  }

  function daftarKurang() {
    var ul = document.getElementById('ringkas-galat-daftar');
    if (!ul) return ['(kotak ringkas tidak ada)'];
    var keluar = [];
    for (var i = 0; i < ul.children.length; i++) {
      var b = ul.children[i].querySelector('button');
      keluar.push(b ? b.textContent : ul.children[i].textContent);
    }
    return keluar.length ? keluar : ['(kosong)'];
  }

  function laporKeadaan(tahap) {
    var btn = document.getElementById('btn-lanjut');
    var kotak = document.getElementById('ringkas-galat');
    lapor.push(tahap + ':disabled=' + btn.disabled
      + ',kurang=[' + daftarKurang().join(' / ') + ']'
      + ',kotakTerlihat=' + (kotak && !kotak.hidden));
  }

  // --- Keadaan awal, persis saat halaman baru terbuka -------------------
  laporKeadaan('AWAL');

  // --- Isi lengkap seperti panitia -------------------------------------
  ketik('no_kontak', '081320969090');
  laporKeadaan('SETELAH-NOMOR');

  var nama = document.querySelector('#wadah-peserta .ots-peserta input');
  if (nama) {
    nama.value = 'Ahmad Fauzi';
    nama.dispatchEvent(new Event('input', { bubbles: true }));
  } else {
    lapor.push('BARIS-PESERTA-TIDAK-KETEMU');
  }
  laporKeadaan('SETELAH-NAMA');

  // Unit hanya ada bila server tidak mengirim daftar unit.
  var unit = document.getElementById('unit');
  if (unit && !unit.value) {
    unit.value = unit.options[1] ? unit.options[1].value : '';
    unit.dispatchEvent(new Event('change', { bubbles: true }));
    lapor.push('UNIT-DIISI-MANUAL=' + unit.value);
  } else {
    lapor.push('UNIT-TIDAK-PERLU-DIPILIH');
  }

  ketik('donasi', '100.000');
  laporKeadaan('SETELAH-DONASI');

  document.title = 'HASIL|' + lapor.join(' || ');
})();
</script>
JS;

$jalur = __DIR__ . '/public/__cek-gate.html';
file_put_contents($jalur, str_replace('</body>', $pengisi . '</body>', $html));

$chrome = 'C:\Program Files\Google\Chrome\Application\chrome.exe';

$keluaran = shell_exec(
    escapeshellarg($chrome)
    . ' --headless=new --disable-gpu --no-sandbox --virtual-time-budget=5000'
    . ' --window-size=1280,900'
    . ' --dump-dom ' . escapeshellarg('file:///' . str_replace('\\', '/', $jalur))
    . ' 2>&1'
);

preg_match('#<title>HASIL\|([^<]*)</title>#', (string) $keluaran, $m);

echo "=== Keadaan penjaga tombol ===\n";
echo $m[1] ?? 'tidak-terbaca';
echo "\n";

@unlink($jalur);
