<?php

/**
 * Uji sementara: API kirim email PLD2026 lewat kernel HTTP.
 *
 * Dihapus setelah selesai. Tidak mengubah data staging: semua tipe email yang
 * diuji di sini memakai pendaftaran yang SUDAH terverifikasi, sehingga jalur
 * "klaim status" tidak pernah berjalan. Baris pl_2026_notif_ulang_log yang
 * terbentuk dihapus lagi di akhir.
 */

putenv('PLD2026_MAIL_TRANSPORT=log');

require __DIR__ . '/vendor/autoload.php';

$app = require __DIR__ . '/bootstrap/app.php';

// Request harus sudah ada di container SEBELUM bootstrap: RouteServiceProvider
// meresolusinya saat memuat rute, dan tanpa ini bootstrap langsung meledak
// dengan "Target class [request] does not exist".
$app->instance('request', Illuminate\Http\Request::create('/', 'GET'));

$kernel = $app->make(Illuminate\Contracts\Http\Kernel::class);
$kernel->bootstrap();

use App\Models\DaftarDonasi;
use App\Models\Pld2026NotifUlangLog;
use App\Models\Pld2026Pendaftaran;
use Illuminate\Http\Request;

$TOKEN = trim((string) config('pld2026.api.verifikasi.token'));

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
    $teks = $res->getContent();
    $json = json_decode($teks, true);

    return [
        'status' => $res->getStatusCode(),
        'json' => is_array($json) ? $json : null,
        'teks' => $teks,
    ];
}

// ---------------------------------------------------------------------------
echo "== Persiapan ==\n";

// Pendaftaran contoh: yang SUDAH terverifikasi, punya email, dan punya peserta.
// Sengaja yang sudah terverifikasi supaya jalur klaim status tidak berjalan dan
// data staging tidak berubah.
$p = Pld2026Pendaftaran::with('peserta')
    ->where('status_bayar', 'terverifikasi')
    ->whereNotNull('email')
    ->where('email', '!=', '')
    ->orderByDesc('id_pendaftaran')
    ->first();

if (!$p) {
    echo "Tidak ada pendaftaran terverifikasi untuk diuji. Berhenti.\n";
    exit(1);
}

$id = $p->id_pendaftaran;
$email = $p->email;
$statusAwal = $p->status_bayar;
$konfirmasiAwal = (string) $p->konfirmasi_bayar_at;
$donasiAwal = DaftarDonasi::where('reference', $id)->count();

echo "  id_pendaftaran : $id\n";
echo "  email          : $email\n";
echo "  status         : $statusAwal\n";
echo "  donasi (awal)  : $donasiAwal baris\n";
echo "  token          : " . ($TOKEN === '' ? '(KOSONG!)' : substr($TOKEN, 0, 8) . '…') . "\n";

// Nomor unik untuk menandai baris uji supaya bisa dibersihkan lagi.
$penanda = 'uji-' . getmypid();
$awalJejak = Pld2026NotifUlangLog::count();

// ---------------------------------------------------------------------------
echo "\n== 1. Token salah ditolak ==\n";
$simpanToken = $TOKEN;
$GLOBALS['TOKEN'] = 'salah-sekali';
$r = panggil(['id_pendaftaran' => $id]);
cek('balasan 403', $r['status'] === 403, 'dapat ' . $r['status']);
$GLOBALS['TOKEN'] = $simpanToken;
$TOKEN = $simpanToken;

// ---------------------------------------------------------------------------
echo "\n== 2. Jenis yang ditolak dan yang ngawur ==\n";
$r = panggil(['id_pendaftaran' => $id, 'tipe_email' => 'akses']);
cek('akses -> 422', $r['status'] === 422, 'dapat ' . $r['status']);
cek('menyebut jenis_yang_ada', isset($r['json']['jenis_yang_ada']) && is_array($r['json']['jenis_yang_ada']), $r['teks']);
cek(
    'akses TIDAK ada di jenis_yang_ada',
    !in_array('akses', $r['json']['jenis_yang_ada'] ?? [], true),
    $r['teks']
);
cek('jenis_yang_ada berisi 5 jenis', count($r['json']['jenis_yang_ada'] ?? []) === 5, json_encode($r['json']['jenis_yang_ada'] ?? null));

