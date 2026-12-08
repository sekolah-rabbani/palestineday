{{--
  Tata letak khusus halaman pendaftaran on-the-spot.

  ---------------------------------------------------------------------------
  MENGAPA BERKAS INI ADA
  ---------------------------------------------------------------------------
  layout.blade.php mengunci .main-container pada 480px supaya halaman pendaftar
  terasa seperti formulir di ponsel — dan itu memang benar untuk calon peserta
  yang membuka tautan dari WhatsApp. Panitia di meja pendaftaran memakai
  laptop atau tablet, dan mengisi formulir 480px di layar 1440px berarti
  menggulir bolak-balik hanya untuk melihat satu kolom.

  Karena itu halaman ini dilebarkan — TANPA menyentuh layout.

  ---------------------------------------------------------------------------
  MENGAPA TIDAK ADA MEDIA QUERY DI SINI
  ---------------------------------------------------------------------------
  Di dalam layout, pelebaran desktop berada di dalam `@media (min-width:900px)`
  yang menetapkan margin dan sudut membulat, sedangkan batas 480px-nya duduk di
  aturan `.main-container` biasa di LUAR media query.

  Media query tidak menambah specificity. Jadi aturan `.main-container` biasa
  yang muncul BELAKANGAN menang atas isi media query itu — dan @stack('kepala')
  dirender persis setelah blok <style> layout. Itulah sebabnya `.main-container`
  di bawah ditulis tanpa media query: kalau ia dibungkus media query, ia akan
  kalah dari aturan 480px yang ditulis lebih awal.

  ---------------------------------------------------------------------------
  UKURAN YANG DIPAKAI SEBAGAI PATOKAN
  ---------------------------------------------------------------------------
  Halaman ini dirancang untuk dipakai BERDIRI, di depan antrean, pada tablet
  atau laptop. Dua ukuran karena itu diperlakukan sebagai batas, bukan saran:

    * Tinggi. Setiap guliran berarti antrean berhenti. Karena itu ringkasan
      dan tombol lanjut tidak lagi duduk di dasar dokumen (yang menuntut
      guliran) melainkan di BILAH LENGKET yang selalu terlihat — lihat
      .ots-bilah.
    * Sasaran sentuh. Tombol dan kotak pilihan tidak lebih kecil dari ~40px,
      supaya tidak perlu membidik.

  ---------------------------------------------------------------------------
  MENGAPA AMAN UNTUK HALAMAN LAIN
  ---------------------------------------------------------------------------
  @push('kepala') bersifat per-request: isi berkas ini hanya ikut terkirim pada
  permintaan yang memanggilnya. Halaman /pld2026/pendaftaran TIDAK memanggilnya,
  sehingga .main-container-nya tetap 480px. Sifat itu diuji lewat HTTP, bukan
  diasumsikan.
--}}

