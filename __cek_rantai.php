<?php

/**
 * Alat bantu uji (SEMENTARA — hapus sesudah dipakai).
 *
 * Mengikuti SELURUH rantai pengalihan sesudah "Lanjutkan ke Konfirmasi"
 * ditekan, sampai berhenti. Dugaan yang diuji: POST-nya diterima server, ia
 * mengalihkan ke halaman konfirmasi, tetapi halaman konfirmasi itu mengalihkan
 * BALIK ke formulir — sehingga dari kursi panitia terlihat seperti "kembali ke
 * halaman yang sama tanpa pesan apa pun".
 *
 * Pemakaian: php __cek_rantai.php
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
$store->setId('ujirantai000000000000000000000000000001');
$store->start();
$store->put('login_panitia_' . sha1(SessionGuard::class), 2428);
$store->save();

function kirim($app, $store, string $uri, string $metode, array $data = [])
{
    $app->forgetInstance('redirect');
    $app['auth']->forgetGuards();
    $app->forgetInstance('session.store');

    $request = Request::create($uri, $metode, $data);
    $request->setLaravelSession($store);
    $request->headers->set('X-CSRF-TOKEN', $store->token());

    return $app->make(Kernel::class)->handle($request);
}

$data = [
    '_token' => $store->token(),
    'no_kontak' => '081320969090',
    'kategori_peserta' => 'eksternal',
    'peserta' => [['nama_lengkap' => 'Uji Rantai Satu']],
    'donasi' => '10.000',
    'setuju_kebenaran' => '1',
    'setuju_dokumentasi' => '1',
];

$balas = kirim($app, $store, '/pld2026/pendaftaran-ots', 'POST', $data);
$tujuan = $balas->headers->get('Location');

echo "1. POST formulir      -> HTTP " . $balas->getStatusCode() . "  ke " . $tujuan . "\n";

for ($i = 2; $i <= 6; $i++) {
    if (! $tujuan) {
        break;
    }

    $jalur = parse_url($tujuan, PHP_URL_PATH);
    if (parse_url($tujuan, PHP_URL_QUERY)) {
        $jalur .= '?' . parse_url($tujuan, PHP_URL_QUERY);
    }

    $balas = kirim($app, $store, $jalur, 'GET');
    $tujuan = $balas->headers->get('Location');
    $isi = (string) $balas->getContent();

    echo "$i. GET " . str_pad($jalur, 44) . " -> HTTP " . $balas->getStatusCode()
        . ($tujuan ? "  ke $tujuan" : '  (berhenti)')
        . "  panjang=" . strlen($isi)
        . "  kelas-galat=" . substr_count($isi, 'class="galat"')
        . "\n";

    if ($balas->getStatusCode() !== 302) {
        // Judul halaman yang akhirnya berhenti, supaya jelas halaman mana.
        if (preg_match('#<h1[^>]*>(.*?)</h1>#s', $isi, $m)) {
            echo "     h1: " . trim(strip_tags($m[1])) . "\n";
        } elseif (preg_match('#<title>(.*?)</title>#s', $isi, $m)) {
            echo "     title: " . trim($m[1]) . "\n";
        }
        break;
    }
}
