<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     *
     * @return void
     */
    public function register()
    {
        //
    }

    /**
     * Bootstrap any application services.
     *
     * @return void
     */
    public function boot()
    {
        // Isi FAQ Palestine Day 2026 dibawa oleh modal milik layout, jadi
        // partial-nya dirender di setiap halaman modul 2026 — termasuk halaman
        // yang controller-nya tidak menyiapkan data kota/biaya/tanggal.
        //
        // Salinan -baru didaftarkan terpisah, bukan lewat wildcard: daftar
        // eksplisit lebih mudah ditelusuri, dan kalau salah satu nama hilang
        // kegagalannya kelihatan (Undefined variable), bukan diam-diam.
        view()->composer(
            ['pld2026._faq', 'pld2026._faq-baru'],
            \App\Http\View\Composers\Pld2026FaqComposer::class
        );
    }
}
