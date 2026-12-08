<?php
/* Sementara: mencari sebab uji "peserta ke-6 ditolak" tidak menemukan galat. */

require __DIR__ . '/vendor/autoload.php';

$app = require_once __DIR__ . '/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\Pld2026Panitia;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;

echo 'maks_peserta dari pengaturan : '
    . var_export(\App\Services\Pld2026Pengaturan::ambil('maks_peserta'), true) . PHP_EOL;
echo 'baris pengaturan             : ' . PHP_EOL;
print_r(\Illuminate\Support\Facades\DB::connection('mysql_secondary')
    ->table('pl_2026_pengaturan')->get()->toArray());

$panitia = Pld2026Panitia::where('is_aktif', 1)->orderBy('id')->get()
    ->first(fn ($u) => $u->bolehMasukPld2026());
echo 'panitia: ' . $panitia->getKey() . PHP_EOL;

$namaKunci = 'login_panitia_' . sha1(\Illuminate\Auth\SessionGuard::class);

App::forgetInstance('session.store');
App::make('session')->forgetDrivers();
$toko = App::make('session')->driver();
$toko->start();
$toko->put($namaKunci, $panitia->getKey());
$token = $toko->token();
$toko->save();

$enc = App::make('encrypter');
$cookie = $enc->encrypt(
    \Illuminate\Cookie\CookieValuePrefix::create(config('session.cookie'), $enc->getKey()) . $toko->getId(),
    false
);

App::forgetInstance('session.store');
App::make('auth')->forgetGuards();
App::make('session')->forgetDrivers();

$banyak = [];
for ($i = 1; $i <= 6; $i++) {
    $banyak[] = ['nama_lengkap' => 'Uji Batas ' . $i];
}

$req = Request::create('/pld2026/pendaftaran-ots', 'POST', [
    '_token' => $token,
    'email' => '', 'no_kontak' => '081234567890', 'donasi' => '10000',
    'peserta' => $banyak,
    'setuju_kebenaran' => '1', 'setuju_dokumentasi' => '1',
]);
$req->cookies->set(config('session.cookie'), $cookie);
$req->headers->set('X-CSRF-TOKEN', $token);

$jawab = App::make(Illuminate\Contracts\Http\Kernel::class)->handle($req);

echo 'status  : ' . $jawab->getStatusCode() . PHP_EOL;
echo 'lokasi  : ' . $jawab->headers->get('Location') . PHP_EOL;

$kantong = App::make('session')->driver()->get('errors');
echo 'errors  : ' . var_export($kantong ? $kantong->getBag('default')->all() : null, true) . PHP_EOL;
