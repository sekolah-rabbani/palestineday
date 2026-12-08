<?php

/**
 * Uji sementara: penandaan notif_email_at / has_notif / ket_notif.
 *
 * Dihapus setelah selesai. Merusak-balikkan kolom pelacakan pada DUA
 * pendaftaran uji, lalu MENGEMBALIKANNYA ke nilai semula di akhir — termasuk
 * kalau skripnya berhenti di tengah, karena pemulihannya didaftarkan lewat
 * register_shutdown_function.
 */

putenv('PLD2026_MAIL_TRANSPORT=log');

require __DIR__ . '/vendor/autoload.php';

$app = require __DIR__ . '/bootstrap/app.php';
$app->instance('request', Illuminate\Http\Request::create('/', 'GET'));

$kernel = $app->make(Illuminate\Contracts\Http\Kernel::class);
$kernel->bootstrap();

use App\Models\Pld2026NotifUlangLog;
use App\Models\Pld2026Pendaftaran;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

$TOKEN = trim((string) config('pld2026.api.verifikasi.token'));
$lulus = 0;
$gagal = 0;
$pulihkan = [];

function cek(string $judul, bool $benar, string $rincian = ''): void
{
    global $lulus, $gagal;

    if ($benar) {
        $lulus++;
        echo "  OK   $judul\n";
    } else {
        $gagal++;
        echo "  GAGAL $judul" . ($rincian !== '' ? "  <-- $rincian" : '') . "\n";
    }
}

/** Simpan tiga kolom pelacakan apa adanya, untuk dikembalikan di akhir. */
function simpan(string $id): void
{
    global $pulihkan;

    $pulihkan[$id] = DB::connection('mysql_secondary')
        ->table('pl_2026_pendaftaran')
        ->where('id_pendaftaran', $id)
        ->first(['notif_email_at', 'has_notif', 'ket_notif']);
}

function pulihkanSemua(): void
{
    global $pulihkan;

    foreach ($pulihkan as $id => $nilai) {
        DB::connection('mysql_secondary')
            ->table('pl_2026_pendaftaran')
            ->where('id_pendaftaran', $id)
            ->update([
                'notif_email_at' => $nilai->notif_email_at,
                'has_notif' => $nilai->has_notif,
                'ket_notif' => $nilai->ket_notif,
            ]);
    }

    $pulihkan = [];
}

register_shutdown_function('pulihkanSemua');

function kolom(string $id): object
{
    return DB::connection('mysql_secondary')
        ->table('pl_2026_pendaftaran')
        ->where('id_pendaftaran', $id)
        ->first(['notif_email_at', 'has_notif', 'ket_notif', 'status_bayar']);
}

function panggil(array $isi): array
{
    global $kernel, $TOKEN;

    $req = Request::create(
        '/api/pld2026/verifikasi',
        'POST',
        [],
        [],
        [],
        [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_ACCEPT' => 'application/json',
            'HTTP_X_PLD2026_TOKEN' => $TOKEN,
        ],
        json_encode($isi)
    );

    $res = $kernel->handle($req);

    return ['status' => $res->getStatusCode(), 'json' => json_decode($res->getContent(), true)];
}

// ---------------------------------------------------------------------------
echo "== Persiapan ==\n";

$kandidat = Pld2026Pendaftaran::where('status_bayar', 'terverifikasi')
    ->whereNotNull('email')
    ->where('email', '!=', '')
    ->orderByDesc('id_pendaftaran')
    ->limit(2)
    ->pluck('id_pendaftaran')
    ->all();

if (count($kandidat) < 2) {
    echo "Butuh dua pendaftaran terverifikasi untuk diuji. Berhenti.\n";
    exit(1);
}

[$A, $B] = $kandidat;

foreach ($kandidat as $satu) {
    simpan($satu);
}

// Paksa keduanya mulai dari keadaan "belum pernah dikabari".
foreach ($kandidat as $satu) {
    DB::connection('mysql_secondary')->table('pl_2026_pendaftaran')
        ->where('id_pendaftaran', $satu)
        ->update(['notif_email_at' => null, 'has_notif' => 0, 'ket_notif' => null]);
}

echo "  A = $A\n  B = $B\n";
echo "  keduanya dimulai dengan notif_email_at NULL\n";

$jejakAwal = Pld2026NotifUlangLog::count();

// ---------------------------------------------------------------------------
echo "\n== 1. Mode kirim-saja TIDAK menandai apa pun ==\n";
$r = panggil(['id_pendaftaran' => $A, 'tipe_email' => 'pengingat-bayar', 'sent_by' => 'uji']);
cek('email terkirim', ($r['json']['langkah']['email'] ?? null) === true, json_encode($r['json']));

$k = kolom($A);
cek('notif_email_at tetap NULL', $k->notif_email_at === null, var_export($k->notif_email_at, true));
cek('has_notif tetap 0', (int) $k->has_notif === 0, (string) $k->has_notif);
cek('ket_notif tetap NULL', $k->ket_notif === null, var_export($k->ket_notif, true));

// ---------------------------------------------------------------------------
echo "\n== 2. Email verifikasi terkirim -> ditandai ==\n";
$r = panggil(['id_pendaftaran' => $A, 'tipe_email' => 'terverifikasi', 'ulangi' => true, 'sent_by' => 'uji']);
cek('balasan 200', $r['status'] === 200, (string) $r['status']);
cek('email terkirim', ($r['json']['langkah']['email'] ?? null) === true, json_encode($r['json']));

$k = kolom($A);
cek('notif_email_at terisi', $k->notif_email_at !== null, var_export($k->notif_email_at, true));
cek('has_notif jadi 1', (int) $k->has_notif === 1, (string) $k->has_notif);
cek('ket_notif = OK', $k->ket_notif === 'OK', (string) $k->ket_notif);
cek('status_bayar tidak berubah', $k->status_bayar === 'terverifikasi', (string) $k->status_bayar);

