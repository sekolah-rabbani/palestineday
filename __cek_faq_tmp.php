<?php
/*
 * Skrip sementara: memastikan perubahan FAQ / kit-per-peserta / e-sertifikat
 * benar-benar terlihat di semua halaman. Tidak menyentuh database — model
 * dibangun di memori. Hapus setelah selesai.
 */

require __DIR__ . '/vendor/autoload.php';

$app = require_once __DIR__ . '/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\Pld2026Pendaftaran;
use App\Models\Pld2026Peserta;
use Illuminate\Support\ViewErrorBag;

view()->share('errors', new ViewErrorBag);

$gagal = 0;
$cek = 0;

function periksa($nama, $benar)
{
    global $gagal, $cek;
    $cek++;
    if (!$benar) {
        $gagal++;
        echo "  GAGAL  $nama\n";
    }
}

function ada($html, $teks)
{
    return mb_strpos($html, $teks) !== false;
}

function tidakAda($html, $teks)
{
    return mb_strpos($html, $teks) === false;
}

/* ------------------------------------------------------------------ */
/* Model di memori                                                     */
/* ------------------------------------------------------------------ */

function buatPeserta($nama, $no, $hadir = false)
{
    $p = new Pld2026Peserta;
    $p->setRawAttributes([
        'id' => 1,
        'id_pendaftaran' => 'PLD26INARC202609170001',
        'id_urutan' => 1,
        'nama_lengkap' => $nama,
        'no_peserta' => $no,
        'is_hadir' => $hadir ? 1 : 0,
        'waktu_hadir' => null,
        'qrcode_url' => null,
    ], true);

    return $p;
}

function buatPendaftaran($status, array $opsi = [])
{
    $jumlah = isset($opsi['jumlah']) ? $opsi['jumlah'] : 1;
    $biaya = 15000 * $jumlah;
    $donasi = 50000;

    $d = new Pld2026Pendaftaran;
    $d->setRawAttributes([
        'id' => 1,
        'id_pendaftaran' => 'PLD26INARC202609170001',
        'tgl_daftar' => '2026-09-17',
        'email' => 'uji@contoh.test',
        'no_kontak' => '081200000000',
        'kategori_peserta' => isset($opsi['kategori']) ? $opsi['kategori'] : 'internal',
        'kota' => 'Bandung',
        'unit' => 7,
        'unit_nama' => 'SD Rabbani Arcamanik',
        'kelas' => '4A',
        'jumlah_peserta' => $jumlah,
        'biaya_pendaftaran' => $biaya,
        'nominal_donasi' => $donasi,
        'kontribusi_operasional' => 0,
        'total_tanpa_kode_unik' => $biaya + $donasi,
        'kode_unik' => 123,
        'total_pembayaran' => $biaya + $donasi + 123,
        'status_bayar' => $status,
        'tgl_konfirmasi' => null,
        'catatan_bayar' => null,
        'qrcode_url' => null,
    ], true);

    $peserta = [];
    for ($i = 1; $i <= $jumlah; $i++) {
        $peserta[] = buatPeserta('Peserta Uji ' . $i, 'PLD26INARC202609170001-0' . $i, $status === 'terverifikasi' && $i === 1);
    }
    $d->setRelation('peserta', collect($peserta));

    return $d;
}

/* ------------------------------------------------------------------ */
/* 1. Landing page — FAQ, wilayah, kit, tanpa e-sertifikat             */
/* ------------------------------------------------------------------ */

echo "1. Landing page /pld2026\n";

$kernel = $app->make(Illuminate\Contracts\Http\Kernel::class);
$respon = $kernel->handle(Illuminate\Http\Request::create('/pld2026', 'GET'));
$index = $respon->getContent();

