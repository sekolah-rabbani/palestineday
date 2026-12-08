<?php
/**
 * Skrip verifikasi sementara untuk redesain halaman pendaftaran pld2026.
 * Tidak menulis apa pun ke database — semua dirender dari model di memori.
 * Hapus berkas ini setelah dijalankan.
 */

require __DIR__ . '/vendor/autoload.php';

$app = require_once __DIR__ . '/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use Illuminate\Http\Request;
use Illuminate\Support\MessageBag;
use Illuminate\Support\ViewErrorBag;

$lulus = 0;
$gagal = 0;
$daftarGagal = [];

function cek($nama, $benar, $detail = '')
{
    global $lulus, $gagal, $daftarGagal;

    if ($benar) {
        $lulus++;
        echo "  v  {$nama}\n";
    } else {
        $gagal++;
        $daftarGagal[] = $nama;
        echo "  X  {$nama}" . ($detail !== '' ? "  -- {$detail}" : '') . "\n";
    }
}

function judul($teks)
{
    echo "\n== {$teks} ==\n";
}

/** Cari kemunculan pertama, atau -1. */
function posisi($tumpukan, $jarum)
{
    $p = strpos($tumpukan, $jarum);

    return $p === false ? -1 : $p;
}

$controller = $app->make(App\Http\Controllers\Pld2026PendaftaranController::class);

/* ------------------------------------------------------------------
   1. Semua view pld2026 dikompilasi
   ------------------------------------------------------------------ */
judul('1. Kompilasi Blade');

$compiler = $app['blade.compiler'];
foreach (glob(resource_path('views/pld2026/*.blade.php')) as $berkas) {
    $nama = basename($berkas);
    try {
        $compiler->compileString(file_get_contents($berkas));
        cek("kompilasi {$nama}", true);
    } catch (\Throwable $e) {
        cek("kompilasi {$nama}", false, $e->getMessage());
    }
}

/* ------------------------------------------------------------------
   2. Render formulir TERBUKA tanpa galat
   ------------------------------------------------------------------ */
judul('2. Formulir terbuka');

config(['pld2026.batas_pendaftaran' => null]);

$kosong = new ViewErrorBag;
view()->share('errors', $kosong);

$html = $controller->form()->render();

cek('form dirender', strlen($html) > 3000, 'panjang ' . strlen($html));

/* ---- kontrak form ---- */
judul('2a. Kontrak form');

$wajibAdaSekali = [
    'name="email"',
    'name="no_kontak"',
    'name="kota"',
    'name="unit"',
    'name="kelas"',
    'name="donasi"',
    'name="operasional"',
    'name="setuju_kebenaran"',
    'name="setuju_dokumentasi"',
    'name="_token"',
];

foreach ($wajibAdaSekali as $potongan) {
    $n = substr_count($html, $potongan);
    cek("tepat satu {$potongan}", $n === 1, "ditemukan {$n}");
}

$n = substr_count($html, 'name="kategori_peserta"');
cek('dua radio kategori_peserta', $n === 2, "ditemukan {$n}");

cek(
    'action menunjuk route simpan',
    substr_count($html, 'action="' . route('pld2026.pendaftaran.simpan') . '"') === 1
);

cek('name peserta[][nama_lengkap] masih ada', posisi($html, 'peserta[][nama_lengkap]') !== -1);

cek('URL_UNIT masih memakai placeholder __KOTA__', posisi($html, '__KOTA__') !== -1);

// @json memakai JSON_HEX_* dan tidak mematikan escape garis miring, jadi
// URL-nya tertulis "http:\/\/…\/api\/unit\/__KOTA__". Itu benar — JSON
// menafsirkannya kembali jadi garis miring biasa saat JS membacanya.
cek(
    'URL_UNIT dibangun dari route api.unit',
    posisi($html, json_encode(route('pld2026.api.unit', ['kota' => '__KOTA__']))) !== -1
);

