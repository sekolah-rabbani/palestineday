{{--
|--------------------------------------------------------------------------
| Email 1 — pendaftaran diterima
|--------------------------------------------------------------------------
| Dikirim Pld2026Email::pendaftaranBaru() begitu pendaftaran tersimpan.
|
| Redaksi mengikuti naskah panitia apa adanya (aslinya notifikasi WhatsApp
| modul 2025), dengan penanda *tebal* diubah jadi <strong> dan emoji
| dipertahankan. Kalimat "Balas Ya jika data berikut benar" dibuang — itu
| perintah untuk membalas di WhatsApp, tidak ada artinya di email.
|
| Nominal yang ditampilkan adalah total_pembayaran, BUKAN biaya_pendaftaran:
| di dalamnya sudah termasuk kode unik 3 digit, dan justru angka itu yang
| diminta kalimat "pastikan sampai 3 digit terakhir".
|--------------------------------------------------------------------------
--}}
@extends('pld2026.emails.kerangka')

@section('judul', 'Pendaftaran ' . $pendaftaran->id_pendaftaran . ' — Palestine Day 2026')

@section('pratinjau')
  Pendaftaran Anda tercatat dengan nomor {{ $pendaftaran->id_pendaftaran }}. Sisa satu langkah: pembayaran {{ \App\Services\Pld2026Email::rupiah($pendaftaran->total_pembayaran) }}.
@endsection

@section('isi')

  <p class="teks-isi" style="margin:0 0 16px;font-size:16px;line-height:1.65;color:#333333;">
    Terima kasih <strong>{{ $sapaan }}</strong> telah mendaftarkan diri pada acara
    <strong>Pembuatan Macrame Bernuansa Palestina-Palestine Day 2026</strong> 🧶🧶🇵🇸
  </p>

  {{-- NOMOR REGISTRASI
       Ditulis besar di badan email, bukan hanya di balik tombol: pendaftar
       membutuhkannya untuk menanyakan apa pun ke panitia, dan halaman
       Histori Pendaftaran meminta nomor ini. --}}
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

  {{-- RINCIAN PENDAFTARAN
       Kategori, lokasi, dan jumlah peserta. Ini yang membuat email berguna
       saat dibuka lagi berbulan-bulan kemudian. --}}
  <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="margin:0 0 22px;">
    @foreach ([
        'Peserta' => $ringkasPeserta,
        'Kategori' => $pendaftaran->kategori_peserta_label,
        'Kota / Unit' => $pendaftaran->kota . ' — ' . ($pendaftaran->unit_nama ?: $pendaftaran->unit),
    ] as $label => $nilai)
      <tr>
        <td width="38%" valign="top" style="padding:0 0 8px;font-size:13px;line-height:1.6;color:#8a6a4a;">{{ $label }}</td>
        <td valign="top" style="padding:0 0 8px;font-size:13px;line-height:1.6;color:#333333;"><strong>{{ $nilai }}</strong></td>
      </tr>
    @endforeach
  </table>

  {{-- PEMBAYARAN --}}
  <p class="teks-isi" style="margin:0 0 6px;font-size:16px;line-height:1.65;color:#333333;">
    💳 Silakan melakukan pembayaran biaya pendaftaran sebesar
  </p>

  <p style="margin:0 0 6px;font-size:30px;font-weight:bold;color:#1E7A4B;line-height:1.2;">
    {{ \App\Services\Pld2026Email::rupiah($pendaftaran->total_pembayaran) }}
  </p>

  <p class="teks-isi" style="margin:0 0 18px;font-size:15px;line-height:1.65;color:#6B4A2B;">
    Pastikan transfer sampai <strong>3 digit terakhir</strong> — angka itu adalah kode unik
    pendaftaran Anda, dan yang membedakan Anda dari pendaftar lain.
  </p>

  <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0"
         style="margin:0 0 10px;background:#FBF6EF;border-left:3px solid #FFB52E;border-radius:8px;">
    <tr>
      <td style="padding:14px 16px;font-size:13px;line-height:1.9;color:#6B4A2B;">
        @php $angka = $pendaftaran->angka_pembayaran; @endphp
        Biaya pendaftaran: <strong>{{ \App\Services\Pld2026Email::rupiah($angka['tanpa_kode']) }}</strong><br>
        Kode unik: <strong>{{ $pendaftaran->kode_unik_format }}</strong><br>
        Yang ditransfer: <strong>{{ \App\Services\Pld2026Email::rupiah($angka['total']) }}</strong>
      </td>
    </tr>
  </table>

  {{-- TOMBOL UTAMA --}}
  <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" class="tombol-utama"
         style="margin:22px 0 10px;">
    <tr>
      <td align="center" style="background:#FFB52E;border-radius:10px;">
        <a href="{{ $tautanBayar }}"
           style="display:block;padding:17px 28px;font-size:16px;font-weight:bold;color:#4a2d00;text-decoration:none;text-align:center;">
          🔗 Buka Halaman Pembayaran
        </a>
      </td>
    </tr>
  </table>

  <p style="margin:0 0 22px;font-size:13px;line-height:1.6;color:#777777;text-align:center;">
    Di sana ada tombol QRIS untuk membayar dan tombol konfirmasi setelahnya.
  </p>

  <p class="teks-isi" style="margin:0 0 16px;font-size:16px;line-height:1.65;color:#333333;">
    Setelah pembayaran dilakukan, silakan untuk kembali ke laman pendaftaran dan melakukan
    konfirmasi pembayaran. Status pendaftaran akan di verifikasi.
  </p>

  <p class="teks-isi" style="margin:0 0 16px;font-size:16px;line-height:1.65;color:#333333;">
    📞 Untuk pertanyaan lebih lanjut, silakan hubungi Panitia di nomor
    <strong>{{ $nomorPanitia ?: 'panitia' }}</strong>.
  </p>

  <p class="teks-isi" style="margin:0 0 16px;font-size:16px;line-height:1.65;color:#333333;">
    Terima kasih atas partisipasi dalam mendukung kegiatan kemanusiaan melalui Palestine Day 2026 🌟<br>
    Informasi selanjutnya terkait perlengkapan dan rundown acara akan dikirimkan setelah
    pembayaran terverifikasi.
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
    <a href="{{ $tautanBayar }}" style="color:#8a4fbf;">{{ $tautanBayar }}</a>
  </p>

@endsection

@section('kaki')
  <p style="margin:0 0 8px;font-size:12px;line-height:1.7;color:#777777;">
    Simpan email ini. Nomor registrasi di atas dipakai untuk mengecek status pendaftaran
    kapan saja.
  </p>
@endsection
