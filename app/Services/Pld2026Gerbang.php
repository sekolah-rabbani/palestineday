<?php

namespace App\Services;

use Illuminate\Support\Carbon;

/*
|--------------------------------------------------------------------------
| Gerbang pembukaan desain baru Palestine Day 2026
|--------------------------------------------------------------------------
| Satu-satunya tempat yang tahu KAPAN desain baru boleh dilihat, dan SIAPA
| yang boleh melihatnya lebih awal. Dipakai oleh middleware Pld2026Gerbang,
| oleh controller gerbang, dan oleh view intermezzo untuk menggambar
| hitungan mundurnya.
|
| ---------------------------------------------------------------------------
| TIGA PENGUNCI, DAN BEDANYA
| ---------------------------------------------------------------------------
|   1. Waktu   — gerbang_buka. Begitu jam server melewatinya, SEMUA orang
|                boleh masuk. Ini yang membuka situs untuk umum.
|
|   2. Tester  — kata_kunci_tester. Jalan pintas per-peramban: yang mengetik
|                kata kuncinya di modal intermezzo langsung masuk, tanpa
|                menunggu jam. Hanya berlaku selama SESI peramban itu.
|
|   3. Arsip   — sandi_desain_lama. Bukan gerbang desain baru, melainkan
|                penjaga /pld2026-old. Tidak ikut waktu sama sekali.
|
| ---------------------------------------------------------------------------
| SEMUANYA GAGAL KE ARAH TERTUTUP
| ---------------------------------------------------------------------------
|   - Judul pengaturan yang KOSONG tidak pernah dianggap cocok. Kata kunci
|     kosong berarti tombol "Saya Tester" mati, bukan berarti semua orang
|     boleh masuk.
|   - gerbang_buka yang kosong berarti gerbang tidak pernah terbuka. Untuk
|     membuka lebih awal, ISI dengan waktu yang sudah lewat.
|
| Ini bukan kehati-hatian berlebihan: satu baris pengaturan yang terhapus
| tidak boleh berakibat desain baru terbuka sebelum waktunya.
|
| ---------------------------------------------------------------------------
| KENAPA SESSION, BUKAN COOKIE SENDIRI
| ---------------------------------------------------------------------------
| Penanda tester disimpan di sesi Laravel, bukan di cookie buatan sendiri.
| Alasannya bukan kerapian: cookie buatan sendiri berarti satu lagi nilai
| yang ditandatangani dan diverifikasi dengan tangan, dan di situlah kesalahan
| biasanya bersembunyi. Sesi sudah menangani penandatanganan, masa berlaku,
| dan pembersihan.
|
| Akibatnya sesuai keputusan panitia: "sesi saja". Menutup peramban berarti
| kata kuncinya harus diketik ulang.
|
| ---------------------------------------------------------------------------
| KENAPA hash_equals
| ---------------------------------------------------------------------------
| Perbandingan biasa (==) berhenti pada karakter pertama yang berbeda, jadi
| lamanya pembandingan membocorkan berapa huruf awal yang sudah benar. Untuk
| kata kunci seperti ini bocornya tidak praktis, tetapi hash_equals tidak
| lebih rumit daripada == dan menghapus pertanyaannya sama sekali.
*/
class Pld2026Gerbang
{
    /**
     * Kunci sesi: peramban ini sudah memasukkan kata kunci tester yang benar.
     *
     * Diberi awalan pld2026. supaya tidak bertabrakan dengan sesi modul 2025
     * atau sesi login panitia yang memakai sesi yang sama.
     */
    public const SESI_TESTER = 'pld2026.gerbang.tester';

    /**
     * Kunci sesi: peramban ini sudah memasukkan sandi desain lama yang benar.
     */
    public const SESI_LAMA = 'pld2026.gerbang.sandi_lama';

    /**
     * Waktu desain baru terbuka untuk umum, atau null kalau tidak ada.
     *
     * null berarti gerbang TIDAK PERNAH terbuka dengan sendirinya — bukan
     * berarti "tanpa batas". Panitia yang mengosongkan kolomnya akan mendapati
     * situs tetap tertutup, dan itu memang yang diinginkan.
     *
     * Zona waktunya mengikuti config/app.php (Asia/Jakarta), jadi nilai
     * '2026-10-01 13:01' di database berarti 13:01 WIB — bukan UTC.
     *
     * @return \Illuminate\Support\Carbon|null
     */
    public static function bukaPada()
    {
        $nilai = trim((string) Pld2026Pengaturan::ambil('gerbang_buka', ''));

        if ($nilai === '') {
            return null;
        }

        try {
            return Carbon::parse($nilai);
        } catch (\Throwable $e) {
            // Nilai yang tidak bisa dibaca sebagai tanggal diperlakukan sama
            // seperti kosong: gerbang tertutup. Melemparkan exception di sini
            // akan membuat SELURUH situs gagal tampil hanya karena satu baris
            // pengaturan salah ketik, dan itu jauh lebih buruk daripada situs
            // yang tertutup.
            return null;
        }
    }

