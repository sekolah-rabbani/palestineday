<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8" />
<meta name="viewport" content="width=device-width,initial-scale=1" />

<!-- Favicons -->
<link href="{{ asset('assets/images/pl/icon.png') }}" rel="icon">

<title>Palestine Day 2026</title>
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

  
</style>
</head>
<body>

<!-- Container utama dengan max-width 480px -->
<div class="main-container">

<header>
    <div class="logo">
        <a href="{{ route('pld2025.home') }}">
            <img src="{{ asset('assets/images/pl/icon.png') }}" alt="logo">
        </a>
    </div>

    <div class="menu-wrapper">
      <button class="btn-daftar toggle-menu">☰</button>
      <div class="dropdown-menu">
        <a href="{{ route('pld2025.pendaftaran.form') }}">Daftar Sekarang</a>
        <a href="{{ route('pld2025.pendaftaran.histori') }}">Histori Pendaftaran</a>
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
    <a href="{{ route('pld2025.pendaftaran.form') }}">Daftar Sekarang</a>
    <a href="{{ route('pld2025.pendaftaran.histori') }}">Histori Pendaftaran</a>
  </div>
</div>

<section class="hero">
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

  <section class="register-section">
      <h1>Register</h1>

      <div class="register-rp-card">
        <h2 class="rp-title">Register + Racepack</h2>

        <p class="rp-desc">
            Exclusive Running Jersey, Tote Bag, Digital prayer beads, Key chain,
            Tears of Al-Quds, Wristband, Rabbani School Sticker, Refreshment
        </p>

        <div class="rp-price" onclick="window.location.href='{{ route('pld2025.pendaftaran.form') }}'">
            185 K
        </div>
      </div>

      <div class="register-only-card">
        <h2 class="only-title">Register Only</h2>

        <p class="only-desc">
          Tears of Al-Quds, Wristband,  Rabbani School Sticker, Refreshment
        </p>

        <div class="only-price" onclick="window.location.href='{{ route('pld2025.pendaftaran.form') }}'">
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
  
  <section class="hero-gabung">
    <img src="public/assets/images/pl/logo_step.png" alt="Logo Palestine Day" class="hero-gabung-logo">

    <p class="hero-gabung-tagline">"Mari bergabung di acara Palestine Day, One Step A Million Hopes"</p>

    <h2 class="hero-gabung-title">OPEN REGISTRATION</h2>

    <a href="{{ route('pld2025.pendaftaran.form') }}" class="hero-gabung-btn">REGISTER NOW</a>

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
        <div class="faq-body">Kategori Fun Walk dan Fun Run yang diadakan disesuaikan dengan wilayah Sekolah Rabbani masing-masing. Untuk mengetahui kategori yang diadakan silakan cek akun resmi Instagram Sekolah Rabbani sesuai wilayahnya.</div>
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

</body>
</html>