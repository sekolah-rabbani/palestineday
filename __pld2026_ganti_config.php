<?php
/**
 * Skrip sekali pakai: ganti config('pld2026.X') menjadi Pld2026Pengaturan::ambil('X').
 * Hapus berkas ini setelah dijalankan.
 */

$kunci = [
    'biaya_pendaftaran', 'maks_peserta', 'batas_pendaftaran', 'wilayah',
    'kode_unik_max', 'donasi_cepat', 'target_peserta_muri', 'wa_panitia',
    'alamat_sekretariat', 'instagram', 'qris_asset', 'merchandise_url',
    'akses_expired_days', 'statistik_cache_detik', 'barcode_prefix', 'hari_h',
];

$berkas = [
    'app/Services/Pld2026KodeUnik.php',
    'app/Services/Pld2026QrCode.php',
    'app/Services/Pld2026Statistik.php',
    'app/Http/View/Composers/Pld2026FaqComposer.php',
    'app/Http/Controllers/Pld2026Controller.php',
    'app/Http/Controllers/Pld2026PendaftaranController.php',
    'app/Models/Pld2026Akses.php',
    'resources/views/pld2026/akses.blade.php',
    'resources/views/pld2026/akses_kedaluwarsa.blade.php',
    'resources/views/pld2026/histori.blade.php',
    'resources/views/pld2026/layout.blade.php',
    'resources/views/pld2026/pembayaran.blade.php',
    'resources/views/pld2026/emails/akses.blade.php',
];

$pola = "/config\(\s*'pld2026\.([a-z_]+)'\s*(?:,\s*([^()]*?))?\s*\)/";

foreach ($berkas as $rel) {
    $path = __DIR__ . '/' . $rel;

    if (! is_file($path)) {
        echo "LEWAT  $rel (tidak ada)\n";
        continue;
    }

    $isi = file_get_contents($path);
    $asli = $isi;
    $jumlah = 0;
    $adaImpor = strpos($isi, 'use App\\Services\\Pld2026Pengaturan;') !== false;
    $diServices = strpos($isi, 'namespace App\\Services;') !== false;

    $isi = preg_replace_callback($pola, function ($m) use ($kunci, $rel, $diServices, &$jumlah) {
        if (! in_array($m[1], $kunci, true)) {
            return $m[0]; // di luar daftar — biarkan apa adanya
        }

        $jumlah++;

        $depan = ($diServices || strpos($rel, '.blade.php') !== false)
            ? (strpos($rel, '.blade.php') !== false ? '\\App\\Services\\Pld2026Pengaturan' : 'Pld2026Pengaturan')
            : 'Pld2026Pengaturan';

        $arg = isset($m[2]) && trim($m[2]) !== '' ? ', ' . trim($m[2]) : '';

        return $depan . '::ambil(' . "'" . $m[1] . "'" . $arg . ')';
    }, $isi);

    if ($isi !== $asli) {
        file_put_contents($path, $isi);
        echo "OK     $rel — $jumlah penggantian\n";
    } else {
        echo "TETAP  $rel\n";
    }
}
