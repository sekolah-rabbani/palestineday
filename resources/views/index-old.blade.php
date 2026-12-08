<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Palestine Day 2025 - Solidaritas untuk Palestina</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary: #006633;
            --secondary: #009944;
            --accent: #CE1126;
            --palestine-red: #CE1126;
            --palestine-black: #000000;
            --palestine-white: #FFFFFF;
            --palestine-green: #007A3D;
            --light: #f5f5f5;
            --dark: #333333;
            --gray: #777777;
            --light-gray: #e0e0e0;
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

        /* Header & Navigation */
        header {
            background: rgba(255, 255, 255, 0.95);
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
            position: fixed;
            width: 100%;
            top: 0;
            z-index: 1000;
            transition: all 0.3s ease;
        }

        .header-container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 15px 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .logo {
            display: flex;
            align-items: center;
        }

        .logo img {
            height: 50px;
        }

        .logo-text {
            margin-left: 10px;
            font-weight: 700;
            font-size: 1.5rem;
            color: var(--palestine-green);
        }

        .logo-text span {
            color: var(--palestine-red);
        }

        nav ul {
            display: flex;
            list-style: none;
        }

        nav li {
            margin-left: 30px;
        }

        nav a {
            text-decoration: none;
            color: var(--dark);
            font-weight: 500;
            transition: color 0.3s ease;
            position: relative;
        }

        nav a:hover {
            color: var(--palestine-red);
        }

        nav a::after {
            content: '';
            position: absolute;
            width: 0;
            height: 2px;
            bottom: -5px;
            left: 0;
            background-color: var(--palestine-red);
            transition: width 0.3s ease;
        }

        nav a:hover::after {
            width: 100%;
        }

        .nav-cta {
            background: var(--palestine-red);
            color: white;
            padding: 10px 20px;
            border-radius: 30px;
            font-weight: 600;
            transition: all 0.3s ease;
        }

        .nav-cta:hover {
            background: #a50d1e;
            transform: translateY(-2px);
        }

        .mobile-menu {
            display: none;
            font-size: 1.5rem;
            cursor: pointer;
        }

        /* Hero Section */
        .hero {
            background: linear-gradient(rgba(0, 0, 0, 0.6), rgba(0, 0, 0, 0.6)), url('https://palestineday.sedekahrecehan.id/assets/images/banner_palestineday.png');
            background-size: cover;
            background-position: center;
            color: white;
            padding: 180px 20px 100px;
            text-align: center;
            position: relative;
        }

        .hero-content {
            max-width: 800px;
            margin: 0 auto;
        }

        .hero h1 {
            font-size: 3.5rem;
            font-weight: 800;
            margin-bottom: 20px;
            line-height: 1.2;
        }

        .hero p {
            font-size: 1.2rem;
            margin-bottom: 30px;
            opacity: 0.9;
        }

        .hero-buttons {
            display: flex;
            justify-content: center;
            gap: 20px;
            margin-top: 40px;
        }

        .btn {
            padding: 15px 30px;
            border-radius: 50px;
            font-weight: 600;
            text-decoration: none;
            display: inline-block;
            transition: all 0.3s ease;
            font-size: 1rem;
            border: none;
            cursor: pointer;
        }

        .btn-primary {
            background: var(--palestine-red);
            color: white;
        }

        .btn-primary:hover {
            background: #a50d1e;
            transform: translateY(-3px);
            box-shadow: 0 10px 20px rgba(206, 17, 38, 0.3);
        }

        .btn-secondary {
            background: transparent;
            color: white;
            border: 2px solid white;
        }

        .btn-secondary:hover {
            background: white;
            color: var(--dark);
            transform: translateY(-3px);
        }

        /* Countdown */
        .countdown {
            background: var(--palestine-green);
            color: white;
            padding: 40px 20px;
            text-align: center;
        }

        .countdown h2 {
            font-size: 2rem;
            margin-bottom: 30px;
        }

        .countdown-timer {
            display: flex;
            justify-content: center;
            gap: 20px;
            max-width: 600px;
            margin: 0 auto;
        }

        .countdown-item {
            background: rgba(255, 255, 255, 0.2);
            padding: 20px;
            border-radius: 10px;
            min-width: 100px;
        }

        .countdown-number {
            font-size: 2.5rem;
            font-weight: 700;
            display: block;
        }

        .countdown-label {
            font-size: 0.9rem;
            opacity: 0.9;
        }

        /* About Section */
        .section {
            padding: 100px 20px;
        }

        .section-title {
            text-align: center;
            margin-bottom: 60px;
        }

        .section-title h2 {
            font-size: 2.5rem;
            color: var(--palestine-green);
            margin-bottom: 15px;
            position: relative;
            display: inline-block;
        }

        .section-title h2::after {
            content: '';
            position: absolute;
            width: 80px;
            height: 4px;
            background: var(--palestine-red);
            bottom: -10px;
            left: 50%;
            transform: translateX(-50%);
        }

        .section-title p {
            max-width: 700px;
            margin: 0 auto;
            color: var(--gray);
            font-size: 1.1rem;
        }

        .container {
            max-width: 1200px;
            margin: 0 auto;
        }

        .about-content {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 50px;
            align-items: center;
        }

        .about-text h3 {
            font-size: 1.8rem;
            margin-bottom: 20px;
            color: var(--dark);
        }

        .about-text p {
            margin-bottom: 20px;
            color: var(--gray);
        }

        .about-image img {
            width: 100%;
            border-radius: 10px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
        }

        /* Activities Section */
        .activities {
            background: #f9f9f9;
        }

        .activities-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 30px;
        }

        .activity-card {
            background: white;
            border-radius: 10px;
            overflow: hidden;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.05);
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }

        .activity-card:hover {
            transform: translateY(-10px);
            box-shadow: 0 15px 30px rgba(0, 0, 0, 0.1);
        }

        .activity-image {
            height: 200px;
            overflow: hidden;
        }

        .activity-image img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform 0.5s ease;
        }

        .activity-card:hover .activity-image img {
            transform: scale(1.1);
        }

        .activity-content {
            padding: 25px;
        }

        .activity-content h3 {
            font-size: 1.3rem;
            margin-bottom: 10px;
            color: var(--dark);
        }

        .activity-content p {
            color: var(--gray);
            margin-bottom: 15px;
        }

        .activity-meta {
            display: flex;
            justify-content: space-between;
            color: var(--palestine-green);
            font-weight: 500;
        }

        /* Donation Section */
        .donation {
            background: linear-gradient(135deg, var(--palestine-green), #005a2b);
            color: white;
            text-align: center;
        }

        .donation h2 {
            color: white;
        }

        .donation h2::after {
            background: white;
        }

        .donation p {
            max-width: 800px;
            margin: 0 auto 40px;
            font-size: 1.1rem;
            opacity: 0.9;
        }

        .donation-cards {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 30px;
            margin-bottom: 50px;
        }

        .donation-card {
            background: rgba(255, 255, 255, 0.1);
            padding: 40px 20px;
            border-radius: 10px;
            backdrop-filter: blur(10px);
            transition: transform 0.3s ease;
        }

        .donation-card:hover {
            transform: translateY(-10px);
        }

        .donation-card i {
            font-size: 3rem;
            margin-bottom: 20px;
            color: var(--palestine-red);
        }

        .donation-card h3 {
            font-size: 1.5rem;
            margin-bottom: 15px;
        }

        .donation-card p {
            font-size: 0.9rem;
            margin-bottom: 0;
        }

        /* Gallery Section */
        .gallery-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 15px;
        }

        .gallery-item {
            position: relative;
            overflow: hidden;
            border-radius: 8px;
            height: 250px;
        }

        .gallery-item img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform 0.5s ease;
        }

        .gallery-item:hover img {
            transform: scale(1.1);
        }

        .gallery-overlay {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(206, 17, 38, 0.8);
            display: flex;
            justify-content: center;
            align-items: center;
            opacity: 0;
            transition: opacity 0.3s ease;
        }

        .gallery-item:hover .gallery-overlay {
            opacity: 1;
        }

        .gallery-overlay i {
            color: white;
            font-size: 2rem;
        }

        /* Footer */
        footer {
            background: var(--dark);
            color: white;
            padding: 80px 20px 30px;
        }

        .footer-content {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 40px;
            margin-bottom: 50px;
        }

        .footer-column h3 {
            font-size: 1.3rem;
            margin-bottom: 25px;
            position: relative;
            padding-bottom: 10px;
        }

        .footer-column h3::after {
            content: '';
            position: absolute;
            width: 50px;
            height: 3px;
            background: var(--palestine-red);
            bottom: 0;
            left: 0;
        }

        .footer-column p {
            margin-bottom: 20px;
            opacity: 0.8;
        }

        .footer-links {
            list-style: none;
        }

        .footer-links li {
            margin-bottom: 12px;
        }

        .footer-links a {
            color: white;
            text-decoration: none;
            opacity: 0.8;
            transition: opacity 0.3s ease;
        }

        .footer-links a:hover {
            opacity: 1;
            color: var(--palestine-red);
        }

        .social-links {
            display: flex;
            gap: 15px;
            margin-top: 20px;
        }

        .social-links a {
            display: flex;
            align-items: center;
            justify-content: center;
            width: 40px;
            height: 40px;
            background: rgba(255, 255, 255, 0.1);
            border-radius: 50%;
            color: white;
            transition: all 0.3s ease;
        }

        .social-links a:hover {
            background: var(--palestine-red);
            transform: translateY(-3px);
        }

        .footer-bottom {
            text-align: center;
            padding-top: 30px;
            border-top: 1px solid rgba(255, 255, 255, 0.1);
            opacity: 0.7;
            font-size: 0.9rem;
        }

        /* Responsive Design */
        @media (max-width: 992px) {
            .hero h1 {
                font-size: 2.8rem;
            }
            
            .about-content {
                grid-template-columns: 1fr;
            }
            
            .about-image {
                order: -1;
            }
        }

        @media (max-width: 768px) {
            nav ul {
                display: none;
            }
            
            .mobile-menu {
                display: block;
            }
            
            .hero h1 {
                font-size: 2.2rem;
            }
            
            .hero-buttons {
                flex-direction: column;
                align-items: center;
            }
            
            .btn {
                width: 100%;
                max-width: 300px;
            }
            
            .countdown-timer {
                flex-wrap: wrap;
            }
            
            .section {
                padding: 70px 20px;
            }
        }

        @media (max-width: 576px) {
            .hero {
                padding: 150px 20px 80px;
            }
            
            .hero h1 {
                font-size: 1.8rem;
            }
            
            .section-title h2 {
                font-size: 2rem;
            }
            
            .countdown-item {
                min-width: 80px;
                padding: 15px;
            }
            
            .countdown-number {
                font-size: 2rem;
            }
        }
    </style>
