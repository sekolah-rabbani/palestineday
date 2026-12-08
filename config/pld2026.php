<?php

/*
|--------------------------------------------------------------------------
| Palestine Day 2026 — Konfigurasi
|--------------------------------------------------------------------------
| Terpisah penuh dari konfigurasi Palestine Day 2025.
|
| Prinsipnya: TIDAK ADA nominal, nomor telepon, atau path aset yang ditulis
| langsung di dalam view. Semua yang mungkin berubah menjelang hari-H
| dikumpulkan di sini supaya panitia tidak perlu menyentuh Blade.
*/

return [

    /*
    |--------------------------------------------------------------------------
    | Biaya pendaftaran
    |--------------------------------------------------------------------------
    | BELUM FINAL. Nominal 15.000/orang adalah angka sementara dari panitia.
    | Ketika sudah diputuskan, cukup ubah angka di sini — tidak ada tempat lain
    | yang menyimpan salinan nilai ini.
    |
    | Biaya ini SUDAH termasuk Kit Macrame, dan dikalikan jumlah peserta.
    */
    'biaya_pendaftaran' => 15000,

    /*
    |--------------------------------------------------------------------------
    | Peserta
    |--------------------------------------------------------------------------
    */
    'maks_peserta' => 5,

    /*
    |--------------------------------------------------------------------------
    | Batas waktu pendaftaran
    |--------------------------------------------------------------------------
    | Ditampilkan di landing page dan formulir, dan DITEGAKKAN di server:
    | setelah lewat, POST formulir ditolak walau tombolnya dipaksa aktif.
    |
    | Panitia bebas mengubah tanggalnya kapan saja — cukup di sini, tidak ada
    | salinan nilai ini di tempat lain. Isi null untuk membuka pendaftaran
    | tanpa batas waktu (mis. kalau jadwalnya digeser dan tanggal baru belum
    | ditetapkan); selama null, seluruh peringatan batas waktu ikut hilang
    | dengan sendirinya.
    */
    'batas_pendaftaran' => '2026-11-04 14:00',

    /*
    |--------------------------------------------------------------------------
    | Tanggal puncak acara
    |--------------------------------------------------------------------------
    | Dipakai jalur on-the-spot untuk mengisi `waktu_hadir`. Pendaftar OTS
    | yang mendaftar SEBELUM tanggal ini sudah dilunasi dan menerima kitnya
    | di meja, tetapi acaranya belum berlangsung — jadi jam kedatangan mereka
    | dicatat pada hari puncak pukul 00:00, bukan pada saat panitia menekan
    | tombol konfirmasi. Lihat Pld2026OtsController::waktuHadirOts().
    |
    | Sengaja terpisah dari `hari_h.tanggal`, yang berupa teks bebas untuk
    | ditampilkan dan bisa saja kosong: aturan ini perlu tanggal yang PASTI
    | terbaca, bukan teks yang harus ditebak. Boleh ditimpa lewat baris
    | `tanggal_puncak` di tabel pl_2026_pengaturan bila jadwalnya bergeser.
    */
    'tanggal_puncak' => '2026-11-14',

    /*
    |--------------------------------------------------------------------------
    | Cakupan wilayah
    |--------------------------------------------------------------------------
    | Kegiatan ini berlangsung di unit-unit Sekolah Rabbani, BUKAN se-Indonesia.
    | Dipakai landing page supaya kalimatnya tidak mengklaim lebih luas daripada
    | yang sebenarnya — klaim berlebihan juga merugikan saat berkas MURI
    | diperiksa.
    |
    | Daftar kotanya TIDAK ditulis di sini: itu dibaca dari master lokasi
    | (m_lokasi_sekolah) lewat App\Services\Pld2026Lokasi, supaya tidak ada dua
    | sumber kebenaran yang bisa saling bertentangan.
    */
    'wilayah' => 'Jawa Barat & DKI Jakarta',

    /*
    |--------------------------------------------------------------------------
    | Kode unik
    |--------------------------------------------------------------------------
    | Batas atas kode unik. Boleh 999 (selalu 3 digit) selama pendaftaran per
    | hari tidak mendekati angka itu — lihat Pld2026KodeUnik untuk alasannya.
    */
    'kode_unik_max' => 999,

    /*
    |--------------------------------------------------------------------------
    | Donasi & kontribusi
    |--------------------------------------------------------------------------
    | Donasi WAJIB (minimal 1), kontribusi operasional OPSIONAL (minimal 1 bila
    | diisi). Angka di bawah hanya untuk tombol pilihan cepat di form.
    */
    'donasi_cepat' => [25000, 50000, 100000],
    'minimal_donasi' => 1,
    'minimal_operasional' => 1,

    /*
    |--------------------------------------------------------------------------
    | Target rekor MURI
    |--------------------------------------------------------------------------
    | BELUM FINAL. Angka 1.000 adalah angka sementara dari panitia.
    |
    | Dipakai landing page untuk progress bar "menuju rekor". Isi 0 kalau
    | panitia belum menetapkan target: blok progresnya otomatis tidak
    | ditampilkan sama sekali, bukan menampilkan bar nol persen.
    */
    'target_peserta_muri' => 1000,

    /*
    |--------------------------------------------------------------------------
    | Kontak panitia
    |--------------------------------------------------------------------------
    | Dipakai tombol "Permasalahan Saat Pembayaran" yang membuka WhatsApp
    | dengan pesan terisi otomatis. Format internasional tanpa tanda plus.
    */
    'wa_panitia' => '6285117795472',

    /*
    |--------------------------------------------------------------------------
    | Identitas & kanal resmi
    |--------------------------------------------------------------------------
    | Dipakai footer landing page. Senada dengan aturan di atas: tidak ada teks
    | yang mungkin berubah ditulis langsung di dalam view.
    |
    | Alamat puncak acara sengaja TIDAK ada di sini — itu bagian dari jadwal
    | yang masih menunggu konfirmasi panitia, bukan identitas lembaga.
    */
    'alamat_sekretariat' => 'Jln. A.H. Nasution No. 285, Pasanggrahan, Kec. Ujung Berung, Kota Bandung, Jawa Barat',

    'instagram' => 'sekolahrabbani',

    /*
    |--------------------------------------------------------------------------
    | Info hari-H
    |--------------------------------------------------------------------------
    | Sengaja null/kosong sampai panitia menetapkannya. Selama masih kosong,
    | halaman status pendaftar menampilkan "Menunggu penetapan panitia" —
    | bukan mengosongkan barisnya, dan bukan pula mengarang tanggal.
    |
    | `dibawa` adalah daftar<string> barang yang perlu dibawa peserta.
    | Contoh pengisian oleh panitia:
    |   'tanggal' => 'Sabtu, 14 Maret 2026',
    |   'jam'     => '07.00 – 11.00 WIB',
    |   'lokasi'  => 'Lapangan Sekolah Rabbani, Ujung Berung',
    |   'dibawa'  => ['Botol minum', 'Alas duduk'],
    |   'catatan' => 'Datang 30 menit lebih awal untuk registrasi ulang.',
    */
    'hari_h' => [
        'tanggal' => null,
        'jam'     => null,
        'lokasi'  => null,
        'dibawa'  => [],
        'catatan' => null,
    ],

    /*
    |--------------------------------------------------------------------------
    | Video tutorial macrame
    |--------------------------------------------------------------------------
    | Ditampilkan di halaman depan supaya calon pendaftar melihat sendiri apa
    | yang akan dikerjakan sebelum membayar.
    |
    | Isinya boleh ID videonya saja ("K6ZErBJmEek) atau tautan utuh hasil
    | salin dari YouTube ("https://www.youtube.com/watch?v=...") — keduanya
    | dibaca sama oleh Pld2026Controller, jadi panitia tidak perlu memotong
    | sendiri tautannya.
    |
    | Dikosongkan berarti blok videonya hilang dari halaman dan halaman tetap
    | ter-render utuh. Itu keadaan yang sah.
    |
    | CATATAN: video yang terpasang sekarang BUKAN tutorial macrame — judulnya
    | "Ucap 3000 Orang Tentang Sekolah Rabbani". Ia dipasang sementara supaya
    | tata letak bloknya bisa dinilai. Ganti dengan ID tutorial begitu panitia
    | mengunggahnya.
    */
    'video_tutorial' => 'K6ZErBJmEek',

    /*
    |--------------------------------------------------------------------------
    | Barcode peserta
    |--------------------------------------------------------------------------
    | Awalan muatan barcode yang dirender Pld2026QrCode. Sengaja kosong secara
    | bawaan: yang dipindai adalah `no_peserta` apa adanya, dan itu sudah unik
    | di seluruh tabel. Isi hanya bila panel pemindai nanti menuntut penanda
    | versi, misalnya 'PLD26:' — lihat docblock Pld2026QrCode.
    */
    'barcode_prefix' => '',

    /*
    |--------------------------------------------------------------------------
    | Tampilan statistik
    |--------------------------------------------------------------------------
    | Lama cache angka statistik landing page, dalam detik. Angkanya dihitung
    | dari tabel 2026 dan tidak perlu real-time — hitungan langsung tiap kali
    | halaman dibuka hanya membebani database tanpa menambah manfaat.
    */
    'statistik_cache_detik' => 300,

    /*
    |--------------------------------------------------------------------------
    | Aset
    |--------------------------------------------------------------------------
    | Path relatif terhadap public/. Wajib ada di KEDUA pohon aset
    | (`public/assets/...` dan `assets/...`) — lihat README di folder aset.
    |
    | Nilai di sini hanyalah CADANGAN. Yang dipakai halaman adalah pengaturan
    | `qris_asset` di database (lihat Pld2026Pengaturan), supaya panitia bisa
    | mengganti kode QR di tengah acara tanpa menyentuh berkas ini. Nilainya
    | disamakan dengan pengaturan itu supaya kedua halaman menunjuk gambar yang
    | sama ketika pengaturannya belum pernah diisi — sebelumnya di sini masih
    | tertulis qris_sederec.png, yaitu kode lama yang sudah tidak dipakai jalur
    | pembayaran online mana pun.
    */
    'qris_asset' => 'assets/images/pld2026/qris_pld2026.png',

    /*
    |--------------------------------------------------------------------------
    | Merchandise
    |--------------------------------------------------------------------------
    | Masih placeholder. Merchandise dijual di web terpisah, jadi ini hanya
    | tautan keluar — belum ada halaman merchandise di aplikasi ini.
    */
    'merchandise_url' => '#',

    /*
    |--------------------------------------------------------------------------
    | Tautan akses lewat email
    |--------------------------------------------------------------------------
    | Satu email = satu tautan, dan tautan itu menampilkan SEMUA pendaftaran
    | milik email tersebut (bukan memilih salah satu), sehingga orang yang
    | mendaftar dua kali tetap terjangkau.
    |
    | Masa berlaku 30 hari dihitung dari saat tautan diminta.
    */
    'akses_expired_days' => 30,

    /*
    |--------------------------------------------------------------------------
    | Gerbang pembukaan desain baru
    |--------------------------------------------------------------------------
    | Desain baru 2026 tinggal di alamat utama (root), tetapi belum boleh
    | dilihat pengunjung sampai waktu yang ditentukan. Selama belum waktunya,
    | root menampilkan halaman intermezzo dan alamat desain baru yang lain
    | menampilkan halaman "belum dibuka".
    |
    | Ketiganya dibaca lewat Pld2026Pengaturan, sehingga panitia bisa
    | mengubahnya lewat phpMyAdmin tanpa menyentuh berkas ini. Nilai di bawah
    | hanyalah CADANGAN — sama seperti qris_asset di atas. Ia dipakai saat
    | barisnya belum ada di tabel `pl_2026_pengaturan`, dan itulah yang
    | membuat aplikasi tetap berperilaku benar sebelum berkas SQL
    | __pld2026_barulagi_06_gerbang.sql dijalankan.
    |
    | Sengaja disamakan persis dengan nilai awal di berkas SQL itu, supaya
    | tidak ada dua perilaku berbeda antara lingkungan yang sudah menjalankan
    | SQL-nya dan yang belum.
    |
    | Catatan penting soal pengosongan:
    |   gerbang_buka kosong       -> gerbang TIDAK PERNAH terbuka.
    |                                Perhatikan bedanya dengan "barisnya tidak
    |                                ada": baris yang ADA tapi dikosongkan
    |                                sengaja TIDAK jatuh ke nilai di bawah —
    |                                itulah perilaku Pld2026Pengaturan::ambil()
    |                                terhadap kolom `batas_pendaftaran`, dan
    |                                kolom ini mengikutinya. Untuk membuka
    |                                lebih awal, ISI dengan waktu yang sudah
    |                                lewat; jangan dikosongkan.
    |   kata_kunci_tester kosong  -> tombol "Saya Tester" MATI. Kata kunci
    |                                kosong tidak pernah dianggap cocok.
    |   sandi_desain_lama kosong  -> /pld2026-old TERKUNCI untuk semua orang.
    |
    | Ketiganya karena itu "gagal ke arah tertutup": menghapus barisnya di
    | database tidak akan pernah membuka desain baru lebih awal. Untuk membuka
    | lebih awal, ISI kolomnya dengan waktu yang sudah lewat — jangan
    | dikosongkan.
    |
    | PERINGATAN: dua yang terakhir adalah rahasia dan tertulis apa adanya di
    | sini, jadi ikut ke dalam git. Itu pertukaran yang sudah disadari supaya
    | panitia bisa menggantinya sendiri lewat phpMyAdmin; penjelasan lengkapnya
    | ada di header __pld2026_barulagi_06_gerbang.sql.
    */
    'gerbang_buka' => '2026-10-01 13:01',
    'kata_kunci_tester' => 'pld2026',
    'sandi_desain_lama' => 'antechasync2026',

    /*
    |--------------------------------------------------------------------------
    | Email
    |--------------------------------------------------------------------------
    | Memakai mailer `pld2026` yang terpisah dari mailer 2025 — lihat
    | config/mail.php.
    |
    | CATATAN: PLD2026_MAIL_USERNAME (.env) adalah akun Gmail, sedangkan
    | from_address di bawah domain sekolah. Gmail menolak alamat pengirim yang
    | bukan akun terautentikasi kecuali alamat itu didaftarkan sebagai alias
    | "Send mail as". Kalau gagal dengan 550 From address not allowed, ubah
    | nilainya ke alamat Gmail-nya.
    |
    | PERINGATAN MASALAH DELIVERABILITY (diperiksa 2026-09-23).
    |
    | Surat keluar dari server Google, tetapi From-nya domain sekolah. Akibatnya,
    | selama DNS rabbani.sch.id belum diperbaiki, surat akan masuk SPAM:
    |
    |   SPF    v=spf1 include:_spf.mx.cloudflare.net ~all
    |          Google TIDAK termasuk di dalamnya -> softfail.
    |   DKIM   tidak ada untuk selector mana pun. Gmail menandatangani dengan
    |          d=gmail.com, bukan rabbani.sch.id -> tidak selaras.
    |   DMARC  _dmarc.rabbani.sch.id tidak ada.
    |   MX     Cloudflare Email Routing — domain ini menerima lewat Cloudflare,
    |          jadi alamatnya tidak bisa mengirim apa pun dengan sendirinya.
    |
    | Gejala yang menyertai: nama pengirim hilang dan hanya tampak alamatnya.
    | Itu bukan bug di sisi kita — header dari sini sudah benar
    | (From: NAMA <alamat>) dan sudah diverifikasi. Nama itu dibuang Gmail
    | selama alamatnya belum terdaftar sebagai alias "Send mail as". Setelah
    | aliasnya didaftarkan, namanya muncul kembali tanpa perubahan kode.
    |
    | MENAMBAH include:_spf.google.com KE SPF SEKOLAH TIDAK MENOLONG.
    | Sudah sempat saya sarankan, dan itu keliru. Gmail menilai SPF terhadap
    | ENVELOPE (Return-Path), bukan header From. Untuk surat alias lewat Gmail,
    | envelope-nya tetap alamat Gmail-nya, sehingga yang diperiksa adalah SPF
    | gmail.com — dan itu memang lulus. Hasilnya "SPF: PASS" yang terlihat
    | melegakan padahal TIDAK SELARAS dengan domain From.
    |
    | Jadi DMARC tidak akan pernah lulus selama From-nya @rabbani.sch.id,
    | karena satu-satunya jalan adalah DKIM yang ditandatangani rabbani.sch.id,
    | dan akun Gmail biasa selalu menandatangani d=gmail.com. Pilihannya:
    |
    |   1. Google Workspace untuk rabbani.sch.id, pasang DKIM di admin console
    |      (Gmail lalu menandatangani d=rabbani.sch.id -> selaras -> lulus).
    |   2. Layanan pengiriman transaksional (Brevo/Resend/Mailgun) yang
    |      menandatangani rabbani.sch.id.
    |   3. Sudahi memakai domain sekolah: jadikan from_address alamat Gmail-nya
    |      sendiri. Maka From, envelope, dan DKIM semuanya gmail.com — selaras,
    |      lulus, tanpa menyentuh DNS.
    |
    | Catatan tambahan: Message-ID pernah keluar sebagai <…@127.0.0.1> karena
    | Laravel jatuh ke $_SERVER['SERVER_NAME']. Itu sudah diperbaiki lewat kunci
    | 'domain' pada mailer pld2026 di config/mail.php.
    */
    'mail' => [
        'mailer' => 'pld2026',
        'from_address' => env('PLD2026_MAIL_FROM_ADDRESS', env('PLD2026_MAIL_USERNAME')),
        'from_name' => env('PLD2026_MAIL_FROM_NAME', 'Palestine Day 2026'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Pengingat H-1 (email 5) — saklar hidup/mati
    |--------------------------------------------------------------------------
    | Email 5 (`pengingat-hari-h`) TIDAK memilih penerimanya satu per satu:
    | sekali dijalankan pada H-1, ia mengirim ke SELURUH pendaftar yang
    | status_bayar-nya 'terverifikasi'. Akun Gmail panitia dibatasi sekitar
    | 500 penerima per hari, jadi dengan pendaftar sebanyak sekarang satu kali
    | HIT saja bisa menghabiskan kuota — dan kuota itu dipakai bersama email
    | pendaftaran, verifikasi, serta pengingat bayar yang jauh lebih penting.
    |
    | Selama false, GET /api/pld2026/pengingat?tipe_email=pengingat-hari-h
    | tetap menjawab HTTP 200 dengan `dijalankan: false` dan alasan yang
    | menyebutkan saklar ini — cron di project sebelah tidak mencatatnya
    | sebagai kegagalan, dan tidak ada satu pun email yang keluar.
    |
    | Mengaktifkannya kembali cukup dengan mengubah nilai ini menjadi true
    | setelah kapasitas email (atau jumlah pendaftar) memungkinkan. Kuota
    | harian tidak dilacak aplikasi ini, jadi pengiriman bertahap tetap harus
    | diatur dari sisi cron/penyedia email.
    */
    'pengingat_hari_h_aktif' => false,

    /*
    |--------------------------------------------------------------------------
    | Token API
    |--------------------------------------------------------------------------
    | Token yang wajib disertakan pada setiap permintaan ke endpoint di bawah
    | /api/pld2026/*. Keduanya dipasang lewat middleware `pld2026.token`
    | (lihat app/Http/Middleware/Pld2026ApiToken.php).
    |
    | SENGAJA TIDAK PUNYA NILAI BAWAAN. Kalau kosong, middleware-nya menolak
    | SEMUA permintaan — bukan meloloskan semuanya. Bawaan yang kelihatan
    | ramah seperti 'rahasia' justru berubah jadi pintu terbuka begitu berkas
    | ini ikut ter-commit tanpa .env yang mengisinya.
    |
    | Isi keduanya di .env dengan kalimat acak yang panjang, misalnya hasil
    | `php -r "echo bin2hex(random_bytes(24));"`.
    */
    'api' => [

        /*
        | Panel uji email (/api/pld2026/email/*).
        |
        | Endpoint itu bisa memicu pengiriman email SUNGGUHAN lewat akun Gmail
        | panitia, jadi tidak boleh terbuka: selain bisa dipakai mengirim
        | email atas nama panitia, kuota Gmail yang habis karenanya akan ikut
        | mematikan email pendaftaran yang asli.
        |
        | Alat pengembangan — boleh dikosongkan begitu tidak dipakai lagi,
        | tanpa mengganggu API verifikasi di bawahnya.
        */
        'test' => [
            'token' => env('PLD2026_TEST_TOKEN'),
        ],

        /*
        | API verifikasi pembayaran (/api/pld2026/verifikasi).
        |
        | Dipanggil project lain yang melakukan verifikasi pembayaran. Token
        | terpisah dari panel uji karena konsekuensinya berbeda: endpoint ini
        | MENANDAI PENDAFTARAN SEBAGAI SUDAH DIBAYAR dan mencatat donasi.
        | Bocornya token ini berarti orang lain bisa memverifikasi
        | pendaftaran tanpa uang masuk.
        */
        'verifikasi' => [
            'token' => env('PLD2026_VERIFIKASI_TOKEN'),
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | API kelas Sekolah Rabbani
    |--------------------------------------------------------------------------
    | Kolom Kelas di formulir pendaftaran diambil dari API internal Sekolah
    | Rabbani, bukan diketik bebas. Datanya disaring ke unit yang dipilih
    | pendaftar (lihat App\Services\Pld2026Kelas).
    |
    | TOKEN SENGAJA DIBACA DARI .env, BUKAN DITULIS DI SINI. Dua alasannya:
    | berkas ini ikut ter-commit sedangkan .env tidak, dan token ini juga
    | TIDAK BOLEH sampai ke browser — yang dikirim ke klien hanya nama kelas,
    | karena seluruh pemanggilan API dilakukan di sisi server.
    |
    | Selama tokennya kosong, fitur ini mati dengan tenang: kolom Kelas
    | kembali jadi isian teks biasa dan pendaftar tetap bisa mendaftar.
    */
    'kelas_api' => [
        'url'   => env('PLD2026_GEN_API_URL', 'https://sekolahrabbani.sch.id/api/gen/v1/kelas'),
        'token' => env('PLD2026_GEN_TOKEN'),

        // Detik. Daftar kelas jarang berubah, jadi hasilnya disimpan lama.
        'timeout' => 8,
        'cache_detik' => 3600,

        // Kegagalan disimpan sebentar saja — cukup untuk mencegah API yang
        // mati dipanggil ulang setiap kali pendaftar berpindah unit, tanpa
        // membuat fitur ini ikut mati selama satu jam hanya karena satu
        // gangguan sesaat.
        'cache_gagal_detik' => 60,
    ],

    /*
    |--------------------------------------------------------------------------
    | API lokasi karyawan Sekolah Rabbani
    |--------------------------------------------------------------------------
    | Dipakai halaman pendaftaran on-the-spot: panitia yang membuka halaman itu
    | sudah diketahui unit kerjanya dari akunnya, jadi lokasi dan unit
    | pendaftaran terisi sendiri tanpa perlu dipilih — panitia cukup
    | memastikan, bukan mengetik.
    |
    | Kunci terpisah dari `kelas_api` di atas, bukan menumpang salah satu
    | nilainya. Keduanya memakai token yang sama hari ini, tetapi alamatnya
    | berbeda dan salah satunya bisa berpindah tanpa yang lain ikut berpindah.
    | Menumpang berarti memotong string URL di kode, dan itu jenis kerapuhan
    | yang baru ketahuan saat acara berlangsung.
    |
    | TOKEN SENGAJA DIBACA DARI .env — alasannya sama seperti kelas_api: berkas
    | ini ikut ter-commit sedangkan .env tidak, dan tokennya tidak pernah boleh
    | sampai ke browser. Seluruh pemanggilan dilakukan di sisi server.
    |
    | Selama tokennya kosong, halaman on-the-spot tetap berjalan: unit jatuh ke
    | pengisian manual. Panitia di lokasi TIDAK BOLEH gagal mendaftarkan orang
    | hanya karena sebuah API tidak bisa dihubungi — lihat Pld2026Karyawan.
    */
    'karyawan_api' => [
        // {nik} diganti di sisi server; lihat Pld2026Karyawan::ambil().
        'url'   => env('PLD2026_GEN_API_URL_KARYAWAN', 'https://sekolahrabbani.sch.id/api/gen/v1/karyawan'),
        'token' => env('PLD2026_GEN_TOKEN'),

        'timeout' => 8,

        // Lokasi kerja karyawan jarang berpindah, jadi hasilnya boleh disimpan
        // lama. Ini juga yang membuat panitia bisa berpindah-pindah halaman
        // tanpa memanggil API berulang kali.
        'cache_detik' => 300,

        // Kegagalan disimpan lebih singkat, dengan alasan yang sama seperti
        // pada kelas_api: gangguan sesaat jangan sampai mematikan pengisian
        // otomatis selama masa cache yang panjang.
        'cache_gagal_detik' => 60,
    ],

];
