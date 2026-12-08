@extends('pld2026.layout')

@section('judul', 'Desain Lama — Palestine Day 2026')
@section('subjudul', 'Desain Lama')

{{-- Gaya halaman ini dilebarkan lewat @push('kepala'), BUKAN @push('gaya'):
     layout menaruh @stack('gaya') SEBELUM blok <style>-nya, sedangkan
     @stack('kepala') sesudahnya. Lewat `gaya`, aturan di bawah akan kalah dari
     aturan layout yang menyentuh selektor yang sama. Catatan yang sama ada di
     panitia/masuk.blade.php.

     Halaman ini adalah SATU-SATUNYA halaman pohon desain lama yang terbuka
     tanpa sandi. Karena itu ia sengaja tidak menampilkan satu pun tautan ke
     halaman lain di pohon ini: semuanya akan memantul kembali ke sini.
     Satu-satunya jalan keluar adalah alamat utama desain baru. --}}
@push('kepala')
<meta name="robots" content="noindex, nofollow">
<style>
  /* Kerangka halaman disalin dari panitia/masuk.blade.php supaya kedua
     halaman masuk di modul ini terasa satu keluarga, dan supaya pengunjung
     yang pernah memakai panel panitia mengenali bentuknya. */
  .lama-bungkus{
    width:100%;max-width:440px;margin:0 auto;
    padding:0 16px 24px;
  }
  @media (min-height:760px){
    .lama-bungkus{padding-top:min(9vh,72px)}
  }
  .lama-bungkus .kartu{margin-left:0;margin-right:0}
  .lama-bungkus .page-head{padding:0 0 14px}

  /* Sasaran sentuh 48px, sama dengan seluruh halaman panitia. */
  .lama-bungkus .field label{font-size:.83rem;margin-bottom:7px}
  .lama-bungkus .field input[type=password],
  .lama-bungkus .field input[type=text]{
    min-height:48px;padding:12px 13px;font-size:.95rem;border-radius:11px;
  }
  .lama-bungkus .field .bantuan{font-size:.72rem}

  /* Kolom sandi dengan tombol lihat/sembunyikan. */
  .lama-sandi{position:relative}
  .lama-sandi input{padding-right:74px !important}
  .lama-sandi .intip{
    position:absolute;top:50%;right:6px;transform:translateY(-50%);
    min-width:60px;min-height:36px;padding:0 10px;
    border:1px solid var(--fiber-200);border-radius:8px;background:#fff;
    font-family:inherit;font-size:.72rem;font-weight:700;color:var(--fiber-800);
    cursor:pointer;
  }
  .lama-sandi .intip:hover{border-color:var(--fiber-600)}
  .lama-sandi .intip[aria-pressed="true"]{
    background:var(--fiber-100);border-color:var(--fiber-600);
  }

  .lama-bungkus .btn-utama{width:100%;margin-top:18px;min-height:52px}

  /* Panel "sudah punya akses". Dua tombolnya sengaja tidak sama berat:
     membuka arsip adalah tindakan yang diinginkan, menguncinya kembali
     bukan. */
  .lama-panel .aksi{margin:0}
  .lama-panel .btn-utama{width:100%;min-height:52px;margin:0}
  .lama-panel .btn-garis{
    width:100%;min-height:48px;margin-top:10px;
    display:flex;align-items:center;justify-content:center;
  }

  .lama-kaki{
    margin:14px 0 0;text-align:center;
    font-size:.75rem;color:var(--muted);line-height:1.6;
  }
  .lama-kaki a{color:var(--purple-teks);font-weight:600}

  /* ---------------------------------------------------------------------
     UKURAN KOLOM SANDI DI PERANGKAT SENTUH — 16px

     iOS Safari memperbesar seluruh halaman begitu kolom isian difokus,
     kalau huruf kolom itu lebih kecil dari 16px. Kolom di sini .95rem,
     jadi halaman ini pun ikut meloncat zoom saat sandinya diketik dari
     iPhone.

     .95rem di atas dibiarkan apa adanya supaya tampilan desktop tidak
     berubah. Selengkapnya — termasuk kenapa bukan maximum-scale=1 — ada
     di layout-baru.blade.php.
     ------------------------------------------------------------------- */
  @media (hover:none) and (pointer:coarse){
    .lama-bungkus .field input[type=password],
    .lama-bungkus .field input[type=text]{
      font-size:16px;
    }
  }
</style>
@endpush

@section('konten')

