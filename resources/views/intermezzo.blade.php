{{--
|--------------------------------------------------------------------------
| Palestine Day 2026 — Halaman Intermezzo (Coming Soon)
|--------------------------------------------------------------------------
| Halaman berdiri sendiri, BUKAN salinan halaman lain. Konsepnya jeda di
| antara dua acara:
|
|   Palestine Day 2025 — Step Palestine (5K Fun Run / 3K Fun Walk) : selesai
|   Palestine Day 2026 — Rekor Macrame Bernuansa Palestina         : disiapkan
|
| Komposisi utamanya split 50% : 50% (bersusun di mobile, berdampingan di
| layar lebar) supaya kedua acara terlihat sekaligus sebagai satu kesatuan.
|
| SENGAJA tidak ada tautan/CTA ke halaman event (2025 maupun 2026).
| Halaman ini murni pemberitahuan bahwa panitia sedang menyiapkan kegiatan
| berikutnya; kanal yang tersedia hanya luar (Instagram / WhatsApp).
|
| View self-contained: <head>, <style>, dan <script> sendiri.
| Tanda TODO = menunggu konfirmasi panitia sebelum dipublikasikan.
|
|--------------------------------------------------------------------------
| HALAMAN TRANSISI — KENAPA BERKAS INI MASIH ADA
|--------------------------------------------------------------------------
| Sejak desain 2026 pindah ke alamat utama, halaman ini TIDAK LAGI menempati
| rute '/'. Alamat utama dimiliki landing page 2026 (Pld2026Controller::index),
| dan controller itulah yang mengembalikan halaman INI selama gerbang
| tanggalnya belum terbuka.
|
| Jadi berkas ini dipanggil dari dua arah:
|   * Pld2026Controller::index()  -> saat gerbangnya masih tertutup
|   * rute /home-transisi         -> dibuka langsung
|
| Setelah 1 Oktober 2026 jam 13.01 WIB keduanya berhenti memakainya: yang
| pertama otomatis (gerbangnya terbuka), yang kedua karena rutenya
| dikomentari di routes/web.php. Berkas ini sengaja TIDAK dihapus — ia
| rujukan teks dan tata letak halaman jeda, dan menghapusnya berarti
| kehilangan satu-satunya salinan tampilan yang pernah dipakai pengunjung
| selama berbulan-bulan.
|
| Di dalamnya ada MODAL GERBANG: hitung mundur ke waktu pembukaan, dan
| tombol "Saya Tester" untuk panitia. Modal itu tidak merender dirinya
| sendiri saat gerbangnya terbuka, jadi tidak ada sisa apa pun yang perlu
| dibersihkan setelah waktunya lewat.
|--------------------------------------------------------------------------
--}}
@php
    /*
     | Penomoran tahun acara. Semua teks di halaman ini memakai variabel
     | ini, jadi kalau panitia memutuskan penomoran lain cukup ubah di sini.
     |
     | TODO: konfirmasi panitia — tahun untuk kegiatan Rekor Macrame.
     */
    $tahunLalu = '2025'; // Step Palestine (Fun Run 5K / Fun Walk 3K)
    $tahunBaru = '2026'; // Rekor Macrame Bernuansa Palestina

    /* Emblem bendera Palestina — dipakai berulang, jadi ditulis sekali */
    $bendera = '<svg viewBox="0 0 30 20" aria-hidden="true">'
        . '<rect width="30" height="6.7" fill="#101010"/>'
        . '<rect y="6.7" width="30" height="6.6" fill="#ffffff"/>'
        . '<rect y="13.3" width="30" height="6.7" fill="#009639"/>'
        . '<polygon points="0,0 11.5,10 0,20" fill="#E4312B"/>'
        . '</svg>';
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8" />
<meta name="viewport" content="width=device-width,initial-scale=1" />

<link href="{{ asset('assets/images/pld2026/logo_pld2026.png') }}" rel="icon">

<title>Palestine Day {{ $tahunBaru }}</title>
<meta name="description" content="Menyimpul Kebersamaan, Mengikat Persaudaraan 💚">
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">

