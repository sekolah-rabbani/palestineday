<?php

/**
 * Skrip sekali pakai — uji penurunan mutu saat GD tidak tersedia.
 *
 * Dijalankan dengan fungsi gambar dimatikan:
 *
 *     php -d disable_functions=imagecreatetruecolor,imagepng,imagecreatefrompng __cek_gd.php
 *
 * Dua hal yang diperiksa, dan keduanya memang berbeda:
 *
 *   1. Berkas tiket MASIH ADA di disk (server tanpa GD, tapi tiketnya dibuat
 *      di mesin lain) — gambarnya harus tetap ikut terkirim.
 *   2. Berkas tiket TIDAK ADA dan tidak bisa dibuat — email tetap terkirim,
 *      berganti ke tautan unduh.
 *
 * Berkas tiket dipindahkan sementara oleh __cek_gd.sh, bukan oleh skrip ini.
 */

require __DIR__ . '/vendor/autoload.php';

$app = require_once __DIR__ . '/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\Pld2026Pendaftaran;
use App\Services\Pld2026Email;
use Illuminate\Support\Facades\Storage;

config(['mail.mailers.pld2026' => ['transport' => 'log']]);

$p = Pld2026Pendaftaran::with('peserta')
    ->where('jumlah_peserta', '>', 1)
    ->orderByDesc('id')
    ->first();

echo "Pendaftaran : {$p->id_pendaftaran}\n";
echo "qrcode_path : " . ($p->qrcode_path ?: '(kosong)') . "\n";
echo "Berkas ada  : " . (Storage::disk('public')->exists((string) $p->qrcode_path) ? 'ya' : 'TIDAK') . "\n";
echo "imagecreatetruecolor ada: " . (function_exists('imagecreatetruecolor') ? 'ya' : 'tidak') . "\n\n";

$log = storage_path('logs/laravel.log');
$sebelum = file_exists($log) ? filesize($log) : 0;

$ok = app(Pld2026Email::class)->terverifikasi($p);

$h = fopen($log, 'r');
fseek($h, $sebelum);
$baru = stream_get_contents($h);
fclose($h);

echo "terverifikasi() mengembalikan: " . ($ok ? 'true (terkirim)' : 'false (GAGAL)') . "\n";
echo "badan email memuat 'cid:'    : " . (strpos($baru, 'cid:') !== false ? 'ya — gambar disisipkan' : 'tidak') . "\n";
echo "badan email memuat gambar   : " . (strpos($baru, 'Content-Type: image/png') !== false ? 'ya' : 'tidak') . "\n";
echo "badan email memuat tombol unduh: " . (strpos($baru, 'Buka Kartu Tiket') !== false ? 'ya' : 'tidak') . "\n";
echo "badan email memuat teks tiket  : " . (strpos($baru, 'Kartu tiket kehadiran Anda') !== false ? 'ya' : 'tidak') . "\n";
