<?php
/*
|--------------------------------------------------------------------------
| Skrip sementara: apakah kelas .siap benar-benar terpasang
|--------------------------------------------------------------------------
| Memuat halaman pembayaran apa adanya (gambar tiketnya sudah diarahkan ke
| berkas lokal) lalu melaporkan, setelah halaman tenang, apakah kerangkanya
| berhenti berdenyut dan keterangannya menghilang.
|
| Bukan bagian aplikasi — boleh dihapus kapan saja.
*/
?>
<!doctype html>
<html><head><meta charset="utf-8"><title>cek siap</title></head>
<body>
<iframe id="f" src="/__cek-siap.html" style="width:390px;height:900px;border:0"></iframe>
<script>
var langkah = 0;
var laporan = {};

var jam = setInterval(function () {
  langkah++;

  var d = document.getElementById('f').contentDocument;

  if (langkah === 1) {
    laporan.swal = (d.defaultView.Swal ? 'ADA' : 'TIDAK ADA');
  }

  if (langkah < 8) return;   // 8 x 700 ms — beri waktu gambar dan skrip selesai

  clearInterval(jam);

  var img = d.querySelector('.tiket-gambar');
  var bingkai = d.querySelector('.bingkai-tiket');
  var muat = d.querySelector('.tiket-muat');
  var w = d.defaultView;

  laporan.kelasImg = img ? img.className : '(tidak ada)';
  laporan.kelasBingkai = bingkai ? bingkai.className : '(tidak ada)';
  laporan.natural = img ? img.naturalWidth + 'x' + img.naturalHeight : '-';
  laporan.opacityMuat = muat ? w.getComputedStyle(muat).opacity : '-';
  laporan.animasi = img ? w.getComputedStyle(img).animationName : '-';

  var t = Object.keys(laporan).map(function (k) { return k + ' = ' + laporan[k]; }).join('\n');
  document.title = 'hasil';
  fetch('/__uji-hasil.php?d=' + encodeURIComponent('CEK SIAP\n' + t));
}, 700);
</script>
</body></html>
