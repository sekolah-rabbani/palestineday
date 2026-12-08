<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Support\Facades\DB;

/**
 * Palestine Day 2026 — panitia yang menginput pendaftaran di lokasi.
 *
 * Model ini HANYA MEMBACA tabel `users` milik aplikasi sekolah. Ia tidak
 * pernah menulis apa pun ke sana: tabel itu dipakai bersama oleh seluruh
 * aplikasi Sekolah Rabbani, dan modul 2026 tidak berhak mengubahnya.
 *
 * Karena itu $fillable sengaja dibiarkan KOSONG. Bukan lupa diisi — itu
 * pengaman supaya tidak ada jalur mana pun yang bisa melakukan mass-assign
 * ke tabel milik aplikasi lain, sekalipun nanti ada yang memanggil
 * ->update() dari kode modul ini.
 *
 * TERPISAH DARI App\Models\User DAN GUARD `web`.
 * Model itu, guard itu, dan seluruh route yang bergantung padanya tidak
 * disentuh sama sekali. Guard `panitia` (lihat config/auth.php) menunjuk ke
 * kelas ini, jadi dua sesi bisa hidup berdampingan tanpa saling mengusik.
 *
 *--------------------------------------------------------------------------
 * KENAPA TABELNYA DI KONEKSI LAIN
 *--------------------------------------------------------------------------
 * Tabel `users` ada di database `sekolah_db` (koneksi `mysql_secondary`),
 * bukan di koneksi default. Provider `eloquent` menghormati $connection milik
 * model, jadi cukup satu baris di bawah — tidak ada konfigurasi lain yang
 * diperlukan di config/auth.php.
 *
 *--------------------------------------------------------------------------
 * ATURAN SIAPA YANG BOLEH MASUK
 *--------------------------------------------------------------------------
 * Aturannya hidup di bolehMasukPld2026() dan TIDAK ditulis ulang di tempat
 * lain — termasuk di middleware. Kalau aturannya berubah (dan memang akan
 * berubah: panitia Palestineday lain menyusul), satu-satunya berkas yang
 * perlu disunting adalah method itu.
 *
 * Peran dibaca dari `user_roles` DI-JOIN ke `role`, bukan dari kolom
 * `users.id_role`. Kolom itu sudah usang dan tidak diisi untuk akun baru.
 * Join-nya wajib: tabel pivot `user_roles` memuat role 0 `all_user_admin`
 * untuk hampir tiga ribu user, sehingga memeriksa pivot tanpa melihat nama
 * role-nya akan meloloskan siapa pun.
 */
class Pld2026Panitia extends Authenticatable
{
    protected $connection = 'mysql_secondary';
    protected $table = 'users';
    protected $primaryKey = 'id';

    /**
     * Tabelnya milik aplikasi sekolah dan punya created_at/updated_at sendiri
     * yang diurus di sana. Eloquent tidak boleh menyentuhnya.
     */
    public $timestamps = false;

    /** Sengaja kosong — lihat catatan di atas. */
    protected $fillable = [];

    protected $hidden = ['password', 'pin', 'google_id'];

    protected $casts = [
        'is_aktif' => 'integer',
    ];

    /*
    |--------------------------------------------------------------------------
    | Peran yang boleh mengakses panel panitia
    |--------------------------------------------------------------------------
    | Role id 1 dan 14 disebut eksplisit; sisanya lewat pola nama. Yang disebut
    | eksplisit adalah akun yang sudah ada hari ini, supaya panelnya bisa
    | dipakai tanpa menunggu pengaturan role di sisi aplikasi sekolah.
    */
    public const ROLE_SUPERADMIN = 1;
    public const ROLE_LAYANAN_KHUSUS = 14;

    /**
     * Akhiran nama role yang menandai panitia Palestine Day 2026.
     *
     * Panitia lain mendapat role sendiri-sendiri (mis. `keuangan_...`,
     * `admin_...`) dan semuanya berakhiran sama, jadi mencocokkan akhiran
     * lebih tahan lama daripada mendaftar id satu per satu — menambah role
     * panitia baru tidak perlu menyentuh berkas ini.
     *
     * _2026 disertakan dengan sengaja: role `*_palestineday` TANPA tahun
     * adalah panitia edisi sebelumnya, dan mereka tidak seharusnya otomatis
     * mendapat akses ke modul tahun ini.
     */
    public const AKHIRAN_ROLE = '_palestineday_2026';

    /** Hasil query peran, disimpan per instance supaya satu request tidak menanyakan hal yang sama berkali-kali. */
    private ?array $peranMemo = null;

    /*
    |--------------------------------------------------------------------------
    | Peran
    |--------------------------------------------------------------------------
    */

    /**
     * Seluruh peran user ini, sebagai [id => nama].
     *
     * Array, bukan koleksi: pemanggilnya hanya membalik dan mencari, dan
     * hasilnya di-memo supaya bolehMasukPld2026() tidak memicu dua query saat
     * dipanggil middleware di setiap request.
     */
    public function peran(): array
    {
        if ($this->peranMemo !== null) {
            return $this->peranMemo;
        }

        return $this->peranMemo = DB::connection('mysql_secondary')
            ->table('user_roles as ur')
            ->join('role as r', 'r.id', '=', 'ur.role_id')
            ->where('ur.user_id', $this->getKey())
            ->pluck('r.name', 'r.id')
            ->all();
    }

