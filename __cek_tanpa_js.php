<?php

/**
 * Alat bantu uji (SEMENTARA — hapus sesudah dipakai).
 *
 * Membuktikan klaim "tanpa JavaScript pun panel dan angkanya tetap benar":
 * halaman konfirmasi dirender apa adanya, lalu TAG <script> MILIK HALAMAN
 * dibuang — bukan JavaScript peramban yang dimatikan — dan berkasnya diukur
 * ulang dengan skrip pengukur yang disuntikkan sendiri.
 *
 * Kenapa dibuang, bukan dimatikan: kalau JavaScript peramban yang dimatikan,
 * skrip pengukurnya ikut mati dan tidak ada yang bisa melaporkan apa pun.
 * Yang perlu dibuktikan toh bukan "peramban bisa mematikan JS", melainkan
 * "tanpa satu pun skrip halaman ini, tampilannya sudah benar" — dan itu persis
 * yang diuji di sini. Seluruh aturan yang menentukan tampilan adalah CSS murni
 * (`:has()`), jadi membuang <script> tidak mengubahnya sedikit pun.
 *
 * Pemakaian: php __cek_tanpa_js.php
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
    $store->setId('ujitanpajs00000000000000000000000000001');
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
    'email' => 'ujitanpajs@contoh.test',
    'kategori_peserta' => 'eksternal',
    'unit' => $unit,
    'peserta' => [['nama_lengkap' => 'Uji Tanpa JS']],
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

/* ---------------------------------------------------------------------
   Siapkan dua salinan: bawaan halaman (tunai) dan satu lagi dengan
   centang dipindah ke QRIS — dua keadaan yang paling sering dipakai.
   --------------------------------------------------------------------- */
$skripPengukur = <<<'JS'
<script>
(function () {
  var q = document.querySelector('.nilai-qris');
  var t = document.querySelector('.nilai-tunai');
  var panelQris = document.querySelector('.ots-qris');
  var panelTunai = document.querySelector('.ots-tunai-catatan');
  var baca = function (el) {
    return el ? getComputedStyle(el).display : 'tidak-ada';
  };
  document.title = 'HASIL|qris=' + baca(q)
    + '|tunai=' + baca(t)
    + '|panelQris=' + baca(panelQris)
    + '|panelTunai=' + baca(panelTunai);
})();
</script>
JS;

$tanpaSkrip = function (string $html) use ($skripPengukur): string {
    // Buang hanya <script> milik halaman; skrip pengukur disisipkan setelahnya.
    $html = preg_replace('#<script\b[^>]*>.*?</script>#is', '', $html);

    return str_replace('</body>', $skripPengukur . '</body>', $html);
};

$berkas = [];

foreach (['tunai' => $teksTunai, 'qris' => $teksQris] as $metode => $takDipakai) {
    $isi = $html;

    /* Pindahkan centang ke metode yang diuji, meniru pilihan panitia.
       Polanya WAJIB ber-flag /s: tag <input> di halaman ini ditulis dua baris
       (atribut "checked" menyusul di baris berikutnya), dan tanpa /s titik
       tidak menembus baris baru — centangnya tidak pernah terpasang, kedua
       radio jadi tak tercentang, dan seluruh aturan :has() diam. Gejalanya
       menyesatkan: seolah CSS-nya yang salah, padahal alat ukurnya. */
    $isi = preg_replace_callback(
        '/<input\b[^>]*name="metode"[^>]*>/s',
        function ($m) use ($metode) {
            $tag = preg_replace('/\s*checked/', '', $m[0]);

            return strpos($tag, 'value="' . $metode . '"') !== false
                ? preg_replace('/\s*>$/', ' checked>', $tag)
                : $tag;
        },
        $isi
    );

    $jalur = __DIR__ . '/public/__cek-tanpa-js-' . $metode . '.html';
    file_put_contents($jalur, $tanpaSkrip($isi));
    $berkas[$metode] = $jalur;
}

/* ---------------------------------------------------------------------
   Ukur dengan Chrome headless. --dump-dom MENJALANKAN skrip, jadi judul
   dokumen yang sudah ditulis skrip pengukur ikut terbaca.
   --------------------------------------------------------------------- */
$chrome = 'C:\Program Files\Google\Chrome\Application\chrome.exe';

function ukur(string $chrome, string $berkas): string
{
    $perintah = escapeshellarg($chrome)
        . ' --headless=new --disable-gpu --no-sandbox --virtual-time-budget=4000'
        . ' --dump-dom ' . escapeshellarg('file:///' . str_replace('\\', '/', $berkas))
        . ' 2>&1';

    $keluaran = shell_exec($perintah);

    return preg_match('#<title>HASIL\|([^<]*)</title>#', (string) $keluaran, $m)
        ? $m[1]
        : 'tidak-terbaca';
}

echo "=== Tanpa JavaScript ===\n";

$hasilTunai = ukur($chrome, $berkas['tunai']);
echo "  tunai: $hasilTunai\n";
/* Yang diuji "tampil" cuma `!== none`, BUKAN nilai display tertentu: memang
   disengaja tidak ada aturan display di luar blok @supports, supaya pemenangnya
   kembali ke tampilan aslinya masing-masing — <span> tetap inline, blok QRIS
   tetap flex selebar panelnya. Mematok angka di sini akan menuntut aturan yang
   justru merusak tata letak itu. */
$tampil = function (string $hasil, string $kunci): bool {
    return preg_match('/' . $kunci . '=(?!none)[a-z-]+/', $hasil) === 1;
};

cek('bawaan (tunai): angka QRIS disembunyikan', strpos($hasilTunai, 'qris=none') !== false, $hasilTunai);
cek('bawaan (tunai): angka tunai tampil', $tampil($hasilTunai, 'tunai'), $hasilTunai);
cek('bawaan (tunai): panel QRIS disembunyikan', strpos($hasilTunai, 'panelQris=none') !== false, $hasilTunai);
cek('bawaan (tunai): panel tunai tampil', $tampil($hasilTunai, 'panelTunai'), $hasilTunai);

$hasilQris = ukur($chrome, $berkas['qris']);
echo "  qris: $hasilQris\n";
cek('QRIS: angka tunai disembunyikan', strpos($hasilQris, 'tunai=none') !== false, $hasilQris);
cek('QRIS: angka QRIS tampil', $tampil($hasilQris, 'qris'), $hasilQris);
cek('QRIS: panel tunai disembunyikan', strpos($hasilQris, 'panelTunai=none') !== false, $hasilQris);
cek('QRIS: panel QRIS tampil', $tampil($hasilQris, 'panelQris'), $hasilQris);

foreach ($berkas as $jalur) {
    @unlink($jalur);
}

$p->delete();

echo "\n=== RINGKASAN: " . ($gagal === 0 ? 'semua lulus' : "$gagal gagal") . " ===\n";

exit($gagal === 0 ? 0 : 1);
