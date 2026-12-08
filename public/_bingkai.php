<?php
/**
 * Berkas sementara — dihapus setelah dipakai.
 * Menampilkan halaman di dalam iframe selebar yang diminta, supaya bisa
 * dilihat pada lebar ponsel sungguhan tanpa jendela Chrome (yang di Windows
 * tidak mau lebih sempit dari ~500px dan diam-diam merender 504px).
 */
$lebar  = (int) ($_GET['w'] ?? 390);
$tinggi = (int) ($_GET['h'] ?? 3400);
$tujuan = isset($_GET['p']) ? explode(',', $_GET['p']) : [
    '/pld2026/pendaftaran/PLD26-20260917-0001/idlofizahir86@gmail.com',
];
?>
<!doctype html>
<html>
<head><meta charset="utf-8"><title>bingkai</title>
<style>
  body{margin:0;background:#333;font:11px monospace;color:#fff}
  .kol{background:#fff;color:#000;margin:0}
  .kol b{display:block;background:#000;color:#0f0;padding:3px 6px;font-weight:400}
  iframe{border:0;display:block;background:#fff}
</style>
</head>
<body>
<?php foreach ($tujuan as $t): ?>
<div class="kol">
  <b><?= htmlspecialchars($t) ?></b>
  <iframe src="<?= htmlspecialchars($t) ?>" width="<?= $lebar ?>" height="<?= $tinggi ?>"></iframe>
</div>
<?php endforeach; ?>
<script>
  var BUKA  = /(^|&)buka=1(&|$)/.test(location.search);
  var MODAL = /(^|&)modal=1(&|$)/.test(location.search);

  document.querySelectorAll('iframe').forEach(function (f) {
    f.addEventListener('load', function () {
      var d = f.contentDocument, b = f.previousElementSibling;
      b.textContent = 'innerWidth=' + f.contentWindow.innerWidth +
        '  scrollWidth=' + d.documentElement.scrollWidth +
        (d.documentElement.scrollWidth > f.contentWindow.innerWidth ? '  <<< MELUAP' : '  (pas)') +
        '  —  ' + b.textContent;

      // Buka semua yang tertutup supaya isi tersembunyinya ikut terukur,
      // bukan cuma header akordeonnya.
      if (BUKA) {
        d.querySelectorAll('details').forEach(function (x) { x.open = true; });
        d.querySelectorAll('[aria-expanded]').forEach(function (x) {
          if (x.getAttribute('aria-expanded') === 'false') x.click();
        });
        d.querySelectorAll('.pld-acc-kepala, .pld-lipat-kepala, summary').forEach(function (x) {
          var t = x.closest('details');
          if (t) { t.open = true; } else { x.click(); }
        });
      }

      if (MODAL) {
        var tombol = d.getElementById('btn-buka-kendala');
        if (tombol) { tombol.click(); }
      }

      setTimeout(function () {
        b.textContent = 'AKHIR: innerWidth=' + f.contentWindow.innerWidth +
          '  scrollWidth=' + d.documentElement.scrollWidth +
          (d.documentElement.scrollWidth > f.contentWindow.innerWidth ? '  <<< MELUAP' : '  (pas)') +
          '  —  ' + b.textContent.replace(/^AKHIR: .*?—  /, '');
      }, 400);
    });
  });
</script>
</body>
</html>
