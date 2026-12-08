<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class UkuranJersey extends Model
{
    use HasFactory;

    protected $connection = 'mysql_secondary'; // Tambahkan ini
    protected $table = 'pl_data_ukuran_jersey';
    protected $primaryKey = 'id';

    protected $fillable = [
        'id_jersey',
        'barcode',
        'barcode_15',
        'ukuran',
        'harga_awal',
        'persen_diskon',
        'status'
    ];

    protected $casts = [
        'harga_awal' => 'decimal:2',
        'persen_diskon' => 'decimal:2',
        'status' => 'boolean'
    ];

    // Accessor untuk harga setelah diskon
    public function getHargaSetelahDiskonAttribute()
    {
        return $this->harga_awal - ($this->harga_awal * $this->persen_diskon / 100);
    }

    // Relationship dengan jersey
    public function jersey()
    {
        return $this->belongsTo(DataJersey::class, 'id_jersey');
    }

    // Scope untuk data aktif
    public function scopeAktif($query)
    {
        return $query->where('status', true);
    }

    // Scope untuk ukuran tertentu
    public function scopeUkuran($query, $ukuran)
    {
        return $query->where('ukuran', $ukuran);
    }
}