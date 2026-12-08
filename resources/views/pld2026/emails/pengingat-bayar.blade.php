{{--
|--------------------------------------------------------------------------
| Email 3 — pengingat pembayaran (pendaftar belum membayar)
|--------------------------------------------------------------------------
| Dikirim Pld2026Email::pengingatBayar(). Pemicunya BELUM ADA: panitia akan
| memanggilnya dari API/cron yang dibuat menyusul. Untuk memilih penerimanya,
| pakai Pld2026Pendaftaran::belumBayarSejak(3).
|
| Nada yang dijaga di sini: mengingatkan, bukan menagih. Sebagian besar
| penerimanya bukan orang yang sengaja menunda — mereka sekadar lupa, atau
| email pendaftarannya tenggelam di kotak masuk. Karena itu kalimatnya
| mengandaikan itikad baik, dan tautannya ditaruh sedekat mungkin.
|
| Nominalnya total_pembayaran (sudah termasuk kode unik 3 digit), bukan
| biaya_pendaftaran — angka itulah yang harus ditransfer persis.
|--------------------------------------------------------------------------
--}}
@extends('pld2026.emails.kerangka')

@section('judul', 'Pengingat Pembayaran ' . $pendaftaran->id_pendaftaran . ' — Palestine Day 2026')

@section('pratinjau')
  Pendaftaran {{ $pendaftaran->id_pendaftaran }} belum tercatat sebagai dibayar. Sisa satu langkah: {{ \App\Services\Pld2026Email::rupiah($pendaftaran->total_pembayaran) }}.
@endsection

