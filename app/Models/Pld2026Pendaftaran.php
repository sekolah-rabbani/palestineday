<?php

namespace App\Models;

use App\Services\Pld2026KodeUnik;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * Palestine Day 2026 — Rekor MURI Macrame Bernuansa Palestina.
 *
 * Tabel header: satu baris = satu pendaftaran, berisi 1..5 peserta
 * (lihat Pld2026Peserta).
 *
 * Terpisah total dari modul Palestine Day 2025 (model Pendaftaran → pl_pendaftaran).
 * Jangan tambahkan relasi ke tabel pl_* milik 2025.
 *
 *--------------------------------------------------------------------------
 * TIPE PENDAFTARAN
 *--------------------------------------------------------------------------
 * Ada dua jalur masuk, dan barisnya dibedakan kolom `tipe_pendaftaran`:
 *
 *   online       — lewat formulir /pld2026/pendaftaran
 *   on_the_spot  — diinput saat acara berlangsung, kemungkinan oleh panitia
 *
 * `ots_by` menyimpan NIK karyawan yang menginput, dan `ots_at` waktu
 * pencatatannya di lokasi. Keduanya SENGAJA tidak ditampilkan ke pendaftar —
 * itu data internal panitia. Halaman input on-the-spot belum dibuat; untuk
 * sekarang kolomnya diisi lewat phpMyAdmin.
 *
 * Kolom ini juga punya accessor label (getTipePendaftaranLabelAttribute) dan
 * scope (scopeOnline / scopeOnTheSpot) supaya rekap panitia tidak perlu
 * menulis string 'on_the_spot' sebagai literal di view.
 */
class Pld2026Pendaftaran extends Model
{
    use HasFactory;

    protected $connection = 'mysql_secondary';
    protected $table = 'pl_2026_pendaftaran';
    protected $primaryKey = 'id';

    protected $fillable = [
        'id_pendaftaran',
        'tgl_daftar',
        'email',
        'no_kontak',

        'kategori_peserta',
        'tipe_pendaftaran',
        'ots_by',
        'ots_at',
        'kota',
        'unit',
        'unit_nama',
        'kelas',
        'jumlah_peserta',

        'biaya_pendaftaran',
        'nominal_donasi',
        'kontribusi_operasional',
        'total_tanpa_kode_unik',
        'kode_unik',
        'total_pembayaran',

        'status_bayar',
        'via_bayar',
        'konfirmasi_bayar_at',
        'tgl_konfirmasi',
        'tgl_real_transaksi',
        'verifikasi_by',
        'nominal_dibayar',
        'catatan_bayar',
        'is_minus',

        'setuju_kebenaran',
        'setuju_dokumentasi',

        'qrcode_path',
        'qrcode_url',

        'has_notif',
        'ket_notif',
        'notif_wa_at',
        'notif_tg_at',
        'notif_email_at',

        'catatan',
        'sembunyikan',
        'sembunyikan_oleh',
    ];

    protected $casts = [
        'tgl_daftar' => 'date',
        'jumlah_peserta' => 'integer',
        'kode_unik' => 'integer',
        'biaya_pendaftaran' => 'decimal:2',
        'nominal_donasi' => 'decimal:2',
        'kontribusi_operasional' => 'decimal:2',
        'total_tanpa_kode_unik' => 'decimal:2',
        'total_pembayaran' => 'decimal:2',
        'nominal_dibayar' => 'decimal:2',
        // Penanda kurang bayar — 1 berarti status_bayar-nya pernah diturunkan
        // saat verifikasi karena uangnya tidak cukup dan kode uniknya tidak
        // bisa menyerapnya. Lihat catatan lengkapnya di berkas
        // __sql_pld_2026/__pld2026_barulagi_07_is_minus.sql.
        //
        // Dibaca sebagai integer, bukan boolean, mengikuti kolom TINYINT dan
        // supaya nilainya bisa langsung dibandingkan apa adanya di balasan API.
        'is_minus' => 'integer',
        'setuju_kebenaran' => 'boolean',
        'setuju_dokumentasi' => 'boolean',
        'has_notif' => 'boolean',
        'konfirmasi_bayar_at' => 'datetime',
        'tgl_konfirmasi' => 'datetime',
        'tgl_real_transaksi' => 'datetime',
        'ots_at' => 'datetime',
        'notif_wa_at' => 'datetime',
        'notif_tg_at' => 'datetime',
        'notif_email_at' => 'datetime',
    ];

    /*
    |--------------------------------------------------------------------------
    | Relasi
    |--------------------------------------------------------------------------
    */

    public function peserta()
    {
        return $this->hasMany(Pld2026Peserta::class, 'id_pendaftaran', 'id_pendaftaran')
                    ->orderBy('id_urutan');
    }

