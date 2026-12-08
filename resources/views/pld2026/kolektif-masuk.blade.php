@extends('pld2026.layout-baru')

@section('judul', 'Akses Tiket Kolektif — Palestine Day 2026')
@section('subjudul', 'Akses Tiket Kolektif')

{{-- Formulir TIDAK dilebarkan penuh: kolom isian selebar 1400px justru
     menyulitkan dibaca. Batasnya dinaikkan dari 480px ke 560px. --}}
@section('kelas-wadah', 'koletif-lebar')

@include('pld2026._kolektif-gaya')

@section('konten')

<div class="koletif-bungkus">
  <div class="koletif-sempit">

    <div class="koletif-kepala">
      <span class="tanda">Akses Tiket Kolektif</span>
      <h1>Tiket Unit Anda</h1>
      <p>
        Masukkan email unit yang dipakai saat pendaftaran kolektif. Kami akan mengirim
        kode akses ke email tersebut — kode itulah yang membuka daftar tiket unit Anda.
      </p>
    </div>

@if (!$tabelSiap)
  <div class="alert alert-error">
    Halaman ini belum siap: data pendaftaran kolektif belum tersedia di server.
    Hubungi panitia Palestine Day 2026.
  </div>
@endif

@if (session('galat'))
  <div class="alert alert-error">{{ session('galat') }}</div>
@endif

@if (session('sukses'))
  <div class="alert alert-sukses">{{ session('sukses') }}</div>
@endif

<div class="kartu">
  <h2>Masuk dengan Email Unit</h2>
  <p class="ket">
    Gunakan email yang tercatat pada pendaftaran kolektif. Satu email mewakili satu unit,
    dan bisa berisi lebih dari satu batch pendaftaran.
  </p>

  <form method="POST" action="{{ route('pld2026.kolektif.kirim-kode') }}">
    @csrf

    <div class="field">
      <label for="email">Email unit <span class="wajib">*</span></label>
      <input type="email" id="email" name="email" value="{{ old('email') }}"
             placeholder="namaunit@contoh.com" autocomplete="email" required>
      @error('email')
        <p class="bantuan" style="color:#7A1F33">{{ $message }}</p>
      @enderror
      <p class="bantuan">
        Kode berlaku {{ \App\Services\Pld2026KolektifOtp::MASA_BERLAKU_MENIT }} menit
        dan hanya bisa dikirim {{ \App\Services\Pld2026KolektifOtp::MAKS_KIRIM }} kali
        per {{ \App\Services\Pld2026KolektifOtp::JENDELA_KIRIM_MENIT }} menit.
      </p>
    </div>

    <button type="submit" class="btn btn-utama" style="width:100%" @if (!$tabelSiap) disabled @endif>
      Kirim Kode Akses
    </button>
  </form>
</div>

<div class="kartu" style="margin-top:16px">
  <p class="ket" style="margin:0">
    Halaman ini hanya berisi tiket peserta yang pembayarannya sudah diverifikasi panitia.
    Bila tiket belum muncul, berarti pembayaran unit Anda belum diverifikasi.
  </p>
</div>

  </div>
</div>

@endsection
