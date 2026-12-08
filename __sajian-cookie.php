<?php
/**
 * Alat bantu uji (SEMENTARA — hapus sesudah dipakai).
 *
 * Membuat satu sesi panitia lalu menuliskan nama dan nilai cookie-nya ke
 * __sajian-cookie.json, untuk ditanamkan oleh __sajian.php.
 *
 * Dipisah dari penyajinya karena penyaji TIDAK BOLEH memuat bootstrap/app.php:
 * public/index.php memuatnya dengan `require_once`, dan berkas yang sudah
 * dimuat membuat require_once mengembalikan `true` — bukan aplikasi — sehingga
 * index.php gagal di baris pertamanya.
 *
 * Pemakaian: php __sajian-cookie.php <idSesi> <idUser>
 */
require __DIR__ . '/vendor/autoload.php';

$app = require __DIR__ . '/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

/* Id sesi WAJIB TEPAT 40 karakter — bukan "sekurang-kurangnya", melainkan
 * `strlen($id) === 40` di Store::isValidId(). Id yang tidak lolos DIAM-DIAM
 * diganti dengan id acak, sehingga cookie yang kita tulis menunjuk sesi yang
 * berkasnya tidak pernah ada — dan halaman menjawab 302 ke halaman masuk,
 * seolah sesinya tidak sah. Karena itu id-nya dirapikan dulu. */
$idSesi = str_pad((string) ($_SERVER['argv'][1] ?? 'ujibrowser'), 40, '0');
$idUser = (int) ($_SERVER['argv'][2] ?? 2428);

$store = $app['session']->driver();
$store->setId($idSesi);
$store->start();
$store->put('login_panitia_' . sha1(Illuminate\Auth\SessionGuard::class), $idUser);
$store->put('_token', $store->token());
$store->save();

$nama = config('session.cookie');
$prefix = Illuminate\Cookie\CookieValuePrefix::create($nama, $app['encrypter']->getKey());

file_put_contents(__DIR__ . '/__sajian-cookie.json', json_encode([
    'nama' => $nama,
    'nilai' => $app['encrypter']->encrypt($prefix . $idSesi, false),
]));

echo "cookie ditulis: $nama (sesi $idSesi, user $idUser)\n";
