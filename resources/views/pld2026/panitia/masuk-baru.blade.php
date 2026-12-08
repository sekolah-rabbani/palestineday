@extends('pld2026.layout-baru')

@section('judul', 'Masuk Panitia — Palestine Day 2026')
@section('subjudul', 'Panel Panitia')

{{-- Gaya halaman ini dilebarkan lewat @push('kepala'), BUKAN @push('gaya'):
     layout menaruh @stack('gaya') SEBELUM blok <style>-nya, sedangkan
     @stack('kepala') sesudahnya. Lewat `gaya`, aturan di bawah akan kalah dari
     aturan layout yang menyentuh selektor yang sama. Lihat catatan yang sama
     di _ots-lebar.blade.php. --}}
@push('kepala')
<style>
  /* ---------------------------------------------------------------------
     Kerangka halaman masuk.

     480px bawaan layout dipertahankan — formulir masuk tidak perlu lebih
     lebar, dan kolom yang sempit membuat mata jatuh tepat ke kolom isian.
     Yang ditambahkan di sini hanya dua hal yang menentukan kecepatan di meja
     panitia: sasaran sentuh yang lebih besar, dan tinggi halaman yang tidak
     memaksa menggulir di tablet mendatar.
     --------------------------------------------------------------------- */
  .masuk-bungkus{
    width:100%;max-width:440px;margin:0 auto;
    padding:0 16px 24px;
  }
  /* Layar tinggi: bungkusnya mengambang di tengah, bukan menempel di atas.
     Panitia membuka halaman ini berkali-kali dalam sehari, dan kartu yang
     selalu muncul di tinggi yang sama lebih cepat dikenali daripada kartu yang
     berpindah-pindah mengikuti panjang isi bantuannya. */
  @media (min-height:760px){
    .masuk-bungkus{padding-top:min(9vh,72px)}
  }

  /* Kartu masuk memakai .kartu milik layout, tetapi jarak luarnya di nol-kan
     karena bungkus di atas sudah mengaturnya — kalau tidak, margin 16px milik
     layout menambah lebar dan kartunya melebar keluar bungkusnya. */
  .masuk-bungkus .kartu{margin-left:0;margin-right:0}
  .masuk-bungkus .page-head{padding:0 0 14px}

  /* ---------------------------------------------------------------------
     Kolom isian yang lebih tinggi

     ATURAN LAYOUT DISALIN, bukan ditimpa sebagian. .field input di layout
     menetapkan padding 11px 12px; menaikkan padding saja lewat selektor yang
     lebih spesifik akan membuat kolomnya lebih tinggi tetapi tetap selebar
     yang sama — dan justru tinggi itulah yang dibutuhkan jari di tablet.

     48px adalah ambang sasaran sentuh yang dipakai seluruh halaman panitia.
     --------------------------------------------------------------------- */
  .masuk-bungkus .field label{font-size:.83rem;margin-bottom:7px}
  .masuk-bungkus .field input[type=text],
  .masuk-bungkus .field input[type=password]{
    min-height:48px;padding:12px 13px;font-size:.95rem;border-radius:11px;
  }

  /* Kunci "wajib" dan keterangan bantuan tetap kecil: yang perlu besar hanya
     kotak yang disentuh, bukan kalimat yang dibaca. */
  .masuk-bungkus .field .bantuan{font-size:.72rem}

  /* ---------------------------------------------------------------------
     Kolom sandi dengan tombol lihat/sembunyikan
     --------------------------------------------------------------------- */
  .masuk-sandi{position:relative}
  .masuk-sandi input{padding-right:74px !important}
  .masuk-sandi .intip{
    position:absolute;top:50%;right:6px;transform:translateY(-50%);
    min-width:60px;min-height:36px;padding:0 10px;
    border:1px solid var(--fiber-200);border-radius:8px;background:#fff;
    font-family:inherit;font-size:.72rem;font-weight:700;color:var(--fiber-800);
    cursor:pointer;
  }
  .masuk-sandi .intip:hover{border-color:var(--fiber-600)}
  .masuk-sandi .intip[aria-pressed="true"]{
    background:var(--fiber-100);border-color:var(--fiber-600);
  }

  /* Peringatan Caps Lock. Panitia memakai tablet dengan papan tik layar, dan
     sandi yang diketik dengan Caps Lock menyala gagal tanpa sebab yang
     terlihat — pesannya sama dengan sandi yang salah. */
  .masuk-caps{
    display:flex;gap:8px;align-items:flex-start;
    margin:10px 0 0;padding:9px 11px;border-radius:10px;
    background:var(--accent);color:var(--accent-teks);
    font-size:.75rem;line-height:1.45;font-weight:600;
  }
  .masuk-caps[hidden]{display:none}

  /* Tombol masuk: satu-satunya tombol besar di halaman ini, jadi ia boleh
     memakai lebar penuh dan tinggi yang lega. */
  .masuk-bungkus .btn-utama{width:100%;margin-top:18px;min-height:52px}

  /* ---------------------------------------------------------------------
     Bantuan — dilipat
     ---------------------------------------------------------------------
     Sebelumnya empat paragraf yang selalu terbuka, dan tingginya melebihi
     formulirnya sendiri. Isinya tetap sama persis; yang berubah hanya ia
     tidak lagi mendorong kolom isian ke bawah layar.
     --------------------------------------------------------------------- */
  .masuk-bantuan{margin-top:14px;padding:0;overflow:hidden}
  .masuk-bantuan > summary{
    cursor:pointer;list-style:none;
    padding:14px 16px;
    font-size:.83rem;font-weight:700;color:var(--purple-teks);
    display:flex;align-items:center;justify-content:space-between;gap:10px;
  }
  .masuk-bantuan > summary::-webkit-details-marker{display:none}
  .masuk-bantuan > summary::after{
    content:"+";flex:0 0 auto;
    font-size:1rem;font-weight:700;color:var(--fiber-600);line-height:1;
  }
  .masuk-bantuan[open] > summary::after{content:"–"}
  .masuk-bantuan[open] > summary{border-bottom:1px solid var(--fiber-100)}
  .masuk-bantuan .isi{padding:13px 16px 15px}
  .masuk-bantuan .isi p{
    margin:0 0 10px;font-size:.77rem;line-height:1.6;color:var(--fiber-800);
  }
  .masuk-bantuan .isi p:last-child{margin-bottom:0}

  /* Jalan kembali ke pendaftaran umum, diletakkan di luar kartu supaya tidak
     bersaing dengan tombol masuk. */
  .masuk-kaki{
    margin:14px 0 0;text-align:center;
    font-size:.75rem;color:var(--muted);line-height:1.6;
  }
  .masuk-kaki a{color:var(--purple-teks);font-weight:600}

  /* ===================================================================
     UKURAN KOLOM ISIAN DI PERANGKAT SENTUH — 16px
     ===================================================================
     iOS Safari memperbesar seluruh halaman begitu kolom isian difokus,
     kalau huruf kolom itu lebih kecil dari 16px. Kolom di sini .95rem,
     dan memang cuma kurang seperempat piksel dari ambangnya — tetapi
     "hampir cukup" tetap berarti halaman meloncat zoom saat panitia
     mengetik sandinya di iPhone.

     Nilai .95rem di atas dibiarkan apa adanya supaya tampilan desktop
     tidak ikut berubah. Selengkapnya — termasuk kenapa bukan
     maximum-scale=1 — ada di layout-baru.blade.php.
     ------------------------------------------------------------------- */
  @media (hover:none) and (pointer:coarse){
    .masuk-bungkus .field input[type=text],
    .masuk-bungkus .field input[type=password]{
      font-size:16px;
    }
  }
