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

  /* HEADER */
  header{
    position:fixed;
    width:100%;
    top:0;
    left:0;
    z-index:40;
    padding:18px 20%;
    display:flex;
    align-items:center;
    justify-content:space-between;
    gap:20px;
    pointer-events:auto;
    transition: transform 0.35s ease;
  }
  
    /* Hidden saat scroll turun */
    header.hide {
        transform: translateY(-100%);
    }
    
    .logo img{
      height:58px; 
      display:block;
    }
    
    .btn-daftar{
      background:var(--accent);
      color:#111;
      border:none;
      padding:10px 16px;
      border-radius:6px;
      font-weight:700;
      cursor:pointer;
      box-shadow:0 6px 14px rgba(0,0,0,0.12);
    }

    .menu-wrapper {
      position: relative;
      display: inline-block;
    }

    .dropdown-menu {
      display: none;
      position: absolute;
      top: 48px;
      left: 0;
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

  /* HERO - TIDAK DIUBAH untuk 1439px */
  .hero {
        min-height: 760px;
        width: 100%;
        position: relative;
        display: flex;
        align-items: flex-start;
        justify-content: center;
        padding-top: 30px;
        overflow: hidden;

        /* Background baru */
        background: 
            linear-gradient(180deg, rgba(181,86,235,0.22), rgba(255,132,200,0.22)),
            url('/assets/images/pl/bg-new.png') no-repeat center/cover;
    }

  /* subtle background building image faded (if you have a banner, replace url) */
  .hero::before{
    content:"";
    position:absolute;
    inset:0;
    background-image: url('public/assets/images/pl/banner.png');
    background-size:cover;
    background-position:center;
    opacity:0.12;
    filter: blur(0.5px) brightness(0.9);
    z-index:0;
  }

  .hero-inner{
    width:100%;
    max-width:1200px;
    padding:40px 6%;
    margin:0 auto;
    position:relative;
    z-index:2;
    display:flex;
    flex-direction:column;
    align-items:center;
    gap:8px;
    right: -15%;
  }

  /* top small logo centered on top area */
  .hero-top-logo{
    display:flex;
    justify-content:center;
  }
  .hero-top-logo img{height:250px}

  .hero-date{
    color: #C9F8FF;
    font-size:22px;
    font-weight:700;
    margin-top:6px;
    text-shadow:0 2px 10px rgba(0,0,0,0.15);
  }

  .distance-block {
    position: absolute;
    bottom: -5%;
    left: 12%;
    transform: translate(-50%, -50%);
    padding: 16px 28px;
    border-radius: 14px;
    display: flex;
    flex-direction: column;
    gap: 18px;
    z-index: 5;
    text-align: center;
    color: white;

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
    gap: 80px;
    justify-content: center;
  }

  .distance-item {
    display: flex;
    flex-direction: column;
    align-items: center;
  }

  .distance-item .big {
    font-size: 50px;
    font-weight: 700;
    line-height: 1;
  }

  .distance-item .small {
    font-size: 16px;
    opacity: 0.9;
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
    font-size: 16px;
  }

  /* countdown container */
  .countdown-wrap{
    margin-top:18px;
    width:420px;
    max-width:92%;
    background: linear-gradient(180deg, rgba(255,255,255,0.06), rgba(255,255,255,0.03));
    border-radius:18px;
    padding:18px 14px;
    border:2px solid rgba(255,255,255,0.32);
    backdrop-filter: blur(6px);
    text-align:center;
    color:var(--white);
  }
  .countdown-title{font-size:14px;margin-bottom:10px; font-weight:600; opacity:0.95}
  .countdown-timer{display:flex; justify-content:space-between; gap:8px; align-items:center}
  .time-item{flex:1; padding:8px 6px; min-width:60px}
  .time-val{font-size:28px; font-weight:800; display:block}
  .time-label{font-size:11px; opacity:0.9; margin-top:6px}

  /* decorative person left and wave bottom */
  .hero-visual{
    position:absolute;
    left: 15%;
    bottom:-10px;
    z-index:1;
    pointer-events:none;
    transform:translateY(0);
  }
  .hero-visual img{
    height:820px;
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
  main{background:#fff}
  .section{
    width:100%;
    max-width:1200px;
    margin:0 auto;
    padding:70px 6%;
  }

  /* ABOUT */
  .about{
    display:flex;
    align-items:center;
    gap:48px;
    justify-content:space-between;
  }
  .about-left{
    flex:0 0 420px;
    display:flex;
    align-items:center;
    justify-content:center;
  }
  .about-left .circle{
    width:360px;
    height:360px;
    border-radius:50%;
    background: linear-gradient(180deg,#f8feff,#eaf8ff);
    display:flex;
    align-items:center;
    justify-content:center;
    box-shadow:0 20px 50px rgba(37,97,124,0.08);
    position:relative;
  }
  .about-left .circle img{
    width:155%;
    /* border-radius:50%; */
    object-fit:cover;
  }

  .about-right{flex:1; padding-left:20px}
  .about-right h2{font-size:28px; margin:0 0 12px; font-weight:700}
  .about-right p{color:black; line-height:1.6; margin-bottom:18px}
  .about-right p2{color:var(--muted); line-height:1; margin-bottom:18px; font-size:15px; font-weight:300}
  .meta {
    display: flex;
    gap: 60px;
    margin-top: 24px;
    color: white;
    flex-wrap: wrap;  /* responsive */
  }

  .meta-item {
    display: flex;
    align-items: flex-start;
    gap: 16px;
    max-width: 420px;
  }

  .meta-item img {
    width: 32px;
    height: 32px;
  }

  .meta-item .text-wrap {
    display: flex;
    flex-direction: column;
    line-height: 1.4;
  }

  .meta-item .title {
    font-weight: 700;
    font-size: 20px;
    margin-bottom: 4px;
    color: #000;
  }

  .meta-item .value {
    font-weight: 300;
    font-size: 12px;
    opacity: 0.9;
    color: #746A6F;
  }

  /* Information & Racepack */
  .info-title{font-size:30px; font-weight:700; margin-bottom:10px; text-align:center; margin-top:32px}
  .info-grid{
    display:grid;
    grid-template-columns:1fr 1fr;
    gap:24px;
    margin-bottom:28px;
    font-size:14px;
  }
  
  .row-rpc {
    display: grid;
    grid-template-columns: 180px auto; /* <-- agar sejajar */
  }

  .label-rpcs {
    font-weight: bold;
  }

  .value-rpc {
    display: block;
    max-width: 300px; /* supaya bisa wrap jadi 2 baris */
    word-break: break-word;
  }
  
  
  .racepack {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 18px;
    transition: transform 0.3s ease;
  }
  
  .rp-card {
    display: grid;
    grid-template-rows: 1fr auto; /* Gambar ambil sisa space, teks ukuran konten */
    align-items: start;
    text-align: left;
    font-weight: 600;
    font-size: 16px;
    min-height: 220px;
  }

  .rp-card img {
      width: 100%;
      height: 100%;
      object-fit: contain;
      border-radius: 2%;
  }

  .rp-card > div {
      margin-top: 8px;
      align-self: end; /* Pastikan teks selalu di bawah */
  }

  /* DONATION */
  .section-donation {
    width: 100%;
    padding: 20px 0;
    background: url("public/assets/images/pl/bg_sederec.png") center/cover no-repeat;
    color: white;
    position: relative;
  }

  .section-donation::before {
    content: "";
    position: absolute;
    inset: 0;
    background: rgba(0,0,0,0.45); /* dark overlay seperti contoh */
    backdrop-filter: blur(1px);
  }

  .section-inner {
    position: relative;
    z-index: 2;
    max-width:1100px;
    margin: 0 auto;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 60px;
    padding: 0 6%;
  }

  .left {
    width: 65%;
  }

  .left h2 {
    font-size: 30px;
    font-weight: 700;
    margin-bottom: 22px;
  }

  .checklist {
    list-style: none;
    padding: 0;
    margin: 0;
    font-size: 12px;
    line-height: 1.6;
  }

  .checklist li {
    margin-bottom: 14px;
    display: flex;
    gap: 12px;
  }

  .checklist li::before {
    content: "✔";
    font-weight: bold;
    color: #fff; /* warna ikon centang seperti contoh */
  }

  .right {
    width: 50%;
    text-align: center;
  }

  .right .logo {
    width: 100px;
    margin-bottom: 10px;
  }

  .right .tagline {
    font-size: 16px;
    font-weight: 600;
  }

  .right .small {
    opacity: 0.85;
    font-size: 14px;
    margin-top: 6px;
  }

  .amount {
    font-size: 32px;
    font-weight: 800;
    margin: 16px 0;
    color: #B6F8FF; /* warna nominal seperti glow neon soft */
  }

  .notes {
    font-size: 12px;
    opacity: 0.9;
    line-height: 1.5;
    margin-top: 4px;
  }

  /* FAQ */
  .faq{margin-top:48px}
  .faq-item{border:1px solid #e5e5e5;border-radius:6px; margin-bottom:10px; overflow:hidden}
  .faq-head{padding:14px 18px; cursor:pointer; background:#fff; display:flex;justify-content:space-between; align-items:center}
  .faq-body{padding:12px 18px; display:none; color:var(--muted); border-top:1px solid #eee}

  /* HERO GABUNG */
  .hero-gabung {
    background: #CA8BFF;
    min-height: 85vh;
    width: 100%;
    display: flex;
    flex-direction: column;
    justify-content: center;
    align-items: center;
    text-align: center;
    padding: 30px;
    box-sizing: border-box;
    font-family: "Poppins", sans-serif;
  }

  /* Logo */
  .hero-gabung-logo {
    width: 200px;
    max-width: 80%;
    margin-bottom: 25px;
  }

  /* Tagline */
  .hero-gabung-tagline {
    font-size: 18px;
    font-weight: 400;
    color: #ffffff;
    opacity: 0.9;
    margin-bottom: 10px;
  }

  /* Title */
  .hero-gabung-title {
    font-size: 26px;
    font-weight: 700;
    color: #ffffff;
    margin-bottom: 25px;
    letter-spacing: 1px;
  }

  /* Button */
  .hero-gabung-btn {
    background: #FFCA30;
    padding: 14px 36px;
    border-radius: 12px;
    font-size: 22px;
    font-weight: 700;
    color: #000;
    text-decoration: none;
    transition: .2s;
  }

  .hero-gabung-btn:hover {
    transform: scale(1.05);
  }

  .hero-gabung-info {
    margin-top: 35px;
    font-size: 15px;
    color: #ffffff;
    opacity: 0.8;
  }

  /* FOOTER */
  .footer-gabung {
    background: #7DEEFF;
    padding: 50px 80px 30px;
    font-family: 'Poppins', sans-serif;
    color: #002238;
  }

  .footer-content {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 30px;
    flex-wrap: wrap;
  }

  .footer-logo {
    width: 300px;
    border-radius: 50px;
  }

  .footer-right h4 {
    font-size: 18px;
    font-weight: 600;
    margin-bottom: 8px;
  }

  .footer-right p {
    margin: 0;
    font-size: 15px;
    line-height: 22px;
    opacity: 0.95;
  }

  .footer-icons {
    display: flex;
    gap: 10px;
    margin-top: 15px;
  }

  .footer-icons img {
    width: 35px;
    height: 35px;
    cursor: pointer;
    transition: 0.2s ease-in-out;
  }

  .footer-icons img:hover {
    opacity: 0.7;
  }

  /* COPYRIGHT SECTION */
  .footer-bottom {
    text-align: center;
    font-size: 15px;
    margin-top: 10px;
    opacity: 0.9;
  }

  /* =========================== */
  /* MOBILE MENU - DISEMBUNYIKAN DI DESKTOP */
  /* =========================== */
  .mobile-menu-overlay,
  .mobile-menu {
    display: none;
  }

  /* =========================== */
  /* RESPONSIVE STYLES */
  /* =========================== */

  /* Large Desktop (≥1440px) - Default styles already set */

  /* Laptop Responsive (≤1439px) - TIDAK DIUBAH untuk hero */
  @media (max-width: 1439px) {
    header {
      padding: 16px 14%;
    }
    
    .hero-inner {
      right: -8%;
    }
    
    .hero-visual img {
      height: 700px;
    }
  }

  /* Standard Laptop / Small Desktop (≤1200px) */
  @media (max-width: 1200px) {
    header {
      padding: 14px 10%;
    }
    
    .hero-inner {
      right: 0;
      left: 20%;
      padding: 40px 4%;
    }
    
    .hero-visual {
      left: 5%;
    }
    
    .distance-row {
      gap: 50px;
    }
    
    .about-left .circle {
      width: 320px;
      height: 320px;
    }
    
    .about-left .circle img {
      width: 140%;
    }
  }
  
  /* Tablet Mode (≤1024px) */
  @media (max-width: 1024px) {
    .hero {
      text-align: center;
      min-height: 640px;
    }
    
    .hero-visual {
      /* display: none; hide decorative */
    }
    
    .hero-inner {
      align-items: center;
      
      left: 20%;
    }
    .distance-block {
      left: 5%;
    }
    
    header .btn-daftar {
      padding: 8px 14px;
    }
    
    .distance-row {
      gap: 30px;
    }
    
    .about {
      flex-direction: column;
      text-align: center;
    }
    
    .about-right {
      padding-left: 0;
    }
    
    .section-inner {
      flex-direction: column;
      gap: 40px;
    }
    
    .left, .right {
      width: 100%;
    }
    
    .right {
      max-width: 500px;
      margin: 0 auto;
    }
  }

  /* Tablet Small (≤900px) */
  @media (max-width: 900px) {
    .hero-top-logo img {
      height: 200px;
    }
    
    .distance-item .big {
      font-size: 42px;
    }
    
    .about-left .circle {
      width: 280px;
      height: 280px;
    }
    
    .about-left .circle img {
      width: 130%;
    }
    
    .info-grid {
      grid-template-columns: 1fr;
      gap: 16px;
    }
    
    .row-rpc {
      grid-template-columns: 1fr;
    }
    
    .racepack {
        grid-template-columns: repeat(3, 1fr);
    }
    
    .footer-content {
      flex-direction: column;
      text-align: center;
      gap: 30px;
    }
    
    .footer-right {
      display: flex;
      flex-direction: column;
      align-items: center;
    }
  }

  /* Mobile Responsive (≤768px) */
  @media (max-width: 768px) {
    header {
      padding: 12px 6%;
      background: rgba(147, 112, 219, 0.2); /* Ungu transparan */
      backdrop-filter: blur(15px);
      -webkit-backdrop-filter: blur(15px);
      border-bottom: 1px solid rgba(147, 112, 219, 0.3);
    }
    
    .logo img {
      height: 48px;
    }
    
    /* Tampilkan mobile menu button dan sembunyikan menu desktop */
    .mobile-menu-btn {
      display: block;
    }
    
    .menu-wrapper {
      display: none;
    }
    
    /* Tampilkan mobile menu di ukuran mobile */
    .mobile-menu-overlay,
    .mobile-menu {
      display: block;
    }
    
    .mobile-menu {
      position: fixed;
      top: 0;
      right: -100%;
      width: 80%;
      max-width: 300px;
      height: 100vh;
      background: white;
      z-index: 50;
      padding: 80px 20px 20px;
      transition: right 0.3s ease;
      box-shadow: -5px 0 15px rgba(0,0,0,0.1);
      overflow-y: auto;
    }
    
    .mobile-menu.active {
      right: 0;
    }
    
    .mobile-menu-overlay {
      position: fixed;
      top: 0;
      left: 0;
      width: 100%;
      height: 100%;
      background: rgba(0,0,0,0.5);
      z-index: 45;
      opacity: 0;
      visibility: hidden;
      transition: all 0.3s ease;
    }
    
    .mobile-menu-overlay.active {
      opacity: 1;
      visibility: visible;
    }
    
    .close-menu {
      position: absolute;
      top: 20px;
      right: 20px;
      background: none;
      border: none;
      font-size: 24px;
      cursor: pointer;
    }
    
    .hero {
      min-height: 540px;
      padding-top: 60px;
    }
    
    .hero-top-logo img {
      height: 150px;
    }
    
    .hero-date {
      font-size: 20px;
    }
    
    .distance-block {
      position: relative;
      bottom: auto;
      left: -20%;
      transform: none;
      margin: 30px auto;
      width: 90%;
    }
    
    .distance-item .big {
      font-size: 36px;
    }
    
    .distance-item .small {
      font-size: 14px;
    }
    
    .countdown-wrap {
      width: 320px;
      padding: 14px;
    }
    
    .time-val {
      font-size: 24px;
    }
    
    .about-left {
      flex: 0 0 300px;
    }
    
    .about-left .circle {
      width: 240px;
      height: 240px;
    }
    
    .about-left .circle img {
      width: 120%;
    }
    
    .about-right h2 {
      font-size: 24px;
    }
    
    .meta {
      flex-direction: column;
      gap: 20px;
      align-items: center;
    }
    
    .meta-item {
      max-width: 100%;
    }
    
    .info-title {
      font-size: 26px;
    }
    
    /* Racepack menjadi carousel di mobile */
    .racepack {
        grid-template-columns: repeat(2, 1fr);
    }
    
    .rp-card {
        min-height: 180px;
        min-width: 220px;
    }
    
    .carousel-controls {
      display: flex;
    }
    
    .section-donation {
      padding: 40px 0;
    }
    
    .left h2 {
      font-size: 26px;
    }
    
    .checklist li {
      font-size: 13px;
    }
    
    .amount {
      font-size: 28px;
    }
    
    .hero-gabung {
      min-height: 70vh;
      padding: 40px 20px;
    }
    
    .hero-gabung-logo {
      width: 180px;
    }
    
    .hero-gabung-title {
      font-size: 22px;
    }
    
    .hero-gabung-btn {
      font-size: 20px;
      padding: 12px 30px;
    }
    
    .hero-gabung-tagline {
      font-size: 16px;
    }
    
    .footer-gabung {
      padding: 40px 30px 20px;
    }
  }

  /* Small Mobile (≤480px) */
  @media (max-width: 480px) {
    header {
      padding: 10px 4%;
    }

    .racepack {
        grid-template-columns: 1fr;
    }
    
    .logo img {
      height: 38px;
    }
    
    .hero {
      min-height: 540px;
      padding-top: 60px;
    }
    
    .hero-top-logo img {
      left: 0;
      height: 140px;
    }

    .hero-inner {
      left: 0;
    }
    
    .hero-date {
      font-size: 18px;
    }
    
    .distance-block {
      padding: 12px 16px;
      left: 1%;
    }
    
    .distance-row {
      gap: 30px;
    }
    
    .distance-item .big {
      font-size: 32px;
    }
    
    .distance-item .small {
      font-size: 13px;
    }
    
    .location-row span {
      font-size: 14px;
    }
    
    .countdown-wrap {
      width: 280px;
    }
    
    .time-val {
      font-size: 22px;
    }
    
    .time-label {
      font-size: 10px;
    }
    
    .btn-daftar {
      font-size: 13px;
      padding: 8px 12px;
    }
    
    .about-left {
      flex: 0 0 250px;
    }
    
    .about-left .circle {
      width: 200px;
      height: 200px;
    }
    
    .about-left .circle img {
      width: 110%;
    }
    
    .about-right h2 {
      font-size: 22px;
    }
    
    .info-title {
      font-size: 24px;
    }
    
    .rp-card {
        min-height: 160px;
    }
    
    .left h2 {
      font-size: 24px;
    }
    
    .checklist li {
      font-size: 12px;
    }
    
    .amount {
      font-size: 24px;
    }
    
    .hero-gabung-title {
      font-size: 20px;
    }
    
    .hero-gabung-btn {
      font-size: 18px;
      padding: 10px 24px;
    }
    
    .footer-gabung {
      padding: 30px 20px 15px;
    }
    
    .footer-logo {
      width: 250px;
    }
  }

  /* Ultra Small Mobile (≤360px) */
  @media (max-width: 360px) {
    .distance-row {
      flex-direction: column;
      gap: 10px;
    }
    
    .countdown-wrap {
      width: 250px;
    }
    
    .hero-top-logo img {
      height: 120px;
    }
    
    .about-left .circle {
      width: 180px;
      height: 180px;
    }
    
    .rp-card {
        min-height: 150px;
        min-width: 200px;
    }
    
    .hero-gabung-logo {
      width: 150px;
    }
    
    .hero-gabung-title {
      font-size: 18px;
    }
    
    .hero-gabung-btn {
      font-size: 16px;
      padding: 8px 20px;
    }
  }
</style>
</head>
<body>

<header>
    <div class="logo">
        <a href="{{ route('pld2025.home') }}">
            <img src="{{ asset('assets/images/pl/icon.png') }}" alt="logo">
        </a>
    </div>

    <div class="menu-wrapper">
      <button class="btn-daftar toggle-menu">Pendaftaran▸</button>
      <div class="dropdown-menu">
        <a href="{{ route('pld2025.pendaftaran.form') }}">Daftar Sekarang</a>
        <a href="{{ route('pld2025.pendaftaran.histori') }}">Histori Pendaftaran</a>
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
    <img src="public/assets/images/pl/orang.png" alt="orang">
  </div>
  
  <img src="/assets/images/pl/wave.png" class="hero-wave" alt="Wave Divider">

  <div class="hero-inner">
    <div class="hero-top-logo">
      <img src="public/assets/images/pl/logo_pl.png" alt="palestine day icon">
    </div>

    <div class="hero-date">Minggu, 14 Februari 2026</div>

    <div class="distance-block">
      <!-- Row 1 -->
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

      <!-- Row 2 -->
      <div class="location-row">
        <img src="/assets/images/pl/ic_pin.png" alt="">
        <span>Seluruh Sekolah Rabbani</span>
      </div>
    </div>

    <div class="countdown-wrap" role="region" aria-label="Countdown">
      <div class="countdown-title">Pendaftaran Dibuka Hingga</div>
      <div class="countdown-timer">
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
    </div>
  </div>
</section>

<main>
  <!-- ABOUT -->
  <section class="section">
    <div class="about">
      <div class="about-left">
        <div class="circle">
          <!-- Use person image or different asset -->
          <img src="public/assets/images/pl/fg_about.png" alt="ilustrasi lari">
        </div>
      </div>

      <div class="about-right">
        <h2>Palestine Day 2026</h2>
        <p>Acara Palestine Day diselenggarakan sebagai wujud nyata kepedulian dan solidaritas keluarga besar Sekolah Rabbani terhadap perjuangan dan penderitaan rakyat Palestina yang hingga kini masih berjuang mempertahankan hak dan martabat mereka. Palestine Day 2026 berbarengan dengan Perayaan satu dekade Sekolah Rabbani.</p>
        <p2>Dengan semangat "1 Dekade Sekolah Rabbani Melangkah Bersama Palestina", kita bersama-sama melangkah memberikan berjuta harapan untuk Palestina.</p2>

        <div class="meta">
          <!-- Lokasi -->
          <div class="meta-item">
            <img src="/assets/images/pl/ic_location.png" alt="">
            <div class="text-wrap">
              <div class="title">Lokasi</div>
              <div class="value">
                Sekolah Rabbani Bandung<br>
                Sekolah Rabbani Purwakarta<br>
                Sekolah Rabbani Sumedang<br>
                Sekolah Rabbani Subang<br>
                Sekolah Rabbani Depok<br>
                Sekolah Rabbani Jakarta<br>
                Sekolah Rabbani Cimahi.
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
      </div>
    </div>
  </section>

  <!-- Information & Racepack -->
  <section class="section" style="padding-top:24px; padding-bottom:0px !important;">
    <div style="display:flex;justify-content:space-between;align-items:flex-end;flex-wrap:wrap">
      <div class="info-title">Information &amp; Racepack</div>
    </div>

    <div class="info-grid" style="">
      <div>
        <div style="margin-bottom:10px;"><strong>Tanggal Event</strong> : Minggu, 14 Februari 2026</div>
        <div style="margin-bottom:10px;"><strong>Waktu</strong> : 05.00 - 11.00 WIB</div>
        <div><strong>Biaya Pendaftaran</strong> : 175k</div>
      </div>
      <div>
        <div style="margin-bottom:10px;"><strong>Lokasi Event</strong> : Seluruh Sekolah Rabbani</div>
        <div><strong>Kategori Lari</strong> : 5k | Fun Run &amp; 3k | Fun Walk</div>
      </div>
    </div>
  </section>

  <section class="section" style="padding-top:0px !important;">
    <div style="display:flex;justify-content:space-between;align-items:flex-end;flex-wrap:wrap">
      <div class="info-title">Racepack Collection (RPC)</div>
    </div>

    <div class="info-grid" style="">
      <div>
        <div style="margin-bottom:10px;"><strong>Tanggal Pengambilan</strong> : Rabu-Kamis, 11-12 Februari 2026</div>
        <div><strong>Waktu</strong> : 09.00 - 14.00 WIB</div>
      </div>
      <div class="row-rpc">
        <span class="label-rpcs"><strong>Lokasi Pengambilan</strong></span>
        <span class="value-rpc">Seluruh Sekolah Rabbani sesuai pendaftaran</span>
      </div>
    </div>

    <!-- <div class="racepack-container"> -->
      <div class="racepack">
        <div class="rp-card">
          <img src="public/assets/images/pl/jersey.png" alt="jersey">
          <div>Jersey</div>
        </div>
        <div class="rp-card">
          <img src="public/assets/images/pl/totebag.png" alt="totebag">
          <div>Totebag</div>
        </div>
        <div class="rp-card">
          <img src="public/assets/images/pl/wristband.png" alt="wristband">
          <div>Wristband</div>
        </div>
      </div>
      <!-- <div class="carousel-controls">
        <button class="carousel-btn prev-btn">←</button>
        <button class="carousel-btn next-btn">→</button>
      </div> -->
    <!-- </div> -->
  </section>

  <section class="section-donation">
    <div class="section-inner">
      <!-- LEFT -->
      <div class="left">
        <h2>Tujuan Kami</h2>

        <ul class="checklist">
          <li>Menumbuhkan rasa kepedulian sosial terhadap sesama, khususnya terhadap perjuangan rakyat Palestina.</li>
          <li>Perayaan 1 dekade Sekolah Rabbani sebagai sekolah yang menumbuhkan karakter quranic, leader dan preneur.</li>
          <li>Meningkatkan semangat ukhuwah dan solidaritas umat Islam.</li>
          <li>Menjadi wadah edukatif dan rekreatif bagi peserta didik serta masyarakat.</li>
          <li>Menjadi wadah edukatif dan rekreatif bagi peserta didik serta masyarakat.</li>
        </ul>
      </div>

      <!-- RIGHT -->
      <div class="right">
        <img class="logo" src="public/assets/images/pl/logo_sederec.png" alt="logo sedekah recehan">
        <p class="tagline">Setiap Langkah Adalah Harapan</p>
        <p class="small">Donasi Terkumpul:</p>

        <div class="amount">Rp {{ number_format($donasiTerkumpul, 0, ',', '.') }}</div>

        <p class="notes">
          akan disalurkan untuk membantu Palestina melalui Klik Sedekah Recehan<br>
          <strong>
            Terimakasih telah berlari & berbagi bersama Palestine Day 2026!
          </strong>
        </p>
      </div>
    </div>
  </section>

  <!-- FAQ -->
  <section class="section" style="padding-top:8px;padding-bottom:36px">
    <div class="info-title">FAQ Palestine Day 2026</div>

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
        <div class="faq-body">Pendaftaran Fun Run dan Fun Walk di Puncak Acara Palestine Day 2026 Sekolah Rabbani paling lambat 31 Januari 2026.</div>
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
  </section>
  
  <section class="hero-gabung">
    <img src="public/assets/images/pl/logo_pl.png" alt="Logo Palestine Day" class="hero-gabung-logo">

    <p class="hero-gabung-tagline">"Mari bergabung di acara Palestine Day, One Step A Million Hopes"</p>

    <h2 class="hero-gabung-title">OPEN REGISTRATION</h2>

    <a href="{{ route('pld2025.pendaftaran.form') }}" class="hero-gabung-btn">OPEN</a>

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

            <div class="footer-icons">
                <a href="#">
                    <img src="public/assets/images/pl/ic_wa.png" alt="WhatsApp">
                </a>
                <a href="#">
                    <img src="public/assets/images/pl/ic_email.png" alt="Email">
                </a>
            </div>
        </div>
    </div>

    <div class="footer-bottom">
        © 2026 PalestineDay. All rights reserved.
    </div>
</footer>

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

// Racepack carousel functionality
const racepackContainer = document.querySelector('.racepack-container');
const racepack = document.querySelector('.racepack');
const prevBtn = document.querySelector('.prev-btn');
const nextBtn = document.querySelector('.next-btn');
const rpCards = document.querySelectorAll('.rp-card');
let currentIndex = 0;

// Check if carousel is needed (only on mobile)
function checkCarousel() {
  const containerWidth = racepackContainer.offsetWidth;
  const cardWidth = rpCards[0].offsetWidth + 18; // card width + gap
  const totalWidth = cardWidth * rpCards.length;
  
  // Show carousel controls only if cards overflow
  if (totalWidth > containerWidth && window.innerWidth <= 768) {
    document.querySelector('.carousel-controls').style.display = 'flex';
    racepack.style.display = 'flex';
    racepack.style.gridTemplateColumns = 'none';
    racepack.style.width = 'max-content';
    updateCarousel();
  } else {
    document.querySelector('.carousel-controls').style.display = 'none';
    racepack.style.display = 'grid';
    racepack.style.gridTemplateColumns = 'repeat(4, 1fr)';
    racepack.style.width = 'auto';
    racepack.style.transform = 'translateX(0)';
  }
}

function updateCarousel() {
  const cardWidth = rpCards[0].offsetWidth + 18;
  racepack.style.transform = `translateX(-${currentIndex * cardWidth}px)`;
}

if (prevBtn && nextBtn) {
  prevBtn.addEventListener('click', function() {
    if (currentIndex > 0) {
      currentIndex--;
      updateCarousel();
    }
  });

  nextBtn.addEventListener('click', function() {
    const containerWidth = racepackContainer.offsetWidth;
    const cardWidth = rpCards[0].offsetWidth + 18;
    const visibleCards = Math.floor(containerWidth / cardWidth);
    
    if (currentIndex < rpCards.length - visibleCards) {
      currentIndex++;
      updateCarousel();
    }
  });
}

// Initialize carousel on load and resize
window.addEventListener('load', checkCarousel);
window.addEventListener('resize', checkCarousel);

// COUNTDOWN
(function countdown(){
  const end = new Date("Jan 31, 2026 23:59:59").getTime();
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
document.querySelectorAll('.faq-head').forEach(h=>{
  h.addEventListener('click', ()=>{
    const body = h.nextElementSibling;
    const open = body.style.display === 'block';
    // close all
    document.querySelectorAll('.faq-body').forEach(b=>b.style.display='none');
    document.querySelectorAll('.faq-head .plus').forEach(p=>p.textContent='+');
    if(!open){
      body.style.display='block';
      h.querySelector('.plus').textContent='−';
    } else {
      body.style.display='none';
      h.querySelector('.plus').textContent='+';
    }
  });
});
</script>

</body>
</html>