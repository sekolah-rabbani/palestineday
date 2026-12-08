@extends('pld2026.layout-baru')

@section('judul', 'Tautan Tidak Berlaku — Palestine Day 2026')
@section('subjudul', 'Tautan Tidak Berlaku')

@section('konten')

<div class="page-head">
    <span class="tanda">Akses Kedaluwarsa</span>
  <h1>Tautan Tidak Berlaku</h1>
</div>

<div class="alert alert-error">
  Tautan ini sudah kedaluwarsa atau tidak lagi aktif. Tautan terbaru selalu menggantikan tautan sebelumnya,
  jadi kemungkinan Anda membuka email yang lebih lama.
</div>

<div class="kartu">
  <h2>Yang bisa Anda lakukan</h2>
  <ul class="daftar-isi">
    <li><span class="label">Buka email terbaru dari kami dan gunakan tautan paling baru</span></li>
    <li><span class="label">Atau minta tautan baru lewat halaman cek pendaftaran</span></li>
  </ul>

  <div class="aksi" style="margin:16px 0 0">
    <a class="btn btn-utama" href="{{ route('pld2026.histori.form') }}">Minta Tautan Baru</a>
  </div>
</div>

<div class="kartu" style="margin-top:16px">
  <p class="ket" style="margin:0">
    Masih terkendala? Hubungi panitia di
    <a href="https://wa.me/{{ \App\Services\Pld2026Pengaturan::ambil('wa_panitia') }}" style="color:var(--purple-teks);font-weight:600" target="_blank" rel="noopener">WhatsApp</a>.
  </p>
</div>

@endsection
