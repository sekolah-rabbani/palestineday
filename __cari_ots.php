<?php
require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
$rows = Illuminate\Support\Facades\DB::connection('mysql_secondary')
    ->table('pl_2026_pendaftaran')
    ->where('tipe_pendaftaran','on_the_spot')
    ->orderByDesc('id')
    ->limit(8)
    ->get(['id_pendaftaran','ots_by','email','status_bayar','total_pembayaran']);
foreach ($rows as $r) {
    echo $r->id_pendaftaran, ' | ots_by=', $r->ots_by, ' | email=[', $r->email, '] | ', $r->status_bayar, ' | ', $r->total_pembayaran, "\n";
}
