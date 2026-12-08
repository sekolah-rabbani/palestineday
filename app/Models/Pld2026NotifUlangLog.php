<?php

namespace App\Models;

use App\Services\Pld2026Email;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Log;

/**
 * Palestine Day 2026 — riwayat pengiriman email.
 *
 * Satu baris = SATU PERCOBAAN KIRIM, bukan satu pendaftaran dan bukan satu
 * jenis email. Satu pendaftaran boleh punya banyak baris di sini, dan itu
 * memang gunanya: kirim ulang tiket tiga kali karena pendaftar mengaku tidak
 * menerimanya adalah kejadian yang perlu terlihat utuh.
 *
 * Ini TERPISAH dari kolom notif_email_at di pl_2026_pendaftaran dan tidak
 * menggantikannya. Kolom itu menjawab "sudah pernah dikabari atau belum" (satu
 * nilai, selalu ditimpa yang terbaru); tabel ini menjawab "email apa saja yang
 * pernah dikirim, dan berapa kali".
 *
 * Tabelnya ada di sekolah_db — database yang sama dengan pl_2026_pendaftaran —
 * supaya bisa dibaca project lain yang menitipkan pengiriman lewat API.
 *
 * Tidak ada kolom penanda "ini pengiriman ulang atau bukan", dan itu disengaja:
 * pertanyaan itu terjawab dengan menghitung baris sebelumnya yang
 * (id_pendaftaran, jenis_notif)-nya sama. Index gabungan
 * pl_2026_notif_ulang_log_id_pendaftaran_created_at_index membuat hitungan itu
 * murah, dan hasilnya tidak bisa menyimpang dari kenyataan seperti kolom
 * penanda yang bisa lupa diperbarui.
 *
 * Struktur tabelnya didokumentasikan di
 * __sql_pld_2026/__pld2026_barulagi_05_notif_ulang_log.sql. Tabel itu sudah ada
 * di sekolah_db lebih dulu; berkas SQL-nya menuliskan keadaannya apa adanya.
 */
class Pld2026NotifUlangLog extends Model
{
    use HasFactory;

    protected $connection = 'mysql_secondary';
    protected $table = 'pl_2026_notif_ulang_log';
    protected $primaryKey = 'id';

    protected $fillable = [
        'id_pendaftaran',
        'jenis_notif',
        'sumber',
        'status',
        'kanal',
        'tujuan',
        'kode_respons',
        'respons_ringkas',
        'catatan',
        'request_id',
        'dikirim_oleh',
    ];

    /**
     * Nilai yang dikenali kolom `status`.
     *
     * Kegagalan TETAP disimpan, bukan dibuang: yang bisa dilakukan panitia saat
     * surat tidak sampai hanyalah tahu lalu mengirim ulang, dan daftar kerja
     * itu hanya ada kalau kegagalannya ikut tercatat.
     */
    public const STATUS_TERKIRIM = 'terkirim';
    public const STATUS_GAGAL    = 'gagal';

    /** Nilai yang dikenali kolom `kanal`. Baru `email` yang benar-benar dipakai. */
    public const KANAL_EMAIL = 'email';

    /**
     * Jenis notif untuk Email 1 — email pendaftaran.
     *
     * Namanya sengaja sama dengan kunci jenis di Pld2026Email::jenis(), supaya
     * kolom ini dan panel uji email memakai kosakata yang sama. Nilai inilah
     * yang dipakai halaman "email pendaftaran belum terkirim" untuk menanyakan
     * siapa yang sudah pernah menerima suratnya.
     */
    public const JENIS_PENDAFTARAN = 'pendaftaran';

    /**
     * Catat satu percobaan kirim tanpa melempar apa pun.
     *
     * Dipakai jalur yang TIDAK lewat API verifikasi — formulir pendaftaran dan
     * halaman kirim ulang — supaya pertanyaan "pendaftar ini sudah menerima
     * emailnya belum?" punya jawaban yang tersimpan, bukan hanya tersirat dari
     * jam pendaftaran.
     *
     * Kegagalan menulis log TIDAK PERNAH menggagalkan pemanggilnya: emailnya
     * mungkin sudah terkirim, dan membatalkan pekerjaan yang sudah berhasil
     * hanya karena catatannya gagal adalah kerugian yang tidak sepadan.
     *
     * @param  string  $jenis  salah satu jenis di Pld2026Email::jenis()
     * @param  string  $galat  pesan mentah SMTP; diringkas sebelum disimpan
     */
    public static function catat(
        string $jenis,
        string $idPendaftaran,
        ?string $tujuan,
        bool $terkirim,
        ?string $galat = null,
        string $sumber = 'panel_admin',
        ?string $oleh = null
    ): void {
        try {
            static::create([
                'id_pendaftaran' => $idPendaftaran,
                'jenis_notif' => $jenis,
                'sumber' => $sumber,
                'status' => $terkirim ? self::STATUS_TERKIRIM : self::STATUS_GAGAL,
                'kanal' => self::KANAL_EMAIL,
                'tujuan' => $tujuan,
                // Ringkasan berbahasa Indonesia, bukan pesan mentah SMTP:
                // pembacanya panitia. Pesan aslinya tetap di laravel.log.
                'respons_ringkas' => $terkirim ? null : Pld2026Email::ringkasGalat($galat),
                'dikirim_oleh' => $oleh,
            ]);
        } catch (\Throwable $e) {
            Log::warning('PLD2026: gagal mencatat riwayat pengiriman email', [
                'id_pendaftaran' => $idPendaftaran,
                'jenis_notif' => $jenis,
                'error' => $e->getMessage(),
            ]);
        }
    }
}
