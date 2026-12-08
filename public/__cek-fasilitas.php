<?php
/*
|--------------------------------------------------------------------------
| HALAMAN DIAGNOSIS SEMENTARA — hapus setelah selesai
|--------------------------------------------------------------------------
| Dibuka di ponsel yang bermasalah. Halaman ini menjawab satu pertanyaan:
| di ponsel itu, gambar kartu fasilitas gagal di tahap mana?
|
|   A. Dukungan WebP      — kalau "TIDAK didukung", <source> seharusnya
|                            dilewati dan PNG yang dipakai.
|   B. Berkas mentah      — ketiga WebP dimuat langsung sebagai <img>.
|                            Kalau ada yang gagal di sini, berkasnya yang
|                            bermasalah, bukan tata letaknya.
|   C. Kartu asli         — diukur di dalam halaman /pld2026 yang asli,
|                            lewat iframe, pada lebar ponsel.
|
| Kirimkan tangkapan layar hasilnya.
*/
?>
<!doctype html>
<html lang="id"><head><meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Diagnosis fasilitas</title>
<style>
  body{margin:0;padding:12px;background:#111;color:#0f0;
       font:13px/1.55 ui-monospace,Menlo,Consolas,monospace}
  h2{font-size:14px;color:#ff0;margin:18px 0 6px;border-bottom:1px solid #444;padding-bottom:3px}
  pre{margin:0;white-space:pre-wrap;word-break:break-all}
  .gagal{color:#f66} .ok{color:#0f0}
  .baris{display:flex;gap:6px;margin:6px 0}
  .kotak{width:72px;height:72px;background:#eee;border-radius:8px;
         display:flex;align-items:center;justify-content:center;font-size:9px;color:#333}
  .kotak img{max-width:100%;max-height:100%}
  iframe{width:100%;height:520px;border:1px solid #444;background:#fff;margin-top:6px}
</style></head>
<body>

<h2>A. Peramban</h2>
<pre id="a">…</pre>

<h2>B. Berkas WebP mentah <span style="color:#888;font-weight:400">(tanpa lazy)</span></h2>
<div class="baris" id="mentah"></div>
<pre id="b">…</pre>

<h2>C. Di dalam halaman /pld2026 asli</h2>
<pre id="c">memuat…</pre>
<iframe id="f" src="/pld2026"></iframe>

<script>
var lap = function (id, html) { document.getElementById(id).innerHTML = html; };

/* ---------- A. peramban + dukungan WebP ---------- */
(function () {
  var c = document.createElement('canvas');
  c.width = c.height = 1;
  var d = c.toDataURL('image/webp');
  var webp = d.indexOf('data:image/webp') === 0;
  lap('a',
    'UA        : ' + navigator.userAgent + '\n' +
    'DPR       : ' + window.devicePixelRatio + '\n' +
    'layar     : ' + screen.width + 'x' + screen.height + '\n' +
    'viewport  : ' + window.innerWidth + 'x' + window.innerHeight + '\n' +
    'WebP      : ' + (webp
        ? '<span class="ok">didukung</span>'
        : '<span class="gagal">TIDAK didukung</span>'));
})();

/* ---------- B. ketiga WebP dimuat langsung ---------- */
(function () {
  var daftar = ['asset_all_kit', 'asset_snack_rev', 'asset_qr'];
  var wadah = document.getElementById('mentah');
  var hasil = [];
  var selesai = 0;

  daftar.forEach(function (n) {
    var kotak = document.createElement('div');
    kotak.className = 'kotak';
    var im = document.createElement('img');
    im.src = '/assets/images/pld2026/' + n + '.webp';
    kotak.appendChild(im);
    wadah.appendChild(kotak);

    im.onload = function () {
      hasil.push(n + '.webp  : <span class="ok">OK</span> ' + im.naturalWidth + 'x' + im.naturalHeight);
      lanjut();
    };
    im.onerror = function () {
      hasil.push(n + '.webp  : <span class="gagal">GAGAL DIMUAT</span>');
      lanjut();
    };
  });

  function lanjut() {
    if (++selesai < daftar.length) return;
    lap('b', hasil.join('\n'));
  }
})();

/* ---------- C. ukur di dalam halaman asli ---------- */
(function () {
  var f = document.getElementById('f');
  f.addEventListener('load', function () {
    var doc  = f.contentDocument;
    var grid = doc.querySelector('.fasilitas-grid');
    var imgs = [].slice.call(grid.querySelectorAll('img'));

    function lapor(catatan) {
      lap('c', catatan + '\n' + imgs.map(function (im, i) {
        var kotak = im.closest('.bingkai');
        var r     = kotak ? kotak.getBoundingClientRect() : null;
        var ri    = im.getBoundingClientRect();
        var cs    = f.contentWindow.getComputedStyle(im);
        return 'kartu' + i + ' ' + (im.currentSrc || im.src).split('/').pop() + '\n' +
          '   kotak=' + (r ? Math.round(r.width) + 'x' + Math.round(r.height) : '-') +
          '  img=' + Math.round(ri.width) + 'x' + Math.round(ri.height) +
          '  natural=' + im.naturalWidth + 'x' + im.naturalHeight +
          '  complete=' + im.complete + '\n' +
          '   display=' + cs.display + '  pad=' + cs.padding +
          '  fit=' + cs.objectFit + '  opacity=' + cs.opacity;
      }).join('\n'));
    }

    // gulir ke bagian fasilitas supaya lazy-load ikut terpicu
    doc.documentElement.style.scrollBehavior = 'auto';
    var y = grid.getBoundingClientRect().top + doc.documentElement.scrollTop - 30;
    f.contentWindow.scrollTo(0, y);

    var tunggu = 0;
    var iv = setInterval(function () {
      tunggu += 500;
      var semua = imgs.every(function (im) { return im.complete; });
      lapor('tunggu ' + tunggu + 'ms  semuaComplete=' + semua);
      if (semua || tunggu >= 8000) clearInterval(iv);
    }, 500);
    lapor('tunggu 0ms');
  });
})();
</script>
</body></html>
