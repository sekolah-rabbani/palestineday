@extends('pld2026.layout-baru')

@section('judul', 'Belum Dibuka — Palestine Day 2026')
@section('subjudul', 'Belum Dibuka')

{{-- Gaya halaman ini dilebarkan lewat @push('kepala'), BUKAN @push('gaya'):
     layout menaruh @stack('gaya') SEBELUM blok <style>-nya, sedangkan
     @stack('kepala') sesudahnya. Lewat `gaya`, aturan di bawah akan kalah dari
     aturan layout yang menyentuh selektor yang sama. Catatan yang sama ada di
     panitia/masuk-baru.blade.php dan _ots-lebar.blade.php.

     Halaman ini dipasang noindex karena isinya cuma pernyataan "belum
     dibuka" — tidak ada gunanya terindeks mesin pencari, dan yang terindeks
     justru bisa muncul di hasil pencarian beberapa hari setelah gerbangnya
     terbuka, saat alamat itu sudah menyajikan isi yang sebenarnya. --}}
@push('kepala')
<meta name="robots" content="noindex, nofollow">
<style>
  /* Halaman ini sengaja SETIPIS MUNGKIN.
     Pengunjung yang sampai ke sini sedang tidak bisa apa-apa: pendaftaran
     belum dibuka, dan tidak ada satu pun tindakan yang bisa dia lakukan di
     sini selain menunggu atau kembali. Karena itu isinya hanya tiga hal —
     kapan, sisa waktu, dan jalan pulang. */
  .tutup-bungkus{
    width:100%;max-width:440px;margin:0 auto;
    padding:0 16px 24px;
  }
  @media (min-height:760px){
    .tutup-bungkus{padding-top:min(9vh,72px)}
  }
  .tutup-bungkus .kartu{margin-left:0;margin-right:0}
  .tutup-bungkus .page-head{padding:0 0 14px}

  /* Hitung mundur dibesarkan melebihi ukuran teks biasa: ini satu-satunya
     hal di halaman yang berubah, jadi ia yang menentukan apakah pengunjung
     percaya halamannya hidup atau rusak. */
  .tutup-jam{
    display:block;text-align:center;
    font-variant-numeric:tabular-nums;   /* angka tidak bergoyang tiap detik */
    letter-spacing:.04em;
    font-size:2rem;font-weight:800;line-height:1.1;
    margin:18px 0 6px;
  }
  .tutup-tanggal{
    display:block;text-align:center;
    font-size:.82rem;font-weight:600;
    opacity:.72;margin-bottom:20px;
  }
  .tutup-catatan{
    font-size:.86rem;line-height:1.65;
    margin:0 0 20px;
  }
</style>
@endpush

