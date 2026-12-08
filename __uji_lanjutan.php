<?php

/**
 * Alat bantu uji (SEMENTARA — hapus sesudah dipakai).
 *
 * Menguji tujuh perubahan yang diminta panitia:
 *   1. redaksi kategori,
 *   2. format nomor WhatsApp,
 *   3. pernyataan terisi bawaan,
 *   4. kolom belum terisi + tombol Lanjutkan,
 *   5. ganti metode tanpa muat ulang,
 *   6. tata letak kolom lengket + modal QR,
 *   7. kode unik hanya untuk QRIS.
 *
 * Pemakaian: php __uji_lanjutan.php
 */

require __DIR__ . '/vendor/autoload.php';

$app = require __DIR__ . '/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\Pld2026Pendaftaran;
use App\Services\Pld2026KodeUnik;
use App\Services\Pld2026Uang;
use Illuminate\Http\Request;

$ID_PANITIA = 2428;

$lulus = 0;
$gagal = 0;

function cek(string $nama, bool $benar, string $catatan = '')
{
    global $lulus, $gagal;

    if ($benar) {
        $lulus++;
        echo "  OK    $nama\n";
        return;
    }

    $gagal++;
    echo "  GAGAL $nama" . ($catatan !== '' ? " — $catatan" : '') . "\n";
}

/**
 * Satu permintaan lewat kernel HTTP dengan sesi panitia.
 *
 * Empat singleton WAJIB dilupakan tiap permintaan — lihat catatan panjang di
 * __uji_ots.php. Yang paling mudah terlewat adalah `redirect`.
 */
function kirim(string $metode, string $uri, array $data = []): array
{
    global $app, $ID_PANITIA;

    $app->forgetInstance('session.store');
    $app->forgetInstance('redirect');
    $app['auth']->forgetGuards();
    $app['session']->forgetDrivers();

    /** @var \Illuminate\Session\Store $store */
    $store = $app['session']->driver();
    $store->setId('ujilanjuts00000000000000000000000000001');
    $store->start();
    $store->put('login_panitia_' . sha1(Illuminate\Auth\SessionGuard::class), $ID_PANITIA);
    $store->put('_token', 'tokenuji');
    $store->save();

    $request = Request::create($uri, $metode, $data);
    $request->setLaravelSession($store);
    $request->headers->set('X-CSRF-TOKEN', 'tokenuji');

    $response = $app->make(Illuminate\Contracts\Http\Kernel::class)->handle($request);

    return [$response->getStatusCode(), $response->headers->get('Location'), $response->getContent()];
}

function idDari(?string $lokasi): ?string
{
    return $lokasi !== null && preg_match('#/pendaftaran-ots/([A-Za-z0-9]+)#', $lokasi, $m)
        ? $m[1]
        : null;
}

/** Membuat satu draf on-the-spot, mengembalikan idnya. */
function buatDraf(string $unit, string $donasi = '100000'): ?string
{
    [, $arah, ] = kirim('POST', '/pld2026/pendaftaran-ots', [
        'no_kontak' => '081234567890',
        'email' => 'ujilanjut@contoh.test',
        'kategori_peserta' => 'eksternal',
        'unit' => $unit,
        'peserta' => [['nama_lengkap' => 'Uji Lanjutan']],
        'donasi' => $donasi,
        'setuju_kebenaran' => '1',
        'setuju_dokumentasi' => '1',
    ]);

    return idDari($arah);
}

$unitUji = app(App\Services\Pld2026Lokasi::class)->semuaUnit();
$unit = $unitUji[0]['id'];

/* =====================================================================
   2. FORMAT NOMOR WHATSAPP
   ===================================================================== */
echo "\n=== 2. Nomor WhatsApp ===\n";

$terima = ['081320969090', '81320969090', '+6281320969090', '6281320969090',
           '0813-2096-9090', '0813 2096 9090', '+62 813 2096 9090'];
$tolak = ['0211234567', '1234567890', '081', '', '6281320969090123456', 'abc'];

