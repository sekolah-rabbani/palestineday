<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PendaftaranPeserta extends Model
{
    use HasFactory;

    protected $connection = 'mysql_secondary';
    protected $table = 'pl_pendaftaran_peserta';
    protected $primaryKey = 'id';

    protected $fillable = [
        'id_pendaftaran',
        'id_urutan',
        'nama_lengkap',
        'alamat_lengkap',
        'no_kontak',
        'no_kontak_darurat',
        'golongan_darah',
        'dengan_racepack',
        'id_jersey',
        'id_ukuran_jersey',
        'is_jersey_po',
        'po_created_at',
        'po_jersey_id',
        'no_po_jersey',
        'is_jersey_do',
        'do_created_at',
        'do_jersey_id',
        'no_do_jersey'
    ];

    // Relationship dengan pendaftaran
    public function pendaftaran()
    {
        return $this->belongsTo(Pendaftaran::class, 'id_pendaftaran', 'id_pendaftaran');
    }

    // Relationship dengan jersey
    public function jersey()
    {
        return $this->belongsTo(DataJersey::class, 'id_jersey');
    }

    // Relationship dengan ukuran jersey
    public function ukuranJersey()
    {
        return $this->belongsTo(UkuranJersey::class, 'id_ukuran_jersey');
    }

    // Accessor untuk golongan darah label
    public function getGolonganDarahLabelAttribute()
    {
        return $this->golongan_darah;
    }

    // Method untuk mendapatkan detail jersey lengkap
    public function getDetailJerseyAttribute()
    {
        if ($this->jersey && $this->ukuranJersey) {
            return $this->jersey->nama_jersey . ' - ' . $this->ukuranJersey->ukuran;
        }

        return '-';
    }
}