<?php

namespace App\Providers;

use Barryvdh\LaravelIdeHelper\IdeHelperServiceProvider;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // $this->app->register(Spatie\Permission\PermissionServiceProvider::class);
        // $this->app->register(Maatwebsite\Excel\ExcelServiceProvider::class);
        // $this->app->register(Barryvdh\DomPDF\ServiceProvider::class);
        // $this->app->register(Barryvdh\Snappy\ServiceProvider::class);

        if ($this->app->environment('local')) {
            $this->app->register(IdeHelperServiceProvider::class);
        }

    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        if ($this->app->environment('production')) {
            URL::forceScheme('https');
        }
    }
}
