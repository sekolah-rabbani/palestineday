<?php
/* Sementara: memastikan /pld2026/baru/pendaftaran-ots tetap 200 dan teksnya
 * tidak rusak setelah berkas pratinjaunya ditulis ulang. */

require __DIR__ . '/vendor/autoload.php';
$app = require_once __DIR__ . '/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\Pld2026Panitia;
use Illuminate\Support\Facades\App;

$panitia = Pld2026Panitia::where('is_aktif', 1)->orderBy('id')->get()
    ->first(fn ($u) => $u->bolehMasukPld2026());

$kunci = 'login_panitia_' . sha1(\Illuminate\Auth\SessionGuard::class);

App::forgetInstance('session.store');
App::forgetInstance('redirect');
App::make('auth')->forgetGuards();
App::make('session')->forgetDrivers();

$toko = App::make('session')->driver();
$toko->start();
$toko->put($kunci, $panitia->getKey());
$toko->save();

$enc = App::make('encrypter');
$cookie = $enc->encrypt(
    \Illuminate\Cookie\CookieValuePrefix::create(config('session.cookie'), $enc->getKey()) . $toko->getId(),
    false
);

// Server 8123 memakai docroot akar project; /pld2026/baru dilayani dari sana.
$ch = curl_init('http://127.0.0.1:8123/pld2026/baru/pendaftaran-ots');
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_COOKIE => config('session.cookie') . '=' . $cookie,
]);
$isi = curl_exec($ch);
$status = curl_getinfo($ch, CURLINFO_HTTP_CODE);

echo 'status        : ' . $status . PHP_EOL;
echo 'ukuran        : ' . strlen((string) $isi) . ' byte' . PHP_EOL;
echo 'mojibake      : ' . (preg_match('/â€|Ã—|âˆ’|â†’|â€¦/', (string) $isi) ? 'ADA' : 'tidak ada') . PHP_EOL;
echo 'em-dash utuh  : ' . (str_contains((string) $isi, '—') ? 'ya' : 'TIDAK') . PHP_EOL;
// Layout baru memuat font dari aset sendiri, bukan Google Fonts — itu
// pembeda yang paling andal antara kedua layout.
echo 'tanpa gfonts  : ' . (str_contains((string) $isi, 'fonts.googleapis.com') ? 'TIDAK (masih layout lama)' : 'ya') . PHP_EOL;
