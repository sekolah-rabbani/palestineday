<?php

/**
 * Alat bantu uji (SEMENTARA — hapus sesudah dipakai).
 *
 * Menirukan persis apa yang peramban lakukan saat panitia menekan "Lanjutkan
 * ke Konfirmasi": satu POST ke rute simpan, lalu MENGIKUTI pengalihannya dan
 * memeriksa apa yang tampil di halaman tujuan.
 *
 * Yang dicari: kalau pengalihan itu kembali ke formulir, pesan galatnya harus
 * ikut terbawa. Kalau tidak terbawa, itu penyebab "kembali ke halaman yang
 * sama tanpa pesan apa pun".
 *
 * Pemakaian: php __cek_simpan.php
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

/* Satu permintaan dengan sesi yang sama, seperti peramban.
 *
 * `forgetDrivers()` TIDAK dipanggil di sini. Ia membuang driver yang sudah
 * distart, sehingga permintaan berikutnya memulai sesi kosong dan halaman
 * formulir mengalihkan ke login (302) — bukan karena halamannya salah, tetapi
 * karena harness-nya yang membuang sesinya sendiri tiap permintaan. Yang perlu
 * dilupakan per permintaan hanya `redirect` dan guard auth-nya. */
function kirim($app, $store, string $uri, string $metode, array $data = [])
{
    $app->forgetInstance('redirect');
    $app['auth']->forgetGuards();

    $request = Request::create($uri, $metode, $data);
    $request->setLaravelSession($store);
    // Token ikut di BADAN permintaan, sama seperti token tersembunyi yang
    // dikirim formulir sungguhan — bukan di header, supaya yang diuji benar
    // -benar jalur yang dipakai peramban.
    $request->headers->set('X-CSRF-TOKEN', $store->token());

    return $app->make(Kernel::class)->handle($request);
}

$store = $app['session']->driver();
$store->setId('ujisimpan000000000000000000000000000001');
$store->start();
$store->put('login_panitia_' . sha1(SessionGuard::class), 2428);
$store->save();

// ---------------------------------------------------------------- POST sah
$sah = [
    'no_kontak' => '081320969090',
    'kategori_peserta' => 'eksternal',
    'peserta' => [['nama_lengkap' => 'Uji Simpan Satu']],
    'donasi' => '10000',
    'operasional' => '',
    'setuju_kebenaran' => '1',
    'setuju_dokumentasi' => '1',
];

$balas = kirim($app, $store, '/pld2026/pendaftaran-ots', 'POST', $sah);
echo "POST data lengkap   -> HTTP " . $balas->getStatusCode()
    . "  ke " . ($balas->headers->get('Location') ?: '(tanpa Location)') . "\n";

// ---------------------------------------------------------------- POST kosong
$store2 = $app['session']->driver();
$store2->setId('ujisimpan000000000000000000000000000002');
$store2->start();
$store2->put('login_panitia_' . sha1(SessionGuard::class), 2428);
$store2->save();

$balas2 = kirim($app, $store2, '/pld2026/pendaftaran-ots', 'POST', [
    'peserta' => [['nama_lengkap' => '']],
    'setuju_kebenaran' => '1',
    'setuju_dokumentasi' => '1',
]);
echo "POST data kosong    -> HTTP " . $balas2->getStatusCode()
    . "  ke " . ($balas2->headers->get('Location') ?: '(tanpa Location)') . "\n";

// Galat yang tersimpan di sesi sesudah pengalihan itu.
$sesudah = $store2->get('errors');
$kantong = $sesudah ? $sesudah->getBag('default') : null;
echo "  galat di sesi     : " . ($kantong ? implode(' | ', $kantong->all()) : '(KOSONG)') . "\n";

// ------------------------------------------------- dan halaman tujuan GET
$halaman = kirim($app, $store2, '/pld2026/pendaftaran-ots', 'GET');
$html = $halaman->getContent();
echo "GET formulir        -> HTTP " . $halaman->getStatusCode() . "\n";
echo "  ada kelas galat   : " . (strpos($html, 'class="galat"') !== false ? 'ya' : 'TIDAK') . "\n";
echo "  jumlahnya         : " . substr_count($html, 'class="galat"') . "\n";
echo "  isi old(no_kontak): "
    . (preg_match('/name="no_kontak"[^>]*value="([^"]*)"/', $html, $m) ? "'" . $m[1] . "'" : '(tidak ada value)') . "\n";