/* ---- ID yang diikat JS ---- */
judul('2b. ID yang diikat JavaScript');

$idTerikat = [
    'form-pendaftaran', 'email', 'no_kontak', 'kota', 'unit', 'kelas', 'field-kelas',
    'pilihan-kategori', 'wadah-peserta', 'btn-tambah-peserta', 'teks-sisa', 'teks-maks',
    'ket-unit', 'cepat-donasi', 'donasi', 'operasional', 'jml-donasi', 'jml-operasional',
    'btn-aksi', 'btn-mundur', 'bar-total', 'hitung-jumlah', 'hitung-biaya',
    'setuju_kebenaran', 'setuju_dokumentasi',
    'rv-email', 'rv-kontak', 'rv-kategori', 'rv-kota', 'rv-unit', 'rv-kelas',
    'rv-baris-kelas', 'rv-peserta', 'rv-jumlah', 'rv-biaya', 'rv-donasi',
    'rv-operasional', 'rv-total',
];

foreach ($idTerikat as $id) {
    cek("id=\"{$id}\"", substr_count($html, 'id="' . $id . '"') === 1);
}

/* ---- struktur wizard ---- */
judul('2c. Struktur wizard');

foreach ([1, 2, 3] as $n) {
    cek("id=\"langkah-{$n}\"", substr_count($html, 'id="langkah-' . $n . '"') === 1);
}

cek('tiga panel .wiz-isi', substr_count($html, 'class="wiz-isi') === 3);

$pStepper = posisi($html, 'class="langkah wiz-penunjuk"');
$pPanel1 = posisi($html, 'id="langkah-1"');
$blokStepper = ($pStepper >= 0 && $pPanel1 > $pStepper)
    ? substr($html, $pStepper, $pPanel1 - $pStepper)
    : '';

cek('penunjuk langkah memuat tiga titik', substr_count($blokStepper, 'class="titik') === 3,
    'ditemukan ' . substr_count($blokStepper, 'class="titik'));
cek('penunjuk langkah menandai langkah kini', posisi($blokStepper, 'titik kini') !== -1);

$pFormBuka = posisi($html, '<form');
$pFormTutup = strrpos($html, '</form>');
$pBilah = posisi($html, 'class="wiz-bilah"');
$pPanel3 = posisi($html, 'id="langkah-3"');

cek('bilah ada di dalam form',
    $pFormBuka >= 0 && $pBilah > $pFormBuka && $pBilah < $pFormTutup,
    "form={$pFormBuka} bilah={$pBilah} tutup={$pFormTutup}");
cek('bilah sesudah ketiga panel', $pBilah > $pPanel3,
    "panel3={$pPanel3} bilah={$pBilah}");
$ekorForm = substr($html, $pBilah, $pFormTutup - $pBilah);
cek('bilah adalah anak terakhir form — tidak ada kartu sesudahnya',
    posisi($ekorForm, 'class="kartu"') === -1);

cek('tombol bilah bertipe submit', posisi($html, 'type="submit" class="btn-utama" id="btn-aksi"') !== -1);
cek('tombol mundur bertipe button', posisi($html, 'type="button" class="wiz-mundur" id="btn-mundur"') !== -1);

/* ---- progressive enhancement ---- */
judul('2d. Progressive enhancement');

// Tag <form> sendiri harus polos: atributnya baru dipasang JS saat init.
$tagForm = substr($html, $pFormBuka, strpos($html, '>', $pFormBuka) - $pFormBuka + 1);
cek('tag <form> dirender tanpa novalidate', posisi($tagForm, 'novalidate') === -1);
cek('tag <form> tanpa required/disabled warisan', posisi($tagForm, 'required') === -1);
cek('JS memasang novalidate saat init', posisi($html, "form.setAttribute('novalidate', 'novalidate')") !== -1);
cek('JS menambahkan kelas .wiz', posisi($html, "form.classList.add('wiz')") !== -1);
cek('kolom kelas tidak disembunyikan dari server',
    posisi($html, 'class="field tersembunyi') === -1);

