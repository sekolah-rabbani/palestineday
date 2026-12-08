<?php

/**
 * Uji kirim surat (SEMENTARA — hapus sesudah dipakai).
 *
 * Memakai konfigurasi yang SAMA PERSIS dengan yang dipakai formulir OTS:
 * mailer `pld2026` dari Mail::mailer(config('pld2026.mail.mailer')).
 *
 * Tujuannya memisahkan tiga sebab kegagalan yang gejalanya di layar sama
 * persis ("Tiket GAGAL dikirim"):
 *
 *   - jaringan  : tidak bisa membuka soket ke host SMTP  -> Connection could not be established
 *   - kredensial: soket terbuka, Gmail menolak akun      -> 535 / Username and Password not accepted
 *   - pengirim  : soket terbuka, From bukan alias        -> 550 From address not allowed
 *
 * Jalankan: php __uji_surat.php
 */

require __DIR__ . '/vendor/autoload.php';

$app = require __DIR__ . '/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$konfig = config('pld2026.mail');
$mailer = config('mail.mailers.' . $konfig['mailer']);

echo "mailer          : {$konfig['mailer']}\n";
echo "transport       : {$mailer['transport']}\n";
echo "host            : {$mailer['host']}\n";
echo "port            : {$mailer['port']}\n";
echo "encryption      : {$mailer['encryption']}\n";
echo "username        : {$mailer['username']}\n";
echo "password terisi : " . ($mailer['password'] === null || $mailer['password'] === '' ? 'TIDAK' : 'ya') . "\n";
echo "from_address    : {$konfig['from_address']}\n";
echo "from_name       : " . json_encode($konfig['from_name']) . "\n";
echo "config ter-cache: " . (is_file(__DIR__ . '/bootstrap/cache/config.php') ? 'YA' : 'tidak') . "\n";
echo "----------------------------------------------------------\n";

$ujung = 'uji-otas-' . date('YmdHis') . '@contoh.invalid';

$mulai = microtime(true);

try {
    Illuminate\Support\Facades\Mail::mailer($konfig['mailer'])
        ->raw('Uji sambungan SMTP dari modul Palestine Day 2026.', function ($message) use ($ujung, $konfig) {
            $message->to('kepada@contoh.invalid')
                ->subject('Uji sambungan SMTP')
                ->from($konfig['from_address'], $konfig['from_name']);
        });

    printf("HASIL: TERKIRIM (%.1f detik)\n", microtime(true) - $mulai);
} catch (\Throwable $e) {
    printf("HASIL: GAGAL (%.1f detik)\n", microtime(true) - $mulai);
    echo "pesan  : " . $e->getMessage() . "\n";
}
