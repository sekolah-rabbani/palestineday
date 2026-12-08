<?php

namespace Tests\Feature;

use App\Models\Pld2026Panitia;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

/**
 * Palestine Day 2026 — gerbang masuk panitia dan middleware-nya.
 *
 *--------------------------------------------------------------------------
 * MENGAPA TEST INI ADA, PADAHAL TIDAK MENYENTUH FITUR BARU
 *--------------------------------------------------------------------------
 * Halaman masuk panitia menerima NIK/nomor HP sebagai nama pengguna, dan tabel
 * `users` yang dibacanya dipakai BERSAMA seluruh aplikasi sekolah. Artinya satu
 * kesalahan di sini bukan sekadar halaman yang tidak bisa dibuka: ia bisa
 * menjadi jalan masuk ke akun sekolah mana pun.
 *
 * Tiga sifat yang karena itu harus dijaga, dan ketiganya diuji di bawah:
 *
 *   1. Yang tidak berhak TIDAK lolos — termasuk akun yang sudah masuk tetapi
 *      perannya bukan panitia.
 *   2. Pesan "akun tidak ada" dan "sandi salah" TIDAK BISA DIBEDAKAN, supaya
 *      halaman ini tidak bisa dipakai memetakan nomor mana yang terdaftar.
 *   3. Keluar benar-benar membersihkan sesi, bukan sekadar mengalihkan halaman.
 *
 *--------------------------------------------------------------------------
 * AKUN UJI DIAMBIL DARI DATABASE SUNGGUHAN
 *--------------------------------------------------------------------------
 * Test ini TIDAK membuat akun dan TIDAK mengubah satu baris pun — ia membaca
 * dua akun yang sudah ada, dan gagal dengan pesan yang jelas bila salah satunya
 * hilang. Akunnya sengaja tidak dibuat-buat di sini: yang perlu dibuktikan
 * justru bahwa aturan perannya cocok dengan data sekolah yang sesungguhnya.
 *
 *   id 2479 — peran `layanan_khusus` (id 14)  -> HARUS lolos
 *   id 17   — peran `orang tua`     (id 5)    -> HARUS ditolak
 *
 * Bila salah satu akun dihapus dari database, perbarui konstanta di bawah.
 */
class Pld2026PanitiaMasukTest extends TestCase
{
    /** Akun berperan `layanan_khusus` — salah satu peran yang diizinkan. */
    private const ID_LAYANAN_KHUSUS = 2479;

    /** Akun berperan `orang tua` — akun sekolah yang sah, tetapi bukan panitia. */
    private const ID_ORANG_TUA = 17;

    /** Nomor yang dijamin tidak terdaftar, untuk menguji pesan "akun tidak ada". */
    private const NO_HP_TIDAK_TERDAFTAR = '9999999999';

    /*
    |--------------------------------------------------------------------------
    | Middleware
    |--------------------------------------------------------------------------
    */

    public function test_tanpa_sesi_halaman_ots_dialihkan_ke_masuk(): void
    {
        $this->get('/pld2026/pendaftaran-ots')
            ->assertRedirect(route('pld2026.panitia.masuk'));
    }

    public function test_panitia_berperan_lolos_middleware(): void
    {
        $panitia = $this->akun(self::ID_LAYANAN_KHUSUS);

        $this->assertTrue(
            $panitia->bolehMasukPld2026(),
            'Akun id ' . self::ID_LAYANAN_KHUSUS . ' seharusnya berperan panitia.'
        );

        // Berkas view-nya sendiri baru dibuat di tahap berikutnya, jadi yang
        // diuji di sini adalah LAPISAN MANA yang menolak. Request yang lolos
        // middleware akan berhenti di pemilih view (InvalidArgumentException),
        // bukan dialihkan ke halaman masuk — dan justru itu bedanya.
        $this->withoutExceptionHandling();

        try {
            $this->actingAs($panitia, 'panitia')->get('/pld2026/pendaftaran-ots');
            $this->fail('Seharusnya berhenti di view yang belum dibuat.');
        } catch (\InvalidArgumentException $e) {
            $this->assertStringContainsString(
                'pendaftaran-ots',
                $e->getMessage(),
                'Yang gagal seharusnya pencarian berkas view, bukan hal lain.'
            );
        }
    }

