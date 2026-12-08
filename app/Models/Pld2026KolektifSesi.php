<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Sesi login halaman tiket kolektif setelah OTP terverifikasi.
 *
 * `token_hash` adalah hash SHA-256 dari token yang disimpan di cookie. Token
 * mentahnya tidak pernah masuk database — cookie bisa dicuri, isi tabel tidak.
 *
 * Satu email boleh punya beberapa sesi (ponsel + komputer); semuanya
 * kedaluwarsa sendiri setelah masa berlakunya habis.
 */
class Pld2026KolektifSesi extends Model
{
    /**
     * Tabelnya ada di `sekolah_db` — lihat catatan yang sama di
     * Pld2026KolektifOtp.
     */
    protected $connection = 'mysql_secondary';
    protected $table = 'pl_2026_kolektif_sesi';
    protected $primaryKey = 'id';

    protected $fillable = [
        'email',
        'token_hash',
        'expired_at',
        'last_used_at',
    ];

    protected $casts = [
        'expired_at'   => 'datetime',
        'last_used_at' => 'datetime',
    ];

    /** Cari sesi yang masih berlaku dari token mentah. */
    public static function dariToken(string $token): ?self
    {
        $token = trim($token);

        if ($token === '') {
            return null;
        }

        return static::where('token_hash', hash('sha256', $token))
            ->where('expired_at', '>', now())
            ->first();
    }
}
