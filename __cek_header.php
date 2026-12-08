<?php
require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
config(['mail.mailers.pld2026.transport' => 'log']);
app('mail.manager')->forgetMailers();
$p = App\Models\Pld2026Pendaftaran::with('peserta')->where('status_bayar','terverifikasi')->first();
$svc = app(App\Services\Pld2026Email::class);
$ok = $svc->terverifikasi($p, 'cekheader@contoh.invalid');
echo "terkirim: ".var_export($ok,true).PHP_EOL;
