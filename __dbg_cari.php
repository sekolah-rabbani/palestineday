<?php
require __DIR__ . '/vendor/autoload.php';
$app = require __DIR__ . '/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
$rows = App\Models\Pld2026Pendaftaran::where('tipe_pendaftaran','on_the_spot')
    ->orderByDesc('id')->limit(4)->get(['id_pendaftaran','unit','kota','status_bayar','total_pembayaran']);
foreach ($rows as $r) {
    echo $r->id_pendaftaran . ' | ' . $r->unit . ' | ' . $r->kota . ' | ' . $r->status_bayar . ' | ' . $r->total_pembayaran . "\n";
}
