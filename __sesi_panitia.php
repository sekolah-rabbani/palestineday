<?php

/**
 * Alat bantu uji (sementara) — membuat satu sesi panitia yang sah tanpa
 * melewati halaman masuk, lalu mencetak pasangan nama=nilai cookie sesinya.
 *
 * Dipakai untuk mengukur tampilan lewat peramban headless: halaman
 * pendaftaran on-the-spot berada di balik middleware panitia, sedangkan
 * pengukuran butuh peramban sungguhan. Kata sandi akun tidak diubah, tidak
 * ada baris database yang disentuh — hanya sebuah sesi yang ditulis ke
 * storage/framework/sessions, sama seperti sesi hasil login biasa.
 *
 * Pemakaian:
 *   php __sesi_panitia.php <idSesi> <idUser>
 */

require __DIR__ . '/vendor/autoload.php';

$app = require __DIR__ . '/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$idSesi = $_SERVER['argv'][1] ?? 'ujiotssesi' . str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
$idUser = (int) ($_SERVER['argv'][2] ?? 2428);

/** @var \Illuminate\Session\Store $store */
$store = $app['session']->driver();
$store->setId($idSesi);
$store->start();

$store->put('login_panitia_' . sha1(Illuminate\Auth\SessionGuard::class), $idUser);

// token() WAJIB dipanggil SEBELUM save(): kalau dibalik, token CSRF tidak ikut
// tersimpan dan setiap POST dijawab 419.
$token = $store->token();
$store->save();

$namaCookie = config('session.cookie');
$prefix = Illuminate\Cookie\CookieValuePrefix::create($namaCookie, $app['encrypter']->getKey());
$nilai = $app['encrypter']->encrypt($idUser === 0 ? $idSesi : $prefix . $idSesi, false);

echo $namaCookie . '=' . $nilai . PHP_EOL;
echo 'SESI=' . $idSesi . PHP_EOL;
echo 'CSRF=' . $token . PHP_EOL;
