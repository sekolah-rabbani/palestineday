<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <!-- Favicons -->
    <link href="{{ asset('assets/images/pl/icon.png') }}" rel="icon">
    <title>Data Pendaftaran - {{ $pendaftaran->id_pendaftaran }}</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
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
        .main-container-global {
            max-width: 480px !important;
            width: 100% !important;
            margin: 0 auto !important;
            position: relative;
            overflow: hidden;
            background: #fff;
        }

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
            font-size: 2.5rem;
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

        /* Main Content */
        .main-container {
            max-width: 1000px;
            margin: 0 auto;
            padding: 50px 8px;
        }

        .card {
            background: white;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
            overflow: hidden;
            margin-bottom: 30px;
            border: none;
        }

        .card-header {
            background: linear-gradient(135deg, var(--palestine-green), #005a2b);
            color: white;
            border-radius: 15px 15px 0 0 !important;
            padding: 25px 30px;
        }

        .card-header h2 {
            font-size: 1.8rem;
            margin-bottom: 10px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .card-header p {
            opacity: 0.9;
            font-size: 1rem;
            margin: 0;
        }

        .card-body {
            padding: 15 px;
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

        /* Info Grid */
        .info-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 20px;
        }

        .info-item {
            display: flex;
            flex-direction: column;
            gap: 5px;
        }

        .info-label {
            font-weight: 600;
            color: var(--gray);
            font-size: 0.9rem;
        }

        .info-value {
            color: var(--dark);
            font-size: 1rem;
        }

        .badge-status {
            padding: 8px 16px;
            border-radius: 20px;
            font-weight: 600;
            font-size: 0.9rem;
        }

        /* Participant Cards */
        .participant-container {
            background-color: #f8f9fa;
            padding: 25px;
            border-radius: 10px;
            margin-bottom: 20px;
            border-left: 4px solid var(--palestine-green);
        }

        .participant-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 1px solid var(--light-gray);
        }

        .participant-title {
            font-weight: 600;
            color: var(--palestine-green);
            font-size: 1.2rem;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .participant-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 15px;
        }

        /* Payment Summary */
        .payment-summary {
            background: linear-gradient(135deg, var(--palestine-green), #005a2b);
            color: white;
            border-radius: 15px;
            padding: 30px;
            margin: 30px 0;
        }

        .summary-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            text-align: center;
            margin-bottom: 20px;
        }

        .summary-item {
            padding: 15px;
        }

        .summary-item.bordered {
            border-right: 1px solid rgba(255, 255, 255, 0.3);
        }

        .summary-label {
            font-size: 0.9rem;
            opacity: 0.9;
            margin-bottom: 8px;
        }

        .summary-value {
            font-size: 1.5rem;
            font-weight: 700;
        }

        .simple-discount {
            align-content: center;
            align-items: center;
            gap: 10px;
        }

        .current-price {
            
                    font-size: 1.5rem;
                    font-weight: 700;
        }

        .original-price-crossed {
            text-decoration: line-through;
            color: #ff0000;
            font-size: 0.9rem;
            opacity: 0.7;
        }

        .total-amount {
            text-align: center;
            padding-top: 20px;
            border-top: 1px solid rgba(255, 255, 255, 0.3);
        }

        .total-label {
            font-size: 1.1rem;
            opacity: 0.9;
            margin-bottom: 10px;
        }

        .total-value {
            font-size: 2.5rem;
            font-weight: 800;
        }

        /* Action Buttons */
        .action-buttons {
            display: flex;
            justify-content: center;
            gap: 15px;
            margin-top: 30px;
            flex-wrap: wrap;
        }

        .btn {
            padding: 12px 30px;
            border-radius: 50px;
            font-weight: 600;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            transition: all 0.3s ease;
            border: none;
            cursor: pointer;
        }

        .btn-primary {
            background: var(--palestine-red);
            color: white;
        }

        .btn-primary:hover {
            background: #a50d1e;
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(206, 17, 38, 0.3);
        }

        .btn-outline {
            background: transparent;
            color: var(--palestine-green);
            border: 2px solid var(--palestine-green);
        }

        .btn-outline:hover {
            background: var(--palestine-green);
            color: white;
            transform: translateY(-2px);
        }

        .btn-secondary {
            background: var(--gray);
            color: white;
        }

        .btn-secondary:hover {
            background: #5a6268;
            transform: translateY(-2px);
        }

        /* Alert */
        .alert-custom {
            border-radius: 10px;
            border: none;
            padding: 20px;
            margin-bottom: 30px;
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
    <!-- Header & Navigation -->
<div class="main-container-global">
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
            <a id="openFaqModal">FAQ</a>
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
            <h1>Pendaftaran Berhasil!</h1>
            <p>Terima kasih telah mendaftar pada Puncak PalestineDay 2026. Detail pendaftaran Anda telah tercatat.</p>
        </div>
    </section>

    <!-- Main Content -->
    <div class="main-container">
        @if(session('success'))
            <div class="alert alert-success alert-custom alert-dismissible fade show" role="alert">
                <i class="fas fa-check-circle me-2"></i>
                <strong>Sukses!</strong> {{ session('success') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        @endif

        <!-- Informasi Pendaftaran -->
        <div class="card">
            <div class="card-header">
                <h2><i class="fas fa-info-circle"></i> Informasi Pendaftaran</h2>
                <p>Detail lengkap pendaftaran Anda</p>
            </div>
            <div class="card-body">
                <div class="info-grid">
                    <div class="info-item">
                        <span class="info-label">ID Pendaftaran</span>
                        <span class="info-value fw-bold text-primary">{{ $pendaftaran->id_pendaftaran }}</span>
                    </div>
                    <div class="info-item">
                        <span class="info-label">Lokasi/Sekolah</span>
                        <span class="info-value">{{ $pendaftaran->lokasi->nama_sekolah }}</span>
                    </div>
                    <div class="info-item">
                        <span class="info-label">Kategori</span>
                        <span class="badge-status text-white  bg-info">{{ $pendaftaran->kategori_label }}</span>
                    </div>
                    <div class="info-item">
                        <span class="info-label">Status Pembayaran</span>
                        <span class="badge-status 
                            @if($pendaftaran->status_bayar == 'PENDING') bg-warning
                            @elseif($pendaftaran->status_bayar == 'PAID') bg-success text-white
                            @else bg-danger @endif">
                            {{ ucfirst($pendaftaran->status_bayar) }}
                        </span>
                    </div>
                    <div class="info-item">
                        <span class="info-label">Tanggal Pendaftaran</span>
                        <span class="info-value">{{ $pendaftaran->created_at->format('d F Y H:i') }}</span>
                    </div>
                    <div class="info-item">
                        <span class="info-label">Metode Pembayaran</span>
                        <span class="info-value @if($pendaftaran->via_bayar == 'Belum Dipilih') text-danger @else text-success @endif">{{ $pendaftaran->via_bayar ?? 'Belum dipilih' }}</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Data Peserta -->
        <div class="card">
            <div class="card-header">
                <h2><i class="fas fa-users"></i> Data Peserta</h2>
                <p>Informasi lengkap peserta terdaftar</p>
            </div>
            <div class="card-body">
                @foreach($pendaftaran->peserta as $peserta)
                    <div class="participant-container">
                        <div class="participant-header">
                            <h3 class="participant-title">
                                <i class="fas fa-user"></i> Peserta {{ $peserta->id_urutan }}
                            </h3>
                        </div>
                        <div class="participant-grid">
                            <div class="info-item">
                                <span class="info-label">Nama Lengkap</span>
                                <span class="info-value">{{ $peserta->nama_lengkap }}</span>
                            </div>
                            <div class="info-item">
                                <span class="info-label">No. Kontak</span>
                                <span class="info-value">{{ $peserta->no_kontak }}</span>
                            </div>
                            <div class="info-item">
                                <span class="info-label">Kontak Darurat</span>
                                <span class="info-value">{{ $peserta->no_kontak_darurat }}</span>
                            </div>
                            <div class="info-item">
                                <span class="info-label">Golongan Darah</span>
                                <span class="badge-status text-white bg-secondary">{{ $peserta->golongan_darah_label }}</span>
                            </div>
                            <div class="info-item">
                                <span class="info-label">Jersey</span>
                                <span class="info-value">{{ $peserta->detail_jersey }}</span>
                            </div>
                            <div class="info-item">
                                <span class="info-label">Alamat Lengkap</span>
                                <span class="info-value">{{ $peserta->alamat_lengkap }}</span>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        <!-- Ringkasan Pembayaran -->
        <div class="payment-summary">
            <div class="summary-grid">
                <div class="summary-item bordered">
                    <div class="summary-label">Biaya Pendaftaran</div>
                    <div class="summary-value">
                        @if($pendaftaran->nominal_potongan > 0)
                            <div class="simple-discount">
                                <div class="current-price">Rp {{ number_format($pendaftaran->biaya_pendaftaran - $pendaftaran->nominal_potongan, 0, ',', '.') }}</div>
                                <div class="original-price-crossed">Rp {{ number_format($pendaftaran->biaya_pendaftaran, 0, ',', '.') }}</div>
                            </div>
                        @else
                            <span>Rp {{ number_format($pendaftaran->biaya_pendaftaran, 0, ',', '.') }}</span>
                        @endif
                    </div>
                </div>
                <div class="summary-item bordered">
                    <div class="summary-label">Donasi</div>
                    <div class="summary-value">Rp {{ number_format($pendaftaran->nominal_donasi, 0, ',', '.') }}</div>
                </div>
                <div class="summary-item">
                    <div class="summary-label">Operasional</div>
                    <div class="summary-value">Rp {{ number_format($pendaftaran->kontribusi_operasional, 0, ',', '.') }}</div>
                </div>
            </div>
            <div class="total-amount">
                <div class="total-label">Total Pembayaran</div>
                <div class="total-value">Rp {{ number_format($pendaftaran->total_pembayaran, 0, ',', '.') }}</div>
                <small>*Belum Termasuk Biaya Admin</small>
            </div>
        </div>

        <!-- Action Buttons -->
        <div class="action-buttons">
            @if($pendaftaran->status_bayar == 'PENDING')
                @if ($pendaftaran->tripay_ref != NULL)
                    <a class="btn btn-primary" href="https://tripay.co.id/checkout/{{$pendaftaran->tripay_ref}}" target="_blank">
                        <i class="fas fa-credit-card me-2"></i> Lanjutkan Pembayaran
                    </a>    
                @else
                    <button class="btn btn-primary" id="btn-lanjutkan-pembayaran">
                        <i class="fas fa-credit-card me-2"></i> Lanjutkan Pembayaran
                    </button>
                @endif
            @endif
            @if($pendaftaran->status_bayar == 'PAID')
                <button class="btn btn-primary" id="btn-qrcode-open">
                    <i class="fas fa-qrcode me-2"></i> QR Code Race Pack
                </button>
            @endif
            <!-- <button class="btn btn-outline" onclick="window.print()" disabled>
                <i class="fas fa-print"></i> Cetak Bukti
            </button> -->
            {{-- <a href="{{ route('pld2025.pendaftaran.form') }}" class="btn btn-outline">
                <i class="fas fa-plus"></i> Daftar Lagi
            </a> --}}
            <a href="{{ route('pld2025.home') }}" class="btn btn-secondary">
                <i class="fas fa-home"></i> Kembali ke Beranda
            </a>
        </div>
    </div>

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

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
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
        // Auto-hide alert setelah 5 detik
        setTimeout(function() {
            const alerts = document.querySelectorAll('.alert');
            alerts.forEach(alert => {
                const bsAlert = new bootstrap.Alert(alert);
                bsAlert.close();
            });
        }, 5000);

        // Mobile menu toggle
        document.querySelector('.mobile-menu').addEventListener('click', function() {
            document.querySelector('nav ul').classList.toggle('show');
        });
    </script>

    <!-- Modal Pembayaran -->
    <div class="modal fade" id="paymentModal" tabindex="-1" aria-labelledby="paymentModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="paymentModalLabel">
                        <i class="fas fa-credit-card me-2"></i>Pembayaran Pendaftaran
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <!-- Tabs untuk kategori pembayaran -->
                    <ul class="nav nav-pills mb-4" id="paymentTabs" role="tablist">
                        <li class="nav-item" role="presentation">
                            <button class="nav-link active" id="ewallet-tab" data-bs-toggle="pill" data-bs-target="#ewallet" type="button" role="tab">
                                <i class="fas fa-wallet me-2"></i>E-Wallet
                            </button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link" id="va-tab" data-bs-toggle="pill" data-bs-target="#va" type="button" role="tab">
                                <i class="fas fa-university me-2"></i>Virtual Account
                            </button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link" id="qris-tab" data-bs-toggle="pill" data-bs-target="#qris" type="button" role="tab">
                                <i class="fas fa-qrcode me-2"></i>Qris
                            </button>
                        </li>
                    </ul>

                    <div class="tab-content" id="paymentTabsContent">
                        <!-- E-Wallet Tab -->
                        <div class="tab-pane fade show active" id="ewallet" role="tabpanel">
                            <div class="row">
                                <div class="col-md-4 mb-3">
                                    <div class="payment-method-card" data-method="OVO" data-type="ewallet" data-fee-percent="3">
                                        <div class="payment-icon">
                                            <img src="{{ asset('public/assets/images/icons/ovo.png') }}" alt="OVO" onerror="this.src='https://via.placeholder.com/60x40?text=OVO'">
                                        </div>
                                        <div class="payment-info">
                                            <h6>OVO</h6>
                                            <small>Biaya admin: ~3%</small>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-4 mb-3">
                                    <div class="payment-method-card" data-method="DANA" data-type="ewallet" data-fee-percent="3">
                                        <div class="payment-icon">
                                            <img src="{{ asset('public/assets/images/icons/dana.png') }}" alt="DANA" onerror="this.src='https://via.placeholder.com/60x40?text=DANA'">
                                        </div>
                                        <div class="payment-info">
                                            <h6>DANA</h6>
                                            <small>Biaya admin: ~3%</small>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-4 mb-3">
                                    <div class="payment-method-card" data-method="SHOPEEPAY" data-type="ewallet" data-fee-percent="3">
                                        <div class="payment-icon">
                                            <img src="{{ asset('public/assets/images/icons/shopeepay.png') }}" alt="ShopeePay" onerror="this.src='https://via.placeholder.com/60x40?text=SPay'">
                                        </div>
                                        <div class="payment-info">
                                            <h6>ShopeePay</h6>
                                            <small>Biaya admin: ~3%</small>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Virtual Account Tab -->
                        <div class="tab-pane fade" id="va" role="tabpanel">
                            <div class="row">
                                <div class="col-md-4 mb-3">
                                    <div class="payment-method-card" data-method="BNIVA" data-type="va" data-fee-flat="6000">
                                        <div class="payment-icon">
                                            <img src="{{ asset('public/assets/images/icons/bni.png') }}" alt="BNI" onerror="this.src='https://via.placeholder.com/60x40?text=BNI'">
                                        </div>
                                        <div class="payment-info">
                                            <h6>BNI Virtual Account</h6>
                                            <small>Biaya admin: Rp 6.000</small>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-4 mb-3">
                                    <div class="payment-method-card" data-method="BRIVA" data-type="va" data-fee-flat="6000">
                                        <div class="payment-icon">
                                            <img src="{{ asset('public/assets/images/icons/bri.png') }}" alt="BRI" onerror="this.src='https://via.placeholder.com/60x40?text=BRI'">
                                        </div>
                                        <div class="payment-info">
                                            <h6>BRI Virtual Account</h6>
                                            <small>Biaya admin: Rp 6.000</small>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-4 mb-3">
                                    <div class="payment-method-card" data-method="MANDIRIVA" data-type="va" data-fee-flat="6000">
                                        <div class="payment-icon">
                                            <img src="{{ asset('public/assets/images/icons/mandiri.png') }}" alt="Mandiri" onerror="this.src='https://via.placeholder.com/60x40?text=MDR'">
                                        </div>
                                        <div class="payment-info">
                                            <h6>Mandiri Virtual Account</h6>
                                            <small>Biaya admin: Rp 6.000</small>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-4 mb-3">
                                    <div class="payment-method-card" data-method="BCAVA" data-type="va" data-fee-flat="6000">
                                        <div class="payment-icon">
                                            <img src="{{ asset('public/assets/images/icons/bca.png') }}" alt="BCA" onerror="this.src='https://via.placeholder.com/60x40?text=BCA'">
                                        </div>
                                        <div class="payment-info">
                                            <h6>BCA Virtual Account</h6>
                                            <small>Biaya admin: Rp 6.000</small>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-4 mb-3">
                                    <div class="payment-method-card" data-method="CIMBVA" data-type="va" data-fee-flat="6000">
                                        <div class="payment-icon">
                                            <img src="{{ asset('public/assets/images/icons/cimb.png') }}" alt="CIMB" onerror="this.src='https://via.placeholder.com/60x40?text=CIMB'">
                                        </div>
                                        <div class="payment-info">
                                            <h6>CIMB Virtual Account</h6>
                                            <small>Biaya admin: Rp 6.000</small>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="tab-pane fade" id="qris" role="tabpanel">
                            <div class="row">
                                <div class="col-md-4 mb-3">
                                    <div class="payment-method-card" data-method="QRIS2" data-type="qris" data-fee-percent="0.706" data-fee-flat="750">
                                        <div class="payment-icon">
                                            <img src="{{ asset('public/assets/images/icons/qris2.png') }}" alt="BNI" onerror="this.src='https://via.placeholder.com/60x40?text=BNI'">
                                        </div>
                                        <div class="payment-info">
                                            <h6>QRIS</h6>
                                            <small>Biaya admin: ~0.7% + Rp750 </small>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Ringkasan Pembayaran di Modal -->
                    <div class="payment-summary-modal mt-4 p-4 border rounded">
                        <h6 class="mb-3">Ringkasan Pembayaran</h6>
                        <div class="d-flex justify-content-between mb-2">
                            <span>Total Tagihan:</span>
                            <span id="modal-total-tagihan">Rp 0</span>
                        </div>
                        <div class="d-flex justify-content-between mb-2">
                            <span>Biaya Admin:</span>
                            <span id="modal-biaya-admin">Rp 0</span>
                        </div>
                        <hr>
                        <div class="d-flex justify-content-between fw-bold">
                            <span>Total Bayar:</span>
                            <span id="modal-total-bayar">Rp 0</span>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Nanti Saja</button>
                    <button type="button" id="btn-bayar-sekarang" class="btn btn-primary" disabled>
                        <i class="fas fa-credit-card me-2"></i>Bayar Sekarang
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal QR Code Full Image -->
    <div class="modal fade" id="qrCodeModal" tabindex="-1" aria-labelledby="qrCodeModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-xl modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="qrCodeModalLabel">
                        <i class="fas fa-qrcode me-2"></i>QR Code Race Pack
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-0 text-center">
                    @if($pendaftaran->qrcode_url)
                        <img src="{{ $pendaftaran->qrcode_url }}" 
                            alt="QR Code Race Pack" 
                            class="img-fluid w-100"
                            id="qrCodeImage"
                            style="cursor: zoom-in; max-height: 80vh; object-fit: contain;"
                            onclick="toggleFullscreen(this)">
                    @else
                        <div class="p-5 text-center">
                            <div class="spinner-border text-primary" role="status">
                                <span class="visually-hidden">Loading...</span>
                            </div>
                            <p class="mt-3 text-muted">QR Code sedang diproses...</p>
                        </div>
                    @endif
                </div>
                <div class="modal-footer justify-content-center">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">
                        <i class="fas fa-times me-1"></i>Tutup
                    </button>
                    @if($pendaftaran->qrcode_url)
                    <a href="{{ $pendaftaran->qrcode_url }}" 
                    class="btn btn-success" 
                    download="RacePack-{{ $pendaftaran->id_pendaftaran }}.png">
                    <i class="fas fa-download me-1"></i>Download QR Code
                    </a>
                    <button type="button" class="btn btn-primary" onclick="toggleFullscreen(document.getElementById('qrCodeImage'))">
                        <i class="fas fa-expand me-1"></i>Fullscreen
                    </button>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <!-- Modal untuk pembayaran yang pending -->
<div class="modal fade" id="paymentModalPending" tabindex="-1" aria-labelledby="paymentModalPendingLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="paymentModalPendingLabel">
                    <i class="fas fa-clock me-2"></i>Pembayaran Menunggu
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <!-- Status Info -->
                <div class="alert alert-warning d-flex align-items-center" role="alert">
                    <i class="fas fa-exclamation-circle me-2"></i>
                    <div>
                        Pembayaran Anda masih dalam status <strong>PENDING</strong>. Silakan selesaikan pembayaran sebelum waktu kedaluwarsa.
                    </div>
                </div>

                <!-- Detail Pembayaran -->
                <div class="row mb-4">
                    <div class="col-md-6">
                        <div class="card border-0 bg-light">
                            <div class="card-body">
                                <h6 class="card-subtitle mb-2 text-muted">Metode Pembayaran</h6>
                                <div class="d-flex align-items-center mb-3">
                                    <div class="payment-icon-lg me-3">
                                        <img id="payment-logo" src="" alt="Logo Pembayaran" 
                                             class="img-fluid" style="max-height: 40px; max-width: 80px;">
                                    </div>
                                    <div>
                                        <h5 id="payment-method-name" class="mb-0"></h5>
                                        <small class="text-muted" id="payment-type"></small>
                                    </div>
                                </div>
                                <div class="d-flex justify-content-between">
                                    <span>Kode Referensi:</span>
                                    <span class="fw-bold" id="reference-code">{{ $pendaftaran->tripay_ref ?? '-' }}</span>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="card border-0 bg-light">
                            <div class="card-body">
                                <h6 class="card-subtitle mb-2 text-muted">Detail Pesanan</h6>
                                <div class="d-flex justify-content-between mb-2">
                                    <span>Status:</span>
                                    <span class="badge bg-warning text-dark">PENDING</span>
                                </div>
                                <div class="d-flex justify-content-between mb-2">
                                    <span>Tanggal Pesan:</span>
                                    <span>{{ $pendaftaran->created_at->format('d/m/Y H:i') ?? date('d/m/Y H:i') }}</span>
                                </div>
                                <div class="d-flex justify-content-between">
                                    <span>Waktu Kedaluwarsa:</span>
                                    <span id="expiry-time" class="text-danger fw-bold">--:--:--</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Ringkasan Pembayaran -->
                <div class="payment-summary-modal mt-4 p-4 border rounded bg-light">
                    <h6 class="mb-3 text-center">Ringkasan Pembayaran</h6>
                    <div class="d-flex justify-content-between mb-2">
                        <span>Total Tagihan:</span>
                        <span id="modal-total-tagihan-pending">Rp 0</span>
                    </div>
                    <div class="d-flex justify-content-between mb-2">
                        <span>Biaya Admin:</span>
                        <span id="modal-biaya-admin-pending">Rp 0</span>
                    </div>
                    <hr>
                    <div class="d-flex justify-content-between fw-bold fs-5">
                        <span>Total Bayar:</span>
                        <span id="modal-total-bayar-pending" class="text-primary">Rp 0</span>
                    </div>
                </div>

                <!-- Instruksi Pembayaran -->
                <div class="mt-4">
                    <!-- <h6 class="mb-3"><i class="fas fa-info-circle me-2"></i>Instruksi Pembayaran</h6> -->
                    <div class="alert alert-info" >
                        <p class="mb-0">Klik tombol "Lanjutkan Pembayaran" di bawah untuk melanjutkan proses pembayaran di halaman Tripay.</p>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">
                    <i class="fas fa-times me-2"></i>Tutup
                </button>
                <button type="button" id="btn-lanjutkan-pembayaran-pending" class="btn btn-primary">
                    <i class="fas fa-external-link-alt me-2"></i>Lanjutkan Pembayaran
                </button>
            </div>
        </div>
    </div>
</div>

<style>
    .payment-icon-lg {
        display: flex;
        align-items: center;
        justify-content: center;
        width: 60px;
        height: 40px;
        background: white;
        border-radius: 6px;
        border: 1px solid #dee2e6;
        padding: 5px;
    }

    .payment-method-card {
        border: 2px solid #e9ecef;
        border-radius: 10px;
        padding: 15px;
        cursor: pointer;
        transition: all 0.3s ease;
        height: 100%;
    }

    .payment-method-card:hover {
        border-color: var(--palestine-green);
        transform: translateY(-2px);
    }

    .payment-method-card.selected {
        border-color: var(--palestine-green);
        background-color: rgba(0, 122, 61, 0.05);
    }

    .payment-icon {
        text-align: center;
        margin-bottom: 10px;
    }

    .payment-icon img {
        height: 40px;
        object-fit: contain;
    }

    .payment-info {
        text-align: center;
    }

    .payment-info h6 {
        margin: 0;
        font-size: 14px;
        font-weight: 600;
        color: var(--dark);
    }

    .payment-info small {
        color: var(--gray);
        font-size: 12px;
    }

    .payment-summary-modal {
        background-color: #f8f9fa;
        border-color: var(--palestine-green) !important;
    }

    .nav-pills .nav-link {
        color: var(--dark);
        font-weight: 500;
    }

    .nav-pills .nav-link.active {
        background-color: var(--palestine-green);
        color: white;
    }
    </style>
    
    <style>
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

    <style>
        /* Style untuk fullscreen experience */
        #qrCodeImage {
            transition: transform 0.3s ease;
        }

        #qrCodeImage:hover {
            transform: scale(1.02);
        }

        /* Style saat fullscreen */
        :fullscreen #qrCodeImage {
            cursor: zoom-out;
            object-fit: contain;
            background: black;
        }

        :-webkit-full-screen #qrCodeImage {
            cursor: zoom-out;
            object-fit: contain;
            background: black;
        }

        :-moz-full-screen #qrCodeImage {
            cursor: zoom-out;
            object-fit: contain;
            background: black;
        }

        :-ms-fullscreen #qrCodeImage {
            cursor: zoom-out;
            object-fit: contain;
            background: black;
        }
    </style>

    
