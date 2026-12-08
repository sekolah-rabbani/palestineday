<?php

namespace App\Http;

use Illuminate\Foundation\Http\Kernel as HttpKernel;

class Kernel extends HttpKernel
{
    /**
     * The application's global HTTP middleware stack.
     *
     * These middleware are run during every request to your application.
     *
     * @var array<int, class-string|string>
     */
    protected $middleware = [
        // \App\Http\Middleware\TrustHosts::class,
        \App\Http\Middleware\TrustProxies::class,
        \Fruitcake\Cors\HandleCors::class,
        \App\Http\Middleware\PreventRequestsDuringMaintenance::class,
        \Illuminate\Foundation\Http\Middleware\ValidatePostSize::class,
        \App\Http\Middleware\TrimStrings::class,
        \App\Http\Middleware\Cors::class,
        \Illuminate\Foundation\Http\Middleware\ConvertEmptyStringsToNull::class,
    ];

    /**
     * The application's route middleware groups.
     *
     * @var array<string, array<int, class-string|string>>
     */
    protected $middlewareGroups = [
        'web' => [
            \App\Http\Middleware\EncryptCookies::class,
            \Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse::class,
            \Illuminate\Session\Middleware\StartSession::class,
            // \Illuminate\Session\Middleware\AuthenticateSession::class,
            \Illuminate\View\Middleware\ShareErrorsFromSession::class,
            \App\Http\Middleware\VerifyCsrfToken::class,
            \Illuminate\Routing\Middleware\SubstituteBindings::class,
        ],

        'api' => [
            // \Laravel\Sanctum\Http\Middleware\EnsureFrontendRequestsAreStateful::class,
            'throttle:api',
            \Illuminate\Routing\Middleware\SubstituteBindings::class,
        ],
    ];

    /**
     * The application's route middleware.
     *
     * These middleware may be assigned to groups or used individually.
     *
     * @var array<string, class-string|string>
     */
    protected $routeMiddleware = [
        'auth' => \App\Http\Middleware\Authenticate::class,
        'auth.basic' => \Illuminate\Auth\Middleware\AuthenticateWithBasicAuth::class,
        'cache.headers' => \Illuminate\Http\Middleware\SetCacheHeaders::class,
        'can' => \Illuminate\Auth\Middleware\Authorize::class,
        'guest' => \App\Http\Middleware\RedirectIfAuthenticated::class,
        'password.confirm' => \Illuminate\Auth\Middleware\RequirePassword::class,
        'signed' => \Illuminate\Routing\Middleware\ValidateSignature::class,
        'throttle' => \Illuminate\Routing\Middleware\ThrottleRequests::class,
        'verified' => \Illuminate\Auth\Middleware\EnsureEmailIsVerified::class,
        'cors' => \Illuminate\Http\Middleware\Cors::class,
        'pld2026.token' => \App\Http\Middleware\Pld2026ApiToken::class,

        /*
        | Panel panitia Palestine Day 2026 (pendaftaran on-the-spot).
        |
        | Terpisah dari alias `auth` di atas. Middleware bawaan Laravel itu
        | mengarahkan pengunjung ke route bernama `login` yang TIDAK ADA di
        | proyek ini, sehingga memakainya akan berakhir RouteNotFoundException
        | alih-alih halaman masuk.
        */
        'pld2026.panitia' => \App\Http\Middleware\PastikanPanitia::class,

        /*
        | Gerbang waktu desain baru (1 Oktober 2026, 13.01 WIB).
        |
        | Dipasang pada seluruh grup route 2026, dan melewatkan pohon desain
        | lama begitu saja — penjaganya sandi, bukan waktu. Rinciannya di
        | App\Http\Middleware\PastikanGerbangTerbuka.
        */
        'pld2026.gerbang' => \App\Http\Middleware\PastikanGerbangTerbuka::class,

        /*
        | Penjaga halaman desain lama (/pld2026-old).
        |
        | HANYA untuk pohon desain lama. Memasangnya pada grup route 2026
        | secara keseluruhan akan mengunci halaman depan desain baru di balik
        | sandi desain lama — middleware-nya menolak bekerja di pohon baru
        | supaya salah pasang berakhir tidak berpengaruh, bukan mematikan situs.
        */
        'pld2026.sandi-lama' => \App\Http\Middleware\PastikanSandiDesainLama::class,
    ];
}
