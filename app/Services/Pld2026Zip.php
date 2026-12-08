<?php

namespace App\Services;

/**
 * Penulis berkas ZIP murni-PHP (metode "store", tanpa kompresi).
 *
 * KENAPA TIDAK MEMAKAI ZipArchive: ekstensi `zip` tidak aktif di server ini,
 * dan mengaktifkannya berarti mengubah php.ini global — keputusan yang
 * berdampak ke seluruh project di mesin yang sama, hanya untuk satu tombol
 * unduh.
 *
 * KONSEKUENSI YANG DISADARI: berkas tidak dikompresi, sehingga ukuran ZIP
 * sama dengan jumlah ukuran aslinya. Untuk tiket PNG itu masih wajar — PNG
 * sudah terkompresi sendiri, jadi kompresi tambahan hampir tidak menyusutkan
 * apa pun.
 *
 * DITULIS BERTAHAP KE BERKAS, bukan dirakit di memori.
 *
 * Versi pertama menampung seluruh entri di properti string. Itu berakhir
 * dengan "Allowed memory size exhausted" pada 500 tiket: 500 x ~400 KB =
 * 200 MB di satu string, di samping ~160 MB yang dipakai pembuatan tiketnya.
 * Sekarang setiap entri langsung ditulis ke berkas saat ditambahkan, dan yang
 * tersimpan di memori hanya daftar central directory (kecil: nama + offset).
 *
 * Format mengikuti PKWARE APPNOTE 6.3.9, bagian 4.3.6 (local file header),
 * 4.3.12 (central directory), dan 4.3.16 (end of central directory).
 */
class Pld2026Zip
{
    /** Versi minimum yang dibutuhkan untuk membaca (2.0 = store/deflate). */
    private const VERSI = 20;

    /** Flag umum: 0x0800 = nama berkas ber-encoding UTF-8. */
    private const FLAG_UTF8 = 0x0800;

    /** Metode kompresi 0 = store (tanpa kompresi). */
    private const METODE_STORE = 0;

    /** @var resource|null pegangan berkas tujuan */
    private $keluaran;

    /** @var string kumpulan entri central directory (kecil) */
    private $pusat = '';

    /** @var string dipakai hanya saat tidak ada berkas tujuan */
    private $memori = '';

    /** @var int jumlah entri yang sudah ditambahkan */
    private $jumlah = 0;

    /** @var int offset penulisan saat ini, dihitung manual */
    private $posisi = 0;

    /**
     * @param resource|null $keluaran Berkas yang sudah dibuka untuk ditulis.
     *                                Bila null, arsip dirakit di memori lewat
     *                                isi() — hanya untuk arsip kecil.
     */
    public function __construct($keluaran = null)
    {
        $this->keluaran = $keluaran;

        if ($keluaran !== null) {
            $stat = fstat($keluaran);

            // Menambahkan ke berkas yang sudah berisi berarti offset-nya harus
            // mengikuti posisi sekarang, bukan mulai dari nol.
            $this->posisi = $stat !== false ? (int) $stat['size'] : 0;
        }
    }

    /**
     * Tambahkan satu berkas.
     *
     * @param string $nama Nama di dalam ZIP (boleh berisi folder).
     * @param string $isi  Isi berkas apa adanya.
     */
    public function tambah(string $nama, string $isi): void
    {
        $nama = $this->namaAman($nama);

        if ($nama === '') {
            return;
        }

        $ukuran = strlen($isi);
        $crc    = crc32($isi);

        // Waktu & tanggal DOS: ZIP memakai format lama ini, bukan Unix epoch.
        [$jamDos, $tanggalDos] = $this->waktuDos();

        $offset = $this->posisi;

        // --- Local file header -------------------------------------------
        $kepala = pack('V', 0x04034b50)      // signature
            . pack('v', self::VERSI)          // versi minimum
            . pack('v', self::FLAG_UTF8)      // flag umum
            . pack('v', self::METODE_STORE)   // metode kompresi
            . pack('v', $jamDos)              // waktu modifikasi
            . pack('v', $tanggalDos)          // tanggal modifikasi
            . pack('V', $crc)                 // CRC-32
            . pack('V', $ukuran)              // ukuran terkompresi
            . pack('V', $ukuran)              // ukuran asli
            . pack('v', strlen($nama))        // panjang nama
            . pack('v', 0)                    // panjang field tambahan
            . $nama;

        $this->tulis($kepala);
        $this->tulis($isi);

        // --- Central directory header ------------------------------------
        $this->pusat .= pack('V', 0x02014b50)  // signature
            . pack('v', self::VERSI)           // versi pembuat
            . pack('v', self::VERSI)           // versi minimum pembaca
            . pack('v', self::FLAG_UTF8)
            . pack('v', self::METODE_STORE)
            . pack('v', $jamDos)
            . pack('v', $tanggalDos)
            . pack('V', $crc)
            . pack('V', $ukuran)
            . pack('V', $ukuran)
            . pack('v', strlen($nama))
            . pack('v', 0)                     // panjang field tambahan
            . pack('v', 0)                     // panjang komentar
            . pack('v', 0)                     // nomor disk
            . pack('v', 0)                     // atribut internal
            . pack('V', 0)                     // atribut eksternal
            . pack('V', $offset)               // offset local header
            . $nama;

        $this->jumlah++;
    }