/* Struktur halaman. Blade memindai SELURUH berkas untuk direktif, termasuk
   yang tertulis di dalam komentar JS dan CSS — "@" di sana tetap dikompilasi.
   Kejadian nyata: "@push('skrip')" di dalam komentar JS membuka push kedua
   dan melempar tag <script> ke ATAS <!DOCTYPE>. Asersi di bawah menjaga
   susunan itu. */
cek('halaman dimulai dengan <!DOCTYPE html>',
    posisi($html, '<!DOCTYPE html>') === 0,
    'awal halaman: ' . substr($html, 0, 40));
cek('skrip wizard berada SESUDAH </head>',
    posisi($html, 'BIAYA_PER_ORANG') > posisi($html, '</head>'),
    'BIAYA_PER_ORANG di ' . posisi($html, 'BIAYA_PER_ORANG')
        . ', </head> di ' . posisi($html, '</head>'));

// Tag <script> dan </script> harus berimbang; kalau tidak, ada script yang
// menelan markup di belakangnya.
cek('tag <script> berimbang',
    substr_count($html, '<script') === substr_count($html, '</script>'),
    substr_count($html, '<script') . ' buka / ' . substr_count($html, '</script>') . ' tutup');

// Setiap <script> harus ditutup sebelum <script> berikutnya.
$urut = [];
$o = 0;
while (($p = strpos($html, '<script', $o)) !== false) { $urut[] = ['buka', $p]; $o = $p + 1; }
$o = 0;
while (($p = strpos($html, '</script', $o)) !== false) { $urut[] = ['tutup', $p]; $o = $p + 1; }
usort($urut, function ($a, $b) { return $a[1] <=> $b[1]; });
$dalam = 0;
$tumpangTindih = false;
foreach ($urut as $t) {
    $dalam += $t[0] === 'buka' ? 1 : -1;
    if ($dalam > 1 || $dalam < 0) { $tumpangTindih = true; }
}
cek('tidak ada tag <script> bersarang', ! $tumpangTindih);
cek('JS menyembunyikan kolom kelas lewat kelas',
    posisi($html, "fieldKelas.classList.toggle('tersembunyi'") !== -1);

/* ---- teks yang dipangkas ---- */
judul('2e. Teks yang dipangkas');

$n = substr_count($html, 'Setiap peserta menerima satu Kit Macrame');
cek('kalimat Kit Macrame muncul tepat sekali', $n === 1, "ditemukan {$n}");

foreach ([
    'Diisi manual sesuai kelas peserta',
    'Data ini dipakai panitia',
    'unit yang dipilih tidak terdaftar',
    'Tuliskan nama lengkap peserta.',
] as $hilang) {
    cek("teks lama hilang: \"{$hilang}\"", posisi($html, $hilang) === -1);
}

cek('oleh-oleh panjang jadi <details>', substr_count($html, 'bantuan-rinci') >= 2);

/* ------------------------------------------------------------------
   2f. Setiap id yang dipanggil el('…') benar-benar ada di halaman
   ------------------------------------------------------------------
   Salah ketik satu id saja membuat skripnya berhenti di tengah jalan
   tanpa galat yang kelihatan sampai ada pendaftar yang gagal. */
judul('2f. Id yang dipanggil JavaScript');

preg_match_all("/el\('([a-z0-9\-]+)'\)/i", $html, $cocok);
$idDipanggil = array_values(array_unique($cocok[1]));

cek('pemanggilan el() terbaca', count($idDipanggil) >= 25,
    'terbaca ' . count($idDipanggil));

$idHilang = [];
foreach ($idDipanggil as $id) {
    if (posisi($html, 'id="' . $id . '"') === -1) {
        $idHilang[] = $id;
    }
}
cek('semua el() menemukan elemennya di halaman', count($idHilang) === 0,
    'tidak ada di markup: ' . implode(', ', $idHilang));

