<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Lokasi extends Model
{
    use HasFactory;
    
    protected $connection = 'mysql_secondary'; // Tambahkan ini
    protected $table = 'm_lokasi_sekolah';
    protected $primaryKey = 'id';

    protected $fillable = [
        'nama_sekolah',
        'kode_sekolah',
        'lokasi',
        'alamat',
        'no_telp'
    ];

    // Jika ada kolom lain yang perlu di-cast
    protected $casts = [
        'status' => 'boolean',
    ];
    
    // Jika menggunakan timestamps
    public $timestamps = true; // sesuaikan dengan struktur tabel

    public static function get_sekolah_by_code($code) {
        $data = static::where('kode_sekolah', $code)
            ->get();

        return $data;
    }
}