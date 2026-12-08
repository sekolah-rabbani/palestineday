@extends('pld2026.layout-baru')

@section('judul', 'Masukkan Kode Akses — Palestine Day 2026')
@section('subjudul', 'Kode Akses')

@section('kelas-wadah', 'koletif-lebar')

@include('pld2026._kolektif-gaya')

@section('konten')

<div class="koletif-bungkus">
  <div class="koletif-sempit">

    <div class="koletif-kepala">
      <span class="tanda">Langkah 2 dari 2</span>
      <h1>Masukkan Kode Akses</h1>
      <p>
        Kode 6 digit sudah dikirim ke <strong style="word-break:break-all">{{ $email }}</strong>.
        Masukkan kode itu di bawah untuk membuka daftar tiket unit Anda.
      </p>
    </div>

@if (session('galat'))
  <div class="alert alert-error">{{ session('galat') }}</div>
@endif

@if (session('sukses'))
  <div class="alert alert-sukses">{{ session('sukses') }}</div>
@endif

<div class="kartu">
  <h2>Kode Akses</h2>

  <form method="POST" action="{{ route('pld2026.kolektif.periksa-kode') }}">
    @csrf

    <div class="field">
      <label for="kode">Kode 6 digit <span class="wajib">*</span></label>
      <input type="text" id="kode" name="kode" inputmode="numeric" pattern="[0-9]*"
             maxlength="6" placeholder="000000" autocomplete="one-time-code"
             autofocus required
             style="font-family:Consolas,Menlo,monospace;font-size:1.5rem;letter-spacing:.4em;text-align:center">
      @error('kode')
        <p class="bantuan" style="color:#7A1F33">{{ $message }}</p>
      @enderror
      <p class="bantuan">
        Kode berlaku {{ \App\Services\Pld2026KolektifOtp::MASA_BERLAKU_MENIT }} menit
        dan maksimal {{ \App\Services\Pld2026KolektifOtp::MAKS_PERCOBAAN }} percobaan.
      </p>
    </div>

    <button type="submit" class="btn btn-utama" style="width:100%">Buka Daftar Tiket</button>
  </form>
</div>

<div class="kartu" style="margin-top:16px">
  <p class="ket" style="margin:0 0 10px">
    Tidak menerima kode, atau kodenya sudah kedaluwarsa?
  </p>
  <form method="POST" action="{{ route('pld2026.kolektif.kirim-kode') }}">
    @csrf
    <input type="hidden" name="email" value="{{ $email }}">
    <button type="submit" class="btn btn-garis" style="width:100%">Kirim Ulang Kode</button>
  </form>
</div>

  </div>
</div>

@endsection
