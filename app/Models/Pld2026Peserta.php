<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * Palestine Day 2026 — Rekor MURI Macrame Bernuansa Palestina.
 *
 * Tabel detail: banyak peserta per satu pendaftaran (Pld2026Pendaftaran).
 * Kolom kehadiran (is_hadir, waktu_hadir, qrcode_*) dipakai untuk verifikasi
 * jumlah peserta saat pencatatan rekor.
 */
class Pld2026Peserta extends Model
{
    use HasFactory;

    protected $connection = 'mysql_secondary';
    protected $table = 'pl_2026_peserta';
    protected $primaryKey = 'id';

    protected $fillable = [
        'id_pendaftaran',
        'id_urutan',
        'no_peserta',
        'nama_lengkap',
        'jenis_kelamin',
        'tanggal_lahir',
        'usia',
        'no_kontak',
        'kategori_peserta',
        'kebutuhan_khusus',
        'jenis_karya',
        'ukuran_karya_cm',
        'jumlah_simpul',
        'is_hadir',
        'waktu_hadir',
        'dicatat_oleh',
        'qrcode_path',
        'qrcode_url',
        'catatan',
    ];

    protected $casts = [
        'id_urutan' => 'integer',
        'usia' => 'integer',
        'jumlah_simpul' => 'integer',
        'tanggal_lahir' => 'date',
        'is_hadir' => 'boolean',
        'waktu_hadir' => 'datetime',
    ];

    /*
    |--------------------------------------------------------------------------
    | Relasi
    |--------------------------------------------------------------------------
    */

    public function pendaftaran()
    {
        return $this->belongsTo(Pld2026Pendaftaran::class, 'id_pendaftaran', 'id_pendaftaran');
    }

    /*
    |--------------------------------------------------------------------------
    | Scope
    |--------------------------------------------------------------------------
    */

    public function scopeHadir($query)
    {
        return $query->where('is_hadir', 1);
    }

    /*
    |--------------------------------------------------------------------------
    | Accessor
    |--------------------------------------------------------------------------
    */

    public function getJenisKelaminLabelAttribute()
    {
        $label = [
            'L' => 'Laki-laki',
            'P' => 'Perempuan',
        ];

        return $label[$this->jenis_kelamin] ?? '-';
    }
}
