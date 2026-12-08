<?php

namespace App\Services;

use App\Models\Pld2026Pendaftaran;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use SimpleSoftwareIO\QrCode\Facades\QrCode;

/*
|--------------------------------------------------------------------------
| Tiket QR Palestine Day 2026
|--------------------------------------------------------------------------
| Satu tiket untuk satu PENDAFTARAN — bukan satu barcode per peserta seperti
| sebelumnya. Yang dipindai panitia di meja registrasi adalah nomor
| pendaftaran, lalu daftar pesertanya dicocokkan dari data.
|
| Kenapa dipindah ke per pendaftaran:
|   - Satu pendaftaran bisa berisi sampai 5 peserta dari keluarga yang sama,
|     dan mereka datang bersama. Satu kartu yang dipegang satu orang jauh
|     lebih mudah daripada lima kartu terpisah.
|   - Kartunya jadi bisa memuat identitas pendaftaran (jumlah peserta, unit,
|     nama pendaftar), bukan cuma satu nama.
|
| Kehadiran TETAP dicatat per peserta (`pl_2026_peserta.is_hadir`) karena
| rekor MURI menghitung orang, bukan keluarga. Tiket ini hanya alat bantu
| menemukan barisnya dengan cepat.
|
|--------------------------------------------------------------------------
| KONTRAK DENGAN PANEL PEMINDAI  ← BERUBAH, BACA INI
|--------------------------------------------------------------------------
| Muatan barcode sekarang **`id_pendaftaran` apa adanya**, contoh:
|
|     PLD26INARC202609170001
|
| BUKAN lagi `no_peserta` (yang bentuknya id pendaftaran ditambah '-01').
| Panel pemindai yang mencocokkan ke `pl_2026_peserta.no_peserta` harus
| diubah untuk mencocokkan ke `pl_2026_pendaftaran.id_pendaftaran`, lalu
| menampilkan daftar pesertanya untuk dicentang satu per satu.
|
| Bila panitia perlu penanda versi, isi Pld2026Pengaturan::ambil('barcode_prefix')
| (misalnya 'PLD26:') di SATU tempat; pemindai harus membuang awalan itu
| sebelum mencocokkan.
|
|--------------------------------------------------------------------------
| KENAPA BERKAS DISAJIKAN LEWAT ROUTE
|--------------------------------------------------------------------------
| Tiket disimpan di storage/app/public, tapi TIDAK disajikan sebagai
| asset('storage/...'): `php artisan storage:link` belum pernah dijalankan
| di server ini, jadi public/storage tidak ada dan tautannya akan mati.
|
| Alamatnya karena itu dibuat route sendiri (pld2026.tiket.gambar), dan route
| itu meminta email pendaftar seperti halaman pembayaran — nomor pendaftaran
| berurutan dan gampang ditebak, sedangkan tiket memuat nama anak-anak.
*/
class Pld2026QrCode
{
    /** Folder tiket di dalam disk 'public'. */
    public const FOLDER = 'pld2026/tiket';

    /**
     * Ukuran sisi SVG dalam satuan viewBox. Angka besar tidak memberatkan
     * karena hasilnya vektor; yang menentukan besar di layar adalah CSS.
     */
    private const UKURAN = 320;

    /**
     * Zona tenang (quiet zone) di sekeliling kode, dalam modul. Pembaca
     * barcode butuh ruang kosong ini; tanpa itu pemindaian jadi tidak stabil.
     */
    private const MARGIN = 2;

    /**
     * Tingkat koreksi galat. 'M' (15%) adalah titik seimbang: cukup tahan
     * terhadap layar kotor atau sedikit terpotong, tanpa membuat kode jadi
     * rapat dan berat di layar HP kecil.
     */
    private const KOREKSI = 'M';

    /** @var Pld2026TiketGambar|null */
    private $penggambar;

    /*
    |--------------------------------------------------------------------------
    | Muatan
    |--------------------------------------------------------------------------
    */

    /**
     * Muatan yang dipindai dari tiket.
     *
     * Lihat catatan KONTRAK di atas: ini `id_pendaftaran` dengan awalan
     * opsional.
     */
    public function muatan(Pld2026Pendaftaran $pendaftaran): string
    {
        return (string) Pld2026Pengaturan::ambil('barcode_prefix', '')
            . (string) $pendaftaran->id_pendaftaran;
    }