    /*
    |--------------------------------------------------------------------------
    | Scope
    |--------------------------------------------------------------------------
    | status_bayar selalu lowercase lengkap di modul 2026. Modul 2025 mencampur
    | 'PAID' dan 'paid'; itu sumber bug yang sengaja tidak ditiru di sini.
    */

    public function scopeStatus($query, $status)
    {
        return $query->where('status_bayar', $status);
    }

    public function scopeMenungguPembayaran($query)
    {
        return $query->where('status_bayar', 'menunggu_pembayaran');
    }

    public function scopeMenungguVerifikasi($query)
    {
        return $query->where('status_bayar', 'menunggu_verifikasi');
    }

    /**
     * Pendaftaran yang pembayarannya sudah benar-benar beres.
     *
     * DUA status masuk ke sini, dan itu disengaja:
     *
     *   terverifikasi      — dibayar lewat QRIS/transfer, diverifikasi panitia
     *                        dari mutasi rekening.
     *   terverifikasi_ots  — dibayar DI TEMPAT saat acara berlangsung, diterima
     *                        langsung oleh panitia di meja pendaftaran.
     *
     * Keduanya sama-sama berarti uangnya sudah diterima, jadi keduanya harus
     * ikut terhitung di statistik landing page — termasuk progress bar menuju
     * target rekor MURI, yang justru sebagian besar akan terisi dari jalur
     * on-the-spot. Sebelum ini, seluruh peserta OTS tidak pernah terhitung.
     *
     * Yang TIDAK ikut: `menunggu_verifikasi`. Di jalur online status itu berarti
     * pendaftar SUDAH mengaku membayar tetapi panitia belum mencocokkannya
     * dengan mutasi, jadi nominalnya belum pasti. Di jalur OTS status itu tidak
     * pernah dipakai — uangnya diterima di depan panitia, bukan diklaim.
     */
    public function scopeTerverifikasi($query)
    {
        return $query->whereIn('status_bayar', ['terverifikasi', 'terverifikasi_ots']);
    }

    /**
     * Pendaftar yang sudah lewat N hari tapi belum juga membayar.
     *
     * Dipakai memilih penerima email pengingat. TIDAK memakai
     * `konfirmasi_bayar_at`: yang dihitung adalah sejak KAPAN mereka
     * mendaftar, karena pendaftar yang tidak pernah menekan tombol konfirmasi
     * justru yang paling perlu diingatkan.
     *
     * Batas harinya dihitung dari awal hari ini, bukan dari jam yang sama N
     * hari lalu — dengan begitu satu orang tidak masuk daftar atau terlewat
     * hanya karena pengirimannya dijalankan pagi atau sore.
     */
    public function scopeBelumBayarSejak($query, int $hari)
    {
        return $query->menungguPembayaran()
            ->where('tgl_daftar', '<=', now()->subDays($hari)->startOfDay());
    }

    /**
     * Pendaftar yang mendaftar PERSIS pada satu tanggal, dan belum membayar.
     *
     * Kerabat scopeBelumBayarSejak() di atas, dengan satu perbedaan yang
     * menentukan dan sengaja: di sana `<=`, di sini `=`.
     *
     * Sebabnya ada di pemakaiannya. scopeBelumBayarSejak() dipanggil berulang —
     * tiap kali dijalankan ia memang belum tentu menangkap orang yang sama,
     * jadi rentang adalah bentuk yang benar. Scope ini dipakai oleh API
     * pengingat bayar yang HIT harian, dan pengingatnya hanya boleh keluar
     * SEKALI SEUMUR pendaftaran. Dengan `<=`, HIT tanggal 3 Oktober ikut
     * mengirim ulang ke semua yang mendaftar 30 September dan sebelumnya —
     * orang yang sudah diingatkan kemarin akan diingatkan lagi, tiap hari,
     * sampai mereka membayar.
     *
     * `tgl_daftar` bertipe DATE (bukan DATETIME), jadi perbandingannya murni
     * tanggal: pendaftar pagi dan pendaftar malam di hari yang sama masuk ke
     * kelompok yang sama, tanpa perlu memotong jamnya di sini.
     *
     * @param  \DateTimeInterface|string  $tanggal
     */
    public function scopeMenungguPembayaranPada($query, $tanggal)
    {
        return $query->menungguPembayaran()
            ->whereDate(
                'tgl_daftar',
                '=',
                $tanggal instanceof \DateTimeInterface
                    ? $tanggal->format('Y-m-d')
                    : (string) $tanggal
            );
    }

    /**
     * Jalur masuk pendaftaran — lihat catatan TIPE PENDAFTARAN di atas.
     *
     * Dipakai rekap panitia untuk memisahkan pendaftar yang masuk lewat
     * formulir web dari yang diinput di lokasi acara.
     */
    public function scopeTipe($query, $tipe)
    {
        return $query->where('tipe_pendaftaran', $tipe);
    }

