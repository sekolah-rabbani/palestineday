
(function () {
  'use strict';

  const BIAYA_PER_ORANG = 15000;
  const MAKS_PESERTA     = 5;
  const KOTA_TERPILIH    = null;
  const UNIT_TERPILIH    = null;
  const PESERTA_LAMA     = [];
  const URL_UNIT         = "http:\/\/localhost\/pld2026\/api\/unit\/__KOTA__";

  
  const GALAT_PESERTA = [];
  const LANGKAH_GALAT = 1;

  const el = (id) => document.getElementById(id);

  const form           = el('form-pendaftaran');
  const wadahPeserta   = el('wadah-peserta');
  const btnTambah      = el('btn-tambah-peserta');
  const btnAksi        = el('btn-aksi');
  const btnMundur      = el('btn-mundur');
  const pilihanKategori = el('pilihan-kategori');
  const selectKota     = el('kota');
  const selectUnit     = el('unit');
  const fieldKelas     = el('field-kelas');
  const inputDonasi    = el('donasi');
  const inputOperasional = el('operasional');

  // Halaman "pendaftaran ditutup" tidak merender formulir sama sekali,
  // sedangkan blok skrip tetap ikut terkirim. Tanpa penjaga ini,
  // pencarian elemen di bawah menabrak null begitu pendaftaran ditutup.
  if (!form) return;

  const panel   = [el('langkah-1'), el('langkah-2'), el('langkah-3')];
  const titik   = Array.prototype.slice.call(form.querySelectorAll('.wiz-penunjuk .titik'));
  const NAMA_TOMBOL = ['', 'Lanjut ke Biaya', 'Lanjut ke Konfirmasi', 'Kirim Pendaftaran'];

  let langkahKini = 1;

  /* ---------------------------------------------------------------
     Tampilan / sembunyikan galat
     --------------------------------------------------------------- */
  function bidang(kontrol) {
    // Urutannya penting: input peserta juga berada di dalam .field,
    // jadi .peserta harus dicek lebih dulu supaya pesannya menempel
    // pada baris yang salah, bukan pada seluruh blok.
    return kontrol.closest('.peserta') || kontrol.closest('.field') || kontrol.closest('.pernyataan');
  }

  function bersihkan(kontrol) {
    const b = bidang(kontrol);
    if (!b) return;
    b.classList.remove('salah');
    const lama = b.querySelector('.galat');
    if (lama) lama.remove();
  }

  function tandai(kontrol, pesan) {
    const b = bidang(kontrol);
    if (!b) return;
    b.classList.add('salah');
    let p = b.querySelector('.galat');
    if (!p) {
      p = document.createElement('p');
      p.className = 'galat';
      b.appendChild(p);
    }
    p.textContent = pesan;
  }

  /* ---------------------------------------------------------------
     Aturan validasi — mencerminkan rule di Pld2026PendaftaranController
     --------------------------------------------------------------- */
  function periksaLangkah1() {
    const g = [];

    const email = el('email').value.trim();
    if (!email) g.push([el('email'), 'Email wajib diisi.']);
    else if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) g.push([el('email'), 'Format email belum benar.']);
    else if (email.length > 150) g.push([el('email'), 'Email terlalu panjang, maksimal 150 karakter.']);

    const wa = el('no_kontak');
    if (!wa.value.trim()) g.push([wa, 'Nomor WhatsApp wajib diisi.']);
    else if (wa.value.replace(/\D/g, '').length < 9) g.push([wa, 'Nomor WhatsApp terlalu pendek.']);

    if (!selectKota.value) g.push([selectKota, 'Kota/Sekolah Rabbani wajib dipilih.']);
    if (!selectUnit.value) g.push([selectUnit, 'Unit Sekolah Rabbani wajib dipilih.']);

    if (kategoriAktif() === 'internal' && !el('kelas').value.trim()) {
      g.push([el('kelas'), 'Kelas wajib diisi.']);
    }

    // Server mewajibkan SETIAP baris terisi, bukan sekadar salah satunya.
    wadahPeserta.querySelectorAll('.peserta').forEach(function (baris) {
      const inp = baris.querySelector('input');
      if (!inp.value.trim()) g.push([inp, 'Nama lengkap peserta wajib diisi.']);
    });

    return g;
  }

  function periksaLangkah2() {
    const g = [];

    const donasi = el('donasi').value.trim();
    if (!donasi || !(Number(donasi) >= 1)) {
      g.push([el('donasi'), 'Donasi Palestine Day wajib diisi, minimal Rp 1.']);
    }

    const ops = el('operasional').value.trim();
    if (ops !== '' && !(Number(ops) >= 1)) {
      g.push([el('operasional'), 'Kontribusi operasional minimal Rp 1 bila diisi.']);
    }

    return g;
  }

  function periksaLangkah3() {
    const g = [];
    if (!el('setuju_kebenaran').checked) {
      g.push([el('setuju_kebenaran'), 'Anda harus menyetujui pernyataan kebenaran data.']);
    }
    if (!el('setuju_dokumentasi').checked) {
      g.push([el('setuju_dokumentasi'), 'Anda harus menyetujui pernyataan dokumentasi kegiatan.']);
    }
    return g;
  }

  const ATURAN = { 1: periksaLangkah1, 2: periksaLangkah2, 3: periksaLangkah3 };

  function periksa(n) {
    // Bersihkan dulu semua tanda di langkah itu, supaya pesan lama tidak
    // tertinggal saat pendaftar memperbaiki isinya.
    panel[n - 1].querySelectorAll('.salah').forEach(function (b) { b.classList.remove('salah'); });
    panel[n - 1].querySelectorAll('.galat').forEach(function (p) { p.remove(); });

    const daftar = ATURAN[n]();
    daftar.forEach(function (pasang) { tandai(pasang[0], pasang[1]); });
    return daftar.length === 0;
  }

  function fokuskanGalat(n) {
    const b = panel[n - 1].querySelector('.salah');
    if (!b) return;
    const kontrol = b.querySelector('input, select');
    if (kontrol) kontrol.focus({ preventScroll: true });
    b.scrollIntoView({ block: 'center', behavior: 'smooth' });
  }

  /* ---------------------------------------------------------------
     Pindah langkah
     --------------------------------------------------------------- */
  function perbaruiTombol() {
    btnAksi.textContent = NAMA_TOMBOL[langkahKini];
    btnMundur.classList.toggle('tampil', langkahKini > 1);
  }

  function tampilkan(n, diam) {
    langkahKini = n;

    panel.forEach(function (p, i) { p.classList.toggle('aktif', i + 1 === n); });
    titik.forEach(function (t, i) {
      t.classList.toggle('kini', i + 1 === n);
      t.classList.toggle('selesai', i + 1 < n);
    });

    perbaruiTombol();
    perbaruiRingkas();

    if (diam) return;

    // Judul langkah difokus supaya pengguna pembaca layar tahu halaman
    // berganti, bukan sekadar isinya berubah diam-diam.
    const judul = panel[n - 1].querySelector('h2');
    if (judul) {
      judul.setAttribute('tabindex', '-1');
      judul.focus({ preventScroll: true });
    }
    window.scrollTo({ top: 0, behavior: 'smooth' });
  }

  btnMundur.addEventListener('click', function () {
    if (langkahKini > 1) tampilkan(langkahKini - 1);
  });

  form.querySelectorAll('.tukar').forEach(function (t) {
    t.addEventListener('click', function () { tampilkan(parseInt(t.dataset.ke, 10)); });
  });

  /* ---------------------------------------------------------------
     Format & ringkasan
     --------------------------------------------------------------- */
  function rupiah(n) {
    n = Number(n) || 0;
    return 'Rp ' + n.toLocaleString('id-ID');
  }

  function kategoriAktif() {
    const dipilih = pilihanKategori.querySelector('input[name=kategori_peserta]:checked');
    return dipilih ? dipilih.value : 'internal';
  }

  function namaKategori(v) {
    return v === 'internal' ? 'Internal Sekolah Rabbani' : 'Eksternal Sekolah Rabbani';
  }

  function escapeHtml(s) {
    const d = document.createElement('div');
    d.textContent = s;
    return d.innerHTML;
  }

  /* ---------------------------------------------------------------
     Peserta
     --------------------------------------------------------------- */
  function jumlahPeserta() {
    return wadahPeserta.querySelectorAll('.peserta').length;
  }

  function perbaruiNomorPeserta() {
    wadahPeserta.querySelectorAll('.peserta').forEach(function (baris, i) {
      baris.querySelector('.label-peserta').textContent = 'Peserta ' + (i + 1);
      // Kolomnya hanya bermodal placeholder, jadi pembaca layar butuh
      // nama yang benar-benar menyebut nomor peserta.
      baris.querySelector('input').setAttribute('aria-label', 'Nama lengkap peserta ' + (i + 1));
    });

    const terpakai = jumlahPeserta();
    btnTambah.disabled = terpakai >= MAKS_PESERTA;
    el('teks-sisa').textContent = Math.max(0, MAKS_PESERTA - terpakai);
    btnTambah.textContent = terpakai >= MAKS_PESERTA
      ? '+ Tambah Peserta (maksimal tercapai)'
      : '+ Tambah Peserta';

    // Tombol hapus disembunyikan saat hanya tersisa satu peserta, karena
    // pendaftaran tanpa peserta tidak masuk akal.
    wadahPeserta.querySelectorAll('.btn-hapus').forEach(function (b) {
      b.style.visibility = terpakai > 1 ? 'visible' : 'hidden';
    });
  }

  function buatBarisPeserta(nilai) {
    const baris = document.createElement('div');
    baris.className = 'peserta';
    baris.innerHTML =
      '<div class="baris-atas">' +
        '<span class="label-peserta">Peserta</span>' +
        '<button type="button" class="btn-hapus">Hapus</button>' +
      '</div>' +
      '<input type="text" name="peserta[][nama_lengkap]" placeholder="Nama lengkap" ' +
        'autocomplete="name" maxlength="150">';

    baris.querySelector('input').value = nilai || '';

    baris.querySelector('.btn-hapus').addEventListener('click', function () {
      if (jumlahPeserta() <= 1) return;
      baris.remove();
      perbaruiNomorPeserta();
      perbaruiRingkas();
    });

    baris.querySelector('input').addEventListener('input', perbaruiRingkas);

    return baris;
  }

  function tambahPeserta(nilai) {
    if (jumlahPeserta() >= MAKS_PESERTA) return;
    wadahPeserta.appendChild(buatBarisPeserta(nilai));
    perbaruiNomorPeserta();
    perbaruiRingkas();
  }

  btnTambah.addEventListener('click', function () { tambahPeserta(''); });

  /* ---------------------------------------------------------------
     Kategori -> tampil/tidaknya Kelas
     --------------------------------------------------------------- */
  function perbaruiKategori() {
    const internal = kategoriAktif() === 'internal';

    // Dikelola lewat kelas, bukan style inline, supaya keadaan awal
    // (internal, terlihat) tetap benar walau JS mati di tengah jalan.
    fieldKelas.classList.toggle('tersembunyi', !internal);
    el('rv-baris-kelas').classList.toggle('tersembunyi', !internal);

    // Input kelas dinonaktifkan saat disembunyikan, supaya nilai sisa tidak
    // ikut terkirim saat pendaftar berpindah kategori.
    el('kelas').disabled = !internal;

    el('ket-unit').textContent = internal
      ? 'Kit Macrame diserahkan melalui Wali Kelas di unit ini.'
      : 'Kit Macrame diambil di unit ini.';

    pilihanKategori.querySelectorAll('label').forEach(function (label) {
      label.classList.toggle('aktif', label.querySelector('input').checked);
    });

    perbaruiNomorPeserta();
    perbaruiRingkas();
  }

  pilihanKategori.addEventListener('change', perbaruiKategori);

  /* ---------------------------------------------------------------
     Kota -> Unit (cascade)
     --------------------------------------------------------------- */
  function isiUnit(daftar, pilih) {
    selectUnit.innerHTML = '<option value="">— Pilih unit —</option>';

    daftar.forEach(function (u) {
      const opt = document.createElement('option');
      opt.value = u.id;
      opt.textContent = u.nama;
      if (pilih && pilih === u.id) opt.selected = true;
      selectUnit.appendChild(opt);
    });

    selectUnit.disabled = daftar.length === 0;
  }

  function muatUnit(kota, pilih) {
    if (!kota) {
      selectUnit.innerHTML = '<option value="">— Pilih kota terlebih dahulu —</option>';
      selectUnit.disabled = true;
      perbaruiRingkas();
      return;
    }

    selectUnit.innerHTML = '<option value="">Memuat unit…</option>';
    selectUnit.disabled = true;

    fetch(URL_UNIT.replace('__KOTA__', encodeURIComponent(kota)))
      .then(function (r) { return r.json(); })
      .then(function (data) { isiUnit(data.unit || [], pilih); })
      .catch(function () {
        selectUnit.innerHTML = '<option value="">Gagal memuat unit — coba pilih ulang kota</option>';
      })
      .then(perbaruiRingkas);
  }

  selectKota.addEventListener('change', function () { muatUnit(selectKota.value, null); });
  selectUnit.addEventListener('change', perbaruiRingkas);

  /* ---------------------------------------------------------------
     Donasi & kontribusi operasional
     --------------------------------------------------------------- */
  function tandaiNominalCepat() {
    const nilai = Number(inputDonasi.value);
    document.querySelectorAll('#cepat-donasi button').forEach(function (b) {
      const n = b.dataset.nominal;
      b.classList.toggle('aktif', n !== 'lainnya' && Number(n) === nilai);
    });
  }

  document.querySelectorAll('#cepat-donasi button').forEach(function (b) {
    b.addEventListener('click', function () {
      if (b.dataset.nominal === 'lainnya') {
        inputDonasi.value = '';
        inputDonasi.focus();
        tandaiNominalCepat();
        perbaruiRingkas();
        return;
      }
      inputDonasi.value = b.dataset.nominal;
      tandaiNominalCepat();
      perbaruiRingkas();
    });
  });

  inputDonasi.addEventListener('input', function () {
    tandaiNominalCepat();
    perbaruiRingkas();
  });

  inputOperasional.addEventListener('input', perbaruiRingkas);

  /* ---------------------------------------------------------------
     Ringkasan langkah 3 + total di bilah bawah
     --------------------------------------------------------------- */
  function perbaruiRingkas() {
    const jumlah = jumlahPeserta();
    const biaya = jumlah * BIAYA_PER_ORANG;
    const donasi = Number(inputDonasi.value) || 0;
    const operasional = Number(inputOperasional.value) || 0;

    el('rv-email').textContent = el('email').value || '—';
    el('rv-kontak').textContent = el('no_kontak').value || '—';
    el('rv-kategori').textContent = namaKategori(kategoriAktif());

    el('rv-kota').textContent = selectKota.value || '—';
    const optUnit = selectUnit.options[selectUnit.selectedIndex];
    el('rv-unit').textContent = (selectUnit.value && optUnit) ? optUnit.textContent : '—';
    el('rv-kelas').textContent = el('kelas').value || '—';

    el('jml-donasi').textContent = rupiah(donasi);
    el('jml-operasional').textContent = rupiah(operasional);

    const daftar = [];
    wadahPeserta.querySelectorAll('.peserta input').forEach(function (inp, i) {
      const nama = inp.value.trim();
      if (nama) {
        daftar.push('<div class="baris"><span class="label">Peserta ' + (i + 1) +
                    '</span><span class="nilai">' + escapeHtml(nama) + '</span></div>');
      }
    });
    el('rv-peserta').innerHTML = daftar.length
      ? daftar.join('')
      : '<p class="ket" style="margin:0">Belum ada peserta.</p>';

    el('rv-jumlah').textContent = jumlah + ' orang';
    el('rv-biaya').textContent = rupiah(biaya);
    el('rv-donasi').textContent = rupiah(donasi);
    el('rv-operasional').textContent = rupiah(operasional);

    el('rv-total').textContent = rupiah(biaya + donasi + operasional);
    el('bar-total').textContent = rupiah(biaya + donasi + operasional);

    el('hitung-jumlah').textContent = jumlah;
    el('hitung-biaya').textContent = rupiah(biaya);
  }

  ['email', 'no_kontak', 'kelas'].forEach(function (id) {
    el(id).addEventListener('input', perbaruiRingkas);
  });

  /* Galat hilang begitu kolomnya disentuh lagi. */
  ['input', 'change'].forEach(function (jenis) {
    form.addEventListener(jenis, function (e) {
      if (e.target.matches('input, select, textarea')) bersihkan(e.target);
    });
  });

  /* ---------------------------------------------------------------
     Kirim
     --------------------------------------------------------------- */
  form.addEventListener('submit', function (e) {
    if (langkahKini < 3) {
      e.preventDefault();
      if (periksa(langkahKini)) tampilkan(langkahKini + 1);
      else fokuskanGalat(langkahKini);
      return;
    }

    // Di langkah terakhir, langkah 1 dan 2 ikut diperiksa ulang: pendaftar
    // bisa saja memundurkan diri dan mengosongkan sesuatu di sana.
    for (let n = 1; n <= 2; n++) {
      if (!periksa(n)) {
        e.preventDefault();
        tampilkan(n);
        fokuskanGalat(n);
        return;
      }
    }

    if (!periksa(3)) {
      e.preventDefault();
      fokuskanGalat(3);
      return;
    }

    // Cegah klik ganda yang bisa menghasilkan dua pendaftaran sekaligus.
    btnAksi.disabled = true;
    btnAksi.textContent = 'Mengirim…';
  });

  /* ---------------------------------------------------------------
     Inisialisasi
     --------------------------------------------------------------- */
  (function init() {
    // Validasi bawaan browser dimatikan hanya setelah JS siap mengambil
    // alih. Kalau skrip ini gagal dimuat, atributnya tidak pernah
    // terpasang dan formulir tetap divalidasi browser seperti semula.
    form.setAttribute('novalidate', 'novalidate');
    form.classList.add('wiz');

    // Tinggi header diukur, bukan ditebak: penunjuk langkah menempel
    // persis di bawahnya.
    const header = document.querySelector('header');
    function ukurHeader() {
      if (!header) return;
      document.documentElement.style.setProperty(
        '--wiz-atas', Math.round(header.getBoundingClientRect().height) + 'px'
      );
    }
    ukurHeader();
    window.addEventListener('resize', ukurHeader);

    const awal = PESERTA_LAMA.length ? PESERTA_LAMA : [{}];
    awal.slice(0, MAKS_PESERTA).forEach(function (p) {
      wadahPeserta.appendChild(buatBarisPeserta(p && p.nama_lengkap ? p.nama_lengkap : ''));
    });

    // Galat baris peserta dari server ditempelkan ke baris yang benar.
    Object.keys(GALAT_PESERTA).forEach(function (i) {
      const baris = wadahPeserta.querySelectorAll('.peserta')[i];
      if (baris) tandai(baris.querySelector('input'), GALAT_PESERTA[i]);
    });

    perbaruiKategori();

    if (KOTA_TERPILIH) {
      selectKota.value = KOTA_TERPILIH;
      muatUnit(KOTA_TERPILIH, UNIT_TERPILIH);
    }

    tandaiNominalCepat();
    perbaruiNomorPeserta();

    // diam = true: saat halaman baru dimuat, jangan rebut fokus dan jangan
    // menggulir — biarkan pendaftar melihat halaman dari atas.
    tampilkan(LANGKAH_GALAT, true);
  })();
})();