periksa('landing 200', $respon->getStatusCode() === 200);
periksa('FAQ batas waktu ada', ada($index, 'Kapan batas waktu pendaftaran berakhir'));
// Tanggal ditulis persis seperti di FAQ panitia: "4 November 2026", bukan
// "04 November 2026" (gaya Inggris) dan bukan nama bulan Inggris.
periksa('FAQ batas waktu 4 November 2026', ada($index, '4 November 2026'));
periksa('TIDAK ada 04 November', tidakAda($index, '04 November 2026'));
periksa('FAQ jam 14.00', ada($index, '14.00 WIB'));
periksa('FAQ donor terpisah', ada($index, 'Donasi Palestine Day 2026 disalurkan untuk apa saja'));
periksa('FAQ beasiswa', ada($index, 'Beasiswa untuk anak guru/karyawan, yatim, dhuafa, dan berprestasi'));
periksa('FAQ wilayah Jabar & DKI', ada($index, 'Jawa Barat &amp; DKI Jakarta') || ada($index, 'Jawa Barat & DKI Jakarta'));
periksa('FAQ kit lewat Wali Kelas', ada($index, 'Wali Kelas'));
periksa('FAQ MURI', ada($index, 'Museum Rekor Indonesia'));
periksa('FAQ biaya 15.000', ada($index, '15.000'));
periksa('FAQ masyarakat umum', ada($index, 'masyarakat umum juga bisa ikut bergabung'));
periksa('TIDAK ada e-sertifikat', tidakAda($index, 'e-sertifikat') && tidakAda($index, 'e-Sertifikat') && tidakAda($index, 'sertifikat'));
periksa('TIDAK ada klaim se-Indonesia', tidakAda($index, 'se-Indonesia'));
periksa('Fasilitas: konsumsi', ada($index, 'Konsumsi selama kegiatan'));

// Klaim MURI: FAQ hanya menyebut kegiatannya DIJUKAN, jadi rekor tidak boleh
// ditulis seolah sudah ditetapkan.
periksa('MURI ditulis sebagai pengajuan', ada($index, 'Diajukan ke Rekor MURI'));
periksa('TIDAK ada klaim "Kandidat Resmi"', tidakAda($index, 'Kandidat Resmi'));
periksa('TIDAK ada klaim "Pemecahan Rekor"', tidakAda($index, 'Pemecahan Rekor'));

// Biaya dan satuan harus sama dengan FAQ: "Rp 15.000/peserta".
periksa('biaya per peserta di kartu harga', ada($index, '/ peserta'));
periksa('TIDAK ada "/ orang" di kartu harga', tidakAda($index, '/ orang'));
periksa('kit disebut per peserta', ada($index, 'satu untuk <strong>setiap peserta</strong>'));

// Dua jalur pengambilan kit harus seragam di seluruh halaman.
periksa('alur internal sebut Wali Kelas', ada($index, 'diserahkan melalui Wali Kelas di unit Sekolah Rabbani'));

/* ------------------------------------------------------------------ */
/* 2. Formulir — kit per peserta, batas waktu                          */
/* ------------------------------------------------------------------ */

echo "2. Formulir /pld2026/pendaftaran\n";

$respon = $kernel->handle(Illuminate\Http\Request::create('/pld2026/pendaftaran', 'GET'));
$form = $respon->getContent();

periksa('form 200', $respon->getStatusCode() === 200);
periksa('biaya per peserta', ada($form, 'per peserta, sudah termasuk satu Kit Macrame'));
// "Peserta 1" sebagai nomor urut daftar memang sah; yang harus hilang adalah
// klaim bahwa kit hanya milik peserta pertama.
periksa('TIDAK ada kit untuk Peserta 1', tidakAda($form, 'kepada Peserta 1'));
periksa('catatan kit per peserta', ada($form, 'Setiap peserta menerima satu Kit Macrame'));
periksa('ket-unit wali kelas', ada($form, 'Kit Macrame diserahkan melalui Wali Kelas di unit ini.'));
periksa('ket-unit eksternal', ada($form, 'Kit Macrame diambil di unit ini.'));
periksa('info batas waktu di form', ada($form, 'Batas waktu pendaftaran'));
periksa('info batas waktu 4 November 2026', ada($form, '4 November 2026'));
periksa('TIDAK ada 04 November di form', tidakAda($form, '04 November 2026'));
periksa('info batas waktu jam 14.00', ada($form, '14.00 WIB'));

/* ------------------------------------------------------------------ */
/* 3. Halaman status — kelima status                                   */
/* ------------------------------------------------------------------ */

echo "3. Halaman pembayaran — 5 status\n";

$kasus = [
    'menunggu_pembayaran' => ['qris' => true, 'tiket' => false, 'sertifikat' => false],
    'menunggu_verifikasi' => ['qris' => false, 'tiket' => false, 'sertifikat' => false],
    'terverifikasi' => ['qris' => false, 'tiket' => true, 'sertifikat' => false],
    'ditolak' => ['qris' => false, 'tiket' => false, 'sertifikat' => false],
    'dibatalkan' => ['qris' => false, 'tiket' => false, 'sertifikat' => false],
];

