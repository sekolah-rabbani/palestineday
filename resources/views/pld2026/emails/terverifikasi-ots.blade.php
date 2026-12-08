{{--
|--------------------------------------------------------------------------
| Email 6 — pendaftaran on-the-spot selesai di meja panitia
|--------------------------------------------------------------------------
| Dikirim Pld2026Email::terverifikasiOts() dari Pld2026OtsController::selesai(),
| dan HANYA kalau pendaftar memberi alamat email. Pendaftar yang tidak punya
| email tetap boleh mendaftar — ia hanya tidak menerima kabar ini.
|
| ---------------------------------------------------------------------------
| MENGAPA TIDAK ADA TOMBOL "LIHAT HALAMAN PENDAFTARAN SAYA"
| ---------------------------------------------------------------------------
| Email 4 memuat tombol itu. Di sini tombol tersebut sengaja TIDAK dipasang:
| halaman pembayaran memakai alamat email sebagai segmen URL
| (/pendaftaran/{nomor}/{email}), dan email itulah satu-satunya cara membuka
| datanya. Untuk pendaftar OTS tautan itu tetap bisa dibuat — tapi tidak ada
| gunanya, sebab yang perlu dilihatnya sudah lunas, dan satu-satunya hal yang
| masih berguna dari halaman itu (tiket) sudah disisipkan langsung di sini.
|
| Karena itu bahanTerverifikasiOts() tidak mengirim $tautanBayar sama sekali.
| Kalau suatu saat tombol itu ditambahkan kembali, variabelnya harus ikut
| dikirim dari sana — view ini tidak akan menemukannya sendiri.
|
| ---------------------------------------------------------------------------
| NOMINAL YANG DITAMPILKAN ADALAH YANG BENAR-BENAR DITERIMA DI MEJA
| ---------------------------------------------------------------------------
| Panitia boleh mencatat nominal yang berbeda dari total_pembayaran (mis.
| donasi tambahan, atau uang pas tanpa kode unik). Yang dicatat panitia itulah
| yang benar-benar berpindah tangan, jadi itulah yang ditulis di sini — bukan
| angka tagihan. Bila keduanya berbeda, catatan panitia ikut ditampilkan supaya
| pendaftar bisa mencocokkan dengan yang ia ingat.
|--------------------------------------------------------------------------
--}}
@extends('pld2026.emails.kerangka')

@section('judul', 'Pendaftaran On The Spot ' . $pendaftaran->id_pendaftaran . ' — Palestine Day 2026')

@section('pratinjau')
  ✅ Terima kasih, pendaftaran {{ $pendaftaran->id_pendaftaran }} sudah tercatat di meja panitia. Kartu tiket kehadiran Anda ada di dalam email ini.
@endsection

@section('isi')

  <p style="margin:0 0 16px;font-size:21px;font-weight:bold;line-height:1.35;color:#1E7A4B;">
    ✅ Terima kasih, Pendaftaran Anda Sudah Tercatat
  </p>

  <p class="teks-isi" style="margin:0 0 12px;font-size:16px;line-height:1.65;color:#333333;">
    Terima kasih <strong>{{ $sapaan }}</strong> 🙏
  </p>

  {{-- Email ini bisa datang beberapa menit setelah pendaftar meninggalkan
       meja. Kalimat pertama karena itu menyebut kejadiannya dengan jelas,
       supaya tidak terasa seperti email yang salah kirim. --}}
  <p class="teks-isi" style="margin:0 0 18px;font-size:16px;line-height:1.65;color:#333333;">
    Anda telah mendaftar <strong>secara On The Spot (di tempat)</strong> pada acara
    <strong>Membuat Macrame Bernuansa Palestine — Palestine Day 2026</strong>,
    dan pendaftaran Anda sudah kami catat di meja panitia.
  </p>

  @php
      /*
       * nominal_dibayar boleh kosong pada baris lama/OTS yang dicatat sebelum
       * kolomnya dipakai. Kalau begitu, total_pembayaran yang ditampilkan —
       * lebih baik daripada menulis "Rp 0" untuk uang yang jelas sudah
       * diterima.
       */
      $diterima = ($pendaftaran->nominal_dibayar === null || (float) $pendaftaran->nominal_dibayar <= 0)
          ? (float) $pendaftaran->total_pembayaran
          : (float) $pendaftaran->nominal_dibayar;
      $adaSelisih = abs($diterima - (float) $pendaftaran->total_pembayaran) >= 0.01;
  @endphp

  <p class="teks-isi" style="margin:0 0 18px;font-size:16px;line-height:1.65;color:#333333;">
    Pembayaran sebesar
    <strong>{{ \App\Services\Pld2026Email::rupiah($diterima) }}</strong>
    telah kami terima di lokasi.
  </p>

  {{-- SELISIH NOMINAL
       Hanya muncul kalau memang ada. Menampilkannya terus-menerus justru
       membuat pendaftar yang bayarnya pas bertanya-tanya ada apa. --}}
  @if ($adaSelisih)
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0"
           style="margin:0 0 20px;background:#FBF6EF;border:1px solid #EAD9C8;border-radius:10px;">
      <tr>
        <td style="padding:16px;font-size:14px;line-height:1.7;color:#6B4A2B;">
          ℹ️ Jumlah yang tercatat di meja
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

  <p class="teks-isi" style="margin:0 0 20px;font-size:16px;line-height:1.65;color:#333333;">
    Pastikan anda telah mengambil Kit Macrame saat anda melakukan pendaftaran.
  </p>

  {{-- RINGKASAN --}}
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
      Simpan email ini. Kartunya bisa dibuka lagi kapan saja.
    </p>
  @else
    {{-- GD tidak ada di server, atau gambar gagal disiapkan. Tiketnya tetap
         bisa didapat, jadi yang hilang hanya kenyamanannya — bukan aksesnya. --}}
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0"
           style="margin:0 0 22px;background:#FBF6EF;border:1px solid #EAD9C8;border-radius:10px;">
      <tr>
        <td style="padding:16px;font-size:14px;line-height:1.7;color:#6B4A2B;">
          🎫 <strong>Kartu tiket kehadiran Anda</strong> berisi barcode untuk dipindai di meja
          registrasi. Buka dan simpan gambarnya lewat tombol di bawah, agar tidak bergantung
          pada koneksi internet di lokasi acara.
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
    <p class="tautan-panjang" style="margin:0;font-size:12px;line-height:1.6;word-break:break-all;">
      <a href="{{ $tautanUnduhTiket }}" style="color:#8a4fbf;">{{ $tautanUnduhTiket }}</a>
    </p>
  @endif

@endsection

@section('kaki')
  <p style="margin:0 0 8px;font-size:12px;line-height:1.7;color:#777777;">
    Pendaftaran on the spot {{ $pendaftaran->id_pendaftaran }} sudah tercatat dan lunas
    di meja panitia. Simpan email ini sampai acara selesai — kartu tiketnya ada di dalamnya.
  </p>
@endsection
