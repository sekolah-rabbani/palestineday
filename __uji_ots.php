<?php

/**
 * Alat bantu uji (sementara) — menguji alur on-the-spot lewat kernel HTTP.
 *
 * Fokusnya jalur UNIT: setelah formulir berhenti mengirim `kota`, yang perlu
 * dibuktikan adalah kotanya benar-benar diturunkan server dan tidak bisa
 * ditentukan browser.
 *
 * Pemakaian: php __uji_ots.php
 */

require __DIR__ . '/vendor/autoload.php';

$app = require __DIR__ . '/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\Pld2026Pendaftaran;
use App\Services\Pld2026Lokasi;
use Illuminate\Http\Request;

$ID_PANITIA = 2428;
$lokasi = app(Pld2026Lokasi::class);

$lulus = 0;
$gagal = 0;

function cek(string $nama, bool $benar, string $catatan = '')
{
    global $lulus, $gagal;

    if ($benar) {
        $lulus++;
        echo "  OK   $nama\n";
        return;
    }

    $gagal++;
    echo "  GAGAL $nama" . ($catatan !== '' ? " — $catatan" : '') . "\n";
}

/**
 * Menjalankan satu request lewat kernel HTTP dengan sesi panitia.
 *
 * Empat singleton WAJIB dilupakan tiap permintaan. Yang paling mudah
 * terlewat adalah `redirect`: Redirector memegang session.store sejak ia
 * dibangun, sehingga tanpa ini setiap POST tampak "302 tanpa galat".
 */
function kirim(string $metode, string $uri, array $data = [], array $sesi = []): array
{
    global $app, $ID_PANITIA;

    $app->forgetInstance('session.store');
    $app->forgetInstance('redirect');
    $app['auth']->forgetGuards();
    $app['session']->forgetDrivers();

    /** @var \Illuminate\Session\Store $store */
    $store = $app['session']->driver();
    $store->setId('ujiotssesi000000000000000000000000000001');
    $store->start();
    $store->put('login_panitia_' . sha1(Illuminate\Auth\SessionGuard::class), $ID_PANITIA);
    $store->put('_token', 'tokenuji');

    foreach ($sesi as $k => $v) {
        $store->put($k, $v);
    }

    $store->save();

    $request = Request::create($uri, $metode, $data);
    $request->setLaravelSession($store);
    $request->headers->set('X-CSRF-TOKEN', 'tokenuji');

    $response = $app->make(Illuminate\Contracts\Http\Kernel::class)->handle($request);

    return [$response->getStatusCode(), $response->headers->get('Location'), $response->getContent()];
}

/** Mengambil id pendaftaran dari alamat redirect. */
function idDari(?string $lokasi): ?string
{
    if ($lokasi === null) {
        return null;
    }

    if (preg_match('#/pendaftaran-ots/([A-Za-z0-9]+)#', $lokasi, $m)) {
        return $m[1];
    }

    return null;
}

echo "\n=== Unit: diturunkan server, bukan dari browser ===\n";

$unitUji = $lokasi->semuaUnit();
$petaKota = [];

foreach ($unitUji as $u) {
    $petaKota[$u['id']] = $u['kota'];
}

// Dua unit dari kota BERBEDA, supaya "kota diambil dari unit" bisa dibedakan
// dari "kota kebetulan sama".
$unitA = null;
$unitB = null;

foreach ($unitUji as $u) {
    if ($unitA === null) {
        $unitA = $u;
    } elseif ($u['kota'] !== $unitA['kota']) {
        $unitB = $u;
        break;
    }
}

cek('ada sekurangnya dua unit di kota berbeda', $unitA !== null && $unitB !== null);

/* --- 1. Kirim unit saja, TANPA kota ------------------------------------- */
$payload = [
    'no_kontak' => '081234567890',
    'email' => 'ujiots@contoh.test',
    'kategori_peserta' => 'eksternal',
    'unit' => $unitA['id'],
    'peserta' => [['nama_lengkap' => 'Uji Unit Saja']],
    'donasi' => '100000',
    'setuju_kebenaran' => '1',
    'setuju_dokumentasi' => '1',
];

[$kode, $arah, ] = kirim('POST', '/pld2026/pendaftaran-ots', $payload);
$idA = idDari($arah);

cek('POST tanpa kota diterima (302 ke konfirmasi)', $kode === 302 && $idA !== null,
    "kode=$kode arah=$arah");

if ($idA !== null) {
    $baris = Pld2026Pendaftaran::where('id_pendaftaran', $idA)->first();
    cek('kota tersimpan = kotaDariUnit(unit)',
        $baris !== null && $baris->kota === $lokasi->kotaDariUnit($unitA['id']),
        $baris ? "tersimpan={$baris->kota} diharap={$lokasi->kotaDariUnit($unitA['id'])}" : 'baris tidak ada');
    cek('unit tersimpan sesuai pilihan', $baris !== null && $baris->unit === $unitA['id']);
}

/* --- 2. Unit yang tidak dikenal ----------------------------------------- */
$palsu = $payload;
$palsu['unit'] = 'ZZZZ99';
$palsu['peserta'] = [['nama_lengkap' => 'Uji Unit Palsu']];

[$kode, $arah, ] = kirim('POST', '/pld2026/pendaftaran-ots', $palsu);

cek('unit tidak dikenal ditolak (kembali ke formulir)',
    $kode === 302 && idDari($arah) === null, "kode=$kode arah=$arah");

