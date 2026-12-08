<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Batch pendaftaran kolektif — dibaca dari `sekolah_db` (mysql_secondary).
 *
 * Halaman tiket kolektif di project ini hanya MEMBACA tabel ini: penulisan
 * batch, verifikasi, dan pembatalannya dilakukan di project sekolahrabbani.
 */
class Pld2026KolektifBatch extends Model
{
    protected $connection = 'mysql_secondary';
    protected $table = 'pl_2026_kolektif_batch';
    protected $primaryKey = 'id';

    public const STATUS_MENUNGGU_PEMBAYARAN = 'menunggu_pembayaran';
    public const STATUS_MENUNGGU_VERIFIKASI = 'menunggu_verifikasi';
    public const STATUS_TERVERIFIKASI       = 'terverifikasi';
    public const STATUS_DITOLAK             = 'ditolak';
    public const STATUS_DIBATALKAN          = 'dibatalkan';

    protected $casts = [
        'jumlah_peserta'    => 'integer',
        'biaya_per_peserta' => 'decimal:2',
        'total_tagihan'     => 'decimal:2',
        'nominal_dibayar'   => 'decimal:2',
        'verifikasi_at'     => 'datetime',
        'email_terkirim_at' => 'datetime',
        'email_verif_terkirim_at' => 'datetime',
    ];

    /** Baris pendaftaran peserta milik batch ini. */
    public function pendaftaran()
    {
        return $this->hasMany(Pld2026Pendaftaran::class, 'id_kolektif_batch', 'id');
    }

    /** Seluruh batch milik satu email unit, terbaru lebih dulu. */
    public static function untukEmail(string $email)
    {
        return static::where('email', strtolower(trim($email)))
            ->orderBy('kode_bayar')
            ->get();
    }
}
