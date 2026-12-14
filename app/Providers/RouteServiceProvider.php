<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Foundation\Support\Providers\RouteServiceProvider as ServiceProvider;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;

class RouteServiceProvider extends ServiceProvider
{
    /**
     * Tujuan pengguna yang sudah masuk, dipakai middleware guest.
     *
     * Nilai bawaan Laravel '/home' tidak pernah ada di aplikasi ini, sehingga
     * membuka /login dalam keadaan sudah masuk berakhir di halaman 404.
     *
     * @var string
     */
    public const HOME = '/account';

    /**
     * Define your route model bindings, pattern filters, and other route configuration.
     */
    public function boot(): void
    {
        RateLimiter::for('api', function (Request $request) {
            return Limit::perMinute(60)->by($request->user()?->id ?: $request->ip());
        });

        /*
         * Percobaan masuk dibatasi per pasangan email dan IP, bukan per IP
         * saja, supaya satu kantor di balik NAT bersama tidak saling
         * mengunci sementara penebakan satu akun tetap tertahan.
         */
        RateLimiter::for('login', function (Request $request) {
            $email = \Illuminate\Support\Str::lower((string) $request->input('email'));

            return [
                Limit::perMinute(5)->by($email.'|'.$request->ip()),
                Limit::perMinute(20)->by($request->ip()),
            ];
        });

        /*
         * Pendaftaran, permintaan tautan reset, dan penyetelan password baru
         * cukup dibatasi per IP: ketiganya tidak punya korban yang bisa
         * dikunci oleh penyerang.
         */
        RateLimiter::for('auth-form', function (Request $request) {
            return Limit::perMinute(6)->by($request->ip());
        });

        $this->routes(function () {
            Route::middleware('api')
                ->prefix('api')
                ->group(base_path('routes/api.php'));

            Route::middleware('web')
                ->group(base_path('routes/web.php'));

            Route::middleware('web')
                ->prefix(config('admin.route_prefix'))
                ->as('admin.')
                ->group(base_path('routes/admin.php'));
        });
    }
}
