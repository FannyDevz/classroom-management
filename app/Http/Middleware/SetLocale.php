<?php

namespace App\Http\Middleware;

use Carbon\Carbon;
use Closure;
use Illuminate\Http\Request;

class SetLocale
{
    public const SUPPORTED = ['id' => 'Bahasa Indonesia', 'en' => 'English'];

    public function handle(Request $request, Closure $next)
    {
        $locale = $request->session()->get('locale')
            ?? $request->user()?->locale
            ?? $request->getPreferredLanguage(array_keys(self::SUPPORTED))
            ?? config('app.locale');

        if (! array_key_exists($locale, self::SUPPORTED)) {
            $locale = config('app.locale');
        }

        app()->setLocale($locale);
        Carbon::setLocale($locale);

        return $next($request);
    }
}