    public function scopeOnline($query)
    {
        return $query->where('tipe_pendaftaran', 'online');
    }

    public function scopeOnTheSpot($query)
    {
        return $query->where('tipe_pendaftaran', 'on_the_spot');
    }

    /**
     * Pendaftaran milik satu email, terbaru dulu.
     *
     * Dipakai halaman akses, yang harus menampilkan SEMUA pendaftaran milik
     * email tersebut — bukan memilih salah satu.
     */
    public function scopeMilikEmail($query, $email)
    {
        return $query->where('email', $email)->orderByDesc('id');
    }

    /*
    |--------------------------------------------------------------------------
    | Accessor
    |--------------------------------------------------------------------------
    */

    public function getStatusLabelAttribute()
    {
        $statuses = [
            'menunggu_pembayaran' => 'Menunggu Pembayaran',
            'menunggu_verifikasi' => 'Menunggu Verifikasi Panitia',
            'terverifikasi' => 'Pembayaran Terverifikasi',

            // Dibedakan dari 'terverifikasi' karena kalimatnya memang berbeda:
            // pembayaran ini tidak lewat transfer sama sekali, melainkan
            // diterima langsung oleh panitia di lokasi acara.
            'terverifikasi_ots' => 'Terverifikasi di Lokasi',

            'ditolak' => 'Pembayaran Ditolak',
            'dibatalkan' => 'Dibatalkan',
        ];

        return $statuses[$this->status_bayar] ?? $this->status_bayar;
    }

    public function getKategoriPesertaLabelAttribute()
    {
        $kategori = [
            'internal' => 'Internal Sekolah Rabbani',
            'eksternal' => 'Eksternal Sekolah Rabbani',
        ];

        return $kategori[$this->kategori_peserta] ?? $this->kategori_peserta;
    }

    /**
     * Jalur masuk pendaftaran, dalam bahasa yang dibaca pendaftar.
     *
     * Nilai yang tidak dikenal dikembalikan apa adanya, sama seperti accessor
     * label lain di kelas ini — lebih baik menampilkan sesuatu yang aneh
     * daripada mengosongkan barisnya dan menyembunyikan bahwa ada yang salah.
     */
    public function getTipePendaftaranLabelAttribute()
    {
        $tipe = [
            'online' => 'Pendaftaran Online',
            'on_the_spot' => 'Pendaftaran di Lokasi',
        ];

        $nilai = $this->tipeEfektif();

        return $tipe[$nilai] ?? $nilai;
    }

    /**
     * Versi pendek untuk lencana di halaman pendaftar, yang ruangnya sempit.
     */
    public function getTipePendaftaranLencanaAttribute()
    {
        $tipe = [
            'online' => 'Online',
            'on_the_spot' => 'On the Spot',
        ];

        $nilai = $this->tipeEfektif();

        return $tipe[$nilai] ?? $nilai;
    }

    /**
     * Jalur masuk yang berlaku bagi baris ini.
     *
     * Kosong dibaca sebagai 'online', bukan dibiarkan null. Dua sebabnya:
     * sebelum berkas __pld2026_barulagi_01 dijalankan kolomnya memang belum
     * ada, dan setiap pendaftaran yang tercatat selama ini pasti lewat jalur
     * online — jalur di lokasi belum punya halaman input. Membiarkannya null
     * membuat baris "Tipe Pendaftaran" tampil dengan label tanpa isi.
     */
    protected function tipeEfektif(): string
    {
        $nilai = $this->tipe_pendaftaran;

        return ($nilai === null || $nilai === '') ? 'online' : $nilai;
    }

    /**
     * Apakah pendaftaran ini masuk lewat jalur di lokasi acara.
     *
     * Dipakai view untuk memutuskan apakah satu baris penjelasan perlu
     * ditampilkan — bukan untuk menyembunyikan datanya.
     */
    public function getPendaftaranOnTheSpotAttribute()
    {
        return $this->tipeEfektif() === 'on_the_spot';
    }

    /**
     * Kode unik sebagai tiga digit, untuk ditampilkan.
     *
     * Nilainya adalah nominal yang ditambahkan di atas total_tanpa_kode_unik,
     * bukan tiga digit terakhir total_pembayaran. Lihat catatan "3 digit
     * terakhir" di App\Services\Pld2026KodeUnik.
     */
    public function getKodeUnikFormatAttribute()
    {
        return Pld2026KodeUnik::format((int) $this->kode_unik);
    }