    public function test_akun_bukan_panitia_ditolak_walau_peran_lain_dimiliki(): void
    {
        $bukanPanitia = $this->akun(self::ID_ORANG_TUA);

        $this->assertFalse(
            $bukanPanitia->bolehMasukPld2026(),
            'Akun id ' . self::ID_ORANG_TUA . ' TIDAK boleh lolos.'
        );

        $this->actingAs($bukanPanitia, 'panitia')
            ->get('/pld2026/pendaftaran-ots')
            ->assertRedirect(route('pld2026.panitia.masuk'));
    }

    /*
    |--------------------------------------------------------------------------
    | Pesan galat tidak boleh membedakan akun
    |--------------------------------------------------------------------------
    */

    public function test_pesan_sandi_salah_identik_dengan_pesan_akun_tidak_ada(): void
    {
        // Akun yang SUNGGUHAN ada, tetapi sandinya sengaja salah. Sandi aslinya
        // tidak perlu diketahui test ini — dan memang tidak boleh.
        $adaTapiSandiSalah = $this->ambilPesanGalat('082218133120', 'sandi-yang-jelas-salah');
        $tidakAda = $this->ambilPesanGalat(self::NO_HP_TIDAK_TERDAFTAR, 'sandi-yang-jelas-salah');

        $this->assertNotSame('', $tidakAda, 'Pesan galat seharusnya terisi, bukan kosong.');
        $this->assertSame(
            $tidakAda,
            $adaTapiSandiSalah,
            'Kedua kegagalan ini TIDAK BOLEH bisa dibedakan dari pesannya.'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Keluar
    |--------------------------------------------------------------------------
    */

    public function test_keluar_membersihkan_sesi(): void
    {
        $this->actingAs($this->akun(self::ID_LAYANAN_KHUSUS), 'panitia');
        $this->assertTrue(Auth::guard('panitia')->check(), 'Prasyarat: seharusnya sudah masuk.');

        $this->post('/pld2026/panitia/keluar')
            ->assertRedirect(route('pld2026.panitia.masuk'));

        $this->assertFalse(
            Auth::guard('panitia')->check(),
            'Sesi panitia seharusnya sudah bersih setelah keluar.'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Halaman masuk
    |--------------------------------------------------------------------------
    */

    public function test_halaman_masuk_tampil(): void
    {
        $this->get('/pld2026/panitia/masuk')->assertOk();
    }

    /*
     * Mode pratinjau (/pld2026/baru/...) SENGAJA tidak diuji di sini.
     *
     * routes/web.php memilih prefix dari path request PADA SAAT berkas route
     * dimuat. Dalam phpunit, aplikasi dibangun sekali di setUp() — ketika belum
     * ada request — sehingga yang terdaftar hanya prefix produksi, dan
     * /pld2026/baru/... selalu 404 walau halamannya sehat.
     *
     * Itu batas alat ujinya, bukan cacat halaman: lewat HTTP sungguhan tiap
     * request memuat ulang berkas route, dan /pld2026/baru/panitia/masuk
     * terbukti menjawab 200. Verifikasi mode pratinjau karena itu dilakukan
     * lewat permintaan HTTP, bukan lewat test ini.
     */

    /*
    |--------------------------------------------------------------------------
    | Pembantu
    |--------------------------------------------------------------------------
    */

    private function akun(int $id): Pld2026Panitia
    {
        $akun = Pld2026Panitia::find($id);

        $this->assertNotNull($akun, "Akun uji id {$id} tidak ada di database sekolah.");

        return $akun;
    }

    /**
     * Kirim satu percobaan masuk, lalu kembalikan pesan galat yang tercatat.
     *
     * Pesannya dibaca dari session error bag, bukan dari isi halaman: halaman
     * masuk merender galatnya lewat ringkasan milik layout, sehingga cara itu
     * akan ikut menguji tata letak — padahal yang sedang dibuktikan di sini
     * hanya isi pesannya.
     */
    private function ambilPesanGalat(string $noHp, string $sandi): string
    {
        $respons = $this->post('/pld2026/panitia/masuk', [
            'no_hp' => $noHp,
            'password' => $sandi,
        ]);

        $respons->assertSessionHasErrors('no_hp');

        // Dibaca dari session store, bukan dari $respons->getSession(): yang
        // terakhir hanya ada karena kegagalan ini kebetulan menghasilkan
        // RedirectResponse, sehingga pembacaannya bergantung pada jenis
        // respons — bukan pada isi pesannya.
        return (string) session('errors')->first('no_hp');
    }
}
