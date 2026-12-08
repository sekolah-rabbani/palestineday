<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Voucher extends Model
{
    use HasFactory;

    protected $connection = 'mysql_secondary';
    protected $table = 'pl_data_voucher';
    protected $primaryKey = 'id';

    protected $fillable = [
        'kode_voucher',
        'deskripsi',
        'nominal_diskon',
        'persen_diskon',
        'is_aktif'
    ];

    protected $casts = [
        'nominal_diskon' => 'decimal:2',
        'persen_diskon' => 'decimal:2',
        'is_aktif' => 'boolean',
        'created_at' => 'datetime',
        'updated_at' => 'datetime'
    ];

    /**
     * Scope untuk voucher yang aktif
     */
    public function scopeAktif($query)
    {
        return $query->where('is_aktif', true);
    }

    /**
     * Scope untuk mencari voucher berdasarkan kode
     */
    public function scopeByKode($query, $kode)
    {
        return $query->where('kode_voucher', $kode);
    }

    /**
     * Cek apakah voucher masih berlaku
     */
    public function getIsBerlakuAttribute()
    {
        return $this->is_aktif;
    }

    /**
     * Hitung total diskon berdasarkan nominal tertentu
     */
    public function hitungDiskon($nominal)
    {
        $diskon = 0;

        if ($this->nominal_diskon > 0) {
            $diskon = $this->nominal_diskon;
        } elseif ($this->persen_diskon > 0) {
            $diskon = $nominal * ($this->persen_diskon / 100);
        }

        // Pastikan diskon tidak negatif
        return max(0, $diskon);
    }

    /**
     * Accessor untuk format diskon
     */
    public function getFormatDiskonAttribute()
    {
        if ($this->nominal_diskon > 0) {
            return 'Rp ' . number_format($this->nominal_diskon, 0, ',', '.');
        }

        if ($this->persen_diskon > 0) {
            return $this->persen_diskon . '%';
        }

        return 'Tidak ada diskon';
    }

    /**
     * Accessor untuk jenis diskon
     */
    public function getJenisDiskonAttribute()
    {
        if ($this->nominal_diskon > 0) {
            return 'nominal';
        }

        if ($this->persen_diskon > 0) {
            return 'persentase';
        }

        return 'tidak_ada';
    }

    /**
     * Validasi penggunaan voucher
     */
    public function validUntukDigunakan()
    {
        if (!$this->is_aktif) {
            return [
                'valid' => false,
                'message' => 'Voucher tidak aktif'
            ];
        }

        return [
            'valid' => true,
            'message' => 'Voucher dapat digunakan'
        ];
    }

    /**
     * Method static untuk mencari dan validasi voucher
     */
    public static function cariDanValidasi($kode_voucher)
    {
        $voucher = self::byKode($kode_voucher)->aktif()->first();

        if (!$voucher) {
            return [
                'success' => false,
                'message' => 'Voucher tidak ditemukan atau tidak aktif'
            ];
        }

        return [
            'success' => true,
            'voucher' => $voucher,
            'message' => 'Voucher valid'
        ];
    }
}