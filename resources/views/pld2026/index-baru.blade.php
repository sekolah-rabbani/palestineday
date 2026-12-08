{{--
|--------------------------------------------------------------------------
| Palestine Day 2026 — Landing Page
|--------------------------------------------------------------------------
| Halaman ini memakai layout bersama modul (pld2026.layout), sama seperti
| halaman pendaftaran dan histori. Yang tinggal di sini hanya yang memang
| khusus landing page: bilah mikro, hero, #daftar, dan CSS-nya.
| Header, footer, container, skrip menu, dan modal FAQ datang dari layout.
|
| ATURAN YANG DIJAGA DI SINI
|   * Tidak ada nominal, nomor telepon, alamat, atau path aset yang ditulis
|     langsung — semuanya datang dari config/pld2026.php lewat controller.
|   * Tidak ada foto kegiatan. Folder aset 2026 belum berisi foto resmi, dan
|     halaman yang menampilkan gambar rusak lebih buruk daripada halaman yang
|     tidak menampilkan gambar sama sekali. Ornamen di sini murni CSS/SVG;
|     begitu panitia menyerahkan foto resmi, tinggal ganti .swatch menjadi
|     <img>.
|   * Satu-satunya media luar adalah video tutorial YouTube, dan ID-nya pun
|     datang dari config/pld2026.php. Bloknya hilang sendiri kalau ID itu
|     dikosongkan.
|   * Seluruh tautan memakai route() bernama. Halaman ini akan ikut pindah
|     sendiri saat modul 2026 dipromosikan dari /pld2026 ke root.
|   * Statistik boleh null (database live mati / belum ada data) — bloknya
|     disembunyikan, halaman tetap ter-render utuh.
|
| CATATAN CSS
|   Blok gaya di bawah dikirim ke layout lewat stack "kepala", dan stack itu
|   dirender SETELAH <style> milik layout. Jadi saat specificity-nya sama,
|   aturan di sini yang menang — itulah yang dipakai .main-container di bawah
|   untuk menimpa padding layout.
|--------------------------------------------------------------------------
--}}
@extends('pld2026.layout-baru')

@section('judul', 'Palestine Day 2026 — Menyimpul Kebersamaan, Mengikat Persaudaraan')
@section('subjudul', 'Beranda')

