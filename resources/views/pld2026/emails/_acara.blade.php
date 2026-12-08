{{--
|--------------------------------------------------------------------------
| Blok rincian acara (hari-H) — dipakai email 4 dan email 5
|--------------------------------------------------------------------------
| Datanya dari pengaturan `hari_h`, sebuah array:
|   tanggal, jam, lokasi, dibawa[], catatan
|
| Seluruhnya boleh kosong. Bila kosong SEMUA, partial ini tidak menghasilkan
| apa pun — bukan menampilkan kotak berisi baris-baris menggantung. Panitia
| memang belum mengisi tanggalnya, dan email yang menyebut "Tanggal: —" lebih
| buruk daripada tidak menyebut tanggal sama sekali.
|
| Yang kosong di tengah-tengah (misalnya tanggal ada tapi jam belum) tetap
| ditampilkan barisnya yang terisi saja, agar tidak ada label tanpa isi.
|--------------------------------------------------------------------------
--}}
@php
  $hariH = (array) ($hariH ?? []);

  $tanggalAcara = trim((string) ($hariH['tanggal'] ?? ''));
  $jamAcara     = trim((string) ($hariH['jam'] ?? ''));
  $lokasiAcara  = trim((string) ($hariH['lokasi'] ?? ''));
  $catatanAcara = trim((string) ($hariH['catatan'] ?? ''));
  $dibawaAcara  = array_filter(array_map('trim', (array) ($hariH['dibawa'] ?? [])));

  $adaIsi = ($tanggalAcara !== '' || $jamAcara !== '' || $lokasiAcara !== ''
      || $catatanAcara !== '' || !empty($dibawaAcara));
@endphp

@if ($adaIsi)
  <p class="judul-kecil" style="margin:0 0 10px;font-size:12px;letter-spacing:.12em;text-transform:uppercase;color:#8a6a4a;font-weight:bold;">
    Rincian Acara
  </p>

  <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0"
         style="margin:0 0 22px;background:#FBF6EF;border:1px solid #EAD9C8;border-radius:10px;">
    <tr>
      <td style="padding:16px;">

        @if ($tanggalAcara !== '')
          <p style="margin:0 0 8px;font-size:14px;line-height:1.7;color:#333333;">
            <span style="color:#8a6a4a;">Tanggal:</span> <strong>{{ $tanggalAcara }}</strong>
            @if ($jamAcara !== '') pukul <strong>{{ $jamAcara }}</strong> @endif
          </p>
        @elseif ($jamAcara !== '')
          <p style="margin:0 0 8px;font-size:14px;line-height:1.7;color:#333333;">
            <span style="color:#8a6a4a;">Waktu:</span> <strong>{{ $jamAcara }}</strong>
          </p>
        @endif

        @if ($lokasiAcara !== '')
          <p style="margin:0 0 8px;font-size:14px;line-height:1.7;color:#333333;">
            <span style="color:#8a6a4a;">Lokasi:</span> <strong>{{ $lokasiAcara }}</strong>
          </p>
        @endif

        @if (!empty($dibawaAcara))
          <p style="margin:0 0 4px;font-size:14px;line-height:1.7;color:#8a6a4a;">Yang perlu dibawa:</p>
          <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="margin:0 0 8px;">
            @foreach ($dibawaAcara as $barang)
              <tr>
                <td width="18" valign="top" style="font-size:14px;line-height:1.7;color:#1E7A4B;font-weight:bold;">&bull;</td>
                <td style="font-size:14px;line-height:1.7;color:#333333;">{{ $barang }}</td>
              </tr>
            @endforeach
          </table>
        @endif

        @if ($catatanAcara !== '')
          <p style="margin:0;font-size:13px;line-height:1.7;color:#6B4A2B;">
            {{ $catatanAcara }}
          </p>
        @endif

      </td>
    </tr>
  </table>
@endif
