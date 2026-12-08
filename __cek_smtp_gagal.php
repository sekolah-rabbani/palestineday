<?php

/**
 * Skrip sekali pakai — uji kegagalan SMTP.
 *
 * Dijalankan dengan mailer `pld2026` diarahkan ke host yang tidak ada:
 *
 *     PLD2026_MAIL_HOST=127.0.0.1 PLD2026_MAIL_PORT=1 php __cek_smtp_gagal.php
 *
 * Yang dibuktikan: pendaftaran TETAP tersimpan walau emailnya gagal terkirim,
 * dan yang muncul hanya catatan di laravel.log. Permintaannya dikirim lewat
 * kernel HTTP sungguhan, jadi yang diuji adalah controller aslinya —
 * bukan tiruan.
 *
 * Baris uji yang dibuat akan dihapus lagi di akhir skrip.
 */

require __DIR__ . '/vendor/autoload.php';

$app = require_once __DIR__ . '/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\Pld2026Pendaftaran;
use App\Services\Pld2026Lokasi;
use Illuminate\Http\Request;

$lokasi = app(Pld2026Lokasi::class);
$kota = $lokasi->kota()[0];
$unit = collect($lokasi->unit($kota))->first();

if (!$unit) {
    fwrite(STDERR, "Tidak ada unit untuk kota $kota\n");
    exit(1);
}

$email = 'uji-smtp-gagal-' . date('YmdHis') . '@contoh.invalid';

echo "Mailer pld2026 : " . config('mail.mailers.pld2026.host') . ':' . config('mail.mailers.pld2026.port') . "\n";
echo "Kota / unit    : $kota / {$unit->sublokasi} (id {$unit->id})\n";
echo "Email uji      : $email\n\n";

$log = storage_path('logs/laravel.log');
$sebelum = file_exists($log) ? filesize($log) : 0;

$request = Request::create('/pld2026/pendaftaran', 'POST', [
    'email' => $email,
    'no_kontak' => '081234567890',
    'kategori_peserta' => 'eksternal',
    'kota' => $kota,
    'unit' => $unit->id,
    'peserta' => [
        ['nama_lengkap' => 'Uji SMTP Gagal'],
    ],
    'donasi' => '100000',
    'operasional' => '0',
    'setuju_kebenaran' => '1',
    'setuju_dokumentasi' => '1',
]);

$response = $app->make(Illuminate\Contracts\Http\Kernel::class)->handle($request);

echo "Kode balasan   : " . $response->getStatusCode() . "\n";

$tersimpan = Pld2026Pendaftaran::where('email', $email)->first();

if ($tersimpan) {
    echo "PENDAFTARAN TERSIMPAN: {$tersimpan->id_pendaftaran}\n";
} else {
    echo "!! PENDAFTARAN TIDAK TERSIMPAN — inilah yang tidak boleh terjadi\n";
}

$h = fopen($log, 'r');
fseek($h, $sebelum);
$baru = stream_get_contents($h);
fclose($h);

echo "\nCatatan di laravel.log:\n";
foreach (explode("\n", $baru) as $b) {
    if (strpos($b, 'gagal kirim email pendaftaran') !== false
        || strpos($b, 'gagal mengirim email') !== false) {
        echo '  ' . trim(substr($b, 0, 160)) . "\n";
    }
}

// Alamat emailnya memakai domain .invalid, jadi pengirimannya memang selalu
// gagal; penanda ini yang dipakai membersihkan barisnya kalau skripnya
// berhenti sebelum sampai ke bawah.
$bersihkan = getenv('UJI_SMTP_SIMPAN');

if ($bersihkan !== '1' && $tersimpan) {
    foreach ($tersimpan->peserta as $orang) {
        $orang->delete();
    }

    $id = $tersimpan->id_pendaftaran;
    $tersimpan->delete();
    echo "\nBaris uji $id dihapus lagi.\n";
} elseif ($tersimpan) {
    echo "\nBaris uji DIBIARKAN (UJI_SMTP_SIMPAN=1).\n";
}