@push('kepala')
<meta name="description" content="Palestine Day 2026 — Menyimpul Kebersamaan, Mengikat Persaudaraan. Aksi Makrame serentak bersama Sekolah Rabbani untuk pemecahan rekor MURI." />
<style>
  /* Header dan bilah mikro sama-sama sticky, jadi tinggi keduanya harus
     dikompensasi saat melompat ke #daftar — tanpa ini judul section tujuannya
     tertutup di balik keduanya. */
  [id]{scroll-margin-top:110px}
  ::-webkit-scrollbar{display:none}

  /* CONTAINER UTAMA — menimpa aturan layout */
  .main-container{
    /* ruang untuk tombol CS yang mengambang. Tombolnya sendiri sedang
       dimatikan; kalau memang tidak akan dihidupkan, baris ini dan
       .cs-mengambang bisa dihapus bersama-sama. */
    padding-bottom:96px;
  }

  /* ---------------------------------------------------------------
     BILAH MIKRO — status acara + pintasan daftar
     --------------------------------------------------------------- */
  .bilah-mikro{
    position:sticky;top:53px;z-index:30;
    display:flex;align-items:center;justify-content:space-between;gap:10px;
    padding:9px 16px;
    background:rgba(255,255,255,.92);
    backdrop-filter:blur(10px);-webkit-backdrop-filter:blur(10px);
    border-bottom:1px solid var(--fiber-100);
  }
  /* nowrap + flex:0 0 auto: di lebar 360px bilah ini cuma punya 328px,
     sedangkan isinya butuh ~360px — tanpa keduanya lencana ini menyusut dan
     "Pendaftaran Dibuka" patah jadi dua baris. Tinggi bilah tidak bertambah
     karenanya: .ket di sebelahnya memang sudah dua baris dan dia yang
     menentukan tinggi. */
  .lencana-live{
    display:inline-flex;align-items:center;gap:5px;flex:0 0 auto;white-space:nowrap;
    background:var(--fiber-100);border-radius:999px;padding:4px 9px;
    font-size:.63rem;font-weight:700;color:var(--fiber-800);
  }
  .lencana-live i{width:6px;height:6px;border-radius:50%;background:var(--flag-merah);display:block}
  /* .ket memuat hitung mundur gaya stopwatch. Monospace + tabular-nums:
     angka yang lebarnya tetap adalah yang membuatnya terbaca sebagai
     stopwatch, sekaligus mencegah bilah ini bergeser-geser tiap detik —
     ruang sisa di sini cuma 48-105px, dan satu digit yang melebar saja
     sudah cukup untuk mendorong tombol "Daftar" di sebelahnya.
     Efek "menyala"-nya dipasang lewat text-shadow, BUKAN dengan
     memperbesar font: text-shadow tidak memakan lebar sama sekali, jadi
     ia bisa masuk tanpa menggeser lencana dan tombol di sebelahnya.
     Warnanya dinaikkan dari --muted ke --purple-teks: angka ini yang jadi
     penanda waktu, bukan lagi keterangan pelengkap. */
  .bilah-mikro .ket{
    font-size:.72rem;color:var(--purple-teks);font-weight:800;
    font-variant-numeric:tabular-nums;
    font-family:ui-monospace,SFMono-Regular,Menlo,Consolas,monospace;
    text-shadow:0 0 7px rgba(216,141,255,.85), 0 0 2px rgba(92,47,143,.35);
  }
  .bilah-mikro .pintasan{
    padding:6px 12px;border-radius:999px;text-decoration:none;
    background:var(--accent);color:var(--accent-teks);
    font-size:.68rem;font-weight:700;white-space:nowrap;
  }
  /* .ket tidak boleh menyusut di bawah lebar angkanya. Sejak detik ikut
     ditampilkan, min-content-nya adalah "22:58:53" (~48px) — satu kata utuh
     yang tidak bisa dipatahkan. Tanpa flex:0 0 auto, flexbox tetap
     menyusutkannya sampai 44px di layar 320px dan sisa angkanya terpotong
     di bawah tombol. Dengan ini ruangnya dipinjam dari tetangga, bukan
     dipotong dari angka. */
  .bilah-mikro .ket{flex:0 0 auto}
  /* Di bawah 380px ruang 288px (layar 320px) tidak lagi cukup untuk
     lencana + timer + tombol sekaligus: isinya ~310px. Ketiganya dikecilkan
     bersama-sama, bukan salah satu dikorbankan — "Pendaftaran Dibuka" tetap
     terbaca utuh, angka detik tetap tampil, dan tombolnya tetap menyebut
     nominal. Ukuran ini menyisakan ~13px. */
  @media (max-width:380px){
    .bilah-mikro{gap:6px;padding:9px 12px}
    .lencana-live{gap:4px;padding:4px 7px;font-size:.57rem}
    .bilah-mikro .ket{font-size:.56rem}
    .bilah-mikro .pintasan{padding:6px 9px;font-size:.63rem}
  }

  /* ---------------------------------------------------------------
     HERO
     --------------------------------------------------------------- */
  /* Warna dasar hero. Ini juga yang tersisa di bawah pita foto.
     Tidak ada lagi padding-top raksasa: ruang untuk fotonya sekarang
     disediakan .hero-foto sendiri, yang ikut arus di paling atas. */
  /* Bidang hero memakai pink dari palet, memudar ke krem halaman di
     bawahnya — persis contoh §6 panduan ("section hero dengan background
     #FFA6BE"). Memudar, bukan rata: pita fotonya menutupi bagian atas, jadi
     yang terlihat cuma paruh bawah bidang ini, dan pink penuh di situ akan
     bertabrakan dengan warna kain di fotonya.
     isolation:isolate + ::before ber-z-index negatif = hiasannya duduk di
     atas latar tapi di bawah seluruh isi, tanpa satu pun elemen isi perlu
     diberi z-index (lihat penjelasan lengkapnya di layout-baru). */
  .hero{margin:14px 16px 0;padding:0 16px 18px;border-radius:var(--radius);
    position:relative;isolation:isolate;overflow:hidden;
    background:linear-gradient(168deg, var(--pld-pink) 0%, #FFD0DC 30%, var(--pld-krem) 86%);
    box-shadow:var(--shadow-kartu);display:flex;flex-direction:column;gap:14px;
  }
  /* Empat bentuk dari panduan, diletakkan di jalur yang tidak ditempati
     tulisan: dua di kanan (badge MURI sudah duduk di kanan atas), dua di
     kiri. Yang paling bawah sengaja ditaruh jauh dari tombol "Daftar" di
     bagian bawah hero supaya tidak menyamarkan tulisan tombolnya. */
  .hero::before{
    content:'';position:absolute;inset:0;z-index:-1;pointer-events:none;
    background-repeat:no-repeat;
    background-image:url('{{ asset('assets/images/pld2026/shapes/shape_4.png') }}'),url('{{ asset('assets/images/pld2026/shapes/shape_8.png') }}'),url('{{ asset('assets/images/pld2026/shapes/shape_9.png') }}');
    /* Titiknya memakai PERSEN dari tinggi hero, bukan piksel dari atas:
       hero diawali pita foto yang tingginya sama dengan lebar kartu, jadi
       angka piksel apa pun akan mendarat di dalam foto begitu lebar layar
       berubah — dan di situ bentuknya tidak akan terlihat sama sekali karena
       foto menutupinya. */
    background-position:right -34px top 56%,left -38px top 68%,right -30px top 82%;
    background-size:104px 104px,92px 92px,76px 76px;
    opacity:.5;
  }
  /* Pita foto hero. Tingginya sengaja DISAMAKAN dengan lebarnya, karena
     gambar dari panitia berbentuk 1:1 (4096x4096). Selama pitanya juga
     persegi, background-size:cover memasang gambarnya persis pas — tidak ada
     bagian yang terpotong dan tidak ada yang diperbesar.
     Sebelumnya pita ini pipih (300px di kartu selebar 358-448px) sedangkan
     gambarnya di-cover ke situ: di ponsel 16% bawahnya hilang, di desktop
     sampai 33% — subjek yang ada di tengah foto ikut terpotong. Menaikkan
     tingginya jadi 400px pun tidak memperbaiki apa pun; yang menentukan
     adalah perbandingan sisi, bukan tingginya.
     margin negatif menariknya menembus padding .hero supaya tepinya rata
     dengan tepi kartu; sudut atasnya tetap bulat karena .hero memakai
     overflow:hidden.
     Gambarnya boleh lebih dari satu dan berganti sendiri, jadi tiap gambar
     dapat satu <span> di dalam sini dan lapisan-lapisan itu bertukar
     opacity. Mask-nya dipasang per lapisan, bukan di .hero-foto: mask hanya
     bisa mengenai satu lapisan, dan mask di .hero-foto akan ikut menghapus
     selubung ::after-nya juga.
     Selubung putih dipasang di ::after, bukan di tiap gambar: dengan begitu
     ia menutupi lapisan mana pun yang sedang tampil, termasuk saat dua
     gambar sedang bersilang. */
  .hero > .hero-foto{
    position:relative;z-index:0;
    margin:0 -16px;
    aspect-ratio:1 / 1;
    /* Pita ini bisa digeser kiri/kanan, jadi ia harus menerima sentuhan —
       dulu pointer-events:none supaya ia benar-benar cuma hiasan.
       touch-action:pan-y menyerahkan gulir vertikal ke peramban dan
       menyisakan gerakan mendatar untuk skrip; tanpa itu, menggeser pita
       ikut menyeret halaman. */
    pointer-events:auto;touch-action:pan-y;cursor:grab;
  }
  .hero-foto:active{cursor:grabbing}
  /* Rangka pemuat. Opacity-nya 0 di keadaan dasar, jadi kalau JavaScript mati
     ia memang tidak pernah muncul dan gambar pertama langsung terlihat.
     Skrip yang menyalakannya lewat kelas .memuat, lalu melepas kelas itu
     begitu ada gambar yang benar-benar siap dipasang. */
  .hero-foto::before{
    content:'';position:absolute;inset:0;
    background:linear-gradient(100deg, var(--fiber-100) 30%, #fff 50%, var(--fiber-100) 70%);
    background-size:220% 100%;
    opacity:0;transition:opacity .45s ease;
  }
  .hero-foto.memuat::before{
    opacity:1;
    animation:rangka-jalan 1.4s ease-in-out infinite;
  }
  @keyframes rangka-jalan{
    from{background-position:120% 0}
    to{background-position:-20% 0}
  }
  .hero-foto span{
    position:absolute;inset:0;display:block;opacity:0;
    background-position:center center;background-size:cover;background-repeat:no-repeat;
    transition:opacity 1.2s ease;
    /* 10% terbawah sudah masuk pemudar, jadi sambungan ke gradien di bawah
       pita tidak pernah terlihat sebagai patahan. Angkanya 90%, bukan 85%:
       pada 85% sisa 15% terakhir masih terlalu terang tepat di tepinya. */
    -webkit-mask-image:linear-gradient(180deg,#000 0%,#000 65%,transparent 100%);
    mask-image:linear-gradient(180deg,#000 0%,#000 65%,transparent 100%);
  }
  /* .tampil dipasang dari server pada gambar pertama, bukan dari skrip.
     Jadi pita hero sudah terlihat sejak paint pertama, dan tetap terlihat
     kalau JavaScript mati atau diblokir. */
  .hero-foto span.tampil{opacity:1}
  .hero-foto::after{
    content:'';position:absolute;inset:0;
    background:linear-gradient(180deg, rgba(255,255,255,.06) 0%, rgba(255,255,255,.28) 100%);
  }
  .hero > *{position:relative;z-index:1}
  /* Logo MURI di sudut kanan atas hero. Diletakkan absolute supaya tidak
     menggeser satu pun elemen yang sudah ada; z-index 2 agar tetap di atas
     konten yang datang belakangan di DOM. */
  .logo-muri{position:absolute;top:14px;right:14px;width:68px;height:auto;z-index:2;pointer-events:none}

  /* nowrap: lencana ini harus tetap satu baris. Isinya ~250px sedangkan hero
     cuma menyediakan 296px di layar 360px — jadi ia muat, tapi mepet, dan
     tanpa nowrap ia patah jadi dua baris begitu ada sedikit saja perubahan
     lebar atau font. Kalau padding-top hero dikecilkan sampai lencana ini
     sebaris dengan .logo-muri (68px + 14px), pindahkan logonya atau siapkan
     ruang di kanan — nowrap tidak akan menyusut sendiri. */
  .lencana-muri{
    align-self:flex-start;display:inline-flex;align-items:center;gap:6px;white-space:nowrap;
    background:rgba(255,255,255,.92);border-radius:999px;padding:6px 12px;
    font-size:.65rem;font-weight:700;color:var(--fiber-800);
    box-shadow:0 2px 8px rgba(107,74,43,.1);
    /* Sejak pitanya jadi persegi, lencana ini dan seluruh isi hero di
       bawahnya terdorong turun sejauh tinggi pita. Negatif di sini menarik
       mereka kembali naik supaya sebagian menindih pitanya — seperti sebelum
       pitanya berubah. Angka ini dihitung terhadap gap 14px milik .hero,
       jadi tumpang tindih yang benar-benar terlihat adalah 44-14 = 30px:
       seluruh tinggi lencananya sendiri, yang jatuh tepat di 10% terbawah
       pita yang sudah masuk pemudar. */
    margin-top:-44px;
  }
  /* Di bawah 340px lencana MURI selebar 264px tidak lagi muat di ruang 256px
     milik hero (layar 320px), dan karena nowrap ia akan terpotong tepi kartu.
     Dikecilkan seukuran ini ia kembali muat dengan sisa ~14px. */
  @media (max-width:340px){
    .lencana-muri{font-size:.6rem;padding:6px 10px}
  }
  /* Teks hero duduk di atas pink, bukan di atas krem seperti bagian halaman
     yang lain. Warnanya karena itu digelapkan sendiri di sini: --purple-teks
     dan --fiber-800 hanya dijamin kontras di atas krem, dan di atas pink
     keduanya turun ke sekitar 4:1 — di bawah ambang 4,5:1 untuk teks kecil. */
  .hero h1{font-size:1.72rem;font-weight:400;line-height:1.16;margin:0;color:#4A1533;letter-spacing:0}
  .hero .slogan{font-size:1.05rem;font-weight:400;color:var(--purple-teks);margin:0;display:flex;align-items:center;gap:6px;line-height:1.35}
  .hero .slogan .hati{color:var(--flag-hijau);font-size:1rem}
  .hero .ringkas{font-size:.83rem;color:#40303A;line-height:1.65;margin:0}

  /* Chip jadwal & lokasi */
  .chip-grid{display:grid;grid-template-columns:1fr 1fr;gap:9px}
  .chip{
    background:rgba(255,255,255,.95);border-radius:13px;padding:11px;
    display:flex;flex-direction:column;gap:3px;
    box-shadow:0 2px 8px rgba(107,74,43,.08);
  }
  .chip .judul{font-size:.6rem;font-weight:700;letter-spacing:.07em;text-transform:uppercase;color:var(--purple-teks)}
  .chip .judul.hijau{color:var(--flag-hijau)}
  .chip .isi{font-size:.8rem;font-weight:600;color:var(--dark)}
  .chip .ket{font-size:.68rem;color:var(--muted);line-height:1.4}

  /* Chip "Jadwal Acara" dibuat sedikit menonjol dari chip "Lokasi" — ini
     informasi yang paling dicari pengunjung begitu halaman terbuka. */
  .chip-jadwal{
    background:linear-gradient(150deg,#fff 40%, rgba(92,47,143,.10) 100%);
    border:1px solid rgba(92,47,143,.16);
  }

  /* Tanggal ditampilkan dua lapis: lencana kalender sebagai penarik mata,
     lalu tanggal lengkapnya ditulis utuh — "Sabtu, 14 November 2026" — supaya
     tidak ada pengunjung yang perlu menebak dari potongan. Keduanya memang
     mengulang informasi yang sama; itu disengaja, bukan kelalaian. */
  .isi-hariH{display:flex;align-items:center;gap:7px;margin-top:2px}
  .isi-hariH .daun{
    flex:0 0 auto;width:32px;border-radius:8px;overflow:hidden;
    background:#fff;border:1px solid var(--fiber-100);
    box-shadow:0 2px 6px rgba(107,74,43,.14);
    text-align:center;line-height:1;
  }
  .isi-hariH .daun .bulan-singkat{
    display:block;padding:3px 1px;
    background:var(--flag-hijau);color:#fff;
    font-size:.5rem;font-weight:700;letter-spacing:.06em;text-transform:uppercase;
  }
  .isi-hariH .daun .angka{
    display:block;padding:4px 0 5px;
    font-size:1.05rem;font-weight:800;color:var(--purple-teks);letter-spacing:-.02em;
  }
  .isi-hariH .tanggal{font-size:.67rem;font-weight:700;color:var(--purple-teks);line-height:1.45}

  /* Kotak status pendaftaran */
  .status-box{
    background:rgba(255,255,255,.95);border-radius:13px;padding:11px 12px;
    display:flex;align-items:center;justify-content:space-between;gap:10px;
    box-shadow:0 2px 8px rgba(107,74,43,.08);
  }
  .status-box .kiri{display:flex;align-items:center;gap:10px;min-width:0}
  .status-box .ikon{
    width:34px;height:34px;border-radius:50%;flex:0 0 auto;
    background:var(--accent);display:flex;align-items:center;justify-content:center;
    font-size:1rem;position:relative;
  }
  .status-box .ikon::after{
    content:"";position:absolute;top:0;right:0;width:9px;height:9px;
    border-radius:50%;background:var(--flag-merah);
  }
  .status-box .label{font-size:.63rem;color:var(--muted);display:block}
  .status-box .nilai{font-size:.78rem;font-weight:700;display:block;line-height:1.3}
  .status-box .tautan{
    font-size:.7rem;font-weight:700;color:var(--purple-teks);
    text-decoration:none;white-space:nowrap;flex:0 0 auto;
  }

  /* ---------------------------------------------------------------
     KARTU UMUM
     --------------------------------------------------------------- */
  .blok{margin:14px 16px 0;padding:16px;border-radius:var(--radius);
    background:#fff;box-shadow:var(--shadow-kartu);
    display:flex;flex-direction:column;gap:12px;
  }
  .blok.putih{background:#fff;border:2px solid var(--fiber-100)}
  /* ---------------------------------------------------------------
     WARNA PER BAGIAN
     ---------------------------------------------------------------
     Panduan §5.1: "setiap kotak bisa memiliki warna background yang
     berbeda-beda". Itu yang membuat halaman ini terbaca sebagai susunan
     blok warna, bukan tumpukan kartu putih yang seragam.

     Warnanya ditulis sebagai TINT (campuran warna palet dengan putih),
     bukan warna palet mentahnya: kotak-kotak ini memuat paragraf, dan
     mis. #D4FF7D penuh akan membuat teks di atasnya tidak terbaca.
     Tint-nya diambil dari palet yang sama dengan bentuk hiasannya, jadi
     kotak dan hiasannya selalu senada.

     Kelasnya dipasang di markup (hias-coral, hias-biru, ...), bukan lewat
     :nth-of-type: urutan section di halaman ini pernah berubah, dan
     selektor urutan akan diam-diam menukar semua warnanya kalau itu
     terjadi lagi. */
  .blok.hias-coral{background:#FFF1EF;border:2px solid #F7CFCA}
  .blok.hias-biru{background:#EBF8FE;border:2px solid #C2E7FA}
  .blok.hias-kuning{background:#FFFAE0;border:2px solid #F0E4A0}
  .blok.hias-limau{background:#F4FBE6;border:2px solid #D6EEAA}
  .blok.hias-ungu{background:#F6F1FE;border:2px solid #DCCEF8}
  .blok.hias-pink{background:#FFF1F6;border:2px solid #F9CFDF}

  /* Hiasan per bagian. Bentuknya dari panduan §4, dipilih menurut saran
     pemakaiannya di tabel: matahari untuk penarik perhatian, awan untuk
     latar teks, pita untuk sudut halaman, dan seterusnya. Ditaruh di dua
     sudut berlawanan supaya komposisinya diagonal, bukan menumpuk di satu
     sisi. */
  .blok.hias-coral::before{
    background-image:url('{{ asset('assets/images/pld2026/shapes/shape_4.png') }}'),url('{{ asset('assets/images/pld2026/shapes/shape_2.png') }}');
    background-position:right -34px top -30px,left -38px bottom -34px;
    background-size:110px 110px,92px 92px;opacity:.4;
  }
  .blok.hias-biru::before{
    background-image:url('{{ asset('assets/images/pld2026/shapes/shape_3.png') }}'),url('{{ asset('assets/images/pld2026/shapes/shape_5.png') }}');
    background-position:right -40px top -36px,left -44px bottom -40px;
    background-size:128px 128px,120px 120px;opacity:.4;
  }
  .blok.hias-kuning::before{
    background-image:url('{{ asset('assets/images/pld2026/shapes/shape_1.png') }}'),url('{{ asset('assets/images/pld2026/shapes/shape_7.png') }}');
    background-position:right -30px top -26px,left -32px bottom -30px;
    background-size:96px 96px,84px 84px;opacity:.42;
  }
  .blok.hias-limau::before{
    background-image:url('{{ asset('assets/images/pld2026/shapes/shape_6.png') }}'),url('{{ asset('assets/images/pld2026/shapes/shape_9.png') }}');
    background-position:right -38px top -32px,right -40px bottom -44px;
    background-size:112px 112px,104px 104px;opacity:.42;
  }
  .blok.hias-ungu::before{
    background-image:url('{{ asset('assets/images/pld2026/shapes/shape_2.png') }}'),url('{{ asset('assets/images/pld2026/shapes/shape_8.png') }}');
    background-position:right -34px top -30px,left -38px bottom -36px;
    background-size:100px 100px,96px 96px;opacity:.38;
  }
  .blok.hias-pink::before{
    background-image:url('{{ asset('assets/images/pld2026/shapes/shape_8.png') }}'),url('{{ asset('assets/images/pld2026/shapes/shape_1.png') }}');
    background-position:right -36px top -32px,left -34px bottom -32px;
    background-size:104px 104px,88px 88px;opacity:.42;
  }

  .blok h2{font-size:1.08rem;font-weight:400;margin:0;color:var(--purple-teks);line-height:1.3}
  .blok p{margin:0;font-size:.82rem;color:var(--fiber-800);line-height:1.7}
  .blok .tanda{
    font-size:.6rem;font-weight:700;letter-spacing:.09em;text-transform:uppercase;
    color:var(--purple-teks);
  }
  .blok .tanda.hijau{color:var(--flag-hijau)}
  .blok .tanda.kuning{color:var(--fiber-600)}

  /* Lencana di dalam kartu */
  .lencana{
    display:inline-flex;align-items:center;gap:5px;
    padding:5px 11px;border-radius:999px;font-size:.63rem;font-weight:700;
    background:var(--fiber-100);color:var(--fiber-800);
  }
  .lencana.ungu{background:rgba(201,174,247,.55);color:var(--pld-ungu-tua)}
  .lencana.hijau{background:rgba(0,122,61,.12);color:var(--flag-hijau)}
  .lencana.kuning{background:var(--accent);color:var(--accent-teks)}

  /* Tiga sorotan mikro */
  /* Tiga kartu sorotan — tiap kartu dapat warna paletnya sendiri, jadi
     ketiganya terbaca sebagai tiga hal yang berbeda dan bukan satu deret
     abu-abu. */
  .sorotan{display:grid;grid-template-columns:repeat(3,1fr);gap:8px;padding-top:2px}
  .sorotan div{
    background:#fff;border-radius:16px;padding:11px 7px;text-align:center;
    border:2px solid var(--dark);box-shadow:0 3px 0 rgba(46,43,33,.14);
  }
  .sorotan div:nth-child(1){background:var(--pld-kuning)}
  .sorotan div:nth-child(2){background:var(--pld-hijau-muda)}
  .sorotan div:nth-child(3){background:var(--pld-pink)}
  .sorotan .angka{font-size:.9rem;font-weight:400;display:block;margin-top:5px;color:var(--dark);font-family:var(--font-judul)}
  .sorotan .ket{font-size:.62rem;color:#4C4735;line-height:1.35;display:block}
  .sorotan .em{font-size:1.15rem}

  /* ---------------------------------------------------------------
     VIDEO TUTORIAL
     --------------------------------------------------------------- */
  .video-kotak{border-radius:14px;overflow:hidden;background:#000;box-shadow:var(--shadow-kartu)}
  /* Rasio 16:9 dijaga lewat padding, bukan aspect-ratio: sebagian peramban di
     ponsel Android lama belum mengenal aspect-ratio, dan tanpa ini videonya
     tampil setinggi nol. */
  .video-sampul,
  .video-bingkai{position:relative;display:block;height:0;padding-top:56.25%}
  .video-sampul{background:var(--fiber-200)}
  .video-sampul img{position:absolute;top:0;left:0;width:100%;height:100%;object-fit:cover}
  .video-bingkai iframe{position:absolute;top:0;left:0;width:100%;height:100%;border:0}
  .video-tombol{
    position:absolute;top:50%;left:50%;transform:translate(-50%,-50%);
    width:54px;height:54px;border-radius:50%;
    background:rgba(0,0,0,.6);box-shadow:0 4px 18px rgba(0,0,0,.4);
  }
  .video-tombol::after{
    content:"";position:absolute;top:50%;left:50%;
    transform:translate(-35%,-50%);
    border-style:solid;border-width:10px 0 10px 16px;
    border-color:transparent transparent transparent #fff;
  }
  .video-sampul:active .video-tombol{transform:translate(-50%,-50%) scale(.94)}

  /* ---------------------------------------------------------------
     PENDAFTARAN
     --------------------------------------------------------------- */
  .tab-kategori{display:flex;padding:4px;background:var(--fiber-100);border-radius:999px;border:2px solid var(--fiber-200)}
  .tab-kategori button{
    flex:1;padding:9px 8px;border:none;border-radius:999px;cursor:pointer;
    background:transparent;color:var(--muted);font-family:inherit;
    font-size:.74rem;font-weight:600;transition:background .15s,color .15s;
  }
  .tab-kategori button.aktif{background:var(--pld-ungu);color:var(--pld-ungu-tua);font-weight:700}

  .kartu-harga{
    border-radius:18px;padding:15px;
    background:#fff;border:2px solid var(--dark);
    display:flex;flex-direction:column;gap:11px;
  }
  /* Harga dan lencana berdampingan selama ruangnya cukup, dan itu memang
     selalu cukup mulai lebar ~430px. Di ponsel ruangnya cuma ~264px sementara
     keduanya butuh ~326px, jadi tanpa flex-wrap keduanya saling menekan:
     "/ peserta" patah ke baris kedua dan "Sudah termasuk kit" jadi tiga baris.
     Dilipat, bukan dikecilkan fontnya — mengecilkan sampai muat satu baris
     berarti harga turun ke bawah 1.2rem. */
  .kartu-harga .atas{display:flex;flex-wrap:wrap;justify-content:space-between;align-items:flex-start;gap:10px}
  .kartu-harga .label{font-size:.68rem;font-weight:700;color:var(--purple-teks)}
  /* nowrap: "Rp 15.000 / peserta" satu baris. Setelah dilipat, ruangnya
     ~264px sedangkan teksnya cuma ~183px, jadi tidak akan meluap. */
  /* Dikecilkan dari 1.7rem, walaupun Mrs Beasley terlihat lebih kecil pada
     angka yang sama: goresannya jauh lebih tebal daripada Poppins, jadi
     1.6rem di sini terbaca sebesar — bahkan lebih besar dari — 1.7rem yang
     lama. Angka ini masih nowrap, dan ruangnya cuma ~224px di layar 320px. */
  .kartu-harga .nominal{font-size:1.6rem;font-weight:400;color:var(--dark);line-height:1.15;letter-spacing:0;white-space:nowrap;font-family:var(--font-judul)}
  .kartu-harga .nominal small{font-size:.75rem;font-weight:500;color:var(--muted);letter-spacing:0}
  /* Lencana di kartu harga: "✓ Sudah termasuk kit" ~134px, muat di barisnya
     sendiri maupun berdampingan dengan harga di layar lebar. */
  .kartu-harga .lencana{white-space:nowrap}

  /* ---------------------------------------------------------------
     FASILITAS — tiga kartu bergambar, bukan lagi tiga baris teks.
     Kartunya cuma sampul: keterangan panjang tiap isi pindah ke galeri
     di modal, dan gambarnya dibuka penuh di sana.
     --------------------------------------------------------------- */
  .fasilitas-grid{display:grid;grid-template-columns:repeat(3,1fr);gap:8px;padding-top:3px}
  .fasilitas-kartu{
    display:flex;flex-direction:column;padding:0;cursor:pointer;
    text-align:center;font-family:inherit;
    background:#fff;border:2px solid var(--dark);border-radius:14px;
    overflow:hidden;
  }
  .fasilitas-kartu:active{transform:scale(.97)}
  /* Kartu kini <div role="button">, jadi garis fokusnya diatur sendiri —
     <button> dulu memberikannya gratis. Hanya muncul untuk navigasi papan
     tik, tidak saat kartu ditepuk dengan jari. */
  .fasilitas-kartu:focus-visible{outline:3px solid var(--purple-2);outline-offset:2px}
  /* ---------------------------------------------------------------
     KOTAK GAMBAR — kenapa kartunya <div role="button">, bukan <button>.

     Versi lamanya memakai height:0 + padding-top:100% dengan <img> yang
     position:absolute. Itu gagal di Safari pada iPhone XR dan 11 (iOS
     lama): ketiga gambar kartu tidak muncul, sementara gambar yang sama
     TAMPIL di modal. Pembedanya bukan CSS-nya — keduanya memakai teknik
     yang sama — melainkan leluhurnya: kartu ini sebuah <button>, modal
     bukan.

     Di dalam <button>, WebKit tidak mem-blockify elemen replaced yang
     position:absolute (WebKit bug 120465). Di Chrome/Firefox,
     position:absolute membuat <img> dihitung display:block; di WebKit
     yang belum diperbaiki, ia tetap display:inline sehingga
     width/height:100% tidak punya containing block pasti — gambarnya
     kolaps jadi nol lalu dipotong overflow:hidden milik button. Tidak
     ada ikon gambar rusak, cuma kotak abu-abu.

     Saya sempat mencoba melepas position:absolute-nya sekaligus:
     .bingkai diberi tinggi lewat aspect-ratio:1/1 dan <img> kembali ke
     aliran normal. Itu DIBATALKAN — hasil pengukuran menunjukkan
     .bingkai kartu ketiga ("No Pendaftaran QR…", namanya tiga baris)
     membengkak jadi 86,66x117,45, rasio 1,3554, bukan persegi. Di
     halaman lama ketiganya persis 90,66x90,66. aspect-ratio pada item
     flex berlawanan arah ini tidak memberi tinggi yang sama dengan
     padding-top, jadi jalur itu menggeser layout — persis yang tidak
     boleh terjadi. padding-top dipertahankan apa adanya.

     picture{display:contents} wajib: <picture> bawaannya inline, dan
     kita tidak ingin ia jadi kotak perantara antara .bingkai dan <img>.
     display:contents membuat <img> seolah anak langsung .bingkai. */
  .fasilitas-kartu .bingkai{
    position:relative;display:block;height:0;padding-top:100%;
    background:var(--fiber-100);
  }
  /* Bawaan: gambar dipasang utuh dengan jarak di dalam bingkainya. Ini yang
     aman untuk gambar apa pun yang ditambahkan kemudian — memotong tepi
     sebuah foto isi kit bisa menyembunyikan barang yang justru sedang
     dijelaskan. Kit makrame yang fotonya persegi dan memang pas memakai
     kelas .penuh di bawah.

     padding-nya bekerja karena *{box-sizing:border-box} di layout: kotak
     isinya yang menyusut, jadi object-fit memasang gambarnya di dalam
     padding itu, bukan di bawahnya. */
  .fasilitas-kartu .bingkai img{
    display:block;
    position:absolute;top:0;left:0;width:100%;height:100%;
    object-fit:contain;padding:8px;
  }
  .bingkai picture,.galeri-bingkai picture{display:contents}
  .fasilitas-kartu.penuh .bingkai img{object-fit:cover;padding:0}
  /* Nama di bawah gambar. Tinggi kartunya sendiri yang menyamakan ketiganya
     (grid meregangkan sel), jadi "Kit Makrame" yang satu baris dan "No
     Pendaftaran QR Barcode Presensi" yang tiga baris tetap punya alas rata. */
  .fasilitas-kartu .nama{
    display:block;padding:7px 5px 9px;
    font-size:.63rem;font-weight:700;line-height:1.3;color:var(--dark);
  }

  /* ---------------------------------------------------------------
     GALERI ISI KIT — dipakai di dalam modal #modal-fasilitas.
     --------------------------------------------------------------- */
  .galeri-jendela{overflow:hidden;border-radius:12px;background:#fff}
  .galeri-trek{display:flex;transition:transform .3s cubic-bezier(.4,0,.2,1)}
  /* Lebar tiap slide dipatok 100% jendela lewat flex, jadi geserannya cukup
     translateX(-100% × indeks) — tidak ada piksel yang dihitung, sehingga
     tidak meleset saat lebar layar berubah (mis. ponsel diputar). */
  .galeri-slide{flex:0 0 100%;min-width:100%}
  .galeri-bingkai{
    position:relative;display:block;height:0;padding-top:75%;
    background:var(--fiber-100);
  }
  /* contain, bukan cover: isi kit difoto apa adanya, dan memotong tepinya
     bisa menyembunyikan barang yang justru sedang dijelaskan. Di sini
     ukurannya sudah besar, jadi yang tanpa .penuh — snack dan QR — cukup
     diberi jarak lebih lega daripada di kartu. */
  .galeri-bingkai img{position:absolute;top:0;left:0;width:100%;height:100%;object-fit:contain}
  .galeri-bingkai.padu img{padding:16px}
  .galeri-slide h3{margin:12px 14px 0;font-size:.86rem;font-weight:800;color:var(--purple-teks);line-height:1.35}
  .galeri-slide p{margin:5px 14px 14px;font-size:.78rem;line-height:1.6;color:var(--fiber-800)}
  @media (prefers-reduced-motion:reduce){.galeri-trek{transition:none}}

  .galeri-kaki{display:flex;align-items:center;justify-content:space-between;gap:10px;margin-top:12px}
  .galeri-panah{
    width:38px;height:38px;flex:0 0 auto;padding:0;cursor:pointer;
    display:flex;align-items:center;justify-content:center;
    background:#fff;border:1px solid var(--fiber-100);border-radius:11px;
    color:var(--fiber-800);
  }
  .galeri-panah:hover{background:var(--fiber-100)}
  .galeri-panah svg{width:16px;height:16px;display:block}
  .galeri-tengah{display:flex;align-items:center;gap:9px}
  .galeri-titik{display:flex;align-items:center;gap:5px}
  .galeri-titik-butir{
    width:6px;height:6px;border-radius:50%;background:var(--fiber-200);
    transition:background .2s,transform .2s;
  }
  .galeri-titik-butir.aktif{background:var(--purple-2);transform:scale(1.35)}
  .galeri-hitung{font-size:.7rem;font-weight:700;color:var(--muted)}

  .catatan-kit{
    background:rgba(255,255,255,.9);border-radius:14px;padding:10px 11px;
    display:flex;align-items:flex-start;gap:8px;
    border:2px solid var(--dark);
    font-size:.74rem;color:var(--fiber-800);line-height:1.55;
  }

  /* Ajakan donasi — dua tawaran, masing-masing jadi kartu putihnya sendiri di
     dalam satu kotak berwarna. Ditumpuk, bukan dijajarkan: di lebar ponsel
     area ini cuma ~296px, dan dua judul sepanjang ini yang berdampingan akan
     terpotong jadi tiga baris tiap kartunya. */
  .ajakan-donasi{
    border-radius:18px;padding:12px;
    background:rgba(201,174,247,.4);
    display:flex;flex-direction:column;gap:9px;
  }
  .ajakan-donasi .tawaran{
    display:flex;align-items:flex-start;gap:9px;
    background:#fff;border-radius:14px;padding:10px 11px;
    border:2px solid var(--dark);
  }
  .ajakan-donasi .em{font-size:1.2rem;line-height:1;margin-top:1px}
  /* Bendera digambar sebagai SVG, bukan emoji 🇵🇸 — Windows tidak punya glyph
     untuk emoji bendera negara dan menampilkannya sebagai huruf "PS". */
  .ajakan-donasi .bendera-palestina{
    display:block;width:22px;height:15px;border-radius:2px;
    box-shadow:0 0 0 1px rgba(0,0,0,.12);
  }
  /* Kotak infaq: koin masuk ke celah di tutupnya. Sama seperti bendera, ini
     SVG — bukan emoji — supaya bentuknya pasti sama di semua perangkat. */
  .ajakan-donasi .kotak-infaq{display:block;width:20px;height:20px}
  .ajakan-donasi .judul{font-size:.78rem;font-weight:700;display:block;color:var(--dark);line-height:1.4}
  /* Daftar pilihan donasi. Ditulis <ul> sungguhan, bukan <ul> di dalam <p> —
     peramban menutup <p> lebih dulu, dan daftarnya lompat keluar dari kartu. */
  .ajakan-donasi .ket{
    margin:4px 0 0;padding:0;list-style:none;
    font-size:.71rem;color:var(--fiber-800);line-height:1.55;
  }
  .ajakan-donasi .ket li{position:relative;padding-left:11px}
  .ajakan-donasi .ket li + li{margin-top:2px}
  .ajakan-donasi .ket li::before{
    content:"";position:absolute;left:0;top:6px;width:5px;height:5px;border-radius:50%;
    background:var(--flag-hijau);
  }

  /* Chip nominal donasi */
  .donasi-grid{display:grid;grid-template-columns:repeat(4,1fr);gap:8px}
  .donasi-grid button{
    padding:9px 4px;border-radius:11px;border:1px solid transparent;cursor:pointer;
    background:var(--fiber-100);color:var(--fiber-800);
    font-family:inherit;font-size:.7rem;font-weight:600;transition:background .15s;
  }
  .donasi-grid button.aktif{background:var(--accent);color:var(--accent-teks);font-weight:700;border-color:var(--accent)}
  .ringkas-donasi{font-size:.73rem;font-weight:700;color:var(--purple-teks);text-align:right}

  /* Tombol utama */
  /* Tombol ajakan memakai hijau limau dari palet, bukan gradien ungu->kuning
     seperti sebelumnya: panduan §5.5 meminta warna SOLID dari palet, dan
     limau adalah satu-satunya warna palet yang kontrasnya lolos ambang 4,5:1
     untuk teks sekecil ini ketika dipasangkan dengan teks gelap.
     (Coral #E35555 dengan teks putih hanya 3,6:1, dan biru #11ADF0 dengan
     teks putih 2,7:1 — keduanya gagal AA untuk teks 15px, jadi keduanya
     tidak dipakai di sini walau lebih "pop".) */
  .btn-utama{
    position:relative;
    display:flex;align-items:center;justify-content:center;gap:8px;
    width:100%;min-height:50px;padding:14px 20px;border:2px solid var(--dark);border-radius:999px;
    background:var(--pld-limau);
    color:#22400A;font-family:var(--font-teks);font-size:.95rem;font-weight:800;
    text-decoration:none;cursor:pointer;
    box-shadow:0 5px 0 rgba(46,43,33,.22);
    transition:transform .12s, box-shadow .12s;
    animation:denyut-glow 1.6s ease-in-out infinite;
  }
  .btn-utama:active{transform:translateY(2px);box-shadow:0 3px 0 rgba(46,43,33,.22)}
  .btn-utama:hover{filter:brightness(1.04)}

  /* Denyut CTA: cincin yang melebar lalu memudar, plus tombolnya sendiri
     berdenyut terang sekali per siklus — supaya tombol ini yang pertama
     ditangkap mata, tanpa mengedip tajam.
     Kenapa denyut dan bukan kedip mati-nyala: kedip keras di atas 3 kali per
     detik berbahaya bagi penderita epilepsi fotosensitif (WCAG 2.3.1), dan
     tombol yang redup separuh waktu justru terbaca sebagai tombol nonaktif.
     Siklus 1,6 detik = 0,6 denyut/detik, jauh di bawah batas itu — dan tetap
     terasa "kedap-kedip" karena warnanya berubah, bukan hanya ukurannya.
     Ditaruh di ::after, bukan di .btn-utama langsung, supaya :hover dan
     :active di atas tetap berfungsi — animasi menang atas deklarasi biasa,
     jadi kalau box-shadow-nya ikut dianimasikan, umpan balik hover hilang. */
  .btn-utama::after{
    content:'';position:absolute;inset:0;border-radius:inherit;pointer-events:none;
    animation:denyut-cta 1.6s ease-out infinite;
  }
  @keyframes denyut-cta{
    0%{box-shadow:0 0 0 0 rgba(157,217,26,.8);opacity:1}
    70%{box-shadow:0 0 0 16px rgba(157,217,26,0);opacity:1}
    100%{box-shadow:0 0 0 0 rgba(157,217,26,0);opacity:0}
  }
  @keyframes denyut-glow{
    0%,100%{filter:brightness(1)}
    50%{filter:brightness(1.18)}
  }
  /* Gerakan berulang bisa memicu migrain atau gangguan vestibular, jadi
     pengguna yang memintanya diredam mendapat tombol yang tenang. */
  @media (prefers-reduced-motion:reduce){
    .btn-utama,.btn-utama::after{animation:none}
    /* Pita hero berhenti berganti: transisinya dimatikan di sini, dan
       skripnya sendiri tidak pernah mulai kalau media query ini aktif. */
    .hero-foto span{transition:none}
    /* Rangka tetap tampil selama menunggu — ia justru penanda bahwa ada yang
       sedang dimuat — tapi kilaunya tidak berjalan. */
    .hero-foto.memuat::before{animation:none}
  }

  .jaminan{
    display:flex;align-items:center;justify-content:center;gap:12px;flex-wrap:wrap;
    font-size:.64rem;color:var(--muted);
  }
  .jaminan span{display:inline-flex;align-items:center;gap:4px}

  /* ---------------------------------------------------------------
     STATISTIK
     --------------------------------------------------------------- */
  /* Section ini dulu menyajikan tiga angka lewat enam blok: dua kartu,
     satu bungkus progres, satu catatan, dan dua kartu alokasi. Semuanya
     terbuka sekaligus, padahal yang benar-benar dicari pengunjung cuma
     satu: seberapa jauh acaranya sudah jalan.
     Sekarang dipadatkan jadi satu strip, dan hanya bagian yang dibaca
     sekali yang dilipat.
     Pembagiannya mengikuti pertanyaan pengunjung, bukan jenis datanya:
       * "sejauh mana?"      -> .deret + progres, SELALU terbuka
       * "bisa dipercaya?"   -> .sumber, menempel di bawah angkanya.
         Dipisah sedikit saja dari angkanya, tafsirnya berubah: angka yang
         tidak bergerak jadi terbaca "acara sepi", bukan "pembayaran belum
         diverifikasi". Karena itu ia tidak ikut dilipat.
       * "uangnya ke mana?"  -> accordion .acc-alokasi, boleh menunggu.
         Nama kedua kategori sudah terbaca di kartu pendaftaran di atas,
         jadi yang disembunyikan di situ cuma kalimat uraiannya. */
  .stat-strip{
    background:#fff;border-radius:13px;padding:12px;
    box-shadow:0 2px 8px rgba(107,74,43,.07);
    display:flex;flex-direction:column;gap:9px;
  }
  .stat-strip .deret{display:flex;align-items:flex-start;gap:10px}
  /* min-width:0 + flex:1 1 0: ketiga sel sama lebar, dan nominal panjang
     ("Rp 100.000.000") dipatahkan di spasi setelah "Rp" alih-alih meluber
     keluar kartu. Deretnya cukup dua sel kalau target belum ditetapkan. */
  .stat-strip .butir{flex:1 1 0;min-width:0;display:flex;flex-direction:column;gap:2px}
  .stat-strip .butir + .butir{border-left:1px solid var(--fiber-100);padding-left:10px}
  .stat-strip .nilai{font-size:.9rem;font-weight:800;color:var(--dark);line-height:1.2}
  .stat-strip .label{font-size:.62rem;color:var(--muted);line-height:1.35}
  .stat-strip .sumber{
    font-size:.62rem;color:var(--flag-hijau);font-weight:700;line-height:1.45;
    display:inline-flex;align-items:flex-start;gap:5px;
  }
  .stat-strip .sumber::before{content:'✓';flex:0 0 auto}
  /* Di layar 320px tiap sel cuma dapat ~70px, dan "Rp 75.000" butuh ~72px —
     "Rp" jatuh sendirian ke baris kedua sementara dua sel lain masih lega.
     Fontnya dikecilkan dan jaraknya dirapatkan supaya nominalnya tetap utuh
     dalam satu baris; label di bawahnya boleh tetap patah dua baris. */
  @media (max-width:360px){
    .stat-strip .deret{gap:8px}
    .stat-strip .butir + .butir{padding-left:8px}
    .stat-strip .nilai{font-size:.8rem}
  }

  .progres-latar{height:9px;border-radius:999px;background:var(--fiber-100);overflow:hidden}
  .progres-isi{height:100%;border-radius:999px;background:linear-gradient(90deg, var(--flag-hijau), var(--accent), var(--purple-2))}

  /* Statistik kosong: kartunya dipertahankan supaya irama visual section ini
     tidak runtuh, tapi isinya diturunkan jadi teks redup — bukan lagi
     pengumuman setebal dan sepenuh perhatian kartu angka di atasnya.
     Selektor .blok di depan perlu: `.blok p` specificity-nya lebih tinggi
     (0,1,1) daripada `.stat-kosong` sendirian (0,1,0), jadi tanpa itu
     ukuran dan warnanya kalah. */
  .blok .stat-kosong{
    background:#fff;border-radius:13px;padding:12px;
    box-shadow:0 2px 8px rgba(107,74,43,.07);
    font-size:.72rem;color:var(--muted);line-height:1.6;
  }

  /* Accordion alokasi. Summary-nya berbentuk pertanyaan, bukan judul:
     pengunjung yang memilih tidak membukanya tetap tahu isinya apa —
     itu bedanya accordion yang menyembunyikan panjang dari yang
     menyembunyikan informasi.
     Polanya sama dengan .acc-alur di bawah, termasuk alasan chevron 2px. */
  .acc-alokasi{background:#fff;border-radius:13px;box-shadow:0 2px 8px rgba(107,74,43,.07)}
  .acc-alokasi > summary{
    list-style:none;cursor:pointer;user-select:none;
    padding:12px;display:flex;align-items:center;justify-content:space-between;gap:10px;
    font-size:.78rem;font-weight:700;color:var(--dark);
  }
  .acc-alokasi > summary::-webkit-details-marker{display:none}
  .acc-alokasi > summary .panah{
    width:9px;height:9px;flex:0 0 auto;margin-right:4px;
    border-right:2px solid var(--fiber-600);border-bottom:2px solid var(--fiber-600);
    transform:rotate(45deg);transition:transform .2s ease;
  }
  .acc-alokasi[open] > summary .panah{transform:rotate(-135deg)}
  .acc-alokasi > .isi{padding:0 12px 12px;display:flex;flex-direction:column;gap:10px}

  /* Kartu putihnya sudah dipikul .acc-alokasi, jadi .alokasi di sini cuma
     baris isi — tidak lagi punya background dan shadow sendiri. */
  .alokasi{display:flex;align-items:flex-start;gap:11px}
  .alokasi .ikon{
    width:38px;height:38px;border-radius:50%;flex:0 0 auto;
    display:flex;align-items:center;justify-content:center;font-size:1rem;
  }
  .alokasi .ikon.merah{background:rgba(228,49,43,.12)}
  .alokasi .ikon.ungu{background:rgba(243,166,255,.45)}
  .alokasi .judul{font-size:.78rem;font-weight:700;display:block;color:var(--dark)}
  .alokasi p{font-size:.72rem;color:var(--fiber-800);line-height:1.6;margin:4px 0 0}

  /* ---------------------------------------------------------------
     ALUR
     --------------------------------------------------------------- */
  .alur{position:relative;display:flex;flex-direction:column;gap:14px}
  .alur::before{
    content:"";position:absolute;left:15px;top:8px;bottom:8px;width:2px;
    background:var(--fiber-100);
  }
  /* Namanya .tahap, bukan .langkah: layout sudah memakai .langkah untuk kartu
     stepper-nya, dan aturan itu dimuat di halaman ini juga. */
  .alur .tahap{position:relative;display:flex;align-items:flex-start;gap:11px}
  .alur .nomor{
    width:32px;height:32px;border-radius:50%;flex:0 0 auto;
    display:flex;align-items:center;justify-content:center;
    font-size:.8rem;font-weight:800;position:relative;z-index:1;
  }
  .alur .nomor.satu{background:var(--purple-2);color:#3d0a63}
  .alur .nomor.dua{background:var(--accent);color:var(--accent-teks)}
  .alur .nomor.tiga{background:var(--flag-hijau);color:#fff}
  .alur .isi{background:#fff;border-radius:13px;padding:12px;flex:1;
    box-shadow:0 2px 8px rgba(107,74,43,.07)}
  .alur .isi .judul{font-size:.78rem;font-weight:700;display:block;color:var(--dark)}
  .alur .isi p{font-size:.73rem;color:var(--fiber-800);line-height:1.65;margin:5px 0 0}
  .alur .isi p.rincian{display:flex;align-items:flex-start;gap:7px;margin-top:6px}
  .alur .isi p.rincian i{width:6px;height:6px;border-radius:50%;display:block;margin-top:6px;flex:0 0 auto}

  /* Alur sebagai accordion. `display:block` dipasang eksplisit karena .blok
     membawa `display:flex` — dan flex pada <details> membuat perlakuan
     peramban atas <summary> tidak seragam. `.acc-isi` yang memikul padding,
     BUKAN `.alur`: `.alur::before` (garis penghubung) diposisikan `left:15px`
     terhadap padding box .alur, jadi menambah padding di sana akan menggeser
     lingkaran nomor tanpa menggeser garisnya. */
  .acc-alur{display:block;padding:0}
  .acc-alur > summary{
    list-style:none;cursor:pointer;user-select:none;
    padding:16px;display:flex;align-items:center;justify-content:space-between;gap:10px;
  }
  .acc-alur > summary::-webkit-details-marker{display:none}
  .acc-alur > summary .kepala{min-width:0}
  /* 2px, bukan 1.5px seperti accordion di halaman pembayaran: pada layar
     ber-DPR 1 tepi 1.5px dibulatkan ke bawah jadi 1px, dan chevron 9px
     setipis itu praktis tidak terlihat di ponsel. */
  .acc-alur > summary .panah{
    width:9px;height:9px;flex:0 0 auto;margin-right:4px;
    border-right:2px solid var(--fiber-600);border-bottom:2px solid var(--fiber-600);
    transform:rotate(45deg);transition:transform .2s ease;
  }
  .acc-alur[open] > summary .panah{transform:rotate(-135deg)}
  .acc-alur > .acc-isi{padding:0 16px 16px}

  /* ---------------------------------------------------------------  
     MAKNA WARNA — pengganti galeri foto
     --------------------------------------------------------------- */
  .swatch-grid{display:grid;grid-template-columns:1fr 1fr;gap:10px}
  .swatch{
    background:#fff;border-radius:13px;overflow:hidden;
    box-shadow:0 2px 8px rgba(107,74,43,.07);
  }
  .swatch .warna{height:56px}
  .swatch .warna.hijau{background:linear-gradient(135deg,#0a9e51,var(--flag-hijau))}
  .swatch .warna.merah{background:linear-gradient(135deg,#f2564f,var(--flag-merah))}
  .swatch .warna.hitam{background:linear-gradient(135deg,#3a3a3a,var(--flag-hitam))}
  .swatch .warna.putih{background:linear-gradient(135deg,#fff,var(--fiber-100));border-bottom:1px solid var(--fiber-100)}
  .swatch .ket{padding:10px;font-size:.68rem;line-height:1.55;color:var(--fiber-800)}
  .swatch .ket strong{display:block;font-size:.73rem;color:var(--dark);margin-bottom:2px}

  /* Gaya .faq-item tidak ada di sini: daftar FAQ sekarang tinggal di modal
     milik layout, jadi aturannya ikut pindah ke sana. */

  /* ---------------------------------------------------------------
     FOOTER
     ---------------------------------------------------------------
     Susunannya mengikuti footer Palestine Day 2025
     (resources/views/index.blade.php → .footer-gabung): satu bidang warna
     POLOS tanpa gradien maupun tekstur, logo di kiri, blok "Alamat" dan
     "Kontak" rata kiri di kanannya. Di 2025 bidang itu cyan #7DEEFF; di sini
     warnanya diganti ungu muda supaya tetap satu keluarga dengan modul 2026,
     tapi bentuknya — polos, mendatar, teks rata kiri — tidak diubah.

     Tekstur makrame bg_footer.png SENGAJA tidak dipakai lagi di sini. Di
     halaman 2025 gambar itu milik .hero-gabung (blok kolaborasi), bukan
     footer-nya; menumpuknya di footer justru membuat teks alamat susah dibaca
     di layar HP. */
  footer{
    margin:22px 16px 0;padding:18px 16px;border-radius:var(--radius);
    background:#ddbafd;color:#3b1a5e;
  }
  .footer-isi{display:flex;align-items:center;gap:18px;flex-wrap:wrap}

  /* Logo apa adanya di atas bidang ungu — TIDAK di-invert dan tidak diberi
     lempeng putih. logo_all.png berisi lima logo berwarna di atas latar
     putih, jadi filter apa pun justru menghapus logonya. */
  .footer-logo{flex:0 0 auto;width:200px;max-width:100%;line-height:0}
  .footer-logo img{width:100%;height:auto;display:block;border-radius:50px}

  /* flex-basis 170px membuat kolom ini turun ke bawah logo begitu layar
     terlalu sempit untuk memuat keduanya berdampingan. Di 2025 keduanya
     dipaksa selalu berdampingan, dan di layar kecil teksnya terpotong. */
  .footer-kanan{flex:1 1 170px;min-width:0;text-align:left}
  .footer-kanan h4{font-size:.8rem;font-weight:700;margin:0 0 3px;color:#3b1a5e}
  .footer-kanan p{margin:0 0 10px;font-size:.74rem;line-height:1.6;color:rgba(59,26,94,.9)}
  .footer-kanan p:last-child{margin-bottom:0}
  /* Tautan tampil seperti teks biasa, hanya digarisbawahi — persis
     .contact-link di footer 2025. */
  .footer-kanan a{color:inherit;text-decoration:underline}

  .footer-bawah{
    margin:16px 0 0;padding-top:12px;border-top:1px solid rgba(59,26,94,.18);
    font-size:.65rem;line-height:1.6;color:rgba(59,26,94,.72);
  }
  .footer-bawah strong{color:#3b1a5e;font-weight:700}

  /* Tombol CS mengambang */
  .cs-mengambang{
    position:fixed;bottom:18px;left:50%;transform:translateX(-50%);
    z-index:45;
    display:inline-flex;align-items:center;gap:7px;
    padding:12px 20px;border-radius:999px;text-decoration:none;
    background:var(--flag-hijau);color:#fff;
    font-size:.79rem;font-weight:700;
    box-shadow:0 8px 22px rgba(0,122,61,.4);
  }
  .cs-mengambang:active{transform:translateX(-50%) scale(.96)}
</style>
@endpush

@section('konten')

  {{-- ============ BILAH MIKRO ============ --}}
  @php
    /* Hitung mundur dicetak server lebih dulu supaya bilahnya sudah benar
       sejak paint pertama — dan tetap benar kalau JavaScript mati atau diblokir.
       Skrip di @push('skrip') yang mengambil alih tiap detik sesudahnya.
       Rumusnya HARUS sama persis dengan versi JS-nya di bawah; kalau salah
       satu diubah, ubah keduanya.

       Dua bentuk, dipilih menurut sisa waktunya:
         >= 24 jam  -> "41d 05:12:34"   (hari, lalu jam:menit:detik)
         <  24 jam  -> "05:12:34"
       Detik ikut ditampilkan sejak awal supaya angkanya terlihat hidup —
       inilah yang membuatnya terbaca sebagai timer, bukan tanggal.
       Penanda "d" dipertahankan walau memakan satu karakter: tanpa itu
       "41:05:12:34" tidak bisa dibedakan dari jam:menit:detik. */
    $sisaDetik = $batasPendaftaran ? now()->diffInSeconds($batasPendaftaran, false) : null;

    // Dipakai bersama oleh lencana di bilah mikro dan catatan di bawah hero,
    // supaya keduanya tidak pernah berbeda pendapat soal statusnya.
    $pendaftaranTutup = $sisaDetik !== null && $sisaDetik <= 0;

    if ($sisaDetik === null) {
        // Tanpa tenggat: .ket kembali jadi keterangan biasa, tanpa hitung mundur.
        $teksHitungMundur = 'Rekor MURI Makrame';
    } elseif ($sisaDetik <= 0) {
        $teksHitungMundur = 'Ditutup';
    } elseif ($sisaDetik >= 86400) {
        $teksHitungMundur = intdiv($sisaDetik, 86400) . 'H ' . gmdate('H:i:s', $sisaDetik % 86400);
    } else {
        $teksHitungMundur = gmdate('H:i:s', $sisaDetik);
    }
  @endphp

  <div class="bilah-mikro">
    <span style="display:flex;align-items:center;gap:8px;min-width:0">
      {{-- Lencana mengikuti keadaan sebenarnya: "Dibuka" pada halaman yang
           formulirnya sudah ditolak adalah janji yang tidak bisa ditepati.
           Titik merahnya ikut jadi abu-abu supaya tidak terbaca sebagai
           penanda "masih hidup". --}}
      @if ($pendaftaranTutup)
        <span class="lencana-live" id="lencanaDaftar" style="background:#f1efe9;color:#6b665b">
          <i style="background:#a8a29a"></i> Pendaftaran Ditutup
        </span>
      @else
        <span class="lencana-live" id="lencanaDaftar"><i></i> Pendaftaran Dibuka</span>
      @endif
    </span>
    <span class="ket" @if ($batasPendaftaran) data-hitung-batas="{{ $batasPendaftaran->toIso8601String() }}" @endif
          ><span data-hitung-mundur>{{ $teksHitungMundur }}</span></span>
    {{-- Pintasan menyebut harga hanya selama pendaftaran masih dibuka: setelah
         ditutup, "Daftar Rp 105.000" mengundang orang menekan tombol yang
         halaman tujuannya hanya berisi pemberitahuan bahwa sudah tutup. --}}
    @if ($pendaftaranTutup)
      <a class="pintasan" href="#daftar">Info Acara</a>
    @else
      <a class="pintasan" href="#daftar">Daftar Rp {{ number_format($biayaPerOrang, 0, ',', '.') }}</a>
    @endif
  </div>

  {{-- ============ HERO ============ --}}
  <section class="hero">
    @if (!empty($heroGambar))
      {{-- Pita foto hero. Span pertama sudah memakai gambarnya dari server
           dan sudah ber- kelas "tampil", jadi pita hero terlihat sejak paint
           pertama dan tetap terlihat kalau JavaScript mati.
           Gambar kedua dan seterusnya cuma menyimpan alamatnya di
           data-latar; skrip di @push('skrip') yang memasangnya setelah
           halaman selesai dimuat, supaya berat halaman awal tidak ikut
           menanggung seluruh isi folder hero.
           aria-hidden: seluruh pita ini murni hiasan, tidak ada satu pun
           informasi di dalamnya. --}}
      <div class="hero-foto" aria-hidden="true">
        @foreach ($heroGambar as $urutan => $gambar)
          <span @if ($urutan === 0)
                  class="tampil" style="background-image:url('{{ $gambar }}')"
                @else
                  data-latar="{{ $gambar }}"
                @endif></span>
        @endforeach
      </div>
    @endif

    <img class="logo-muri" src="{{ asset('assets/images/pl/logo_muri.png') }}"
         alt="MURI — Museum Rekor Dunia Indonesia" width="52" height="52">

    {{-- "Diajukan", bukan "pemecahan rekor": panitia menyampaikan bahwa
         kegiatannya MENGAJUKAN ke MURI, dan statusnya belum ditetapkan. --}}
    <span class="lencana-muri">🧶 Diajukan sebagai pemecahan Rekor MURI</span>

    <div>
      <h1>Palestine Day 2026</h1>
      <p class="slogan">Menyimpul Kebersamaan,<br>Mengikat Persaudaraan <span class="hati">💚</span></p>
    </div>

    <p class="ringkas">
      Ayo bergabung dalam gerakan solidaritas membuat karya
      makrame bernuansa Palestina dan bersama pecahkan rekor MURI!

    {{-- TODO: konfirmasi panitia — tanggal, format, dan lokasi puncak acara --}}
    <div class="chip-grid">
      <div class="chip chip-jadwal">
        <span class="judul">Jadwal Acara</span>
        <span class="isi-hariH">
          <span class="daun" aria-hidden="true">
            <span class="bulan-singkat">{{ $hariH->translatedFormat('M') }}</span>
            <span class="angka">{{ $hariH->translatedFormat('j') }}</span>
          </span>
          <span class="tanggal">{{ $hariH->translatedFormat('l, j F Y') }}</span>
        </span>
      </div>
      <div class="chip">
        <span class="judul hijau">Lokasi</span>
        <span class="isi">Hybrid</span>
        <span class="ket">Serentak di 6 wilayah Sekolah Rabbani di {{ $wilayah }}</span>
      </div>
    </div>

    {{-- Status pendaftaran membaca batas waktu dari config. Selama panitia
         belum memasangnya, chip-nya hanya berbunyi "Dibuka". --}}

    @if ($batasPendaftaran)
      <div class="catatan-kit" style="margin-top:9px">
        <span aria-hidden="true">{{ $pendaftaranTutup ? '🕌' : '📅' }}</span>
        <span>
          @if ($pendaftaranTutup)
            Pendaftaran sudah ditutup — sampai bertemu di Puncak Palestine Day
            pada <strong>{{ $hariH->copy()->locale('id')->translatedFormat('l, j F Y') }}</strong>.
          @else
            Pendaftaran ditutup <strong>{{ $batasPendaftaran->translatedFormat('j F Y') }}
            pukul {{ $batasPendaftaran->format('H.i') }} WIB</strong>.
          @endif
        </span>
      </div>
    @endif
  </section>

  {{-- ============ SOROTAN REKOR MURI ============ --}}
  <section class="blok hias-coral">
    <div style="display:flex;align-items:center;justify-content:space-between;gap:10px;flex-wrap:wrap">
      {{-- Sengaja tidak menulis "kandidat resmi" atau "pemecahan rekor":
           panitia menyebut kegiatan ini DIJUKAN ke MURI sebagai kegiatan
           membuat gantungan makrame terbanyak di Indonesia, dan penetapannya
           belum ada. Lihat FAQ di bawah. --}}
      <span class="lencana ungu">🥇 Ayo Bersama Pecahkan Rekor MURI</span>
      <span class="lencana hijau">🏛️ Tingkat Nasional</span>
    </div>

    <h2>Pemecahan Rekor MURI membuat Makrame bernuansa Palestina</h2>
    {{-- <p>
      Mari satukan kreativitas dan semangat kepedulian kita pada tanggal {{ $hariH->translatedFormat('j F Y') }}, untuk bersama-sama memecahkan Rekor MURI melalui karya macrame bernuansa Palestina.
    </p> --}}
    {{-- <p>Pemecahan Rekor MURI membuat Makrame bernuansa Palestina</p> --}}
    

    <div class="sorotan">
      <div>
        <span class="em">👥</span>
        <span class="angka">Serentak</span>
        <span class="ket" style="font-size: 0.7rem">
          ± {{ number_format($statistik['target'], 0, ',', '.') }} peserta
        </span>
      </div>
      <div>
        <span class="em">🧵</span>
        <span class="angka">Kit Eksklusif</span>
        <span class="ket">Diperoleh dari pendaftaran</span>
      </div>
      <div>
        <span class="em">📍</span>
        <span class="angka">Lokasi</span>
        <span class="ket">6 Wilayah Sekolah Rabbani</span>
      </div>
    </div>
  </section>

  {{-- ============ VIDEO TUTORIAL ============ --}}
  {{-- Ditaruh setelah penjelasan kegiatan dan SEBELUM ajakan mendaftar: di
       titik ini pengunjung sudah tahu apa yang dikerjakan, dan videonya
       menjawab pertanyaan berikutnya — "sulit tidak?". Ia sengaja tidak
       ditaruh di hero, karena di sana ia mendorong tombol daftar turun.

       Bloknya hilang sendiri kalau 'video_tutorial' di config/pld2026.php
       dikosongkan — lihat Pld2026Controller::idVideoTutorial(). --}}
  @if ($videoTutorial)
    <section class="blok hias-pink">
      <div>
        <span class="tanda hijau">Gambaran Kegiatan</span>
        <h2 style="margin-top:4px">Ayo Lihat Cara Membuatnya!</h2>
      </div>

      {{-- Sampul dulu, pemutar menyusul saat diklik. Menanam iframe YouTube
           sejak awal berarti setiap pengunjung ikut mengunduh ratusan KB
           skrip YouTube sebelum menekan apa pun — berat untuk halaman yang
           dibuka dari ponsel. Tanpa JavaScript, tautannya tetap membuka
           YouTube di tab baru. --}}
      <div class="video-kotak">
        <a class="video-sampul"
           href="https://www.youtube.com/watch?v={{ $videoTutorial }}"
           target="_blank" rel="noopener noreferrer"
           data-id="{{ $videoTutorial }}"
           aria-label="Putar video cara membuat makrame">
          <img src="https://i.ytimg.com/vi/{{ $videoTutorial }}/hqdefault.jpg"
               alt="" loading="lazy" decoding="async">
          <span class="video-tombol" aria-hidden="true"></span>
        </a>
      </div>
    </section>
  @endif

  {{-- ============ PENDAFTARAN ============ --}}
  <section class="blok putih hias-kuning" id="daftar">
    <div>
      <div style="display:flex;align-items:center;justify-content:space-between;gap:10px">
        <span class="tanda kuning">Tiket Partisipasi</span>
        {{-- "Slot Terbatas" adalah ajakan; setelah ditutup ia berubah jadi
             keterangan keadaan. --}}
        @if ($pendaftaranTutup)
          <span class="lencana" style="background:#f1efe9;color:#6b665b">Pendaftaran Ditutup</span>
        @else
          <span class="lencana kuning">Slot Terbatas</span>
        @endif
      </div>
      <h2 style="margin-top:6px">Pendaftaran Makrame Kit</h2>
    </div>

    {{-- Tab ini hanya mengubah keterangan penyerahan kit di bawah. Kategori
         yang sebenarnya dipakai sistem ditentukan di formulir pendaftaran —
         halaman ini tidak mengirim pilihan apa pun. --}}
    <div class="tab-kategori" role="tablist">
      <button type="button" id="tab-internal" class="aktif" onclick="pilihKategori('internal')">Internal Rabbani</button>
      <button type="button" id="tab-eksternal" onclick="pilihKategori('eksternal')">Eksternal / Umum</button>
    </div>

    <div class="kartu-harga">
      <div class="atas">
        <div>
          <span class="label">Biaya Registrasi</span>
          <div class="nominal">
            Rp {{ number_format($biayaPerOrang, 0, ',', '.') }}
            <small>/ peserta</small>
          </div>
        </div>
        <span class="lencana hijau">✓ Sudah termasuk kit</span>
      </div>

      {{-- Isi kit ditulis apa adanya sesuai daftar dari panitia. Menyebut
           "bahan praktek lengkap" saja membuat pendaftar tidak tahu apa yang
           sebenarnya ia terima — jadi keterangan panjangnya tidak diringkas,
           cuma dipindah: nama singkat di kartu, uraiannya di galeri modal.

           Array ini satu-satunya sumber untuk kartu di sini DAN untuk isi
           modal di bawah, jadi keduanya mustahil berbeda. --}}
      {{-- 'penuh' menandai gambar yang memang memenuhi bingkainya. Kit makrame
           fotonya persegi dan sudah pas; snack dan QR tidak — keduanya gambar
           kecil berlatar tembus pandang, dan memaksanya memenuhi bingkai
           berarti memotong tepinya. Yang tanpa 'penuh' dipasang utuh dengan
           jarak di dalam bingkainya. --}}
      @php
        $fasilitas = [
          [
            'nama'   => 'Kit Makrame',
            'penuh'  => true,
            'gambar' => 'assets/images/pld2026/asset_all_kit_new.png',
            'alt'    => 'Isi kit makrame: pengait, benang, wristband, kerincing, dan rantai biji lada',
            'teks'   => 'Satu kit untuk setiap peserta: pengait, 4 benang nuansa Palestina, wristband, kerincing, rantai biji lada, dan barcode tutorial membuat gantungan makrame.',
          ],
          [
            'nama'   => 'Snack',
            'gambar' => 'assets/images/pld2026/asset_snack_rev.png',
            'alt'    => 'Snack yang disediakan selama kegiatan',
            'teks'   => 'Snack selama kegiatan, disediakan untuk setiap peserta yang hadir.',
          ],
          [
            'nama'   => 'No Pendaftaran QR Barcode Presensi',
            'gambar' => 'assets/images/pld2026/asset_qr.png',
            'alt'    => 'Nomor peserta dan QR barcode presensi',
            'teks'   => 'Nomor peserta dan QR barcode untuk presensi resmi di lokasi acara.',
          ],
        ];
      @endphp

      <div class="fasilitas-grid">
        @foreach ($fasilitas as $i => $f)
          @php
            // Normalisasi path agar tidak bermasalah dengan leading slash
            $pathGambar = ltrim($f['gambar'], '/');
            $pathWebp = preg_replace('/\.png$/i', '.webp', $pathGambar);

            // Cek keberadaan file di public directory
            $adaWebp = file_exists(public_path($pathWebp));
          @endphp

          {{-- Sengaja <div role="button">, bukan <button>.
               Di WebKit lama (iOS < 18, mis. iPhone 11 ke bawah) sebuah
               <button> tidak mem-blockify anak yang position:absolute,
               sehingga gambar kartu kolaps jadi 0 dan hilang. Di modal —
               yang bukan <button> — teknik CSS yang sama justru tampil.
               Karena itu wadahnya diganti dan peran tombolnya diambil alih
               role/tabindex (perilaku Enter/Spasi diatur di skrip bawah). --}}
          <div class="fasilitas-kartu{{ empty($f['penuh']) ? '' : ' penuh' }}"
               role="button" tabindex="0" aria-haspopup="dialog"
               data-indeks="{{ $i }}">
            <span class="bingkai">
              <picture>
                @if ($adaWebp)
                  <source srcset="{{ asset($pathWebp) }}" type="image/webp">
                @endif
                {{-- Tanpa loading="lazy": gambar kecil ini berada di dalam
                     kotak ber-tinggi 0, dan sebagian WebKit lama menganggapnya
                     belum terlihat sehingga tidak pernah memuatnya. --}}
                <img src="{{ asset($pathGambar) }}" alt="" width="90" height="90">
              </picture>
            </span>
            <span class="nama">{{ $f['nama'] }}</span>
          </div>
        @endforeach
      </div>

      {{-- Teks cadangan di dalamnya diganti oleh skrip sesuai kategori yang
           dipilih di tab atas. --}}
      <div class="catatan-kit" id="catatan-kit">
        <span aria-hidden="true">🎒</span>
        <span>Kit diserahkan ke siswa melalui <strong>Wali Kelas</strong> di unit Sekolah Rabbani.</span>
      </div>
    </div>

    <div class="ajakan-donasi">
      <div class="tawaran">
        <span class="em" aria-hidden="true">🤝</span>
        <span>
          <span class="judul">Penawaran Donasi Palestine Day</span>
          <ul class="ket">
            <li>Kemanusiaan Palestina</li>
            <li>Beasiswa Pendidikan</li>
          </ul>
        </span>
      </div>
      <div class="tawaran">
        <span class="em" aria-hidden="true">
          <svg class="kotak-infaq" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
            <circle cx="12" cy="3.9" r="1.9" fill="var(--accent)"/>
            <rect x="2" y="7.4" width="20" height="4" rx="1.3" fill="#00512A"/>
            <rect x="9.2" y="8.7" width="5.6" height="1.5" rx=".75" fill="#fff"/>
            <rect x="3.6" y="11.4" width="16.8" height="9.6" rx="1.9" fill="var(--flag-hijau)"/>
          </svg>
        </span>
        <span class="judul">Penawaran Kontribusi Operasional</span>
      </div>
    </div>

    <div>
      <a class="btn-utama" href="{{ route('pld2026.pendaftaran.form') }}"
         @if ($pendaftaranTutup) style="background:#c9c4b8;color:#4a463d;box-shadow:none" @endif>
        <span aria-hidden="true">{{ $pendaftaranTutup ? '🔒' : '📝' }}</span>
        <span>{{ $pendaftaranTutup ? 'PENDAFTARAN DITUTUP' : 'DAFTAR SEKARANG' }}</span>
      </a>
      <div class="jaminan" style="margin-top:10px">
        <span>🔒 Pembayaran QRIS</span>
        <span>✅ Diverifikasi panitia</span>
      </div>
    </div>
  </section>

  {{-- ============ STATISTIK ============ --}}
  <section class="blok hias-limau">
    <div>
      <span class="tanda">Transparansi</span>
      <h2 style="margin-top:4px">Statistik &amp; Dampak Solidaritas</h2>
    </div>

    @if ($statistik && $statistik['lengkap'])
      {{-- $lebar dijaga null selama persennya belum ada, supaya sel ketiga
           dan bilah progresnya muncul dan hilang bersama-sama — mustahil
           ada persentase tanpa target, dan mustahil ada bilah tanpa angka
           di atasnya. --}}
      @php $lebar = $statistik['persen'] === null ? null : min(100, max(0, $statistik['persen'])); @endphp

      <div class="stat-strip">
        <div class="deret">
          <span class="butir">
            <span class="nilai">Rp {{ number_format($statistik['donasi'], 0, ',', '.') }}</span>
            <span class="label">Donasi terkumpul</span>
          </span>
          <span class="butir">
            <span class="nilai">{{ number_format($statistik['peserta'], 0, ',', '.') }}</span>
            <span class="label">Peserta terdaftar</span>
          </span>
          @if ($lebar !== null)
            <span class="butir">
              <span class="nilai">{{ $statistik['persen'] }}%</span>
              <span class="label">dari target {{ number_format($statistik['target'], 0, ',', '.') }}</span>
            </span>
          @endif
        </div>

        @if ($lebar !== null)
          <div class="progres-latar">
            <div class="progres-isi" style="width: {{ $lebar }}%"></div>
          </div>
        @endif

        {{-- Sumber angkanya menempel pada angkanya dan tidak ikut dilipat:
             tanpa kalimat ini, angka yang tidak bergerak terbaca sebagai
             "acara sepi", bukan "pembayarannya belum diverifikasi". --}}
        <span class="sumber">
          Dihitung dari pendaftaran yang pembayarannya sudah diverifikasi panitia.
        </span>
      </div>
    @else
      {{-- Database live tidak terjangkau, atau belum ada pendaftaran
           terverifikasi. Menampilkan nol akan terbaca sebagai kegagalan;
           kalimat di bawah ini jujur soal keadaannya. --}}
      <p class="stat-kosong">
        Statistik peserta dan donasi akan tampil di sini begitu pendaftaran
        pertama terverifikasi panitia.
      </p>
    @endif

    {{-- Dilipat karena uraian ini dibaca sekali, bukan tiap kali.
         Summary-nya berbentuk pertanyaan supaya pengunjung yang memilih tidak
         membukanya tetap tahu isinya apa; nama kedua kategorinya sendiri
         sudah terbaca di kartu pendaftaran di atas. --}}
    <details class="acc-alokasi">
      <summary>
        <span>Ke mana donasi disalurkan?</span>
        <span class="panah" aria-hidden="true"></span>
      </summary>
      <div class="isi">
        {{-- Dua kategori ini disalin dari keterangan panitia. Sebelumnya di sini
             tertulis "medis, air bersih, obat-obatan, musim dingin" — rincian
             yang tidak pernah disebut panitia, jadi dilepas. --}}
        <div class="alokasi">
          <span class="ikon merah" aria-hidden="true">🍚</span>
          <span>
            <span class="judul">Kemanusiaan Palestina</span>
            <p>Bantuan pangan, penyediaan air bersih, dan kebutuhan medis darurat.</p>
          </span>
        </div>
        <div class="alokasi">
          <span class="ikon ungu" aria-hidden="true">🎓</span>
          <span>
            <span class="judul">Beasiswa Pendidikan</span>
            <p>Beasiswa pendidikan bagi anak-anak berprestasi dan sangat membutuhkan.</p>
          </span>
        </div>
      </div>
    </details>
  </section>

  {{-- ============ ALUR ============ --}}
  {{-- Dilipat secara bawaan: isinya cuma dibaca sekali, dan tiga tahap yang
       selalu terbuka mendorong donasi serta tombol daftar jauh ke bawah.
       Memakai <details> asli, bukan accordion ber-JS, supaya tetap bisa
       dibuka saat JavaScript mati — sama seperti blok bantuan di halaman
       pendaftaran. --}}
  <details class="blok putih acc-alur hias-biru">
    <summary>
      <span class="kepala">
        <span class="tanda kuning">Langkah Partisipasi</span>
        <h2 style="margin-top:4px">Alur Mengikuti Acara</h2>
      </span>
      <span class="panah" aria-hidden="true"></span>
    </summary>

    <div class="acc-isi">
      <div class="alur">
        <div class="tahap">
          <span class="nomor satu">1</span>
          <div class="isi">
            <span class="judul">Pendaftaran &amp; Pembayaran</span>
            <p>
                Isi data diri, tentukan kategori (Internal/Eksternal) dan unit Sekolah Rabbani, lalu lakukan pembayaran. 
                Simpan nomor pendaftaran Anda dan pastikan untuk memeriksa email (termasuk folder spam) untuk melihat semua informasi yang kami kirimkan.
            </p>
          </div>
        </div>
  
        <div class="tahap">
          <span class="nomor dua">2</span>
          <div class="isi">
            <span class="judul">Verifikasi &amp; Penyerahan Kit</span>
            <p>Setelah panitia memverifikasi pembayaran, kit Makrame diserahkan sesuai unit pilihan Anda.</p>
            <p class="rincian">
              <i style="background:var(--purple-2)"></i>
              <span><strong>Internal:</strong> diserahkan melalui Wali Kelas di unit Sekolah Rabbani.</span>
            </p>
            <p class="rincian">
              <i style="background:var(--accent)"></i>
              <span><strong>Eksternal:</strong> diambil di unit Sekolah Rabbani yang dipilih saat mendaftar.</span>
            </p>
          </div>
        </div>
  
        <div class="tahap">
          <span class="nomor tiga">3</span>
          <div class="isi">
            <span class="judul">Hari Pelaksanaan</span>
            <p>
              Presensi dengan scan QR di lokasi. Merajut bersama
              instruktur secara serentak — kehadiran inilah yang dicatat untuk pencatatan rekor.
            </p>
          </div>
        </div>
      </div>
    </div>
  </details>

  {{-- ============ MAKNA WARNA ============ --}}
  {{-- Menggantikan galeri foto: belum ada foto resmi kegiatan, dan kotak
       gambar kosong terbaca sebagai halaman rusak. --}}
  {{-- <section class="blok">
    <div>
      <span class="tanda hijau">Makna Karya</span>
      <h2 style="margin-top:4px">Warna Palestina pada Setiap Simpul</h2>
      <p style="margin-top:5px;font-size:.76rem">
        Setiap kit memuat benang dengan empat warna yang menyusun identitas Palestina.
      </p>
    </div>

    <div class="swatch-grid">
      <div class="swatch">
        <div class="warna hitam"></div>
        <div class="ket"><strong>Hitam</strong>Keteguhan dan kesabaran menghadapi kesulitan.</div>
      </div>
      <div class="swatch">
        <div class="warna putih"></div>
        <div class="ket"><strong>Putih</strong>Harapan dan perdamaian yang terus dijaga.</div>
      </div>
      <div class="swatch">
        <div class="warna hijau"></div>
        <div class="ket"><strong>Hijau</strong>Kesuburan tanah dan keberkahan yang dirawat bersama.</div>
      </div>
      <div class="swatch">
        <div class="warna merah"></div>
        <div class="ket"><strong>Merah</strong>Keberanian dan pengorbanan yang tidak dilupakan.</div>
      </div>
    </div>
  </section> --}}

  {{-- Blok FAQ di sini sudah dihapus: pertanyaannya sekarang tampil di modal
       milik layout, jadi tidak ada isi yang tampil dua kali dalam satu halaman
       dan tidak ada salinan kedua yang bisa berbeda. --}}

  {{-- Footer sengaja tidak ditulis lagi di sini: layout sudah memuatnya, dan
       isinya sama — logo, alamat sekretariat, WhatsApp, dan Instagram. --}}

  {{-- Tombol bantuan, selalu terjangkau dari mana pun di halaman. --}}
{{-- <a class="cs-mengambang"
   href="https://wa.me/{{ $waPanitia }}?text={{ rawurlencode('Halo Admin Palestine Day 2026, saya ingin bertanya seputar pendaftaran.') }}"
   target="_blank" rel="noopener">
  <span aria-hidden="true">💬</span>
  <span>Bantuan CS</span>
</a> --}}

{{-- Galeri isi kit. Sama seperti modal FAQ milik layout, ini diletakkan di
     luar .main-container karena ia lapisan penutup halaman, bukan isi
     halaman. Kelas .modal, .modal-kartu, dan .modal-tutup datang dari
     layout; yang ditambahkan di sini hanya isinya.

     Isinya dirender server, jadi teksnya tetap ada di HTML — tapi membukanya
     butuh JavaScript, karena kartu pemicunya tombol. Tanpa JavaScript,
     keterangan panjang tiap isi tidak terbaca; yang tersisa hanya nama di
     kartu. Ini disengaja: alternatifnya menaruh uraian itu kembali sebagai
     teks di kartu, dan itu yang justru sedang diganti. --}}
<div class="modal" id="modal-fasilitas" role="dialog" aria-modal="true"
     aria-labelledby="galeri-judul" hidden>
  <div class="modal-kartu">
    <div class="modal-kepala">
      <div>
        <span class="tanda">Isi Tiket</span>
        <h2 id="galeri-judul">Yang Anda Terima</h2>
      </div>
      <button type="button" class="modal-tutup" aria-label="Tutup galeri isi tiket">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4"
             stroke-linecap="round" aria-hidden="true">
          <line x1="5" y1="5" x2="19" y2="19"/>
          <line x1="19" y1="5" x2="5" y2="19"/>
        </svg>
      </button>
    </div>

    <div class="galeri-jendela">
      <div class="galeri-trek" id="galeri-trek">
        @foreach ($fasilitas as $i => $f)
          @php
            // Sama seperti kartu di atas — modal menampilkan gambar yang sama,
            // jadi ia juga memakai WebP bila ada. Diukur ulang di sini karena
            // ini foreach yang berbeda; $adaWebp dari loop kartu tidak sampai.
            $webp = preg_replace('/\.png$/i', '.webp', $f['gambar']);
            $adaWebp = file_exists(public_path($webp)) || file_exists(base_path($webp));
          @endphp
          <div class="galeri-slide">
            <span class="galeri-bingkai{{ empty($f['penuh']) ? ' padu' : '' }}">
              <picture>
                @if ($adaWebp)
                  <source srcset="{{ asset($webp) }}" type="image/webp">
                @endif
                <img src="{{ asset($f['gambar']) }}" alt="{{ $f['alt'] }}"
                     loading="lazy" decoding="async">
              </picture>
            </span>
            <h3>{{ $f['nama'] }}</h3>
            <p>{{ $f['teks'] }}</p>
          </div>
        @endforeach
      </div>
    </div>

    <div class="galeri-kaki">
      <button type="button" class="galeri-panah" data-arah="-1" aria-label="Isi sebelumnya">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4"
             stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
          <polyline points="15 5 8 12 15 19"/>
        </svg>
      </button>

      <span class="galeri-tengah">
        <span class="galeri-titik" id="galeri-titik"></span>
        {{-- Penghitungnya diumumkan pembaca layar tiap kali bergeser; titik
             di sebelahnya cuma isyarat visual dan tidak dibacakan. --}}
        <span class="galeri-hitung" id="galeri-hitung" aria-live="polite"></span>
      </span>

      <button type="button" class="galeri-panah" data-arah="1" aria-label="Isi berikutnya">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4"
             stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
          <polyline points="9 5 16 12 9 19"/>
        </svg>
      </button>
    </div>
  </div>
</div>

@endsection

@push('skrip')
<script>
/* Skrip menu header tidak ada di sini: layout sudah menyediakannya
   (layout.blade.php, blok <script> sebelum @stack('skrip')), dan salinan
   kedua di halaman ini hanya akan memasang listener yang sama dua kali. */

(function () {
  'use strict';

  var BIAYA_PER_ORANG = @json($biayaPerOrang);

  function rupiah(n) {
    return 'Rp ' + Number(n).toLocaleString('id-ID');
  }

  /* ---------------------------------------------------------------
     Kategori — hanya mengubah keterangan penyerahan kit.
     Pilihan kategori yang sebenarnya dikirim ke sistem ditentukan di
     formulir pendaftaran, bukan di halaman ini.
     --------------------------------------------------------------- */
  var catatanKit = document.getElementById('catatan-kit');
  var tabInternal = document.getElementById('tab-internal');
  var tabEksternal = document.getElementById('tab-eksternal');

  // Dua jalur pengambilan kit sesuai FAQ: internal lewat Wali Kelas, eksternal
  // diambil sendiri di unit yang dipilih. Satu peserta satu kit.
  var CATATAN = {
    internal: '<span aria-hidden="true">🎒</span><span>Kit diserahkan ke siswa melalui <strong>Wali Kelas</strong> di unit Sekolah Rabbani.</span>',
    eksternal: '<span aria-hidden="true">🏫</span><span>Kit diambil di unit Sekolah Rabbani yang Anda pilih saat mendaftar.</span>'
  };

  window.pilihKategori = function (kategori) {
    tabInternal.classList.toggle('aktif', kategori === 'internal');
    tabEksternal.classList.toggle('aktif', kategori === 'eksternal');
    catatanKit.innerHTML = CATATAN[kategori] || CATATAN.internal;
  };

  /* ---------------------------------------------------------------
     Perkiraan total — donasi sesungguhnya diisi di formulir.
     --------------------------------------------------------------- */
  var ringkas = document.getElementById('ringkas-donasi');
  var tombolDonasi = document.querySelectorAll('.donasi-grid button');

  function perbaruiRingkas(nominalTambahan) {
    // #ringkas-donasi tidak ada lagi di markup (blok donasi cepat sudah
    // dihapus). Tanpa penjaga ini, halaman melempar TypeError di console
    // setiap kali dibuka — panggilan di bawah selalu jalan.
    if (!ringkas) return;

    if (nominalTambahan === null) {
      ringkas.textContent = 'Nominal donasi bebas Anda isi sendiri pada formulir pendaftaran.';
      return;
    }
    ringkas.textContent = 'Perkiraan per orang: ' + rupiah(BIAYA_PER_ORANG + nominalTambahan) +
      ' (kit ' + rupiah(BIAYA_PER_ORANG) + ' + donasi ' + rupiah(nominalTambahan) + ')';
  }

  window.pilihDonasi = function (btn, nominal) {
    tombolDonasi.forEach(function (b) { b.classList.remove('aktif'); });
    btn.classList.add('aktif');
    perbaruiRingkas(nominal);
  };

  // Keadaan awal: tampilkan hitungan tanpa donasi supaya barisnya tidak kosong.
  perbaruiRingkas(0);

  /* ---------------------------------------------------------------
     Hitung mundur penutupan pendaftaran, di dalam .ket pada bilah mikro.
     Batasnya datang dari server sebagai ISO 8601 lengkap dengan zona
     waktunya, jadi jam perangkat pengunjung yang meleset tidak membuat
     hitungannya salah — yang dipakai selisih terhadap waktu perangkat,
     bukan jam dinding WIB. Rumusnya kembar dengan blok @php di atas.
     --------------------------------------------------------------- */
  (function () {
    var ket = document.querySelector('[data-hitung-batas]');
    if (!ket) return;

    var teks = ket.querySelector('[data-hitung-mundur]');
    if (!teks) return;

    var sasaran = new Date(ket.getAttribute('data-hitung-batas')).getTime();
    if (isNaN(sasaran)) return;

    var jam = null;

    function duaAngka(n) { return (n < 10 ? '0' : '') + n; }

    function perbarui() {
      var sisa = Math.floor((sasaran - Date.now()) / 1000);

      if (sisa <= 0) {
        teks.textContent = 'Ditutup';

        // Lencana di sebelah kiri ikut berubah: halaman yang dibiarkan
        // terbuka sampai tenggat lewat tidak boleh terus berbunyi
        // "Pendaftaran Dibuka" sementara hitung mundurnya sudah habis.
        var lencana = document.getElementById('lencanaDaftar');
        if (lencana && lencana.getAttribute('data-tutup') !== '1') {
          lencana.setAttribute('data-tutup', '1');
          lencana.style.background = '#f1efe9';
          lencana.style.color = '#6b665b';
          var titik = lencana.querySelector('i');
          if (titik) { titik.style.background = '#a8a29a'; }
          lencana.innerHTML = '<i style="background:#a8a29a"></i> Pendaftaran Ditutup';
        }

        if (jam) { clearInterval(jam); jam = null; }
        return;
      }

      // Bentuknya kembar dengan blok @php di atas: hari (kalau ada) lalu
      // jam:menit:detik. Detiknya ikut supaya angkanya terlihat hidup.
      if (sisa >= 86400) {
        var sisaSehari = sisa % 86400;
        teks.textContent = Math.floor(sisa / 86400) + 'H ' + jamMenitDetik(sisaSehari);
        return;
      }

      teks.textContent = jamMenitDetik(sisa);
    }

    function jamMenitDetik(detik) {
      return duaAngka(Math.floor(detik / 3600)) + ':' +
        duaAngka(Math.floor(detik % 3600 / 60)) + ':' + duaAngka(detik % 60);
    }

    perbarui();
    jam = setInterval(perbarui, 1000);
  })();

  /* ---------------------------------------------------------------
     Pita foto hero berganti gambar.

     Gambar pertamanya sudah dipasang server; yang di sini cuma memasang
     sisanya dan memutar gilirannya. Tiga hal yang sengaja dihindari:

       * Menunggu seluruh folder terunduh sebelum halaman bisa dipakai.
         Gambar kedua dan seterusnya baru diunduh setelah window "load",
         dan baru DIPASANG setelah gambarnya benar-benar selesai dimuat —
         jadi pergantian tidak pernah jatuh ke lapisan yang masih kosong.
       * Mengganti gambar saat tidak ada yang menonton. Tab yang tidak
         terlihat dan hero yang sudah tergulung keluar layar dua-duanya
         mematikan pemutarnya.
       * Bergerak bagi yang tidak menginginkannya. prefers-reduced-motion
         menghentikannya sebelum putaran pertama.

     Kalau JavaScript mati, bagian ini tidak jalan sama sekali dan yang
     tampil hanya gambar pertama — yang memang sudah cukup.
     --------------------------------------------------------------- */
  (function () {
    var pita = document.querySelector('.hero-foto');
    if (!pita) return;

    var foto = pita.querySelectorAll('span');
    if (foto.length < 2) return;

    if (window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;

    var JEDA = 7000;
    var sekarang = 0;
    var jam = null;
    var terlihat = false;
    var terpasang = false;

    // Hanya gambar yang sudah selesai dimuat boleh jadi tujuan pergantian.
    // Tanpa penjagaan ini, pada sambungan lambat pita hero sempat memudar
    // ke warna dasar sebelum gambarnya datang.
    function siap(el) {
      return el.style.backgroundImage !== '';
    }

    function jalan() {
      if (!jam) jam = setInterval(maju, JEDA);
    }

    function tahan() {
      if (jam) { clearInterval(jam); jam = null; }
    }

    function segarkan() {
      if (terlihat && !document.hidden) jalan(); else tahan();
    }

    function maju() {
      var tujuan = sekarang;

      for (var i = 1; i <= foto.length; i++) {
        var calon = (sekarang + i) % foto.length;
        if (siap(foto[calon])) { tujuan = calon; break; }
      }

      if (tujuan === sekarang) return;

      foto[sekarang].classList.remove('tampil');
      foto[tujuan].classList.add('tampil');
      sekarang = tujuan;
    }

    function pasang() {
      if (terpasang) return;
      terpasang = true;

      Array.prototype.forEach.call(foto, function (el) {
        var alamat = el.getAttribute('data-latar');
        if (!alamat) return;

        var gambar = new Image();
        gambar.onload = function () { el.style.backgroundImage = "url('" + alamat + "')"; };
        gambar.src = alamat;
      });
    }

    if ('IntersectionObserver' in window) {
      new IntersectionObserver(function (catatan) {
        terlihat = catatan[0].isIntersecting;
        segarkan();
      }).observe(pita);
    } else {
      terlihat = true;
    }

    document.addEventListener('visibilitychange', segarkan);

    if (document.readyState === 'complete') pasang();
    else window.addEventListener('load', pasang);

    segarkan();
  })();

  /* ---------------------------------------------------------------
     Video tutorial — sampul diganti pemutar saat diklik.
     Tanpa JavaScript, tautannya tetap membuka YouTube di tab baru; jadi
     tidak ada yang kehilangan akses kalau skrip ini gagal jalan.
     --------------------------------------------------------------- */
  document.querySelectorAll('.video-sampul').forEach(function (sampul) {
    sampul.addEventListener('click', function (e) {
      var id = sampul.getAttribute('data-id');

      // Tanpa ID, biarkan tautan aslinya yang bekerja.
      if (!id) return;

      e.preventDefault();

      var bingkai = document.createElement('div');
      bingkai.className = 'video-bingkai';

      var iframe = document.createElement('iframe');
      // youtube-nocookie: tidak ada kuki pelacak sampai videonya diputar.
      iframe.src = 'https://www.youtube-nocookie.com/embed/' + encodeURIComponent(id) +
        '?autoplay=1&rel=0';
      iframe.title = 'Video Palestine Day 2026';
      iframe.setAttribute('allow',
        'accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture');
      iframe.setAttribute('allowfullscreen', '');

      bingkai.appendChild(iframe);
      sampul.parentNode.replaceChild(bingkai, sampul);
    });
  });

  /* ---------------------------------------------------------------
     Galeri isi kit — kartu di bagian pendaftaran membuka modal ini
     pada slide yang diklik, dan di dalamnya bisa digeser kiri/kanan
     lewat tombol, tombol panah papan tik, atau usapan jari.

     Isi slide-nya sudah dirender server dari array $fasilitas yang sama
     dengan yang membuat kartu, jadi skrip ini tidak perlu tahu apa isi
     tiap isi kit — ia cuma memindahkan posisi.
     --------------------------------------------------------------- */
  (function () {
    var modal = document.getElementById('modal-fasilitas');
    if (!modal) return;

    var kartu = document.querySelectorAll('.fasilitas-kartu');
    var trek = document.getElementById('galeri-trek');
    if (!kartu.length || !trek) return;

    var slide = trek.children;
    if (!slide.length) return;

    var hitung = document.getElementById('galeri-hitung');
    var titikWadah = document.getElementById('galeri-titik');
    var tombolTutup = modal.querySelector('.modal-tutup');
    var panah = modal.querySelectorAll('.galeri-panah');
    var fokusSebelumnya = null;
    var posisi = 0;

    // Titik penanda dibuat dari jumlah slide, bukan ditulis di markup: menambah
    // satu isi kit di $fasilitas cukup, tidak ada daftar kedua yang harus ikut
    // diperbarui dan bisa ketinggalan.
    var titik = [];
    if (titikWadah) {
      for (var i = 0; i < slide.length; i++) {
        var butir = document.createElement('span');
        butir.className = 'galeri-titik-butir';
        titikWadah.appendChild(butir);
        titik.push(butir);
      }
    }

    function tampilkan(indeks, segera) {
      // Menggeser dari slide terakhir ke pertama lewat animasi berarti treknya
      // melintas mundur sejauh dua layar — terlihat seperti salah. Melompat
      // tanpa animasi saat membuka modal juga perlu, supaya slide yang diklik
      // muncul langsung alih-alih menyusur dari posisi terakhir.
      posisi = (indeks + slide.length) % slide.length;

      if (segera) trek.style.transition = 'none';
      trek.style.transform = 'translateX(' + (-posisi * 100) + '%)';
      if (segera) {
        // Baca satu properti memaksa peramban menerapkan gaya di atas dulu,
        // supaya transisinya benar-benar mati untuk perubahan ini saja.
        void trek.offsetWidth;
        trek.style.transition = '';
      }

      if (hitung) hitung.textContent = (posisi + 1) + ' / ' + slide.length;

      for (var j = 0; j < titik.length; j++) {
        titik[j].classList.toggle('aktif', j === posisi);
      }
    }

    function buka(indeks) {
      fokusSebelumnya = document.activeElement;
      tampilkan(indeks, true);
      modal.hidden = false;
      document.body.classList.add('modal-terbuka');
      modal.scrollTop = 0;
      if (tombolTutup) tombolTutup.focus();
    }

    function tutup() {
      modal.hidden = true;
      document.body.classList.remove('modal-terbuka');
      if (fokusSebelumnya && typeof fokusSebelumnya.focus === 'function') {
        fokusSebelumnya.focus();
      }
    }

    // Kartunya <div role="button">, jadi Enter dan Spasi tidak otomatis
    // membukanya seperti <button> dulu — keduanya diikat manual di sini.
    Array.prototype.forEach.call(kartu, function (el) {
      function panggil() {
        buka(parseInt(el.getAttribute('data-indeks'), 10) || 0);
      }

      el.addEventListener('click', panggil);
      el.addEventListener('keydown', function (e) {
        if (e.key === 'Enter' || e.key === ' ' || e.key === 'Spacebar') {
          e.preventDefault();
          panggil();
        }
      });
    });

    if (tombolTutup) tombolTutup.addEventListener('click', tutup);

    // Klik di latar gelap menutup; klik di dalam kartu tidak.
    modal.addEventListener('click', function (e) {
      if (e.target === modal) tutup();
    });

    Array.prototype.forEach.call(panah, function (el) {
      el.addEventListener('click', function () {
        tampilkan(posisi + parseInt(el.getAttribute('data-arah'), 10));
      });
    });

    // Usapan jari di gambar. Arah mendatarnya harus lebih besar daripada
    // tegaknya, supaya menggulir halaman dengan sedikit miring tidak ikut
    // membalik slide.
    var mulaiX = null;
    var mulaiY = null;

    trek.addEventListener('touchstart', function (e) {
      if (e.touches.length !== 1) { mulaiX = null; return; }
      mulaiX = e.touches[0].clientX;
      mulaiY = e.touches[0].clientY;
    }, { passive: true });

    trek.addEventListener('touchend', function (e) {
      if (mulaiX === null) return;

      var selesai = e.changedTouches[0];
      var geserX = selesai.clientX - mulaiX;
      var geserY = selesai.clientY - mulaiY;
      mulaiX = null;

      if (Math.abs(geserX) < 45 || Math.abs(geserX) < Math.abs(geserY)) return;
      tampilkan(posisi + (geserX < 0 ? 1 : -1));
    }, { passive: true });

    document.addEventListener('keydown', function (e) {
      if (modal.hidden) return;

      if (e.key === 'Escape') { tutup(); return; }
      if (e.key === 'ArrowLeft') { tampilkan(posisi - 1); return; }
      if (e.key === 'ArrowRight') { tampilkan(posisi + 1); }
    });
  })();
})();
</script>
@endpush
