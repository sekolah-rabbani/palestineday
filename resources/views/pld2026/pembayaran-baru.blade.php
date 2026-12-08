@extends('pld2026.layout-baru')

@section('judul', 'Pendaftaran ' . $pendaftaran->id_pendaftaran . ' — Palestine Day 2026')
@section('subjudul', 'Status Pendaftaran')

@php
  // ---------- Angka pembukuan (tetap dari database, tidak dihitung ulang) ----------
  $angka     = $pendaftaran->angka_pembayaran;
  $total     = $angka['total'];
  $tanpaKode = $angka['tanpa_kode'];
  $kode      = $pendaftaran->kode_unik_format;
  $rupiah    = fn ($n) => 'Rp ' . number_format((float) $n, 0, ',', '.');
  $rupiahAngka = fn ($n) => number_format((float) $n, 0, ',', '.');

  $status = $pendaftaran->status_bayar;

  $belumBayar    = $status === 'menunggu_pembayaran';
  $diperiksa     = $status === 'menunggu_verifikasi';
  $terverifikasi = $status === 'terverifikasi';
  $bermasalah    = in_array($status, ['ditolak', 'dibatalkan'], true);
  $sudahBayar    = $diperiksa || $terverifikasi;

  // ---------- Hero per status ----------
  $hero = [
    'menunggu_pembayaran' => [
      'tanda' => 'Menunggu Pembayaran',
      'judul' => 'Selesaikan Pembayaran',
      'ket'   => 'Satu langkah lagi sebelum tiket Anda terbit.',
    ],
    'menunggu_verifikasi' => [
      'tanda' => 'Sedang Diperiksa',
      'judul' => 'Konfirmasi Diterima',
      'ket'   => 'Kami yang bekerja sekarang. Anda tidak perlu melakukan apa pun.',
    ],
    'terverifikasi' => [
      'tanda' => 'Terverifikasi',
      'judul' => 'Pendaftaran Selesai',
      'ket'   => 'Tunjukkan tiket di bawah saat registrasi ulang di lokasi.',
    ],
    'ditolak' => [
      'tanda' => 'Perlu Ditindaklanjuti',
      'judul' => 'Pembayaran Belum Cocok',
      'ket'   => 'Ada selisih antara pembayaran dan tagihan. Hubungi panitia.',
    ],
    'dibatalkan' => [
      'tanda' => 'Dibatalkan',
      'judul' => 'Pendaftaran Ditutup',
      'ket'   => 'Pendaftaran ini tidak lagi diproses. Hubungi panitia bila keliru.',
    ],
  ][$status] ?? [
    'tanda' => 'Status Pendaftaran',
    'judul' => 'Pendaftaran Berhasil',
    'ket'   => 'Simpan halaman ini untuk memeriksa status kapan saja.',
  ];

  if ($belumBayar && !$angka['pas']) {
    $hero['ket'] = 'Ada ketidakcocokan pada rincian biaya. Hubungi panitia sebelum transfer.';
  }

  // ---------- Progress langkah ----------
  $langkah = [];
  if (!$bermasalah) {
    $langkah[] = ['nama' => 'Daftar',        'keadaan' => 'selesai'];
    $langkah[] = ['nama' => 'Bayar',         'keadaan' => $belumBayar ? 'kini' : 'selesai'];
    $langkah[] = ['nama' => 'Terverifikasi', 'keadaan' => $terverifikasi ? 'selesai' : ($diperiksa ? 'kini' : '')];
  }

  // ---------- Info hari-H (semua opsional) ----------
  $hariH        = $hariH ?? \App\Services\Pld2026Pengaturan::ambil('hari_h', []);
  $hariHTanggal = $hariH['tanggal'] ?? null;
  $hariHJam     = $hariH['jam'] ?? null;
  $hariHLokasi  = $hariH['lokasi'] ?? null;
  $hariHDibawa  = array_filter((array) ($hariH['dibawa'] ?? []));
  $hariHCatatan = $hariH['catatan'] ?? null;
  $hariHAdaIsi  = filled($hariHTanggal) || filled($hariHJam) || filled($hariHLokasi) || $hariHDibawa || filled($hariHCatatan);

  $waTautan = fn (string $teks) => 'https://wa.me/' . $waPanitia . '?text=' . rawurlencode($teks);
@endphp