</head>
<body>
    <!-- Header & Navigation -->
    <header>
        <div class="header-container">
            <div class="logo">
                <img src="{{asset('assets/images/logo_palestine_day.png')}}" alt="Palestine Day">
                <div class="logo-text">Palestine<span>Day</span></div>
            </div>
            
            <nav>
                <ul>
                    <li><a href="#home">Beranda</a></li>
                    <li><a href="#about">Tentang</a></li>
                    <li><a href="#activities">Kegiatan</a></li>
                    <li><a href="#donation">Donasi</a></li>
                    <li><a href="#gallery">Galeri</a></li>
                    <li><a href="#contact">Kontak</a></li>
                    <li><a href="{{route('pendaftaran.form')}}" class="nav-cta">Daftar Sekarang</a></li>
                </ul>
            </nav>
            
            <div class="mobile-menu">
                <i class="fas fa-bars"></i>
            </div>
        </div>
    </header>

    <!-- Hero Section -->
    <section class="hero" id="home">
        <div class="hero-content">
            <h1>Bersama Untuk Palestina yang Lebih Baik</h1>
            <p>Mari bergabung dalam acara solidaritas Palestine Day 2025. Suarakan dukungan, berikan kontribusi, dan wujudkan harapan untuk masa depan Palestina.</p>
            <div class="hero-buttons">
                <a href="" class="btn btn-primary">Daftar Sekarang</a>
                <a href="#about" class="btn btn-secondary">Pelajari Lebih Lanjut</a>
            </div>
        </div>
    </section>

    <!-- Countdown Section -->
    <section class="countdown">
        <h2>Acara Akan Dimulai Dalam</h2>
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
    </section>

    <!-- About Section -->
    <section class="section" id="about">
        <div class="container">
            <div class="section-title">
                <h2>Tentang Palestine Day</h2>
                <p>Palestine Day adalah acara tahunan yang diselenggarakan untuk menunjukkan solidaritas dan dukungan terhadap perjuangan rakyat Palestina.</p>
            </div>
            
            <div class="about-content">
                <div class="about-text">
                    <h3>Membangun Kesadaran, Menebar Harapan</h3>
                    <p>Palestine Day 2025 akan menjadi wadah bagi masyarakat untuk menunjukkan dukungan terhadap perjuangan rakyat Palestina melalui berbagai kegiatan positif dan edukatif.</p>
                    <p>Acara ini bertujuan untuk meningkatkan kesadaran masyarakat tentang situasi di Palestina sekaligus mengumpulkan dana untuk program kemanusiaan.</p>
                    <p>Kami mengundang semua lapisan masyarakat untuk berpartisipasi dalam acara ini, baik sebagai peserta, relawan, maupun donatur.</p>
                    <a href="#activities" class="btn btn-primary">Lihat Kegiatan</a>
                </div>
                <div class="about-image">
                    <img src="https://images.unsplash.com/photo-1584824486537-52f60c9d8040?ixlib=rb-4.0.3&ixid=M3wxMjA3fDB8MHxwaG90by1wYWdlfHx8fGVufDB8fHx8fA%3D%3D&auto=format&fit=crop&w=1170&q=80" alt="About Palestine Day">
                </div>
            </div>
        </div>
    </section>

    <!-- Activities Section -->
    <section class="section activities" id="activities">
        <div class="container">
            <div class="section-title">
                <h2>Kegiatan Palestine Day</h2>
                <p>Berbagai kegiatan menarik telah kami persiapkan untuk menunjukkan solidaritas dan dukungan terhadap Palestina.</p>
            </div>
            
            <div class="activities-grid">
                <div class="activity-card">
                    <div class="activity-image">
                        <img src="https://images.unsplash.com/photo-1571019613454-1cb2f99b2d8b?ixlib=rb-4.0.3&ixid=M3wxMjA3fDB8MHxwaG90by1wYWdlfHx8fGVufDB8fHx8fA%3D%3D&auto=format&fit=crop&w=1170&q=80" alt="Fun Run">
                    </div>
                    <div class="activity-content">
                        <h3>Fun Run & Walk</h3>
                        <p>Ikuti lari santai dan jalan sehat dengan rute yang telah ditentukan. Terbuka untuk semua usia dengan kategori berbeda.</p>
                        <div class="activity-meta">
                            <span><i class="far fa-clock"></i> 06:00 - 09:00</span>
                            <span><i class="fas fa-users"></i> Semua Umur</span>
                        </div>
                    </div>
                </div>
                
                <div class="activity-card">
                    <div class="activity-image">
                        <img src="https://images.unsplash.com/photo-1511795409834-ef04bbd61622?ixlib=rb-4.0.3&ixid=M3wxMjA3fDB8MHxwaG90by1wYWdlfHx8fGVufDB8fHx8fA%3D%3D&auto=format&fit=crop&w=1169&q=80" alt="Bazaar">
                    </div>
                    <div class="activity-content">
                        <h3>Bazaar Kemanusiaan</h3>
                        <p>Temukan berbagai produk kreatif dengan nuansa Palestina. Hasil penjualan akan disumbangkan untuk program kemanusiaan.</p>
                        <div class="activity-meta">
                            <span><i class="far fa-clock"></i> 09:00 - 17:00</span>
                            <span><i class="fas fa-users"></i> Umum</span>
                        </div>
                    </div>
                </div>
                
                <div class="activity-card">
                    <div class="activity-image">
                        <img src="https://images.unsplash.com/photo-1505373877841-8d25f7d46678?ixlib=rb-4.0.3&ixid=M3wxMjA3fDB8MHxwaG90by1wYWdlfHx8fGVufDB8fHx8fA%3D%3D&auto=format&fit=crop&w=1112&q=80" alt="Seminar">
                    </div>
                    <div class="activity-content">
                        <h3>Seminar & Diskusi</h3>
                        <p>Dengarkan pembicara inspiratif dan ikuti diskusi mendalam tentang situasi terkini di Palestina dan solusi yang mungkin.</p>
                        <div class="activity-meta">
                            <span><i class="far fa-clock"></i> 10:00 - 12:00</span>
                            <span><i class="fas fa-users"></i> Dewasa</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Donation Section -->
    <section class="section donation" id="donation">
        <div class="container">
            <div class="section-title">
                <h2>Dukung Palestina</h2>
                <p>Bersama kita bisa memberikan dampak yang lebih besar. Pilih cara Anda untuk berkontribusi.</p>
            </div>
            
            <div class="donation-cards">
                <div class="donation-card">
                    <i class="fas fa-running"></i>
                    <h3>Ikut Acara</h3>
                    <p>Daftar sebagai peserta acara Palestine Day dan tunjukkan solidaritas Anda secara langsung.</p>
                </div>
                
                <div class="donation-card">
                    <i class="fas fa-hand-holding-usd"></i>
                    <h3>Donasi Langsung</h3>
                    <p>Berikan donasi Anda untuk mendukung program kemanusiaan dan pendidikan di Palestina.</p>
                </div>
                
                <div class="donation-card">
                    <i class="fas fa-hands-helping"></i>
                    <h3>Jadi Relawan</h3>
                    <p>Bergabunglah sebagai relawan dan bantu kesuksesan acara Palestine Day 2025.</p>
                </div>
            </div>
            
            <a href="" class="btn btn-primary">Daftar Sekarang</a>
        </div>
    </section>

    <!-- Gallery Section -->
    <section class="section" id="gallery">
        <div class="container">
            <div class="section-title">
                <h2>Galeri Kegiatan</h2>
                <p>Rekam momen dari acara Palestine Day sebelumnya yang penuh makna dan inspirasi.</p>
            </div>
            
            <div class="gallery-grid">
                <div class="gallery-item">
                    <img src="https://images.unsplash.com/photo-1551698618-1dfe5d97d256?ixlib=rb-4.0.3&ixid=M3wxMjA3fDB8MHxwaG90by1wYWdlfHx8fGVufDB8fHx8fA%3D%3D&auto=format&fit=crop&w=1170&q=80" alt="Gallery 1">
                    <div class="gallery-overlay">
                        <i class="fas fa-search-plus"></i>
                    </div>
                </div>
                
                <div class="gallery-item">
                    <img src="https://images.unsplash.com/photo-1542601906990-b4d3fb778b09?ixlib=rb-4.0.3&ixid=M3wxMjA3fDB8MHxwaG90by1wYWdlfHx8fGVufDB8fHx8fA%3D%3D&auto=format&fit=crop&w=1174&q=80" alt="Gallery 2">
                    <div class="gallery-overlay">
                        <i class="fas fa-search-plus"></i>
                    </div>
                </div>
                
                <div class="gallery-item">
                    <img src="https://images.unsplash.com/photo-1571019613454-1cb2f99b2d8b?ixlib=rb-4.0.3&ixid=M3wxMjA3fDB8MHxwaG90by1wYWdlfHx8fGVufDB8fHx8fA%3D%3D&auto=format&fit=crop&w=1170&q=80" alt="Gallery 3">
                    <div class="gallery-overlay">
                        <i class="fas fa-search-plus"></i>
                    </div>
                </div>
                
                <div class="gallery-item">
                    <img src="https://images.unsplash.com/photo-1511795409834-ef04bbd61622?ixlib=rb-4.0.3&ixid=M3wxMjA3fDB8MHxwaG90by1wYWdlfHx8fGVufDB8fHx8fA%3D%3D&auto=format&fit=crop&w=1169&q=80" alt="Gallery 4">
                    <div class="gallery-overlay">
                        <i class="fas fa-search-plus"></i>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer id="contact">
        <div class="container">
            <div class="footer-content">
                <div class="footer-column">
                    <h3>Palestine Day</h3>
                    <p>Acara solidaritas tahunan untuk menunjukkan dukungan terhadap perjuangan rakyat Palestina dan mengumpulkan dana untuk program kemanusiaan.</p>
                    <div class="social-links">
                        <a href="#"><i class="fab fa-facebook-f"></i></a>
                        <a href="#"><i class="fab fa-instagram"></i></a>
                        <a href="#"><i class="fab fa-twitter"></i></a>
                        <a href="#"><i class="fab fa-youtube"></i></a>
                    </div>
                </div>
                
                <div class="footer-column">
                    <h3>Link Cepat</h3>
                    <ul class="footer-links">
                        <li><a href="#home">Beranda</a></li>
                        <li><a href="#about">Tentang</a></li>
                        <li><a href="#activities">Kegiatan</a></li>
                        <li><a href="#donation">Donasi</a></li>
                        <li><a href="#gallery">Galeri</a></li>
                    </ul>
                </div>
                
                <div class="footer-column">
                    <h3>Kontak Kami</h3>
                    <ul class="footer-links">
                        <li><i class="fas fa-map-marker-alt"></i> Jakarta, Indonesia</li>
                        <li><i class="fas fa-phone"></i> +62 812 3456 7890</li>
                        <li><i class="fas fa-envelope"></i> info@palestineday.org</li>
                        <li><i class="far fa-clock"></i> Senin - Jumat: 9:00 - 17:00</li>
                    </ul>
                </div>
                
                <div class="footer-column">
                    <h3>Newsletter</h3>
                    <p>Dapatkan informasi terbaru tentang acara Palestine Day dengan berlangganan newsletter kami.</p>
                    <form>
                        <input type="email" placeholder="Email Anda" style="width: 100%; padding: 10px; margin-bottom: 10px; border-radius: 5px; border: 1px solid #ccc;">
                        <button type="submit" class="btn btn-primary" style="width: 100%;">Berlangganan</button>
                    </form>
                </div>
            </div>
            
            <div class="footer-bottom">
                <p>&copy; 2025 Palestine Day. All Rights Reserved. | Designed with <i class="fas fa-heart" style="color: var(--palestine-red);"></i> for Palestine</p>
            </div>
        </div>
    </footer>

    <script>
        // Countdown Timer
        function updateCountdown() {
            const eventDate = new Date('February 15, 2026 08:00:00').getTime();
            const now = new Date().getTime();
            const distance = eventDate - now;
            
            const days = Math.floor(distance / (1000 * 60 * 60 * 24));
            const hours = Math.floor((distance % (1000 * 60 * 60 * 24)) / (1000 * 60 * 60));
            const minutes = Math.floor((distance % (1000 * 60 * 60)) / (1000 * 60));
            const seconds = Math.floor((distance % (1000 * 60)) / 1000);
            
            document.getElementById('days').textContent = days.toString().padStart(2, '0');
            document.getElementById('hours').textContent = hours.toString().padStart(2, '0');
            document.getElementById('minutes').textContent = minutes.toString().padStart(2, '0');
            document.getElementById('seconds').textContent = seconds.toString().padStart(2, '0');
            
            if (distance < 0) {
                clearInterval(countdownInterval);
                document.querySelector('.countdown-timer').innerHTML = '<h3>Acara Telah Dimulai!</h3>';
            }
        }
        
        const countdownInterval = setInterval(updateCountdown, 1000);
        updateCountdown();
        
        // Smooth Scrolling
        document.querySelectorAll('a[href^="#"]').forEach(anchor => {
            anchor.addEventListener('click', function (e) {
                e.preventDefault();
                
                const targetId = this.getAttribute('href');
                if (targetId === '#') return;
                
                const targetElement = document.querySelector(targetId);
                if (targetElement) {
                    window.scrollTo({
                        top: targetElement.offsetTop - 80,
                        behavior: 'smooth'
                    });
                }
            });
        });
        
        // Header Scroll Effect
        window.addEventListener('scroll', function() {
            const header = document.querySelector('header');
            if (window.scrollY > 100) {
                header.style.background = 'rgba(255, 255, 255, 0.98)';
                header.style.boxShadow = '0 5px 20px rgba(0, 0, 0, 0.1)';
            } else {
                header.style.background = 'rgba(255, 255, 255, 0.95)';
                header.style.boxShadow = '0 2px 10px rgba(0, 0, 0, 0.1)';
            }
        });
        
        // Mobile Menu Toggle
        document.querySelector('.mobile-menu').addEventListener('click', function() {
            const nav = document.querySelector('nav ul');
            nav.style.display = nav.style.display === 'flex' ? 'none' : 'flex';
        });
    </script>
</body>
</html>