<style>
  /* ==========================================================
     0. TOKEN WARNA
     ========================================================== */
  :root{
    /* Palestine Day 2025 — Step Palestine */
    --step-1:#B556EB;
    --step-2:#FF84C8;

    /* Palestine Day 2026 — Macrame */
    --mac-1:#1B0B2E;
    --mac-2:#2E1147;
    --mac-3:#4A1D6B;

    /* Aksen & netral */
    --accent:#FFB52E;
    --accent-soft:#FFD977;
    --fiber-50:#FBF6EF;
    --fiber-100:#F3E9DC;
    --fiber-600:#A87E52;

    --ink:#2B1B3D;
    --muted:#6B6472;
    --line:rgba(147,112,219,.16);
    --page:#EFE7F7;

    /* Nuansa Palestina — warna bendera & zaitun */
    --ps-red:#E4312B;
    --ps-black:#101010;
    --ps-white:#FFFFFF;
    --ps-green:#009639;
    --olive:#6E7C34;
    --olive-soft:#8FA14A;
  }

  /* ==========================================================
     0b. NUANSA PALESTINA
     ========================================================== */

  /* Strip empat warna bendera Palestina */
  .ps-strip{
    display:flex;
    width:100%;
    height:4px;
  }
  .ps-strip i{ flex:1; display:block; }
  .ps-strip i:nth-child(1){ background:var(--ps-black); }
  .ps-strip i:nth-child(2){ background:var(--ps-white); }
  .ps-strip i:nth-child(3){ background:var(--ps-green); }
  .ps-strip i:nth-child(4){ background:var(--ps-red); }

  /* Emblem bendera Palestina */
  .ps-flag{
    display:inline-block;
    flex:0 0 auto;
    width:26px;
    height:17px;
    overflow:hidden;
    border-radius:3px;
    box-shadow:0 2px 8px rgba(0,0,0,.28);
    vertical-align:middle;
  }
  .ps-flag svg{ display:block; width:100%; height:100%; }

  /* Strip bendera di tepi panel */
  .half-band{
    position:absolute;
    left:0;
    right:0;
    top:0;
    z-index:2;
    height:5px;
  }

  /* Label "Untuk Palestina" */
  .half-flag,
  .ft-flag{
    display:flex;
    width:max-content;
    align-items:center;
    gap:9px;
    padding:6px 14px 6px 9px;
    font-size:.6rem;
    font-weight:700;
    letter-spacing:.18em;
    text-transform:uppercase;
    color:#fff;
    border-radius:99px;
    background:rgba(0,150,57,.22);
    border:1px solid rgba(0,150,57,.5);
  }
  .half-flag{ margin:0 0 12px; }
  .ft-flag{
    margin:14px auto 0;
    font-size:.62rem;
  }

  /* Pembatas ranting zaitun */
  .olive-divider{
    display:flex;
    align-items:center;
    justify-content:center;
    gap:12px;
    padding:20px;
    background:var(--fiber-50);
  }
  .olive-divider span{
    flex:1;
    max-width:92px;
    height:1px;
    background:linear-gradient(90deg,transparent,rgba(110,124,52,.55),transparent);
  }
  .olive-divider svg{
    flex:0 0 auto;
    width:88px;
    height:26px;
  }

  /* Siluet Al-Quds */
  .quds{
    display:block;
    width:100%;
    max-width:320px;
    margin:0 auto;
    opacity:.92;
  }

  /* Kartu nuansa/motif karya */
  .motif{
    padding:0 0 50px;
    background:var(--fiber-50);
  }
  .motif-title{
    margin:0 0 6px;
    font-size:1.3rem;
    font-weight:800;
    text-align:center;
    letter-spacing:-.015em;
  }
  .motif-sub{
    max-width:360px;
    margin:0 auto 22px;
    font-size:.78rem;
    line-height:1.75;
    text-align:center;
    color:var(--muted);
  }
  .motif-grid{
    display:grid;
    grid-template-columns:repeat(2,1fr);
    gap:12px;
  }
  .motif-card{
    padding:18px 16px 18px 18px;
    border-radius:18px;
    background:#fff;
    border:1px solid var(--line);
    box-shadow:0 14px 30px rgba(76,31,122,.07);
    transition:transform .3s cubic-bezier(.2,.9,.25,1), box-shadow .3s ease;
  }
  .motif-card:hover{
    transform:translateY(-3px);
    box-shadow:0 20px 40px rgba(76,31,122,.12);
  }
  .motif-swatch{
    width:46px;
    height:12px;
    margin-bottom:12px;
    border-radius:99px;
    box-shadow:0 4px 12px rgba(0,0,0,.14);
  }
  .motif-card h4{
    margin:0 0 6px;
    font-size:.88rem;
    font-weight:700;
  }
  .motif-card p{
    margin:0;
    font-size:.74rem;
    line-height:1.65;
    color:var(--muted);
  }

  *{ box-sizing:border-box; }

  html{ scroll-behavior:smooth; }

  body{
    margin:0;
    font-family:'Poppins',sans-serif;
    color:var(--ink);
    background:var(--page);
    -webkit-font-smoothing:antialiased;
    -moz-osx-font-smoothing:grayscale;
    overflow-x:hidden;
  }
  body.t-lock{ overflow:hidden; }

  /* Halaman full-width; isi tiap bagian dibatasi .wrap supaya
     tetap nyaman dibaca di layar lebar. */
  .page{
    position:relative;
    width:100%;
    background:#fff;
    opacity:0;
  }
  body.t-ready .page{ animation:pageIn .9s ease forwards; }

  .wrap{
    width:100%;
    max-width:480px;
    margin:0 auto;
    padding:0 20px;
  }
  @media (min-width:900px){
    .wrap{ max-width:860px; }
  }

  /* Progress bar gulir */
  .t-progress{
    position:fixed;
    top:0;
    left:50%;
    transform:translateX(-50%);
    width:100%;
    max-width:480px;
    height:3px;
    z-index:70;
    pointer-events:none;
    opacity:0;
    transition:opacity .5s ease;
  }
  body.t-ready .t-progress{ opacity:1; }
  .t-progress span{
    display:block;
    width:0;
    height:100%;
    border-radius:0 99px 99px 0;
    background:linear-gradient(90deg,var(--step-2),var(--accent));
  }
  @media (min-width:900px){
    .t-progress{ max-width:none; }
  }

  /* Reveal saat digulir */
  [data-reveal]{
    opacity:0;
    transform:translateY(30px) scale(.99);
    transition:opacity .8s cubic-bezier(.2,.9,.25,1), transform .9s cubic-bezier(.2,.9,.25,1);
  }
  [data-reveal].is-in{
    opacity:1;
    transform:none;
  }

  /* ==========================================================
     1. OVERLAY INTERMEZZO (tidak hilang otomatis)
     ========================================================== */
  .transisi{
    position:fixed;
    inset:0;
    z-index:9999;
    display:flex;
    align-items:center;
    justify-content:center;
    overflow:hidden;
    color:#fff;
    background:
      radial-gradient(120% 90% at 10% 0%, rgba(216,141,255,.40), transparent 62%),
      radial-gradient(110% 85% at 92% 102%, rgba(255,181,46,.26), transparent 64%),
      linear-gradient(160deg,var(--mac-1) 0%, var(--mac-2) 52%, #14071F 100%);
    transition:transform 1s cubic-bezier(.76,0,.24,1), opacity .55s ease .35s;
    will-change:transform;
  }
  .transisi::after{
    content:"";
    position:absolute;
    inset:0;
    z-index:2;
    pointer-events:none;
    background:radial-gradient(78% 58% at 50% 46%, transparent 20%, rgba(8,2,14,.62) 100%);
  }
  .transisi.is-out{
    transform:translateY(-101%);
    opacity:.9;
  }

  .transisi-threads{
    position:absolute;
    inset:0;
    z-index:1;
    opacity:.9;
  }
  .transisi-threads svg{ display:block; width:100%; height:100%; }
  .transisi-threads .thread{
    fill:none;
    stroke:url(#thGrad);
    stroke-linecap:round;
    stroke-width:2.6;
    stroke-dasharray:1400;
    stroke-dashoffset:1400;
    animation:threadDraw 2.8s cubic-bezier(.65,0,.35,1) forwards;
  }
  .transisi-threads .t2{ stroke-width:1.5; opacity:.7; animation-delay:.22s; }
  .transisi-threads .t3{ stroke-width:3.4; opacity:.5; animation-delay:.44s; }
  .transisi-threads .knot{
    fill:var(--accent);
    opacity:0;
    animation:knotPop .6s cubic-bezier(.2,.9,.25,1) 1.5s forwards;
  }

  .transisi-glow{
    position:absolute;
    z-index:1;
    border-radius:50%;
    filter:blur(64px);
    opacity:.55;
  }
  .transisi-glow.g1{
    width:280px; height:280px;
    background:#d88dff;
    top:-80px; left:-90px;
    animation:tFloat 9s ease-in-out infinite;
  }
  .transisi-glow.g2{
    width:250px; height:250px;
    background:var(--accent);
    bottom:-70px; right:-80px;
    animation:tFloat 12s ease-in-out infinite reverse;
  }

  .transisi-stage{
    position:relative;
    z-index:3;
    width:100%;
    max-width:360px;
    padding:0 26px;
    text-align:center;
  }
  .transisi-eyebrow{
    font-size:.6rem;
    font-weight:600;
    letter-spacing:.42em;
    text-transform:uppercase;
    color:rgba(255,255,255,.58);
    opacity:0;
    animation:tRise .8s ease .1s forwards;
  }
  .transisi-logo{ margin:16px 0 4px; }
  .transisi-logo img{
    height:56px;
    opacity:0;
    filter:drop-shadow(0 10px 24px rgba(216,141,255,.5));
    animation:tPop .9s cubic-bezier(.2,.9,.25,1) .3s forwards;
  }
  .transisi-title{
    margin:8px 0 0;
    font-weight:800;
    line-height:1;
    letter-spacing:-.02em;
  }
  .transisi-title .t-line{
    display:block;
    font-size:1.55rem;
    letter-spacing:.02em;
    opacity:0;
    animation:tRise .9s cubic-bezier(.2,.9,.25,1) .5s forwards;
  }
  .transisi-title .t-year{
    display:block;
    font-size:4.35rem;
    line-height:1.05;
    background:linear-gradient(100deg,var(--accent) 0%,#FFE7AB 30%,#d88dff 66%,#f3a6ff 100%);
    background-size:220% 100%;
    -webkit-background-clip:text;
    background-clip:text;
    -webkit-text-fill-color:transparent;
    color:transparent;
    opacity:0;
    animation:tScale 1s cubic-bezier(.2,.9,.25,1) .72s forwards, tShine 3.6s linear 1.5s infinite;
  }
  .transisi-badge{
    display:inline-flex;
    align-items:center;
    gap:7px;
    margin-top:16px;
    padding:7px 15px;
    font-size:.64rem;
    font-weight:700;
    letter-spacing:.16em;
    text-transform:uppercase;
    color:#FFE7AB;
    border-radius:99px;
    background:rgba(255,181,46,.12);
    border:1px solid rgba(255,181,46,.34);
    backdrop-filter:blur(6px);
    -webkit-backdrop-filter:blur(6px);
    opacity:0;
    animation:tRise .8s ease .95s forwards;
  }
  .transisi-sub{
    margin:14px 0 0;
    font-size:.84rem;
    line-height:1.7;
    color:rgba(255,255,255,.78);
    opacity:0;
    animation:tRise .8s ease 1.1s forwards;
  }
  .transisi-bar{
    width:210px;
    max-width:70%;
    height:3px;
    margin:26px auto 12px;
    border-radius:99px;
    background:rgba(255,255,255,.14);
    overflow:hidden;
  }
  /* Bar bergerak terus karena halaman HANYA terbuka lewat tombol */
  .transisi-bar span{
    display:block;
    width:40%;
    height:100%;
    border-radius:99px;
    background:linear-gradient(90deg,#f3a6ff,#d88dff,var(--accent));
    animation:barLoop 1.9s cubic-bezier(.5,0,.5,1) infinite;
  }
  .transisi-note{
    font-size:.64rem;
    letter-spacing:.2em;
    text-transform:uppercase;
    color:rgba(255,255,255,.45);
    opacity:0;
    animation:tRise .8s ease 1.35s forwards;
  }
  /* Satu-satunya jalan masuk */
  .transisi-skip{
    display:flex;
    align-items:center;
    justify-content:center;
    gap:10px;
    width:100%;
    margin-top:26px;
    padding:15px 22px;
    font-family:inherit;
    font-size:.85rem;
    font-weight:700;
    color:var(--mac-1);
    background:linear-gradient(100deg,var(--accent),var(--accent-soft));
    border:0;
    border-radius:99px;
    cursor:pointer;
    box-shadow:0 16px 34px rgba(255,181,46,.3);
    opacity:0;
    animation:skipIn .7s ease 1.5s forwards, skipPulse 2.4s ease-in-out 2.4s infinite;
    transition:transform .25s ease, box-shadow .25s ease;
  }
  .transisi-skip:hover{
    transform:translateY(-2px);
    box-shadow:0 20px 42px rgba(255,181,46,.42);
  }
  .transisi-skip .ic{ font-size:.95rem; }

  /* ==========================================================
     2. HEADER SEDERHANA (tanpa menu event)
     ========================================================== */
  .hd{
    background:linear-gradient(100deg,var(--mac-1),var(--mac-2) 60%,#3D1660);
    color:#fff;
  }
  .hd .wrap{
    display:flex;
    align-items:center;
    justify-content:space-between;
    gap:12px;
    padding-top:12px;
    padding-bottom:12px;
  }
  .hd-brand{
    display:flex;
    align-items:center;
    gap:10px;
    text-decoration:none;
    color:inherit;
  }
  .hd-brand img{ height:32px; }
  .hd-brand span{
    display:flex;
    flex-direction:column;
    line-height:1.25;
  }
  .hd-brand small{
    font-size:.6rem;
    font-weight:600;
    letter-spacing:.16em;
    text-transform:uppercase;
    color:rgba(255,255,255,.58);
  }
  .hd-brand b{ font-size:.82rem; font-weight:800; }
  .hd-right{
    display:flex;
    align-items:center;
    gap:10px;
  }
  .hd-ig{
    display:inline-flex;
    align-items:center;
    gap:6px;
    padding:8px 14px;
    font-size:.7rem;
    font-weight:700;
    color:var(--mac-1);
    text-decoration:none;
    border-radius:99px;
    background:linear-gradient(100deg,var(--accent),var(--accent-soft));
    transition:transform .25s ease;
  }
  .hd-ig:hover{ transform:translateY(-2px); }

  /* ==========================================================
     3. SPLIT 50% : 50%
     Mobile  : bersusun (Step di atas, Macrame di bawah)
     >=620px : berdampingan kiri-kanan, masing-masing 50%
     ========================================================== */
  .split{
    position:relative;
    background:var(--mac-1);
  }
  /* Mobile: dua acara bersusun 50/50 secara tinggi.
     Layar lebar: berdampingan 50/50 secara lebar. */
  .split-inner{
    display:flex;
    flex-direction:column;
    min-height:88vh;
    max-width:480px;
    margin:0 auto;
  }
  .half{
    position:relative;
    flex:1 1 50%;
    overflow:hidden;
    display:flex;
    flex-direction:column;
    justify-content:center;
    padding:30px 24px;
    color:#fff;
  }

  /* ---- Palestine Day 2025: Step Palestine ---- */
  .half-step{
    background:
      radial-gradient(90% 70% at 85% 10%, rgba(255,255,255,.34), transparent 60%),
      linear-gradient(150deg,var(--step-1) 0%, #C86BEA 45%, var(--step-2) 100%);
  }
  .half-step::before{
    /* jejak langkah */
    content:"";
    position:absolute;
    inset:0;
    background-image:radial-gradient(rgba(255,255,255,.5) 1.6px, transparent 1.7px);
    background-size:22px 22px;
    opacity:.28;
    -webkit-mask-image:linear-gradient(110deg,#000 8%,transparent 62%);
    mask-image:linear-gradient(110deg,#000 8%,transparent 62%);
  }
  .half-step .art{
    position:absolute;
    right:-10px;
    bottom:0;
    height:82%;
    opacity:.95;
    filter:drop-shadow(0 18px 30px rgba(80,10,60,.28));
    pointer-events:none;
  }
  .half-step .art img{ height:100%; display:block; }

  /* ---- Palestine Day 2026: Rekor Macrame ---- */
  .half-mac{
    background:
      radial-gradient(95% 70% at 12% 0%, rgba(216,141,255,.34), transparent 62%),
      radial-gradient(90% 70% at 100% 100%, rgba(255,181,46,.2), transparent 62%),
      linear-gradient(165deg,var(--mac-2) 0%, #351355 55%, #150821 100%);
  }
  .half-mac .threads{
    position:absolute;
    inset:0;
    opacity:.6;
  }
  .half-mac .threads svg{ display:block; width:100%; height:100%; }
  .half-mac .threads .thread{
    fill:none;
    stroke:url(#thGrad2);
    stroke-width:2;
    stroke-linecap:round;
    stroke-dasharray:1400;
    stroke-dashoffset:1400;
    animation:threadDraw 3s cubic-bezier(.65,0,.35,1) forwards;
  }

  .half-body{
    position:relative;
    z-index:2;
    width:100%;
  }
  /* Teks acara 2025 disisakan ruang di kanan supaya tidak tertimpa foto */
  .half-step .half-body{ max-width:66%; }
  @media (min-width:620px){
    .half-step .half-body{ max-width:calc(100% - 170px); }
  }

  .half-chip{
    display:inline-flex;
    align-items:center;
    gap:7px;
    padding:6px 13px;
    font-size:.6rem;
    font-weight:700;
    letter-spacing:.16em;
    text-transform:uppercase;
    border-radius:99px;
    backdrop-filter:blur(6px);
    -webkit-backdrop-filter:blur(6px);
  }
  .chip-done{
    color:#fff;
    background:rgba(255,255,255,.2);
    border:1px solid rgba(255,255,255,.4);
  }
  .chip-soon{
    color:#FFE7AB;
    background:rgba(255,181,46,.13);
    border:1px solid rgba(255,181,46,.38);
  }

  .half-eyebrow{
    margin:14px 0 0;
    font-size:.6rem;
    font-weight:700;
    letter-spacing:.34em;
    text-transform:uppercase;
    color:rgba(255,255,255,.72);
  }
  .half-title{
    margin:6px 0 0;
    font-size:1.72rem;
    font-weight:800;
    line-height:1.12;
    letter-spacing:-.02em;
  }
  .half-title em{
    display:block;
    font-style:normal;
    font-size:1.02rem;
    font-weight:600;
    letter-spacing:.01em;
    color:rgba(255,255,255,.86);
  }
  .half-mac .half-title em{
    background:linear-gradient(100deg,var(--accent),#FFE7AB 45%,#d88dff);
    -webkit-background-clip:text;
    background-clip:text;
    -webkit-text-fill-color:transparent;
    color:transparent;
  }
  .half-text{
    margin:10px 0 0;
    font-size:.78rem;
    line-height:1.7;
    color:rgba(255,255,255,.78);
  }
  .half-meta{
    display:flex;
    flex-wrap:wrap;
    gap:6px;
    margin-top:14px;
  }
  .half-meta span{
    padding:6px 11px;
    font-size:.63rem;
    font-weight:600;
    border-radius:99px;
    color:rgba(255,255,255,.9);
    background:rgba(255,255,255,.13);
    border:1px solid rgba(255,255,255,.22);
  }
  /* ---- Seam: penanda jeda antara dua acara ---- */
  .seam{
    position:relative;
    z-index:3;
    flex:0 0 auto;
    display:flex;
    align-items:center;
    justify-content:center;
    gap:10px;
    padding:9px 0;
    background:linear-gradient(90deg,var(--mac-1),#3D1660,var(--mac-1));
    border-top:1px solid rgba(255,255,255,.12);
    border-bottom:1px solid rgba(255,255,255,.12);
  }
  .seam-knot{
    display:flex;
    align-items:center;
    justify-content:center;
    width:28px;
    height:28px;
    font-size:.85rem;
    border-radius:50%;
    background:linear-gradient(135deg,var(--accent),var(--accent-soft));
    color:var(--mac-1);
    box-shadow:0 0 0 6px rgba(255,181,46,.1);
    animation:pulseKnot 2.6s ease-in-out infinite;
  }
  .seam-label{
    font-size:.58rem;
    font-weight:700;
    letter-spacing:.42em;
    text-transform:uppercase;
    color:rgba(255,255,255,.62);
  }

  @media (min-width:620px){
    .split-inner{
      flex-direction:row;
      min-height:78vh;
      max-width:1100px;
    }
    .half{ padding:44px 40px; }
    .seam{
      flex-direction:column;
      width:52px;
      padding:0;
      border-top:0;
      border-bottom:0;
      border-left:1px solid rgba(255,255,255,.12);
      border-right:1px solid rgba(255,255,255,.12);
    }
    .seam-label{
      writing-mode:vertical-rl;
      letter-spacing:.5em;
    }
  }

  /* ==========================================================
     4. PERNYATAAN INTERMEZZO
     ========================================================== */
  .state{
    position:relative;
    padding:52px 0 46px;
    background:linear-gradient(180deg,#fff 0%, var(--fiber-50) 100%);
  }
  .state .wrap{ text-align:center; }
  .state-eyebrow{
    font-size:.6rem;
    font-weight:700;
    letter-spacing:.42em;
    text-transform:uppercase;
    color:#A07AC4;
  }
  .state-title{
    margin:12px 0 0;
    font-size:1.6rem;
    font-weight:800;
    line-height:1.24;
    letter-spacing:-.02em;
  }
  .state-title span{
    display:block;
    background:linear-gradient(100deg,var(--fiber-600),var(--step-1) 48%,var(--accent));
    -webkit-background-clip:text;
    background-clip:text;
    -webkit-text-fill-color:transparent;
    color:transparent;
  }
  .state-text{
    max-width:350px;
    margin:14px auto 0;
    font-size:.83rem;
    line-height:1.8;
    color:var(--muted);
  }
  .state-pill{
    display:inline-flex;
    align-items:center;
    gap:9px;
    margin-top:22px;
    padding:10px 18px;
    font-size:.68rem;
    font-weight:700;
    letter-spacing:.14em;
    text-transform:uppercase;
    color:var(--mac-2);
    border-radius:99px;
    background:rgba(216,141,255,.14);
    border:1px solid rgba(147,112,219,.3);
  }
  .state-pill i{
    width:7px;
    height:7px;
    border-radius:50%;
    background:var(--accent);
    animation:blink 1.6s ease-in-out infinite;
  }

  /* ==========================================================
     5. RINGKASAN DUA ACARA (kartu 50:50)
     ========================================================== */
  .duo{
    padding:0 0 46px;
    background:var(--fiber-50);
  }
  .duo .wrap{
    display:grid;
    grid-template-columns:1fr;
    gap:12px;
  }
  @media (min-width:620px){
    .duo .wrap{ grid-template-columns:1fr 1fr; gap:16px; }
  }
  .duo-card{
    position:relative;
    overflow:hidden;
    padding:22px 20px;
    border-radius:20px;
    background:#fff;
    border:1px solid var(--line);
    box-shadow:0 16px 36px rgba(76,31,122,.08);
  }
  .duo-card::before{
    content:"";
    position:absolute;
    left:0;
    top:0;
    width:100%;
    height:4px;
  }
  .duo-step::before{ background:linear-gradient(90deg,var(--step-1),var(--step-2)); }
  .duo-mac::before{ background:linear-gradient(90deg,var(--accent),var(--mac-3)); }
  .duo-tag{
    display:inline-flex;
    align-items:center;
    gap:7px;
    font-size:.58rem;
    font-weight:700;
    letter-spacing:.18em;
    text-transform:uppercase;
    color:var(--muted);
  }
  .duo-card h3{
    margin:10px 0 8px;
    font-size:1.02rem;
    font-weight:800;
    letter-spacing:-.01em;
  }
  .duo-card p{
    margin:0;
    font-size:.79rem;
    line-height:1.75;
    color:var(--muted);
  }
  .duo-share{
    display:flex;
    align-items:center;
    gap:10px;
    margin-top:16px;
  }
  .duo-bar{
    flex:1;
    height:6px;
    border-radius:99px;
    background:rgba(147,112,219,.14);
    overflow:hidden;
  }
  .duo-bar span{
    display:block;
    height:100%;
    border-radius:99px;
  }
  .duo-step .duo-bar span{ width:100%; background:linear-gradient(90deg,var(--step-1),var(--step-2)); }
  .duo-mac .duo-bar span{ width:55%; background:linear-gradient(90deg,var(--accent),var(--mac-3)); }
  .duo-share b{
    font-size:.64rem;
    font-weight:700;
    color:var(--muted);
    white-space:nowrap;
  }

  /* ==========================================================
     6. TAHAPAN PERSIAPAN
     ========================================================== */
  .road{
    position:relative;
    overflow:hidden;
    padding:50px 0 54px;
    background:
      radial-gradient(85% 55% at 0% 0%, rgba(216,141,255,.16), transparent 60%),
      radial-gradient(80% 55% at 100% 100%, rgba(255,181,46,.16), transparent 60%),
      linear-gradient(180deg,#fff 0%, var(--fiber-100) 100%);
  }
  .road::before{
    content:"";
    position:absolute;
    inset:0;
    background-image:
      linear-gradient(45deg, rgba(168,126,82,.09) 25%, transparent 25%, transparent 75%, rgba(168,126,82,.09) 75%),
      linear-gradient(45deg, rgba(168,126,82,.09) 25%, transparent 25%, transparent 75%, rgba(168,126,82,.09) 75%);
    background-size:24px 24px;
    background-position:0 0, 12px 12px;
    -webkit-mask-image:linear-gradient(180deg,transparent,#000 20%,#000 80%,transparent);
    mask-image:linear-gradient(180deg,transparent,#000 20%,#000 80%,transparent);
  }
  .road-inner{ position:relative; z-index:1; }
  .road-title{
    margin:0 0 6px;
    font-size:1.3rem;
    font-weight:800;
    text-align:center;
    letter-spacing:-.015em;
  }
  .road-sub{
    margin:0 0 24px;
    font-size:.78rem;
    line-height:1.7;
    text-align:center;
    color:var(--muted);
  }
  .road-list{
    margin:0;
    padding:0;
    list-style:none;
    display:grid;
    gap:10px;
  }
  .road-item{
    display:flex;
    align-items:center;
    gap:13px;
    padding:14px 16px;
    border-radius:16px;
    background:rgba(255,255,255,.82);
    border:1px solid var(--line);
    box-shadow:0 12px 26px rgba(76,31,122,.06);
    backdrop-filter:blur(8px);
    -webkit-backdrop-filter:blur(8px);
  }
  .road-num{
    flex:0 0 26px;
    height:26px;
    display:flex;
    align-items:center;
    justify-content:center;
    font-size:.68rem;
    font-weight:700;
    color:#fff;
    border-radius:50%;
    background:linear-gradient(135deg,var(--mac-3),var(--mac-1));
  }
  .road-text{
    flex:1;
    min-width:0;
  }
  .road-text b{
    display:block;
    font-size:.82rem;
    font-weight:700;
  }
  .road-text small{
    font-size:.68rem;
    color:var(--muted);
  }
  .road-status{
    flex:0 0 auto;
    padding:5px 11px;
    font-size:.56rem;
    font-weight:700;
    letter-spacing:.12em;
    text-transform:uppercase;
    border-radius:99px;
  }
  .st-done{ color:#1C6B45; background:rgba(46,190,125,.16); border:1px solid rgba(46,190,125,.35); }
  .st-run{ color:#8A5A00; background:rgba(255,181,46,.18); border:1px solid rgba(255,181,46,.42); }
  .st-next{ color:#7A6E86; background:rgba(147,112,219,.1); border:1px solid rgba(147,112,219,.24); }
  .road-note{
    margin:18px 0 0;
    font-size:.66rem;
    font-style:italic;
    text-align:center;
    color:#9A8FA8;
  }

  /* ==========================================================
     7. REKAM JEJAK (hanya tampil bila ada datanya)
     ========================================================== */
  .stats{
    padding:0 0 46px;
    background:var(--fiber-100);
  }
  .stats .wrap{
    display:grid;
    grid-template-columns:repeat(2,1fr);
    gap:10px;
  }
  .stat{
    padding:18px 14px;
    text-align:center;
    border-radius:18px;
    background:#fff;
    border:1px solid var(--line);
    box-shadow:0 14px 30px rgba(76,31,122,.07);
  }
  .stat b{
    display:block;
    font-size:1.16rem;
    font-weight:800;
    letter-spacing:-.02em;
    color:var(--mac-3);
  }
  .stat small{
    display:block;
    margin-top:5px;
    font-size:.58rem;
    font-weight:600;
    letter-spacing:.1em;
    text-transform:uppercase;
    color:#9A8FA8;
  }

  /* ==========================================================
     8. SAMBIL MENUNGGU (tanpa pindah halaman event)
     ========================================================== */
  .wait{
    padding:0 0 54px;
    background:var(--fiber-100);
  }
  .wait-title{
    margin:0 0 18px;
    font-size:1.12rem;
    font-weight:800;
    text-align:center;
    letter-spacing:-.015em;
  }
  .wait-list{ display:grid; gap:12px; }
  .wait-card{
    display:flex;
    align-items:flex-start;
    gap:14px;
    padding:18px;
    border-radius:18px;
    background:#fff;
    border:1px solid var(--line);
    box-shadow:0 14px 30px rgba(76,31,122,.07);
    text-decoration:none;
    color:inherit;
    transition:transform .3s cubic-bezier(.2,.9,.25,1), box-shadow .3s ease;
  }
  a.wait-card:hover{
    transform:translateY(-3px);
    box-shadow:0 20px 40px rgba(76,31,122,.13);
  }
  .wait-ic{
    flex:0 0 40px;
    height:40px;
    display:flex;
    align-items:center;
    justify-content:center;
    font-size:1.1rem;
    border-radius:13px;
    background:linear-gradient(135deg, rgba(216,141,255,.22), rgba(255,181,46,.26));
  }
  .wait-body{ flex:1; min-width:0; }
  .wait-body b{
    display:block;
    font-size:.86rem;
    font-weight:700;
  }
  .wait-body span{
    display:block;
    margin-top:4px;
    font-size:.74rem;
    line-height:1.65;
    color:var(--muted);
  }
  .wait-tag{
    flex:0 0 auto;
    align-self:center;
    padding:6px 12px;
    font-size:.58rem;
    font-weight:700;
    letter-spacing:.1em;
    text-transform:uppercase;
    color:#7A6E86;
    border-radius:99px;
    background:rgba(147,112,219,.1);
    border:1px solid rgba(147,112,219,.24);
  }
  .wait-card.is-off{
    opacity:.72;
    background:rgba(255,255,255,.6);
  }

  /* ==========================================================
     8b. TICKER TAHUN (marquee)
     ========================================================== */
  .ticker{
    overflow:hidden;
    background:linear-gradient(100deg,var(--mac-1),#3D1660,var(--mac-1));
    border-bottom:1px solid rgba(255,255,255,.08);
  }
  .ticker-track{
    display:flex;
    align-items:center;
    gap:26px;
    width:max-content;
    padding:10px 0;
    animation:marquee 32s linear infinite;
  }
  .ticker-track span{
    display:inline-flex;
    align-items:center;
    gap:8px;
    font-size:.6rem;
    font-weight:700;
    letter-spacing:.22em;
    text-transform:uppercase;
    white-space:nowrap;
    color:rgba(255,255,255,.62);
  }
  .ticker-track span b{
    font-weight:800;
    color:var(--accent);
  }
  .ticker-track i{
    font-style:normal;
    font-size:.62rem;
    color:var(--accent);
    opacity:.75;
  }
  /* Versi terang, dipakai di atas footer */
  .ticker.is-light{
    background:var(--fiber-100);
    border-top:1px solid rgba(168,126,82,.16);
    border-bottom:0;
  }
  .ticker.is-light .ticker-track span{ color:var(--fiber-600); }
  .ticker.is-light .ticker-track i{ color:var(--step-1); }

  /* ==========================================================
     8c. ANGKA TAHUN BESAR + DAFTAR KIT
     ========================================================== */
  .half-year{
    position:absolute;
    left:6px;
    bottom:-16px;
    z-index:0;
    font-size:7rem;
    font-weight:800;
    line-height:.78;
    letter-spacing:-.05em;
    color:transparent;
    -webkit-text-stroke:1.5px rgba(255,255,255,.20);
    pointer-events:none;
    user-select:none;
  }
  .half-mac .half-year{
    -webkit-text-stroke-color:rgba(255,181,46,.28);
  }
  .half-kit{
    display:grid;
    gap:7px;
    max-width:240px;
    margin-top:16px;
  }
  .half-kit div{
    display:flex;
    align-items:center;
    gap:9px;
    font-size:.72rem;
    line-height:1.4;
    color:rgba(255,255,255,.82);
  }
  .half-kit i{
    flex:0 0 18px;
    height:18px;
    display:flex;
    align-items:center;
    justify-content:center;
    font-style:normal;
    font-size:.58rem;
    font-weight:700;
    color:var(--accent);
    border-radius:50%;
    background:rgba(255,181,46,.16);
    border:1px solid rgba(255,181,46,.42);
  }

  /* ==========================================================
     8d. SEGERA HADIR
     ========================================================== */
  .soon{
    padding:0 0 44px;
    background:var(--fiber-50);
  }
  .soon .wrap{
    display:flex;
    flex-direction:column;
    align-items:center;
    gap:16px;
  }
  .soon-ring{
    position:relative;
    width:132px;
    height:132px;
    display:flex;
    align-items:center;
    justify-content:center;
    padding:3px;
    border-radius:50%;
    background:conic-gradient(from 0deg, var(--accent), var(--step-1), var(--mac-3), var(--accent));
    animation:spin 10s linear infinite;
  }
  .soon-ring::after{
    content:"";
    position:absolute;
    inset:3px;
    border-radius:50%;
    background:var(--fiber-50);
  }
  .soon-ring b{
    position:relative;
    z-index:1;
    font-size:1.34rem;
    font-weight:800;
    letter-spacing:-.02em;
    background:linear-gradient(100deg,var(--step-1),var(--accent));
    -webkit-background-clip:text;
    background-clip:text;
    -webkit-text-fill-color:transparent;
    color:transparent;
    animation:spinRev 10s linear infinite;
  }
  .soon-label{
    font-size:.64rem;
    font-weight:700;
    letter-spacing:.3em;
    text-transform:uppercase;
    color:var(--muted);
    text-align:center;
  }

  /* ==========================================================
     9. FOOTER
     ========================================================== */
  .ft{
    padding:34px 0 40px;
    color:rgba(255,255,255,.72);
    background:linear-gradient(180deg,var(--mac-2), #150821);
  }
  .ft .wrap{ text-align:center; }
  .ft img{ height:52px; margin-bottom:14px; }
  .ft-org{
    font-size:.82rem;
    font-weight:800;
    color:#fff;
  }
  .ft-tag{
    margin-top:6px;
    font-size:.72rem;
    line-height:1.75;
  }
  .ft-sep{
    height:1px;
    max-width:220px;
    margin:20px auto;
    background:rgba(255,255,255,.14);
  }
  .ft-addr{
    font-size:.72rem;
    line-height:1.8;
  }
  .ft-wa{
    display:inline-flex;
    align-items:center;
    gap:8px;
    margin-top:16px;
    padding:11px 20px;
    font-size:.73rem;
    font-weight:700;
    color:var(--mac-1);
    text-decoration:none;
    border-radius:99px;
    background:linear-gradient(100deg,var(--accent),var(--accent-soft));
    transition:transform .25s ease;
  }
  .ft-wa:hover{ transform:translateY(-2px); }
  .ft-copy{
    margin-top:20px;
    font-size:.64rem;
    letter-spacing:.08em;
    color:rgba(255,255,255,.4);
  }

  /* ==========================================================
     10. KEYFRAMES + AKSESIBILITAS
     ========================================================== */
  @keyframes threadDraw{ to{ stroke-dashoffset:0; } }
  @keyframes knotPop{
    from{ opacity:0; transform:scale(.4); }
    to{ opacity:1; transform:scale(1); }
  }
  @keyframes tRise{
    from{ opacity:0; transform:translateY(16px); }
    to{ opacity:1; transform:translateY(0); }
  }
  @keyframes tPop{
    from{ opacity:0; transform:scale(.82); }
    to{ opacity:1; transform:scale(1); }
  }
  @keyframes tScale{
    from{ opacity:0; transform:translateY(22px) scale(.9); }
    to{ opacity:1; transform:translateY(0) scale(1); }
  }
  @keyframes tShine{
    from{ background-position:0% 50%; }
    to{ background-position:220% 50%; }
  }
  @keyframes barLoop{
    from{ transform:translateX(-110%); }
    to{ transform:translateX(260%); }
  }
  @keyframes tFloat{
    0%,100%{ transform:translate(0,0) scale(1); }
    50%{ transform:translate(18px,-22px) scale(1.08); }
  }
  @keyframes pulseKnot{
    50%{
      box-shadow:0 0 0 11px rgba(255,181,46,.05);
      transform:scale(1.06);
    }
  }
  @keyframes blink{
    50%{ opacity:.25; }
  }
  @keyframes marquee{
    from{ transform:translateX(0); }
    to{ transform:translateX(-50%); }
  }
  @keyframes spin{ to{ transform:rotate(360deg); } }
  @keyframes spinRev{ to{ transform:rotate(-360deg); } }
  @keyframes skipIn{ to{ opacity:1; } }
  @keyframes skipPulse{
    50%{ box-shadow:0 16px 34px rgba(255,181,46,.3), 0 0 0 10px rgba(255,181,46,.09); }
  }
  @keyframes pageIn{
    from{ opacity:0; }
    to{ opacity:1; }
  }

  @media (prefers-reduced-motion: reduce){
    *{
      animation:none !important;
      transition:none !important;
    }
    .transisi *{ opacity:1 !important; transform:none !important; }
    .transisi-threads .thread{ stroke-dashoffset:0 !important; }
    [data-reveal]{ opacity:1 !important; transform:none !important; }
    .page{ opacity:1 !important; }
  }

  /* ==========================================================
     MODAL GERBANG DESAIN BARU
     ==========================================================
     Hanya dirender selama gerbangnya belum terbuka (lihat blok PHP di
     badan halaman). Sengaja memakai gaya visual DESAIN BARU, bukan
     gaya halaman intermezzo ini: modal ini adalah wajah pertama
     Palestine Day 2026 bagi pengunjung, jadi ia harus terlihat
     seperti halaman yang sedang ditunggunya.

     Warnanya ditulis sebagai nilai harfiah, TIDAK memakai variabel
     --step-* di atas, karena variabel-variabel itu milik palet 2025
     dan bisa berubah tanpa ada hubungannya dengan modal ini.

     Semua selektor diberi awalan .pld-modal supaya tidak ada satu
     pun aturan halaman ini yang ikut tersenggol.
     ========================================================== */
  .pld-modal{
    position:fixed; inset:0; z-index:9999;
    display:flex; align-items:center; justify-content:center;
    padding:20px;
    font-family:'Poppins',system-ui,-apple-system,'Segoe UI',sans-serif;
  }
  .pld-modal[hidden]{ display:none; }
  /* Elemen di dalam modal yang disembunyikan lewat atribut hidden harus
     benar-benar hilang, walau aturan lain di bawah menetapkan display-nya. */
  .pld-modal [hidden]{ display:none !important; }

  .pld-modal-latar{
    position:absolute; inset:0;
    background:rgba(26,12,38,.6);
    -webkit-backdrop-filter:blur(4px); backdrop-filter:blur(4px);
    opacity:0; transition:opacity .3s ease;
  }

  .pld-modal-kotak{
    position:relative;
    width:100%; max-width:400px;
    max-height:calc(100vh - 40px); overflow-y:auto;
    background:#fff;
    border-radius:22px;
    padding:28px 22px 22px;
    box-shadow:0 26px 60px rgba(40,12,64,.34);
    text-align:center;
    transform:translateY(16px) scale(.97); opacity:0;
    transition:opacity .3s ease, transform .32s cubic-bezier(.2,.9,.3,1.05);
  }
  .pld-modal.is-in .pld-modal-latar{ opacity:1; }
  .pld-modal.is-in .pld-modal-kotak{ opacity:1; transform:none; }

  /* Garis aksen empat warna bendera Palestina di tepi atas kartu. */
  .pld-modal-kotak::before{
    content:""; position:absolute; top:0; left:0; right:0; height:5px;
    border-radius:22px 22px 0 0;
    background:linear-gradient(90deg,#101010 0 25%,#ffffff 25% 50%,
                                      #009639 50% 75%,#E4312B 75% 100%);
  }

  .pld-modal-x{
    position:absolute; top:12px; right:12px;
    width:36px; height:36px; padding:0;
    border:0; border-radius:50%; background:transparent;
    font-family:inherit; font-size:1.3rem; line-height:1;
    color:#8b8195; cursor:pointer;
  }
  .pld-modal-x:hover{ background:#f2eef6; color:#4a2d5c; }

  .pld-modal-label{
    display:inline-block;
    margin:4px 0 12px; padding:5px 12px;
    border-radius:999px;
    background:#f6ecff; color:#5c2f8f;
    font-size:.68rem; font-weight:700;
    letter-spacing:.06em; text-transform:uppercase;
  }

  .pld-modal h2{
    margin:0 0 8px;
    font-size:1.24rem; font-weight:800; line-height:1.25;
    color:#2c1a3a;
  }

  .pld-modal-sub{
    margin:0 0 6px;
    font-size:.83rem; line-height:1.6; color:#6b5f75;
  }

  /* Hitung mundur: satu-satunya angka di modal, jadi ia yang paling besar. */
  .pld-modal-jam{
    display:block; margin:16px 0 4px;
    font-variant-numeric:tabular-nums;
    letter-spacing:.04em;
    font-size:2.05rem; font-weight:800; line-height:1.1;
    color:#5c2f8f;
  }
  .pld-modal-tanggal{
    display:block; margin-bottom:20px;
    font-size:.75rem; font-weight:600; color:#8b8195;
  }

  .pld-modal-tombol{
    display:block; width:100%;
    min-height:50px; padding:14px 18px;
    border:0; border-radius:14px;
    background:#FFB52E; color:#4a2d00;
    font-family:inherit; font-size:.92rem; font-weight:700;
    cursor:pointer;
    transition:filter .18s ease, transform .18s ease;
  }
  .pld-modal-tombol:hover{ filter:brightness(1.05); }
  .pld-modal-tombol:active{ transform:translateY(1px); }

  .pld-modal-form{ margin:0; text-align:left; }
  .pld-modal-form label{
    display:block; margin:0 0 7px;
    font-size:.78rem; font-weight:700; color:#2c1a3a;
  }
  .pld-modal-form input{
    width:100%; min-height:48px;
    padding:12px 13px;
    border:1px solid #e0c9a6; border-radius:12px;
    background:#FBF6EF;
    font-family:inherit; font-size:.95rem; color:#2c1a3a;
    box-sizing:border-box;
  }
  .pld-modal-form input:focus{
    outline:none; border-color:#d88dff; background:#fff;
    box-shadow:0 0 0 3px rgba(216,141,255,.22);
  }
  .pld-modal-form .pld-modal-tombol{ margin-top:14px; }

  .pld-modal-galat{
    margin:0 0 14px; padding:11px 13px;
    border-radius:12px;
    background:#ffe9e6; color:#7d2118;
    font-size:.78rem; line-height:1.55; font-weight:600;
  }

  .pld-modal-kaki{
    margin:14px 0 0;
    font-size:.7rem; line-height:1.55; color:#9a90a3;
  }
</style>
</head>

<body class="t-lock">

<noscript><style>#transisi{display:none !important} body{overflow:auto !important} .page{opacity:1 !important}</style></noscript>

<!-- ============================================================
     OVERLAY INTERMEZZO
     Tanpa penutupan otomatis: halaman baru terbuka setelah
     pengunjung menekan "Masuk & Lihat" (atau tombol Esc).
     ============================================================ -->
<div class="transisi" id="transisi" role="dialog" aria-label="Halaman intermezzo Palestine Day {{ $tahunBaru }}">

  <div class="transisi-glow g1" aria-hidden="true"></div>
  <div class="transisi-glow g2" aria-hidden="true"></div>

  <div class="transisi-threads" aria-hidden="true">
    <svg viewBox="0 0 480 800" preserveAspectRatio="xMidYMid slice">
      <defs>
        <linearGradient id="thGrad" x1="0" y1="0" x2="1" y2="1">
          <stop offset="0%"   stop-color="#f3a6ff"/>
          <stop offset="55%"  stop-color="#d88dff"/>
          <stop offset="100%" stop-color="#FFB52E"/>
        </linearGradient>
      </defs>

      <path class="thread" d="M-40 150 C 80 30, 180 250, 300 130 S 460 40, 520 110"/>
      <path class="thread t2" d="M-40 420 C 110 320, 210 560, 340 430 S 470 340, 520 400"/>
      <path class="thread t3" d="M-40 650 C 110 580, 220 770, 360 660 S 470 590, 520 640"/>

      <circle class="knot" cx="300" cy="130" r="5"/>
      <circle class="knot" cx="340" cy="430" r="5"/>
      <circle class="knot" cx="360" cy="660" r="5"/>
    </svg>
  </div>

  <div class="transisi-stage">
    <div class="transisi-eyebrow">Sekolah Rabbani &middot; Sedekah Recehan</div>

    <div class="transisi-logo">
      <img src="{{ asset('assets/images/pl/logo_step.png') }}" alt="Palestine Day">
    </div>

    <h1 class="transisi-title">
      <span class="t-line">Palestine Day</span>
      <span class="t-year">{{ $tahunBaru }}</span>
    </h1>

    <div class="transisi-badge"><span class="ps-flag">{!! $bendera !!}</span> Menuju Palestine Day {{ $tahunBaru }}</div>

    <p class="transisi-sub">
      Palestine Day {{ $tahunLalu }} sudah menjadi jejak. Kini kami sedang
      menyiapkan hal bermakna lainnya &mdash; tekan tombol untuk melihatnya.
    </p>

    <div class="transisi-bar"><span></span></div>
    <div class="transisi-note">Halaman belum dibuka</div>

    <button type="button" class="transisi-skip" id="transisiSkip">
      <span class="ic" aria-hidden="true">&#129526;</span>
      Masuk &amp; Lihat
      <span aria-hidden="true">&#8594;</span>
    </button>
  </div>
</div>

<!-- Progress bar gulir -->
<div class="t-progress" aria-hidden="true"><span></span></div>

<div class="page">

  <!-- Strip empat warna bendera Palestina -->
  <div class="ps-strip" aria-hidden="true"><i></i><i></i><i></i><i></i></div>

  <!-- ============ HEADER SEDERHANA ============ -->
  <header class="hd">
    <div class="wrap">
      <a class="hd-brand" href="{{ url('/') }}">
        <img src="{{ asset('assets/images/pl/icon.png') }}" alt="Palestine Day">
        <span>
          <small>Sekolah Rabbani</small>
          <b>Palestine Day</b>
        </span>
      </a>

      <div class="hd-right">
        <span class="ps-flag" title="Bendera Palestina">{!! $bendera !!}</span>

        <a class="hd-ig" href="https://instagram.com/sekolahrabbani" target="_blank" rel="noopener">
          Instagram
        </a>
      </div>
    </div>
  </header>

  <!-- Ticker tahun: penanda dua acara yang sedang berjalan & disiapkan -->
  <div class="ticker" aria-hidden="true">
    <div class="ticker-track">
      @for($t = 0; $t < 3; $t++)
        <span>Palestine Day {{ $tahunLalu }} <b>Step Palestine</b></span><i>&#10022;</i>
        <span>Palestine Day {{ $tahunBaru }} <b>Rekor Macrame</b></span><i>&#10022;</i>
        <span>Nuansa Palestina <b>Merah &middot; Putih &middot; Hijau &middot; Hitam</b></span><i>&#10022;</i>
      @endfor
    </div>
  </div>

  <!-- ============ SPLIT 50% : 50% ============ -->
  <section class="split" aria-label="Palestine Day {{ $tahunLalu }} dan Palestine Day {{ $tahunBaru }}">
    <div class="split-inner">

    <!-- Palestine Day {{ $tahunLalu }} — Step Palestine -->
    <div class="half half-step" data-reveal="0">
      <div class="ps-strip half-band" aria-hidden="true"><i></i><i></i><i></i><i></i></div>

      <div class="art" aria-hidden="true">
        <img src="{{ asset('assets/images/pl/orang-new.png') }}" alt="" onerror="this.remove()">
      </div>

      <div class="half-year" aria-hidden="true">{{ $tahunLalu }}</div>

      <div class="half-body">
        <span class="half-chip chip-done">&#10003; Palestine Day {{ $tahunLalu }} &middot; Telah Berjalan</span>

        <div class="half-eyebrow">Step Palestine</div>
        <h2 class="half-title">
          5K &amp; 3K
          <em>Fun Run &amp; Fun Walk</em>
        </h2>

        <p class="half-text">
          Ribuan langkah dari tujuh wilayah Sekolah Rabbani, bersama
          menyuarakan kemerdekaan Palestina.
        </p>

        <div class="half-meta">
          <span>Bandung</span>
          <span>Cimahi</span>
          <span>Purwakarta</span>
          <span>Sumedang</span>
          <span>Subang</span>
          <span>Depok</span>
          <span>Jakarta</span>
        </div>
      </div>
    </div>

    <!-- Seam: penanda jeda -->
    <div class="seam" aria-hidden="true">
      <div class="seam-knot">&#129526;</div>
      <div class="seam-label">Intermezzo</div>
    </div>

    <!-- Palestine Day {{ $tahunBaru }} — Rekor Macrame -->
    <div class="half half-mac" data-reveal="120">
      <div class="threads" aria-hidden="true">
        <svg viewBox="0 0 480 500" preserveAspectRatio="xMidYMid slice">
          <defs>
            <linearGradient id="thGrad2" x1="0" y1="0" x2="1" y2="1">
              <stop offset="0%"   stop-color="#f3a6ff"/>
              <stop offset="55%"  stop-color="#d88dff"/>
              <stop offset="100%" stop-color="#FFB52E"/>
            </linearGradient>
          </defs>
          <path class="thread" d="M-40 90 C 90 10, 190 210, 310 90 S 470 20, 520 80"/>
          <path class="thread" d="M-40 330 C 110 250, 220 460, 350 340 S 470 280, 520 320"/>
          <path class="thread" d="M-40 470 C 110 410, 220 540, 360 470 S 470 430, 520 460"/>
        </svg>
      </div>

      <div class="half-year" aria-hidden="true">{{ $tahunBaru }}</div>

      <div class="half-body">
        <div class="half-flag">
          <span class="ps-flag">{!! $bendera !!}</span>
          Untuk Palestina
        </div>

        <span class="half-chip chip-soon">&#8987; Palestine Day {{ $tahunBaru }} &middot; Sedang Disiapkan</span>

        <div class="half-eyebrow">Kegiatan Berikutnya</div>
        <h2 class="half-title">
          Rekor Macrame
          <em>Bernuansa Palestina</em>
        </h2>

        <p class="half-text">
          Satu hari, serentak di seluruh Sekolah Rabbani: merajut simpul
          menjadi karya, lalu dicatat sebagai rekor.
        </p>

        <div class="half-meta">
          <span>Serentak</span>
          <span>Rekor MURI</span>
          <span>Kit Macrame</span>
        </div>

        {{-- TODO: konfirmasi panitia — isi kit macrame peserta --}}
        <div class="half-kit">
          <div><i>1</i> Benang katun &amp; ring kayu</div>
          <div><i>2</i> Panduan simpul untuk pemula</div>
          <div><i>3</i> Satu kit untuk setiap peserta</div>
        </div>
      </div>
    </div>
    </div> <!-- Penutup .split-inner -->
  </section>

  <!-- ============ PERNYATAAN INTERMEZZO ============ -->
  <section class="state" data-reveal="0">
    <div class="wrap">
      <div class="state-eyebrow">Intermezzo</div>
      <h2 class="state-title">
        Kami sedang menyiapkan
        <span>hal bermakna lainnya</span>
      </h2>
      <p class="state-text">
        Palestine Day {{ $tahunLalu }} telah selesai menjadi jejak kebaikan.
        Sekarang giliran simpul-simpul benang: Palestine Day {{ $tahunBaru }}
        kami siapkan dengan hati-hati, supaya setiap detailnya layak dikenang
        &mdash; dan layak dicatat.
      </p>
      <div class="state-pill">
        <i aria-hidden="true"></i> Segera Hadir
      </div>
    </div>
  </section>

  <!-- ============ SEGERA HADIR ============ -->
  <section class="soon" data-reveal="0">
    <div class="wrap">
    

      <div class="soon-ring" aria-hidden="true">
        <b>{{ $tahunBaru }}</b>
      </div>
      <div class="soon-label">Palestine Day {{ $tahunBaru }} &middot; dalam persiapan</div>
    </div>
  </section>

  <!-- ============ PEMBATAS RANTING ZAITUN ============ -->
  <div class="olive-divider" aria-hidden="true">
    <span></span>
    <svg viewBox="0 0 120 34">
      <path d="M4 17 C 34 7, 86 7, 116 17" stroke="#6E7C34" stroke-width="1.6" fill="none" stroke-linecap="round"/>
      <ellipse cx="26" cy="10.5" rx="7.5" ry="3.4" transform="rotate(-20 26 10.5)" fill="#6E7C34"/>
      <ellipse cx="46" cy="23.5" rx="7.5" ry="3.4" transform="rotate(20 46 23.5)" fill="#8FA14A"/>
      <ellipse cx="66" cy="9.5" rx="7.5" ry="3.4" transform="rotate(-20 66 9.5)" fill="#6E7C34"/>
      <ellipse cx="86" cy="22.5" rx="7.5" ry="3.4" transform="rotate(20 86 22.5)" fill="#8FA14A"/>
      <ellipse cx="104" cy="14" rx="6" ry="3" transform="rotate(-14 104 14)" fill="#6E7C34"/>
    </svg>
    <span></span>
  </div>

  <!-- ============ RINGKASAN DUA ACARA (kartu 50:50) ============ -->
  <section class="duo" aria-label="Ringkasan Palestine Day {{ $tahunLalu }} dan {{ $tahunBaru }}">
    <div class="wrap">
      <article class="duo-card duo-step" data-reveal="0">
        <div class="duo-tag">&#127939; Palestine Day {{ $tahunLalu }}</div>
        <h3>Yang sudah kita lewati</h3>
        <p>
          Fun Run 5K dan Fun Walk 3K di tujuh wilayah, dengan donasi yang
          disalurkan lewat Sedekah Recehan untuk bantuan pangan, pendidikan,
          dan beasiswa.
        </p>
        <div class="duo-share">
          <div class="duo-bar"><span></span></div>
          <b>Tuntas</b>
        </div>
      </article>

      <article class="duo-card duo-mac" data-reveal="120">
        <div class="duo-tag">&#129526; Palestine Day {{ $tahunBaru }}</div>
        <h3>Yang sedang kita rajut</h3>
        <p>
          Macrame bernuansa Palestina: satu karya dari banyak tangan, dikerjakan
          serentak dengan kit macrame untuk setiap peserta, lalu diverifikasi
          sebagai pemecahan rekor.
        </p>
        <div class="duo-share">
          <div class="duo-bar"><span></span></div>
          <b>Disiapkan</b>
        </div>
      </article>
    </div>
  </section>

  <!-- ============ TAHAPAN PERSIAPAN ============ -->
  {{-- TODO: konfirmasi panitia — urutan, status, dan tanggal tiap tahap --}}
  <section class="road" data-reveal="0">
    <div class="wrap road-inner">
      <h2 class="road-title">Yang Sedang Kami Siapkan</h2>
      <p class="road-sub">
        Supaya teman-teman tahu sejauh mana persiapannya berjalan.
      </p>

      <ol class="road-list">
        <li class="road-item">
          <div class="road-num">1</div>
          <div class="road-text">
            <b>Konsep &amp; Tema</b>
            <small>Menentukan bentuk karya dan nuansanya</small>
          </div>
          <span class="road-status st-done">Selesai</span>
        </li>

        <li class="road-item">
          <div class="road-num">2</div>
          <div class="road-text">
            <b>Kit Macrame Peserta</b>
            <small>Bahan dan alat yang akan dipakai bersama</small>
          </div>
          <span class="road-status st-run">Disiapkan</span>
        </li>

        <li class="road-item">
          <div class="road-num">3</div>
          <div class="road-text">
            <b>Koordinasi Antar Wilayah</b>
            <small>Menyelaraskan pelaksanaan serentak</small>
          </div>
          <span class="road-status st-run">Disiapkan</span>
        </li>

        <li class="road-item">
          <div class="road-num">4</div>
          <div class="road-text">
            <b>Pendaftaran Peserta</b>
            <small>Dibuka setelah persiapan selesai</small>
          </div>
          <span class="road-status st-next">Menyusul</span>
        </li>

        <li class="road-item">
          <div class="road-num">5</div>
          <div class="road-text">
            <b>Pelaksanaan Serentak</b>
            <small>Hari-H merajut bersama</small>
          </div>
          <span class="road-status st-next">Menyusul</span>
        </li>

        <li class="road-item">
          <div class="road-num">6</div>
          <div class="road-text">
            <b>Verifikasi &amp; Pencatatan Rekor</b>
            <small>Penghitungan karya dan pengajuan rekor</small>
          </div>
          <span class="road-status st-next">Menyusul</span>
        </li>
      </ol>

      <p class="road-note">
        Urutan dan tanggal pasti menunggu konfirmasi panitia.
      </p>
    </div>
  </section>

  {{-- Rekam jejak: hanya tampil kalau memang ada datanya --}}
  @if(($donasiTerkumpul ?? 0) > 0 || ($pendaftar ?? 0) > 0)
  <section class="stats" aria-label="Rekam jejak" data-reveal="0">
    <div class="wrap">
      @if(($donasiTerkumpul ?? 0) > 0)
      <div class="stat">
        <b>Rp {{ number_format($donasiTerkumpul, 0, ',', '.') }}</b>
        <small>Donasi tersalurkan</small>
      </div>
      @endif

      @if(($pendaftar ?? 0) > 0)
      <div class="stat">
        <b>{{ number_format($pendaftar, 0, ',', '.') }}+</b>
        <small>Peserta sebelumnya</small>
      </div>
      @endif
    </div>
  </section>
  @endif

  <!-- ============ SAMBIL MENUNGGU ============ -->
  <section class="wait" data-reveal="0">
    <div class="wrap">
      <h2 class="wait-title">Sambil Menunggu</h2>

      <div class="wait-list">
        <a class="wait-card" href="https://instagram.com/sekolahrabbani" target="_blank" rel="noopener">
          <span class="wait-ic" aria-hidden="true">&#128247;</span>
          <span class="wait-body">
            <b>Ikuti kabar terbarunya</b>
            <span>Pengumuman resmi soal Palestine Day {{ $tahunBaru }} akan muncul di Instagram sekolah.</span>
          </span>
          <span class="wait-tag">Buka</span>
        </a>

        <a class="wait-card" href="https://wa.me/6285117795472" target="_blank" rel="noopener">
          <span class="wait-ic" aria-hidden="true">&#128172;</span>
          <span class="wait-body">
            <b>Tanya langsung ke panitia</b>
            <span>Kalau ada yang ingin ditanyakan soal kegiatan berikutnya, silakan hubungi kami.</span>
          </span>
          <span class="wait-tag">Chat</span>
        </a>

        <div class="wait-card is-off">
          <span class="wait-ic" aria-hidden="true">&#128221;</span>
          <span class="wait-body">
            <b>Pendaftaran peserta</b>
            <span>Belum dibuka. Kami buka setelah persiapan kit dan koordinasi selesai.</span>
          </span>
          <span class="wait-tag">Menyusul</span>
        </div>
      </div>
    </div>
  </section>

  <!-- Ticker penutup -->
  <div class="ticker is-light" aria-hidden="true">
    <div class="ticker-track">
      @for($t = 0; $t < 3; $t++)
        <span>Palestine Day {{ $tahunLalu }} <b>Step Palestine</b></span><i>&#10022;</i>
        <span>Palestine Day {{ $tahunBaru }} <b>Rekor Macrame</b></span><i>&#10022;</i>
      @endfor
    </div>
  </div>

  <!-- ============ FOOTER ============ -->
  <footer class="ft">
    <div class="ps-strip" aria-hidden="true"><i></i><i></i><i></i><i></i></div>

    <div class="wrap">
      <img src="{{ asset('assets/images/pl/logo_sederec.png') }}" alt="Sedekah Recehan">

      <div class="ft-org">Sekolah Rabbani &times; Sedekah Recehan</div>

      <div class="ft-flag">
        <span class="ps-flag">{!! $bendera !!}</span>
        Untuk Palestina
      </div>

      <div class="ft-tag">
        Palestine Day &mdash; dari langkah kaki<br>menuju simpul doa.
      </div>

      <div class="ft-sep"></div>

      <div class="ft-addr">
        Jln. AH. Nasution No. 285, Pasanggrahan<br>
        Ujung Berung, Kota Bandung, Jawa Barat
      </div>

      <a class="ft-wa" href="https://wa.me/6285117795472" target="_blank" rel="noopener">
        &#128172; Kontak : 0851-1779-5472
      </a>

      <div class="ft-copy">&copy; {{ date('Y') }} Palestine Day</div>
    </div>
  </footer>

</div> <!-- Penutup .page -->

@php
  /*
   | Gerbang waktu desain baru.
   |
   | Modal di bawah HANYA dirender selama gerbangnya belum terbuka. Sesudah
   | 1 Oktober 2026 jam 13.01 WIB seluruh blok ini hilang dari HTML — bukan
   | disembunyikan CSS — sehingga tidak ada kata kunci tester yang tertinggal
   | di halaman yang bisa dibaca siapa pun lewat "lihat sumber".
   |
   | Catatan penting: halaman ini juga yang ditampilkan Pld2026Controller
   | ketika gerbangnya tertutup, jadi keadaan "terbuka" di sini hanya mungkin
   | terjadi pada kunjungan langsung ke /home-transisi setelah waktunya lewat.
   | Dalam keadaan itu isinya cukup diteruskan apa adanya.
   */
  $pldGerbangTerbuka = \App\Services\Pld2026Gerbang::terbuka();
  $pldBukaPada       = $pldGerbangTerbuka ? null : \App\Services\Pld2026Gerbang::bukaPada();
  $pldAdaTester      = $pldGerbangTerbuka ? false : \App\Services\Pld2026Gerbang::testerAda();
  $pldAdaGalat       = $errors->any();

  /* Angka dicetak server lebih dulu supaya modalnya sudah benar sejak paint
     pertama, dan tetap benar kalau JavaScript mati. Skrip di bawah mengambil
     alih tiap detik sesudahnya.
     Rumusnya HARUS sama persis dengan versi JS-nya, dan dengan yang dipakai
     halaman "belum dibuka". Kalau salah satu diubah, ubah ketiganya. */
  $pldSisa = $pldBukaPada ? now()->diffInSeconds($pldBukaPada, false) : null;

  if ($pldSisa === null) {
      $pldTeksTutup = 'Belum dibuka';
  } elseif ($pldSisa <= 0) {
      $pldTeksTutup = 'Membuka…';
  } elseif ($pldSisa >= 86400) {
      $pldTeksTutup = intdiv($pldSisa, 86400) . 'H ' . gmdate('H:i:s', $pldSisa % 86400);
  } else {
      $pldTeksTutup = gmdate('H:i:s', $pldSisa);
  }
@endphp

@if (! $pldGerbangTerbuka)
{{-- ============================================================
     MODAL GERBANG DESAIN BARU

     Muncul HANYA setelah tombol "Masuk & Lihat" ditekan — lihat fungsi
     finish() di skrip utama, yang memanggil window.pldGerbang.tampilkan().
     Sengaja tidak menumpuk di atas overlay pembuka: overlay itu sudah
     mengatakan hal yang sama ("Halaman belum dibuka"), dan modal di atasnya
     hanya akan terbaca sebagai dua pemberitahuan yang saling menimpa.

     Bisakah ditutup? Bisa, dan memang harus — pengunjung yang sudah tahu
     tanggalnya tidak perlu dipaksa melihat hitungan mundur, dan tombol
     "Saya Tester" tetap bisa dijangkau dengan memuat ulang halaman ini.
     ============================================================ --}}
<div class="pld-modal" id="pld-modal" hidden>
  <div class="pld-modal-latar" data-pld-tutup></div>

  <div class="pld-modal-kotak" role="dialog" aria-modal="true"
       aria-labelledby="pld-judul" tabindex="-1">

    <button type="button" class="pld-modal-x" data-pld-tutup
            aria-label="Tutup pemberitahuan">&times;</button>

    <span class="pld-modal-label">Palestine Day 2026</span>

    <h2 id="pld-judul">Halaman belum dibuka</h2>

    <p class="pld-modal-sub">
      Situs Palestine Day {{ $tahunBaru }} sedang disiapkan. Hitungan di bawah
      menunjukkan sisa waktunya.
    </p>

    {{-- Hitung mundur. Kalau tanggal pembukaannya tidak terbaca sama sekali,
         batas data-pld-batas tidak dirender dan skripnya cukup berdiam diri —
         lebih baik daripada memasang hitungan yang menuju waktu yang salah. --}}
    <span class="pld-modal-jam"
          @if ($pldBukaPada) data-pld-batas="{{ $pldBukaPada->toIso8601String() }}" @endif
          ><span data-pld-mundur>{{ $pldTeksTutup }}</span></span>

    @if ($pldBukaPada)
      <span class="pld-modal-tanggal">
        Dibuka {{ $pldBukaPada->translatedFormat('j F Y, H.i') }} WIB
      </span>
    @else
      <span class="pld-modal-tanggal">Jadwal pembukaan belum ditetapkan</span>
    @endif

    @if ($pldAdaGalat)
      {{-- Galat dari percobaan kata kunci yang gagal. Ditampilkan DI SINI,
           bukan sebagai ringkasan di badan halaman, karena modalnya menutupi
           seluruh halaman — pesan yang muncul di belakangnya sama saja dengan
           pesan yang tidak ada. --}}
      <div class="pld-modal-galat">{{ $errors->first() }}</div>
    @endif

    @if ($pldAdaTester)
      <button type="button" class="pld-modal-tombol" id="pld-tester">
        Saya Tester
      </button>

      {{-- Formulir kata kunci. Tersembunyi sampai tombolnya ditekan, atau
           langsung terbuka kalau halaman ini kembali karena kata kuncinya
           salah — kalau tidak, pesan galatnya ikut tersembunyi. --}}
      <form class="pld-modal-form" id="pld-form" method="POST"
            action="{{ route('pld2026.gerbang.tester') }}" hidden>
        @csrf

        <label for="pld-kata-kunci">Kata kunci tester</label>
        <input type="password" name="kata_kunci" id="pld-kata-kunci"
               autocomplete="off" enterkeyhint="go" required>

        <button type="submit" class="pld-modal-tombol">Buka Desain Baru</button>
      </form>
    @endif

    <p class="pld-modal-kaki">
      Tombol di atas hanya untuk panitia dan penguji. Pengunjung tidak perlu
      memasukkannya — halaman akan terbuka sendiri pada waktunya.
    </p>
  </div>
</div>
@endif

<script>
/* ==========================================================
   MODAL GERBANG DESAIN BARU
   ==========================================================
   Ditulis sebagai IIFE tersendiri dan hanya menyingkap satu nama di
   window (window.pldGerbang), supaya skrip utama di bawah — yang tidak
   tahu apa-apa soal gerbang — cukup memanggilnya satu kali.

   Kalau gerbangnya sudah terbuka, modalnya tidak dirender sama sekali
   oleh blade, sehingga document.getElementById di bawah mengembalikan
   null dan seluruh berkas ini berhenti di baris ketiga.
   ========================================================== */
(function () {
  'use strict';

  var modal = document.getElementById('pld-modal');
  if (!modal) { return; }

  var kotak = modal.querySelector('.pld-modal-kotak');

  /* Batas waktunya datang dari server sebagai ISO 8601 lengkap dengan zona
     waktunya, jadi jam perangkat pengunjung yang meleset tidak membuat
     hitungannya salah — yang dipakai selisih terhadap waktu perangkat,
     bukan jam dinding WIB.

     Kalau atributnya tidak ada (tanggal pembukaan tidak terbaca), sasaran
     bernilai NaN dan perbarui() berhenti di pemeriksaan pertama: modalnya
     tetap tampil, hanya hitungannya yang tidak berjalan. */
  var jam = modal.querySelector('[data-pld-batas]');
  var teks = jam ? jam.querySelector('[data-pld-mundur]') : null;
  var sasaran = jam ? new Date(jam.getAttribute('data-pld-batas')).getTime() : NaN;

  var tombolTester = document.getElementById('pld-tester');
  var form = document.getElementById('pld-form');

  /* Halaman ini kembali karena kata kuncinya salah. Blade sudah mencetak
     pesan galatnya, dan formulirnya harus langsung terbuka — kalau tidak,
     pesan itu ikut tersembunyi di balik tombol yang belum ditekan. */
  var galatAwal = modal.querySelector('.pld-modal-galat') !== null;

  var detik = null;
  var dimuatUlang = false;
  var fokusSebelumnya = null;

  function duaAngka(n) { return (n < 10 ? '0' : '') + n; }

  function jamMenitDetik(n) {
    return duaAngka(Math.floor(n / 3600)) + ':' +
      duaAngka(Math.floor(n % 3600 / 60)) + ':' + duaAngka(n % 60);
  }

  /* Rumus tampilannya kembar dengan blok PHP di atas, dan dengan halaman
     "belum dibuka". Kalau salah satu diubah, ubah ketiganya. */
  function perbarui() {
    if (!teks || isNaN(sasaran)) { return; }

    var sisa = Math.floor((sasaran - Date.now()) / 1000);

    if (sisa <= 0) {
      // Gerbangnya baru saja terbuka. Dimuat ulang SEKALI, bukan berkali-kali:
      // kalau permintaannya gagal dan halaman yang sama kembali tampil,
      // memuat ulang terus-menerus mengubah satu kegagalan jaringan jadi
      // puluhan permintaan.
      teks.textContent = 'Membuka…';
      if (detik) { clearInterval(detik); detik = null; }

      if (!dimuatUlang) {
        dimuatUlang = true;
        window.location.reload();
      }
      return;
    }

    teks.textContent = sisa >= 86400
      ? Math.floor(sisa / 86400) + 'H ' + jamMenitDetik(sisa % 86400)
      : jamMenitDetik(sisa);
  }

  /* Menyingkap kotak isian kata kunci, dan menyembunyikan tombol yang
     membukanya — dua-duanya melakukan hal yang sama, jadi tidak ada gunanya
     tampil bersamaan. */
  function bukaForm(fokus) {
    if (!form) { return; }

    if (tombolTester) { tombolTester.hidden = true; }
    form.hidden = false;

    if (fokus) {
      var isian = form.querySelector('input[name="kata_kunci"]');
      if (isian) { isian.focus(); }
    }
  }

  function tampilkan() {
    if (!modal.hasAttribute('hidden')) { return; }

    // Disimpan supaya fokusnya bisa dikembalikan ke tempat semula saat
    // modalnya ditutup — pembaca layar memakai jejak ini untuk tahu ke mana
    // pandangannya harus kembali.
    fokusSebelumnya = document.activeElement;

    modal.removeAttribute('hidden');
    void modal.offsetWidth;        // paksa reflow supaya transisinya berjalan
    modal.classList.add('is-in');

    perbarui();
    if (!detik) { detik = setInterval(perbarui, 1000); }

    if (galatAwal) {
      bukaForm(true);
    } else if (kotak) {
      kotak.focus();
    }
  }

  function tutup() {
    if (modal.hasAttribute('hidden')) { return; }

    modal.classList.remove('is-in');
    modal.setAttribute('hidden', '');
    if (detik) { clearInterval(detik); detik = null; }

    if (fokusSebelumnya && typeof fokusSebelumnya.focus === 'function') {
      fokusSebelumnya.focus();
    }
  }

  if (tombolTester && form) {
    tombolTester.addEventListener('click', function () { bukaForm(true); });
  }

  // Latar gelap dan tombol silang sama-sama menutup modal.
  Array.prototype.forEach.call(
    modal.querySelectorAll('[data-pld-tutup]'),
    function (el) { el.addEventListener('click', tutup); }
  );

  document.addEventListener('keydown', function (e) {
    if (modal.hasAttribute('hidden')) { return; }
    if (e.key === 'Escape' || e.keyCode === 27) { tutup(); }
  });

  // Satu-satunya nama yang disingkap ke luar. Dipanggil dari skrip utama di
  // bawah, tepat setelah overlay pembukanya tersingkap.
  window.pldGerbang = { tampilkan: tampilkan };
})();
</script>

<script>
/* ==========================================================
   Perilaku halaman intermezzo:
   1) Overlay hanya hilang kalau tombol ditekan (tanpa timer)
   2) Reveal elemen saat digulir
   3) Progress bar gulir
   Semua gerak dimatikan otomatis bila pengguna memilih
   "reduce motion" di sistemnya.
   ========================================================== */
(function () {
  var body = document.body;
  var intro = document.getElementById('transisi');
  var reduce = !!(window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches);

  /* ---------- Reveal saat digulir ---------- */
  function startReveal() {
    var items = Array.prototype.slice.call(document.querySelectorAll('[data-reveal]'));
    if (!items.length) { return; }

    items.forEach(function (el) {
      var delay = parseInt(el.getAttribute('data-reveal'), 10) || 0;
      if (delay) { el.style.transitionDelay = delay + 'ms'; }
    });

    if (reduce || !('IntersectionObserver' in window)) {
      items.forEach(function (el) { el.classList.add('is-in'); });
      return;
    }

    var io = new IntersectionObserver(function (entries) {
      entries.forEach(function (entry) {
        if (entry.isIntersecting) {
          entry.target.classList.add('is-in');
          io.unobserve(entry.target);
        }
      });
    }, { threshold: 0.1, rootMargin: '0px 0px -8% 0px' });

    items.forEach(function (el) { io.observe(el); });
  }

  function showPage() {
    body.classList.add('t-ready');
    startReveal();
  }

  /* ---------- Overlay ---------- */
  if (!intro) {
    showPage();
    // Tanpa overlay pembuka tidak ada yang bisa ditekan, jadi modal gerbangnya
    // muncul sendiri. Keadaan ini tidak pernah terjadi pada halaman ini —
    // #transisi selalu dirender — tetapi skrip yang mengasumsikan elemennya
    // ada adalah skrip yang berhenti bekerja diam-diam begitu elemennya
    // suatu saat dihapus.
    if (window.pldGerbang) { window.pldGerbang.tampilkan(); }
  } else {
    var done = false;

    var finish = function () {
      if (done) { return; }
      done = true;

      body.classList.remove('t-lock');
      intro.classList.add('is-out');

      /* Modal gerbang menyusul SETELAH halamannya tersingkap, bukan menimpa
         overlay pembukanya — overlay itu sudah mengatakan hal yang sama, dan
         dua pemberitahuan bertumpuk hanya terbaca sebagai satu kekacauan.
         Jeda 900ms membuat kartunya naik saat overlay masih memudar. */
      window.setTimeout(function () {
        if (window.pldGerbang) { window.pldGerbang.tampilkan(); }
      }, 900);

      window.setTimeout(function () {
        if (intro && intro.parentNode) { intro.parentNode.removeChild(intro); }
      }, 1500);

      showPage();
    };

    var start = document.getElementById('transisiSkip');
    if (start) { start.addEventListener('click', finish); }

    document.addEventListener('keydown', function (e) {
      if (e.key === 'Escape' || e.keyCode === 27) { finish(); }
    });

    // SENGAJA tanpa timer: overlay tidak menutup sendiri.
  }

  /* ---------- Progress bar gulir ---------- */
  var progressBar = document.querySelector('.t-progress span');

  function onScroll() {
    var doc = document.documentElement;
    var y = window.pageYOffset || doc.scrollTop;
    var max = Math.max(doc.scrollHeight - window.innerHeight, 1);
    if (progressBar) { progressBar.style.width = ((y / max) * 100) + '%'; }
  }

  window.addEventListener('scroll', onScroll, { passive: true });
  window.addEventListener('resize', onScroll, { passive: true });
  onScroll();
})();
</script>

</body>
</html>
