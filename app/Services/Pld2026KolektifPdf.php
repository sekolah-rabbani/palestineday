<?php

namespace App\Services;

use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Log;

/**
 * PDF daftar peserta kolektif untuk lampiran email.
 *
 * Dibuat di project ini — bukan di sekolahrabbani — karena pengiriman email
 * memang hidup di sini, dan lampiran harus dibuat tepat sebelum surat dikirim.
 *
 * Seluruh method mengembalikan null bila pembuatan gagal. Emailnya tetap
 * dikirim tanpa lampiran: daftar peserta juga ada di badan email, jadi
 * kegagalan PDF tidak boleh membuat email yang jauh lebih penting ikut batal.
 */
class Pld2026KolektifPdf
{
    /**
     * PDF daftar pendaftar (dikirim saat batch baru dibuat).
     *
     * @param array $ringkas  kode_bayar, unit, kota, jumlah, total, kode_unik, email, no_hp
     * @param array $peserta  daftar ['nama' => …, 'id_pendaftaran' => …, 'email' => …]
     */
    public static function daftar(array $ringkas, array $peserta): ?string
    {
        return self::buat('pld2026.pdf.kolektif-daftar', [
            'ringkas' => $ringkas,
            'peserta' => $peserta,
            'judul'   => 'Daftar Pendaftar Kolektif',
            'adaTiket' => false,
            'petunjukBayar' => true,
            'logo' => self::gambar('assets/images/pld2026/logo_all.png'),
            'qris' => self::gambar(self::asetQris()),
            'ttd' => self::gambarTtd(),
        ]);
    }

    /**
     * PDF daftar tiket (dikirim setelah pembayaran diverifikasi).
     *
     * Yang dibutuhkan unit setelah verifikasi adalah daftar nomor pendaftaran
     * yang tiketnya sudah bisa diunduh — jadi tiap baris diberi tautan
     * "Lihat Tiket", dan petunjuk bayar tidak lagi ditampilkan.
     */
    public static function tiket(array $ringkas, array $peserta): ?string
    {
        return self::buat('pld2026.pdf.kolektif-daftar', [
            'ringkas' => $ringkas,
            'peserta' => $peserta,
            'judul'   => 'Daftar Tiket Kolektif',
            'adaTiket' => true,
            'petunjukBayar' => false,
            // Alamat halaman tiket kolektif — ditulis utuh di bagian
            // "Cara Melihat & Mengunduh Tiket" supaya unit tahu harus
            // membuka apa, tanpa bergantung pada tautan di badan email.
            'tautanKolektif' => route('pld2026.kolektif.index'),
            'logo' => self::gambar('assets/images/pld2026/logo_all.png'),
            'qris' => null,
            'ttd' => self::gambarTtd(),
        ]);
    }

    /**
     * Gambar sebagai data URI supaya dompdf tidak perlu mengakses berkas.
     *
     * dompdf membatasi akses berkas lewat `chroot`, dan jalur absolut yang
     * berbeda antar-server membuat gambar diam-diam tidak muncul. Data URI
     * menghilangkan kedua masalah itu.
     */
    private static function gambar(string $relatif): ?string
    {
        $path = public_path($relatif);

        if (!is_file($path)) {
            return null;
        }

        $isi = @file_get_contents($path);

        if ($isi === false) {
            return null;
        }

        $info = @getimagesize($path);
        $mime = $info['mime'] ?? 'image/png';

        return 'data:' . $mime . ';base64,' . base64_encode($isi);
    }

    /** Bytes gambar QRIS, atau null bila berkasnya tidak ada. */
    public static function gambarQris(): ?string
    {
        $path = public_path(self::asetQris());

        if (!is_file($path)) {
            return null;
        }

        $isi = @file_get_contents($path);

        return $isi === false || $isi === '' ? null : $isi;
    }

    /** Data URI tanda tangan ketua, atau null bila berkasnya tidak ada. */
    private static function gambarTtd(): ?string
    {
        return self::gambar('assets/images/pld2026/ttd-ketua.png');
    }

    /** Path QRIS dari pengaturan, dengan nilai bawaan dari config. */
    private static function asetQris(): string
    {
        $aset = (string) Pld2026Pengaturan::ambil('qris_asset', '');

        return $aset !== '' ? $aset : (string) config('pld2026.qris_asset', 'assets/images/pld2026/qris_pld2026.png');
    }

    private static function buat(string $view, array $data): ?string
    {
        try {
            $pdf = Pdf::loadView($view, $data);
            $pdf->setPaper('a4', 'portrait');

            // FONT SUBSETTING — INI YANG MENENTUKAN UKURAN LAMPIRAN.
            //
            // Tanpa opsi ini dompdf menyematkan SELURUH berkas font DejaVu
            // Sans (~1,2 MB) ke setiap PDF, berapa pun sedikit teks yang
            // dipakai. PDF 10 baris dan 451 baris sama-sama ~1,3 MB karena
            // itu — ukurannya tidak ditentukan jumlah peserta.
            //
            // Dengan subsetting, hanya huruf yang benar-benar dipakai yang
            // disematkan: 1,37 MB -> 0,10 MB (14x lebih kecil) pada uji
            // 451 baris.
            //
            // Ini bukan sekadar soal penyimpanan. Lampiran 1,8 MB butuh
            // ~25 detik untuk diunggah ke SMTP Gmail; 0,1 MB turun ke
            // hitungan detik. Selisih itulah yang membuat request
            // "Masukkan ke Database" melewati batas waktu gateway (502)
            // padahal emailnya tetap terkirim.
            $dompdf = $pdf->getDomPDF();
            $dompdf->set_option('isFontSubsettingEnabled', true);

            $keluaran = $pdf->output();

            return is_string($keluaran) && $keluaran !== '' ? $keluaran : null;
        } catch (\Throwable $e) {
            Log::error('PLD2026: gagal membuat PDF kolektif', [
                'view'  => $view,
                'error' => $e->getMessage(),
            ]);

            return null;
        }
    }
}
