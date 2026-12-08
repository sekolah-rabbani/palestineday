<?php

/*
 * Pemeriksaan sementara — kolom Kelas jadi dropdown yang bisa dicari.
 * Dijalankan dengan php 8.1 dari Laragon, lalu DIHAPUS.
 * TIDAK menulis apa pun ke database; hanya SELECT dan satu cache sementara.
 */

require __DIR__ . '/vendor/autoload.php';

$app = require __DIR__ . '/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Services\Pld2026Kelas;
use App\Services\Pld2026Lokasi;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\ViewErrorBag;

$lulus = 0;
$gagal = [];

function cek($nama, $benar, $catatan = '')
{
    global $lulus, $gagal;

    if ($benar) {
        $lulus++;
        echo "  ok   $nama\n";
    } else {
        $gagal[] = $nama . ($catatan !== '' ? "  [$catatan]" : '');
        echo "  GAGAL $nama" . ($catatan !== '' ? "  [$catatan]" : '') . "\n";
    }
}

$php = PHP_BINARY;

echo "\n=== 1. Blade & render halaman ===\n";

$view = __DIR__ . '/resources/views/pld2026/pendaftaran.blade.php';
$blade = $app->make('blade.compiler');
try {
    $blade->compileString(file_get_contents($view));
    cek('pendaftaran.blade.php bisa dikompilasi', true);
} catch (\Throwable $e) {
    cek('pendaftaran.blade.php bisa dikompilasi', false, $e->getMessage());
}

view()->share('errors', new ViewErrorBag);

$kernel = $app->make(Illuminate\Contracts\Http\Kernel::class);
$respons = $kernel->handle(Request::create('/pld2026/pendaftaran', 'GET'));
$html = $respons->getContent();

cek('GET /pld2026/pendaftaran -> 200', $respons->getStatusCode() === 200, 'dapat ' . $respons->getStatusCode());
cek('<form> tetap dirender', strpos($html, 'id="form-pendaftaran"') !== false);

echo "\n=== 2. Markup kolom Kelas (elemennya TIDAK diganti) ===\n";

$pInput = strpos($html, 'id="kelas"');
cek('input #kelas ada', $pInput !== false);

$tagKelas = $pInput === false ? '' : substr($html, strrpos(substr($html, 0, $pInput), '<input'), $pInput - strrpos(substr($html, 0, $pInput), '<input') + 40);
cek('masih input (bukan select/div)', strpos($tagKelas, '<input') === 0, trim($tagKelas));
cek('masih type="text"', strpos($tagKelas, 'type="text"') !== false);
cek('name="kelas" dipertahankan', strpos($tagKelas, 'name="kelas"') !== false, trim($tagKelas));

$pDaftar = strpos($html, 'id="kelas-daftar"');
cek('#kelas-daftar ada', $pDaftar !== false);
cek('#kelas-daftar SESUDAH #kelas', $pDaftar !== false && $pDaftar > $pInput);
cek('#kelas-daftar punya hidden', $pDaftar !== false && strpos(substr($html, $pDaftar, 200), 'hidden') !== false);

$pKet = strpos($html, 'id="ket-kelas"');
cek('#ket-kelas ada', $pKet !== false);
cek('#ket-kelas punya aria-live', $pKet !== false && strpos(substr($html, $pKet, 300), 'aria-live="polite"') !== false);

// fokuskanGalat() mencari 'input, select' di dalam .field — kotak teksnya
// harus muncul lebih dulu di DOM daripada daftarnya.
cek('#kelas muncul sebelum #kelas-daftar', $pInput < $pDaftar);

echo "\n=== 3. Atribut ARIA combobox dipasang JS, bukan dirender server ===\n";

// Hanya tag input #kelas yang diperiksa — 'aria-expanded' juga muncul sebagai
// string di dalam skrip, jadi mencari di seluruh halaman akan salah.
cek('tag #kelas TIDAK punya role="combobox"', strpos($tagKelas, 'role=') === false, trim($tagKelas));
cek('tag #kelas TIDAK punya aria-expanded', strpos($tagKelas, 'aria-expanded') === false);
cek('tag #kelas TIDAK punya aria-controls', strpos($tagKelas, 'aria-controls') === false);
cek('role="combobox" ada di JS', strpos($html, "setAttribute('role', 'combobox')") !== false);
cek('modeManual MELEPAS atribut combobox', strpos($html, "removeAttribute(atribut)") !== false);

echo "\n=== 4. TOKEN TIDAK BOLEH BOCOR KE BROWSER ===\n";

