<?php
require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

var_dump(App\Services\Pld2026Pengaturan::ambil('tanggal_puncak'));

$p = new App\Models\Pld2026Pendaftaran(['tgl_daftar' => '2026-11-05']);
var_dump($p->tgl_daftar instanceof Illuminate\Support\Carbon, (string) $p->tgl_daftar);

$puncak = Illuminate\Support\Carbon::parse('2026-11-14')->startOfDay();
echo 'puncak: ', $puncak->toDateTimeString(), PHP_EOL;
echo 'sebelum puncak? ', $p->tgl_daftar->copy()->startOfDay()->lt($puncak) ? 'ya' : 'tidak', PHP_EOL;

$q = new App\Models\Pld2026Pendaftaran(['tgl_daftar' => '2026-11-14']);
echo 'pada puncak -> gte? ', $q->tgl_daftar->copy()->startOfDay()->gte($puncak) ? 'ya' : 'tidak', PHP_EOL;

try { Illuminate\Support\Carbon::parse(''); } catch (Throwable $e) { echo 'kosong -> ', get_class($e), PHP_EOL; }
