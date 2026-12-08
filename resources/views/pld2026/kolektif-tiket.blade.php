@extends('pld2026.layout-baru')

@section('judul', 'Tiket Kolektif — Palestine Day 2026')
@section('subjudul', 'Daftar Tiket Unit')

{{-- Wadah dilebarkan penuh; lihat _kolektif-gaya.blade.php. --}}
@section('kelas-wadah', 'koletif-lebar')

@include('pld2026._kolektif-gaya')

@section('konten')

@php
  $jumlahTiket = $daftar->count();
@endphp

<div class="koletif-bungkus">

  <div class="koletif-kepala">
    <span class="tanda">Akses Tiket Kolektif</span>
    <h1>Daftar Tiket Unit</h1>
    <p>
      Email <strong style="word-break:break-all">{{ $email }}</strong>
      @if ($ringkas['unit'] !== '')
        &middot; unit <strong>{{ $ringkas['unit'] }}</strong>
      @endif
      @if ($ringkas['kota'] !== '')
        &middot; {{ $ringkas['kota'] }}
      @endif
    </p>
  </div>

  @if (session('galat'))
    <div class="alert alert-error" style="margin-top:14px">{{ session('galat') }}</div>
  @endif

  {{-- ---- Ringkasan: tiga angka sejajar di layar lebar ---------------- --}}
  <div class="koletif-grid koletif-grid--ringkas">
    <div class="koletif-stat">
      <div class="koletif-stat__label">Batch pendaftaran</div>
      <div class="koletif-stat__nilai">{{ number_format($ringkas['batch']) }}</div>
    </div>
    <div class="koletif-stat">
      <div class="koletif-stat__label">Peserta terdaftar</div>
      <div class="koletif-stat__nilai">{{ number_format($ringkas['peserta']) }}</div>
    </div>
    <div class="koletif-stat">
      <div class="koletif-stat__label">Tiket siap diunduh</div>
      <div class="koletif-stat__nilai">{{ number_format($ringkas['tiket']) }}</div>
    </div>
  </div>

  @if ($ringkas['tiket'] === 0)
    <div class="kartu" style="margin-top:16px">
      <h2>Belum Ada Tiket</h2>
      <p class="ket" style="margin:0">
        Tiket baru tersedia setelah pembayaran kolektif unit Anda diverifikasi panitia.
        Bila pembayaran sudah dilakukan, hubungi panitia untuk memastikan verifikasinya.
      </p>
    </div>
  @else
    {{-- ---- Cari + unduh massal: satu baris di layar lebar ------------ --}}
    <div class="kartu" style="margin-top:16px">
      <div class="koletif-alat">
        <div class="koletif-alat__cari">
          <form method="GET" action="{{ route('pld2026.kolektif.tiket') }}" id="formCari">
            <div class="field" style="margin-bottom:0">
              <label for="cari">Cari nomor pendaftaran atau nama peserta</label>
              <input type="text" id="cari" name="cari" value="{{ $cari }}"
                     placeholder="mis. PLD26EXTSUHO202611090001 atau Ahmad">
            </div>

            @if (!empty($daftarBagian))
              {{-- Saringan bagian: hanya muncul bila datanya memang punya
                   bagian. Menampilkan dropdown kosong hanya menambah bingung. --}}
              <div class="field" style="margin:8px 0 0">
                <label for="bagian">Bagian</label>
                <select id="bagian" name="bagian" onchange="this.form.submit()">
                  <option value="">Semua bagian</option>
                  @foreach ($daftarBagian as $b)
                    <option value="{{ $b }}" {{ $bagian === $b ? 'selected' : '' }}>{{ $b }}</option>
                  @endforeach
                </select>
              </div>
            @endif
          </form>
        </div>
        <div class="koletif-alat__aksi">
          <button type="submit" form="formCari" class="btn btn-garis">Cari</button>
          @if ($cari !== '' || $bagian !== '')
            <a href="{{ route('pld2026.kolektif.tiket') }}" class="btn btn-garis">Reset</a>
          @endif
        </div>
      </div>

      <hr style="border:0;border-top:1px solid var(--fiber-200);margin:14px 0">

      <div class="koletif-alat">
        <div class="koletif-alat__cari">
          <p class="ket" style="margin:0">
            Unduh seluruh tiket sekaligus dalam satu berkas ZIP,
            atau satu per satu di daftar bawah.
          </p>
        </div>
        <div class="koletif-alat__aksi">
          {{-- Unduhan ZIP dibuat BERTAHAP oleh peramban: tiap permintaan
               menyiapkan 10 tiket. Untuk batch 600 peserta, satu permintaan
               sekaligus akan berjalan ~4 menit dan diputus gateway. --}}
          <button type="button" class="btn btn-utama" id="tombolZip"
                  data-mulai="{{ route('pld2026.kolektif.zip.mulai') }}"
                  data-lanjut="{{ route('pld2026.kolektif.zip.lanjut') }}"
                  data-unduh="{{ url('/kolektif/zip/unduh') }}"
                  data-token="{{ csrf_token() }}"
                  data-total="{{ $jumlahTiket }}">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4"
                 stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"
                 style="width:16px;height:16px;vertical-align:-2px;margin-right:6px">
              <path d="M12 3v12"/><path d="m7 11 5 5 5-5"/><path d="M4 21h16"/>
            </svg>
            Unduh Semua ({{ number_format($jumlahTiket) }} Tiket)
          </button>
        </div>
      </div>

      <div id="zipProgres" hidden style="margin-top:12px">
        <div style="height:10px;background:#F0E6F5;border-radius:99px;overflow:hidden">
          <div id="zipBar" style="height:100%;width:0;background:#5c2f8f;transition:width .25s"></div>
        </div>
        <p class="ket" style="margin:8px 0 0" id="zipTeks">Menyiapkan…</p>
      </div>
      <p class="ket" id="zipGalat" hidden style="margin:8px 0 0;color:#7A1F33"></p>
    </div>

    {{-- ---- Daftar tiket: grid kartu, bukan satu kolom panjang ------- --}}
    <div class="kartu" style="margin-top:16px">
      <h2>
        Daftar Tiket
        <span style="font-weight:400;font-size:.8rem;color:var(--muted)">
          &middot; {{ number_format($jumlahTiket) }} tiket
          @if ($cari !== '')
            &middot; hasil pencarian &ldquo;{{ $cari }}&rdquo;
          @endif
        </span>
      </h2>

      @if ($daftar->isEmpty())
        <div class="koletif-kosong">
          Tidak ada tiket yang cocok dengan pencarian
          <strong>{{ $cari }}</strong>.
        </div>
      @else
        <div class="koletif-daftar">
          @foreach ($daftar as $p)
            <div class="koletif-item">
              <div class="koletif-item__isi">
                <span class="koletif-item__id">{{ $p->id_pendaftaran }}</span>
                <span class="koletif-item__nama" title="{{ $p->nama_tampil }}">
                  {{ $p->nama_tampil }}
                </span>
                @if (!empty($p->bagian_tampil))
                  <span class="koletif-item__bagian">{{ $p->bagian_tampil }}</span>
                @endif
              </div>
              <a class="koletif-item__tombol js-unduh-tiket"
                 data-tiket="{{ $p->id_pendaftaran }}"
                 href="{{ route('pld2026.kolektif.tiket.unduh', ['idPendaftaran' => $p->id_pendaftaran]) }}">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4"
                     stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                  <path d="M12 3v12"/><path d="m7 11 5 5 5-5"/><path d="M4 21h16"/>
                </svg>
                <span class="js-unduh-teks">Unduh</span>
              </a>
            </div>
          @endforeach
        </div>
      @endif
    </div>
  @endif

  <div class="kartu" style="margin-top:16px">
    <p class="ket" style="margin:0 0 10px">
      Selesai? Keluar dari halaman ini agar perangkat lain tidak bisa membuka tiket unit Anda.
    </p>
    <form method="POST" action="{{ route('pld2026.kolektif.keluar') }}">
      @csrf
      <button type="submit" class="btn btn-garis">Keluar</button>
    </form>
  </div>

