@extends('pld2026.layout-baru')

@section('judul', 'Pendaftaran On The Spot — Palestine Day 2026')
@section('subjudul', 'Panel Panitia')

{{-- Galat ditampilkan tepat di bawah kolomnya masing-masing, jadi ringkasan
     bawaan layout dimatikan supaya tiap pesan tidak muncul dua kali. Ini juga
     yang membuat galat kredensial panitia sempat tampil dua kali sebelumnya —
     lihat catatan di panitia/masuk.blade.php. --}}
@section('galat-sendiri', 'ya')

@push('kepala')
  @include('pld2026._ots-lebar-baru')
@endpush

@section('konten')

@php
  // Kunci penyimpanan "peringatan awal sudah dibaca", DIKUNCI PER PANITIA.
  //
  // Peringatan itu isinya sama setiap hari, dan sebelumnya ia muncul di
  // setiap kali formulir dimuat — artinya satu klik wajib untuk setiap
  // pendaftar, berkali-kali lipat jumlah pendaftar yang dilayani. Yang
  // dibuang di sini bukan peringatannya melainkan pengulangannya: bunyinya
  // tetap utuh, dan bisa dibuka lagi kapan saja lewat tombol "Peringatan" di
  // bilah bawah maupun tombol "?" di strip atas.
  //
  // Dikunci per identitas panitia supaya tablet yang dipakai bergiliran tetap
  // memperlihatkannya kepada panitia berikutnya, dan disimpan di
  // sessionStorage — bukan localStorage — supaya perangkat pinjaman tidak
  // membawa penanda itu ke sesi berikutnya.
  //
  // Dihitung DI SINI, di luar ketiga cabang langkah, karena skrip di ujung
  // halaman ikut dirender di langkah konfirmasi dan hasil juga, sedangkan
  // modal peringatannya hanya ada di langkah formulir.
  $kunciPeringatan = 'pld2026.ots.peringatan.' . $panitia->identitas();
@endphp

{{-- ======================================================================
     LANGKAH 1 — FORMULIR
     ====================================================================== --}}
