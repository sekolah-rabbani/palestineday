<?php

/**
 * Alat bantu uji (sementara) — mengambil satu halaman PLD2026 dengan sesi
 * panitia, menyisipkan skrip pengukur, lalu mencetak HTML-nya.
 *
 * Hasilnya disalurkan ke Chrome headless lewat --dump-dom, dan angka yang
 * dikembalikan dibaca kembali oleh __ukur_baca.php.
 *
 * Pemakaian:
 *   php __ukur.php <path> [idUser]
 */

require __DIR__ . '/vendor/autoload.php';

$app = require __DIR__ . '/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$path = $_SERVER['argv'][1] ?? '/pld2026/pendaftaran-ots';
$idUser = (int) ($_SERVER['argv'][2] ?? 2428);

// --- Sesi panitia, dibuat di sini supaya tidak bergantung pada berkas lain
$idSesi = 'ukur' . str_pad((string) abs(crc32($path)), 6, '0', STR_PAD_LEFT)
    . str_repeat('x', 30);
$idSesi = substr($idSesi, 0, 40);

/** @var \Illuminate\Session\Store $store */
$store = $app['session']->driver();
$store->setId($idSesi);
$store->start();
$store->put('login_panitia_' . sha1(Illuminate\Auth\SessionGuard::class), $idUser);
$store->token();   // WAJIB sebelum save()
$store->save();

$namaCookie = config('session.cookie');
$prefix = Illuminate\Cookie\CookieValuePrefix::create($namaCookie, $app['encrypter']->getKey());
$nilai = $app['encrypter']->encrypt($prefix . $idSesi, false);

$base = 'http://127.0.0.1:8123';

$ch = curl_init($base . $path);
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_TIMEOUT        => 30,
    CURLOPT_HTTPHEADER     => ['Cookie: ' . $namaCookie . '=' . $nilai],
]);
$html = curl_exec($ch);
$kode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

if ($kode !== 200) {
    fwrite(STDERR, "HTTP $kode untuk $path\n");
    exit(1);
}

// Skrip pengukur disisipkan di akhir supaya DOM-nya sudah selesai terbentuk.
// setTimeout, BUKAN requestAnimationFrame: Chrome headless baru melayani rAF
// di akhir --virtual-time-budget, sehingga hasilnya akan terbaca kosong.
$pengukur = <<<'HTML'
<div id="HASIL-UKUR"></div>
<script>
(function () {
  setTimeout(function () {
    var d = document.documentElement;
    var kolom = document.querySelectorAll('.ots-modal:not([hidden]) .kotak');
    document.getElementById('HASIL-UKUR').textContent = JSON.stringify({
      tinggi: d.scrollHeight,
      lebarIsi: d.scrollWidth,
      lebarKotak: d.clientWidth,
      tinggiJendela: window.innerHeight,
      modalTerbuka: kolom.length,
      tinggiModal: kolom.length ? Math.round(kolom[0].getBoundingClientRect().height) : 0
    });
  }, 400);
})();
</script>
HTML;

// Jembatan ke server 8899: halaman diambil dari 8123 (yang punya sesi), jadi
// aset relatifnya harus diarahkan ke sana.
$html = str_replace('</body>', $pengukur . '</body>', $html);

echo $html;
