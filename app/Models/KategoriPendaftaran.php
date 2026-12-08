<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class KategoriPendaftaran extends Model
{
    use HasFactory;

    /**
     * Nama koneksi database
     *
     * @var string
     */
    protected $connection = 'mysql_secondary';

    /**
     * Nama tabel
     *
     * @var string
     */
    protected $table = 'pl_kategori_pendaftaran';

    /**
     * Primary key composite
     *
     * @var array
     */
    protected $primaryKey = ['id_lokasi', 'type'];

    /**
     * Tipe primary key (incrementing atau bukan)
     *
     * @var bool
     */
    public $incrementing = false;

    /**
     * Kolom yang bisa diisi massal
     *
     * @var array
     */
    protected $fillable = [
        'id_lokasi',
        'type',
        'jarak_km',
        'updated_by',
        'is_aktif'
    ];

    /**
     * Tipe data kolom
     *
     * @var array
     */
    protected $casts = [
        'jarak_km' => 'decimal:1',
        'is_aktif' => 'boolean',
        'created_at' => 'datetime',
    ];

    /**
     * Kolom yang harus disembunyikan dari array/JSON
     *
     * @var array
     */
    protected $hidden = [
        // Tambahkan kolom yang ingin disembunyikan jika ada
    ];

    /**
     * Default nilai atribut
     *
     * @var array
     */
    protected $attributes = [
        'is_aktif' => 1,
    ];

    /**
     * Relasi ke tabel mst_lokasi
     *
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo
     */
    public function lokasi()
    {
        return $this->belongsTo(MstLokasi::class, 'id_lokasi', 'id_lokasi');
    }

    /**
     * Scope untuk data aktif
     *
     * @param \Illuminate\Database\Eloquent\Builder $query
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function scopeAktif($query)
    {
        return $query->where('is_aktif', 1);
    }

    /**
     * Scope untuk fun_walk
     *
     * @param \Illuminate\Database\Eloquent\Builder $query
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function scopeFunWalk($query)
    {
        return $query->where('type', 'fun_walk');
    }

    /**
     * Scope untuk fun_run
     *
     * @param \Illuminate\Database\Eloquent\Builder $query
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function scopeFunRun($query)
    {
        return $query->where('type', 'fun_run');
    }

    /**
     * Get type label
     *
     * @return string
     */
    public function getTypeLabelAttribute()
    {
        return $this->type == 'fun_walk' ? 'Fun Walk' : 'Fun Run';
    }

    /**
     * Format jarak_km
     *
     * @return string
     */
    public function getJarakFormattedAttribute()
    {
        // Format: 3.00 → 3, 2.50 → 2.5, 1.75 → 1.75
        $jarak = rtrim(rtrim($this->jarak_km, '0'), '.');
        return $jarak . 'K';
    }

    /**
     * Boot the model
     */
    protected static function boot()
    {
        parent::boot();

        // Set created_at otomatis
        static::creating(function ($model) {
            $model->created_at = $model->freshTimestamp();
        });

        // Validasi sebelum save
        static::saving(function ($model) {
            // Pastikan type valid
            if (!in_array($model->type, ['fun_walk', 'fun_run'])) {
                throw new \Exception('Type harus fun_walk atau fun_run');
            }
        });
    }
}