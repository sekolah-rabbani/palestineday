{{--
|--------------------------------------------------------------------------
| Email — pembayaran kolektif terverifikasi
|--------------------------------------------------------------------------
| Dikirim Pld2026Email::kolektifTerverifikasi() satu kali per batch setelah
| panitia menyetujui pembayarannya. Isinya daftar tiket: nomor pendaftaran
| tiap peserta, karena dari nomor itulah tiketnya diunduh.
|--------------------------------------------------------------------------
--}}
@extends('pld2026.emails.kerangka')

@section('judul', 'Tiket Kolektif Palestine Day 2026 — ' . ($ringkas['unit'] ?? ''))

@section('pratinjau')
  Pembayaran kolektif {{ $ringkas['unit'] ?? '' }} terverifikasi. {{ count($peserta) }} tiket siap diunduh.
@endsection

@section('isi')

  @php
    $rupiah = fn ($n) => 'Rp ' . number_format((float) $n, 0, ',', '.');
    $jumlah = count($peserta);
  @endphp

  <p class="teks-isi" style="margin:0 0 14px;font-size:16px;line-height:1.65;color:#111111;">Assalamualaikum,</p>

  <p class="teks-isi" style="margin:0 0 18px;font-size:16px;line-height:1.65;color:#333333;">
    Pembayaran kolektif <strong>{{ $ringkas['unit'] ?? '' }}</strong> untuk
    <strong>Palestine Day 2026</strong> sudah <strong>diverifikasi</strong>.
    Tiket seluruh peserta kini bisa diunduh.
  </p>

  <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0"
         style="margin:0 0 18px;background:#F1F8F3;border:1px solid #CBE6D5;border-radius:10px;">
    <tr>
      <td style="padding:14px 16px;">
        <p style="margin:0 0 8px;font-size:12px;letter-spacing:.12em;text-transform:uppercase;color:#1E7A4B;font-weight:bold;">
          Pembayaran Terverifikasi
        </p>
        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0"
               style="font-size:15px;line-height:1.7;color:#333333;">
          <tr>
            <td style="padding:2px 0;">Kode bayar</td>
            <td align="right" style="padding:2px 0;font-weight:bold;font-family:Consolas,Menlo,monospace;">{{ $ringkas['kode_bayar'] ?? '-' }}</td>
          </tr>
          <tr>
            <td style="padding:2px 0;">Jumlah tiket</td>
            <td align="right" style="padding:2px 0;font-weight:bold;">{{ $jumlah }}</td>
          </tr>
          @if (!empty($ringkas['nominal_dibayar']))
            <tr>
              <td style="padding:2px 0;">Nominal diterima</td>
              <td align="right" style="padding:2px 0;font-weight:bold;">{{ $rupiah($ringkas['nominal_dibayar']) }}</td>
            </tr>
          @endif
        </table>
      </td>
    </tr>
  </table>

  <p class="judul-kecil" style="margin:0 0 10px;font-size:12px;letter-spacing:.12em;text-transform:uppercase;color:#8a6a4a;font-weight:bold;">
    Daftar Tiket{{ $jumlahTotal > count($peserta) ? ' (sebagian)' : '' }}
  </p>

  <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0"
         style="margin:0 0 10px;font-size:14px;line-height:1.6;color:#333333;">
    @foreach ($peserta as $i => $p)
      <tr>
        <td width="26" valign="top" style="padding:6px 0;color:#8a6a4a;">{{ $i + 1 }}.</td>
        <td valign="top" style="padding:6px 0;">
          <span style="font-weight:bold;">{{ $p['nama'] ?? '-' }}</span><br>
          <span style="font-family:Consolas,Menlo,monospace;font-size:12px;color:#8a6a4a;">{{ $p['id_pendaftaran'] ?? '' }}</span>
        </td>
      </tr>
    @endforeach
  </table>

  @php $sisa = max(0, $jumlahTotal - count($peserta)); @endphp

  @if ($sisa > 0)
    {{-- Alasan sama dengan email pendaftaran: badan email tidak boleh
         memuat ratusan baris, karena Gmail memotong di ~102 KB. Daftar
         lengkap + tautan tiket tiap peserta ada di lampiran PDF. --}}
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0"
           style="margin:0 0 16px;background:#F1F8F3;border:1px solid #CBE6D5;border-radius:10px;">
      <tr>
        <td style="padding:12px 14px;">
          <p style="margin:0;font-size:14px;line-height:1.65;color:#333333;">
            <strong>dan {{ number_format($sisa) }} tiket lainnya</strong> —
            total <strong>{{ number_format($jumlahTotal) }} tiket</strong>.
          </p>
          <p style="margin:6px 0 0;font-size:13px;line-height:1.6;color:#2C5209;">
            Daftar lengkap beserta <strong>tautan tiket tiap peserta</strong> ada pada
            <strong>lampiran PDF</strong> di email ini. Seluruh tiket juga bisa
            diunduh sekaligus di halaman tiket kolektif.
          </p>
        </td>
      </tr>
    </table>
  @endif

  <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" class="tombol-utama"
         style="margin:0 0 16px;">
    <tr>
      <td align="center" style="background:#FFB52E;border-radius:10px;">
        <a href="{{ $tautanTiket }}"
           style="display:block;padding:17px 28px;font-size:16px;font-weight:bold;color:#4a2d00;text-decoration:none;text-align:center;">
          Unduh Tiket Kolektif
        </a>
      </td>
    </tr>
  </table>

  <p style="margin:0;font-size:12px;line-height:1.7;color:#777777;word-break:break-all;">
    {{ $tautanTiket }}
  </p>

@endsection

@section('kaki')
  <p style="margin:0 0 10px;font-size:13px;line-height:1.7;color:#555555;">
    Masuk dengan email ini, lalu masukkan kode yang dikirim ke email Anda.
    Seluruh tiket unit bisa diunduh satu per satu atau sekaligus dalam satu berkas ZIP.
  </p>
@endsection
