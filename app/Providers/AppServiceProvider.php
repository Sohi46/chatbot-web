<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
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
        \Illuminate\Pagination\Paginator::useBootstrapFive();

        // XAMPP subdirectory: pastikan url()/asset() pakai APP_URL, bukan root host saja
        $root = rtrim((string) config('app.url'), '/');
        if ($root !== '') {
            URL::forceRootUrl($root);
        }

        $this->configureRateLimiting();
    }

    /**
     * Rate limiter: login brute-force protection & chat API throttle.
     */
    private function configureRateLimiting(): void
    {
        // Login: maks 5 percobaan per menit, per kombinasi IP + username
        RateLimiter::for('admin-login', function (Request $request) {
            $key = mb_strtolower((string) $request->input('username', '')).'|'.$request->ip();

            return Limit::perMinute(5)->by($key)->response(function () {
                return back()->withErrors([
                    'username' => 'Terlalu banyak percobaan login. Silakan tunggu 1 menit.',
                ]);
            });
        });

        // Chat API: maks 30 request per menit per IP
        RateLimiter::for('chat-api', function (Request $request) {
            return Limit::perMinute(30)->by($request->ip())->response(function () {
                return response()->json([
                    'success' => false,
                    'message' => 'Terlalu banyak request. Silakan tunggu sebentar.',
                    'data'    => null,
                ], 429);
            });
        });
    }
}