    /** Apakah sudah ada berkas yang ditambahkan. */
    public function kosong(): bool
    {
        return $this->jumlah === 0;
    }

    /**
     * Selesaikan arsip: tulis central directory + end record.
     *
     * Dipanggil otomatis oleh isi() dan tulisKe().
     */
    public function selesaikan(): void
    {
        $offsetPusat = $this->posisi;

        $this->tulis($this->pusat);

        $this->tulis(
            pack('V', 0x06054b50)              // signature
            . pack('v', 0)                     // nomor disk ini
            . pack('v', 0)                     // disk tempat central directory
            . pack('v', $this->jumlah)         // jumlah entri di disk ini
            . pack('v', $this->jumlah)         // jumlah entri seluruhnya
            . pack('V', strlen($this->pusat))
            . pack('V', $offsetPusat)
            . pack('v', 0)                     // panjang komentar
        );
    }

    /** Rakit seluruh isi ZIP menjadi satu string biner (arsip kecil saja). */
    public function isi(): string
    {
        $this->selesaikan();

        return $this->memori;
    }

    /** Tulis arsip ke berkas yang sudah dibuka. */
    public function tulisKe($pegangan): void
    {
        $this->keluaran = $pegangan;

        $stat = fstat($pegangan);
        $this->posisi = $stat !== false ? (int) $stat['size'] : 0;

        $this->selesaikan();
    }

    /**
     * Ukuran arsip yang SUDAH selesai ditulis.
     *
     * Dibaca dari posisi tulis, bukan dihitung dari isi central directory:
     * setelah selesaikan(), posisi sudah mencakup seluruh arsip.
     */
    public function ukuran(): int
    {
        return $this->posisi;
    }

    /* =================================================================
     | Pembantu
     ================================================================= */

    /** Tulis ke berkas tujuan, atau kumpulkan di memori bila tidak ada. */
    private function tulis(string $data): void
    {
        if ($data === '') {
            return;
        }

        if ($this->keluaran !== null) {
            fwrite($this->keluaran, $data);
        } else {
            $this->memori .= $data;
        }

        $this->posisi += strlen($data);
    }

    /**
     * Lanjutkan arsip yang sudah sebagian ditulis (dipakai antrean peramban).
     *
     * ZIP tidak bisa "ditambahkan" setelah end-of-central-directory ditulis,
     * jadi proses bertahap menyimpan keadaan di antara permintaan: posisi
     * tulis dan kumpulan central directory. Yang disimpan kecil — hanya nama,
     * CRC, ukuran, dan offset tiap entri (~70 byte per tiket).
     *
     * @param resource $pegangan Berkas arsip yang dibuka mode "ab".
     * @param array{posisi:int, pusat:string, jumlah:int} $keadaan
     */
    public static function lanjutkan($pegangan, array $keadaan): self
    {
        $zip = new self($pegangan);

        $zip->posisi = (int) ($keadaan['posisi'] ?? 0);

        // base64: lihat catatan di keadaan().
        $pusat = (string) ($keadaan['pusat'] ?? '');
        $zip->pusat = $pusat !== '' ? (string) base64_decode($pusat, true) : '';

        $zip->jumlah = (int) ($keadaan['jumlah'] ?? 0);

        return $zip;
    }

    /**
     * Keadaan arsip untuk disimpan dan dilanjutkan permintaan berikutnya.
     *
     * `pusat` di-base64 karena isinya BINER (header ZIP hasil pack()). Tanpa
     * base64, json_encode() gagal pada UTF-8 yang tidak sah dan mengembalikan
     * false — file keadaannya jadi kosong, dan permintaan berikutnya membaca
     * arsip yang rusak.
     *
     * @return array{posisi:int, pusat:string, jumlah:int}
     */
    public function keadaan(): array
    {
        return [
            'posisi' => $this->posisi,
            'pusat'  => base64_encode($this->pusat),
            'jumlah' => $this->jumlah,
        ];
    }

    /**
     * Buang karakter yang bisa merusak struktur ZIP atau nama berkas di
     * sistem operasi penerima.
     */
    private function namaAman(string $nama): string
    {
        $nama = str_replace('\\', '/', trim($nama));
        $nama = preg_replace('~[^\p{L}\p{N}._/\- ]+~u', '', $nama);
        $nama = preg_replace('~/+~', '/', (string) $nama);

        return trim((string) $nama, '/');
    }

    /**
     * Waktu & tanggal dalam format DOS.
     *
     * @return array{0:int,1:int}
     */
    private function waktuDos(): array
    {
        $t = getdate();

        $jam = (($t['hours'] & 0x1F) << 11)
            | (($t['minutes'] & 0x3F) << 5)
            | ((int) (($t['seconds'] / 2)) & 0x1F);

        $tanggal = ((max(1980, $t['year']) - 1980) << 9)
            | (($t['mon'] & 0x0F) << 5)
            | ($t['mday'] & 0x1F);

        return [$jam, $tanggal];
    }
}
