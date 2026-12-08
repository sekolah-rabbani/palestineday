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
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
<style>
  :root{
    --purple-1:#f3a6ff;
    --purple-2:#d88dff;
    --purple-teks:#5c2f8f;
    --accent:#FFB52E;
    --accent-teks:#4a2d00;
    --white:#ffffff;
    --muted:#777;
    --dark:#111;

    --fiber-50:#FBF6EF;
    --fiber-100:#F3E9DC;
    --fiber-200:#E0C9A6;
    --fiber-600:#A87E52;
    --fiber-800:#6B4A2B;

    /* Warna bendera Palestina — aksen identitas, sama seperti di landing page.
       Dipisahkan dari --hijau/--merah di bawah, yang warnanya FUNGSIONAL:
       keduanya menandai status pembayaran, bukan identitas acara. */
    --flag-merah:#E4312B;
    --flag-hijau:#007A3D;
    --flag-hitam:#000000;

    --hijau:#1f9d55;
    --merah:#c0392b;

    --radius:16px;
    --shadow-kartu:0 4px 14px rgba(107,74,43,.08);
  }
  *{box-sizing:border-box}
  html{scroll-behavior:smooth}
  body{
    font-family:'Poppins',sans-serif;
    margin:0;
    color:var(--dark);
    background:var(--fiber-50);
    -webkit-font-smoothing:antialiased;
    -moz-osx-font-smoothing:grayscale;
    overflow-x:hidden;
  }
  .main-container{
    max-width:480px;width:100%;margin:0 auto;
    position:relative;
    background:#fff;min-height:100vh;
    padding-bottom:16px; /* ruang napas setelah footer */
  }
  /* Layar lebar: halaman tampil sebagai kartu mengambang di atas latar
     lavender — perlakuan yang sama untuk semua halaman modul ini.
     Sengaja TANPA `overflow:hidden`: properti itu menjadikan .main-container
     sebagai scroll container, dan itu mematikan position:sticky pada header.
     Sudut atas dibulatkan langsung di header; sudut bawah sudah dibulatkan
     oleh background .main-container sendiri. */
  @media (min-width:900px){
    body{background:#efe7f7}
    .main-container{
      margin:24px auto;border-radius:22px;
      box-shadow:0 18px 50px rgba(76,31,122,.18);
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
    background:rgba(255,255,255,.88);
    backdrop-filter:blur(12px);-webkit-backdrop-filter:blur(12px);
    border-bottom:1px solid var(--fiber-100);
  }
  .merek{display:flex;align-items:center;gap:9px;text-decoration:none;color:inherit;min-width:0}
  .merek img{height:32px;width:auto;object-fit:contain;flex:0 0 auto}
  .merek .teks{display:flex;flex-direction:column;line-height:1.2;min-width:0}
  .merek .baris-1{display:flex;align-items:center;gap:5px}
  .merek .nama{font-size:.8rem;font-weight:800;color:var(--purple-teks);white-space:nowrap}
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
    background:var(--fiber-50);border:1px solid var(--fiber-100);
    border-radius:12px;color:var(--fiber-800);
  }
  .tombol-menu:hover{background:var(--fiber-100)}
  .tombol-menu svg{width:18px;height:18px;display:block}
  .dropdown-menu{
    display:none;position:absolute;top:46px;right:0;z-index:50;
    min-width:196px;padding:6px;
    background:#fff;border:1px solid var(--fiber-100);border-radius:14px;
    box-shadow:0 10px 30px rgba(76,31,122,.18);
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
  .page-head h1{font-size:1.25rem;font-weight:800;margin:4px 0 6px;color:var(--purple-teks);line-height:1.3}
  .page-head p{font-size:.82rem;color:var(--fiber-800);margin:0;line-height:1.7}

  /* KARTU SECTION — disamakan dengan .blok.putih di landing page. */
  .kartu{
    margin:14px 16px 0;padding:16px;
    border:1px solid var(--fiber-100);
    border-radius:var(--radius);
    background:#fff;
    box-shadow:var(--shadow-kartu);
  }
  .kartu > h2{
    font-size:.95rem;font-weight:800;margin:0 0 4px;color:var(--purple-teks);
    display:flex;align-items:center;gap:8px;
  }
  .kartu > h2 .nomor{
    display:inline-flex;align-items:center;justify-content:center;
    width:22px;height:22px;border-radius:50%;
    background:var(--purple-1);color:#4a1a5c;
    font-size:.72rem;font-weight:800;flex:0 0 auto;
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
    outline:none;border-color:var(--purple-2);box-shadow:0 0 0 3px rgba(216,141,255,.16);
  }
  .field .bantuan{font-size:.71rem;color:var(--muted);margin:5px 0 0;line-height:1.5}
  .field .bantuan.penting{color:var(--fiber-800);background:var(--fiber-50);padding:7px 9px;border-radius:8px;border-left:3px solid var(--fiber-200)}

  /* RADIO KARTU */
  .pilihan{display:grid;gap:9px}
  .pilihan label{
    display:flex;gap:10px;align-items:flex-start;
    border:1px solid var(--fiber-200);border-radius:11px;padding:12px;
    cursor:pointer;font-size:.83rem;font-weight:600;margin:0;
    transition:border-color .15s, background .15s;
  }
  .pilihan label:hover{border-color:var(--purple-2)}
  .pilihan input{margin-top:3px;accent-color:#8a4fbf}
  .pilihan label.aktif{border-color:var(--purple-2);background:rgba(243,166,255,.12)}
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
  .pernyataan input{margin-top:3px;accent-color:#8a4fbf;flex:0 0 auto}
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
  .btn-utama{
    display:flex;align-items:center;justify-content:center;gap:8px;
    min-height:50px;padding:14px 20px;border:none;border-radius:999px;
    background:linear-gradient(90deg, var(--purple-2), var(--accent));
    color:var(--accent-teks);font-family:inherit;font-size:.92rem;font-weight:800;
    text-decoration:none;cursor:pointer;
    box-shadow:0 8px 20px rgba(216,141,255,.42);
    transition:transform .12s, box-shadow .12s;
  }
  .btn-utama:active{transform:scale(.98)}
  .btn-utama:hover{box-shadow:0 10px 24px rgba(216,141,255,.5)}
  .btn-utama:disabled{opacity:.5;cursor:not-allowed;box-shadow:none;transform:none}
  .btn-hijau{background:var(--hijau);color:#fff}
  .btn-garis{background:#fff;border:1.5px solid var(--fiber-200);color:var(--fiber-800)}
  .btn-wa{background:#25D366;color:#fff}
  .aksi{margin:18px 16px 0;display:grid;gap:10px}

  /* FOOTER — memakai footer yang sama dengan landing page: satu bidang ungu
     muda polos, logo di kiri, alamat & kontak rata kiri di kanannya.
     Halaman ini sebelumnya berakhir begitu saja setelah tombol "Kembali", jadi
     pengunjung yang sampai bawah tidak punya jalan ke informasi lembaga. */
  footer{
    margin:22px 16px 0;padding:18px 16px;border-radius:var(--radius);
    background:#ddbafd;color:#3b1a5e;
  }
  .footer-isi{display:flex;align-items:center;gap:18px;flex-wrap:wrap}
  .footer-logo{flex:0 0 auto;width:200px;max-width:100%;line-height:0}
  .footer-logo img{width:100%;height:auto;display:block;border-radius:50px}
  .footer-kanan{flex:1 1 170px;min-width:0;text-align:left}
  .footer-kanan h4{font-size:.8rem;font-weight:700;margin:0 0 3px;color:#3b1a5e}
  .footer-kanan p{margin:0 0 10px;font-size:.74rem;line-height:1.6;color:rgba(59,26,94,.9)}
  .footer-kanan p:last-child{margin-bottom:0}
  .footer-kanan a{color:inherit;text-decoration:underline}
  .footer-bawah{
    margin:16px 0 0;padding-top:12px;border-top:1px solid rgba(59,26,94,.18);
    font-size:.65rem;line-height:1.6;color:rgba(59,26,94,.72);
  }
  .footer-bawah strong{color:#3b1a5e;font-weight:700}

  /* ALERT */
  .alert{
    margin:16px 16px 0;padding:12px 14px;border-radius:11px;font-size:.8rem;line-height:1.55;
  }
  .alert-error{background:#fdecea;border:1px solid #f5c6c2;color:#8c2b20}
  .alert-sukses{background:#e8f6ee;border:1px solid #b9e3cb;color:#186b3c}
  .alert-info{background:var(--fiber-50);border:1px solid var(--fiber-200);color:var(--fiber-800)}
  .alert ul{margin:6px 0 0;padding-left:18px}

  /* LENCANA STATUS */
  .status{
    display:inline-block;padding:5px 12px;border-radius:999px;
    font-size:.72rem;font-weight:700;
  }
  .status-menunggu_pembayaran{background:#fff4e0;color:#8a5a00}
  .status-menunggu_verifikasi{background:#e7e9ff;color:#3a3f8f}
  .status-terverifikasi{background:#e8f6ee;color:#186b3c}
  /* Pembayaran on-the-spot: sama-sama lunas, jadi tetap keluarga hijau —
     yang membedakan hanya bahwa uangnya diterima di lokasi acara, bukan
     lewat transfer. Nada hijau ini sedikit lebih dalam supaya baris OTS
     bisa dikenali sekilas saat daftar pendaftaran panjang. */
  .status-terverifikasi_ots{background:#d9efe2;color:#12592f}
  .status-ditolak,.status-dibatalkan{background:#fdecea;color:#8c2b20}

  /* KODE UNIK & TOTAL */
  .kotak-bayar{
    background:linear-gradient(180deg,#fff 0%,var(--fiber-50) 100%);
    border:2px solid var(--accent);border-radius:16px;
    padding:18px 16px;text-align:center;margin:16px 16px 0;
  }
  .kotak-bayar .label{font-size:.75rem;color:var(--fiber-600);font-weight:600;letter-spacing:.05em;text-transform:uppercase}
  .kotak-bayar .total{font-size:1.9rem;font-weight:800;color:#5c2f8f;margin:6px 0 0;letter-spacing:.01em}
  .kotak-bayar .total .kode{background:var(--accent);border-radius:6px;padding:0 5px;color:#4a2d00}
  .kotak-bayar .pecah{font-size:.76rem;color:var(--muted);margin-top:8px;line-height:1.6}
  .peringatan-tepat{
    margin:16px 16px 0;padding:13px 14px;border-radius:11px;
    background:#fff4e0;border:1px solid #ffd591;color:#8a5a00;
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
  .hero-status.menunggu_pembayaran{background:#fff4e0;border-color:#ffd591;color:#8a5a00}
  .hero-status.menunggu_verifikasi{background:#e7e9ff;border-color:#c3c8f5;color:#3a3f8f}
  .hero-status.terverifikasi{background:#e8f6ee;border-color:#b9e3cb;color:#186b3c}
  .hero-status.ditolak,.hero-status.dibatalkan{background:#fdecea;border-color:#f5c6c2;color:#8c2b20}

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
  .langkah .titik.selesai .lingkaran{background:var(--hijau);color:#fff}
  .langkah .titik.kini .lingkaran{background:var(--accent);color:var(--accent-teks)}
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
    display:block;padding:10px 12px;border-radius:9px;text-align:center;
    background:var(--fiber-50);border:1px dashed var(--fiber-200);
    font-size:.75rem;color:var(--fiber-600);line-height:1.6;
  }

  /* LENCANA KECIL — kehadiran peserta, penerima kit. */
  .lencana{
    display:inline-block;padding:2px 8px;border-radius:999px;
    font-size:.63rem;font-weight:700;vertical-align:middle;
  }
  .lencana-hadir{background:#e8f6ee;color:#186b3c}
  .lencana-belum{background:var(--fiber-50);color:var(--fiber-600);border:1px solid var(--fiber-100)}
  .lencana-kit{background:#fff4e0;color:#8a5a00}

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
  .kartu-pendaftaran.terverifikasi{border-color:#b9e3cb;background:#f4fbf7}
  .kartu-pendaftaran.ditolak,.kartu-pendaftaran.dibatalkan{border-color:#f5c6c2;background:#fef7f6}
  .kartu-pendaftaran .siap{
    display:inline-flex;align-items:center;gap:6px;margin-top:7px;
    font-size:.77rem;font-weight:700;color:#186b3c;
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
    background:rgba(38,12,64,.55);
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
    background:var(--fiber-50);
    border-radius:var(--radius);
    box-shadow:0 24px 60px rgba(40,10,70,.35);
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
    background:#fff;border-radius:13px;overflow:hidden;
    box-shadow:0 2px 8px rgba(107,74,43,.07);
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
     Salinan dari layout-baru.blade.php, dengan alasan yang sama persis:
     iOS Safari memperbesar seluruh halaman begitu kolom isian difokus,
     kalau huruf kolom itu lebih kecil dari 16px. Desain lama tetap hidup
     di /pld2026-old, jadi masalahnya ikut hidup di sana.

     Selengkapnya — termasuk kenapa bukan maximum-scale=1 — ada di
     layout-baru.blade.php.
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
<div class="main-container">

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

    {{-- Halaman masuk desain lama adalah satu-satunya halaman pohon ini yang
         terbuka tanpa sandi. Seluruh isi menu di bawah menunjuk halaman yang
         dijaga middleware, jadi bagi pengunjung yang belum memasukkan sandi
         setiap tautannya hanya memantul kembali ke halaman ini — menu yang
         tidak menuju ke mana-mana. Tombol yang tidak ada lebih jujur.

         Menu tetap tampil begitu sandi dimasukkan, termasuk kalau halaman
         masuk ini dibuka lagi setelahnya. --}}
    @unless (request()->routeIs('pld2026.lama.masuk'))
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
    @endunless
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
       halaman utama itu sendiri, jadi tidak perlu menautkan dirinya.

       Halaman masuk desain lama dikecualikan karena rute 'pld2026.index' di
       pohon ini menunjuk /pld2026-old — dan pengunjung yang belum memasukkan
       sandi akan langsung dipantulkan middleware kembali ke halaman ini.
       Tombolnya jadi tidak melakukan apa pun, yang lebih membingungkan
       daripada tombol yang tidak ada. Halaman itu menyediakan tautan pulang
       sendiri yang menunjuk alamat utama. --}}
  @unless (request()->routeIs('pld2026.index') || request()->routeIs('pld2026.lama.masuk'))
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

    @include('pld2026._faq')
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