</style>
@endpush

@section('konten')

<div class="masuk-bungkus">

  <div class="page-head">
    <span class="tanda">Panel Panitia</span>
    <h1>Masuk Panitia</h1>
    <p>
      Untuk panitia yang menginput pendaftaran di lokasi acara.
    </p>
  </div>

  <div class="kartu">

    {{-- Pesan dari middleware: sesi berakhir, peran dicabut, atau belum masuk. --}}
    @if (session('galat'))
      <div class="alert alert-error" style="margin:0 0 14px">{{ session('galat') }}</div>
    @endif

    @if (session('sukses'))
      <div class="alert alert-info" style="margin:0 0 14px">{{ session('sukses') }}</div>
    @endif

    {{-- Galat kredensial TIDAK ditampilkan di sini. Layout sudah punya ringkasan
         galat bawaannya sendiri ("Mohon diperiksa kembali"), dan menambah kotak
         kedua membuat kalimat yang sama muncul dua kali di satu halaman.

         Ringkasan itu sengaja dibiarkan apa adanya: pesannya selalu tentang
         pasangan NIK/sandi, tidak pernah tentang satu kolom tertentu, sehingga
         menempelkannya ke kolom no_hp justru menyesatkan — sandi yang salah akan
         tampak seperti kesalahan NIK.

         View yang memang ingin mengurus galatnya sendiri mematikan ringkasan itu
         dengan @section('galat-sendiri') — lihat pendaftaran.blade.php. --}}

    <form method="POST" action="{{ route('pld2026.panitia.masuk.kirim') }}">
      @csrf

      <div class="field">
        <label for="no_hp">NIK / Nomor HP <span class="wajib">*</span></label>
        <input type="text" name="no_hp" id="no_hp" value="{{ old('no_hp') }}"
               inputmode="text" autocomplete="username" enterkeyhint="next"
               required autofocus>
        <p class="bantuan">
          Panitia sekolah mengisi <strong>NIK</strong> — nomor yang sama yang
          dipakai untuk masuk ke aplikasi Sekolah Rabbani. Akun administrator
          memakai nomor HP yang terdaftar.
        </p>
      </div>

      <div class="field">
        <label for="password">Kata Sandi <span class="wajib">*</span></label>

        {{-- Tombol "Lihat" ada di dalam kolomnya, bukan di bawahnya: mata
             panitia sedang berada di kolom itu ketika ia ragu, dan memindahkan
             pandangannya ke tombol lain menambah satu langkah yang terjadi
             berkali-kali sehari. Nilai sandinya tidak pernah dikirim ke mana
             pun — yang berubah hanya atribut type-nya. --}}
        <div class="masuk-sandi">
          <input type="password" name="password" id="password"
                 autocomplete="current-password" enterkeyhint="go" required>
          <button type="button" class="intip" id="btn-intip"
                  aria-pressed="false" aria-controls="password">Lihat</button>
        </div>

        <p class="bantuan">
          Kata sandi yang sama dengan akun Sekolah Rabbani Anda.
        </p>
      </div>

      {{-- Caps Lock: disembunyikan sampai benar-benar menyala, dan ikut
           disembunyikan lagi begitu dimatikan. --}}
      <p class="masuk-caps" id="peringatan-caps" hidden>
        <span aria-hidden="true">⇪</span>
        <span>Caps Lock sedang menyala — kata sandi akan terbaca huruf besar semua.</span>
      </p>

      <button type="submit" class="btn btn-utama">Masuk</button>
    </form>
  </div>

  <details class="kartu masuk-bantuan">
    <summary>Belum bisa masuk?</summary>
    <div class="isi">
      <p>
        Kata sandi yang benar pun akan ditolak bila akun Anda belum diberi peran
        panitia Palestine Day 2026, atau bila akunnya dinonaktifkan oleh Tim IT Manajemen.
      </p>
      <p>
        Peran panitia diberikan lewat aplikasi Sekolah Rabbani, bukan dari halaman
        ini. Panitia di level Manajemen sekolah bila akun Anda seharusnya sudah punya akses.
      </p>
      <p>
        Muncul pesan bahwa percobaan terlalu banyak? Tunggu satu menit, lalu coba lagi.
      </p>
    </div>
  </details>

  <p class="masuk-kaki">
    Mencari pendaftaran untuk umum?
    <a href="{{ route('pld2026.pendaftaran.form') }}">Buka formulir pendaftaran &rarr;</a>
  </p>

