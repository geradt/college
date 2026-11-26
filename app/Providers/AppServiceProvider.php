<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Inertia\Response as InertiaResponse;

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
        // ->meta(Seo::page(...)) on a page: the full tags go in the first HTML,
        // and the description also goes to Vue so it survives navigation.
        InertiaResponse::macro('meta', function (array $meta) {
            /** @var InertiaResponse $this */
            return $this->withViewData(['meta' => $meta])->with('meta', ['description' => $meta['description']]);
        });

        // Sign-in, sign-up and password reset forms, per network. A school
        // shares one IP, so this is generous; the per-account limit on login
        // lives in AuthController.
        RateLimiter::for('auth', fn (Request $request) => Limit::perMinute(20)->by($request->ip())
            ->response(fn () => back()->withErrors(['email' => 'Too many tries from this network. Wait a minute and try again.'])));

        // Settings forms that check your current password, per account.
        RateLimiter::for('password-check', fn (Request $request) => Limit::perMinute(6)->by('user:'.$request->user()?->id)
            ->response(fn () => back()->withErrors([
                'current_password' => 'Too many tries. Wait a minute and try again.',
                'delete_password' => 'Too many tries. Wait a minute and try again.',
            ])));
    }
}
