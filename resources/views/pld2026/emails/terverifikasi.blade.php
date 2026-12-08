{{--
|--------------------------------------------------------------------------
| Email 4 — pembayaran terverifikasi
|--------------------------------------------------------------------------
| Dikirim Pld2026Email::terverifikasi(). Pemicunya BELUM ADA: verifikasi
| panitia masih dilakukan manual di database, dan API-nya menyusul.
|
| Yang membedakannya dari email lain: kartu tiket kehadiran ikut disisipkan
| LANGSUNG ke badan email, bukan sekadar ditautkan. Pendaftar jadi bisa
| membuka email ini di lokasi acara tanpa sinyal dan tanpa membuka peramban —
| asal gambarnya sudah terunduh saat pertama kali email dibuka.
|
| Gambar disisipkan lewat $message->embedData(), BUKAN lewat URL. URL butuh
| koneksi saat email dibuka, dan banyak klien email memblokir gambar dari
| server luar sampai penerimanya menekan "tampilkan gambar".
|
| $message hanya ada karena email dikirim lewat Mail::send($view, ...) —
| lihat catatan di App\Services\Pld2026Email. Pemeriksaan isset() di bawah
| bukan basa-basi: tanpa itu, view ini gagal dirender untuk pratinjau.
|
| Bila bytes tiket tidak tersedia (GD tidak terpasang di server), yang tampil
| tautan unduh — emailnya tetap terkirim, hanya gambarnya yang absen.
|--------------------------------------------------------------------------
--}}
@extends('pld2026.emails.kerangka')

@section('judul', 'Pembayaran Terverifikasi ' . $pendaftaran->id_pendaftaran . ' — Palestine Day 2026')

@section('pratinjau')
  ✅ Pembayaran {{ $pendaftaran->id_pendaftaran }} sudah kami terima. Kartu tiket kehadiran Anda ada di dalam email ini.
@endsection


