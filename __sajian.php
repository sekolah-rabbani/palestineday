<?php

/**
 * Router uji (SEMENTARA — hapus sesudah dipakai).
 *
 * Menyajikan aplikasi dengan dua suntikan:
 *
 *   1. Sesi panitia dipalsukan. Halaman OTS dijaga middleware
 *      `pld2026.panitia`, dan menguji gerbang "Lanjutkan" lewat jalur masuk
 *      sungguhan berarti harus tahu kata sandi panitia.
 *
 *   2. Skrip penggerak (__penggerak.js) disisipkan ke setiap halaman yang
 *      memuat #form-ots, supaya peramban headless bisa menekan tombolnya
 *      sendiri dan melaporkan hasilnya lewat DOM.
 *
 * Dipakai begini:
 *
 *     php -S localhost:8877 __sajian.php
 */

$jalur = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);

// Berkas sungguhan di public/ dilayani apa adanya oleh server bawaan PHP.
if ($jalur !== '/' && is_file(__DIR__ . '/public' . $jalur)) {
    return false;
}

// Autoloader dimuat lebih dulu: di jalur sungguhan ia di-require oleh
// public/index.php, sedangkan router ini menggantikan berkas itu.
require __DIR__ . '/vendor/autoload.php';

$app = require __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Http\Kernel::class);

$request = Illuminate\Http\Request::capture();

$app->instance('request', $request);
Illuminate\Support\Facades\Facade::clearResolvedInstance('request');
$kernel->bootstrap();

// --- Suntikan panitia -------------------------------------------------
$idPanitia = Illuminate\Support\Facades\DB::connection('mysql_secondary')
    ->table('user_roles')
    ->whereIn('role_id', [1, 14])
    ->value('user_id');

$panitia = $idPanitia ? App\Models\Pld2026Panitia::find($idPanitia) : null;

if (! $panitia || ! $panitia->bolehMasukPld2026()) {
    http_response_code(500);
    echo 'PANITIA UJI TIDAK DITEMUKAN (id=' . var_export($idPanitia, true) . ')';
    exit;
}

Illuminate\Support\Facades\Auth::guard('panitia')->setUser($panitia);

// --- Suntikan skrip penggerak ----------------------------------------
$penggerak = __DIR__ . '/__penggerak.js';

ob_start(function ($isi) use ($penggerak) {
    if (strpos($isi, 'id="form-ots"') === false || ! is_file($penggerak)) {
        return $isi;
    }

    // Penanda supaya mudah dicek dari luar bahwa suntikannya benar-benar masuk.
    $tag = '<script id="penggerak-uji">'
        . file_get_contents($penggerak)
        . '</script>';

    return str_replace('</body>', $tag . '</body>', $isi);
});

$response = $kernel->handle($request);
$response->send();