@section('isi')

  <p class="teks-isi" style="margin:0 0 16px;font-size:16px;line-height:1.65;color:#333333;">
    Assalamualaikum <strong>{{ $sapaan }}</strong>,
  </p>

  <p class="teks-isi" style="margin:0 0 18px;font-size:16px;line-height:1.65;color:#333333;">
    Kami mencatat pendaftaran <strong>{{ $ringkasPeserta }}</strong> untuk
    <strong>Pembuatan Macrame Bernuansa Palestina-Palestine Day 2026</strong> 🧶🧶🇵🇸
    sudah masuk, tetapi pembayarannya belum sampai ke tangan panitia.
  </p>

  <p class="teks-isi" style="margin:0 0 18px;font-size:16px;line-height:1.65;color:#333333;">
    Mungkin email ini datang saat Anda sedang sibuk, atau pembayarannya sempat tertunda.
    Tidak masalah — pendaftaran Anda masih aman, dan tinggal satu langkah lagi.
  </p>

  {{-- NOMOR REGISTRASI --}}
  <p class="judul-kecil" style="margin:0 0 10px;font-size:12px;letter-spacing:.12em;text-transform:uppercase;color:#8a6a4a;font-weight:bold;">
    📌 No. Registrasi Peserta
  </p>

  <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0"
         style="margin:0 0 20px;background:#FBF6EF;border:1px solid #EAD9C8;border-radius:10px;">
    <tr>
      <td style="padding:15px 16px;">
        <span class="nomor-id" style="display:block;font-family:'SFMono-Regular',Consolas,'Liberation Mono',Menlo,Courier,monospace;font-size:18px;font-weight:bold;color:#5c2f8f;letter-spacing:.01em;word-break:break-all;">{{ $pendaftaran->id_pendaftaran }}</span>
      </td>
    </tr>
  </table>

  {{-- NOMINAL --}}
  <p class="teks-isi" style="margin:0 0 6px;font-size:16px;line-height:1.65;color:#333333;">
    💳 Yang perlu ditransfer
  </p>

  <p style="margin:0 0 6px;font-size:30px;font-weight:bold;color:#1E7A4B;line-height:1.2;">
    {{ \App\Services\Pld2026Email::rupiah($pendaftaran->total_pembayaran) }}
  </p>

  <p class="teks-isi" style="margin:0 0 18px;font-size:15px;line-height:1.65;color:#6B4A2B;">
    Transfer tepat sampai <strong>3 digit terakhir</strong> — angka itu kode unik pendaftaran
    Anda, dan satu-satunya cara panitia mencocokkan pembayaran dengan pendaftaran ini.
  </p>

  @php $angka = $pendaftaran->angka_pembayaran; @endphp
  <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0"
         style="margin:0 0 22px;background:#FBF6EF;border-left:3px solid #FFB52E;border-radius:8px;">
    <tr>
      <td style="padding:14px 16px;font-size:13px;line-height:1.9;color:#6B4A2B;">
        Biaya pendaftaran: <strong>{{ \App\Services\Pld2026Email::rupiah($angka['tanpa_kode']) }}</strong><br>
        Kode unik: <strong>{{ $pendaftaran->kode_unik_format }}</strong><br>
        Yang ditransfer: <strong>{{ \App\Services\Pld2026Email::rupiah($angka['total']) }}</strong>
      </td>
    </tr>
  </table>

  {{-- TOMBOL UTAMA --}}
  <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" class="tombol-utama"
         style="margin:0 0 10px;">
    <tr>
      <td align="center" style="background:#FFB52E;border-radius:10px;">
        <a href="{{ $tautanBayar }}"
           style="display:block;padding:17px 28px;font-size:16px;font-weight:bold;color:#4a2d00;text-decoration:none;text-align:center;">
          🔗 Selesaikan Pembayaran
        </a>
      </td>
    </tr>
  </table>

  <p style="margin:0 0 22px;font-size:13px;line-height:1.6;color:#777777;text-align:center;">
    Di sana ada QRIS untuk membayar, dan tombol konfirmasi setelah transfer.
  </p>

  {{-- BATAS WAKTU
       Hanya muncul kalau panitia mengisinya di pengaturan. Dikosongkan berarti
       pendaftaran memang dibuka tanpa tenggat — dan email yang menyebut
       tanggal kosong lebih membingungkan daripada tidak menyebut sama sekali. --}}
  @if (!empty($batasPendaftaran))
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0"
           style="margin:0 0 22px;background:#FFF6E5;border:1px solid #FFE0AE;border-radius:8px;">
      <tr>
        <td style="padding:14px 16px;font-size:14px;line-height:1.7;color:#6B4A2B;">
          ⏳ Pendaftaran ditutup <strong>{{ $batasPendaftaran }}</strong>. Setelah waktu itu
          pendaftaran tidak bisa dilanjutkan lagi.
        </td>
      </tr>
    </table>
  @endif

  {{-- APA YANG TERJADI SETELAH BAYAR --}}
  <p class="judul-kecil" style="margin:0 0 10px;font-size:12px;letter-spacing:.12em;text-transform:uppercase;color:#8a6a4a;font-weight:bold;">
    Setelah Anda membayar
  </p>

  <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="margin:0 0 22px;">
    @foreach ([
        'Panitia memeriksa dan memverifikasi pembayaran Anda',
        'Kartu tiket kehadiran berisi barcode dikirim ke email ini',
        'Informasi perlengkapan dan rundown acara menyusul sebelum hari pelaksanaan',
    ] as $langkah)
      <tr>
        <td width="22" valign="top" style="padding:0 0 9px;font-size:16px;line-height:1.6;color:#1E7A4B;font-weight:bold;">&#10003;</td>
        <td class="teks-isi" style="padding:0 0 9px;font-size:15px;line-height:1.6;color:#333333;">{{ $langkah }}</td>
      </tr>
    @endforeach
  </table>

  <p class="teks-isi" style="margin:0 0 16px;font-size:16px;line-height:1.65;color:#333333;">
    Bila Anda <strong>sudah</strong> membayar, abaikan saja email ini — kemungkinan
    pembayarannya sedang menunggu diperiksa panitia. Untuk memastikan, buka halaman
    pembayaran di atas dan lihat status terbarunya.
  </p>

  <p class="teks-isi" style="margin:0 0 16px;font-size:16px;line-height:1.65;color:#333333;">
    📞 Ada kendala? Hubungi Panitia di nomor <strong>{{ $nomorPanitia ?: 'panitia' }}</strong>,
    sebutkan nomor registrasi Anda.
  </p>

  <p class="teks-isi" style="margin:0 0 0;font-size:16px;line-height:1.65;color:#333333;">
    Terima kasih atas partisipasi dalam mendukung kegiatan kemanusiaan melalui
    Palestine Day 2026 🌟
  </p>

  <p class="teks-isi" style="margin:16px 0 0;font-size:16px;line-height:1.65;color:#333333;">
    Hormat kami,<br>
    Panitia Palestine Day 2026 ✨
  </p>

  {{-- Alamat cadangan: sebagian klien email memutus atau menyembunyikan
       tautan pada tombol. --}}
  <p style="margin:22px 0 6px;font-size:13px;line-height:1.6;color:#777777;">
    Bila tombol di atas tidak bisa ditekan, salin alamat berikut ke peramban Anda:
  </p>
  <p class="tautan-panjang" style="margin:0;font-size:12px;line-height:1.6;word-break:break-all;">
    <a href="{{ $tautanBayar }}" style="color:#8a4fbf;">{{ $tautanBayar }}</a>
  </p>

@endsection

@section('kaki')
  <p style="margin:0 0 8px;font-size:12px;line-height:1.7;color:#777777;">
    Email ini dikirim karena pendaftaran {{ $pendaftaran->id_pendaftaran }} belum tercatat
    dibayar. Bila Anda memang tidak jadi ikut, tidak perlu melakukan apa pun.
  </p>
@endsection
