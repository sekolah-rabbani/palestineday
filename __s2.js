
(function () {
  'use strict';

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

  const BIAYA_PER_ORANG = 15000;
  const MAKS_PESERTA     = 5;
  const KOTA_TERPILIH    = null;
  const UNIT_TERPILIH    = null;
  const KELAS_TERPILIH   = null;
  const PESERTA_LAMA     = [];
  const URL_UNIT         = "http:\/\/127.0.0.1:8899\/pld2026\/api\/unit\/__KOTA__";
  const URL_KELAS        = "http:\/\/127.0.0.1:8899\/pld2026\/api\/kelas\/__UNIT__";

  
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
  const daftarKelasEl  = el('kelas-daftar');
  const ketKelas       = el('ket-kelas');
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

  // Daftar kelas unit terpilih. KOSONG berarti mode manual: kolom Kelas
  // berperilaku seperti kotak teks biasa dan aturan "harus dari daftar"
  // dimatikan. Itulah cadangan yang membuat pendaftar tidak pernah terkunci
  // ketika token API belum diisi atau API-nya sedang mati.
  let daftarKelas = [];
  let opsiKelas = [];
  let sorotanKelas = -1;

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

    if (kategoriAktif() === 'internal') {
      const kelas = el('kelas').value.trim();

      if (!kelas) {
        g.push([el('kelas'), 'Kelas wajib diisi.']);
      } else if (daftarKelas.length && !cariKelas(kelas)) {
        // Ketat HANYA kalau daftarnya benar-benar ada. Begitu daftar gagal
        // dimuat, daftarKelas kosong dan cabang ini tidak pernah menyala —
        // pendaftar boleh mengetik kelasnya sendiri, persis seperti sebelum
        // fitur ini ada.
        g.push([el('kelas'), 'Pilih kelas dari daftar yang tersedia.']);
      }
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

    // angkaUang(), bukan Number(): medan ini berisi "100.000", dan
    // Number("100.000") bernilai 100 — lolos validasi padahal salah.
    const donasi = angkaUang(el('donasi').value);
    if (donasi < 1) {
      g.push([el('donasi'), 'Donasi Palestine Day wajib diisi, minimal Rp 1.']);
    }

    const ops = el('operasional').value.trim();
    if (ops !== '' && angkaUang(ops) < 1) {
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
    const internal = kategoriAktif() === 'internal';

    wadahPeserta.querySelectorAll('.peserta').forEach(function (baris, i) {
      baris.querySelector('.label-peserta').textContent = 'Peserta ' + (i + 1);
      // Kolomnya hanya bermodal placeholder, jadi pembaca layar butuh
      // nama yang benar-benar menyebut nomor peserta.
      baris.querySelector('input').setAttribute('aria-label', 'Nama lengkap peserta ' + (i + 1));

      // Keterangan serah-terima kit menempel pada baris PERTAMA saja — hanya
      // Peserta 1 yang menerima seluruh kit — dan itu pun cuma berlaku di
      // kategori Internal, karena pendaftar eksternal mengambil kitnya
      // sendiri. Elemennya tetap dibawa setiap baris supaya penomoran bisa
      // bergeser (peserta dihapus) tanpa perlu membangun ulang barisnya.
      const catatan = baris.querySelector('.catatan-kit');
      catatan.classList.toggle('tersembunyi', !(i === 0 && internal));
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
        'autocomplete="name" maxlength="150">' +
      // Disembunyikan dari awal dan baru dimunculkan JS untuk Peserta 1 di
      // kategori Internal (lihat perbaruiNomorPeserta) — supaya baris yang
      // baru ditambah tidak sempat berkedip memuat keterangan ini.
      '<p class="catatan-penting catatan-kit tersembunyi" aria-live="polite">' +
        'Semua Kit Macrame akan diserahkan kepada <strong>Peserta 1</strong>, ' +
        'sesuai kota dan unit yang dipilih.' +
      '</p>';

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
      muatKelas('', null);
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
      .then(function () {
        // Kelas dimuat dari sini, bukan dari event 'change' pada selectUnit:
        // selectUnit.value yang diset terprogram TIDAK memicu change, jadi
        // memulihkan pilihan unit lama tidak akan memuat kelas sama sekali.
        muatKelas(selectUnit.value, pilih ? KELAS_TERPILIH : null);
      })
      .then(perbaruiRingkas);
  }

  selectKota.addEventListener('change', function () { muatUnit(selectKota.value, null); });

  selectUnit.addEventListener('change', function () {
    // Unit berganti berarti daftar kelasnya berganti. Nilai kelas lama
    // dibuang, bukan dipertahankan — menyisakannya berarti menyimpan kelas
    // milik sekolah lain.
    muatKelas(selectUnit.value, null);
    perbaruiRingkas();
  });

  /* ---------------------------------------------------------------
     Unit -> Kelas (combobox yang bisa dicari)
     ---------------------------------------------------------------
     #kelas TIDAK diganti elemennya; ia kotak teks yang sama, hanya diberi
     perilaku combobox di atasnya. Itu disengaja: validasi, ringkasan, dan
     fokus-ke-galat semuanya sudah memegang #kelas, jadi mengganti elemennya
     akan memutus ketiganya sekaligus.

     Daftar datang dari server, bukan dari browser — token API Sekolah
     Rabbani tidak pernah ikut terkirim ke sini. */

  /** Opsi yang namanya sama persis (tanpa peduli besar-kecil huruf). */
  function cariKelas(nama) {
    const cari = nama.trim().toLowerCase();

    return daftarKelas.find(function (k) {
      return k.nama.toLowerCase() === cari;
    }) || null;
  }

  function pasangKombobox() {
    const inp = el('kelas');

    // Atribut ARIA baru dipasang di sini, saat kolomnya benar-benar jadi
    // combobox. Merendernya dari server padahal tanpa JS ini cuma kotak teks
    // akan menyesatkan pembaca layar.
    inp.setAttribute('role', 'combobox');
    inp.setAttribute('aria-expanded', 'false');
    inp.setAttribute('aria-controls', 'kelas-daftar');
    inp.setAttribute('aria-autocomplete', 'list');
    inp.setAttribute('aria-describedby', 'ket-kelas');
  }

  function tutupKelas() {
    daftarKelasEl.hidden = true;
    daftarKelasEl.innerHTML = '';
    opsiKelas = [];
    sorotanKelas = -1;

    if (el('kelas').getAttribute('role') === 'combobox') {
      el('kelas').setAttribute('aria-expanded', 'false');
    }
  }

  /**
   * Kembalikan kolom Kelas jadi kotak teks biasa.
   *
   * Dipakai setiap kali daftar tidak tersedia: token belum diisi, API mati,
   * atau unitnya memang belum punya kelas terdaftar. Yang hilang hanya
   * kemewahan memilih — bukan kemampuan mendaftar.
   */
  function modeManual(pesan) {
    daftarKelas = [];
    tutupKelas();

    // Atribut combobox ikut dilepas. Kalau tidak, kolom yang sudah kembali
    // jadi kotak teks biasa masih diumumkan pembaca layar sebagai combobox
    // tanpa daftar — persis kebalikan dari alasan atributnya tidak dirender
    // dari server sejak awal.
    ['role', 'aria-expanded', 'aria-controls', 'aria-autocomplete', 'aria-describedby']
      .forEach(function (atribut) {
        el('kelas').removeAttribute(atribut);
      });

    ketKelas.textContent = pesan;
  }

  function renderKelas(hasil) {
    daftarKelasEl.innerHTML = '';
    opsiKelas = [];
    sorotanKelas = -1;

    if (!hasil.length) {
      const kosong = document.createElement('div');
      kosong.className = 'kelas-kosong';
      kosong.textContent = 'Tidak ada kelas yang cocok.';
      daftarKelasEl.appendChild(kosong);
      return;
    }

    hasil.forEach(function (k) {
      const opsi = document.createElement('div');
      opsi.className = 'kelas-opsi';
      opsi.setAttribute('role', 'option');
      opsi.id = 'kelas-opsi-' + opsiKelas.length;
      opsi.dataset.nama = k.nama;

      // textContent, bukan innerHTML: nama kelas datang dari luar aplikasi.
      opsi.textContent = k.nama;

      if (k.tingkat) {
        const sub = document.createElement('span');
        sub.className = 'tingkat';
        sub.textContent = k.tingkat;
        opsi.appendChild(sub);
      }

      // mousedown, bukan click: blur pada input menyala lebih dulu dan akan
      // menutup daftarnya sebelum click sempat tercatat.
      opsi.addEventListener('mousedown', function (e) {
        e.preventDefault();
        pilihKelas(k.nama);
      });

      daftarKelasEl.appendChild(opsi);
      opsiKelas.push(opsi);
    });
  }

  /** Cocokkan pada nama kelas DAN jenjangnya, supaya "3" menemukan "Kelas 3". */
  function saringKelas(teks) {
    const cari = teks.trim().toLowerCase();

    if (!cari) return daftarKelas;

    return daftarKelas.filter(function (k) {
      return k.nama.toLowerCase().indexOf(cari) !== -1
          || (k.tingkat || '').toLowerCase().indexOf(cari) !== -1;
    });
  }

  function bukaKelas() {
    if (!daftarKelas.length) return;

    renderKelas(saringKelas(el('kelas').value));
    daftarKelasEl.hidden = false;

    if (el('kelas').getAttribute('role') === 'combobox') {
      el('kelas').setAttribute('aria-expanded', 'true');
    }
  }

  function sorotKelas(i) {
    if (!opsiKelas.length) return;

    if (sorotanKelas >= 0 && opsiKelas[sorotanKelas]) {
      opsiKelas[sorotanKelas].classList.remove('aktif');
    }

    sorotanKelas = ((i % opsiKelas.length) + opsiKelas.length) % opsiKelas.length;

    const opsi = opsiKelas[sorotanKelas];
    opsi.classList.add('aktif');
    el('kelas').setAttribute('aria-activedescendant', opsi.id);
    opsi.scrollIntoView({ block: 'nearest' });
  }

  function pilihKelas(nama) {
    el('kelas').value = nama;
    tutupKelas();

    // Memilih tidak memicu event 'input', jadi pembersih galat yang
    // didengarkan formulir tidak ikut menyala — dipanggil sendiri di sini.
    bersihkan(el('kelas'));
    perbaruiRingkas();
  }

  function muatKelas(unit, pilih) {
    // Nilai lama dipulihkan HANYA saat halaman dimuat ulang setelah galat
    // validasi (pilih berisi old('kelas')). Saat pendaftar berpindah unit,
    // pilih bernilai null dan nilainya justru dikosongkan.
    //
    // Dikerjakan di sini, di luar hasil fetch, supaya nilainya tidak
    // bergantung pada berhasil-tidaknya pemuatan: kalau API-nya mati,
    // ketikan pendaftar sebelumnya tetap utuh di kotak teksnya.
    el('kelas').value = pilih || '';
    modeManual('Memuat daftar kelas…');

    if (!unit) {
      ketKelas.textContent = 'Pilih unit terlebih dahulu.';
      return;
    }

    fetch(URL_KELAS.replace('__UNIT__', encodeURIComponent(unit)))
      .then(function (r) { return r.json(); })
      .then(function (data) {
        if (!data.success) {
          modeManual('Daftar kelas tidak dapat dimuat — isi manual.');
          return;
        }

        daftarKelas = data.kelas || [];

        if (!daftarKelas.length) {
          modeManual('Unit ini belum punya daftar kelas — isi manual.');
          return;
        }

        pasangKombobox();
        ketKelas.textContent = 'Pilih kelas dari daftar, atau ketik untuk mencari.';
      })
      .catch(function () {
        modeManual('Daftar kelas tidak dapat dimuat — isi manual.');
      });
  }

  el('kelas').addEventListener('input', function () {
    if (!daftarKelas.length) return;

    renderKelas(saringKelas(el('kelas').value));
    daftarKelasEl.hidden = false;

    if (el('kelas').getAttribute('role') === 'combobox') {
      el('kelas').setAttribute('aria-expanded', 'true');
    }
  });

  el('kelas').addEventListener('focus', function () {
    if (daftarKelas.length) bukaKelas();
  });

  el('kelas').addEventListener('blur', function () {
    // Ejaan dirapikan saat meninggalkan kolom, bukan tiap ketikan — kalau
    // tidak, huruf yang sedang diketik akan direbut di tengah jalan.
    const kanonik = cariKelas(el('kelas').value);
    if (kanonik) el('kelas').value = kanonik.nama;

    tutupKelas();
  });

  el('kelas').addEventListener('keydown', function (e) {
    if (!daftarKelas.length) return;

    if (e.key === 'ArrowDown') {
      e.preventDefault();
      if (daftarKelasEl.hidden) bukaKelas();
      else sorotKelas(sorotanKelas < 0 ? 0 : sorotanKelas + 1);
    } else if (e.key === 'ArrowUp') {
      e.preventDefault();
      sorotKelas(sorotanKelas < 0 ? opsiKelas.length - 1 : sorotanKelas - 1);
    } else if (e.key === 'Escape') {
      if (!daftarKelasEl.hidden) {
        e.preventDefault();
        tutupKelas();
      }
    } else if (e.key === 'Enter' && !daftarKelasEl.hidden) {
      // Enter hanya "ditelan" kalau ada yang bisa dipilih. Kalau tidak,
      // biarkan lewat supaya tetap bisa maju ke langkah berikutnya — dan
      // aturan ketat di periksaLangkah1 yang menangkap nilainya.
      const pilihan = sorotanKelas >= 0
        ? opsiKelas[sorotanKelas]
        : (opsiKelas.length === 1 ? opsiKelas[0] : null);

      if (pilihan) {
        e.preventDefault();
        pilihKelas(pilihan.dataset.nama);
      }
    }
  });

  /* ---------------------------------------------------------------
     Donasi & kontribusi operasional
     --------------------------------------------------------------- */
  // Pemisah ribuan dinyalakan sebelum pendengar 'input' di bawah, supaya nilai
  // medan sudah rapi saat ringkasan biaya membacanya.
  pasangUang(inputDonasi);
  pasangUang(inputOperasional);

  function tandaiNominalCepat() {
    const nilai = angkaUang(inputDonasi.value);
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
      // Lewat rapikanUang() supaya tombol nominal cepat menghasilkan tampilan
      // yang sama persis dengan hasil ketikan tangan.
      inputDonasi.value = rapikanUang(b.dataset.nominal);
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
    const donasi = angkaUang(inputDonasi.value);
    const operasional = angkaUang(inputOperasional.value);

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

    // Pemisah ribuan dibuang DI SINI, bukan saat mengetik, supaya medan tidak
    // pernah berubah tampilan selama pendaftar masih mengisi — termasuk saat
    // validasi gagal dan mereka tetap di halaman ini.
    //
    // Baris ini satu-satunya tempat formulir benar-benar terkirim: setiap jalur
    // di atasnya memanggil preventDefault() lalu berhenti.
    kupasUang(inputDonasi);
    kupasUang(inputOperasional);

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
