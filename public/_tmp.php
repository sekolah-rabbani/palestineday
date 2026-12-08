<?php
/** Berkas sementara — dihapus setelah dipakai.

    PENTING: uji ini TIDAK boleh menulis baris apa pun ke database. Karena itu
    form-nya "dilumpuhkan" dari dalam bingkai sebelum tombolnya diklik:
    form.submit dipasang ulang jadi sekadar penanda, dan peristiwa submit
    ditahan di fase capture. Jadi walau SweetAlert gagal dimuat dan jalur
    cadangan bekerja, yang terjadi hanya penanda `terkirim` menyala. */
$lebar  = (int) ($_GET['w'] ?? 360);
$tinggi = (int) ($_GET['h'] ?? 820);
$tujuan = $_GET['p'] ?? '/pld2026/pendaftaran/PLD26INARC202609210001?email=idlofizahir86@gmail.com';
?>
<!doctype html>
<html><head><meta charset="utf-8"><title>tmp</title>
<style>
  body{margin:0;background:#333}
  iframe{border:0;display:block;position:absolute;left:0;top:0}
  #rep{position:absolute;left:0;top:0;z-index:9;background:#000;color:#0f0;
       font:11px/1.5 monospace;white-space:pre;padding:6px;width:740px}
</style></head>
<body>
<iframe id="f" src="<?= htmlspecialchars($tujuan) ?>" width="<?= $lebar ?>" height="<?= $tinggi ?>"></iframe>
<pre id="rep">menunggu…</pre>
<script>
  var f = document.getElementById('f'), rep = document.getElementById('rep');
  var baris = [];

  function tungguSampai(uji, batasMs, lanjut) {
    var mulai = performance.now();
    (function cek() {
      var hasil;
      try { hasil = uji(); } catch (e) { hasil = null; }
      if (hasil) return lanjut(hasil);
      if (performance.now() - mulai > batasMs) return lanjut(null);
      requestAnimationFrame(cek);
    })();
  }

  f.addEventListener('load', function () {
   try {
    var w = f.contentWindow, d = f.contentDocument;
    d.documentElement.style.scrollBehavior = 'auto';

    // --- lumpuhkan form: jangan sampai ada POST sungguhan ---
    var terkirim = false;
    var form = d.getElementById('form-konfirmasi-transfer');
    if (!form) { rep.textContent = 'form konfirmasi TIDAK ADA di halaman'; return; }
    form.submit = function () { terkirim = true; };
    d.addEventListener('submit', function (e) { e.preventDefault(); }, true);

    baris.push('typeof Swal   : ' + (typeof w.Swal));

    // --- munculkan bilah sticky dulu ---
    w.scrollTo(0, 300);
    tungguSampai(function () {
      var b = d.querySelector('.pld-sticky');
      return b && b.getAttribute('data-muncul') === '1';
    }, 5000, function () {
      baris.push('bilah sticky  : ' + (d.querySelector('.pld-sticky').getAttribute('data-muncul') === '1' ? 'muncul' : 'TIDAK MUNCUL'));

      // --- klik tombol "Saya sudah transfer" ---
      form.querySelector('button[type="submit"]').click();

      tungguSampai(function () { return d.querySelector('.swal2-popup'); }, 5000, function (popup) {
        if (!popup) {
          baris.push('dialog Swal   : TIDAK MUNCUL');
          baris.push('terkirim?     : ' + terkirim + (terkirim ? '  (jalur cadangan bekerja)' : '  (TOMBOL MATI — BAHAYA)'));
          return rep.textContent = baris.join('\n');
        }

        var judul = d.querySelector('.swal2-title');
        var isi   = d.querySelector('.swal2-html-container');
        baris.push('dialog Swal   : MUNCUL');
        baris.push('  judul       : ' + (judul ? judul.textContent.trim() : '-'));
        baris.push('  isi         : ' + (isi ? isi.textContent.replace(/\s+/g, ' ').trim() : '-'));
        baris.push('  tombol      : ya="' + d.querySelector('.swal2-confirm').textContent.trim() +
                   '"  batal="' + d.querySelector('.swal2-cancel').textContent.trim() + '"');
        baris.push('  fokus       : ' + (d.activeElement ? d.activeElement.className : '-'));
        baris.push('  terkirim sebelum jawab: ' + terkirim);

        // --- tekan "Ya, sudah transfer" ---
        if (<?= isset($_GET['henti']) ? 'true' : 'false' ?>) {
          // Animasi SweetAlert tidak maju di virtual-time Chrome, jadi popup
          // bisa terpotret dalam keadaan 0%. Dimatikan HANYA di sini, di
          // dalam bingkai, supaya yang terpotret keadaan akhirnya.
          var pop = d.querySelector('.swal2-popup');
          var n = 0, log = [];
          (function lagi() {
            var cs = getComputedStyle(pop);
            log.push('b' + n + ': op=' + cs.opacity +
                     ' show=' + pop.classList.contains('swal2-show') +
                     ' inline="' + (pop.getAttribute('style') || '') + '"');
            if (cs.opacity === '1' || ++n > 6) {
              baris.push('  jejak bingkai :');
              log.forEach(function (l) { baris.push('    ' + l); });
              rep.textContent = baris.join('\n');
              return;
            }
            requestAnimationFrame(lagi);
          })();
        }
        d.querySelector('.swal2-confirm').click();
        tungguSampai(function () { return terkirim; }, 5000, function (ok) {
          baris.push('setelah "Ya"  : terkirim=' + terkirim + (ok ? '  (benar)' : '  (TIDAK terkirim — BAHAYA)'));
          rep.textContent = baris.join('\n');
        });
      });
    });
   } catch (err) {
     baris.push('GALAT: ' + err.message);
     rep.textContent = baris.join('\n');
   }
  });
</script>
</body></html>
