<?php
/*
| Skrip sementara — memeriksa halaman status pendaftar 2026 untuk KELIMA
| status_bayar dengan merender view dari model di memori (tidak menyentuh
| database sama sekali). Dihapus setelah selesai.
*/

require __DIR__ . '/vendor/autoload.php';

$app = require_once __DIR__ . '/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\Pld2026Pendaftaran;
use App\Models\Pld2026Peserta;
use Illuminate\Support\ViewErrorBag;

// Layout memanggil $errors->any(); tanpa middleware, variabel itu harus
// dibagikan sendiri.
view()->share('errors', new ViewErrorBag);

function buatPendaftaran(string $status): Pld2026Pendaftaran
{
    $p = new Pld2026Pendaftaran();
    $p->setRawAttributes([
        'id' => 1,
        'id_pendaftaran' => 'PLD26INARC202609170001',
        'tgl_daftar' => '2026-09-17 10:00:00',
        'email' => 'uji@example.com',
        'no_kontak' => '628123456789',
        'kategori_peserta' => 'internal',
        'kota' => 'Kota Bandung',
        'unit' => 'ARC',
        'unit_nama' => 'SMP Rabbani',
        'kelas' => '8A',
        'jumlah_peserta' => 2,
        'biaya_pendaftaran' => 30000,
        'nominal_donasi' => 25000,
        'kontribusi_operasional' => 5000,
        'total_tanpa_kode_unik' => 60000,
        'kode_unik' => 123,
        'total_pembayaran' => 60123,
        'status_bayar' => $status,
        'nominal_dibayar' => $status === 'menunggu_pembayaran' ? null : 60123,
        'catatan_bayar' => $status === 'ditolak' ? 'Terpotong biaya admin' : null,
        'konfirmasi_bayar_at' => $status === 'menunggu_pembayaran' ? null : '2026-09-18 09:15:00',
        'tgl_konfirmasi' => $status === 'terverifikasi' ? '2026-09-18 11:00:00' : null,
        'qrcode_url' => null,
    ], true);

    $peserta = collect([
        (new Pld2026Peserta())->setRawAttributes([
            'id' => 1, 'id_pendaftaran' => 'PLD26INARC202609170001', 'id_urutan' => 1,
            'no_peserta' => 'PLD26INARC202609170001-01', 'nama_lengkap' => 'Ahmad Fauzan',
            'kategori_peserta' => 'internal', 'is_hadir' => 0, 'qrcode_url' => null,
        ], true),
        (new Pld2026Peserta())->setRawAttributes([
            'id' => 2, 'id_pendaftaran' => 'PLD26INARC202609170001', 'id_urutan' => 2,
            'no_peserta' => 'PLD26INARC202609170001-02', 'nama_lengkap' => 'Siti Aminah',
            'kategori_peserta' => 'internal', 'is_hadir' => 1, 'waktu_hadir' => '2026-09-19 07:30:00',
            'qrcode_url' => null,
        ], true),
    ]);

    $p->setRelation('peserta', $peserta);

    return $p;
}

/** @return array{0:string,1:array} */
function render(string $status, array $hariH = []): array
{
    $html = view('pld2026.pembayaran', [
        'pendaftaran' => buatPendaftaran($status),
        'qrisAsset' => config('pld2026.qris_asset'),
        'waPanitia' => config('pld2026.wa_panitia'),
        'merchandiseUrl' => config('pld2026.merchandise_url'),
        'hariH' => $hariH ?: config('pld2026.hari_h'),
    ])->render();

    return [$html, []];
}

