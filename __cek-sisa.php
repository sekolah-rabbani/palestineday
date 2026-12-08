<?php

/** Sementara: memeriksa sisa jejak uji. Dihapus setelah dipakai. */

require __DIR__ . '/vendor/autoload.php';

$app = require __DIR__ . '/bootstrap/app.php';
$app->instance('request', Illuminate\Http\Request::create('/', 'GET'));
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\Pld2026NotifUlangLog;
use App\Models\Pld2026Pendaftaran;

echo 'baris pl_2026_notif_ulang_log : ' . Pld2026NotifUlangLog::count() . PHP_EOL;

foreach (Pld2026NotifUlangLog::orderBy('id')->get() as $b) {
    echo '  ' . json_encode([
        'id' => $b->id,
        'id_pendaftaran' => $b->id_pendaftaran,
        'jenis_notif' => $b->jenis_notif,
        'status' => $b->status,
        'sumber' => $b->sumber,
        'request_id' => $b->request_id,
        'dikirim_oleh' => $b->dikirim_oleh,
        'created_at' => (string) $b->created_at,
    ], JSON_UNESCAPED_UNICODE) . PHP_EOL;
}

echo PHP_EOL;
echo 'notif_email_at terisi : ' . Pld2026Pendaftaran::whereNotNull('notif_email_at')->count() . PHP_EOL;
echo 'has_notif = 1         : ' . Pld2026Pendaftaran::where('has_notif', 1)->count() . PHP_EOL;
echo 'ket_notif terisi      : ' . Pld2026Pendaftaran::whereNotNull('ket_notif')->count() . PHP_EOL;
