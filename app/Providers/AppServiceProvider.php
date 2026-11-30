<?php

namespace App\Providers;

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
        if (! app()->runningInConsole()) {
            $request = request();
            $proto = strtolower((string) $request->header('x-forwarded-proto'));
            $cfVisitor = (string) $request->header('cf-visitor');
            $appUrl = (string) config('app.url');
            $appHost = parse_url($appUrl, PHP_URL_HOST);

            if (
                $request->isSecure()
                || $proto === 'https'
                || str_contains($cfVisitor, '"https"')
                || (str_starts_with($appUrl, 'https://') && $appHost && $request->getHost() === $appHost)
            ) {
                URL::forceScheme('https');
            }
        }
    }
}