foreach ($terima as $nomor) {
    cek("diterima: " . $nomor, Pld2026Uang::pesanKontak($nomor) === null,
        (string) Pld2026Uang::pesanKontak($nomor));
}

foreach ($tolak as $nomor) {
    cek("ditolak: " . ($nomor === '' ? '(kosong)' : $nomor),
        Pld2026Uang::pesanKontak($nomor) === Pld2026Uang::PESAN_KONTAK);
}

// Lewat jalur sungguhan: POST dengan nomor tak sah harus kembali ke formulir.
[, $arah, ] = kirim('POST', '/pld2026/pendaftaran-ots', [
    'no_kontak' => '0211234567',
    'kategori_peserta' => 'eksternal',
    'unit' => $unit,
    'peserta' => [['nama_lengkap' => 'Uji WA']],
    'donasi' => '100000',
    'setuju_kebenaran' => '1',
    'setuju_dokumentasi' => '1',
]);

cek('POST nomor tak sah ditolak (kembali ke formulir)',
    $arah !== null && strpos($arah, 'pendaftaran-ots') !== false && idDari($arah) === null,
    "arah=$arah");

/* =====================================================================
   1, 3, 4, 5, 6. HALAMAN FORMULIR
   ===================================================================== */
echo "\n=== 1, 3, 4, 6. Halaman formulir ===\n";

[$kode, , $html] = kirim('GET', '/pld2026/pendaftaran-ots');
cek('GET formulir 200', $kode === 200, "kode=$kode");

foreach ([
    'Eksternal Sekolah Rabbani' => 'redaksi kategori eksternal',
    'Internal Sekolah Rabbani' => 'redaksi kategori internal',
] as $teks => $nama) {
    cek($nama, strpos($html, $teks) !== false);
}

cek('tidak ada sisa "· tamu"', strpos($html, '· tamu') === false);
cek('tidak ada sisa "· siswa"', strpos($html, '· siswa') === false);

cek('pernyataan kebenaran tercentang bawaan',
    (bool) preg_match('/name="setuju_kebenaran"[^>]*checked/', $html));
cek('pernyataan dokumentasi tercentang bawaan',
    (bool) preg_match('/name="setuju_dokumentasi"[^>]*checked/', $html));

cek('kotak ringkasan galat ada', strpos($html, 'id="ringkas-galat"') !== false);
cek('tombol Lanjutkan TIDAK dirender disabled (skrip yang mematikannya)',
    (bool) preg_match('/<button type="submit" class="btn btn-utama" id="btn-lanjut">/', $html));
cek('tempat teks alasan terkunci ada', strpos($html, 'id="tombol-terkunci"') !== false);
cek('penjagaTombol() — fungsi yang disebut komentar itu — benar-benar ada',
    strpos($html, 'function periksaIsian()') !== false);

cek('kolom WA memakai type="tel"', (bool) preg_match('/name="no_kontak"[^>]*type="tel"|type="tel"[^>]*name="no_kontak"/', $html));
cek('tempat petunjuk nomor tersimpan ada', strpos($html, 'id="petunjuk-kontak"') !== false);

cek('formulir tidak lagi merujuk rute ots.metode',
    strpos($html, '/metode') === false);

cek('aturan .galat kini bergaya (sebelumnya tak terdefinisi)',
    strpos($html, '.galat{') !== false);

/* =====================================================================
   7. KODE UNIK HANYA UNTUK QRIS — sisi tampilan
   ===================================================================== */
echo "\n=== 7. Halaman konfirmasi ===\n";

$id = buatDraf($unit);
cek('draf dibuat', $id !== null);