$waktuPertama = $k->notif_email_at;

// ---------------------------------------------------------------------------
echo "\n== 3. Kirim ulang TIDAK menimpa waktu kirim pertama ==\n";
// Nilai lama yang sengaja dipasang: kalau kodenya menimpa, selisihnya akan
// terlihat jelas — bukan dua panggilan dalam detik yang sama.
DB::connection('mysql_secondary')->table('pl_2026_pendaftaran')
    ->where('id_pendaftaran', $A)
    ->update(['notif_email_at' => '2020-01-01 00:00:00', 'ket_notif' => 'JANGAN-DITIMPA']);

$r = panggil(['id_pendaftaran' => $A, 'tipe_email' => 'terverifikasi', 'ulangi' => true, 'sent_by' => 'uji']);
cek('email terkirim lagi', ($r['json']['langkah']['email'] ?? null) === true, json_encode($r['json']));

$k = kolom($A);
cek(
    'notif_email_at tetap 2020-01-01',
    str_starts_with((string) $k->notif_email_at, '2020-01-01'),
    (string) $k->notif_email_at
);
cek('ket_notif tidak ditimpa', $k->ket_notif === 'JANGAN-DITIMPA', (string) $k->ket_notif);

echo "  (waktu kirim pertama tadi: $waktuPertama)\n";

// ---------------------------------------------------------------------------
echo "\n== 4. terverifikasi-ots juga menandai ==\n";
DB::connection('mysql_secondary')->table('pl_2026_pendaftaran')
    ->where('id_pendaftaran', $B)
    ->update(['notif_email_at' => null, 'has_notif' => 0, 'ket_notif' => null]);

$r = panggil(['id_pendaftaran' => $B, 'tipe_email' => 'terverifikasi-ots', 'ulangi' => true, 'sent_by' => 'uji']);
cek('balasan 200', $r['status'] === 200, (string) $r['status']);
cek('email terkirim', ($r['json']['langkah']['email'] ?? null) === true, json_encode($r['json']));

$k = kolom($B);
cek('notif_email_at terisi', $k->notif_email_at !== null, var_export($k->notif_email_at, true));
cek('has_notif jadi 1', (int) $k->has_notif === 1, (string) $k->has_notif);
cek('ket_notif = OK', $k->ket_notif === 'OK', (string) $k->ket_notif);

// ---------------------------------------------------------------------------
echo "\n== 5. Email GAGAL tidak menandai ==\n";
DB::connection('mysql_secondary')->table('pl_2026_pendaftaran')
    ->where('id_pendaftaran', $B)
    ->update(['notif_email_at' => null, 'has_notif' => 0, 'ket_notif' => null]);

// Ganti mailer ke host yang menolak seketika, lalu lupakan mailer yang sudah
// tersimpan — MailManager menyimpan hasil resolusi dan tidak membacanya ulang.
//
// `transport` WAJIB ikut diganti: skrip ini menyalakan PLD2026_MAIL_TRANSPORT=log
// di kepala berkas, dan selama transport-nya masih 'log' suratnya hanya ditulis
// ke berkas log — host dan port tidak pernah dipakai, jadi pengirimannya
// "berhasil" apa pun isi host-nya.
config([
    'mail.mailers.pld2026.transport' => 'smtp',
    'mail.mailers.pld2026.host' => '127.0.0.1',
    'mail.mailers.pld2026.port' => 1,
    'mail.mailers.pld2026.encryption' => null,
]);
app('mail.manager')->forgetMailers();

$r = panggil(['id_pendaftaran' => $B, 'tipe_email' => 'terverifikasi', 'ulangi' => true, 'sent_by' => 'uji']);
cek('balasan tetap 200', $r['status'] === 200, (string) $r['status']);
cek('langkah.email = false', ($r['json']['langkah']['email'] ?? null) === false, json_encode($r['json']));

$k = kolom($B);
cek('notif_email_at TETAP NULL walau sudah dicoba', $k->notif_email_at === null, var_export($k->notif_email_at, true));
cek('has_notif tetap 0', (int) $k->has_notif === 0, (string) $k->has_notif);
cek('ket_notif tetap NULL', $k->ket_notif === null, var_export($k->ket_notif, true));

$logGagal = Pld2026NotifUlangLog::where('id_pendaftaran', $B)
    ->where('status', 'gagal')
    ->count();
cek('kegagalannya tetap tercatat di tabel log', $logGagal >= 1, "dapat $logGagal");

// ---------------------------------------------------------------------------
echo "\n== Pembersihan ==\n";

echo "  baris log untuk A dan B sebelum dibersihkan: "
    . Pld2026NotifUlangLog::whereIn('id_pendaftaran', $kandidat)->count() . "\n";

$dihapus = Pld2026NotifUlangLog::whereIn('id_pendaftaran', $kandidat)
    ->where('sumber', 'api')
    ->delete();

pulihkanSemua();
echo "  kolom pelacakan A dan B dikembalikan ke nilai semula\n";
echo "  baris log uji dihapus: $dihapus\n";

echo "  A: " . json_encode(kolom($A)) . "\n";
echo "  B: " . json_encode(kolom($B)) . "\n";

$sisa = Pld2026NotifUlangLog::whereIn('id_pendaftaran', $kandidat)->count();
cek('jejak log untuk kedua pendaftaran uji bersih', $sisa === 0, "sisa $sisa");

echo "\n=====================================\n";
echo "LULUS: $lulus   GAGAL: $gagal\n";
exit($gagal === 0 ? 0 : 1);
