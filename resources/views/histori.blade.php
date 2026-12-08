<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <!-- Favicons -->
    <link href="{{ asset('assets/images/pl/icon.png') }}" rel="icon">
    <title>Histori Pendaftaran - Palestine Day 2026</title>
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
            background: 
                linear-gradient(180deg, rgba(181,86,235,0.22), rgba(255,132,200,0.22)),
                url('/assets/images/pl/bg-new.png') no-repeat center/cover;
            background-size: cover;
            background-position: center;
            background-repeat: no-repeat;
            color: white;
            padding: 180px 20px 100px;
            text-align: center;
            position: relative;
            min-height: 60vh;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .hero-content {
            max-width: 800px;
            margin: 0 auto;
            width: 100%;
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

        /* Search Section */
        .search-section {
            padding: 60px 20px;
            background: #fff;
        }

        .search-container {
            max-width: 800px;
            margin: 0 auto;
            background: white;
            border-radius: 12px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
            padding: 40px 20px;
        }

        .search-title {
            font-size: 1.8rem;
            font-weight: 700;
            margin-bottom: 10px;
            color: var(--dark);
            text-align: center;
        }

        .search-subtitle {
            color: var(--gray);
            text-align: center;
            margin-bottom: 30px;
        }

        .search-form {
            display: flex;
            flex-direction: column; /* ⬅️ kunci utama */
            gap: 15px;
            margin-bottom: 20px;
            width: 100%;
        }



        .search-input {
            flex: 1 1 auto;
            padding: 15px 8px;
            border: 2px solid var(--light-gray);
            border-radius: 8px;
            font-size: 16px;
            width: 100%;
            min-width: 0;
            font-family: 'Poppins', sans-serif;
            transition: all 0.3s ease;
        }

        .search-input:focus {
            outline: none;
            border-color: var(--accent);
            box-shadow: 0 0 0 3px rgba(255, 181, 46, 0.1);
        }

        .search-btn {
            background: var(--accent);
            color: var(--dark);
            border: none;
            padding: 15px;
            border-radius: 8px;
            font-weight: 700;
            cursor: pointer;
            font-size: 16px;
            transition: all 0.3s ease;
            width: 100%;
            text-align: center;
        }

        .search-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(255, 181, 46, 0.3);
        }

        .search-note {
            text-align: center;
            color: var(--gray);
            font-size: 0.9rem;
        }

        /* Loading Spinner */
        .loading-spinner {
            display: none;
            text-align: center;
            padding: 20px;
        }

        .spinner {
            border: 4px solid #f3f3f3;
            border-top: 4px solid var(--accent);
            border-radius: 50%;
            width: 40px;
            height: 40px;
            animation: spin 1s linear infinite;
            margin: 0 auto 15px;
        }

        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }

        /* Modal Styles */
        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.5);
            z-index: 100;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }

        .modal.active {
            display: flex;
        }

        .modal-content {
            background: white;
            border-radius: 12px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.2);
            max-width: 500px;
            width: 100%;
            max-height: 90vh;
            overflow-y: auto;
            animation: modalFadeIn 0.3s ease;
        }

        @keyframes modalFadeIn {
            from { opacity: 0; transform: translateY(-20px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .modal-header {
            padding: 20px 25px;
            border-bottom: 1px solid var(--light-gray);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .modal-title {
            font-size: 1.4rem;
            font-weight: 700;
            color: var(--dark);
        }

        .close-modal {
            background: none;
            border: none;
            font-size: 24px;
            cursor: pointer;
            color: var(--gray);
            transition: color 0.3s ease;
        }

        .close-modal:hover {
            color: var(--dark);
        }

        .modal-body {
            padding: 25px;
        }

        .modal-icon {
            text-align: center;
            margin-bottom: 20px;
        }

        .modal-icon i {
            font-size: 4rem;
            margin-bottom: 15px;
        }

        .success-icon {
            color: var(--success);
        }

        .error-icon {
            color: var(--danger);
        }

        .modal-message {
            text-align: center;
            margin-bottom: 25px;
        }

        .modal-message h3 {
            font-size: 1.5rem;
            margin-bottom: 10px;
            color: var(--dark);
        }

        .modal-message p {
            color: var(--gray);
            line-height: 1.6;
        }

        .modal-actions {
            display: flex;
            gap: 10px;
            justify-content: center;
            flex-wrap: wrap;
        }

        .modal-btn {
            padding: 12px 24px;
            border: none;
            border-radius: 8px;
            font-weight: 600;
            cursor: pointer;
            font-size: 1rem;
            transition: all 0.3s ease;
            min-width: 140px;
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
        }

        .btn-secondary:hover {
            background: #d0d0d0;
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
            opacity: 0.88;
            }
            
            .hero-top-logo img{
            height: 140px !important;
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

        .close-modal-faq {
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
            <a href="{{ route('pld2025.pendaftaran.form') }}">Daftar Sekarang</a>
            <a id="openFaqModal" class="btn" >FAQ</a>
            <!-- <a href="{{ route('pld2025.pendaftaran.histori') }}">Histori Pendaftaran</a> -->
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
        <!-- <a href="{{ route('pld2025.pendaftaran.histori') }}">Histori Pendaftaran</a> -->
    </div>
    </div>

     <!-- Hero Section -->
    <section class="hero">
        <div class="hero-content">
            <h1>Histori Pendaftaran Puncak PalestineDay 2026</h1>
            <p>Masukkan ID Pendaftaran untuk menemukan data Pendaftaran yang sudah pernah dibuat</p>
        </div>
    </section>

    <!-- Search Section -->
    <section class="search-section">
        <div class="search-container">
            <h2 class="search-title">Cari Pendaftaran</h2>
            <p class="search-subtitle">Masukkan ID Pendaftaran Anda untuk melihat detail pendaftaran</p>
            
            <form class="search-form" id="searchForm">
                @csrf
                <input type="text" class="search-input" id="searchInput" name="id_pendaftaran" placeholder="(contoh: PLDFW20260001)" required>
                <button type="submit" class="search-btn" id="searchBtn">
                    <span id="btnText">Cari Pendaftaran</span>
                    <div class="loading-spinner" id="btnSpinner" style="display: none;">
                        <div class="spinner"></div>
                    </div>
                </button>
            </form>
            
            <div class="loading-spinner" id="mainSpinner">
                <div class="spinner"></div>
                <p>Mencari data pendaftaran...</p>
            </div>
            
            <p class="search-note">
                <i class="fas fa-info-circle"></i> ID Pendaftaran dapat ditemukan di pesan konfirmasi yang dikirim setelah pendaftaran
            </p>
        </div>
    </section>

    <!-- Modal Success - Data Ditemukan -->
    <div class="modal" id="successModal">
        <div class="modal-content">
            <div class="modal-header">
                <h3 class="modal-title">Data Ditemukan</h3>
                <button class="close-modal">&times;</button>
            </div>
            <div class="modal-body">
                <div class="modal-icon">
                    <i class="fas fa-check-circle success-icon"></i>
                </div>
                <div class="modal-message">
                    <h3>Pendaftaran Ditemukan!</h3>
                    <p>Data pendaftaran dengan ID <strong id="foundId"></strong> berhasil ditemukan. Silakan lihat detail pendaftaran Anda.</p>
                </div>
                <div class="modal-actions">
                    <button class="modal-btn btn-primary" id="viewDetailBtn">Lihat Detail</button>
                    <button class="modal-btn btn-secondary close-modal">Tutup</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Error - Data Tidak Ditemukan -->
    <div class="modal" id="errorModal">
        <div class="modal-content">
            <div class="modal-header">
                <h3 class="modal-title">Data Tidak Ditemukan</h3>
                <button class="close-modal">&times;</button>
            </div>
            <div class="modal-body">
                <div class="modal-icon">
                    <i class="fas fa-exclamation-circle error-icon"></i>
                </div>
                <div class="modal-message">
                    <h3>Data Tidak Ditemukan</h3>
                    <p>Maaf, data pendaftaran dengan ID <strong id="notFoundId"></strong> tidak ditemukan. Silakan periksa kembali ID yang Anda masukkan.</p>
                </div>
                <div class="modal-actions">
                    <button class="modal-btn btn-primary close-modal">Coba Lagi</button>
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

<div id="faqModal" class="custom-modal">
  <div class="custom-modal-content">
    <span class="close-modal-faq">&times;</span>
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
    const span = document.querySelector('.close-modal-faq');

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

        // Search functionality with Laravel integration
        const searchForm = document.getElementById('searchForm');
        const searchInput = document.getElementById('searchInput');
        const searchBtn = document.getElementById('searchBtn');
        const btnText = document.getElementById('btnText');
        const btnSpinner = document.getElementById('btnSpinner');
        const mainSpinner = document.getElementById('mainSpinner');
        const successModal = document.getElementById('successModal');
        const errorModal = document.getElementById('errorModal');
        const foundIdElement = document.getElementById('foundId');
        const notFoundIdElement = document.getElementById('notFoundId');
        const viewDetailBtn = document.getElementById('viewDetailBtn');
        const closeModalButtons = document.querySelectorAll('.close-modal');

        let currentIdPendaftaran = '';

        // Close modal function
        function closeModal() {
            successModal.classList.remove('active');
            errorModal.classList.remove('active');
            document.body.style.overflow = '';
        }

        // Add event listeners to close modal buttons
        closeModalButtons.forEach(button => {
            button.addEventListener('click', closeModal);
        });

        // Close modal when clicking outside
        window.addEventListener('click', (e) => {
            if (e.target === successModal || e.target === errorModal) {
                closeModal();
            }
        });

        // View detail button functionality
        viewDetailBtn.addEventListener('click', function() {
            // route('pld2025.home') menghasilkan tepat "/pld2025" — dipakai
            // sebagai pangkal alamat supaya panggilan ini ikut berpindah sendiri
            // kalau prefix halaman 2025 berubah lagi.
            window.location.href = `{{ route('pld2025.home') }}/pendaftaran/histori/${currentIdPendaftaran}`;
        });

        // Search form submission
        searchForm.addEventListener('submit', function(e) {
            e.preventDefault();
            const searchValue = searchInput.value.trim();
            
            if (searchValue) {
                // Show loading state
                btnText.style.display = 'none';
                btnSpinner.style.display = 'block';
                searchBtn.disabled = true;
                mainSpinner.style.display = 'block';
                
                currentIdPendaftaran = searchValue;

                // AJAX request to Laravel backend
                // Kirim request validasi voucher ke server
            console.log('Mengirim request untuk ID Pendaftaran:', searchValue);
            fetch("{{ route('pld2025.pendaftaran.check.histori') }}", {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                },
                body: JSON.stringify({
                    id_pendaftaran: searchValue
                })
            })
            .then(response => {
                console.log('Re:', response);
                return response.json();
            })
            .then(data => {
                console.log('Data diterima:', data.status);
                    // Hide loading state
                    btnText.style.display = 'block';
                    btnSpinner.style.display = 'none';
                    searchBtn.disabled = false;
                    mainSpinner.style.display = 'none';
                    
                    if (data.data.status === 'success') {
                        // Show success modal
                        foundIdElement.textContent = searchValue;
                        successModal.classList.add('active');
                        document.body.style.overflow = 'hidden';
                    } else {
                        // Show error modal
                        notFoundIdElement.textContent = searchValue;
                        errorModal.classList.add('active');
                        document.body.style.overflow = 'hidden';
                    }
                })
                .catch(error => {
                    // Hide loading state
                    btnText.style.display = 'block';
                    btnSpinner.style.display = 'none';
                    searchBtn.disabled = false;
                    mainSpinner.style.display = 'none';
                    
                    console.error('Error:', error);
                    alert('Terjadi kesalahan saat mencari data. Silakan coba lagi.');
                });
            }
        });
    </script>
</body>
</html>