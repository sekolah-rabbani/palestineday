<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <!-- Favicons -->
    <link href="{{ asset('assets/images/pl/icon.png') }}" rel="icon">
    <title>Pendaftaran Kedaluwarsa - Palestine Day 2026</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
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
            background-color: white;
            overflow-x: hidden;
        }

        /* CONTAINER UTAMA */
        .main-container-global {
            max-width: 480px !important;
            width: 100% !important;
            margin: 0 auto !important;
            position: relative;
            overflow: hidden;
            background: #fff;
        }

        
        /* HEADER */
        /* HEADER */
        header{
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
        
        /* Hidden saat scroll turun */
        header.hide {
            transform: translateX(-50%) translateY(-100%);
        }
        
        .logo img{
            height:58px; 
            display:block;
            transition: height 0.3s ease;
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
            transition: all 0.3s ease;
        }

        .btn-daftar:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 16px rgba(0,0,0,0.15);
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
            animation: fadeIn 0.2s ease;
        }

        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(-10px); }
            to { opacity: 1; transform: translateY(0); }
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

        /* Main Content */
        .main-content {
            margin-top: 120px;
            padding: 40px 12px;
            min-height: 60vh;
        }

        .error-container {
            max-width: 800px;
            margin: 0 auto;
            background: white;
            border-radius: 12px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
            overflow: hidden;
        }

        .error-header {
            background: linear-gradient(135deg, var(--danger), #c82333);
            color: white;
            padding: 40px 30px;
            text-align: center;
        }

        .error-icon {
            font-size: 4rem;
            margin-bottom: 20px;
        }

        .error-title {
            font-size: 2.2rem;
            font-weight: 700;
            margin-bottom: 10px;
        }

        .error-subtitle {
            font-size: 1.1rem;
            opacity: 0.9;
        }

        .error-body {
            padding: 40px 20px;
        }

        .error-message {
            background: #fff3cd;
            border: 1px solid #ffeaa7;
            border-radius: 8px;
            padding: 20px;
            margin-bottom: 30px;
        }

        .error-message h4 {
            color: #856404;
            margin-bottom: 10px;
            font-size: 1.2rem;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .error-message p {
            color: #856404;
            margin: 0;
            line-height: 1.6;
        }

        .detail-card {
            background: #f8f9fa;
            border-radius: 8px;
            padding: 25px;
            margin-bottom: 30px;
        }

        .detail-card h5 {
            color: var(--dark);
            margin-bottom: 20px;
            font-size: 1.1rem;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .detail-table {
            width: 100%;
            border-collapse: collapse;
        }

        .detail-table td {
            padding: 12px 0;
            border-bottom: 1px solid var(--light-gray);
        }

        .detail-table td:first-child {
            font-weight: 600;
            width: 40%;
            color: var(--gray);
        }

        .action-buttons {
            display: flex;
            gap: 15px;
            justify-content: center;
            flex-wrap: wrap;
        }

        .btn {
            padding: 12px 30px;
            border: none;
            border-radius: 8px;
            font-weight: 600;
            cursor: pointer;
            font-size: 1rem;
            transition: all 0.3s ease;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-width: 160px;
        }

        .btn-primary {
            background: var(--primary);
            color: white;
        }

        .btn-secondary {
            background: var(--light-gray);
            color: var(--dark);
        }

        .btn-primary:hover {
            background: var(--secondary);
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(0, 102, 51, 0.3);
        }

        .btn-secondary:hover {
            background: #d0d0d0;
            transform: translateY(-2px);
        }

        .btn i {
            margin-right: 8px;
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
            
            .main-container-global {
            box-shadow: 0 0 20px rgba(0,0,0,0.1);
            min-height: 100vh;
            }

            .countdown-wrap{
            margin-top: 280px !important; /* Sesuaikan agar tidak tertimpa */
            }

            .hero-visual{
            right: -5%;
            bottom: 3%;
            opacity: 0.88;
            }
            
            .hero-top-logo img{
            height: 140px !important;
            }
        }
    </style>
</head>
<body>
<div class="main-container-global">    <!-- Header -->
    <header>
        <div class="logo">
            <a href="{{ route('pld2025.home') }}">
                <img src="{{ asset('assets/images/pl/icon.png') }}" alt="logo">
            </a>
        </div>

        <!-- <div class="menu-wrapper">
            <button class="btn-daftar toggle-menu">Pendaftaran▸</button>
            <div class="dropdown-menu">
                <a href="{{ route('pld2025.pendaftaran.form') }}">Daftar Sekarang</a>
                <a href="{{ route('pld2025.pendaftaran.histori') }}">Histori Pendaftaran</a>
            </div>
        </div> -->

        <!-- <button class="mobile-menu-btn">☰</button> -->
    </header>

    <!-- Mobile Menu -->
    <!-- <div class="mobile-menu-overlay"></div>
    <div class="mobile-menu">
        <button class="close-menu">×</button>
        <div class="mobile-dropdown">
            <a href="{{ route('pld2025.pendaftaran.form') }}">Daftar Sekarang</a>
            <a href="{{ route('pld2025.pendaftaran.histori') }}">Histori Pendaftaran</a>
        </div>
    </div> -->

    <!-- Main Content -->
    <div class="main-content">
        <div class="error-container">
            <div class="error-header">
                <div class="error-icon">
                    <i class="fas fa-clock"></i>
                </div>
                <h1 class="error-title">Pendaftaran Kedaluwarsa</h1>
                <p class="error-subtitle">Masa berlaku pendaftaran telah habis</p>
            </div>

            <div class="error-body">
                <div class="error-message">
                    <h4><i class="fas fa-exclamation-triangle"></i> Informasi</h4>
                    <p>{{ $errorMessage }}</p>
                </div>

                <div class="detail-card">
                    <h5><i class="fas fa-info-circle"></i> Detail Pendaftaran</h5>
                    <table class="detail-table">
                        <tr>
                            <td>ID Pendaftaran</td>
                            <td><strong>{{ $pendaftaran->id_pendaftaran }}</strong></td>
                        </tr>
                        <tr>
                            <td>Status Pembayaran</td>
                            <td>
                                <span style="color: var(--danger); font-weight: 600;">
                                    {{ $pendaftaran->status_bayar }}
                                </span>
                            </td>
                        </tr>
                        <tr>
                            <td>Tanggal Pendaftaran</td>
                            <td>{{ $pendaftaran->created_at->format('d F Y H:i') }}</td>
                        </tr>
                        <tr>
                            <td>Durasi</td>
                            <td>{{ $pendaftaran->created_at->diffForHumans() }}</td>
                        </tr>
                    </table>
                </div>

                <div class="action-buttons">
                    <a href="{{ route('pld2025.pendaftaran.form') }}" class="btn btn-primary">
                        <i class="fas fa-plus"></i>Daftar Ulang
                    </a>
                    <a href="{{ route('pld2025.home') }}" class="btn btn-secondary">
                        <i class="fas fa-home"></i>Kembali ke Beranda
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- Footer -->
    <footer class="footer-gabung">
        <div class="footer-content">
            <div class="footer-left">
                <img src="/public/assets/images/pl/logo_all.png" alt="logo" class="footer-logo">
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
</div>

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

        // Mobile menu functionality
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

        // Smooth scroll behavior for anchor links
        document.querySelectorAll('a[href^="#"]').forEach(anchor => {
            anchor.addEventListener('click', function (e) {
                e.preventDefault();
                document.querySelector(this.getAttribute('href')).scrollIntoView({
                    behavior: 'smooth'
                });
            });
        });
    </script>
</body>
</html>