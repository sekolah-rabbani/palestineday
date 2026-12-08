<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Kode OTP akses tiket kolektif.
 *
 * Satu baris = satu email unit. Meminta kode baru MENGGANTI baris yang sama,
 * sehingga hanya kode terakhir yang berlaku — tidak ada tumpukan kode hidup
 * yang semuanya masih bisa dipakai.
 *
 * `otp_hash` menyimpan hash, bukan kode aslinya: kode 6 digit terlalu mudah
 * ditebak bila tabelnya terbaca.
 */
class Pld2026KolektifOtp extends Model
{
    /**
     * Tabelnya ada di `sekolah_db`, bukan di database utama project ini.
     *
     * Project ini sudah memegang koneksi `mysql_secondary` ke sekolah_db untuk
     * seluruh modul Palestine Day 2026, jadi OTP tidak perlu database
     * tambahan — dan tidak boleh, karena data pendaftaran yang menjadi
     * rujukannya memang tinggal di sana.
     */
    protected $connection = 'mysql_secondary';
    protected $table = 'pl_2026_kolektif_otp';
    protected $primaryKey = 'id';

    protected $fillable = [
        'email',
        'otp_hash',
        'expired_at',
        'percobaan',
        'jumlah_kirim',
        'kirim_terakhir_at',
    ];

    protected $casts = [
        'expired_at'       => 'datetime',
        'kirim_terakhir_at' => 'datetime',
        'percobaan'        => 'integer',
        'jumlah_kirim'     => 'integer',
    ];

    public static function untukEmail(string $email): ?self
    {
        return static::where('email', strtolower(trim($email)))->first();
    }
}
