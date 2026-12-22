<?php

namespace App\Http\Middleware;

use App\Exceptions\ApiException;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureAccountActive
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user->status !== 'active') {
            Auth::guard('web')->logout();
            $request->session()->invalidate();

            throw new ApiException('account_suspended', 403, 'Akun Anda ditangguhkan. Hubungi pengelola.');
        }

        if ($user->last_seen_at === null || $user->last_seen_at->lt(now()->subMinutes(5))) {
            $user->newQuery()->whereKey($user->id)->toBase()->update(['last_seen_at' => now()]);
        }

        return $next($request);
    }
}