    /**
     * Data yang dicetak di badan tiket.
     *
     * Dipisah dari penggambarannya supaya tiket versi PNG dan versi SVG
     * (fallback) selalu memuat keterangan yang sama persis — kalau salah satu
     * diubah, yang lain tidak bisa diam-diam tertinggal.
     *
     * @return array{muatan:string, id_pendaftaran:string, nama_utama:string, baris_ringkas:string}
     */
    public function dataTiket(Pld2026Pendaftaran $pendaftaran): array
    {
        $peserta = $pendaftaran->relationLoaded('peserta')
            ? $pendaftaran->peserta
            : $pendaftaran->peserta()->get();

        $jumlah = (int) ($pendaftaran->jumlah_peserta ?: $peserta->count());

        $nama = trim((string) optional($peserta->first())->nama_lengkap);

        if ($nama === '') {
            // Belum ada peserta sama sekali. Nomor pendaftaran tetap dicetak
            // supaya kartunya masih bisa dipakai panitia untuk mencari barisnya.
            $nama = 'Pendaftaran ' . $pendaftaran->id_pendaftaran;
        } elseif ($jumlah > 1) {
            $nama .= ' +' . ($jumlah - 1) . ' lainnya';
        }

        $unit = $pendaftaran->unit_nama ?: $pendaftaran->unit;

        $ringkas = $jumlah . ' peserta';
        if (filled($unit)) {
            $ringkas .= ' · ' . $unit;
        }

        return [
            'muatan' => $this->muatan($pendaftaran),
            'id_pendaftaran' => (string) $pendaftaran->id_pendaftaran,
            'nama_utama' => $nama,
            'baris_ringkas' => $ringkas,
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Menggambar
    |--------------------------------------------------------------------------
    */

    /**
     * Byte PNG tiket lengkap, atau null kalau GD tidak tersedia.
     *
     * Pemanggil harus siap menerima null dan jatuh ke svg() — lihat komentar
     * di method itu.
     */
    public function png(Pld2026Pendaftaran $pendaftaran): ?string
    {
        $gambar = $this->gambar()->gambar($this->dataTiket($pendaftaran));

        if ($gambar === null || $gambar === '') {
            return null;
        }

        return $gambar;
    }

    /**
     * Ukuran gambar tiket dalam piksel, untuk atribut width/height di view.
     *
     * Diteruskan dari penggambar. Sengaja tidak ditulis sebagai angka di view:
     * kalau templat tiketnya diganti dengan ukuran lain, view ikut menyesuaikan
     * sendiri dan tidak ada dua tempat yang harus diubah bersamaan.
     *
     * @return array{0:int,1:int}
     */
    public function ukuranTiket(): array
    {
        return $this->gambar()->ukuran();
    }

    /**
     * SVG QR saja, tanpa kartu dan tanpa logo.
     *
     * Ini JALAN CADANGAN, dipakai hanya bila GD tidak ada sehingga PNG tidak
     * bisa dibuat. Isinya tetap QR yang sah dan bisa dipindai, tapi tampilannya
     * polos — jadi halaman pendaftar tidak pernah kosong dan panitia tetap
     * bisa melayani pendaftar sambil masalah GD-nya dibereskan.
     */
    public function svg(Pld2026Pendaftaran $pendaftaran): string
    {
        if (blank($pendaftaran->id_pendaftaran)) {
            return '';
        }

        return (string) QrCode::format('svg')
            ->size(self::UKURAN)
            ->margin(self::MARGIN)
            ->errorCorrection(self::KOREKSI)
            ->generate($this->muatan($pendaftaran));
    }

    /*
    |--------------------------------------------------------------------------
    | Berkas
    |--------------------------------------------------------------------------
    */

    /**
     * Path relatif tiket di dalam disk 'public', tanpa perlu berkasnya ada.
     *
     * Nama berkasnya hanya nomor pendaftaran. Aman: tanpa email, alamat
     * gambarnya tidak bisa ditebak dari sini (lihat kolom qrcode_path).
     */
    public function path(Pld2026Pendaftaran $pendaftaran): string
    {
        return self::FOLDER . '/' . $pendaftaran->id_pendaftaran . '.png';
    }

    /**
     * Alamat gambar tiket, lengkap dengan email sebagai kunci akses.
     *
     * Tidak disimpan di kolom qrcode_url: alamatnya memuat email pendaftar,
     * dan menyimpannya berarti menaruh alamat akses itu di baris database —
     * ikut tercetak di setiap dump dan setiap backup.
     */
    public function urlGambar(Pld2026Pendaftaran $pendaftaran): string
    {
        return route('pld2026.tiket.gambar', [
            'idPendaftaran' => $pendaftaran->id_pendaftaran,
            'email' => $pendaftaran->email,
        ]);
    }

    public function urlUnduh(Pld2026Pendaftaran $pendaftaran): string
    {
        return route('pld2026.tiket.unduh', [
            'idPendaftaran' => $pendaftaran->id_pendaftaran,
            'email' => $pendaftaran->email,
        ]);
    }

    /**
     * Tulis tiket ke disk, kembalikan path relatifnya.
     *
     * Mengembalikan null bila penggambaran gagal — pemanggil TIDAK boleh
     * menganggap kolom qrcode_path sudah terisi.
     */
    public function simpan(Pld2026Pendaftaran $pendaftaran): ?string
    {
        $gambar = $this->png($pendaftaran);

        if ($gambar === null) {
            return null;
        }

        $path = $this->path($pendaftaran);

        try {
            Storage::disk('public')->put($path, $gambar);
        } catch (\Throwable $e) {
            Log::error('PLD2026: gagal menyimpan berkas tiket', [
                'id_pendaftaran' => $pendaftaran->id_pendaftaran,
                'path' => $path,
                'error' => $e->getMessage(),
            ]);

            return null;
        }

        $pendaftaran->forceFill(['qrcode_path' => $path])->save();

        return $path;
    }

    /**
     * Pastikan tiket pendaftaran ini sudah ada berkasnya.
     *
     * Dipanggil malas dari halaman pembayaran: hanya untuk pendaftaran yang
     * SUDAH terverifikasi, dan hanya kalau berkasnya memang belum ada. Jadi
     * tidak ada penulisan berkas saat pendaftaran disimpan, dan pendaftar yang
     * belum membayar tidak pernah menghasilkan tiket.
     *
     * Berkasnya sengaja tidak pernah ditimpa di sini: kalau isinya salah
     * (misalnya nama peserta diperbaiki panitia), yang benar adalah memanggil
     * hapus() lebih dulu lalu membiarkannya dibuat ulang — bukan diam-diam
     * menimpa setiap kali halaman dibuka.
     */
    public function pastikanAda(Pld2026Pendaftaran $pendaftaran): void
    {
        if (! $this->tersedia()) {
            return;
        }

        $path = $pendaftaran->qrcode_path;

        // Path di database bisa menunjuk ke berkas yang sudah hilang — misalnya
        // setelah folder storage dibersihkan. Keduanya harus diperiksa, bukan
        // hanya kolomnya.
        if (filled($path)) {
            try {
                if (Storage::disk('public')->exists($path)) {
                    return;
                }
            } catch (\Throwable $e) {
                Log::warning('PLD2026: gagal memeriksa berkas tiket', [
                    'id_pendaftaran' => $pendaftaran->id_pendaftaran,
                    'path' => $path,
                    'error' => $e->getMessage(),
                ]);

                return;
            }
        }

        $this->simpan($pendaftaran);
    }

    /**
     * Hapus berkas tiket dan kosongkan kolomnya.
     *
     * Dipakai saat tiket perlu dibuat ulang — misalnya nama peserta diperbaiki
     * setelah pendaftaran terverifikasi. Tidak error kalau berkasnya memang
     * tidak ada.
     */
    public function hapus(Pld2026Pendaftaran $pendaftaran): void
    {
        $path = $pendaftaran->qrcode_path;

        if (filled($path)) {
            try {
                Storage::disk('public')->delete($path);
            } catch (\Throwable $e) {
                Log::warning('PLD2026: gagal menghapus berkas tiket', [
                    'id_pendaftaran' => $pendaftaran->id_pendaftaran,
                    'path' => $path,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        $pendaftaran->forceFill(['qrcode_path' => null])->save();
    }

    /**
     * Apakah server ini bisa menggambar tiket PNG.
     *
     * Dipakai view untuk memutuskan menampilkan gambar atau QR SVG cadangan,
     * supaya keputusannya diambil di satu tempat saja.
     */
    public function tersedia(): bool
    {
        return $this->gambar()->tersedia();
    }

    private function gambar(): Pld2026TiketGambar
    {
        if ($this->penggambar === null) {
            $this->penggambar = app(Pld2026TiketGambar::class);
        }

        return $this->penggambar;
    }
}
