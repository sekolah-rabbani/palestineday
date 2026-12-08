<?php

/**
 * Uji sementara: jalur GAGAL API kirim email PLD2026.
 *
 * Dihapus setelah selesai. Mesin ini menutup port SMTP ke luar, jadi kegagalan
 * sambungan dipancing dengan mengarahkan host ke 127.0.0.1:1 — ditolak seketika,
 * tidak menunggu timeout seperti smtp.gmail.com yang diam sampai batas waktu.
 *
 * Yang dibuktikan: kegagalan TETAP tercatat, dan yang tercatat bukan sekadar
 * "gagal" melainkan sebabnya — supaya daftar kerja panitia berguna.
 */

putenv('PLD2026_MAIL_TRANSPORT=smtp');
putenv('PLD2026_MAIL_HOST=127.0.0.1');
putenv('PLD2026_MAIL_PORT=1');
putenv('PLD2026_MAIL_ENCRYPTION=');

require __DIR__ . '/vendor/autoload.php';

$app = require __DIR__ . '/bootstrap/app.php';
$app->instance('request', Illuminate\Http\Request::create('/', 'GET'));

$kernel = $app->make(Illuminate\Contracts\Http\Kernel::class);
$kernel->bootstrap();

use App\Models\Pld2026NotifUlangLog;
use App\Models\Pld2026Pendaftaran;
use Illuminate\Http\Request;

$TOKEN = trim((string) config('pld2026.api.verifikasi.token'));

echo "mailer pld2026 -> host=" . config('mail.mailers.pld2026.host')
    . " port=" . config('mail.mailers.pld2026.port') . "\n";

$lulus = 0;
$gagal = 0;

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

$p = Pld2026Pendaftaran::where('status_bayar', 'terverifikasi')
    ->whereNotNull('email')
    ->where('email', '!=', '')
    ->orderByDesc('id_pendaftaran')
    ->first();

if (!$p) {
    echo "Tidak ada pendaftaran terverifikasi untuk diuji. Berhenti.\n";
    exit(1);
}

$id = $p->id_pendaftaran;
$statusAwal = $p->status_bayar;
$penanda = 'uji-gagal-' . getmypid();
$donasiAwal = App\Models\DaftarDonasi::where('reference', $id)->count();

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
    json_encode([
        'id_pendaftaran' => $id,
        'tipe_email' => 'pengingat-bayar',
        'sent_by' => 'panitia-uji',
        'request_id' => $penanda,
    ])
);

$res = $kernel->handle($req);
$json = json_decode($res->getContent(), true);

echo "  id_pendaftaran : $id\n";
echo "  status HTTP    : " . $res->getStatusCode() . "\n";
echo "  balasan        : " . json_encode($json, JSON_UNESCAPED_UNICODE) . "\n";

cek('balasan tetap 200 (kegagalan kirim bukan kegagalan permintaan)', $res->getStatusCode() === 200, (string) $res->getStatusCode());
cek('langkah.email = false', ($json['langkah']['email'] ?? null) === false, json_encode($json['langkah'] ?? null));

$baris = Pld2026NotifUlangLog::where('request_id', $penanda)->first();

if (!$baris) {
    cek('ada baris log kegagalan', false, 'tidak ada baris sama sekali');
} else {
    echo "  baris log      : " . json_encode([
        'jenis_notif' => $baris->jenis_notif,
        'sumber' => $baris->sumber,
        'status' => $baris->status,
        'kanal' => $baris->kanal,
        'tujuan' => $baris->tujuan,
        'kode_respons' => $baris->kode_respons,
        'respons_ringkas' => $baris->respons_ringkas,
        'dikirim_oleh' => $baris->dikirim_oleh,
    ], JSON_UNESCAPED_UNICODE) . "\n";

    cek('ada baris log kegagalan', true);
    cek('status = gagal', $baris->status === 'gagal', (string) $baris->status);
    cek('sumber = api', $baris->sumber === 'api', (string) $baris->sumber);
    cek('kanal = email', $baris->kanal === 'email', (string) $baris->kanal);
    cek('tujuan tetap tercatat walau gagal', $baris->tujuan === $p->email, (string) $baris->tujuan);
    cek('dikirim_oleh terisi', $baris->dikirim_oleh === 'panitia-uji', (string) $baris->dikirim_oleh);
    cek(
        'respons_ringkas berisi sebabnya, bukan pesan mentah',
        is_string($baris->respons_ringkas) && $baris->respons_ringkas !== '',
        var_export($baris->respons_ringkas, true)
    );
    cek(
        'kode_respons NULL, bukan angka yang salah baca dari nomor port',
        $baris->kode_respons === null,
        var_export($baris->kode_respons, true)
    );
}

$p2 = $p->fresh();
cek('status_bayar TIDAK disentuh walau emailnya gagal', $p2->status_bayar === $statusAwal, (string) $p2->status_bayar);
cek(
    'donasi tetap tidak masuk',
    App\Models\DaftarDonasi::where('reference', $id)->count() === $donasiAwal,
    (string) App\Models\DaftarDonasi::where('reference', $id)->count()
);

echo "\n== Pembersihan ==\n";
$dihapus = Pld2026NotifUlangLog::where('request_id', $penanda)->delete();
echo "  baris uji dihapus: $dihapus\n";
cek('jejak uji bersih', Pld2026NotifUlangLog::where('request_id', $penanda)->count() === 0);

echo "\n=====================================\n";
echo "LULUS: $lulus   GAGAL: $gagal\n";
exit($gagal === 0 ? 0 : 1);