<div class="lama-bungkus">

  <div class="page-head">
    <span class="tanda">Arsip</span>
    <h1>Desain Lama</h1>
    <p>
      Halaman ini menyimpan desain Palestine Day 2026 yang lama, sebelum
      digantikan desain yang sekarang dipakai.
    </p>
  </div>

  <div class="kartu">

    @if (! $adaSandi)

      {{-- Sandinya kosong di pengaturan. Halaman ini mengunci SEMUA orang,
           termasuk panitia — jadi formulirnya tidak ditampilkan sama sekali.
           Menampilkan kolom isian yang pasti menolak apa pun lebih buruk
           daripada mengatakannya terus terang. --}}
      <div class="alert alert-error" style="margin:0">
        <strong>Arsip ini sedang terkunci.</strong>
        <ul>
          <li>
            Sandi arsip belum diisi di pengaturan, sehingga tidak ada satu pun
            sandi yang bisa membukanya.
          </li>
          <li>
            Panitia dapat mengisinya lewat menu pengaturan, pada bagian
            <em>gerbang</em>.
          </li>
        </ul>
      </div>

    @elseif ($sudahMasuk)

      {{-- Peramban ini sudah memegang akses, lalu kembali ke halaman ini.
           Halaman ini juga satu-satunya tempat akses itu bisa dicabut — kalau
           tidak, sekali memasukkan sandi berarti selamanya, tanpa jalan
           keluar selain menghapus cookie sendiri. --}}
      <div class="lama-panel">
        <p style="margin:0 0 16px;font-size:.86rem;line-height:1.65">
          Peramban ini sudah punya akses ke desain lama, dan akan terus
          punya sampai jendela peramban ditutup.
        </p>

        <div class="aksi">
          <a class="btn btn-utama" href="{{ route('pld2026.index') }}">Buka Desain Lama</a>
        </div>

        <form method="POST" action="{{ route('pld2026.lama.keluar') }}">
          @csrf
          <button type="submit" class="btn btn-garis">Kunci Kembali</button>
        </form>
      </div>

    @else

      <form method="POST" action="{{ route('pld2026.lama.masuk.kirim') }}">
        @csrf

        <div class="field">
          <label for="sandi">Kata Sandi <span class="wajib">*</span></label>

          <div class="lama-sandi">
            <input type="password" name="sandi" id="sandi"
                   autocomplete="current-password" enterkeyhint="go" required autofocus>
            <button type="button" class="intip" id="btn-intip"
                    aria-pressed="false" aria-controls="sandi">Lihat</button>
          </div>

          <p class="bantuan">
            Sandi arsip, berbeda dari kata kunci tester desain baru.
          </p>
        </div>

        <button type="submit" class="btn btn-utama">Buka Arsip</button>
      </form>

    @endif

  </div>

  {{-- Satu-satunya tautan keluar dari halaman ini. Menunjuk alamat utama
       (desain baru) lewat url('/'), BUKAN lewat route('pld2026.index') —
       rute itu di pohon ini menunjuk /pld2026-old, yaitu halaman yang justru
       sedang dijaga sandi. --}}
  <p class="lama-kaki">
    Mencari halaman Palestine Day 2026 yang sekarang?
    <a href="{{ url('/') }}">Buka halaman utama &rarr;</a>
  </p>

</div>

@endsection

@push('skrip')
<script>
/* ======================================================================
   LIHAT / SEMBUNYIKAN SANDI
   ======================================================================
   Murni kenyamanan: formulirnya tetap bisa diisi dan dikirim tanpanya.
   Tidak ada aturan keamanan yang bergantung pada skrip ini — perbandingan
   sandinya seluruhnya di server.

   Disalin dari panitia/masuk.blade.php. Nilai sandinya tidak pernah dibaca
   skrip ini; yang berubah hanya atribut type pada kolom yang sama, jadi apa
   yang dikirim formulir tetap sama.
   ====================================================================== */
(function () {
  'use strict';

  var sandi = document.getElementById('sandi');
  var intip = document.getElementById('btn-intip');

  if (!sandi || !intip) { return; }

  intip.addEventListener('click', function () {
    var terbuka = sandi.type === 'password';

    sandi.type = terbuka ? 'text' : 'password';
    intip.textContent = terbuka ? 'Sembunyi' : 'Lihat';
    intip.setAttribute('aria-pressed', terbuka ? 'true' : 'false');

    // Fokus dikembalikan ke kolomnya supaya bisa langsung lanjut mengetik.
    sandi.focus();
    // Kursor ditaruh di ujung — Safari menaruhnya di awal saat type berganti.
    var akhir = sandi.value.length;
    try { sandi.setSelectionRange(akhir, akhir); } catch (e) { /* bukan input teks */ }
  });
})();
</script>
@endpush