$token = '3MB3j1q0pDe5';
cek('token tidak ada di HTML halaman', strpos($html, $token) === false);
cek('token tidak ada di JS (URL_KELAS hanya route)', strpos($html, 'X-GenInternal-Token') === false);

echo "\n=== 5. Route & endpoint ===\n";

cek('route pld2026.api.kelas terdaftar', app('router')->has('pld2026.api.kelas'));

$r = $kernel->handle(Request::create('/pld2026/api/kelas/ARCSD', 'GET'));
$body = $r->getContent();
$json = json_decode($body, true);

cek('GET /api/kelas/ARCSD -> 200 (bukan 4xx/5xx)', $r->getStatusCode() === 200, 'dapat ' . $r->getStatusCode());
cek('body JSON valid', is_array($json));
cek('punya kunci success', is_array($json) && array_key_exists('success', $json));
cek('punya kunci kelas berbentuk array', is_array($json) && isset($json['kelas']) && is_array($json['kelas']));
cek('token tidak ada di body endpoint', strpos($body, $token) === false);

$r2 = $kernel->handle(Request::create('/pld2026/api/kelas/ZZZZZZ', 'GET'));
$json2 = json_decode($r2->getContent(), true);
cek('unit tak dikenal -> 200 & success:false', $r2->getStatusCode() === 200 && $json2['success'] === false);

$r3 = $kernel->handle(Request::create('/pld2026/api/kelas/!!!', 'GET'));
cek('unit tidak valid -> tidak tertangkap route (404)', $r3->getStatusCode() === 404, 'dapat ' . $r3->getStatusCode());

echo "\n=== 6. Resolusi unit (Pld2026Lokasi::detail) ===\n";

$lokasi = $app->make(Pld2026Lokasi::class);

$d = $lokasi->detail('ARCSD');
cek('detail(ARCSD) ketemu', $d !== null);
cek('detail(ARCSD)->id_lokasi = ARC', $d && $d->id_lokasi === 'ARC', $d->id_lokasi ?? '-');
cek('detail(ARCSD)->grup_jenjang = SD', $d && $d->grup_jenjang === 'SD', $d->grup_jenjang ?? '-');

$d2 = $lokasi->detail('UBRSMP');
cek('detail(UBRSMP) -> UBR/SMP', $d2 && $d2->id_lokasi === 'UBR' && $d2->grup_jenjang === 'SMP');

cek('detail(ZZZZZZ) -> null', $lokasi->detail('ZZZZZZ') === null);

echo "\n=== 7. Penyaringan Pld2026Kelas (payload contoh dari pemilik) ===\n";

// Payload mengikuti bentuk yang diberikan pemilik, ditambah kasus-kasus tepi.
$contoh = [
    [
        'id_kelas' => 1, 'id_tingkat' => 1, 'id_sekolah' => 'ARC',
        'nama_kelas' => 'Kober Said bin Amr', 'status' => 1, 'status_kelas' => 1,
        'tingkat' => ['id_tingkat' => 1, 'nama_tingkat' => 'Kober', 'grup_jenjang' => 'KB', 'seq' => 1, 'status' => 1],
    ],
    [
        'id_kelas' => 2, 'id_tingkat' => 2, 'id_sekolah' => 'ARC',
        'nama_kelas' => 'Abu Bakar Ash-Shiddiq', 'status' => 1, 'status_kelas' => 1,
        'tingkat' => ['id_tingkat' => 2, 'nama_tingkat' => 'TK A', 'grup_jenjang' => 'TK', 'seq' => 2, 'status' => 1],
    ],
    [
        'id_kelas' => 3, 'id_tingkat' => 4, 'id_sekolah' => 'ARC',
        'nama_kelas' => 'Umar bin Khattab', 'status' => 1, 'status_kelas' => 1,
        'tingkat' => ['id_tingkat' => 4, 'nama_tingkat' => 'Kelas 1', 'grup_jenjang' => 'SD', 'seq' => 4, 'status' => 1],
    ],
    [
        'id_kelas' => 4, 'id_tingkat' => 5, 'id_sekolah' => 'ARC',
        'nama_kelas' => 'Utsman bin Affan', 'status' => 1, 'status_kelas' => 1,
        'tingkat' => ['id_tingkat' => 5, 'nama_tingkat' => 'Kelas 2', 'grup_jenjang' => 'SD', 'seq' => 5, 'status' => 1],
    ],
    // status 0 -> harus tersaring
    [
        'id_kelas' => 5, 'id_sekolah' => 'ARC', 'nama_kelas' => 'Kelas Lama Nonaktif', 'status' => 0,
        'tingkat' => ['nama_tingkat' => 'Kelas 3', 'grup_jenjang' => 'SD', 'seq' => 6, 'status' => 1],
    ],
    // sekolah lain -> harus tersaring
    [
        'id_kelas' => 6, 'id_sekolah' => 'CMB', 'nama_kelas' => 'SD Bandung 2 Anak Hebat', 'status' => 1,
        'tingkat' => ['nama_tingkat' => 'Kelas 1', 'grup_jenjang' => 'SD', 'seq' => 4, 'status' => 1],
    ],
    // tingkat nonaktif -> harus tersaring
    [
        'id_kelas' => 7, 'id_sekolah' => 'ARC', 'nama_kelas' => 'Jenjang Mati', 'status' => 1,
        'tingkat' => ['nama_tingkat' => 'Kelas 9', 'grup_jenjang' => 'SD', 'seq' => 9, 'status' => 0],
    ],
    // TANPA objek tingkat -> harus TETAP lolos (bentuk payload lama)
    [
        'id_kelas' => 8, 'id_sekolah' => 'ARC', 'nama_kelas' => 'Ali bin Abi Thalib', 'status' => 1,
    ],
    // nama ganda di jenjang yang sama -> harus tampil SEKALI
    [
        'id_kelas' => 9, 'id_sekolah' => 'ARC', 'nama_kelas' => 'Umar bin Khattab', 'status' => 1,
        'tingkat' => ['nama_tingkat' => 'Kelas 1', 'grup_jenjang' => 'SD', 'seq' => 4, 'status' => 1],
    ],
    // tanpa nama_kelas -> harus dibuang
    [
        'id_kelas' => 10, 'id_sekolah' => 'ARC', 'nama_kelas' => '   ', 'status' => 1,
        'tingkat' => ['nama_tingkat' => 'Kelas 1', 'grup_jenjang' => 'SD', 'seq' => 4, 'status' => 1],
    ],
];

