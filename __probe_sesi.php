<?php
/*
 * Probe sementara: menguji cara menyiapkan sesi panitia untuk kernel HTTP.
 *
 * Yang perlu dibuktikan: (1) permintaan ber-cookie sesi benar-benar MEMBACA
 * sesi itu, bukan membuat sesi baru; (2) permintaan tanpa cookie benar-benar
 * anonim; (3) POST dengan token yang sama lolos CSRF.
 */

require __DIR__ . '/vendor/autoload.php';

$app = require_once __DIR__ . '/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\Pld2026Panitia;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Auth;

$panitia = Pld2026Panitia::where('is_aktif', 1)->orderBy('id')->get()
    ->first(fn ($u) => $u->bolehMasukPld2026());

// Kunci sesi dihitung LANGSUNG, tanpa menyentuh Auth::guard().
//
// Menyentuh guard sebelum permintaan pertama membuat AuthManager membangun
// SessionGuard, dan konstruktornya mengambil `session.store` dari container —
// yaitu singleton yang di situ menyalin instance Store dari manager sesi.
// Setelah itu forgetDrivers() tidak lagi berpengaruh pada guard: ia memegang
// instance lamanya sendiri, dan setiap permintaan sesudahnya membaca sesi yang
// sama. Itulah sebabnya permintaan "anonim" sebelumnya masih dijawab 200.
$namaKunci = 'login_panitia_' . sha1(Illuminate\Auth\SessionGuard::class);
echo 'kunci       : ' . $namaKunci . PHP_EOL;

App::forgetInstance('session.store');
App::make('session')->forgetDrivers();

$toko = App::make('session')->driver();
$toko->start();
$toko->put($namaKunci, $panitia->getKey());
$token = $toko->token();
$toko->save();
$idSesi = $toko->getId();

echo 'id sesi     : ' . $idSesi . PHP_EOL;
echo 'token       : ' . $token . PHP_EOL;

// Cookie sesi DIENKRIPSI, dan harus diawali CookieValuePrefix.
//
// EncryptCookies tidak sekadar mendekripsi: ia memeriksa apakah nilai hasil
// dekripsi diawali prefix yang diturunkan dari NAMA cookie dan kunci aplikasi.
// Tanpa prefix itu nilainya dianggap tidak sah dan diganti null — sesi yang
// "tidak terbaca" diam-diam berubah jadi sesi baru, tanpa galat apa pun.
$namaCookie = config('session.cookie');
$enc = App::make('encrypter');
$cookieSesi = $enc->encrypt(
    Illuminate\Cookie\CookieValuePrefix::create($namaCookie, $enc->getKey()) . $idSesi,
    false
);

function kirim(string $metode, string $jalur, array $data, ?string $cookie): array
{
    App::forgetInstance('session.store');
    App::make('auth')->forgetGuards();
    App::make('session')->forgetDrivers();

    $req = Request::create($jalur, $metode, $data);

    if ($cookie !== null) {
        $req->cookies->set(config('session.cookie'), $cookie);
    }

    $jawab = App::make(Illuminate\Contracts\Http\Kernel::class)->handle($req);

    return [
        'status' => $jawab->getStatusCode(),
        'lokasi' => $jawab->headers->get('Location'),
        'sesi' => $req->hasSession() ? $req->session()->getId() : '(tidak ada)',
        'login' => $req->hasSession() ? $req->session()->get('login_panitia_' . sha1(Illuminate\Auth\SessionGuard::class)) : null,
        'panjang' => strlen($jawab->getContent()),
    ];
}

$r = kirim('GET', '/pld2026/pendaftaran-ots', [], $cookieSesi);
echo PHP_EOL . 'GET dengan sesi : ' . $r['status'] . ' | sesi ' . $r['sesi']
    . ' | login ' . var_export($r['login'], true) . ' | ' . $r['panjang'] . ' byte' . PHP_EOL;

$r = kirim('GET', '/pld2026/pendaftaran-ots', [], null);
echo 'GET tanpa sesi  : ' . $r['status'] . ' | sesi ' . $r['sesi']
    . ' | login ' . var_export($r['login'], true)
    . ' | lokasi ' . ($r['lokasi'] ?? '-') . PHP_EOL;

$r = kirim('POST', '/pld2026/pendaftaran-ots', ['_token' => $token, 'no_kontak' => 'x'], $cookieSesi);
echo 'POST token sama : ' . $r['status'] . ' | ' . ($r['lokasi'] ?? '-') . PHP_EOL;

$r = kirim('POST', '/pld2026/pendaftaran-ots', ['_token' => 'salah'], $cookieSesi);
echo 'POST token salah: ' . $r['status'] . ' (harus 419)' . PHP_EOL;