    /**
     * Nama peran user ini dalam bentuk yang bisa dibaca manusia.
     *
     * Dipakai panel panitia untuk menampilkan siapa yang sedang masuk tanpa
     * harus membuka tabel role. Dikembalikan apa adanya bila kosong — lebih
     * baik menampilkan sesuatu yang janggal daripada mengosongkan barisnya.
     */
    public function getPeranLabelAttribute(): string
    {
        $nama = array_values(array_filter(
            array_map(fn ($n) => trim((string) $n), $this->peran()),
            fn ($n) => $n !== ''
        ));

        return $nama === [] ? 'Tanpa peran' : implode(', ', $nama);
    }

    /**
     * Apakah akun ini boleh membuka panel panitia Palestine Day 2026.
     *
     * Syaratnya dua, dan KEDUANYA harus terpenuhi: akunnya aktif, dan salah
     * satu perannya termasuk yang diizinkan.
     *
     * `is_aktif` diperiksa di sini, bukan hanya saat login, karena method ini
     * juga dipanggil middleware di setiap request. Akun yang dinonaktifkan di
     * tengah acara langsung kehilangan akses pada request berikutnya, tanpa
     * harus menunggu sesinya kedaluwarsa.
     *
     * is_aktif bernilai NULL untuk sebagian akun lama. Dianggap TIDAK aktif:
     * menambah akses berdasarkan kolom yang belum pernah diisi jauh lebih
     * berbahaya daripada menolak akun yang sebenarnya aktif.
     */
    public function bolehMasukPld2026(): bool
    {
        if (! $this->is_aktif) {
            return false;
        }

        foreach ($this->peran() as $id => $nama) {
            if ((int) $id === self::ROLE_SUPERADMIN || (int) $id === self::ROLE_LAYANAN_KHUSUS) {
                return true;
            }

            if (str_ends_with(strtolower(trim((string) $nama)), self::AKHIRAN_ROLE)) {
                return true;
            }
        }

        return false;
    }

    /*
    |--------------------------------------------------------------------------
    | Identitas untuk pencatatan
    |--------------------------------------------------------------------------
    */

    /**
     * Identitas akun ini sebagaimana dicatat di kolom `ots_by` dan
     * `dicatat_oleh`.
     *
     * KENAPA BUKAN SEKADAR no_hp.
     *
     * Rencananya kolom ini diisi NIK, dan untuk panitia sekolah memang begitu:
     * akun mereka menyimpan NIK di `no_hp` — itulah yang dipakai endpoint
     * `gen/v1/karyawan/{nik}` untuk mencari lokasi kerjanya.
     *
     * Tetapi TIDAK SEMUA akun begitu. Akun superadmin yang ada hari ini
     * menyimpan nomor HP di `no_hp` (082218133120, 085173044086), dan satu
     * akun bahkan tidak punya `no_hp` sama sekali. Kalau kolomnya diisi apa
     * adanya tanpa cadangan, sebagian baris akan tercatat tanpa identitas
     * yang bisa ditelusuri — dan justru pada saat acara berlangsung, ketika
     * tidak ada waktu untuk memperbaikinya.
     *
     * Jadi yang dikembalikan adalah yang pertama ada dari rantai berikut.
     * Nilainya disimpan apa adanya; tidak ada klaim bahwa ini selalu NIK.
     *
     *   1. no_hp    — NIK untuk panitia sekolah, nomor HP untuk akun admin
     *   2. kode_csdm
     *   3. username
     *   4. user:{id} — selalu ada, jadi tidak pernah mengembalikan string kosong
     *
     * Rantai yang sama dipakai untuk memanggil API lokasi: nilai inilah yang
     * dikirim sebagai {nik}, karena akun yang ber-NIK memang menyimpannya di
     * kolom yang sama.
     */
    public function identitas(): string
    {
        foreach ([$this->no_hp, $this->kode_csdm, $this->username] as $nilai) {
            $nilai = trim((string) $nilai);

            if ($nilai !== '') {
                return $nilai;
            }
        }

        return 'user:' . $this->getKey();
    }

    /**
     * Nama yang ditampilkan, dengan cadangan yang sama polanya seperti
     * identitas() — akun tanpa `name` jangan sampai muncul sebagai baris
     * kosong di rekap panitia.
     */
    public function getNamaTampilAttribute(): string
    {
        $nama = trim((string) $this->name);

        if ($nama !== '') {
            return $nama;
        }

        $username = trim((string) $this->username);

        return $username !== '' ? $username : $this->identitas();
    }

    /**
     * "Tri Apriliyani (085804931664)" — satu string untuk kolom pencatat,
     * supaya rekap bisa dibaca tanpa membuka tabel users.
     */
    public function getNamaDanIdentitasAttribute(): string
    {
        return $this->nama_tampil . ' (' . $this->identitas() . ')';
    }
}
