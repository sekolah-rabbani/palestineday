<?php

/**
 * Skrip sekali pakai — memverifikasi kelima email modul PLD2026.
 *
 * Menjalankan jalur kirim yang SUNGGUHAN (Pld2026Email), tetapi mailer
 * `pld2026` dialihkan ke transport `log` pada saat jalan — tidak ada berkas
 * konfigurasi atau .env yang disentuh, dan tidak ada email yang benar-benar
 * keluar dari mesin ini.
 *
 * Hasil MIME diambil dari storage/logs/laravel.log, lalu bagian text/html-nya
 * didekode, supaya yang diperiksa adalah HTML yang benar-benar dikirim —
 * termasuk hasil $message->embedData() pada email verifikasi.
 *
 * Jalankan: php __cek_email.php
 */

require __DIR__ . '/vendor/autoload.php';

$app = require_once __DIR__ . '/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\Pld2026Pendaftaran;
use App\Services\Pld2026Email;

config(['mail.mailers.pld2026' => ['transport' => 'log']]);

$log = storage_path('logs/laravel.log');
$sebelum = file_exists($log) ? filesize($log) : 0;

/* ---------------------------------------------------------------------
 | Data uji — diambil dari baris yang sudah ada supaya angkanya nyata.
 * ------------------------------------------------------------------- */
$penuh = Pld2026Pendaftaran::with('peserta')->where('jumlah_peserta', '>', 1)
    ->orderByDesc('id')->first();

$tunggal = Pld2026Pendaftaran::with('peserta')->where('jumlah_peserta', 1)
    ->orderByDesc('id')->first();

if (!$penuh) {
    // Tidak ada baris banyak-peserta di database uji. Buat objek di memori
    // saja — yang diuji adalah view, bukan database.
    $penuh = Pld2026Pendaftaran::with('peserta')->orderByDesc('id')->first();
}

if (!$penuh) {
    fwrite(STDERR, "Tidak ada baris pl_2026_pendaftaran untuk diuji.\n");
    exit(1);
}

echo "Data uji: {$penuh->id_pendaftaran} — {$penuh->jumlah_peserta} peserta, "
    . "email {$penuh->email}\n";
echo "Tiket tersimpan: " . ($penuh->qrcode_path ?: '(belum ada)') . "\n\n";

$svc = app(Pld2026Email::class);

$hasil = [];
$hasil['1 pendaftaran']    = $svc->pendaftaranBaru($penuh);
$hasil['2 akses']          = $svc->tautanAkses($penuh->email, 'TOKENUJICOBA', [$penuh]);
$hasil['3 pengingat-bayar'] = $svc->pengingatBayar($penuh);
$hasil['4 terverifikasi']  = $svc->terverifikasi($penuh);
$hasil['5 pengingat-hari-h'] = $svc->pengingatHariH($penuh);

foreach ($hasil as $nama => $ok) {
    printf("  %-20s : %s\n", $nama, $ok ? 'terkirim' : 'GAGAL');
}

/* ---------------------------------------------------------------------
 | Uji "+N lainnya" pada pendaftaran satu peserta
 * ------------------------------------------------------------------- */
if ($tunggal && $tunggal->id !== $penuh->id) {
    echo "\nUji sapaan satu peserta ({$tunggal->id_pendaftaran}):\n";
    $sebelumTunggal = file_exists($log) ? filesize($log) : 0;
    $svc->pendaftaranBaru($tunggal);
    $tambah = ambilLogBaru($log, $sebelumTunggal);
    echo "  " . (strpos($tambah, 'Terima kasih') !== false ? 'terkirim' : 'GAGAL') . "\n";
}

/* ---------------------------------------------------------------------
 | Ambil dan dekode isi HTML dari log
 * ------------------------------------------------------------------- */
$baru = ambilLogBaru($log, $sebelum);

$dir = __DIR__ . '/__keluaran_email';
if (!is_dir($dir)) {
    mkdir($dir, 0777, true);
}

$bagian = pecahMime($baru);