<style>
  /* Lebar halaman panitia. Ditulis tanpa media query — lihat catatan di atas. */
  .main-container{max-width:1180px}

  /* ---------------------------------------------------------------------
     Kisi utama: formulir di kiri, ringkasan di kanan.

     Dipakai langkah KONFIRMASI dan SELESAI saja. Langkah formulir tidak lagi
     memakainya: di sana ringkasannya pindah ke bilah lengket di bawah, supaya
     tidak ada satu pun kolom yang hanya bisa dibaca setelah menggulir.
     ---------------------------------------------------------------------
     minmax(0, 1fr), bukan 1fr, dan JANGAN overflow:hidden di mana pun.
     Kolom grid dengan `1fr` polos memakai lebar minimum kontennya, sehingga
     satu kolom isian yang panjang (mis. baris peserta) melebarkan kolomnya
     melewati layar dan memaksa gulir mendatar. minmax(0, …) mematikan batas
     minimum itu.

     overflow:hidden memang menyembunyikan gejala gulir mendatar, tetapi ia
     menjadikan elemennya scroll container — dan itu mematikan position:sticky
     pada header yang sengaja dipasang layout, DAN pada bilah lengket di bawah.
     --------------------------------------------------------------------- */
  .ots-kisi{
    display:grid;
    grid-template-columns:minmax(0,1fr);
    gap:16px;
    align-items:start;
  }
  .ots-sisi{display:flex;flex-direction:column;gap:16px;min-width:0}

  /* Dua kolom hanya kalau layarnya benar-benar cukup. Ambangnya 900px supaya
     sama dengan ambang "kartu mengambang" milik layout — kalau berbeda,
     halaman ini akan melebar sendirian pada lebar yang masih memakai
     tata letak ponsel.

     KOLOM KANAN DIPATOK LEBARNYA, bukan dibiarkan sebanding. Di langkah
     konfirmasi kolom itu memuat seluruh alur bayar — total yang dibacakan,
     pilihan cara bayar, QRIS, dan kolom nominal — dan ukuran yang berubah
     mengikuti lebar layar membuat ketiganya berpindah tempat setiap kali
     halaman dibuka di perangkat berbeda. Angka bulat yang muat di tablet juga
     membuat kolom kiri (data pendaftar, yang jarang dibaca ulang) tetap punya
     sisa lebar yang cukup. */
  @media (min-width:900px){
    .ots-kisi{grid-template-columns:minmax(0,1fr) minmax(0,410px);gap:20px}
  }

  /* Kartu ringkasan yang mengikuti guliran di layar lebar. Di layar sempit ia
     mengalir biasa — layar ponsel tidak cukup tinggi untuk memaksanya. */
  @media (min-width:900px){
    .ots-lengket{position:sticky;top:14px}
  }

  /* ---------------------------------------------------------------------
     KISI DUA KOLOM UNTUK KOLOM ISIAN PENDEK
     ---------------------------------------------------------------------
     Email dengan WhatsApp, Donasi dengan Kontribusi. Pasangan-pasangan ini
     selalu diisi berdampingan, dan menumpuknya vertikal hanya menambah tinggi
     halaman tanpa menambah keterbacaan.
     --------------------------------------------------------------------- */
  .ots-dua{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:12px}
  @media (max-width:560px){
    .ots-dua{grid-template-columns:minmax(0,1fr)}
  }

  /* ---------------------------------------------------------------------
     STRIP PANITIA
     ---------------------------------------------------------------------
     Menggantikan kartu "Panitia" yang memakan tinggi layar untuk empat baris
     daftar. Yang perlu diketahui panitia saat bekerja hanya tiga: siapa yang
     tercatat, unit mana yang akan dipakai, dan bagaimana keluar. Sisanya
     pindah ke modal bantuan di balik tombol "?".
     --------------------------------------------------------------------- */
  .ots-strip{
    display:flex;align-items:center;gap:11px;flex-wrap:wrap;
    padding:10px 13px;margin:14px;
    border:1px solid var(--fiber-200);border-radius:14px;background:#fff;
  }
  .ots-strip .inisial{
    flex:0 0 auto;width:34px;height:34px;border-radius:50%;
    display:grid;place-items:center;
    background:var(--purple-teks);color:#fff;
    font-weight:800;font-size:.82rem;letter-spacing:.3px;
  }
  .ots-strip .siapa{flex:1 1 160px;min-width:0}
  .ots-strip .siapa b{
    display:block;font-size:.88rem;color:var(--dark);line-height:1.25;
    overflow:hidden;text-overflow:ellipsis;white-space:nowrap;
  }
  .ots-strip .siapa small{font-size:.71rem;color:var(--muted)}
  .ots-strip .aksi{display:flex;gap:7px;align-items:center;flex:0 0 auto}

  /* Cip unit. Warnanya berubah saat unit harus dipilih manual — itu satu-satunya
     keadaan yang perlu terlihat dari seberang meja. */
  .ots-cip{
    font-size:.72rem;font-weight:700;padding:5px 10px;border-radius:999px;
    background:var(--fiber-100);color:var(--fiber-800);white-space:nowrap;
  }
  .ots-cip.ragu{background:var(--accent);color:var(--accent-teks)}

  /* Tombol kecil di dalam strip. .btn milik layout selebar penuh, dan di sini
     itu akan mendorong nama panitia keluar dari layar. */
  .btn-kecil{
    width:auto;display:inline-block;
    padding:7px 12px;border-radius:9px;
    border:1px solid var(--fiber-200);background:#fff;color:var(--fiber-800);
    font-family:inherit;font-size:.75rem;font-weight:700;cursor:pointer;
    text-decoration:none;text-align:center;line-height:1.2;
  }
  .btn-kecil:hover{border-color:var(--fiber-600)}
  .btn-kecil.bulat{
    width:30px;height:30px;padding:0;border-radius:50%;
    display:grid;place-items:center;font-size:.8rem;
  }
  /* Satu tombol kecil yang dinaikkan derajatnya: aksi yang paling sering
     ditekan di halamannya. Dipakai "Daftarkan berikutnya" di halaman selesai,
     yang sebelumnya tampil persis sama dengan tombol "Keluar" di sebelahnya.

     Sengaja ditulis sebagai kelas TAMBAHAN pada .btn-kecil, bukan sebagai
     pemakaian .btn-utama: .btn-utama selebar kolom dan setinggi 50px, dan di
     dalam strip ia akan mendorong nama panitia keluar dari layar. */
  .btn-kecil.aksen{
    background:var(--accent);border-color:var(--accent);
    color:var(--accent-teks);font-weight:800;
  }
  .btn-kecil.aksen:hover{filter:brightness(1.04);border-color:var(--accent)}

  /* Tombol nominal cepat di halaman ini duduk DI DALAM kolom donasi, bukan
     di atas kedua kolom seperti di formulir online. Jaraknya karena itu
     dirapatkan ke kolom di atasnya, dan margin bawahnya dihapus — yang di
     bawahnya sekarang teks bantuan, bukan kolom lain. */
  #donasi-cepat{margin:7px 0 0}
  #donasi-cepat button{padding:8px 6px;font-size:.75rem}

  /* ---------------------------------------------------------------------
     BILAH AKSI LENGKET
     ---------------------------------------------------------------------
     Ringkasan berjalan dan tombol "Lanjutkan" duduk di dasar LAYAR, bukan di
     dasar DOKUMEN. Perbedaannya seluruh gunanya berkas ini: tombol yang berada
     di dasar dokumen hanya bisa ditekan setelah menggulir melewati seluruh
     formulir, dan di depan antrean itu satu gerakan yang terjadi puluhan kali
     sehari.

     sticky (bukan fixed) dipilih supaya bilahnya berhenti sendiri di ujung
     formulir dan tidak menutupi tombol keluar maupun kaki halaman.
     --------------------------------------------------------------------- */
  .ots-bilah{
    position:sticky;bottom:0;z-index:30;
    display:flex;align-items:center;gap:10px;flex-wrap:wrap;
    margin:16px;padding:10px 13px;
    border:1px solid var(--fiber-200);border-radius:14px;
    background:rgba(255,255,255,.97);
    box-shadow:0 -4px 18px rgba(17,17,17,.09);
  }
  /* backdrop-filter hanya pemanis; latarnya sudah nyaris pekat, jadi
     peramban yang tidak mendukungnya tidak kehilangan apa pun. */
  @supports (backdrop-filter:blur(6px)){
    .ots-bilah{background:rgba(255,255,255,.86);backdrop-filter:blur(6px)}
  }

  .ots-bilah .angka{
    flex:1 1 auto;min-width:0;
    display:flex;flex-wrap:wrap;gap:4px 14px;align-items:baseline;
    font-size:.76rem;color:var(--muted);
  }
  .ots-bilah .angka b{color:var(--dark);font-variant-numeric:tabular-nums}
  .ots-bilah .angka .total b{font-size:1.02rem;font-weight:800}
  .ots-bilah .angka .total{color:var(--purple-teks);font-weight:600}
  .ots-bilah .aksi{display:flex;gap:8px;flex:0 0 auto;flex-wrap:wrap}

  /* Di layar sempit tombolnya turun ke barisnya sendiri, dan tetap selebar
     kolom — sasaran sentuh jangan sampai mengecil justru di perangkat yang
     paling sering dipakai di meja. */
  @media (max-width:640px){
    .ots-bilah .aksi{flex:1 1 100%}
    .ots-bilah .aksi .btn-utama{flex:1 1 auto}
  }

  .ots-bilah .petunjuk{
    flex:1 1 100%;margin:0;font-size:.68rem;color:var(--muted);
    display:flex;align-items:center;gap:5px;
  }

  /* Di layar sempit baris pintasan disembunyikan.

     Bukan karena isinya tidak berguna, melainkan karena ia memakan satu baris
     penuh tinggi bilah lengket — dan bilah lengket menutupi bagian bawah
     formulir selama digulir. Di ponsel, satu baris itu jauh lebih mahal
     daripada di tablet: pintasannya sudah dicetak di halaman lain (tombol "?"
     dan modal bantuan), sedangkan ruang layarnya tidak bisa didapat kembali. */
  @media (max-width:640px){
    .ots-bilah .petunjuk{display:none}
  }

  /* Kolom isian yang diletakkan tepat di balik bilah lengket — karena fokus
     dari papan tik, bukan karena digulir sendiri — cukup diberi tahu bahwa
     ada bilah setinggi itu di bawahnya, supaya peramban menggulirnya ke atas
     bilah alih-alih ke baliknya. */
  .field, .ots-peserta{scroll-margin-bottom:96px}

  /* ---------------------------------------------------------------------
     KOLOM YANG BELUM TERISI
     ---------------------------------------------------------------------
     Halaman ini memakai .galat di markup-nya sejak lama, tetapi aturannya
     TIDAK PERNAH ADA di mana pun — .galat hanya didefinisikan di dalam
     <style> milik pendaftaran.blade.php, dan halaman on-the-spot tidak
     memanggil berkas itu. Akibatnya setiap pesan galat server tampil sebagai
     teks polos tanpa warna, tanpa ukuran, dan tanpa jarak — praktis tidak
     terbaca sebagai galat di depan antrean.

     Aturannya disalin dari pendaftaran.blade.php supaya kedua formulir di
     modul ini menandai kesalahan dengan cara yang sama.
     --------------------------------------------------------------------- */
  .field.salah input,
  .field.salah select{border-color:var(--merah)}
  .field.salah input:focus,
  .field.salah select:focus{box-shadow:0 0 0 3px rgba(192,57,43,.14)}
  .ots-peserta.salah input{border-color:var(--merah)}
  .galat{
    font-size:.71rem;font-weight:600;color:var(--merah);
    margin:5px 0 0;line-height:1.5;
  }

  /* Ringkasan di kepala formulir: APA saja yang belum diisi, sekaligus.
     Satu kolom yang ditandai merah hanya berguna kalau kolomnya terlihat di
     layar; di formulir sepanjang ini ia sering berada di bawah lipatan, dan
     panitia menekan "Lanjutkan" berulang kali tanpa tahu apa yang kurang. */
  .ringkas-galat{
    margin:0 0 14px;padding:12px 14px;
    border:1.5px solid var(--merah);border-radius:12px;
    background:#fdf3f2;
  }
  .ringkas-galat[hidden]{display:none}
  .ringkas-galat b{
    display:block;font-size:.82rem;color:var(--merah);margin-bottom:7px;
  }
  .ringkas-galat ul{margin:0;padding:0;list-style:none;display:grid;gap:4px}
  /* Tiap butir bisa diketuk untuk melompat ke kolomnya — daripada mencarinya
     sendiri dengan mata sambil menggulir. */
  .ringkas-galat button{
    display:block;width:100%;text-align:left;
    padding:5px 8px;border:none;border-radius:8px;background:none;
    font-family:inherit;font-size:.78rem;font-weight:600;
    color:var(--fiber-800);cursor:pointer;
  }
  .ringkas-galat button:hover{background:rgba(192,57,43,.08);text-decoration:underline}

  /* ---------------------------------------------------------------------
     KOTAK INI MELAYANG DI SISI KANAN PADA LAYAR LEBAR
     ---------------------------------------------------------------------
     Kenapa harus melayang: tombol "Lanjutkan" duduk di bilah yang LENGKET di
     dasar layar, jadi ia terlihat di mana pun panitia berada. Kotak ini
     tinggal di alur dokumen, jadi ia TIDAK terlihat di mana pun kecuali saat
     panitia kebetulan lewat di depannya. Terukur di laptop 1280px: di awal
     halaman tombolnya di 696..746 sedangkan kotaknya di 1204..1304 — tombol
     mati yang terlihat, alasannya di bawah lipatan. Itulah keluhan "kenapa
     tidak bisa lanjut ke konfirmasi".

     Kenapa baru pada layar lebar: kolom formulir di halaman ini selebar
     1180px, jadi di layar sempit tidak ada ruang kosong di kanan sama sekali
     dan kotak melayang akan menutupi kolom yang sedang diisi. Di bawah ambang
     itu kotaknya kembali ke alur — tetap ada, cuma tidak melayang.

     `min-aspect-ratio` menemani `min-width` supaya tablet yang dipegang
     TEGAK (mis. 1024x1366) tidak ikut melayang: lebarnya lolos ambang, tetapi
     ruang di kanannya tetap tidak ada.

     Latarnya sengaja tembus pandang + buram, dan hurufnya kecil: kotak ini
     harus terbaca sebagai keterangan, bukan sebagai penghalang. Isinya tetap
     bisa diketuk, jadi kolom yang kurang tetap bisa dilompati dari sini. */
  @media (min-width:1000px) and (min-aspect-ratio:1/1){
    .ringkas-galat{
      position:fixed;z-index:55;
      right:14px;top:50%;transform:translateY(-50%);
      width:230px;max-width:230px;
      margin:0;padding:10px 12px;
      background:rgba(253,243,242,.78);
      backdrop-filter:blur(8px);-webkit-backdrop-filter:blur(8px);
      border-width:1px;
      box-shadow:0 8px 24px rgba(107,74,43,.18);
    }
    /* z-index 55: di atas bilah (30) dan header (40), di bawah tirai modal
       (60). Modal memang harus menutupi kotak ini — saat tirai terbuka,
       perhatian panitia ada di tirai, bukan di sini. */
    .ringkas-galat b{font-size:.74rem;margin-bottom:5px}
    .ringkas-galat button{padding:3px 6px;font-size:.72rem}
    .ringkas-galat ul{gap:1px}
  }
  /* Pada layar tinggi-yang-pendek, kotak setinggi isinya bisa terpotong di
     tengah layar; batasi dan biarkan ia menggulir sendiri. */
  @media (min-width:1000px) and (min-aspect-ratio:1/1) and (max-height:700px){
    .ringkas-galat{max-height:52vh;overflow-y:auto}
  }

  /* Keterangan di samping tombol yang dinonaktifkan. Tombol mati tanpa
     penjelasan membuat panitia menekannya berulang kali; satu baris kecil
     yang menyebut kolom mana yang kurang sudah cukup menjawab "kenapa?".
     Sejak kotak di atas bisa berada jauh di sisi kanan layar, baris INI yang
     menemani tombolnya — jadi ia harus menyebut NAMA kolomnya, bukan cuma
     jumlahnya. "Lengkapi 2 kolom" masih menyuruh panitia mencari sendiri. */
  .tombol-terkunci{
    margin:0;font-size:.72rem;color:var(--merah);font-weight:600;
    flex:1 1 100%;line-height:1.4;
  }
  .tombol-terkunci[hidden]{display:none}
  .btn-utama[disabled]{opacity:.45;cursor:not-allowed}
  .btn-utama[disabled]:hover{filter:none}
  .ots-bilah kbd{
    font-family:inherit;font-size:.66rem;font-weight:700;
    padding:1px 5px;border-radius:5px;
    background:var(--fiber-100);border:1px solid var(--fiber-200);color:var(--fiber-800);
  }

  /* ---------------------------------------------------------------------
     UBIN INFORMASI (modal peringatan)
     ---------------------------------------------------------------------
     Menggantikan daftar bernomor berisi paragraf panjang. Yang dibaca panitia
     di depan antrean adalah JUDULNYA; penjelasannya hanya dibaca sekali di
     awal hari. Karena itu tiap butir dipisah jadi kotaknya sendiri dengan
     judul tebal satu baris di atas satu baris keterangan.
     --------------------------------------------------------------------- */
  .ots-ubin{list-style:none;margin:0;padding:0;display:grid;gap:8px}
  .ots-ubin li{
    display:grid;grid-template-columns:auto minmax(0,1fr);gap:11px;align-items:start;
    padding:10px 12px;border-radius:11px;
    background:var(--fiber-50);border:1px solid var(--fiber-100);
  }
  .ots-ubin .ikon{font-size:1.02rem;line-height:1.3}
  .ots-ubin b{display:block;font-size:.85rem;color:var(--dark);line-height:1.35}
  .ots-ubin .ket{font-size:.75rem;color:var(--muted);line-height:1.45;display:block}

  /* ---------------------------------------------------------------------
     PETA UJUNG KODE UNIK
     ---------------------------------------------------------------------
     Sebelumnya sebuah kalimat: "ARC/CMH/CMB/UBR berakhiran 050, DPK 051, …".
     Dibaca sambil berdiri, kalimat itu harus diurai; barisan cip di bawah ini
     cukup dipindai sekali lihat.
     --------------------------------------------------------------------- */
  .ots-peta{display:flex;flex-wrap:wrap;gap:5px;margin-top:8px}
  .ots-peta span{
    font-size:.7rem;font-weight:700;padding:3px 8px;border-radius:999px;
    background:#fff;border:1px solid var(--fiber-200);color:var(--dark);
    font-variant-numeric:tabular-nums;white-space:nowrap;
  }

  /* ---------------------------------------------------------------------
     TOMBOL BERSEGMEN
     ---------------------------------------------------------------------
     Untuk pilihan dua nilai yang sering dipakai (kategori peserta). Dua baris
     radio masing-masing setinggi satu baris teks memakan dua kali lipat tinggi
     untuk informasi yang sama.
     --------------------------------------------------------------------- */
  .ots-segmen{
    display:inline-flex;gap:3px;padding:3px;
    border-radius:12px;background:var(--fiber-100);
  }
  .ots-segmen label{position:relative;cursor:pointer;margin:0}
  .ots-segmen input{position:absolute;opacity:0;width:0;height:0}
  .ots-segmen span{
    display:block;padding:8px 16px;border-radius:9px;
    font-size:.82rem;font-weight:700;color:var(--muted);
    line-height:1.3;text-align:center;
    transition:background .12s,color .12s;
  }
  /* Sejak redaksinya menjadi "Eksternal Sekolah Rabbani", labelnya tidak lagi
     muat sebaris di layar sempit. `white-space:nowrap` yang dulu dipakai di
     sini karena itu DIBUANG: dengan nowrap, labelnya bukannya turun ke baris
     kedua melainkan meluber keluar kotaknya, dan justru di ponsel — tempat
     kotak itu paling sempit. */
  .ots-segmen input:checked + span{
    background:#fff;color:var(--purple-teks);
    box-shadow:0 1px 3px rgba(17,17,17,.14);
  }
  /* Fokus papan tik harus terlihat: radio-nya sendiri tak terlihat. */
  .ots-segmen input:focus-visible + span{box-shadow:0 0 0 3px rgba(216,141,255,.35)}

  /* Baris keterangan di bawah label segmen. Yang dibaca pendaftar dari
     seberang meja adalah baris pertama; keterangan ini untuk panitia yang
     perlu memastikan dirinya memilih kotak yang benar. */
  .ots-segmen .sub{
    display:block;margin-top:2px;
    font-size:.68rem;font-weight:600;color:var(--muted);line-height:1.35;
  }
  .ots-segmen input:checked + span .sub{color:var(--purple-teks);opacity:.85}

  /* ---------------------------------------------------------------------
     BARIS PESERTA
     --------------------------------------------------------------------- */
  .ots-peserta{
    display:flex;gap:8px;align-items:center;margin-bottom:7px;
  }
  .ots-peserta .nomor{
    flex:0 0 auto;width:25px;height:25px;border-radius:50%;
    display:grid;place-items:center;
    background:var(--fiber-100);color:var(--fiber-800);
    font-size:.71rem;font-weight:700;
  }
  .ots-peserta input{flex:1 1 auto;min-width:0}

  /* ---------------------------------------------------------------------
     Angka yang harus dibacakan panitia ke pendaftar
     --------------------------------------------------------------------- */
  /* Nominal ini dibacakan dengan suara di depan antrean, dari layar yang
     mungkin dilihat dari jarak satu meter. Ukurannya karena itu jauh lebih
     besar daripada teks lain di halaman ini. */
  .ots-total{
    font-size:1.72rem;font-weight:800;letter-spacing:-.4px;
    color:var(--dark);line-height:1.15;margin:2px 0 0;
    font-variant-numeric:tabular-nums;
  }
  .ots-total-catatan{
    font-size:.74rem;color:var(--muted);margin:5px 0 0;
  }

  /* Tiga digit terakhir dipisahkan supaya panitia bisa menunjuk ujungnya saat
     menjelaskan ke pendaftar mengapa nominalnya bukan angka bulat. */
  .ots-ujung{
    background:var(--accent);color:var(--accent-teks);
    padding:1px 5px;border-radius:5px;
  }

  /* ---------------------------------------------------------------------
     Pilihan metode bayar
     --------------------------------------------------------------------- */
  .ots-metode{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:10px}
  .ots-metode label{
    display:flex;flex-direction:column;gap:3px;
    padding:13px 14px;cursor:pointer;
    border:1.5px solid var(--fiber-200);border-radius:12px;
    background:#fff;transition:border-color .15s,background .15s;
  }
  .ots-metode label:hover{border-color:var(--fiber-600)}
  .ots-metode input{position:absolute;opacity:0;width:0;height:0}
  /* :has() dipakai supaya SELURUH kotak ikut tersorot, bukan hanya bundaran
     radio di dalamnya — kotak yang bisa diklik harus terlihat seperti kotak
     yang terpilih. */
  .ots-metode label:has(input:checked){
    border-color:var(--purple-teks);background:#faf5ff;
    box-shadow:0 0 0 3px rgba(92,47,143,.10);
  }
  .ots-metode .nama{font-weight:700;font-size:.86rem;color:var(--dark)}
  .ots-metode .ket{font-size:.72rem;color:var(--muted);line-height:1.35}

  /* ---------------------------------------------------------------------
     Gambar QRIS — ringkas di dalam panel, besar di dalam modal
     ---------------------------------------------------------------------
     Sebelumnya gambar 280x371 ini duduk di aliran halaman, dan tinggi itu
     yang mendorong kolom nominal ke bawah layar. Di dalam panel kanan ia kini
     hanya berupa cuplikan kecil sebagai penanda "ini yang akan dipindai",
     sedangkan ukuran yang benar-benar bisa dipindai ada di modal di balik
     tombol "Perbesar".

     width/height pada <img> di view tetap ditulis: dengan begitu peramban
     sudah tahu perbandingan sisinya sebelum gambarnya tiba, dan panelnya tidak
     melompat tepat ketika panitia sedang menunjuknya.
     --------------------------------------------------------------------- */
  .ots-qris{
    margin-top:13px;padding:13px;border-radius:12px;
    background:var(--fiber-50);border:1px solid var(--fiber-200);
    display:flex;gap:12px;align-items:center;
  }
  .ots-qris img{
    flex:0 0 auto;width:104px;height:auto;display:block;
    border-radius:8px;background:#fff;
  }
  .ots-qris .isi{flex:1 1 auto;min-width:0}
  .ots-qris .ket{
    margin:0 0 9px;font-size:.73rem;color:var(--muted);line-height:1.45;
    text-align:left;
  }

  /* Gambar QRIS di dalam modal: sebesar yang muat di layar, karena inilah
     satu-satunya tempat pendaftar benar-benar memindainya. */
  .ots-qris-besar{
    display:block;width:100%;max-width:320px;height:auto;
    margin:0 auto;border-radius:12px;background:#fff;
  }

  /* ---------------------------------------------------------------------
     PANEL KANAN — satu kartu lengket, tiga bagian
     ---------------------------------------------------------------------
     Judul bagian di dalam panel sengaja bukan <h2> apa adanya: ia tidak
     membuka kartu tersendiri, hanya memisahkan tiga bagian di dalam satu
     kartu. Ukurannya diturunkan supaya hierarkinya jujur — yang terbesar di
     panel ini tetap angka yang dibacakan ke pendaftar.
     --------------------------------------------------------------------- */
  .ots-panel-judul{
    font-size:.82rem;font-weight:800;letter-spacing:.02em;
    text-transform:uppercase;color:var(--muted);
    margin:20px 0 9px;padding-top:16px;
    border-top:1px solid var(--fiber-200);
  }
  .ots-panel-judul:first-of-type{margin-top:16px}

  /* Bilah aksi di dalam panel.

     Di luar panel ia bilah lengket selebar halaman yang melayang di atas
     isi. Di dalam panel, tugas itu sudah diambil alih panelnya sendiri:
     kalau bilahnya tetap sticky di dalam sini, ia akan melayang naik-turun
     di dalam kotak yang tidak bergerak — gerakan yang tidak menjelaskan
     apa pun. Karena itu bingkai, bayangan, dan margin halamannya dilepas,
     dan yang tersisa hanya garis pemisah tipis di atas tombolnya. */
  #form-selesai .ots-bilah{
    position:static;margin:18px 0 0;padding:14px 0 0;
    border:0;border-top:1px solid var(--fiber-200);border-radius:0;
    background:transparent;box-shadow:none;
  }
  @supports (backdrop-filter:blur(6px)){
    #form-selesai .ots-bilah{background:transparent;backdrop-filter:none}
  }
  #form-selesai .ots-bilah .aksi{margin-top:10px}
  #form-selesai .ots-bilah .aksi .btn-utama{width:100%}

  /* ---------------------------------------------------------------------
     PANEL CARA BAYAR — yang tampil mengikuti radio yang tercentang
     ---------------------------------------------------------------------
     Dipilih CSS, bukan skrip, dan itu disengaja: dengan begitu panel yang
     benar sudah tampil sejak halaman selesai dirender, bukan sesudah skrip
     sempat berjalan — jadi tidak ada kedipan "QRIS muncul lalu hilang" di
     depan pendaftar, dan halaman tetap benar bila skripnya gagal dimuat.

     Bawaannya KEDUA panel tampil, dan itu justru pengaman untuk peramban yang
     belum mengenal :has(): menampilkan dua-duanya jauh lebih baik daripada
     menampilkan tidak satu pun. Begitu :has() tersedia, hanya panel milik
     radio yang tercentang yang tersisa.
     --------------------------------------------------------------------- */
  @supports selector(:has(*)){
    .ots-qris, .ots-tunai-catatan{display:none}
    #form-selesai:has(input[name="metode"][value="qris"]:checked) .ots-qris{display:flex}
    #form-selesai:has(input[name="metode"][value="tunai"]:checked) .ots-tunai-catatan{display:block}
  }

  /* ---------------------------------------------------------------------
     ANGKA YANG BERUBAH MENURUT CARA BAYAR
     ---------------------------------------------------------------------
     Tunai tidak memakai kode unik (lihat Pld2026KodeUnik::tagihanUntukMetode),
     jadi Rp 150.050 dan Rp 150.000 harus bisa bergantian di beberapa tempat
     sekaligus: rincian tagihan, angka besar yang dibacakan, bantuan di bawah
     kolom nominal, ringkasan bilah, dan modal konfirmasi.

     Kedua angka dirender server, dan yang tampil dipilih CSS — bukan skrip.
     Alasannya sama dengan panel QRIS/tunai di atas: angka yang dibacakan ke
     pendaftar tidak boleh bergantung pada skrip yang kebetulan berhasil
     berjalan. Skripnya sendiri tetap ada, tetapi hanya untuk mengurus nilai
     awal kolom nominal dan perhitungan selisih.

     Seperti panelnya, bawaannya KEDUA angka tampil bila :has() belum dikenal
     — dua angka yang berdampingan mengundang pertanyaan, tetapi jauh lebih
     baik daripada tidak ada angka sama sekali. */
  /* Sengaja TIDAK ada aturan tampilan di luar blok @supports: elemen yang
     menang harus kembali ke tampilan aslinya masing-masing — <li> tetap
     list-item, <button> tetap inline-block selebar panelnya. Yang diatur di
     sini hanya yang kalah, yaitu disembunyikan.

     Dipilih dari <body>, bukan dari .ots-kisi: angka yang sama juga muncul di
     modal "Perlihatkan ke pendaftar", dan modal itu duduk di luar kisi. */
  @supports selector(:has(*)){
    body:has(input[name="metode"][value="qris"]:checked) .nilai-tunai{display:none}
    body:has(input[name="metode"][value="tunai"]:checked) .nilai-qris{display:none}
  }

  /* ---------------------------------------------------------------------
     Langkah-langkah alur, ditampilkan sebagai penanda posisi
     --------------------------------------------------------------------- */
  .ots-langkah{
    display:flex;gap:6px;align-items:center;
    font-size:.72rem;color:var(--muted);margin:0 0 14px;
    flex-wrap:wrap;
  }
  .ots-langkah b{color:var(--purple-teks)}
  .ots-langkah .pisah{opacity:.45}

  /* ---------------------------------------------------------------------
     Modal peringatan & konfirmasi
     --------------------------------------------------------------------- */
  .ots-modal{
    position:fixed;inset:0;z-index:60;
    display:grid;place-items:center;padding:18px;
    background:rgba(17,17,17,.55);
  }
  .ots-modal[hidden]{display:none}
  .ots-modal .kotak{
    background:#fff;border-radius:16px;padding:22px;
    width:100%;max-width:560px;
    max-height:88vh;overflow-y:auto;
    box-shadow:0 24px 60px rgba(0,0,0,.30);
  }
  .ots-modal h2{margin:0 0 10px;font-size:1.06rem;color:var(--dark)}
  .ots-modal .aksi-modal{
    display:flex;gap:9px;justify-content:flex-end;
    margin-top:18px;flex-wrap:wrap;
  }
  .ots-modal .aksi-modal .btn-utama{flex:0 1 auto}
  @media (max-width:520px){
    .ots-modal .aksi-modal .btn-utama{flex:1 1 100%}
  }

  /* Daftar ringkas tanpa hiasan — dipakai modal bantuan panitia. */
  .ots-ringkas{margin:0;padding-left:18px;font-size:.8rem;line-height:1.6;color:var(--dark)}
  .ots-ringkas li{margin-bottom:6px}

  /* ---------------------------------------------------------------------
     Layar sempit
     --------------------------------------------------------------------- */
  @media (max-width:520px){
    .ots-metode{grid-template-columns:minmax(0,1fr)}
    .ots-total{font-size:1.45rem}
    .ots-modal .kotak{padding:18px}
    .ots-segmen{display:flex;width:100%}
    .ots-segmen label{flex:1 1 0}
    .ots-segmen span{text-align:center;padding:9px 10px}
  }

  /* Layar yang tidak lebih tinggi dari 640px (laptop kecil, tablet mendatar):
     modal tidak boleh lebih tinggi dari layar, dan tombolnya harus tetap
     terjangkau tanpa menggulir isi modal. */
  @media (max-height:640px){
    .ots-modal .kotak{max-height:92vh}
  }
</style>