@if ($langkah === 'form')

  @php
    // Dipakai di beberapa tempat pada langkah formulir. Dihitung sekali di
    // sini supaya tidak ada dua tempat yang menjawab pertanyaan yang sama
    // dengan cara berbeda — perbandingan konstanta yang ditulis ulang adalah
    // cara paling umum sebuah kondisi mulai tidak sinkron.
    //
    // Dihitung DI DALAM cabang ini, bukan di atas: `lokasi` hanya dikirim
    // controller pada langkah formulir. Menaruhnya di atas membuat halaman
    // konfirmasi dan hasil gagal dirender dengan "Undefined variable $lokasi"
    // — di langkah yang memang tidak membutuhkannya.
    $adaLokasi = $lokasi['status'] === \App\Services\Pld2026Karyawan::DAPAT_LOKASI;

    // Baris peserta dirender DI SERVER, bukan hanya oleh JS seperti pada
    // formulir pendaftar. Alasannya berbeda: di sana halaman selalu dimuat
    // segar, sedangkan di sini halaman bisa kembali karena validasi gagal —
    // dan saat itu nama-nama yang sudah diketik harus masih ada. Server
    // merendernya dari old() supaya tidak ada satu pun nama yang hilang.
    //
    // Dihitung di sini, bukan di dalam blok peserta, karena bilah ringkasan di
    // bawah formulir ikut memakainya untuk angka awalnya.
    $pesertaLama = old('peserta');
    $namaLama = is_array($pesertaLama)
        ? array_values(array_map(fn ($p) => is_array($p) ? ($p['nama_lengkap'] ?? '') : '', $pesertaLama))
        : [];

    if ($namaLama === []) {
        $namaLama = [''];
    }

    // Angka awal bilah ringkasan, dihitung server dari isian yang dikembalikan
    // validasi. Skrip di ujung halaman akan menghitungnya ulang begitu panitia
    // mengetik, tetapi halaman yang baru terbuka harus SUDAH benar: bilah yang
    // sempat berbunyi "Rp 0" di depan antrean terbaca sebagai tagihan yang
    // gagal tersimpan.
    $rupiah = fn (int $angka) => 'Rp ' . number_format($angka, 0, ',', '.');

    $biayaAwal = $biayaPerOrang * count($namaLama);
    $donasiAwal = \App\Services\Pld2026Uang::nominalRupiah(old('donasi'));
    $operasionalAwal = \App\Services\Pld2026Uang::nominalRupiah(old('operasional'));
  @endphp

  <div class="page-head">
    <span class="tanda">Panel Panitia</span>
    <h1>Pendaftaran On The Spot</h1>
    <p>
      Untuk peserta yang datang langsung ke lokasi. Pendaftaran di sini
      langsung tercatat lunas, hadir, dan sudah menerima kit.
    </p>
  </div>

  {{-- Identitas panitia & unit kerja — dipadatkan jadi satu strip.
       Sebelumnya ini kartu berisi daftar empat baris plus paragraf penjelasan
       plus tombol keluar selebar kolom; tingginya seperempat layar untuk
       informasi yang dibaca sekali di awal hari. Yang perlu terlihat sambil
       bekerja hanya tiga: siapa yang tercatat, unit mana yang dipakai, dan
       bagaimana keluar. Sisanya pindah ke balik tombol "?". --}}
  <div class="ots-strip">
    <span class="inisial">{{ mb_strtoupper(mb_substr(trim((string) $panitia->nama_tampil), 0, 1)) }}</span>

    <span class="siapa">
      <b>{{ $panitia->nama_tampil }}</b>
      <small>{{ $panitia->identitas() }}</small>
    </span>

    {{-- Cip unit berubah warna saat unitnya harus dipilih manual. Itu
         satu-satunya keadaan yang perlu terbaca dari seberang meja: kalau
         warnanya normal, panitia boleh mengabaikan bagian Unit sepenuhnya. --}}
    @if ($adaLokasi)
      <span class="ots-cip">{{ $lokasi['unit_nama'] }} · {{ $lokasi['unit'] }}</span>
    @else
      <span class="ots-cip ragu">Unit dipilih manual</span>
    @endif

    <span class="aksi">
      <button type="button" class="btn-kecil bulat" id="btn-bantuan"
              title="Bantuan &amp; sumber unit" aria-label="Bantuan">?</button>

      {{-- Tombol keluar. Meja pendaftaran di lokasi biasanya dilayani
           bergiliran, dan satu tablet berpindah tangan beberapa kali dalam
           sehari. Tanpa tombol ini, panitia berikutnya mencatat pendaftarannya
           memakai identitas panitia sebelumnya — dan `ots_by` yang salah baru
           ketahuan saat merekonsiliasi uang tunai, ketika tidak ada lagi yang
           bisa ditanyai.

           Dikirim sebagai FORM, bukan tautan: keluar mengubah keadaan sesi, dan
           alamat yang bisa dibuka lewat bilah alamat akan membuat panitia keluar
           tanpa sengaja hanya karena tautannya di-klik pratinjau. --}}
      <form method="POST" action="{{ route('pld2026.panitia.keluar') }}" style="margin:0">
        @csrf
        <button type="submit" class="btn-kecil">Keluar</button>
      </form>
    </span>
  </div>

  {{-- Draft yang belum selesai. Ditawarkan, bukan dipaksakan: panitia yang
       baru saja membatalkan satu orang tetap harus bisa langsung melayani
       orang berikutnya tanpa menutup draft lama lebih dulu. --}}
  @if ($draftBerjalan)
    <div class="kartu" style="margin-bottom:14px;border:1.5px solid var(--accent)">
      <h2 style="margin:0 0 6px">Ada pendaftaran yang belum selesai</h2>
      <p class="ket" style="margin-top:0">
        {{ $draftBerjalan->peserta->pluck('nama_lengkap')->implode(', ') }}
        — {{ $draftBerjalan->jumlah_peserta }} peserta,
        dimulai {{ $draftBerjalan->ots_at?->diffForHumans() ?? 'beberapa saat lalu' }}.
      </p>
      <div style="display:flex;gap:8px;flex-wrap:wrap;align-items:center">
        <a class="btn btn-utama" style="flex:1 1 200px;text-decoration:none"
           href="{{ route('pld2026.ots.konfirmasi', $draftBerjalan->id_pendaftaran) }}">
          Lanjutkan yang ini
        </a>
        <span class="ket" style="margin:0">
          Mengisi formulir di bawah membuat pendaftaran <strong>baru</strong>.
        </span>
      </div>
    </div>
  @endif

  <form method="POST" action="{{ route('pld2026.ots.simpan') }}" id="form-ots" novalidate>
    @csrf

    {{-- ==================== KARTU 1: PENDAFTAR & PESERTA ====================
         Kontak dan peserta digabung dalam satu kartu. Keduanya diisi berurutan
         untuk orang yang sama, dan memisahkannya hanya menambah satu judul
         kartu serta satu jarak antar-kartu di tengah alur. --}}
    <div class="kartu">
      <h2>Pendaftar</h2>

      {{-- WhatsApp lebih dulu karena ia yang WAJIB; kolom pertama juga yang
           menerima fokus otomatis begitu modal peringatan ditutup. --}}
      <div class="ots-dua">
        <div class="field @error('no_kontak') salah @enderror">
          <label for="no_kontak">Nomor WhatsApp <span class="wajib">*</span></label>
          {{-- inputmode="tel", bukan "numeric": papan tik angka tidak punya
               tombol "+", sedangkan "+62813…" adalah bentuk yang paling sering
               disalin pendaftar dari kontaknya sendiri. --}}
          <input type="tel" name="no_kontak" id="no_kontak" value="{{ old('no_kontak') }}"
                 placeholder="08xxxxxxxxxx" autocomplete="tel" inputmode="tel"
                 maxlength="25" required>
          {{-- Bentuk yang akan tersimpan ditampilkan langsung saat panitia
               selesai mengetik. Nomor yang salah ketik baru ketahuan saat tiket
               gagal terkirim — yaitu setelah pendaftar pergi, dan tidak ada
               lagi yang bisa memperbaikinya. Melihat "62813…" muncul di sini
               membuat kesalahan ketik ketahuan selagi orangnya masih di meja. --}}
          <p class="bantuan" id="petunjuk-kontak" hidden></p>
          <p class="bantuan">Nomor seluler diawali 08. Boleh 0813…, +62813…, atau 62813…</p>
          @error('no_kontak')<p class="galat">{{ $message }}</p>@enderror
        </div>

        <div class="field @error('email') salah @enderror">
          <label for="email">Email <span class="opsional">(opsional)</span></label>
          <input type="email" name="email" id="email" value="{{ old('email') }}"
                 autocomplete="off" maxlength="150">
          @error('email')<p class="galat">{{ $message }}</p>@enderror
        </div>
      </div>

      {{-- Konsekuensi email kosong tetap disebutkan UTUH — panitia wajib
           menyampaikannya ke pendaftar, dan menyembunyikannya berarti
           pendaftar kehilangan tiketnya tanpa pernah diberi tahu. Yang
           berubah hanya bentuknya: ia tidak lagi menempel di bawah kolom
           setiap saat, melainkan terbuka saat panitia memang membutuhkannya. --}}
      <details style="margin-top:9px">
        <summary class="ket" style="cursor:pointer">
          Kalau email dikosongkan, apa akibatnya?
        </summary>
        <p class="ket" style="margin:7px 0 0">
          Pendaftaran <strong>tetap bisa dilanjutkan</strong>, tetapi pendaftar
          <strong>tidak akan menerima informasi apa pun lewat email</strong>,
          termasuk tiketnya. Sebutkan hal ini ke pendaftar sebelum melanjutkan,
          dan pastikan nomor WhatsApp-nya benar — hanya lewat nomor itu panitia
          bisa menghubunginya setelah acara.
        </p>
      </details>

      <div class="field" style="margin-top:14px">
        <span class="judul-field">Kategori Peserta <span class="wajib">*</span></span>

        {{-- Dua radio yang berdampingan, bukan bertumpuk: pilihannya cuma dua,
             dan bawaannya sudah benar untuk hampir semua pendaftar di lokasi
             (tamu dari luar).

             Redaksinya SAMA PERSIS dengan formulir online. Dulu di sini
             tertulis "Eksternal · tamu" dan "Internal · siswa", dan dua sebutan
             berbeda untuk kategori yang sama membuat pendaftar yang sudah
             membaca halaman online mengira ini pilihan yang lain. Yang
             mendaftar online kemudian datang ke meja untuk melunasi akan
             mendengar nama kategorinya disebut berbeda dari yang ia pilih
             sendiri. --}}
        <div class="ots-segmen" role="radiogroup" aria-label="Kategori peserta">
          <label>
            <input type="radio" name="kategori_peserta" value="eksternal"
                   {{ old('kategori_peserta', 'eksternal') === 'eksternal' ? 'checked' : '' }}>
            <span>
              Eksternal Sekolah Rabbani
              <small class="sub">Bukan Siswa/Orang Tua atau Sivitas sekolah</small>
            </span>
          </label>
          <label>
            <input type="radio" name="kategori_peserta" value="internal"
                   {{ old('kategori_peserta') === 'internal' ? 'checked' : '' }}>
            <span>
              Internal Sekolah Rabbani
              <small class="sub">Siswa/Orang Tua atau sivitas sekolah</small>
            </span>
          </label>
        </div>

        <p class="bantuan">
          Bawaannya Eksternal. Pilih Internal hanya bila pendaftar memang siswa
          Sekolah Rabbani.
        </p>
        @error('kategori_peserta')<p class="galat">{{ $message }}</p>@enderror
      </div>

      <div class="field" style="margin-top:16px">
        <span class="judul-field">Peserta <span class="wajib">*</span></span>

        {{-- Isi barisnya dirender server dari old('peserta') — lihat blok PHP
             di kepala langkah formulir.

             Jangan menulis nama direktif apa pun di dalam komentar Blade.
             Blade menyisihkan blok PHP SEBELUM komentar dibuang, jadi kata
             "at-php" yang cuma dibaca manusia pun dicocokkan sebagai pembuka
             blok, lalu berpasangan dengan "at-endphp" terdekat di bawahnya —
             di sini milik kartu Unit. Akibatnya seluruh markup peserta dan
             kartu Unit ikut tertelan, tanpa satu pun galat yang muncul. --}}
        <div id="wadah-peserta">
          @foreach ($namaLama as $i => $nama)
            <div class="ots-peserta">
              <span class="nomor">{{ $i + 1 }}</span>
              <input type="text" name="peserta[{{ $i }}][nama_lengkap]"
                     value="{{ $nama }}" placeholder="Nama lengkap"
                     autocomplete="off" maxlength="150" required>
              <button type="button" class="btn-hapus" title="Hapus peserta">×</button>
            </div>
          @endforeach
        </div>

        <button type="button" class="btn-tambah" id="btn-tambah-peserta">+ Tambah peserta</button>
        <p class="bantuan">
          Maksimal <strong>{{ $maksPeserta }}</strong> peserta, tersisa
          <strong id="teks-sisa">{{ $maksPeserta - count($namaLama) }}</strong>.
          Tekan <strong>Enter</strong> di kolom nama untuk menambah baris berikutnya.
        </p>
        @error('peserta')<p class="galat">{{ $message }}</p>@enderror
        @error('peserta.*.nama_lengkap')<p class="galat">{{ $message }}</p>@enderror
      </div>
    </div>

    {{-- ==================== KARTU 2: UNIT (hanya bila perlu) ====================
         Tidak muncul sama sekali saat unit kerja panitia berhasil dibaca dari
         data kepegawaian — dan itu keadaan yang diharapkan. Kartu ini adalah
         jalur cadangan, bukan bagian tetap dari formulir. --}}
    @unless ($adaLokasi)
      <div class="kartu" style="margin-top:14px">
        <h2>Unit</h2>

        @php
          // Dikelompokkan per kota supaya urutannya terbaca. Seluruh unit
          // dikirim server di dalam HTML — jumlahnya belasan, dan memilih kota
          // lebih dulu berarti satu putaran jaringan tambahan di depan antrean.
          $unitPerKota = collect($daftarUnit)->groupBy('kota')->sortKeys();
        @endphp

        <div class="field @error('unit') salah @enderror">
          <label for="unit">Unit Sekolah Rabbani <span class="wajib">*</span></label>
          <select name="unit" id="unit" required>
            <option value="">— pilih unit —</option>
            @foreach ($unitPerKota as $kota => $daftarKotaIni)
              <optgroup label="{{ $kota }}">
                @foreach ($daftarKotaIni as $u)
                  <option value="{{ $u['id'] }}"
                          {{ old('unit') === $u['id'] ? 'selected' : '' }}>{{ $u['nama'] }}</option>
                @endforeach
              </optgroup>
            @endforeach
          </select>
          <p class="bantuan">
            Unit tempat pendaftar ini berada. <strong>Ujung kode unik</strong>
            mengikuti unit yang dipilih di sini; kotanya ditentukan otomatis.
          </p>
          @error('unit')<p class="galat">{{ $message }}</p>@enderror
        </div>
      </div>
    @endunless

    {{-- ==================== KARTU 3: BIAYA & DONASI ==================== --}}
    <div class="kartu" style="margin-top:14px">
      <h2>Biaya &amp; Donasi</h2>

      {{-- Angkanya dirender server untuk baris yang sudah ada, bukan dimulai
           dari "Rp 0" lalu diperbaiki skrip. Halaman yang kembali karena
           validasi gagal sudah membawa baris peserta; menampilkan Rp 0
           sesaat di depannya terbaca sebagai biaya yang batal tersimpan. --}}
      <p class="ket" style="margin:0 0 10px">
        <strong id="hitung-jumlah">{{ count($namaLama) }}</strong> peserta ×
        {{ 'Rp ' . number_format($biayaPerOrang, 0, ',', '.') }} =
        <strong id="hitung-biaya">{{ 'Rp ' . number_format($biayaPerOrang * count($namaLama), 0, ',', '.') }}</strong>
      </p>

      <div class="ots-dua">
        {{-- Donasi OPSIONAL di jalur ini. Di lokasi acara ada pendaftar yang
             memang hanya membayar biaya pendaftaran, dan menahan antrean demi
             donasi yang tidak ada membuat pendaftarannya batal tersimpan.
             Kosong berarti nol; server memakai Pld2026Uang::nominalRupiah(),
             yang mengembalikan 0 untuk kolom kosong. --}}
        <div class="field @error('donasi') salah @enderror">
          <label for="donasi">Donasi Palestine Day <span class="opsional">(opsional)</span></label>
          <input type="text" name="donasi" id="donasi" value="{{ old('donasi') }}"
                 inputmode="numeric" autocomplete="off" data-uang>

          {{-- Tombol nominal cepat. Nilainya dari pengaturan yang sama dengan
               formulir online, jadi mengubahnya di satu tempat mengubah keduanya.
               Mengetik lima digit di depan antrean jauh lebih lambat daripada
               mengetuk satu tombol — dan lebih rawan salah ketik.

               Diletakkan DI BAWAH kolom donasi, bukan di atas kedua kolom
               seperti sebelumnya. Di atas, tombolnya berdiri sebelum label
               mana pun muncul, sehingga tidak terbaca sebagai milik kolom yang
               mana — dan panitia yang menekannya mengisi kolom yang salah.
               Di bawah, jaraknya menempel pada kolom yang diisinya. --}}
          @if (! empty($donasiCepat))
            <div class="nominal-cepat" id="donasi-cepat">
              @foreach ($donasiCepat as $nominal)
                <button type="button" data-donasi="{{ (int) $nominal }}">
                  Rp {{ number_format((int) $nominal, 0, ',', '.') }}
                </button>
              @endforeach
            </div>
          @endif

          <p class="bantuan">Opsional. Boleh ditulis 100000 atau 100.000.</p>
          @error('donasi')<p class="galat">{{ $message }}</p>@enderror
        </div>

        <div class="field @error('operasional') salah @enderror">
          <label for="operasional">Kontribusi operasional <span class="opsional">(opsional)</span></label>
          <input type="text" name="operasional" id="operasional" value="{{ old('operasional') }}"
                 inputmode="numeric" autocomplete="off" data-uang>
          @error('operasional')<p class="galat">{{ $message }}</p>@enderror
        </div>
      </div>

      {{-- Kelas SENGAJA tidak ada di sini. Panitia di meja tidak selalu
           bisa menyebutkan kelas pendaftar, dan menahan antrean demi satu
           kolom yang tidak dibaca di lokasi membuat pendaftaran gagal
           karena hal yang tidak penting. Server mengisinya '-' — lihat
           Pld2026OtsController::simpan(). --}}
    </div>

    {{-- ==================== KARTU 4: PERNYATAAN ====================
         Kedua kotak TERISI secara bawaan.

         Isinya sama untuk setiap pendaftar di lokasi, panitia selalu
         menyetujuinya, dan setiap kali harus mencentangnya ulang ia berhenti
         satu gerakan di depan antrean. Yang dihapus hanya centangnya, bukan
         pilihannya: kotaknya tetap terlihat, teksnya tetap terbaca, dan
         panitia tetap BISA mencabutnya bila ada pendaftar yang menolak
         dokumentasi. Bawaan bukan paksaan.

         old(…, '1') — dan bukan '1' polos — supaya tetap jujur saat halaman
         kembali karena validasi gagal. Checkbox yang dicabut tidak ikut
         terkirim, jadi old()-nya null dan kotaknya kembali kosong: yang
         tampil adalah keadaan yang benar-benar dipilih panitia, bukan
         bawaan yang menutupinya. --}}
    <div class="kartu" style="margin-top:14px">
      <h2>Pernyataan</h2>

      <div class="ots-dua">
        <label style="display:flex;gap:9px;align-items:flex-start">
          <input type="checkbox" name="setuju_kebenaran" value="1"
                 {{ old('setuju_kebenaran', '1') ? 'checked' : '' }} required>
          <span style="font-size:.8rem">Data sudah benar sesuai keterangan pendaftar.</span>
        </label>

        <label style="display:flex;gap:9px;align-items:flex-start">
          <input type="checkbox" name="setuju_dokumentasi" value="1"
                 {{ old('setuju_dokumentasi', '1') ? 'checked' : '' }} required>
          <span style="font-size:.8rem">Pendaftar menyetujui dokumentasi kegiatan.</span>
        </label>
      </div>

      @error('setuju_kebenaran')<p class="galat">{{ $message }}</p>@enderror
      @error('setuju_dokumentasi')<p class="galat">{{ $message }}</p>@enderror
    </div>

    {{-- RINGKASAN KOLOM YANG BELUM DIISI.
         Di layar lebar ia LEPAS dari aliran dokumen dan melayang di tepi kanan
         (lihat _ots-lebar.blade.php), sehingga tetap terbaca di posisi gulir
         mana pun tanpa menutupi isian. Sebelumnya ia duduk tepat di atas bilah
         aksi: bilahnya lengket sehingga selalu terlihat, tetapi ringkasannya
         tidak — jadi panitia melihat tombol mati tanpa melihat alasannya, dan
         harus menggulir ke dasar formulir untuk menemukannya. Itulah keluhan
         "kenapa malah gak bisa lanjut ke konfirmasi".

         Di layar sempit ia kembali mengalir di tempat. Di sana ruangnya tidak
         cukup untuk melayang tanpa menutupi kolom, dan bilahnya sendiri sudah
         menyebut nama kolom yang kurang.

         Daftarnya diisi skrip; server tidak mengisinya karena hanya segelintir
         galat yang berasal dari kolom kosong — sisanya (nomor WA tidak sah,
         misalnya) sudah punya pesannya sendiri di bawah kolomnya. --}}
    <div class="ringkas-galat" id="ringkas-galat" hidden>
      <b id="ringkas-galat-judul">Masih ada yang belum diisi</b>
      <ul id="ringkas-galat-daftar"></ul>
    </div>

    {{-- ==================== BILAH AKSI LENGKET ====================
         Ringkasan dan tombol lanjut duduk di dasar LAYAR. Sebelumnya keduanya
         berada di dasar DOKUMEN, yang berarti tombolnya hanya bisa ditekan
         setelah menggulir melewati seluruh formulir — puluhan kali sehari di
         depan antrean.

         Angkanya tetap diberi label "perkiraan": yang pasti dihitung server
         saat menyimpan, karena kode uniknya mengikuti unit pendaftar. --}}
    <div class="ots-bilah">
      <p class="angka">
        <span><b id="ringkas-jumlah">{{ count($namaLama) }}</b> peserta</span>
        <span>Biaya <b id="ringkas-biaya">{{ $rupiah($biayaAwal) }}</b></span>
        <span>Donasi <b id="ringkas-donasi">{{ $rupiah($donasiAwal) }}</b></span>
        <span>Kontribusi <b id="ringkas-operasional">{{ $rupiah($operasionalAwal) }}</b></span>
        <span class="total">Perkiraan total <b id="ringkas-total">{{ $rupiah($biayaAwal + $donasiAwal + $operasionalAwal) }}</b></span>
      </p>

      <div class="aksi">
        <button type="button" class="btn btn-kecil" id="btn-ingat">Peringatan</button>
        {{-- Tombolnya MATI selama masih ada kolom wajib yang kosong.

             TIDAK dirender `disabled` dari server, dan itu disengaja: atribut
             `disabled` di HTML tidak bisa dihapus oleh apa pun kalau skripnya
             gagal dimuat, sehingga satu galat JavaScript akan mengunci seluruh
             meja pendaftaran tanpa jalan keluar. Skrip yang mematikannya
             (lihat penjagaTombol()) juga yang menghidupkannya kembali — jadi
             kegagalan skrip berakhir pada keadaan lama yang masih bisa
             dipakai, bukan pada formulir yang mustahil dikirim.

             Sebelumnya tombol ini selalu hidup dan formulirnya `novalidate`,
             sehingga menekannya mengirim formulir ke server, server menolak,
             halaman dimuat ulang, dan panitia baru tahu ada yang kurang —
             sesudah kehilangan posisinya di formulir dan satu putaran waktu di
             depan pendaftar. --}}
        <button type="submit" class="btn btn-utama" id="btn-lanjut">Lanjutkan ke Konfirmasi</button>
      </div>

      <p class="tombol-terkunci" id="tombol-terkunci" hidden></p>

      <p class="petunjuk">
        <span><kbd>Enter</kbd> di kolom nama menambah peserta</span>
        <span>· <kbd>Ctrl</kbd>+<kbd>Enter</kbd> lanjut</span>
        <span>· <kbd>Esc</kbd> menutup peringatan</span>
      </p>
    </div>
  </form>

  {{-- ==================== MODAL 1: PERINGATAN SEBELUM MULAI ====================
       Isinya SAMA dengan sebelumnya, tetapi disusun sebagai ubin: judul tebal
       satu baris di atas satu baris keterangan. Yang dibaca panitia di depan
       antrean adalah judulnya; kalimat panjangnya hanya dibaca sekali di awal
       hari — dan sebelumnya justru kalimat itu yang menutupi judulnya. --}}
  <div class="ots-modal" id="modal-ingat" {{ old() ? 'hidden' : '' }}>
    <div class="kotak">
      <h2>Sebelum melayani pendaftar</h2>

      <ul class="ots-ubin">
        <li>
          <span class="ikon" aria-hidden="true">💳</span>
          <span>
            <b>Dua cara bayar: QRIS atau Tunai</b>
            <span class="ket">
              Keduanya sah, dan pilihannya masih bisa diganti di layar
              konfirmasi — jadi belum perlu diputuskan sekarang.
            </span>
          </span>
        </li>

        <li>
          <span class="ikon" aria-hidden="true">🔢</span>
          <span>
            <b>Nominal tidak bulat, dan itu disengaja</b>
            <span class="ket">
              Tiga digit terakhir menandai unit pendaftar.
              <strong>Wajib dibacakan utuh</strong> — kalau dibulatkan, uang
              masuk tidak bisa dicocokkan dengan unitnya.
            </span>

            {{-- Peta ujung kode unik. Sebelumnya ini sebuah kalimat yang harus
                 diurai sambil berdiri; sebagai barisan cip ia cukup dipindai. --}}
            <span class="ots-peta">
              <span>ARC · CMH · CMB · UBR → 050</span>
              <span>DPK → 051</span>
              <span>RMB → 052</span>
              <span>PWK → 053</span>
              <span>SBG → 054</span>
              <span>SMD → 055</span>
            </span>
          </span>
        </li>

        <li>
          <span class="ikon" aria-hidden="true">👥</span>
          <span>
            <b>Maksimal {{ $maksPeserta }} peserta per pendaftaran</b>
            <span class="ket">Lebih dari itu, buat pendaftaran kedua.</span>
          </span>
        </li>

        <li>
          <span class="ikon" aria-hidden="true">✉️</span>
          <span>
            <b>Email diminta, tetapi tidak wajib</b>
            <span class="ket">
              Tanpa email, pendaftar <strong>tidak menerima tiketnya</strong>.
              Sebutkan konsekuensi ini sebelum melanjutkan.
            </span>
          </span>
        </li>

        <li>
          <span class="ikon" aria-hidden="true">🎁</span>
          <span>
            <b>Langsung lunas, hadir, dan kit diserahkan</b>
            <span class="ket">
              Pastikan kitnya benar-benar sudah diberikan sebelum menekan
              tombol selesai di langkah terakhir.
            </span>
          </span>
        </li>
      </ul>

      <div class="aksi-modal">
        <button type="button" class="btn btn-utama" id="btn-ingat-mengerti">
          Saya mengerti, mulai
        </button>
      </div>
    </div>
  </div>

  {{-- Ditulis DI SINI, tepat setelah modalnya, dan bukan di @push('skrip') di
       ujung halaman. Modal ini dirender dalam keadaan terbuka oleh server
       (supaya panitia yang peramban-nya memblokir skrip tetap melihat
       peringatannya), jadi saat sudah pernah dibaca ia harus disembunyikan
       SEBELUM peramban sempat menggambarnya. Skrip di ujung halaman datang
       terlambat — peringatannya sempat berkedip menutupi formulir. --}}
  <script>
    (function () {
      var kunci = @json($kunciPeringatan);
      var modal = document.getElementById('modal-ingat');

      if (!modal) return;

      try {
        if (window.sessionStorage.getItem(kunci) === '1') modal.hidden = true;
      } catch (e) {
        // sessionStorage bisa dilarang (mode privat, cookie diblokir).
        // Peringatannya cukup tetap terlihat — itu keadaan yang aman.
      }
    })();
  </script>

  {{-- ==================== MODAL BANTUAN PANITIA ====================
       Menampung hal-hal yang dulu menempel di kepala halaman sebagai paragraf:
       dari mana unit kerja dibaca, mengapa kadang harus dipilih manual, dan
       pintasan papan tik yang tersedia. Dibuka lewat tombol "?" di strip. --}}
  <div class="ots-modal" id="modal-bantuan" hidden>
    <div class="kotak">
      <h2>Bantuan</h2>

      <ul class="ots-ringkas">
        <li>
          <strong>Unit kerja</strong> dibaca otomatis dari data kepegawaian
          akun yang sedang masuk.
          @if ($adaLokasi)
            Akun ini terbaca sebagai <strong>{{ $lokasi['unit_nama'] }}
            ({{ $lokasi['unit'] }})</strong>, jadi bagian Unit tidak perlu diisi.
          @else
            Akun ini <strong>tidak terbaca</strong> — {{ $lokasi['pesan'] }}
            Karena itu bagian Unit muncul di formulir dan harus dipilih sendiri.
          @endif
        </li>
        <li>
          Unit inilah yang menentukan <strong>tiga digit terakhir</strong>
          nominal, dan digit itu yang memberi tahu unit pendaftar saat rekap.
          Pilih unit yang benar, bukan yang terdekat.
        </li>
        <li>
          <strong>Pintasan papan tik:</strong>
          <kbd>Enter</kbd> di kolom nama menambah peserta,
          <kbd>Ctrl</kbd>+<kbd>Enter</kbd> melanjutkan ke konfirmasi,
          <kbd>Esc</kbd> menutup jendela ini.
        </li>
        <li>
          Menutup tab di tengah pengisian <strong>tidak menghilangkan</strong>
          pekerjaan: pendaftaran yang belum selesai muncul kembali di atas
          formulir dan bisa dilanjutkan.
        </li>
      </ul>

      <div class="aksi-modal">
        <button type="button" class="btn btn-utama" id="btn-bantuan-tutup">Tutup</button>
      </div>
    </div>
  </div>

