<?php
require __DIR__ . '/vendor/autoload.php';
$app = require_once __DIR__ . '/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Services\Pld2026Karyawan;
use App\Services\Pld2026Lokasi;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

$master = new class extends Pld2026Lokasi {
    public function detail($id) {
        if (trim((string) $id) !== 'UBRSMP') return null;
        return (object) ['id'=>'UBRSMP','sublokasi'=>'SMP Bandung','id_lokasi'=>'UBR','grup_jenjang'=>'SMP'];
    }
    public function kotaDariUnit($u): ?string { return trim((string)$u)==='UBRSMP' ? 'Bandung' : null; }
};

config(['pld2026.karyawan_api.token' => 'uji-token']);

Http::fake(['*' => Http::response(['data' => ['unit_id' => 'ZZZ']], 200)]);
Cache::flush();
$h = (new Pld2026Karyawan($master))->lokasi('081320969090');
echo 'unit ZZZ -> '; var_export($h); echo PHP_EOL;
