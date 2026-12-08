<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8" />
<meta name="viewport" content="width=device-width,initial-scale=1" />

<!-- Favicons -->
<link href="{{ asset('assets/images/pl/icon.png') }}" rel="icon">

<title>Menuju Palestine Day 2026 — Rekor MURI Macrame</title>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
<style>
  :root{
    --purple-1:#f3a6ff;
    --purple-2:#d88dff;
    --accent:#FFB52E;
    --white: #ffffff;
    --muted:#777;
    --dark:#111;
    --glass: rgba(255,255,255,0.18);
    --glass-2: rgba(255,255,255,0.28);
  }
  *{box-sizing:border-box}
  body{
    font-family:'Poppins',sans-serif;
    margin:0;
    color:var(--dark);
    background:#fff;
    -webkit-font-smoothing:antialiased;
    -moz-osx-font-smoothing:grayscale;
    overflow-x: hidden;
  }

  /* CONTAINER UTAMA */
  .main-container {
    max-width: 480px !important;
    width: 100% !important;
    margin: 0 auto !important;
    position: relative;
    overflow: hidden;
    background: #fff;
  }

  /* HEADER */
  header {
    position: fixed;
    width: 100%;
    max-width: 480px !important;
    top: 0;
    left: 50%;
    transform: translateX(-50%);
    z-index: 40;

    padding: 12px 16px !important;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 10px;

    pointer-events: auto;
    transition: transform 0.35s ease;
    box-sizing: border-box;

    /* Background */
    background: rgba(147, 112, 219, 0.2);
    background-image: url('/public/assets/images/pl/bg_navbar.png');
    background-repeat: no-repeat;
    background-position: center;
    background-size: cover;

    /* Layer Blur */
    backdrop-filter: blur(4px);
    -webkit-backdrop-filter: blur(4px);

    /* Border */
    border-bottom: 1px solid rgba(147, 112, 219, 0.3);

    /* Drop Shadow */
    box-shadow: 0px 4px 4px 0px rgba(0, 0, 0, 0.25);
  }

  
  /* Hidden saat scroll turun */
  header.hide {
      transform: translateX(-50%) translateY(-100%);
  }
  
  .logo img{
    height: 45px !important; 
    display: block;
  }
  
  .btn-daftar{
    background: var(--accent);
    color: #111;
    border: none;
    padding: 8px 14px;
    border-radius: 6px;
    font-weight: 700;
    cursor: pointer;
    box-shadow: 0 6px 14px rgba(0,0,0,0.12);
    font-size: 13px;
  }

  .menu-wrapper {
    position: relative;
    display: inline-block;
  }

  .dropdown-menu {
    display: none;
    position: absolute;
    top: 48px;
    right: 0;
    left: auto;
    background: white;
    padding: 6px 0;
    border-radius: 6px;
    box-shadow: 0 6px 14px rgba(0,0,0,0.12);
    min-width: 180px;
    z-index: 20;
  }

  .dropdown-menu a {
    display: block;
    padding: 10px 16px;
    font-family: inherit;
    font-size: 15px;
    color: #111;
    text-decoration: none;
    transition: 0.2s;
  }

  .dropdown-menu a:hover {
    background: rgba(0,0,0,0.06);
  }

  .dropdown-menu.show {
    display: block;
  }

  .mobile-dropdown {
      margin-bottom: 20px;
  }
  
  .mobile-dropdown a {
    display: block;
    padding: 12px 0;
    border-bottom: 1px solid #eee;
    color: #111;
    text-decoration: none;
    font-weight: 500;
  }

  /* Mobile menu button - HIDDEN di desktop */
  .mobile-menu-btn {
    display: none;
    background: none;
    border: none;
    font-size: 24px;
    cursor: pointer;
    color: #111;
  }

  /* HERO */
  .hero {
        min-height: 820px;
        width: 100%;
        max-width: 480px;
        position: relative;
        display: flex;
        align-items: flex-start;
        justify-content: center;
        padding-top: 70px;
        overflow: hidden;
        margin: 0 auto;
        box-sizing: border-box;

        /* Background baru */
        background: 
            linear-gradient(180deg, rgba(181,86,235,0.22), rgba(255,132,200,0.22)),
            url('/assets/images/pl/bg_hero.png') no-repeat center/cover;
    }

  /* subtle background building image faded (if you have a banner, replace url) */
  .hero::before{
    content:"";
    position:absolute;
    inset:0;
    /* background-image: url('public/assets/images/pl/banner.png'); */
    background-size:cover;
    background-position:center;
    opacity:0.12;
    filter: blur(0.5px) brightness(0.9);
    z-index:0;
  }

  .hero-inner{
    width: 100%;
    max-width: 100%;
    padding: 20px 20px;
    margin:0 auto;
    position:relative;
    z-index:2;
    display:flex;
    flex-direction:column;
    align-items:flex-start;
    gap:8px;
    right: 0;
    left: 0;
    box-sizing: border-box;
  }

  /* top small logo centered on top area */
  .hero-top-logo{
    display:flex;
    justify-content: flex-start; /* Ubah dari center ke flex-start */
    width: 100%; /* Tambahkan ini */
    padding-left: 20px; /* Tambahkan padding kiri untuk menggeser lebih ke kiri */
    position: relative; /* Tambahkan ini jika ingin menggunakan left property */
    left: -30px; /* Geser ke kiri */
    margin-top: 50px;
  }

  .hero-top-logo img{
    height: 120px !important;
    width: auto;
    max-width: 100%;
    left: -10px; /* Atau tambahkan margin negatif untuk menggeser lebih jauh */
  }
  .hero-date{
    color: #fff;
    font-size: 18px;
    font-weight:800;
    /* margin-top:6px; */
    text-shadow:0 2px 10px rgba(0,0,0,0.15);
    text-align: center;
    align-self: center;
  }

  .distance-block {
    position: relative;
    bottom: auto;
    left: auto;
    transform: none;
    padding: 12px 16px;
    border-radius: 14px;
    display: flex;
    flex-direction: column;
    gap: 18px;
    z-index: 5;
    text-align: center;
    color: white;
    margin: 20px auto;
    width: 90%;
    max-width: 400px;

    /* 🎯 Soft background only */
    background: linear-gradient(
        180deg,
        rgba(202,139,255,0.08) 20%,   /* tipis */
        rgba(159,45,255,0.12) 100%   /* sedikit gelap */
    );

    /* 🔹 Slight shadow biar lembut dan terangkat */
    box-shadow: 0 6px 18px rgba(0, 0, 0, 0.15);
  }

  .distance-row {
    display: flex;
    flex-direction: column;
    justify-content: flex-start;
    align-items: flex-start;
    /* gap: 4px; */
    position: absolute;
    top: 380px; /* Posisi vertikal - turun dari atas */
    left: 20px; /* Posisi horizontal - dari kiri */
    z-index: 10;
  }

  .distance-item {
    font-family: 'Manrope', sans-serif;
    display: flex;
    flex-direction: row;
    align-items: flex-end;
    gap: 5px;
  }

  .distance-item .big {
    font-size: 46px !important;
    font-weight: 500;
    line-height: 1;
    opacity: 0.8;
    color: #fff;
  }

  .distance-item .small {
    font-size: 14px !important;
    font-weight: 400;
    opacity: 0.9;
    color: #fff;
    margin-bottom: 6px;
  }

  .location-row {
    display: flex;
    gap: 8px;
    justify-content: center;
    align-items: center;
    opacity: 0.85;
  }

  .location-row img {
    width: 22px;
  }

  .location-row span {
    font-size: 14px !important;
  }

  /* countdown container */
  .countdown-wrap{
    margin-top: 320px !important; /* Sesuaikan agar tidak tertimpa */
    width: 350px !important;
    max-width:92%;
    /* background: linear-gradient(180deg, rgba(255,255,255,0.06), rgba(255,255,255,0.03)); */
    border-radius:18px;
    padding-top:6px;
    padding-bottom:6px;
    border:2.5px solid rgba(255, 255, 255, 0.92);
    /* backdrop-filter: blur(6px); */
    text-align:center;
    color:var(--white);
    align-self: center;
  }
  .countdown-title{font-size:14px;font-weight:600; opacity:0.95}
    /* Opsional - hanya untuk sedikit penyesuaian */
  .countdown-title.text-danger {
      color: #FF4C4C;
      font-weight: 600;
      font-size: 1.2rem;
  }
  .countdown-timer{display:flex; justify-content:space-between; gap:8px; align-items:center}
  .time-item{flex:1; min-width:60px}
  .time-val{font-size:22px !important; font-weight:800; display:block}
  .time-label{font-size:10px !important; opacity:0.9; margin-top:6px}

  /* decorative person left and wave bottom */
  .hero-visual{
    position:absolute;
    right: -20%;
    bottom: 2%;
    z-index:1;
    pointer-events:none;
    transform:translateY(0);
    opacity: 0.9;
  }

  .hero-visual img{
    height: 680px !important;
    max-width:none;
    object-fit:contain;
    filter: drop-shadow(0 20px 40px rgba(0,0,0,0.2));
  }

  /* --- WAVE EXACT LIKE IMAGE --- */
  .hero-wave {
    width: 100%;
    height: auto;
    position: absolute;
    bottom: -2px; /* supaya rapi tanpa celah */
    left: 0;
    right: 0;
    z-index: 3;
    display: block;
    pointer-events: none;
  }

  /* CONTENT LAYOUT */
  main{
    background:#fff;
    width: 100%;
    max-width: 480px !important;
    margin: 0 auto !important;
    overflow: hidden;
  }
  
  .section{
    width:100%;
    max-width:100%;
    margin:0 auto;
    padding: 40px 20px !important;
    box-sizing: border-box;
  }

  /* ABOUT */
  .about{
    display:flex;
    flex-direction: column;
    align-items:center;
    gap: 30px;
    justify-content:space-between;
    width: 100%;
  }
  .about-left{
    flex: 0 0 auto;
    display:flex;
    align-items:center;
    justify-content:center;
    width: 100%;
  }
  .about-left .circle{
    width: 200px !important;
    height: 200px !important;
    border-radius:50%;
    background: linear-gradient(180deg,#f8feff,#eaf8ff);
    display:flex;
    align-items:center;
    justify-content:center;
    box-shadow:0 20px 50px rgba(37,97,124,0.08);
    position:relative;
  }
  .about-left .circle img{
    width: 110% !important;
    object-fit:cover;
  }

  .about-right{
    flex:1; 
    padding-left:0 !important;
    width: 100%;
    text-align: center;
  }
  
  .about-right h2{
    font-size:22px !important; 
    margin:0 0 12px; 
    font-weight:700;
    text-align: center;
  }
  
  .about-right p{
    color:black; 
    line-height:1.6; 
    margin-bottom:18px;
    font-size: 14px;
    text-align: center;
  }
  
  .about-right p2{
    color:var(--muted); 
    line-height:1.5; 
    margin-bottom:18px; 
    font-size:13px; 
    font-weight:300;
    text-align: center;
    display: block;
  }
  
  .meta {
      display: flex;
      flex-direction: row;
      gap: clamp(10px, 5vw, 10px); /* Responsif: 20px di kecil, 60px di besar */
      margin-top: 24px;
      color: white;
      width: 100%;
      align-items: flex-start;
      justify-content: center;
      align-self: center;
      flex-wrap: nowrap ;
      padding: 0 20px; 
  }

  .meta-item {
      display: flex;
      align-items: flex-start;
      gap: clamp(12px, 3vw, 20px); /* Responsif gap */
      max-width: 280px;
      min-width: 140px; /* Kurangi min-width */
      flex: 1 1 auto; /* Boleh tumbuh dan menyusut */
  }

  .meta-item img {
      width: clamp(28px, 4vw, 24px); /* Responsif ukuran gambar */
      height: clamp(28px, 4vw, 24px);
      flex-shrink: 0;
  }

  .meta-item .text-wrap {
      display: flex;
      flex-direction: column;
      line-height: 1.4;
      text-align: left;
      flex: 1;
  }

  .meta-item .title {
      font-weight: 700;
      font-size: clamp(16px, 2vw, 18px) !important; /* Responsif font size */
      margin-bottom: 4px;
      color: #000;
  }

  .meta-item .value {
      font-weight: 300;
      font-size: clamp(11px, 1.5vw, 12px); /* Responsif font size */
      opacity: 0.9;
      color: #746A6F;
      line-height: 1.5;
  }

  /* Information & Racepack */
  .info-title{
    font-size:24px !important; 
    font-weight:700; 
    margin-bottom:10px; 
    text-align:center; 
    margin-top:0;
    width: 100%;
  }
  
  .info-grid{
    display:grid;
    grid-template-columns:1fr;
    gap:16px;
    margin-bottom:28px;
    font-size:14px;
    width: 100%;
  }
  
  .row-rpc {
    display: grid;
    grid-template-columns: 1fr;
    gap: 8px;
  }

  .label-rpcs {
    font-weight: bold;
  }

  .value-rpc {
    display: block;
    max-width: 100%;
    word-break: break-word;
  }
  
  
  .racepack {
    display: grid;
    grid-template-columns: repeat(2, 1fr) !important;
    gap: 12px;
    transition: transform 0.3s ease;
    width: 100%;
  }
  
  .rp-card {
    display: grid;
    grid-template-rows: 1fr auto;
    align-items: start;
    text-align: left;
    font-weight: 600;
    font-size: 14px;
    min-height: 160px !important;
    width: 100%;
  }

  .rp-card img {
      width: 100%;
      height: 100%;
      object-fit: contain;
      border-radius: 2%;
  }

  .rp-card > div {
      margin-top: 8px;
      align-self: end;
      text-align: center;
  }


  .banner-dekade-img {
    width: 100%;
  }

  .banner-model {
    width: 100%;
    background: #ffffff;
  }

  .banner-model-row {
    display: flex;
    align-items: stretch;
}

/* IMAGE */
.banner-model-image {
    width: 55%;
    display: flex;
    align-items: stretch;
}

.banner-model-image img {
    width: 100%;
    height: 100%;
    object-fit: contain; /* TANPA COVER */
}

/* CONTENT */
.banner-model-content {
    width: 45%;
    display: flex;
    flex-direction: column;
    justify-content: space-between;
}


  /* Header */
  .banner-model-header {
      background-color: #C364FA;
      color: #ffffff;
      font-size: 22px;
      font-weight: 700;
      padding: 16px 20px;
  }

  /* Narrative text */
  .banner-model-text {
      padding: 12px;
      font-size: 12px;
      line-height: 1.6;
      color: #111111;
  }

  /* FAQ */
  .faq{
    margin-top:30px;
    width: 100%;
  }
  
  .faq-item{
    border:1px solid #e5e5e5;
    border-radius:6px; 
    margin-bottom:10px; 
    overflow:hidden;
    width: 100%;
  }
  
  .faq-head{
    padding:14px 18px; 
    cursor:pointer; 
    background:#fff; 
    display:flex;
    justify-content:space-between; 
    align-items:center;
    font-size: 14px;
  }
  
  .faq-body{
    padding:12px 18px; 
    display:none; 
    color:var(--muted); 
    border-top:1px solid #eee;
    font-size: 13px;
    line-height: 1.5;
  }

  /* HERO GABUNG */
  .hero-gabung {
    min-height: 45vh !important;
    width: 100%;
    max-width: 480px;
    display: flex;
    flex-direction: column;
    justify-content: center;
    align-items: center;
    text-align: center;
    padding: 0 20px !important;
    box-sizing: border-box;
    font-family: "Poppins", sans-serif;
    margin: 0 auto;

     /* Background: gradient + image */
    background-color: #CA8BFF;
    background-image: url('/public/assets/images/pl/bg_footer.png');
    background-repeat: no-repeat;
    background-position: center;
    background-size: cover;
  }

  /* Logo */
  .hero-gabung-logo {
    width: 250px !important;
    max-width: 80%;
    /* margin-bottom: 25px; */
  }

  /* Tagline */
  .hero-gabung-tagline {
    font-size: 12px !important;
    font-weight: 400;
    color: #ffffff;
    opacity: 0.9;
    /* margin-bottom: 10px; */
  }

  /* Title */
  .hero-gabung-title {
    font-family: 'Barlow Condensed', sans-serif;
    font-size: 20px !important;
    font-weight: 800;
    color: #ffffff;
    /* margin-bottom: 25px; */
  }

  /* Button */
  .hero-gabung-btn {
    background: #FFCA30;
    padding: 10px 24px !important;
    border-radius: 12px;
    font-size: 18px !important;
    font-weight: 700;
    color: #000;
    text-decoration: none;
    transition: .2s;
    display: inline-block;
  }

  .hero-gabung-btn:hover {
    transform: scale(1.05);
  }

  .hero-gabung-info {
    /* margin-top: 35px; */
    font-size: 14px;
    color: #ffffff;
    opacity: 0.8;
  }

  /* FOOTER */
  .footer-gabung {
    background: #7DEEFF;
    padding: 15px !important;
    font-family: 'Poppins', sans-serif;
    color: #002238;
    width: 100%;
    max-width: 480px;
    margin: 0 auto;
    box-sizing: border-box;
  }

  .footer-content {
    display: flex;
    flex-direction: grid;
    justify-content: center;
    align-items: center;
    margin-bottom: 30px;
    gap: 25px;
    width: 100%;
  }

  .footer-logo {
    width: 250px !important;
    border-radius: 50px;
    max-width: 100%;
  }

  .footer-right {
    display: flex;
    flex-direction: column;
    align-items: left;
    text-align: left;
    width: 100%;
  }

  .footer-right h4 {
    font-size: 14px;
    font-weight: 700;
    margin-bottom: 4px;
  }

  /* penting: biar <a> kelihatan seperti teks biasa */
  .footer-right .contact-link {
      color: inherit;
      text-decoration: underline;
      font: inherit;
  }

  .footer-right p {
    margin: 0;
    font-size: 14px;
    line-height: 22px;
    opacity: 0.95;
  }

  /* COPYRIGHT SECTION */
  .footer-bottom {
    text-align: center;
    font-size: 14px;
    margin-top: 10px;
    opacity: 0.9;
    width: 100%;
  }

  .register-section {
      padding: 36px 0;
      text-align: center;

      /* Background */
      background-image: url('public/assets/images/pl/bg_register.png');
      background-repeat: no-repeat;
      background-position: right;
      background-size: 95%; /* <-- ukuran gambar 60% dari container */
  }

  
  .register-section h1{
    font-size:32px !important; 
    margin:0 0 12px; 
    font-weight:600;
    text-align: center;
  }

  .register-rp-card {
      max-width: 900px;
      margin: 20px;
      padding: 16px;
      background: #EFEFEF;
      border-radius: 36px;
      text-align: center;
      position: relative;

      /* Gradient border */
      border: 4px solid transparent;
      background-clip: padding-box;
  }

  .register-rp-card::before {
      content: "";
      position: absolute;
      inset: 0;
      border-radius: 36px;
      padding: 4px;
      background: linear-gradient(
          90deg,
          #EA32D8 0%,
          #FFFFFF 25%,
          #D585CD 50%,
          #BC4EE0 100%
      );
      -webkit-mask:
          linear-gradient(#fff 0 0) content-box,
          linear-gradient(#fff 0 0);
      -webkit-mask-composite: xor;
      mask-composite: exclude;
      pointer-events: none;
  }

  .rp-title {
      font-size: 16px;
      font-weight: 700;
      margin-bottom: 16px;
      color: #000;
  }

  .rp-desc {
      font-size: 14px;
      line-height: 1.2;
      color: #1B1B1B;
      max-width: 720px;
      margin: 0 auto 12px;
  }

  .rp-price {
      display: inline-block;
      background: #24A433;
      color: #fff;
      font-size: 16px;
      font-weight: 700;
      padding: 8px 36px;
      border-radius: 10px;
      cursor: pointer;
  }

  .register-only-card {
      max-width: 900px;
      margin: 20px;
      padding: 8px;
      background: #EFEFEF;
      border-radius: 32px;
      text-align: center;
      position: relative;
  }

  .only-title {
      font-size: 16px;
      font-weight: 700;
      margin-bottom: 8px;
      color: #000;
  }

  .only-desc {
      font-size: 14px;
      line-height: 1.2;
      color: #1B1B1B;
      max-width: 720px;
      margin: 0 auto 12px;
  }

  .only-price {
      display: inline-block;
      background: #C78F18;
      color: #fff;
      font-size: 16px;
      font-weight: 700;
      padding: 8px 36px;
      border-radius: 10px;
      cursor: pointer;
  }

  .racepack-podium {
      position: relative;
      width: 100%;
      margin-top: 40px;
      overflow: visible; /* penting agar podium bisa keluar */
  }


  .racepack-podium-visual {
      position: relative;
      z-index: 1;          /* di bawah wave */
      width: 100%;
  }

  .racepack-podium-visual img {
      width: 100%;
      display: block;
      margin-bottom: -50px; /* INI KUNCI: bikin wave nutup bawah podium */
  }


  .wave-register {
      position: relative;
      z-index: 3;       /* HARUS lebih besar dari podium */
      width: 100%;
      display: block;
      pointer-events: none;
  }

  /* WRAPPER */
  .racepack-carousel-wrapper {
      position: relative;
      margin-top: 48px;
      overflow: hidden;
      padding: 0px 25px;
  }

  /* TRACK */
  .racepack-carousel {
      display: flex;
      gap: 16px;
      overflow-x: scroll;
      scroll-behavior: smooth;
      padding: 0 20px;

      scrollbar-width: none;
  }
  .racepack-carousel::-webkit-scrollbar {
      display: none;
  }

  /* ITEM (FIXED SIZE, NO SHRINK) */
  .rp-item {
      width: 150px;
      height: 115px;

      flex: 0 0 auto;

      display: flex;
      flex-direction: column;
      justify-content: space-between;
      text-align: center;

      cursor: pointer;
      transition: transform 0.25s ease, box-shadow 0.25s ease;

      /* border-radius: 10px; */
  }

  .rp-item:hover {
      transform: translateY(-4px) scale(1.03);
      box-shadow: 0px 6px 16px rgba(0, 0, 0, 0.15);
  }

  .rp-item img {
      width: 100%;
      object-fit: contain;
  }

  .rp-item p {
      font-size: 12px;
      margin: 0;
      line-height: 1.2;
      font-weight: 600;
  }
  
  /* WRAPPER */
  .size-carousel-wrapper {
      position: relative;
      overflow: hidden;
      padding: 0px 25px;
  }

  /* TRACK */
  .size-carousel {
      display: flex;
      gap: 16px;
      overflow-x: scroll;
      scroll-behavior: smooth;
      padding: 0 20px;

      scrollbar-width: none;
  }
  .size-carousel::-webkit-scrollbar {
      display: none;
  }

  /* ITEM (FIXED SIZE, NO SHRINK) */
  .sz-item {
    width: 100%;
      flex: 0 0 auto;

      display: flex;
      flex-direction: column;
      justify-content: space-between;
      text-align: center;

      cursor: pointer;
      transition: transform 0.25s ease, box-shadow 0.25s ease;

      /* border-radius: 10px; */
  }

  .sz-item:hover {
      transform: translateY(-4px) scale(1.03);
      box-shadow: 0px 6px 16px rgba(0, 0, 0, 0.15);
  }

  .sz-item img {
      width: 100%;
      object-fit: contain;
  }

  /* ARROWS */
  .carousel-arrow {
      position: absolute;
      top: 50%;
      transform: translateY(-50%);
      background: transparent;
      border: none;
      cursor: pointer;
      z-index: 10;
  }

  .carousel-arrow.left { left: 0%; }
  .carousel-arrow.right { right: 0%; }

  .carousel-arrow img {
      width: 40px;
      height: 40px;
  }

  .event-schedule {
    max-width: 1100px;
    margin: 0 auto;
    padding: 24px 16px;
    text-align: center;
  }

  .event-schedule h2 {
    font-size: 32px;
    font-weight: 700;
    margin-bottom: 24px;
  }

  /* GRID KIRI KANAN */
  .info-event {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 8px;


    max-width: 480px;   /* ⬅️ kunci di sini */
    margin-left: 10px;     /* ⬅️ center horizontal */
    margin-right: -10px;
  }

  /* CARD */
  .event-detail {
    text-align: left;
    display: flex;
    flex-direction: column;
    gap: 16px;
  }

  /* JUDUL TIAP KOLOM */
  .event-detail h3 {
    text-align: center;
    font-size: 16px;
    font-weight: 600;
    margin-bottom: 8px;
  }

  /* ITEM BARIS */
  .event-item {
    display: grid;
    grid-template-columns: 20px 1fr;
    gap: 12px;
    align-items: start;
  }

  /* ICON */
  .event-item img {
    width: 20px;
    height: 20px;
    object-fit: contain;
  }

  /* TEXT */
  .event-text {
    line-height: 1.4;
  }

  .event-text strong {
    display: block;
    font-size: 12px;
    font-weight: 600;
  }

  .event-text span {
    font-size: 12px;
    color: #555;
  }

  .sederec-section{
    text-align: center;
    padding: 0 4px;
    padding-bottom: 40px;
  }

  .sederec-section h2 {
    font-size: 22px;
    font-weight: 500;
    margin-bottom: 12px;
  }

  /* VIDEO RESPONSIVE */
  .video-wrapper {
    width: 100%;
    max-width: 960px;      ⬅️ opsional, hapus kalau mau full layar
    margin: 0 auto;
    aspect-ratio: 16 / 9;
    position: relative;
    overflow: hidden;
    border-radius: 8px;   /* opsional, biar cakep */
  }

  .video-wrapper iframe {
    width: 100%;
    height: 100%;
    border: 0;
    position: absolute;
    inset: 0;
  }

  
  .sederec-donasi {
    padding-top: 24px;
    width: 100% !important;
    text-align: center;
  }

  .sederec-donasi .logo {
    width: 100px !important;
    /* margin-bottom: 10px; */
  }

  .sederec-donasi .tagline {
    font-size: 24px;
    font-weight: 7  00;
  }

  .sederec-donasi .small {
    opacity: 0.85;
    font-size: 14px;
    font-weight: 600;
    /* margin-top: 6px; */
  }

  .amount {
    font-size: 32px !important;
    font-weight: 600;
    letter-spacing: 0.5px;
    margin: 16px 0;
    color: #090A5D;
  }

  .notes {
    padding: 0 8px;
    font-size: 14px !important;
    opacity: 1;
    line-height: 1.5;
    margin-top: 4px;
    text-align: center;
  }

  .pendaftar-card {
    width: 100%;
    max-width: 420px;
    padding: 24px 20px 28px;
    border-radius: 32px;

    /* GRADIENT UTAMA */
    background: linear-gradient(
      135deg,
      #EB35D9 0%,
      #FFFFFF 50%,
      #BC50E0 100%
    );

    /* DROP SHADOW */
    box-shadow: 0px 4px 4px rgba(0, 0, 0, 0.25);

    display: flex;
    flex-direction: column;
    align-items: center;
    margin: 0 auto;
  }

  /* CARD PUTIH DI ATAS */
  .pendaftar-card-inner {
    width: 100%;
    background: #FFFFFF;
    border-radius: 24px;
    padding: 20px 16px;
    text-align: center;
  }

  /* ANGKA */
  .pendaftar-amount {
    font-size: 56px;
    font-weight: 700;
    color: #2B2B2B;
    line-height: 1;
    margin-bottom: 8px;
  }

  /* SUBTEXT */
  .pendaftar-label {
    font-size: 16px;
    font-weight: 500;
    color: #2B2B2B;
  }

  /* FOOTER TEXT */
  .pendaftar-footer-text {
    margin-top: 20px;
    font-size: 14px;
    font-weight: 500;
    color: #2B2B2B;
    text-align: center;
  }



  @media (max-width: 480px) {
    .hero-visual{
      right: -8%;
    }
    .race-day::before {
      content: "";
      display: block;
      height: 24px; /* spasi tambahan */
    }
    .event-detail {
      justify-content: flex-end;
    }

    .sederec-section h2 {
      font-weight: 500;
      font-size: 18px;
    }

    .sederec-donasi .tagline { 
      font-size: 18px;
    }
    
  }


  /* =========================== */
  /* MOBILE MENU - DISEMBUNYIKAN DI DESKTOP */
  /* =========================== */
  .mobile-menu-overlay,
  .mobile-menu {
    display: none;
  }

  /* =========================== */
  /* RESPONSIVE STYLES - DIHAPUS semua @media karena kita ingin selalu 480px */
  /* =========================== */
  
  /* Hapus semua @media query yang ada karena kita ingin konsisten 480px */
  
  /* Untuk layar yang lebih kecil dari 480px, tetap tampil dengan lebar 480px */
  body {
    min-width: 320px;
    background: #fff;
  }
  
  /* Untuk layar yang lebih besar dari 480px, tambahkan latar belakang di samping */
  @media (min-width: 481px) {
    body {
      background: #f5f5f5;
      display: flex;
      justify-content: center;
      align-items: flex-start;
      min-height: 100vh;
    }
    
    .main-container {
      box-shadow: 0 0 20px rgba(0,0,0,0.1);
      min-height: 100vh;
    }

    .countdown-wrap{
      margin-top: 280px !important; /* Sesuaikan agar tidak tertimpa */
    }

    .hero-visual{
      right: -5%;
      bottom: 3%;
      opacity: 0.9;
    }
    
    .hero-top-logo img{
      height: 140px !important;
    }

    .distance-row {
      left: 40px;
    }
  }

  /* Overlay */
  .rp-modal {
      position: fixed;
      inset: 0;
      z-index: 9999;
      display: none;
      align-items: center;
      justify-content: center;

      background: rgba(0, 0, 0, 0.55);
      backdrop-filter: blur(6px);
      -webkit-backdrop-filter: blur(6px);

      animation: fadeIn 0.25s ease;
  }

  /* Modal Card */
  .rp-modal-content {
      background: linear-gradient(180deg, #ffffff 0%, #f8f8ff 100%);
      width: 90%;
      max-width: 340px;

      padding: 20px 20px 24px;
      border-radius: 20px;
      text-align: center;
      position: relative;

      box-shadow:
        0px 8px 24px rgba(0, 0, 0, 0.18);

      animation: scaleIn 0.3s ease;
  }

  /* Image wrapper */
  .rp-modal-image {
      background: #f3f3ff;
      border-radius: 14px;
      padding: 16px;
      margin-bottom: 14px;
  }

  .rp-modal-image img {
      width: 100%;
      max-height: 220px;
      object-fit: contain;
  }
  
  /* Title */
  #rpModalTitle {
      font-size: 16px;
      font-weight: 700;
      line-height: 1.4;
  }

  /* Close button */
  .rp-close {
      position: absolute;
      top: 10px;
      right: 12px;

      width: 32px;
      height: 32px;
      border-radius: 50%;
      border: none;

      background: rgba(0, 0, 0, 0.06);
      font-size: 22px;
      cursor: pointer;

      display: flex;
      align-items: center;
      justify-content: center;
  }

  /* Animations */
  @keyframes fadeIn {
      from { opacity: 0; }
      to { opacity: 1; }
  }

  @keyframes scaleIn {
      from {
          opacity: 0;
          transform: scale(0.92);
      }
      to {
          opacity: 1;
          transform: scale(1);
      }
  }

  
  /* Overlay */
  .sz-modal {
      position: fixed;
      inset: 0;
      z-index: 9999;
      display: none;
      align-items: center;
      justify-content: center;

      background: rgba(0, 0, 0, 0.55);
      backdrop-filter: blur(6px);
      -webkit-backdrop-filter: blur(6px);

      animation: fadeIn 0.25s ease;
  }

  /* Modal Card */
  .sz-modal-content {
      background: linear-gradient(180deg, #ffffff 0%, #f8f8ff 100%);
      width:95%;
      max-width: 420px;

      padding: 0px;
      border-radius: 20px;
      text-align: center;
      position: relative;

      box-shadow:
        0px 8px 24px rgba(0, 0, 0, 0.18);

      animation: scaleIn 0.3s ease;
  }

  /* Image wrapper */
  .sz-modal-image {
      background: #f3f3ff;
      border-radius: 14px;
      padding: 16px;
  }

  .sz-modal-image img {
      width: 100%;
      max-height: 220px;
      object-fit: contain;
  }

  /* Close button */
  .sz-close {
      position: absolute;
      top: 10px;
      right: 12px;

      width: 32px;
      height: 32px;
      border-radius: 50%;
      border: none;

      background: rgba(0, 0, 0, 0.06);
      font-size: 22px;
      cursor: pointer;

      display: flex;
      align-items: center;
      justify-content: center;
  }

  /* Animations */
  @keyframes fadeIn {
      from { opacity: 0; }
      to { opacity: 1; }
  }

  @keyframes scaleIn {
      from {
          opacity: 0;
          transform: scale(0.92);
      }
      to {
          opacity: 1;
          transform: scale(1);
      }
  }



  .custom-modal {
    display: none; /* hidden by default */
    position: fixed;
    z-index: 9999;
    left: 0;
    top: 0;
    width: 100%;
    height: 100%;
    overflow-y: auto;
    background-color: rgba(0,0,0,0.5);
  }

  .custom-modal-content {
    background-color: #fff;
    margin: 50px auto;
    padding: 20px;
    border-radius: 16px;
    max-width: 480px;
    width: 90%;
    box-sizing: border-box;
  }

  .close-modal {
    float: right;
    font-size: 28px;
    font-weight: bold;
    cursor: pointer;
  }

  .faq-item {
    margin-bottom: 16px;
    border-bottom: 1px solid #ddd;
  }

  .faq-head {
    cursor: pointer;
    font-weight: 600;
    display: flex;
    justify-content: space-between;
  }

  .faq-body {
    display: none;
    margin-top: 8px;
  }

  /* ==========================================================
     LAPISAN TRANSISI → PALESTINE DAY 2026 (REKOR MACRAME)
     Ditambahkan khusus untuk halaman /home-transisi.
     Tidak menyentuh selector di atas supaya tampilan halaman
     tetap sama seperti sebelumnya.
     ========================================================== */

  :root{
    --transisi-1:#1B0B2E;
    --transisi-2:#2E1147;
    --thread-1:#f3a6ff;
    --thread-2:#d88dff;
    --thread-3:#FFB52E;
    --fiber-50:#FBF6EF;
    --fiber-100:#F3E9DC;
    --fiber-200:#E0C9A6;
    --fiber-600:#A87E52;
    --fiber-800:#6B4A2B;
  }

  /* Kunci gulir saat overlay transisi masih tampil */
  body.t-lock{ overflow:hidden; }

  /* ---------- 1. OVERLAY TRANSISI MASUK ---------- */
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
      linear-gradient(160deg,var(--transisi-1) 0%, var(--transisi-2) 52%, #14071F 100%);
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

  /* Benang / serat yang "dirajut" saat overlay muncul */
  .transisi-threads{
    position:absolute;
    inset:0;
    z-index:1;
    opacity:.9;
  }
  .transisi-threads svg{ width:100%; height:100%; display:block; }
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
    fill:var(--thread-3);
    opacity:0;
    animation:knotPop .6s cubic-bezier(.2,.9,.25,1) 1.5s forwards;
  }

  /* Bola cahaya latar */
  .transisi-glow{
    position:absolute;
    z-index:1;
    border-radius:50%;
    filter:blur(64px);
    opacity:.55;
  }
  .transisi-glow.g1{
    width:280px; height:280px;
    background:var(--thread-2);
    top:-80px; left:-90px;
    animation:tFloat 9s ease-in-out infinite;
  }
  .transisi-glow.g2{
    width:250px; height:250px;
    background:var(--thread-3);
    bottom:-70px; right:-80px;
    animation:tFloat 12s ease-in-out infinite reverse;
  }

  /* Isi tengah */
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
    background:linear-gradient(100deg,#FFB52E 0%,#FFE7AB 30%,#d88dff 66%,#f3a6ff 100%);
    background-size:220% 100%;
    -webkit-background-clip:text;
    background-clip:text;
    -webkit-text-fill-color:transparent;
    color:transparent;
    opacity:0;
    animation:
      tScale 1s cubic-bezier(.2,.9,.25,1) .72s forwards,
      tShine 3.6s linear 1.5s infinite;
  }
  .transisi-badge{
    display:inline-flex;
    align-items:center;
    gap:7px;
    margin-top:16px;
    padding:7px 15px;
    border-radius:99px;
    font-size:.64rem;
    font-weight:700;
    letter-spacing:.16em;
    text-transform:uppercase;
    color:#FFE7AB;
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
  /* Bar bergerak terus (indeterminate) karena halaman HANYA
     terbuka saat pengunjung menekan tombol. */
  .transisi-bar span{
    display:block;
    width:40%;
    height:100%;
    border-radius:99px;
    background:linear-gradient(90deg,var(--thread-1),var(--thread-2),var(--thread-3));
    animation:tLoad 1.9s cubic-bezier(.5,0,.5,1) infinite;
  }
  .transisi-note{
    font-size:.64rem;
    letter-spacing:.2em;
    text-transform:uppercase;
    color:rgba(255,255,255,.45);
    opacity:0;
    animation:tRise .8s ease 1.35s forwards;
  }
  /* Satu-satunya jalan masuk: halaman TIDAK akan terbuka
     sebelum tombol ini ditekan. */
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
    letter-spacing:.02em;
    color:#1B0B2E;
    background:linear-gradient(100deg,var(--thread-3),#FFD977);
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

  /* ---------- 2. MASUKNYA HALAMAN SETELAH TRANSISI ---------- */
  .main-container{ opacity:0; }
  body.t-ready .main-container{
    animation:pageIn .9s cubic-bezier(.2,.9,.25,1) forwards;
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
    background:linear-gradient(90deg,var(--thread-2),var(--thread-1),var(--thread-3));
  }

  /* Reveal saat digulir */
  .t-reveal{
    opacity:0;
    transform:translateY(34px) scale(.985);
    transition:opacity .8s cubic-bezier(.2,.9,.25,1), transform .9s cubic-bezier(.2,.9,.25,1);
  }
  .t-reveal.is-in{
    opacity:1;
    transform:none;
  }

  /* ---------- 3. JEMBATAN BABAK (MENUJU 2026) ---------- */
  .babak{
    position:relative;
    padding:48px 22px 42px;
    text-align:center;
    background:linear-gradient(180deg,#fff 0%, var(--fiber-50) 100%);
    border-top:1px solid rgba(147,112,219,.16);
    border-bottom:1px solid rgba(147,112,219,.12);
  }
  .babak-line{
    display:flex;
    align-items:center;
    justify-content:center;
    margin-bottom:18px;
  }
  .babak-line::before,
  .babak-line::after{
    content:"";
    height:1px;
    width:44px;
  }
  .babak-line::before{ background:linear-gradient(90deg,transparent,#d88dff); }
  .babak-line::after{ background:linear-gradient(90deg,#d88dff,transparent); }
  .babak-line span{
    width:9px;
    height:9px;
    margin:0 12px;
    border-radius:50%;
    background:linear-gradient(135deg,var(--thread-2),var(--thread-3));
    box-shadow:0 0 0 5px rgba(216,141,255,.16);
    animation:pulseKnot 2.6s ease-in-out infinite;
  }
  .babak-eyebrow{
    font-size:.6rem;
    font-weight:700;
    letter-spacing:.38em;
    text-transform:uppercase;
    color:#a07ac4;
  }
  .babak-title{
    margin:10px 0 8px;
    font-size:1.6rem;
    font-weight:800;
    letter-spacing:-.01em;
    color:#2b1b3d;
  }
  .babak-title span{
    background:linear-gradient(100deg,var(--fiber-600),var(--thread-2) 48%,var(--thread-3));
    -webkit-background-clip:text;
    background-clip:text;
    -webkit-text-fill-color:transparent;
    color:transparent;
  }
  .babak-sub{
    max-width:330px;
    margin:0 auto;
    font-size:.82rem;
    line-height:1.7;
    color:#6b6472;
  }
  .babak-scroll{
    display:inline-flex;
    align-items:center;
    gap:8px;
    margin-top:18px;
    padding:10px 19px;
    font-size:.75rem;
    font-weight:600;
    color:#5b3f7d;
    text-decoration:none;
    border:1px solid rgba(147,112,219,.3);
    border-radius:99px;
    background:rgba(216,141,255,.08);
    transition:background .25s ease, transform .25s ease;
  }
  .babak-scroll:hover{
    background:rgba(216,141,255,.18);
    transform:translateY(-2px);
  }
  .babak-scroll i{
    font-style:normal;
    animation:bobDown 1.7s ease-in-out infinite;
  }

  /* ---------- 4. SECTION REKOR MACRAME ---------- */
  .macrame{
    position:relative;
    overflow:hidden;
    padding:54px 20px 62px;
    background:
      radial-gradient(90% 55% at 0% 0%, rgba(216,141,255,.16), transparent 62%),
      radial-gradient(85% 55% at 100% 100%, rgba(255,181,46,.18), transparent 62%),
      linear-gradient(180deg,var(--fiber-50) 0%, #fff 46%, var(--fiber-100) 100%);
  }
  .macrame::before{
    content:"";
    position:absolute;
    inset:0;
    background-image:
      linear-gradient(45deg, rgba(168,126,82,.10) 25%, transparent 25%, transparent 75%, rgba(168,126,82,.10) 75%),
      linear-gradient(45deg, rgba(168,126,82,.10) 25%, transparent 25%, transparent 75%, rgba(168,126,82,.10) 75%);
    background-size:26px 26px;
    background-position:0 0, 13px 13px;
    opacity:.55;
    -webkit-mask-image:linear-gradient(180deg,transparent,#000 18%,#000 82%,transparent);
    mask-image:linear-gradient(180deg,transparent,#000 18%,#000 82%,transparent);
  }
  .macrame-inner{ position:relative; z-index:1; }
  .macrame-head{ text-align:center; }
  .macrame-badge{
    display:inline-flex;
    align-items:center;
    gap:7px;
    padding:7px 15px;
    font-size:.63rem;
    font-weight:700;
    letter-spacing:.16em;
    text-transform:uppercase;
    color:#FFE7AB;
    border-radius:99px;
    background:linear-gradient(100deg,var(--transisi-2),#7B35B5);
    box-shadow:0 10px 24px rgba(46,17,71,.26);
  }
  .macrame-title{
    margin:16px 0 10px;
    font-size:1.7rem;
    line-height:1.2;
    font-weight:800;
    letter-spacing:-.015em;
    color:#2b1b3d;
  }
  .macrame-title span{
    display:block;
    background:linear-gradient(100deg,var(--fiber-600),var(--thread-2) 55%,var(--thread-3));
    -webkit-background-clip:text;
    background-clip:text;
    -webkit-text-fill-color:transparent;
    color:transparent;
  }
  .macrame-head p{
    max-width:340px;
    margin:0 auto;
    font-size:.83rem;
    line-height:1.75;
    color:#6b6472;
  }
  .macrame-stats{
    display:grid;
    grid-template-columns:repeat(3,1fr);
    gap:10px;
    margin:26px 0 20px;
  }
  .macrame-stat{
    padding:16px 8px;
    text-align:center;
    border-radius:16px;
    background:rgba(255,255,255,.75);
    border:1px solid rgba(147,112,219,.16);
    box-shadow:0 12px 28px rgba(76,31,122,.07);
    backdrop-filter:blur(10px);
    -webkit-backdrop-filter:blur(10px);
  }
  .macrame-stat .num{
    font-size:.98rem;
    font-weight:800;
    line-height:1.15;
    color:#5b3f7d;
  }
  .macrame-stat .lbl{
    margin-top:6px;
    font-size:.58rem;
    font-weight:600;
    letter-spacing:.1em;
    text-transform:uppercase;
    color:#9a8fa8;
  }
  .macrame-cards{
    display:grid;
    gap:12px;
  }
  .mcard{
    position:relative;
    padding:18px 18px 18px 21px;
    overflow:hidden;
    border-radius:18px;
    background:#fff;
    border:1px solid rgba(147,112,219,.14);
    box-shadow:0 14px 34px rgba(76,31,122,.07);
    transition:transform .35s cubic-bezier(.2,.9,.25,1), box-shadow .35s ease;
  }
  .mcard::before{
    content:"";
    position:absolute;
    left:0;
    top:0;
    bottom:0;
    width:4px;
    background:linear-gradient(180deg,var(--thread-2),var(--thread-3));
  }
  .mcard:hover{
    transform:translateY(-4px);
    box-shadow:0 20px 42px rgba(76,31,122,.14);
  }
  .mcard .ic{
    display:flex;
    align-items:center;
    justify-content:center;
    width:38px;
    height:38px;
    margin-bottom:10px;
    font-size:1.1rem;
    border-radius:12px;
    background:linear-gradient(135deg, rgba(216,141,255,.20), rgba(255,181,46,.24));
  }
  .mcard h3{
    margin:0 0 6px;
    font-size:.94rem;
    font-weight:700;
    color:#2b1b3d;
  }
  .mcard p{
    margin:0;
    font-size:.79rem;
    line-height:1.7;
    color:#6b6472;
  }
  .macrame-flow{
    margin-top:24px;
    padding:20px 18px;
    border-radius:20px;
    color:#fff;
    background:linear-gradient(150deg,var(--transisi-2) 0%, #4A1D6B 58%, var(--transisi-1) 100%);
    box-shadow:0 20px 44px rgba(46,17,71,.3);
  }
  .macrame-flow h3{
    margin:0 0 10px;
    font-size:.72rem;
    font-weight:600;
    letter-spacing:.24em;
    text-transform:uppercase;
    color:rgba(255,255,255,.6);
  }
  .flow-item{
    display:flex;
    align-items:flex-start;
    gap:12px;
    padding:10px 0;
  }
  .flow-item + .flow-item{
    border-top:1px dashed rgba(255,255,255,.12);
  }
  .flow-step{
    flex:0 0 26px;
    height:26px;
    display:flex;
    align-items:center;
    justify-content:center;
    font-size:.7rem;
    font-weight:700;
    color:var(--thread-3);
    border-radius:50%;
    background:rgba(255,255,255,.1);
    border:1px solid rgba(255,255,255,.22);
  }
  .flow-text strong{
    display:block;
    font-size:.82rem;
    font-weight:600;
  }
  .flow-text span{
    font-size:.72rem;
    line-height:1.6;
    color:rgba(255,255,255,.62);
  }
  .macrame-cta{
    display:flex;
    align-items:center;
    justify-content:center;
    gap:9px;
    margin:22px auto 0;
    padding:16px 22px;
    font-size:.85rem;
    font-weight:700;
    color:#fff;
    text-decoration:none;
    border-radius:99px;
    background:linear-gradient(100deg,#7B35B5,#C061E8 46%,var(--thread-3));
    background-size:200% 100%;
    box-shadow:0 16px 34px rgba(123,53,181,.32);
    transition:transform .3s cubic-bezier(.2,.9,.25,1), box-shadow .3s ease, background-position .6s ease;
  }
  .macrame-cta:hover{
    transform:translateY(-3px);
    background-position:100% 0;
    box-shadow:0 22px 44px rgba(123,53,181,.42);
  }
  .macrame-cta .arr{ transition:transform .3s ease; }
  .macrame-cta:hover .arr{ transform:translateX(4px); }
  .macrame-note{
    margin:14px 0 0;
    font-size:.67rem;
    font-style:italic;
    text-align:center;
    color:#9a8fa8;
  }

  /* ---------- 5. BAGIAN REKOR MACRAME (lanjutan halaman) ---------- */
  /* Tidak ada pemilih tab / dock. Kedua bagian tampil berurutan
     dalam satu halaman: Step Palestine lalu Rekor Macrame. */

  .mx-hero{
    position:relative;
    overflow:hidden;
    padding:38px 22px 46px;
    text-align:center;
    color:#fff;
    background:
      radial-gradient(110% 70% at 8% 0%, rgba(216,141,255,.34), transparent 62%),
      radial-gradient(100% 70% at 95% 100%, rgba(255,181,46,.22), transparent 62%),
      linear-gradient(165deg,var(--transisi-1) 0%, var(--transisi-2) 58%, #150821 100%);
  }
  .mx-hero::after{
    content:"";
    position:absolute;
    inset:0;
    pointer-events:none;
    background:radial-gradient(70% 55% at 50% 45%, transparent 25%, rgba(8,2,14,.5) 100%);
  }
  .mx-hero > *:not(.mx-threads){
    position:relative;
    z-index:2;
  }
  .mx-threads{
    position:absolute;
    inset:0;
    z-index:1;
    opacity:.55;
  }
  .mx-threads svg{ display:block; width:100%; height:100%; }
  .mx-threads .thread{
    fill:none;
    stroke:url(#thGrad2);
    stroke-width:2;
    stroke-linecap:round;
    stroke-dasharray:1400;
    stroke-dashoffset:1400;
    animation:threadDraw 3s cubic-bezier(.65,0,.35,1) forwards;
  }
  .mx-badge{
    display:inline-flex;
    align-items:center;
    gap:7px;
    padding:7px 15px;
    font-size:.62rem;
    font-weight:700;
    letter-spacing:.16em;
    text-transform:uppercase;
    color:#FFE7AB;
    border-radius:99px;
    background:rgba(255,181,46,.13);
    border:1px solid rgba(255,181,46,.34);
  }
  .mx-hero h1{
    margin:16px 0 12px;
    font-size:1.85rem;
    font-weight:800;
    line-height:1.18;
    letter-spacing:-.02em;
  }
  .mx-hero h1 span{
    display:block;
    background:linear-gradient(100deg,var(--thread-3),#FFE7AB 42%,var(--thread-2));
    -webkit-background-clip:text;
    background-clip:text;
    -webkit-text-fill-color:transparent;
    color:transparent;
  }
  .mx-hero p{
    max-width:330px;
    margin:0 auto;
    font-size:.83rem;
    line-height:1.75;
    color:rgba(255,255,255,.76);
  }
  .mx-actions{
    display:grid;
    gap:10px;
    margin-top:22px;
  }
  .mx-btn{
    display:flex;
    align-items:center;
    justify-content:center;
    gap:8px;
    padding:14px 20px;
    font-size:.82rem;
    font-weight:700;
    text-decoration:none;
    color:#2b1b3d;
    border-radius:99px;
    background:linear-gradient(100deg,var(--thread-3),#FFD977);
    box-shadow:0 14px 30px rgba(255,181,46,.24);
    transition:transform .3s cubic-bezier(.2,.9,.25,1), box-shadow .3s ease;
  }
  .mx-btn:hover{
    transform:translateY(-3px);
    box-shadow:0 20px 38px rgba(255,181,46,.3);
  }
  .mx-btn.ghost{
    color:#fff;
    background:rgba(255,255,255,.08);
    border:1px solid rgba(255,255,255,.22);
    box-shadow:none;
  }

  /* ---------- 6. KEYFRAMES ---------- */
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
  @keyframes tLoad{
    from{ transform:translateX(-110%); }
    to{ transform:translateX(260%); }
  }
  @keyframes skipIn{ to{ opacity:1; } }
  @keyframes skipPulse{
    50%{ box-shadow:0 16px 34px rgba(255,181,46,.3), 0 0 0 10px rgba(255,181,46,.09); }
  }
  @keyframes tFloat{
    0%,100%{ transform:translate(0,0) scale(1); }
    50%{ transform:translate(18px,-22px) scale(1.08); }
  }
  @keyframes pulseKnot{
    50%{
      box-shadow:0 0 0 11px rgba(216,141,255,.05);
      transform:scale(1.08);
    }
  }
  @keyframes bobDown{
    50%{ transform:translateY(4px); }
  }
  @keyframes pageIn{
    from{ opacity:0; }
    to{ opacity:1; }
  }

  /* Aksesibilitas: matikan semua gerak bila diminta sistem */
  @media (prefers-reduced-motion: reduce){
    .transisi *,
    .transisi-threads .thread,
    .transisi-threads .knot{
      animation:none !important;
      opacity:1 !important;
      transform:none !important;
      stroke-dashoffset:0 !important;
    }
    .t-reveal{
      opacity:1 !important;
      transform:none !important;
      transition:none !important;
    }
    .main-container{ opacity:1 !important; animation:none !important; }
  }

</style>
</head>
<body class="t-lock">

<noscript><style>#transisi{display:none !important} body{overflow:auto !important} .main-container{opacity:1 !important}</style></noscript>

<!-- ========================================================
     OVERLAY TRANSISI MENUJU PALESTINE DAY 2026
     Ditampilkan paling awal, lalu terangkat ke atas.
     Tombol "Lewati" / tombol Esc untuk langsung masuk.
     ======================================================== -->
<div class="transisi" id="transisi" role="dialog" aria-label="Transisi menuju Palestine Day 2026">

  <div class="transisi-glow g1" aria-hidden="true"></div>
  <div class="transisi-glow g2" aria-hidden="true"></div>

  <!-- Serat / benang yang sedang dirajut -->
  <div class="transisi-threads" aria-hidden="true">
    <svg viewBox="0 0 480 800" preserveAspectRatio="xMidYMid slice">
      <defs>
        <linearGradient id="thGrad" x1="0" y1="0" x2="1" y2="1">
          <stop offset="0%"   stop-color="#f3a6ff"/>
          <stop offset="55%"  stop-color="#d88dff"/>
          <stop offset="100%" stop-color="#FFB52E"/>
        </linearGradient>
      </defs>

      <path class="thread t1" d="M-40 150 C 80 30, 180 250, 300 130 S 460 40, 520 110"/>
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
      <span class="t-year">2026</span>
    </h1>

    <div class="transisi-badge">&#127942; Pemecahan Rekor MURI</div>

    <p class="transisi-sub">
      Merajut simpul harapan &mdash; tahun ini kita bersama-sama
      menorehkan rekor macrame bernuansa Palestina.
    </p>

    <div class="transisi-bar"><span></span></div>
    <div class="transisi-note">Halaman belum dibuka</div>

    <!-- Satu-satunya cara masuk. Tidak ada penutupan otomatis. -->
    <button type="button" class="transisi-skip" id="transisiSkip">
      <span class="ic" aria-hidden="true">&#129526;</span>
      Lewati &amp; Masuk Halaman
      <span aria-hidden="true">&#8594;</span>
    </button>
  </div>
</div>

<!-- Progress bar gulir -->
<div class="t-progress" aria-hidden="true"><span></span></div>

<!-- ============================================================
     SATU HALAMAN, DUA BAGIAN:
     1) Step Palestine (Fun Run & Fun Walk) — isinya sama seperti
        halaman utama, tidak diubah.
     2) Rekor Macrame (Palestine Day 2026) — menyambung di bawahnya.
     ============================================================ -->

<!-- Container utama dengan max-width 480px -->
<div class="main-container">

<header>
    <div class="logo">
        <a href="{{ url('/') }}">
            <img src="{{ asset('assets/images/pl/icon.png') }}" alt="logo">
        </a>
    </div>

    <div class="menu-wrapper">
      <button class="btn-daftar toggle-menu">☰</button>
      <div class="dropdown-menu">
        <a href="{{ route('pendaftaran.form') }}">Daftar Sekarang</a>
        <a href="{{ route('pendaftaran.histori') }}">Histori Pendaftaran</a>
        <a id="openFaqModal" class="btn" >FAQ</a>
      </div>
    </div>

    <button class="mobile-menu-btn">☰</button>
</header>

<!-- Mobile Menu - HANYA AKTIF DI MOBILE -->
<div class="mobile-menu-overlay"></div>
<div class="mobile-menu">
  <button class="close-menu">×</button>
  <div class="mobile-dropdown">
    <a href="{{ route('pendaftaran.form') }}">Daftar Sekarang</a>
    <a href="{{ route('pendaftaran.histori') }}">Histori Pendaftaran</a>
  </div>
</div>

<section class="hero" id="step">
  <!-- decorative person on left -->
  <div class="hero-visual" aria-hidden="true">
    <img src="public/assets/images/pl/orang-new-new.png" alt="orang">
  </div>
  
  <img src="/assets/images/pl/wave-2.png" class="hero-wave" alt="Wave Divider">

  <div class="hero-inner">
    <div class="hero-top-logo">
      <img src="public/assets/images/pl/logo_step.png" alt="palestine day icon">
    </div>


    <div class="distance-row">
        <div class="distance-item">
          <div class="big">5K</div>
          <div class="small">Fun Run</div>
        </div>

        <div class="distance-item">
          <div class="big">3K</div>
          <div class="small">Fun Walk</div>
        </div>
    </div>

    <div class="countdown-wrap" role="region" aria-label="Countdown">
      @php
          // Tentukan waktu berakhir pendaftaran
          $endDate = '2026-02-05 21:01:00'; // Ganti dengan tanggal sebenarnya
          $now = now();
          $isRegistrationClosed = $now->gt(\Carbon\Carbon::parse($endDate));
      @endphp

      @if($isRegistrationClosed)
          <!-- Tampilan ketika pendaftaran ditutup -->
          <div class="countdown-title text-danger mb-2" style="text-shadow: 0 0 2px rgba(255, 255, 255, 0.8), 0 0 4px rgba(255, 255, 255, 0.6), 0 0 6px rgba(255, 255, 255, 0.4);">
            <i class="ri-close-circle-line"></i> Pendaftaran Ditutup
          </div>
          <div class="text-muted small">
              Masa pendaftaran telah berakhir
          </div>
      @else
          <!-- Tampilan countdown masih berjalan -->
          <div class="countdown-title">Pendaftaran Dibuka Hingga</div>
          <div class="countdown-timer" data-end-date="{{ $endDate }}">
              <div class="time-item">
                  <div class="time-val" id="days">00</div>
                  <div class="time-label">Hari</div>
              </div>
              <div class="time-item">
                  <div class="time-val" id="hours">00</div>
                  <div class="time-label">Jam</div>
              </div>
              <div class="time-item">
                  <div class="time-val" id="minutes">00</div>
                  <div class="time-label">Menit</div>
              </div>
              <div class="time-item">
                  <div class="time-val" id="seconds">00</div>
                  <div class="time-label">Detik</div>
              </div>
          </div>
          <!-- Teks keterangan tambahan -->
          <div class="countdown-note" style="font-size: 0.8rem; color: #666; margin-top: 8px; font-style: italic;
          text-shadow: 0 0 2px rgba(255, 255, 255, 0.8), 0 0 4px rgba(255, 255, 255, 0.6), 0 0 6px rgba(255, 255, 255, 0.4);">
              *Selain Wilayah Sekolah Rabbani Bandung & Cimahi
          </div>
      @endif
  </div>

    <div class="hero-date">Sabtu, 14 Februari 2026</div>
  </div>
</section>

<main>
  <!-- Banner Dekade -->
  <section class="banner-dekade">
    <img src="public/assets/images/pl/banner_dekade.png" alt="Banner" class="banner-dekade-img">
  </section>

  <div class="banner-model">
      <div class="banner-model-row">
          <!-- Left Image -->
          <div class="banner-model-image">
              <img src="public/assets/images/pl/banner_model.png" alt="Banner Model">
          </div>

          <!-- Right Content -->
          <div class="banner-model-content">
              <div class="banner-model-header">
                  10 Tahun
              </div>

              <div class="banner-model-text">
                  <p>
                      <strong>10 Tahun Berdiri.</strong> Tak Henti Peduli. Kami
                      memanggil para pejuang kemanusiaan untuk turun ke jalan.
                      <strong>Berlari bersama Sekolah Rabbani</strong>, suarakan
                      <strong>kemerdekaan Palestina</strong> dengan setiap deru
                      <strong>langkahmu!</strong>
                  </p>
              </div>
          </div>
      </div>
  </div>

  <div class="meta">
    <!-- Lokasi -->
    <div class="meta-item">
      <img src="/assets/images/pl/ic_location.png" alt="">
      <div class="text-wrap">
        <div class="title">Lokasi</div>
        <div class="value">
          Bandung, Purwakarta, Sumedang, Subang, Depok, Jakarta, Cimahi
        </div>
      </div>
    </div>

    <!-- Jadwal -->
    <div class="meta-item">
      <img src="/assets/images/pl/ic_calendar.png" alt="">
      <div class="text-wrap">
        <div class="title">Jadwal</div>
        <div class="value">14 Februari 2026.</div>
      </div>
    </div>
  </div>

  <!-- ========================================================
       JEMBATAN BABAK: Step Palestine -> Rekor Macrame
       Penghubung dua bagian dalam satu halaman yang sama.
       ======================================================== -->
  <section class="babak">
    <div class="babak-line" aria-hidden="true"><span></span></div>
    <div class="babak-eyebrow">Babak Selanjutnya</div>
    <h2 class="babak-title">Palestine Day <span>2026</span></h2>
    <p class="babak-sub">
      Dari deru langkah menuju helai simpul. Tahun ini seluruh keluarga besar
      Sekolah Rabbani bergerak bersama untuk satu rekor: macrame bernuansa Palestina.
    </p>
    <a class="babak-scroll" href="#macrame">
      Gulir ke Rekor Macrame <i aria-hidden="true">&#8595;</i>
    </a>
  </section>

  <section class="register-section">
      <h1>Register</h1>

      <div class="register-rp-card">
        <h2 class="rp-title">Register + Racepack</h2>

        <p class="rp-desc">
            Exclusive Running Jersey, Tote Bag, Digital prayer beads, Key chain,
            Tears of Al-Quds, Wristband, Rabbani School Sticker, Refreshment
        </p>

        <div class="rp-price" onclick="window.location.href='{{ route('pendaftaran.form') }}'">
            185 K
        </div>
      </div>

      <div class="register-only-card">
        <h2 class="only-title">Register Only</h2>

        <p class="only-desc">
          Tears of Al-Quds, Wristband,  Rabbani School Sticker, Refreshment
        </p>

        <div class="only-price" onclick="window.location.href='{{ route('pendaftaran.form') }}'">
            60 K
        </div>
      </div>

      <div class="racepack-podium">
          <div class="racepack-podium-visual">
              <img src="public/assets/images/pl/racepack_podium_new.png" alt="podium">
          </div>

          <img src="public/assets/images/pl/wave-register.png" class="wave-register" alt="Wave Register">
      </div>

      <div class="size-carousel-wrapper">
        <button class="carousel-arrow left" id="szPrev">
          <img src="public/assets/images/pl/arrow_left.png" alt="Prev">
        </button>
        
        <div class="size-carousel" id="szCarousel">
          <div class="sz-item" data-title="Size Chart Dewasa">
            <img src="public/assets/images/pl/pld2026_size_chart_dewasa.png">
          </div>
          <div class="sz-item" data-title="Size Chart Kids">
            <img src="public/assets/images/pl/pld2026_size_chart_kids.png">
          </div>
        </div>

        <button class="carousel-arrow right" id="szNext">
          <img src="public/assets/images/pl/arrow_right.png" alt="Next">
        </button>
      </div>
      
      <!-- RACEPACK CAROUSEL -->
      <div class="racepack-carousel-wrapper">

        <button class="carousel-arrow left" id="rpPrev">
            <img src="public/assets/images/pl/arrow_left.png" alt="Prev">
        </button>

        <div class="racepack-carousel" id="rpCarousel">
            <div class="rp-item" data-title="Exclusive Running Jersey">
                <img src="public/assets/images/pl/rp_item_5.png">
                <p>Exclusive Running Jersey</p>
            </div>

            <div class="rp-item" data-title="Tears of Al-Quds">
                <img src="public/assets/images/pl/rp_item_1.png">
                <p>Tears of Al-Quds</p>
            </div>

            <div class="rp-item" data-title="Digital Prayer Beads">
                <img src="public/assets/images/pl/rp_item_2.png">
                <p>Digital prayer beads</p>
            </div>

            <div class="rp-item" data-title="Rabbani School Sticker">
                <img src="public/assets/images/pl/rp_item_3.png">
                <p>Rabbani School Sticker</p>
            </div>

            <div class="rp-item" data-title="Totebag">
                <img src="public/assets/images/pl/rp_item_4.png">
                <p>Totebag</p>
            </div>

            <div class="rp-item" data-title="Keychain">
                <img src="public/assets/images/pl/rp_item_6.png">
                <p>Keychain</p>
            </div>

            <div class="rp-item" data-title="Wristband">
                <img src="public/assets/images/pl/rp_item_7.png">
                <p>Wristband</p>
            </div>
        </div>

        <button class="carousel-arrow right" id="rpNext">
            <img src="public/assets/images/pl/arrow_right.png" alt="Next">
        </button>
    </div>

    <div class="event-schedule">
      <h2>Event Schedule</h2>

      <div class="info-event">
        <!-- RPC -->
        <div class="event-detail">
          <h3>Racepack Collection (RPC)</h3>

          
          <div class="event-item">
            <img src="/assets/images/pl/ic_calendar.png" alt="Calendar">
            <div class="event-text">
              <strong>11–12 Februari 2026</strong>
              <span>09.00–15.00 WIB</span>
            </div>
          </div>

          <div class="event-item">
            <img src="/assets/images/pl/ic_location.png" alt="Location">
            <div class="event-text">
              <strong>Sekolah Rabbani</strong>
              <span>Disesuaikan Sesuai Cabang.</span>
            </div>
          </div>
        </div>

        <!-- Race Day -->
        <div class="event-detail">
          <h3 class="race-day">Race Day</h3>
            
          <div class="event-item">
            <img src="/assets/images/pl/ic_calendar.png" alt="Calendar">
            <div class="event-text">
              <strong>14 Februari 2026</strong>
              <span>05.00–11.00 WIB</span>
            </div>
          </div>

          <div class="event-item">
            <img src="/assets/images/pl/ic_location.png" alt="Location">
            <div class="event-text">
              <strong>Sekolah Rabbani</strong>
              <span>Disesuaikan Sesuai Cabang.</span>
            </div>
          </div>
        </div>
      </div>
    </div>
  </section>

  <section class="sederec-section">
      <h2>Ini Kami, Nyata! Bukan Hanya Kata!</h2>

      <div class="video-wrapper">
        <iframe
          src="https://www.youtube.com/embed/vo4T9QYG6Hg"
          title="YouTube video"
          frameborder="0"
          allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture"
          allowfullscreen>
        </iframe>
      </div>

      <div class="sederec-donasi">
        <img class="logo" src="public/assets/images/pl/logo_sederec.png" alt="logo sedekah recehan">
        <div class="tagline">Setiap Langkah Adalah Harapan</div>
        <div class="small">Donasi Terkumpul:</div>

        <div class="amount">Rp {{ number_format($donasiTerkumpul, 0, ',', '.') }}</div>

        <p class="notes">
          <strong>
            Terimakasih telah berlari & berbagi bersama<br>Palestine Day 2026!
          </strong>
          <br>
          <br>
          akan disalurkan untuk membantu Palestina<br>melalui Klik Sedekah Recehan
        </p>
      </div>

      <div class="pendaftar-card">
        <div class="pendaftar-card-inner">
          <div class="pendaftar-amount" data-target="{{$pendaftar}}">0</div>
          <!-- <div class="pendaftar-label">Mujahid</div> -->
        </div>

        <div class="pendaftar-footer-text">
          Pendaftar Per hari ini
        </div>
      </div>

  </section>
  
  <!-- ============================================================
       BAGIAN REKOR MACRAME — Palestine Day 2026
       Menyambung langsung setelah rangkaian Step Palestine,
       dalam satu halaman yang sama (tanpa pilih-pilih tab).
       TODO: angka, tanggal, dan detail teknis menunggu konfirmasi panitia.
       ============================================================ -->
  <section class="mx-hero" id="macrame">
    <div class="mx-threads" aria-hidden="true">
      <svg viewBox="0 0 480 620" preserveAspectRatio="xMidYMid slice">
        <defs>
          <linearGradient id="thGrad2" x1="0" y1="0" x2="1" y2="1">
            <stop offset="0%"   stop-color="#f3a6ff"/>
            <stop offset="55%"  stop-color="#d88dff"/>
            <stop offset="100%" stop-color="#FFB52E"/>
          </linearGradient>
        </defs>
        <path class="thread" d="M-40 90 C 90 10, 190 210, 310 90 S 470 20, 520 80"/>
        <path class="thread" d="M-40 380 C 110 290, 220 520, 350 390 S 470 320, 520 370"/>
        <path class="thread" d="M-40 570 C 110 500, 220 640, 360 570 S 470 520, 520 560"/>
      </svg>
    </div>

    <span class="mx-badge">&#127942; Rekor MURI</span>

    <h1>
      Rekor Macrame
      <span>Bernuansa Palestina</span>
    </h1>

    <p>
      Babak baru Palestine Day: dari berlari bersama menuju merajut bersama.
      Ribuan tangan menyimpul benang dalam satu waktu &mdash; dan setiap simpul
      menjadi pesan dukungan untuk Palestina.
    </p>

    <div class="mx-actions">
      <a class="mx-btn" href="#step">&#8593; Lihat Step Palestine</a>
      <a class="mx-btn ghost" href="{{ route('pld2026.index') }}">
        Halaman Palestine Day 2026 <span aria-hidden="true">&#8594;</span>
      </a>
    </div>
  </section>

  <section class="macrame">
    <div class="macrame-inner">

      <div class="macrame-head">
        <span class="macrame-badge">&#129526; Kit Macrame 2026</span>
        <h2 class="macrame-title">
          Merajut Macrame
          <span>Bernuansa Palestina</span>
        </h2>
        <p>
          Satu gerakan, ribuan simpul. Palestine Day 2026 mengajak siswa, guru,
          orangtua, dan masyarakat umum merajut macrame secara serentak sebagai
          wujud dukungan untuk Palestina &mdash; sekaligus menorehkan rekor MURI.
        </p>
      </div>

      <div class="macrame-stats">
        <div class="macrame-stat">
          <div class="num">Serentak</div>
          <div class="lbl">Seluruh Rabbani</div>
        </div>
        <div class="macrame-stat">
          <div class="num">1 Hari</div>
          <div class="lbl">Pelaksanaan</div>
        </div>
        <div class="macrame-stat">
          <div class="num">MURI</div>
          <div class="lbl">Target Rekor</div>
        </div>
      </div>

      <div class="macrame-cards">
        <div class="mcard">
          <div class="ic" aria-hidden="true">&#129526;</div>
          <h3>Apa Itu Macrame?</h3>
          <p>
            Seni menyimpul benang menjadi karya dekoratif. Tanpa mesin, cukup
            tangan dan ketelatenan &mdash; mudah dipelajari siapa saja, dari anak
            hingga dewasa.
          </p>
        </div>

        <div class="mcard">
          <div class="ic" aria-hidden="true">&#127477;&#127480;</div>
          <h3>Nuansa Palestina</h3>
          <p>
            Motif dan warna karya mengangkat simbol perjuangan Palestina,
            sehingga setiap simpul menjadi pesan dukungan yang terlihat nyata.
          </p>
        </div>

        <div class="mcard">
          <div class="ic" aria-hidden="true">&#127942;</div>
          <h3>Pemecahan Rekor MURI</h3>
          <p>
            Karya peserta dihitung dan diverifikasi langsung pada hari
            pelaksanaan, lalu diajukan sebagai rekor nasional.
          </p>
        </div>
      </div>

      <div class="macrame-flow">
        <h3>Alur Partisipasi</h3>

        <div class="flow-item">
          <div class="flow-step">1</div>
          <div class="flow-text">
            <strong>Daftar</strong>
            <span>Individu maupun komunitas mendaftar melalui halaman pendaftaran.</span>
          </div>
        </div>

        <div class="flow-item">
          <div class="flow-step">2</div>
          <div class="flow-text">
            <strong>Siapkan Benang</strong>
            <span>Alat dan bahan disiapkan masing-masing peserta sesuai panduan.</span>
          </div>
        </div>

        <div class="flow-item">
          <div class="flow-step">3</div>
          <div class="flow-text">
            <strong>Merajut Serentak</strong>
            <span>Merajut bersama pada hari-H dan dicatat sebagai bagian dari rekor.</span>
          </div>
        </div>
      </div>

      <a class="macrame-cta" href="{{ route('pld2026.index') }}">
        Masuk ke Halaman Palestine Day 2026 <span class="arr" aria-hidden="true">&#8594;</span>
      </a>

      <p class="macrame-note">
        Tanggal, lokasi, dan target rekor menunggu konfirmasi panitia.
      </p>

    </div>
  </section>

  <section class="hero-gabung">
    <img src="public/assets/images/pl/logo_step.png" alt="Logo Palestine Day" class="hero-gabung-logo">

    <p class="hero-gabung-tagline">"Mari bergabung di acara Palestine Day, One Step A Million Hopes"</p>

    <h2 class="hero-gabung-title">OPEN REGISTRATION</h2>

    <a href="{{ route('pendaftaran.form') }}" class="hero-gabung-btn">REGISTER NOW</a>

    <p class="hero-gabung-info">Info lebih lengkap di <a style="color:#fff; text-decoration:none; font-style:normal;" href="https://instagram.com/sekolahrabbani"><strong>@sekolahrabbani</strong></a></p>
  </section>
</main>

<footer class="footer-gabung">
    <div class="footer-content">
        <div class="footer-left">
            <img src="public/assets/images/pl/logo_all.png" alt="logo" class="footer-logo">
        </div>

        <div class="footer-right">
            <h4>Alamat</h4>
            <p>
                Jln. AH, Nasution No. 285 Pasangrahan Kec. <br>
                Ujung Berung, Kota Bandung, Jawa Barat
            </p>
            <h4>
                <a href="https://wa.me/6285117795472" target="_blank" class="contact-link">
                    Kontak : 0851-1779-5472
                </a>
            </h4>
        </div>
    </div>

    <!-- <div class="footer-bottom">
        © 2026 PalestineDay. All rights reserved.
    </div> -->
</footer>

</div> <!-- Penutup .main-container -->

<div id="rpModal" class="rp-modal">
  <div class="rp-modal-content">
    <button class="rp-close" aria-label="Close modal">&times;</button>

    <div class="rp-modal-image">
      <img id="rpModalImg" src="" alt="">
    </div>

    <h4 id="rpModalTitle"></h4>
  </div>
</div>

<div id="szModal" class="sz-modal">
  <div class="sz-modal-content">
    <button class="sz-close" aria-label="Close modal">&times;</button>

    <div class="sz-modal-image">
      <img id="szModalImg" src="" alt="">
    </div>

  </div>
</div>



<div id="faqModal" class="custom-modal">
  <div class="custom-modal-content">
    <span class="close-modal">&times;</span>
    <h2>FAQ Palestine Day 2026</h2>
    
    <div class="faq">
      <div class="faq-item">
        <div class="faq-head">Apakah peserta Fun Run dan Fun Walk Palestine Day 2026 hanya dari Sekolah Rabbani? <span class="plus">+</span></div>
        <div class="faq-body">Peserta Fun Run dan Fun Walk Palestine Day 2026 bukan hanya berasal dari Sekolah Rabbani tapi untuk komunitas lari dan masyarakat umum juga bisa ikut bergabung.</div>
      </div>

      <div class="faq-item">
        <div class="faq-head">Dimana saja dilaksanakan Fun Run dan Fun Walk Palestine Day 2026? <span class="plus">+</span></div>
        <div class="faq-body">Fun Run dan Fun Walk Palestine Day 2026 dilaksanakan di Seluruh Sekolah Rabbani yang tersebar di wilayah Jawa Barat dan DKI Jakarta yaitu di Bandung, Cimahi, Purwakarta, Sumedang, Subang, Depok dan Jakarta.</div>
      </div>

      <div class="faq-item">
        <div class="faq-head">Apakah semua sekolah Rabbani mengadakan Fun Walk dan Fun Run? <span class="plus">+</span></div>
        <div class="faq-body">Kategori Fun Walk dan Fun Run yang diadakan disesuaikan dengan wilayah Sekolah Rabbani masing-masing. Untuk mengetahui kategori yang diadakan silahkan cek akun resmi Instagram Sekolah Rabbani sesuai wilayahnya.</div>
      </div>

      <div class="faq-item">
        <div class="faq-head">Kapan batas waktu pendaftaran berakhir? <span class="plus">+</span></div>
        <div class="faq-body">Pendaftaran Fun Run dan Fun Walk di Puncak Acara Palestine Day 2026 Sekolah Rabbani paling lambat 30 Januari 2026.</div>
      </div>

      <div class="faq-item">
        <div class="faq-head">Dimana mengambil Race pack? <span class="plus">+</span></div>
        <div class="faq-body">Pengambilan Race Pack dilaksanakan di Sekolah Rabbani sesuai Kota/Sekolah Rabbani yang dipilih saat pendaftaran.</div>
      </div>

      <div class="faq-item">
        <div class="faq-head">Apa saja persyaratan saat RPC? <span class="plus">+</span></div>
        <div class="faq-body">Saat RPC diwajibkan membawa bukti peserta Fun Run atau Fun Walk berupa barcode yang dikirimkan ke nomor telepon setelah pembayaran dilakukan.</div>
      </div>

      <div class="faq-item">
        <div class="faq-head">Apakah ada potongan biaya pendaftaran untuk internal Sekolah Rabbani? <span class="plus">+</span></div>
        <div class="faq-body">Khusus Internal Sekolah Rabbani mendapat voucher potongan sebesar Rp 25.000.</div>
      </div>

      <div class="faq-item">
        <div class="faq-head">Bagaimana cara mengklaim voucher pendaftaran? Nomor telepon sudah dimasukkan tapi voucher tidak muncul? <span class="plus">+</span></div>
        <div class="faq-body">Untuk mengklaim voucher potongan pendaftaran khusus internal Sekolah Rabbani, masukkan No. Handphone orangtua siswa pada kolom "Kode Voucher/No. Handphone Orangtua" saat pendaftaran. Apabila sudah menginput nomor namun voucher tidak muncul, silakan hubungi TU/Admin sekolah untuk update data nomor orangtua.</div>
      </div>

      <div class="faq-item">
        <div class="faq-head">Berapa persen dari biaya pendaftaran yang didonasikan? <span class="plus">+</span></div>
        <div class="faq-body">Donasi untuk Palestine Day terpisah dari Biaya Pendaftaran. Donasi diisi sesuai kemampuan dan akan menambah total pembayaran. Kami juga membuka kesempatan kontribusi untuk operasional kegiatan Palestine Day 2026.</div>
      </div>

      <div class="faq-item">
        <div class="faq-head">Donasi Palestine Day 2026 disalurkan untuk apa saja? <span class="plus">+</span></div>
        <div class="faq-body">
          Donasi Palestine Day 2026 disalurkan untuk:
          <br>1. Bantuan pangan dan pendidikan untuk Palestina.
          <br>2. Beasiswa untuk anak guru/karyawan, yatim, dhuafa, prestasi.
        </div>
      </div>
    </div>
  </div>
</div>

<script>
  const modal = document.getElementById('rpModal');
  const modalImg = document.getElementById('rpModalImg');
  const modalTitle = document.getElementById('rpModalTitle');
  const closeBtn = document.querySelector('.rp-close');

  document.querySelectorAll('.rp-item').forEach(item => {
    item.addEventListener('click', () => {
      const img = item.querySelector('img');
      modalImg.src = img.src;
      modalTitle.textContent = item.dataset.title;
      modal.style.display = 'flex';
    });
  });

  closeBtn.onclick = () => modal.style.display = 'none';
  modal.onclick = e => {
    if (e.target === modal) modal.style.display = 'none';
  };
</script>

<script>
  const szModal = document.getElementById('szModal');
  const szModalImg = document.getElementById('szModalImg');
  const szCloseBtn = document.querySelector('.sz-close');

  document.querySelectorAll('.sz-item').forEach(item => {
    item.addEventListener('click', () => {
      const img = item.querySelector('img');
      szModalImg.src = img.src;
      szModal.style.display = 'flex';
    });
  });

  szCloseBtn.onclick = () => szModal.style.display = 'none';
  szModal.onclick = e => {
    if (e.target === szModal) szModal.style.display = 'none';
  };
</script>


<script>
  // Fungsi untuk animasi count-up
  function animateCount(el, duration = 2000) {
    const target = parseInt(el.getAttribute('data-target'), 10);
    let start = 0;
    const startTime = performance.now();

    function update(currentTime) {
      const elapsed = currentTime - startTime;
      const progress = Math.min(elapsed / duration, 1);
      el.textContent = Math.floor(progress * target) + "+";;
      if (progress < 1) {
        requestAnimationFrame(update);
      } else {
        el.textContent = target + "+"; // pastikan mencapai angka akhir
      }
    }

    requestAnimationFrame(update);
  }

  // Intersection Observer untuk trigger animasi hanya ketika terlihat
  const observer = new IntersectionObserver((entries, observer) => {
    entries.forEach(entry => {
      if (entry.isIntersecting) {
        animateCount(entry.target, 2000);
        observer.unobserve(entry.target); // stop observing setelah animasi
      }
    });
  }, { threshold: 0.5 }); // trigger saat 50% elemen terlihat

  document.querySelectorAll('.pendaftar-amount').forEach(el => observer.observe(el));
</script>

<script>
  const modalFAQ = document.getElementById('faqModal');
  const btn = document.getElementById('openFaqModal');
  const span = document.querySelector('.close-modal');

  btn.onclick = () => modalFAQ.style.display = "block";
  span.onclick = () => modalFAQ.style.display = "none";
  window.onclick = (e) => { if(e.target == modalFAQ) modalFAQ.style.display = "none"; };

  // Toggle FAQ
  document.querySelectorAll('.faq-head').forEach(head => {
    head.addEventListener('click', () => {
      const body = head.nextElementSibling;
      body.style.display = (body.style.display === 'block') ? 'none' : 'block';
    });
  });
</script>

<script>
const carousel = document.getElementById('rpCarousel');
const prevBtn = document.getElementById('rpPrev');
const nextBtn = document.getElementById('rpNext');

const itemWidth = carousel.children[0].offsetWidth + 32;

/* UPDATE BUTTON STATE */
function updateButtons() {
    prevBtn.disabled = carousel.scrollLeft <= 0;
    nextBtn.disabled =
        carousel.scrollLeft + carousel.offsetWidth >= carousel.scrollWidth - 1;
}

nextBtn.addEventListener('click', () => {
    carousel.scrollBy({ left: itemWidth, behavior: 'smooth' });
    setTimeout(updateButtons, 300);
});

prevBtn.addEventListener('click', () => {
    carousel.scrollBy({ left: -itemWidth, behavior: 'smooth' });
    setTimeout(updateButtons, 300);
});

carousel.addEventListener('scroll', updateButtons);

updateButtons();
</script>

<script>
window.addEventListener("load", () => {
    const szCarousel = document.getElementById('szCarousel');
    const szPrevBtn = document.getElementById('szPrev');
    const szNextBtn = document.getElementById('szNext');

    let szItemWidth = szCarousel.children[0].offsetWidth + 32;

    function updateSizeButtons() {
        szPrevBtn.disabled = szCarousel.scrollLeft <= 0;
        szNextBtn.disabled =
            szCarousel.scrollLeft + szCarousel.offsetWidth >= szCarousel.scrollWidth - 1;
    }

    szNextBtn.addEventListener('click', () => {
        szCarousel.scrollBy({ left: szItemWidth, behavior: 'smooth' });
        setTimeout(updateSizeButtons, 300);
    });

    szPrevBtn.addEventListener('click', () => {
        szCarousel.scrollBy({ left: -szItemWidth, behavior: 'smooth' });
        setTimeout(updateSizeButtons, 300);
    });

    szCarousel.addEventListener('scroll', updateSizeButtons);

    updateSizeButtons();
});
</script>






<script>
// Header scroll behavior
let lastScroll = 0;
const header = document.querySelector('header');

window.addEventListener("scroll", () => {
    const currentScroll = window.pageYOffset;

    if (currentScroll > lastScroll && currentScroll > 80) {
        // Scroll kebawah -> sembunyikan header
        header.classList.add("hide");
    } else {
        // Scroll ke atas -> tampilkan header
        header.classList.remove("hide");
    }

    lastScroll = currentScroll;
});

// Desktop dropdown menu
document.querySelector('.toggle-menu').addEventListener('click', function() {
    document.querySelector('.dropdown-menu').classList.toggle('show');
});

// Optional: hide when clicking elsewhere
document.addEventListener('click', function(e){
  if(!document.querySelector('.menu-wrapper').contains(e.target)){
    document.querySelector('.dropdown-menu').classList.remove('show');
  }
});

// Mobile menu functionality - HANYA JALANKAN DI MOBILE
const mobileMenuBtn = document.querySelector('.mobile-menu-btn');
const mobileMenu = document.querySelector('.mobile-menu');
const mobileOverlay = document.querySelector('.mobile-menu-overlay');
const closeMenuBtn = document.querySelector('.close-menu');

// Cek apakah elemen mobile menu ada dan sedang ditampilkan
if (mobileMenuBtn && getComputedStyle(mobileMenuBtn).display !== 'none') {
  mobileMenuBtn.addEventListener('click', function() {
    mobileMenu.classList.add('active');
    mobileOverlay.classList.add('active');
    document.body.style.overflow = 'hidden';
  });

  function closeMobileMenu() {
    mobileMenu.classList.remove('active');
    mobileOverlay.classList.remove('active');
    document.body.style.overflow = '';
  }

  closeMenuBtn.addEventListener('click', closeMobileMenu);
  mobileOverlay.addEventListener('click', closeMobileMenu);
}

  

// COUNTDOWN
(function countdown(){
  const end = new Date("Feb 05, 2026 21:00:00").getTime();
  const ids = ['days','hours','minutes','seconds'];
  function update(){
    const now = Date.now();
    let diff = end - now;
    if(diff < 0) diff = 0;
    const d = Math.floor(diff / (1000*60*60*24));
    const h = Math.floor((diff / (1000*60*60)) % 24);
    const m = Math.floor((diff / (1000*60)) % 60);
    const s = Math.floor((diff / 1000) % 60);
    document.getElementById('days').textContent = String(d).padStart(2,'0');
    document.getElementById('hours').textContent = String(h).padStart(2,'0');
    document.getElementById('minutes').textContent = String(m).padStart(2,'0');
    document.getElementById('seconds').textContent = String(s).padStart(2,'0');
  }
  update();
  setInterval(update,1000);
})();

// FAQ accordion
// document.querySelectorAll('.faq-head').forEach(h=>{
//   h.addEventListener('click', ()=>{
//     const body = h.nextElementSibling;
//     const open = body.style.display === 'block';
//     // close all
//     document.querySelectorAll('.faq-body').forEach(b=>b.style.display='none');
//     document.querySelectorAll('.faq-head .plus').forEach(p=>p.textContent='+');
//     if(!open){
//       body.style.display='block';
//       h.querySelector('.plus').textContent='−';
//     } else {
//       body.style.display='none';
//       h.querySelector('.plus').textContent='+';
//     }
//   });
// });
</script>

<script>
/* ==========================================================
   Perilaku khusus halaman transisi:
   1) Overlay intro -> diangkat, lalu halaman masuk
   2) Reveal elemen saat digulir
   3) Progress bar + CTA melayang
   Semua efek otomatis nonaktif bila pengguna memilih
   "reduce motion" di sistemnya.
   ========================================================== */
(function () {
  var body = document.body;
  var intro = document.getElementById('transisi');
  var reduce = !!(window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches);

  /* ---------- Reveal saat digulir ---------- */
  function startReveal() {
    var groups = [
      { sel: 'main > section, main > div', stagger: 45 },
      { sel: '.macrame-stats .macrame-stat', stagger: 90 },
      { sel: '.macrame-cards .mcard', stagger: 100 },
      { sel: '.macrame-flow .flow-item', stagger: 80 },
      { sel: 'footer .footer-content', stagger: 0 },
      { sel: '.mx-hero > *:not(.mx-threads)', stagger: 70 }
    ];

    var items = [];
    groups.forEach(function (g) {
      var nodes = Array.prototype.slice.call(document.querySelectorAll(g.sel));
      nodes.forEach(function (el, i) {
        el.classList.add('t-reveal');
        if (g.stagger) { el.style.transitionDelay = (i * g.stagger) + 'ms'; }
        items.push(el);
      });
    });

    if (!items.length) { return; }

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
    }, { threshold: 0.12, rootMargin: '0px 0px -8% 0px' });

    items.forEach(function (el) { io.observe(el); });
  }

  function showPage() {
    body.classList.add('t-ready');
    startReveal();
  }

  /* ---------- Overlay intro ---------- */
  if (!intro) {
    showPage();
  } else {
    var done = false;

    var finish = function () {
      if (done) { return; }
      done = true;

      body.classList.remove('t-lock');
      intro.classList.add('is-out');

      window.setTimeout(function () {
        if (intro && intro.parentNode) { intro.parentNode.removeChild(intro); }
      }, 1500);

      showPage();
    };

    var skip = document.getElementById('transisiSkip');
    if (skip) { skip.addEventListener('click', finish); }

    document.addEventListener('keydown', function (e) {
      if (e.key === 'Escape' || e.keyCode === 27) { finish(); }
    });

    // SENGAJA tidak ada timer/penutupan otomatis.
    // Overlay baru hilang kalau pengunjung menekan "Lewati & Masuk Halaman"
    // (atau tombol Esc sebagai padanan keyboard).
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