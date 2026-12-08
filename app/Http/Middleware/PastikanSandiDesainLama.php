<?php

namespace App\Http\Middleware;

use App\Services\Pld2026Gerbang as Gerbang;
use App\Services\Pld2026Tampilan;
use Closure;

/*
|--------------------------------------------------------------------------
| Penjaga halaman desain lama Palestine Day 2026
|--------------------------------------------------------------------------
| Desain 2026 sebelum perombakan tetap hidup di /pld2026-old — bukan sebagai
| halaman yatim, melainkan sebagai arsip yang bisa dibuka panitia kapan saja
| untuk membandingkan kalau ada keluhan soal tampilan baru.
|
| Karena itu halaman itu TIDAK ikut gerbang tanggal. Penjaganya sandi, dan
| sandi itu berbeda dari kata kunci tester: kata kunci tester membuka desain
| BARU, sandi ini membuka desain LAMA.
|
| ---------------------------------------------------------------------------
| KENAPA TIDAK IKUT GERBANG TANGGAL
| ---------------------------------------------------------------------------
| Menutupnya sampai 1 Oktober akan membuat satu-satunya salinan desain lama
| tidak bisa diperiksa justru pada masa paling rawan — beberapa hari sebelum
| dan sesudah peralihan, saat keluhan pertama soal tampilan baru mulai masuk.
|
| ---------------------------------------------------------------------------
| YANG TIDAK DIJAGA MIDDLEWARE INI
| ---------------------------------------------------------------------------
| Halaman masuknya sendiri (/pld2026-old/masuk) dan tombol keluarnya sengaja
| didaftarkan di luar jangkauannya. Menjaga halaman masuk dengan middleware
| yang mengalihkan ke halaman masuk itu sendiri akan menghasilkan lingkaran
| pengalihan tanpa ujung.
*/
class PastikanSandiDesainLama
{
    /**
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure  $next
     * @return mixed
     */
    public function handle($request, Closure $next)
    {
        /*
         * Middleware ini HANYA boleh bekerja di pohon desain lama.
         *
         * Penjagaan ini terlihat mubazir karena pemasangannya di routes/web.php
         * sudah dibatasi pada pohon itu. Ia tetap ada karena godaan yang salah
         * itu besar: grup route-nya satu dan sama untuk kedua pohon, jadi
         * menempelkan middleware ini ke grup — bukan ke pohon lama saja — akan
         * mengunci DESAIN BARU di balik sandi desain lama, dan kejadiannya
         * tidak akan kentara sampai ada yang mencoba membuka halaman depan.
         *
         * Salah pasang karena itu berakhir sebagai "tidak berpengaruh", bukan
         * sebagai situs yang mati. Kehilangan satu gerbang jauh lebih murah
         * daripada kehilangan seluruh halaman depan.
         */
        if (!Pld2026Tampilan::lama()) {
            return $next($request);
        }

        if (Gerbang::lamaTerbuka()) {
            return $next($request);
        }

        return redirect()->route('pld2026.lama.masuk');
    }
}