Cache::put(Pld2026Kelas::CACHE_KEY, $contoh, 120);

$kelas = $app->make(Pld2026Kelas::class);
$hasil = $kelas->untukSekolah('ARC', 'SD');
$nama = array_column($hasil, 'nama');

cek('untukSekolah(ARC,SD) tidak null', $hasil !== null);
cek('Kober (KB) TERSARING keluar', !in_array('Kober Said bin Amr', $nama, true));
cek('TK A (TK) TERSARING keluar', !in_array('Abu Bakar Ash-Shiddiq', $nama, true));
cek('Kelas 1 SD LOLOS', in_array('Umar bin Khattab', $nama, true));
cek('Kelas 2 SD LOLOS', in_array('Utsman bin Affan', $nama, true));
cek('status 0 TERSARING keluar', !in_array('Kelas Lama Nonaktif', $nama, true));
cek('sekolah lain (CMB) TERSARING keluar', !in_array('SD Bandung 2 Anak Hebat', $nama, true));
cek('tingkat nonaktif TERSARING keluar', !in_array('Jenjang Mati', $nama, true));
cek('tanpa objek tingkat TETAP LOLOS', in_array('Ali bin Abi Thalib', $nama, true));
cek('nama ganda tampil SEKALI', count(array_keys($nama, 'Umar bin Khattab', true)) === 1);
cek('nama kosong dibuang', !in_array('', $nama, true));

$seq = array_column($hasil, 'nama');
cek('urutan dari jenjang terendah (Kelas 1 sebelum Kelas 2)',
    array_search('Umar bin Khattab', $seq, true) < array_search('Utsman bin Affan', $seq, true));

// Baris TANPA objek tingkat lolos ke setiap jenjang — perilaku cadangan yang
// disengaja, didokumentasikan di docblock untukSekolah(). Diuji terpisah
// supaya kalau kelak berubah, penyebabnya jelas.
$kb = $kelas->untukSekolah('ARC', 'KB');
$namaKb = array_column($kb, 'nama');
cek('untukSekolah(ARC,KB) memuat Kober', in_array('Kober Said bin Amr', $namaKb, true));
cek('untukSekolah(ARC,KB) TIDAK memuat kelas SD', !in_array('Umar bin Khattab', $namaKb, true));
cek('untukSekolah(ARC,KB) memuat baris tanpa tingkat (cadangan)',
    in_array('Ali bin Abi Thalib', $namaKb, true));

$tk = $kelas->untukSekolah('ARC', 'TK');
$namaTk = array_column($tk, 'nama');
cek('untukSekolah(ARC,TK) memuat TK A', in_array('Abu Bakar Ash-Shiddiq', $namaTk, true));
cek('untukSekolah(ARC,TK) TIDAK memuat Kober', !in_array('Kober Said bin Amr', $namaTk, true));

