<?php

namespace App\Providers;

use App\Services\Bkash\BkashClient;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(BkashClient::class, fn () => new BkashClient(config('bkash')));
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // bKash requires HTTPS; never generate http:// links (callback URL, signed links) in production.
        if ($this->app->isProduction()) {
            URL::forceScheme('https');
        }

        // Uploaded photos are served from the address the visitor is actually using.
        // If APP_URL says "localhost" but the admin opens "127.0.0.1" (or www vs no-www),
        // the browser blocks the photo as cross-site and the admin upload box spins forever.
        if (! $this->app->runningInConsole()) {
            config(['filesystems.disks.public.url' => url('storage')]);
        }
    }
}
