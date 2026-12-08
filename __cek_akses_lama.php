<?php

/**
 * Skrip sekali pakai — membandingkan email nomor 2 sebelum dan sesudah
 * dipindahkan ke kerangka bersama.
 *
 * Versi lama disalin dari riwayat sesi (berkasnya belum pernah masuk git),
 * dirender dengan data yang sama persis, lalu teks yang terbaca di kedua
 * versi dibandingkan. Bedanya harus NOL — email itu sudah bekerja, dan
 * pemindahan ke kerangka tidak boleh menghilangkan apa pun darinya.
 *
 * Berkas view sementara dihapus lagi di akhir skrip ini.
 */

require __DIR__ . '/vendor/autoload.php';

$app = require_once __DIR__ . '/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\Pld2026Pendaftaran;

$lama = '/tmp/__akses_lama.blade.php';

if (!file_exists($lama)) {
    fwrite(STDERR, "Berkas versi lama tidak ada: $lama\n");
    exit(1);
}

$tujuan = __DIR__ . '/resources/views/pld2026/emails/__uji_lama.blade.php';
copy($lama, $tujuan);

// Kembalikan seperti semula walau skripnya berhenti di tengah jalan.
register_shutdown_function(function () use ($tujuan) {
    if (file_exists($tujuan)) {
        unlink($tujuan);
    }
});

/* Data uji — sengaja dua pendaftaran supaya cabang "lebih dari satu nomor"
   ikut terpakai. */
$milik = Pld2026Pendaftaran::orderByDesc('id')->limit(2)->get(['id_pendaftaran']);

$email = 'contoh@rabbani.sch.id';
$token = 'TOKENUJICOBA123';

$daftarId = $milik->map(function ($row) use ($email) {
    return [
        'id' => $row->id_pendaftaran,
        'tautan' => route('pld2026.pendaftaran.pembayaran', [
            'idPendaftaran' => $row->id_pendaftaran,
            'email' => $email,
        ]),
    ];
})->values()->all();

$data = [
    'email' => $email,
    'tautan' => route('pld2026.akses', $token),
    'berlakuHari' => 30,
    'daftarId' => $daftarId,
    // Versi lama tidak memakai keduanya, versi baru (lewat kerangka) perlu.
    'waPanitia' => '6285117795472',
    'nomorPanitia' => '085117795472',
];

$htmlLama = view('pld2026.emails.__uji_lama', $data)->render();
$htmlBaru = view('pld2026.emails.akses', $data)->render();

/* ---------------------------------------------------------------------
 | 1. Teks yang terbaca
 * ------------------------------------------------------------------- */
$teksLama = teksTerbaca($htmlLama);
$teksBaru = teksTerbaca($htmlBaru);

echo "Teks terbaca — lama: " . strlen($teksLama) . " byte, baru: " . strlen($teksBaru) . " byte\n";

if ($teksLama === $teksBaru) {
    echo "IDENTIK: teks kedua versi sama persis.\n";
} else {
    // Ditampilkan per kata, bukan per baris: teksnya sudah dirapikan jadi
    // satu paragraf panjang, dan diff per baris hanya akan menyalin
    // seluruhnya.
    $kataLama = explode(' ', $teksLama);
    $kataBaru = explode(' ', $teksBaru);

    echo "BERBEDA — kata yang tidak ada di versi baru:\n";
    $hilang = array_diff($kataLama, $kataBaru);
    echo '  ' . (empty($hilang) ? '(tidak ada)' : implode(' | ', array_slice($hilang, 0, 40))) . "\n";

    echo "Kata yang baru muncul di versi baru:\n";
    $tambah = array_diff($kataBaru, $kataLama);
    echo '  ' . (empty($tambah) ? '(tidak ada)' : implode(' | ', array_slice($tambah, 0, 40))) . "\n";

    echo "\nKonteks 'WhatsApp' pada kedua versi:\n";
    foreach (['lama' => $teksLama, 'baru' => $teksBaru] as $versi => $teks) {
        if (preg_match('/.{60}WhatsApp.{60}/u', $teks, $m)) {
            echo '  ' . $versi . ': …' . $m[0] . "…\n";
        }
    }
}

/* ---------------------------------------------------------------------
 | 2. Aturan CSS di <style> — kerangka harus memuat semuanya
 * ------------------------------------------------------------------- */
$kelasLama = kelasCss($htmlLama);
$kelasBaru = kelasCss($htmlBaru);

echo "\nKelas CSS penyesuaian layar sempit:\n";
echo "  lama : " . implode(', ', $kelasLama) . "\n";
echo "  baru : " . implode(', ', $kelasBaru) . "\n";

$hilang = array_diff($kelasLama, $kelasBaru);
echo "  hilang di versi baru: " . (empty($hilang) ? 'tidak ada' : implode(', ', $hilang)) . "\n";

/* ---------------------------------------------------------------------
 | 3. Tautan
 * ------------------------------------------------------------------- */
preg_match_all('/href="([^"]+)"/', $htmlLama, $mLama);
preg_match_all('/href="([^"]+)"/', $htmlBaru, $mBaru);

$tautanLama = array_values(array_unique($mLama[1]));
$tautanBaru = array_values(array_unique($mBaru[1]));

sort($tautanLama);
sort($tautanBaru);

echo "\nTautan:\n";
echo "  lama : " . count($tautanLama) . " unik\n";
echo "  baru : " . count($tautanBaru) . " unik\n";

$tautanHilang = array_values(array_diff($tautanLama, $tautanBaru));
echo "  hilang di versi baru: " . (empty($tautanHilang) ? 'tidak ada' : implode(', ', $tautanHilang)) . "\n";

$tautanBaruSaja = array_values(array_diff($tautanBaru, $tautanLama));
echo "  baru muncul: " . (empty($tautanBaruSaja) ? 'tidak ada' : implode(', ', $tautanBaruSaja)) . "\n";

/**
 * Buang seluruh tag dan rapikan spasi, supaya yang dibandingkan hanya kata
 * yang benar-benar dibaca penerima — bukan perbedaan indentasi.
 */
function teksTerbaca(string $html): string
{
    $html = preg_replace('/<(script|style)\b.*?<\/\1>/is', ' ', $html);
    $html = preg_replace('/<!--.*?-->/s', ' ', $html);
    $html = preg_replace('/<div style="display:none.*?<\/div>/is', ' ', $html);

    // Spasi antar-tag supaya kata tidak menempel ("KabupatenBandung").
    $html = preg_replace('/<[^>]*>/', ' ', $html);
    $html = html_entity_decode($html, ENT_QUOTES | ENT_HTML5, 'UTF-8');
    $html = preg_replace('/\s+/u', ' ', $html);

    return trim($html);
}

/**
 * Nama kelas yang punya aturan di blok @media.
 */
function kelasCss(string $html): array
{
    if (!preg_match('/@media[^{]*\{(.*?)\n\s*\}\s*<\/style>/s', $html, $m)) {
        return [];
    }

    preg_match_all('/\.([a-z0-9_-]+)\s*\{/i', $m[1], $km);

    $kelas = array_values(array_unique($km[1]));
    sort($kelas);

    return $kelas;
}