</div>

@endsection

@push('skrip')
<script>
(function () {
  // ---- Umpan balik tombol unduh per tiket --------------------------
  // Unduhan tiket bukan navigasi halaman, jadi peramban tidak menampilkan
  // apa pun sampai berkasnya siap. Tanpa umpan balik, pengguna mengira
  // kliknya tidak masuk dan menekan berkali-kali.
  document.querySelectorAll('.js-unduh-tiket').forEach(function (tautan) {
    tautan.addEventListener('click', function () {
      if (tautan.getAttribute('aria-busy') === 'true') {
        return;
      }

      tautan.setAttribute('aria-busy', 'true');

      var teks = tautan.querySelector('.js-unduh-teks');
      if (teks) { teks.textContent = 'Menyiapkan…'; }

      // Dikembalikan setelah beberapa detik: unduhan dimulai oleh peramban,
      // dan kita tidak punya sinyal "selesai" dari sana. 6 detik cukup untuk
      // tiket yang harus digambar dulu (~0,4 detik) maupun yang lambat.
      setTimeout(function () {
        tautan.removeAttribute('aria-busy');
        if (teks) { teks.textContent = 'Unduh'; }
      }, 6000);
    });
  });

  var tombol = document.getElementById('tombolZip');
  if (!tombol) { return; }

  var progres = document.getElementById('zipProgres');
  var bar = document.getElementById('zipBar');
  var teks = document.getElementById('zipTeks');
  var galat = document.getElementById('zipGalat');

  var tokenCsrf = tombol.dataset.token;
  var urlMulai = tombol.dataset.mulai;
  var urlLanjut = tombol.dataset.lanjut;
  var urlUnduh = tombol.dataset.unduh;

  function tampilPesan(pesan) {
    galat.textContent = pesan;
    galat.hidden = false;
  }

  function kirim(url, isi) {
    return fetch(url, {
      method: 'POST',
      credentials: 'same-origin',
      headers: {
        'Content-Type': 'application/x-www-form-urlencoded',
        'X-CSRF-TOKEN': tokenCsrf,
        'Accept': 'application/json'
      },
      body: new URLSearchParams(isi).toString()
    }).then(function (r) {
      return r.json().then(function (j) {
        if (!r.ok) { throw new Error(j.message || 'Permintaan gagal.'); }
        return j;
      });
    });
  }

  function majukan(selesai, total) {
    var persen = total > 0 ? Math.round((selesai / total) * 100) : 0;
    bar.style.width = persen + '%';
    teks.textContent = 'Menyiapkan tiket ' + selesai + ' dari ' + total + ' (' + persen + '%)…';
  }

  tombol.addEventListener('click', function () {
    tombol.disabled = true;
    galat.hidden = true;
    progres.hidden = false;
    bar.style.width = '0%';
    teks.textContent = 'Menyiapkan…';

    var token = null;
    var total = parseInt(tombol.dataset.total || '0', 10);

    kirim(urlMulai, {})
      .then(function (j) {
        token = j.token;
        total = j.total;
        majukan(0, total);

        // Ulangi sampai server menyatakan tuntas. Tiap putaran hanya
        // menyiapkan 10 tiket, jadi tidak ada permintaan yang menggantung.
        function putaran() {
          return kirim(urlLanjut, { token: token }).then(function (h) {
            majukan(h.selesai, h.total);

            if (h.tuntas) { return h; }

            return putaran();
          });
        }

        return putaran();
      })
      .then(function () {
        teks.textContent = 'Selesai. Mengunduh berkas…';
        window.location.href = urlUnduh + '/' + token;
        tombol.disabled = false;
      })
      .catch(function (e) {
        tampilPesan(e.message || 'Gagal menyiapkan ZIP.');
        tombol.disabled = false;
        progres.hidden = true;
      });
  });
})();
</script>
@endpush
