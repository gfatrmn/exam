<?php

namespace App\Providers;

use Illuminate\Auth\Middleware\RedirectIfAuthenticated;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Vite;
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
        // Jika diakses melalui tunneling/eksternal, gunakan compiled build asset agar CSS/JS tetap tampil rapi
        if (! in_array(request()->getHost(), ['localhost', '127.0.0.1', '::1']) && ! str_ends_with(request()->getHost(), '.test')) {
            Vite::useHotFile(storage_path('non-existent.hot'));
        }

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
