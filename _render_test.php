<?php
require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Http\Kernel::class);
$request = Illuminate\Http\Request::create('/pld2026', 'GET');
$response = $kernel->handle($request);
$body = $response->getContent();
echo "HTTP: ".$response->getStatusCode()."\n";
echo "BYTES: ".strlen($body)."\n";
$masalah = [];
foreach (['Palestine Day 2026','Merajut Asa untuk Palestina','Rekor MURI','Kit Macrame','Bantuan CS','Cek Pendaftaran','logo_all.png','swatch','faq-item','Daftar Rp'] as $c) {
    if (strpos($body,$c)===false) $masalah[]=$c;
}
echo $masalah ? "HILANG: ".implode(', ',$masalah)."\n" : "SEMUA PENANDA ADA\n";
file_put_contents('_render_out.html', $body);
