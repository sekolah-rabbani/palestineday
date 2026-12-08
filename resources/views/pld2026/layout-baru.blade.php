{{--
|--------------------------------------------------------------------------
| Palestine Day 2026 — layout bersama
|--------------------------------------------------------------------------
| Palet disalin dari resources/views/pld2026/index.blade.php supaya landing
| page dan halaman pendaftaran terlihat satu keluarga.
|
| Sengaja TIDAK memakai layouts/app.blade.php milik 2025: modul 2026 tidak
| boleh bergantung pada apa pun di luar folder ini.
|--------------------------------------------------------------------------
--}}
<!DOCTYPE html>
<html lang="id">
<head>
  @stack('gaya')
<meta charset="utf-8" />
<meta name="viewport" content="width=device-width,initial-scale=1" />
<link href="{{ asset('assets/images/pl/icon.png') }}" rel="icon">
<title>@yield('judul', 'Palestine Day 2026')</title>
  @php
    /* Dua font asli dari panitia, dimuat dari aset sendiri — bukan Google
       Fonts. Halaman ini dibuka lewat tautan WhatsApp di jaringan seluler;
       satu permintaan lintas-domain yang bisa gagal lebih rapuh daripada dua
       berkas yang sudah ada di server sendiri.

       Nama berkas "Mrs Beasley.ttf" memuat spasi. Spasi di URL ditulis %20
       di sini alih-alih diserahkan ke peramban: token url() yang memuat spasi
       mentah hanya sah kalau diberi tanda kutip, dan sebagian peramban lama
       tetap menolaknya. */
    $fontJudul = str_replace(' ', '%20', asset('assets/fonts/Mrs Beasley.ttf'));
    $fontTeks  = asset('assets/fonts/HelloMonday.ttf');
  @endphp
  <link rel="preload" as="font" type="font/ttf" href="{{ $fontJudul }}" crossorigin>
  <link rel="preload" as="font" type="font/ttf" href="{{ $fontTeks }}" crossorigin>
