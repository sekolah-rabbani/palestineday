<?php
require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
config(['mail.mailers.pld2026.transport' => 'log']);
$_SERVER['SERVER_NAME'] = '127.0.0.1';   // seperti dijalankan lewat artisan serve
app('mail.manager')->forgetMailers();
$p = App\Models\Pld2026Pendaftaran::with('peserta')->where('status_bayar','terverifikasi')->first();
app(App\Services\Pld2026Email::class)->terverifikasi($p, 'cekmsgid@contoh.invalid');
