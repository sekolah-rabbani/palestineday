{{--
|--------------------------------------------------------------------------
| PDF — daftar peserta / daftar tiket kolektif (lampiran email)
|--------------------------------------------------------------------------
| Dipakai Pld2026KolektifPdf untuk kedua jenis lampiran:
|
|   daftar()  — dikirim saat batch baru dibuat. Memuat rincian tagihan,
|               PETUNJUK BAYAR, dan gambar QRIS.
|   tiket()   — dikirim setelah pembayaran diverifikasi. Tiap baris diberi
|               tautan "Lihat Tiket" ke gambar tiket peserta itu.
|
| Ditulis dengan CSS sederhana yang dipahami dompdf: tanpa flex, tanpa grid,
| tanpa CSS variabel. Tabel + border biasa adalah yang paling aman.
|--------------------------------------------------------------------------
--}}
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<title>{{ $judul }} — {{ $ringkas['unit'] ?? '' }}</title>
<style>
  @page { margin: 10mm 12mm 10mm 12mm; }

  body {
    font-family: DejaVu Sans, Arial, Helvetica, sans-serif;
    font-size: 10px;
    color: #2b2b2b;
    line-height: 1.45;
  }

  /* ---- Kepala ---------------------------------------------------- */
  table.kepala { width: 100%; border-collapse: collapse; margin-bottom: 10px; }
  table.kepala td { vertical-align: middle; padding: 0; }
  table.kepala img { height: 42px; }
  .kepala-kanan { text-align: right; font-size: 9px; color: #6b6b6b; line-height: 1.5; }

  /* Pita tiga warna (merah-putih-hijau) seperti di halaman web. */
  table.pita { width: 100%; border-collapse: collapse; margin: 0 0 14px; }
  table.pita td { height: 4px; padding: 0; font-size: 0; line-height: 0; }

  h1 { font-size: 17px; margin: 0 0 2px; color: #4a2270; }
  .sub { font-size: 10px; color: #777777; margin: 0 0 12px; }

  /* ---- Kotak rincian --------------------------------------------- */
  table.kotak { width: 100%; border-collapse: collapse; margin-bottom: 11px; }
  table.kotak td { padding: 0; vertical-align: top; }

  .panel {
    border: 1px solid #E3D9EE;
    border-radius: 6px;
    padding: 10px 12px;
    background: #FBF8FE;
  }
  .panel-judul {
    font-size: 9px;
    text-transform: uppercase;
    letter-spacing: .08em;
    color: #7a5a96;
    font-weight: bold;
    margin: 0 0 7px;
  }
  table.rincian { width: 100%; border-collapse: collapse; }
  table.rincian td { padding: 2px 0; font-size: 10px; }
  table.rincian td.kanan { text-align: right; white-space: nowrap; }
  table.rincian tr.total td {
    border-top: 1px solid #D9CBE8;
    padding-top: 6px;
    font-weight: bold;
    font-size: 12px;
    color: #4a2270;
  }
  .kode-bayar {
    font-family: DejaVu Sans Mono, Consolas, monospace;
    font-weight: bold;
    color: #4a2270;
  }

  /* ---- Tabel data ------------------------------------------------ */
  table.data { width: 100%; border-collapse: collapse; margin-bottom: 6px; }
  table.data th {
    background: #F1EBF8;
    color: #3d1f5e;
    font-size: 9px;
    text-align: left;
    padding: 5px 7px;
    border: 1px solid #D9CBE8;
  }
  table.data td {
    padding: 3px 7px;
    border: 1px solid #E5DCEE;
    font-size: 9.5px;
  }
  table.data tr:nth-child(even) td { background: #FCFAFE; }
  .mono { font-family: DejaVu Sans Mono, Consolas, monospace; font-size: 8.5px; }
  .tengah { text-align: center; }

  /* Tautan: dompdf mempertahankan href-nya sebagai tautan yang bisa diklik
     di pembaca PDF. Warnanya dibuat tegas supaya terbaca sebagai tautan. */
  a.tiket {
    color: #5c2f8f;
    font-weight: bold;
    text-decoration: underline;
    font-size: 9.5px;
  }

  /* Alamat halaman tiket kolektif: ditulis utuh supaya bisa disalin walau
     dibaca dari cetakan kertas. */
  a.tautan-panjang {
    color: #5c2f8f;
    font-weight: bold;
    text-decoration: underline;
    font-size: 9.5px;
    word-break: break-all;
  }

  /* ---- Petunjuk bayar -------------------------------------------- */
  /* TIDAK memakai page-break-inside:avoid di sini. Kalau seluruh blok
     petunjuk dijadikan satu kesatuan, ia terdorong utuh ke halaman
     berikutnya dan halaman pertama menyisakan setengah kosong. Yang dijaga
     utuh hanya tabel QRIS + tanda tangan di bawahnya. */
  .petunjuk { margin-top: 12px; }
  ol.langkah { margin: 0; padding-left: 16px; }
  ol.langkah li { margin-bottom: 3px; font-size: 9px; line-height: 1.45; }
  .peringatan {
    margin-top: 7px;
    padding: 6px 9px;
    background: #FFF7E6;
    border-left: 3px solid #E8A33D;
    font-size: 8.8px;
    line-height: 1.45;
  }

  /* ---- QRIS ------------------------------------------------------- */
  table.qris { width: 100%; border-collapse: collapse; margin-top: 8px; page-break-inside: avoid; }
  table.qris td { vertical-align: top; }
  .qris-bingkai {
    border: 1px solid #E3D9EE;
    border-radius: 6px;
    padding: 5px;
    text-align: center;
    background: #ffffff;
  }
  .qris-bingkai img { width: 76px; }
  .qris-ket { font-size: 7.8px; color: #777777; margin-top: 2px; line-height: 1.3; }

  /* ---- Kaki ------------------------------------------------------- */
  .kaki {
    margin-top: 3px;
    padding-top: 3px;
    border-top: 1px solid #EDE6F5;
    font-size: 7.6px;
    color: #888888;
    line-height: 1.35;
  }

  /* ---- Blok tanda tangan ------------------------------------------ */
  /* Diletakkan di kanan, di bawah isi. page-break-inside:avoid menjaga
     tanda tangan tidak terbelah antar-halaman. */
  table.ttd { width: 100%; border-collapse: collapse; margin-top: 14px; page-break-inside: avoid; }
  table.ttd td { vertical-align: top; }
  .ttd-kolom { width: 62mm; text-align: center; }
  .ttd-tempat { font-size: 10px; color: #333333; margin: 0 0 2px; }
  .ttd-gambar { height: 19mm; margin: 1px 0 0; }
  .ttd-gambar img { height: 19mm; width: auto; }
  .ttd-nama {
    font-size: 10.5px;
    font-weight: bold;
    color: #222222;
    margin: 0;
    border-top: 1px solid #BBBBBB;
    padding-top: 3px;
  }
  .ttd-jabatan { font-size: 9px; color: #555555; margin: 1px 0 0; }
</style>
</head>
<body>

{{-- ============================================================
     KEPALA — logo acara
     ============================================================ --}}
<table class="kepala">
  <tr>
    <td style="width:52%">
      @if (!empty($logo))
        <img src="{{ $logo }}" alt="Palestine Day 2026">
      @else
        <strong style="font-size:14px;color:#4a2270">Palestine Day 2026</strong>
      @endif
    </td>
    <td class="kepala-kanan" style="width:48%">
      Rekor MURI Macrame Bernuansa Palestina<br>
      {{ date('d/m/Y') }}
    </td>
  </tr>
</table>

<table class="pita">
  <tr>
    <td style="width:34%;background:#D64545"></td>
    <td style="width:33%;background:#FFFFFF;border-top:1px solid #E5E5E5;border-bottom:1px solid #E5E5E5"></td>
    <td style="width:33%;background:#1E7A4B"></td>
  </tr>
</table>

<h1>{{ $judul }}</h1>
<p class="sub">{{ $ringkas['unit'] ?? '' }}{{ !empty($ringkas['kota']) ? ' — ' . $ringkas['kota'] : '' }}</p>

@php
  /* Dipakai dua tempat: blok tanda tangan di PDF pendaftaran (menempel pada
     QRIS) dan di PDF daftar tiket (menempel pada instruksi unduh). Karena
     itu dihitung di sini, sekali, bukan di dalam masing-masing blok. */
  $bulan = [
    1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
    5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
    9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
  ];

  // Tanggal pendaftaran batch; kalau kosong (data lama) dipakai hari ini.
  $tanggal = !empty($ringkas['tanggal'])
    ? \Illuminate\Support\Carbon::parse($ringkas['tanggal'])
    : \Illuminate\Support\Carbon::now();

  $tempatTanggal = trim((string) ($ringkas['kota'] ?? '')) . ', '
    . $tanggal->day . ' ' . ($bulan[(int) $tanggal->month] ?? '') . ' ' . $tanggal->year;
@endphp

{{-- ============================================================
     RINCIAN TAGIHAN
     ============================================================ --}}
<table class="kotak">
  <tr>
    <td style="width:58%;padding-right:8px">
      <div class="panel">
        {{-- Judul panel mengikuti keadaan: pada PDF tiket (sudah lunas),
             "Rincian Tagihan" terbaca janggal — yang ditagihkan sudah dibayar.
             Angkanya tetap ditampilkan karena menjadi rujukan pencocokan. --}}
        <p class="panel-judul">{{ $adaTiket ? 'Rincian Pembayaran' : 'Rincian Tagihan' }}</p>
        <table class="rincian">
          <tr>
            <td>Kode bayar</td>
            <td class="kanan kode-bayar">{{ $ringkas['kode_bayar'] ?? '-' }}</td>
          </tr>
          <tr>
            <td>Unit</td>
            <td class="kanan"><strong>{{ $ringkas['unit'] ?? '-' }}</strong></td>
          </tr>
          <tr>
            <td>Jumlah peserta</td>
            <td class="kanan">{{ count($peserta) }} orang</td>
          </tr>
          @php
            $totalTagihan = (float) ($ringkas['total'] ?? 0);
            $kodeUnik = (int) ($ringkas['kode_unik'] ?? 0);
            $biaya = max(0.0, $totalTagihan - $kodeUnik);
          @endphp
          <tr>
            <td>Biaya pendaftaran</td>
            <td class="kanan">Rp {{ number_format($biaya, 0, ',', '.') }}</td>
          </tr>
          <tr>
            <td>Kode unik</td>
            <td class="kanan">Rp {{ number_format($kodeUnik, 0, ',', '.') }}</td>
          </tr>
          <tr class="total">
            <td>{{ $adaTiket ? 'Total dibayar' : 'Total yang harus dibayar' }}</td>
            <td class="kanan">Rp {{ number_format($totalTagihan, 0, ',', '.') }}</td>
          </tr>
        </table>
      </div>
    </td>
    <td style="width:42%">
      <div class="panel">
        <p class="panel-judul">Status</p>
        <table class="rincian">
          <tr>
            <td>Pembayaran</td>
            <td class="kanan">
              <strong>{{ $adaTiket ? 'Terverifikasi' : 'Belum dibayar' }}</strong>
            </td>
          </tr>
          <tr>
            <td>Email unit</td>
            <td class="kanan" style="word-break:break-all">{{ $ringkas['email'] ?? '-' }}</td>
          </tr>
          @if (!empty($ringkas['no_hp']))
            <tr>
              <td>No. HP</td>
              <td class="kanan">{{ $ringkas['no_hp'] }}</td>
            </tr>
          @endif
        </table>
      </div>
    </td>
  </tr>
</table>

{{-- ============================================================
     DAFTAR PESERTA
     ============================================================ --}}
<p class="panel-judul" style="margin-bottom:6px">
  {{ $adaTiket ? 'Daftar Tiket' : 'Daftar Peserta' }} ({{ count($peserta) }})
</p>

<table class="data">
  <thead>
    <tr>
      <th style="width:6%">No</th>
      <th style="width:30%">No Pendaftaran</th>
      <th style="width:18%">Bagian</th>
      <th style="width:32%">Nama</th>
      @if ($adaTiket)
        <th style="width:14%" class="tengah">Tiket</th>
      @endif
    </tr>
  </thead>
  <tbody>
    @foreach ($peserta as $i => $p)
      <tr>
        <td class="tengah">{{ $i + 1 }}</td>
        <td class="mono">{{ $p['id_pendaftaran'] ?? '-' }}</td>
        <td>{{ $p['bagian'] ?? '' ?: '-' }}</td>
        <td>{{ $p['nama'] ?? '-' }}</td>
        @if ($adaTiket)
          <td class="tengah">
            @if (!empty($p['tautan_tiket']))
              {{-- "Lihat" saja, bukan "Lihat Tiket": kolomnya sempit dan
                   tautan panjang membuat baris tabel membengkak. Judul
                   kolomnya sudah menjelaskan bahwa ini tautan tiket. --}}
              <a class="tiket" href="{{ $p['tautan_tiket'] }}">Lihat</a>
            @else
              -
            @endif
          </td>
        @endif
      </tr>
    @endforeach
  </tbody>
</table>

@if ($adaTiket)
  {{-- ============================================================
       CARA MELIHAT & MENGUNDUH TIKET
       ============================================================
       Bagian ini khusus PDF DAFTAR TIKET. Sebelumnya hanya ada satu
       kalimat kecil yang menyebut "halaman tiket kolektif" tanpa
       tautan — unit tidak tahu harus membuka apa, dan tidak punya
       alamatnya. Di sini tautannya ditulis utuh DAN bisa diklik.
       ============================================================ --}}
  <div class="petunjuk">
    <p class="panel-judul" style="margin-bottom:6px">Cara Melihat &amp; Mengunduh Tiket</p>

    {{-- Instruksi di kiri, tanda tangan di kanan — SATU baris.
         Kalau ditumpuk, total tingginya melewati satu halaman A4 dan tanda
         tangan terdorong sendirian ke halaman berikutnya. --}}
    <table style="width:100%;border-collapse:collapse;">
      <tr>
        <td style="width:56%;vertical-align:top;padding-right:10px">
          <ol class="langkah" style="margin:0;padding-left:15px">
            <li>
              Setiap baris pada tabel di atas punya tautan
              <strong>"Lihat"</strong> pada kolom Tiket — klik untuk membuka gambar
              tiket peserta tersebut. Tiket bisa disimpan dengan klik kanan
              &rarr; Simpan gambar.
            </li>
            <li>
              Untuk mengunduh <strong>seluruh tiket sekaligus</strong> (satu berkas ZIP),
              buka halaman tiket kolektif:
              <br>
              <a class="tautan-panjang" href="{{ $tautanKolektif }}">{{ $tautanKolektif }}</a>
            </li>
            <li>
              Masukkan <strong>email unit</strong> pada kotak Status di atas
              (<strong>{{ $ringkas['email'] ?? '-' }}</strong>), lalu tekan
              <em>Kirim Kode Akses</em>. Kode 6 digit dikirim ke email tersebut.
            </li>
            <li>
              Masukkan kode itu. Halaman tiket unit terbuka dan menampilkan seluruh
              peserta beserta tombol unduh per tiket — juga tombol
              <strong>Unduh Semua (ZIP)</strong>.
            </li>
          </ol>

          <div class="peringatan">
            <strong>Perhatian:</strong> kode akses berlaku {{ \App\Services\Pld2026KolektifOtp::MASA_BERLAKU_MENIT }} menit
            dan hanya bisa dikirim {{ \App\Services\Pld2026KolektifOtp::MAKS_KIRIM }} kali per
            {{ \App\Services\Pld2026KolektifOtp::JENDELA_KIRIM_MENIT }} menit. Bila kode tidak
            diterima, periksa folder spam atau hubungi panitia dengan menyebutkan kode bayar
            <span class="kode-bayar">{{ $ringkas['kode_bayar'] ?? '-' }}</span>.
          </div>
        </td>
        <td style="width:44%;vertical-align:top">
          <div style="text-align:center;width:62mm;margin-left:auto">
            <p class="ttd-tempat">{{ $tempatTanggal }}</p>
            <div class="ttd-gambar">
              @if (!empty($ttd))
                <img src="{{ $ttd }}" alt="Tanda tangan Ketua Palestine Day 2026">
              @endif
            </div>
            <p class="ttd-nama">Tri Apriliyani, S.Pd</p>
            <p class="ttd-jabatan">Ketua Palestine Day 2026/2027</p>
          </div>
        </td>
      </tr>
    </table>
  </div>
@endif

{{-- ============================================================
     PETUNJUK BAYAR + QRIS  (hanya pada email pendaftaran)
     ============================================================ --}}
@if (!empty($petunjukBayar))
  <div class="petunjuk">
    <p class="panel-judul" style="margin-bottom:6px">Cara Pembayaran</p>

    <ol class="langkah">
      <li>
        Bayar <strong>satu kali</strong> untuk seluruh unit sebesar
        <strong>Rp {{ number_format($totalTagihan, 0, ',', '.') }}</strong>
        — jumlah ini sudah termasuk kode unik
        <strong>Rp {{ number_format($kodeUnik, 0, ',', '.') }}</strong>.
      </li>
      <li>
        Scan QRIS di bawah, atau transfer ke rekening panitia. Nominal harus
        <strong>persis</strong> sampai digit terakhir — kode unik itulah yang
        dipakai panitia mencocokkan pembayaran unit Anda.
      </li>
      <li>
        Cantumkan kode bayar <span class="kode-bayar">{{ $ringkas['kode_bayar'] ?? '-' }}</span>
        pada berita/keterangan transfer bila tersedia.
      </li>
      <li>
        Setelah membayar, hubungi panitia dengan menyebutkan kode bayar tersebut
        agar pembayaran diverifikasi. Setelah diverifikasi, tiket seluruh peserta
        bisa diunduh di halaman tiket kolektif menggunakan email unit ini.
      </li>
    </ol>

    <div class="peringatan">
      <strong>Perhatian:</strong> pembayaran yang nominalnya tidak sesuai — termasuk
      kurang dari total di atas — tidak bisa diverifikasi otomatis dan harus
      dikonfirmasi ulang ke panitia. Simpan bukti transfer sampai tiket diterima.
    </div>

    @php
      /* $tempatTanggal sudah dihitung di atas (lihat @php setelah judul). */
    @endphp

    {{-- QRIS dan tanda tangan BERDAMPINGAN, bukan bertumpuk.
         Kalau ditumpuk, keduanya tidak muat di halaman pertama dan tanda
         tangan terdorong ke halaman kosong tersendiri — berkasnya jadi dua
         halaman padahal isinya satu. --}}
    <table class="qris">
      <tr>
        <td style="width:26%;vertical-align:middle">
          @if (!empty($qris))
            <div class="qris-bingkai">
              <img src="{{ $qris }}" alt="QRIS Palestine Day 2026">
            </div>
          @endif
        </td>
        <td style="width:34%;padding-left:10px;vertical-align:middle">
          <p class="panel-judul" style="margin-bottom:4px">QRIS</p>
          <p style="font-size:8.8px;line-height:1.45;margin:0">
            Pindai kode di samping dengan aplikasi bank atau e-wallet yang
            mendukung QRIS. Periksa nama penerima sebelum menyelesaikan
            pembayaran. Nominal diisi manual sesuai total di atas — kode QR
            ini tidak menyimpan nominal.
          </p>
        </td>
        <td style="width:40%;vertical-align:middle">
          <div style="text-align:center;width:58mm;margin-left:auto">
            <p class="ttd-tempat">{{ $tempatTanggal }}</p>
            <div class="ttd-gambar">
              @if (!empty($ttd))
                <img src="{{ $ttd }}" alt="Tanda tangan Ketua Palestine Day 2026">
              @endif
            </div>
            <p class="ttd-nama">Tri Apriliyani, S.Pd</p>
            <p class="ttd-jabatan">Ketua Palestine Day 2026/2027</p>
          </div>
        </td>
      </tr>
    </table>
  </div>
@endif

{{-- ============================================================
     KAKI
     ============================================================ --}}
<div class="kaki">
  Berkas ini dibuat otomatis oleh sistem Palestine Day 2026.
  Pertanyaan: hubungi panitia dan sebutkan kode bayar {{ $ringkas['kode_bayar'] ?? '-' }}.
</div>

</body>
</html>
