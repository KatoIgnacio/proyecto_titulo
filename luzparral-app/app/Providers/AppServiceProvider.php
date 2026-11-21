<?php

namespace App\Providers;

use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\Vite;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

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
        $applicationUrl = rtrim((string) config('app.url'), '/');
        $applicationPath = parse_url($applicationUrl, PHP_URL_PATH);

        if (is_string($applicationPath) && trim($applicationPath, '/') !== '') {
            URL::forceRootUrl($applicationUrl);

            if (parse_url($applicationUrl, PHP_URL_SCHEME) === 'https') {
                URL::forceScheme('https');
            }
        }

        Password::defaults(fn (): Password => Password::min(12)
            ->mixedCase()
            ->numbers()
            ->symbols());

        Vite::prefetch(concurrency: 3);
    }
}
