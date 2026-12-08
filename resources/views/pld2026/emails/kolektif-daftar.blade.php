{{--
|--------------------------------------------------------------------------
| Email — pendaftaran kolektif baru (satu email per unit)
|--------------------------------------------------------------------------
| Dikirim Pld2026Email::kolektifBaru() SATU KALI per batch, bukan per
| peserta: seluruh baris dalam file kolektif memakai email yang sama, jadi
| mengirim per baris berarti puluhan surat identik ke satu kotak masuk.
|
| Daftar pesertanya juga dilampirkan sebagai PDF (dibuat
| Pld2026KolektifPdf::daftar()), dan daftar ringkasnya tetap ditulis di badan
| email supaya bisa dibaca tanpa membuka lampiran.
|--------------------------------------------------------------------------
--}}
@extends('pld2026.emails.kerangka')

@section('judul', 'Pendaftaran Kolektif Palestine Day 2026 — ' . ($ringkas['unit'] ?? ''))

@section('pratinjau')
  Pendaftaran kolektif {{ $ringkas['unit'] ?? '' }} tercatat: {{ count($peserta) }} peserta, kode bayar {{ $ringkas['kode_bayar'] ?? '' }}.
@endsection

@section('isi')

  @php
    $rupiah = fn ($n) => 'Rp ' . number_format((float) $n, 0, ',', '.');
    $jumlah = count($peserta);
  @endphp

  <p class="teks-isi" style="margin:0 0 14px;font-size:16px;line-height:1.65;color:#111111;">Assalamualaikum,</p>

  <p class="teks-isi" style="margin:0 0 18px;font-size:16px;line-height:1.65;color:#333333;">
    Pendaftaran kolektif <strong>{{ $ringkas['unit'] ?? '' }}</strong> untuk
    <strong>Palestine Day 2026</strong> sudah tercatat.
    Seluruh peserta sudah masuk sebagai pendaftar, dan pembayarannya
    dilakukan <strong>satu kali</strong> untuk seluruh unit.
  </p>

  <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0"
         style="margin:0 0 18px;background:#FBF6EF;border:1px solid #EAD9C8;border-radius:10px;">
    <tr>
      <td style="padding:14px 16px;">
        <p style="margin:0 0 8px;font-size:12px;letter-spacing:.12em;text-transform:uppercase;color:#8a6a4a;font-weight:bold;">
          Ringkasan
        </p>
        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0"
               style="font-size:15px;line-height:1.7;color:#333333;">
          <tr>
            <td style="padding:2px 0;">Kode bayar</td>
            <td align="right" style="padding:2px 0;font-weight:bold;color:#5c2f8f;font-family:Consolas,Menlo,monospace;">{{ $ringkas['kode_bayar'] ?? '-' }}</td>
          </tr>
          <tr>
            <td style="padding:2px 0;">Unit</td>
            <td align="right" style="padding:2px 0;font-weight:bold;">{{ $ringkas['unit'] ?? '-' }}</td>
          </tr>
          @if (!empty($ringkas['kota']))
            <tr>
              <td style="padding:2px 0;">Kota / wilayah</td>
              <td align="right" style="padding:2px 0;">{{ $ringkas['kota'] }}</td>
            </tr>
          @endif
          <tr>
            <td style="padding:2px 0;">Jumlah peserta</td>
            <td align="right" style="padding:2px 0;font-weight:bold;">{{ $jumlah }} orang</td>
          </tr>
          <tr>
            <td style="padding:6px 0 2px;border-top:1px solid #EAD9C8;">Total tagihan</td>
            <td align="right" style="padding:6px 0 2px;border-top:1px solid #EAD9C8;font-weight:bold;color:#5c2f8f;font-size:17px;">
              {{ $rupiah($ringkas['total'] ?? 0) }}
            </td>
          </tr>
        </table>
      </td>
    </tr>
  </table>

  <p class="judul-kecil" style="margin:0 0 10px;font-size:12px;letter-spacing:.12em;text-transform:uppercase;color:#8a6a4a;font-weight:bold;">
    Daftar Peserta{{ $jumlahTotal > count($peserta) ? ' (sebagian)' : '' }}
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
    {{-- Daftar TIDAK ditampilkan seluruhnya di badan email.
         Gmail memotong email di ~102 KB; 600 peserta berarti ~244 KB, dan
         petunjuk bayar + QRIS di bawah daftar jadi tidak pernah terbaca.
         Daftar lengkap ada di lampiran PDF. --}}
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0"
           style="margin:0 0 16px;background:#FBF6EF;border:1px solid #EAD9C8;border-radius:10px;">
      <tr>
        <td style="padding:12px 14px;">
          <p style="margin:0;font-size:14px;line-height:1.65;color:#333333;">
            <strong>dan {{ number_format($sisa) }} peserta lainnya</strong> —
            total <strong>{{ number_format($jumlahTotal) }} peserta</strong>.
          </p>
          <p style="margin:6px 0 0;font-size:13px;line-height:1.6;color:#8a6a4a;">
            Daftar lengkap seluruh peserta ada pada <strong>lampiran PDF</strong>
            di email ini.
          </p>
        </td>
      </tr>
    </table>
  @endif

  <p style="margin:0 0 14px;font-size:14px;line-height:1.7;color:#333333;">
    Daftar lengkapnya juga kami lampirkan sebagai berkas PDF pada email ini.
  </p>

  {{-- ============================================================
       CARA PEMBAYARAN
       Ringkas saja: rincian lengkap ada di lampiran PDF. Yang penting di
       sini adalah ANGKA yang harus dibayar dan KODE yang dipakai panitia
       mencocokkan — dua hal yang paling sering ditanyakan unit.
       ============================================================ --}}
  <p class="judul-kecil" style="margin:0 0 10px;font-size:12px;letter-spacing:.12em;text-transform:uppercase;color:#8a6a4a;font-weight:bold;">
    Cara Pembayaran
  </p>

  <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0"
         style="margin:0 0 14px;background:#FBF6EF;border:1px solid #EAD9C8;border-radius:10px;">
    <tr>
      <td style="padding:14px 16px;">
        <p style="margin:0 0 10px;font-size:14px;line-height:1.7;color:#333333;">
          Bayar <strong>satu kali</strong> untuk seluruh unit sebesar:
        </p>
        <p style="margin:0 0 10px;font-size:26px;line-height:1.2;font-weight:bold;color:#5c2f8f;">
          {{ $rupiah($ringkas['total'] ?? 0) }}
        </p>
        <p style="margin:0 0 4px;font-size:13px;line-height:1.6;color:#555555;">
          Biaya pendaftaran {{ $rupiah(($ringkas['total'] ?? 0) - ($ringkas['kode_unik'] ?? 0)) }}
          + kode unik <strong>{{ $rupiah($ringkas['kode_unik'] ?? 0) }}</strong>
        </p>
        <p style="margin:0;font-size:13px;line-height:1.6;color:#8a6a4a;">
          Nominal harus <strong>persis</strong> sampai digit terakhir. Kode unik itulah
          yang dipakai panitia mencocokkan pembayaran unit Anda.
        </p>
      </td>
    </tr>
  </table>

  <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0"
         style="margin:0 0 16px;font-size:14px;line-height:1.7;color:#333333;">
    <tr>
      <td width="22" valign="top" style="padding:3px 0;color:#8a6a4a;font-weight:bold;">1.</td>
      <td valign="top" style="padding:3px 0;">Pindai QRIS di bawah, atau transfer ke rekening panitia.</td>
    </tr>
    <tr>
      <td valign="top" style="padding:3px 0;color:#8a6a4a;font-weight:bold;">2.</td>
      <td valign="top" style="padding:3px 0;">Cantumkan kode bayar
        <strong>{{ $ringkas['kode_bayar'] ?? '-' }}</strong> pada berita transfer.</td>
    </tr>
    <tr>
      <td valign="top" style="padding:3px 0;color:#8a6a4a;font-weight:bold;">3.</td>
      <td valign="top" style="padding:3px 0;">Hubungi panitia agar pembayaran diverifikasi.
        Setelah itu tiket seluruh peserta bisa diunduh.</td>
    </tr>
  </table>

  @if (!empty($qris))
    {{-- QRIS disisipkan sebagai LAMPIRAN GAMBAR (embedData), bukan URL.
         Gmail memblokir gambar dari domain yang belum dikenal, jadi URL
         biasa akan tampil sebagai kotak kosong. embedData() mengirim
         gambarnya bersama email sehingga selalu tampil. --}}
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0"
           style="margin:0 0 16px;">
      <tr>
        <td align="center" style="padding:14px;background:#ffffff;border:1px solid #EAD9C8;border-radius:10px;">
          <p style="margin:0 0 8px;font-size:12px;letter-spacing:.12em;text-transform:uppercase;color:#8a6a4a;font-weight:bold;">
            QRIS
          </p>
          <img src="{{ $message->embedData($qris, 'qris-palestineday-2026.png', 'image/png') }}"
               alt="QRIS Palestine Day 2026" width="230"
               style="width:230px;max-width:100%;height:auto;display:block;margin:0 auto;">
          <p style="margin:8px 0 0;font-size:12px;line-height:1.5;color:#777777;">
            Nominal diisi manual sesuai total di atas. Kode QR ini tidak menyimpan nominal.
          </p>
        </td>
      </tr>
    </table>
  @endif

  <p style="margin:0 0 20px;font-size:14px;line-height:1.7;color:#333333;">
    Setelah pembayaran diverifikasi panitia, tiket seluruh peserta bisa diunduh
    di halaman berikut menggunakan email ini:
  </p>

  <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" class="tombol-utama"
         style="margin:0 0 16px;">
    <tr>
      <td align="center" style="background:#FFB52E;border-radius:10px;">
        <a href="{{ $tautanTiket }}"
           style="display:block;padding:17px 28px;font-size:16px;font-weight:bold;color:#4a2d00;text-decoration:none;text-align:center;">
          Buka Halaman Tiket Kolektif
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
    Simpan email ini. Kode bayar <strong>{{ $ringkas['kode_bayar'] ?? '' }}</strong> dipakai
    panitia untuk mencocokkan pembayaran unit Anda.
  </p>
@endsection