</div>

@endsection

@push('skrip')
<script>
/* ======================================================================
   SKRIP HALAMAN MASUK
   ======================================================================
   Keduanya murni kenyamanan: formulir yang sama tetap bisa diisi dan
   dikirim tanpa satu pun baris di bawah ini. Tidak ada aturan keamanan
   yang bergantung padanya — pemeriksaan kata sandi, status akun, dan
   perannya seluruhnya di server.

   Ditulis tanpa pustaka, sama seperti skrip halaman on-the-spot.
   ====================================================================== */
(function () {
  'use strict';

  var el = function (id) { return document.getElementById(id); };

  /* ---------------------------------------------------------------
     LIHAT / SEMBUNYIKAN KATA SANDI
     ---------------------------------------------------------------
     Nilai sandinya tidak disalin ke kolom lain dan tidak pernah dibaca
     skrip ini — yang berubah hanya atribut type pada kolom yang sama,
     sehingga apa pun yang dikirim formulir tetap sama.
     --------------------------------------------------------------- */
  var sandi = el('password');
  var intip = el('btn-intip');

  if (sandi && intip) {
    intip.addEventListener('click', function () {
      var terbuka = sandi.type === 'password';

      sandi.type = terbuka ? 'text' : 'password';
      intip.textContent = terbuka ? 'Sembunyi' : 'Lihat';
      intip.setAttribute('aria-pressed', terbuka ? 'true' : 'false');

      // Fokus dikembalikan ke kolomnya supaya panitia bisa langsung
      // melanjutkan mengetik tanpa menyentuh kolomnya lagi.
      sandi.focus();
      // Kursor ditaruh di ujung, bukan di awal — Safari menaruh kursor di
      // awal saat atribut type berganti.
      var akhir = sandi.value.length;
      try { sandi.setSelectionRange(akhir, akhir); } catch (e) { /* bukan input teks */ }
    });
  }

  /* ---------------------------------------------------------------
     PERINGATAN CAPS LOCK
     ---------------------------------------------------------------
     Diperiksa pada tiga kejadian, dan ketiganya perlu:

       keydown/keyup — keadaan Caps Lock hanya bisa dibaca dari peristiwa
                       papan tik; ia tidak berubah saat halaman dimuat dan
                       tidak dilaporkan oleh peristiwa fokus.
       blur          — begitu panitia meninggalkan kolomnya, peringatannya
                       dibuang. Membiarkannya menyala saat kolomnya tidak
                       disunting membuat pesannya berhenti berarti.

     getModifierState tidak ada di papan tik layar sebagian peramban; kalau
     begitu, peringatannya cukup tidak pernah muncul.
     --------------------------------------------------------------- */
  var pesan = el('peringatan-caps');

  function periksaCaps(e) {
    if (!pesan || !e || typeof e.getModifierState !== 'function') return;
    pesan.hidden = !e.getModifierState('CapsLock');
  }

  function sembunyikanCaps() {
    if (pesan) pesan.hidden = true;
  }

  if (pesan && sandi) {
    ['keydown', 'keyup'].forEach(function (nama) {
      sandi.addEventListener(nama, periksaCaps);
    });
    sandi.addEventListener('blur', sembunyikanCaps);
  }

  /* ---------------------------------------------------------------
     FOKUS AWAL
     ---------------------------------------------------------------
     Halaman yang kembali karena validasi gagal sudah menempatkan fokusnya
     sendiri; memindahkannya ke NIK justru menutupi kolom yang salah. Jadi
     fokus hanya dipindahkan kalau kolomnya memang masih kosong.
     --------------------------------------------------------------- */
  var nik = el('no_hp');

  if (nik && !nik.value) nik.focus();
})();
</script>
@endpush