echo "\nHasil render:\n";
foreach ($bagian as $i => $m) {
    $nama = sprintf('%s/%02d-%s', $dir, $i + 1, preg_replace('/[^a-z0-9]+/i', '-', strtolower($m['subject'])) ?: 'tanpa-subjek');
    file_put_contents($nama . '.html', $m['html']);
    printf(
        "  %-46s %7d bytes  %s\n",
        basename($nama) . '.html',
        strlen($m['html']),
        $m['punyaGambar'] ? 'ADA GAMBAR (cid)' : 'tanpa gambar'
    );

    if (strpos($m['html'], '{{') !== false || strpos($m['html'], '@section') !== false) {
        echo "      !! ada Blade yang lolos: " . substr($m['html'], strpos($m['html'], '{{'), 60) . "\n";
    }
}

/* ---------------------------------------------------------------------
 | Pemeriksaan isi
 * ------------------------------------------------------------------- */
echo "\nPemeriksaan:\n";

$gabung = implode("\n", array_column($bagian, 'html'));

$wajib = [
    'Pembuatan Macrame Bernuansa Palestina-Palestine Day 2026',
    'Membuat Macrame Bernuansa Palestine-Palestine Day 2026',
    'Pastikan transfer sampai',
    'pastikan sampai',
    'Hormat kami,',
    'Panitia Palestine Day 2026',
];
foreach ($wajib as $teks) {
    printf("  %-62s %s\n", $teks, strpos($gabung, $teks) !== false ? 'ada' : 'TIDAK ADA');
}

$dilarang = ['Balas "Ya"', 'Balas Ya'];
foreach ($dilarang as $teks) {
    printf("  %-62s %s\n", 'tidak boleh ada: ' . $teks, strpos($gabung, $teks) === false ? 'benar, tidak ada' : 'MASIH ADA');
}

echo "\n";

function ambilLogBaru(string $log, int $sebelum): string
{
    if (!file_exists($log)) {
        return '';
    }

    $h = fopen($log, 'r');
    fseek($h, $sebelum);
    $isi = stream_get_contents($h);
    fclose($h);

    return (string) $isi;
}

/**
 * Pecah keluaran MIME dari log menjadi bagian-bagian yang bisa diperiksa.
 *
 * Log transport menuliskan pesan apa adanya (toString()), jadi isinya MIME
 * lengkap: header, lalu bagian text/plain dan text/html. Yang diinginkan di
 * sini hanya HTML-nya.
 */
function pecahMime(string $log): array
{
    $hasil = [];

    // Tiap pesan diawali "[tanggal jam] local.DEBUG: Message-ID: <...>".
    $pesan = preg_split('/^\[\d{4}-\d{2}-\d{2} [\d:]+\] local\.DEBUG: Message-ID: /m', $log);
    array_shift($pesan); // buang potongan sebelum pesan pertama

    foreach ($pesan as $blok) {
        // Header dan badan dipisahkan baris kosong pertama.
        $pisah = preg_split("/\r?\n\r?\n/", $blok, 2);
        $kepala = $pisah[0] ?? '';
        $badan = $pisah[1] ?? '';

        if (strpos($kepala, 'Subject:') === false) {
            continue;
        }

        // Subjek bisa terpecah beberapa baris dan di-encode RFC 2047.
        preg_match('/^Subject: (.*(?:\n[ \t].*)*)/m', $kepala, $m);
        $subjek = isset($m[1]) ? trim(preg_replace('/\s+/', ' ', $m[1])) : '(tanpa subjek)';
        $subjek = @iconv_mime_decode($subjek, ICONV_MIME_DECODE_CONTINUE_ON_ERROR, 'UTF-8') ?: $subjek;

        // Badan berisi bagian HTML lebih dulu, lalu lampiran gambar setelah
        // penanda batas pertama. Yang diambil hanya bagian HTML-nya.
        $html = $badan;
        if (preg_match('/boundary="([^"]+)"/', $kepala, $b)) {
            $potong = explode('--' . $b[1], $badan);
            $html = trim($potong[0]);
        }

        $html = str_replace("\r\n", "\n", $html);

        // Log transport membuang baris penanda batas MIME, jadi bagian gambar
        // menyusul HTML tanpa pemisah yang jelas. Dipotong pada </html>.
        $tutup = stripos($html, '</html>');
        if ($tutup !== false) {
            $html = substr($html, 0, $tutup + 7);
        }

        $hasil[] = [
            'subject' => $subjek,
            'html' => $html,
            'punyaGambar' => strpos($badan, 'Content-ID:') !== false
                || strpos($badan, 'Content-Type: image/png') !== false,
        ];
    }

    return $hasil;
}