/* ------------------------------------------------------------------
   3. Render dengan galat server
   ------------------------------------------------------------------ */
judul('3. Galat server menempel di kolomnya');

$bag = new ViewErrorBag;
$bag->put('default', new MessageBag([
    'email' => ['Email wajib diisi.'],
    'peserta.0.nama_lengkap' => ['Nama lengkap peserta wajib diisi.'],
]));
view()->share('errors', $bag);

$htmlGalat = $controller->form()->render();

$pEmail = posisi($htmlGalat, 'id="email"');
$pNoKontak = posisi($htmlGalat, 'id="no_kontak"');
// Pembungkus kolomnya ada SEBELUM id-nya, jadi awal jendela ditarik mundur
// sampai ke "class="field" terdekat.
$pBungkusEmail = $pEmail >= 0 ? strrpos(substr($htmlGalat, 0, $pEmail), 'class="field') : -1;
$jendelaEmail = ($pBungkusEmail >= 0 && $pNoKontak > $pBungkusEmail)
    ? substr($htmlGalat, $pBungkusEmail, $pNoKontak - $pBungkusEmail)
    : '';

cek('galat email dirender di bawah kolomnya',
    posisi($jendelaEmail, 'class="galat"') !== -1 && posisi($jendelaEmail, 'Email wajib diisi.') !== -1);

// Pembungkus kolomnya ada SEBELUM id atributnya, jadi jendelanya ditarik
// mundur sampai ke "class="field" terdekat. @error menyisipkan spasi
// di sekeliling katanya, maka spasi dibuat longgar lewat \s+.
cek('pembungkus kolom email ditandai .salah',
    preg_match('/class="field\s+salah/', $jendelaEmail) === 1);

$jumlahSalah = preg_match_all('/class="field\s+salah/', $htmlGalat);
cek('hanya satu .field yang ditandai', $jumlahSalah === 1, "ditemukan {$jumlahSalah}");

// $galatPeserta berkunci 0 (berurutan dari nol), jadi json_encode
// mengeluarkannya sebagai larik — dan Object.keys atas larik justru
// memberi indeks "0", "1", … yang memang dipakai skripnya.
cek('galat baris peserta disalurkan ke JS',
    preg_match('/const GALAT_PESERTA = .*Nama lengkap peserta wajib diisi\./', $htmlGalat) === 1);

cek('ringkasan galat layout TIDAK muncul',
    posisi($htmlGalat, 'Mohon diperiksa kembali') === -1);
cek('galat tidak muncul sebagai daftar <ul>', posisi($htmlGalat, 'alert alert-error') === -1);

cek('langkah galat = 1', posisi($htmlGalat, 'const LANGKAH_GALAT = 1;') !== -1);

/* Galat hanya di langkah 3 -> wizard harus membuka langkah 3. */
$bag3 = new ViewErrorBag;
$bag3->put('default', new MessageBag([
    'setuju_dokumentasi' => ['Anda harus menyetujui pernyataan dokumentasi kegiatan.'],
]));
view()->share('errors', $bag3);
$htmlGalat3 = $controller->form()->render();

cek('langkah galat = 3 saat galatnya di langkah 3',
    posisi($htmlGalat3, 'const LANGKAH_GALAT = 3;') !== -1);
cek('pernyataan dokumentasi dirender', posisi($htmlGalat3, 'id="setuju_dokumentasi"') !== -1);
cek('galat pernyataan tampil di langkah 3',
    posisi($htmlGalat3, 'Anda harus menyetujui pernyataan dokumentasi kegiatan.') !== -1);

/* ------------------------------------------------------------------
   4. Halaman lain TETAP menampilkan ringkasan galat
   ------------------------------------------------------------------ */
judul('4. Tidak ada regresi ringkasan galat');

