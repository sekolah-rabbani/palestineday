{{--
|--------------------------------------------------------------------------
| Medan uang — Palestine Day 2026
|--------------------------------------------------------------------------
| Partial ini TIDAK merender apa pun. Isinya hanya deklarasi fungsi JS, tanpa
| tag <script>, supaya bisa di-@include di dalam lingkup skrip masing-masing
| halaman:
|
|     <script>
|     (function () {
|       @include('pld2026._uang')
|       ...
|     })();
|     </script>
|
| Dipakai oleh pendaftaran.blade.php (donasi, operasional) dan
| pembayaran.blade.php (nominal_dibayar).
|
| KENAPA DISATUKAN
|   Aturan penguraian angka yang berbeda sedikit saja antara dua halaman akan
|   menghasilkan angka yang salah tanpa terlihat. Karena itu hanya ada satu
|   salinan, dan kedua halaman memakai yang sama.
|
| YANG DIKIRIM KE SERVER SELALU ANGKA MURNI
|   Medan menampilkan "100.000", tetapi sebelum formulir benar-benar dikirim
|   pemisahnya dibuang sehingga yang terkirim "100000". Pemisah dibuang di
|   saat pengiriman, bukan pada setiap ketikan, supaya medan tidak berubah
|   tampilan selama pendaftar mengisi.
|
|   Server tetap membaca dengan benar seandainya ada yang mengirim nilai
|   berformat — lihat nominalRupiah() di Pld2026PendaftaranController.
|
| KENAPA BUKAN Number() BIASA
|   Number("100.000") bernilai 100, bukan 100000 — JavaScript membacanya
|   sebagai bilangan desimal. Ditambah Number("1.000.000") yang bernilai NaN,
|   setiap perhitungan yang memakai Number() langsung pada nilai berformat
|   akan salah diam-diam. Karena itu semuanya lewat angkaUang().
--}}

{{-- Membaca nilai medan apa pun menjadi bilangan bulat rupiah. --}}
function angkaUang(teks) {
  return Number(String(teks === null || teks === undefined ? '' : teks).replace(/\D/g, '')) || 0;
}

{{-- Membentuk tampilan berlabel ribuan. 0 dan kosong sama-sama jadi kosong,
     supaya medan yang belum diisi tidak menampilkan "0" yang menyesatkan.
     Locale-nya sama dengan rupiah() di pendaftaran.blade.php.

     Masukannya lewat angkaUang(), bukan Number() — kalau tidak, memanggil
     rapikanUang('100.000') justru menghasilkan "100". Dengan begitu fungsi ini
     benar untuk angka maupun teks berformat, dan tidak ada satu pun jalan
     masuk yang membaca nilai dengan aturan berbeda. --}}
function rapikanUang(n) {
  const nilai = angkaUang(n);
  return nilai ? nilai.toLocaleString('id-ID') : '';
}

{{-- Berapa digit yang berada di sebelah kiri kursor. Dipakai untuk menaruh
     kembali kursor setelah titik-titik penyisipan menggeser posisinya. --}}
function digitSebelumKursor(inp) {
  if (inp.selectionStart === null || inp.selectionStart === undefined) return 0;
  return inp.value.slice(0, inp.selectionStart).replace(/\D/g, '').length;
}

{{-- Posisi kursor yang jatuh tepat sesudah digit ke-`jumlah`. --}}
function posisiSetelahDigit(teks, jumlah) {
  if (jumlah <= 0) return 0;

  let pos = 0;
  let ketemu = 0;

  while (pos < teks.length && ketemu < jumlah) {
    const kode = teks.charCodeAt(pos);
    if (kode >= 48 && kode <= 57) ketemu++;
    pos++;
  }

  return pos;
}

{{-- Menyalakan pemisah ribuan pada satu medan. --}}
function pasangUang(inp) {
  if (!inp) return;

  // Nilai yang sudah ada — mis. old() setelah validasi gagal — dirapikan
  // sekali di awal. Kursor belum tersentuh karena belum ada interaksi.
  inp.value = rapikanUang(angkaUang(inp.value));

  inp.addEventListener('input', function () {
    const sebelum = digitSebelumKursor(inp);

    // Seluruh isi diurai ulang dari digitnya saja, jadi menempel "100.000"
    // dari tempat lain tidak menambah titik kedua.
    inp.value = rapikanUang(angkaUang(inp.value));

    const pos = posisiSetelahDigit(inp.value, sebelum);
    if (typeof inp.setSelectionRange === 'function') {
      inp.setSelectionRange(pos, pos);
    }
  });
}

{{-- Membuang pemisah tepat sebelum formulir dikirim, sehingga yang sampai ke
     server selalu angka murni. --}}
function kupasUang(inp) {
  if (!inp) return;

  const nilai = angkaUang(inp.value);
  inp.value = nilai ? String(nilai) : '';
}