$r = panggil(['id_pendaftaran' => $id, 'tipe_email' => 'jenis-yang-ngawur']);
cek('jenis ngawur -> 422', $r['status'] === 422, 'dapat ' . $r['status']);

// ---------------------------------------------------------------------------
echo "\n== 3. tipe_email kosong = perilaku lama (regresi) ==\n";
$r = panggil(['id_pendaftaran' => $id]);
cek('balasan 200', $r['status'] === 200, 'dapat ' . $r['status']);
cek('tipe_email jadi terverifikasi', ($r['json']['tipe_email'] ?? null) === 'terverifikasi', $r['teks']);
cek('tidak mengubah apa pun (baru=false)', ($r['json']['baru'] ?? null) === false, $r['teks']);
cek('langkah semuanya false', ($r['json']['langkah'] ?? null) === ['status' => false, 'donasi' => false, 'email' => false], $r['teks']);

// ---------------------------------------------------------------------------
echo "\n== 4. Mode kirim-saja: pengingat-bayar ==\n";
$r = panggil([
    'id_pendaftaran' => $id,
    'tipe_email' => 'pengingat-bayar',
    'sent_by' => 'panitia-uji',
    'request_id' => $penanda,
]);
cek('balasan 200', $r['status'] === 200, 'dapat ' . $r['status']);
cek('email terkirim', ($r['json']['langkah']['email'] ?? null) === true, $r['teks']);
cek('status TIDAK disentuh', ($r['json']['langkah']['status'] ?? null) === false, $r['teks']);
cek('donasi TIDAK disentuh', ($r['json']['langkah']['donasi'] ?? null) === false, $r['teks']);
cek('status_bayar tetap terverifikasi', ($r['json']['status_bayar'] ?? null) === 'terverifikasi', $r['teks']);

// ---------------------------------------------------------------------------
echo "\n== 5. Baris log ==\n";
$log = Pld2026NotifUlangLog::where('request_id', $penanda)
    ->orderBy('id')
    ->get();

$baris = $log->last() ?: null;

if ($baris) {
    echo "     " . json_encode([
        'id_pendaftaran' => $baris->id_pendaftaran,
        'jenis_notif' => $baris->jenis_notif,
        'sumber' => $baris->sumber,
        'status' => $baris->status,
        'kanal' => $baris->kanal,
        'tujuan' => $baris->tujuan,
        'kode_respons' => $baris->kode_respons,
        'respons_ringkas' => $baris->respons_ringkas,
        'request_id' => $baris->request_id,
        'dikirim_oleh' => $baris->dikirim_oleh,
    ], JSON_UNESCAPED_UNICODE) . "\n";
}

cek('ada baris log', $baris !== null);
cek('sumber = api', ($baris->sumber ?? null) === 'api', (string) ($baris->sumber ?? ''));
cek('kanal = email', ($baris->kanal ?? null) === 'email', (string) ($baris->kanal ?? ''));
cek('status = terkirim', ($baris->status ?? null) === 'terkirim', (string) ($baris->status ?? ''));
cek('jenis_notif = pengingat-bayar', ($baris->jenis_notif ?? null) === 'pengingat-bayar', (string) ($baris->jenis_notif ?? ''));
cek('tujuan = email pendaftar', ($baris->tujuan ?? null) === $email, (string) ($baris->tujuan ?? ''));
cek('dikirim_oleh = sent_by', ($baris->dikirim_oleh ?? null) === 'panitia-uji', (string) ($baris->dikirim_oleh ?? ''));
cek('request_id tersimpan', ($baris->request_id ?? null) === $penanda, (string) ($baris->request_id ?? ''));
cek('kode_respons kosong saat sukses', ($baris->kode_respons ?? null) === null, (string) ($baris->kode_respons ?? 'NULL'));
cek('respons_ringkas kosong saat sukses', ($baris->respons_ringkas ?? null) === null, (string) ($baris->respons_ringkas ?? 'NULL'));