foreach ($kasus as $status => $harap) {
    $d = buatPendaftaran($status, ['jumlah' => 2]);

    $html = view('pld2026.pembayaran', [
        'pendaftaran' => $d,
        'qrisAsset' => config('pld2026.qris_asset'),
        'waPanitia' => config('pld2026.wa_panitia'),
        'merchandiseUrl' => config('pld2026.merchandise_url'),
        'hariH' => config('pld2026.hari_h'),
    ])->render();

    periksa("$status: tanpa kata sertifikat", tidakAda($html, 'sertifikat'));
    // Nomor urut "Peserta 1" di daftar peserta memang tetap ada dan memang
    // benar; yang tidak boleh tersisa adalah klaim kit milik peserta pertama.
    periksa("$status: TIDAK ada kit untuk Peserta 1", tidakAda($html, 'kepada Peserta 1'));
    periksa("$status: TIDAK ada '(Peserta 1)'", tidakAda($html, '(Peserta 1)'));

    if ($harap['qris']) {
        periksa("$status: ada QRIS", ada($html, 'qris') || ada($html, 'QRIS'));
        periksa("$status: ada tombol saya telah membayar", ada($html, 'Saya telah membayar'));
    } else {
        periksa("$status: TIDAK ada tombol bayar", tidakAda($html, 'Saya telah membayar'));
    }

    if ($harap['tiket']) {
        periksa("$status: ada tiket peserta", ada($html, '<div class="tiket"'));
        periksa("$status: ada barcode svg", ada($html, '<svg'));
        periksa("$status: kit per peserta", ada($html, '1 kit untuk peserta ini'));
        // Dihitung dari markup, bukan dari nama kelas: "lencana-kit" juga
        // muncul sekali sebagai aturan CSS di layout.
        periksa("$status: 2 tiket dapat lencana kit", substr_count($html, 'class="lencana lencana-kit"') === 2);
        periksa("$status: jumlah kit 2", ada($html, '2 kit (1 per peserta)'));
        periksa("$status: tanpa notches overflow", tidakAda($html, '.tiket{overflow:hidden}'));
    } else {
        periksa("$status: TIDAK ada tiket", tidakAda($html, '<div class="tiket"'));
    }
}

/* ------------------------------------------------------------------ */
/* 4. Kategori eksternal — tidak boleh menyebut Wali Kelas             */
/* ------------------------------------------------------------------ */

echo "4. Eksternal\n";

$d = buatPendaftaran('terverifikasi', ['jumlah' => 1, 'kategori' => 'eksternal']);
$html = view('pld2026.pembayaran', [
    'pendaftaran' => $d,
    'qrisAsset' => config('pld2026.qris_asset'),
    'waPanitia' => config('pld2026.wa_panitia'),
    'merchandiseUrl' => config('pld2026.merchandise_url'),
    'hariH' => config('pld2026.hari_h'),
])->render();

periksa('eksternal: TIDAK sebut Wali Kelas', tidakAda($html, 'Wali Kelas'));
periksa('eksternal: sebut diambil di unit', ada($html, 'diambil di unit Sekolah Rabbani'));
periksa('eksternal: tanpa kata sertifikat', tidakAda($html, 'sertifikat'));

/* ------------------------------------------------------------------ */
/* 5. Halaman akses                                                    */
/* ------------------------------------------------------------------ */

echo "5. Halaman akses\n";

$daftar = collect([
    buatPendaftaran('terverifikasi', ['jumlah' => 3]),
    buatPendaftaran('menunggu_pembayaran', ['jumlah' => 1]),
]);

$html = view('pld2026.akses', [
    'daftarPendaftaran' => $daftar,
    'email' => 'uji@contoh.test',
    'rupiah' => function ($n) { return 'Rp ' . number_format((float) $n, 0, ',', '.'); },
    'hariH' => config('pld2026.hari_h'),
])->render();

periksa('akses: tanpa Peserta 1', tidakAda($html, 'Peserta 1'));
periksa('akses: ringkas +2 lainnya', ada($html, '+2 lainnya'));
periksa('akses: siap hadir', ada($html, 'Siap hadir — barcode 3 peserta'));

/* ------------------------------------------------------------------ */
/* 6. Semua blade pld2026 bisa dikompilasi                             */
/* ------------------------------------------------------------------ */

echo "6. Kompilasi blade\n";

