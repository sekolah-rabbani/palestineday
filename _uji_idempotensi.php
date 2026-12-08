<?php
/**
 * Skrip uji sementara — HAPUS setelah dipakai.
 *
 * Membuktikan aturan "satu pendaftaran = paling banyak satu baris donasi"
 * masih ditegakkan setelah cabang panggilan-ulang dihapus dari terima().
 * Tidak ada email yang dikirim: catatDonasi() hanya menyentuh buku besar.
 */

require __DIR__ . '/vendor/autoload.php';

$app = require_once __DIR__ . '/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\DaftarDonasi;
use App\Models\Pld2026Pendaftaran;
use Illuminate\Http\Request;

$id = $argv[1] ?? 'PLD26EXTARC202610010001';

$p = Pld2026Pendaftaran::where('id_pendaftaran', $id)->first();

if (! $p) {
    echo "TIDAK ADA pendaftaran {$id}\n";
    exit(1);
}

echo "pendaftaran : {$id} (status={$p->status_bayar}, donasi={$p->nominal_donasi}, kode_unik={$p->kode_unik})\n";

$sebelum = DaftarDonasi::where('reference', $id)->count();
echo "baris awal : {$sebelum}\n\n";

$controller = $app->make(App\Http\Controllers\Pld2026VerifikasiController::class);

$metode = new ReflectionMethod($controller, 'catatDonasi');
$metode->setAccessible(true);

$request = Request::create('/uji', 'POST', []);

$hasil1 = $metode->invoke($controller, $request, $p);
$jumlah1 = DaftarDonasi::where('reference', $id)->count();
echo "panggilan 1 : " . json_encode($hasil1) . "  -> {$jumlah1} baris\n";

$hasil2 = $metode->invoke($controller, $request, $p);
$jumlah2 = DaftarDonasi::where('reference', $id)->count();
echo "panggilan 2 : " . json_encode($hasil2) . "  -> {$jumlah2} baris\n\n";

$lulus = $jumlah1 === $sebelum + 1
    && $jumlah2 === $jumlah1
    && isset($hasil1['id'])
    && ($hasil2['alasan'] ?? null) === 'sudah-ada'
    && (int) $hasil2['id'] === (int) $hasil1['id'];

echo $lulus ? "LULUS\n" : "GAGAL\n";

exit($lulus ? 0 : 1);
