<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <!-- Favicons -->
    <link href="{{ asset('assets/images/pl/icon.png') }}" rel="icon">
    <title>Pendaftaran Ditutup - Palestine Day 2026</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/jquery.inputmask/5.0.6/inputmask.css">
    <style>
        :root {
            --primary: #006633;
            --secondary: #009944;
            --accent: #FFB52E;
            --palestine-red: #CE1126;
            --palestine-black: #000000;
            --palestine-white: #FFFFFF;
            --palestine-green: #007A3D;
            --light: #f5f5f5;
            --dark: #333333;
            --gray: #777777;
            --light-gray: #e0e0e0;
            --success: #28a745;
            --warning: #ffc107;
            --danger: #dc3545;
            --gradient-red-green: linear-gradient(135deg, #CE1126 0%, #007A3D 100%);
            --gradient-gold-red: linear-gradient(135deg, #FFB52E 0%, #CE1126 100%);
            --gradient-flag: linear-gradient(180deg, #000 0%, #000 33%, #FFF 33%, #FFF 66%, #007A3D 66%, #007A3D 100%);
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Poppins', sans-serif;
            line-height: 1.6;
            color: var(--dark);
            background: #fff;
            overflow-x: hidden;
            -webkit-font-smoothing: antialiased;
            -moz-osx-font-smoothing: grayscale;
            min-width: 320px;
        }

        /* CONTAINER UTAMA - SELALU 480px */
        .main-container {
            max-width: 480px !important;
            width: 100% !important;
            margin: 0 auto !important;
            position: relative;
            overflow: hidden;
            background: #fff;
            min-height: 100vh;
        }

        /* HEADER - DIPUSATKAN DI LAYAR BESAR */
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
            background: rgba(147, 112, 219, 0.2);
            backdrop-filter: blur(15px);
            -webkit-backdrop-filter: blur(15px);
            border-bottom: 1px solid rgba(147, 112, 219, 0.3);
            box-sizing: border-box;
        }
        
        header.hide {
            transform: translateX(-50%) translateY(-100%);
        }
        
        .logo img {
            height: 45px !important; 
            display: block;
        }
        
        .btn-daftar {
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

        /* Hero Section */
        .hero {
            background: 
                linear-gradient(180deg, rgba(181,86,235,0.22), rgba(255,132,200,0.22)),
                url('/assets/images/pl/bg-new.png') no-repeat center/cover;
            background-size: cover;
            background-position: center;
            background-repeat: no-repeat;
            color: white;
            padding: 150px 20px 80px;
            text-align: center;
            position: relative;
            overflow: hidden;
        }

        .hero::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: linear-gradient(45deg, rgba(206, 17, 38, 0.25), rgba(0, 122, 61, 0.25));
            z-index: 1;
        }

        .hero-content {
            position: relative;
            z-index: 2;
            max-width: 800px;
            margin: 0 auto;
        }

        .hero h1 {
            font-size: 2.3rem;
            font-weight: 800;
            margin-bottom: 15px;
            line-height: 1.2;
            text-shadow: 2px 2px 8px rgba(0, 0, 0, 0.5);
        }

        .hero p {
            font-size: 1.1rem;
            margin-bottom: 30px;
            opacity: 0.9;
            text-shadow: 1px 1px 2px rgba(0, 0, 0, 0.5);
        }

        .hero-message {
            background: rgba(255, 255, 255, 0.15);
            backdrop-filter: blur(10px);
            border-radius: 15px;
            padding: 20px;
            margin-top: 20px;
            border: 2px solid rgba(255, 255, 255, 0.2);
        }

        /* Main Content */
        .main-content {
            padding: 40px 20px;
            position: relative;
        }

        /* Status Card */
        .status-card {
            background: white;
            border-radius: 20px;
            box-shadow: 0 20px 40px rgba(206, 17, 38, 0.15);
            padding: 40px 30px;
            text-align: center;
            margin-bottom: 30px;
            border: 3px solid var(--palestine-red);
            position: relative;
            overflow: hidden;
        }

        .status-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 5px;
            background: var(--gradient-red-green);
        }

        .status-icon {
            font-size: 4rem;
            color: var(--palestine-red);
            margin-bottom: 20px;
            animation: bounce 2s infinite;
        }

        @keyframes bounce {
            0%, 100% { transform: translateY(0); }
            50% { transform: translateY(-10px); }
        }

        .status-title {
            font-size: 2rem;
            font-weight: 800;
            color: var(--palestine-red);
            margin-bottom: 15px;
            line-height: 1.3;
        }

        .status-subtitle {
            font-size: 1.2rem;
            color: var(--palestine-green);
            margin-bottom: 25px;
            font-weight: 600;
        }

        .status-message {
            font-size: 1rem;
            color: var(--dark);
            line-height: 1.6;
            margin-bottom: 25px;
        }

        .highlight {
            color: var(--palestine-red);
            font-weight: 700;
            display: block;
            margin: 10px 0;
            font-size: 1.1rem;
        }

        .slogan-box {
            background: linear-gradient(45deg, rgba(206, 17, 38, 0.1), rgba(0, 122, 61, 0.1));
            border-radius: 15px;
            padding: 25px;
            margin: 30px 0;
            border: 2px solid rgba(206, 17, 38, 0.3);
            text-align: center;
        }

        .slogan-text {
            font-size: 1.4rem;
            font-weight: 700;
            color: var(--palestine-green);
            line-height: 1.4;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .slogan-text span {
            color: var(--palestine-red);
            display: block;
            margin-top: 5px;
            font-size: 1.6rem;
        }

        /* Countdown Section */
        .countdown-section {
            background: var(--gradient-red-green);
            border-radius: 20px;
            padding: 35px 25px;
            text-align: center;
            margin: 30px 0;
            box-shadow: 0 15px 35px rgba(206, 17, 38, 0.25);
            position: relative;
            overflow: hidden;
        }

        .countdown-section::before {
            content: '';
            position: absolute;
            top: -50%;
            left: -50%;
            right: -50%;
            bottom: -50%;
            background: repeating-linear-gradient(
                45deg,
                transparent,
                transparent 10px,
                rgba(255, 255, 255, 0.05) 10px,
                rgba(255, 255, 255, 0.05) 20px
            );
            animation: slide 20s linear infinite;
            z-index: 1;
        }

        @keyframes slide {
            0% { transform: translateX(0); }
            100% { transform: translateX(20px); }
        }

        .countdown-title {
            font-size: 1.6rem;
            font-weight: 700;
            color: white;
            margin-bottom: 25px;
            position: relative;
            z-index: 2;
            text-shadow: 1px 1px 3px rgba(0, 0, 0, 0.3);
        }

        .countdown-timer {
            display: flex;
            justify-content: center;
            gap: 12px;
            position: relative;
            z-index: 2;
        }

        .countdown-item {
            background: rgba(255, 255, 255, 0.15);
            backdrop-filter: blur(10px);
            border-radius: 15px;
            padding: 20px 15px;
            min-width: 75px;
            border: 2px solid rgba(255, 255, 255, 0.2);
            transition: all 0.3s ease;
        }

        .countdown-item:hover {
            transform: translateY(-5px);
            background: rgba(255, 255, 255, 0.25);
            box-shadow: 0 10px 20px rgba(0, 0, 0, 0.2);
        }

        .countdown-number {
            font-size: 2.2rem;
            font-weight: 800;
            color: #FFB52E;
            display: block;
            line-height: 1;
            text-shadow: 2px 2px 4px rgba(0, 0, 0, 0.3);
        }

        .countdown-label {
            font-size: 0.85rem;
            color: rgba(255, 255, 255, 0.9);
            margin-top: 8px;
            text-transform: uppercase;
            letter-spacing: 1px;
            font-weight: 600;
        }

        .event-date {
            color: rgba(255, 255, 255, 0.9);
            font-size: 1.1rem;
            margin-top: 20px;
            position: relative;
            z-index: 2;
            font-weight: 500;
        }

        /* Call to Action */
        .cta-section {
            background: linear-gradient(135deg, #f8f9fa, #ffffff);
            border-radius: 20px;
            padding: 30px 25px;
            text-align: center;
            margin-top: 30px;
            border: 2px solid var(--palestine-green);
            box-shadow: 0 10px 25px rgba(0, 122, 61, 0.1);
        }

        .cta-title {
            font-size: 1.5rem;
            color: var(--palestine-green);
            margin-bottom: 15px;
            font-weight: 700;
        }

        .cta-text {
            color: var(--gray);
            margin-bottom: 25px;
            line-height: 1.6;
            font-size: 0.95rem;
        }

        .cta-buttons {
            display: flex;
            gap: 12px;
            justify-content: center;
            flex-wrap: wrap;
        }


        .btn-primary {
            background: var(--gradient-gold-red);
            color: white;
            box-shadow: 0 6px 15px rgba(206, 17, 38, 0.25);
        }

        .btn-primary:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 20px rgba(206, 17, 38, 0.35);
        }

        .btn-secondary {
            background: var(--palestine-green);
            color: white;
            box-shadow: 0 6px 15px rgba(0, 122, 61, 0.25);
        }

        .btn-secondary:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 20px rgba(0, 122, 61, 0.35);
        }

        /* Decorative Elements */
        .flag-corner {
            position: absolute;
            width: 80px;
            height: 50px;
            background: var(--gradient-flag);
            transform: rotate(45deg);
            opacity: 0.1;
            pointer-events: none;
        }

        .flag-1 { top: 30px; right: -20px; }
        .flag-2 { bottom: 30px; left: -20px; }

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

        .footer-bottom {
            text-align: center;
            font-size: 14px;
            margin-top: 10px;
            opacity: 0.9;
            width: 100%;
        }

        /* Modal */
        .custom-modal {
            display: none;
            position: fixed;
            z-index: 9999;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            overflow-y: auto;
            background-color: rgba(0,0,0,0.7);
        }

        .custom-modal-content {
            background-color: #fff;
            margin: 50px auto;
            padding: 25px;
            border-radius: 20px;
            max-width: 480px;
            width: 90%;
            box-sizing: border-box;
            box-shadow: 0 25px 50px rgba(0,0,0,0.25);
        }

        .close-modal {
            float: right;
            font-size: 28px;
            font-weight: bold;
            cursor: pointer;
            color: var(--palestine-red);
            transition: all 0.3s ease;
        }

        .close-modal:hover {
            color: var(--dark);
            transform: rotate(90deg);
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

        /* Responsive */
        @media (max-width: 480px) {
            .hero h1 {
                font-size: 1.8rem;
            }
            
            .status-title {
                font-size: 1.7rem;
            }
            
            .countdown-item {
                min-width: 70px;
                padding: 15px 10px;
            }
            
            .countdown-number {
                font-size: 1.9rem;
            }
            
            .countdown-label {
                font-size: 0.8rem;
            }
            
            .cta-buttons {
                flex-direction: column;
                align-items: center;
            }
            
            .btn {
                width: 100%;
                max-width: 250px;
            }
        }

        /* Untuk layar yang lebih besar dari 480px */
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
        }
    </style>
</head>
<body>
   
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
                <a href="{{ route('pld2025.pendaftaran.histori') }}">Histori Pendaftaran</a>
                <a id="openFaqModal" class="btn" >FAQ</a>
            </div>
        </div>
    </header>

    <!-- Hero Section -->
    <section class="hero">
        <div class="hero-content">
            <h1>PENDAFTARAN TELAH DITUTUP</h1>
            <p>Terima kasih atas antusiasme luar biasa Anda!</p>
            
            <!-- <div class="hero-message">
                <p style="font-size: 1.1rem; margin-bottom: 10px; color: white;">
                    Bersama kita berdiri untuk Palestina
                </p>
                <p style="font-size: 1.2rem; font-weight: 700; color: #FFB52E;">
                    From River to the Sea, Palestine Will Be Free
                </p>
            </div> -->
        </div>
    </section>

    <!-- Main Content -->
    <div class="main-content">
        <div class="flag-corner flag-1"></div>
        <div class="flag-corner flag-2"></div>
        
        <!-- Status Card -->
        <div class="status-card">
            <div class="status-icon">
                <i class="fas fa-flag-checkered"></i>
            </div>
            
            <h2 class="status-title">Pendaftaran Resmi Ditutup</h2>
            <!-- <p class="status-subtitle">Kuota telah terpenuhi dengan semangat solidaritas yang luar biasa!</p> -->
            
            <p class="status-message">
                <span class="highlight">Terima kasih yang sebesar-besarnya</span> atas antusiasme dan partisipasi Anda dalam mendaftar acara <strong>Puncak Palestine Day 2026</strong>. 
                Respon yang luar biasa ini menunjukkan solidaritas kita yang kuat untuk Palestina.
            </p>
            
            <p class="status-message">
                Kami dengan penuh sukacita menantikan kehadiran Anda di acara puncak. 
                Bersama-sama kita akan menunjukkan dukungan untuk saudara-saudara kita di Palestina.
            </p>
        </div>

        <!-- Slogan Box -->
        <div class="slogan-box">
            <div class="slogan-text">
                From River to the Sea<br>
                <span>Free Palestine!</span>
            </div>
        </div>

        <!-- Countdown Section -->
        <div class="countdown-section">
            <h3 class="countdown-title">Menuju Acara Puncak Palestine Day 2026</h3>
            <div class="countdown-timer">
                <div class="countdown-item">
                    <span class="countdown-number" id="days">00</span>
                    <span class="countdown-label">Hari</span>
                </div>
                <div class="countdown-item">
                    <span class="countdown-number" id="hours">00</span>
                    <span class="countdown-label">Jam</span>
                </div>
                <div class="countdown-item">
                    <span class="countdown-number" id="minutes">00</span>
                    <span class="countdown-label">Menit</span>
                </div>
                <div class="countdown-item">
                    <span class="countdown-number" id="seconds">00</span>
                    <span class="countdown-label">Detik</span>
                </div>
            </div>
            <p class="event-date">14 Februari 2026</p>
        </div>
    </div>

    <!-- Footer -->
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
    </footer>
</div>

<!-- FAQ Modal -->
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
    // Header scroll behavior
    let lastScroll = 0;
    const header = document.querySelector('header');

    window.addEventListener("scroll", () => {
        const currentScroll = window.pageYOffset;

        if (currentScroll > lastScroll && currentScroll > 80) {
            header.classList.add("hide");
        } else {
            header.classList.remove("hide");
        }

        lastScroll = currentScroll;
    });

    // Desktop dropdown menu
    document.querySelector('.toggle-menu').addEventListener('click', function(e) {
        e.stopPropagation();
        document.querySelector('.dropdown-menu').classList.toggle('show');
    });

    document.addEventListener('click', function(e){
        if(!document.querySelector('.menu-wrapper').contains(e.target)){
            document.querySelector('.dropdown-menu').classList.remove('show');
        }
    });

    // Countdown Timer
    function updateCountdown() {
        // Set event date to February 2026 (14th as example)
        const eventDate = new Date('2026-02-14T05:00:00').getTime();
        const now = new Date().getTime();
        const distance = eventDate - now;

        if (distance > 0) {
            const days = Math.floor(distance / (1000 * 60 * 60 * 24));
            const hours = Math.floor((distance % (1000 * 60 * 60 * 24)) / (1000 * 60 * 60));
            const minutes = Math.floor((distance % (1000 * 60 * 60)) / (1000 * 60));
            const seconds = Math.floor((distance % (1000 * 60)) / 1000);

            document.getElementById('days').textContent = days.toString().padStart(2, '0');
            document.getElementById('hours').textContent = hours.toString().padStart(2, '0');
            document.getElementById('minutes').textContent = minutes.toString().padStart(2, '0');
            document.getElementById('seconds').textContent = seconds.toString().padStart(2, '0');
        } else {
            // Event has passed
            document.querySelector('.countdown-timer').innerHTML = 
                '<div class="countdown-item" style="min-width: 100%;"><span class="countdown-number">Event Sedang Berlangsung!</span></div>';
        }
    }

    updateCountdown();
    setInterval(updateCountdown, 1000);
</script>

<script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.6.0/jquery.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/jquery.inputmask/5.0.6/jquery.inputmask.min.js"></script>
</body>
</html>