$tkA = null;
foreach ($tk as $baris) {
    if ($baris['nama'] === 'Abu Bakar Ash-Shiddiq') {
        $tkA = $baris;
    }
}
cek('label tingkat ikut dikirim', $tkA !== null && $tkA['tingkat'] === 'TK A', $tkA['tingkat'] ?? '-');

$kosong = $kelas->untukSekolah('ZZZ', 'SD');
cek('sekolah tanpa kelas -> array KOSONG (bukan null)', $kosong === [], var_export($kosong, true));

$tanpaSekolah = $kelas->untukSekolah('', 'SD');
cek('kode sekolah kosong -> array kosong', $tanpaSekolah === []);

echo "\n=== 8. Cache & jalur API sungguhan ===\n";

// Isi cache yang sudah diketahui -> dibaca kembali tanpa menyentuh jaringan.
Cache::put(Pld2026Kelas::CACHE_KEY, $contoh, 120);
$k1 = $kelas->daftar();
$k2 = $kelas->daftar();
cek('daftar() membaca isi cache sebagai array', is_array($k1) && count($k1) === count($contoh));
cek('pemanggilan kedua sama persis', $k1 === $k2);

// Kegagalan disimpan sebagai false, lalu dibaca kembali sebagai null.
Cache::forget(Pld2026Kelas::CACHE_KEY);
Cache::put(Pld2026Kelas::CACHE_KEY, false, 60);
cek('kegagalan yang di-cache dibaca sebagai null', $kelas->daftar() === null);

// JALUR SUNGGUHAN HARI INI: token asli dipakai, API menolaknya. Yang penting
// bukan "berhasil", melainkan bahwa kegagalannya TENANG dan IKUT DI-CACHE.
Cache::forget(Pld2026Kelas::CACHE_KEY);
$nyata = $kelas->daftar();
cek('API menolak -> daftar() null (bukan exception)', $nyata === null);
cek('kegagalan ikut di-cache (isi cache = false)', Cache::get(Pld2026Kelas::CACHE_KEY) === false);
cek('API menolak -> untukSekolah() null juga', $kelas->untukSekolah('ARC', 'SD') === null);

Cache::forget(Pld2026Kelas::CACHE_KEY);

echo "\n=== 9. Mode manual saat token kosong ===\n";

$konfigAsli = config('pld2026.kelas_api');
config(['pld2026.kelas_api.token' => '']);
Cache::forget(Pld2026Kelas::CACHE_KEY);
cek('token kosong -> daftar() null', $kelas->daftar() === null);
cek('token kosong -> untukSekolah() null', $kelas->untukSekolah('ARC', 'SD') === null);
config(['pld2026.kelas_api' => $konfigAsli]);
Cache::forget(Pld2026Kelas::CACHE_KEY);

echo "\n=== 10. Kontrak JS ===\n";

cek('URL_KELAS memakai placeholder __UNIT__', strpos($html, '__UNIT__') !== false);
cek('KELAS_TERPILIH dirender', strpos($html, 'const KELAS_TERPILIH') !== false);
cek('daftarKelas diinisialisasi kosong', strpos($html, 'let daftarKelas = [];') !== false);
cek('aturan ketat dijaga daftarKelas.length', strpos($html, 'daftarKelas.length && !cariKelas(kelas)') !== false);
cek('muatKelas dipanggil saat unit berubah', strpos($html, 'muatKelas(selectUnit.value, null)') !== false);
cek('muatKelas dipanggil saat kota dikosongkan', strpos($html, "muatKelas('', null)") !== false);
cek('nama kelas dirender via textContent', strpos($html, 'opsi.textContent = k.nama') !== false);
cek('tidak memakai innerHTML untuk nama kelas', strpos($html, 'innerHTML = k.nama') === false);

echo "\n=== 11. Struktur halaman (regresi dari pekerjaan wizard) ===\n";

cek('doctype di byte 0', stripos(substr($html, 0, 20), '<!doctype') === 0);
cek('jumlah <script> seimbang', substr_count($html, '<script') === substr_count($html, '</script>'));
cek('<style> di dalam <head>', strpos($html, '<style>') < strpos($html, '</head>'));

echo "\n=== 12. Tanpa regresi halaman lain ===\n";

foreach ([
    '/pld2026' => 200,
    '/pld2026/api/unit/Bandung' => 200,
    '/pld2026/histori' => 200,
] as $uri => $harap) {
    $rr = $kernel->handle(Request::create($uri, 'GET'));
    cek("GET $uri -> $harap", $rr->getStatusCode() === $harap, 'dapat ' . $rr->getStatusCode());
}

