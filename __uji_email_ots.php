<?php
/*
 * Uji render email OTS tanpa mengirim apa pun.
 *
 * Memakai baris pendaftaran yang SUDAH ADA di database (tidak menulis apa
 * pun), lalu merender view-nya dengan Pld2026Email::render() — jalur yang
 * sama dengan panel uji. Dibuang setelah dipakai.
 */

require __DIR__ . '/vendor/autoload.php';

$app = require_once __DIR__ . '/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\Pld2026Pendaftaran;
use App\Services\Pld2026Email;

// 1. Daftar jenis harus memuat entri ke-6.
$jenis = Pld2026Email::jenis();
echo 'jenis: ' . implode(', ', array_keys($jenis)) . PHP_EOL;
echo 'ada terverifikasi-ots: ' . (isset($jenis['terverifikasi-ots']) ? 'ya' : 'TIDAK') . PHP_EOL;

// 2. Ambil satu baris pendaftaran sebagai bahan.
$p = Pld2026Pendaftaran::orderByDesc('id')->first();
if (!$p) {
    fwrite(STDERR, "Tidak ada baris pendaftaran untuk diuji.\n");
    exit(1);
}
echo 'diuji dengan: ' . $p->id_pendaftaran . ' (' . $p->tipe_pendaftaran . ', status=' . $p->status_bayar . ')' . PHP_EOL;

// 3. Render. Kedua bentuk diuji: tanpa $message (pratinjau) dan dengan tiruan
//    $message (jalur kirim sungguhan, tempat embedData() dipanggil).
$html = app(Pld2026Email::class)->render('terverifikasi-ots', ['p' => $p]);
echo 'render tanpa message: ' . strlen($html) . ' byte' . PHP_EOL;

$tiruan = new class {
    public function embedData($data, $nama, $tipe)
    {
        return 'data:' . $tipe . ';base64,AAA';
    }
};
$html2 = app(Pld2026Email::class)->render('terverifikasi-ots', ['p' => $p], $tiruan);
echo 'render dengan message: ' . strlen($html2) . ' byte' . PHP_EOL;

// 4. Kalimat penanda harus ada, dan tautan bayar harus TIDAK ada.
foreach ([
    'On The Spot (di tempat)' => true,
    'Kartu Tiket Kehadiran' => true,
    'Lihat Halaman Pendaftaran Saya' => false,
] as $teks => $harusAda) {
    $ada = strpos($html2, $teks) !== false;
    printf("  %-34s %s %s\n", $teks, $ada ? 'ada' : 'tidak ada',
        $ada === $harusAda ? 'OK' : '<<< SALAH');
}

// 5. Baris OTS sungguhan, dan baris yang nominalnya berbeda dari tagihan.
//    Keduanya dirender supaya cabang @if ($adaSelisih) benar-benar dijalankan
//    — cabang yang tidak pernah dieksekusi adalah cabang yang belum diuji.
foreach ([
    'ots' => Pld2026Pendaftaran::where('tipe_pendaftaran', 'on_the_spot')->orderByDesc('id')->first(),
    'nominal-beda' => Pld2026Pendaftaran::whereColumn('nominal_dibayar', '!=', 'total_pembayaran')
        ->whereNotNull('nominal_dibayar')->first(),
] as $nama => $baris) {
    if (!$baris) {
        echo "  {$nama}: tidak ada barisnya" . PHP_EOL;
        continue;
    }

    $h = app(Pld2026Email::class)->render('terverifikasi-ots', ['p' => $baris], $tiruan);
    printf("  %-14s %s (%s) -> %d byte, blok selisih: %s\n",
        $nama,
        $baris->id_pendaftaran,
        $baris->status_bayar,
        strlen($h),
        strpos($h, 'berbeda dari nominal tagihan') !== false ? 'ADA' : 'tidak ada');
    file_put_contents(__DIR__ . '/__uji-email-ots-' . $nama . '.html', $h);
}

echo PHP_EOL . 'tulis HTML ke __uji-email-ots.html untuk diperiksa mata' . PHP_EOL;
file_put_contents(__DIR__ . '/__uji-email-ots.html', $html2);