{{-- ======================================================================
     LANGKAH 2 — KONFIRMASI DATA & PEMBAYARAN
     ====================================================================== --}}
@elseif ($langkah === 'konfirmasi')

  @php
    $kode = (int) $pendaftaran->kode_unik;

    // DUA angka dirender sekaligus, karena panitia bisa berpindah cara bayar
    // tanpa memuat ulang halaman dan angka yang dibacakannya ikut berpindah.
    // Yang tampil dipilih CSS lewat radio yang tercentang — lihat catatan
    // "ANGKA YANG BERUBAH MENURUT CARA BAYAR" di _ots-lebar.blade.php.
    //
    // $totalTagih (dari controller) tetap dipakai untuk nilai awal kolom
    // nominal: itu nilai yang benar untuk metode yang sedang tercentang.
    $total = (int) $pendaftaran->total_pembayaran;           // dengan kode unik
    $totalTunai = (int) $pendaftaran->total_tanpa_kode_unik; // tanpa kode unik

    $teksQris = number_format($total, 0, ',', '.');
    $teksTunai = number_format($totalTunai, 0, ',', '.');

    // Tiga digit ujung dipisahkan supaya panitia bisa menunjuknya saat
    // menjelaskan ke pendaftar mengapa nominalnya bukan angka bulat.
    $totalDepan = $kode > 0 ? substr($teksQris, 0, -3) : $teksQris;
    $totalUjung = $kode > 0 ? substr($teksQris, -3) : '';
  @endphp

  <div class="page-head">
    <span class="tanda">Panel Panitia</span>
    <h1>Konfirmasi Pendaftaran</h1>
    <p>
      Cocokkan datanya bersama pendaftar <strong>sebelum</strong> uang berpindah,
      lalu pilih cara bayarnya.
    </p>
    
    <p class="ots-langkah">
      <b>1. Data peserta</b> <span class="pisah">→</span>
      <b>2. Cara bayar</b> <span class="pisah">→</span>
      <b>3. Nominal diterima</b> <span class="pisah">→</span>
      <span>Selesai</span>
    </p>
  </div>


  @error('umum')<div class="alert alert-error" style="margin-bottom:14px">{{ $message }}</div>@enderror

  <div class="ots-kisi">

    <div>
      <div class="kartu">
        <h2>Data pendaftar</h2>
        <ul class="daftar-isi" style="margin:0">
          <li><span>Nomor pendaftaran</span><strong>{{ $pendaftaran->id_pendaftaran }}</strong></li>
          <li><span>Unit</span><span>{{ $pendaftaran->unit_nama }} ({{ $pendaftaran->unit }})</span></li>
          <li><span>Kota</span><span>{{ $pendaftaran->kota }}</span></li>
          <li><span>Kategori</span><span>{{ $pendaftaran->kategori_peserta_label }}</span></li>
          {{-- Baris Kelas disembunyikan saat nilainya '-' — penanda bahwa
               pendaftaran ini dicatat on the spot, tempat kelas memang tidak
               pernah ditanyakan. Menampilkan "Kelas: -" hanya menambah satu
               baris yang tidak berarti apa-apa di layar yang dibaca pendaftar. --}}
          @if (trim((string) $pendaftaran->kelas) !== '' && $pendaftaran->kelas !== '-')
            <li><span>Kelas</span><span>{{ $pendaftaran->kelas }}</span></li>
          @endif
          <li><span>WhatsApp</span><span>{{ $pendaftaran->no_kontak }}</span></li>
          <li>
            <span>Email</span>
            <span>
              @if (trim((string) $pendaftaran->email) !== '')
                {{ $pendaftaran->email }}
              @else
                <em>tidak ada — tanpa kanal email</em>
              @endif
            </span>
          </li>
          <li><span>Jumlah peserta</span><strong>{{ $pendaftaran->jumlah_peserta }}</strong></li>
        </ul>
      </div>

      <div class="kartu" style="margin-top:16px">
        <h2>Peserta</h2>
        <ol style="margin:0;padding-left:20px">
          @foreach ($peserta as $orang)
            <li style="margin-bottom:5px">{{ $orang->nama_lengkap }}</li>
          @endforeach
        </ol>
      </div>

      <div class="kartu" style="margin-top:16px">
        <h2>Rincian tagihan</h2>
        <ul class="daftar-isi" style="margin:0">
          <li><span>Biaya pendaftaran</span><span>Rp {{ number_format((int) $pendaftaran->biaya_pendaftaran, 0, ',', '.') }}</span></li>
          <li><span>Donasi</span><span>Rp {{ number_format((int) $pendaftaran->nominal_donasi, 0, ',', '.') }}</span></li>
          <li><span>Kontribusi operasional</span><span>Rp {{ number_format((int) $pendaftaran->kontribusi_operasional, 0, ',', '.') }}</span></li>
          {{-- Baris kode unik hanya berarti untuk QRIS. Untuk tunai, uangnya
               diterima langsung di meja — tidak ada mutasi masuk yang perlu
               dicocokkan, jadi tiga digit itu tidak menolong siapa pun dan
               hanya membuat nominal yang dibacakan terdengar aneh.

               Barisnya tetap dirender walau $kode > 0, karena panitia bisa
               berpindah ke tunai tanpa memuat ulang halaman. --}}
          @if ($kode > 0)
            <li class="nilai-qris">
              <span>Kode unik (unit {{ $pendaftaran->unit }})</span><span>Rp {{ $kode }}</span>
            </li>
          @endif
          <li style="border-top:1px solid var(--fiber-200);padding-top:8px;margin-top:4px">
            <span><strong>Total tagihan</strong></span>
            <strong>
              <span class="nilai-qris">Rp {{ number_format($total, 0, ',', '.') }}</span>
              <span class="nilai-tunai">Rp {{ number_format($totalTunai, 0, ',', '.') }}</span>
            </strong>
          </li>
        </ul>
      </div>
    </div>

    {{-- Panel kanan: SELURUH alur bayar dalam satu kotak lengket.

         Sebelumnya tiga kartu memanjang ke bawah — data, cara bayar, lalu
         nominal — sehingga untuk melihat QRIS atau mengisi nominalnya panitia
         harus menggulir melewati seluruh data pendaftar, sementara pendaftar
         berdiri menunggu di depannya. Sekarang kolom kiri yang panjang (data,
         peserta, rincian) boleh digulir, dan yang menemani di kanan justru
         bagian yang sedang dikerjakan: angka yang dibacakan, cara bayar,
         QRIS, nominal diterima, dan tombol selesai.

         Formulirnya sendiri DIMULAI di sini dan mencakup radio cara bayar:
         pilihan itu jadi ikut terkirim saat penyimpanan terakhir, bukan
         tersimpan di sesi lewat muat-ulang halaman tersendiri. --}}
    <div class="ots-sisi">
      <div class="kartu ots-lengket">

        <h2>Yang dibayar pendaftar</h2>
        <p class="ots-total-catatan" style="margin:0 0 2px">
          Bacakan utuh, jangan dibulatkan
        </p>
        {{-- Angka besar yang dibacakan panitia. Untuk QRIS ujung tiga digitnya
             diberi warna supaya bisa ditunjuk saat menjelaskan; untuk tunai
             angkanya bulat dan tidak ada yang perlu ditunjuk. --}}
        <p class="ots-total nilai-qris">Rp&#8202;<span class="ots-ujung">{{ $totalDepan }}</span><span class="ots-ujung">{{ $totalUjung }}</span></p>
        <p class="ots-total nilai-tunai">Rp&#8202;{{ $teksTunai }}</p>

        <button type="button" class="btn nilai-qris" style="width:100%;margin-top:12px"
                data-salin="{{ $total }}">
          Salin nominal
        </button>
        <button type="button" class="btn nilai-tunai" style="width:100%;margin-top:12px"
                data-salin="{{ $totalTunai }}">
          Salin nominal
        </button>

        <form method="POST" action="{{ route('pld2026.ots.selesai', $pendaftaran->id_pendaftaran) }}"
              id="form-selesai"
              data-qris="{{ $total }}"
              data-tunai="{{ $totalTunai }}">
          @csrf

          <h3 class="ots-panel-judul">Cara bayar</h3>
          <p class="ket" style="margin:0 0 10px">
            Bisa diganti kapan saja sebelum menekan tombol selesai. Yang
            tercatat nanti hanya pilihan yang terakhir.
          </p>

          <div class="ots-metode">
            <label>
              <input type="radio" name="metode" value="qris"
                     {{ $metode === 'qris' ? 'checked' : '' }}>
              <span class="nama">QRIS</span>
              <span class="ket">Pendaftar memindai kode, nominal dibacakan panitia.</span>
            </label>
            <label>
              <input type="radio" name="metode" value="tunai"
                     {{ $metode === 'tunai' ? 'checked' : '' }}>
              <span class="nama">Tunai</span>
              <span class="ket">Uang diterima langsung di meja pendaftaran.</span>
            </label>
          </div>

          {{-- KEDUA panel dirender sekaligus; yang tampil dipilih CSS lewat
               radio yang tercentang (lihat _ots-lebar.blade.php). Sengaja
               bukan skrip: dengan begitu panel yang benar sudah ada sejak
               halaman selesai dirender — tidak ada kedipan di depan pendaftar
               — dan halaman tetap benar bila skripnya gagal dimuat. --}}
          <div class="ots-qris">
            @if ($qrisAsset)
              {{-- width/height ditulis supaya tata letaknya tidak melompat
                   saat gambarnya tiba — di meja pendaftaran, kotak yang
                   bergeser tepat ketika panitia sedang menunjuknya terbaca
                   sebagai salah tekan. --}}
              <img src="{{ asset($qrisAsset) }}" alt="Kode QRIS Palestine Day 2026"
                   width="280" height="371">
            @endif
            <div class="isi">
              <p class="ket">
                Kode QRIS ini <strong>statis</strong> — nominalnya tidak
                terbawa di dalam gambar. Pendaftar mengetik sendiri nominal di
                bawah, atau panitia membacakannya.
              </p>
              @if ($kode > 0)
                <p class="ket">
                  Tiga digit terakhir <strong>{{ $totalUjung }}</strong>
                  menandai unit <strong>{{ $pendaftaran->unit }}</strong>.
                </p>
              @endif
              @if ($qrisAsset)
                <button type="button" class="btn-kecil" id="btn-perbesar-qris">
                  Perbesar kode
                </button>
              @endif
            </div>
          </div>

          <div class="alert alert-info ots-tunai-catatan" style="margin:14px 0 0">
            Bayar tunai. Pastikan uangnya sudah diterima
            <strong>dan dihitung</strong> sebelum menekan tombol selesai.
          </div>

          {{-- ============ NOMINAL YANG DITERIMA ============ --}}
          <h3 class="ots-panel-judul">Nominal yang diterima</h3>
          <p class="ket" style="margin:0 0 10px">
            Isi sesuai uang yang benar-benar diterima. Bila berbeda dari
            tagihan, <strong>catatan wajib diisi</strong> — tanpa itu
            selisihnya jadi angka tanpa sebab yang tidak bisa ditelusuri lagi
            nanti.
          </p>

          <div class="field @error('nominal_dibayar') salah @enderror">
            <label for="nominal_dibayar">Nominal diterima <span class="wajib">*</span></label>
            {{-- Nilainya diisi tagihan penuh menurut cara bayar yang sedang
                 tercentang, karena itulah yang paling sering terjadi: hampir
                 semua pendaftar membayar tepat. Panitia hanya perlu
                 menyuntingnya saat memang ada selisih, bukan mengetik ulang
                 setiap kali. --}}
            <input type="text" name="nominal_dibayar" id="nominal_dibayar"
                   value="{{ old('nominal_dibayar', $totalTagih) }}"
                   inputmode="numeric" autocomplete="off" data-uang required>
            <p class="bantuan">
              Tagihan:
              <span class="nilai-qris">Rp {{ $teksQris }}</span>
              <span class="nilai-tunai">Rp {{ $teksTunai }}</span>
            </p>
            @error('nominal_dibayar')<p class="galat">{{ $message }}</p>@enderror
          </div>

          {{-- Kolom ini tersembunyi selama nominalnya pas. Ia juga dipaksa
               muncul saat server MENOLAK karena catatannya kosong: tanpa itu,
               panitia yang nominalnya berbeda mendapat pesan galat yang
               menunjuk ke kolom yang tidak terlihat di layarnya. --}}
          <div class="field @error('catatan_bayar') salah @enderror" id="field-catatan"
               style="{{ old('catatan_bayar') || $errors->has('catatan_bayar') ? '' : 'display:none' }}">
            <label for="catatan_bayar">Catatan selisih <span class="wajib">*</span></label>
            <input type="text" name="catatan_bayar" id="catatan_bayar"
                   value="{{ old('catatan_bayar') }}" maxlength="500">
            <p class="bantuan">
              Mis. "dibulatkan ke atas", "kurang Rp 500 disetujui koordinator",
              "lebih Rp 5.000 sebagai donasi tambahan".
            </p>
            @error('catatan_bayar')<p class="galat">{{ $message }}</p>@enderror
          </div>

          <div class="alert alert-info" id="pesan-selisih" style="margin:14px 0 0;display:none">
            Nominal yang diterima <strong>berbeda</strong> dari tagihan.
            Selisihnya akan tercatat apa adanya, dan catatan di bawah menjadi
            wajib.
          </div>

          <div class="ots-bilah">
            <p class="angka">
              <span>
                Tagihan
                <b class="nilai-qris">Rp {{ $teksQris }}</b>
                <b class="nilai-tunai">Rp {{ $teksTunai }}</b>
              </span>
              {{-- Angkanya sengaja TIDAK diambil dari old('nominal_dibayar'):
                   isi kolom itu sudah diformat skrip ("150.000") sehingga
                   (int) atasnya menghasilkan 150. Nilai yang benar muncul
                   sepersekian detik kemudian dari perbaruiSelisih() di
                   bawah, yang membaca kolomnya langsung. --}}
              <span class="total">
                Diterima
                <b id="ringkas-diterima">Rp {{ number_format((int) $totalTagih, 0, ',', '.') }}</b>
              </span>
            </p>

            <div class="aksi">
              <a class="btn btn-kecil" style="text-decoration:none"
                 href="{{ route('pld2026.ots.form') }}">
                Batal
              </a>
              <button type="submit" class="btn btn-utama" id="btn-selesai">
                Konfirmasi Selesai &amp; Serahkan Kit
              </button>
            </div>

            <p class="petunjuk">
              Menekan tombol ini menandai pendaftaran <strong>lunas</strong>,
              seluruh peserta <strong>hadir</strong>, dan kitnya
              <strong>sudah diserahkan</strong>.
            </p>
          </div>
        </form>

        <button type="button" class="btn btn-kecil" style="width:100%;margin-top:10px"
                id="btn-perlihatkan">
          Perlihatkan ke pendaftar
        </button>
      </div>
    </div>

  </div>

  {{-- ==================== MODAL 2: KONFIRMASI KE PENDAFTAR ====================
       Dibuka otomatis SEKALI saat langkah ini dimuat, lalu bisa dibuka lagi
       lewat tombol "Perlihatkan ke pendaftar" di panel kanan.

       Dulu modal ini dirender tanpa `hidden` sehingga selalu terbuka di
       setiap muat halaman — dan karena mengganti metode bayar saat itu
       memuat ulang halaman, ia muncul lagi setiap kali panitia menyentuh
       radio cara bayar. Pengecualian `old()` di bawah menjaga hal yang sama
       dari sisi lain: halaman yang kembali karena validasi gagal tidak boleh
       langsung menutupi isian yang baru saja diketik panitia. --}}
  <div class="ots-modal" id="modal-konfirmasi" {{ old() ? 'hidden' : '' }}>
    <div class="kotak">
      <h2>Perlihatkan ke pendaftar</h2>

      <p class="ket" style="margin-top:0">
        Pastikan pendaftar membaca dan menyetujui ini sebelum membayar.
      </p>

      <ul class="daftar-isi" style="margin:0 0 14px">
        <li><span>Unit</span><strong>{{ $pendaftaran->unit_nama }}</strong></li>
        <li><span>Jumlah peserta</span><strong>{{ $pendaftaran->jumlah_peserta }}</strong></li>
        <li>
          <span>Total dibayar</span>
          <strong>
            <span class="nilai-qris">Rp {{ $teksQris }}</span>
            <span class="nilai-tunai">Rp {{ $teksTunai }}</span>
          </strong>
        </li>
      </ul>

      <p class="ket" style="margin:0 0 6px"><strong>Nama peserta:</strong></p>
      <ol style="margin:0;padding-left:20px">
        @foreach ($peserta as $orang)
          <li style="margin-bottom:4px">{{ $orang->nama_lengkap }}</li>
        @endforeach
      </ol>

      <div class="aksi-modal">
        <button type="button" class="btn btn-utama" id="btn-konfirmasi-setuju">
          Data sudah cocok
        </button>
      </div>
    </div>
  </div>

  {{-- ==================== MODAL 3: QRIS DIPERBESAR ====================
       Di dalam panel, QRIS hanya tampil sebagai cuplikan 104px — cukup untuk
       penanda "ini kode yang akan dipindai", tidak cukup untuk dipindai.
       Ukuran yang benar-benar bisa dipindai ada di sini, dan pendaftar
       memegang perangkatnya sendiri di depan layar ini. --}}
  @if ($qrisAsset)
    <div class="ots-modal" id="modal-qris" hidden>
      <div class="kotak">
        <h2>Kode QRIS Palestine Day 2026</h2>
        <p class="ket" style="margin-top:0">
          Nominal tidak terbawa di dalam kode. Ketik nominalnya di aplikasi
          bank atau dompet digital, lalu cocokkan angka terakhirnya.
        </p>
        <img src="{{ asset($qrisAsset) }}" alt="Kode QRIS Palestine Day 2026"
             class="ots-qris-besar" width="280" height="371">
        <div class="aksi-modal">
          <button type="button" class="btn btn-utama" id="btn-qris-tutup">Tutup</button>
        </div>
      </div>
    </div>
  @endif

