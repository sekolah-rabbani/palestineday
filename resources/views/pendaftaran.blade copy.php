<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <!-- Favicons -->
    <link href="{{ asset('assets/images/pl/icon.png') }}" rel="icon">
    <title>Formulir Pendaftaran - Palestine Day 2026</title>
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

        /* HEADER */
        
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



        /* Hero Section */
        .hero {
            /* Background baru */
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
        }

        .hero-content {
            max-width: 800px;
            margin: 0 auto;
        }

        .hero h1 {
            font-size: 2.3rem;
            font-weight: 800;
            margin-bottom: 15px;
            line-height: 1.2;
            text-shadow: 2px 2px 4px rgba(0, 0, 0, 0.5);
        }

        .hero p {
            font-size: 1.1rem;
            margin-bottom: 30px;
            opacity: 0.9;
            text-shadow: 1px 1px 2px rgba(0, 0, 0, 0.5);
        }

        /* Form Container */
        .form-container {
            max-width: 1000px;
            margin: 0 auto;
            padding: 50px 20px;
        }

        .form-card {
            background: white;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
            overflow: hidden;
            margin-bottom: 30px;
        }

        .form-header {
            background: linear-gradient(135deg, #CA8BFF, #FF76E6    );
            color: white;
            padding: 25px 30px;
            text-align: center;
        }

        .form-header h2 {
            font-size: 1.8rem;
            margin-bottom: 10px;
        }

        .form-header p {
            opacity: 0.9;
            font-size: 1rem;
        }

        .form-body {
            padding: 30px;
        }

        .form-section {
            margin-bottom: 40px;
            padding-bottom: 30px;
            border-bottom: 1px solid var(--light-gray);
        }

        .form-section:last-of-type {
            border-bottom: none;
            margin-bottom: 0;
            padding-bottom: 0;
        }

        .section-title {
            font-size: 1.4rem;
            color: var(--palestine-green);
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 2px solid var(--palestine-red);
            display: flex;
            align-items: center;
        }

        .section-title i {
            margin-right: 10px;
            color: var(--palestine-red);
        }

        .form-group {
            margin-bottom: 20px;
        }

        label {
            display: block;
            margin-bottom: 8px;
            font-weight: 500;
            color: var(--dark);
        }

        .required::after {
            content: " *";
            color: var(--danger);
        }

        .form-control {
            width: 100%;
            padding: 12px 15px;
            border: 1px solid var(--light-gray);
            border-radius: 8px;
            font-family: 'Poppins', sans-serif;
            font-size: 1rem;
            transition: all 0.3s ease;
        }

        .form-control:focus {
            outline: none;
            border-color: var(--palestine-green);
            box-shadow: 0 0 0 3px rgba(0, 122, 61, 0.2);
        }

        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 15px;
        }

        /* Participant Section */
        .participant-container {
            background-color: #f8f9fa;
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 20px;
            border-left: 4px solid var(--palestine-green);
        }

        .participant-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 15px;
        }

        .participant-title {
            font-weight: 600;
            color: var(--palestine-green);
            font-size: 1.1rem;
        }

        .remove-participant {
            background: var(--danger);
            color: white;
            border: none;
            border-radius: 5px;
            padding: 5px 10px;
            cursor: pointer;
            font-size: 0.9rem;
            display: flex;
            align-items: center;
            gap: 5px;
            transition: background 0.3s ease;
        }

        .remove-participant:hover {
            background: #bd2130;
        }

        .add-participant {
            background: var(--palestine-green);
            color: white;
            border: none;
            border-radius: 8px;
            padding: 12px 20px;
            cursor: pointer;
            font-size: 1rem;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto;
            transition: all 0.3s ease;
            gap: 8px;
        }

        .add-participant:hover {
            background: #005a2b;
            transform: translateY(-2px);
        }

        .participant-limit {
            text-align: center;
            margin-top: 10px;
            color: var(--gray);
            font-size: 0.9rem;
        }

        /* Donation Options */
        .donation-options {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(150px, 1fr));
            gap: 10px;
            margin-top: 10px;
        }

        .donation-option {
            background: white;
            border: 2px solid var(--light-gray);
            border-radius: 8px;
            padding: 15px;
            text-align: center;
            cursor: pointer;
            transition: all 0.3s ease;
            font-weight: 500;
        }

        .donation-option:hover {
            border-color: var(--palestine-green);
            transform: translateY(-2px);
        }

        .donation-option.selected {
            border-color: var(--palestine-green);
            background-color: rgba(0, 122, 61, 0.1);
            color: var(--palestine-green);
        }

        /* Voucher Section */
        .voucher-section {
            display: flex;
            gap: 10px;
        }

        .voucher-section .form-control {
            flex: 1;
        }

        .btn-apply {
            background: var(--palestine-green);
            color: white;
            border: none;
            border-radius: 8px;
            padding: 0 20px;
            cursor: pointer;
            transition: background 0.3s ease;
            font-weight: 500;
        }

        .btn-apply:hover {
            background: #005a2b;
        }

        /* Payment Summary */
        .review-summary {
            background: #f8f9fa;
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 20px;
        }

        .summary-title {
            font-size: 1.2rem;
            color: var(--palestine-green);
            margin-bottom: 15px;
            text-align: center;
        }

        .summary-item {
            display: flex;
            justify-content: space-between;
            padding: 10px 0;
            border-bottom: 1px solid var(--light-gray);
        }

        .summary-item:last-child {
            border-bottom: none;
            font-weight: 600;
            font-size: 1.1rem;
            color: var(--palestine-green);
        }

        .discount {
            color: var(--success);
        }

        /* Payment Options */
        .payment-options {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
            gap: 15px;
            margin-top: 15px;
        }

        .payment-option {
            border: 2px solid var(--light-gray);
            border-radius: 10px;
            padding: 20px;
            text-align: center;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .payment-option:hover {
            border-color: var(--palestine-green);
            transform: translateY(-3px);
        }

        .payment-option.selected {
            border-color: var(--palestine-green);
            background-color: rgba(0, 122, 61, 0.1);
        }

        .payment-logo {
            height: 40px;
            margin-bottom: 10px;
            color: var(--palestine-green);
        }

        .payment-instructions {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 8px;
            margin-top: 15px;
            font-size: 0.9rem;
        }

        /* Countdown */
        .countdown {
            background: var(--palestine-green);
            color: white;
            padding: 20px;
            border-radius: 10px;
            text-align: center;
            margin: 20px 0;
        }

        .countdown-timer {
            display: flex;
            justify-content: center;
            gap: 15px;
            margin-top: 10px;
        }

        .countdown-item {
            background: rgba(255, 255, 255, 0.2);
            padding: 15px;
            border-radius: 8px;
            min-width: 80px;
        }

        .countdown-number {
            font-size: 1.8rem;
            font-weight: 700;
            display: block;
        }

        .countdown-label {
            font-size: 0.8rem;
            opacity: 0.9;
        }

        /* Submit Button */
        .form-footer {
            text-align: center;
            margin-top: 30px;
        }

        .btn-submit {
            background: var(--palestine-red);
            color: white;
            border: none;
            border-radius: 50px;
            padding: 15px 40px;
            font-size: 1.1rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            display: inline-flex;
            align-items: center;
            gap: 10px;
        }

        .btn-submit:hover {
            background: #a50d1e;
            transform: translateY(-3px);
            box-shadow: 0 10px 20px rgba(206, 17, 38, 0.3);
        }

        .btn-submit:disabled {
            background: #cccccc;
            cursor: not-allowed;
            transform: none;
            box-shadow: none;
        }

        /* Alert Messages */
        .alert {
            font-size: 0.8rem;
            color: var(--danger);
            margin-top: 5px;
            display: block;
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


            /* RESPONSIVE */
            @media(max-width:1100px){
                .about{flex-direction:column; align-items:stretch}
                .about-left{order:2; margin-top:10px; justify-content:center}
                .about-right{order:1}
                .hero-visual img{height:520px; left:2%}
                .donation{flex-direction:column; text-align:center}
                .donation .left, .donation .right{max-width:100%}
            }
            @media(max-width:760px){
                header{padding:12px 5%}
                .hero-inner{padding:20px 5%}
                .hero-top-logo img{height:130px}
                .hero-visual img{height:420px; left:0}
                .countdown-wrap{width:92%}
                .racepack{grid-template-columns:repeat(2,1fr)}
                .rp-card{height:110px}
            }
            @media(max-width:420px){
                .hero-visual img{height:320px; opacity:0.98}
                .hero-date{font-size:18px}
                .time-val{font-size:22px}
            }

        /* Responsive Design */
        @media (max-width: 768px) {
            .form-row {
                grid-template-columns: 1fr;
            }
            
            .payment-options {
                grid-template-columns: 1fr;
            }
            
            .donation-options {
                grid-template-columns: 1fr 1fr;
            }
            
            nav ul {
                display: none;
            }
            
            .mobile-menu {
                display: block;
            }
            
            .hero {
                padding: 130px 20px 60px;
            }
            
            .hero h1 {
                font-size: 2rem;
            }
            
            .section-title {
                font-size: 1.2rem;
            }
            
            .countdown-timer {
                flex-wrap: wrap;
            }
            
            .countdown-item {
                min-width: 70px;
                padding: 10px;
            }
            
            .countdown-number {
                font-size: 1.5rem;
            }
        }

        @media (max-width: 576px) {
            .form-body {
                padding: 20px;
            }
            
            .form-header {
                padding: 20px;
            }
            
            .form-header h2 {
                font-size: 1.5rem;
            }
            
            .voucher-section {
                flex-direction: column;
            }
            
            .btn-apply {
                padding: 10px;
            }
        }

        /* Payment Modal Styles */
        .payment-modal .modal-content {
            border-radius: 16px;
            padding: 24px;
            box-shadow: 0 8px 24px rgba(0, 0, 0, 0.2);
        }

        .payment-modal .modal-header {
            border-bottom: none;
            padding-bottom: 0;
        }

        .payment-modal .modal-header h2 {
            font-size: 24px;
            font-weight: 600;
            color: #1a1a1a;
        }

        .payment-amount {
            background: #f8f9fa;
            padding: 16px;
            border-radius: 8px;
            margin-bottom: 20px;
            text-align: center;
        }

        .payment-amount label {
            font-size: 16px;
            color: #333;
            font-weight: 500;
        }

        .payment-amount span {
            font-size: 24px;
            font-weight: 700;
            color: #1a1a1a;
            display: block;
            margin-top: 8px;
        }

        .payment-section {
            margin-bottom: 16px;
        }

        .section-title {
            font-size: 18px;
            font-weight: 600;
            color: #333;
            cursor: pointer;
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 12px;
            background: #f8f9fa;
            border-radius: 8px;
            transition: background 0.3s;
        }

        .section-title:hover {
            background: #e9ecef;
        }

        .section-title::after {
            content: '▾';
            transition: transform 0.3s;
        }

        .section-title.active::after {
            transform: rotate(180deg);
        }

        .payment-options {
            max-height: 0;
            overflow: hidden;
            transition: max-height 0.3s ease-out;
        }

        .payment-options.active {
            max-height: 500px;
        }

        .payment-option {
            display: flex;
            align-items: center;
            padding: 12px;
            border-bottom: 1px solid #eee;
            cursor: pointer;
            transition: background 0.2s;
        }

        .payment-option:hover {
            background: #f1f3f5;
        }

        .payment-option img {
            width: 40px;
            height: 40px;
            margin-right: 12px;
            object-fit: contain;
        }

        .payment-option input[type="radio"] {
            margin-right: 8px;
        }

        .payment-option label {
            font-size: 16px;
            color: #333;
            flex-grow: 1;
        }

        .continue-btn {
            width: 100%;
            padding: 12px;
            background: #3498db;
            color: #fff;
            border: none;
            border-radius: 8px;
            font-size: 16px;
            font-weight: 600;
            transition: background 0.3s;
        }

        .continue-btn:hover {
            background: #2874b2;
        }

        @media (max-width: 480px) {
            .payment-modal .modal-content {
                padding: 16px;
            }

            .payment-modal .modal-header h2 {
                font-size: 20px;
            }

            .payment-amount span {
                font-size: 20px;
            }

            .section-title {
                font-size: 16px;
            }

            .payment-option img {
                width: 32px;
                height: 32px;
            }

            .payment-option label {
                font-size: 14px;
            }

            .continue-btn {
                font-size: 14px;
                padding: 10px;
            }
        }

        .btn:disabled {
                opacity: 0.6;
                cursor: not-allowed;
            }

            .fa-spinner {
                animation: spin 1s linear infinite;
            }

            @keyframes spin {
                0% { transform: rotate(0deg); }
                100% { transform: rotate(360deg); }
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

        /* Laptop Responsive (≤1439px) */
        @media (max-width: 1439px) {
            header {
                padding: 16px 14%;
            }
        }

        /* Standard Laptop / Small Desktop (≤1200px) */
        @media (max-width: 1200px) {
            header {
                padding: 14px 10%;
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
        }

        /* Small Mobile (≤480px) */
        @media (max-width: 480px) {
            header {
                padding: 10px 4%;
            }
            
            .logo img {
                height: 38px;
            }
        }
    </style>
</head>
<body>
   
        
    <header>
        <div class="logo">
            <a href="{{ url('/') }}">
                <img src="{{ asset('assets/images/pl/icon.png') }}" alt="logo">
            </a>
        </div>

        <div class="menu-wrapper">
            <button class="btn-daftar toggle-menu">Pendaftaran▸</button>
            <div class="dropdown-menu">
                <a href="{{ route('pendaftaran.histori') }}">Histori Pendaftaran</a>
            </div>
        </div>

        <button class="mobile-menu-btn">☰</button>
    </header>
    
    <!-- Mobile Menu - HANYA AKTIF DI MOBILE -->
    <div class="mobile-menu-overlay"></div>
    <div class="mobile-menu">
        <button class="close-menu">×</button>
        <div class="mobile-dropdown">
            <a href="{{ route('pendaftaran.histori') }}">Histori Pendaftaran</a>
        </div>
    </div>


    <!-- Hero Section -->
    <section class="hero">
        <div class="hero-content">
            <h1>Formulir Pendaftaran Puncak PalestineDay 2026</h1>
            <p>Bergabunglah dalam acara solidaritas untuk Palestina. Isi data diri Anda dengan lengkap dan benar.</p>
        </div>
    </section>

    <!-- Form Container -->
    <div class="form-container">
        <form action="{{route('simpan_pendaftaran')}}" method="POST" id="simpan_pendaftaran" class="form-card">
            @csrf
            
            <!-- Form Header -->
            <div class="form-header">
                <h2>Data Pendaftaran</h2>
                <p>Pastikan semua data yang Anda isi sudah benar sebelum submit</p>
            </div>
            
            <div class="form-body">
                <!-- Informasi Umum -->
                <div class="form-section">
                    <h3 class="section-title"><i class="fas fa-info-circle"></i> Informasi Umum</h3>
                    
                    <div class="form-group">
                        <label for="citySchool" class="required">Kota/Sekolah Rabbani</label>
                        
                        <select id="citySchool" name="city_school" class="form-control" required>
                            <option value="" disabled selected>-- Pilih Kota/Sekolah Rabbani --</option>
                            @foreach ($lokasi as $item)
                                <option value="{{ $item->kode_sekolah }}"> {{ $item->nama_sekolah }}</option>
                            @endforeach
                        </select>
                        <span class="alert" id="alertCitySchool"></span>
                    </div>
                
                    <div class="form-group">
                        <label for="category" class="required">Kategori</label>
                        <select id="category" name="category" class="form-control" required>
                            <option value="" disabled selected>-- Pilih Kategori --</option>
                            <option value="fun_run">Fun Run</option>
                            <option value="fun_walk">Fun Walk</option>
                        </select>
                        <span class="alert" id="alertCategory"></span>
                    </div>
                </div>

                <!-- Identitas Peserta -->
                <div class="form-section">
                    <h3 class="section-title"><i class="fas fa-users"></i> Identitas Peserta</h3>
                    
                    <div id="participants-container">
                        <!-- Peserta 1 -->
                        <div class="participant-container" data-index="1">
                            <div class="participant-header">
                                <span class="participant-title">Peserta 1</span>
                            </div>
                            
                            <div class="form-group">
                                <label for="name1" class="required">Nama Lengkap Peserta</label>
                                <input type="text" id="name1" name="participants[1][name]" class="form-control" placeholder="Masukkan nama lengkap" required>
                                <span class="alert" id="alertName1"></span>
                            </div>
                            
                            <div class="form-group">
                                <label for="address1" class="required">Alamat Lengkap</label>
                                <textarea id="address1" name="participants[1][address]" class="form-control" placeholder="Masukkan alamat lengkap" rows="2" required></textarea>
                                <span class="alert" id="alertAddress1"></span>
                            </div>
                            
                            <div class="form-row">
                                <div class="form-group">
                                    <label for="contact1" class="required">No. Kontak</label>
                                    <input type="tel" id="contact1" name="participants[1][contact]" class="form-control" placeholder="Contoh: 08123456789" minlength="10" maxlength="13" onkeypress="return /[0-9]/i.test(event.key)" required>
                                    <span class="alert" id="alertContact1"></span>
                                </div>
                                
                                <div class="form-group">
                                    <label for="emergencyContact1" class="required">No. Kontak Darurat</label>
                                    <input type="tel" id="emergencyContact1" name="participants[1][emergency_contact]" class="form-control" placeholder="Contoh: 08123456789" minlength="10" maxlength="13" onkeypress="return /[0-9]/i.test(event.key)" required>
                                    <span class="alert" id="alertEmergencyContact1"></span>
                                </div>
                            </div>
                            
                            <div class="form-row">
                                <div class="form-group">
                                    <label for="bloodType1" class="required">Golongan Darah</label>
                                    <select id="bloodType1" name="participants[1][blood_type]" class="form-control" required>
                                        <option value="" disabled selected>-- Pilih Golongan Darah --</option>
                                        <option value="A">A</option>
                                        <option value="B">B</option>
                                        <option value="AB">AB</option>
                                        <option value="O">O</option>
                                    </select>
                                    <span class="alert" id="alertBloodType1"></span>
                                </div>
                                
                                <div class="form-group">
                                    <label for="jersey1" class="required">Jersey</label>
                                    <select id="jersey1" name="participants[1][jersey]" class="form-control jersey-select" data-participant="1" required>
                                        <option value="" disabled selected>-- Pilih Jersey --</option>
                                        
                                        {{-- Tampilkan tanpa_jersey pertama --}}
                                        @foreach ($jerseys->where('alt_jersey', 'tanpa_jersey') as $jersey)
                                            <option value="{{ $jersey->id }}" 
                                                    data-alt="{{ $jersey->alt_jersey }}"
                                                    class="option-tanpa-jersey"
                                                    style="color: #dc3545; font-weight: bold;">
                                                {{ $jersey->nama_jersey }}
                                            </option>
                                        @endforeach
                                        
                                        {{-- Tampilkan jersey lainnya --}}
                                        @foreach ($jerseys->where('alt_jersey', '!=', 'tanpa_jersey') as $jersey)
                                            <option value="{{ $jersey->id }}" 
                                                    data-alt="{{ $jersey->alt_jersey }}"
                                                    class="option-jersey">
                                                {{ $jersey->nama_jersey }}
                                            </option>
                                        @endforeach
                                    </select>
                                    <span class="alert" id="alertJersey1"></span>
                                </div>
                            </div>
                            
                            <div class="form-group">
                                <label for="jerseySize1" class="required">Ukuran Jersey</label>
                                <select id="jerseySize1" name="participants[1][jersey_size]" class="form-control ukuran-select" data-participant="1" required>
                                    <option value="" disabled selected>-- Pilih Jersey terlebih dahulu --</option>
                                </select>
                                <span class="alert" id="alertJerseySize1"></span>
                            </div>
                        </div>
                    </div>
                    
                    <button type="button" id="add-participant" class="add-participant">
                        <i class="fas fa-plus"></i> Tambahkan Peserta Lainnya
                    </button>
                    <div class="participant-limit">Maksimal 5 peserta per pendaftaran</div>
                </div>

                <!-- Donasi dan Ringkasan -->
                <div class="form-section">
                    <h3 class="section-title"><i class="fas fa-donate"></i> Donasi dan Ringkasan</h3>
                    
                    <div class="form-group">
                        <label for="donation" class="required">Donasi Palestine Day</label>
                        <div class="donation-options">
                            <div class="donation-option" data-amount="50000">Rp 50.000</div>
                            <div class="donation-option" data-amount="100000">Rp 100.000</div>
                            <div class="donation-option" data-amount="150000">Rp 150.000</div>
                            <div class="donation-option" data-amount="200000">Rp 200.000</div>
                            <div class="donation-option" data-amount="custom">Lainnya</div>
                        </div>
                        <input type="number" id="donation" name="donation" min="0" placeholder="Masukkan jumlah donasi" class="form-control" style="display: none; margin-top: 10px;">
                        <span class="alert" id="alertDonation"></span>
                    </div>
                    
                    <div class="form-group">
                        <label>Kontribusi Operasional (opsional)</label>
                        <input id="operasional" name="operasional" type="number" class="form-control" value="">
                    </div>
                    
                    <div class="form-group">
                        <label for="voucher">Kode Voucher/No Handphone Orangtua</label>
                        <div class="voucher-section">
                            <input type="text" id="voucher" name="voucher" placeholder="Masukkan kode voucher" class="form-control">
                            <button type="button" id="apply-voucher" class="btn-apply">Terapkan</button>
                        </div>
                    </div>
                    
                    <div class="review-summary">
                        <div class="summary-title">Ringkasan Pembayaran</div>
                        
                        <div class="summary-item">
                            <span>Biaya Pendaftaran:</span>
                            <span id="registration-fee">Rp 100.000</span>
                        </div>
                        
                        <div class="summary-item">
                            <span>Donasi:</span>
                            <span id="donation-amount">Rp 0</span>
                        </div>
                        
                        <div class="summary-item">
                            <span>Kontribusi Operasional:</span>
                            <span id="operational-contribution">Rp 0</span>
                        </div>
                        
                        <div class="summary-item discount" id="voucher-discount-item" style="display: none;">
                            <span>Potongan Voucher:</span>
                            <span id="voucher-discount">- Rp 0</span>
                        </div>
                        
                        <div class="summary-item">
                            <span>Total:</span>
                            <span id="total-amount">Rp 120.000</span>
                        </div>
                    </div>
                </div>

                <!-- Pesan Doa -->
                <div class="form-section">
                    <h3 class="section-title"><i class="fas fa-hands-praying"></i> Pesan / Doa untuk Palestina</h3>
                    <div class="form-group">
                        <textarea class="form-control" id="doa" name="doa" placeholder="Tuliskan pesan atau doa Anda untuk Palestina (Optional)" rows="3"></textarea>
                    </div>
                </div>

                <!-- Persetujuan -->
                <div class="form-group">
                    <div style="display: flex; align-items: flex-start; gap: 10px;">
                        <input type="checkbox" id="check_setuju" name="check_setuju" style="margin-top: 5px;" onchange="oncheck()">
                        <label for="check_setuju" style="font-size: 0.9rem; color: var(--gray);">
                            saya dengan ini menyatakan bahwa data yang saya berikan adalah benar dan saya setuju untuk mengikuti <strong>Puncak Acara Palestine Day 2026</strong>
                        </label>
                    </div>
                    <span class="alert" id="alertCheckSetuju"></span>
                </div>

                <!-- Submit Button -->
                <div class="form-footer">
                    <button type="button" id="btn-lanjutkan" class="btn-submit" disabled>
                        <i class="fas fa-arrow-right"></i> Lanjutkan ke Pembayaran
                    </button>
                </div>
            </div>
        </form>
    </div>

    <input type="hidden" id="total-tagihan-input" name="total_tagihan_input" value="0">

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
    </script>

   <script>
    document.addEventListener('DOMContentLoaded', function() {
        // Fungsi untuk memuat ukuran jersey berdasarkan pilihan jersey    
        function loadUkuranJersey(jerseyId, participantIndex) {
            const ukuranSelect = document.getElementById(`jerseySize${participantIndex}`);
            
            if (!jerseyId) {
                ukuranSelect.innerHTML = '<option value="" disabled selected>-- Pilih Jersey terlebih dahulu --</option>';
                return;
            }

            // Show loading
            ukuranSelect.innerHTML = '<option value="" disabled selected>-- Memuat ukuran... --</option>';
            
            // Fetch ukuran jersey dari API
            fetch(`/api/ukuran-jersey/${jerseyId}`)
                .then(response => response.json())
                .then(data => {
                    if (data.length > 0) {
                        let options = '<option value="" disabled selected>-- Pilih Ukuran Jersey --</option>';
                        let foundZeroId = false;
                        
                        data.forEach(ukuran => {
                            const hargaSetelahDiskon = ukuran.harga_awal - (ukuran.harga_awal * ukuran.persen_diskon / 100);
                            
                            // Cek jika ukuran.id adalah 0
                            if (ukuran.id == 0) {
                                options += `<option value="${ukuran.id}" data-harga="${hargaSetelahDiskon}" selected>
                                    ${ukuran.ukuran}
                                </option>`;
                                foundZeroId = true;
                            } else {
                                options += `<option value="${ukuran.id}" data-harga="${hargaSetelahDiskon}">
                                    ${ukuran.ukuran}
                                </option>`;
                            }
                        });
                        
                        ukuranSelect.innerHTML = options;
                        
                        // Trigger change event jika ada yang ter-select
                        if (foundZeroId) {
                            ukuranSelect.dispatchEvent(new Event('change'));
                        }
                    } else {
                        ukuranSelect.innerHTML = '<option value="" disabled selected>-- Ukuran tidak tersedia --</option>';
                    }
                    updatePaymentSummary();
                })
                .catch(error => {
                    console.error('Error:', error);
                    ukuranSelect.innerHTML = '<option value="" disabled selected>-- Error memuat ukuran --</option>';
                });

                
        }

        // Event delegation untuk jersey select yang dinamis
        document.addEventListener('change', function(e) {
            if (e.target.classList.contains('jersey-select')) {
                const jerseyId = e.target.value;
                const participantIndex = e.target.getAttribute('data-participant');
                loadUkuranJersey(jerseyId, participantIndex);
            }
        });

        // Variabel global
        let participantCount = 1;
        let voucherApplied = false;
        let voucherDiscount = 0;
        let voucherData = null; 
        const registrationFee = 175000;
        const registrationFeeNoJersey = 100000;
        let operationalFee = 0;
        let donationAmount = 0;
        let totalTagihan = 0;
        let registrationFeeTotal = 0;
        
        // Elemen DOM
        const participantsContainer = document.getElementById('participants-container');
        const addParticipantBtn = document.getElementById('add-participant');
        const donationOptions = document.querySelectorAll('.donation-option');
        const donationInput = document.getElementById('donation');
        const operasionalInput = document.getElementById('operasional');
        const voucherInput = document.getElementById('voucher');
        const applyVoucherBtn = document.getElementById('apply-voucher');
        const btnLanjutkan = document.getElementById('btn-lanjutkan');
        const registrationForm = document.getElementById('simpan_pendaftaran');
        const checkSetuju = document.getElementById('check_setuju');

        // Update ringkasan pembayaran
        function updatePaymentSummary() {
            const registrationFeeElement = document.getElementById('registration-fee');
            const donationAmountElement = document.getElementById('donation-amount');
            const operationalContributionElement = document.getElementById('operational-contribution');
            const voucherDiscountElement = document.getElementById('voucher-discount');
            const voucherDiscountItem = document.getElementById('voucher-discount-item');
            const totalAmountElement = document.getElementById('total-amount');
            
            // HITUNG JUMLAH PESERTA DENGAN DAN TANPA JERSEY
            let pesertaDenganJersey = 0;
            let pesertaTanpaJersey = 0;
            // console.log(`Menghitung jersey untuk ${participantCount} peserta`);

            // Loop semua select jersey yang ada
            for (let i = 1; i <= participantCount; i++) {
                const jerseySelect = document.getElementById(`jersey${i}`);
                
                if (jerseySelect) {
                    const selectedOption = jerseySelect.options[jerseySelect.selectedIndex];
                    
                    // Debug: lihat apa yang ada di select
                    // console.log(`Peserta ${i}:`, {
                    //     value: jerseySelect.value,
                    //     selectedOption: selectedOption,
                    //     dataAlt: selectedOption ? selectedOption.getAttribute('data-alt') : null
                    // });
                    
                    if (selectedOption) {
                        const isTanpaJersey = selectedOption.getAttribute('data-alt') === 'tanpa_jersey';
                        
                        // HITUNG MESKIPUN BELUM DIPILIH (default)
                        if (isTanpaJersey) {
                            pesertaTanpaJersey++;
                            // console.log(`Peserta ${i}: TANPA JERSEY`);
                        } else if (jerseySelect.value) {
                            // Hanya hitung sebagai dengan jersey jika sudah dipilih
                            pesertaDenganJersey++;
                            // console.log(`Peserta ${i}: DENGAN JERSEY`);
                        } else {
                            // Jika belum dipilih, anggap sebagai DENGAN JERSEY (default)
                            pesertaDenganJersey++;
                            // console.log(`Peserta ${i}: BELUM DIPILIH, default DENGAN JERSEY`);
                        }
                    }
                }
            }

            // console.log(`Peserta dengan jersey: ${pesertaDenganJersey}, Peserta tanpa jersey: ${pesertaTanpaJersey}`);
            // HITUNG TOTAL BIAYA
            // Peserta dengan jersey: registrationFee = 175000
            // Peserta tanpa jersey: registrationFeeNoJersey = 100000
            registrationFeeTotal = (registrationFee * pesertaDenganJersey) + (registrationFeeNoJersey * pesertaTanpaJersey);

            
            // Hitung total biaya pendaftaran
            // registrationFeeTotal = registrationFee * participantCount;
            
            // Hitung diskon yang berlaku (maksimal sebesar registration fee)
            let effectiveDiscount = 0;
            if (voucherApplied && voucherDiscount > 0) {
                effectiveDiscount = Math.min(voucherDiscount, registrationFeeTotal);
            }
            
            // Update tampilan
            registrationFeeElement.textContent = `Rp ${registrationFeeTotal.toLocaleString('id-ID')}`;
            donationAmountElement.textContent = `Rp ${donationAmount.toLocaleString('id-ID')}`;
            operationalContributionElement.textContent = `Rp ${operationalFee.toLocaleString('id-ID')}`;

            if (voucherApplied && effectiveDiscount > 0) {
                voucherDiscountElement.textContent = `- Rp ${effectiveDiscount.toLocaleString('id-ID')}`;
                voucherDiscountItem.style.display = 'flex';
            } else {
                voucherDiscountItem.style.display = 'none';
            }

            // Total tagihan = (registration fee - diskon) + donation + operational
            totalTagihan = (registrationFeeTotal - effectiveDiscount) + donationAmount + operationalFee;
            totalAmountElement.textContent = `Rp ${totalTagihan.toLocaleString('id-ID')}`;
            
            // Update hidden input untuk form submission
            document.getElementById('total-tagihan-input').value = totalTagihan;
        }
        // Event listener untuk tombol lanjutkan
        btnLanjutkan.addEventListener('click', function() {
            if (validateForm()) {
                // Set nilai total tagihan ke form
                let totalTagihanInput = document.getElementById('total-tagihan');
                if (!totalTagihanInput) {
                    totalTagihanInput = document.createElement('input');
                    totalTagihanInput.type = 'hidden';
                    totalTagihanInput.name = 'total_tagihan';
                    totalTagihanInput.id = 'total-tagihan';
                    registrationForm.appendChild(totalTagihanInput);
                }
                totalTagihanInput.value = totalTagihan;

                // Submit form langsung ke /simpan
                this.disabled = true;
                this.innerHTML = `<i class="fas fa-spinner fa-spin"></i> Mengirim...`;
                registrationForm.submit();
            }
        });
        
        // Tambah peserta
        addParticipantBtn.addEventListener('click', function() {
            if (participantCount >= 5) {
                alert('Maksimal 5 peserta per pendaftaran');
                return;
            }
            
            participantCount++;
            
            const participantHTML = `
                <div class="participant-container" data-index="${participantCount}">
                    <div class="participant-header">
                        <span class="participant-title">Peserta ${participantCount}</span>
                        <button type="button" class="remove-participant">
                            <i class="fas fa-times"></i> Hapus
                        </button>
                    </div>
                    
                    <div class="form-group">
                        <label for="name${participantCount}" class="required">Nama Lengkap Peserta</label>
                        <input type="text" id="name${participantCount}" name="participants[${participantCount}][name]" class="form-control" placeholder="Masukkan nama lengkap" required>
                        <span class="alert" id="alertName${participantCount}"></span>
                    </div>
                    
                    <div class="form-group">
                        <label for="address${participantCount}" class="required">Alamat Lengkap</label>
                        <textarea id="address${participantCount}" name="participants[${participantCount}][address]" class="form-control" placeholder="Masukkan alamat lengkap" rows="2" required></textarea>
                        <span class="alert" id="alertAddress${participantCount}"></span>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="contact${participantCount}" class="required">No. Kontak</label>
                            <input type="tel" id="contact${participantCount}" name="participants[${participantCount}][contact]" class="form-control" placeholder="Contoh: 08123456789" minlength="10" maxlength="13" onkeypress="return /[0-9]/i.test(event.key)" required>
                            <span class="alert" id="alertContact${participantCount}"></span>
                        </div>
                        
                        <div class="form-group">
                            <label for="emergencyContact${participantCount}" class="required">No. Kontak Darurat</label>
                            <input type="tel" id="emergencyContact${participantCount}" name="participants[${participantCount}][emergency_contact]" class="form-control" placeholder="Contoh: 08123456789" minlength="10" maxlength="13" onkeypress="return /[0-9]/i.test(event.key)" required>
                            <span class="alert" id="alertEmergencyContact${participantCount}"></span>
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <select id="bloodType${participantCount}" name="participants[${participantCount}][blood_type]" class="form-control" required>
                                <option value="" disabled selected>-- Pilih Golongan Darah --</option>
                                <option value="A">A</option>
                                <option value="B">B</option>
                                <option value="AB">AB</option>
                                <option value="O">O</option>
                            </select>
                            <span class="alert" id="alertBloodType${participantCount}"></span>
                        </div>
                        
                        <div class="form-group">
                            <select id="jersey${participantCount}" name="participants[${participantCount}][jersey]" class="form-control jersey-select" data-participant="${participantCount}" required>
                                <option value="" disabled selected>-- Pilih Jersey --</option>

                                @foreach ($jerseys->where('alt_jersey', 'tanpa_jersey') as $jersey)
                                    <option value="{{ $jersey->id }}" 
                                            data-alt="{{ $jersey->alt_jersey }}"
                                            class="option-tanpa-jersey"
                                            style="color: #dc3545; font-weight: bold;">
                                        {{ $jersey->nama_jersey }}
                                    </option>
                                @endforeach
                                
                                {{-- Tampilkan jersey lainnya --}}
                                @foreach ($jerseys->where('alt_jersey', '!=', 'tanpa_jersey') as $jersey)
                                    <option value="{{ $jersey->id }}" 
                                            data-alt="{{ $jersey->alt_jersey }}"
                                            class="option-jersey">
                                        {{ $jersey->nama_jersey }}
                                    </option>
                                @endforeach
                            </select>
                            <span class="alert" id="alertJersey${participantCount}"></span>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <select id="jerseySize${participantCount}" name="participants[${participantCount}][jersey_size]" class="form-control ukuran-select" data-participant="${participantCount}" required>
                            <option value="" disabled selected>-- Pilih Jersey terlebih dahulu --</option>
                        </select>
                        <span class="alert" id="alertJerseySize${participantCount}"></span>
                    </div>
                </div>
            `;
            
            participantsContainer.insertAdjacentHTML('beforeend', participantHTML);
            
            // Tambah event listener untuk tombol hapus
            const newRemoveButton = participantsContainer.querySelector(`.participant-container[data-index="${participantCount}"] .remove-participant`);
            newRemoveButton.addEventListener('click', function() {
                const participantContainer = this.closest('.participant-container');
                participantContainer.remove();
                participantCount--;
                
                // Update nomor peserta
                const remainingContainers = document.querySelectorAll('.participant-container');
                remainingContainers.forEach((container, index) => {
                    const title = container.querySelector('.participant-title');
                    title.textContent = `Peserta ${index + 1}`;
                    
                    // Update data-index dan atribut data-participant
                    container.setAttribute('data-index', index + 1);
                    
                    // Update semua atribut data-participant dalam container ini
                    const jerseySelect = container.querySelector('.jersey-select');
                    const ukuranSelect = container.querySelector('.ukuran-select');
                    
                    if (jerseySelect) jerseySelect.setAttribute('data-participant', index + 1);
                    if (ukuranSelect) ukuranSelect.setAttribute('data-participant', index + 1);
                });
                updatePaymentSummary();
            });
            
            updatePaymentSummary();
        });
        
        // Pilihan donasi
        donationOptions.forEach(option => {
            option.addEventListener('click', function() {
                // Hapus kelas selected dari semua opsi
                donationOptions.forEach(opt => opt.classList.remove('selected'));
                
                // Tambah kelas selected ke opsi yang dipilih
                this.classList.add('selected');
                
                const amount = this.getAttribute('data-amount');
                
                if (amount === 'custom') {
                    donationInput.style.display = 'block';
                    donationInput.value = '';
                    donationInput.focus();
                } else {
                    donationInput.style.display = 'none';
                    donationInput.value = amount;
                    donationAmount = parseInt(amount);
                    updatePaymentSummary();
                }
            });
        });
        
        // Input donasi manual
        donationInput.addEventListener('input', function() {
            donationAmount = parseInt(this.value) || 0;
            updatePaymentSummary();
        });

        operasionalInput.addEventListener('input', function() {
            operationalFee = parseInt(this.value) || 0;
            updatePaymentSummary();
        });
        
        // Terapkan voucher dengan AJAX ke backend
        applyVoucherBtn.addEventListener('click', function() {
            const voucherCode = voucherInput.value.trim();
            
            if (voucherCode === '') {
                alert('Masukkan kode voucher');
                return;
            }

            // Tampilkan loading
            applyVoucherBtn.disabled = true;
            applyVoucherBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Memproses...';

            // Kirim request validasi voucher ke server
            fetch('/validasi-voucher', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                },
                body: JSON.stringify({
                    kode_voucher: voucherCode,
                    total_registration: registrationFee * participantCount,
                    participant_count: participantCount
                })
            })
            .then(response => response.json())
            .then(data => {
                applyVoucherBtn.disabled = false;
                applyVoucherBtn.innerHTML = 'Terapkan';

                if (data.success) {
                    voucherApplied = true;
                    voucherDiscount = data.diskon;
                    voucherData = data.voucher; // Simpan data voucher
                    
                    alert(`Voucher berhasil diterapkan! ${data.message}`);
                    updatePaymentSummary();
                } else {
                    voucherApplied = false;
                    voucherDiscount = 0;
                    alert(data.message);
                    updatePaymentSummary();
                }
            })
            .catch(error => {
                console.error('Error:', error);
                applyVoucherBtn.disabled = false;
                applyVoucherBtn.innerHTML = 'Terapkan';
                alert('Terjadi kesalahan saat memproses voucher');
            });
        });
        
        // Validasi form
        function validateForm() {
            let isValid = true;
            
            // Reset semua alert
            document.querySelectorAll('.alert').forEach(alert => {
                alert.textContent = '';
            });
            
            // Validasi informasi umum
            const citySchool = document.getElementById('citySchool');
            if (!citySchool.value) {
                document.getElementById('alertCitySchool').textContent = 'Pilih Kota/Sekolah Rabbani';
                isValid = false;
            }
            
            const category = document.getElementById('category');
            if (!category.value) {
                document.getElementById('alertCategory').textContent = 'Pilih Kategori';
                isValid = false;
            }
            
            // Validasi peserta
            for (let i = 1; i <= participantCount; i++) {
                const name = document.getElementById(`name${i}`);
                if (!name.value) {
                    document.getElementById(`alertName${i}`).textContent = 'Nama peserta wajib diisi';
                    isValid = false;
                }
                
                const address = document.getElementById(`address${i}`);
                if (!address.value) {
                    document.getElementById(`alertAddress${i}`).textContent = 'Alamat wajib diisi';
                    isValid = false;
                }
                
                const contact = document.getElementById(`contact${i}`);
                if (!contact.value) {
                    document.getElementById(`alertContact${i}`).textContent = 'No. Kontak wajib diisi';
                    isValid = false;
                }
                
                const emergencyContact = document.getElementById(`emergencyContact${i}`);
                if (!emergencyContact.value) {
                    document.getElementById(`alertEmergencyContact${i}`).textContent = 'No. Kontak Darurat wajib diisi';
                    isValid = false;
                }
                
                const bloodType = document.getElementById(`bloodType${i}`);
                if (!bloodType.value) {
                    document.getElementById(`alertBloodType${i}`).textContent = 'Pilih Golongan Darah';
                    isValid = false;
                }
                
                const jersey = document.getElementById(`jersey${i}`);
                if (!jersey.value) {
                    document.getElementById(`alertJersey${i}`).textContent = 'Pilih Jersey';
                    isValid = false;
                }
                
                const jerseySize = document.getElementById(`jerseySize${i}`);
                if (!jerseySize.value) {
                    document.getElementById(`alertJerseySize${i}`).textContent = 'Pilih Ukuran Jersey';
                    isValid = false;
                }
            }
            
            // Validasi donasi
            if (donationAmount === 0) {
                document.getElementById('alertDonation').textContent = 'Pilih atau masukkan jumlah donasi';
                isValid = false;
            }
            
            return isValid;
        }
        
        // Inisialisasi
        updatePaymentSummary();
    });
    
    // Fungsi untuk centang persetujuan
    function oncheck() {
        var status_check = document.getElementById('check_setuju').checked;
        var btnLanjutkan = document.getElementById('btn-lanjutkan');
        
        if (status_check) {
            btnLanjutkan.disabled = false;
        } else {
            btnLanjutkan.disabled = true;
        }
    }
</script>
</body>
</html>