<script>
document.addEventListener('DOMContentLoaded', function() {
    const statusBayar = '{{ $pendaftaran->status_bayar }}';
    const tripayReference = '{{ $pendaftaran->tripay_ref }}';
    
    // Fungsi untuk mendapatkan logo berdasarkan metode pembayaran
    function getPaymentLogo(method) {
        const logos = {
            'OVO': '{{ asset("public/assets/images/icons/ovo.png") }}',
            'DANA': '{{ asset("public/assets/images/icons/dana.png") }}',
            'SHOPEEPAY': '{{ asset("public/assets/images/icons/shopeepay.png") }}',
            'BNIVA': '{{ asset("public/assets/images/icons/bni.png") }}',
            'BRIVA': '{{ asset("public/assets/images/icons/bri.png") }}',
            'MANDIRIVA': '{{ asset("public/assets/images/icons/mandiri.png") }}',
            'BCAVA': '{{ asset("public/assets/images/icons/bca.png") }}',
            'CIMBVA': '{{ asset("public/assets/images/icons/cimb.png") }}',
            'QRIS2': '{{ asset("public/assets/images/icons/qris2.png") }}',
            'QRISC': '{{ asset("public/assets/images/icons/qris2.png") }}'
        };
        return logos[method] || '';
    }

    // Fungsi untuk mendapatkan tipe pembayaran
    function getPaymentType(method) {
        const ewallet = ['OVO', 'DANA', 'SHOPEEPAY'];
        const va = ['BNIVA', 'BRIVA', 'MANDIRIVA', 'BCAVA', 'CIMBVA'];
        
        if (ewallet.includes(method)) return 'E-Wallet';
        if (va.includes(method)) return 'Virtual Account';
        return 'Pembayaran';
    }

    // Fungsi format Rupiah
    function formatRupiah(angka) {
        if (!angka && angka !== 0) return 'Rp 0';
        return 'Rp ' + parseInt(angka).toString().replace(/\B(?=(\d{3})+(?!\d))/g, '.');
    }

    // Fungsi untuk mengambil data tripay dari API
    async function fetchTripayData(reference) {
        try {
            const response = await fetch(`{{ route('pld2025.home') }}/tripay-detail/${encodeURIComponent(reference)}`);
            
            if (!response.ok) {
                throw new Error(`HTTP error! status: ${response.status}`);
            }
            
            const data = await response.json();
            return data;
        } catch (error) {
            console.error('Error fetching tripay data:', error);
            return {
                success: false,
                error: true,
                message: 'Gagal mengambil data pembayaran: ' + error.message
            };
        }
    }

    // Fungsi untuk mengupdate countdown dari timestamp Tripay
    function updateCountdownFromTripay(expiryTimestamp) {
        if (!expiryTimestamp) {
            document.getElementById('expiry-time').textContent = 'Tidak tersedia';
            return false;
        }
        
        const expiryTime = new Date(expiryTimestamp * 1000); // Convert Unix timestamp to JS Date
        const now = new Date();
        const diff = expiryTime - now;
        
        if (diff > 0) {
            const hours = Math.floor(diff / (1000 * 60 * 60));
            const minutes = Math.floor((diff % (1000 * 60 * 60)) / (1000 * 60));
            const seconds = Math.floor((diff % (1000 * 60)) / 1000);
            
            document.getElementById('expiry-time').textContent = 
                `${hours.toString().padStart(2, '0')}:${minutes.toString().padStart(2, '0')}:${seconds.toString().padStart(2, '0')}`;
            return true;
        } else {
            document.getElementById('expiry-time').textContent = 'KEDALUWARSA';
            document.getElementById('expiry-time').classList.add('text-danger');
            return false;
        }
    }

    // Fungsi untuk menampilkan instruksi pembayaran
    // function displayPaymentInstructions(instructions) {
    //     const instructionContainer = document.getElementById('payment-instruction');
        
    //     if (!instructions || instructions.length === 0) {
    //         instructionContainer.innerHTML = '<p class="mb-0">Klik tombol "Lanjutkan Pembayaran" di bawah untuk melanjutkan proses pembayaran di halaman Tripay.</p>';
    //         return;
    //     }
        
    //     let html = '<div class="accordion" id="instructionAccordion">';
        
    //     instructions.forEach((instruction, index) => {
    //         const itemId = `instruction-${index}`;
    //         const isFirst = index === 0;
            
    //         html += `
    //             <div class="accordion-item">
    //                 <h2 class="accordion-header">
    //                     <button class="accordion-button ${!isFirst ? 'collapsed' : ''}" 
    //                             type="button" 
    //                             data-bs-toggle="collapse" 
    //                             data-bs-target="#${itemId}"
    //                             ${isFirst ? 'aria-expanded="true"' : ''}>
    //                         ${instruction.title || `Instruksi ${index + 1}`}
    //                     </button>
    //                 </h2>
    //                 <div id="${itemId}" 
    //                      class="accordion-collapse collapse ${isFirst ? 'show' : ''}" 
    //                      data-bs-parent="#instructionAccordion">
    //                     <div class="accordion-body">
    //                         <ol class="mb-0">
    //         `;
            
    //         instruction.steps.forEach(step => {
    //             html += `<li>${step}</li>`;
    //         });
            
    //         html += `
    //                         </ol>
    //                     </div>
    //                 </div>
    //             </div>
    //         `;
    //     });
        
    //     html += '</div>';
    //     instructionContainer.innerHTML = html;
    // }

    // Fungsi untuk menampilkan modal dengan data tripay
    async function showPaymentModalWithTripayData() {
        // Tampilkan loading state
        document.getElementById('payment-logo').src = '{{ asset("public/assets/images/loading.gif") }}';
        document.getElementById('payment-method-name').textContent = 'Memuat data...';
        document.getElementById('payment-type').textContent = 'Mohon tunggu';
        document.getElementById('modal-total-tagihan-pending').textContent = 'Memuat...';
        document.getElementById('modal-biaya-admin-pending').textContent = 'Memuat...';
        document.getElementById('modal-total-bayar-pending').textContent = 'Memuat...';
        document.getElementById('expiry-time').textContent = 'Memuat...';
        
        // Tampilkan modal
        const modal = new bootstrap.Modal(document.getElementById('paymentModalPending'));
        modal.show();
        
        // Ambil data dari API tripay
        const tripayData = await fetchTripayData(tripayReference);
        
        if (!tripayData.success) {
            // Jika gagal mengambil data tripay
            console.error('Gagal mengambil data tripay:', tripayData.message);
            
            // Tampilkan pesan error
            document.getElementById('payment-method-name').textContent = 'Error';
            document.getElementById('payment-type').textContent = 'Gagal memuat data';
            document.getElementById('modal-total-tagihan-pending').textContent = 'Error';
            document.getElementById('modal-biaya-admin-pending').textContent = 'Error';
            document.getElementById('modal-total-bayar-pending').textContent = 'Error';
            document.getElementById('expiry-time').textContent = 'Error';
            
            document.getElementById('payment-instruction').innerHTML = `
                <div class="alert alert-danger">
                    <i class="fas fa-exclamation-triangle me-2"></i>
                    <strong>Error:</strong> Gagal mengambil data pembayaran dari Tripay.
                    <br><small>${tripayData.message || 'Silakan refresh halaman atau hubungi admin.'}</small>
                </div>
            `;
            
            // Nonaktifkan tombol bayar
            document.getElementById('btn-lanjutkan-pembayaran-pending').disabled = true;
            
        } else {
            // Jika sukses mengambil data tripay
            const data = tripayData.data;
            
            console.log('Data Tripay:', data); // Untuk debugging
            
            // 1. Ambil payment_method dari Tripay
            const paymentMethod = data.payment_method || data.raw_data?.payment_method;
            
            // 2. Ambil total_fee dari Tripay
            const totalFee = data.total_fee || data.fee_customer || data.raw_data?.total_fee || 0;
            
            // 3. Ambil status_display dari Tripay
            const statusDisplay = data.status_display || getStatusDisplay(data.status);
            
            // 4. Ambil waktu expire dari Tripay
            const expiryTime = data.expired_time || data.raw_data?.expired_time;
            const expiryFormatted = data.expired_time_formatted || 
                                  (expiryTime ? new Date(expiryTime * 1000).toLocaleString('id-ID') : 'Tidak tersedia');
            
            // Ambil data lainnya dari Tripay
            const amount = data.amount || data.raw_data?.amount || 0;
            const amountReceived = data.amount_received || data.raw_data?.amount_received || 0;
            const paymentName = data.payment_name || data.raw_data?.payment_name || 'Tidak diketahui';
            
            // Update UI dengan data dari Tripay
            document.getElementById('payment-logo').src = getPaymentLogo(paymentMethod);
            document.getElementById('payment-method-name').textContent = paymentName;
            document.getElementById('payment-type').textContent = getPaymentType(paymentMethod);
            
            // Update ringkasan pembayaran dari Tripay
            document.getElementById('modal-total-tagihan-pending').textContent = formatRupiah(amount-totalFee);
            document.getElementById('modal-biaya-admin-pending').textContent = formatRupiah(totalFee);
            document.getElementById('modal-total-bayar-pending').textContent = formatRupiah(amount);
            
            // Update status alert
            const statusAlert = document.querySelector('#paymentModalPending .alert-warning');
            if (statusAlert) {
                statusAlert.innerHTML = `
                    <i class="fas ${getStatusIcon(data.status)} me-2"></i>
                    <div>
                        Status pembayaran: <strong>${statusDisplay}</strong>
                        ${data.status === 'UNPAID' ? 'Silakan selesaikan pembayaran sebelum waktu kedaluwarsa.' : ''}
                    </div>
                `;
            }
            
            // Update badge status jika ada
            const statusBadge = document.querySelector('.badge.bg-warning');
            if (statusBadge) {
                statusBadge.textContent = statusDisplay;
                statusBadge.className = `badge ${getStatusBadgeClass(data.status)}`;
            }
            
            // Tampilkan instruksi pembayaran jika ada
            // const instructions = data.instructions || data.raw_data?.instructions || [];
            // displayPaymentInstructions(instructions);
            
            // Update waktu kedaluwarsa dari Tripay
            if (expiryTime) {
                document.getElementById('expiry-time').textContent = expiryFormatted;
                
                // Setup countdown timer jika status masih UNPAID
                if (data.status === 'UNPAID') {
                    let countdownInterval;
                    
                    const updateExpiryCountdown = () => {
                        const isStillValid = updateCountdownFromTripay(expiryTime);
                        if (!isStillValid && countdownInterval) {
                            clearInterval(countdownInterval);
                            // Update status menjadi expired
                            if (statusAlert) {
                                statusAlert.innerHTML = `
                                    <i class="fas fa-exclamation-triangle me-2"></i>
                                    <div>
                                        Pembayaran telah <strong>KEDALUWARSA</strong>. Silakan buat pembayaran baru.
                                    </div>
                                `;
                            }
                            if (statusBadge) {
                                statusBadge.textContent = 'KEDALUWARSA';
                                statusBadge.className = 'badge bg-danger';
                            }
                        }
                    };
                    
                    // Update countdown sekarang
                    updateExpiryCountdown();
                    
                    // Update setiap detik
                    countdownInterval = setInterval(updateExpiryCountdown, 1000);
                    
                    // Cleanup interval saat modal ditutup
                    document.getElementById('paymentModalPending').addEventListener('hidden.bs.modal', function() {
                        if (countdownInterval) clearInterval(countdownInterval);
                    });
                }
            } else {
                document.getElementById('expiry-time').textContent = 'Tidak tersedia';
            }
            
            // Update URL pembayaran jika ada dari tripay
            const payButton = document.getElementById('btn-lanjutkan-pembayaran-pending');
            const checkoutUrl = data.checkout_url || data.pay_url || data.raw_data?.checkout_url || data.raw_data?.pay_url;
            
            if (checkoutUrl && data.status === 'UNPAID') {
                payButton.onclick = function() {
                    window.open(checkoutUrl, '_blank');
                    const modal = bootstrap.Modal.getInstance(document.getElementById('paymentModalPending'));
                    modal.hide();
                };
                payButton.disabled = false;
            } else if (data.status !== 'UNPAID') {
                payButton.disabled = true;
                payButton.textContent = getStatusButtonText(data.status);
                payButton.className = 'btn ' + getStatusButtonClass(data.status);
            }
            
            // Update kode referensi jika ada
            const referenceCode = document.getElementById('reference-code');
            if (referenceCode && data.reference) {
                referenceCode.textContent = data.reference;
            }
        }
    }
    
    // Helper function untuk menampilkan status
    function getStatusDisplay(status) {
        const statusMap = {
            'UNPAID': 'MENUNGGU PEMBAYARAN',
            'PAID': 'SUDAH DIBAYAR',
            'EXPIRED': 'KEDALUWARSA',
            'FAILED': 'GAGAL',
            'REFUND': 'DIKEMBALIKAN',
            'CANCELED': 'DIBATALKAN'
        };
        return statusMap[status] || status;
    }
    
    // Helper function untuk icon berdasarkan status
    function getStatusIcon(status) {
        const iconMap = {
            'UNPAID': 'fa-clock',
            'PAID': 'fa-check-circle',
            'EXPIRED': 'fa-exclamation-triangle',
            'FAILED': 'fa-times-circle',
            'REFUND': 'fa-undo',
            'CANCELED': 'fa-ban'
        };
        return iconMap[status] || 'fa-info-circle';
    }
    
    // Helper function untuk badge class berdasarkan status
    function getStatusBadgeClass(status) {
        const badgeMap = {
            'UNPAID': 'bg-warning text-dark',
            'PAID': 'bg-success',
            'EXPIRED': 'bg-danger',
            'FAILED': 'bg-danger',
            'REFUND': 'bg-info',
            'CANCELED': 'bg-secondary'
        };
        return badgeMap[status] || 'bg-secondary';
    }
    
    // Helper function untuk tombol berdasarkan status
    function getStatusButtonText(status) {
        const buttonMap = {
            'UNPAID': 'Lanjutkan Pembayaran',
            'PAID': 'Sudah Dibayar',
            'EXPIRED': 'Kedaluwarsa',
            'FAILED': 'Pembayaran Gagal',
            'REFUND': 'Dana Dikembalikan',
            'CANCELED': 'Dibatalkan'
        };
        return buttonMap[status] || 'Status Tidak Dikenal';
    }
    
    function getStatusButtonClass(status) {
        const classMap = {
            'UNPAID': 'btn-primary',
            'PAID': 'btn-success disabled',
            'EXPIRED': 'btn-danger disabled',
            'FAILED': 'btn-danger disabled',
            'REFUND': 'btn-info disabled',
            'CANCELED': 'btn-secondary disabled'
        };
        return classMap[status] || 'btn-secondary disabled';
    }

    // Cek apakah modal harus ditampilkan
    if (statusBayar === 'PENDING' && tripayReference && tripayReference !== '') {
        // Tunggu 1 detik sebelum menampilkan modal
        setTimeout(() => {
            showPaymentModalWithTripayData();
        }, 1000);
    }

    // Fallback handler untuk tombol (jika belum diupdate oleh fungsi utama)
    document.getElementById('btn-lanjutkan-pembayaran-pending').addEventListener('click', function() {
        if (tripayReference && !this.disabled) {
            window.open(`https://tripay.co.id/checkout/${tripayReference}`, '_blank');
            
            // Tutup modal setelah membuka halaman pembayaran
            const modal = bootstrap.Modal.getInstance(document.getElementById('paymentModalPending'));
            if (modal) modal.hide();
        }
    });
});
</script>

    <script>
        function toggleFullscreen(img) {
            if (!document.fullscreenElement) {
                // Masuk fullscreen
                if (img.requestFullscreen) {
                    img.requestFullscreen();
                } else if (img.webkitRequestFullscreen) {
                    img.webkitRequestFullscreen();
                } else if (img.msRequestFullscreen) {
                    img.msRequestFullscreen();
                }
            } else {
                // Keluar fullscreen
                if (document.exitFullscreen) {
                    document.exitFullscreen();
                } else if (document.webkitExitFullscreen) {
                    document.webkitExitFullscreen();
                } else if (document.msExitFullscreen) {
                    document.msExitFullscreen();
                }
            }
        }

        // Handle fullscreen change events
        document.addEventListener('fullscreenchange', exitHandler);
        document.addEventListener('webkitfullscreenchange', exitHandler);
        document.addEventListener('mozfullscreenchange', exitHandler);
        document.addEventListener('MSFullscreenChange', exitHandler);

        function exitHandler() {
            if (!document.fullscreenElement && !document.webkitIsFullScreen && !document.mozFullScreen && !document.msFullscreenElement) {
                // Kembali ke normal
                console.log('Exited fullscreen');
            }
        }

        // Auto show modal script
        document.addEventListener('DOMContentLoaded', function() {
            const statusBayar = '{{ $pendaftaran->status_bayar }}';
            const qrcodeUrl = '{{ $pendaftaran->qrcode_url }}';
            
            if (statusBayar === 'PAID' && qrcodeUrl) {
                setTimeout(() => {
                    const qrCodeModal = new bootstrap.Modal(document.getElementById('qrCodeModal'));
                    qrCodeModal.show();
                }, 1000);
            }
        });

        const btnQrCode = document.getElementById('btn-qrcode-open');
        if (btnQrCode) {
            btnQrCode.addEventListener('click', function() {
                const modal = new bootstrap.Modal(document.getElementById('qrCodeModal'));
                modal.show();
            });
        }
        </script>

    <script>
    document.addEventListener('DOMContentLoaded', function() {
        // Cek apakah perlu menampilkan modal
        const statusBayar = '{{ $pendaftaran->status_bayar }}';
        const viaBayar = '{{ $pendaftaran->via_bayar }}';
        
        if (statusBayar === 'PENDING' && (!viaBayar || viaBayar === 'Belum Dipilih' || viaBayar === 'PENDING')) {
            // Tampilkan modal otomatis setelah 1 detik
            setTimeout(() => {
                const paymentModal = new bootstrap.Modal(document.getElementById('paymentModal'));
                paymentModal.show();
            }, 1000);
        }

        const btnLanjutkan = document.getElementById('btn-lanjutkan-pembayaran');
        if (btnLanjutkan) {
            btnLanjutkan.addEventListener('click', function() {
                const modal = new bootstrap.Modal(document.getElementById('paymentModal'));
                modal.show();
            });
        }

        // Variabel untuk pembayaran
        const totalTagihan = {{ $pendaftaran->total_pembayaran }};
        let selectedMethod = null;
        
        // Inisialisasi ringkasan
        updatePaymentSummary();

        // Event listener untuk pemilihan metode pembayaran
        document.querySelectorAll('.payment-method-card').forEach(card => {
            card.addEventListener('click', function() {
                // Hapus kelas selected dari semua card
                document.querySelectorAll('.payment-method-card').forEach(c => {
                    c.classList.remove('selected');
                });
                
                // Tambah kelas selected ke card yang diklik
                this.classList.add('selected');
                
                // Simpan metode yang dipilih
                selectedMethod = {
                    method: this.dataset.method,
                    type: this.dataset.type,
                    feePercent: this.dataset.feePercent,
                    feeFlat: this.dataset.feeFlat
                };
                
                // Aktifkan tombol bayar
                document.getElementById('btn-bayar-sekarang').disabled = false;
                
                // Update ringkasan pembayaran
                updatePaymentSummary();
            });
        });
        
        // Fungsi untuk memperbarui ringkasan pembayaran
        function updatePaymentSummary() {
            const totalTagihanElement = document.getElementById('modal-total-tagihan');
            const biayaAdminElement = document.getElementById('modal-biaya-admin');
            const totalBayarElement = document.getElementById('modal-total-bayar');
            
            // Format angka ke Rupiah
            const formatRupiah = (angka) => {
                return 'Rp ' + parseInt(angka).toLocaleString('id-ID');
            };
            
            // Tampilkan total tagihan
            totalTagihanElement.textContent = formatRupiah(totalTagihan);
            
            // Hitung biaya admin
            let biayaAdmin = 0;
            let totalBayarNoAdmin = 0;
            let feeFlat = 0;
            if (selectedMethod) {
                if (selectedMethod.feePercent && selectedMethod.feeFlat) {
                    feeFlat = parseInt(selectedMethod.feeFlat);               // contoh: 750

                    // Hitung admin persen (HARUS sama seperti PHP)
                    totalBayarNoAdmin = Math.ceil(totalTagihan / (1 - (parseFloat(selectedMethod.feePercent) / 100)));

                    // Total admin = persentase + flat fee
                    biayaAdmin = Math.ceil(totalBayarNoAdmin - totalTagihan + feeFlat);
                } else if (selectedMethod.feePercent) {
                    totalBayarNoAdmin = Math.ceil(totalTagihan / (1 - (parseFloat(selectedMethod.feePercent) / 100)));
                    biayaAdmin = totalBayarNoAdmin - totalTagihan;
                } else if (selectedMethod.feeFlat) {
                    biayaAdmin = parseInt(selectedMethod.feeFlat);
                }
            }
            
            // Tampilkan biaya admin
            biayaAdminElement.textContent = formatRupiah(biayaAdmin);
            
            // Hitung dan tampilkan total bayar
            const totalBayar = totalTagihan + biayaAdmin;
            totalBayarElement.textContent = formatRupiah(totalBayar);
        }
        
        // Event listener untuk tombol bayar sekarang
        document.getElementById('btn-bayar-sekarang').addEventListener('click', function() {
            if (!selectedMethod) {
                alert('Silakan pilih metode pembayaran terlebih dahulu.');
                return;
            }
            
            // Tampilkan loading
            this.disabled = true;
            this.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Memproses...';
            
            // Simpan data pembayaran (akan diintegrasikan dengan payment gateway)
            processPayment(selectedMethod);
        });
        
        // Fungsi untuk memproses pembayaran
        function processPayment(paymentMethod) {
            const paymentData = {
                id_pendaftaran: '{{ $pendaftaran->id_pendaftaran }}',
                payment_method: paymentMethod.method,
                payment_type: paymentMethod.type,
                _token: '{{ csrf_token() }}'
            };
            
            const btnBayar = document.getElementById('btn-bayar-sekarang');
            
            console.log('Payment data:', paymentData);

            fetch('{{ route("pld2025.bayar.pendaftaran") }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}',
                    'Accept': 'application/json'
                },
                body: JSON.stringify(paymentData)
            })
            .then(response => {
                console.log('Response status:', response.status);
                console.log('Response headers:', response.headers);
                if (!response.ok) {
                    throw new Error(`HTTP error! status: ${response.status}`);
                }
                return response.json();
            })
            .then(data => {
                console.log('Full response:', data); // Lihat di browser console
                
                if (data.success) {
                    window.location.href = data.redirect_url;
                } else {
                    let errorMessage = 'Terjadi kesalahan: ' + data.message;
                    
                    // Tampilkan debug info di console
                    if (data.debug) {
                        console.error('Debug info:', data.debug);
                        errorMessage += '\n\nLihat console browser untuk detail error.';
                    }
                    
                    alert(errorMessage);
                    btnBayar.disabled = false;
                    btnBayar.innerHTML = '<i class="fas fa-credit-card me-2"></i>Bayar Sekarang';
                }
            })
            .catch(error => {
                console.error('Fetch error:', error);
                alert('Terjadi kesalahan koneksi. Periksa console browser untuk detail.');
                btnBayar.disabled = false;
                btnBayar.innerHTML = '<i class="fas fa-credit-card me-2"></i>Bayar Sekarang';
            });
        }
        
        // Fungsi untuk menghitung biaya admin
        function calculateAdminFee(amount, method) {
            if (method.feePercent) {
                return Math.round(amount * (parseFloat(method.feePercent) / 100));
            } else if (method.feeFlat) {
                return parseInt(method.feeFlat);
            }
            return 0;
        }
    });
    </script>
</body>
</html>