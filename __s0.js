
/* Modal FAQ — dipakai di setiap halaman. Ditulis tanpa dependensi dan tanpa
   syarat apa pun pada markup halaman, supaya tetap bekerja walau skrip lain
   gagal dimuat. */
(function () {
  'use strict';

  var modal = document.getElementById('modal-faq');
  var pembuka = document.getElementById('buka-faq');
  if (!modal || !pembuka) return;

  var tombolTutup = modal.querySelector('.modal-tutup');
  var fokusSebelumnya = null;

  function buka() {
    // Simpan fokus asal supaya bisa dikembalikan saat modal ditutup — pembaca
    // layar tidak terlempar ke awal halaman.
    fokusSebelumnya = document.activeElement;
    modal.hidden = false;
    document.body.classList.add('modal-terbuka');
    if (tombolTutup) tombolTutup.focus();
  }

  function tutup() {
    modal.hidden = true;
    document.body.classList.remove('modal-terbuka');
    if (fokusSebelumnya && typeof fokusSebelumnya.focus === 'function') {
      fokusSebelumnya.focus();
    }
  }

  pembuka.addEventListener('click', function (e) {
    e.preventDefault();
    buka();
  });

  if (tombolTutup) tombolTutup.addEventListener('click', tutup);

  // Klik di latar gelap menutup; klik di dalam kartu tidak.
  modal.addEventListener('click', function (e) {
    if (e.target === modal) tutup();
  });

  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape' && !modal.hidden) tutup();
  });
})();
