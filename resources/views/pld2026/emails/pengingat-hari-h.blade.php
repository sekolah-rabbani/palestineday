{{--
|--------------------------------------------------------------------------
| Email 5 — pengingat H-1
|--------------------------------------------------------------------------
| Dikirim Pld2026Email::pengingatHariH(). Pemicunya BELUM ADA: akan dijalankan
| lewat cron yang dibuat menyusul.
|
| Bedanya dengan email 4: yang ini TIDAK menyisipkan gambar tiket, hanya
| menautkannya. Satu hari sebelum acara, yang dibutuhkan penerimanya adalah
| pengingat untuk menyiapkan tiketnya — dan tiket yang ditautkan mendorong
| mereka membukanya sekali lagi, sekaligus memastikan tautannya masih hidup.
|
| Rincian acara diambil dari partial _acara, yang tidak menampilkan apa pun
| bila panitia belum mengisi `hari_h`. Bagian pengingat di bawah tetap
| terkirim walau rinciannya kosong.
|--------------------------------------------------------------------------
--}}
@extends('pld2026.emails.kerangka')

@section('judul', 'Besok! Persiapan Macrame Bernuansa Palestina — ' . $pendaftaran->id_pendaftaran)

@section('pratinjau')
  Besok acara Pembuatan Macrame Bernuansa Palestina-Palestine Day 2026. Jangan lupa bawa kartu tiket kehadiran Anda.
@endsection

@section('isi')

  <p style="margin:0 0 16px;font-size:21px;font-weight:bold;line-height:1.35;color:#5c2f8f;">
    🧶 Besok Acaranya!
  </p>

  <p class="teks-isi" style="margin:0 0 16px;font-size:16px;line-height:1.65;color:#333333;">
    Assalamualaikum <strong>{{ $sapaan }}</strong>,
  </p>

  <p class="teks-isi" style="margin:0 0 18px;font-size:16px;line-height:1.65;color:#333333;">
    Besok kita berkumpul untuk <strong>Pembuatan Macrame Bernuansa Palestina-Palestine Day
    2026</strong> 🧶🧶🇵🇸
  </p>

  <p class="teks-isi" style="margin:0 0 20px;font-size:16px;line-height:1.65;color:#333333;">
    Pendaftaran <strong>{{ $ringkasPeserta }}</strong> dengan nomor
    <strong>{{ $pendaftaran->id_pendaftaran }}</strong> sudah tercatat lunas. Terima kasih
    sudah ikut — besok tinggal datang dan berkarya.
  </p>

  @include('pld2026.emails._acara')

  {{-- ============================================================
       KARTU TIKET
       Ditulis paling menonjol karena inilah satu hal yang paling
       sering terlupa saat berangkat.
       ============================================================ --}}
  <p class="judul-kecil" style="margin:0 0 10px;font-size:12px;letter-spacing:.12em;text-transform:uppercase;color:#8a6a4a;font-weight:bold;">
    🎫 Yang wajib dibawa
  </p>

  <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0"
         style="margin:0 0 16px;background:#FFF6E5;border:1px solid #FFE0AE;border-radius:8px;">
    <tr>
      <td style="padding:14px 16px;font-size:14px;line-height:1.7;color:#6B4A2B;">
        <strong>Kartu tiket kehadiran</strong> berisi barcode untuk dipindai di meja registrasi.
        Buka dan simpan gambarnya <strong>malam ini</strong>, selagi masih ada koneksi internet —
        di lokasi acara jaringannya bisa padat oleh banyak peserta sekaligus.
      </td>
    </tr>
  </table>

  <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" class="tombol-utama"
         style="margin:0 0 10px;">
    <tr>
      <td align="center" style="background:#FFB52E;border-radius:10px;">
        <a href="{{ $tautanUnduhTiket }}"
           style="display:block;padding:17px 28px;font-size:16px;font-weight:bold;color:#4a2d00;text-decoration:none;text-align:center;">
          🎫 Buka Kartu Tiket Saya
        </a>
      </td>
    </tr>
  </table>

  <p style="margin:0 0 22px;font-size:13px;line-height:1.6;color:#777777;text-align:center;">
    Kartunya terbuka di peramban dan bisa Anda simpan sebagai gambar.
  </p>

  {{-- RINGKASAN PESERTA
       Peserta selain yang pertama sering ikut menumpang kendaraan orang lain,
       dan merekalah yang perlu tahu nomornya. --}}
  @if ((int) $pendaftaran->jumlah_peserta > 1)
    <p class="judul-kecil" style="margin:0 0 10px;font-size:12px;letter-spacing:.12em;text-transform:uppercase;color:#8a6a4a;font-weight:bold;">
      Peserta yang terdaftar
    </p>

    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="margin:0 0 22px;">
      @foreach ($pendaftaran->peserta as $i => $orang)
        <tr>
          <td width="22" valign="top" style="padding:0 0 7px;font-size:14px;line-height:1.6;color:#8a6a4a;">{{ $i + 1 }}.</td>
          <td style="padding:0 0 7px;font-size:14px;line-height:1.6;color:#333333;">{{ $orang->nama_lengkap }}</td>
        </tr>
      @endforeach
    </table>
  @endif

  <p class="teks-isi" style="margin:0 0 16px;font-size:16px;line-height:1.65;color:#333333;">
    📞 Ada pertanyaan sebelum besok? Hubungi Panitia di nomor
    <strong>{{ $nomorPanitia ?: 'panitia' }}</strong>, sebutkan nomor registrasi Anda.
  </p>

  <p class="teks-isi" style="margin:0 0 16px;font-size:16px;line-height:1.65;color:#333333;">
    Sampai jumpa besok — mari bersama-sama menyelesaikan Macrame Bernuansa Palestina
    dan mendukung kegiatan kemanusiaan melalui Palestine Day 2026 🌟
  </p>

  <p class="teks-isi" style="margin:0;font-size:16px;line-height:1.65;color:#333333;">
    Hormat kami,<br>
    Panitia Palestine Day 2026 ✨
  </p>

  {{-- Alamat cadangan: sebagian klien email memutus atau menyembunyikan
       tautan pada tombol. --}}
  <p style="margin:22px 0 6px;font-size:13px;line-height:1.6;color:#777777;">
    Bila tombol di atas tidak bisa ditekan, salin alamat berikut ke peramban Anda:
  </p>
  <p class="tautan-panjang" style="margin:0;font-size:12px;line-height:1.6;word-break:break-all;">
    <a href="{{ $tautanUnduhTiket }}" style="color:#8a4fbf;">{{ $tautanUnduhTiket }}</a>
  </p>

  <p style="margin:14px 0 0;font-size:13px;line-height:1.6;color:#777777;">
    Halaman pendaftaran Anda:
    <a href="{{ $tautanBayar }}" style="color:#8a4fbf;word-break:break-all;">{{ $tautanBayar }}</a>
  </p>

@endsection

@section('kaki')
  <p style="margin:0 0 8px;font-size:12px;line-height:1.7;color:#777777;">
    Pengingat ini dikirim sehari sebelum acara untuk pendaftaran
    {{ $pendaftaran->id_pendaftaran }}.
  </p>
@endsection
