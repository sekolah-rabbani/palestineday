{{--
|--------------------------------------------------------------------------
| Email 2 — nomor & tautan pendaftaran (pendaftar lupa nomornya)
|--------------------------------------------------------------------------
| Dikirim Pld2026Email::tautanAkses() dari halaman Histori Pendaftaran saat
| pendaftar hanya mengisi emailnya.
|
| Isinya sengaja memuat SEMUA pendaftaran milik satu email, bukan hanya yang
| sedang dicari: orang yang mendaftar dua kali tetap terjangkau tanpa harus
| menebak mana yang dimaksud.
|
| Rangka (kepala, kaki, penyesuaian layar sempit) ada di emails/kerangka.
| Berkas ini hanya berisi badannya.
|--------------------------------------------------------------------------
--}}
@extends('pld2026.emails.kerangka')

@section('judul', 'Nomor & Tautan Pendaftaran Palestine Day 2026')

@section('pratinjau')
  Nomor pendaftaran {{ count($daftarId) > 1 ? count($daftarId) . ' pendaftaran' : 'Anda' }} Palestine Day 2026 — ketuk untuk membuka halaman pembayarannya.
@endsection

@section('isi')

  <p class="teks-isi" style="margin:0 0 14px;font-size:16px;line-height:1.65;color:#111111;">Assalamualaikum,</p>

  <p class="teks-isi" style="margin:0 0 18px;font-size:16px;line-height:1.65;color:#333333;">
    Terima kasih sudah mendaftar <strong>Palestine Day 2026</strong>. Berikut nomor pendaftaran
    untuk email <strong style="word-break:break-all;">{{ $email }}</strong>.
  </p>

  @if (count($daftarId) > 1)
    <p class="teks-isi" style="margin:0 0 18px;font-size:16px;line-height:1.65;color:#333333;">
      Email ini dipakai <strong>{{ count($daftarId) }} kali</strong>, jadi ada
      {{ count($daftarId) }} nomor pendaftaran. Semuanya bisa dibuka dari tautan di email ini.
    </p>
  @endif

  {{-- ============================================================
       NOMOR PENDAFTARAN
       Ditulis di badan email, bukan hanya di balik tombol: inilah
       satu-satunya tempat pendaftar bisa menemukannya kembali, dan
       halaman Histori Pendaftaran memang meminta nomor ini.
       Tiap nomor juga sudah berupa tautan ke halamannya sendiri,
       jadi tidak perlu menyalin lalu menempel.
       ============================================================ --}}
  @if (!empty($daftarId))
    <p class="judul-kecil" style="margin:0 0 10px;font-size:12px;letter-spacing:.12em;text-transform:uppercase;color:#8a6a4a;font-weight:bold;">
      Nomor Pendaftaran Anda
    </p>

    @foreach ($daftarId as $item)
      <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0"
             style="margin:0 0 10px;background:#FBF6EF;border:1px solid #EAD9C8;border-radius:10px;">
        <tr>
          <td>
            <a href="{{ $item['tautan'] }}"
               style="display:block;padding:15px 16px;text-decoration:none;min-height:48px;">
              <span class="nomor-id" style="display:block;font-family:'SFMono-Regular',Consolas,'Liberation Mono',Menlo,Courier,monospace;font-size:17px;font-weight:bold;color:#5c2f8f;letter-spacing:.01em;word-break:break-all;">{{ $item['id'] }}</span>
              <span style="display:block;font-size:13px;line-height:1.5;color:#8a6a4a;margin-top:4px;">Ketuk untuk membuka halaman pendaftaran ini</span>
            </a>
          </td>
        </tr>
      </table>
    @endforeach
  @endif

  {{-- ============================================================
       TOMBOL UTAMA
       ============================================================ --}}
  <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" class="tombol-utama"
         style="margin:22px 0 10px;">
    <tr>
      <td align="center" style="background:#FFB52E;border-radius:10px;">
        <a href="{{ $tautan }}"
           style="display:block;padding:17px 28px;font-size:16px;font-weight:bold;color:#4a2d00;text-decoration:none;text-align:center;">
          Buka Semua Pendaftaran Saya
        </a>
      </td>
    </tr>
  </table>

  <p style="margin:0 0 22px;font-size:13px;line-height:1.6;color:#777777;text-align:center;">
    Menampilkan seluruh pendaftaran dari email ini dalam satu halaman.
  </p>

  {{-- ============================================================
       YANG BISA DILAKUKAN
       ============================================================ --}}
  <p class="judul-kecil" style="margin:0 0 10px;font-size:12px;letter-spacing:.12em;text-transform:uppercase;color:#8a6a4a;font-weight:bold;">
    Di halaman pendaftaran Anda bisa
  </p>

  <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="margin:0 0 22px;">
    @foreach ([
        'Melihat kode unik dan total pembayaran yang harus ditransfer tepat sampai digit terakhir',
        'Membuka gambar QRIS untuk membayar',
        'Menandai bahwa Anda sudah membayar, agar panitia bisa memverifikasi',
    ] as $langkah)
      <tr>
        <td width="22" valign="top" style="padding:0 0 9px;font-size:16px;line-height:1.6;color:#1E7A4B;font-weight:bold;">&#10003;</td>
        <td class="teks-isi" style="padding:0 0 9px;font-size:15px;line-height:1.6;color:#333333;">{{ $langkah }}</td>
      </tr>
    @endforeach
  </table>

  {{-- ============================================================
       CATATAN
       ============================================================ --}}
  <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0"
         style="background:#FBF6EF;border-left:3px solid #FFB52E;border-radius:8px;">
    <tr>
      <td style="padding:14px 16px;font-size:13px;line-height:1.7;color:#6B4A2B;">
        Simpan email ini. Nomor pendaftaran dipakai untuk mengecek status kapan saja di halaman
        <strong>Histori Pendaftaran</strong>, cukup dengan nomor itu dan alamat email ini.
        <br><br>
        Tautan tombol berlaku <strong>{{ $berlakuHari }} hari</strong> dan bersifat pribadi — jangan
        dibagikan, karena di dalamnya ada data peserta. Meminta tautan baru otomatis menonaktifkan
        tautan lama.
      </td>
    </tr>
  </table>

  {{-- Alamat cadangan: sebagian klien email memutus atau menyembunyikan
       tautan pada tombol. --}}
  <p style="margin:20px 0 6px;font-size:13px;line-height:1.6;color:#777777;">
    Bila tombol di atas tidak bisa ditekan, salin alamat berikut ke peramban Anda:
  </p>
  <p class="tautan-panjang" style="margin:0;font-size:12px;line-height:1.6;word-break:break-all;">
    <a href="{{ $tautan }}" style="color:#8a4fbf;">{{ $tautan }}</a>
  </p>

@endsection
