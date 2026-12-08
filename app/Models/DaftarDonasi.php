<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DaftarDonasi extends Model
{
    use HasFactory;

    /**
     * Nilai kolom `status` yang dikenal modul Palestine Day 2026.
     *
     * `PAID` adalah baris yang dihitung sebagai uang masuk. `VOID` adalah
     * baris yang dibatalkan lewat POST /api/pld2026/batal-verifikasi: barisnya
     * sengaja TIDAK dihapus supaya nominal yang pernah tercatat tetap bisa
     * ditelusuri, tetapi tidak lagi ikut dijumlahkan.
     */
    public const STATUS_PAID = 'PAID';
    public const STATUS_VOID = 'VOID';

    /**
     * Koneksi database yang digunakan
     *
     * @var string
     */
    // protected $connection = 'mysql_secondary';

    /**
     * Nama tabel yang terkait dengan model
     *
     * @var string
     */
    protected $table = 'tbl_daftar_donasi';

    /**
     * Kunci utama tabel
     *
     * @var string
     */
    protected $primaryKey = 'id';

    /**
     * Indikasi jika kunci utama adalah auto increment
     *
     * @var bool
     */
    public $incrementing = true;

    /**
     * Tipe data kunci utama
     *
     * @var string
     */
    protected $keyType = 'int';

    /**
     * Kolom yang dapat diisi secara massal
     *
     * @var array
     */
    protected $fillable = [
        'nama_lengkap',
        'nama_alias',
        'tgl_donasi',
        'via_bayar',
        'nominal',
        'kategori',
        'id_peruntukan',
        'doa',
        'gambar',
        'no_hp',
        'approval_code',
        'status',
        'tgl_konfirmasi',
        'reference',
        'tripay_ref',
        'total_fee',
        'amount_received',
        'is_jurnal',
        'has_notif',
        'updateby'
    ];

    /**
     * Kolom yang harus disembunyikan dari array dan JSON
     *
     * @var array
     */
    protected $hidden = [];

    /**
     * Tipe data kolom yang perlu di-cast
     *
     * @var array
     */
    protected $casts = [
        'tgl_donasi' => 'datetime',
        'nominal' => 'decimal:2',
        'kategori' => 'integer',
        'tgl_konfirmasi' => 'datetime',
        'is_jurnal' => 'integer',
        'has_notif' => 'integer',
        'created_at' => 'datetime',
        'updated_at' => 'datetime'
    ];

    /**
     * Nilai default untuk atribut
     *
     * @var array
     */
    protected $attributes = [
        'kategori' => 1,
        'status' => 'unpaid',
        'is_jurnal' => 0,
        'has_notif' => 0
    ];

    // ... (method-method lainnya sama seperti di atas)
}