// Penanda yang HARUS ada / TIDAK boleh ada per status.
$harapan = [
    'menunggu_pembayaran' => [
        'ada'     => ['qris_sederec.png', 'Saya telah membayar', 'Kode Unik', 'Bayar harus tepat', 'Cara Pembayaran', 'btn-masalah'],
        // Catatan: nama kelas CSS (".barcode", ".tiket") selalu ikut terkirim
        // lewat <style> di layout, jadi yang diperiksa di sini penanda
        // markup-nya, bukan nama kelasnya.
        'tidak'   => ['Tiket Peserta', 'Persiapan Hari Pelaksanaan', 'sedang kami terima', '<div class="tiket"'],
    ],
    'menunggu_verifikasi' => [
        'ada'     => ['Konfirmasi Anda Sedang Diperiksa', '1×24 jam kerja', 'Nominal yang Anda isi', 'Kit Macrame'],
        'tidak'   => ['qris_sederec.png', 'Saya telah membayar', 'Bayar harus tepat', 'Cara Pembayaran', 'btn-masalah', 'Tiket Peserta'],
    ],
    'terverifikasi' => [
        'ada'     => ['Tiket Peserta Anda', '<svg', 'PLD26INARC202609170001-01', 'PLD26INARC202609170001-02', 'Persiapan Hari Pelaksanaan', 'Kehadiran', 'Ahmad Fauzan', 'Siti Aminah', 'Diambil peserta ini'],
        'tidak'   => ['qris_sederec.png', 'Saya telah membayar', 'Bayar harus tepat', 'Cara Pembayaran', 'btn-masalah'],
    ],
    'ditolak' => [
        'ada'     => ['Perlu Ditindaklanjuti', 'wa.me/', 'Nominal seharusnya', 'Langkah Berikutnya'],
        'tidak'   => ['qris_sederec.png', 'Saya telah membayar', 'Bayar harus tepat', 'Tiket Peserta', 'Konfirmasi Anda Sedang Diperiksa'],
    ],
    'dibatalkan' => [
        'ada'     => ['Pendaftaran Dibatalkan', 'wa.me/'],
        'tidak'   => ['qris_sederec.png', 'Saya telah membayar', 'Tiket Peserta'],
    ],
];

$gagal = 0;

foreach ($harapan as $status => $aturan) {
    [$html] = render($status);

    echo "\n=== {$status} ===\n";
    echo 'panjang HTML: ' . strlen($html) . " byte\n";

    foreach ($aturan['ada'] as $jarum) {
        $ok = str_contains($html, $jarum);
        if (!$ok) { $gagal++; echo "  GAGAL  harusnya ADA    : {$jarum}\n"; }
        else     { echo "  ok     ada             : {$jarum}\n"; }
    }
    foreach ($aturan['tidak'] as $jarum) {
        $ok = !str_contains($html, $jarum);
        if (!$ok) { $gagal++; echo "  GAGAL  harusnya TIDAK  : {$jarum}\n"; }
        else     { echo "  ok     tidak ada       : {$jarum}\n"; }
    }
}

// --- Placeholder hari-H saat config masih kosong ---
[$htmlKosong] = render('terverifikasi');
$ok = str_contains($htmlKosong, 'belum ditetapkan panitia');
echo "\n=== hari_h kosong ===\n";
if (!$ok) { $gagal++; echo "  GAGAL  placeholder jujur tidak muncul\n"; }
else { echo "  ok     placeholder 'belum ditetapkan panitia' muncul\n"; }

// --- hari_h terisi ---
[$htmlIsi] = render('terverifikasi', [
    'tanggal' => 'Sabtu, 14 Maret 2026',
    'jam' => '07.00 – 11.00 WIB',
    'lokasi' => 'Lapangan Sekolah Rabbani',
    'dibawa' => ['Botol minum', 'Alas duduk'],
    'catatan' => 'Datang 30 menit lebih awal.',
]);
echo "\n=== hari_h terisi ===\n";
foreach (['Sabtu, 14 Maret 2026', '07.00 – 11.00 WIB', 'Lapangan Sekolah Rabbani', 'Botol minum', 'Alas duduk', 'Datang 30 menit lebih awal'] as $jarum) {
    if (!str_contains($htmlIsi, $jarum)) { $gagal++; echo "  GAGAL  tidak muncul : {$jarum}\n"; }
    else { echo "  ok     muncul       : {$jarum}\n"; }
}

