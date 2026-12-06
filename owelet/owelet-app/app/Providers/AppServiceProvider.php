<?php

namespace App\Providers;

use App\Models\Setting;
use App\Services\InterestCalculator;
use App\Services\Sms\LoadService;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        require_once app_path('Support/helpers.php');

        $this->app->singleton(InterestCalculator::class);
    }

    public function boot(): void
    {
        Schema::defaultStringLength(191);

        // Live server on HTTPS: make every generated link and form action https too.
        if (str_starts_with((string) config('app.url'), 'https://')) {
            URL::forceScheme('https');
        }

    }
}
