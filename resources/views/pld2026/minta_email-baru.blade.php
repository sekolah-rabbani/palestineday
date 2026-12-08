@extends('pld2026.layout-baru')

@section('judul', 'Konfirmasi Email — Palestine Day 2026')
@section('subjudul', 'Konfirmasi Email')

@section('konten')

{{--
  Halaman perantara untuk alamat /pendaftaran/{nomor} tanpa email.

  Halaman pembayaran memuat nama anak, unit sekolah, dan nomor WhatsApp, jadi
  nomor registrasi saja tidak boleh membukanya — nomor registrasi berurutan dan
  gampang ditebak. Di sini email diminta sebagai pasangannya.

  Nomor registrasinya sendiri tidak disembunyikan (sudah ada di alamat), tapi
  tidak ada data pendaftar yang ditampilkan sebelum emailnya cocok.
--}}

<div class="page-head">
    <span class="tanda">Verifikasi</span>
  <h1>Konfirmasi Email</h1>
  <p>Halaman pendaftaran dibuka dengan nomor pendaftaran <strong>dan</strong> email yang Anda pakai saat mendaftar.</p>
</div>

<div class="kartu">
  <div class="alert alert-info" style="margin:0 0 14px">
    Nomor pendaftaran: <strong>{{ $pendaftaran->id_pendaftaran }}</strong>
  </div>

  @if (!empty($emailSalah))
    <div class="alert alert-error" style="margin:0 0 14px">
      Email itu tidak cocok dengan nomor pendaftaran tersebut. Mohon periksa kembali, atau
      <a href="{{ route('pld2026.histori.form') }}" style="color:#7A1F33;font-weight:600">minta nomor pendaftaran Anda lewat email</a>.
    </div>
  @endif

  {{-- GET biasa, tanpa JavaScript: email terbaca controller dari query string. --}}
  <form method="GET" action="{{ route('pld2026.pendaftaran.minta-email', $pendaftaran->id_pendaftaran) }}">
    <div class="field">
      <label for="email">Email <span class="wajib">*</span></label>
      <input type="email" name="email" id="email" placeholder="nama@email.com" required autofocus>
      <p class="bantuan">
        Email yang sama seperti saat mendaftar. Sudah lupa email mana yang Anda pakai?
        <a href="{{ route('pld2026.histori.form') }}" style="color:var(--purple-teks);font-weight:600">Minta dikirim ke email saja</a>.
      </p>
    </div>

    <button type="submit" class="btn btn-utama">Buka Halaman Pendaftaran</button>
  </form>
</div>

<div class="kartu" style="margin-top:16px">
  <p class="ket" style="margin:0">
    Kenapa harus dua-duanya? Halaman pendaftaran memuat nama anak dan nomor WhatsApp Anda, sedangkan
    nomor pendaftaran berurutan sehingga bisa ditebak orang lain. Email adalah kunci pasangannya.
  </p>
</div>

@endsection