@push('kepala')
<style>
  /* ============================================================
     Sistem warna per status — dipakai di pill, hero, dan aksen

     Palet statis sengaja dipasang di :root, bukan di .pld-page.

     Alasannya: sticky bar, modal kendala, barcode penuh, dan toast semuanya
     position:fixed dan diletakkan sebagai SAUDARA .pld-page — bukan anaknya —
     supaya tidak terkurung oleh lebar kolom. Karena itu mereka tidak mewarisi
     apa pun yang didefinisikan di .pld-page. Akibatnya var(--c-emerald),
     var(--ink), dan var(--ink-soft) di sana tidak sah; pada background,
     deklarasi yang tidak sah jatuh ke nilai awal, yaitu transparan. Di atas
     kartu putih itu terbaca sebagai putih — jadi tombol baru berwarna saat
     disentuh, sebab :hover memakai warna literal (#1eb955), bukan variabel.
     Itulah gejala "tombol putih sampai di-hover".

     Nama variabel di :root tidak bertabrakan dengan layout: layout memakai
     --accent, --fiber-*, --purple-*, --hijau, --merah, dan seterusnya.
     ============================================================ */
  :root {
    /* Palet retro-pop dari DESIGN_PLD2026, dipetakan ke kelima status.

       Tiap status membawa EMPAT nada, bukan tiga, dan pemisahan itu
       disengaja. Sebelumnya satu --c dipakai untuk dua peran sekaligus:
       warna latar titik/kancing yang solid, DAN warna teks di atas --c-bg.
       Begitu --c memakai warna cerah dari palet baru, kedua peran itu
       bertabrakan — kuning #FFDD39 sebagai teks di atas krem hanya
       mencapai 1,6:1, sedangkan putih di atas kuning itu juga tidak
       terbaca.

       Jadi: --c tetap warna cerah (titik, garis tepi, isian solid),
       --c-teks nada gelap dari rumpun yang sama untuk semua teks.
       Setiap --c-teks di bawah ≥ 7:1 di atas --c-bg-nya SEKALIGUS di
       atas putih, karena teks itu muncul di kedua latar. */
    --c-amber:   #FFDD39; --c-amber-bg:   #FFFAE0; --c-amber-bd:   #F0E4A0; --c-amber-teks:   #6B4E00;
    --c-sky:     #11ADF0; --c-sky-bg:     #EBF8FE; --c-sky-bd:     #C2E7FA; --c-sky-teks:     #0B5A7D;
    --c-emerald: #9DD91A; --c-emerald-bg: #F4FBE6; --c-emerald-bd: #D6EEAA; --c-emerald-teks: #3E5C06;
    --c-rose:    #E35555; --c-rose-bg:    #FFF1EF; --c-rose-bd:    #F7CFCA; --c-rose-teks:    #8E2626;
    --c-slate:   #A29A83; --c-slate-bg:   #F5F4EC; --c-slate-bd:   #DED9C6; --c-slate-teks:   #575341;
    --ink:       #2E2B21; --ink-soft: #6E6A58; --ink-faint: #8F8871;
    --line:      #EFEEDA; --card: #ffffff;

    /* Lebar kolom aplikasi. Harus sama dengan .main-container di layout.
       Elemen position:fixed mengukur dirinya terhadap jendela, bukan terhadap
       kolom induknya, jadi tanpa angka ini sticky bar dan modal melebar
       mengikuti lebar jendela lalu keluar dari kartu. */
    --lebar-kolom: 480px;

    /* Tinggi bilah sticky, dipakai untuk menyisakan ruang di bawah footer
       supaya footer tidak tertutup bilahnya. Angka ini ditaksir dari isi bilah
       (padding atas 24 + pil kendala ~31 + sela 4 + tombol ~45 + padding bawah
       16) dan sengaja dilebihkan sedikit: kalau taksirannya meleset, yang
       terjadi adalah celah kosong tipis — bukan konten yang tertutup.
       Perbarui bila isi bilah berubah. */
    --tinggi-sticky: 122px;
  }

  .pld-page {
    max-width: 680px;
    margin: 0 auto;
    padding: 16px 16px 96px;
    color: var(--ink);
    font-family: inherit;
  }

  /* Warna aktif per status.
     Selektor atributnya sengaja tanpa .pld-page: elemen position:fixed yang
     berada di luar .pld-page membawa data-status yang sama supaya medan di
     dalam modal ikut mendapat --c (cincin fokusnya memakai var(--c)). */
  [data-status="menunggu_pembayaran"] { --c: var(--c-amber);   --c-bg: var(--c-amber-bg);   --c-bd: var(--c-amber-bd);   --c-teks: var(--c-amber-teks); }
  [data-status="menunggu_verifikasi"] { --c: var(--c-sky);     --c-bg: var(--c-sky-bg);     --c-bd: var(--c-sky-bd);     --c-teks: var(--c-sky-teks); }
  [data-status="terverifikasi"]       { --c: var(--c-emerald); --c-bg: var(--c-emerald-bg); --c-bd: var(--c-emerald-bd); --c-teks: var(--c-emerald-teks); }
  [data-status="ditolak"]             { --c: var(--c-rose);    --c-bg: var(--c-rose-bg);    --c-bd: var(--c-rose-bd);    --c-teks: var(--c-rose-teks); }
  [data-status="dibatalkan"]          { --c: var(--c-slate);   --c-bg: var(--c-slate-bg);   --c-bd: var(--c-slate-bd);   --c-teks: var(--c-slate-teks); }

  /* ============================================================
     Header + pill status
     ============================================================ */
  .pld-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    margin-bottom: 20px;
  }
  .pld-back {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    font-size: .8rem;
    font-weight: 600;
    color: var(--ink-soft);
    text-decoration: none;
    padding: 6px 10px;
    border-radius: 999px;
    border: 1px solid var(--line);
    background: #fff;
    transition: background .15s ease;
  }
  .pld-back:hover { background: var(--c-bg); }

  .pld-pill {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    font-size: .72rem;
    font-weight: 700;
    letter-spacing: .02em;
    padding: 6px 12px;
    border-radius: 999px;
    background: var(--c-bg);
    color: var(--c-teks);
    border: 1px solid var(--c-bd);
  }
  .pld-pill::before {
    content: "";
    width: 7px; height: 7px;
    border-radius: 50%;
    background: var(--c);
    box-shadow: 0 0 0 3px color-mix(in srgb, var(--c) 20%, transparent);
  }

  /* ============================================================
     Hero
     ============================================================ */
  .pld-hero {
    padding: 8px 4px 24px;
  }
  .pld-hero h1 {
    font-size: clamp(1.5rem, 5vw, 1.9rem);
    line-height: 1.2;
    margin: 0 0 8px;
    letter-spacing: -.02em;
    font-weight: 800;
    color: var(--ink);
  }
  .pld-hero p {
    margin: 0;
    font-size: .92rem;
    color: var(--ink-soft);
    line-height: 1.55;
    max-width: 46ch;
  }

  /* ============================================================
     Kartu
     ============================================================ */
  .pld-card {
    background: var(--card);
    border: 1px solid var(--line);
    border-radius: 16px;
    padding: 18px 18px;
    margin-bottom: 14px;
    box-shadow: 0 1px 2px rgba(61, 43, 31, 0.03);
  }

  /* ============================================================
     Hiasan bentuk — satu lapis dekorasi per kartu.

     Cara kerjanya: .pld-card jadi containing block (position:relative) dan
     stacking context tersendiri (isolation:isolate). Anak ber-z-index:-1
     lalu dilukis SESUDAH latar kartu tapi SEBELUM semua isi yang mengalir
     normal, jadi hiasannya tampak di atas latar putih dan di bawah teks
     tanpa satu pun elemen isi perlu diberi z-index.

     overflow:hidden sengaja TIDAK dipakai. Kartu-kartu ini memuat accordion,
     kode QR, dan tombol yang tepinya bisa keluar dari kotak; memotongnya
     demi merapikan sudut hiasan adalah pertukaran yang salah. Sebagai
     gantinya seluruh bentuk diletakkan di dalam batas kartu (offsetnya
     positif), jadi tidak ada yang perlu dipotong.
     ============================================================ */
  .pld-card, .pld-total { position: relative; isolation: isolate; }
  .pld-card::before, .pld-total::before {
    content: ""; position: absolute; inset: 0; z-index: -1;
    pointer-events: none; background-repeat: no-repeat; opacity: .26;
  }
  .pld-card::before {
    background-image: url('{{ asset('assets/images/pld2026/shapes/shape_3.png') }}');
    background-position: right 8px top 8px;
    background-size: 88px 88px;
    filter: blur(4px);
  }
  /* Kartu total memuat angka pembayaran — hiasannya ditaruh di kaki kiri dan
     dibikin lebih redup, supaya tidak ada bercak di belakang nominalnya. */
  .pld-total::before {
    background-image: url('{{ asset('assets/images/pld2026/shapes/shape_9.png') }}');
    background-position: left 10px bottom 6px;
    background-size: 92px 92px;
    filter: blur(5px);
    opacity: .3;
  }
  .pld-card.hero-card {
    border-color: var(--c-bd);
    background: var(--c-bg);
  }
  .pld-card h2 {
    font-size: 1rem;
    font-weight: 700;
    margin: 0 0 10px;
    color: var(--ink);
    letter-spacing: -.01em;
  }
  .pld-card .ket {
    font-size: .85rem;
    color: var(--ink-soft);
    line-height: 1.6;
    margin: 0 0 12px;
  }

  /* ============================================================
     Kartu total pembayaran — angka pahlawan
     ============================================================ */
  .pld-total {
    padding: 22px 20px;
    border-radius: 18px;
    border: 1.5px solid var(--c-bd);
    background: linear-gradient(180deg, #fff 0%, var(--c-bg) 100%);
    margin-bottom: 14px;
  }
  .pld-total .label-atas {
    font-size: .7rem;
    letter-spacing: .12em;
    text-transform: uppercase;
    font-weight: 700;
    color: var(--ink-faint);
  }
  .pld-total .baris-angka {
    display: flex;
    align-items: flex-end;
    justify-content: space-between;
    gap: 12px;
    margin-top: 8px;
    flex-wrap: wrap;
  }
  .pld-total .angka {
    font-size: clamp(1.9rem, 8vw, 2.6rem);
    font-weight: 800;
    letter-spacing: -.03em;
    line-height: 1;
    color: var(--ink);
    font-variant-numeric: tabular-nums;
    font-feature-settings: "tnum" 1;
  }
  .pld-total .pecah {
    font-size: .78rem;
    color: var(--ink-soft);
    margin-top: 10px;
    font-variant-numeric: tabular-nums;
  }
  .pld-total .pecah strong { color: var(--ink); }

  /* Tombol copy */
  .pld-copy {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 8px 14px;
    border-radius: 10px;
    background: var(--ink);
    color: #fff;
    border: 0;
    font-size: .78rem;
    font-weight: 600;
    cursor: pointer;
    transition: transform .1s ease, background .15s ease;
    font-family: inherit;
  }
  .pld-copy:hover { background: #2a1f17; }
  .pld-copy:active { transform: scale(.97); }
  .pld-copy.copied { background: var(--c-emerald); }
  .pld-copy svg { width: 14px; height: 14px; }

  /* ============================================================
     Peringatan satu-baris
     ============================================================ */
  .pld-warn {
    display: flex;
    align-items: flex-start;
    gap: 10px;
    padding: 12px 14px;
    border-radius: 12px;
    background: #fffbeb;
    border: 1px solid #fde68a;
    font-size: .83rem;
    line-height: 1.5;
    color: #78350f;
    margin-bottom: 14px;
  }
  .pld-warn strong { color: #78350f; }
  .pld-warn svg { flex-shrink: 0; margin-top: 1px; }

  /* ============================================================
     QRIS
     ============================================================ */
  .pld-qris {
    padding: 16px;
    background: #fff;
    border: 1px solid var(--line);
    border-radius: 16px;
    text-align: center;
    margin-bottom: 14px;
  }
  .pld-qris img {
    max-width: 100%;
    width: 100%;
    height: auto;
    border-radius: 10px;
    display: block;
  }
  .pld-qris .tombol-baris {
    display: flex;
    gap: 8px;
    margin-top: 12px;
    justify-content: center;
    flex-wrap: wrap;
  }
  /* Tombol unduh sengaja dibuat pill SOLID bergaris tinta dengan bayangan
     keras yang turun saat ditekan — bentuk yang sama dengan tombol utama di
     halaman lain modul ini. Sebelumnya ia putih bertepi tipis, dan di dalam
     kartu yang juga putih ia terbaca sebagai keterangan, bukan sebagai
     sesuatu yang bisa ditekan.

     Warnanya dari palet halaman ini (--c-emerald), bukan warna baru: hijau
     limau sudah dipakai di sini untuk "beres"/"jalan", jadi tombol unduh
     tidak menambah kosakata warna baru. Teksnya --ink dan bukan putih —
     putih di atas --c-emerald hanya mencapai 1,9:1. */
  .pld-qris .tombol-kecil {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 7px;
    min-height: 44px;
    padding: 10px 20px;
    border-radius: 999px;
    border: 2px solid var(--ink);
    background: var(--c-emerald);
    color: var(--ink);
    font-size: .82rem;
    font-weight: 800;
    text-decoration: none;
    cursor: pointer;
    font-family: inherit;
    box-shadow: 0 4px 0 rgba(46,43,33,.3);
    transition: transform .12s, box-shadow .12s, filter .12s;
  }
  .pld-qris .tombol-kecil svg { width: 17px; height: 17px; flex: 0 0 auto; }
  .pld-qris .tombol-kecil:hover { filter: brightness(1.05); }
  .pld-qris .tombol-kecil:active { transform: translateY(3px); box-shadow: 0 1px 0 rgba(46,43,33,.3); }
  .pld-qris .tombol-kecil:focus-visible { outline: 3px solid var(--c-sky); outline-offset: 3px; }

  /* ============================================================
     Langkah / progress
     ============================================================ */
  .pld-steps {
    display: flex;
    align-items: center;
    gap: 0;
    margin: 18px 4px 22px;
  }
  .pld-step {
    flex: 1;
    display: flex;
    align-items: center;
    gap: 8px;
    font-size: .78rem;
    color: var(--ink-faint);
    font-weight: 600;
    position: relative;
  }
  .pld-step + .pld-step { padding-left: 22px; }
  .pld-step + .pld-step::before {
    content: "";
    position: absolute;
    left: 0; top: 50%;
    width: 14px; height: 1.5px;
    background: var(--line);
    transform: translateY(-50%);
  }
  .pld-step .dot {
    width: 22px; height: 22px;
    border-radius: 50%;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    font-size: .7rem;
    font-weight: 700;
    background: #fff;
    border: 1.5px solid var(--line);
    color: var(--ink-faint);
    flex-shrink: 0;
  }
  /* Titik langkah memuat nomor atau centang — teks sungguhan, bukan hiasan —
     jadi latarnya memakai nada GELAP dari rumpunnya (--c-teks), bukan warna
     cerahnya. Putih di atas --c-teks selalu ≥7:1 untuk kelima status; kalau
     latarnya warna cerah, kuning dan hijau limau di palet baru turun ke
     ~1,6:1 dan angkanya hilang. Aksennya tetap terbaca lewat cincin
     color-mix di bawah, yang memang memakai warna cerah. */
  .pld-step.selesai .dot {
    background: var(--c-emerald-teks);
    border-color: var(--c-emerald-teks);
    color: #fff;
  }
  .pld-step.kini .dot {
    background: var(--c-teks);
    border-color: var(--c-teks);
    color: #fff;
    box-shadow: 0 0 0 4px color-mix(in srgb, var(--c) 20%, transparent);
  }
  .pld-step.selesai, .pld-step.kini { color: var(--ink); }

  /* ============================================================
     Baris info (label — nilai)
     ============================================================ */
  .pld-info {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    gap: 12px;
    padding: 10px 0;
    border-bottom: 1px solid var(--line);
    font-size: .85rem;
  }
  .pld-info:last-child { border-bottom: 0; }
  .pld-info .label { color: var(--ink-soft); flex-shrink: 0; }
  .pld-info .nilai {
    color: var(--ink);
    font-weight: 600;
    text-align: right;
    font-variant-numeric: tabular-nums;
    word-break: break-word;
  }

  /* ============================================================
     Accordion
     ============================================================ */
  .pld-acc {
    background: var(--card);
    border: 1px solid var(--line);
    border-radius: 16px;
    margin-bottom: 14px;
    overflow: hidden;
  }
  .pld-acc > summary {
    list-style: none;
    cursor: pointer;
    padding: 16px 18px;
    font-size: .9rem;
    font-weight: 700;
    color: var(--ink);
    display: flex;
    justify-content: space-between;
    align-items: center;
    user-select: none;
  }
  .pld-acc > summary::-webkit-details-marker { display: none; }
  .pld-acc > summary::after {
    content: "";
    width: 8px; height: 8px;
    border-right: 1.5px solid var(--ink-soft);
    border-bottom: 1.5px solid var(--ink-soft);
    transform: rotate(45deg);
    transition: transform .2s ease;
    margin-left: 8px;
  }
  .pld-acc[open] > summary::after { transform: rotate(-135deg); }
  .pld-acc .isi { padding: 0 18px 18px; }

  /* ============================================================
     Tiket pendaftaran

     Satu kartu per PENDAFTARAN, bukan per peserta. Kartunya sendiri
     digambar server sebagai PNG (lihat App\Services\Pld2026TiketGambar),
     jadi yang dibingkai di sini hanya gambarnya plus tombol-tombolnya.

     Karena itu tidak ada lagi kepala berwarna dan sobekan perforasi di
     HTML: keduanya sudah menjadi bagian dari gambar, dan menambahkannya
     lagi di sini hanya membuat dua desain saling menimpa.
     ============================================================ */
  .pld-tiket-rail {
    display: flex;
    justify-content: center;
    padding: 4px 0 18px;
  }

  .pld-tiket {
    width: 100%;
    max-width: 440px;
    background: #fff;
    border-radius: 20px;
    padding: 14px;
    box-shadow:
      0 1px 2px rgba(61, 43, 31, .06),
      0 8px 28px rgba(61, 43, 31, .08);
  }

  /* Kerangka muat tiket.
     Tiketnya PNG 2501x4096 sekitar 380 KB. Dua hal dipasang untuk menutupi
     masa tunggu itu:
       1. atribut width/height pada <img> (dipasang di markup, angkanya
          diambil dari templat tiket) — browser jadi memesan kotak dengan
          rasio yang benar sejak awal. Tanpa ini tinggi <img> nol sampai
          berkasnya tiba, dan seluruh isi halaman di bawahnya melompat turun
          saat tiket muncul;
       2. denyut di dalam kotak itu supaya yang terlihat bukan bidang putih
          kosong selama menunggu.
     Latar pada <img> sendiri yang jadi denyutnya — gambar yang sudah termuat
     menutupinya sepenuhnya, jadi tidak perlu elemen kedua. */
  .pld-tiket .bingkai-tiket {
    position: relative;
    display: block;
  }

  .pld-tiket .tiket-gambar {
    display: block;
    width: 100%;
    height: auto;
    border-radius: 12px;
    border: 1px solid var(--line);
    background-color: var(--line);
    background-image: linear-gradient(100deg,
        var(--line) 30%, var(--card) 50%, var(--line) 70%);
    background-size: 220% 100%;
    animation: pld-tiket-denyut 1.5s ease-in-out infinite;
  }

  /* Berhenti berdenyut begitu tiketnya tiba. */
  .pld-tiket .tiket-gambar.siap {
    animation: none;
    background-image: none;
    background-color: #fff;
  }

  @keyframes pld-tiket-denyut {
    0%   { background-position: 0% 0; }
    100% { background-position: 100% 0; }
  }

  @media (prefers-reduced-motion: reduce) {
    .pld-tiket .tiket-gambar { animation: none; background-image: none; }
  }

  /* Keterangan di atas kerangka. Ditaruh di dekat tepi atas, bukan di tengah
     kotak: tiket setinggi ~540 px di layar ponsel, jadi titik tengahnya
     sering masih di bawah garis lipatan saat kerangkanya terlihat. */
  .pld-tiket .tiket-muat {
    position: absolute;
    top: 2.4rem;
    left: 0;
    right: 0;
    text-align: center;
    font-size: .78rem;
    font-weight: 600;
    letter-spacing: .02em;
    color: var(--ink-faint);
    pointer-events: none;
    transition: opacity .3s;
  }

  .pld-tiket .bingkai-tiket.siap .tiket-muat { opacity: 0; }

  .pld-tiket .muatan {
    font-family: ui-monospace, SFMono-Regular, Menlo, monospace;
    font-size: .72rem;
    color: var(--ink-soft);
    margin-top: 10px;
    text-align: center;
    letter-spacing: .06em;
    word-break: break-all;
  }

  /* Ketiganya harus muat SEBARIS. Di layar 360px kartunya cuma menyisakan
     300px, dan ketiga tombol berikon ini butuh 281px — jadi jarak, padding,
     dan panjang label di bawah semuanya sudah dihitung, bukan dikira-kira.

     `margin` ditulis lengkap, bukan cuma margin-top: layout punya
     `.aksi{margin:18px 16px 0}` untuk tombol-tombol di halaman lain, dan
     margin samping 16px itu ikut terbawa ke sini — 32px hilang sebelum
     barisnya mulai. Aturan ini yang menimpanya. */
  .pld-tiket .aksi {
    display: flex;
    flex-wrap: wrap;
    justify-content: center;
    gap: 4px;
    margin: 12px 0 0;
  }
  /* Ketiga tombol tiket SENGAJA tidak seragam. Sebelumnya ketiganya sama
     persis — pastel, bertepi tipis, tanpa bayangan — sehingga tidak ada yang
     menonjol dan tidak satu pun terbaca sebagai tombol; di dalam kartu yang
     juga putih, semuanya terbaca sebagai keterangan.

     Sekarang ada tiga peran yang jelas: satu aksi utama berbidang warna
     status, satu aksi menyimpan berkas, dan satu aksi berbagi yang memakai
     hijau merek tujuannya. Bentuknya sama dengan tombol di halaman lain
     modul ini — pill bergaris tinta, bayangan keras yang turun saat ditekan. */
  .pld-tiket .aksi a,
  .pld-tiket .aksi button {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 5px;
    min-height: 38px;
    padding: 8px 10px;
    font-family: inherit;
    font-size: .7rem;
    font-weight: 800;
    color: var(--ink);
    background: #fff;
    border: 2px solid var(--ink);
    border-radius: 999px;
    cursor: pointer;
    text-decoration: none;
    line-height: 1;
    box-shadow: 0 3px 0 rgba(46,43,33,.28);
    transition: transform .12s, box-shadow .12s, filter .12s;
  }
  .pld-tiket .aksi a svg,
  .pld-tiket .aksi button svg { width: 14px; height: 14px; flex: 0 0 auto; }
  .pld-tiket .aksi a:hover,
  .pld-tiket .aksi button:hover { filter: brightness(1.05); }
  .pld-tiket .aksi a:active,
  .pld-tiket .aksi button:active {
    transform: translateY(2px);
    box-shadow: 0 1px 0 rgba(46,43,33,.28);
  }
  .pld-tiket .aksi a:focus-visible,
  .pld-tiket .aksi button:focus-visible { outline: 3px solid var(--c-sky); outline-offset: 3px; }

  /* Aksi utama — membesarkan tiket: satu-satunya yang berbidang warna status,
     jadi yang pertama terlihat di kartu ini. */
  .pld-tiket .aksi .aksi-utama { background: var(--c); color: var(--c-teks); }

  /* Berbagi: hijau WhatsApp, karena ke sanalah tombol ini membawa. Warnanya
     merek, bukan --c, supaya tidak terbaca sebagai bagian dari status
     pendaftaran. Teksnya gelap — putih di atas hijau ini hanya 2:1. */
  .pld-tiket .aksi .aksi-wa { background: #25D366; color: #0B3D22; }

  /* Daftar peserta di bawah tiket */
  .peserta-baris {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 12px 0;
    border-top: 1px solid var(--line);
  }
  .peserta-baris:first-of-type { border-top: 0; }
  .peserta-baris .no {
    flex: 0 0 26px;
    height: 26px;
    border-radius: 50%;
    background: var(--c-bg);
    color: var(--c-teks);
    font-size: .72rem;
    font-weight: 800;
    display: flex;
    align-items: center;
    justify-content: center;
  }
  .peserta-baris .identitas { flex: 1; min-width: 0; }
  .peserta-baris .nama {
    font-weight: 700;
    font-size: .92rem;
    line-height: 1.25;
    word-break: break-word;
  }
  .peserta-baris .nomor {
    font-family: ui-monospace, SFMono-Regular, Menlo, monospace;
    font-size: .68rem;
    color: var(--ink-soft);
    letter-spacing: .04em;
    word-break: break-all;
  }

  /* Lencana */
  .lencana {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    font-size: .68rem;
    font-weight: 700;
    padding: 3px 9px;
    border-radius: 999px;
    letter-spacing: .02em;
  }
  .lencana-hadir  { background: #dcfce7; color: #166534; }
  .lencana-belum  { background: #f3f4f6; color: #4b5563; }
  .lencana-kit    { background: #fef3c7; color: #92400e; }

  /* ============================================================
     Tombol
     ============================================================ */
  .pld-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    padding: 13px 20px;
    border-radius: 12px;
    font-size: .9rem;
    font-weight: 700;
    font-family: inherit;
    text-decoration: none;
    border: 0;
    cursor: pointer;
    width: 100%;
    transition: transform .1s ease, background .15s ease;
  }
  .pld-btn:active { transform: scale(.98); }
  .pld-btn-utama {
    background: var(--ink);
    color: #fff;
  }
  .pld-btn-utama:hover { background: #2a1f17; }
  .pld-btn-wa {
    background: #25d366;
    color: #fff;
  }
  .pld-btn-wa:hover { background: #1eb955; }
  .pld-btn-hijau {
    background: var(--c-emerald);
    color: #fff;
  }
  .pld-btn-hijau:hover { background: #0d9c6a; }

  /* ============================================================
     Form kendala (modal)
     ============================================================ */
  .pld-modal-backdrop {
    position: fixed; inset: 0;
    background: rgba(61, 43, 31, .45);
    backdrop-filter: blur(2px);
    z-index: 50;
    display: none;
    align-items: flex-end;
    justify-content: center;
    padding: 0;
  }
  .pld-modal-backdrop[data-open="1"] { display: flex; }
  @media (min-width: 640px) {
    .pld-modal-backdrop { align-items: center; padding: 20px; }
  }
  .pld-modal {
    background: #fff;
    width: 100%;
    /* Sebelumnya 520px — lebih lebar dari kolom 480px, jadi pada layar lebar
       modalnya menonjol keluar dari kartu. */
    max-width: var(--lebar-kolom);
    border-radius: 20px 20px 0 0;
    padding: 24px 20px 28px;
    max-height: 90vh;
    overflow-y: auto;
    animation: slideUp .25s ease;
  }
  @media (min-width: 640px) {
    .pld-modal { border-radius: 20px; padding: 26px 24px; }
  }
  @keyframes slideUp {
    from { transform: translateY(20px); opacity: 0; }
    to   { transform: translateY(0); opacity: 1; }
  }
  .pld-modal h2 { margin: 0 0 6px; font-size: 1.1rem; font-weight: 800; }
  .pld-modal .ket { font-size: .85rem; color: var(--ink-soft); line-height: 1.55; margin: 0 0 18px; }
  .pld-modal .tutup {
    position: absolute; top: 14px; right: 14px;
    width: 32px; height: 32px;
    border-radius: 50%;
    border: 0;
    background: #f3f4f6;
    color: var(--ink-soft);
    font-size: 1.1rem;
    cursor: pointer;
    display: inline-flex;
    align-items: center;
    justify-content: center;
  }

  .pld-field { margin-bottom: 16px; }
  .pld-field label {
    display: block;
    font-size: .82rem;
    font-weight: 700;
    color: var(--ink);
    margin-bottom: 6px;
  }
  .pld-field .wajib { color: var(--c-rose); }
  .pld-field .opsional { font-weight: 500; color: var(--ink-faint); }
  .pld-field input,
  .pld-field textarea {
    width: 100%;
    padding: 11px 14px;
    border-radius: 10px;
    border: 1.5px solid var(--line);
    background: #fff;
    font-size: .92rem;
    font-family: inherit;
    color: var(--ink);
    transition: border-color .15s ease, box-shadow .15s ease;
    box-sizing: border-box;
    font-variant-numeric: tabular-nums;
  }
  .pld-field input:focus,
  .pld-field textarea:focus {
    outline: 0;
    border-color: var(--c);
    box-shadow: 0 0 0 3px color-mix(in srgb, var(--c) 18%, transparent);
  }
  .pld-field .bantuan {
    font-size: .74rem;
    color: var(--ink-faint);
    margin: 6px 0 0;
  }

  /* ============================================================
     Sticky CTA (mobile)
     ============================================================ */
  /* Sticky CTA (mobile).

     Dulu left:0;right:0 saja, sehingga pada layar lebar bilah ini membentang
     sejauh jendela sementara isinya hanya kolom 480px — keluar dari kartu.
     left:0;right:0 dengan max-width + margin:0 auto membuat position:fixed
     ikut terpusat selebar kolom, tanpa perlu transform. */
  .pld-sticky {
    position: fixed;
    left: 0; right: 0; bottom: 0;
    margin: 0 auto;
    max-width: var(--lebar-kolom);
    background: linear-gradient(180deg, transparent 0%, #fff 30%);
    padding: 24px 16px calc(16px + env(safe-area-inset-bottom, 0px));
    z-index: 40;
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 4px;

    /* Bilah ini SELALU tampil. Dulu ia disembunyikan sampai pendaftar
       menggulir, lalu hilang lagi begitu digulir ke atas — tetapi tombol
       "Saya sudah transfer" hanya ada di sini, jadi menyembunyikannya berarti
       menaruh satu-satunya jalan menyelesaikan pembayaran di balik syarat
       yang tidak kelihatan. Tidak ada lagi JS yang mengaturnya.

       Karena selalu tampil, ia memang menutupi bagian bawah kartu. Ruangnya
       sudah disediakan aturan `.pld-sticky ~ footer` di bawah, sehingga ujung
       halaman tetap bisa digulir sampai bebas dari bilah. */
  }
  /* Isi bilah sudah selebar kolom, jadi tidak ada lagi batas 680px warisan
     tata letak lama yang membuatnya lebih lebar dari kartunya. */
  .pld-sticky > * { width: 100%; }

  /* Ruang cadangan supaya footer tidak tertutup bilah sticky.

     Penggabung saudara (~) dipakai dengan sengaja: footer hanya diberi ruang
     ekstra bila bilahnya benar-benar dirender. Bilah itu muncul hanya saat
     pendaftar masih menunggu pembayaran dengan nominal yang pas, jadi
     halaman berstatus lain tidak ikut mendapat celah kosong di bawah. */
  .pld-sticky ~ footer {
    margin-bottom: calc(var(--tinggi-sticky) + env(safe-area-inset-bottom, 0px));
  }

  /* Tautan "Ada kendala" kini berada DI DALAM bilah, bukan melayang di
     atasnya. Sebelumnya ia position:fixed tanpa latar sama sekali, sehingga
     menumpuk di atas gambar QRIS dan nyaris tidak terbaca. Diberi bentuk pil
     berwarna status supaya tetap terbaca di atas apa pun. */
  .pld-kendala { text-align: center; }
  /* "Klik di sini" ditandai tegas: karena seluruh pilnya sudah bisa diklik,
     tanpa penanda ia terbaca sebagai kalimat sambungan, bukan ajakan. */
  .pld-kendala .petunjuk {
    font-weight: 700;
    text-decoration: underline;
    text-underline-offset: 2px;
    white-space: nowrap;
  }
  .pld-kendala button {
    background: var(--c-bg);
    border: 1px solid var(--c-bd);
    color: var(--ink);
    font-size: .78rem;
    font-weight: 600;
    font-family: inherit;
    border-radius: 999px;
    cursor: pointer;
    padding: 7px 14px;
  }
  .pld-kendala button:hover { border-color: var(--c); }

  /* ============================================================
     Alert
     ============================================================ */
  .pld-alert {
    padding: 14px 16px;
    border-radius: 12px;
    font-size: .84rem;
    line-height: 1.55;
    margin-bottom: 14px;
  }
  .pld-alert-error {
    background: var(--c-rose-bg);
    border: 1px solid var(--c-rose-bd);
    color: #881337;
  }

  /* Empty state kecil (dipakai hemat) */
  .pld-empty {
    font-size: .8rem;
    color: var(--ink-faint);
    font-style: italic;
    padding: 4px 0;
  }

  /* Copy toast */
  .pld-toast {
    position: fixed;
    left: 50%; bottom: 90px;
    transform: translateX(-50%) translateY(20px);
    background: var(--ink);
    color: #fff;
    padding: 10px 18px;
    border-radius: 999px;
    font-size: .82rem;
    font-weight: 600;
    opacity: 0;
    pointer-events: none;
    transition: opacity .2s ease, transform .2s ease;
    z-index: 100;
    box-shadow: 0 8px 24px rgba(0,0,0,.15);
  }
  .pld-toast[data-show="1"] {
    opacity: 1;
    transform: translateX(-50%) translateY(0);
  }

  /* Barcode fullscreen */
  .pld-fs {
    position: fixed; inset: 0;
    background: #fff;
    z-index: 100;
    display: none;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    padding: 24px;
  }
  .pld-fs[data-open="1"] { display: flex; }
  .pld-fs .tutup-fs {
    position: absolute; top: 16px; right: 16px;
    width: 44px; height: 44px;
    border-radius: 50%;
    border: 0;
    background: #f3f4f6;
    font-size: 1.3rem;
    cursor: pointer;
  }
  .pld-fs .fs-barcode {
    width: 100%;
    max-width: 420px;
    background: #fff;
    padding: 24px;
    border-radius: 16px;
    border: 1px solid var(--line);
  }
  .pld-fs .fs-barcode svg,
  .pld-fs .fs-barcode img { width: 100%; height: auto; display: block; }
  .pld-fs .fs-muatan {
    font-family: ui-monospace, SFMono-Regular, Menlo, monospace;
    font-size: .85rem;
    margin-top: 16px;
    text-align: center;
    letter-spacing: .08em;
    color: var(--ink);
  }
  .pld-fs .fs-nama {
    font-size: 1.1rem;
    font-weight: 700;
    margin-bottom: 20px;
    text-align: center;
  }
  .pld-fs .fs-tip {
    font-size: .78rem;
    color: var(--ink-soft);
    margin-top: 18px;
    text-align: center;
    max-width: 300px;
    line-height: 1.5;
  }

  /* ===================================================================
     UKURAN KOLOM ISIAN DI PERANGKAT SENTUH — 16px
     ===================================================================
     Halaman ini memakai .pld-field, bukan .field milik layout, jadi blok
     di layout-baru.blade.php tidak menjangkaunya. Alasannya sama: iOS
     Safari memperbesar seluruh halaman begitu kolom isian difokus, kalau
     huruf kolom itu lebih kecil dari 16px — dan .92rem masih di bawahnya.

     Selengkapnya — termasuk kenapa bukan maximum-scale=1 — ada di
     layout-baru.blade.php.
     ------------------------------------------------------------------- */
  @media (hover:none) and (pointer:coarse){
    .pld-field input,
    .pld-field textarea{
      font-size:16px;
    }
  }
</style>
@endpush

@section('konten')

<div class="pld-page" data-status="{{ $status }}">

  {{-- ============================================================
       HEADER
       ============================================================ --}}
  <div class="pld-header">
    <a class="pld-back" href="{{ route('pld2026.histori.form') }}">
      ← Kembali
    </a>
    <span class="pld-pill">{{ $hero['tanda'] }}</span>
  </div>

  {{-- ============================================================
       HERO
       ============================================================ --}}
  <div class="pld-hero">
    <h1>{{ $hero['judul'] }}</h1>
    <p>{{ $hero['ket'] }}</p>
  </div>

  {{-- ============================================================
       HASIL KIRIM EMAIL PENDAFTARAN
       ============================================================
       Hanya muncul pada pemuatan pertama setelah formulir dikirim, dan
       hanya bila pengirimannya GAGAL. Halaman ini sebelumnya tidak pernah
       menyinggung email sama sekali: pendaftar menunggu surat yang tidak
       akan datang, dan satu-satunya jejaknya ada di berkas log server —
       tempat yang tidak pernah dibuka pendaftar.

       Kalimatnya SENGAJA tidak menyebut sebab apa pun. Sebab teknis (kuota
       habis, jaringan, kredensial, alamat pengirim) adalah urusan panitia dan
       sudah tercatat di storage/logs/laravel.log; membacakannya di sini dulu
       membuat pendaftar mengira ada yang salah dengan pendaftarannya. Yang ia
       butuhkan hanya nomor registrasinya, kepastian bahwa emailnya masih
       diproses, dan ke mana harus bertanya. --}}
  @if ($emailTerkirim === false)
    <div class="pld-alert pld-alert-error">
      Pendaftaran sudah tercatat dengan nomor registrasi
      <strong>{{ $pendaftaran->id_pendaftaran }}</strong>.<br>
      silakan selesaikan pembayaran dan email pendaftaran dalam proses pengiriman.<br>
      Apabila ada kendala, silakan hubungi admin Palestine Day.
    </div>
  @endif

  {{-- ============================================================
       BLOK 1 — MENUNGGU PEMBAYARAN
       ============================================================ --}}
  @if ($belumBayar)

    @if (!$angka['pas'])
      <div class="pld-alert pld-alert-error">
        <strong>Data pembayaran belum konsisten.</strong>
        Rincian biaya, kode unik, dan total tidak saling cocok. Hubungi panitia dan sebutkan
        nomor registrasi <strong>{{ $pendaftaran->id_pendaftaran }}</strong> — jangan transfer dulu.
      </div>
    @else
      {{-- Kartu total dengan tombol copy --}}
      <div class="pld-total">
        <div class="label-atas">Total yang harus dibayarkan</div>
        <div class="baris-angka">
          <div class="angka" data-copy-value="{{ (int) $total }}">{{ $rupiah($total) }}</div>
          <button type="button" class="pld-copy" data-copy="{{ (int) $total }}">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
              <rect x="9" y="9" width="13" height="13" rx="2" ry="2"/>
              <path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"/>
            </svg>
            Copy
          </button>
        </div>
        <div class="pecah">
          {{ $rupiah($tanpaKode) }} + kode unik <strong>{{ $kode }}</strong> = <strong>{{ $rupiah($total) }}</strong>
        </div>
      </div>

      <div class="pld-warn">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
          <path d="M10.29 3.86 1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/>
          <line x1="12" y1="9" x2="12" y2="13"/>
          <line x1="12" y1="17" x2="12.01" y2="17"/>
        </svg>
        <div>
          Bayar dengan nominal <strong>tepat {{ $rupiah($total) }}</strong> — sampai tiga digit terakhir.
          Kode unik <strong>{{ $kode }}</strong> dipakai panitia untuk mencocokkan otomatis.
        </div>
      </div>

      {{-- QRIS --}}
      <div class="pld-qris">
        <img src="{{ asset($qrisAsset) }}" alt="QRIS Palestine Day 2026" id="img-qris">
        <div class="tombol-baris">
          <a class="tombol-kecil" href="{{ asset($qrisAsset) }}" download="QRIS-PalestineDay2026.png">
            {{-- Ikon SVG, bukan karakter ⬇: emoji panah digambar oleh font
                 sistem, jadi bentuk dan warnanya berbeda-beda di tiap
                 perangkat — persis di tombol yang harus terbaca sama. --}}
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4"
                 stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
              <path d="M12 3v12"/>
              <path d="m7 11 5 5 5-5"/>
              <path d="M4 21h16"/>
            </svg>
            Unduh QRIS
          </a>
        </div>
      </div>
    @endif

  @endif

  {{-- ============================================================
       BLOK 2 — MENUNGGU VERIFIKASI
       ============================================================ --}}
  @if ($diperiksa)
    <div class="pld-card hero-card">
      <h2 style="color: var(--c-teks)">Konfirmasi Anda Sedang Diperiksa</h2>
      <p class="ket">
        Panitia mencocokkan pembayaran Anda dengan mutasi rekening. Halaman ini
        berubah sendiri begitu pembayaran terverifikasi.
      </p>

      <div class="pld-info">
        <span class="label">Jumlah yang dikonfirmasi</span>
        <span class="nilai">{{ $rupiah($total) }}</span>
      </div>
      @if (filled($pendaftaran->nominal_dibayar))
        <div class="pld-info">
          <span class="label">Nominal yang Anda isi</span>
          <span class="nilai">{{ $rupiah($pendaftaran->nominal_dibayar) }}</span>
        </div>
      @endif
      <div class="pld-info">
        <span class="label">Kode unik</span>
        <span class="nilai">{{ $kode }}</span>
      </div>
      @if ($pendaftaran->konfirmasi_bayar_at)
        <div class="pld-info">
          <span class="label">Dikonfirmasi pada</span>
          <span class="nilai">{{ $pendaftaran->konfirmasi_bayar_at->translatedFormat('j F Y, H.i') }} WIB</span>
        </div>
      @endif
    </div>

    <div class="pld-card">
      <p class="ket" style="margin:0">
        Sudah lewat <strong>2×24 jam kerja</strong>?
        <a href="{{ $waTautan('Assalamualaikum, saya ingin menanyakan verifikasi pembayaran Palestine Day 2026 dengan nomor ' . $pendaftaran->id_pendaftaran . '.') }}"
           target="_blank" rel="noopener"
           style="color: var(--c-teks);font-weight:700;text-decoration:none">
          Hubungi panitia →
        </a>
      </p>
    </div>
  @endif

  {{-- ============================================================
       BLOK 3 — TERVERIFIKASI : TIKET
       ============================================================ --}}
  @if ($terverifikasi)
    @inject('qr', 'App\Services\Pld2026QrCode')

    @php
      // Tiketnya digambar server sebagai PNG. Yang dirender di sini hanya
      // gambar itu plus tombol-tombolnya — seluruh desain kartu (judul, logo,
      // QR, nomor) ada di dalam berkasnya.
      $tiketData  = $qr->dataTiket($pendaftaran);
      $tiketUrl   = $qr->urlGambar($pendaftaran);
      $tiketUnduh = $qr->urlUnduh($pendaftaran);

      // Atribut width/height untuk <img> tiket. Angkanya dibaca dari templat
      // tiket, bukan ditulis di sini, supaya mengganti templatnya tidak perlu
      // diikuti perubahan view. Lihat keterangan "Kerangka muat tiket" di
      // blok CSS atas.
      //
      // Dirangkai jadi satu string, bukan ditulis sebagai @if di sela-sela
      // atribut: @if yang berdiri sendiri di dalam tag menyisakan baris
      // kosong dan spasi bertingkat di hasil HTML-nya. Isinya hanya angka
      // dari getimagesize(), jadi mencetaknya mentah aman.
      $tiketUkuran  = $qr->ukuranTiket();
      $tiketAtribut = ($tiketUkuran[0] > 0 && $tiketUkuran[1] > 0)
          ? 'width="' . $tiketUkuran[0] . '" height="' . $tiketUkuran[1] . '"'
          : '';

      // Dibagikan lewat WhatsApp sebagai TAUTAN, bukan gambar. Berkasnya tidak
      // ikut terkirim karena pendaftar memang harus membukanya sendiri dengan
      // emailnya — kalau gambarnya diteruskan bebas, siapa pun yang menerima
      // forward bisa memakainya untuk check-in.
      $tiketBagikan = 'https://wa.me/?text=' . rawurlencode(
          'Tiket Palestine Day 2026 — ' . $pendaftaran->id_pendaftaran . ' ' . $tiketUrl
      );
    @endphp

    <div class="pld-card hero-card" style="margin-bottom:18px">
      <h2 style="color: var(--c-teks);margin-bottom:6px">Tiket Pendaftaran Anda</h2>
      <p class="ket" style="margin:0">
        Satu tiket untuk seluruh peserta pendaftaran ini. Tunjukkan kartunya di meja
        registrasi — barcode itu dipindai sekali untuk membuka data
        {{ $pendaftaran->jumlah_peserta }} peserta, lalu kehadirannya dicatat satu per satu.
      </p>
    </div>

    <div class="pld-tiket-rail">
      <div class="pld-tiket">
        <div class="bingkai-tiket">
          <img class="tiket-gambar"
               src="{{ $tiketUrl }}"
               {!! $tiketAtribut !!}
               decoding="async"
               alt="Tiket Palestine Day 2026 untuk pendaftaran {{ $pendaftaran->id_pendaftaran }}">

          {{-- aria-hidden: yang dibacakan pembaca layar cukup alt gambar di
               atasnya; teks ini hanya penanda visual selama menunggu. --}}
          <span class="tiket-muat" aria-hidden="true">Menyiapkan tiket…</span>
        </div>

        <div class="muatan">{{ $tiketData['muatan'] }}</div>

        <div class="aksi">
          {{-- Ikonnya SVG, bukan emoji: 🔍 dan ⬇ digambar oleh font sistem,
               jadi bentuk dan warnanya berbeda-beda di tiap perangkat —
               padahal ketiganya tombol yang harus terbaca sama. --}}
          <button type="button"
                  class="aksi-utama"
                  data-fs-barcode
                  data-nama="Tiket {{ $pendaftaran->id_pendaftaran }}"
                  data-muatan="{{ $tiketData['muatan'] }}"
                  data-html-id="fs-src-tiket">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4"
                 stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
              <circle cx="11" cy="11" r="7"/>
              <path d="m20 20-3.6-3.6"/>
            </svg>
            Perbesar
          </button>

          {{-- Tautan unduh, bukan atribut `download`: berkasnya datang dari
               route yang memeriksa email dulu, jadi alamatnya harus benar.
               Atribut download hanya berguna untuk berkas se-asal. --}}
          <a href="{{ $tiketUnduh }}" rel="noopener">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4"
                 stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
              <path d="M12 3v12"/>
              <path d="m7 11 5 5 5-5"/>
              <path d="M4 21h16"/>
            </svg>
            Unduh Tiket
          </a>

          {{-- Tulisannya "Bagikan", bukan "Bagikan ke WhatsApp": bentuk
               panjangnya 57px lebih lebar dan itulah yang membuat barisnya
               turun di layar 360px. Yang dibuang cuma kata tujuannya —
               hijau WhatsApp dan ikon bagikan sudah menyebut ke mana, dan
               nama lengkapnya tetap ada di aria-label untuk pembaca layar. --}}
          <a class="aksi-wa" href="{{ $tiketBagikan }}" target="_blank" rel="noopener"
             aria-label="Bagikan tiket ke WhatsApp">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4"
                 stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
              <path d="M4 12v7a1 1 0 0 0 1 1h14a1 1 0 0 0 1-1v-7"/>
              <path d="M12 15V3"/>
              <path d="m7 8 5-5 5 5"/>
            </svg>
            Bagikan
          </a>

          {{-- Salinan gambar untuk dipindahkan ke layar penuh oleh JS.
               Isinya sama dengan gambar di atas, tapi elemennya terpisah
               supaya menampilkan/menyembunyikannya tidak mengganggu yang asli. --}}
          {{-- width/height ikut dipasang di salinan ini untuk alasan yang sama
               seperti gambar utama: tanpa itu kotaknya setinggi nol sampai
               berkasnya tiba, dan isi layar penuh melompat saat tiket muncul. --}}
          <template id="fs-src-tiket">
            <img src="{{ $tiketUrl }}"
                 {!! $tiketAtribut !!}
                 alt="">
          </template>
        </div>
      </div>
    </div>

    <div class="pld-card" style="margin-bottom:18px">
      <h3 style="color: var(--c-teks);margin:0 0 4px">Peserta &amp; Kehadiran</h3>
      <p class="ket" style="margin:0 0 12px">
        Kehadiran dicatat per orang, karena rekor MURI menghitung jumlah peserta —
        bukan jumlah keluarga.
      </p>

      @foreach ($pendaftaran->peserta as $i => $p)
        <div class="peserta-baris">
          <div class="no">{{ $i + 1 }}</div>

          <div class="identitas">
            <div class="nama">{{ $p->nama_lengkap }}</div>
            <div class="nomor">{{ $p->no_peserta ?: 'Nomor peserta belum terbit' }}</div>
          </div>

          <div>
            @if ($p->is_hadir)
              <span class="lencana lencana-hadir">✓ Hadir</span>
            @else
              <span class="lencana lencana-belum">Belum</span>
            @endif
          </div>
        </div>

        @if ($p->is_hadir && $p->waktu_hadir)
          <div class="pld-info" style="padding-top:0">
            <span class="label">Waktu presensi</span>
            <span class="nilai">{{ $p->waktu_hadir->translatedFormat('j F Y, H.i') }} WIB</span>
          </div>
        @endif
      @endforeach

      <div class="pld-info" style="margin-top:10px">
        <span class="label">Kit Macrame</span>
        <span class="nilai">
          <span class="lencana lencana-kit">{{ $pendaftaran->jumlah_peserta }} kit</span>
        </span>
      </div>
      <div class="pld-info">
        <span class="label">Unit</span>
        <span class="nilai">{{ $pendaftaran->unit_nama ?: $pendaftaran->unit }}</span>
      </div>
    </div>
  @endif

  {{-- ============================================================
       BLOK 4 — DITOLAK / DIBATALKAN
       ============================================================ --}}
  @if ($bermasalah)
    <div class="pld-card hero-card">
      <h2 style="color: var(--c-teks)">Langkah Berikutnya</h2>
      <p class="ket">
        Halaman ini tidak lagi menampilkan cara pembayaran. Hubungi panitia dengan
        menyebutkan nomor registrasi di bawah.
      </p>

      <div class="pld-info">
        <span class="label">Nominal seharusnya</span>
        <span class="nilai">{{ $rupiah($total) }}</span>
      </div>
      @if (filled($pendaftaran->nominal_dibayar))
        <div class="pld-info">
          <span class="label">Nominal yang Anda isi</span>
          <span class="nilai">{{ $rupiah($pendaftaran->nominal_dibayar) }}</span>
        </div>
        <div class="pld-info">
          <span class="label">Selisih</span>
          <span class="nilai" style="color:var(--c-rose)">
            {{ $rupiah(abs((float) $pendaftaran->nominal_dibayar - (float) $total)) }}
          </span>
        </div>
      @endif
      @if (filled($pendaftaran->catatan_bayar))
        <div class="pld-info">
          <span class="label">Catatan Anda</span>
          <span class="nilai">{{ $pendaftaran->catatan_bayar }}</span>
        </div>
      @endif

      <div style="margin-top:16px;display:flex;gap:8px;align-items:center;background:var(--c-bg);border:1px solid var(--c-bd);border-radius:12px;padding:12px 14px">
        <div style="flex:1;min-width:0">
          <div style="font-size:.68rem;letter-spacing:.1em;text-transform:uppercase;font-weight:700;color:var(--ink-faint)">Nomor registrasi</div>
          <div style="font-family:ui-monospace,SFMono-Regular,Menlo,monospace;font-size:.95rem;font-weight:700;color:var(--ink);margin-top:2px;word-break:break-all">
            {{ $pendaftaran->id_pendaftaran }}
          </div>
        </div>
        <button type="button" class="pld-copy" data-copy="{{ $pendaftaran->id_pendaftaran }}">Copy</button>
      </div>

      <div style="margin-top:14px">
        <a class="pld-btn pld-btn-wa"
           href="{{ $waTautan('Assalamualaikum, saya ingin menanyakan status pendaftaran Palestine Day 2026 dengan nomor ' . $pendaftaran->id_pendaftaran . ' yang tertulis ' . $pendaftaran->status_label . '.') }}"
           target="_blank" rel="noopener">
          💬 Hubungi Panitia via WhatsApp
        </a>
      </div>
    </div>
  @endif

  {{-- ============================================================
       PROGRESS LANGKAH — hanya status normal
       ============================================================ --}}
  @if (!$bermasalah)
    <div class="pld-steps">
      @foreach ($langkah as $i => $l)
        <div class="pld-step {{ $l['keadaan'] }}">
          <span class="dot">
            @if ($l['keadaan'] === 'selesai')✓@else{{ $i + 1 }}@endif
          </span>
          <span>{{ $l['nama'] }}</span>
        </div>
      @endforeach
    </div>
  @endif

  {{-- ============================================================
       ACCORDION — Data pendaftaran (selalu ada)
       ============================================================ --}}
  <details class="pld-acc">
    <summary>{{ $belumBayar ? 'Data Pendaftaran' : 'Ringkasan Pendaftaran' }}</summary>
    <div class="isi">
      <div class="pld-info">
        <span class="label">No. Registrasi</span>
        <span class="nilai">{{ $pendaftaran->id_pendaftaran }}</span>
      </div>
      <div class="pld-info">
        <span class="label">Tanggal Daftar</span>
        <span class="nilai">{{ optional($pendaftaran->tgl_daftar)->translatedFormat('j F Y') }}</span>
      </div>
      <div class="pld-info">
        <span class="label">Email</span>
        <span class="nilai">{{ $pendaftaran->email }}</span>
      </div>
      <div class="pld-info">
        <span class="label">WhatsApp</span>
        <span class="nilai">{{ $pendaftaran->no_kontak }}</span>
      </div>
      <div class="pld-info">
        <span class="label">Kategori</span>
        <span class="nilai">{{ $pendaftaran->kategori_peserta_label }}</span>
      </div>
      {{-- Tipe pendaftaran ditampilkan supaya jelas jalur masuknya. Untuk
           on-the-spot ditambahkan keterangan singkat, karena pendaftar yang
           melihat halaman ini dari rumah wajar bertanya-tanya kenapa
           pendaftarannya tercatat "di lokasi".

           Kolom ots_by SENGAJA tidak ditampilkan: itu NIK panitia yang
           menginput, dan tidak ada gunanya bagi pendaftar. --}}
      <div class="pld-info">
        <span class="label">Tipe Pendaftaran</span>
        <span class="nilai">
          {{ $pendaftaran->tipe_pendaftaran_label }}
          @if ($pendaftaran->pendaftaran_on_the_spot)
            <small style="display:block;font-size:.7rem;color:var(--ink-faint)">
              Dicatat panitia di lokasi acara
              @if ($pendaftaran->ots_at)
                pada {{ $pendaftaran->ots_at->translatedFormat('j F Y, H.i') }} WIB
              @endif
            </small>
          @endif
        </span>
      </div>
      <div class="pld-info">
        <span class="label">Kota / Sekolah</span>
        <span class="nilai">Sekolah Rabbani {{ $pendaftaran->kota }}</span>
      </div>
      <div class="pld-info">
        <span class="label">Unit Sekolah</span>
        <span class="nilai">{{ $pendaftaran->unit_nama ?: $pendaftaran->unit }}</span>
      </div>
      @if ($pendaftaran->punya_kelas)
        <div class="pld-info">
          <span class="label">Kelas</span>
          <span class="nilai">{{ $pendaftaran->kelas }}</span>
        </div>
      @endif
    </div>
  </details>

  {{-- ============================================================
       ACCORDION — Data peserta
       ============================================================ --}}
  <details class="pld-acc">
    <summary>Data Peserta ({{ $pendaftaran->jumlah_peserta }} orang)</summary>
    <div class="isi">
      @foreach ($pendaftaran->peserta as $i => $p)
        <div class="pld-info">
          <span class="label">
            Peserta {{ $i + 1 }}
            @if ($terverifikasi && $p->is_hadir)
              <span class="lencana lencana-hadir" style="margin-left:4px">Hadir</span>
            @endif
          </span>
          <span class="nilai">{{ $p->nama_lengkap }}</span>
        </div>
      @endforeach
      <p class="pld-empty" style="margin-top:12px;font-style:normal;color:var(--ink-soft);font-size:.78rem">
        Setiap peserta menerima <strong>satu Kit Macrame</strong>
        @if ($pendaftaran->kategori_peserta === 'internal')
          — diserahkan melalui Wali Kelas.
        @else
          — diambil di unit Sekolah Rabbani pilihan Anda.
        @endif
      </p>
    </div>
  </details>

  {{-- ============================================================
       ACCORDION — Rincian pembayaran
       ============================================================ --}}
  <details class="pld-acc">
    <summary>{{ $sudahBayar ? 'Rincian yang Sudah Dibayar' : 'Rincian Biaya' }}</summary>
    <div class="isi">
      <div class="pld-info">
        <span class="label">
          Biaya Pendaftaran<br>
          <small style="font-size:.7rem;color:var(--ink-faint)">
            {{ $pendaftaran->jumlah_peserta }} × {{ $rupiah((float) $pendaftaran->biaya_pendaftaran / max(1, $pendaftaran->jumlah_peserta)) }}
          </small>
        </span>
        <span class="nilai">{{ $rupiah($pendaftaran->biaya_pendaftaran) }}</span>
      </div>
      <div class="pld-info">
        <span class="label">Donasi Palestine Day</span>
        <span class="nilai">{{ $rupiah($pendaftaran->nominal_donasi) }}</span>
      </div>
      <div class="pld-info">
        <span class="label">Kontribusi Operasional</span>
        <span class="nilai">{{ $rupiah($pendaftaran->kontribusi_operasional) }}</span>
      </div>
      <div class="pld-info">
        <span class="label" style="font-weight:700;color:var(--ink)">Total tanpa kode unik</span>
        <span class="nilai">{{ $rupiah($tanpaKode) }}</span>
      </div>
      <div class="pld-info">
        <span class="label">Kode unik</span>
        <span class="nilai">+ {{ $rupiah((int) $pendaftaran->kode_unik) }}</span>
      </div>
      <div class="pld-info" style="border-top:2px solid var(--line);margin-top:4px;padding-top:14px">
        <span class="label" style="font-weight:800;color: var(--c-teks)">Total Pembayaran</span>
        <span class="nilai" style="font-weight:800;color: var(--c-teks)">{{ $rupiah($total) }}</span>
      </div>

      @if ($pendaftaran->tgl_konfirmasi)
        <p class="pld-empty" style="margin-top:12px;font-style:normal;color:var(--ink-soft);font-size:.78rem">
          Diverifikasi panitia pada
          {{ $pendaftaran->tgl_konfirmasi->translatedFormat('j F Y, H.i') }} WIB.
        </p>
      @endif
    </div>
  </details>

  {{-- ============================================================
       ACCORDION — Info hari-H (HANYA kalau ada isi)
       ============================================================ --}}
  @if ($terverifikasi && $hariHAdaIsi)
    <details class="pld-acc">
      <summary>Persiapan Hari Pelaksanaan</summary>
      <div class="isi">
        @if (filled($hariHTanggal))
          <div class="pld-info"><span class="label">Tanggal</span><span class="nilai">{{ $hariHTanggal }}</span></div>
        @endif
        @if (filled($hariHJam))
          <div class="pld-info"><span class="label">Waktu</span><span class="nilai">{{ $hariHJam }}</span></div>
        @endif
        @if (filled($hariHLokasi))
          <div class="pld-info"><span class="label">Lokasi</span><span class="nilai">{{ $hariHLokasi }}</span></div>
        @endif
        <div class="pld-info">
          <span class="label">Registrasi ulang</span>
          <span class="nilai">Pindai barcode di meja registrasi</span>
        </div>

        @if ($hariHDibawa)
          <div style="margin-top:14px">
            <div style="font-size:.75rem;font-weight:700;color:var(--ink);margin-bottom:8px;letter-spacing:.02em">
              Yang perlu dibawa
            </div>
            <ul style="margin:0;padding-left:18px;font-size:.83rem;color:var(--ink-soft);line-height:1.7">
              @foreach ($hariHDibawa as $barang)
                <li>{{ $barang }}</li>
              @endforeach
            </ul>
          </div>
        @endif

        @if (filled($hariHCatatan))
          <p style="margin-top:14px;font-size:.78rem;color:var(--ink-soft);background:var(--c-bg);padding:10px 12px;border-radius:9px;border-left:3px solid var(--c);line-height:1.6">
            {{ $hariHCatatan }}
          </p>
        @endif
      </div>
    </details>
  @endif

  {{-- ============================================================
       ACCORDION — Kit Macrame (hanya setelah bayar)
       ============================================================ --}}
  @if ($sudahBayar)
    <details class="pld-acc">
      <summary>Kit Macrame</summary>
      <div class="isi">
        <p style="margin:0 0 12px;font-size:.83rem;color:var(--ink-soft);line-height:1.55">
          @if ($terverifikasi)
            Pembayaran terverifikasi — kit sudah bisa diserahkan.
          @else
            Kit diserahkan setelah panitia memverifikasi pembayaran Anda.
          @endif
        </p>
        <div class="pld-info">
          <span class="label">Cara pengambilan</span>
          <span class="nilai">
            @if ($pendaftaran->kategori_peserta === 'internal')
              Lewat Wali Kelas
            @else
              Diambil di unit pilihan Anda
            @endif
          </span>
        </div>
        <div class="pld-info">
          <span class="label">Unit</span>
          <span class="nilai">{{ $pendaftaran->unit_nama ?: $pendaftaran->unit }}</span>
        </div>
        <div class="pld-info">
          <span class="label">Jumlah</span>
          <span class="nilai">{{ $pendaftaran->jumlah_peserta }} kit (1 per peserta)</span>
        </div>
      </div>
    </details>
  @endif

  {{-- ============================================================
       CATATAN KAKI
       ============================================================ --}}
  <div class="pld-card" style="margin-top:20px;background:transparent;border-style:dashed">
    <p style="margin:0;font-size:.8rem;color:var(--ink-soft);line-height:1.6;text-align:center">
      Butuh buka halaman ini lagi nanti?
      <a href="{{ route('pld2026.histori.form') }}" style="color: var(--c-teks);font-weight:700;text-decoration:none">
        Minta tautan lewat email →
      </a>
    </p>
  </div>

</div>

{{-- ============================================================
     STICKY CTA — hanya saat menunggu pembayaran (angka sinkron)
     ============================================================ --}}
@if ($belumBayar && $angka['pas'])
  {{-- data-status diteruskan ke bilah karena ia SAUDARA .pld-page, bukan
       anaknya — jadi --c-bg/--c-bd yang dipasang di .pld-page tidak menurun
       ke sini, dan pil kendala di dalamnya kehilangan latarnya. --}}
  <div class="pld-sticky" data-status="{{ $status }}">
    {{-- Tautan kendala ditaruh DI DALAM bilah, bukan sebagai elemen melayang
         terpisah. Dulu ia position:fixed dengan latar transparan, jadi ia
         menumpuk di atas gambar QRIS dan sulit dibaca. Di sini ia memakai
         latar bilah dan tidak lagi menutupi isi halaman. --}}
    <div class="pld-kendala">
      <button type="button" id="btn-buka-kendala">Ada kendala saat pembayaran? <span class="petunjuk">Klik di sini</span></button>
    </div>

    {{-- Konfirmasi tidak lagi lewat confirm() bawaan peramban. Atribut
         onsubmit sengaja tidak dipakai: ia harus menjawab true/false
         seketika, sedangkan dialog SweetAlert baru menjawab belakangan.
         Penanganannya ada di @push('skrip') di bagian bawah berkas ini.

         data-total dipakai dialog supaya nominalnya ditulis sekali saja —
         di sini — dan tidak digandakan sebagai teks di dalam JavaScript. --}}
    <form method="POST"
          id="form-konfirmasi-transfer"
          data-total="{{ $rupiah($total) }}"
          action="{{ route('pld2026.pendaftaran.konfirmasi', $pendaftaran->id_pendaftaran) }}">
      @csrf
      <input type="hidden" name="email" value="{{ $pendaftaran->email }}">
      <button type="submit" class="pld-btn pld-btn-hijau">✓ Saya sudah transfer</button>
    </form>
  </div>
@endif

{{-- ============================================================
     MODAL — Form kendala
     ============================================================ --}}
@if ($belumBayar && $angka['pas'])
  {{-- data-status diteruskan ke sini karena modal berada DI LUAR .pld-page.
       Tanpa itu --c tidak terdefinisi di dalamnya, dan cincin fokus medan
       nominal (yang memakai var(--c)) tidak muncul. --}}
  <div class="pld-modal-backdrop" id="modal-kendala"
       data-status="{{ $status }}"
       data-open="{{ session('buka_form_masalah') ? '1' : '0' }}">
    <div class="pld-modal" style="position:relative">
      <button type="button" class="tutup" data-tutup-modal aria-label="Tutup">×</button>

      <h2>Permasalahan Saat Pembayaran</h2>
      <p class="ket">
        Isi berapa nominal yang <strong>benar-benar</strong> Anda bayarkan. Setelah
        dikirim, Anda akan diarahkan ke WhatsApp panitia — lampirkan foto bukti bayar
        di percakapan itu.
      </p>

      @if (session('errors') && session('errors')->has('nominal_dibayar'))
        <div class="pld-alert pld-alert-error" style="margin:0 0 14px">
          {{ session('errors')->first('nominal_dibayar') }}
        </div>
      @endif

      <form method="POST" action="{{ route('pld2026.pendaftaran.permasalahan', $pendaftaran->id_pendaftaran) }}">
        @csrf
        <input type="hidden" name="email" value="{{ $pendaftaran->email }}">

        <div class="pld-field">
          <label for="nominal_dibayar">Nominal yang dibayarkan <span class="wajib">*</span></label>
          <input type="text" name="nominal_dibayar" id="nominal_dibayar"
                 inputmode="numeric" autocomplete="off" data-uang
                 value="{{ old('nominal_dibayar') }}" placeholder="Contoh: 15230" required>
          <p class="bantuan">Nominal seharusnya {{ $rupiah($total) }}.</p>
        </div>

        <div class="pld-field">
          <label for="catatan_bayar">Catatan <span class="opsional">(opsional)</span></label>
          <textarea name="catatan_bayar" id="catatan_bayar" rows="3" maxlength="500"
                    placeholder="Contoh: terpotong biaya admin / salah ketik nominal">{{ old('catatan_bayar') }}</textarea>
        </div>

        <button type="submit" class="pld-btn pld-btn-utama">
          Kirim &amp; Lanjut ke WhatsApp
        </button>
      </form>
    </div>
  </div>
@endif

{{-- ============================================================
     FULLSCREEN BARCODE
     ============================================================ --}}
<div class="pld-fs" id="fs-barcode" data-open="0">
  <button type="button" class="tutup-fs" data-tutup-fs aria-label="Tutup">×</button>
  <div class="fs-nama" id="fs-nama"></div>
  <div class="fs-barcode" id="fs-slot"></div>
  <div class="fs-muatan" id="fs-muatan"></div>
  <p class="fs-tip">Naikkan kecerahan layar bila barcode sulit terpindai.</p>
</div>

{{-- ============================================================
     TOAST copy feedback
     ============================================================ --}}
<div class="pld-toast" id="pld-toast">Tersalin</div>

@endsection

@push('skrip')
{{-- SweetAlert2 untuk dialog konfirmasi. Versi dan CDN-nya sengaja disamakan
     dengan yang sudah dipakai modul 2025 (resources/views/pendaftaran.blade.php)
     supaya tidak ada dua versi pustaka yang beredar di satu aplikasi.

     Tanpa defer/async: skrip di bawahnya memeriksa `typeof Swal`, dan
     pemeriksaan itu harus melihat hasil akhirnya — sudah termuat atau gagal
     sama sekali — bukan keadaan "masih dimuat". --}}
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.all.min.js"></script>
<script>
(function () {
  'use strict';

  /* ============================================================
     KERANGKA MUAT TIKET
     ============================================================
     Denyutnya dipasang lewat CSS dan berhenti sendiri saat kelas 'siap'
     ditambahkan. Skrip ini ada di akhir halaman, jadi tiketnya bisa saja
     sudah selesai diunduh sebelum baris ini berjalan — karena itu
     'complete' diperiksa lebih dulu. Tanpa pemeriksaan itu, pendengar
     'load' tidak pernah dipanggil untuk gambar yang sudah termuat dan
     kerangkanya berdenyut selamanya di atas tiket yang sudah tampil. */
  document.querySelectorAll('.pld-tiket .tiket-gambar').forEach(function (img) {
    var bingkai = img.closest('.bingkai-tiket');

    function siap() {
      img.classList.add('siap');
      if (bingkai) bingkai.classList.add('siap');
    }

    if (img.complete && img.naturalWidth > 0) { siap(); return; }

    img.addEventListener('load', siap);

    // Gagal muat pun kerangkanya harus berhenti. Kalau tidak, yang tersisa
    // adalah kotak berdenyut tanpa penjelasan; dengan ini alt gambarnya
    // yang tampil, dan itu setidaknya memberi tahu ada yang salah.
    img.addEventListener('error', siap);
  });

  /* ============================================================
     Copy button (total, kode unik, nomor registrasi)
     ============================================================ */
  const toast = document.getElementById('pld-toast');
  function showToast(msg) {
    if (!toast) return;
    toast.textContent = msg || 'Tersalin';
    toast.setAttribute('data-show', '1');
    clearTimeout(toast._t);
    toast._t = setTimeout(() => toast.removeAttribute('data-show'), 1600);
  }

  async function copyText(text) {
    try {
      if (navigator.clipboard && window.isSecureContext) {
        await navigator.clipboard.writeText(text);
        return true;
      }
      // Fallback: input + execCommand
      const ta = document.createElement('textarea');
      ta.value = text;
      ta.style.position = 'fixed';
      ta.style.opacity = '0';
      document.body.appendChild(ta);
      ta.select();
      document.execCommand('copy');
      document.body.removeChild(ta);
      return true;
    } catch (e) {
      return false;
    }
  }

  document.querySelectorAll('[data-copy]').forEach(function (btn) {
    btn.addEventListener('click', async function () {
      const val = btn.getAttribute('data-copy');
      const ok = await copyText(val);
      if (ok) {
        showToast('Tersalin: ' + val);
        btn.classList.add('copied');
        const original = btn.innerHTML;
        btn.innerHTML = '✓ Tersalin';
        setTimeout(function () {
          btn.classList.remove('copied');
          btn.innerHTML = original;
        }, 1600);
      } else {
        showToast('Gagal menyalin');
      }
    });
  });

  /* ============================================================
     Modal kendala
     ============================================================ */
  const modalKendala = document.getElementById('modal-kendala');
  const btnBuka = document.getElementById('btn-buka-kendala');
  if (modalKendala && btnBuka) {
    btnBuka.addEventListener('click', function () {
      modalKendala.setAttribute('data-open', '1');
      document.body.style.overflow = 'hidden';
    });
    modalKendala.querySelectorAll('[data-tutup-modal]').forEach(function (b) {
      b.addEventListener('click', closeKendala);
    });
    modalKendala.addEventListener('click', function (e) {
      if (e.target === modalKendala) closeKendala();
    });
    if (modalKendala.getAttribute('data-open') === '1') {
      document.body.style.overflow = 'hidden';
    }
  }
  function closeKendala() {
    if (!modalKendala) return;
    modalKendala.setAttribute('data-open', '0');
    document.body.style.overflow = '';
  }

  /* ============================================================
     Format uang (reuse partial yang sudah ada)
     ============================================================ */
  @include('pld2026._uang-baru')

  const inpNominal = document.getElementById('nominal_dibayar');
  if (inpNominal && typeof pasangUang === 'function') {
    pasangUang(inpNominal);
    if (inpNominal.form) {
      inpNominal.form.addEventListener('submit', function () {
        if (typeof kupasUang === 'function') kupasUang(inpNominal);
      });
    }
  }

  /* ============================================================
     Barcode fullscreen
     ============================================================ */
  const fs = document.getElementById('fs-barcode');
  const fsSlot = document.getElementById('fs-slot');
  const fsNama = document.getElementById('fs-nama');
  const fsMuatan = document.getElementById('fs-muatan');

  document.querySelectorAll('[data-fs-barcode]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      const srcId = btn.getAttribute('data-html-id');
      const tpl = document.getElementById(srcId);
      if (!tpl || !fs) return;

      fsNama.textContent = btn.getAttribute('data-nama') || '';
      fsMuatan.textContent = btn.getAttribute('data-muatan') || '';
      fsSlot.innerHTML = '';
      fsSlot.appendChild(tpl.content.cloneNode(true));
      fs.setAttribute('data-open', '1');
      document.body.style.overflow = 'hidden';

      // Wake lock (bila didukung) — supaya layar tidak mati saat dipindai
      if ('wakeLock' in navigator) {
        navigator.wakeLock.request('screen').catch(function () {});
      }
    });
  });

  if (fs) {
    fs.querySelectorAll('[data-tutup-fs]').forEach(function (b) {
      b.addEventListener('click', function () {
        fs.setAttribute('data-open', '0');
        fsSlot.innerHTML = '';
        document.body.style.overflow = '';
      });
    });
    fs.addEventListener('click', function (e) {
      if (e.target === fs) {
        fs.setAttribute('data-open', '0');
        fsSlot.innerHTML = '';
        document.body.style.overflow = '';
      }
    });
  }

  /* Bilah sticky kini tidak punya JS sama sekali: ia selalu tampil lewat CSS,
     tidak lagi muncul/hilang mengikuti arah gulir. Lihat aturan .pld-sticky. */

  /* ============================================================
     Konfirmasi "Saya sudah transfer"

     Menggantikan confirm() bawaan peramban, yang tidak bisa diberi gaya,
     tidak bisa memuat teks tebal, dan di ponsel muncul sebagai kotak polos
     yang gampang ditekan "OK" tanpa dibaca — padahal isinya menyangkut
     nominal transfer.

     Bila SweetAlert gagal dimuat (CDN diblokir jaringan kantor, koneksi
     putus), penangan ini menyerah dan form terkirim seperti sedia kala.
     Karena itu `typeof Swal` diperiksa DI DALAM handler, bukan di luar:
     dengan begitu tidak ada keadaan di mana tombolnya mati total dan
     pendaftar kehilangan satu-satunya jalan menyelesaikan pembayaran.
     ============================================================ */
  const formKonfirmasi = document.getElementById('form-konfirmasi-transfer');
  if (formKonfirmasi) {
    formKonfirmasi.addEventListener('submit', function (e) {
      if (typeof Swal === 'undefined') return;

      e.preventDefault();

      Swal.fire({
        icon: 'question',
        title: 'Sudah transfer?',
        html: 'Pastikan Anda sudah transfer tepat' +
              '<div style="font-size:1.35em;font-weight:800;color:#3d2b1f;margin:6px 0">' +
              formKonfirmasi.dataset.total +
              '</div>' +
              '<div style="font-size:.85em;color:#6b5b4d;line-height:1.5">' +
              'Termasuk kode unik tiga digit terakhir, supaya panitia bisa mencocokkan otomatis.' +
              '</div>',
        confirmButtonText: 'Ya, sudah transfer',
        cancelButtonText: 'Belum',
        showCancelButton: true,
        reverseButtons: true,
        // Warnanya disamakan dengan tombol hijau di bilah sticky, supaya
        // dialog terasa lanjutan dari tombol yang baru saja ditekan.
        confirmButtonColor: '#10b981',
        cancelButtonColor: '#9a8877',
        // Enter kedua membatalkan, bukan mengonfirmasi: salah konfirmasi di
        // sini membuat panitia mengejar pembayaran yang tidak pernah masuk.
        focusCancel: true
      }).then(function (hasil) {
        // form.submit() melewati peristiwa submit, jadi handler ini tidak
        // terpanggil ulang — tidak ada risiko berputar tanpa henti.
        if (hasil.isConfirmed) formKonfirmasi.submit();
      });
    });
  }

  /* ============================================================
     Esc menutup modal apapun
     ============================================================ */
  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') {
      if (modalKendala && modalKendala.getAttribute('data-open') === '1') closeKendala();
      if (fs && fs.getAttribute('data-open') === '1') {
        fs.setAttribute('data-open', '0');
        fsSlot.innerHTML = '';
        document.body.style.overflow = '';
      }
    }
  });
})();
</script>
@endpush