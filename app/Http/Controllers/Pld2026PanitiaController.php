<?php

namespace App\Http\Controllers;

use App\Models\Pld2026Panitia;
use App\Services\Pld2026Tampilan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

/**
 * Palestine Day 2026 — masuk dan keluar panitia.
 *
 *--------------------------------------------------------------------------
 * KENAPA TIDAK MEMAKAI Auth::attempt()
 *--------------------------------------------------------------------------
 * attempt() mencari user lewat provider dan mencocokkan passwordnya sendiri,
 * tetapi ia tidak bisa menjawab dua pertanyaan yang justru menentukan di sini:
 * apakah akunnya aktif, dan apakah perannya termasuk panitia Palestine Day
 * 2026. Keduanya harus diperiksa SEBELUM sesi dibuat, bukan sesudah.
 *
 * Jadi alurnya diperiksa berurutan sendiri, meniru pola login aplikasi
 * sekolah (UserController::customLogin) supaya akun yang sama bisa dipakai di
 * kedua tempat dengan hasil yang sama:
 *
 *   1. cari akun menurut no_hp ATAU no_hp_2
 *   2. cocokkan password
 *   3. periksa is_aktif
 *   4. periksa peran
 *   5. baru buat sesi
 *
 * Pencariannya lewat no_hp dan bukan lewat email karena akun panitia sekolah
 * tidak selalu punya email, sementara no_hp selalu ada. Untuk panitia sekolah,
 * kolom itu berisi NIK — itulah identitas yang mereka hafal dan yang dipakai
 * endpoint lokasi karyawan.
 *
 *--------------------------------------------------------------------------
 * PESAN GALAT SENGAJA TIDAK SPESIFIK
 *--------------------------------------------------------------------------
 * "Akun tidak ditemukan" dan "kata sandi salah" menghasilkan pesan yang SAMA,
 * supaya halaman ini tidak bisa dipakai menebak nomor mana yang terdaftar.
 * Yang boleh berbeda hanya "akun tidak aktif" dan "bukan panitia" — keduanya
 * baru muncul setelah password terbukti benar, jadi tidak membocorkan apa pun
 * kepada orang yang belum berhasil masuk.
 */
class Pld2026PanitiaController extends Controller
{
    /** Pesan untuk kegagalan yang tidak boleh dibedakan satu sama lain. */
    private const GALAT_KREDENSIAL = 'NIK/nomor HP atau kata sandi tidak sesuai.';

    /*
    |--------------------------------------------------------------------------
    | Masuk
    |--------------------------------------------------------------------------
    */

    public function formMasuk()
    {
        // Sudah masuk? Jangan tampilkan formulirnya lagi.
        //
        // Middleware `guest` bawaan Laravel tidak dipakai di sini: ia
        // mengalihkan ke RouteServiceProvider::HOME ('/home') yang tidak ada
        // di proyek ini, sehingga halaman masuk yang dibuka orang yang sudah
        // login justru berakhir error. Pemeriksaannya cukup satu baris ini.
        $panitia = Auth::guard('panitia')->user();

        if ($panitia instanceof Pld2026Panitia && $panitia->bolehMasukPld2026()) {
            return redirect()->route('pld2026.ots.form');
        }

        // Pld2026Tampilan::view() SUDAH mengembalikan objek View — jangan
        // dibungkus view() lagi. Membungkusnya membuat objek View diperlakukan
        // sebagai nama berkas: ia dirender lebih dulu menjadi HTML, lalu HTML
        // itulah yang dicari sebagai berkas view, dan hasilnya 500 dengan pesan
        // yang menyesatkan ("view <!DOCTYPE html>... tidak ditemukan").
        return Pld2026Tampilan::view('panitia.masuk');
    }

    public function masuk(Request $request)
    {
        $data = $request->validate([
            'no_hp' => ['required', 'string', 'max:50'],
            'password' => ['required', 'string'],
        ], [], [
            'no_hp' => 'NIK/nomor HP',
            'password' => 'kata sandi',
        ]);

        $login = trim($data['no_hp']);

        $panitia = Pld2026Panitia::query()
            ->where(fn ($q) => $q->where('no_hp', $login)->orWhere('no_hp_2', $login))
            ->first();

        // Hash::check terhadap password NULL melempar deprecation di PHP 8.1 —
        // sebagian akun sekolah dibuat lewat Google dan kolomnya memang kosong.
        // Pemeriksaan filled() ini menutup jalur itu, sekaligus tetap
        // menghasilkan pesan galat yang sama seperti sandi yang salah.
        if (! $panitia || ! filled($panitia->password) || ! Hash::check($data['password'], $panitia->password)) {
            return $this->gagal($request, self::GALAT_KREDENSIAL);
        }

        // Diperiksa SETELAH password benar, supaya tidak bisa dipakai untuk
        // memetakan akun mana yang ada dan mana yang tidak.
        if (! $panitia->is_aktif) {
            return $this->gagal($request, 'Akun ini tidak aktif. Hubungi Panitia di level Manajemen.');
        }

        if (! $panitia->bolehMasukPld2026()) {
            return $this->gagal(
                $request,
                'Akun ini bukan panitia Palestine Day 2026. Hubungi Panitia di level Manajemen untuk mendapatkan peran ' .
                Pld2026Panitia::AKHIRAN_ROLE . '.'
            );
        }

        // TANPA "remember me": tabel `users` tidak punya kolom remember_token,
        // jadi memintanya akan gagal saat menulis cookie.
        Auth::guard('panitia')->login($panitia);

        // Sesi lama dibuang dan id-nya dibuat ulang. Tanpa ini, penyerang yang
        // sempat menanamkan id sesi sebelum korban masuk akan ikut terbawa
        // masuk setelah korban login (session fixation).
        $request->session()->regenerate();

        // Laravel menyimpan URL yang tadi ditolak middleware di session
        // (`url.intended`), sehingga panitia yang membuka halaman OTS dalam
        // keadaan belum masuk langsung mendarat di sana setelah login —
        // bukan di halaman awal lalu harus mengklik ulang.
        return redirect()->intended(route('pld2026.ots.form'));
    }

    /*
    |--------------------------------------------------------------------------
    | Keluar
    |--------------------------------------------------------------------------
    */

    public function keluar(Request $request)
    {
        Auth::guard('panitia')->logout();

        // Sesi dibuang seluruhnya, bukan hanya penanda login-nya: session
        // id-nya dipakai ulang untuk request berikutnya, dan isi sesi lama
        // (termasuk url.intended) tidak ada gunanya lagi.
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()
            ->route('pld2026.panitia.masuk')
            ->with('sukses', 'Anda telah keluar.');
    }

    /*
    |--------------------------------------------------------------------------
    | Helper
    |--------------------------------------------------------------------------
    */

    /**
     * Kembalikan ke formulir dengan pesan galat, TANPA memantulkan kata sandi.
     *
     * old('no_hp') sengaja diisi ulang supaya panitia tidak perlu mengetik
     * ulang NIK-nya — itu satu-satunya bagian yang tidak sensitif.
     */
    private function gagal(Request $request, string $pesan)
    {
        return back()
            ->withInput($request->only('no_hp'))
            ->withErrors(['no_hp' => $pesan]);
    }
}
