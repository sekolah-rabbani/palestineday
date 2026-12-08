<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Authentication Defaults
    |--------------------------------------------------------------------------
    |
    | This option controls the default authentication "guard" and password
    | reset options for your application. You may change these defaults
    | as required, but they're a perfect start for most applications.
    |
    */

    'defaults' => [
        'guard' => 'web',
        'passwords' => 'users',
    ],

    /*
    |--------------------------------------------------------------------------
    | Authentication Guards
    |--------------------------------------------------------------------------
    |
    | Next, you may define every authentication guard for your application.
    | Of course, a great default configuration has been defined for you
    | here which uses session storage and the Eloquent user provider.
    |
    | All authentication drivers have a user provider. This defines how the
    | users are actually retrieved out of your database or other storage
    | mechanisms used by this application to persist your user's data.
    |
    | Supported: "session"
    |
    */

    'guards' => [
        'web' => [
            'driver' => 'session',
            'provider' => 'users',
        ],

        /*
        | Panel panitia Palestine Day 2026 (halaman pendaftaran on-the-spot).
        |
        | Guard KEDUA, berdampingan dengan `web` — bukan penggantinya. Guard
        | `web` beserta App\Models\User dan seluruh route yang bergantung
        | padanya tidak disentuh sama sekali, sehingga sesi panitia 2026 dan
        | sesi aplikasi sekolah bisa hidup bersamaan tanpa saling mengusik.
        |
        | Yang membedakan hanya provider-nya: `pld2026_panitia` menunjuk ke
        | App\Models\Pld2026Panitia, yang membawa $connection = 'mysql_secondary'
        | dan karenanya membaca tabel `users` di database sekolah. Provider
        | `eloquent` menghormati $connection milik modelnya, jadi tidak ada
        | yang perlu diatur soal koneksi di berkas ini.
        */
        'panitia' => [
            'driver' => 'session',
            'provider' => 'pld2026_panitia',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | User Providers
    |--------------------------------------------------------------------------
    |
    | All authentication drivers have a user provider. This defines how the
    | users are actually retrieved out of your database or other storage
    | mechanisms used by this application to persist your user's data.
    |
    | If you have multiple user tables or models you may configure multiple
    | sources which represent each model / table. These sources may then
    | be assigned to any extra authentication guards you have defined.
    |
    | Supported: "database", "eloquent"
    |
    */

    'providers' => [
        'users' => [
            'driver' => 'eloquent',
            'model' => App\Models\User::class,
        ],

        /*
        | Panitia Palestine Day 2026 — tabel `users` yang SAMA dengan provider
        | di atas, tetapi dibaca lewat model yang berbeda dan dari koneksi yang
        | berbeda (sekolah_db).
        |
        | Model itu sengaja tidak bisa menulis apa pun ke tabelnya; lihat
        | catatan panjang di App\Models\Pld2026Panitia.
        */
        'pld2026_panitia' => [
            'driver' => 'eloquent',
            'model' => App\Models\Pld2026Panitia::class,
        ],

        // 'users' => [
        //     'driver' => 'database',
        //     'table' => 'users',
        // ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Resetting Passwords
    |--------------------------------------------------------------------------
    |
    | You may specify multiple password reset configurations if you have more
    | than one user table or model in the application and you want to have
    | separate password reset settings based on the specific user types.
    |
    | The expire time is the number of minutes that each reset token will be
    | considered valid. This security feature keeps tokens short-lived so
    | they have less time to be guessed. You may change this as needed.
    |
    */

    'passwords' => [
        'users' => [
            'provider' => 'users',
            'table' => 'password_resets',
            'expire' => 60,
            'throttle' => 60,
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Password Confirmation Timeout
    |--------------------------------------------------------------------------
    |
    | Here you may define the amount of seconds before a password confirmation
    | times out and the user is prompted to re-enter their password via the
    | confirmation screen. By default, the timeout lasts for three hours.
    |
    */

    'password_timeout' => 10800,

];