    /**
     * Ketiga angka pembukuan, dikembalikan sebagai integer bulat.
     *
     * Dipakai view supaya rincian yang ditampilkan berjumlah persis. `pas`
     * bernilai false kalau datanya tidak konsisten — itu tanda ada baris yang
     * angka-angkanya tidak sinkron, dan halaman pembayaran perlu berhenti
     * sorot-menyorot dan menampilkan peringatan untuk panitia.
     *
     * @return array{tanpa_kode:int, kode:int, total:int, pas:bool}
     */
    public function getAngkaPembayaranAttribute()
    {
        $tanpaKode = (int) round((float) $this->total_tanpa_kode_unik);
        $kode = (int) $this->kode_unik;
        $total = (int) round((float) $this->total_pembayaran);

        return [
            'tanpa_kode' => $tanpaKode,
            'kode' => $kode,
            'total' => $total,
            'pas' => ($tanpaKode + $kode) === $total,
        ];
    }

    /**
     * Kelas hanya relevan untuk kategori internal. Dipakai view untuk
     * memutuskan apakah baris Kelas perlu ditampilkan sama sekali.
     */
    public function getPunyaKelasAttribute()
    {
        return $this->kategori_peserta === 'internal' && filled($this->kelas);
    }

    /**
     * Pendaftar sudah mengaku/berusaha membayar, apa pun hasil verifikasinya.
     *
     * Berbeda dari scopeTerverifikasi() di atas: yang ini menjawab "apakah
     * pendaftar sudah bergerak membayar", bukan "apakah uangnya sudah sah
     * diterima". Dipakai halaman pembayaran untuk memutuskan apakah blok
     * "sudah dibayar" atau blok instruksi pembayaran yang ditampilkan.
     *
     * `terverifikasi_ots` TIDAK ikut: baris on-the-spot sengaja tidak pernah
     * sampai ke halaman pembayaran sama sekali — uangnya sudah diterima panitia
     * di lokasi, jadi tidak ada yang perlu diinstruksikan lagi.
     */
    public function getSudahDibayarAttribute()
    {
        return in_array($this->status_bayar, ['menunggu_verifikasi', 'terverifikasi'], true);
    }

    /**
     * Pembayaran sudah tuntas — tidak ada lagi yang perlu ditindaklanjuti
     * pendaftar.
     *
     * Ini pembeda yang dipakai halaman akses pendaftar. Sebelumnya halaman itu
     * menulis perbandingan `status_bayar === 'terverifikasi'` sebagai literal di
     * enam tempat, dan setiap penambahan status baru harus menemukan keenamnya
     * satu per satu — pendaftaran on-the-spot sempat lolos dan terbaca sebagai
     * "belum dibayar" padahal sudah lunas di meja. Definisi tunggal di sini
     * menutup jenis kesalahan itu.
     */
    public function getPembayaranSelesaiAttribute()
    {
        return in_array($this->status_bayar, ['terverifikasi', 'terverifikasi_ots'], true);
    }

    /*
    |--------------------------------------------------------------------------
    | Helper
    |--------------------------------------------------------------------------
    */

    /**
     * Generate id pendaftaran.
     *
     * Format:
     *
     *     PLD26  IN|EXT  KODE  YYYYMMDD  ####
     *     └──┬─┘ └─┬──┘ └─┬─┘ └───┬───┘ └─┬─┘
     *      event  kategori  unit  tanggal  urutan
     *
     *     contoh: PLD26INARC202609170001
     *             (internal, unit ARC = SD Bandung, 17 Sep 2026, urutan 1)
     *
     * KODE adalah kode_sekolah milik unit yang dipilih (mst_lokasi_sub.id_lokasi
     * → m_lokasi_sekolah.kode_sekolah), bukan kode kota. Jadi dua sekolah di
     * kota yang sama punya nomor yang berbeda dan langsung terbaca asalnya —
     * "ARC" sudah memberi tahu sekolah mana tanpa perlu membuka data.
     *
     * Nomor urut dihitung per kombinasi kategori + sekolah + tanggal, sehingga
     * penomoran tiap sekolah berjalan sendiri-sendiri mulai dari 0001.
     *
     * Keunikannya dijamin UNIQUE KEY di database, bukan oleh pembacaan ini —
     * dua permintaan bersamaan bisa membaca nomor terakhir yang sama. Pemanggil
     * harus siap mencoba ulang saat INSERT ditolak (lihat controller).
     */
    public static function generateIdPendaftaran(string $tanggal, string $kategori, string $kodeSekolah): string
    {
        $prefix = 'PLD26'
            . ($kategori === 'internal' ? 'IN' : 'EXT')
            . strtoupper(trim($kodeSekolah))
            . date('Ymd', strtotime($tanggal));

        // orderBy menurun aman karena lebar urutan selalu 4 digit.
        $terakhir = static::where('id_pendaftaran', 'like', $prefix . '%')
            ->orderBy('id_pendaftaran', 'desc')
            ->value('id_pendaftaran');

        $urut = $terakhir ? ((int) substr($terakhir, -4)) + 1 : 1;

        return $prefix . str_pad((string) $urut, 4, '0', STR_PAD_LEFT);
    }
}