{{-- ======================================================================
     LANGKAH 3 — SELESAI
     ====================================================================== --}}
@else

  @php
    $total = (int) $pendaftaran->total_pembayaran;
    $dibayar = (int) $pendaftaran->nominal_dibayar;
    $selisih = $dibayar - $total;
  @endphp

  <div class="page-head">
    <span class="tanda">Selesai</span>
    <h1>Pendaftaran Selesai</h1>
    <p>
      Pendaftaran ini sudah tercatat lunas, pesertanya hadir, dan kitnya sudah
      diserahkan.
    </p>
  </div>

  <div class="ots-strip">
    <span class="siapa">
      <b>{{ $pendaftaran->id_pendaftaran }}</b>
      <small>{{ $pendaftaran->unit_nama }} · {{ $pendaftaran->jumlah_peserta }} peserta</small>
    </span>

    <span class="aksi">
      {{-- Tombol yang paling sering ditekan di halaman ini — satu kali untuk
           setiap pendaftar yang selesai — jadi ia yang diberi warna aksen.
           Sebelumnya ia tampil sama dengan "Keluar" di sebelahnya, dan di
           depan antrean tombol yang harus dicari sama mahalnya dengan tombol
           yang tidak ada. --}}
      <a class="btn-kecil aksen" style="text-decoration:none"
         href="{{ route('pld2026.ots.form') }}">Daftarkan berikutnya &rarr;</a>

      {{-- Tombol keluar diletakkan DI SINI dan di formulir, tetapi sengaja TIDAK
           di halaman konfirmasi. Di halaman konfirmasi ada draft yang belum lunas
           milik panitia ini; keluar di tengah langkah meninggalkannya menggantung,
           dan draft itu hanya bisa dilanjutkan oleh akun yang membuatnya —
           sedangkan justru akun itulah yang baru saja ditinggalkan. Di sini
           pendaftarannya sudah tuntas, jadi tidak ada yang bisa menggantung. --}}
      <form method="POST" action="{{ route('pld2026.panitia.keluar') }}" style="margin:0">
        @csrf
        <button type="submit" class="btn-kecil">Keluar</button>
      </form>
    </span>
  </div>

  <div class="ots-kisi">

    <div>
      <div class="kartu">
        <h2>Ringkasan</h2>
        <ul class="daftar-isi" style="margin:0">
          <li><span>Nomor pendaftaran</span><strong>{{ $pendaftaran->id_pendaftaran }}</strong></li>
          <li><span>Unit</span><span>{{ $pendaftaran->unit_nama }} ({{ $pendaftaran->unit }})</span></li>
          <li><span>Jumlah peserta</span><strong>{{ $pendaftaran->jumlah_peserta }}</strong></li>
          <li><span>Cara bayar</span><span>{{ strtoupper((string) $pendaftaran->via_bayar) }}</span></li>
          <li><span>Tagihan</span><span>Rp {{ number_format($total, 0, ',', '.') }}</span></li>
          <li><span>Diterima</span><strong>Rp {{ number_format($dibayar, 0, ',', '.') }}</strong></li>
          @if ($selisih !== 0)
            <li>
              <span>Selisih</span>
              <strong>{{ $selisih > 0 ? '+' : '−' }} Rp {{ number_format(abs($selisih), 0, ',', '.') }}</strong>
            </li>
          @endif
          <li><span>Dicatat oleh</span><span>{{ $pendaftaran->ots_by }}</span></li>
        </ul>

        @if ($pendaftaran->catatan_bayar)
          <div class="alert alert-info" style="margin:12px 0 0">
            <strong>Catatan selisih:</strong> {{ $pendaftaran->catatan_bayar }}
          </div>
        @endif
      </div>

      <div class="kartu" style="margin-top:16px">
        <h2>Peserta &amp; kit</h2>
        <ul class="daftar-isi" style="margin:0">
          @foreach ($peserta as $orang)
            <li>
              <span>{{ $orang->nama_lengkap }}</span>
              <span>kit diserahkan</span>
            </li>
          @endforeach
        </ul>
      </div>
    </div>

    <div class="ots-sisi">
      <div class="kartu ots-lengket">
        <h2>Tiket</h2>

        {{-- Status pengiriman dikatakan SEBENARNYA, bukan disimpulkan dari
             kolom email yang terisi. Sebelumnya halaman ini selalu menulis
             "Tiket dikirim ke ..." begitu emailnya ada — padahal suratnya bisa
             saja tidak pernah keluar, dan panitia menunggu pendaftar yang tidak
             akan menerima apa pun.

             $emailTerkirim hanya terisi pada pemuatan pertama setelah
             konfirmasi; setelah dimuat ulang ia null, dan kalimatnya kembali
             netral karena hasil kirim yang lama sudah tidak bisa dipastikan.

             Sebabnya ikut ditampilkan ($emailGalat), bukan hanya kata
             "gagal". Halaman ini dulu menulis "Server email tidak bisa
             dihubungi" untuk SEMUA kegagalan — padahal kata sandi yang
             ditolak atau alamat pengirim yang tidak terdaftar sama sekali
             tidak bisa diperbaiki di meja pendaftaran, dan panitia yang
             menunggu server "kembali normal" akan menunggu selamanya. --}}
        @if ($adaEmail && $emailTerkirim === false)
          <div class="alert alert-error" style="margin:0 0 12px">
            <strong>Tiket GAGAL dikirim</strong> ke {{ $pendaftaran->email }}.
            Pendaftar ini <strong>tidak akan menerima tiketnya lewat email</strong>.
            Cetak atau simpan tiketnya dari layar ini, lalu serahkan langsung jika diperlukan.
            @if ($emailGalat)
              <br><span style="display:block;margin-top:6px">{{ $emailGalat }}</span>
            @endif
          </div>
        @elseif ($adaEmail && $emailTerkirim === true)
          <p class="ket" style="margin-top:0">
            Tiket sudah dikirim ke <strong>{{ $pendaftaran->email }}</strong>.
            Bila dalam beberapa menit tidak masuk, periksa folder spam.
          </p>
        @elseif ($adaEmail)
          <p class="ket" style="margin-top:0">
            Tiket untuk <strong>{{ $pendaftaran->email }}</strong>.
          </p>
        @else
          <div class="alert alert-info" style="margin:0 0 12px">
            Pendaftar ini <strong>tidak memberi email</strong>, jadi tidak ada
            tiket yang dikirim. Cetak atau simpan tiketnya dari sini bila
            diperlukan.
          </div>
        @endif

        @if ($tiketSiap && $adaEmail)
          <img src="{{ route('pld2026.tiket.gambar', [$pendaftaran->id_pendaftaran, $pendaftaran->email]) }}"
               alt="Tiket {{ $pendaftaran->id_pendaftaran }}"
               style="width:100%;height:auto;border-radius:10px;border:1px solid var(--fiber-200)">
          <a class="btn btn-utama" style="display:block;text-decoration:none;margin-top:11px"
             href="{{ route('pld2026.tiket.unduh', [$pendaftaran->id_pendaftaran, $pendaftaran->email]) }}">
            Unduh tiket
          </a>
        @elseif ($tiketSiap)
          {{-- Tiket TIDAK bisa ditampilkan di sini, dan itu bukan kerusakan.
               Alamat tiket selalu memuat email sebagai segmen
               (`/pendaftaran/{nomor}/{email}/tiket.png`) — email itulah yang
               mencegah nomor registrasi yang berurutan membuka data siapa pun.
               Untuk pendaftar tanpa email tidak ada segmen yang bisa dipakai,
               sehingga tiketnya hanya bisa diakses lewat tautan yang dikirim
               ke emailnya. Karena tidak ada emailnya, memang tidak ada tiket
               yang bisa ditampilkan. --}}
          <p class="ket">
            Pendaftar ini tidak punya email, sehingga tiketnya tidak bisa
            dibuka dari sini. Tiket tetap dibuat dan tersimpan bila emailnya
            diisikan belakangan.
          </p>
        @else
          <p class="ket">
            Pembuatan tiket sedang tidak tersedia. Data pendaftarannya tetap
            tersimpan utuh — tiket bisa dicetak belakangan.
          </p>
        @endif
      </div>
    </div>

  </div>

