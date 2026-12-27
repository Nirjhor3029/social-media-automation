<?php

namespace App\Providers;

use Illuminate\Support\Facades\Http;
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
        // Authenticate calls to the Node WhatsApp engine. The key is only sent to
        // the configured engine host, never to any other URL.
        $baseUrl = rtrim((string) config('services.sma.base_url'), '/');
        $apiKey = (string) config('services.sma.api_key');

        if ($baseUrl !== '' && $apiKey !== '') {
            Http::globalRequestMiddleware(function ($request) use ($baseUrl, $apiKey) {
                if (str_starts_with((string) $request->getUri(), $baseUrl . '/')) {
                    return $request->withHeader('X-API-Key', $apiKey);
                }

                return $request;
            });
        }
    }
}
