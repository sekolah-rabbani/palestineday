{{--
|--------------------------------------------------------------------------
| Kerangka email — Palestine Day 2026
|--------------------------------------------------------------------------
| Semua email modul ini memakai kerangka ini supaya kepala, kaki, dan
| penyesuaian layar sempit hanya ada di satu tempat. Sebelumnya rangka ini
| disalin utuh di tiap berkas email; menambah satu kalimat di kaki berarti
| mengubahnya di semua berkas.
|
| Ditulis dengan tabel + style inline, bukan CSS eksternal: klien email
| (Gmail, Outlook) membuang <style> di <head> dan kelas CSS. Palet disamakan
| dengan halaman web supaya terasa satu keluarga.
|
| Tata letak:
|   - Semua gaya dasar INLINE (dipahami semua klien, termasuk Outlook desktop
|     yang mesin render-nya tertinggal 20 tahun).
|   - <style> di <head> hanya berisi PENYESUAIAN layar sempit. Klien yang
|     membuangnya tetap mendapat versi yang benar, hanya kurang lega di HP.
|   - Satu kolom, lebar mengalir (width:100% + max-width), tanpa kolom
|     bersebelahan — kolom bersebelahan selalu berakhir sempit di HP.
|
| Kenyamanan di HP yang dijaga di sini:
|   - Ukuran teks isi 16px (di bawah itu iOS Safari ikut memperbesar sendiri
|     dan tata letaknya berantakan).
|   - Semua yang bisa ditekan setinggi >= 48px.
|   - padding 24px diturunkan jadi 16px di layar sempit supaya baris tidak
|     terlalu panjang.
|   - -webkit-text-size-adjust:100% mencegah iOS memperbesar teks otomatis.
|
| Section yang harus diisi tiap email:
|   @section('judul')    — isi <title>
|   @section('pratinjau')— teks yang muncul di daftar kotak masuk
|   @section('isi')      — badan email
|   @section('kaki')     — opsional, satu paragraf tambahan sebelum kaki baku
|
| Variabel yang SELALU disediakan pemanggil (lihat Pld2026Email::kirim()):
|   $nomorPanitia — nomor WhatsApp panitia, sudah dalam bentuk enak dibaca
|   $waPanitia    — nomor yang sama dalam bentuk 62... untuk tautan wa.me
|--------------------------------------------------------------------------
--}}
<!DOCTYPE html>
<html lang="id" xmlns:v="urn:schemas-microsoft-com:vml" xmlns:o="urn:schemas-microsoft-com:office:office">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
{{-- Jangan biarkan iOS Mail mengubah ukuran teks sendiri. --}}
<meta name="x-apple-disable-message-reformatting">
{{-- Nyatakan mode terang saja: palet ini dipilih untuk latar putih, dan
     inversi otomatis di mode gelap membuat kontrasnya justru rusak. --}}
<meta name="color-scheme" content="light">
<meta name="supported-color-schemes" content="light">
<title>@yield('judul', 'Palestine Day 2026')</title>

<style>
  /* Hanya penyesuaian layar sempit. Gaya dasar ada inline di bawah. */
  @media only screen and (max-width:600px) {
    .bungkus     { padding:16px 12px !important; }
    .sel-isi     { padding:22px 18px !important; }
    .sel-kaki    { padding:16px 18px !important; }
    .teks-isi    { font-size:16px !important; line-height:1.65 !important; }
    .judul-kecil { font-size:16px !important; }
    .nomor-id    { font-size:15px !important; }
    .tombol-utama a { padding:18px 20px !important; font-size:17px !important; }
    .tautan-panjang { font-size:12px !important; }
    .gambar-tiket { width:100% !important; height:auto !important; }
  }
</style>
</head>
<body style="margin:0;padding:0;width:100%;background:#FBF6EF;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,'Helvetica Neue',Arial,sans-serif;color:#111111;-webkit-text-size-adjust:100%;-ms-text-size-adjust:100%;">

{{-- Teks pratinjau: yang muncul di daftar kotak masuk sebelah subjek. --
     Disembunyikan dari badan email, tapi dibaca klien sebagai ringkasan. --}}
<div style="display:none;font-size:1px;color:#FBF6EF;line-height:1px;max-height:0;max-width:0;opacity:0;overflow:hidden;">
  @yield('pratinjau')&#8199;&#65279;&#8199;&#65279;&#8199;&#65279;&#8199;&#65279;&#8199;&#65279;
</div>

<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="background:#FBF6EF;">
  <tr>
    <td align="center" class="bungkus" style="padding:24px 12px;">

      {{-- Lebar mengalir: 100% sampai 520px, lalu berhenti. --}}
      <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0"
             style="width:100%;max-width:520px;background:#ffffff;border-radius:14px;overflow:hidden;">

        {{-- Kepala --}}
        <tr>
          <td style="background:#5c2f8f;padding:22px 24px;">
            <div style="font-size:11px;letter-spacing:.16em;text-transform:uppercase;color:#f3a6ff;font-weight:bold;">Palestine Day</div>
            <div style="font-size:24px;font-weight:bold;color:#ffffff;margin-top:2px;line-height:1.2;">2026</div>
            <div style="font-size:13px;color:#e8d5ff;margin-top:6px;line-height:1.5;">Rekor MURI Macrame Bernuansa Palestina</div>
          </td>
        </tr>

        {{-- Pita warna: pemisah tipis, bukan hiasan yang merepotkan klien email. --}}
        <tr>
          <td style="font-size:0;line-height:0;background:#5c2f8f;">
            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
              <tr>
                <td width="34%" height="4" style="background:#FFB52E;font-size:0;line-height:0;">&nbsp;</td>
                <td width="33%" height="4" style="background:#ffffff;font-size:0;line-height:0;">&nbsp;</td>
                <td width="33%" height="4" style="background:#1E7A4B;font-size:0;line-height:0;">&nbsp;</td>
              </tr>
            </table>
          </td>
        </tr>

        {{-- Isi --}}
        <tr>
          <td class="sel-isi" style="padding:26px 24px;">
            @yield('isi')
          </td>
        </tr>

        {{-- Kaki --}}
        <tr>
          <td class="sel-kaki" style="padding:18px 24px;background:#FBF6EF;border-top:1px solid #F3E9DC;">
            @yield('kaki')

            <p style="margin:0 0 8px;font-size:12px;line-height:1.7;color:#777777;">
              Email ini dikirim otomatis. Bila Anda tidak merasa mendaftar Palestine Day 2026, abaikan saja pesan ini.
            </p>
            <p style="margin:0;font-size:12px;line-height:1.7;color:#777777;">
              Kendala? Hubungi panitia di
              <a href="https://wa.me/{{ $waPanitia }}" style="color:#8a4fbf;font-weight:bold;">WhatsApp{{ $nomorPanitia ? ' ' . $nomorPanitia : '' }}</a>
              — sebutkan nomor pendaftaran Anda.
            </p>
          </td>
        </tr>

      </table>

    </td>
  </tr>
</table>

</body>
</html>
