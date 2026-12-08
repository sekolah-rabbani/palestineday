<?php

namespace App\Models;

use App\Services\Pld2026Pengaturan;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * Palestine Day 2026 — tautan akses yang dikirim lewat email.
 *
 * Satu baris = SATU EMAIL, bukan satu pendaftaran. Ini disengaja: satu orang
 * bisa mendaftar lebih dari sekali dengan email yang sama, dan halaman akses
 * harus menampilkan SEMUA pendaftaran milik email itu sebagai daftar — bukan
 * menebak salah satu.
 *
 * Karena email unik di tabel ini, menerbitkan tautan baru otomatis mematikan
 * tautan lama. Tidak perlu ada proses pembersihan terpisah.
 */
class Pld2026Akses extends Model
{
    use HasFactory;

    protected $connection = 'mysql_secondary';
    protected $table = 'pl_2026_akses';
    protected $primaryKey = 'id';

    protected $fillable = [
        'email',
        'token',
        'expired_at',
        'last_used_at',
    ];

    protected $casts = [
        'expired_at' => 'datetime',
        'last_used_at' => 'datetime',
    ];

    /*
    |--------------------------------------------------------------------------
    | Scope
    |--------------------------------------------------------------------------
    */

    public function scopeBelumKedaluwarsa($query)
    {
        return $query->where('expired_at', '>', now());
    }

    /*
    |--------------------------------------------------------------------------
    | Helper
    |--------------------------------------------------------------------------
    */

    /**
     * Terbitkan tautan akses untuk sebuah email.
     *
     * Kalau email itu sudah punya tautan, tokennya DIGANTI — sehingga tautan
     * lama langsung tidak berlaku. Ini yang membuat permintaan ulang aman:
     * tidak ada tumpukan tautan hidup untuk satu email.
     */
    public static function terbitkan(string $email): self
    {
        $email = strtolower(trim($email));

        return static::updateOrCreate(
            ['email' => $email],
            [
                'token' => bin2hex(random_bytes(32)),
                'expired_at' => now()->addDays((int) Pld2026Pengaturan::ambil('akses_expired_days', 30)),
                'last_used_at' => null,
            ]
        );
    }

    /**
     * Cari baris akses yang masih berlaku dari sebuah token.
     *
     * Mengembalikan null bila token tidak dikenal ATAU sudah kedaluwarsa —
     * pemanggil sengaja tidak diberi cara membedakan keduanya, karena
     * perbedaannya tidak berguna bagi pendaftar.
     */
    public static function cariDariToken(string $token): ?self
    {
        if ($token === '') {
            return null;
        }

        return static::where('token', $token)
            ->where('expired_at', '>', now())
            ->first();
    }

    public function tandaiDipakai(): void
    {
        $this->forceFill(['last_used_at' => now()])->save();
    }
}