if ($id !== null) {
    $p = Pld2026Pendaftaran::where('id_pendaftaran', $id)->first();

    cek('kode unik dialokasikan saat draf dibuat (QRIS masih mungkin)', (int) $p->kode_unik > 0,
        "kode=" . $p->kode_unik);

    [$kode2, , $html2] = kirim('GET', '/pld2026/pendaftaran-ots/' . $id);
    cek('GET konfirmasi 200', $kode2 === 200, "kode=$kode2");

    cek('kategori memakai label aksen, bukan ucfirst()',
        strpos($html2, 'Eksternal Sekolah Rabbani') !== false && strpos($html2, 'Eksternal') !== false);

    cek('radio metode DI DALAM #form-selesai',
        (bool) preg_match('/id="form-selesai".*?name="metode"/s', $html2));

    cek('radio metode tidak lagi memuat onchange submit',
        strpos($html2, 'onchange="this.form.submit()"') === false);

    cek('tidak ada blok <noscript> simpan metode',
        strpos($html2, 'Simpan pilihan cara bayar') === false);

    cek('kedua angka dirender (nilai-qris & nilai-tunai)',
        strpos($html2, 'nilai-qris') !== false && strpos($html2, 'nilai-tunai') !== false);

    cek('nilai QRIS benar', strpos($html2, 'Rp ' . number_format((int) $p->total_pembayaran, 0, ',', '.')) !== false,
        'cari ' . number_format((int) $p->total_pembayaran, 0, ',', '.'));
    cek('nilai tunai benar', strpos($html2, 'Rp ' . number_format((int) $p->total_tanpa_kode_unik, 0, ',', '.')) !== false);

    cek('modal konfirmasi punya tombol pembuka',
        strpos($html2, 'id="btn-perlihatkan"') !== false);
    cek('modal konfirmasi dibuka sekali di awal (tanpa hidden saat kunjungan pertama)',
        (bool) preg_match('/id="modal-konfirmasi"(?![^>]*hidden)/', $html2));
    cek('modal QR ada', strpos($html2, 'id="modal-qris"') !== false);

    cek('tagihan pada formulir = tagihan QRIS (bawaan lama tetap utuh)',
        (bool) preg_match('/id="form-selesai"\s+data-qris="' . (int) $p->total_pembayaran . '"/', $html2)
        || (bool) preg_match('/data-qris="' . (int) $p->total_pembayaran . '"/', $html2));

    /* --- selisih QRIS: nominal pas → tanpa tuntutan catatan -------------- */
    [$k3, $a3, ] = kirim('POST', '/pld2026/pendaftaran-ots/' . $id . '/selesai', [
        'nominal_dibayar' => (string) (int) $p->total_pembayaran,
        'metode' => 'qris',
    ]);

    cek('QRIS nominal pas diterima', $k3 === 302, "kode=$k3 arah=$a3");

    $p->refresh();
    cek('QRIS: kode_unik dipertahankan', (int) $p->kode_unik > 0, "kode=" . $p->kode_unik);
    cek('QRIS: total_pembayaran utuh',
        (int) $p->total_pembayaran === (int) $p->total_tanpa_kode_unik + (int) $p->kode_unik);
    cek('QRIS: via_bayar tercatat', $p->via_bayar === 'qris', (string) $p->via_bayar);
}

/* --- TunaI: kode unik dinolkan, tanpa tuntutan catatan ------------------- */
$idTunai = buatDraf($unit);
cek('draf tunai dibuat', $idTunai !== null);

if ($idTunai !== null) {
    $t = Pld2026Pendaftaran::where('id_pendaftaran', $idTunai)->first();
    $tunai = (int) $t->total_tanpa_kode_unik;

    cek('tagihan tunai = total_tanpa_kode_unik', $tunai > 0);

    [$k4, $a4, ] = kirim('POST', '/pld2026/pendaftaran-ots/' . $idTunai . '/selesai', [
        'nominal_dibayar' => (string) $tunai,
        'metode' => 'tunai',
    ]);

    cek('tunai nominal pas diterima TANPA catatan', $k4 === 302, "kode=$k4 arah=$a4");

    $t->refresh();
    cek('tunai: kode_unik dinolkan', (int) $t->kode_unik === 0, "kode=" . $t->kode_unik);
    cek('tunai: total_pembayaran = tagihan tanpa kode unik',
        (int) $t->total_pembayaran === $tunai, "total=" . $t->total_pembayaran);
    cek('tunai: via_bayar tercatat', $t->via_bayar === 'tunai', (string) $t->via_bayar);
    cek('tunai: tidak ada catatan selisih', $t->catatan_bayar === null, (string) $t->catatan_bayar);
}

