<?php
/**
 * Skrip sementara — membuktikan /pld2026/baru dan /pld2026 berperilaku sama
 * soal pengiriman email. Jalankan satu prefix per proses:
 *
 *   php __uji-prefix-email.php pld2026/baru
 *   php __uji-prefix-email.php pld2026
 *
 * Dihapus setelah selesai dipakai.
 */

require __DIR__ . '/vendor/autoload.php';

$prefix = $argv[1] ?? 'pld2026';

$app = require __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Http\Kernel::class);

// Request dipasang SEBELUM bootstrap: RouteServiceProvider::boot() membaca
// request()->segment() untuk memilih prefix, jadi urutannya menentukan.
$request = Illuminate\Http\Request::create('/' . $prefix . '/pendaftaran-ots', 'GET');
$app->instance('request', $request);
$kernel->bootstrap();

use App\Services\Pld2026Email;
use App\Services\Pld2026Tampilan;
use Illuminate\Support\Facades\Mail;

echo "prefix diuji        : /{$prefix}\n";
echo "Pld2026Tampilan     : pratinjau=" . var_export(Pld2026Tampilan::pratinjau(), true) . "\n";
echo "route('pld2026.index') -> " . route('pld2026.index') . "\n";

// Transport log: mesin ini menutup semua port SMTP keluar. Di-override di sini
// (bukan lewat .env) supaya kebal terhadap config yang ter-cache.
config(['mail.mailers.pld2026.transport' => 'log']);
Mail::forgetMailers();

$log = storage_path('logs/laravel.log');
$ukuranSebelum = file_exists($log) ? filesize($log) : 0;

$pengirim = $app->make(Pld2026Email::class);
$emailTujuan = 'uji-prefix@example.com';

$terkirim = $pengirim->tautanAkses($emailTujuan, 'TOKENUJI123');

echo "tautanAkses()       : " . var_export($terkirim, true) . "\n";
echo "galatTerakhir()     : " . var_export($pengirim->galatTerakhir(), true) . "\n";

clearstatcache();
$ukuranSesudah = file_exists($log) ? filesize($log) : 0;
$bertambah = $ukuranSesudah - $ukuranSebelum;

echo "log bertambah       : {$bertambah} byte\n";

// Tautan di dalam email harus mengikuti prefix yang aktif — bukan bug, tapi
// perlu diketahui: surat dari /baru memuat alamat /pld2026/baru/…
$isi = '';
if ($bertambah > 0) {
    $handle = fopen($log, 'r');
    fseek($handle, $ukuranSebelum);
    $isi = fread($handle, $bertambah);
    fclose($handle);
}

preg_match_all('#https?://[^\s"\'<>]*(?:pld2026|baru)[^\s"\'<>]*#', $isi, $cocok);
$tautan = array_values(array_unique($cocok[0] ?? []));

echo "tautan dalam surat  : " . (count($tautan) ? implode("\n                      ", array_slice($tautan, 0, 3)) : '(tidak ada)') . "\n";

echo "PUTUSAN             : " . ($terkirim === true ? 'EMAIL DIKIRIM' : 'EMAIL TIDAK DIKIRIM') . "\n";

// --- Jalur OTS yang persis dikeluhkan ------------------------------------
// Penerimanya dialihkan ke alamat uji lewat argumen $ke, jadi tidak ada
// pendaftar sungguhan yang ikut tersurati walau barisnya diambil dari DB.
echo "\n-- terverifikasiOts (jalur OTS) --\n";

try {
    $pendaftaran = App\Models\Pld2026Pendaftaran::with('peserta')
        ->whereNotNull('email')
        ->where('email', '!=', '')
        ->orderByDesc('id')
        ->first();

    if (!$pendaftaran) {
        echo "tidak ada baris pendaftaran di DB, uji OTS dilewati\n";
    } else {
        echo "baris dipakai       : " . $pendaftaran->id_pendaftaran . "\n";

        Mail::forgetMailers();
        $sebelumOts = filesize($log);

        $terkirimOts = $pengirim->terverifikasiOts($pendaftaran, $emailTujuan);

        clearstatcache();
        echo "terverifikasiOts()  : " . var_export($terkirimOts, true) . "\n";
        echo "galatTerakhir()     : " . var_export($pengirim->galatTerakhir(), true) . "\n";
        echo "log bertambah       : " . (filesize($log) - $sebelumOts) . " byte\n";
    }
} catch (\Throwable $e) {
    echo "uji OTS dilewati     : " . get_class($e) . ': ' . strtok($e->getMessage(), "\n") . "\n";
}
