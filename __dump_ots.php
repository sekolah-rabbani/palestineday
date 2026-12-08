<?php
/*
 * Sementara: menyimpan HTML halaman OTS (dalam keadaan sudah masuk sebagai
 * panitia) ke berkas, supaya bisa dirender di Chrome headless.
 *
 * Halaman ini di balik middleware panitia, jadi Chrome tidak bisa membukanya
 * sendiri tanpa sesi. Yang dibutuhkan untuk uji lebar hanyalah HTML + CSS-nya,
 * dan itu diambil di sini lewat kernel HTTP yang sama dengan harness.
 */

require __DIR__ . '/vendor/autoload.php';

$app = require_once __DIR__ . '/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\Pld2026Panitia;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;

$panitia = Pld2026Panitia::where('is_aktif', 1)->orderBy('id')->get()
    ->first(fn ($u) => $u->bolehMasukPld2026());

$namaKunci = 'login_panitia_' . sha1(\Illuminate\Auth\SessionGuard::class);

App::forgetInstance('session.store');
App::forgetInstance('redirect');
App::make('auth')->forgetGuards();
App::make('session')->forgetDrivers();

$toko = App::make('session')->driver();
$toko->start();
$toko->put($namaKunci, $panitia->getKey());
$toko->save();

$enc = App::make('encrypter');
$cookie = $enc->encrypt(
    \Illuminate\Cookie\CookieValuePrefix::create(config('session.cookie'), $enc->getKey()) . $toko->getId(),
    false
);

App::forgetInstance('session.store');
App::forgetInstance('redirect');
App::make('auth')->forgetGuards();
App::make('session')->forgetDrivers();

$req = Request::create('/pld2026/pendaftaran-ots', 'GET');
$req->cookies->set(config('session.cookie'), $cookie);

$jawab = App::make(Illuminate\Contracts\Http\Kernel::class)->handle($req);

$html = $jawab->getContent();
file_put_contents(__DIR__ . '/public/__ots-render.html', $html);

echo 'status : ' . $jawab->getStatusCode() . PHP_EOL;
echo 'ukuran : ' . strlen($html) . ' byte' . PHP_EOL;
