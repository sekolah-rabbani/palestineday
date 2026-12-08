<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Pendaftaran extends Model
{
    use HasFactory;

    protected $connection = 'mysql_secondary';
    protected $table = 'pl_pendaftaran';
    protected $primaryKey = 'id';

    protected $fillable = [
        'id_pendaftaran',
        'kode_lokasi',
        'lokasi_umum',
        'kategori',
        'biaya_pendaftaran',
        'nominal_donasi',
        'kontribusi_operasional',
        'nominal_potongan',
        'kode_voucher',
        'total_pembayaran',
        'via_bayar',
        'status_bayar',
        'total_fee',
        'amount_received',
        'tgl_konfirmasi',
        'reference',
        'tripay_ref',
        'qrcode_path',
        'qrcode_url',
        'has_notif',
        'ket_notif',
        'racepack_diambil',
        'diambil_pada',
        'diambil_oleh',
        'doa'
    ];

    protected $casts = [
        'total_fee' => 'decimal:2', // Biaya admin
        'amount_received' => 'decimal:2', // Total bersih yang diterima
        'biaya_pendaftaran' => 'decimal:2',
        'nominal_donasi' => 'decimal:2',
        'kontribusi_operasional' => 'decimal:2',
        'nominal_potongan' => 'decimal:2',
        'total_pembayaran' => 'decimal:2',
        'tgl_konfirmasi' => 'datetime'
    ];

    // Relationship dengan peserta
    public function peserta()
    {
        return $this->hasMany(PendaftaranPeserta::class, 'id_pendaftaran', 'id_pendaftaran')
                    ->orderBy('id_urutan');
    }

    // Relationship dengan lokasi (jika ada model Lokasi)
    public function lokasi()
    {
        return $this->belongsTo(Lokasi::class, 'kode_lokasi', 'kode_sekolah');
    }

    // Accessor untuk status label
    public function getStatusLabelAttribute()
    {
        $statuses = [
            'pending' => 'Menunggu Pembayaran',
            'paid' => 'Terkonfirmasi',
            'expired' => 'Kedaluwarsa',
            'failed' => 'Gagal'
        ];

        return $statuses[$this->status] ?? $this->status;
    }

    // Accessor untuk kategori label
    public function getKategoriLabelAttribute()
    {
        $kategories = [
            'fun_run' => 'Fun Run',
            'fun_walk' => 'Fun Walk'
        ];

        return $kategories[$this->kategori] ?? $this->kategori;
    }

    // Scope untuk status tertentu
    public function scopeStatus($query, $status)
    {
        return $query->where('status_bayar', $status);
    }

    // Scope untuk pending
    public function scopePending($query)
    {
        return $query->where('status_bayar', 'pending');
    }

    // Scope untuk paid
    public function scopePaid($query)
    {
        return $query->where('status_bayar', 'paid');
    }

    // Method untuk generate ID pendaftaran
    public static function generateIdPendaftaran($kategori)
    {
        $prefix = 'PLD';
        $kategoriCode = $kategori === 'fun_run' ? 'FR' : ($kategori === 'fun_walk' ? 'FW' : 'XX');
        $prefix .= $kategoriCode;
        $date = date('Ymd');
        $lastId = static::where('id_pendaftaran', 'like', $prefix . $date . '%')
                        ->orderBy('id_pendaftaran', 'desc')
                        ->first();

        if ($lastId) {
            $lastNumber = (int) substr($lastId->id_pendaftaran, -4);
            $newNumber = str_pad($lastNumber + 1, 4, '0', STR_PAD_LEFT);
        } else {
            $newNumber = '0001';
        }

        return $prefix . $date . $newNumber;
    }
}