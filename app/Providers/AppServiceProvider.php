<?php

namespace App\Providers;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\URL;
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
        // استضافات مشتركة بحد مفتاح 1000 بايت: 191×4 = 764 بايت لكل فهرس نصي
        Schema::defaultStringLength(191);
        if (str_starts_with((string) config('app.url'), 'https://')) {
            URL::forceScheme('https');
        }
        // التخزين بتوقيت UTC والعرض الافتراضي Asia/Riyadh في الواجهة والتقارير
        Carbon::setLocale('ar');
    }
}
