<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Deixa passar només el personal del taller (administrador o mecànic). */
class EnsureStaff
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! in_array($request->user()?->role, ['admin', 'mecanic'], true)) {
            return response()->json(['message' => 'No tens permís per fer aquesta acció.'], 403);
        }

        return $next($request);
    }
}
