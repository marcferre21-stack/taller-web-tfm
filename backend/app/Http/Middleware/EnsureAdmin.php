<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Només deixa passar els usuaris amb el rol d'administrador. */
class EnsureAdmin
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user()?->role !== 'admin') {
            return response()->json(['message' => 'No tens permís per fer aquesta acció.'], 403);
        }

        return $next($request);
    }
}
