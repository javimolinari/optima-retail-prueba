<?php

declare(strict_types=1);

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;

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
        // Turn an N+1 into an exception in development instead of shipping it silently.
        Model::preventLazyLoading(! app()->isProduction());

        RateLimiter::for('login', function (Request $request): array {
            $email = $request->input('email');
            $account = is_string($email) ? Str::lower($email) : '';
            $tooMany = fn (): RedirectResponse => back()
                ->withErrors(['email' => 'Demasiados intentos. Espera un minuto y vuelve a probar.']);

            // Per account, and per address so that trying many accounts is limited too.
            return [
                Limit::perMinute(5)->by("{$account}|{$request->ip()}")->response($tooMany),
                Limit::perMinute(20)->by((string) $request->ip())->response($tooMany),
            ];
        });
    }
}
