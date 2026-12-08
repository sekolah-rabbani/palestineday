<?php
require __DIR__ . '/vendor/autoload.php';
$app = require_once __DIR__ . '/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
config(['pld2026.batas_pendaftaran' => '2020-01-01 00:00']);
$c = $app->make(App\Http\Controllers\Pld2026PendaftaranController::class);
$r = Illuminate\Http\Request::create('/pld2026/pendaftaran','POST',['email'=>'uji@contoh.test','peserta'=>[['nama_lengkap'=>'X']]]);
$j = $c->simpan($r);
$s = $j->getSession();
echo "MSG: [" . $s->get('errors')->first('umum') . "]\n";
echo "KEYS: " . implode(',', array_keys($s->all())) . "\n";
echo "_old_input: " . json_encode($s->get('_old_input')) . "\n";
echo "getOldInput: " . json_encode($s->getOldInput()) . "\n";
