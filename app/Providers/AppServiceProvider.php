<?php

namespace App\Providers;

use Illuminate\Auth\Middleware\RedirectIfAuthenticated;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Mengarahkan redirect pengguna yang sudah terautentikasi ke dashboard masing-masing
        RedirectIfAuthenticated::redirectUsing(function ($request) {
            if (Auth::guard('peserta')->check()) {
                return route('peserta.dashboard');
            }

            if (Auth::guard('web')->check()) {
                return route('admin.dashboard');
            }

            return route('admin.dashboard');
        });
    }
}
