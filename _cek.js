
(function () {
  'use strict';

  /* ============================================================
     Copy button (total, kode unik, nomor registrasi)
     ============================================================ */
  const toast = document.getElementById('pld-toast');
  function showToast(msg) {
    if (!toast) return;
    toast.textContent = msg || 'Tersalin';
    toast.setAttribute('data-show', '1');
    clearTimeout(toast._t);
    toast._t = setTimeout(() => toast.removeAttribute('data-show'), 1600);
  }

  async function copyText(text) {
    try {
      if (navigator.clipboard && window.isSecureContext) {
        await navigator.clipboard.writeText(text);
        return true;
      }
      // Fallback: input + execCommand
      const ta = document.createElement('textarea');
      ta.value = text;
      ta.style.position = 'fixed';
      ta.style.opacity = '0';
      document.body.appendChild(ta);
      ta.select();
      document.execCommand('copy');
      document.body.removeChild(ta);
      return true;
    } catch (e) {
      return false;
    }
  }

  document.querySelectorAll('[data-copy]').forEach(function (btn) {
    btn.addEventListener('click', async function () {
      const val = btn.getAttribute('data-copy');
      const ok = await copyText(val);
      if (ok) {
        showToast('Tersalin: ' + val);
        btn.classList.add('copied');
        const original = btn.innerHTML;
        btn.innerHTML = '✓ Tersalin';
        setTimeout(function () {
          btn.classList.remove('copied');
          btn.innerHTML = original;
        }, 1600);
      } else {
        showToast('Gagal menyalin');
      }
    });
  });

  /* ============================================================
     Modal kendala
     ============================================================ */
  const modalKendala = document.getElementById('modal-kendala');
  const btnBuka = document.getElementById('btn-buka-kendala');
  if (modalKendala && btnBuka) {
    btnBuka.addEventListener('click', function () {
      modalKendala.setAttribute('data-open', '1');
      document.body.style.overflow = 'hidden';
    });
    modalKendala.querySelectorAll('[data-tutup-modal]').forEach(function (b) {
      b.addEventListener('click', closeKendala);
    });
    modalKendala.addEventListener('click', function (e) {
      if (e.target === modalKendala) closeKendala();
    });
    if (modalKendala.getAttribute('data-open') === '1') {
      document.body.style.overflow = 'hidden';
    }
  }
  function closeKendala() {
    if (!modalKendala) return;
    modalKendala.setAttribute('data-open', '0');
    document.body.style.overflow = '';
  }

  /* ============================================================
     Format uang (reuse partial yang sudah ada)
     ============================================================ */
  function angkaUang(teks) {
  return Number(String(teks === null || teks === undefined ? '' : teks).replace(/\D/g, '')) || 0;
}


function rapikanUang(n) {
  const nilai = angkaUang(n);
  return nilai ? nilai.toLocaleString('id-ID') : '';
}


function digitSebelumKursor(inp) {
  if (inp.selectionStart === null || inp.selectionStart === undefined) return 0;
  return inp.value.slice(0, inp.selectionStart).replace(/\D/g, '').length;
}


function posisiSetelahDigit(teks, jumlah) {
  if (jumlah <= 0) return 0;

  let pos = 0;
  let ketemu = 0;

  while (pos < teks.length && ketemu < jumlah) {
    const kode = teks.charCodeAt(pos);
    if (kode >= 48 && kode <= 57) ketemu++;
    pos++;
  }

  return pos;
}


function pasangUang(inp) {
  if (!inp) return;

  // Nilai yang sudah ada — mis. old() setelah validasi gagal — dirapikan
  // sekali di awal. Kursor belum tersentuh karena belum ada interaksi.
  inp.value = rapikanUang(angkaUang(inp.value));

  inp.addEventListener('input', function () {
    const sebelum = digitSebelumKursor(inp);

    // Seluruh isi diurai ulang dari digitnya saja, jadi menempel "100.000"
    // dari tempat lain tidak menambah titik kedua.
    inp.value = rapikanUang(angkaUang(inp.value));

    const pos = posisiSetelahDigit(inp.value, sebelum);
    if (typeof inp.setSelectionRange === 'function') {
      inp.setSelectionRange(pos, pos);
    }
  });
}


function kupasUang(inp) {
  if (!inp) return;

  const nilai = angkaUang(inp.value);
  inp.value = nilai ? String(nilai) : '';
}

  const inpNominal = document.getElementById('nominal_dibayar');
  if (inpNominal && typeof pasangUang === 'function') {
    pasangUang(inpNominal);
    if (inpNominal.form) {
      inpNominal.form.addEventListener('submit', function () {
        if (typeof kupasUang === 'function') kupasUang(inpNominal);
      });
    }
  }

  /* ============================================================
     Barcode fullscreen
     ============================================================ */
  const fs = document.getElementById('fs-barcode');
  const fsSlot = document.getElementById('fs-slot');
  const fsNama = document.getElementById('fs-nama');
  const fsMuatan = document.getElementById('fs-muatan');

  document.querySelectorAll('[data-fs-barcode]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      const srcId = btn.getAttribute('data-html-id');
      const tpl = document.getElementById(srcId);
      if (!tpl || !fs) return;

      fsNama.textContent = btn.getAttribute('data-nama') || '';
      fsMuatan.textContent = btn.getAttribute('data-muatan') || '';
      fsSlot.innerHTML = '';
      fsSlot.appendChild(tpl.content.cloneNode(true));
      fs.setAttribute('data-open', '1');
      document.body.style.overflow = 'hidden';

      // Wake lock (bila didukung) — supaya layar tidak mati saat dipindai
      if ('wakeLock' in navigator) {
        navigator.wakeLock.request('screen').catch(function () {});
      }
    });
  });

  if (fs) {
    fs.querySelectorAll('[data-tutup-fs]').forEach(function (b) {
      b.addEventListener('click', function () {
        fs.setAttribute('data-open', '0');
        fsSlot.innerHTML = '';
        document.body.style.overflow = '';
      });
    });
    fs.addEventListener('click', function (e) {
      if (e.target === fs) {
        fs.setAttribute('data-open', '0');
        fsSlot.innerHTML = '';
        document.body.style.overflow = '';
      }
    });
  }

  /* ============================================================
     Bilah sticky: muncul setelah digulir

     Diperiksa juga apakah halamannya memang bisa digulir. Bila seluruh isi
     muat di layar, tidak akan pernah ada peristiwa scroll dan bilahnya tidak
     akan pernah tampil — padahal tombol "Saya sudah transfer" hanya ada di
     situ, sehingga pendaftar kehilangan satu-satunya jalan menyelesaikan
     pembayaran. Karena itu halaman yang tidak bisa digulir langsung
     menampilkan bilahnya.

     scroll-behavior:smooth di layout tidak mengganggu: yang dibaca hanya
     posisi gulir terkini, bukan hasil animasinya.
     ============================================================ */
  const bilah = document.querySelector('.pld-sticky');
  if (bilah) {
    const AMBANG = 140;
    let tampilSebelumnya = null;

    function periksaBilah() {
      const bisaGulir = document.documentElement.scrollHeight > window.innerHeight + 40;
      const tampil = !bisaGulir || window.scrollY > AMBANG;
      if (tampil !== tampilSebelumnya) {
        tampilSebelumnya = tampil;
        bilah.setAttribute('data-muncul', tampil ? '1' : '0');
      }
    }

    window.addEventListener('scroll', periksaBilah, { passive: true });
    window.addEventListener('resize', periksaBilah);
    periksaBilah();
  }

  /* ============================================================
     Konfirmasi "Saya sudah transfer"

     Menggantikan confirm() bawaan peramban, yang tidak bisa diberi gaya,
     tidak bisa memuat teks tebal, dan di ponsel muncul sebagai kotak polos
     yang gampang ditekan "OK" tanpa dibaca — padahal isinya menyangkut
     nominal transfer.

     Bila SweetAlert gagal dimuat (CDN diblokir jaringan kantor, koneksi
     putus), penangan ini menyerah dan form terkirim seperti sedia kala.
     Karena itu `typeof Swal` diperiksa DI DALAM handler, bukan di luar:
     dengan begitu tidak ada keadaan di mana tombolnya mati total dan
     pendaftar kehilangan satu-satunya jalan menyelesaikan pembayaran.
     ============================================================ */
  const formKonfirmasi = document.getElementById('form-konfirmasi-transfer');
  if (formKonfirmasi) {
    formKonfirmasi.addEventListener('submit', function (e) {
      if (typeof Swal === 'undefined') return;

      e.preventDefault();

      Swal.fire({
        icon: 'question',
        title: 'Sudah transfer?',
        html: 'Pastikan Anda sudah transfer tepat' +
              '<div style="font-size:1.35em;font-weight:800;color:#3d2b1f;margin:6px 0">' +
              formKonfirmasi.dataset.total +
              '</div>' +
              '<div style="font-size:.85em;color:#6b5b4d;line-height:1.5">' +
              'Termasuk kode unik tiga digit terakhir, supaya panitia bisa mencocokkan otomatis.' +
              '</div>',
        confirmButtonText: 'Ya, sudah transfer',
        cancelButtonText: 'Belum',
        showCancelButton: true,
        reverseButtons: true,
        // Warnanya disamakan dengan tombol hijau di bilah sticky, supaya
        // dialog terasa lanjutan dari tombol yang baru saja ditekan.
        confirmButtonColor: '#10b981',
        cancelButtonColor: '#9a8877',
        // Enter kedua membatalkan, bukan mengonfirmasi: salah konfirmasi di
        // sini membuat panitia mengejar pembayaran yang tidak pernah masuk.
        focusCancel: true
      }).then(function (hasil) {
        // form.submit() melewati peristiwa submit, jadi handler ini tidak
        // terpanggil ulang — tidak ada risiko berputar tanpa henti.
        if (hasil.isConfirmed) formKonfirmasi.submit();
      });
    });
  }

  /* ============================================================
     Esc menutup modal apapun
     ============================================================ */
  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') {
      if (modalKendala && modalKendala.getAttribute('data-open') === '1') closeKendala();
      if (fs && fs.getAttribute('data-open') === '1') {
        fs.setAttribute('data-open', '0');
        fsSlot.innerHTML = '';
        document.body.style.overflow = '';
      }
    }
  });
})();