echo "\n=== 13. Tanpa PHP 8 constructor promotion ===\n";

foreach ([
    'app/Services/Pld2026Kelas.php',
    'app/Services/Pld2026Lokasi.php',
    'app/Http/Controllers/Pld2026PendaftaranController.php',
] as $berkas) {
    $isi = file_get_contents(__DIR__ . '/' . $berkas);
    $promosi = (bool) preg_match('/function __construct\([^)]*(private|protected|public)\s+\$/s', $isi);
    cek("$berkas tanpa promotion", !$promosi);
}

echo "\n=== 14. Berkas lain tidak ikut berubah ===\n";

cek('config pld2026.kelas_api terbaca',
    is_array(config('pld2026.kelas_api')) && config('pld2026.kelas_api.cache_detik') === 3600);

echo "\n=== 15. Rantai utuh dengan API tiruan lokal ===\n";

// Bagian ini yang membuktikan fiturnya BEKERJA saat tokennya benar — sisanya
// hanya membuktikan ia gagal dengan tenang.
$berkasHeader = __DIR__ . '/__api_palsu_header.txt';
@unlink($berkasHeader);

$konfigUji = config('pld2026.kelas_api');
config(['pld2026.kelas_api.url' => 'http://127.0.0.1:8899/']);
Cache::forget(Pld2026Kelas::CACHE_KEY);

$rk = $kernel->handle(Request::create('/pld2026/api/kelas/ARCSD', 'GET'));
$jk = json_decode($rk->getContent(), true);

cek('API tiruan hidup -> success:true', $jk['success'] === true, json_encode($jk['success']));
cek('ARCSD (SD) memuat Umar bin Khattab', in_array('Umar bin Khattab', array_column($jk['kelas'], 'nama'), true));
cek('ARCSD (SD) memuat Utsman bin Affan', in_array('Utsman bin Affan', array_column($jk['kelas'], 'nama'), true));
cek('ARCSD (SD) TIDAK memuat Kober', !in_array('Kober Said bin Amr', array_column($jk['kelas'], 'nama'), true));
cek('ARCSD (SD) TIDAK memuat kelas CMB', !in_array('Kelas Bandung 2', array_column($jk['kelas'], 'nama'), true));
cek('ARCSD (SD) TIDAK memuat status 0', !in_array('Kelas Lama Nonaktif', array_column($jk['kelas'], 'nama'), true));
cek('label tingkat sampai ke klien', in_array('Kelas 1', array_column($jk['kelas'], 'tingkat'), true));

$rk2 = $kernel->handle(Request::create('/pld2026/api/kelas/UBRSMP', 'GET'));
$jk2 = json_decode($rk2->getContent(), true);
cek('UBRSMP (SMP) hanya kelas SMP', array_column($jk2['kelas'], 'nama') === ['SMP QLP 7A'],
    json_encode(array_column($jk2['kelas'], 'nama')));

// Bukti token BENAR-BENAR dikirim ke API, bukan hanya JSON-nya terbaca.
$dikirim = is_file($berkasHeader) ? trim(file_get_contents($berkasHeader)) : '(berkas tidak ada)';
cek('server mengirim X-GenInternal-Token ke API',
    $dikirim === config('pld2026.kelas_api.token'), 'terkirim: ' . $dikirim);

// Token tetap tidak boleh muncul di body yang diterima browser.
cek('token tetap tidak ada di body endpoint', strpos($rk->getContent(), $token) === false);

config(['pld2026.kelas_api' => $konfigUji]);
Cache::forget(Pld2026Kelas::CACHE_KEY);
@unlink($berkasHeader);

echo "\n=== 16. Kotak skrip ditulis keluar untuk diperiksa Node ===\n";

if (preg_match_all('#<script>(.*?)</script>#s', $html, $cocok)) {
    foreach ($cocok[1] as $i => $isi) {
        file_put_contents(__DIR__ . '/__skrip_' . $i . '.js', $isi);
        echo '  skrip ' . $i . ': ' . strlen($isi) . " byte\n";
    }
}

echo "\n" . str_repeat('-', 60) . "\n";
echo "LULUS: $lulus    GAGAL: " . count($gagal) . "\n";
if ($gagal) {
    echo "\nYang gagal:\n";
    foreach ($gagal as $g) {
        echo "  - $g\n";
    }
}
echo str_repeat('-', 60) . "\n";

exit(count($gagal) === 0 ? 0 : 1);
