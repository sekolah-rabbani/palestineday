<?php
/**
 * Berkas sementara — dihapus setelah dipakai.
 * Merender halaman pembayaran lewat kernel Laravel di dalam proses yang sama,
 * lalu menempelkan skrip pengukur sebelum </body>. Tidak mengubah apa pun.
 */

require __DIR__ . '/../vendor/autoload.php';

$app = require __DIR__ . '/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$id    = $_GET['id'] ?? 'PLD26INARC202609210001';
$email = $_GET['email'] ?? 'idlofizahir86@gmail.com';

$kernel  = $app->make(Illuminate\Contracts\Http\Kernel::class);
$respon  = $kernel->handle(
    Illuminate\Http\Request::create("/pld2026/pendaftaran/{$id}/{$email}", 'GET')
);

$html = $respon->getContent();

$skrip = <<<'JS'
<script>
window.addEventListener('load', function () {
  var w = window.innerWidth;
  var d = document.documentElement;
  var baris = [];

  baris.push('innerWidth=' + w + '  scrollWidth=' + d.scrollWidth +
             '  clientWidth=' + d.clientWidth +
             (d.scrollWidth > d.clientWidth ? '  <<< MELUAP' : '  (pas)'));

  var keluar = [];
  document.querySelectorAll('*').forEach(function (el) {
    var r = el.getBoundingClientRect();
    if (r.right > w + 0.5 || r.left < -0.5) {
      keluar.push({ el: el, w: Math.round(r.width),
                    kiri: Math.round(r.left), kanan: Math.round(r.right) });
    }
  });

  var pelaku = keluar.filter(function (e) {
    return !keluar.some(function (o) {
      return o !== e && o.w > e.w && o.kanan >= e.kanan - 0.5 && o.kiri <= e.kiri + 0.5;
    });
  });

  baris.push('melewati layar: ' + keluar.length + '   pelaku terluar: ' + pelaku.length);
  pelaku.slice(0, 6).forEach(function (e) {
    var el = e.el;
    var nama = el.tagName.toLowerCase()
      + (el.id ? '#' + el.id : '')
      + (el.className && el.className.toString
          ? '.' + el.className.toString().trim().split(/\s+/).join('.') : '');
    baris.push('  ' + nama.slice(0, 60));
    baris.push('      kiri=' + e.kiri + ' kanan=' + e.kanan + ' lebar=' + e.w);
  });

  baris.push('');
  baris.push('--- kotak (kiri..kanan, lebar) ---');
  ['.pld-page', '.pld-tiket-rail', '.pld-tiket', '.pld-tiket .kepala',
   '.pld-tiket .sobek', '.pld-tiket .isi', '.pld-tiket .isi .baris',
   '.pld-kartu', '.pld-steps'].forEach(function (sel) {
    var el = document.querySelector(sel);
    if (!el) { baris.push(sel + ' = TIDAK ADA'); return; }
    var r = el.getBoundingClientRect();
    var cs = getComputedStyle(el);
    baris.push(sel.padEnd(26) + Math.round(r.left) + '..' + Math.round(r.right) +
               '  w=' + Math.round(r.width) + '  pad=' + cs.paddingLeft + '/' + cs.paddingRight +
               '  mb=' + cs.marginBottom);
  });

  var kotak = document.createElement('div');
  kotak.style.cssText = 'position:fixed;left:0;top:0;right:0;z-index:99999;'
    + 'background:#000;color:#0f0;font:11px/1.45 monospace;white-space:pre;'
    + 'padding:6px;max-height:100%;overflow:auto';
  kotak.textContent = baris.join('\n');
  document.body.appendChild(kotak);

  var garis = document.createElement('div');
  garis.style.cssText = 'position:fixed;top:0;bottom:0;width:2px;background:red;'
    + 'left:' + (w - 1) + 'px;z-index:99998';
  document.body.appendChild(garis);
});
</script>
JS;

// Mode "bersih": tanpa overlay, dan min-height:100vh dinetralkan supaya
// tangkapan layar setinggi halaman tidak menyisakan ruang kosong palsu.
if (isset($_GET['bersih'])) {
    $bersih = '<style>.main-container{min-height:auto!important}'
            . 'html,body{overflow:visible!important}</style>';
    echo str_replace('</body>', $bersih . '</body>', $html);
    exit;
}

echo str_replace('</body>', $skrip . '</body>', $html);