    /**
     * Apakah jam server sudah melewati waktu pembukaan?
     *
     * Memakai now() dari PHP, bukan jam peramban pengunjung. Itu memang
     * tujuannya: memundurkan jam komputer tidak boleh menembus gerbang ini.
     */
    public static function terbuka(): bool
    {
        $buka = self::bukaPada();

        return $buka !== null && Carbon::now()->greaterThanOrEqualTo($buka);
    }

    /**
     * Apakah pengunjung ini boleh melihat desain baru sekarang?
     *
     * Dua jalan: waktunya sudah tiba, atau dia sudah mengetik kata kunci
     * tester di peramban ini.
     */
    public static function bolehMasuk(): bool
    {
        return self::terbuka() || self::testerAktif();
    }

    /*
    |--------------------------------------------------------------------------
    | Kata kunci tester
    |--------------------------------------------------------------------------
    */

    /**
     * Apakah peramban ini sudah melewati gerbang lewat kata kunci tester.
     */
    public static function testerAktif(): bool
    {
        return session(self::SESI_TESTER) === true;
    }

    /**
     * Apakah tombol "Saya Tester" perlu ditampilkan sama sekali.
     *
     * Tidak perlu kalau kata kuncinya kosong (tidak ada yang bisa diketik) atau
     * kalau gerbangnya sudah terbuka (tidak ada yang perlu ditembus).
     */
    public static function testerAda(): bool
    {
        return self::kataKunciTersimpan() !== '';
    }

    /**
     * Periksa kata kunci dari formulir, dan tandai sesinya kalau benar.
     *
     * @return bool  true kalau kata kuncinya diterima
     */
    public static function bukaLewatTester($kataKunci): bool
    {
        $tersimpan = self::kataKunciTersimpan();

        // Kata kunci kosong berarti fitur ini mati — BUKAN berarti semua
        // masukan diterima. Baris ini yang mencegah pengaturan yang terhapus
        // berubah jadi pintu terbuka.
        if ($tersimpan === '') {
            return false;
        }

        if (!hash_equals(trim($tersimpan), trim((string) $kataKunci))) {
            return false;
        }

        session([self::SESI_TESTER => true]);

        return true;
    }

    /**
     * Buang penanda tester dari sesi ini.
     *
     * Dipakai sebelum mencoba kata kunci baru, supaya percobaan yang gagal
     * tidak mewarisi izin dari percobaan yang berhasil sebelumnya.
     */
    public static function lupakanTester(): void
    {
        session()->forget(self::SESI_TESTER);
    }

    /*
    |--------------------------------------------------------------------------
    | Sandi halaman desain lama
    |--------------------------------------------------------------------------
    */

    /**
     * Apakah peramban ini sudah memasukkan sandi desain lama dengan benar.
     */
    public static function lamaTerbuka(): bool
    {
        return session(self::SESI_LAMA) === true;
    }

    /**
     * Apakah halaman desain lama bisa dimasuki sama sekali.
     *
     * Kalau sandinya kosong, halaman itu terkunci untuk semua orang — termasuk
     * panitia. Halaman yang tidak bisa dibuka lebih membingungkan daripada
     * halaman yang hilang, jadi keadaan ini perlu bisa dikenali pemanggilnya.
     */
    public static function sandiLamaAda(): bool
    {
        return self::sandiTersimpan() !== '';
    }

    /**
     * Periksa sandi desain lama, dan tandai sesinya kalau benar.
     *
     * Sengaja TIDAK menandai apa pun saat gagal, dan sengaja juga TIDAK
     * membersihkan penanda lama: yang gagal mengetik ulang tidak kehilangan
     * akses yang sudah dia dapatkan.
     */
    public static function bukaLewatSandiLama($sandi): bool
    {
        $tersimpan = self::sandiTersimpan();

        if ($tersimpan === '') {
            return false;
        }

        if (!hash_equals(trim($tersimpan), trim((string) $sandi))) {
            return false;
        }

        session([self::SESI_LAMA => true]);

        return true;
    }

    /**
     * Cabut akses ke halaman desain lama dari peramban ini.
     */
    public static function lupakanSandiLama(): void
    {
        session()->forget(self::SESI_LAMA);
    }

    /*
    |--------------------------------------------------------------------------
    | Pembacaan nilai tersimpan
    |--------------------------------------------------------------------------
    */

    /**
     * Kata kunci tester apa adanya, atau string kosong kalau tidak ada.
     *
     * Tidak di-trim di sini: pemanggil yang membandingkan yang men-trim kedua
     * sisi, supaya spasi tak sengaja di ujung nilai tetap dimaafkan.
     */
    private static function kataKunciTersimpan(): string
    {
        return (string) Pld2026Pengaturan::ambil('kata_kunci_tester', '');
    }

    private static function sandiTersimpan(): string
    {
        return (string) Pld2026Pengaturan::ambil('sandi_desain_lama', '');
    }
}