@section('konten')

  @php
    /* Angka dicetak server lebih dulu supaya halamannya sudah benar sejak
       paint pertama — dan tetap benar kalau JavaScript mati atau diblokir.
       Skrip di @push('skrip') yang mengambil alih tiap detik sesudahnya.

       Rumusnya HARUS sama persis dengan versi JS-nya di bawah, dan dengan
       yang dipakai modal di halaman intermezzo. Kalau salah satu diubah,
       ubah ketiganya.

       Dua bentuk, dipilih menurut sisa waktunya:
         >= 24 jam  -> "41H 05:12:34"   (hari, lalu jam:menit:detik)
         <  24 jam  -> "05:12:34"
       Penanda "H" dipertahankan walau memakan satu karakter: tanpa itu
       "41:05:12:34" tidak bisa dibedakan dari jam:menit:detik. */
    $sisaDetik = $bukaPada ? now()->diffInSeconds($bukaPada, false) : null;

    if ($sisaDetik === null) {
        // Tanggal pembukaannya tidak terbaca. Halaman tetap ditampilkan —
        // gerbang yang tertutup jauh lebih baik daripada situs yang error —
        // tetapi tanpa janji waktu yang tidak bisa ditepati.
        $teksTutup = 'Belum dibuka';
    } elseif ($sisaDetik <= 0) {
        // Terjadi kalau halaman ini sempat terbuka sesaat sebelum gerbangnya
        // dibuka, lalu dimuat ulang. Muat ulang sekali lagi menampilkannya
        // halaman yang sebenarnya.
        $teksTutup = 'Membuka…';
    } elseif ($sisaDetik >= 86400) {
        $teksTutup = intdiv($sisaDetik, 86400) . 'H ' . gmdate('H:i:s', $sisaDetik % 86400);
    } else {
        $teksTutup = gmdate('H:i:s', $sisaDetik);
    }
  @endphp

  <div class="tutup-bungkus">
    <div class="page-head">
      <h1>Halaman ini belum dibuka</h1>
    </div>

    <div class="kartu">
      <span class="tutup-jam"
            @if ($bukaPada) data-tutup-batas="{{ $bukaPada->toIso8601String() }}" @endif
            ><span data-tutup-mundur>{{ $teksTutup }}</span></span>

      @if ($bukaPada)
        <span class="tutup-tanggal">Dibuka {{ $bukaPada->translatedFormat('j F Y, H.i') }} WIB</span>
      @endif

      <p class="tutup-catatan">
        Halaman Palestine Day 2026 sedang disiapkan dan belum bisa dibuka
        sekarang. Silakan kembali lagi setelah hitungan di atas selesai.
      </p>

      {{-- SENGAJA tidak ada tombol "kembali" di sini. Layout baru sudah
           memasangnya sendiri di bawah setiap halaman selain landing page,
           dan menambahkan satu lagi di dalam kartu membuat halaman ini
           menampilkan dua tombol yang alamatnya persis sama. --}}
    </div>
  </div>

@endsection

@push('skrip')
<script>
/* ==========================================================
   Hitung mundur halaman "belum dibuka".

   Batasnya datang dari server sebagai ISO 8601 lengkap dengan zona waktunya,
   jadi jam perangkat pengunjung yang meleset tidak membuat hitungannya salah —
   yang dipakai selisih terhadap waktu perangkat, bukan jam dinding WIB.

   Rumus tampilannya kembar dengan blok PHP di atas. Kalau salah satu diubah,
   ubah keduanya.
   ========================================================== */
(function () {
  var jam = document.querySelector('[data-tutup-batas]');
  if (!jam) { return; }

  var teks = jam.querySelector('[data-tutup-mundur]');
  if (!teks) { return; }

  var sasaran = new Date(jam.getAttribute('data-tutup-batas')).getTime();
  if (isNaN(sasaran)) { return; }

  var detik = null;
  var dimuatUlang = false;

  function duaAngka(n) { return (n < 10 ? '0' : '') + n; }

  function jamMenitDetik(n) {
    return duaAngka(Math.floor(n / 3600)) + ':' +
      duaAngka(Math.floor(n % 3600 / 60)) + ':' + duaAngka(n % 60);
  }

  function perbarui() {
    var sisa = Math.floor((sasaran - Date.now()) / 1000);

    if (sisa <= 0) {
      // Gerbangnya baru saja terbuka: halaman ini sudah tidak berlaku lagi.
      // Dimuat ulang SEKALI, bukan berkali-kali — kalau permintaannya gagal
      // dan halaman yang sama kembali tampil, memuat ulang terus-menerus akan
      // mengubah satu kegagalan jaringan jadi puluhan permintaan.
      teks.textContent = 'Membuka…';
      if (detik) { clearInterval(detik); detik = null; }

      if (!dimuatUlang) {
        dimuatUlang = true;
        window.location.reload();
      }
      return;
    }

    if (sisa >= 86400) {
      teks.textContent = Math.floor(sisa / 86400) + 'H ' + jamMenitDetik(sisa % 86400);
      return;
    }

    teks.textContent = jamMenitDetik(sisa);
  }

  perbarui();
  detik = setInterval(perbarui, 1000);
})();
</script>
@endpush
