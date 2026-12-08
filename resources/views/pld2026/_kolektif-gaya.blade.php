{{--
    Gaya halaman kolektif — full-width & dinamis.

    DIPISAH dari layout-baru.blade.php dengan sengaja. Layout itu dipakai
    SELURUH halaman pendaftaran perorangan, dan lebarnya 480px memang dipilih
    untuk formulir satu kolom di sana. Halaman kolektif isinya berbeda: daftar
    ratusan tiket, tombol unduh massal, dan tabel — semuanya sempit kalau
    dikurung di 480px.

    Karena itu lebarnya dilebarkan HANYA di halaman-halaman ini, lewat
    @push('kepala') yang dimuat setelah <style> layout. Dengan begitu halaman
    pendaftaran tidak ikut berubah.

    Prinsip ukurannya:
      * Mobile  : satu kolom, penuh lebar layar.
      * Tablet  : dua kolom untuk panel-panel pendek.
      * Desktop : panel ringkas sejajar, daftar tiket jadi grid kartu.
      * Lebar maksimum 1400px supaya baris tidak terlalu panjang dibaca di
        monitor ultra-wide.
--}}
@push('kepala')
<style>
  /* ---- Lebar halaman --------------------------------------------- */
  .main-container.koletif-lebar {
    max-width: 1400px;
  }

  /* Padding isi menyesuaikan layar, bukan angka tetap. */
  .koletif-bungkus {
    padding: 0 16px 24px;
  }

  @media (min-width: 768px) {
    .koletif-bungkus { padding: 0 24px 32px; }
  }

  @media (min-width: 1200px) {
    .koletif-bungkus { padding: 0 32px 40px; }
  }

  /* ---- Kepala halaman -------------------------------------------- */
  .koletif-kepala {
    padding: 20px 0 4px;
  }
  .koletif-kepala h1 {
    font-size: clamp(1.25rem, 1rem + 1.2vw, 1.75rem);
    margin: 4px 0 6px;
    color: var(--purple-teks);
    line-height: 1.25;
  }
  .koletif-kepala p {
    font-size: clamp(.78rem, .72rem + .3vw, .9rem);
    color: var(--fiber-800);
    margin: 0;
    line-height: 1.7;
    max-width: 70ch;
  }

  /* ---- Grid panel ------------------------------------------------- */
  /* auto-fit + minmax: jumlah kolom mengikuti lebar yang tersedia, tanpa
     media query tambahan. Di ponsel jadi satu kolom, di desktop tiga-empat.
     `min(100%, 260px)` penting: tanpa itu, minmax(260px, 1fr) memaksa kolom
     selebar 260px dan meluber keluar layar pada ponsel 360px. */
  .koletif-grid {
    display: grid;
    gap: 14px;
    grid-template-columns: repeat(auto-fit, minmax(min(100%, 260px), 1fr));
    margin-top: 16px;
  }

  .koletif-grid--ringkas {
    grid-template-columns: repeat(auto-fit, minmax(min(100%, 130px), 1fr));
    gap: 10px;
  }

  /* Di ponsel sempit, TIGA kartu ringkasan tetap dipaksa satu kolom.
     minmax(130px) masih memuat dua-tiga kolom di 390px, dan hasilnya
     kartu terakhir terpotong di tepi kanan. */
  @media (max-width: 575.98px) {
    .koletif-grid,
    .koletif-grid--ringkas {
      grid-template-columns: 1fr;
    }
  }

  /* Panel yang harus selebar penuh (daftar tiket, form cari). */
  .koletif-penuh {
    grid-column: 1 / -1;
  }

  /* ---- Kartu ringkasan -------------------------------------------- */
  .koletif-stat {
    background: #fff;
    border: 1px solid var(--fiber-200);
    border-radius: 14px;
    padding: 14px 16px;
    box-shadow: 0 2px 0 rgba(46, 43, 33, .04);
  }
  .koletif-stat__label {
    font-size: .68rem;
    text-transform: uppercase;
    letter-spacing: .06em;
    color: var(--muted);
    font-weight: 700;
    margin-bottom: 4px;
  }
  .koletif-stat__nilai {
    font-size: clamp(1.3rem, 1.1rem + .8vw, 1.8rem);
    font-weight: 800;
    line-height: 1.1;
    color: var(--purple-teks);
    font-variant-numeric: tabular-nums;
  }
  .koletif-stat__sub {
    font-size: .72rem;
    color: var(--muted);
    margin-top: 3px;
  }

  /* ---- Daftar tiket ----------------------------------------------- */
  /* Di layar lebar jadi grid kartu; di ponsel otomatis satu kolom karena
     minmax-nya 260px. */
  .koletif-daftar {
    display: grid;
    gap: 10px;
    grid-template-columns: repeat(auto-fill, minmax(min(100%, 280px), 1fr));
  }

  .koletif-item {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 12px 14px;
    border: 1px solid var(--fiber-200);
    border-radius: 12px;
    background: #fff;
    min-width: 0;
    transition: border-color .15s, box-shadow .15s;
  }
  .koletif-item:hover {
    border-color: var(--purple-2);
    box-shadow: 0 4px 14px rgba(92, 47, 143, .10);
  }

  .koletif-item__isi {
    min-width: 0;
    flex: 1 1 auto;
  }
  .koletif-item__id {
    display: block;
    font-family: 'SFMono-Regular', Consolas, 'Liberation Mono', Menlo, monospace;
    font-size: .74rem;
    font-weight: 700;
    color: #5c2f8f;
    word-break: break-all;
    line-height: 1.35;
  }
  .koletif-item__nama {
    display: block;
    font-size: .82rem;
    color: var(--fiber-800);
    margin-top: 3px;
    line-height: 1.4;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
  }

  /* Keterangan bagian/departemen — sengaja kecil dan redup: ini catatan,
     bukan informasi utama seperti nomor pendaftaran dan nama. */
  .koletif-item__bagian {
    display: inline-block;
    margin-top: 4px;
    padding: 1px 8px;
    border-radius: 99px;
    background: var(--fiber-100, #F4F0EA);
    color: var(--muted);
    font-size: .68rem;
    font-weight: 700;
    letter-spacing: .02em;
  }

  .koletif-item__tombol {
    flex: 0 0 auto;
    display: inline-flex;
    align-items: center;
    gap: 5px;
    padding: 7px 11px;
    min-height: 36px;
    border-radius: 10px;
    border: 2px solid var(--fiber-200);
    background: #fff;
    color: var(--fiber-800);
    font-size: .74rem;
    font-weight: 700;
    text-decoration: none;
    white-space: nowrap;
    transition: background .15s, border-color .15s;
  }
  .koletif-item__tombol:hover {
    background: var(--fiber-50);
    border-color: var(--purple-2);
    color: var(--purple-teks);
  }
  .koletif-item__tombol svg { width: 14px; height: 14px; flex: 0 0 auto; }

  /* Keadaan "sedang mengunduh": tombol diredupkan dan ikonnya berputar,
     supaya klik pertama terlihat diterima — tiket bisa butuh ~0,4 detik
     untuk digambar dan tanpa umpan balik orang cenderung mengklik ulang. */
  .koletif-item__tombol[aria-busy="true"] {
    opacity: .65;
    pointer-events: none;
    border-color: var(--purple-2);
  }
  .koletif-item__tombol[aria-busy="true"] svg {
    animation: pl26PutarUnduh .8s linear infinite;
  }
  @keyframes pl26PutarUnduh { to { transform: rotate(360deg); } }
  @media (prefers-reduced-motion: reduce) {
    .koletif-item__tombol[aria-busy="true"] svg { animation: none; }
  }

  /* ---- Bilah alat (cari + unduh massal) --------------------------- */
  .koletif-alat {
    display: flex;
    flex-wrap: wrap;
    gap: 10px;
    align-items: flex-end;
  }
  .koletif-alat__cari {
    flex: 1 1 240px;
    min-width: 0;
  }
  .koletif-alat__aksi {
    display: flex;
    gap: 8px;
    flex: 0 0 auto;
  }

  /* Di layar sempit, tombol aksi mengambil lebar penuh supaya tidak
     terpotong di tepi kanan. */
  @media (max-width: 575.98px) {
    .koletif-alat__aksi { flex: 1 1 100%; }
    .koletif-alat__aksi .btn { width: 100%; }
    .koletif-item { flex-wrap: wrap; }
    .koletif-item__tombol { width: 100%; justify-content: center; }
  }

  /* ---- Kosong ----------------------------------------------------- */
  .koletif-kosong {
    text-align: center;
    padding: 40px 16px;
    color: var(--muted);
    font-size: .85rem;
  }

  /* ---- Form masuk / kode ------------------------------------------ */
  /* Halaman login dan OTP tetap satu kolom yang enak dibaca — TIDAK
     dilebarkan penuh, karena formulir selebar 1400px justru menyulitkan.
     Yang diubah hanya batas atasnya, dari 480px ke 560px. */
  .koletif-sempit {
    max-width: 560px;
    margin: 0 auto;
  }

  @media (min-width: 900px) {
    /* Di desktop, kartu ringkasan dan panel saling berdampingan; jarak
       atasnya disamakan supaya sejajar dengan header yang mengambang. */
    .koletif-bungkus { padding-top: 4px; }
  }
</style>
@endpush
