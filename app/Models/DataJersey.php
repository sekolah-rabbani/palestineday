<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DataJersey extends Model
{
    use HasFactory;

    protected $connection = 'mysql_secondary'; // Tambahkan ini
    protected $table = 'pl_data_jersey';
    protected $primaryKey = 'id';

    protected $fillable = [
        'nama_jersey',
        'alt_jersey',
        'deskripsi',
        'status'
    ];  

    protected $casts = [
        'status' => 'boolean'
    ];

    // Relationship dengan ukuran jersey
    public function ukuranJersey()
    {
        return $this->hasMany(UkuranJersey::class, 'id_jersey');
    }

    // Scope untuk data aktif
    public function scopeAktif($query)
    {
        return $query->where('status', true);
    }
}