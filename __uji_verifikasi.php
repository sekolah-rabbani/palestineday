<?php

/*
 * Skrip sekali pakai: menguji POST /api/pld2026/verifikasi.
 * Dijalankan lewat HTTP kernel supaya middleware dan route benar-benar terpakai.
 * Mailer dipaksa ke transport 'log' supaya tidak ada email yang keluar.
 */

require __DIR__ . '/vendor/autoload.php';

$app = require_once __DIR__ . '/bootstrap/app.php';

$kernel = $app->make(Illuminate\Contracts\Http\Kernel::class);
$kernel->bootstrap();

/*
 * PAGAR PALING PENTING DI BERKAS INI.
 *
 * Mailer `pld2026` menunjuk smtp.gmail.com dengan kredensial sungguhan. Tanpa
 * baris di bawah, setiap uji yang berhasil akan benar-benar mengirim email
 * keluar. Diarahkan ke transport 'log': hasilnya masuk storage/logs/laravel.log
 * dan tidak ada satu pun surat yang meninggalkan mesin ini.
 */
config([
    'mail.mailers.pld2026.transport' => 'log',
    'mail.mailers.pld2026.host' => '127.0.0.1',
    'mail.mailers.pld2026.port' => 1,
]);

app('mail.manager')->forgetMailers();

use App\Models\DaftarDonasi;
use App\Models\Pld2026Pendaftaran;
use App\Models\Pld2026Peserta;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

$TOKEN = config('pld2026.api.verifikasi.token');
$TOKEN_UJI = config('pld2026.api.test.token');
$LOG = storage_path('logs/laravel.log');

$lulus = 0;
$gagal = 0;

function cek(string $judul, bool $ok, string $detail = ''): void
{
    global $lulus, $gagal;

    if ($ok) {
        $lulus++;
        echo "  OK   $judul\n";
    } else {
        $gagal++;
        echo "  GAGAL $judul" . ($detail !== '' ? "  <-- $detail" : '') . "\n";
    }
}

/**
 * Kirim satu permintaan ke endpoint, persis seperti project sebelah:
 * badan JSON, token di header.
 */
function panggil(array $data, ?string $token, string $metode = 'POST'): array
{
    $server = ['CONTENT_TYPE' => 'application/json', 'HTTP_ACCEPT' => 'application/json'];

    if ($token !== null) {
        $server['HTTP_X_PLD2026_TOKEN'] = $token;
    }

    $request = Illuminate\Http\Request::create(
        '/api/pld2026/verifikasi',
        $metode,
        [],
        [],
        [],
        $server,
        $metode === 'POST' ? json_encode($data) : null
    );

    $request->headers->set('Accept', 'application/json');

    global $kernel;
    $response = $kernel->handle($request);

    return [
        'status' => $response->getStatusCode(),
        'isi' => json_decode($response->getContent(), true),
        'mentah' => $response->getContent(),
    ];
}

/** Buat satu pendaftaran uji, kembalikan barisnya. */
function buatPendaftaran(string $id): Pld2026Pendaftaran
{
    $asli = Pld2026Pendaftaran::where('id_pendaftaran', '!=', $id)->orderBy('id')->first();

    if (!$asli) {
        throw new RuntimeException('Tidak ada baris pendaftaran untuk dicontoh.');
    }

    $uji = $asli->replicate();
    $uji->id_pendaftaran = $id;
    $uji->email = 'uji-verifikasi@contoh.invalid';
    $uji->status_bayar = 'menunggu_pembayaran';
    $uji->qrcode_path = null;
    $uji->qrcode_url = null;

    // Ada unique key uq_pl2026_total_harian pada (tgl_daftar, total_pembayaran),
    // dan kode_unik hanya muat 3 digit. Jadi tanggalnya dipindah ke hari ini dan
    // totalnya dibuat angka sintetis dari jam+menit+detik, dijamin unik.
    $acak = (int) date('His');
    $kode = $id[strlen($id) - 1] === 'A' ? 111 : 222;

    $uji->tgl_daftar = date('Y-m-d');
    $uji->kode_unik = $kode;
    $uji->total_tanpa_kode_unik = 90000000 + $acak * 2 + ($kode === 111 ? 0 : 1);
    $uji->total_pembayaran = $uji->total_tanpa_kode_unik + $kode;
    $uji->save();

    $pesertaAsli = Pld2026Peserta::where('id_pendaftaran', $asli->id_pendaftaran)->get();

    foreach ($pesertaAsli as $p) {
        $baru = $p->replicate();
        $baru->id_pendaftaran = $uji->id_pendaftaran;
        $baru->no_peserta = $uji->id_pendaftaran . '-' . $p->id_urutan;
        $baru->qrcode_path = null;
        $baru->qrcode_url = null;
        $baru->save();
    }

    return $uji->fresh();
}

