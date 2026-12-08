<?php
/*
|--------------------------------------------------------------------------
| Skrip sementara: endpoint lambat untuk mengukur keadaan "sedang memuat"
|--------------------------------------------------------------------------
| Menahan permintaan selama 30 detik sebelum mengirim tiket, supaya kerangka
| pemuatan (skeleton) bisa diukur dalam keadaan gambar belum tiba.
| Bukan bagian aplikasi — boleh dihapus kapan saja.
*/

set_time_limit(0);
sleep(30);

$berkas = __DIR__ . '/__uji-tiket.png';

if (! is_file($berkas)) {
    http_response_code(404);
    exit;
}

header('Content-Type: image/png');
header('Content-Length: ' . filesize($berkas));
header('Cache-Control: no-store');
readfile($berkas);
