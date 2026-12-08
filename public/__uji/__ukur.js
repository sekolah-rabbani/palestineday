(function () {
  var sudah = false;

  function ukur() {
    if (sudah) { return; }
    sudah = true;

    var root = document.documentElement;
    var lebar = window.innerWidth;
    var meluap = [];
    var semua = document.querySelectorAll('*');

    for (var i = 0; i < semua.length; i++) {
      var r = semua[i].getBoundingClientRect();
      if (r.width > lebar + 1) {
        meluap.push(semua[i].tagName.toLowerCase()
          + (semua[i].className ? '.' + String(semua[i].className).split(' ')[0] : '')
          + '(' + Math.round(r.width) + ')');
      }
    }

    try {
      parent.catat({
        judul: document.title,
        lebar: lebar,
        isi: root.scrollWidth,
        tinggi: root.scrollHeight,
        meluap: meluap
      });
    } catch (e) { /* dibuka langsung, bukan di dalam bingkai */ }
  }

  document.addEventListener('DOMContentLoaded', ukur);
  window.addEventListener('load', ukur);
  setTimeout(ukur, 3000);
})();
