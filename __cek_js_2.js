
/* Menu header. Ditulis inline dan tanpa dependensi supaya tetap bekerja di
   halaman mana pun yang memakai layout ini, termasuk saat halaman lain gagal
   memuat skripnya sendiri. */
(function () {
  'use strict';

  var tombol = document.querySelector('.tombol-menu');
  var menu = document.querySelector('.dropdown-menu');
  if (!tombol || !menu) return;

  function tutup() {
    menu.classList.remove('tampil');
    tombol.setAttribute('aria-expanded', 'false');
  }

  tombol.addEventListener('click', function (e) {
    e.stopPropagation();
    var terbuka = menu.classList.toggle('tampil');
    tombol.setAttribute('aria-expanded', terbuka ? 'true' : 'false');
  });

  menu.addEventListener('click', function (e) {
    if (e.target.closest('a')) tutup();
  });

  document.addEventListener('click', function (e) {
    if (!e.target.closest('.menu-wrapper')) tutup();
  });

  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') tutup();
  });
})();