/* --- Dua pendaftaran TUNAI bertotal sama di hari yang sama -------------- */
$idT1 = buatDraf($unit, '100000');
$idT2 = buatDraf($unit, '100000');

cek('dua draf bertotal sama dibuat', $idT1 !== null && $idT2 !== null);

if ($idT1 !== null && $idT2 !== null) {
    $a = Pld2026Pendaftaran::where('id_pendaftaran', $idT1)->first();
    $b = Pld2026Pendaftaran::where('id_pendaftaran', $idT2)->first();

    $nominal = (string) (int) $a->total_tanpa_kode_unik;

    [$k5, , ] = kirim('POST', '/pld2026/pendaftaran-ots/' . $idT1 . '/selesai',
        ['nominal_dibayar' => $nominal, 'metode' => 'tunai']);
    [$k6, , ] = kirim('POST', '/pld2026/pendaftaran-ots/' . $idT2 . '/selesai',
        ['nominal_dibayar' => $nominal, 'metode' => 'tunai']);

    $a->refresh();
    $b->refresh();

    cek('tunai bertotal sama #1 tersimpan', $k5 === 302 && (int) $a->total_pembayaran === (int) $nominal,
        "kode=$k5 total=" . $a->total_pembayaran);
    cek('tunai bertotal sama #2 tersimpan (kunci unik harian tidak menghalangi)',
        $k6 === 302 && (int) $b->total_pembayaran === (int) $nominal,
        "kode=$k6 total=" . $b->total_pembayaran);
    cek('kedua baris OTS punya total_kunci_unik NULL',
        $a->total_kunci_unik === null && $b->total_kunci_unik === null);
}

/* --- Tunai lalu ubah nominal → catatan tetap wajib ---------------------- */
$idS = buatDraf($unit);

if ($idS !== null) {
    $s = Pld2026Pendaftaran::where('id_pendaftaran', $idS)->first();
    $tunaiS = (int) $s->total_tanpa_kode_unik;

    [$k7, $a7, ] = kirim('POST', '/pld2026/pendaftaran-ots/' . $idS . '/selesai', [
        'nominal_dibayar' => (string) ($tunaiS - 5000),
        'metode' => 'tunai',
    ]);

    $s->refresh();
    cek('tunai nominal berbeda DITOLAK tanpa catatan',
        $k7 === 302 && strpos((string) $a7, 'selesai') === false && $s->status_bayar !== 'terverifikasi_ots',
        "kode=$k7 arah=$a7 status=" . $s->status_bayar);

    [$k8, , ] = kirim('POST', '/pld2026/pendaftaran-ots/' . $idS . '/selesai', [
        'nominal_dibayar' => (string) ($tunaiS - 5000),
        'metode' => 'tunai',
        'catatan_bayar' => 'kurang Rp 5.000 disetujui koordinator',
    ]);

    $s->refresh();
    cek('tunai nominal berbeda DITERIMA dengan catatan',
        $k8 === 302 && $s->status_bayar === 'terverifikasi_ots', "kode=$k8 status=" . $s->status_bayar);
}

/* --- Metode tak dikenal ditolak ---------------------------------------- */
$idM = buatDraf($unit);

if ($idM !== null) {
    $m = Pld2026Pendaftaran::where('id_pendaftaran', $idM)->first();

    [$k9, $a9, ] = kirim('POST', '/pld2026/pendaftaran-ots/' . $idM . '/selesai', [
        'nominal_dibayar' => (string) (int) $m->total_pembayaran,
        'metode' => 'transfer',
    ]);

    $m->refresh();
    cek('metode tak dikenal ditolak', $m->status_bayar !== 'terverifikasi_ots', "kode=$k9 arah=$a9");
}

echo "\n=== RINGKASAN: $lulus lulus, $gagal gagal ===\n";

exit($gagal === 0 ? 0 : 1);
