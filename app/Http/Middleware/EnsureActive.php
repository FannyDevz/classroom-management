<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/** Akun yang dinonaktifkan super admin langsung dikeluarkan. */
class EnsureActive
{
    public function handle(Request $request, Closure $next)
    {
        if ($request->user()?->isSuspended() && ! $request->session()->has('impersonator_id')) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return $request->expectsJson()
                ? response()->json(['message' => __('Akun kamu dinonaktifkan oleh admin.')], 403)
                : redirect()->route('login')->withErrors(['email' => __('Akun kamu dinonaktifkan oleh admin.')]);
        }

        return $next($request);
    }
}
