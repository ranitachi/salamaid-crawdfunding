<?php

namespace App\Providers;

use App\Services\AppSettingsService;
use App\Services\PublicViewerService;
use Illuminate\Support\Facades\View;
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
        View::composer(['admin.layouts.app', 'admin.auth.login'], function ($view): void {
            $view->with('brand', app(AppSettingsService::class)->all());
        });

        // Shell publik dan beranda sama-sama butuh konteks pengunjung; section
        // dirender sebelum layout, jadi keduanya didaftarkan di sini.
        View::composer(['public.layouts.app', 'public.sections.home'], function ($view): void {
            $view->with('viewer', app(PublicViewerService::class)->context(auth()->user()));
        });
    }
}
