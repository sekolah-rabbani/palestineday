<?php

namespace App\Http\Middleware;

use App\Services\Pld2026Gerbang as Gerbang;
use App\Services\Pld2026Tampilan;
use Closure;

/*
|--------------------------------------------------------------------------
| Gerbang waktu desain baru Palestine Day 2026
|--------------------------------------------------------------------------
| Dipasang pada seluruh grup route 2026. Selama gerbangnya belum terbuka,
| halaman yang dilewatinya tidak dirender — pengunjung mendapat halaman
| "belum dibuka" berisi hitungan mundur.
|
| ---------------------------------------------------------------------------
| KENAPA DI MIDDLEWARE, BUKAN DI routes/web.php
| ---------------------------------------------------------------------------
| Tergoda untuk memutuskan ini saat berkas route dimuat, karena prefix pun
| sudah dipilih di sana. Tidak bisa: penanda tester hidup di SESI, sedangkan
| berkas route dimuat jauh sebelum middleware sesi berjalan. Yang bisa
| diputuskan di sana hanya prefix URL-nya, bukan siapa yang boleh masuk.
|
| ---------------------------------------------------------------------------
| KENAPA DESAIN LAMA DILEWATKAN BEGITU SAJA
| ---------------------------------------------------------------------------
| Grup ini melayani DUA pohon sekaligus — desain baru di root dan desain lama
| di /pld2026-old — karena keduanya memakai nama route yang sama dan hanya
| prefix URL-nya yang berbeda. Middleware ini dipasang pada grup itu, jadi ia
| ikut berjalan untuk permintaan ke desain lama.
|
| Desain lama tidak boleh terkena gerbang tanggal: ia memang dibuka kapan saja
| oleh panitia, dan penjaganya adalah sandi, bukan waktu. Karena itu baris
| pertama di bawah melewatkannya tanpa syarat. Penjagaan sandinya sendiri
| dilakukan middleware PastikanSandiDesainLama.
|
| ---------------------------------------------------------------------------
| KENAPA HANYA MEMERIKSA, BUKAN MENGALIHKAN
| ---------------------------------------------------------------------------
| Halaman "belum dibuka" dikembalikan langsung (bukan lewat redirect) supaya
| alamat yang diketik pengunjung tetap yang terlihat di bilah alamat. Kalau
| dialihkan ke halaman lain, pengunjung yang mengetik /pendaftaran akan melihat
| alamatnya berubah, dan itu terbaca seolah pendaftarannya sudah pindah.
*/
class PastikanGerbangTerbuka
{
    /**
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure  $next
     * @return mixed
     */
    public function handle($request, Closure $next)
    {
        // Desain lama: penjaganya sandi, bukan waktu.
        if (Pld2026Tampilan::lama()) {
            return $next($request);
        }

        if (Gerbang::bolehMasuk()) {
            return $next($request);
        }

        /*
         * Berkas view-nya dipilih lewat Pld2026Tampilan::view(), bukan ditulis
         * 'pld2026.belum-dibuka-baru' di sini. Kelas itu satu-satunya tempat
         * yang tahu soal dua pohon view yang ada; menulis namanya langsung di
         * sini berarti aturan penamaannya hidup di dua tempat, dan cepat atau
         * lambat keduanya menyimpang.
         *
         * Status 200, bukan 503 atau 404.
         *
         * 503 akan terbaca sebagai gangguan server — pemantau uptime ikut
         * berbunyi, dan di belakang Cloudflare ia bisa diganti halaman galat
         * milik Cloudflare sendiri. 404 akan menyamarkan bahwa desain barunya
         * memang sudah siap. Halaman ini adalah halaman biasa yang sengaja
         * ditampilkan, jadi statusnya juga biasa.
         *
         * Supaya tidak terindeks mesin pencari, view-nya memasang noindex.
         */
        return response()->view(Pld2026Tampilan::namaView('belum-dibuka'), [
            'bukaPada' => Gerbang::bukaPada(),
        ], 200);
    }
}
