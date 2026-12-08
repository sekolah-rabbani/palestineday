<?php

namespace App\Http\Middleware;

use App\Models\Pld2026Panitia;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Palestine Day 2026 — penjaga panel panitia.
 *
 * Dipasang pada seluruh route yang hanya boleh dibuka panitia, termasuk
 * halaman pendaftaran on-the-spot.
 *
 *--------------------------------------------------------------------------
 * KENAPA BUKAN MIDDLEWARE `auth` BAWAAN
 *--------------------------------------------------------------------------
 * Middleware bawaan Laravel mengarahkan pengunjung yang belum masuk ke route
 * bernama `login`. Route itu tidak terdaftar di proyek ini, jadi memakainya
 * berakhir RouteNotFoundException — halaman error 500, bukan halaman masuk.
 *
 * Selain itu, `auth` hanya memeriksa "sudah masuk atau belum" pada guard
 * default `web`; pemeriksaan peran tetap harus dilakukan di tempat lain.
 * Di sini keduanya digabung: satu middleware, satu guard, satu aturan.
 *
 *--------------------------------------------------------------------------
 * PERAN DIPERIKSA SETIAP REQUEST
 *--------------------------------------------------------------------------
 * Bukan hanya sekali saat login. Konsekuensinya disengaja: kalau peran
 * seseorang dicabut di tengah acara — misalnya karena ternyata bukan panitia
 * yang berhak — aksesnya hilang pada request berikutnya, tanpa menunggu
 * sesinya kedaluwarsa dan tanpa perlu memaksa semua orang masuk ulang.
 *
 * Aturan siapa yang boleh masuk tidak ditulis di sini melainkan di
 * App\Models\Pld2026Panitia::bolehMasukPld2026(), supaya hanya ada SATU
 * tempat yang perlu disunting ketika daftar panitia berubah.
 */
class PastikanPanitia
{
    public function handle(Request $request, Closure $next)
    {
        $panitia = Auth::guard('panitia')->user();

        if (! $panitia instanceof Pld2026Panitia || ! $panitia->bolehMasukPld2026()) {
            // Sesi dibuang, bukan sekadar dialihkan. Tanpa ini, orang yang
            // perannya baru dicabut akan terus terbawa ke halaman masuk dalam
            // keadaan "sudah login", dan halaman itu akan mengirimnya balik
            // ke sini — lingkaran pengalihan yang tidak pernah selesai.
            Auth::guard('panitia')->logout();

            if ($request->hasSession()) {
                $request->session()->regenerateToken();
            }

            return redirect()
                ->route('pld2026.panitia.masuk')
                ->with('galat', 'Silakan masuk dengan akun panitia Palestine Day 2026.');
        }

        return $next($request);
    }
}
