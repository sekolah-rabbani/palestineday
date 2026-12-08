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
        }

        /* HEADER - DIPUSATKAN DI LAYAR BESAR */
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
            padding: 50px 8px;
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
            display: column;
            grid-template-columns: 1fr 1fr;
            gap: 15px;
        }

        /* Participant Section */
        .participant-container {
            background-color: #f8f9fa;
            padding: 16px;
            border-radius: 10px;
            margin-bottom: 20px;
            border-left: 4px solid var(--palestine-green);
        }

        .participant-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 12px;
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

        /* Summary item styling */
        .summary-item {
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            padding: 10px 0;
            border-bottom: 1px solid var(--light-gray);
            align-items: flex-start;
        }

        .summary-item:last-child {
            border-bottom: none;
        }

        /* Tambahkan di bagian style CSS */
        .summary-main {
            display: flex;
            justify-content: space-between;
            width: 100%;
            align-items: center;
        }

        .summary-detail {
            font-size: 0.85rem;
            color: var(--gray);
            margin-top: 6px;
            padding-left: 12px;
            border-left: 2px solid var(--palestine-green);
            width: 100%;
            background: rgba(0, 122, 61, 0.05);
            padding: 6px 10px;
            border-radius: 4px;
        }

        .summary-detail .detail-item {
            display: flex;
            justify-content: space-between;
            margin-bottom: 3px;
        }

        .summary-detail .detail-item:last-child {
            margin-bottom: 0;
        }

        .summary-item.total-item {
            font-weight: 600;
            font-size: 1.1rem;
            color: var(--palestine-green);
            border-top: 2px solid var(--light-gray);
            padding-top: 15px;
            margin-top: 5px;
        }

        /* Update CSS untuk voucher discount */
        .discount.summary-item {
            display: flex;
            flex-direction: column;
            align-items: flex-start;
        }

        .discount .summary-main {
            display: flex;
            justify-content: space-between;
            width: 100%;
            color: var(--success);
        }

        .discount {
            color: var(--success);
        }

        /* Hapus border bottom untuk item yang punya detail */
        .summary-item:has(.summary-detail[style*="display: block"]) {
            border-bottom: none;
            padding-bottom: 5px;
        }

        /* Item setelah detail summary */
        .summary-item:has(.summary-detail[style*="display: block"]) + .summary-item {
            border-top: 1px solid var(--light-gray);
            padding-top: 15px;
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

        .alert-b {
            font-size: 0.8rem;
            color: #ff8800ff;
            margin-top: 5px;
            display: block;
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
        <!-- <a href="{{ route('pld2025.pendaftaran.form') }}">Daftar Sekarang</a> -->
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


    <!-- Hero Section -->
    <section class="hero">
        <div class="hero-content">
            <h1>Formulir Pendaftaran Puncak PalestineDay 2026</h1>
            <p>Bergabunglah dalam acara solidaritas untuk Palestina. Isi data diri Anda dengan lengkap dan benar.</p>
        </div>
    </section>

    <!-- Form Container -->
    <div class="form-container">
        <form action="{{route('pld2025.simpan_pendaftaran')}}" method="POST" id="simpan_pendaftaran" class="form-card">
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
                        
                        <select id="citySchool" name="city_school" class="form-control location-select" required>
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
                            <option value="" disabled selected>-- Pilih Lokasi terlebih dahulu --</option>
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
                                    <div class="alert alert-info mb-2 p-2">
                                        <i class="fab fa-whatsapp-square mr-1" style="color: #25D366;"></i>
                                        <span class="d-block"><strong>Perhatian:</strong> Informasi akan dikirim via WhatsApp</span>
                                        <span class="d-block mt-1"><small>Pastikan nomor aktif untuk menerima info acara</small></span>
                                    </div>
                                    <label for="contact1" class="required">No. Kontak</label>
                                    <input type="tel" id="contact1" name="participants[1][contact]" class="form-control" 
                                        placeholder="Contoh: 08123456789"
                                        minlength="10"
                                        maxlength="13"
                                        pattern="[0-9]*"
                                        onkeypress="return /[0-9]/i.test(event.key)"
                                        inputmode="numeric"
                                        oninput="this.value = this.value.replace(/[^0-9]/g,'')" required>
                                    <span class="alert" id="alertContact1"></span>
                                </div>
                                
                                <div class="form-group">
                                    <label for="emergencyContact1" class="required">No. Kontak Darurat</label>
                                    <input type="tel" id="emergencyContact1" name="participants[1][emergency_contact]" class="form-control" placeholder="Contoh: 08123456789" minlength="10" maxlength="13" onkeypress="return /[0-9]/i.test(event.key)" required>
                                    <span class="alert" id="alertEmergencyContact1"></span>
                                </div>
                            </div>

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
                                
                                <!-- Untuk Pendaftaran Tanpa Racepack -->
                                 <!-- <div class="alert-b alert-primary mb-2 p-2">
                                    <i class="fa-solid fa-circle-exclamation"></i>
                                    <span class="d-block"><strong>Perhatian:</strong> Pendaftaran + Racepack telah ditutup</span><br>
                                    <span class="d-block mt-1"><small>Saat ini anda tetap dapat mendaftar tanpa Racepack/Jersey</small></span>
                                </div> -->
                                <label for="racepack1" class="required">Dengan Racepack</label>
                                <select id="racepack1"
                                        name="participants[1][racepack]"
                                        class="form-control racepack-select"
                                        data-participant="1"
                                        required>
                                    <!-- DEFAULT -->
                                    <option value="" disabled selected>-- Pilih --</option>
                                    <option value="ya" data-alt="dengan_jersey">Ya</option>
                                    <option value="tidak" data-alt="tanpa_jersey">Tidak</option>

                                    <!-- Untuk Pendaftaran Tanpa Racepack -->
                                    <!-- <option value="" disabled selected>-- Pilih --</option>
                                    <option value="tidak" data-alt="tanpa_jersey" selected>Tidak</option> -->
                                </select>
                                <span class="alert" id="alertRacepack1"></span>
                            </div>

                            <div class="jersey-section" id="jerseySection1" style="display:none;">
                                <div class="form-group">
                                    <label for="tipeJersey1" class="required">Tipe Jersey</label>
                                    <select id="tipeJersey1"
                                            class="form-control tipe-jersey-select"
                                            data-participant="1">
                                        <option value="" disabled selected>-- Pilih Tipe Jersey --</option>
                                        <option value="panjang">Lengan Panjang</option>
                                        <option value="pendek">Lengan Pendek</option>
                                    </select>
                                </div>

                                <div class="form-group">
                                    <label for="jersey1" class="required">Jersey</label>
                                    <select id="jersey1" name="participants[1][jersey]" class="form-control jersey-select" data-participant="1" required>
                                        <option value="" disabled selected>-- Pilih Tipe terlebih dahulu --</option>
                                    </select>
                                    <span class="alert" id="alertJersey1"></span>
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
                        <input type="text" id="donation" name="donation" min="0" placeholder="Masukkan jumlah donasi" class="form-control" style="display: none; margin-top: 10px;">
                        <span class="alert" id="alertDonation"></span>
                    </div>
                    
                    <div class="form-group">
                        <label>Kontribusi Operasional (opsional)</label>
                        <input id="operasional" name="operasional" type="text" class="form-control" value="">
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
                            <div class="summary-main">
                                <span>Biaya Pendaftaran:</span>
                                <span id="registration-fee">Rp 185.000</span>
                            </div>
                            <div class="summary-detail" id="registration-detail" style="display: none;">
                                <!-- Detail peserta akan ditampilkan di sini -->
                            </div>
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
                            <div class="summary-main">
                                <span>Potongan Voucher:</span>
                                <span id="voucher-discount">- Rp 0</span>
                            </div>
                            <div class="summary-detail" id="voucher-detail" style="display: none;">
                                <!-- Detail voucher akan ditampilkan di sini -->
                            </div>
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
document.addEventListener('DOMContentLoaded', function () {
    Swal.fire({
    icon: 'warning',
    title: 'Informasi Penting',
    html: `
        <div style="text-align: left; line-height: 1.6; font-size: 14px;">
            <p>⚙️Saat ini terdapat <i><strong>gangguan</strong> pada sistem notifikasi <strong>WhatsApp</strong></i> kami.</p>
            <br>
            
            <p>Anda <strong>mungkin tidak langsung menerima pesan WA</strong> setelah pendaftaran.</p>
            <br>
            
            <p>Tenang, pesan akan dikirim secara berkala saat server sudah membaik.</p>
            
            <hr style="margin: 15px 0;">
            
            <p><strong>Jika dalam 2 hari sudah bayar tapi belum dapat pesan:</strong></p>
            <p>💬 Hubungi via WA: <strong>0851-1779-5472</strong><br>
            <small>(Admin Palestine Day 2026)</small></p>
            
            <p class="text-muted" style="font-size: 12px; margin-top: 10px;">
                <i>Informasi Racepack & Refreshment akan dikirim via WA</i>
            </p>
        </div>
    `,
    confirmButtonText: 'Mengerti',
    confirmButtonColor: '#d33',
    allowOutsideClick: false,
    width: '450px',
    customClass: {
        popup: 'custom-swal-popup'
    }
});
});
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
document.addEventListener('change', function (e) {

    /* ==============================
       DENGAN RACEPACK
    ============================== */
    if (e.target.classList.contains('racepack-select')) {
        const idx = e.target.dataset.participant;
        const section = document.getElementById('jerseySection' + idx);

        if (e.target.value === 'ya') {
            section.style.display = 'block';

            // tampilkan SEMUA jersey (reset filter)
            section.querySelectorAll('.jersey-select option').forEach(opt => {
                opt.style.display = 'block';
            });

        } else {
            section.style.display = 'none';

            // reset semua field jersey
            section.querySelectorAll('select').forEach(s => s.selectedIndex = 0);
        }
       
    }

    /* ==============================
       TIPE JERSEY → FILTER JERSEY
    ============================== */
    if (e.target.classList.contains('tipe-jersey-select')) {
        const idx = e.target.dataset.participant;
        const tipe = e.target.value; // panjang / pendek
        const jerseySelect = document.getElementById('jersey' + idx);

        Array.from(jerseySelect.options).forEach(opt => {
            if (!opt.value) return;

            const alt = opt.dataset.alt || '';

            // FILTER hanya SETELAH tipe dipilih
            opt.style.display = tipe
                ? alt.includes(tipe)
                : 'block';
        });

        jerseySelect.selectedIndex = 0;
    }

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
    </script>

    <script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.6.0/jquery.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jquery.inputmask/5.0.6/jquery.inputmask.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.all.min.js"></script>
    <script>
    document.addEventListener('DOMContentLoaded', function() {
        // Fungsi untuk memuat ukuran jersey berdasarkan pilihan jersey    
        function loadKategoriPendaftaran(kode_lokasi) {
            const category = document.getElementById(`category`);
            
            if (!kode_lokasi) {
                category.innerHTML = '<option value="" disabled selected>-- Pilih Lokasi dahulu --</option>';
                return;
            }

            // Show loading
            category.innerHTML = '<option value="" disabled selected>-- Memuat kategori... --</option>';
            
            // Fetch ukuran jersey dari API
            // route('pld2025.home') menghasilkan tepat "/pld2025" — dipakai
            // sebagai pangkal alamat supaya seluruh panggilan di file ini ikut
            // berpindah sendiri kalau prefix halaman 2025 berubah lagi.
            fetch(`{{ route('pld2025.home') }}/api/kategori-pendaftaran/${kode_lokasi}`)
                .then(response => response.json())
                .then(data => {
                    if (data.length > 0) {
                        let options = '<option value="" disabled selected>-- Pilih Kategori --</option>';
                        data.forEach(kategori => {
                             options += `<option value="${kategori.type}">
                                    ${kategori.type_label} (${kategori.jarak_formatted})
                                </option>`;
                        });
                        
                       

                        category.innerHTML = options;
                        
                    } else {
                        category.innerHTML = '<option value="" disabled selected>-- Kategori tidak tersedia --</option>';
                    }
                    updatePaymentSummary();
                })
                .catch(error => {
                    console.error('Error:', error);
                    category.innerHTML = '<option value="" disabled selected>-- Error memuat kategori --</option>';
                });
        }

        function loadJenisJersey(tipe, participantIndex) {
            const jerseySelect = document.getElementById(`jersey${participantIndex}`);
            
            if (!tipe) {
                jerseySelect.innerHTML = '<option value="" disabled selected>-- Pilih Tipe terlebih dahulu --</option>';
                return;
            }

            // Show loading
            jerseySelect.innerHTML = '<option value="" disabled selected>-- Memuat jersey... --</option>';
            
            // Fetch ukuran jersey dari API
            fetch(`{{ route('pld2025.home') }}/api/jenis-jersey/${tipe}`)
                .then(response => response.json())
                .then(data => {
                    if (data.length > 0) {
                        let options = '<option value="" disabled selected>-- Pilih Jersey --</option>';
                        data.forEach(jersey => {
                             options += `<option value="${jersey.id}" data-alt="${jersey.alt_jersey}">
                                    ${jersey.nama_jersey}
                                </option>`;
                        });
                        
                       

                        jerseySelect.innerHTML = options;
                        
                    } else {
                        jerseySelect.innerHTML = '<option value="" disabled selected>-- Jersey tidak tersedia --</option>';
                    }
                    updatePaymentSummary();
                })
                .catch(error => {
                    console.error('Error:', error);
                    jerseySelect.innerHTML = '<option value="" disabled selected>-- Error memuat jersey --</option>';
                });
        }

        function loadUkuranJersey(jerseyId, participantIndex) {
            const ukuranSelect = document.getElementById(`jerseySize${participantIndex}`);
            
            if (!jerseyId) {
                ukuranSelect.innerHTML = '<option value="" disabled selected>-- Pilih Jersey terlebih dahulu --</option>';
                return;
            }

            // Show loading
            ukuranSelect.innerHTML = '<option value="" disabled selected>-- Memuat ukuran... --</option>';
            
            // Fetch ukuran jersey dari API
            fetch(`{{ route('pld2025.home') }}/api/ukuran-jersey/${jerseyId}`)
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

        document.addEventListener('change', function(e) {
            if (e.target.classList.contains('tipe-jersey-select')) {
                const tipe = e.target.value;
                const participantIndex = e.target.getAttribute('data-participant');
                loadJenisJersey(tipe, participantIndex);
            }
        });

        document.addEventListener('change', function(e) {
            if (e.target.classList.contains('location-select')) {
                const kode_lokasi = e.target.value;
                loadKategoriPendaftaran(kode_lokasi);
            }
        });

        document.addEventListener('change', function(e) {
            if (e.target.classList.contains('racepack-select')) {
                if (voucherApplied) {
                    validateVoucher();
                } else {
                    updatePaymentSummary();
                }
            }
        });

        // Variabel global
        let participantCount = 1;
        let participantRP = 0;
        let participantOnly = 0;
        let voucherApplied = false;
        let voucherDiscount = 0;
        let voucherData = null; 
        let voucherJenis = null; 
        let diskonRaw = null; 
        const registrationFee = 185000;
        const registrationFeeNoJersey = 60000;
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

        if (voucherInput) {
            // Event listener untuk input
            voucherInput.addEventListener('input', function(e) {
                // Ambil nilai input
                let value = e.target.value;
                
                // Ubah semua huruf menjadi KAPITAL
                value = value.toUpperCase();
                
                // Kembalikan nilai yang sudah diubah
                e.target.value = value;
            });
            
            // Optional: Untuk paste event juga
            voucherInput.addEventListener('paste', function(e) {
                // Tunggu sebentar agar paste selesai
                setTimeout(() => {
                    let value = e.target.value;
                    value = value.toUpperCase();
                    e.target.value = value;
                }, 0);
            });
        }

        // Fungsi untuk format currency dengan titik
        function formatCurrency(value) {
            if (!value) return '';
            // Pastikan value adalah string
            const numStr = value.toString();
            // Hapus semua karakter non-digit
            const cleaned = numStr.replace(/\D/g, '');
            if (!cleaned) return '';
            // Format dengan titik setiap 3 digit dari belakang
            return cleaned.replace(/\B(?=(\d{3})+(?!\d))/g, ".");
        }

        // Fungsi untuk mengubah string currency ke angka
        function parseCurrency(value) {
            if (!value) return 0;
            // Hapus semua titik
            const numStr = value.toString().replace(/\./g, '');
            return parseInt(numStr) || 0;
        }

         // Format donasi input ketika tampil
        function setupDonationInput() {
            const donationInput = document.getElementById('donation');
            if (donationInput) {
                // Format saat input
                donationInput.addEventListener('input', function(e) {
                    let value = e.target.value.replace(/\D/g, '');
                    donationAmount = parseInt(value) || 0;
                    e.target.value = formatCurrency(value);
                    updatePaymentSummary();
                });
                
                // Format saat focus out
                donationInput.addEventListener('blur', function(e) {
                    let value = parseCurrency(e.target.value);
                    e.target.value = formatCurrency(value);
                });
                
                // Format saat focus
                donationInput.addEventListener('focus', function(e) {
                    e.target.value = e.target.value.replace(/\./g, '');
                });
            }
        }

        // Format operasional input
        function setupOperasionalInput() {
            const operasionalInput = document.getElementById('operasional');
            if (operasionalInput) {
                // Format saat input
                operasionalInput.addEventListener('input', function(e) {
                    let value = e.target.value.replace(/\D/g, '');
                    operationalFee = parseInt(value) || 0;
                    e.target.value = formatCurrency(value);
                    updatePaymentSummary();
                });
                
                // Format saat focus out
                operasionalInput.addEventListener('blur', function(e) {
                    let value = parseCurrency(e.target.value);
                    e.target.value = formatCurrency(value);
                });
                
                // Format saat focus
                operasionalInput.addEventListener('focus', function(e) {
                    e.target.value = e.target.value.replace(/\./g, '');
                });
            }
        }

        // Buat fungsi reusable untuk validasi voucher khusus update kalo nambah peserta
        function validateVoucher() {
            const voucherCode = voucherInput.value.trim();
            
            if (voucherCode === '' || !voucherApplied) {
                return; // Tidak ada voucher yang aktif
            }

            updatePaymentSummary();

            // Tampilkan loading
            const originalText = applyVoucherBtn.innerHTML;
            applyVoucherBtn.disabled = true;
            applyVoucherBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Memperbarui...';

            // Hitung total registration yang detail
            const totalRegistration = (registrationFee * participantRP) + (registrationFeeNoJersey * participantOnly);

            // Kirim request validasi voucher ke server dengan jumlah peserta yang baru
            fetch("{{ route('pld2025.api.validasi-voucher') }}", {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                },
                body: JSON.stringify({
                    kode_voucher: voucherCode,
                    total_registration: totalRegistration,
                    participant_count: participantCount
                })
            })
            .then(response => response.json())
            .then(data => {
                applyVoucherBtn.disabled = false;
                applyVoucherBtn.innerHTML = originalText;

                if (data.success) {
                    voucherApplied = true;
                    voucherDiscount = data.diskon;
                    voucherData = data.voucher;
                    voucherJenis = voucherData.jenis_diskon;
                    diskonRaw = voucherData.diskon_raw;
                    
                    // Tampilkan notifikasi sukses (opsional, bisa dihilangkan jika tidak perlu)
                    Swal.fire({
                        icon: 'success',
                        title: 'Voucher Diperbarui!',
                        html: `<div style="text-align: left;">
                                <p>Voucher berhasil disesuaikan untuk <strong>${participantCount} peserta</strong>.</p>
                                ${voucherData ? `
                                <div style="margin-top: 10px; padding: 10px; background: #f8f9fa; border-radius: 8px;">
                                ${data.message ? `<br><p style="margin: 5px 0;"> ${data.message}</p>` : ''}
                                </div>
                                ` : ''}
                            </div>`,
                        confirmButtonColor: '#007A3D',
                        confirmButtonText: 'OK',
                        timer: 2000, // Auto close setelah 2 detik
                        timerProgressBar: true,
                        showConfirmButton: false
                    });
                    
                    updatePaymentSummary();
                } else {
                    // Jika voucher tidak valid lagi (misal: sudah mencapai limit peserta)
                    voucherApplied = false;
                    voucherDiscount = 0;
                    voucherInput.value = ''; // Clear voucher input
                    
                    Swal.fire({
                        icon: 'warning',
                        title: 'Voucher Tidak Berlaku',
                        html: `<div style="text-align: left;">
                                <p>${data.message}</p>
                                <p style="margin-top: 10px; font-size: 0.9em;">Voucher telah dihapus karena tidak berlaku untuk ${participantCount} peserta.</p>
                            </div>`,
                        confirmButtonColor: '#CE1126',
                        confirmButtonText: 'OK'
                    }).then(() => {
                        updatePaymentSummary();
                    });
                }
            })
            .catch(error => {
                console.error('Error:', error);
                applyVoucherBtn.disabled = false;
                applyVoucherBtn.innerHTML = originalText;
                
                // Tetap update ringkasan meski error
                updatePaymentSummary();
            });
        }

        // Update ringkasan pembayaran
        function updatePaymentSummary() {
            const registrationFeeElement = document.getElementById('registration-fee');
            const donationAmountElement = document.getElementById('donation-amount');
            const operationalContributionElement = document.getElementById('operational-contribution');
            
            const voucherDiscountElement = document.getElementById('voucher-discount');
            const voucherDiscountItem = document.getElementById('voucher-discount-item');
            const voucherDetailElement = document.getElementById('voucher-detail');
            const registrationDetailElement = document.getElementById('registration-detail');
            const totalAmountElement = document.getElementById('total-amount');
            
            // HITUNG JUMLAH PESERTA DENGAN DAN TANPA JERSEY
            let pesertaDenganJersey = 0;
            let pesertaTanpaJersey = 0;
            // console.log(`Menghitung jersey untuk ${participantCount} peserta`);

            // Loop semua select jersey yang ada
            for (let i = 1; i <= participantCount; i++) {
                const racepackSelect = document.getElementById(`racepack${i}`);
                
                if (racepackSelect) {
                    const selectedOption = racepackSelect.options[racepackSelect.selectedIndex];
                    
                    // Debug: lihat apa yang ada di select
                    // console.log(`Peserta ${i}:`, {
                    //     value: jerseySelect.value,
                    //     selectedOption: selectedOption,
                    //     dataAlt: selectedOption ? selectedOption.getAttribute('data-alt') : null
                    // });
                    
                    if (selectedOption) {
                        const isTanpaJersey = selectedOption.getAttribute('data-alt') === 'tanpa_jersey';
                        // console.log('Data-alt:', selectedOption.getAttribute('data-alt')); // null
                        // console.log('IsTanpaJersey:', selectedOption.getAttribute('data-alt') === 'tanpa_jersey'); // false
                        
                        // HITUNG MESKIPUN BELUM DIPILIH (default)
                        if (isTanpaJersey) {
                            pesertaTanpaJersey++;
                            // console.log(`Peserta ${i}: TANPA JERSEY`);
                        } else if (racepackSelect.value) {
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
            participantRP = pesertaDenganJersey;
            participantOnly = pesertaTanpaJersey;
            
            // Hitung total biaya pendaftaran
            // registrationFeeTotal = registrationFee * participantCount;

            // Update detail biaya pendaftaran
            if (registrationDetailElement && participantCount > 0) {
                let detailHTML = '';
                
                if (pesertaDenganJersey > 0) {
                    const totalDenganJersey = registrationFee * pesertaDenganJersey;
                    detailHTML += `
                        <div class="detail-item">
                            <span>${pesertaDenganJersey} × Peserta dengan Racepack</span>
                            <span>Rp ${formatCurrency(totalDenganJersey)}</span>
                        </div>
                    `;
                }
                
                if (pesertaTanpaJersey > 0) {
                    const totalTanpaJersey = registrationFeeNoJersey * pesertaTanpaJersey;
                    detailHTML += `
                        <div class="detail-item">
                            <span>${pesertaTanpaJersey} × Peserta tanpa Racepack</span>
                            <span>Rp ${formatCurrency(totalTanpaJersey)}</span>
                        </div>
                    `;
                }
                
                // Tampilkan detail hanya jika ada lebih dari satu jenis peserta
                if (pesertaDenganJersey > 0 || pesertaTanpaJersey > 0) {
                    registrationDetailElement.innerHTML = detailHTML;
                    registrationDetailElement.style.display = 'block';
                } else {
                    registrationDetailElement.style.display = 'none';
                }
            }
            
            // Hitung diskon yang berlaku (maksimal sebesar registration fee)
            let effectiveDiscount = 0;
            if (voucherApplied && voucherDiscount > 0) {
                effectiveDiscount = Math.min(voucherDiscount, registrationFeeTotal);

                // Update detail voucher
                if (voucherDetailElement) {
                    const diskonPerPeserta = Math.floor(voucherDiscount / participantCount);
                    const diskonPerPesertaRP = Math.floor(participantRP * registrationFee * (diskonRaw/100) );
                    const diskonPerPesertaOnly = Math.floor(participantOnly * registrationFeeNoJersey * (diskonRaw/100) );
                    const totalDiskon = effectiveDiscount;
                    
                    if (voucherJenis == 'persentase') {
                        voucherDetailElement.innerHTML = ``;
                        if (participantRP > 0) {
                            voucherDetailElement.innerHTML += `
                                <div class="detail-item">
                                    <span>${participantRP} × Potongan @Rp ${formatCurrency(diskonPerPesertaRP)}</span>
                                </div>
                            `;
                        } 
                        
                        if (participantOnly > 0 ) {
                            voucherDetailElement.innerHTML += `
                                <div class="detail-item">
                                    <span>${participantOnly} × Potongan @Rp ${formatCurrency(diskonPerPesertaOnly)}</span>
                                </div>
                            `;
                        }
                        

                    } else {
                        voucherDetailElement.innerHTML = `
                            <div class="detail-item">
                                <span>${participantCount} × Potongan @Rp ${formatCurrency(diskonPerPeserta)}</span>
                            </div>
                        `;
                    }
                    voucherDetailElement.style.display = 'block';
                } else {
                    if (voucherDetailElement) {
                        voucherDetailElement.style.display = 'none';
                    }
                }
            }
            
            // Update tampilan
            registrationFeeElement.textContent = `Rp ${formatCurrency(registrationFeeTotal)}`;
            donationAmountElement.textContent = `Rp ${formatCurrency(donationAmount)}`;
            operationalContributionElement.textContent = `Rp ${formatCurrency(operationalFee)}`;

            if (voucherApplied && effectiveDiscount > 0) {
                voucherDiscountElement.textContent = `- Rp ${formatCurrency(effectiveDiscount)}`;
                voucherDiscountItem.style.display = 'flex';

                // Tambahkan fleksbox untuk align items start
                voucherDiscountItem.style.alignItems = 'flex-start';
                voucherDiscountItem.style.flexDirection = 'column';
            } else {
                voucherDiscountItem.style.display = 'none';
            }

            // Total tagihan = (registration fee - diskon) + donation + operational
            totalTagihan = (registrationFeeTotal - effectiveDiscount) + donationAmount + operationalFee;
            totalAmountElement.textContent = `Rp ${formatCurrency(totalTagihan)}`;
            
            // Update hidden input untuk form submission
            document.getElementById('total-tagihan-input').value = totalTagihan;
        }

        // Setup awal
        setupDonationInput();
        setupOperasionalInput();

        // Event listener untuk tombol lanjutkan
        btnLanjutkan.addEventListener('click', function() {
            if (validateForm()) {
                // Pastikan nilai donasi dan operasional dalam bentuk angka raw sebelum submit
                const donationInput = document.getElementById('donation');
                const operasionalInput = document.getElementById('operasional');

                if (donationInput) {
                    donationInput.value = donationAmount; // angka raw
                }
                
                if (operasionalInput) {
                    operasionalInput.value = operationalFee; // angka raw
                }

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
                Swal.fire({
                    icon: 'warning',
                    title: 'Gagal',
                    text: 'Maksimal 5 peserta per pendaftaran',
                    confirmButtonColor: '#ceaf11ff',
                    confirmButtonText: 'OK'
                })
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
                    <input type="text"
                        id="name${participantCount}"
                        name="participants[${participantCount}][name]"
                        class="form-control"
                        required>
                    <span class="alert" id="alertName${participantCount}"></span>
                </div>

                <div class="form-group">
                    <label class="required">Alamat Lengkap</label>
                    <textarea 
                            id="address${participantCount}"
                            name="participants[${participantCount}][address]"
                            class="form-control"
                            rows="2"
                            required></textarea>
                    <span class="alert" id="alertAddress${participantCount}"></span>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label class="required">No. Kontak</label>
                        <input type="tel"
                            id="contact${participantCount}"
                            name="participants[${participantCount}][contact]"
                            class="form-control"
                            required>
                        <span class="alert" id="alertContact${participantCount}"></span>
                    </div>

                    <div class="form-group">
                        <label class="required">No. Kontak Darurat</label>
                        <input type="tel"
                            id="emergencyContact${participantCount}"
                            name="participants[${participantCount}][emergency_contact]"
                            class="form-control"
                            required>
                            <span class="alert" id="alertEmergencyContact${participantCount}"></span>
                    </div>
                </div>

                <div class="form-group">
                    <label class="required">Golongan Darah</label>
                    <select 
                            id="bloodType${participantCount}"
                            name="participants[${participantCount}][blood_type]"
                            class="form-control"
                            required>
                        <option value="" disabled selected>-- Pilih Golongan Darah --</option>
                        <option>A</option>
                        <option>B</option>
                        <option>AB</option>
                        <option>O</option>
                    </select>
                    <span class="alert" id="alertBloodType${participantCount}"></span>
                </div>

                <!-- RACEPACK -->
                <div class="form-group">                                
                    <!-- Untuk Pendaftaran Tanpa Racepack -->
                        <!-- <div class="alert-b alert-primary mb-2 p-2">
                        <i class="fa-solid fa-circle-exclamation"></i>
                        <span class="d-block"><strong>Perhatian:</strong> Pendaftaran + Racepack telah ditutup</span><br>
                        <span class="d-block mt-1"><small>Saat ini anda tetap dapat mendaftar tanpa Racepack/Jersey</small></span>
                    </div> -->
                    <label class="required">Dengan Racepack</label>
                    <select class="form-control racepack-select"
                            id="racepack${participantCount}"
                            data-participant="${participantCount}"
                            name="participants[${participantCount}][racepack]"
                            required>
                        <option value="" disabled selected>-- Pilih --</option>
                        <option value="ya" data-alt="dengan_jersey">Ya</option>
                        <option value="tidak" data-alt="tanpa_jersey">Tidak</option>

                        
                        <!-- Untuk Pendaftaran Tanpa Racepack -->
                        <!-- <option value="" disabled selected>-- Pilih --</option>
                        <option value="tidak" data-alt="tanpa_jersey" selected>Tidak</option> -->
                    </select>
                    <span class="alert" id="alertRacepack${participantCount}"></span>
                </div>

                <!-- JERSEY SECTION -->
                <div class="jersey-section"
                    id="jerseySection${participantCount}"
                    style="display:none;">

                    <div class="form-group">
                        <label class="required">Tipe Jersey</label>
                        <select 
                            id="tipeJersey${participantCount}"
                            class="form-control tipe-jersey-select"
                                data-participant="${participantCount}">
                            <option value="" disabled selected>-- Pilih Tipe Jersey --</option>
                            <option value="panjang">Lengan Panjang</option>
                            <option value="pendek">Lengan Pendek</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label class="required">Jersey</label>
                        <select class="form-control jersey-select"
                                id="jersey${participantCount}"
                                data-participant="${participantCount}"
                                name="participants[${participantCount}][jersey]"
                                required>
                            <option value="" disabled selected>
                                -- Pilih Tipe terlebih dahulu --
                            </option>
                        </select>
                        <span class="alert" id="alertJersey${participantCount}"></span>
                    </div>

                    <div class="form-group">
                        <label class="required">Ukuran Jersey</label>
                        <select class="form-control ukuran-select"
                                id="jerseySize${participantCount}"
                                data-participant="${participantCount}"
                                name="participants[${participantCount}][jersey_size]"
                                required>
                            <option value="" disabled selected>
                                -- Pilih Jersey terlebih dahulu --
                            </option>
                        </select>
                        <span class="alert" id="alertJerseySize${participantCount}"></span>
                    </div>
                </div>
            </div>
            `;

            
            
            participantsContainer.insertAdjacentHTML('beforeend', participantHTML);

            // Setup event listeners untuk input yang baru ditambahkan
            setupDonationInput();
            setupOperasionalInput();
            
            // console.log('APPENDED name:', document.getElementById(`name${participantCount}`));
            // Tambah event listener untuk tombol hapus
            const newRemoveButton = participantsContainer.querySelector(`.participant-container[data-index="${participantCount}"] .remove-participant`);
            newRemoveButton.addEventListener('click', function() {
                const participantContainer = this.closest('.participant-container');
                const participantNumber = participantContainer.dataset.index;
                
                // TAMPILKAN KONFIRMASI SWEETALERT
                Swal.fire({
                    title: 'Hapus Peserta?',
                    text: `Apakah Anda yakin ingin menghapus Peserta ${participantNumber}?`,
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#CE1126',
                    cancelButtonColor: '#6c757d',
                    confirmButtonText: 'Ya, Hapus',
                    cancelButtonText: 'Batal'
                }).then((result) => {
                    if (result.isConfirmed) {
                        // HANYA HAPUS JIKA USER KONFIRMASI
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
                            const racepackSelect = container.querySelector('.racepack-select');
                            
                            if (jerseySelect) jerseySelect.setAttribute('data-participant', index + 1);
                            if (ukuranSelect) ukuranSelect.setAttribute('data-participant', index + 1);
                            if (racepackSelect) racepackSelect.setAttribute('data-participant', index + 1);
                        });
                        
                        // TAMPILKAN NOTIFIKASI SUKSES
                        Swal.fire({
                            title: 'Dihapus!',
                            text: 'Peserta telah dihapus.',
                            icon: 'success',
                            confirmButtonColor: '#007A3D',
                            confirmButtonText: 'OK'
                        });
                        
                        // Validasi ulang voucher setelah hapus peserta
                        if (voucherApplied) {
                            validateVoucher();
                        } else {
                            updatePaymentSummary();
                        }

                        updatePaymentSummary();
                    }
                    // JIKA BATAL, TIDAK ADA YANG TERJADI
                });
            });

            // Validasi ulang voucher jika ada voucher yang aktif
            if (voucherApplied) {
                validateVoucher();
            } else {
                updatePaymentSummary();
            }
            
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
                    donationAmount = 0;
                    donationInput.focus();
                } else {
                    donationInput.style.display = 'none';
                    // donationInput.value = amount;
                    donationAmount = parseInt(amount);
                    updatePaymentSummary();
                }
            });
        });

        // Setup input donasi dan operasional saat halaman load
        document.addEventListener('DOMContentLoaded', function() {
            setupDonationInput();
            setupOperasionalInput();
        });
        
        // Input donasi manual
        // donationInput.addEventListener('input', function() {
        //     donationAmount = parseInt(this.value) || 0;
        //     updatePaymentSummary();
        // });

        // operasionalInput.addEventListener('input', function() {
        //     operationalFee = parseInt(this.value) || 0;
        //     updatePaymentSummary();
        // });
        
        // Terapkan voucher dengan AJAX ke backend
        applyVoucherBtn.addEventListener('click', function() {
            const voucherCode = voucherInput.value.trim();
            
            if (voucherCode === '') {
                Swal.fire({
                    icon: 'warning',
                    title: 'Kode Voucher Kosong',
                    text: 'Masukkan kode voucher terlebih dahulu',
                    confirmButtonColor: '#007A3D',
                    confirmButtonText: 'OK'
                });
                return;
            }

            // Tampilkan loading
            applyVoucherBtn.disabled = true;
            applyVoucherBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Memproses...';

            // Hitung total registration yang detail
            const totalRegistration = (registrationFee * participantRP) + (registrationFeeNoJersey * participantOnly);
            

            // Kirim request validasi voucher ke server
            fetch("{{ route('pld2025.api.validasi-voucher') }}", {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                },
                body: JSON.stringify({
                    kode_voucher: voucherCode,
                    total_registration: totalRegistration,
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
                    voucherJenis = voucherData.jenis_diskon;
                    diskonRaw = voucherData.diskon_raw;
                    
                    Swal.fire({
                        icon: 'success',
                        title: 'Voucher Berhasil!',
                        html: `<div style="text-align: left;">
                                ${voucherData ? `
                                <div style="margin-top: 10px; padding: 10px; background: #f8f9fa; border-radius: 8px;">
                                <p style="margin: 5px 0;"><strong>Kode:</strong> ${voucherData.kode_voucher}</p>
                                <p style="margin: 5px 0;"><strong>Potongan:</strong> Rp ${formatCurrency(voucherDiscount)}</p>
                                ${data.message ? `<br><p style="margin: 5px 0;"> ${data.message}</p>` : ''}
                                </div>
                                ` : ''}
                            </div>`,
                        confirmButtonColor: '#007A3D',
                        confirmButtonText: 'OK'
                    }).then(() => {
                        updatePaymentSummary();
                    });
                } else {
                    voucherApplied = false;
                    voucherDiscount = 0;

                    // SweetAlert untuk error
                    Swal.fire({
                        icon: 'error',
                        title: 'Gagal',
                        text: data.message,
                        confirmButtonColor: '#CE1126',
                        confirmButtonText: 'OK'
                    }).then(() => {
                        updatePaymentSummary();
                    });
                }
            })
            .catch(error => {
                console.error('Error:', error);
                applyVoucherBtn.disabled = false;
                applyVoucherBtn.innerHTML = 'Terapkan';
                // SweetAlert untuk error network
                Swal.fire({
                    icon: 'error',
                    title: 'Kesalahan Jaringan',
                    text: 'Terjadi kesalahan saat memproses voucher. Silakan coba lagi.',
                    confirmButtonColor: '#CE1126',
                    confirmButtonText: 'OK'
                });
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
            
            // ===== VALIDASI PESERTA =====
            document.querySelectorAll('.participant-container').forEach(container => {
                const i = container.dataset.index;

                [
                `alertName${i}`,
                `alertAddress${i}`,
                `alertContact${i}`,
                `alertEmergencyContact${i}`,
                `alertBloodType${i}`,
                `alertRacepack${i}`,
                `alertTipeJersey${i}`,
                `alertJersey${i}`,
                `alertJerseySize${i}`
                ].forEach(id => {
                    const el = document.getElementById(id);
                    if (el) el.textContent = '';
                });

                // console.log('index:', i);
                // console.log('name el:', document.getElementById(`name${i}`));


                const name = document.getElementById(`name${i}`);
                if (!name || !name.value) {
                    document.getElementById(`alertName${i}`).textContent = 'Nama peserta wajib diisi';
                    isValid = false;
                }

                const address = document.getElementById(`address${i}`);
                if (!address || !address.value) {
                    document.getElementById(`alertAddress${i}`).textContent = 'Alamat wajib diisi';
                    isValid = false;
                }

                const contact = document.getElementById(`contact${i}`);
                if (!contact || !contact.value) {
                    document.getElementById(`alertContact${i}`).textContent = 'No. Kontak wajib diisi';
                    isValid = false;
                }

                const emergencyContact = document.getElementById(`emergencyContact${i}`);
                if (!emergencyContact || !emergencyContact.value) {
                    document.getElementById(`alertEmergencyContact${i}`).textContent = 'No. Kontak Darurat wajib diisi';
                    isValid = false;
                }

                const bloodType = document.getElementById(`bloodType${i}`);
                if (!bloodType || !bloodType.value) {
                    document.getElementById(`alertBloodType${i}`).textContent = 'Pilih Golongan Darah';
                    isValid = false;
                }

                // ===== RACEPACK =====
                const racepack = document.getElementById(`racepack${i}`);
                if (!racepack || !racepack.value) {
                    const alertRacepack = document.getElementById(`alertRacepack${i}`);
                    if (alertRacepack) {
                        alertRacepack.textContent = 'Pilih Racepack';
                    }

                    isValid = false;
                    return;
                }

                // ===== JERSEY (HANYA JIKA RACEPACK = YA) =====
                if (racepack.value === 'ya') {
                    const tipe = document.getElementById(`tipeJersey${i}`);
                    const jersey = document.getElementById(`jersey${i}`);
                    const size = document.getElementById(`jerseySize${i}`);

                    if (!tipe || !tipe.value) {
                        isValid = false;
                    }

                    if (!jersey || !jersey.value) {
                        isValid = false;
                    }

                    if (!size || !size.value) {
                        isValid = false;
                    }
                }
            });
            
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