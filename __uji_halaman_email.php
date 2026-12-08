<?php
require __DIR__ . '/vendor/autoload.php';
$app = require __DIR__ . '/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

config([
    'database.connections.mysql_secondary.host' => '10.66.66.1',
    'database.connections.mysql_secondary.port' => 3306,
    'database.connections.mysql_secondary.database' => 'sekolah_db',
    'database.connections.mysql_secondary.username' => 'dnesur42',
    'database.connections.mysql_secondary.password' => '8RtiJ{77OtW,4V)jJr',
]);
Illuminate\Support\Facades\DB::purge('mysql_secondary');

$c = new App\Http\Controllers\Pld2026EmailPendaftaranController();
$ref = new ReflectionClass($c);
$mBatas = $ref->getMethod('batas'); $mBatas->setAccessible(true);
$mDaftar = $ref->getMethod('belumTerkirim'); $mDaftar->setAccessible(true);
$mRiwayat = $ref->getMethod('riwayat'); $mRiwayat->setAccessible(true);

$req = Illuminate\Http\Request::create('/', 'GET');
$batas = $mBatas->invoke($c, $req);
$daftar = $mDaftar->invoke($c, $batas);
$riwayat = $mRiwayat->invoke($c, $daftar);

echo "BATAS   : " . $batas->format('Y-m-d H:i:s') . PHP_EOL;
echo "JUMLAH  : " . $daftar->count() . PHP_EOL;
echo "RIWAYAT : " . $riwayat->count() . PHP_EOL;
foreach ($daftar->take(3) as $p) {
    echo "  - {$p->id_pendaftaran} {$p->created_at->format('d/m H:i')} {$p->email} {$p->status_bayar}" . PHP_EOL;
}

view()->share('errors', new Illuminate\Support\ViewErrorBag);
foreach (['pld2026.email-gagal-baru', 'pld2026.email-gagal'] as $nama) {
    try {
        $html = view($nama, [
            'panitia' => null,
            'daftar' => $daftar,
            'riwayat' => $riwayat,
            'batas' => $batas,
            'maksSekaliKlik' => 10,
        ])->render();
        echo "RENDER {$nama}: " . strlen($html) . " byte" . PHP_EOL;
        file_put_contents(__DIR__ . '/public/__uji-' . str_replace('.', '-', $nama) . '.html', $html);
    } catch (\Throwable $e) {
        echo "RENDER {$nama} GAGAL: " . $e->getMessage() . PHP_EOL;
    }
}