/** Hapus pendaftaran uji beserta pesertanya dan berkas tiketnya. */
function hapusPendaftaran(string $id): void
{
    foreach (Pld2026Peserta::where('id_pendaftaran', $id)->get() as $p) {
        if (filled($p->qrcode_path) && Storage::disk('public')->exists($p->qrcode_path)) {
            Storage::disk('public')->delete($p->qrcode_path);
        }
        $p->delete();
    }

    Pld2026Pendaftaran::where('id_pendaftaran', $id)->delete();
}

$ID_A = 'PLD26UJIAPI' . date('mdHis') . 'A';
$ID_B = 'PLD26UJIAPI' . date('mdHis') . 'B';
$ID_TIDAK_ADA = 'PLD26TIDAKADA999';

$donasiDibuat = [];
$pendaftaranDibuat = [];

echo "=== Persiapan ===\n";

// Sisa dari jalan sebelumnya yang berhenti di tengah (skrip ini pernah crash
// sebelum sampai bagian pembersihan). Dibersihkan dulu supaya hitungannya sahih.
foreach (Pld2026Pendaftaran::where('id_pendaftaran', 'like', 'PLD26UJIAPI%')->pluck('id_pendaftaran') as $sisa) {
    echo "  Membersihkan sisa: $sisa\n";
    hapusPendaftaran($sisa);
}

// Donasi apa pun yang pernah dicatat pemanggil ini dianggap sisa uji.
$donasiSisa = DaftarDonasi::where('updateby', 'api-pld2026')->get();
foreach ($donasiSisa as $d) {
    echo "  Membersihkan sisa donasi: id {$d->id}\n";
    $d->delete();
}

// Berapa baris donasi sebelum uji — untuk memastikan tidak ada yang tak sengaja tertambah.
$donasiAwal = DaftarDonasi::count();
echo "  Donasi sebelum uji: $donasiAwal baris\n";

$a = buatPendaftaran($ID_A);
$pendaftaranDibuat[] = $ID_A;
$b = buatPendaftaran($ID_B);
$pendaftaranDibuat[] = $ID_B;

echo "  Baris uji: $ID_A (id {$a->id}), $ID_B (id {$b->id})\n";
echo "  Peserta  : " . Pld2026Peserta::where('id_pendaftaran', $ID_A)->count() . " orang\n";
echo "  Token uji: " . ($TOKEN !== '' ? 'ADA' : 'KOSONG') . "\n\n";

/* ------------------------------------------------------------------ */

echo "=== 1. Pagar token ===\n";

$r = panggil(['id_pendaftaran' => $ID_A], null);
cek('tanpa token -> 403', $r['status'] === 403, "dapat {$r['status']}");

$r = panggil(['id_pendaftaran' => $ID_A], 'token-palsu');
cek('token salah -> 403', $r['status'] === 403, "dapat {$r['status']}");

$r = panggil(['id_pendaftaran' => $ID_A], $TOKEN_UJI);
cek('token panel uji TIDAK membuka /verifikasi -> 403', $r['status'] === 403, "dapat {$r['status']}");