@endif

@endsection

@push('skrip')
<script>
/* ======================================================================
   SKRIP HALAMAN ON-THE-SPOT
   ======================================================================
   Ditulis tanpa pustaka apa pun, dan ditulis sebagai penguat — bukan
   penopang. Yang di bawah ini hanya membuat halaman lebih cepat dipakai;
   tidak ada aturan keselamatan yang bergantung padanya:

     * Batas jumlah peserta ditegakkan ULANG di server (validasi
       `peserta.max`), bukan hanya oleh tombol yang dinonaktifkan.
     * Kewajiban catatan saat nominal berbeda ditegakkan ULANG di server,
       bukan hanya oleh kotak yang dimunculkan di sini.
     * Penjaga klik-ganda hanya mengurangi permintaan yang terkirim; yang
       membuat penyelesaian idempoten adalah UPDATE bersyarat dan
       insertOrIgnore di sisi server.
     * Pintasan papan tik di bawah ini murni kenyamanan: formulir yang sama
       tetap bisa diisi dan dikirim tanpa satu pun dari mereka.

   Sikap itu disengaja: perangkat di meja pendaftaran bisa kehabisan baterai,
   dan skrip di halaman ini tidak boleh menjadi satu-satunya yang menjaga
   uang dan kit.
   ====================================================================== */
