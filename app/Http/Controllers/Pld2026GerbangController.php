<?php

namespace App\Http\Controllers;

use App\Services\Pld2026Gerbang as Gerbang;
use App\Services\Pld2026Tampilan;
use Illuminate\Http\Request;

/*
|--------------------------------------------------------------------------
| Gerbang Palestine Day 2026 — dua pintu masuk
|--------------------------------------------------------------------------
| Controller ini mengurus DUA hal yang mirip tapi berbeda, dan bedanya sengaja
| dipertahankan:
|
|   1. Kata kunci tester  -> membuka DESAIN BARU sebelum waktunya, untuk sesi
|                            peramban yang memasukkannya.
|   2. Sandi desain lama  -> membuka DESAIN LAMA di /pld2026-old, kapan saja.
|
| Keduanya kata sandi, keduanya disimpan di tabel pengaturan yang sama, dan
| keduanya sengaja TIDAK memakai nilai yang sama. Menyamakannya berarti siapa
| pun yang pernah dikirimi kata kunci tester ikut bisa membuka arsip desain
| lama — dan sebaliknya, panitia yang memegang sandi arsip bisa membuka situs
| baru sebelum waktunya.
|
| Seluruh perbandingannya ada di App\Services\Pld2026Gerbang; controller ini
| hanya menyambungkan formulir ke sana dan mengarahkan hasilnya.
*/
class Pld2026GerbangController extends Controller
{
    /**
     * Formulir "Saya Tester" di modal halaman intermezzo.
     *
     * Selalu mengarah kembali ke halaman depan, baik berhasil maupun gagal.
     * Sengaja tidak memakai back(): pengunjung yang membuka halaman depan
     * lewat tautan dari tempat lain akan dilempar balik ke tempat lain itu,
     * dan pesan galatnya jadi tidak pernah terbaca di halaman yang memuat
     * modalnya.
     */
    public function tester(Request $request)
    {
        $kataKunci = (string) $request->input('kata_kunci', '');

        // Percobaan yang gagal tidak boleh mewarisi izin dari percobaan yang
        // berhasil sebelumnya — kalau tidak, sekali masuk selalu masuk.
        Gerbang::lupakanTester();

        if (!Gerbang::bukaLewatTester($kataKunci)) {
            return redirect()->route('pld2026.index')
                ->withErrors(['kata_kunci' => 'Kata kunci tester tidak cocok.']);
        }

        return redirect()->route('pld2026.index');
    }

    /*
    |--------------------------------------------------------------------------
    | Desain lama (/pld2026-old)
    |--------------------------------------------------------------------------
    | Dua aksi pertama di bawah didaftarkan di LUAR jangkauan middleware
    | PastikanSandiDesainLama. Kalau tidak, menjaga halaman masuk dengan
    | middleware yang mengalihkan ke halaman masuk itu sendiri menghasilkan
    | lingkaran pengalihan tanpa ujung.
    */

    /**
     * Halaman masuk desain lama.
     */
    public function formMasukLama()
    {
        return Pld2026Tampilan::view('lama-masuk', [
            // Kalau sandinya kosong, halaman itu terkunci untuk SEMUA orang —
            // dan tanpa penanda ini pengunjung akan mengetik apa pun berulang
            // kali tanpa pernah tahu kenapa selalu ditolak.
            'adaSandi' => Gerbang::sandiLamaAda(),

            // Sudah memegang akses, lalu membuka halaman ini lagi. Formulirnya
            // diganti panel yang menjelaskan keadaannya, karena halaman ini
            // juga satu-satunya tempat akses itu bisa dicabut kembali.
            'sudahMasuk' => Gerbang::lamaTerbuka(),
        ]);
    }

    /**
     * Periksa sandi desain lama.
     */
    public function masukLama(Request $request)
    {
        $sandi = (string) $request->input('sandi', '');

        if (!Gerbang::bukaLewatSandiLama($sandi)) {
            // Dikembalikan ke halaman masuknya sendiri, bukan lewat back():
            // pengunjung yang datang dari /pld2026-old/pendaftaran akan
            // dilempar balik ke sana, lalu langsung dipantulkan lagi ke sini
            // oleh middleware — pesan galatnya lewat begitu saja.
            return redirect()->route('pld2026.lama.masuk')
                ->withErrors(['sandi' => 'Sandi tidak cocok.']);
        }

        // route('pld2026.index') menghasilkan /pld2026-old di pohon ini,
        // karena prefix-nya dipilih dari request yang sedang berjalan.
        return redirect()->route('pld2026.index');
    }

    /**
     * Cabut akses desain lama dari peramban ini.
     */
    public function keluarLama()
    {
        Gerbang::lupakanSandiLama();

        return redirect()->route('pld2026.lama.masuk');
    }
}
