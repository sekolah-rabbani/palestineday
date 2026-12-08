<?php
require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$src  = file_get_contents(__DIR__.'/resources/views/pld2026/pembayaran.blade.php');
$html = app('blade.compiler')->compileString($src);

echo "compile           : OK (" . strlen($html) . " byte)\n";
echo "sisa @include     : " . (strpos($html, '@include') === false ? 'tidak ada' : 'MASIH ADA') . "\n";
echo "script src Swal   : " . (strpos($html, 'sweetalert2@11') !== false ? 'ada' : 'TIDAK ADA') . "\n";

// confirm() bawaan harus sudah hilang dari markup
echo "confirm(          : " . (preg_match('/\bconfirm\s*\(/', $html) ? 'MASIH ADA' : 'sudah tidak ada') . "\n";
echo "onsubmit=         : " . (strpos($html, 'onsubmit=') !== false ? 'MASIH ADA' : 'sudah tidak ada') . "\n";
echo "form id           : " . (strpos($html, 'id="form-konfirmasi-transfer"') !== false ? 'ada' : 'TIDAK ADA') . "\n";
echo "data-total        : " . (strpos($html, 'data-total=') !== false ? 'ada' : 'TIDAK ADA') . "\n";

// tag <script> berpasangan?
echo "script buka/tutup : " . substr_count($html, '<script') . "/" . substr_count($html, '</script>') . "\n";

// ekstrak JS terakhir untuk diperiksa node
if (preg_match_all('#<script(?![^>]*\bsrc=)[^>]*>(.*?)</script>#s', $html, $m)) {
    file_put_contents(__DIR__.'/_cek.js', end($m[1]));
    echo "JS diekstrak      : " . strlen(end($m[1])) . " byte\n";
}
