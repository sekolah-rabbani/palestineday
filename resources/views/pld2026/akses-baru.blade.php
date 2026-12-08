@extends('pld2026.layout-baru')

@section('judul', 'Daftar Pendaftaran — Palestine Day 2026')
@section('subjudul', 'Pendaftaran Anda')

@section('konten')

@php
  $rupiah = fn ($n) => 'Rp ' . number_format((float) $n, 0, ',', '.');

  // Berapa pendaftaran yang sudah beres — dipakai untuk menyapa di kepala
  // halaman, supaya orang yang punya beberapa pendaftaran langsung tahu
  // mana yang masih perlu ditindaklanjuti.
  $jumlahBeres = $daftarPendaftaran->filter(fn ($p) => $p->pembayaran_selesai)->count();

  // Info hari-H boleh kosong seluruhnya; kalau kosong, blok di bawah tidak
  // ditampilkan sama sekali — bukan menampilkan baris yang menggantung.
  $hariH = $hariH ?? \App\Services\Pld2026Pengaturan::ambil('hari_h', []);
  $hariHAdaIsi = filled($hariH['tanggal'] ?? null)
    || filled($hariH['jam'] ?? null)
    || filled($hariH['lokasi'] ?? null)
    || array_filter((array) ($hariH['dibawa'] ?? []))
    || filled($hariH['catatan'] ?? null);
@endphp

<div class="page-head">
    <span class="tanda">Akses Pendaftar</span>
  <h1>Pendaftaran Anda</h1>
  <p>
    Seluruh pendaftaran yang terdaftar dengan email <strong>{{ $email }}</strong>.
  </p>
</div>

@if ($daftarPendaftaran->isEmpty())
  <div class="alert alert-info">
    Tidak ada pendaftaran yang terhubung dengan email ini.
  </div>
@else
  @if ($daftarPendaftaran->count() > 1)
    <div class="alert alert-info">
      Terdapat <strong>{{ $daftarPendaftaran->count() }} pendaftaran</strong> pada email ini.
      @if ($jumlahBeres > 0)
        <br><strong>{{ $jumlahBeres }}</strong> di antaranya sudah terverifikasi.
      @else
        Pilih salah satu untuk melihat cara pembayarannya.
      @endif
    </div>
  @endif

  <div class="kartu">
    @foreach ($daftarPendaftaran as $p)
      @php $beres = $p->pembayaran_selesai; @endphp

      {{-- Nomor + email: halaman pembayaran meminta keduanya. Email di sini
           sudah pasti milik pengunjung, karena halaman ini dibuka dari tautan
           yang dikirim ke email tersebut. --}}
      <a class="kartu-pendaftaran {{ $p->status_bayar }}"
         href="{{ route('pld2026.pendaftaran.pembayaran', ['idPendaftaran' => $p->id_pendaftaran, 'email' => $p->email]) }}">
        <div class="atas">
          <span class="id">{{ $p->id_pendaftaran }}</span>
          {{-- Lencana tipe hanya muncul untuk on-the-spot: menandai yang
               online hanya akan menambah satu lencana di setiap kartu tanpa
               membedakan apa pun, karena hampir semuanya memang online. --}}
          <span style="display:flex;align-items:center;gap:6px">
            @if ($p->pendaftaran_on_the_spot)
              <span class="status status-terverifikasi">{{ $p->tipe_pendaftaran_lencana }}</span>
            @endif
            <span class="status status-{{ $p->status_bayar }}">{{ $p->status_label }}</span>
          </span>
        </div>
        <div class="meta">
          {{ optional($p->tgl_daftar)->translatedFormat('j F Y') }} &middot; {{ $p->jumlah_peserta }} peserta<br>
          {{ $p->kota }} &middot; {{ $p->unit_nama ?: $p->unit }}
        </div>
        {{-- Cuplikan peserta: nama pertama, lalu sisanya diringkas jadi
             "+N lainnya" supaya kartu tetap satu baris walau pesertanya banyak. --}}
        @php $sisa = max(0, $p->jumlah_peserta - 1); @endphp
        <div class="meta" style="margin-top:4px">
          Peserta: <strong>{{ optional($p->peserta->first())->nama_lengkap ?: '—' }}</strong>
          @if ($sisa > 0)<span>+{{ $sisa }} lainnya</span>@endif
        </div>

        {{-- Kartu yang sudah terverifikasi berhenti berbicara soal uang:
             yang dibutuhkan pendaftarnya sekarang cuma tiket.

             Satu tiket untuk seluruh pendaftaran, jadi yang disebut di sini
             adalah jumlah PESERTA yang diwakilinya — bukan jumlah tiket. --}}
        @if ($beres)
          <span class="siap">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3"
                 stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
              <polyline points="20 6 9 17 4 12"/>
            </svg>
            Siap hadir — 1 tiket untuk {{ $p->jumlah_peserta }} peserta
          </span>
        @else
          <div class="nominal">Total {{ $rupiah($p->total_pembayaran) }}</div>
        @endif
      </a>
    @endforeach
  </div>
@endif

@if ($daftarPendaftaran->filter(fn ($p) => $p->pembayaran_selesai)->isNotEmpty() && $hariHAdaIsi)
  <div class="kartu">
    <h2>Hari Pelaksanaan</h2>
    @if (filled($hariH['tanggal'] ?? null))
      <div class="baris-info"><span class="label">Tanggal</span><span class="nilai">{{ $hariH['tanggal'] }}</span></div>
    @endif
    @if (filled($hariH['jam'] ?? null))
      <div class="baris-info"><span class="label">Waktu</span><span class="nilai">{{ $hariH['jam'] }}</span></div>
    @endif
    @if (filled($hariH['lokasi'] ?? null))
      <div class="baris-info"><span class="label">Lokasi</span><span class="nilai">{{ $hariH['lokasi'] }}</span></div>
    @endif
    @if (filled($hariH['catatan'] ?? null))
      <p class="bantuan" style="margin-top:10px">{{ $hariH['catatan'] }}</p>
    @endif
  </div>
@endif

<div class="kartu" style="margin-top:16px">
  <p class="ket" style="margin:0">
    Tautan ini bersifat pribadi — jangan dibagikan kepada orang lain, karena di dalamnya terdapat data peserta.
  </p>
</div>

@endsection
