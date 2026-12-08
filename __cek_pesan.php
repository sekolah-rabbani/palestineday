<?php

/**
 * Alat bantu uji (SEMENTARA — hapus sesudah dipakai).
 *
 * Mengirim nilai-nilai yang melanggar aturan yang jarang tersentuh, lalu
 * memastikan pesannya BERBAHASA INDONESIA dan tidak menyebut kunci kolom.
 * Bawaan Laravel berbunyi "The peserta.0.nama_lengkap must not be greater than
 * 150 characters." — dan sejak pesan server ikut tampil di bilah, kalimat itu
 * akan muncul di tempat paling menonjol di layar.
 *
 * Pemakaian: php __cek_pesan.php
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

$dasar = [
    'no_kontak' => '081320969090',
    'peserta' => [['nama_lengkap' => 'Nama Sah']],
    'donasi' => '10000',
    'setuju_kebenaran' => '1',
    'setuju_dokumentasi' => '1',
];

$kasus = [
    'nama terlalu panjang' => ['peserta' => [['nama_lengkap' => str_repeat('A', 200)]]],
    'nama bukan teks' => ['peserta' => [['nama_lengkap' => ['bukan' => 'teks']]]],
    'kategori asing' => ['kategori_peserta' => 'entah'],
    'unit terlalu panjang' => ['unit' => 'UNITPANJANGSEKALI'],
    'tanpa peserta' => ['peserta' => []],
    'donasi nol' => ['donasi' => '0'],
];

$gagal = 0;

foreach ($kasus as $nama => $tambahan) {
    $store = $app['session']->driver();
    $store->setId(str_pad('pesan' . abs(crc32($nama)), 40, '0'));
    $store->start();
    $store->put('login_panitia_' . sha1(SessionGuard::class), 2428);
    $store->save();

    $data = array_merge($dasar, $tambahan);
    $data['_token'] = $store->token();

    $app->forgetInstance('redirect');
    $app->forgetInstance('session.store');
    $app['auth']->forgetGuards();

    $req = Request::create('/pld2026/pendaftaran-ots', 'POST', $data);
    $req->setLaravelSession($store);

    $balas = $app->make(Kernel::class)->handle($req);

    $kantong = $store->get('errors');
    $semua = $kantong ? $kantong->getBag('default')->all() : [];
    $pesan = $semua ? implode(' | ', $semua) : '(tidak ada galat)';

    $inggris = (bool) preg_match('/^(The|A |An )/i', $pesan);
    $kunci = (bool) preg_match('/\b(peserta\.|no_kontak\.|setuju_)/', $pesan);

    if ($inggris || $kunci) {
        $gagal++;
    }

    echo str_pad($nama, 22) . 'HTTP ' . $balas->getStatusCode() . '  ' . $pesan . "\n";

    if ($inggris || $kunci) {
        echo "   ^^^ MASIH BAHASA INGGRIS / MENYEBUT KUNCI KOLOM\n";
    }
}

echo "\n" . ($gagal === 0 ? 'semua pesan berbahasa Indonesia' : "$gagal pesan masih bermasalah") . "\n";

exit($gagal === 0 ? 0 : 1);
