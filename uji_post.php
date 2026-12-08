<?php
/**
 * Skrip sementara — dihapus setelah dijalankan.
 *
 * Menguji jalur yang tadi meledak: POST ke rute pendaftaran sungguhan.
 *
 * AMAN: muatan sengaja dibuat TIDAK LENGKAP (email, no_kontak, peserta,
 * dan kedua pernyataan kosong), jadi validasi pasti gagal dan store() tidak
 * pernah sampai ke INSERT. Jika ada satu baris saja yang tertulis, berarti
 * skrip ini salah dan itu akan langsung terlihat pada jumlah baris di bawah.
 */

require __DIR__ . '/vendor/autoload.php';
$app = require __DIR__ . '/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use Illuminate\Http\Request;
use App\Models\Pld2026Pendaftaran;

$gagal = 0;

$sebelum = Pld2026Pendaftaran::count();

$kirim = function (array $tambahan) use ($app) {
    $session = $app['session']->driver();
    $session->start();

    $muatan = array_merge([
        '_token' => $session->token(),
        'kategori_peserta' => 'eksternal',
        'kota' => 'bandung',
        'unit' => '1',
        'donasi' => '100.000',          // <- bentuk yang tadi meledak
        'operasional' => '1.000',
        // Sengaja TIDAK ada: email, no_kontak, peserta, setuju_*.
    ], $tambahan);

    $request = Request::create('/pld2026/pendaftaran', 'POST', $muatan);
    $request->setLaravelSession($session);

    $kernel = $app->make(Illuminate\Contracts\Http\Kernel::class);
    $respon = $kernel->handle($request);

    // Yang tersimpan di sesi adalah ViewErrorBag, bukan MessageBag — all()
    // bukan methodnya, jadi kantongnya harus dibuka dulu.
    $galat = $session->get('errors');
    $pesan = $galat instanceof \Illuminate\Support\ViewErrorBag
        ? $galat->getBag('default')->getMessages()
        : [];

    return [$respon, $pesan];
};

/* ------------------------------------------------------------------ */
try {
    list($respon, $galat) = $kirim([]);

    $kode = $respon->getStatusCode();
    printf("%s POST tidak meledak (status %d, bukan 500)\n", $kode < 500 ? 'ok  ' : 'GAGAL', $kode);
    if ($kode >= 500) $gagal++;

    $pesan = $galat ?: [];
    $teks = strtolower(implode(' | ', array_map(fn($v) => implode(' ', (array) $v), $pesan)));

    printf("%s galat \"No ending delimiter\" tidak muncul lagi\n",
        strpos($teks, 'delimiter') === false ? 'ok  ' : 'GAGAL');
    if (strpos($teks, 'delimiter') !== false) $gagal++;

    // donasi berformat harus DITERIMA — tidak ada galat untuk medan itu.
    printf("%s donasi \"100.000\" diterima (tidak ada galat donasi)\n",
        isset($pesan['donasi']) ? 'GAGAL' : 'ok  ');
    if (isset($pesan['donasi'])) $gagal++;
    if (isset($pesan['donasi'])) echo '     ' . implode(' ', (array) $pesan['donasi']) . "\n";

    printf("%s operasional \"1.000\" diterima\n",
        isset($pesan['operasional']) ? 'GAGAL' : 'ok  ');
    if (isset($pesan['operasional'])) $gagal++;

    // Validasi memang berjalan: medan yang sengaja dikosongkan harus melapor.
    foreach (['email', 'no_kontak', 'peserta'] as $medan) {
        $ada = isset($pesan[$medan]);
        printf("%s validasi tetap berjalan untuk %s\n", $ada ? 'ok  ' : 'GAGAL', $medan);
        if (!$ada) $gagal++;
    }
} catch (\Throwable $e) {
    printf("GAGAL POST meledak: %s\n     di %s:%d\n",
        $e->getMessage(), $e->getFile(), $e->getLine());
    $gagal++;
}

/* ------------------------------------------------------------------ */
echo "\n";
try {
    list($respon, $galat) = $kirim(['donasi' => '1.5']);
    $pesan = $galat ?: [];

    $ada = isset($pesan['donasi']);
    printf("%s donasi \"1.5\" ditolak dengan pesan sendiri\n", $ada ? 'ok  ' : 'GAGAL');
    if (!$ada) $gagal++;
    if ($ada) echo '     ' . implode(' ', (array) $pesan['donasi']) . "\n";
} catch (\Throwable $e) {
    printf("GAGAL: %s\n", $e->getMessage());
    $gagal++;
}

/* ------------------------------------------------------------------ */
$sesudah = Pld2026Pendaftaran::count();

echo "\n";
printf("%s tidak ada baris tertulis (sebelum %d, sesudah %d)\n",
    $sebelum === $sesudah ? 'ok  ' : 'BAHAYA', $sebelum, $sesudah);
if ($sebelum !== $sesudah) $gagal++;

echo "\n", $gagal === 0 ? "SEMUA COCOK\n" : "{$gagal} TIDAK COCOK\n";