$compiler = $app->make('blade.compiler');
foreach (glob(__DIR__ . '/resources/views/pld2026/**/*.blade.php') as $f) {
    $nama = str_replace(__DIR__ . '/resources/views/', '', $f);
    try {
        $compiler->compileString(file_get_contents($f));
        periksa("kompilasi $nama", true);
    } catch (\Throwable $e) {
        periksa("kompilasi $nama — " . $e->getMessage(), false);
    }
}

/* ------------------------------------------------------------------ */
/* 7. Penjaga batas waktu di server                                    */
/* ------------------------------------------------------------------ */

echo "7. Batas waktu ditegakkan di server\n";

// Diuji lewat HTTP sungguhan, bukan dengan memanggil controller langsung:
// yang ingin dibuktikan adalah "pendaftar benar-benar melihat pesan itu",
// termasuk soal token CSRF dan pengembalian isian formulir.
//
// Hanya kasus "sudah ditutup" yang diuji. Penjaganya berhenti SEBELUM validasi
// dan sebelum ada INSERT, jadi tidak ada baris database yang dibuat. Kasus
// "masih dibuka" justru yang menulis data, karena itu tidak dijalankan.
$asli = config('pld2026.batas_pendaftaran');

function kueDari($respon)
{
    $kue = [];
    foreach ($respon->headers->getCookies() as $c) {
        $kue[$c->getName()] = $c->getValue();
    }

    return $kue;
}

// Langkah 1: buka formulir, ambil token CSRF + cookie sesinya.
$permintaan1 = Illuminate\Http\Request::create('/pld2026/pendaftaran', 'GET');
$respon1 = $kernel->handle($permintaan1);
preg_match('/name="_token" value="([^"]+)"/', $respon1->getContent(), $cocok);
$token = isset($cocok[1]) ? $cocok[1] : '';
periksa('formulir punya token CSRF', $token !== '');

// Langkah 2: batas waktu digeser ke masa lalu, lalu formulir dikirim.
config(['pld2026.batas_pendaftaran' => '2020-01-01 00:00']);

$permintaan2 = Illuminate\Http\Request::create('/pld2026/pendaftaran', 'POST', [
    '_token' => $token,
    'email' => 'uji@contoh.test',
    'no_kontak' => '081200000000',
    'kategori_peserta' => 'internal',
    'peserta' => [['nama_lengkap' => 'Peserta Uji']],
], kueDari($respon1));

$respon2 = $kernel->handle($permintaan2);
$kernel->terminate($permintaan2, $respon2);

periksa('POST ditolak dengan redirect', $respon2->getStatusCode() === 302);
periksa('redirect kembali ke formulir', $respon2->getTargetUrl() === route('pld2026.pendaftaran.form'));

// Langkah 3: buka lagi formulirnya. Pesannya harus benar-benar terlihat,
// dan isian yang tadi diketik harus masih ada.
$permintaan3 = Illuminate\Http\Request::create('/pld2026/pendaftaran', 'GET', [], kueDari($respon2));
$respon3 = $kernel->handle($permintaan3);
$form2 = $respon3->getContent();

periksa('pesan penutupan terlihat', ada($form2, 'Pendaftaran sudah ditutup pada'));
// Nama bulan HARUS Indonesia ("Januari", bukan "January") dan harinya tanpa
// nol di depan — di sinilah locale Carbon 'id' itu terlihat hasilnya.
periksa('bulan berbahasa Indonesia', ada($form2, '1 Januari 2020'));
periksa('isian email dikembalikan', ada($form2, 'value="uji@contoh.test"'));

// Yang tidak boleh terjadi: pendaftaran telat ini ikut tersimpan.
$tersimpan = App\Models\Pld2026Pendaftaran::where('email', 'uji@contoh.test')->count();
periksa('TIDAK ada baris tersimpan', $tersimpan === 0);

config(['pld2026.batas_pendaftaran' => $asli]);

// Tanpa batas waktu (null) penjaganya harus mati sendiri: tidak error, dan
// tidak menghalangi pendaftaran.
config(['pld2026.batas_pendaftaran' => null]);
$metode = new ReflectionMethod($app->make(App\Http\Controllers\Pld2026PendaftaranController::class), 'pendaftaranDitutup');
$metode->setAccessible(true); // mengembalikan void — jangan dirantai
periksa('null = pendaftaran terbuka', $metode->invoke($app->make(App\Http\Controllers\Pld2026PendaftaranController::class)) === false);
config(['pld2026.batas_pendaftaran' => $asli]);

/* ------------------------------------------------------------------ */

echo "\n$cek pemeriksaan, $gagal gagal.\n";
exit($gagal > 0 ? 1 : 0);
