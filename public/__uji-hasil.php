<?php
/*
|--------------------------------------------------------------------------
| Skrip sementara: penampung hasil ukur dari peramban
|--------------------------------------------------------------------------
| Headless Chrome tidak mengembalikan console.log ke stdout, dan --dump-dom
| hanya bekerja kalau halamannya selesai dimuat — sedangkan ukuran "kerangka"
| justru harus diambil sementara satu permintaan gambar masih menggantung.
| Karena itu hasilnya dikirim balik ke sini dan ditulis ke berkas.
|
| Bukan bagian aplikasi — boleh dihapus kapan saja.
*/

$isi = (string) ($_GET['d'] ?? '');
$isi = substr($isi, 0, 20000);

file_put_contents(__DIR__ . '/__uji-hasil.txt', $isi);

header('Content-Type: text/plain');
echo strlen($isi);
