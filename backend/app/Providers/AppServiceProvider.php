<?php

namespace App\Providers;

use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Middleware\TrustProxies;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        // Di sini, bukan di bootstrap/app.php: berkas .env belum terbaca saat middleware didaftarkan.
        TrustProxies::at(config('app.trusted_proxies') ?: []);

        // N+1 dan kolom yang lupa dimuat langsung gagal saat pengembangan, bukan diam-diam di produksi.
        Model::shouldBeStrict(! $this->app->isProduction());

        Password::defaults(fn () => Password::min(8)->letters()->numbers());

        ResetPassword::createUrlUsing(fn ($user, string $token) => config('cpns.frontend_url').'/atur-ulang-sandi?'.http_build_query([
            'token' => $token, 'email' => $user->email,
        ]));

        RateLimiter::for('api', fn (Request $request) => Limit::perMinute(240)->by($request->user()?->id ?: $request->ip()));
        // Longgar per IP karena satu kelas bisa berbagi alamat; tiap akun tetap dibatasi 5 percobaan di AuthController.
        RateLimiter::for('auth', fn (Request $request) => Limit::perMinute(60)->by($request->ip()));
        RateLimiter::for('ai', fn (Request $request) => Limit::perMinute(6)->by($request->user()->id));
    }
}
