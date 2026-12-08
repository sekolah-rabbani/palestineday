<?php
/*
| Sementara — merender langkah HASIL untuk tiga keadaan $emailTerkirim,
| lewat kernel HTTP supaya view bag `errors` dan request() tersedia.
*/
require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';

use App\Models\Pld2026Panitia;
use App\Models\Pld2026Pendaftaran;
use App\Services\Pld2026Tampilan;
use Illuminate\Http\Request;

$request = Request::create('/pld2026/pendaftaran-ots', 'GET');
$app->instance('request', $request);
$app->make(Illuminate\Contracts\Http\Kernel::class)->bootstrap();
view()->share("errors", new Illuminate\Support\ViewErrorBag);

$panitia = Pld2026Panitia::find(2428);
$p = Pld2026Pendaftaran::where('tipe_pendaftaran','on_the_spot')
    ->where('email','<>','')->orderByDesc('id')->first();

echo 'panitia: ', $panitia?->nama_tampil, ' | pendaftaran: ', $p?->id_pendaftaran, ' | email: ', $p?->email, "\n\n";

foreach (['GAGAL' => false, 'BERHASIL' => true, 'MUAT-ULANG' => null] as $label => $kunci) {
    $html = Pld2026Tampilan::view('pendaftaran-ots', [
        'langkah' => 'hasil',
        'panitia' => $panitia,
        'pendaftaran' => $p,
        'peserta' => $p->peserta()->orderBy('id_urutan')->get(),
        'tiketSiap' => false,
        'adaEmail' => true,
        'emailTerkirim' => $kunci,
    ])->render();

    preg_match('/<div class="kartu ots-lengket">(.*?)<\/div>\s*<\/div>/s', $html, $m);
    printf("[%s] %s\n\n", $label, trim(preg_replace('/\s+/', ' ', strip_tags($m[1] ?? '(tidak ketemu)'))));
}
