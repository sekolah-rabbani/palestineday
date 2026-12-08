@extends('pld2026.layout-baru')

@section('judul', 'Histori Pendaftaran — Palestine Day 2026')
@section('subjudul', 'Histori Pendaftaran')

@section('konten')

<div class="page-head">
  <span class="tanda">Histori Pendaftaran</span>
  <h1>Buka Kembali Pendaftaran Anda</h1>
  <p>Masukkan email yang Anda pakai saat mendaftar, dan nomor pendaftaran bila Anda menyimpannya.</p>
</div>

<div class="kartu">
  @error('umum')
    <div class="alert alert-error" style="margin:0 0 14px">{{ $message }}</div>
  @enderror

  <form method="POST" action="{{ route('pld2026.histori.kirim') }}">
    @csrf

    <div class="field">
      <label for="email">Email <span class="wajib">*</span></label>
      <input type="email" name="email" id="email" value="{{ old('email') }}"
             placeholder="nama@email.com" required autofocus>
      <p class="bantuan">Gunakan email yang sama seperti saat mendaftar.</p>
      @error('email')
        <p class="bantuan" style="color:#7A1F33">{{ $message }}</p>
      @enderror
    </div>

    <div class="field">
      <label for="id_daftar">Nomor Pendaftaran <span class="opsional">(boleh dikosongkan)</span></label>
      <input type="text" name="id_daftar" id="id_daftar" value="{{ old('id_daftar') }}"
             placeholder="PLD26INARC202609170001" style="text-transform:uppercase">
      <p class="bantuan">
        Ada di email konfirmasi pendaftaran Anda. Kalau nomor dan emailnya cocok, halaman pendaftaran langsung terbuka.
        <strong>Lupa nomornya?</strong> Kosongkan saja kolom ini — kami kirimkan nomor pendaftaran Anda ke email tersebut.
      </p>
      @error('id_daftar')
        <p class="bantuan" style="color:#7A1F33">{{ $message }}</p>
      @enderror
    </div>

    <button type="submit" class="btn btn-utama">Histori Pendaftaran</button>
  </form>
</div>

@if (session('tautan_debug'))
  {{-- Hanya muncul saat APP_DEBUG=true. Di produksi blok ini tidak pernah
       dirender, sehingga tidak ada jalan pintas yang membocorkan data
       pendaftar hanya dengan menebak alamat email orang lain. --}}
  <div class="alert alert-info">
    <strong>Mode pengembangan (APP_DEBUG aktif):</strong><br>
    <a href="{{ session('tautan_debug') }}" style="word-break:break-all;color:var(--purple-teks)">{{ session('tautan_debug') }}</a>
  </div>
@endif

<div class="kartu" style="margin-top:16px">
  <h2>Belum menerima email?</h2>
  <ul class="daftar-isi">
    <li><span class="label">Periksa folder spam atau promosi</span></li>
    <li><span class="label">Pastikan email diketik persis seperti saat mendaftar</span></li>
    <li><span class="label">Tautan dan nomor pendaftaran berlaku 30 hari; tautan terbaru menggantikan yang lama</span></li>
  </ul>
  <p class="bantuan" style="margin-top:12px">
    Masih terkendala? Hubungi panitia di
    <a href="https://wa.me/{{ \App\Services\Pld2026Pengaturan::ambil('wa_panitia') }}" style="color:var(--purple-teks);font-weight:600" target="_blank" rel="noopener">WhatsApp</a>.
  </p>
</div>

<div class="kartu" style="margin-top:16px">
  <p class="ket" style="margin:0">
    Belum mendaftar?
    <a href="{{ route('pld2026.pendaftaran.form') }}" style="color:var(--purple-teks);font-weight:600">Buka formulir pendaftaran</a>.
  </p>
</div>

@endsection