<style>
  /* -------------------------------------------------------------------
     FONT
     -------------------------------------------------------------------
     Berkasnya cuma punya satu potongan (bukan variable font), sedangkan
     halaman ini menulis font-weight 600-800 di mana-mana. Tanpa deklarasi
     per-bobot di bawah, peramban akan MENGOBLOK-TEBALKAN (synthetic bold)
     font yang sudah tebal — hurufnya jadi bengkak dan kotor.

     Karena itu berkas yang sama didaftarkan beberapa kali dengan bobot
     berbeda. Peramban memilih potongan yang persis cocok, jadi tidak ada
     penggoblokan sintetis sama sekali. Berkasnya tetap diunduh SEKALI
     karena URL-nya sama. */
  @font-face{font-family:'Mrs Beasley';src:url('{{ $fontJudul }}') format('truetype');font-weight:400;font-style:normal;font-display:swap}
  @font-face{font-family:'Mrs Beasley';src:url('{{ $fontJudul }}') format('truetype');font-weight:600;font-style:normal;font-display:swap}
  @font-face{font-family:'Mrs Beasley';src:url('{{ $fontJudul }}') format('truetype');font-weight:700;font-style:normal;font-display:swap}
  @font-face{font-family:'Mrs Beasley';src:url('{{ $fontJudul }}') format('truetype');font-weight:800;font-style:normal;font-display:swap}
  @font-face{font-family:'Hello Monday';src:url('{{ $fontTeks }}') format('truetype');font-weight:400;font-style:normal;font-display:swap}
  @font-face{font-family:'Hello Monday';src:url('{{ $fontTeks }}') format('truetype');font-weight:600;font-style:normal;font-display:swap}
  @font-face{font-family:'Hello Monday';src:url('{{ $fontTeks }}') format('truetype');font-weight:700;font-style:normal;font-display:swap}
  @font-face{font-family:'Hello Monday';src:url('{{ $fontTeks }}') format('truetype');font-weight:800;font-style:normal;font-display:swap}

  :root{
    /* ---------------------------------------------------------------
       PALET — assets/images/pld2026/DESIGN_PLD2026.md §3
       ---------------------------------------------------------------
       Nilai aslinya disimpan apa adanya di --pld-*. Dinamai begitu supaya
       jelas mana yang datang dari panduan dan mana yang sudah dipakai
       halaman; yang di bawahnya memetakan token LAMA modul ini ke palet
       baru, sehingga seluruh aturan yang sudah ada ikut berubah warna tanpa
       perlu disentuh satu per satu — dan tata letaknya tidak bergerak
       sedikit pun, karena warna tidak menentukan ukuran. */
    --pld-krem:#F9FAE5;
    --pld-coral:#E35555;
    --pld-hijau-muda:#D4FF7D;
    --pld-kuning:#FFDD39;
    --pld-pink:#FFA6BE;
    --pld-biru:#11ADF0;
    --pld-oranye:#FFA90A;
    --pld-limau:#9DD91A;
    /* "Ungu pastel sesuai visual pada gambar referensi" — panduan tidak
       memberi kode angkanya, jadi ini yang dipakai. */
    --pld-ungu:#C9AEF7;
    --pld-ungu-tua:#553A86;
    --pld-tinta:#2E2B21;

    /* Token lama -> palet baru --------------------------------------- */
    --purple-1:#C9AEF7;
    --purple-2:#A97FE8;
    --purple-teks:#553A86;
    --accent:#FFDD39;
    --accent-teks:#5A4200;
    --white:#ffffff;
    --muted:#6E6A58;
    --dark:#2E2B21;

    /* Dulu kecoklatan ("fiber" = serat makrame). Sekarang krem-hijau dari
       panduan; namanya sengaja dipertahankan supaya ~200 pemakaian yang
       sudah ada tidak perlu diubah. */
    --fiber-50:#F9FAE5;
    --fiber-100:#EFEEDA;
    /* Lebih gelap daripada campuran krem sebelumnya: --fiber-200 memikul
       garis tepi kolom isian, dan di atas putih ia harus terlihat sebagai
       garis — bukan menguap seperti bayangan. Warnanya dinaikkan, tebalnya
       TIDAK: menambah tebal garis tepi kolom isian akan menambah tinggi
       setiap kolom, dan formulir ini punya belasan kolom. */
    --fiber-200:#C8C2A6;
    --fiber-600:#8F8871;
    --fiber-800:#575341;

    /* Warna bendera Palestina — aksen identitas, sama seperti di landing page.
       Dipisahkan dari --hijau/--merah di bawah, yang warnanya FUNGSIONAL:
       keduanya menandai status pembayaran, bukan identitas acara.
       Ketiganya TIDAK ikut palet retro: merah bendera bukan coral, dan
       menukarnya dengan --pld-coral akan membuat logo bendera salah warna. */
    --flag-merah:#E4312B;
    --flag-hijau:#007A3D;
    --flag-hitam:#000000;

    /* Fungsional (status), diturunkan dari palet: hijau limau untuk "beres",
       coral untuk "bermasalah". */
    --hijau:#2F9E5F;
    --merah:#E35555;

    /* Judul memakai Mrs Beasley, isi memakai Hello Monday. Fallback-nya
       font sistem — sama seperti panduan §2, yang menyebut bulat/display
       sebagai pengganti, bukan font berkaki. */
    --font-judul:'Mrs Beasley','Comic Sans MS','Trebuchet MS',system-ui,sans-serif;
    --font-teks:'Hello Monday','Nunito','Quicksand','Varela Round',system-ui,-apple-system,'Segoe UI',Roboto,sans-serif;

    /* Sudut dibulatkan lebih jauh dari sebelumnya: panduan §5.3 meminta
       sudut yang selaras dengan bentuk shape yang organik, bukan 16px yang
       masih terasa kotak. */
    --radius:22px;
    --shadow-kartu:0 4px 0 rgba(85,58,134,.10);
  }
  *{box-sizing:border-box}
  html{scroll-behavior:smooth}
  body{
    font-family:var(--font-teks);
    margin:0;
    color:var(--dark);
    background:var(--fiber-50);
    -webkit-font-smoothing:antialiased;
    -moz-osx-font-smoothing:grayscale;
    overflow-x:hidden;
  }
  /* Butir-butir kecil tidak diatur di sini (mis. input, tombol) karena
     masing-masing sudah menulis font-family:inherit — itu tetap benar dan
     justru lebih tahan terhadap perubahan font nanti. */
  h1,h2,h3,h4,.font-judul{font-family:var(--font-judul);font-weight:400}

  /* -------------------------------------------------------------------
     TEKSTUR GRAINY
     -------------------------------------------------------------------
     Panduan §1 & §5.4 meminta tekstur noise/grainy seperti hasil sablon
     di atas warna solid. Overlay ini yang memikulnya: satu lapisan tetap
     (fixed) di atas seluruh halaman, pointer-events:none sehingga tidak
     pernah menghalangi ketukan.

     Digambar sebagai SVG feTurbulence di dalam data-URI, bukan berkas PNG:
     ukurannya bisa diperkecil sampai 300px dan tetap mulus, dan tidak
     menambah satu permintaan HTTP pun.

     Opacity 0.5 di bawah ini adalah opacity ATAS putih — hasil akhirnya
     sekitar 5% keabuan. Tanpa mix-blend-mode dengan sengaja: blend mode
     memaksa peramban mengomposit ulang seluruh halaman setiap kali
     digulir, dan itu terasa di ponsel kelas bawah. */
  body::after{
    content:'';position:fixed;inset:0;z-index:100;pointer-events:none;
    opacity:.05;
    background-image:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='140' height='140'%3E%3Cfilter id='g'%3E%3CfeTurbulence type='fractalNoise' baseFrequency='.85' numOctaves='3'/%3E%3C/filter%3E%3Crect width='140' height='140' filter='url(%23g)'/%3E%3C/svg%3E");
  }

  /* -------------------------------------------------------------------
     HIASAN BENTUK (shape_*.png)
     -------------------------------------------------------------------
     Bentuk-bentuk dari assets/images/pld2026/shapes/ dipasang sebagai
     lapisan ::before yang benar-benar DI BELAKANG isi kartu, bukan sebagai
     elemen yang ikut mengalir di dalam grid. Karena itulah hiasan ini tidak
     bisa menggeser satu pun kotak: ia tidak memakan ruang sama sekali.

     Caranya: kartunya diberi `isolation:isolate` (membentuk konteks
     tumpukan sendiri), lalu ::before diberi z-index:-1. Urutan melukis di
     dalam satu konteks tumpukan adalah: latar elemen -> anak ber-z-index
     negatif -> isi yang mengalir -> anak ber-z-index 0. Jadi hiasannya
     duduk di ATAS latar kartu tapi di BAWAH seluruh teksnya — persis yang
     diinginkan, dan tidak ada satu pun elemen isi yang perlu diberi
     z-index.

     `overflow:hidden` memotong bentuknya di tepi kartu yang membulat
     (panduan: bentuk terpotong), sekaligus menahan blur-nya agar tidak
     menonjol keluar dan memaksa lebar halaman bertambah.

     Beberapa bentuk sekaligus ditulis sebagai LAPISAN background yang
     dipisah koma — bukan beberapa elemen — supaya tetap satu pseudo-elemen
     saja dan tidak ada markup tambahan yang perlu disisipkan ke halaman. */
  .blok,.hero,.page-head,.kartu,.hero-status,.kotak-bayar,.langkah,
  .bingkai-hias{
    position:relative;isolation:isolate;overflow:hidden;
  }
  .blok::before,.hero::before,.page-head::before,.kartu::before,
  .hero-status::before,.kotak-bayar::before,.langkah::before,
  .bingkai-hias::before{
    content:'';position:absolute;inset:0;z-index:-1;pointer-events:none;
    background-repeat:no-repeat;
    background-size:86px 86px,64px 64px;
    opacity:.5;
  }
  /* Varian blur — dipakai di kartu yang teksnya panjang dan rapat (formulir,
     rincian pembayaran), tempat bentuk yang tajam akan mengganggu bacaan. */
  .hias-blur::before{filter:blur(5px);opacity:.62}
  /* Varian redup untuk kartu yang isinya masih harus menang kontras. */
  .hias-redup::before{opacity:.3}

  .main-container{
    max-width:480px;width:100%;margin:0 auto;
    position:relative;
    background:var(--pld-krem);min-height:100vh;
    padding-bottom:16px; /* ruang napas setelah footer */
  }
  /* Layar lebar: halaman tampil sebagai kartu mengambang di atas latar
     lavender — perlakuan yang sama untuk semua halaman modul ini.
     Sengaja TANPA `overflow:hidden`: properti itu menjadikan .main-container
     sebagai scroll container, dan itu mematikan position:sticky pada header.
     Sudut atas dibulatkan langsung di header; sudut bawah sudah dibulatkan
     oleh background .main-container sendiri. */
  @media (min-width:900px){
    /* Latar luar diambil dari palet juga: lavender pastel, bukan ungu
       kebiruan seperti sebelumnya, supaya halaman dan sekelilingnya
       terbaca sebagai satu lembar kertas yang sama. */
    body{background:var(--pld-ungu)}
    .main-container{
      margin:24px auto;border-radius:22px;
      box-shadow:0 18px 50px rgba(85,58,134,.28);
    }
    header{border-radius:22px 22px 0 0}
  }

  /* HEADER — disamakan dengan header landing page (index.blade.php):
     latar putih berblur, logo lima lembaga + wordmark bertumpuk, titik
     merah-hijau sebagai penanda identitas, lalu tombol menu.

     Tahun sebelumnya header di sini memakai latar ungu transparan dan tombol
     "Histori Pendaftaran" berwarna aksen. Dua-duanya dilepas: halaman ini
     bukan halaman pendaratan, jadi tidak perlu tombol aksen yang bersaing
     dengan tombol utama formulir di bawahnya. */
  header{
    position:sticky;top:0;z-index:40;
    padding:10px 16px;
    display:flex;align-items:center;justify-content:space-between;gap:10px;
    /* Krem, bukan putih: header menempel di atas halaman yang juga krem, jadi
       batasnya ditandai garis bawah tipis — bukan lagi perbedaan warna. */
    background:rgba(249,250,229,.9);
    backdrop-filter:blur(12px);-webkit-backdrop-filter:blur(12px);
    border-bottom:2px solid var(--fiber-100);
  }
  .merek{display:flex;align-items:center;gap:9px;text-decoration:none;color:inherit;min-width:0}
  .merek img{height:32px;width:auto;object-fit:contain;flex:0 0 auto}
  .merek .teks{display:flex;flex-direction:column;line-height:1.2;min-width:0}
  .merek .baris-1{display:flex;align-items:center;gap:5px}
  .merek .nama{font-size:.86rem;font-weight:400;color:var(--purple-teks);white-space:nowrap;font-family:var(--font-judul)}
  .merek .sub{font-size:.68rem;color:var(--muted)}
  .bendera{display:inline-flex;gap:3px;flex:0 0 auto}
  .bendera i{width:6px;height:6px;border-radius:50%;display:block}
  .bendera i:nth-child(1){background:var(--flag-merah)}
  .bendera i:nth-child(2){background:var(--flag-hijau)}

  /* Menu dropdown. Sama seperti di landing page, tombolnya dijaga 40px
     supaya tinggi header tetap dan tidak ada isi yang tertutup. */
  .menu-wrapper{position:relative;flex:0 0 auto}
  .tombol-menu{
    width:40px;height:40px;padding:0;cursor:pointer;
    display:flex;align-items:center;justify-content:center;
    background:var(--pld-kuning);border:2px solid var(--dark);
    border-radius:14px;color:var(--dark);
  }
  .tombol-menu:hover{filter:brightness(1.06)}
  .tombol-menu svg{width:18px;height:18px;display:block}
  .dropdown-menu{
    display:none;position:absolute;top:46px;right:0;z-index:50;
    min-width:196px;padding:6px;
    background:#fff;border:2px solid var(--dark);border-radius:16px;
    box-shadow:0 6px 0 rgba(46,43,33,.18);
  }
  .dropdown-menu.tampil{display:block}
  .dropdown-menu a{
    display:flex;align-items:center;min-height:44px;padding:0 12px;
    font-size:.78rem;font-weight:600;color:var(--fiber-800);
    text-decoration:none;border-radius:9px;white-space:nowrap;
  }
  .dropdown-menu a:hover{background:var(--fiber-50)}
  .dropdown-menu a.utama{background:var(--accent);color:var(--accent-teks);font-weight:700}
  .dropdown-menu a.utama:hover{filter:brightness(1.05)}

  /* KEPALA HALAMAN — memakai gaya .blok di landing page: label kecil huruf
     besar di atas judul, bukan judul yang mengambang di tengah. */
  .page-head{padding:22px 16px 4px;text-align:left}
  .page-head .tanda{
    font-size:.6rem;font-weight:700;letter-spacing:.09em;text-transform:uppercase;
    color:var(--purple-teks);
  }
  .page-head h1{font-size:1.3rem;font-weight:400;margin:4px 0 6px;color:var(--purple-teks);line-height:1.3}
  .page-head p{font-size:.82rem;color:var(--fiber-800);margin:0;line-height:1.7}
  /* Hiasan di kepala halaman: bentuknya sengaja diredupkan, bukan dipertajam
     — kepala halaman tidak punya bidang warna yang memisahkannya dari teks
     seperti kartu, jadi bentuk yang tegas akan menabrak paragrafnya. */
  .page-head::before{
    background-image:url('{{ asset('assets/images/pld2026/shapes/shape_3.png') }}'),url('{{ asset('assets/images/pld2026/shapes/shape_1.png') }}');
    background-position:right -26px top -18px,left -30px bottom -26px;
    filter:blur(3px);opacity:.35;
  }

  /* KARTU SECTION — disamakan dengan .blok.putih di landing page. */
  .kartu{
    margin:14px 16px 0;padding:16px;
    border:2px solid var(--fiber-100);
    border-radius:var(--radius);
    background:#fff;
    box-shadow:var(--shadow-kartu);
  }
  /* Awan (shape_3), bukan salib-kotak (shape_7): bentuk bersudut tegak di
     sudut kartu terbaca sebagai kotak gambar yang gagal dimuat, sedangkan
     awan yang dikaburkan terbaca sebagai hiasan. Bentuknya juga sengaja
     dikaburkan sedikit supaya tepinya tidak beradu dengan judul kartu yang
     ada persis di bawahnya. */
  .kartu::before{
    background-image:url('{{ asset('assets/images/pld2026/shapes/shape_3.png') }}');
    background-position:right -30px top -28px;background-size:104px 104px;
    filter:blur(3px);opacity:.34;
  }
  .kartu > h2{
    font-size:1.02rem;font-weight:400;margin:0 0 4px;color:var(--purple-teks);
    display:flex;align-items:center;gap:8px;
  }
  .kartu > h2 .nomor{
    display:inline-flex;align-items:center;justify-content:center;
    width:22px;height:22px;border-radius:50%;
    background:var(--pld-kuning);color:var(--dark);
    font-size:.7rem;font-weight:800;flex:0 0 auto;
    font-family:var(--font-teks);
  }
  .kartu .ket{font-size:.76rem;color:var(--muted);margin:0 0 14px;line-height:1.55}

  /* FIELD */
  .field{margin-bottom:14px}
  .field:last-child{margin-bottom:0}
  .field label{display:block;font-size:.79rem;font-weight:600;margin-bottom:6px;color:#3d2b1f}
  .field .wajib{color:var(--merah)}
  .field .opsional{color:var(--muted);font-weight:400;font-size:.72rem}
  .field input[type=text],
  .field input[type=email],
  .field input[type=tel],
  .field input[type=number],
  .field select,
  .field textarea{
    width:100%;padding:11px 12px;
    border:1px solid var(--fiber-200);border-radius:10px;
    font-family:inherit;font-size:.86rem;background:#fff;color:var(--dark);
  }
  .field input:focus,.field select:focus,.field textarea:focus{
    outline:none;border-color:var(--purple-2);box-shadow:0 0 0 3px rgba(169,127,232,.22);
  }
  .field .bantuan{font-size:.71rem;color:var(--muted);margin:5px 0 0;line-height:1.5}
  .field .bantuan.penting{color:var(--fiber-800);background:var(--fiber-50);padding:7px 9px;border-radius:8px;border-left:3px solid var(--pld-kuning)}

  /* RADIO KARTU */
  .pilihan{display:grid;gap:9px}
  .pilihan label{
    display:flex;gap:10px;align-items:flex-start;
    border:1px solid var(--fiber-200);border-radius:11px;padding:12px;
    cursor:pointer;font-size:.83rem;font-weight:600;margin:0;
    transition:border-color .15s, background .15s;
  }
  .pilihan label:hover{border-color:var(--purple-2)}
  .pilihan input{margin-top:3px;accent-color:var(--purple-teks)}
  .pilihan label.aktif{border-color:var(--purple-2);background:rgba(201,174,247,.22)}
  .pilihan .sub{display:block;font-weight:400;font-size:.72rem;color:var(--muted);margin-top:2px;line-height:1.45}

  /* PESERTA */
  .peserta{
    border:1px solid var(--fiber-100);border-radius:12px;
    padding:12px;margin-bottom:10px;background:var(--fiber-50);
  }
  .peserta .baris-atas{display:flex;align-items:center;justify-content:space-between;margin-bottom:8px}
  .peserta .label-peserta{font-size:.78rem;font-weight:700;color:var(--fiber-800)}
  .peserta input{width:100%;padding:10px 11px;border:1px solid var(--fiber-200);border-radius:9px;font-family:inherit;font-size:.85rem}
  .peserta .catatan-penting{
    font-size:.71rem;color:var(--fiber-800);background:#fff;
    border-left:3px solid var(--accent);padding:7px 9px;border-radius:7px;
    margin-top:8px;line-height:1.5;
  }
  .btn-hapus{
    background:none;border:none;color:var(--merah);font-size:.73rem;
    font-weight:600;cursor:pointer;padding:2px 4px;font-family:inherit;
  }
  .btn-tambah{
    width:100%;padding:11px;border:1.5px dashed var(--fiber-200);
    background:#fff;border-radius:10px;color:var(--fiber-800);
    font-weight:600;font-size:.81rem;cursor:pointer;font-family:inherit;
  }
  .btn-tambah:disabled{opacity:.45;cursor:not-allowed}

  /* TOMBOL NOMINAL CEPAT */
  .nominal-cepat{display:flex;flex-wrap:wrap;gap:8px;margin-bottom:10px}
  .nominal-cepat button{
    flex:1 1 auto;padding:9px 12px;border-radius:999px;
    border:1px solid var(--fiber-200);background:#fff;
    font-family:inherit;font-size:.79rem;font-weight:600;cursor:pointer;color:var(--fiber-800);
  }
  .nominal-cepat button.aktif{background:var(--accent);border-color:var(--accent);color:#4a2d00}

  /* RINGKASAN */
  .ringkas{font-size:.83rem}
  .ringkas .baris{
    display:flex;justify-content:space-between;gap:12px;
    padding:8px 0;border-bottom:1px dashed var(--fiber-100);
  }
  .ringkas .baris:last-child{border-bottom:none}
  .ringkas .baris .label{color:var(--muted)}
  .ringkas .baris .nilai{font-weight:600;text-align:right}
  .ringkas .total{
    display:flex;justify-content:space-between;gap:12px;
    margin-top:10px;padding-top:12px;border-top:2px solid var(--fiber-200);
    font-size:.95rem;font-weight:800;color:#5c2f8f;
  }
  .ringkas .grup{margin-bottom:14px}
  .ringkas .grup:last-child{margin-bottom:0}
  .ringkas .grup h3{
    font-size:.75rem;text-transform:uppercase;letter-spacing:.06em;
    color:var(--fiber-600);margin:0 0 6px;font-weight:700;
  }

  /* PERNYATAAN */
  .pernyataan label{
    display:flex;gap:10px;align-items:flex-start;
    font-size:.8rem;line-height:1.6;margin-bottom:12px;cursor:pointer;
  }
  .pernyataan input{margin-top:3px;accent-color:var(--purple-teks);flex:0 0 auto}
  .pernyataan label:last-of-type{margin-bottom:0}

  /* TOMBOL BESAR */
  .btn{
    display:block;width:100%;padding:14px;border-radius:12px;border:none;
    font-family:inherit;font-size:.9rem;font-weight:700;cursor:pointer;text-align:center;
    text-decoration:none;
  }
  /* Tombol utama memakai bentuk yang sama dengan landing page: kapsul dengan
     gradien ungu → aksen. Radiusnya 999px dan bukan 12px seperti sebelumnya
     supaya tombol "Daftar" di landing page dan tombol kirim di sini terbaca
     sebagai hal yang sama. */
  /* Panduan §5.5: tombol memakai warna SOLID dari palet, teks tegas, bentuk
     pill. Gradien ungu->aksen yang lama diganti kuning solid bergaris tinta
     — gradien tidak ada di palet, dan warna solid yang bertabrakan dengan
     garis hitam justru yang memberi kesan sablon/stempel. */
  .btn-utama{
    display:flex;align-items:center;justify-content:center;gap:8px;
    min-height:50px;padding:14px 20px;border:2px solid var(--dark);border-radius:999px;
    background:var(--pld-kuning);
    color:var(--accent-teks);font-family:var(--font-teks);font-size:.92rem;font-weight:800;
    text-decoration:none;cursor:pointer;
    box-shadow:0 5px 0 rgba(46,43,33,.22);
    transition:transform .12s, box-shadow .12s;
  }
  .btn-utama:active{transform:translateY(2px);box-shadow:0 3px 0 rgba(46,43,33,.22)}
  .btn-utama:hover{filter:brightness(1.04)}
  .btn-utama:disabled{opacity:.5;cursor:not-allowed;box-shadow:none;transform:none}
  .btn-hijau{background:var(--pld-limau);color:#22400A}
  .btn-garis{background:#fff;border:2px solid var(--fiber-200);color:var(--fiber-800);box-shadow:0 4px 0 rgba(46,43,33,.08)}
  .btn-wa{background:#25D366;color:#fff}
  .aksi{margin:18px 16px 0;display:grid;gap:10px}

  /* FOOTER — memakai footer yang sama dengan landing page: satu bidang ungu
     muda polos, logo di kiri, alamat & kontak rata kiri di kanannya.
     Halaman ini sebelumnya berakhir begitu saja setelah tombol "Kembali", jadi
     pengunjung yang sampai bawah tidak punya jalan ke informasi lembaga. */
  footer{
    margin:22px 16px 0;padding:18px 16px;border-radius:var(--radius);
    background:var(--pld-ungu);color:var(--pld-ungu-tua);
    position:relative;isolation:isolate;overflow:hidden;
  }
  /* Bidang ungu pastel adalah satu-satunya bidang besar berwarna di halaman
     ini, jadi di sinilah bentuk terang dari palet paling terasa — pink dan
     kuning di atas ungu, persis contoh §5.2 panduan. Tidak di-blur: di sini
     bentuknya memang jadi ornamen, bukan latar teks, dan letaknya di sudut
     yang tidak ditempati tulisan. */
  footer::before{
    content:'';position:absolute;inset:0;z-index:-1;pointer-events:none;
    background-repeat:no-repeat;
    background-image:url('{{ asset('assets/images/pld2026/shapes/shape_6.png') }}'),url('{{ asset('assets/images/pld2026/shapes/shape_9.png') }}');
    background-position:right -34px top -30px,left -40px bottom -46px;
    background-size:118px 118px,104px 104px;
    /* Lebih redup daripada hiasan di kartu (0,4): footer memuat alamat dan
       nomor kontak, dan itu satu-satunya isi footer yang orang salin. */
    opacity:.34;
  }
  .footer-isi{display:flex;align-items:center;gap:18px;flex-wrap:wrap}
  .footer-logo{flex:0 0 auto;width:200px;max-width:100%;line-height:0}
  .footer-logo img{width:100%;height:auto;display:block;border-radius:50px}
  .footer-kanan{flex:1 1 170px;min-width:0;text-align:left}
  .footer-kanan h4{font-size:.84rem;font-weight:400;margin:0 0 3px;color:var(--pld-ungu-tua);font-family:var(--font-judul)}
  .footer-kanan p{margin:0 0 10px;font-size:.74rem;line-height:1.6;color:rgba(85,58,134,.92)}
  .footer-kanan p:last-child{margin-bottom:0}
  .footer-kanan a{color:inherit;text-decoration:underline}
  .footer-bawah{
    margin:16px 0 0;padding-top:12px;border-top:1px solid rgba(85,58,134,.22);
    font-size:.65rem;line-height:1.6;color:rgba(85,58,134,.78);
  }
  .footer-bawah strong{color:var(--pld-ungu-tua);font-weight:700}

  /* ALERT — kini berwarna solid dari palet dengan garis tinta, sama seperti
     tombol. Tujuannya sama: terbaca sebagai tempelan kertas, bukan sebagai
     kotak gradien lembut. */
  .alert{
    margin:16px 16px 0;padding:12px 14px;border-radius:14px;font-size:.8rem;line-height:1.55;
    border:2px solid var(--dark);
  }
  .alert-error{background:var(--pld-pink);color:#7A1F33}
  .alert-sukses{background:var(--pld-hijau-muda);color:#2C5209}
  .alert-info{background:#fff;border-color:var(--fiber-200);color:var(--fiber-800)}
  .alert ul{margin:6px 0 0;padding-left:18px}

  /* LENCANA STATUS — diwarnai dari palet; "menunggu" memakai kuning, "beres"
     hijau limau, "bermasalah" coral. Yang lama (oranye pastel / lavender /
     hijau daun) berasal dari palet sebelumnya dan sekarang jadi satu-satunya
     warna di halaman yang tidak ada di panduan. */
  .status{
    display:inline-block;padding:5px 12px;border-radius:999px;
    font-size:.72rem;font-weight:700;
  }
  .status-menunggu_pembayaran{background:var(--pld-kuning);color:#5A4200}
  .status-menunggu_verifikasi{background:#CFEBFB;color:#0A5478}
  .status-terverifikasi{background:var(--pld-hijau-muda);color:#2C5209}
  /* Pembayaran on-the-spot: sama-sama lunas, jadi tetap keluarga hijau —
     yang membedakan hanya bahwa uangnya diterima di lokasi acara, bukan
     lewat transfer. Nada hijau ini sedikit lebih dalam supaya baris OTS
     bisa dikenali sekilas saat daftar pendaftaran panjang. */
  .status-terverifikasi_ots{background:#C7E5D1;color:#1E4A22}
  .status-ditolak,.status-dibatalkan{background:var(--pld-pink);color:#7A1F33}

  /* KODE UNIK & TOTAL */
  .kotak-bayar{
    background:#fff;
    border:2px solid var(--dark);border-radius:18px;
    padding:18px 16px;text-align:center;margin:16px 16px 0;
    box-shadow:0 6px 0 rgba(46,43,33,.16);
  }
  /* Bentuk diredupkan habis-habisan di sini: kotak ini memuat nominal yang
     harus dibaca persis sampai digit terakhir, dan itu satu-satunya isi
     halaman pembayaran yang tidak boleh salah baca. */
  .kotak-bayar::before{
    background-image:url('{{ asset('assets/images/pld2026/shapes/shape_9.png') }}'),url('{{ asset('assets/images/pld2026/shapes/shape_5.png') }}');
    background-position:left -44px top -40px,right -46px bottom -40px;
    background-size:120px 120px,110px 110px;
    filter:blur(6px);opacity:.34;
  }
  .kotak-bayar .label{font-size:.75rem;color:var(--fiber-600);font-weight:600;letter-spacing:.05em;text-transform:uppercase}
  .kotak-bayar .total{font-size:1.9rem;font-weight:400;color:var(--purple-teks);margin:6px 0 0;letter-spacing:.01em;font-family:var(--font-judul)}
  .kotak-bayar .total .kode{background:var(--accent);border-radius:6px;padding:0 5px;color:#4a2d00}
  .kotak-bayar .pecah{font-size:.76rem;color:var(--muted);margin-top:8px;line-height:1.6}
  .peringatan-tepat{
    margin:16px 16px 0;padding:13px 14px;border-radius:14px;
    background:var(--pld-kuning);border:2px solid var(--dark);color:#5A4200;
    font-size:.79rem;line-height:1.6;
  }
  .peringatan-tepat strong{display:block;margin-bottom:3px}

  .qris{
    width:100%;max-width:300px;display:block;margin:0 auto;
    border:1px solid var(--fiber-200);border-radius:12px;background:#fff;
  }

  .daftar-isi{list-style:none;padding:0;margin:0;font-size:.83rem}
  .daftar-isi li{padding:9px 0;border-bottom:1px dashed var(--fiber-100);display:flex;justify-content:space-between;gap:12px}
  .daftar-isi li:last-child{border-bottom:none}
  .daftar-isi .label{color:var(--muted)}
  .daftar-isi .nilai{font-weight:600;text-align:right}
  .daftar-isi .nilai .kode{background:var(--accent);border-radius:5px;padding:0 4px;color:#4a2d00}

  /* TABEL / KARTU PENDAFTARAN (halaman akses) */
  .kartu-pendaftaran{
    display:block;text-decoration:none;color:inherit;
    border:1px solid var(--fiber-100);border-radius:13px;padding:14px;
    margin-bottom:10px;background:#fff;
  }
  .kartu-pendaftaran:hover{border-color:var(--purple-2)}
  .kartu-pendaftaran .atas{display:flex;justify-content:space-between;gap:10px;align-items:center;margin-bottom:6px}
  .kartu-pendaftaran .id{font-weight:700;font-size:.85rem;color:#5c2f8f}
  .kartu-pendaftaran .meta{font-size:.75rem;color:var(--muted);line-height:1.6}
  .kartu-pendaftaran .nominal{font-weight:700;font-size:.9rem;margin-top:6px}

  /* ===================================================================
     HALAMAN STATUS PENDAFTAR
     Susunan halaman ini berubah mengikuti status_bayar: yang belum bayar
     melihat tagihan, yang sudah terverifikasi melihat tiket. Kelas-kelas
     di bawah adalah bagian yang berubah wujud itu.
     =================================================================== */

  /* KEPALA BERPWARNA — menggantikan .page-head di halaman pembayaran.
     Warnanya mengikuti status yang sama dengan lencana .status-* di atas,
     supaya kepala halaman dan lencananya tidak pernah bertentangan. */
  .hero-status{
    margin:16px 16px 0;padding:17px 16px;border-radius:var(--radius);
    border:1px solid var(--fiber-100);background:#fff;
  }
  .hero-status .tanda{
    display:block;font-size:.6rem;font-weight:700;letter-spacing:.09em;
    text-transform:uppercase;opacity:.85;
  }
  .hero-status h1{font-size:1.15rem;font-weight:800;margin:5px 0 6px;line-height:1.3}
  .hero-status p{font-size:.81rem;margin:0;line-height:1.65;opacity:.92}
  .hero-status .nomor-reg{
    display:inline-block;margin-top:11px;padding:5px 11px;border-radius:8px;
    background:rgba(255,255,255,.72);border:1px solid rgba(0,0,0,.05);
    font-family:ui-monospace,SFMono-Regular,Consolas,monospace;
    font-size:.75rem;font-weight:700;letter-spacing:.02em;word-break:break-all;
  }
  /* Warna kepala mengikuti lencana .status-* di atas, dan keduanya kini
     memakai palet yang sama — sebelumnya punya nilai pastelnya sendiri dan
     bisa berbeda nada dari lencananya. */
  .hero-status.menunggu_pembayaran{background:var(--pld-kuning);border-color:#E0B900;color:#5A4200}
  .hero-status.menunggu_verifikasi{background:#CFEBFB;border-color:#8FCFEF;color:#0A5478}
  .hero-status.terverifikasi{background:var(--pld-hijau-muda);border-color:#A8D95C;color:#2C5209}
  .hero-status.ditolak,.hero-status.dibatalkan{background:var(--pld-pink);border-color:#E3778C;color:#7A1F33}
  /* Bentuk di kepala berwarna: satu, di sudut kanan atas, tidak di-blur —
     kepala ini pendek, jadi bentuk besar yang kabur justru menutupi
     barisnya. */
  .hero-status::before{
    background-image:url('{{ asset('assets/images/pld2026/shapes/shape_4.png') }}');
    background-position:right -26px top -28px;background-size:104px 104px;
    opacity:.42;
  }

  /* LANGKAH PENDAFTARAN — tiga titik: Daftar, Bayar, Terverifikasi. */
  .langkah{
    margin:14px 16px 0;padding:14px 10px 12px;
    display:flex;align-items:flex-start;
    border:1px solid var(--fiber-100);border-radius:var(--radius);
    background:#fff;box-shadow:var(--shadow-kartu);
  }
  .langkah .titik{
    position:relative;flex:1 1 0;min-width:0;padding:0 2px;
    display:flex;flex-direction:column;align-items:center;gap:6px;text-align:center;
  }
  /* Garis penghubung digambar dari pusat satu titik ke pusat berikutnya. */
  .langkah .titik::before{
    content:"";position:absolute;top:13px;left:50%;width:100%;height:2px;
    background:var(--fiber-100);z-index:0;
  }
  .langkah .titik:last-child::before{content:none}
  .langkah .titik.selesai::before{background:var(--hijau)}
  .langkah .lingkaran{
    position:relative;z-index:1;flex:0 0 auto;
    width:26px;height:26px;border-radius:50%;
    display:flex;align-items:center;justify-content:center;
    background:var(--fiber-100);color:var(--fiber-600);
    font-size:.72rem;font-weight:800;
  }
  .langkah .titik.selesai .lingkaran{background:var(--pld-hijau-muda);color:#2C5209}
  .langkah .titik.kini .lingkaran{background:var(--pld-kuning);color:var(--accent-teks)}
  .langkah .nama{position:relative;z-index:1;font-size:.66rem;font-weight:600;color:var(--muted);line-height:1.35}
  .langkah .titik.selesai .nama,.langkah .titik.kini .nama{color:var(--fiber-800);font-weight:700}

  /* TIKET.

     Aturan .tiket/.barcode yang dulu ada di sini sudah dihapus: sejak tiket
     menjadi satu kartu PER PENDAFTARAN, kartunya digambar server sebagai PNG
     (App\Services\Pld2026TiketGambar) dan tidak ada lagi elemen HTML yang
     memakai kelas-kelas itu. Aturannya kini tinggal di pembayaran.blade.php,
     tempat satu-satunya tiket dirender. */

  /* ARISAN INFO — baris label/nilai untuk data hari-H dan kehadiran. */
  .baris-info{
    display:flex;justify-content:space-between;gap:12px;
    padding:8px 0;border-bottom:1px dashed var(--fiber-100);
    font-size:.8rem;line-height:1.55;
  }
  .baris-info:last-child{border-bottom:none}
  .baris-info .label{color:var(--muted);flex:0 0 auto}
  .baris-info .nilai{font-weight:600;text-align:right;min-width:0}

  /* Belum ditetapkan panitia. Ditampilkan apa adanya, bukan dikosongkan —
     pendaftar berhak tahu bahwa informasinya memang belum ada, bukan lupa
     dimuat. */
  .belum-ada{
    display:block;padding:10px 12px;border-radius:12px;text-align:center;
    background:var(--fiber-50);border:2px dashed var(--fiber-200);
    font-size:.75rem;color:var(--fiber-600);line-height:1.6;
  }

  /* LENCANA KECIL — kehadiran peserta, penerima kit. */
  .lencana{
    display:inline-block;padding:2px 8px;border-radius:999px;
    font-size:.63rem;font-weight:700;vertical-align:middle;
  }
  .lencana-hadir{background:var(--pld-hijau-muda);color:#2C5209}
  .lencana-belum{background:var(--fiber-50);color:var(--fiber-600);border:1px solid var(--fiber-100)}
  .lencana-kit{background:var(--pld-kuning);color:#5A4200}

  /* RINCIAN TERLIPAT — biaya tetap bisa diperiksa, tapi tidak lagi
     mendominasi halaman yang sudah selesai dibayar. */
  .rincian{margin-top:10px}
  .rincian summary{
    display:flex;align-items:center;justify-content:space-between;gap:8px;
    padding:7px 0;cursor:pointer;list-style:none;
    font-size:.77rem;font-weight:700;color:var(--fiber-800);
  }
  .rincian summary::-webkit-details-marker{display:none}
  .rincian summary::after{content:"\25BE";color:var(--fiber-600);font-size:.7rem;transition:transform .15s}
  .rincian[open] summary::after{transform:rotate(180deg)}
  .rincian .isi{border-top:1px dashed var(--fiber-100);padding-top:4px}

  /* KARTU DAFTAR PENDAFTARAN (halaman akses) — diwarnai per status. */
  .kartu-pendaftaran.terverifikasi{border-color:#A8D95C;background:#F5FDE8}
  .kartu-pendaftaran.ditolak,.kartu-pendaftaran.dibatalkan{border-color:#E3778C;background:#FEF1F4}
  .kartu-pendaftaran .siap{
    display:inline-flex;align-items:center;gap:6px;margin-top:7px;
    font-size:.77rem;font-weight:700;color:#2C5209;
  }
  .kartu-pendaftaran .siap svg{width:14px;height:14px;flex:0 0 auto}

  /* ---------------------------------------------------------------
     MODAL FAQ
     ---------------------------------------------------------------
     Dipakai di setiap halaman, karena tautan "FAQ" ada di header. Ditulis
     tanpa pustaka apa pun supaya tetap bekerja walau skrip halaman gagal
     dimuat. */
  .modal{
    position:fixed;inset:0;z-index:60;
    padding:16px;
    background:rgba(46,43,33,.6);
    -webkit-backdrop-filter:blur(3px);backdrop-filter:blur(3px);
    overflow-y:auto;
    overscroll-behavior:contain;
  }
  /* `hidden` di markup jadi penentu tampil/tidaknya — tidak ada kelas terpisah
     yang bisa bentrok dengannya. */
  .modal[hidden]{display:none}
  .modal-kartu{
    max-width:480px;margin:34px auto 16px;
    padding:16px;
    background:var(--pld-krem);
    border-radius:var(--radius);
    border:2px solid var(--dark);
    box-shadow:0 24px 60px rgba(46,43,33,.4);
    position:relative;isolation:isolate;overflow:hidden;
  }
  .modal-kartu::before{
    content:'';position:absolute;inset:0;z-index:-1;pointer-events:none;
    background-repeat:no-repeat;
    background-image:url('{{ asset('assets/images/pld2026/shapes/shape_3.png') }}'),url('{{ asset('assets/images/pld2026/shapes/shape_1.png') }}');
    background-position:right -40px top -36px,left -34px bottom -30px;
    background-size:118px 118px,86px 86px;
    filter:blur(4px);opacity:.34;
  }
  .modal-kepala{
    display:flex;align-items:flex-start;justify-content:space-between;gap:12px;
    margin-bottom:14px;
  }
  .modal-kepala .tanda{
    font-size:.6rem;font-weight:700;letter-spacing:.09em;text-transform:uppercase;
    color:var(--purple-teks);
  }
  .modal-kepala h2{font-size:1.02rem;font-weight:800;margin:5px 0 0;color:var(--purple-teks);line-height:1.35}
  .modal-tutup{
    width:36px;height:36px;flex:0 0 auto;padding:0;cursor:pointer;
    display:flex;align-items:center;justify-content:center;
    background:#fff;border:1px solid var(--fiber-100);border-radius:11px;
    color:var(--fiber-800);
  }
  .modal-tutup:hover{background:var(--fiber-100)}
  .modal-tutup svg{width:15px;height:15px;display:block}
  /* Latar halaman tidak ikut menggulir selama modal terbuka. */
  body.modal-terbuka{overflow:hidden}

  /* DAFTAR FAQ — dipakai di dalam modal. */
  .daftar-faq{display:flex;flex-direction:column;gap:9px}
  .faq-item{
    background:#fff;border-radius:15px;overflow:hidden;
    border:2px solid var(--fiber-100);
  }
  .faq-item summary{
    padding:13px 14px;cursor:pointer;list-style:none;
    display:flex;align-items:center;justify-content:space-between;gap:10px;
    font-size:.78rem;font-weight:700;color:var(--dark);line-height:1.45;
  }
  .faq-item summary::-webkit-details-marker{display:none}
  .faq-item summary .tanda-buka{
    color:var(--purple-2);font-size:1.1rem;font-weight:700;flex:0 0 auto;
    transition:transform .25s ease;line-height:1;
  }
  .faq-item[open] summary .tanda-buka{transform:rotate(45deg)}
  .faq-item .jawab{
    padding:0 14px 13px;font-size:.74rem;color:var(--fiber-800);line-height:1.75;
  }
  .faq-item .jawab strong{color:var(--dark)}

  /* ===================================================================
     UKURAN KOLOM ISIAN DI PERANGKAT SENTUH — 16px
     ===================================================================
     iOS Safari memperbesar seluruh halaman begitu sebuah kolom isian
     difokus, kalau huruf kolom itu lebih kecil dari 16px. Kolom di modul
     ini .86rem dan .85rem, jadi setiap kali pengunjung iPhone menyentuh
     kolom email atau nama peserta, halamannya meloncat zoom dan harus
     dicubit kembali.

     16px di sini bukan pilihan desain, melainkan ambang yang dipaksakan
     peramban. Nilai rem di atas dibiarkan apa adanya supaya tampilan
     desktop tidak ikut berubah — blok ini hanya menyentuh perangkat yang
     memang punya masalahnya.

     Sengaja BUKAN maximum-scale=1 di meta viewport: itu memang ikut
     mematikan auto-zoom, tetapi sekaligus mencabut hak pengunjung
     mencubit halaman. Regresi aksesibilitas itu lebih mahal daripada
     satu blok CSS ini.

     Diletakkan paling akhir supaya menang atas aturan di atasnya tanpa
     perlu menaikkan spesifisitasnya.
     ------------------------------------------------------------------- */
  @media (hover:none) and (pointer:coarse){
    .field input[type=text],
    .field input[type=email],
    .field input[type=tel],
    .field input[type=number],
    .field select,
    .field textarea,
    .peserta input{
      font-size:16px;
    }
  }
</style>

{{-- Halaman anak boleh menitipkan CSS atau meta tambahan ke sini. Diletakkan
     SETELAH <style> di atas, jadi aturan yang dititipkan menang saat
     specificity-nya sama. --}}
@stack('kepala')
</head>
<body>
{{-- `main-container` diberi section kelas tambahan: halaman kolektif
     memakainya untuk melebarkan wadah menjadi penuh layar, sementara
     halaman pendaftaran perorangan tetap 480px. --}}
<div class="main-container @yield('kelas-wadah')">

  <header>
    <a class="merek" href="{{ route('pld2026.index') }}">
      <img src="{{ asset('assets/images/pld2026/logo_all.png') }}" alt="Palestine Day 2026">
      <span class="teks">
        <span class="baris-1">
          <span class="nama">Palestine Day 2026</span>
          <span class="bendera" aria-hidden="true"><i></i><i></i></span>
        </span>
        {{-- 'sub' diisi per halaman lewat @yield, supaya baris kedua header
             ikut menyebut halaman yang sedang dibuka. --}}
        <span class="sub">@yield('subjudul', 'Beranda')</span>
      </span>
    </a>

    <div class="menu-wrapper">
      <button type="button" class="tombol-menu" aria-label="Buka menu"
              aria-haspopup="true" aria-expanded="false" aria-controls="menu-utama">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor"
             stroke-width="2.2" stroke-linecap="round" aria-hidden="true">
          <line x1="3" y1="6" x2="21" y2="6"/>
          <line x1="3" y1="12" x2="21" y2="12"/>
          <line x1="3" y1="18" x2="21" y2="18"/>
        </svg>
      </button>

      <nav class="dropdown-menu" id="menu-utama">
        <a class="utama" href="{{ route('pld2026.pendaftaran.form') }}">Daftar Sekarang</a>
        <a href="{{ route('pld2026.histori.form') }}">Histori Pendaftaran</a>
        {{-- Membuka modal, tidak berpindah halaman: isi FAQ sama di mana pun,
             dan pengunjung tidak kehilangan tempatnya. --}}
        <a href="#" id="buka-faq" aria-haspopup="dialog">FAQ</a>
      </nav>
    </div>
  </header>

  @if (session('sukses'))
    <div class="alert alert-sukses">{{ session('sukses') }}</div>
  @endif

  {{-- Halaman yang menampilkan galatnya sendiri di bawah tiap kolom (mis.
       formulir bertahap di halaman pendaftaran) mematikan ringkasan ini
       dengan @section('galat-sendiri') … @endsection supaya tiap pesan tidak
       muncul dua kali. $__env->hasSection() dipakai, bukan @hasSection, karena
       yang terakhir menuntut isi section-nya tidak kosong. --}}
  @if ($errors->any() && ! $__env->hasSection('galat-sendiri'))
    <div class="alert alert-error">
      <strong>Mohon diperiksa kembali:</strong>
      <ul>
        @foreach ($errors->all() as $pesan)
          <li>{{ $pesan }}</li>
        @endforeach
      </ul>
    </div>
  @endif

  @yield('konten')

  {{-- Tombol kembali hanya berguna di halaman anak. Landing page adalah
       halaman utama itu sendiri, jadi tidak perlu menautkan dirinya. --}}
  @unless (request()->routeIs('pld2026.index'))
    <div class="aksi" style="margin-top:26px">
      <a class="btn btn-garis" href="{{ route('pld2026.index') }}">Kembali ke Halaman Utama</a>
    </div>
  @endunless

  {{-- Footer yang sama dengan landing page. Nomor dan alamatnya tetap dibaca
       dari config/pld2026.php, bukan ditulis di sini — aturan modul ini. --}}
  @php
      $waTampil = preg_replace('/^62/', '0', (string) \App\Services\Pld2026Pengaturan::ambil('wa_panitia'));
      $waTampil = preg_replace('/^(\d{4})(\d{4})(\d+)$/', '$1-$2-$3', $waTampil);
      $instagram = \App\Services\Pld2026Pengaturan::ambil('instagram');
  @endphp
  <footer>
    <div class="footer-isi">
      <div class="footer-logo">
        <img src="{{ asset('assets/images/pld2026/logo_all.png') }}"
             alt="Yayasan Rabbani Asyya, Sekolah Rabbani, SMP Rabbani, Sedekah Recehan, dan Palestine Day 2026">
      </div>

      <div class="footer-kanan">
        <h4>Alamat</h4>
        <p>{{ \App\Services\Pld2026Pengaturan::ambil('alamat_sekretariat') }}</p>

        <h4>
          <a href="https://wa.me/{{ \App\Services\Pld2026Pengaturan::ambil('wa_panitia') }}" target="_blank" rel="noopener">Kontak : {{ $waTampil }}</a>
        </h4>
        <p>
          <a href="https://instagram.com/{{ $instagram }}" target="_blank" rel="noopener">&#64;{{ $instagram }}</a>
        </p>
      </div>
    </div>

    <p class="footer-bawah">
      Diselenggarakan oleh <strong>Sekolah Rabbani</strong> berkolaborasi dengan <strong>Sedekah Recehan</strong>.
    </p>
  </footer>

</div>

{{-- Modal FAQ. Diletakkan di luar .main-container karena ia lapisan penutup
     halaman, bukan isi halaman. Isinya dari partial supaya tidak ada salinan
     kedua yang bisa berbeda antar halaman. --}}
<div class="modal" id="modal-faq" role="dialog" aria-modal="true"
     aria-labelledby="modal-faq-judul" hidden>
  <div class="modal-kartu">
    <div class="modal-kepala">
      <div>
        <span class="tanda">Tanya Jawab</span>
        <h2 id="modal-faq-judul">Pertanyaan yang Sering Diajukan</h2>
      </div>
      <button type="button" class="modal-tutup" aria-label="Tutup FAQ">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4"
             stroke-linecap="round" aria-hidden="true">
          <line x1="5" y1="5" x2="19" y2="19"/>
          <line x1="19" y1="5" x2="5" y2="19"/>
        </svg>
      </button>
    </div>

    @include('pld2026._faq-baru')
  </div>
</div>

<script>
/* Modal FAQ — dipakai di setiap halaman. Ditulis tanpa dependensi dan tanpa
   syarat apa pun pada markup halaman, supaya tetap bekerja walau skrip lain
   gagal dimuat. */
(function () {
  'use strict';

  var modal = document.getElementById('modal-faq');
  var pembuka = document.getElementById('buka-faq');
  if (!modal || !pembuka) return;

  var tombolTutup = modal.querySelector('.modal-tutup');
  var fokusSebelumnya = null;

  function buka() {
    // Simpan fokus asal supaya bisa dikembalikan saat modal ditutup — pembaca
    // layar tidak terlempar ke awal halaman.
    fokusSebelumnya = document.activeElement;
    modal.hidden = false;
    document.body.classList.add('modal-terbuka');
    if (tombolTutup) tombolTutup.focus();
  }

  function tutup() {
    modal.hidden = true;
    document.body.classList.remove('modal-terbuka');
    if (fokusSebelumnya && typeof fokusSebelumnya.focus === 'function') {
      fokusSebelumnya.focus();
    }
  }

  pembuka.addEventListener('click', function (e) {
    e.preventDefault();
    buka();
  });

  if (tombolTutup) tombolTutup.addEventListener('click', tutup);

  // Klik di latar gelap menutup; klik di dalam kartu tidak.
  modal.addEventListener('click', function (e) {
    if (e.target === modal) tutup();
  });

  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape' && !modal.hidden) tutup();
  });
})();
</script>

<script>
/* Menu header. Ditulis inline dan tanpa dependensi supaya tetap bekerja di
   halaman mana pun yang memakai layout ini, termasuk saat halaman lain gagal
   memuat skripnya sendiri. */
(function () {
  'use strict';

  var tombol = document.querySelector('.tombol-menu');
  var menu = document.querySelector('.dropdown-menu');
  if (!tombol || !menu) return;

  function tutup() {
    menu.classList.remove('tampil');
    tombol.setAttribute('aria-expanded', 'false');
  }

  tombol.addEventListener('click', function (e) {
    e.stopPropagation();
    var terbuka = menu.classList.toggle('tampil');
    tombol.setAttribute('aria-expanded', terbuka ? 'true' : 'false');
  });

  menu.addEventListener('click', function (e) {
    if (e.target.closest('a')) tutup();
  });

  document.addEventListener('click', function (e) {
    if (!e.target.closest('.menu-wrapper')) tutup();
  });

  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') tutup();
  });
})();
</script>

@stack('skrip')
</body>
</html>