$r = panggil(['id_pendaftaran' => $ID_A], null, 'GET');
cek('GET tidak dilayani -> 405', $r['status'] === 405, "dapat {$r['status']}");

/* ------------------------------------------------------------------ */

echo "\n=== 2. Isian tidak sah ===\n";

$r = panggil([], $TOKEN);
cek('tanpa id_pendaftaran -> 422', $r['status'] === 422, "dapat {$r['status']}");
cek('  ada galat id_pendaftaran', isset($r['isi']['galat']['id_pendaftaran']));

$r = panggil(['id_pendaftaran' => $ID_TIDAK_ADA], $TOKEN);
cek('id tidak dikenal -> 404', $r['status'] === 404, "dapat {$r['status']}");

$r = panggil(['id_pendaftaran' => $ID_A, 'nominal_dibayar' => 'bukan angka'], $TOKEN);
cek('nominal bukan angka -> 422', $r['status'] === 422, "dapat {$r['status']}");

$a->refresh();
cek('  status ' . $ID_A . ' belum berubah', $a->status_bayar === 'menunggu_pembayaran', $a->status_bayar);

/* ------------------------------------------------------------------ */

echo "\n=== 3. Verifikasi pertama ===\n";

$panjangLogSebelum = file_exists($LOG) ? filesize($LOG) : 0;

$r = panggil([
    'id_pendaftaran' => $ID_A,
    'nominal_dibayar' => $a->total_pembayaran,
    'via_bayar' => 'Transfer BCA',
    'tgl_konfirmasi' => '2026-09-23 10:30:00',
    'catatan_bayar' => 'Diverifikasi via API (uji)',
], $TOKEN);

cek('status 200', $r['status'] === 200, "dapat {$r['status']} " . substr($r['mentah'], 0, 200));
cek('baru = true', ($r['isi']['baru'] ?? null) === true);
cek('langkah.status = true', ($r['isi']['langkah']['status'] ?? null) === true);
cek('langkah.donasi = true', ($r['isi']['langkah']['donasi'] ?? null) === true);
cek('langkah.email = true', ($r['isi']['langkah']['email'] ?? null) === true, $r['mentah']);
cek('ke = alamat pendaftar', ($r['isi']['ke'] ?? null) === 'uji-verifikasi@contoh.invalid');
cek('ada donasi_id', !empty($r['isi']['donasi_id']));

$donasiId = $r['isi']['donasi_id'] ?? null;
if ($donasiId) {
    $donasiDibuat[] = $donasiId;
}

$a->refresh();
cek('status_bayar di DB = terverifikasi', $a->status_bayar === 'terverifikasi', (string) $a->status_bayar);
cek('via_bayar tersimpan', $a->via_bayar === 'Transfer BCA', (string) $a->via_bayar);
cek('catatan_bayar tersimpan', $a->catatan_bayar === 'Diverifikasi via API (uji)', (string) $a->catatan_bayar);
cek('tgl_konfirmasi terbaca dari string', $a->tgl_konfirmasi !== null && strpos((string) $a->tgl_konfirmasi, '2026-09-23') === 0, (string) $a->tgl_konfirmasi);

cek('jumlah donasi bertambah 1', DaftarDonasi::count() === $donasiAwal + 1);

if ($donasiId) {
    $d = DaftarDonasi::find($donasiId);
    cek('baris donasi ada', $d !== null);
    if ($d) {
        cek('  nama_lengkap terisi', filled($d->nama_lengkap), var_export($d->nama_lengkap, true));
        cek('  no_hp terisi', filled($d->no_hp), var_export($d->no_hp, true));
        cek('  nominal terisi', filled($d->nominal), var_export($d->nominal, true));
        cek('  via_bayar terisi', filled($d->via_bayar), var_export($d->via_bayar, true));
        echo "       nama_lengkap = {$d->nama_lengkap} | no_hp = {$d->no_hp} | nominal = {$d->nominal} | via_bayar = {$d->via_bayar}\n";
    }
}

