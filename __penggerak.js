/* Penggerak uji (SEMENTARA — hapus sesudah dipakai).
 *
 * Berjalan di halaman OTS: menekan satu tombol nominal cepat, lalu mencatat
 * apakah kolom Donasi masih terhitung kosong oleh penjaga tombol "Lanjutkan".
 *
 * Hasilnya ditulis ke dalam <pre id="hasil-uji"> di DOM, bukan ke console:
 * console headless tidak ikut terbawa ke luar. Pemisahnya `@@`, BUKAN ` & ` —
 * Chrome --dump-dom mengubah ` & ` menjadi ` &amp; `.
 *
 * Halaman yang kembali karena galat validasi juga memuat #form-ots, jadi
 * penanda `sudahMenekan` dipakai supaya tombolnya tidak ditekan dua kali:
 * penekanan kedua akan menimpa keadaan yang justru sedang diperiksa.
 */
(function () {
  'use strict';

  var form = document.getElementById('form-ots');
  if (!form) return;

  var lapor = [];

  function catat(nama, nilai) {
    lapor.push(nama + '=' + nilai);
  }

  function rapikan(teks) {
    return String(teks).replace(/\s+/g, ' ').trim();
  }

  /* Nama kolom yang masih tercantum di kotak ringkasan galat. Inilah yang
   * menentukan tombolnya hidup atau mati, jadi inilah yang diperiksa. */
  function butirKurang() {
    var daftar = document.getElementById('ringkas-galat-daftar');
    if (!daftar) return [];

    return Array.prototype.map.call(daftar.querySelectorAll('li'), function (li) {
      return rapikan(li.textContent);
    });
  }

  function sebutDonasi(butir) {
    for (var i = 0; i < butir.length; i++) {
      if (/donasi/i.test(butir[i])) return true;
    }
    return false;
  }

  function tutup() {
    var pre = document.createElement('pre');
    pre.id = 'hasil-uji';
    pre.textContent = 'HASIL@@' + lapor.join('@@') + '@@';
    document.body.appendChild(pre);
  }

  var donasi = document.getElementById('donasi');
  var btn = document.getElementById('btn-lanjut');
  var wadah = document.getElementById('donasi-cepat');
  var tombol = wadah ? wadah.querySelector('[data-donasi]') : null;

  catat('ada_kolom_donasi', String(!!donasi));
  catat('ada_tombol_lanjut', String(!!btn));
  catat('ada_tombol_cepat', String(!!tombol));

  if (!donasi || !btn || !tombol) {
    tutup();
    return;
  }

  var sudahMenekan = document.getElementById('donasi').dataset.ujiDitekan === '1';

  catat('ditekan_sebelumnya', String(sudahMenekan));
  catat('donasi_sebelum', JSON.stringify(donasi.value));
  catat('terkunci_sebelum', String(btn.disabled));
  catat('kurang_sebelum', JSON.stringify(butirKurang()));
  catat('donasi_disebut_kurang_sebelum', String(sebutDonasi(butirKurang())));

  if (!sudahMenekan) {
    var nominal = tombol.getAttribute('data-donasi');
    tombol.click();

    catat('nominal_ditombol', nominal);
    catat('donasi_sesudah', JSON.stringify(donasi.value));
    catat(
      'donasi_wujud_angka',
      String(parseInt(String(donasi.value).replace(/[^0-9]/g, ''), 10) || 0)
    );
    catat('tombol_cepat_aktif', String(tombol.classList.contains('aktif')));
    catat('donasi_disebut_kurang_sesudah', String(sebutDonasi(butirKurang())));
    catat('kurang_sesudah', JSON.stringify(butirKurang()));
    catat('terkunci_sesudah', String(btn.disabled));
    catat('bilah_terkunci', rapikan((document.getElementById('tombol-terkunci') || {}).textContent || ''));
  }

  tutup();
})();
