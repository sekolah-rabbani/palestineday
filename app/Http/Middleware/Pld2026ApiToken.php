<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/**
 * Penjaga endpoint API Palestine Day 2026.
 *
 * Dipakai dua tempat, dengan token masing-masing:
 *
 *   pld2026.token:pld2026.api.test       — panel uji email
 *   pld2026.token:pld2026.api.verifikasi — API verifikasi pembayaran
 *
 * Tokennya SENGAJA dipisah, bukan satu untuk keduanya. Panel uji adalah alat
 * pengembangan yang sebaiknya dimatikan begitu pekerjaan selesai, sedangkan
 * API verifikasi justru harus hidup — satu token bersama berarti mematikan
 * salah satunya ikut mematikan yang lain.
 *
 * DUA KEPUTUSAN YANG SENGAJA DIAMBIL DI SINI:
 *
 * 1. TOKEN DIAMBIL DARI .env, bukan ditulis di kode. Berkas ini ikut
 *    ter-commit; .env tidak.
 *
 * 2. KALAU TOKEN BELUM DIISI, SEMUA PERMINTAAN DITOLAK — bukan dibiarkan
 *    lewat. Ini yang paling penting: pemeriksaan yang wajar ("cocokkan token
 *    permintaan dengan token .env") akan MELOLOSKAN SEMUA ORANG begitu
 *    keduanya sama-sama kosong. Gagal-terbuka seperti itu justru terjadi
 *    persis di saat yang paling berbahaya — ketika .env belum diisi. Di
 *    endpoint verifikasi akibatnya lebih besar lagi: siapa pun bisa
 *    menandai pendaftaran orang lain sebagai sudah dibayar.
 */
class Pld2026ApiToken
{
    /** Nama header selain Authorization. */
    private const HEADER = 'X-Pld2026-Token';

    /**
     * @param  string  $kunci  Kunci config yang menyimpan tokennya, mis.
     *                         'pld2026.api.verifikasi.token'.
     */
    public function handle(Request $request, Closure $next, string $kunci)
    {
        $benar = trim((string) config($kunci));

        if ($benar === '') {
            return response()->json([
                'message' => 'Endpoint ini belum diaktifkan: token di config ' . $kunci
                    . ' masih kosong. Isi variabel .env yang sepadan.',
            ], 403);
        }

        $dikirim = $this->tokenDari($request);

        // hash_equals, bukan ===: perbandingan biasa berhenti di karakter
        // pertama yang berbeda, dan selisih waktunya bisa dipakai menebak
        // token karakter demi karakter.
        if ($dikirim === '' || !hash_equals($benar, $dikirim)) {
            return response()->json([
                'message' => 'Token tidak cocok. Sertakan ?token=… atau header ' . self::HEADER . '.',
            ], 403);
        }

        return $next($request);
    }

    private function tokenDari(Request $request): string
    {
        $dariQuery = (string) $request->query('token', '');

        if ($dariQuery !== '') {
            return $dariQuery;
        }

        $dariHeader = (string) $request->header(self::HEADER, '');

        if ($dariHeader !== '') {
            return $dariHeader;
        }

        // "Authorization: Bearer <token>"
        $otorisasi = (string) $request->header('Authorization', '');

        if (stripos($otorisasi, 'Bearer ') === 0) {
            return trim(substr($otorisasi, 7));
        }

        return '';
    }
}
