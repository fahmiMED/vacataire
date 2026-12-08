<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/** Les comptes "lecteur" ne peuvent faire que des lectures (GET). */
class EnsureCanEdit
{
    public function handle(Request $request, Closure $next)
    {
        $user = $request->user();
        if ($user && ! $request->isMethodSafe() && ! $user->canEdit()
            && ! $request->routeIs('logout', 'locale')) {
            abort(403, __('app.read_only'));
        }

        return $next($request);
    }
}
