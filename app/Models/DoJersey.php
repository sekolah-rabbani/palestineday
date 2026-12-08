<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DoJersey extends Model
{
    use HasFactory;

    /**
     * Nama tabel yang terkait dengan model.
     *
     * @var string
     */
    protected $connection = 'mysql_secondary';
    protected $table = 'pl_do_jersey';

    /**
     * Kolom yang dapat diisi massal.
     *
     * @var array
     */
    protected $fillable = [
        'no_do',
        'no_po',
        'barcode',
        'barcode_suho',
        'received_do_at',
        'total_qty',
        'is_confirmed',
        'confirmed_by',
        'created_at',
        'updated_at'
    ];

    /**
     * Kolom yang harus di-cast ke tipe data tertentu.
     *
     * @var array
     */
    protected $casts = [
        'received_do_at' => 'datetime',
        'total_qty' => 'integer',
        'is_confirmed' => 'boolean',
        'created_at' => 'datetime',
        'updated_at' => 'datetime'
    ];

    /**
     * Mendapatkan kolom yang digunakan untuk timestamp otomatis.
     *
     * @var bool
     */
    public $timestamps = true;

    /**
     * Scope untuk DO yang sudah dikonfirmasi.
     */
    public function scopeConfirmed($query)
    {
        return $query->where('is_confirmed', true);
    }

    /**
     * Scope untuk DO yang belum dikonfirmasi.
     */
    public function scopeUnconfirmed($query)
    {
        return $query->where('is_confirmed', false);
    }

    /**
     * Scope untuk filter berdasarkan nomor DO.
     */
    public function scopeByDoNumber($query, $doNumber)
    {
        return $query->where('no_do', 'LIKE', "%{$doNumber}%");
    }

    /**
     * Scope untuk filter berdasarkan nomor PO.
     */
    public function scopeByPoNumber($query, $poNumber)
    {
        return $query->where('no_po', 'LIKE', "%{$poNumber}%");
    }

    /**
     * Scope untuk filter berdasarkan barcode.
     */
    public function scopeByBarcode($query, $barcode)
    {
        return $query->where('barcode', 'LIKE', "{$barcode}");
    }

    /**
     * Scope untuk filter berdasarkan user yang mengkonfirmasi.
     */
    public function scopeByConfirmedBy($query, $confirmedBy)
    {
        return $query->where('confirmed_by', 'LIKE', "%{$confirmedBy}%");
    }

    /**
     * Scope untuk filter berdasarkan rentang tanggal penerimaan.
     */
    public function scopeByReceivedDateRange($query, $startDate, $endDate)
    {
        return $query->whereBetween('received_do_at', [$startDate, $endDate]);
    }

    /**
     * Scope untuk filter berdasarkan rentang tanggal pembuatan.
     */
    public function scopeByCreatedDateRange($query, $startDate, $endDate)
    {
        return $query->whereBetween('created_at', [$startDate, $endDate]);
    }

    /**
     * Scope untuk filter berdasarkan quantity minimal.
     */
    public function scopeByMinQuantity($query, $minQty)
    {
        return $query->where('total_qty', '>=', $minQty);
    }

    /**
     * Scope untuk filter berdasarkan quantity maksimal.
     */
    public function scopeByMaxQuantity($query, $maxQty)
    {
        return $query->where('total_qty', '<=', $maxQty);
    }

    /**
     * Relasi ke PLPoJerseySplitHistory (one-to-many).
     */
    public function splitHistories()
    {
        return $this->hasMany(PLPoJerseySplitHistory::class, 'pl_do_jersey_id');
    }

    /**
     * Relasi ke PLPoJerseyDetail (one-to-many).
     * Asumsi ada tabel pl_po_jersey_detail dengan foreign key id_do_jersey
     */
    public function poJerseyDetails()
    {
        return $this->hasMany(PLPoJerseyDetail::class, 'id_do_jersey');
    }

    /**
     * Menandai DO sebagai sudah dikonfirmasi.
     *
     * @param string $confirmedBy
     * @return bool
     */
    public function markAsConfirmed($confirmedBy)
    {
        return $this->update([
            'is_confirmed' => true,
            'confirmed_by' => $confirmedBy
        ]);
    }

    /**
     * Menandai DO sebagai belum dikonfirmasi.
     *
     * @return bool
     */
    public function markAsUnconfirmed()
    {
        return $this->update([
            'is_confirmed' => false,
            'confirmed_by' => ''
        ]);
    }

    /**
     * Mendapatkan status konfirmasi dalam bentuk teks.
     */
    public function getConfirmationStatusAttribute()
    {
        return $this->is_confirmed ? 'Terkonfirmasi' : 'Belum Dikonfirmasi';
    }

    /**
     * Mendapatkan format tanggal penerimaan yang lebih mudah dibaca.
     */
    public function getFormattedReceivedDateAttribute()
    {
        return $this->received_do_at ? $this->received_do_at->format('d/m/Y H:i') : '-';
    }

    /**
     * Mendapatkan format tanggal pembuatan yang lebih mudah dibaca.
     */
    public function getFormattedCreatedDateAttribute()
    {
        return $this->created_at->format('d/m/Y H:i');
    }

    /**
     * Validasi apakah DO bisa dikonfirmasi.
     */
    public function canBeConfirmed()
    {
        // Contoh validasi: cek apakah total_qty > 0
        return $this->total_qty > 0 && !$this->is_confirmed;
    }

    /**
     * Mendapatkan ringkasan DO.
     */
    public function getSummaryAttribute()
    {
        return "DO: {$this->no_do} | PO: {$this->no_po} | Qty: {$this->total_qty}";
    }

    /**
     * Mendapatkan total quantity dari semua DO yang terkait dengan PO tertentu.
     */
    public static function getTotalQtyByPo($poNumber)
    {
        return self::where('no_po', $poNumber)->sum('total_qty');
    }

    /**
     * Mendapatkan statistik DO.
     */
    public static function getStatistics()
    {
        return [
            'total_do' => self::count(),
            'confirmed_do' => self::confirmed()->count(),
            'unconfirmed_do' => self::unconfirmed()->count(),
            'total_qty' => self::sum('total_qty'),
            'avg_qty' => self::avg('total_qty'),
            'latest_do' => self::latest()->first()
        ];
    }
}