/* --- 3. Unit dari kota lain + kota yang diselundupkan ------------------- */
// Kota yang dikirim SENGAJA salah. Server harus mengabaikannya sepenuhnya dan
// memakai kota milik unitnya sendiri.
$silang = $payload;
$silang['unit'] = $unitB['id'];
$silang['kota'] = $unitA['kota'];
$silang['peserta'] = [['nama_lengkap' => 'Uji Unit Kota Lain']];

[$kode, $arah, ] = kirim('POST', '/pld2026/pendaftaran-ots', $silang);
$idB = idDari($arah);

cek('unit kota lain tetap tersimpan', $kode === 302 && $idB !== null, "kode=$kode arah=$arah");

if ($idB !== null) {
    $baris = Pld2026Pendaftaran::where('id_pendaftaran', $idB)->first();
    cek('kota yang dikirim browser DIABAIKAN',
        $baris !== null && $baris->kota === $unitB['kota'] && $baris->kota !== $unitA['kota'],
        $baris ? "tersimpan={$baris->kota} dikirim={$unitA['kota']} diharap={$unitB['kota']}" : 'baris tidak ada');
}

/* --- 4. Halaman konfirmasi & hasil bisa dirender ------------------------ */
echo "\n=== Halaman langkah 2 dan 3 ===\n";

if ($idA !== null) {
    [$kode, , $isi] = kirim('GET', "/pld2026/pendaftaran-ots/$idA");
    cek('konfirmasi 200', $kode === 200, "kode=$kode");
    cek('konfirmasi memuat nominal + lanjut',
        str_contains($isi, 'Total tagihan') && str_contains($isi, 'Cara bayar')
        && str_contains($isi, 'form-selesai'),
        'penanda tidak ditemukan');

    [$kode, , $isi] = kirim('POST', "/pld2026/pendaftaran-ots/$idA/metode", ['metode' => 'tunai']);
    cek('pilih metode 302', $kode === 302, "kode=$kode");

    [$kode, , $isi] = kirim('GET', "/pld2026/pendaftaran-ots/$idA");
    cek('metode tunai tercentang', str_contains($isi, 'alert-info'), 'blok tunai tidak muncul');

    $tagihan = (int) Pld2026Pendaftaran::where('id_pendaftaran', $idA)->value('total_pembayaran');

    [$kode, $arah, $isi] = kirim('POST', "/pld2026/pendaftaran-ots/$idA/selesai",
        ['nominal_dibayar' => (string) (int) $tagihan]);

    cek('selesai mengarah ke halaman hasil', $kode === 302 && str_contains((string) $arah, '/selesai'),
        "kode=$kode arah=$arah");
    cek('selesai 302', $kode === 302, "kode=$kode");

    [$kode, , $isi] = kirim('GET', "/pld2026/pendaftaran-ots/$idA/selesai");
    cek('hasil 200', $kode === 200, "kode=$kode");
    cek('hasil memuat ringkasan & tiket', str_contains($isi, 'Pendaftaran Selesai'), 'judul tidak ada');

    $akhir = Pld2026Pendaftaran::where('id_pendaftaran', $idA)->first();

    // Nominal pas TANPA catatan harus diterima. Sebelum perbaikan, aturan
    // `required_without:nominal_sama` membuat catatan wajib untuk semua
    // pendaftaran, sehingga jalur ini ditolak ke kolom yang disembunyikan
    // formulir.
    cek('nominal pas tanpa catatan DITERIMA',
        $akhir !== null && $akhir->status_bayar === 'terverifikasi_ots',
        $akhir ? $akhir->status_bayar : 'baris tidak ada');
    cek('catatan kosong tersimpan sebagai null',
        $akhir !== null && $akhir->catatan_bayar === null);
    cek('nominal_dibayar tercatat', $akhir !== null && (int) $akhir->nominal_dibayar === $tagihan);
    cek('via_bayar tercatat tunai', $akhir !== null && $akhir->via_bayar === 'tunai');
}

/* --- 5. Nominal BERBEDA tanpa catatan harus ditolak --------------------- */
if ($idB !== null) {
    echo "\n=== Selisih nominal ===\n";

    $tagihanB = (int) Pld2026Pendaftaran::where('id_pendaftaran', $idB)->value('total_pembayaran');

    [$kode, $arah, ] = kirim('POST', "/pld2026/pendaftaran-ots/$idB/selesai",
        ['nominal_dibayar' => (string) ($tagihanB - 500)]);

    cek('nominal beda tanpa catatan DITOLAK',
        $kode === 302 && ! str_contains((string) $arah, '/selesai'), "kode=$kode arah=$arah");

    $baris = Pld2026Pendaftaran::where('id_pendaftaran', $idB)->first();
    cek('baris belum lunas', $baris !== null && $baris->status_bayar === 'menunggu_pembayaran');

    [$kode, $arah, ] = kirim('POST', "/pld2026/pendaftaran-ots/$idB/selesai",
        ['nominal_dibayar' => (string) ($tagihanB - 500), 'catatan_bayar' => 'kurang Rp 500 disetujui koordinator']);

    cek('nominal beda DENGAN catatan diterima',
        $kode === 302 && str_contains((string) $arah, '/selesai'), "kode=$kode arah=$arah");

    $baris = Pld2026Pendaftaran::where('id_pendaftaran', $idB)->first();
    cek('selisih tersimpan apa adanya',
        $baris !== null && (int) $baris->nominal_dibayar === $tagihanB - 500
        && (int) $baris->total_pembayaran === $tagihanB);
}

echo "\n=== Ringkasan ===\n";
echo "Lulus: $lulus   Gagal: $gagal\n";

exit($gagal === 0 ? 0 : 1);