// --- Penjaga angka tidak konsisten ---
$p = buatPendaftaran('menunggu_pembayaran');
$p->setRawAttributes(array_merge($p->getAttributes(), ['total_pembayaran' => 99999]), true);
$p->setRelation('peserta', collect());
$htmlRusak = view('pld2026.pembayaran', [
    'pendaftaran' => $p,
    'qrisAsset' => config('pld2026.qris_asset'),
    'waPanitia' => config('pld2026.wa_panitia'),
    'merchandiseUrl' => config('pld2026.merchandise_url'),
    'hariH' => config('pld2026.hari_h'),
])->render();
echo "\n=== angka tidak konsisten ===\n";
foreach ([['ada', 'belum konsisten'], ['tidak', 'qris_sederec.png'], ['tidak', 'Saya telah membayar']] as [$jenis, $jarum]) {
    $adaSekarang = str_contains($htmlRusak, $jarum);
    $ok = $jenis === 'ada' ? $adaSekarang : !$adaSekarang;
    if (!$ok) { $gagal++; echo "  GAGAL  {$jenis} : {$jarum}\n"; }
    else { echo "  ok     {$jenis} : {$jarum}\n"; }
}

// --- Service barcode ---
echo "\n=== Pld2026QrCode ===\n";
$qr = app(App\Services\Pld2026QrCode::class);
$peserta = (new Pld2026Peserta())->setRawAttributes([
    'no_peserta' => 'PLD26INARC202609170001-01', 'nama_lengkap' => 'Uji',
], true);

$muatan = $qr->muatan($peserta);
if ($muatan !== 'PLD26INARC202609170001-01') { $gagal++; echo "  GAGAL  muatan: {$muatan}\n"; }
else { echo "  ok     muatan = {$muatan}\n"; }

$svg = $qr->untukPeserta($peserta);
$buka = substr_count($svg, '<svg');
$tutup = substr_count($svg, '</svg>');
if ($buka !== 1 || $tutup !== 1) { $gagal++; echo "  GAGAL  svg tidak seimbang (buka={$buka} tutup={$tutup})\n"; }
else { echo "  ok     svg seimbang, " . strlen($svg) . " byte\n"; }

$kosong = $qr->untukPeserta((new Pld2026Peserta())->setRawAttributes(['no_peserta' => null], true));
if ($kosong !== '') { $gagal++; echo "  GAGAL  no_peserta kosong harus menghasilkan string kosong\n"; }
else { echo "  ok     no_peserta kosong -> string kosong\n"; }

// --- Halaman akses, kelima status sekaligus ---
echo "\n=== halaman akses ===\n";
$daftar = collect(array_map(fn ($s) => buatPendaftaran($s), array_keys($harapan)));
$htmlAkses = view('pld2026.akses', [
    'email' => 'uji@example.com',
    'daftarPendaftaran' => $daftar,
    'hariH' => config('pld2026.hari_h'),
])->render();

if (!str_contains($htmlAkses, 'Siap hadir')) { $gagal++; echo "  GAGAL  penanda 'Siap hadir' tidak ada\n"; }
else { echo "  ok     'Siap hadir' muncul untuk yang terverifikasi\n"; }
if (!str_contains($htmlAkses, 'belum ditetapkan panitia') && !str_contains($htmlAkses, 'Hari Pelaksanaan')) {
    echo "  ok     blok hari-H tidak muncul (config kosong)\n";
}

// Kartu terverifikasi TIDAK boleh menampilkan Total Rp.
$potongan = explode('PLD26INARC202609170001', $htmlAkses);
$kartuTerverifikasi = '';
foreach ($potongan as $bagian) {
    if (str_contains($bagian, 'Pembayaran Terverifikasi')) { $kartuTerverifikasi = $bagian; break; }
}
if ($kartuTerverifikasi !== '' && str_contains(substr($kartuTerverifikasi, 0, 900), 'Total Rp')) {
    $gagal++; echo "  GAGAL  kartu terverifikasi masih menampilkan 'Total Rp'\n";
} else {
    echo "  ok     kartu terverifikasi tidak menampilkan 'Total Rp'\n";
}

echo "\n" . ($gagal === 0 ? "SEMUA LULUS\n" : "{$gagal} PEMERIKSAAN GAGAL\n");
exit($gagal === 0 ? 0 : 1);
