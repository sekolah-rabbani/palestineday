{{--
|--------------------------------------------------------------------------
| Email — kode OTP halaman tiket kolektif
|--------------------------------------------------------------------------
| Dikirim Pld2026Email::kolektifOtp(). Isinya sengaja hanya satu kode dan
| satu kalimat: email seperti ini dibaca di ponsel sambil mengetik, jadi
| yang paling penting adalah kodenya mudah ditemukan.
|--------------------------------------------------------------------------
--}}
@extends('pld2026.emails.kerangka')

@section('judul', 'Kode Akses Tiket Kolektif — Palestine Day 2026')

@section('pratinjau')
  Kode akses Anda: {{ $kode }} — berlaku {{ $berlakuMenit }} menit.
@endsection

@section('isi')

  <p class="teks-isi" style="margin:0 0 14px;font-size:16px;line-height:1.65;color:#111111;">Assalamualaikum,</p>

  <p class="teks-isi" style="margin:0 0 18px;font-size:16px;line-height:1.65;color:#333333;">
    Berikut kode akses untuk membuka halaman tiket kolektif
    <strong>Palestine Day 2026</strong> dengan email
    <strong style="word-break:break-all;">{{ $email }}</strong>.
  </p>

  <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0"
         style="margin:0 0 18px;background:#FBF6EF;border:1px solid #EAD9C8;border-radius:10px;">
    <tr>
      <td align="center" style="padding:22px 16px;">
        <p style="margin:0 0 6px;font-size:12px;letter-spacing:.12em;text-transform:uppercase;color:#8a6a4a;font-weight:bold;">
          Kode Akses
        </p>
        <p style="margin:0;font-family:Consolas,Menlo,'Liberation Mono',monospace;font-size:34px;letter-spacing:.22em;font-weight:bold;color:#5c2f8f;">
          {{ $kode }}
        </p>
        <p style="margin:10px 0 0;font-size:13px;line-height:1.6;color:#8a6a4a;">
          Berlaku {{ $berlakuMenit }} menit sejak email ini dikirim.
        </p>
      </td>
    </tr>
  </table>

  <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" class="tombol-utama"
         style="margin:0 0 16px;">
    <tr>
      <td align="center" style="background:#FFB52E;border-radius:10px;">
        <a href="{{ $tautanTiket }}"
           style="display:block;padding:17px 28px;font-size:16px;font-weight:bold;color:#4a2d00;text-decoration:none;text-align:center;">
          Buka Halaman Tiket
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
    Jangan bagikan kode ini kepada siapa pun. Panitia tidak pernah meminta kode
    akses Anda.
  </p>
@endsection
