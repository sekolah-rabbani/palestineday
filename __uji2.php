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
$c = new App\Http\Controllers\Pld2026EmailPendaftaranController();
$ref = new ReflectionClass($c);
foreach ([['batas','mB'],['belumTerkirim','mD'],['riwayat','mR']] as $x) { $m = $ref->getMethod($x[0]); $m->setAccessible(true); ${$x[1]} = $m; }
$batas = $mB->invoke($c, Illuminate\Http\Request::create('/?dari=2026-11-02T18:55:48','GET'));
echo "BATAS(parsing) : ", $batas->format('Y-m-d H:i:s'), PHP_EOL;
$daftar = $mD->invoke($c, $batas);
$riwayat = $mR->invoke($c, $daftar);
echo "JUMLAH : ", $daftar->count(), PHP_EOL;
view()->share('errors', new Illuminate\Support\ViewErrorBag);
foreach (['pld2026.email-gagal-baru','pld2026.email-gagal'] as $nama) {
    $html = view($nama, ['panitia'=>null,'daftar'=>$daftar,'riwayat'=>$riwayat,'batas'=>$batas,'maksSekaliKlik'=>10])->render();
    echo "RENDER {$nama}: ", strlen($html), " byte", PHP_EOL;
}
