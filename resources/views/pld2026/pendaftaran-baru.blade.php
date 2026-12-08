@extends('pld2026.layout-baru')

@section('judul', 'Pendaftaran — Palestine Day 2026')
@section('subjudul', 'Formulir Pendaftaran')

{{-- Halaman ini menampilkan galatnya tepat di bawah kolom yang salah, jadi
     ringkasan galat milik layout dimatikan supaya tiap pesan tidak muncul
     dua kali. Lihat penjaganya di layout.blade.php. --}}
@section('galat-sendiri', 'ya')

@push('kepala')
<meta name="description" content="Formulir pendaftaran Palestine Day 2026 — Rekor MURI Macrame Bernuansa Palestina.">
<style>
  /* ==================================================================
     WIZARD PENDAFTARAN
     ==================================================================
     Semua aturan di bawah hanya menyala kalau formulir berkelas .wiz, dan
     kelas itu dipasang oleh JavaScript. Sebelum JS jalan — termasuk kalau
     JS gagal dimuat — ketiga panel tampil bersambung seperti halaman
     biasa, dan bilah bawah tetap jadi tombol kirim yang berfungsi.
     Itu sebabnya bilah di bawah tidak boleh disembunyikan di markup. */

  .pisah{border:none;border-top:1px dashed var(--fiber-100);margin:18px 0}

  /* Judul untuk blok yang bukan satu kolom (mis. daftar peserta), jadi
     tidak bisa memakai label. Disamakan dengan .field label. */
  .judul-field{display:block;font-size:.79rem;font-weight:600;margin-bottom:6px;color:#3d2b1f}
  .tersembunyi{display:none}

  /* ---------- PENUNJUK LANGKAH ---------- */
  /* Menempel tepat di bawah header. Tingginya diukur JS dan dititipkan
     lewat --wiz-atas, jadi tidak ada angka ajaib kalau header berubah. */
  .wiz-penunjuk{display:none}
  .wiz .wiz-penunjuk{
    display:flex;
    position:sticky;top:var(--wiz-atas, 60px);z-index:20;
    background:rgba(255,255,255,.95);
    backdrop-filter:blur(10px);-webkit-backdrop-filter:blur(10px);
  }

  /* ---------- PANEL LANGKAH ---------- */
  .wiz .wiz-isi{display:none}
  .wiz .wiz-isi.aktif{display:block}

  /* ---------- BILAH TOTAL ---------- */
  /* position:sticky, bukan fixed. Bilah ini anak terakhir formulir, jadi ia
     menempel di dasar layar selama formulir digulir lalu duduk di tempat
     aslinya saat ujung formulir tercapai. Lebarnya ikut kontainer — jadi
     tetap benar saat .main-container jadi kartu mengambang di >=900px —
     tanpa perlu media query sama sekali. */
  .wiz-bilah{
    position:sticky;bottom:0;z-index:30;
    margin:14px 16px 0;padding:10px 12px;
    display:flex;align-items:center;gap:10px;
    background:rgba(255,255,255,.97);
    backdrop-filter:blur(10px);-webkit-backdrop-filter:blur(10px);
    border:1px solid var(--fiber-100);border-radius:var(--radius);
    box-shadow:0 -6px 20px rgba(107,74,43,.10);
  }
  .wiz-total{display:none;flex:1 1 auto;min-width:0}
  .wiz .wiz-total{display:block}
  .wiz-total .label{
    display:block;font-size:.62rem;font-weight:700;color:var(--muted);
    letter-spacing:.05em;text-transform:uppercase;
  }
  .wiz-total .nilai{
    display:block;font-size:1rem;font-weight:800;color:var(--purple-teks);line-height:1.25;
  }
  .wiz-bilah .btn-utama{flex:0 0 auto;width:auto;min-height:46px;padding:0 20px;font-size:.84rem}
  .wiz-mundur {
    display: none;
    flex: 0 0 auto;
    width: 46px; /* Dibuat sama dengan min-height agar jadi lingkaran sempurna */
    min-height: 46px;
    padding: 0; /* Padding di-nol-kan agar ikon pas di tengah */
    align-items: center;
    justify-content: center;
    background-color: #fff;
    background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='20' height='20' viewBox='0 0 24 24' fill='none' stroke='%23333333' stroke-width='2.5' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpath d='M19 12H5'/%3E%3Cpath d='M12 19l-7-7 7-7'/%3E%3C/svg%3E");
    background-repeat: no-repeat;
    background-position: center;
    border: 1.5px solid var(--fiber-200);
    border-radius: 999px;
    color: transparent; /* Menyembunyikan teks bawaan jika ada */
    font-size: 0;
    cursor: pointer;
}
  .wiz .wiz-mundur.tampil{display:inline-flex}

  /* ---------- GALAT PER KOLOM ---------- */
  .field.salah input,.field.salah select{border-color:var(--merah)}
  .field.salah input:focus,.field.salah select:focus{
    box-shadow:0 0 0 3px rgba(192,57,43,.14);
  }
  .peserta.salah input{border-color:var(--merah)}
  .galat{
    font-size:.71rem;font-weight:600;color:var(--merah);
    margin:5px 0 0;line-height:1.5;
  }

  /* ---------- PENJELASAN YANG DILIPAT ---------- */
  /* Paragraf panjang dipindah ke sini supaya layar tetap ringkas.
     <details> asli, jadi tetap bisa dibuka walau JS mati. */
  .bantuan-rinci{margin:7px 0 0}
  .bantuan-rinci > summary{
    display:inline-flex;align-items:center;gap:6px;cursor:pointer;
    list-style:none;font-size:.91rem;font-weight:700;color:var(--purple-teks);
  }
  .bantuan-rinci > summary::-webkit-details-marker{display:none}
  .bantuan-rinci > summary::before{
    content:"?";flex:0 0 auto;
    width:16px;height:16px;border-radius:50%;
    display:inline-flex;align-items:center;justify-content:center;
    background:var(--fiber-100);color:var(--fiber-800);
    font-size:.62rem;font-weight:800;
  }
  .bantuan-rinci[open] > summary::before{background:var(--purple-1);color:#4a1a5c}
  .bantuan-rinci .isi{font-size:.72rem;color:var(--muted);line-height:1.6;margin:7px 0 0}

  /* ---------- REKAP BIAYA DI LANGKAH 2 ---------- */
  .hitung{
    display:flex;align-items:center;justify-content:space-between;gap:10px;
    padding:11px 12px;margin-bottom:14px;
    background:var(--fiber-50);border:1px dashed var(--fiber-200);border-radius:11px;
    font-size:.78rem;color:var(--fiber-800);
  }
  .hitung strong{font-weight:800;color:var(--purple-teks);font-size:.88rem}

  /* ---------- TAUTAN "UBAH" DI LANGKAH KONFIRMASI ---------- */
  .ringkas .grup h3{display:flex;align-items:center;justify-content:space-between;gap:8px}
  .tukar{
    background:none;border:0;padding:0;cursor:pointer;font-family:inherit;
    font-size:.7rem;font-weight:700;color:var(--purple-teks);text-transform:none;letter-spacing:0;
  }

  /* ---------- DAFTAR KELAS (COMBOBOX) ---------- */
  /* #kelas adalah elemen yang SAMA seperti sebelumnya — hanya <input
     type="text">. JS menambahkan perilaku combobox di atasnya, bukan
     mengganti elemennya, supaya seluruh kode yang sudah memegang #kelas
     (validasi, ringkasan, fokus-galat) tetap bekerja tanpa disentuh. */
  #field-kelas{position:relative}
  .kelas-daftar{
    position:absolute;left:0;right:0;top:100%;z-index:40;margin-top:4px;
    max-height:240px;overflow-y:auto;
    background:#fff;border:1px solid var(--fiber-200);border-radius:10px;
    box-shadow:0 10px 24px rgba(107,74,43,.14);
  }
  /* Bilah bawah dan penunjuk langkah juga sticky (z-index 30 dan 20) — daftar
     ini harus menumpuk di atas keduanya. */
  .kelas-daftar[hidden]{display:none}
  .kelas-opsi{padding:10px 12px;font-size:.84rem;color:var(--dark);cursor:pointer;line-height:1.35}
  .kelas-opsi:hover,.kelas-opsi.aktif{background:var(--fiber-50)}
  .kelas-opsi .tingkat{display:block;font-size:.68rem;color:var(--muted);margin-top:2px}
  .kelas-kosong{padding:10px 12px;font-size:.78rem;color:var(--muted)}

  /* ==================================================================
     PENANDA KARTU
     ==================================================================
     Kartu-kartu di halaman ini dulunya satu kartu panjang, sekarang
     dipisah per bagian. Supaya batas antar bagian tetap terbaca sekilas
     — dan supaya tujuh kartu putih yang bertumpuk tidak terbaca sebagai
     satu blok abu-abu — tiap kartu diberi penanda sendiri: ada yang pita
     warna di tepi atas, ada yang garis tebal di kiri, ada yang tepinya
     putus-putus, ada yang bidangnya diwarnai penuh.

     Yang berubah HANYA penandanya. Susunan, urutan, dan isi kartu tidak
     disentuh sama sekali — tiap penanda ditulis dengan menumpuk di ATAS
     .kartu dari layout, bukan menggantinya. */
  /* Warnanya dari --pita, dan --pita SENGAJA tidak diberi nilai di sini:
     kalau nilainya ditulis di aturan ini juga, specificity-nya (dua kelas)
     selalu menang atas aturan warna per-kartu di bawah (satu kelas) — dan
     pitanya diam-diam kembali jadi krem di semua kartu. */
  .kartu.v-pita{padding-top:24px}
  .kartu.v-pita::after{
    content:"";position:absolute;left:0;right:0;top:0;height:8px;
    background:var(--pita,var(--fiber-100));
    border-bottom:2px solid rgba(46,43,33,.14);
  }

  /* --- Identitas & Peserta: pita ungu, tangga ungu di sudut kanan bawah --- */
  .v-identitas{--pita:var(--pld-ungu)}
  .v-identitas::before{
    background-image:url('{{ asset('assets/images/pld2026/shapes/shape_2.png') }}');
    background-position:right -40px bottom -34px;background-size:110px 110px;
    filter:blur(4px);opacity:.26;
  }

  /* --- Biaya Pendaftaran: kertas struk — bidang oranye muda, tepi oranye,
         dan baris hitungan jadi kotak putih bergaris putus-putus. --- */
  .v-biaya{background:#FFF6DA;border-color:var(--pld-oranye)}
  .v-biaya::before{
    background-image:url('{{ asset('assets/images/pld2026/shapes/shape_9.png') }}');
    background-position:right -44px top -40px;background-size:118px 118px;
    filter:blur(5px);opacity:.26;
  }
  .v-biaya .hitung{
    background:#fff;border:2px dashed var(--pld-oranye);border-radius:14px;
    margin-bottom:0;
  }

  /* --- Donasi Palestine Day: satu-satunya kartu bergaris tepi tebal, di
         kiri, hijau limau — bagian yang wajib diisi justru yang paling
         menonjol. --- */
  .v-donasi{border-left:6px solid var(--pld-limau)}
  .v-donasi::before{
    background-image:url('{{ asset('assets/images/pld2026/shapes/shape_1.png') }}');
    background-position:right -30px top -28px;background-size:112px 112px;
    filter:blur(3px);opacity:.3;
  }
  .v-donasi > h2{font-size:1.14rem}

  /* --- Kontribusi Operasional: paling redup dari ketiganya, dan memang
         disengaja — isinya opsional, jadi tidak boleh berebut perhatian
         dengan Donasi di atasnya. --- */
  .v-opsional{background:#F3FAFF;border-style:dashed;border-color:var(--pld-biru);box-shadow:none}
  .v-opsional::before{
    background-image:url('{{ asset('assets/images/pld2026/shapes/shape_5.png') }}');
    background-position:right -46px bottom -40px;background-size:120px 120px;
    filter:blur(5px);opacity:.24;
  }
  .v-opsional > h2{color:#0A5478}

  /* --- Konfirmasi: pita biru, hiasan awan bawaan .kartu dibiarkan. --- */
  .v-konfirmasi{--pita:var(--pld-biru)}

  /* --- Pernyataan: krem dengan tepi pink — dibedakan dari Konfirmasi di
         atasnya yang putih, supaya dua kartu berturut-turut tidak menyatu. --- */
  .v-pernyataan{background:var(--fiber-50);border-color:var(--pld-pink)}
  .v-pernyataan::before{
    background-image:url('{{ asset('assets/images/pld2026/shapes/shape_8.png') }}');
    background-position:right -34px top -30px;background-size:106px 106px;
    filter:blur(4px);opacity:.26;
  }

  /* --- Merchandise: satu-satunya kartu berwarna penuh di halaman ini.
         Ia ajakan, bukan isian formulir, jadi memang beda sendirian. --- */
  .v-merch{background:var(--pld-kuning);border-color:var(--dark);box-shadow:0 5px 0 rgba(46,43,33,.2)}
  .v-merch::before{
    background-image:url('{{ asset('assets/images/pld2026/shapes/shape_4.png') }}');
    background-position:right -28px top -26px;background-size:108px 108px;
    filter:blur(3px);opacity:.3;
  }
  .v-merch .ket{color:#5A4200;margin:0}
  .tautan-merch{color:#5A4200;font-weight:800;text-decoration:underline}

  /* ---------- TANDA WAJIB & OPSIONAL DI JUDUL KARTU ---------- */
  /* Layout hanya mengatur .wajib/.opsional untuk label di dalam .field,
     sehingga tanda bintang di judul kartu — justru yang paling perlu
     terlihat — tidak pernah berwarna. Aturan di bawah melengkapinya.

     Keduanya diganti ke font teks: judul kartu memakai Mrs Beasley, dan
     tanda baca di font display itu terbaca sebagai bagian dari huruf. */
  .kartu > h2 .wajib{
    color:var(--merah);font-family:var(--font-teks);
    font-size:1.05rem;font-weight:800;line-height:1;
  }
  /* Lencana, bukan teks dalam kurung: "opsional" harus terbaca sebagai
     label status, bukan sebagai lanjutan judulnya. */
  .kartu > h2 .opsional{
    display:inline-block;padding:3px 9px;border-radius:999px;
    background:var(--fiber-50);border:1px dashed var(--fiber-200);color:var(--fiber-600);
    font-family:var(--font-teks);font-size:.6rem;font-weight:700;
    letter-spacing:.06em;text-transform:uppercase;
  }

  /* ---------- KETERANGAN DI BARIS PESERTA ---------- */
  /* Nama peserta di kategori Internal diambil dari daftar siswa kelas yang
     dipilih, dan itu tidak terbaca dari kolomnya sendiri — kolomnya cuma
     bermodal placeholder "Nama lengkap". Catatannya karena itu ditempeli
     di baris pertama, dalam bentuk yang sengaja berbeda dari labelnya. */
  .peserta .label-peserta{display:flex;align-items:baseline;flex-wrap:wrap;gap:6px;min-width:0}
  .peserta .catatan-kelas{
    font-family:var(--font-teks);font-size:.66rem;font-weight:600;
    color:var(--purple-teks);background:rgba(201,174,247,.28);
    border-radius:999px;padding:2px 8px;line-height:1.5;
  }
</style>
@endpush

@section('konten')

<div class="page-head">
  <span class="tanda">Pendaftaran</span>
  <h1>Formulir Pendaftaran</h1>
  <p>Palestine Day 2026 — Rekor MURI Macrame Bernuansa Palestina</p>
</div>

@if ($pendaftaranDitutup)

  {{-- Formulir tidak dirender sama sekali. Menampilkan formulir yang pasti
       ditolak saat dikirim hanya membuang waktu pendaftar. --}}
  <div class="alert alert-error">
    Pendaftaran sudah ditutup, sampai bertemu di Puncak Palestine Day
    @if ($tanggalAcara) pada hari <strong>{{ $tanggalAcara }}</strong>@endif.<br>
    Apabila ada pertanyaan silakan hubungi Admin Palestine Day 2026.
  </div>

@else

  @if ($batasPendaftaran)
    <div class="alert alert-info">
      Batas pendaftaran
      <strong>{{ $batasPendaftaran->translatedFormat('j F Y') }},
      {{ $batasPendaftaran->format('H.i') }} WIB</strong>.
    </div>
  @endif

  <form method="POST" action="{{ route('pld2026.pendaftaran.simpan') }}" id="form-pendaftaran">
    @csrf

    {{-- Penunjuk langkah memakai komponen .langkah yang sama dengan halaman
         cara pembayaran, jadi keduanya terbaca sebagai satu alur. --}}
    <div class="langkah wiz-penunjuk">
      <div class="titik kini"><span class="lingkaran">1</span><span class="nama">Identitas</span></div>
      <div class="titik"><span class="lingkaran">2</span><span class="nama">Biaya</span></div>
      <div class="titik"><span class="lingkaran">3</span><span class="nama">Konfirmasi</span></div>
    </div>

    {{-- ==============================================================
         LANGKAH 1 — IDENTITAS & PESERTA
         ============================================================== --}}
    <div class="wiz-isi aktif" id="langkah-1">
      <div class="kartu v-pita v-identitas">
        <h2>Identitas &amp; Peserta</h2>

        <div class="field @error('email') salah @enderror">
          <label for="email">Email <span class="wajib">*</span></label>
          <input type="email" name="email" id="email" value="{{ old('email') }}"
                 placeholder="nama@email.com" autocomplete="email" inputmode="email"
                 maxlength="150" required>
          <p class="bantuan penting">Konfirmasi dan tautan akses pendaftaran dikirim ke email ini.</p>
          @error('email')<p class="galat">{{ $message }}</p>@enderror
        </div>

        <div class="field @error('no_kontak') salah @enderror">
          <label for="no_kontak">Nomor WhatsApp <span class="wajib">*</span></label>
          <input type="tel" name="no_kontak" id="no_kontak" value="{{ old('no_kontak') }}"
                 placeholder="08xxxxxxxxxx" autocomplete="tel" inputmode="tel"
                 maxlength="25" required>
          {{-- Bentuk yang akan tersimpan, ditampilkan begitu kolomnya
               ditinggalkan. Nomor yang salah ketik membuat tiket tidak
               pernah sampai, dan pendaftar baru tahu keesokan harinya. --}}
          <p class="bantuan" id="petunjuk-kontak" hidden></p>
          @error('no_kontak')<p class="galat">{{ $message }}</p>@enderror
        </div>

        <div class="field @error('kategori_peserta') salah @enderror">
          <label>Kategori Peserta <span class="wajib">*</span></label>
          <div class="pilihan" id="pilihan-kategori">
            @php $kategoriTerpilih = old('kategori_peserta', 'internal'); @endphp
            <label class="{{ $kategoriTerpilih === 'internal' ? 'aktif' : '' }}">
              <input type="radio" name="kategori_peserta" value="internal"
                     {{ $kategoriTerpilih === 'internal' ? 'checked' : '' }}>
              <span>
                Internal Sekolah Rabbani
                <span class="sub">Siswa/Orang Tua atau Sivitas Sekolah Rabbani</span>
              </span>
            </label>
            <label class="{{ $kategoriTerpilih === 'eksternal' ? 'aktif' : '' }}">
              <input type="radio" name="kategori_peserta" value="eksternal"
                     {{ $kategoriTerpilih === 'eksternal' ? 'checked' : '' }}>
              <span>
                Eksternal Sekolah Rabbani
                <span class="sub">Dari luar Sekolah Rabbani</span>
              </span>
            </label>
          </div>
          @error('kategori_peserta')<p class="galat">{{ $message }}</p>@enderror
        </div>

        <hr class="pisah">

        <div class="field @error('kota') salah @enderror">
          <label for="kota">Kota / Sekolah Rabbani <span class="wajib">*</span></label>
          <select name="kota" id="kota" required>
            <option value="">— Pilih kota —</option>
            @foreach ($daftarKota as $kota)
              <option value="{{ $kota }}" {{ old('kota') === $kota ? 'selected' : '' }}>Sekolah Rabbani {{ $kota }}</option>
            @endforeach
          </select>
          @error('kota')<p class="galat">{{ $message }}</p>@enderror
        </div>

        <div class="field @error('unit') salah @enderror">
          <label for="unit">Unit Sekolah Rabbani <span class="wajib">*</span></label>
          <select name="unit" id="unit" required disabled>
            <option value="">— Pilih kota terlebih dahulu —</option>
          </select>
          {{-- Isinya berganti sendiri mengikuti kategori, jadi perubahan itu
               perlu diumumkan ke pembaca layar. --}}
          <p class="bantuan" id="ket-unit" aria-live="polite"></p>
          @error('unit')<p class="galat">{{ $message }}</p>@enderror
        </div>

        {{-- Kelas HANYA untuk kategori Internal. Tidak dirender dengan
             .tersembunyi dari server: kategori bawaannya internal, dan
             menyembunyikannya di markup akan membuat kolom wajib ini tak
             terjangkau kalau JS gagal dimuat. JS yang menyembunyikannya
             saat kategori berpindah ke eksternal. --}}
        <div class="field @error('kelas') salah @enderror" id="field-kelas">
          <label for="kelas">Kelas <span class="wajib">*</span></label>
          {{-- Dirender sebagai kotak teks biasa. Atribut combobox (role,
               aria-expanded, aria-controls, aria-autocomplete) TIDAK ditulis
               di sini karena baru dipasang JS saat daftarnya benar-benar
               berhasil dimuat. Mengumumkan combobox padahal tanpa JS ini
               cuma kotak teks akan menyesatkan pembaca layar — prinsip yang
               sama dengan kelas .wiz yang juga dipasang JS. --}}
          <input type="text" name="kelas" id="kelas" value="{{ old('kelas') }}"
                 placeholder="Contoh: 4A" maxlength="50" autocomplete="off">
          {{-- Diletakkan SESUDAH input: fokuskanGalat() mencari 'input, select'
               di dalam .field dan harus menemukan kotak teksnya lebih dulu. --}}
          <div class="kelas-daftar" id="kelas-daftar" hidden></div>
          <p class="bantuan" id="ket-kelas" aria-live="polite">Kit Macrame diserahkan melalui Wali Kelas.</p>
          @error('kelas')<p class="galat">{{ $message }}</p>@enderror
        </div>

        <hr class="pisah">

        <div class="field">
          <span class="judul-field">Daftar Peserta <span class="wajib">*</span></span>

          {{-- Diisi JS. Tanpa JS wadah ini kosong dan server menolaknya
               dengan "Minimal satu peserta harus diisi." — sama seperti
               sebelum halaman ini diubah. --}}
          <div id="wadah-peserta"></div>

          <button type="button" class="btn-tambah" id="btn-tambah-peserta">+ Tambah Peserta</button>
          <p class="bantuan">Maksimal <span id="teks-maks">{{ $maksPeserta }}</span> peserta. Tersisa <span id="teks-sisa">{{ $maksPeserta }}</span>.</p>
          @error('peserta')<p class="galat">{{ $message }}</p>@enderror
        </div>
      </div>
    </div>

    {{-- ==============================================================
         LANGKAH 2 — BIAYA & DONASI
         ============================================================== --}}
    <div class="wiz-isi" id="langkah-2">
      <div class="kartu v-biaya">
        <h2>Biaya Pendaftaran</h2>

        <div class="hitung">
          <span><span id="hitung-jumlah">1</span> peserta × {{ 'Rp ' . number_format($biayaPerOrang, 0, ',', '.') }}</span>
          <strong id="hitung-biaya">Rp 0</strong>
        </div>
      </div>

      <div class="kartu v-donasi">
        <h2>Donasi Palestine Day <span class="wajib">*</span></h2>
        <div class="field @error('donasi') salah @enderror">
          {{-- type="text", bukan "number": medan number menolak nilai bertitik
               sehingga "100.000" tidak mungkin ditampilkan di sana. Pemisah
               ribuannya dipasang JS; tanpa JS medan ini berisi angka murni dan
               tetap mengirim angka murni. value sengaja TIDAK diformat di
               server supaya keadaan tanpa JS itu tetap benar. --}}
          <input type="text" name="donasi" id="donasi" value="{{ old('donasi') }}"
                 inputmode="numeric" autocomplete="off" data-uang
                 enterkeyhint="next"
                 placeholder="Berikan Donasi Terbaik." required>
          <div class="nominal-cepat" style="margin-top:8px;" id="cepat-donasi">
            @foreach ($donasiCepat as $nominal)
              <button type="button" data-nominal="{{ $nominal }}">Rp {{ number_format($nominal, 0, ',', '.') }}</button>
            @endforeach
            <button type="button" data-nominal="lainnya">Lainnya</button>
          </div>
          {{-- <p class="bantuan"><span id="jml-donasi">Rp 0</span></p> --}}
          @error('donasi')<p class="galat">{{ $message }}</p>@enderror

          <details class="bantuan-rinci">
            <summary>Ke mana donasinya disalurkan?</summary>
            <p class="isi">
              Donasi Palestine Day 2026 disalurkan untuk Kemanusiaan Palestina dan Beasiswa Pendidikan.
            </p>
          </details>
        </div>
      </div>
      
      <div class="kartu v-opsional">
        {{-- for= dilepas: <h2> bukan elemen label, dan pasangan for/id di
             situ tidak pernah menghubungkan apa pun ke kolomnya. --}}
        <h2>Kontribusi Operasional <span class="opsional">opsional</span></h2>

        <div class="field @error('operasional') salah @enderror">
          <input type="text" name="operasional" id="operasional" value="{{ old('operasional') }}"
                 inputmode="numeric" autocomplete="off" data-uang
                 placeholder="Boleh dikosongkan">
          <p class="bantuan">Kontribusi untuk operasional kegiatan.</p>
          @error('operasional')<p class="galat">{{ $message }}</p>@enderror
        </div>
      </div>
    </div>

    {{-- ==============================================================
         LANGKAH 3 — KONFIRMASI
         ============================================================== --}}
    <div class="wiz-isi" id="langkah-3">
      <div class="kartu v-pita v-konfirmasi">
        <h2>Konfirmasi</h2>
        <p class="ket">Periksa kembali sebelum mengirim. Data yang sudah terkirim tidak dapat diubah sendiri.</p>

        <div class="ringkas">
          <div class="grup">
            <h3>Identitas <button type="button" class="tukar" data-ke="1">Ubah</button></h3>
            <div class="baris"><span class="label">Email</span><span class="nilai" id="rv-email">—</span></div>
            <div class="baris"><span class="label">WhatsApp</span><span class="nilai" id="rv-kontak">—</span></div>
            <div class="baris"><span class="label">Kategori</span><span class="nilai" id="rv-kategori">—</span></div>
          </div>

          <div class="grup">
            <h3>Peserta <button type="button" class="tukar" data-ke="1">Ubah</button></h3>
            <div class="baris"><span class="label">Kota / Sekolah</span><span class="nilai" id="rv-kota">—</span></div>
            <div class="baris"><span class="label">Unit</span><span class="nilai" id="rv-unit">—</span></div>
            <div class="baris tersembunyi" id="rv-baris-kelas"><span class="label">Kelas</span><span class="nilai" id="rv-kelas">—</span></div>
            <div id="rv-peserta"><p class="ket" style="margin:0">Belum ada peserta.</p></div>
          </div>

          <div class="grup">
            <h3>Rincian Biaya <button type="button" class="tukar" data-ke="2">Ubah</button></h3>
            <div class="baris"><span class="label">Jumlah Peserta</span><span class="nilai" id="rv-jumlah">0 orang</span></div>
            <div class="baris"><span class="label">Biaya Pendaftaran</span><span class="nilai" id="rv-biaya">Rp 0</span></div>
            <div class="baris"><span class="label">Donasi Palestine Day</span><span class="nilai" id="rv-donasi">Rp 0</span></div>
            <div class="baris"><span class="label">Kontribusi Operasional</span><span class="nilai" id="rv-operasional">Rp 0</span></div>
            <div class="total"><span>Total</span><span id="rv-total">Rp 0</span></div>
            <p class="bantuan" style="margin-top:8px">
              Belum termasuk <strong>kode unik pembayaran</strong>, yang ditambahkan otomatis
              setelah pendaftaran terkirim.
            </p>
          </div>
        </div>
      </div>

      <div class="kartu v-pernyataan">
        <h2>Pernyataan</h2>
        <div class="pernyataan">
          <label>
            <input type="checkbox" name="setuju_kebenaran" id="setuju_kebenaran" value="1" {{ old('setuju_kebenaran') ? 'checked' : '' }}>
            <span>Saya menyatakan bahwa data yang saya isi benar dan bersedia mengikuti kegiatan
              Pembuatan Macrame Bernuansa Palestina dalam rangka Palestine Day 2026 dan
              pemecahan rekor MURI.</span>
          </label>
          <label>
            <input type="checkbox" name="setuju_dokumentasi" id="setuju_dokumentasi" value="1" {{ old('setuju_dokumentasi') ? 'checked' : '' }}>
            <span>Saya bersedia mengikuti kegiatan dan memahami bahwa kegiatan dapat
              didokumentasikan untuk keperluan dokumentasi dan publikasi Palestine Day 2026.</span>
          </label>
          @error('setuju_kebenaran')<p class="galat">{{ $message }}</p>@enderror
          @error('setuju_dokumentasi')<p class="galat">{{ $message }}</p>@enderror
        </div>
      </div>

      <div class="kartu v-merch">
        <p class="ket" style="margin:0">
          Ingin merchandise Palestine Day 2026?
          {{-- Warnanya dari kelas, bukan style inline: kartunya berbidang
               kuning penuh, dan tautan ungu di atas kuning tidak lagi
               memenuhi kontras begitu penandanya berubah. --}}
          <a class="tautan-merch" href="{{ $merchandiseUrl }}">Kunjungi halaman merchandise</a>.
        </p>
      </div>
    </div>

    {{-- Anak terakhir <form>, dan itu disengaja: position:sticky di sini
         membuatnya menempel di dasar layar sepanjang formulir digulir,
         lalu berhenti sendiri di ujung formulir. --}}
    <div class="wiz-bilah">
      <div class="wiz-total" aria-live="polite">
        <span class="label">Total</span>
        <span class="nilai" id="bar-total">Rp 0</span>
      </div>
      <button type="button" class="wiz-mundur" id="btn-mundur"></button>
      <button type="submit" class="btn-utama" id="btn-aksi">Kirim Pendaftaran</button>
    </div>
  </form>

@endif

@endsection

@push('skrip')
<script>
(function () {
  'use strict';

  @include('pld2026._uang-baru')

  const BIAYA_PER_ORANG = {{ (int) $biayaPerOrang }};
  const MAKS_PESERTA     = {{ (int) $maksPeserta }};
  const KOTA_TERPILIH    = @json(old('kota'));
  const UNIT_TERPILIH    = @json(old('unit'));
  const KELAS_TERPILIH   = @json(old('kelas'));
  const PESERTA_LAMA     = @json(array_values(old('peserta', [])));
  const URL_UNIT         = @json(route('pld2026.api.unit', ['kota' => '__KOTA__']));
  const URL_KELAS        = @json(route('pld2026.api.kelas', ['unit' => '__UNIT__']));

  @php
    // Galat server untuk baris peserta: kuncinya "peserta.0.nama_lengkap",
    // dst. Dipetakan ke nomor baris supaya bisa ditempelkan ke baris yang
    // benar setelah barisnya dibangun ulang oleh JS.
    $galatPeserta = [];
    foreach ($errors->keys() as $kunci) {
        if (preg_match('/^peserta\.(\d+)\.nama_lengkap$/', $kunci, $cocok)) {
            $galatPeserta[(int) $cocok[1]] = $errors->first($kunci);
        }
    }

    // Langkah mana yang harus dibuka saat halaman dimuat ulang karena
    // validasi server gagal. Dicari dari galat pertama yang ada.
    $petaLangkah = [
        1 => ['email', 'no_kontak', 'kategori_peserta', 'kota', 'unit', 'kelas', 'peserta'],
        2 => ['donasi', 'operasional'],
        3 => ['setuju_kebenaran', 'setuju_dokumentasi'],
    ];
    $langkahGalat = 1;
    foreach ($petaLangkah as $nomor => $awalan) {
        foreach ($errors->keys() as $kunci) {
            foreach ($awalan as $a) {
                if ($kunci === $a || strpos($kunci, $a . '.') === 0) {
                    $langkahGalat = $nomor;
                    break 3;
                }
            }
        }
    }
  @endphp

  const GALAT_PESERTA = @json($galatPeserta);
  const LANGKAH_GALAT = {{ (int) $langkahGalat }};

  const el = (id) => document.getElementById(id);

  /* ---------------------------------------------------------------
     NOMOR WHATSAPP — ATURANNYA DISALIN DARI SERVER, BUKAN DITULIS ULANG
     ---------------------------------------------------------------
     Pola dan kalimat galatnya datang dari Pld2026Uang lewat direktif json_encode-nya, supaya
     pendaftar tidak pernah membaca dua penjelasan berbeda untuk satu
     kesalahan yang sama: yang satu dari skrip ini sebelum formulir dikirim,
     yang satu dari server sesudahnya.

     Yang di sini hanya mempercepat koreksi. Yang menentukan tetap server —
     normalisasiKontak() dan pesanKontak() di sisi PHP.
     --------------------------------------------------------------- */
  const POLA_KONTAK = @json(\App\Services\Pld2026Uang::POLA_KONTAK);
  const PESAN_KONTAK = @json(\App\Services\Pld2026Uang::PESAN_KONTAK);

  function normalisasiKontak(nomor) {
    const angka = String(nomor).replace(/[^0-9]/g, '');

    if (angka.indexOf('0') === 0) return '62' + angka.slice(1);
    if (angka.indexOf('8') === 0) return '62' + angka;
    if (angka.indexOf('620') === 0) return '62' + angka.slice(3);
    if (angka.indexOf('628') === 0) return angka;

    return angka;
  }

  function kontakSah(nomor) {
    return new RegExp(POLA_KONTAK.replace(/^\//, '').replace(/\/$/, '')).test(normalisasiKontak(nomor));
  }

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
  const NAMA_TOMBOL = ['', 'Lanjut ke Biaya', 'Lanjut Konfirmasi', 'Kirim Pendaftaran'];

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
    else if (!kontakSah(wa.value)) g.push([wa, PESAN_KONTAK]);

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
      g.push([el('donasi'), 'Donasi Palestine Day wajib diisi, berikan donasi terbaikmu.']);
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
      const label = baris.querySelector('.label-peserta');

      // textContent, bukan innerHTML: menulis ulang labelnya sekaligus
      // membuang catatan kelas yang mungkin tertinggal dari penomoran
      // sebelumnya — jadi tidak perlu ada penghapusan terpisah di bawah.
      label.textContent = 'Peserta ' + (i + 1);

      // Kategori Internal mendaftar lewat kelas yang dipilih di kolom Kelas,
      // sedangkan kolom nama cuma bermodal placeholder "Nama lengkap" — tidak
      // ada satu pun petunjuk bahwa yang diminta adalah nama siswa dari kelas
      // itu. Catatannya ditempeli di Peserta 1, bagian yang paling perlu
      // dituntun karena satu pendaftaran biasanya berisi anak sendiri.
      if (i === 0 && internal) {
        const catatanKelas = document.createElement('span');
        catatanKelas.className = 'catatan-kelas';
        catatanKelas.textContent = 'Nama Siswa sesuai kelas yang dipilih';
        label.appendChild(catatanKelas);
      }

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
      ? ''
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
        ketKelas.textContent = 'Kit Macrame diserahkan melalui Wali Kelas.';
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

    // el('jml-donasi').textContent = rupiah(donasi);
    // el('jml-operasional').textContent = rupiah(operasional);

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

  /* ---------------------------------------------------------------
     NOMOR WHATSAPP — DIRAPIKAN SAAT MENINGGALKAN KOLOM
     ---------------------------------------------------------------
     Isi kolomnya sengaja TIDAK ditulis ulang menjadi "62…" di sini:
     pendaftar sering membandingkan apa yang baru diketiknya dengan nomor di
     ponselnya, dan angka yang berubah sendiri di bawah tangannya terbaca
     sebagai salah ketik yang diperbaiki mesin tanpa penjelasan. Bentuk
     simpannya cukup ditunjukkan di baris bawah kolomnya.
     --------------------------------------------------------------- */
  const kontak = el('no_kontak');

  if (kontak) {
    kontak.addEventListener('blur', function () {
      const petunjuk = el('petunjuk-kontak');
      const terisi = kontak.value.replace(/[^0-9]/g, '') !== '';

      if (!terisi) {
        if (petunjuk) petunjuk.hidden = true;
        return;
      }

      if (kontakSah(kontak.value)) {
        if (petunjuk) {
          petunjuk.hidden = false;
          petunjuk.textContent = 'Akan tersimpan sebagai ' + normalisasiKontak(kontak.value) + '.';
        }
        bersihkan(kontak);
        return;
      }

      if (petunjuk) petunjuk.hidden = true;
      tandai(kontak, PESAN_KONTAK);
    });
  }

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
</script>
@endpush