// ---------------------------------------------------------------------------
echo "\n== 6. Panggilan kedua = kirim ulang ==\n";
$r = panggil([
    'id_pendaftaran' => $id,
    'tipe_email' => 'pengingat-bayar',
    'sent_by' => 'panitia-uji',
    'request_id' => $penanda,
]);
cek('balasan 200', $r['status'] === 200, 'dapat ' . $r['status']);
cek('email terkirim lagi', ($r['json']['langkah']['email'] ?? null) === true, $r['teks']);

$jumlah = Pld2026NotifUlangLog::where('id_pendaftaran', $id)
    ->where('jenis_notif', 'pengingat-bayar')
    ->count();
cek('dua baris log untuk jenis yang sama (penanda kirim ulang)', $jumlah >= 2, "dapat $jumlah");

// ---------------------------------------------------------------------------
echo "\n== 7. terverifikasi pada pendaftaran yang sudah terverifikasi ==\n";
$r = panggil([
    'id_pendaftaran' => $id,
    'tipe_email' => 'terverifikasi',
    'sent_by' => 'panitia-uji',
    'request_id' => $penanda,
]);
cek('balasan 200', $r['status'] === 200, 'dapat ' . $r['status']);
cek('tidak ada yang diubah', ($r['json']['baru'] ?? null) === false, $r['teks']);
cek('langkah semuanya false', ($r['json']['langkah'] ?? null) === ['status' => false, 'donasi' => false, 'email' => false], $r['teks']);

$p2 = $p->fresh();
cek('status_bayar tidak berubah', $p2->status_bayar === $statusAwal, (string) $p2->status_bayar);
cek('konfirmasi_bayar_at tidak berubah', (string) $p2->konfirmasi_bayar_at === $konfirmasiAwal, (string) $p2->konfirmasi_bayar_at);

// ---------------------------------------------------------------------------
echo "\n== 8. Donasi tidak masuk ==\n";
cek(
    'jumlah baris tbl_daftar_donasi tidak bertambah',
    DaftarDonasi::where('reference', $id)->count() === $donasiAwal,
    'awal ' . $donasiAwal . ', kini ' . DaftarDonasi::where('reference', $id)->count()
);

// ---------------------------------------------------------------------------
echo "\n== 9. kodeRespons() membaca kode SMTP dengan benar ==\n";
$cermin = new ReflectionMethod(App\Http\Controllers\Pld2026VerifikasiController::class, 'kodeRespons');
$cermin->setAccessible(true);
$kontrol = new App\Http\Controllers\Pld2026VerifikasiController(new App\Services\Pld2026Email());

$contoh = [
    ['Expected response code 250 but got code "535", with message "535-5.7.8 Username and Password not accepted', '535'],
    ['Expected response code 220 but got code "550"', '550'],
    ['Connection could not be established with host smtp.gmail.com:587', null],
    ['stream_socket_client(): Unable to connect to tcp://smtp.gmail.com:587', null],
    ['', null],
    [null, null],
];

foreach ($contoh as [$masuk, $harap]) {
    $dapat = $cermin->invoke($kontrol, $masuk);
    cek(
        'kodeRespons(' . ($masuk === null ? 'null' : '"' . substr($masuk, 0, 40) . '…"') . ') = ' . var_export($harap, true),
        $dapat === $harap,
        'dapat ' . var_export($dapat, true)
    );
}

// ---------------------------------------------------------------------------
echo "\n== Pembersihan ==\n";
$dihapus = Pld2026NotifUlangLog::where('request_id', $penanda)->delete();
echo "  baris uji dihapus: $dihapus\n";
cek('jumlah baris log kembali seperti semula', Pld2026NotifUlangLog::count() === $awalJejak, 'awal ' . $awalJejak . ', kini ' . Pld2026NotifUlangLog::count());

// ---------------------------------------------------------------------------
echo "\n=====================================\n";
echo "LULUS: $lulus   GAGAL: $gagal\n";
exit($gagal === 0 ? 0 : 1);
