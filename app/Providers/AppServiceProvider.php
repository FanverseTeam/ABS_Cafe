<?php

namespace App\Providers;

use App\Auth\CafeUserProvider;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

/**
 * Service provider utama untuk pendaftaran layanan dan konfigurasi awal aplikasi.
 */
class AppServiceProvider extends ServiceProvider
{
    /**
     * Mendaftarkan layanan aplikasi ke dalam service container.
     */
    public function register(): void
    {
        //
    }

    /**
     * Melakukan konfigurasi dan inisialisasi layanan saat proses bootstrapping aplikasi.
     */
    public function boot(): void
    {
        // Gunakan tampilan paginasi kustom bertema kafe
        Paginator::defaultView('vendor.pagination.cafe');

        // Paksa skema HTTPS saat aplikasi berjalan di balik reverse proxy atau tunnel
        if (request()->header('X-Forwarded-Proto') === 'https' || request()->isSecure() || str_contains((string) request()->header('Host'), 'trycloudflare.com') || str_contains((string) request()->header('Host'), 'ngrok')) {
            URL::forceScheme('https');
        }

        // Daftarkan provider autentikasi Eloquent kustom untuk memfilter akun nonaktif
        Auth::provider('eloquent', function ($app, array $config) {
            return new CafeUserProvider($app['hash'], $config['model']);
        });
    }
}
