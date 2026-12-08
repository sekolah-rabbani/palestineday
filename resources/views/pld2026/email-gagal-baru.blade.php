@extends('pld2026.layout-baru')

@section('judul', 'Email Pendaftaran Belum Terkirim — Palestine Day 2026')
@section('subjudul', 'Panel Panitia')

{{-- Halaman ini menampilkan galatnya sendiri di atas daftar, jadi ringkasan
     bawaan layout dimatikan supaya pesan yang sama tidak muncul dua kali. --}}
@section('galat-sendiri', 'ya')

@push('kepala')
<style>
  .ep-ringkas{display:flex;flex-wrap:wrap;gap:8px;margin:0 0 18px}
  .ep-chip{
    display:inline-flex;align-items:center;gap:6px;
    background:#fff;border:1.5px solid var(--fiber-200,#e6e2d6);
    border-radius:999px;padding:6px 12px;font-size:13px;font-weight:600;
  }
  .ep-chip b{font-size:15px}
  .ep-saring{display:flex;flex-wrap:wrap;gap:10px;align-items:flex-end;margin:0 0 18px}
  .ep-saring label{display:block;font-size:12px;font-weight:600;opacity:.7;margin-bottom:4px}
  .ep-saring input{
    font:inherit;font-size:16px;padding:10px 12px;border-radius:12px;
    border:1.5px solid var(--fiber-200,#e6e2d6);background:#fff;color:inherit;
  }
  .ep-kartu{
    background:#fff;border:1.5px solid var(--fiber-200,#e6e2d6);
    border-radius:16px;padding:14px 16px;margin:0 0 12px;
  }
  .ep-baris{display:flex;justify-content:space-between;gap:14px;flex-wrap:wrap}
  .ep-nomor{font-weight:800;font-size:15px;letter-spacing:.02em}
  .ep-nama{font-weight:600;margin:4px 0 2px}
  .ep-ket{font-size:13px;line-height:1.5;opacity:.75}
  .ep-alamat{font-size:13px;word-break:break-all}
  .ep-aksi{display:flex;flex-direction:column;align-items:flex-start;gap:6px;min-width:180px}
  .ep-aksi form{margin:0}
  .ep-kosong{
    background:#fff;border:1.5px dashed var(--fiber-200,#e6e2d6);
    border-radius:16px;padding:26px 18px;text-align:center;
  }
  .ep-catatan{font-size:12.5px;line-height:1.55;opacity:.8;margin:6px 0 0}
</style>
@endpush

@section('konten')

@php
  $jumlah = $daftar->count();
  $namaDepan = function ($p) {
      $nama = $p->peserta->pluck('nama_lengkap')->filter()->values();
      if ($nama->isEmpty()) {
          return 'Tanpa nama peserta';
      }
      $tambahan = $nama->count() - 1;
      return $nama->first() . ($tambahan > 0 ? ' + ' . $tambahan . ' lainnya' : '');
  };
@endphp

<div class="page-head">
  <span class="tanda">Panel Panitia</span>
  <h1>Email Pendaftaran Belum Terkirim</h1>
  <p class="ket">
    Daftar di bawah adalah pendaftar yang datanya <strong>sudah tersimpan</strong>
    tetapi email pendaftarannya tidak keluar. Kirim ulang dari sini setelah
    kuota email pulih — nomor dan nominal pembayaran mereka tidak perlu diubah.
  </p>
</div>

<div class="alert alert-info">
  Daftar ini dihitung dari jam kegagalan pengiriman pertama setelah kuota habis,
  dikurangi mereka yang sudah punya catatan <em>terkirim</em>. Bila pengiriman
  terakhir yang berhasil lebih awal dari jam itu, geser batasnya ke bawah.
</div>

<form class="ep-saring" method="GET" action="{{ route('pld2026.email-pendaftaran') }}">
  <div>
    <label for="ep-dari">Hitung sejak</label>
    <input id="ep-dari" type="datetime-local" name="dari"
           value="{{ $batas->format('Y-m-d\TH:i') }}">
  </div>
  <button class="btn btn-garis" type="submit">Terapkan</button>
</form>

<div class="ep-ringkas">
  <span class="ep-chip">Belum terkirim <b>{{ $jumlah }}</b></span>
  <span class="ep-chip">Sejak {{ $batas->format('d/m/Y H:i') }}</span>
  <span class="ep-chip">Maksimal {{ $maksSekaliKlik }} email per sekali klik</span>
</div>

@if ($jumlah === 0)
  <div class="ep-kosong">
    <strong>Tidak ada yang perlu dikirim ulang.</strong>
    <p class="ep-ket" style="margin-top:6px">
      Semua pendaftaran sejak {{ $batas->format('d/m/Y H:i') }} sudah punya
      catatan email terkirim.
    </p>
  </div>
@else
  <form method="POST" action="{{ route('pld2026.email-pendaftaran.kirim-banyak') }}"
        style="margin:0 0 18px"
        onsubmit="return confirm('Kirim email pendaftaran ke {{ min($jumlah, $maksSekaliKlik) }} penerima pertama? Pengiriman berhenti sendiri bila ada yang gagal.')">
    @csrf
    <input type="hidden" name="dari" value="{{ $batas->format('Y-m-d\TH:i:s') }}">
    <button class="btn btn-utama" type="submit">
      Kirim ulang {{ min($jumlah, $maksSekaliKlik) }} penerima pertama
    </button>
    <p class="ep-catatan">
      Dikirim satu per satu. Bila kuota masih habis, pengiriman dihentikan pada
      kegagalan pertama dan sisa daftar tetap utuh.
    </p>
  </form>

  @foreach ($daftar as $pendaftaran)
    @php
      // Sengaja BUKAN $riwayat: nama itu dipakai koleksi seluruh halaman, dan
      // menimpanya di dalam loop membuat baris kedua memanggil get() pada null.
      $logPercobaan = $riwayat->get($pendaftaran->id_pendaftaran);
      $terakhir = $logPercobaan ? $logPercobaan->first() : null;
    @endphp

    <div class="ep-kartu">
      <div class="ep-baris">
        <div>
          <div class="ep-nomor">{{ $pendaftaran->id_pendaftaran }}</div>
          <div class="ep-nama">{{ $namaDepan($pendaftaran) }}</div>
          <div class="ep-ket">
            Daftar {{ $pendaftaran->created_at->format('d/m/Y H:i') }}
            &middot; {{ $pendaftaran->jumlah_peserta }} peserta
            &middot; {{ str_replace('_', ' ', $pendaftaran->status_bayar) }}
          </div>
          <div class="ep-alamat">{{ $pendaftaran->email }}</div>
          <div class="ep-ket">
            <a href="https://wa.me/{{ preg_replace('/[^0-9]/', '', (string) $pendaftaran->no_kontak) }}"
               target="_blank" rel="noopener">{{ $pendaftaran->no_kontak }}</a>
          </div>
        </div>

        <div class="ep-aksi">
          @if ($riwayat)
            <div class="ep-ket">
              Sudah dicoba {{ $riwayat->count() }}&times;
              @if ($terakhir && $terakhir->created_at)
                &middot; terakhir {{ $terakhir->created_at->format('d/m H:i') }}
              @endif
            </div>
            @if ($terakhir && $terakhir->respons_ringkas)
              <div class="ep-ket">{{ $terakhir->respons_ringkas }}</div>
            @endif
          @else
            <div class="ep-ket">Belum pernah dikirim ulang</div>
          @endif

          <form method="POST" action="{{ route('pld2026.email-pendaftaran.kirim') }}">
            @csrf
            <input type="hidden" name="id_pendaftaran" value="{{ $pendaftaran->id_pendaftaran }}">
            <input type="hidden" name="dari" value="{{ $batas->format('Y-m-d\TH:i:s') }}">
            <button class="btn btn-garis" type="submit">Kirim ulang</button>
          </form>
        </div>
      </div>
    </div>
  @endforeach
@endif

@endsection