(function () {
  'use strict';

  var el = function (id) { return document.getElementById(id); };

  /* ---------------------------------------------------------------
     Angka rupiah: "150000" <-> "150.000"
     --------------------------------------------------------------- */
  function keAngka(teks) {
    return parseInt(String(teks).replace(/[^0-9]/g, ''), 10) || 0;
  }

  function keRupiah(angka) {
    return 'Rp ' + angka.toLocaleString('id-ID');
  }

  function pasangFormat(elInput) {
    elInput.addEventListener('input', function () {
      var angka = keAngka(elInput.value);
      elInput.value = angka === 0 ? '' : angka.toLocaleString('id-ID');
      elInput.dispatchEvent(new CustomEvent('uang-berubah', { bubbles: true }));
    });
  }

  /* ---------------------------------------------------------------
     MODAL — peringatan, bantuan, dan konfirmasi
     ---------------------------------------------------------------
     Ketiganya memakai pola yang sama: sebuah <div class="ots-modal">
     yang disembunyikan dengan atribut `hidden`. Yang berbeda hanya cara
     membukanya, jadi penanganannya disatukan di sini.

     Peringatan ditampilkan saat halaman baru dibuka, dan disembunyikan
     sesudah panitia menekan "mengerti". Halaman yang kembali karena
     validasi gagal tidak menampilkannya lagi (atribut hidden dirender
     server) supaya isian yang sudah diketik tidak tertutup peringatan
     yang sama.
     --------------------------------------------------------------- */
  function tutupModal(modal) {
    if (modal) modal.hidden = true;
  }

  function modalTerbuka() {
    return document.querySelector('.ots-modal:not([hidden])');
  }

  function pasangModal(id, idPembuka, idTombolTutup, saatDitutup) {
    var modal = el(id);
    if (!modal) return;

    if (idPembuka && el(idPembuka)) {
      el(idPembuka).addEventListener('click', function () { modal.hidden = false; });
    }
    if (idTombolTutup && el(idTombolTutup)) {
      el(idTombolTutup).addEventListener('click', function () {
        tutupModal(modal);
        if (saatDitutup) saatDitutup();
      });
    }
    // Klik di latar gelap menutup. Klik di dalam kotaknya tidak.
    //
    // Peringatan awal sengaja TIDAK ikut ditutup lewat latarnya: ia satu-satunya
    // modal yang isinya wajib dibaca sekali, dan latar yang bisa ditekan membuat
    // panitia baru melewatinya tanpa sengaja pada sentuhan pertama.
    modal.addEventListener('click', function (e) {
      if (e.target === modal && modal.id !== 'modal-ingat') tutupModal(modal);
    });
  }

  /* ---------------------------------------------------------------
     PERINGATAN AWAL — DIINGAT SUDAH DIBACA
     ---------------------------------------------------------------
     Penandanya ditulis saat panitia menekan "Saya mengerti", dan dibaca
     oleh skrip kecil yang duduk tepat di bawah modalnya (lihat komentar di
     sana). Dibaca di sini juga tidak ada gunanya: saat skrip ini berjalan,
     modalnya sudah tersembunyi atau memang belum pernah ditutup.

     Isi penandanya sengaja hanya "sudah pernah dibaca", bukan "jangan
     tampilkan lagi hari ini", supaya perangkat yang dipinjamkan ke panitia
     lain tetap memperlihatkannya kepada orang berikutnya.
     --------------------------------------------------------------- */
  var KUNCI_INGAT = @json($kunciPeringatan);

  function ingatPeringatan() {
    try { window.sessionStorage.setItem(KUNCI_INGAT, '1'); } catch (e) { /* dilarang peramban */ }

    // Fokus dipindahkan ke kolom pertama SESUDAH peringatannya tertutup.
    // Sebelumnya tidak bisa: memindahkan fokus ke balik lapisan modal membuat
    // tombol di dalamnya kehilangan fokus, dan Enter berikutnya mengirim
    // formulir kosong.
    if (formOts && el('no_kontak') && !el('no_kontak').value) el('no_kontak').focus();
  }

  pasangModal('modal-ingat', 'btn-ingat', 'btn-ingat-mengerti', ingatPeringatan);
  pasangModal('modal-bantuan', 'btn-bantuan', 'btn-bantuan-tutup');
  pasangModal('modal-konfirmasi', 'btn-perlihatkan', 'btn-konfirmasi-setuju');
  pasangModal('modal-qris', 'btn-perbesar-qris', 'btn-qris-tutup');

  /* -------------------------------------------------------------------
     MODAL "PERLIHATKAN KE PENDAFTAR" — DIBUKA SEKALI SAAT LANGKAH DIMUAT
     -------------------------------------------------------------------
     Datanya memang harus dibaca pendaftar sebelum uang berpindah, jadi
     menampilkannya sendiri di awal menghemat satu tekanan tombol di depan
     antrean. Pembukaan itu TIDAK dikerjakan di sini melainkan di view:
     modalnya dirender tanpa atribut `hidden`, kecuali saat halaman kembali
     karena validasi gagal (`old()`) — di situ isian yang baru diketik
     panitia justru yang harus terlihat.

     Tidak ada peristiwa lain yang membukanya. Itu yang membuat keluhan
     "modalnya muncul terus" berhenti: dulu mengganti metode bayar memuat
     ulang seluruh halaman, jadi modal ini ikut terlahir kembali setiap
     kali radio cara bayar disentuh. Sekarang metode berpindah tanpa
     memuat ulang, dan yang tersisa hanyalah tombol "Perlihatkan ke
     pendaftar" di panel kanan bila memang perlu diperlihatkan lagi. --}}

  /* ---------------------------------------------------------------
     PINTASAN PAPAN TIK
     ---------------------------------------------------------------
     Yang paling sering dilakukan panitia di depan antrean adalah mengetik
     nama peserta beruntun. Karena itu Enter di kolom nama berarti "peserta
     berikutnya", bukan "kirim formulir" — formulir ini terlalu panjang
     untuk dikirim tanpa sengaja, dan satu kiriman tak sengaja di tengah
     pengisian berarti pendaftaran setengah jadi yang harus dibatalkan.
     --------------------------------------------------------------- */
  var formOts = el('form-ots');

  function pindahKolom(dari) {
    if (!formOts) return;

    var semua = formOts.querySelectorAll('input, select');
    var isi = [];

    for (var i = 0; i < semua.length; i++) {
      var k = semua[i];
      if (k.type === 'hidden' || k.type === 'checkbox' || k.type === 'radio') continue;
      if (k.disabled || k.offsetParent === null) continue;
      isi.push(k);
    }

    var pos = isi.indexOf(dari);
    if (pos >= 0 && pos + 1 < isi.length) isi[pos + 1].focus();
  }

  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') {
      var m = modalTerbuka();
      if (m) { e.preventDefault(); tutupModal(m); }
      return;
    }

    if (e.key !== 'Enter') return;

    // Enter di dalam modal menjalankan tombol utamanya — sama dengan
    // menekan tombol itu sendiri, bukan tindakan lain yang tersembunyi.
    var terbuka = modalTerbuka();

    if (terbuka) {
      var utama = terbuka.querySelector('.btn-utama');
      if (utama) { e.preventDefault(); utama.click(); }
      return;
    }

    var t = e.target;

    // Ctrl/Cmd+Enter mengirim formulir dari kolom mana pun.
    if ((e.ctrlKey || e.metaKey) && formOts) {
      e.preventDefault();
      if (formOts.requestSubmit) formOts.requestSubmit();
      else formOts.submit();
      return;
    }

    if (!t || (t.tagName !== 'INPUT' && t.tagName !== 'SELECT')) return;

    // Enter di baris nama peserta menambah baris berikutnya.
    if (t.closest && t.closest('#wadah-peserta')) {
      e.preventDefault();
      var tambah = el('btn-tambah-peserta');
      if (tambah && !tambah.disabled) tambah.click();
      return;
    }

    if (t.tagName === 'INPUT' && (t.type === 'text' || t.type === 'tel' || t.type === 'email')) {
      e.preventDefault();
      pindahKolom(t);
    }
  });

  /* ---------------------------------------------------------------
     FOKUS OTOMATIS
     ---------------------------------------------------------------
     Hanya dilakukan kalau modal peringatan TIDAK sedang terbuka: memindahkan
     fokus ke balik lapisan modal membuat tombol di dalamnya kehilangan
     fokusnya, dan panitia yang menekan Enter berikutnya akan mengirim
     formulir kosong.

     Juga tidak dijalankan pada halaman yang kembali karena validasi gagal —
     di situ fokus lebih berguna di kolom yang bermasalah, dan peramban sudah
     menempatkannya sendiri lewat atribut required.
     --------------------------------------------------------------- */
  if (formOts && !modalTerbuka()) {
    var pertama = el('no_kontak');
    if (pertama && !pertama.value) pertama.focus();
  }

  /* ---------------------------------------------------------------
     TOMBOL NOMINAL CEPAT
     ---------------------------------------------------------------
     Mengisi kolom donasi dengan satu ketukan. Nilainya tetap bisa disunting
     sesudahnya — tombolnya hanya jalan pintas, bukan pilihan yang mengunci.
     --------------------------------------------------------------- */
  var wadahCepat = el('donasi-cepat');

  if (wadahCepat && el('donasi')) {
    var tombolCepat = wadahCepat.querySelectorAll('[data-donasi]');

    // Tombol yang nominalnya sedang terpasang ditandai .aktif — gayanya sudah
    // ada di layout, hanya saja tidak pernah dipasang kelasnya. Tanpa tanda
    // itu panitia yang menyunting nominalnya sendiri kehilangan jejak tombol
    // mana yang tadi ditekan.
    function tandaiCepat() {
      var sekarang = keAngka(el('donasi').value);

      for (var t = 0; t < tombolCepat.length; t++) {
        var cocok = Number(tombolCepat[t].getAttribute('data-donasi')) === sekarang;
        tombolCepat[t].classList.toggle('aktif', cocok && sekarang > 0);
      }
    }

    // Yang disiarkan adalah peristiwa `input` NATIF, bukan `uang-berubah`.
    // `uang-berubah` adalah peristiwa buatan skrip ini sendiri, dan hanya
    // didengar di dalamnya (perbaruiRingkasan, tandaiCepat) — ia TIDAK
    // sampai ke penjaga tombol "Lanjutkan", yang menempel pada `input` di
    // #form-ots. Selama yang disiarkan yang kustom, kolomnya tampak terisi
    // di layar tetapi masih dihitung kosong oleh penjaga, sehingga panitia
    // harus menyunting kolomnya dulu (menghapus lalu mengetik ulang) sebelum
    // bisa melanjutkan — persis keluhan dari meja pendaftaran.
    //
    // Lewat `input`, keduanya ikut berjalan: pasangFormat merapikan angkanya
    // lalu memancarkan `uang-berubah` sendiri, yang menandai ulang tombolnya
    // dan memperbarui ringkasan. Karena itu tandaiCepat() tidak dipanggil
    // lagi di sini — satu jalur, bukan dua.
    for (var c = 0; c < tombolCepat.length; c++) {
      tombolCepat[c].addEventListener('click', function () {
        var kolomDonasi = el('donasi');

        kolomDonasi.value = String(Number(this.getAttribute('data-donasi')));
        kolomDonasi.dispatchEvent(new Event('input', { bubbles: true }));
      });
    }

    // Ditandai ulang saat nominalnya disunting langsung, supaya tanda itu
    // selalu menggambarkan isi kolomnya — bukan penanda yang ketinggalan.
    el('donasi').addEventListener('uang-berubah', tandaiCepat);
    tandaiCepat();
  }

  /* ---------------------------------------------------------------
     BARIS PESERTA
     --------------------------------------------------------------- */
  var wadah = el('wadah-peserta');

  if (wadah) {
    // isset() dipakai karena skrip ini IKUT DIRENDER di ketiga langkah,
    // sedangkan $maksPeserta hanya dikirim controller pada langkah formulir.
    // Tanpa penjaga ini, halaman konfirmasi dan halaman hasil akan gagal
    // render dengan "Undefined variable" — di langkah yang justru tidak
    // memakai wadah peserta sama sekali.
    var MAKS = {{ isset($maksPeserta) ? (int) $maksPeserta : 0 }};

    var jumlahBaris = function () { return wadah.querySelectorAll('.ots-peserta').length; };

    function nomoriUlang() {
      var baris = wadah.querySelectorAll('.ots-peserta');

      for (var i = 0; i < baris.length; i++) {
        baris[i].querySelector('.nomor').textContent = i + 1;

        // Nama medan ditulis ulang mengikuti posisinya. Tanpa ini, menghapus
        // peserta kedua meninggalkan lubang di urutan indeks, dan Laravel
        // menerimanya sebagai array berlubang — pesertanya tetap tersimpan,
        // tetapi urutannya tidak lagi sesuai yang dilihat panitia.
        var input = baris[i].querySelector('input');
        input.name = 'peserta[' + i + '][nama_lengkap]';

        // Tombol hapus dimatikan saat tinggal satu baris: pendaftaran tanpa
        // peserta tidak mungkin disimpan, jadi lebih baik tombolnya tidak
        // bisa ditekan daripada baru ketahuan saat menyimpan.
        baris[i].querySelector('.btn-hapus').style.visibility =
          baris.length > 1 ? 'visible' : 'hidden';
      }

      var sisa = MAKS - baris.length;
      if (el('teks-sisa')) el('teks-sisa').textContent = sisa;
      if (el('btn-tambah-peserta')) el('btn-tambah-peserta').disabled = sisa <= 0;
      if (el('hitung-jumlah')) el('hitung-jumlah').textContent = baris.length;
      if (el('ringkas-jumlah')) el('ringkas-jumlah').textContent = baris.length;

      perbaruiRingkasan();
    }

    function barisBaru(nama) {
      var baris = document.createElement('div');
      baris.className = 'ots-peserta';
      baris.innerHTML =
        '<span class="nomor"></span>' +
        '<input type="text" placeholder="Nama lengkap" autocomplete="off" maxlength="150" required>' +
        '<button type="button" class="btn-hapus" title="Hapus peserta">&times;</button>';

      baris.querySelector('input').value = nama || '';

      baris.querySelector('.btn-hapus').addEventListener('click', function () {
        if (jumlahBaris() <= 1) return;
        baris.remove();
        nomoriUlang();
      });

      return baris;
    }

    if (el('btn-tambah-peserta')) {
      el('btn-tambah-peserta').addEventListener('click', function () {
        if (jumlahBaris() >= MAKS) return;
        wadah.appendChild(barisBaru(''));
        nomoriUlang();
        wadah.lastElementChild.querySelector('input').focus();
      });
    }

    // Tombol hapus pada baris yang dirender server belum punya penanganan.
    var hapusAwal = wadah.querySelectorAll('.btn-hapus');
    for (var h = 0; h < hapusAwal.length; h++) {
      hapusAwal[h].addEventListener('click', function () {
        if (jumlahBaris() <= 1) return;
        this.parentNode.remove();
        nomoriUlang();
      });
    }

    /* ---------------------------------------------------------------
       MENEMPEL DAFTAR NAMA SEKALIGUS
       ---------------------------------------------------------------
       Sekolah dan rombongan sering datang membawa daftar nama — di papan
       tik, di WhatsApp, di catatan. Menempelkannya ke satu kolom nama
       menggabungkan seluruh daftar itu menjadi SATU peserta, dan tanpa ini
       panitia harus menyalinnya nama per nama.

       Hanya menempel BERBARIS yang ditangani. Satu nama tanpa baris baru
       dibiarkan apa adanya — menebak bahwa sebuah koma memisahkan dua nama
       akan memecah nama orang yang memang berkoma.

       Pemecahannya berlaku selama barisnya MUAT. Kalau daftarnya lebih
       panjang daripada sisa tempat, tempelan itu diteruskan ke peramban
       seperti biasa: lebih baik panitia melihat teks mentahnya dan memutuskan
       sendiri daripada sebagian nama diam-diam hilang.
       --------------------------------------------------------------- */
    wadah.addEventListener('paste', function (e) {
      var papanKlip = e.clipboardData || window.clipboardData;
      if (!papanKlip) return;

      var baris = String(papanKlip.getData('text') || '')
        .split(/\r\n|\r|\n/)
        .map(function (n) { return n.trim(); })
        .filter(function (n) { return n !== ''; });

      if (baris.length < 2) return;

      // Baris yang sedang disunting boleh ikut dipakai ulang, jadi yang
      // dihitung adalah sisa tempat DITAMBAH baris yang sedang diisi.
      var muat = MAKS - jumlahBaris() + 1;
      if (baris.length > muat) return;

      var kolom = e.target;

      if (!kolom || kolom.tagName !== 'INPUT' || !kolom.closest('.ots-peserta')) return;

      e.preventDefault();
      kolom.value = baris[0];

      for (var b = 1; b < baris.length; b++) {
        wadah.appendChild(barisBaru(baris[b]));
      }

      nomoriUlang();
      wadah.lastElementChild.querySelector('input').focus();
    });

    nomoriUlang();
  }

  /* ---------------------------------------------------------------
     RINGKASAN SEMENTARA
     ---------------------------------------------------------------
     Hanya perkiraan. Angka yang PASTI dihitung server saat menyimpan,
     karena kode uniknya mengikuti unit pendaftar — dan unit itu baru
     dipastikan server. Kolom ini karena itu diberi label "perkiraan"
     supaya tidak ada panitia yang membacakannya sebagai tagihan final.

     Angkanya tampil di BILAH LENGKET, bukan di kartu terpisah, supaya
     panitia tidak perlu menggulir untuk melihat dampak yang baru saja
     ia ketik.
     --------------------------------------------------------------- */
  function perbaruiRingkasan() {
    // isset() dengan alasan yang sama seperti MAKS di atas: skrip ini ikut
    // dirender di halaman konfirmasi & hasil, sedangkan $biayaPerOrang hanya
    // dikirim pada langkah formulir.
    var biayaPerOrang = {{ isset($biayaPerOrang) ? (int) $biayaPerOrang : 0 }};

    var jumlah = wadah ? wadah.querySelectorAll('.ots-peserta').length : 0;
    var biaya = biayaPerOrang * jumlah;
    var donasi = el('donasi') ? keAngka(el('donasi').value) : 0;
    var operasional = el('operasional') ? keAngka(el('operasional').value) : 0;

    if (el('hitung-biaya')) el('hitung-biaya').textContent = keRupiah(biaya);
    if (el('ringkas-biaya')) el('ringkas-biaya').textContent = keRupiah(biaya);
    if (el('ringkas-donasi')) el('ringkas-donasi').textContent = keRupiah(donasi);
    if (el('ringkas-operasional')) el('ringkas-operasional').textContent = keRupiah(operasional);
    if (el('ringkas-total')) el('ringkas-total').textContent = keRupiah(biaya + donasi + operasional);
  }

  ['donasi', 'operasional'].forEach(function (id) {
    if (el(id)) {
      pasangFormat(el(id));
      el(id).addEventListener('uang-berubah', perbaruiRingkasan);
    }
  });

  /* ---------------------------------------------------------------
     NOMINAL DITERIMA vs TAGIHAN
     ---------------------------------------------------------------
     Tagihannya berbeda menurut cara bayar: QRIS memakai kode unik di ujung
     nominal, tunai tidak. Kedua angka itu ditulis controller sebagai atribut
     data- pada formulirnya, supaya aturan "kode unik hanya untuk QRIS" tetap
     hidup di satu tempat (Pld2026KodeUnik::tagihanUntukMetode) dan tidak
     diulang di dalam skrip ini.

     Cara bayar sendiri boleh berganti tanpa memuat ulang halaman, dan yang
     perlu dilakukan skrip saat itu cuma dua: menyesuaikan nilai awal kolom
     nominal, lalu menghitung ulang selisihnya. Angka yang DITAMPILKAN tidak
     disentuh skrip sama sekali — itu urusan CSS (lihat _ots-lebar).
     --------------------------------------------------------------- */
  var nominal = el('nominal_dibayar');
  var formSelesai = el('form-selesai');

  if (nominal) {
    var tagihanQris = formSelesai ? keAngka(formSelesai.getAttribute('data-qris')) : 0;
    var tagihanTunai = formSelesai ? keAngka(formSelesai.getAttribute('data-tunai')) : tagihanQris;

    function bacaMetode() {
      if (!formSelesai) return 'tunai';

      var dipilih = formSelesai.querySelector('input[name="metode"]:checked');

      return dipilih ? dipilih.value : 'tunai';
    }

    function tagihanSekarang() {
      return bacaMetode() === 'qris' ? tagihanQris : tagihanTunai;
    }

    pasangFormat(nominal);

    function perbaruiSelisih() {
      var beda = keAngka(nominal.value) !== tagihanSekarang();

      if (el('field-catatan')) el('field-catatan').style.display = beda ? '' : 'none';
      if (el('pesan-selisih')) el('pesan-selisih').style.display = beda ? '' : 'none';
      if (el('ringkas-diterima')) el('ringkas-diterima').textContent = keRupiah(keAngka(nominal.value));
    }

    /* Ganti cara bayar: nilai awal kolom nominal ikut berganti — TETAPI hanya
       bila isinya memang belum disentuh panitia.

       Kolomnya dianggap belum disentuh selama isinya masih salah satu tagihan
       (atau kosong). Begitu panitia mengetik angka lain — mis. uang yang
       diterima lebih sedikit — angka itu yang dipertahankan, karena justru
       itulah selisih yang harus tercatat. Menimpanya dengan tagihan berarti
       menghapus satu-satunya bukti selisihnya. */
    function gantiMetode() {
      var angka = keAngka(nominal.value);

      if (nominal.value === '' || angka === tagihanQris || angka === tagihanTunai) {
        var tagihan = tagihanSekarang();
        nominal.value = tagihan === 0 ? '' : tagihan.toLocaleString('id-ID');
      }

      perbaruiSelisih();
    }

    var radioMetode = formSelesai ? formSelesai.querySelectorAll('input[name="metode"]') : [];

    for (var m = 0; m < radioMetode.length; m++) {
      radioMetode[m].addEventListener('change', gantiMetode);
    }

    nominal.addEventListener('uang-berubah', perbaruiSelisih);
    perbaruiSelisih();
  }

  /* ---------------------------------------------------------------
     TOMBOL SALIN NOMINAL
     ---------------------------------------------------------------
     Nominal ini dibacakan ke pendaftar yang mengetiknya sendiri di
     aplikasi bank atau dompet digital. Salah satu digit berarti uangnya
     tidak bisa dicocokkan, jadi menyalin jauh lebih aman daripada
     membaca ulang dari layar.
     --------------------------------------------------------------- */
  var tombolSalin = document.querySelectorAll('[data-salin]');

  for (var s = 0; s < tombolSalin.length; s++) {
    tombolSalin[s].addEventListener('click', function () {
      var teks = this.getAttribute('data-salin');
      var tombol = this;
      var semula = tombol.textContent;

      var berhasil = function () {
        tombol.textContent = 'Tersalin';
        setTimeout(function () { tombol.textContent = semula; }, 1600);
      };

      if (navigator.clipboard && navigator.clipboard.writeText) {
        navigator.clipboard.writeText(teks).then(berhasil, function () {
          tombol.textContent = 'Gagal menyalin — catat manual';
        });
        return;
      }

      // Cadangan untuk peramban yang menolak clipboard API di halaman
      // non-HTTPS. Panitia tetap harus bisa menyalinnya.
      var sementara = document.createElement('textarea');
      sementara.value = teks;
      sementara.style.position = 'fixed';
      sementara.style.opacity = '0';
      document.body.appendChild(sementara);
      sementara.select();

      try {
        document.execCommand('copy');
        berhasil();
      } catch (e) {
        tombol.textContent = 'Gagal menyalin — catat manual';
      }

      document.body.removeChild(sementara);
    });
  }

  /* ---------------------------------------------------------------
     MEMBERI TANDA PADA KOLOM YANG SALAH
     ---------------------------------------------------------------
     Pola yang sama dipakai formulir pendaftaran online (lihat bidang(),
     bersihkan(), tandai() di pendaftaran.blade.php) supaya satu modul ini
     tidak punya dua gaya penanganan galat yang berbeda — baik bagi panitia
     yang berpindah antara kedua layar itu, maupun bagi siapa pun yang nanti
     membacanya.

     Urutan pemeriksaannya penting: input peserta berada di dalam barisnya
     sendiri, bukan di dalam .field, jadi .ots-peserta harus dicek lebih dulu
     supaya tanda salahnya menempel pada baris yang salah, bukan pada seluruh
     kartu.
     --------------------------------------------------------------- */
  function bidang(kontrol) {
    return kontrol.closest('.ots-peserta') || kontrol.closest('.field');
  }

  function bersihkan(kontrol) {
    var b = bidang(kontrol);
    if (!b) return;

    b.classList.remove('salah');

    var lama = b.querySelector('.galat');
    if (lama) lama.remove();
  }

  function tandai(kontrol, pesan) {
    var b = bidang(kontrol);
    if (!b) return;

    b.classList.add('salah');

    var p = b.querySelector('.galat');
    if (!p) {
      p = document.createElement('p');
      p.className = 'galat';
      b.appendChild(p);
    }

    p.textContent = pesan;
  }

  /* ---------------------------------------------------------------
     NOMOR WHATSAPP — DIRAPIKAN SAAT MENINGGALKAN KOLOM
     ---------------------------------------------------------------
     Nomor yang salah ketik baru ketahuan saat tiket gagal terkirim, yaitu
     setelah pendaftar berdiri dari kursinya dan pergi. Karena itu nomornya
     dirapikan DI SINI, selagi orangnya masih di meja, dan bentuk yang akan
     tersimpan ditampilkan supaya bisa dibandingkan langsung.

     Aturan dan kalimatnya disalin dari Pld2026Uang::normalisasiKontak() dan
     PESAN_KONTAK lewat direktif json_encode-nya — bukan ditulis ulang. Yang menentukan tetap
     sisi server; yang di sini hanya supaya kesalahannya ketahuan lebih awal.
     --------------------------------------------------------------- */
  var POLA_KONTAK = @json(\App\Services\Pld2026Uang::POLA_KONTAK);
  var PESAN_KONTAK = @json(\App\Services\Pld2026Uang::PESAN_KONTAK);

  function normalisasiKontak(nomor) {
    var angka = String(nomor).replace(/[^0-9]/g, '');

    if (angka.indexOf('0') === 0) return '62' + angka.slice(1);
    if (angka.indexOf('8') === 0) return '62' + angka;
    if (angka.indexOf('620') === 0) return '62' + angka.slice(3);
    if (angka.indexOf('628') === 0) return angka;

    return angka;
  }

  function kontakSah(nomor) {
    return new RegExp(POLA_KONTAK.replace(/^\//, '').replace(/\/$/, '')).test(normalisasiKontak(nomor));
  }

  /* ---------------------------------------------------------------
     ATURAN ANGKA DAN EMAIL
     ---------------------------------------------------------------
     Disalin dari Pld2026Uang::POLA_RUPIAH dan dari aturan `email` Laravel,
     lewat direktif json_encode-nya — bukan ditulis ulang. Dipakai untuk kolom
     yang SERVER periksa tetapi halaman ini dulu tidak; lihat catatan panjang
     di periksaIsian() tentang apa yang terjadi saat keduanya berbeda pendapat.
     --------------------------------------------------------------- */
  var POLA_RUPIAH = @json(\App\Services\Pld2026Uang::POLA_RUPIAH);
  var POLA_EMAIL = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;

  /* Nilainya dibandingkan SESUDAH dipangkas.
   *
   * Middleware TrimStrings milik Laravel memangkas spasi di tepi lebih dulu di
   * sisi server, jadi "  100.000  " lolos di sana. Kalau di sini tidak
   * dipangkas, halaman akan menolaknya lebih dulu dan panitia tidak akan
   * pernah bisa mengirim formulir yang sebenarnya sah. */
  function rupiahSah(teks) {
    return new RegExp(POLA_RUPIAH.replace(/^\//, '').replace(/\/$/, ''))
      .test(String(teks).trim());
  }

  function emailSah(teks) {
    return POLA_EMAIL.test(String(teks).trim());
  }

  var kontak = el('no_kontak');

  if (kontak) {
    kontak.addEventListener('blur', function () {
      var petunjuk = el('petunjuk-kontak');
      var terisi = kontak.value.replace(/[^0-9]/g, '') !== '';

      if (!terisi) {
        if (petunjuk) petunjuk.hidden = true;
        bersihkan(kontak);
        periksaIsian();
        return;
      }

      if (kontakSah(kontak.value)) {
        // Kolomnya sengaja TIDAK ditulis ulang menjadi "62…" di sini.
        // Panitia sering membandingkan apa yang diketiknya dengan yang
        // dibacakan pendaftar; mengubah isi kolom di bawah tangannya terbaca
        // sebagai salah ketik yang diperbaiki mesin tanpa penjelasan. Bentuk
        // simpannya cukup ditunjukkan di bawah kolomnya.
        if (petunjuk) {
          petunjuk.hidden = false;
          petunjuk.textContent = 'Akan tersimpan sebagai ' + normalisasiKontak(kontak.value) + '.';
        }
        bersihkan(kontak);
      } else {
        if (petunjuk) petunjuk.hidden = true;
        tandai(kontak, PESAN_KONTAK);
      }

      periksaIsian();
    });
  }

  /* ---------------------------------------------------------------
     KOLOM YANG BELUM TERISI + TOMBOL LANJUT
     ---------------------------------------------------------------
     Isian yang dijaga di sini PERSIS mencerminkan validator
     Pld2026OtsController::simpan() yang benar-benar mewajibkannya:
     nomor WA (beserta formatnya), unit (hanya saat daftar unit manual yang
     tampil), setiap nama peserta, donasi, dan kedua pernyataan.

     email, kontribusi operasional, kelas, dan ukuran jersey TIDAK dijaga —
     di server pun keempatnya opsional. Menjaga yang tidak diwajibkan berarti
     mematikan tombol untuk kolom yang sebenarnya boleh kosong, dan panitia
     kehilangan satu-satunya jalan keluar dari layar itu.

     Yang dijaga di sini hanya kenyamanan: server tetap memeriksa ulang
     semuanya. Kalau skripnya gagal dimuat, tombolnya tetap hidup dan
     formulirnya tetap bisa dikirim — persis keadaan sebelum ini ada.
     --------------------------------------------------------------- */
  var btnLanjut = el('btn-lanjut');
  var kotakRingkas = el('ringkas-galat');

  /* Daftar kolom yang kurang dari pemeriksaan TERAKHIR, disimpan di luar
     fungsi supaya bisa dibaca penangan ketukan di bawah — dan supaya tidak
     ada dua perhitungan yang bisa saling menyimpang. */
  var kurangTerakhir = [];

  /* -----------------------------------------------------------------
     PESAN YANG DITITIPKAN SERVER SAAT HALAMAN INI KEMBALI
     -----------------------------------------------------------------
     Gerbang di halaman ini memeriksa aturan yang SAMA dengan server, tetapi
     ia tetap salinan: cukup satu aturan yang tertinggal — dan itulah yang
     berkali-kali terjadi di sini — untuk membuat keduanya berbeda pendapat.

     Saat berbeda pendapat, halaman ini tampak persis seperti halaman yang
     tidak terjadi apa-apa: tombolnya hidup, kotak ringkasannya tersembunyi,
     bilahnya diam, dan yang menolak adalah server di seberang. Panitia
     menekan tombol, halaman kembali, dan tidak ada satu pun tanda di tempat
     ia melihat. Karena itu pesan server dibaca di sini dan dijadikan bagian
     dari daftar yang kurang — supaya penyebabnya selalu muncul di bilah dan
     di kotak yang melayang, bukan hanya menempel di bawah kolomnya.

     Dikumpulkan SEKALI saat halaman dimuat, bukan tiap pemeriksaan: isinya
     ada di DOM dan tidak berubah setelah halaman selesai dirender. */
  var galatServer = [];

  if (formOts) {
    var pesanServer = formOts.querySelectorAll('p.galat');

    for (var gs = 0; gs < pesanServer.length; gs++) {
      var teksGalat = pesanServer[gs].textContent.trim();

      if (!teksGalat) continue;

      // Kolom yang dituju: yang terdekat SEBELUM pesannya. Pesan galat
      // dirender tepat sesudah blok kolomnya, jadi arah ke belakang yang
      // benar — bukan ke depan, yang akan menunjuk kolom berikutnya.
      var bidangGalat = null;
      var jalan = pesanServer[gs].previousElementSibling;

      while (jalan && !bidangGalat) {
        if (jalan.querySelector) {
          bidangGalat = jalan.querySelector('input, select, textarea');
        }
        jalan = jalan.previousElementSibling;
      }

      galatServer.push([bidangGalat, teksGalat]);
    }
  }

  /* Pesan server dibuang begitu kolomnya disentuh.
   *
   * Pesan itu menjelaskan nilai yang DIKIRIM tadi. Begitu nilainya diubah, ia
   * berhenti menjelaskan apa pun — dan membiarkannya tinggal akan membuat
   * daftar ini berbohong tentang keadaan formulir sekarang. */
  function sentuhGalatServer(kontrol) {
    for (var i = 0; i < galatServer.length; i++) {
      if (galatServer[i][0] === kontrol) galatServer[i][2] = true;
    }
  }

  if (formOts) {
    formOts.addEventListener('input', function (e) {
      sentuhGalatServer(e.target);
    }, true);

    // Fase tangkap (argumen ketiga `true`): kolom yang punya penangan sendiri
    // tetap terpantau, dan urutannya tidak bergantung pada penangan itu.
    formOts.addEventListener('change', function (e) {
      sentuhGalatServer(e.target);
    }, true);
  }

  function periksaIsian() {
    if (!btnLanjut) return;

    var kurang = [];

    /* Pesan server lebih dulu: ia yang paling pasti menjelaskan kenapa
       halaman ini kembali, dan ia yang paling sering luput dari pandangan. */
    for (var g = 0; g < galatServer.length; g++) {
      if (!galatServer[g][2]) kurang.push([galatServer[g][0], galatServer[g][1]]);
    }

    if (kontak) {
      if (!kontak.value.replace(/[^0-9]/g, '')) {
        kurang.push([kontak, 'Nomor WhatsApp']);
      } else if (!kontakSah(kontak.value)) {
        kurang.push([kontak, 'Nomor WhatsApp (formatnya belum benar)']);
      }
    }

    // Select unit hanya ada bila daftar unit dikirim server. Di lingkungan
    // dengan data kepegawaian, unitnya sudah pasti dan kolomnya tidak dirender.
    var unit = el('unit');
    if (unit && !unit.value) kurang.push([unit, 'Unit']);

    if (wadah) {
      var barisPeserta = wadah.querySelectorAll('.ots-peserta');

      for (var p = 0; p < barisPeserta.length; p++) {
        var nama = barisPeserta[p].querySelector('input');
        if (nama && !nama.value.trim()) {
          kurang.push([nama, 'Nama peserta ' + (p + 1)]);
        }
      }
    }

    /* Donasi juga OPSIONAL sekarang — jadi diperiksa persis seperti operasional
     * dan email di bawah: HANYA saat terisi. Pemeriksaan "harus lebih dari nol"
     * yang dulu ada di sini ikut dibuang, karena server pun tidak lagi
     * menuntutnya; dua sisi yang berbeda pendapat membuat tombolnya seolah
     * tidak melakukan apa-apa — lihat catatan di bawah. */
    var donasiEl = el('donasi');

    if (donasiEl && donasiEl.value.trim() !== '' && !rupiahSah(donasiEl.value)) {
      kurang.push([donasiEl, 'Donasi (formatnya belum benar)']);
    }

    /* Operasional dan email OPSIONAL — jadi hanya diperiksa saat terisi.
     *
     * Tetapi keduanya WAJIB diperiksa, dan itulah celah yang membuat tombolnya
     * tampak "tidak melakukan apa-apa". Server menolak keduanya bila formatnya
     * salah, sedangkan halaman ini dulu tidak memeriksanya sama sekali: tombol
     * tetap hidup, kotak ringkasan tetap tersembunyi, bilah tetap diam, lalu
     * server mengembalikan halaman tanpa satu pun tanda di tempat panitia
     * melihat. Yang tersisa hanya pesan di bawah kolomnya, jauh di atas layar.
     *
     * Nama kolomnya di sini sengaja sama bunyinya dengan yang dipakai server,
     * supaya panitia yang melihat baris ini lalu menemukan pesan server di
     * bawah kolomnya membaca dua kalimat yang sama, bukan dua hal berbeda. */
    var operasionalEl = el('operasional');

    if (operasionalEl && operasionalEl.value.trim() !== '' && !rupiahSah(operasionalEl.value)) {
      kurang.push([operasionalEl, 'Kontribusi operasional (formatnya belum benar)']);
    }

    var emailEl = el('email');

    if (emailEl && emailEl.value.trim() !== '' && !emailSah(emailEl.value)) {
      kurang.push([emailEl, 'Email (formatnya belum benar)']);
    }

    var setuju = ['setuju_kebenaran', 'setuju_dokumentasi'];
    for (var s = 0; s < setuju.length; s++) {
      var kotak = document.querySelector('input[name="' + setuju[s] + '"]');
      if (kotak && !kotak.checked) {
        kurang.push([kotak, kotak.name === 'setuju_kebenaran'
          ? 'Pernyataan data sudah benar'
          : 'Persetujuan dokumentasi']);
      }
    }

    if (kotakRingkas) {
      var daftar = el('ringkas-galat-daftar');
      var judul = el('ringkas-galat-judul');

      if (daftar) {
        // Susunannya dibuat ulang tiap kali, bukan ditambal: jumlah barisnya
        // berubah-ubah dan menyisakan butir lama adalah cara paling gampang
        // membuat daftar ini berbohong.
        while (daftar.firstChild) daftar.removeChild(daftar.firstChild);

        for (var k = 0; k < kurang.length; k++) {
          var butir = document.createElement('li');
          var tautan = document.createElement('button');
          tautan.type = 'button';
          tautan.textContent = kurang[k][1];

          // Mengetuk nama kolomnya memindahkan fokus ke sana. Tanpa ini,
          // daftarnya hanya memberi tahu apa yang kurang, bukan di mana.
          // Urutannya dipakai, bukan elemennya, supaya jalannya sama persis
          // dengan ketukan pada tombol mati.
          tautan.addEventListener('click', (function (urutan) {
            return function () { lompatKeKurang(urutan); };
          })(k));

          butir.appendChild(tautan);
          daftar.appendChild(butir);
        }
      }
      if (judul) {
        judul.textContent = kurang.length === 1
          ? 'Masih ada 1 kolom yang belum diisi'
          : 'Masih ada ' + kurang.length + ' kolom yang belum diisi';
      }

      kotakRingkas.hidden = kurang.length === 0;
    }

    btnLanjut.disabled = kurang.length > 0;
    kurangTerakhir = kurang;

    var terkunci = el('tombol-terkunci');
    if (terkunci) {
      terkunci.textContent = kurang.length === 0 ? '' : 'Belum diisi: ' + sebutKurang() + '.';
      terkunci.hidden = kurang.length === 0;
    }
  }

  /* Nama kolom yang kurang, untuk baris di samping tombol.
   *
   * Sebelumnya baris ini hanya menyebut JUMLAHNYA ("Lengkapi 2 kolom yang
   * ditandai"). Jumlah tidak menolong siapa pun yang sedang berdiri di depan
   * antrean: kolomnya harus dicari sendiri, dan di formulir sepanjang ini
   * kolom yang kurang sering berada jauh di atas layar. Karena kotak daftarnya
   * sekarang bisa melayang di sisi kanan layar — terpisah dari baris ini —
   * baris ini yang harus bisa berdiri sendiri.
   *
   * Dibatasi dua nama lalu "+N lainnya": bilah ini setinggi satu baris, dan
   * daftar yang panjang akan mendorong tombolnya turun — persis yang dihindari
   * dengan memindahkan ringkasan ke bilah. Sebutan lengkapnya tetap ada di
   * kotak daftar, yang bisa diketuk satu per satu. */
  function sebutKurang() {
    var nama = [];

    for (var i = 0; i < kurangTerakhir.length && i < 2; i++) {
      nama.push(kurangTerakhir[i][1]);
    }

    var sisa = kurangTerakhir.length - nama.length;

    return nama.join(', ') + (sisa > 0 ? ', +' + sisa + ' lainnya' : '');
  }

  // Pengetikan dan centang didelegasikan ke formulirnya, bukan dipasang ke
  // tiap kolom: baris peserta ditambah dan dihapus terus-menerus, dan kolom
  // yang dipasangi listener langsung akan ikut hilang bersama barisnya.
  if (formOts) {
    formOts.addEventListener('input', periksaIsian);
    formOts.addEventListener('change', periksaIsian);

    // Perubahan JUMLAH baris peserta tidak memicu input maupun change: baris
    // baru muncul lewat appendChild, tombol hapus memanggil remove(), dan
    // tempelan daftar nama menambahkan beberapa baris sekaligus. Karena itu
    // isi wadahnya yang diamati, bukan peristiwanya.
    if (wadah && window.MutationObserver) {
      new MutationObserver(periksaIsian).observe(wadah, { childList: true });
    }

    periksaIsian();

    /* -----------------------------------------------------------------
       MENGETUK TOMBOL YANG MATI
       -----------------------------------------------------------------
       Tombol yang `disabled` tidak mengirim peristiwa klik sama sekali —
       di peramban, kliknya jatuh ke elemen induknya. Jadi penangannya
       duduk di bilahnya, dan yang menentukan apakah ketukan itu mengenai
       tombolnya adalah letak ketukan terhadap kotak tombolnya. Tanpa
       pemeriksaan itu, mengetuk tombol "Peringatan" di sebelahnya akan
       ikut menggulirkan halaman.

       Yang dilakukan saat ketukan mengenai tombol mati: lompat ke kolom
       pertama yang kurang. Sebelumnya ketukan itu tidak melakukan apa
       pun — tombol mati yang diam membuat panitia menekannya berulang
       kali lalu menyalahkan tabletnya. */
    var bilah = btnLanjut.closest('.ots-bilah');

    if (bilah) {
      bilah.addEventListener('click', function (e) {
        if (!btnLanjut.disabled || kurangTerakhir.length === 0) return;

        var kotak = btnLanjut.getBoundingClientRect();
        var mengenaiTombol = e.clientX >= kotak.left && e.clientX <= kotak.right
          && e.clientY >= kotak.top && e.clientY <= kotak.bottom;

        if (!mengenaiTombol) return;

        lompatKeKurang(0);
      });
    }
  }

  /* Mendekatkan satu kolom yang kurang ke tengah layar lalu memfokuskannya.
   *
   * Dipakai dua tempat: butir di kotak daftar (yang menyebut kolomnya dengan
   * nama) dan ketukan pada tombol mati. Dijadikan satu fungsi supaya keduanya
   * berperilaku sama — kolom yang sama harus mendarat di tempat yang sama juga
   * dari kedua jalan itu. */
  function lompatKeKurang(urutan) {
    if (!kurangTerakhir[urutan]) return;

    var kontrol = kurangTerakhir[urutan][0];

    // Pesan yang dititipkan server tidak selalu bisa dipasangkan ke sebuah
    // kolom — misalnya galat yang menyangkut seluruh formulir. Butirnya tetap
    // ditampilkan di daftar, tetapi tidak ada yang bisa dituju.
    if (!kontrol) return;

    if (kontrol.scrollIntoView) kontrol.scrollIntoView({ block: 'center', behavior: 'smooth' });
    if (kontrol.focus) kontrol.focus();
  }

  /* ---------------------------------------------------------------
     PENJAGA KLIK GANDA
     ---------------------------------------------------------------
     Menonaktifkan tombol setelah klik pertama. Ini HANYA mengurangi
     permintaan yang terkirim, bukan yang menjamin keamanannya — dua
     permintaan yang benar-benar bersamaan tetap bisa sampai, dan yang
     menanganinya adalah UPDATE bersyarat + insertOrIgnore di server.

     Formulirnya sendiri sengaja TIDAK dinonaktifkan seluruhnya: kalau
     tombolnya dinonaktifkan lalu pengiriman gagal, panitia akan terjebak
     dengan tombol mati dan tidak tahu harus berbuat apa.

     Penjaga ini juga yang menghentikan Ctrl+Enter ganda: requestSubmit()
     memicu event submit yang sama dengan klik tombol.
     --------------------------------------------------------------- */
  [el('btn-lanjut'), el('btn-selesai')].forEach(function (tombol) {
    if (!tombol) return;

    tombol.closest('form').addEventListener('submit', function () {
      tombol.disabled = true;
      tombol.textContent = 'Menyimpan…';
    });
  });
})();
</script>
@endpush
