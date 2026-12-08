<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/** Applique la langue choisie (session > préférence utilisateur > défaut). */
class SetLocale
{
    public const LOCALES = ['fr', 'ar', 'en'];

    public function handle(Request $request, Closure $next)
    {
        $locale = $request->session()->get('locale') ?? $request->user()?->locale ?? config('app.locale');
        if (! in_array($locale, self::LOCALES, true)) {
            $locale = 'fr';
        }
        app()->setLocale($locale);
        \Carbon\Carbon::setLocale($locale);

        return $next($request);
    }
}
