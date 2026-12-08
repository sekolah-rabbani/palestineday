{{--
|--------------------------------------------------------------------------
| Isi FAQ — Palestine Day 2026
|--------------------------------------------------------------------------
| Partial ini dirender di dalam modal FAQ milik layout, jadi isinya sama di
| setiap halaman modul. Tidak ada salinan kedua: kalau pertanyaannya berubah,
| cukup ubah di sini.
|
| DATA YANG DIBUTUHKAN
|   $wilayah, $daftarKota, $biayaPerOrang, $batasPendaftaran
| Disuplai oleh App\Http\View\Composers\Pld2026FaqComposer, yang terpasang
| pada view ini — jadi partial tetap utuh dari halaman mana pun ia dipanggil.
|
| Sumber isi: daftar tanya-jawab resmi panitia. Dua item terakhir (cara cek
| status, dan pemula) adalah tambahan situs: keduanya menjawab pertanyaan yang
| pasti muncul, dan tidak bertentangan dengan daftar resmi. Nominal dan tanggal
| tetap dibaca dari config, bukan ditulis di sini.
|--------------------------------------------------------------------------
--}}
<div class="daftar-faq">
  <details class="faq-item">
    <summary>Apakah peserta harus dari Sekolah Rabbani? <span class="tanda-buka">+</span></summary>
    <div class="jawab">
      Tidak. Peserta pembuatan Macrame Nuansa Palestina <strong>bukan hanya</strong>
      dari Sekolah Rabbani — masyarakat umum juga bisa ikut bergabung.
      Saat mendaftar, pilih kategori <strong>Internal</strong> bila Anda warga
      Sekolah Rabbani, atau <strong>Eksternal</strong> bila dari luar.
    </div>
  </details>

  <details class="faq-item">
    <summary>Di mana saja kegiatan ini dilaksanakan? <span class="tanda-buka">+</span></summary>
    <div class="jawab">
      Di seluruh Sekolah Rabbani yang tersebar di wilayah {{ $wilayah }}, yaitu di
      @if (count($daftarKota))
        <strong>{{ implode(', ', array_slice($daftarKota, 0, -1)) }}, dan {{ end($daftarKota) }}</strong>.
      @else
        Bandung, Cimahi, Purwakarta, Sumedang, Subang, Depok, dan Jakarta.
      @endif
      Unit tempat Anda mengikuti kegiatan dipilih saat mengisi formulir pendaftaran.
    </div>
  </details>

  <details class="faq-item">
    <summary>Kapan batas waktu pendaftaran berakhir? <span class="tanda-buka">+</span></summary>
    <div class="jawab">
      @if ($batasPendaftaran)
        Pendaftaran paling lambat
        <strong>{{ $batasPendaftaran->translatedFormat('j F Y') }} pukul {{ $batasPendaftaran->format('H.i') }} WIB</strong>.
        Setelah waktu itu, formulir pendaftaran ditutup otomatis.
      @else
        Batas waktu pendaftaran belum ditetapkan panitia. Pantau halaman ini
        untuk pembaruannya.
      @endif
    </div>
  </details>

  <details class="faq-item">
    <summary>Berapa biaya pendaftarannya? <span class="tanda-buka">+</span></summary>
    <div class="jawab">
      Biaya pendaftaran sebesar
      <strong>Rp {{ number_format($biayaPerOrang, 0, ',', '.') }}/peserta</strong>
      (belum termasuk kode unik). Biaya ini dihitung per peserta, dan sudah mencakup
      Kit Macrame serta konsumsi.
    </div>
  </details>

  <details class="faq-item">
    <summary>Apa saja yang didapat peserta? <span class="tanda-buka">+</span></summary>
    <div class="jawab">
      Setiap peserta mendapatkan:
      <ol style="margin:6px 0 0;padding-left:18px">
        <li>
          <strong>Kit Macrame</strong> — pengait, 4 benang nuansa Palestina, wristband,
          kerincing, rantai biji lada, dan barcode tutorial membuat gantungan macrame.
        </li>
        <li><strong>Konsumsi</strong> selama kegiatan.</li>
      </ol>
    </div>
  </details>

  <details class="faq-item">
    <summary>Di mana mengambil Kit Macrame? <span class="tanda-buka">+</span></summary>
    <div class="jawab">
      <strong>Internal Sekolah Rabbani:</strong> kit akan diserahkan ke siswa Sekolah
      Rabbani melalui <strong>Wali Kelas</strong>.
      <br><br>
      <strong>Eksternal Sekolah Rabbani:</strong> kit bisa diambil di unit Sekolah
      Rabbani yang dipilih saat pendaftaran.
      <br><br>
      Unit ditentukan saat mengisi formulir, jadi pastikan pilihannya sudah benar.
    </div>
  </details>

  <details class="faq-item">
    <summary>Apa yang menarik dari kegiatan ini? <span class="tanda-buka">+</span></summary>
    <div class="jawab">
      Selain membuat macrame bersama keluarga, kegiatan ini juga kami ajukan ke
      <strong>Museum Rekor Indonesia (MURI)</strong> sebagai kegiatan membuat gantungan
      macrame terbanyak di Indonesia.
    </div>
  </details>

  <details class="faq-item">
    <summary>Apakah donasi sudah termasuk biaya pendaftaran? <span class="tanda-buka">+</span></summary>
    <div class="jawab">
      Belum — donasi <strong>terpisah</strong> dari biaya pendaftaran. Donasi diisi
      sesuai kemampuan Anda, dan nantinya akan menambah besaran nominal yang dibayarkan.
      Selain itu, kami juga membuka kesempatan bagi yang ingin berkontribusi untuk
      operasional kegiatan Palestine Day 2026.
    </div>
  </details>

  <details class="faq-item">
    <summary>Donasi Palestine Day 2026 disalurkan untuk apa saja? <span class="tanda-buka">+</span></summary>
    <div class="jawab">
      <ol style="margin:6px 0 0;padding-left:18px">
        <li>Bantuan pangan dan pendidikan untuk Palestina.</li>
        <li>Beasiswa untuk anak guru/karyawan, yatim, dhuafa, dan berprestasi.</li>
      </ol>
    </div>
  </details>

  <details class="faq-item">
    <summary>Bagaimana cara memeriksa status pendaftaran saya? <span class="tanda-buka">+</span></summary>
    <div class="jawab">
      Buka halaman <a href="{{ route('pld2026.histori.form') }}" style="color:var(--purple-teks);font-weight:700">Histori Pendaftaran</a>.
      Masukkan nomor pendaftaran bersama email yang Anda pakai saat mendaftar, atau
      cukup emailnya saja — nomor pendaftaran akan dikirimkan ke kotak masuk Anda.
    </div>
  </details>

  <details class="faq-item">
    <summary>Belum bisa merajut, apakah tetap boleh ikut? <span class="tanda-buka">+</span></summary>
    <div class="jawab">
      Boleh. Kegiatan ini dipandu instruktur secara serentak dari awal, dan tujuannya
      memang merajut bersama — bukan lomba keterampilan. Pemula justru bagian terbesar
      dari peserta.
    </div>
  </details>
</div>