view()->share('errors', $bag);

$pendaftaran = new App\Models\Pld2026Pendaftaran;
$pendaftaran->id_pendaftaran = 'PLD26UJI0001';
$pendaftaran->email = 'uji@contoh.test';

$htmlLain = view('pld2026.minta_email', [
    'pendaftaran' => $pendaftaran,
    'emailSalah' => true,
])->render();

cek('minta_email tetap menampilkan ringkasan galat',
    posisi($htmlLain, 'Mohon diperiksa kembali') !== -1);
cek('minta_email tidak menyetel section galat-sendiri',
    posisi($htmlLain, 'galat-sendiri') === -1);

/* ------------------------------------------------------------------
   5. Pendaftaran ditutup
   ------------------------------------------------------------------ */
judul('5. Pendaftaran ditutup');

config(['pld2026.batas_pendaftaran' => '2020-01-01 00:00:00']);
$htmlTutup = $controller->form()->render();

cek('tidak ada tag <form> sama sekali', posisi($htmlTutup, '<form') === -1);
cek('tidak ada elemen form-pendaftaran', posisi($htmlTutup, 'id="form-pendaftaran"') === -1);
cek('alert penutupan muncul', posisi($htmlTutup, 'Pendaftaran sudah ditutup') !== -1);
cek('tombol kirim tidak dirender', posisi($htmlTutup, 'id="btn-aksi"') === -1);
// Skripnya tetap ikut terkirim di halaman ini, jadi ia wajib berhenti
// sendiri sebelum menyentuh elemen yang tidak ada.
cek('skrip berhenti sendiri saat formulir tidak ada',
    posisi($htmlTutup, 'if (!form) return;') !== -1);
cek('tanggal batas disebut dalam bahasa Indonesia',
    posisi($htmlTutup, 'Januari') !== -1);

config(['pld2026.batas_pendaftaran' => null]);

/* ------------------------------------------------------------------
   6. Route lain tetap 200
   ------------------------------------------------------------------ */
judul('6. Route lain');

$kernel = $app->make(Illuminate\Contracts\Http\Kernel::class);
$bag->put('default', new MessageBag);

foreach ([
    '/pld2026',
    '/pld2026/pendaftaran',
    '/pld2026/histori',
    '/pld2026/akses/token-palsu',
] as $uri) {
    try {
        $respon = $kernel->handle(Request::create($uri, 'GET'));
        cek("GET {$uri} -> 200", $respon->getStatusCode() === 200,
            'status ' . $respon->getStatusCode());
    } catch (\Throwable $e) {
        cek("GET {$uri} -> 200", false, get_class($e) . ': ' . $e->getMessage());
    }
}

/* ------------------------------------------------------------------
   7. Tidak ada PHP 8 constructor promotion
   ------------------------------------------------------------------ */
judul('7. Gaya kode');

foreach ([
    'app/Http/Controllers/Pld2026PendaftaranController.php',
] as $berkas) {
    $isi = file_get_contents(__DIR__ . '/' . $berkas);
    $promotion = preg_match('/__construct\(\s*(public|private|protected)\s/', $isi);
    cek("{$berkas}: tanpa constructor promotion", $promotion === 0);
}

$view = file_get_contents(resource_path('views/pld2026/pendaftaran.blade.php'));
cek('view memakai section galat-sendiri', posisi($view, "@section('galat-sendiri'") !== -1);

/* ------------------------------------------------------------------
   Ringkasan
   ------------------------------------------------------------------ */
echo "\n" . str_repeat('=', 50) . "\n";
echo "  {$lulus} lulus / {$gagal} gagal\n";
if ($gagal > 0) {
    echo "\n  Yang gagal:\n";
    foreach ($daftarGagal as $g) {
        echo "   - {$g}\n";
    }
}
echo str_repeat('=', 50) . "\n";

exit($gagal > 0 ? 1 : 0);
