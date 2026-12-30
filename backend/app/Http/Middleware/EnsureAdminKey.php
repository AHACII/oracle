<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Symfony\Component\HttpFoundation\Response;

class EnsureAdminKey
{
    public function handle(Request $request, Closure $next): Response
    {
        $expected = (string) config('services.gourmet.admin_key');
        $provided = (string) $request->header('X-Admin-Key', '');
        if (strlen($expected) < 32) {
            return response()->json(['message' => 'Clé API administrateur absente ou trop courte côté serveur.'], 503);
        }

        $attemptKey = 'gourmet-admin-key:'.$request->ip();
        if (RateLimiter::tooManyAttempts($attemptKey, 10)) {
            return response()->json(['message' => 'Trop de tentatives; réessayez dans une minute.'], 429);
        }
        if (! hash_equals($expected, $provided)) {
            RateLimiter::hit($attemptKey, 60);
            return response()->json(['message' => 'Acces administrateur refuse.'], 401);
        }
        RateLimiter::clear($attemptKey);

        return $next($request);
    }
}
