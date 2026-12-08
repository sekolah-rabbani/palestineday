<?php

namespace App\Http\Middleware;

use Illuminate\Auth\Middleware\Authenticate as Middleware;

class Authenticate extends Middleware
{
    /**
     * Get the path the user should be redirected to when they are not authenticated.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return string|null
     */
    protected function redirectTo($request)
    {
        if (! $request->expectsJson()) {
            // Proyek ini tidak punya route bernama `login`; memanggilnya
            // melempar RouteNotFoundException, sehingga halaman yang seharusnya
            // mengalihkan pengunjung berakhir error 500. Yang ada adalah
            // halaman masuk panitia, jadi ke sanalah pengalihannya.
            return route('pld2026.panitia.masuk');
        }
    }
}
