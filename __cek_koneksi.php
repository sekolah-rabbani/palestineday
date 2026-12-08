<?php
// Sementara: mencetak ke mana sebenarnya aplikasi menulis.
require __DIR__ . '/vendor/autoload.php';
$app = require_once __DIR__ . '/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\DaftarDonasi;
use Illuminate\Support\Facades\DB;

$c = config('database.connections.mysql');
echo "default connection : " . config('database.default') . "\n";
echo "mysql host         : " . $c['host'] . ":" . $c['port'] . "\n";
echo "mysql database     : " . $c['database'] . "\n";
echo "mysql user         : " . $c['username'] . "\n";

echo "\n--- yang dilihat aplikasi ---\n";
echo "DaftarDonasi max id: " . (int) DB::table('tbl_daftar_donasi')->max('id') . "\n";
echo "jumlah baris       : " . (int) DB::table('tbl_daftar_donasi')->count() . "\n";

echo "\n--- baris yang baru saja dibuat ---\n";
foreach (['PLD26EXTDPK202609270002', 'PLD26EXTDPK202609270003', 'PLD26EXTARC202610010001'] as $ref) {
    $d = DaftarDonasi::where('reference', $ref)->first();
    echo str_pad($ref, 28) . ($d
        ? "id={$d->id} via_bayar={$d->via_bayar} nominal={$d->nominal} updateby={$d->updateby}"
        : 'TIDAK ADA') . "\n";
}

echo "\n--- 5 baris terakhir ---\n";
foreach (DaftarDonasi::orderByDesc('id')->limit(5)->get() as $d) {
    echo "id={$d->id} ref={$d->reference} via={$d->via_bayar} nominal={$d->nominal} updateby={$d->updateby}\n";
}