@section('isi')

  {{-- Judul utama. Panitia menulisnya sebagai kalimat pembuka, bukan judul;
       di sini dijadikan judul supaya kabar baiknya langsung terbaca dari
       daftar kotak masuk. Redaksinya tidak diubah. --}}
  <p style="margin:0 0 16px;font-size:21px;font-weight:bold;line-height:1.35;color:#1E7A4B;">
    ✅ Pembayaran Pendaftaran Berhasil
  </p>

  <p class="teks-isi" style="margin:0 0 12px;font-size:16px;line-height:1.65;color:#333333;">
    Terima kasih <strong>{{ $sapaan }}</strong> 🙏
  </p>
  @php
      /*
       * nominal_dibayar boleh kosong pada baris lama, atau saat verifikasi
       * dikirim tanpa menyertakan nominal (validator-nya `nullable`). Kalau
       * begitu, total_pembayaran yang ditampilkan — lebih baik daripada
       * menulis "Rp 0" untuk uang yang jelas sudah diterima.
       */
      $diterima = ($pendaftaran->nominal_dibayar === null || (float) $pendaftaran->nominal_dibayar <= 0)
          ? (float) $pendaftaran->total_pembayaran
          : (float) $pendaftaran->nominal_dibayar;

      // nominal_dibayar hanya terisi lewat jalur "Permasalahan Saat
      // Pembayaran" saat nominalnya memang tidak sama persis. Jadi selisih
      // perlu dijelaskan supaya pendaftar tidak bingung dengan angkanya.
      $adaSelisih = abs($diterima - (float) $pendaftaran->total_pembayaran) >= 0.01;
  @endphp

  <p class="teks-isi" style="margin:0 0 18px;font-size:16px;line-height:1.65;color:#333333;">
    Kami telah menerima pembayaran biaya pendaftaran sebesar
    <strong>{{ \App\Services\Pld2026Email::rupiah($diterima) }}</strong>.
  </p>

  {{-- SELISIH NOMINAL
       Hanya muncul kalau memang ada. Menampilkannya terus-menerus justru
       membuat pendaftar yang bayarnya pas bertanya-tanya ada apa. --}}
  @if ($adaSelisih)
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0"
           style="margin:0 0 20px;background:#FBF6EF;border:1px solid #EAD9C8;border-radius:10px;">
      <tr>
        <td style="padding:16px;font-size:14px;line-height:1.7;color:#6B4A2B;">
          ℹ️ Jumlah yang kami terima
          (<strong>{{ \App\Services\Pld2026Email::rupiah($diterima) }}</strong>)
          berbeda dari nominal tagihan pendaftaran
          ({{ \App\Services\Pld2026Email::rupiah($pendaftaran->total_pembayaran) }}).
          @if (trim((string) $pendaftaran->catatan_bayar) !== '')
            <br><br>
            Catatan panitia: <em>{{ $pendaftaran->catatan_bayar }}</em>
          @endif
        </td>
      </tr>
    </table>
  @elseif (trim((string) $pendaftaran->catatan_bayar) !== '')
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0"
           style="margin:0 0 20px;background:#FBF6EF;border:1px solid #EAD9C8;border-radius:10px;">
      <tr>
        <td style="padding:16px;font-size:14px;line-height:1.7;color:#6B4A2B;">
          📝 Catatan panitia: <em>{{ $pendaftaran->catatan_bayar }}</em>
        </td>
      </tr>
    </table>
  @endif

  <p class="teks-isi" style="margin:0 0 18px;font-size:16px;line-height:1.65;color:#333333;">
    Status pendaftaran Anda kini resmi tercatat dalam sistem
    <strong>Membuat Macrame Bernuansa Palestina - Palestine Day 2026</strong>.
  </p>

  <p class="teks-isi" style="margin:0 0 20px;font-size:16px;line-height:1.65;color:#333333;">
    Kit Macrame akan didistribusikan ke Kota/Sekolah Rabbani yang dipilih.
  </p>

  {{-- RINGKASAN
       Nomor registrasi dan nama peserta diulang di sini karena email ini
       sering dibuka lagi saat hari pelaksanaan, jauh setelah email
       pendaftaran yang pertama tenggelam di kotak masuk. --}}
  <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="margin:0 0 22px;">
    @foreach ([
        'No. Registrasi' => $pendaftaran->id_pendaftaran,
        'Peserta' => $ringkasPeserta,
        'Kota / Unit' => $pendaftaran->kota . ' — ' . ($pendaftaran->unit_nama ?: $pendaftaran->unit),
    ] as $label => $nilai)
      <tr>
        <td width="38%" valign="top" style="padding:0 0 8px;font-size:13px;line-height:1.6;color:#8a6a4a;">{{ $label }}</td>
        <td valign="top" style="padding:0 0 8px;font-size:13px;line-height:1.6;color:#333333;"><strong>{{ $nilai }}</strong></td>
      </tr>
    @endforeach
  </table>

  {{-- ============================================================
       KARTU TIKET
       ============================================================ --}}
  @if ($tiketPng && isset($message))
    <p class="judul-kecil" style="margin:0 0 10px;font-size:12px;letter-spacing:.12em;text-transform:uppercase;color:#8a6a4a;font-weight:bold;">
      🎫 Kartu Tiket Kehadiran
    </p>

    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0"
           style="margin:0 0 8px;background:#FBF6EF;border:1px solid #EAD9C8;border-radius:10px;">
      <tr>
        <td align="center" style="padding:14px;">
          <img src="{{ $message->embedData($tiketPng, 'tiket-' . $pendaftaran->id_pendaftaran . '.png', 'image/png') }}"
               alt="Kartu tiket kehadiran {{ $pendaftaran->id_pendaftaran }}"
               class="gambar-tiket"
               width="440"
               style="display:block;width:100%;max-width:440px;height:auto;border:0;border-radius:8px;">
        </td>
      </tr>
    </table>

    <p style="margin:0 0 22px;font-size:13px;line-height:1.6;color:#777777;text-align:center;">
      Tunjukkan kartu ini di meja registrasi saat hari pelaksanaan. Simpan email ini —
      kartunya bisa dibuka lagi kapan saja.
    </p>
  @else
    {{-- GD tidak ada di server, atau gambar gagal disiapkan. Tiketnya tetap
         bisa didapat, jadi yang hilang hanya kenyamanannya — bukan aksesnya. --}}
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0"
           style="margin:0 0 22px;background:#FBF6EF;border:1px solid #EAD9C8;border-radius:10px;">
      <tr>
        <td style="padding:16px;font-size:14px;line-height:1.7;color:#6B4A2B;">
          🎫 <strong>Kartu tiket kehadiran Anda</strong> berisi barcode untuk dipindai di meja
          registrasi. Buka dan simpan gambarnya lewat tombol di bawah sebelum hari pelaksanaan,
          agar tidak bergantung pada koneksi internet di lokasi acara.
        </td>
      </tr>
    </table>

    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" class="tombol-utama"
           style="margin:0 0 10px;">
      <tr>
        <td align="center" style="background:#FFB52E;border-radius:10px;">
          <a href="{{ $tautanUnduhTiket }}"
             style="display:block;padding:17px 28px;font-size:16px;font-weight:bold;color:#4a2d00;text-decoration:none;text-align:center;">
            🎫 Buka Kartu Tiket
          </a>
        </td>
      </tr>
    </table>

    <p style="margin:0 0 22px;font-size:13px;line-height:1.6;color:#777777;text-align:center;">
      Kartunya terbuka di peramban dan bisa Anda simpan sebagai gambar.
    </p>
  @endif

  @include('pld2026.emails._acara')

  {{-- TOMBOL HALAMAN PEMBAYARAN
       Diminta panitia: redaksi di atas tetap apa adanya, tapi halaman
       pendaftaran bisa dibuka ulang dari sini untuk mengecek status atau
       membaca ulang rinciannya. --}}
  <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" class="tombol-utama"
         style="margin:0 0 10px;">
    <tr>
      <td align="center" style="background:#5c2f8f;border-radius:10px;">
        <a href="{{ $tautanBayar }}"
           style="display:block;padding:17px 28px;font-size:16px;font-weight:bold;color:#ffffff;text-decoration:none;text-align:center;">
          Lihat Halaman Pendaftaran Saya
        </a>
      </td>
    </tr>
  </table>

  <p style="margin:0 0 22px;font-size:13px;line-height:1.6;color:#777777;text-align:center;">
    Untuk mengecek status atau membaca ulang rincian pendaftaran ini.
  </p>

  <p class="teks-isi" style="margin:0 0 16px;font-size:16px;line-height:1.65;color:#333333;">
    📞 Untuk informasi lebih lanjut atau pertanyaan, silakan menghubungi Panitia di nomor
    <strong>{{ $nomorPanitia ?: 'panitia' }}</strong>
  </p>

  <p class="teks-isi" style="margin:0 0 16px;font-size:16px;line-height:1.65;color:#333333;">
    Terima kasih atas partisipasi Anda dalam mendukung kegiatan kemanusiaan melalui
    Palestine Day 2026 🌟
  </p>

  <p class="teks-isi" style="margin:0;font-size:16px;line-height:1.65;color:#333333;">
    Hormat kami,<br>
    Panitia Palestine Day 2026 ✨
  </p>

  {{-- Alamat cadangan: sebagian klien email memutus atau menyembunyikan
       tautan pada tombol. --}}
  @if (!($tiketPng && isset($message)))
    <p style="margin:22px 0 6px;font-size:13px;line-height:1.6;color:#777777;">
      Bila tombol kartu tiket tidak bisa ditekan, salin alamat berikut ke peramban Anda:
    </p>
    <p class="tautan-panjang" style="margin:0 0 14px;font-size:12px;line-height:1.6;word-break:break-all;">
      <a href="{{ $tautanUnduhTiket }}" style="color:#8a4fbf;">{{ $tautanUnduhTiket }}</a>
    </p>
  @endif

  <p style="margin:22px 0 6px;font-size:13px;line-height:1.6;color:#777777;">
    Bila tombol halaman pendaftaran tidak bisa ditekan, salin alamat berikut ke peramban Anda:
  </p>
  <p class="tautan-panjang" style="margin:0;font-size:12px;line-height:1.6;word-break:break-all;">
    <a href="{{ $tautanBayar }}" style="color:#8a4fbf;">{{ $tautanBayar }}</a>
  </p>

@endsection

@section('kaki')
  <p style="margin:0 0 8px;font-size:12px;line-height:1.7;color:#777777;">
    Pembayaran pendaftaran {{ $pendaftaran->id_pendaftaran }} sudah diverifikasi panitia.
    Simpan email ini sampai acara selesai — kartu tiketnya ada di dalamnya.
  </p>
@endsection