// Email benar-benar dirender dan tercatat di log.
$logBaru = file_exists($LOG) ? substr(file_get_contents($LOG), $panjangLogSebelum) : '';
cek('log memuat subjek email terverifikasi', strpos($logBaru, 'Pembayaran Terverifikasi') !== false);
cek('log memuat HTML email', strpos($logBaru, 'Pembayaran Pendaftaran Berhasil') !== false);
cek('gambar tiket disisipkan inline (cid:)', strpos($logBaru, 'cid:') !== false);
cek('email ditujukan ke alamat pendaftar', strpos($logBaru, 'uji-verifikasi@contoh.invalid') !== false);

/* ------------------------------------------------------------------ */

echo "\n=== 4. Panggilan kedua (idempoten) ===\n";

$donasiSebelum = DaftarDonasi::count();
$panjangLogSebelum = file_exists($LOG) ? filesize($LOG) : 0;

$r = panggil(['id_pendaftaran' => $ID_A, 'nominal_dibayar' => 999999], $TOKEN);

cek('status 200', $r['status'] === 200, "dapat {$r['status']}");
cek('baru = false', ($r['isi']['baru'] ?? null) === false);
cek('langkah.status = false', ($r['isi']['langkah']['status'] ?? null) === false);
cek('langkah.donasi = false', ($r['isi']['langkah']['donasi'] ?? null) === false);
cek('langkah.email = false', ($r['isi']['langkah']['email'] ?? null) === false);
cek('TIDAK ada donasi baru', DaftarDonasi::count() === $donasiSebelum, 'jadi ' . DaftarDonasi::count());

$d = $donasiId ? DaftarDonasi::find($donasiId) : null;
cek('nominal di DB tidak tertimpa 999999', $d !== null && (float) $d->nominal !== 999999.0);

$logBaru = file_exists($LOG) ? substr(file_get_contents($LOG), $panjangLogSebelum) : '';
cek('TIDAK ada email terkirim', strpos($logBaru, 'Pembayaran Terverifikasi') === false);

/* ------------------------------------------------------------------ */

echo "\n=== 5. Paksa kirim ulang (ulangi) ===\n";

$donasiSebelum = DaftarDonasi::count();
$panjangLogSebelum = file_exists($LOG) ? filesize($LOG) : 0;

$r = panggil(['id_pendaftaran' => $ID_A, 'ulangi' => true], $TOKEN);

cek('status 200', $r['status'] === 200, "dapat {$r['status']}");
cek('baru = false', ($r['isi']['baru'] ?? null) === false);
cek('langkah.status = false', ($r['isi']['langkah']['status'] ?? null) === false);
cek('langkah.donasi = false', ($r['isi']['langkah']['donasi'] ?? null) === false);
cek('langkah.email = true', ($r['isi']['langkah']['email'] ?? null) === true, $r['mentah']);
cek('TIDAK ada donasi baru', DaftarDonasi::count() === $donasiSebelum, 'jadi ' . DaftarDonasi::count());
// array_key_exists, bukan ??: '??' juga menilai null sebagai "tidak ada",
// sehingga jawaban yang benar (null) justru terbaca gagal.
cek('donasi_id null', array_key_exists('donasi_id', $r['isi']) && $r['isi']['donasi_id'] === null, var_export($r['isi']['donasi_id'] ?? 'KUNCI-HILANG', true));

$logBaru = file_exists($LOG) ? substr(file_get_contents($LOG), $panjangLogSebelum) : '';
cek('email benar-benar terkirim ulang', strpos($logBaru, 'Pembayaran Terverifikasi') !== false);

/* ------------------------------------------------------------------ */

echo "\n=== 6. Donasi gagal disimpan -> status dikembalikan ===\n";

