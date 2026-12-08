<?php
require __DIR__ . '/vendor/autoload.php';
$app = require __DIR__ . '/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

config([
    'database.connections.mysql_secondary.host' => '10.66.66.1',
    'database.connections.mysql_secondary.database' => 'sekolah_db',
    'database.connections.mysql_secondary.username' => 'dnesur42',
    'database.connections.mysql_secondary.password' => '8RtiJ{77OtW,4V)jJr',
]);
Illuminate\Support\Facades\DB::purge('mysql_secondary');
Illuminate\Support\Facades\URL::forceRootUrl('https://palestineday.sedekahrecehan.id');
Illuminate\Support\Facades\URL::forceScheme('https');

$p = App\Models\Pld2026Pendaftaran::with('peserta')->where('id_pendaftaran', 'PLD26INRMB202611020008')->first();
if (!$p) { fwrite(STDERR, "tidak ada\n"); exit(1); }

$tiruan = new class {
    public function embedData($data, $name = null, $mime = null) {
        return 'data:' . ($mime ?: 'image/png') . ';base64,' . base64_encode((string) $data);
    }
};

$email = new App\Services\Pld2026Email();
$html = $email->render('terverifikasi', ['p' => $p], $tiruan);
file_put_contents(__DIR__ . '/public/__email-tiket.html', $html);
echo "UKURAN: ", strlen($html), " byte", PHP_EOL;
