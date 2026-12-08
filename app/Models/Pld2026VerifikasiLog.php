<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Log;

/**
 * Palestine Day 2026 — riwayat perubahan status verifikasi pembayaran.
 *
 * Satu baris = SATU PERUBAHAN yang menyentuh pembukuan, bukan satu pendaftaran.
 * Tabel ini ada karena status yang sudah naik ke `terverifikasi` dan baris
 * `tbl_daftar_donasi` yang sudah PAID tidak menyimpan apa pun tentang keadaan
 * SEBELUMNYA. Tanpa riwayat itu, pertanyaan "status apa yang harus dikembalikan
 * kalau verifikasinya salah?" hanya bisa dijawab dengan menebak — dan tebakan
 * yang salah mengubah baris on-the-spot menjadi `menunggu_verifikasi` padahal
 * seharusnya kembali ke `terverifikasi_ots`.
 *
 * Tabelnya ada di sekolah_db — database yang sama dengan pl_2026_pendaftaran —
 * supaya penulisan status dan penulisan riwayatnya sedekat mungkin, walau
 * keduanya tetap tidak bisa satu transaksi dengan `tbl_daftar_donasi`.
 *
 * Struktur tabelnya ada di
 * __sql_pld_2026/__pld2026_barulagi_08_verifikasi_log.sql.
 *
 * `catat()` SENGAJA MENELAN KEGAGALAN. Riwayat berguna, tetapi tidak boleh
 * menggagalkan verifikasi atau pembatalan yang sudah benar: kalau tabelnya
 * belum dibuat di suatu server, yang hilang adalah jejaknya, bukan uangnya.
 * Kegagalannya tetap masuk ke log Laravel supaya ketahuan.
 */
class Pld2026VerifikasiLog extends Model
{
    use HasFactory;

    protected $connection = 'mysql_secondary';
    protected $table = 'pl_2026_verifikasi_log';
    protected $primaryKey = 'id';

    protected $fillable = [
        'id_pendaftaran',
        'aksi',
        'status',
        'status_sebelum',
        'status_sesudah',
        'nominal_sebelum',
        'nominal_sesudah',
        'donasi_id',
        'alasan',
        'oleh',
        'sumber',
        'request_id',
    ];

    /** Verifikasi baru: status naik dan/atau baris donasi dibuat. */
    public const AKSI_VERIFIKASI = 'verifikasi';

    /** Pembatalan oleh panitia: status turun dan baris donasi di-void. */
    public const AKSI_BATAL = 'batal';

    /** Verifikasi ulang yang memakai kembali baris donasi yang pernah di-void. */
    public const AKSI_KOREKSI = 'koreksi';

    public const STATUS_PROSES = 'proses';
    public const STATUS_SELESAI = 'selesai';
    public const STATUS_GAGAL = 'gagal';

    /**
     * Tulis satu baris riwayat, atau diam saja kalau gagal.
     *
     * @return static|null  null berarti riwayatnya tidak tersimpan.
     */
    public static function catat(array $baris): ?self
    {
        try {
            return static::create($baris + ['sumber' => 'api']);
        } catch (\Throwable $e) {
            Log::warning('PLD2026: gagal menulis riwayat verifikasi', [
                'id_pendaftaran' => $baris['id_pendaftaran'] ?? null,
                'aksi' => $baris['aksi'] ?? null,
                'error' => $e->getMessage(),
            ]);

            return null;
        }
    }
}