// Koneksi 'mysql' (tempat tbl_daftar_donasi) diarahkan ke database yang tidak
// ada, sedangkan 'mysql_secondary' (tempat pl_2026_pendaftaran) dibiarkan.
// Persis situasi yang ingin diuji: pencatatan donasi gagal, pendaftaran sehat.
// Dihitung SEBELUM koneksi dipindah — kalau sesudahnya, skrip ini sendiri
// yang gagal, bukan controllernya.
$donasiSebelum = DaftarDonasi::count();

$asli = config('database.connections.mysql.database');
config(['database.connections.mysql.database' => 'db_yang_tidak_ada_999']);
DB::purge('mysql');

$r = panggil(['id_pendaftaran' => $ID_B, 'nominal_dibayar' => 12345], $TOKEN);

config(['database.connections.mysql.database' => $asli]);
DB::purge('mysql');

cek('status 500', $r['status'] === 500, "dapat {$r['status']} " . substr($r['mentah'], 0, 200));
cek('langkah.donasi = false', ($r['isi']['langkah']['donasi'] ?? null) === false);
cek('langkah.email = false', ($r['isi']['langkah']['email'] ?? null) === false);

$b->refresh();
cek('status_bayar DIKEMBALIKAN (bukan terverifikasi)', $b->status_bayar === 'menunggu_pembayaran', (string) $b->status_bayar);

$logBaru = file_exists($LOG) ? substr(file_get_contents($LOG), -6000) : '';
cek('kegagalan tercatat di laravel.log', strpos($logBaru, 'gagal mencatat donasi') !== false);

echo "\n  --- setelah koneksi sehat, kirim ulang harus berhasil penuh ---\n";

$r = panggil(['id_pendaftaran' => $ID_B, 'nominal_dibayar' => 12345], $TOKEN);
cek('status 200', $r['status'] === 200, "dapat {$r['status']}");
cek('baru = true', ($r['isi']['baru'] ?? null) === true);
cek('langkah.donasi = true', ($r['isi']['langkah']['donasi'] ?? null) === true);
cek('langkah.email = true', ($r['isi']['langkah']['email'] ?? null) === true);
if (!empty($r['isi']['donasi_id'])) {
    $donasiDibuat[] = $r['isi']['donasi_id'];
}

$b->refresh();
cek('status_bayar = terverifikasi', $b->status_bayar === 'terverifikasi', (string) $b->status_bayar);

/* ------------------------------------------------------------------ */

echo "\n=== 7. Nilai opsional kosong ===\n";

// ID_A sudah terverifikasi; pastikan pengiriman tanpa kolom opsional tidak
// mengosongkan nilai yang sudah ada.
$r = panggil(['id_pendaftaran' => $ID_A, 'ulangi' => true], $TOKEN);
cek('panggilan tanpa kolom opsional -> 200', $r['status'] === 200, "dapat {$r['status']}");

$a->refresh();
cek('via_bayar lama TIDAK dikosongkan', $a->via_bayar === 'Transfer BCA', (string) $a->via_bayar);
cek('catatan_bayar lama TIDAK dikosongkan', $a->catatan_bayar === 'Diverifikasi via API (uji)', (string) $a->catatan_bayar);

/* ------------------------------------------------------------------ */

echo "\n=== 8. Pembersihan ===\n";

foreach ($donasiDibuat as $id) {
    DaftarDonasi::where('id', $id)->delete();
}

foreach ($pendaftaranDibuat as $id) {
    hapusPendaftaran($id);
}

$sisa = DaftarDonasi::count();
cek('jumlah donasi kembali seperti semula', $sisa === $donasiAwal, "sebelum $donasiAwal, sesudah $sisa");

foreach ($pendaftaranDibuat as $id) {
    cek("baris uji $id terhapus", Pld2026Pendaftaran::where('id_pendaftaran', $id)->count() === 0);
    cek("peserta uji $id terhapus", Pld2026Peserta::where('id_pendaftaran', $id)->count() === 0);
}

echo "\n=== HASIL: $lulus lulus, $gagal gagal ===\n";

exit($gagal === 0 ? 0 : 1);
