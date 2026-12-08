<?php
require __DIR__ . '/vendor/autoload.php';
$app = require_once __DIR__ . '/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$email = $argv[1] ?? '';
$p = App\Models\Pld2026Pendaftaran::with('peserta')->where('email', 'like', '%uji-smtp-gagal%')
    ->orderByDesc('id')->first();

if (!$p) { echo "!! TIDAK TERSIMPAN\n"; exit(1); }

echo "TERSIMPAN   : {$p->id_pendaftaran}\n";
echo "email       : {$p->email}\n";
echo "status_bayar: {$p->status_bayar}\n";
echo "peserta     : " . $p->peserta->pluck('nama_lengkap')->implode(', ') . "\n";
echo "total       : {$p->total_pembayaran}\n";
