<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RestrictApiTokensToSuperadmin
{
    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->routeIs('api-tokens.*')) {
            return $next($request);
        }

        $user = $request->user('sanctum') ?? $request->user();

        if ($user !== null && ! $user->isSuperadmin()) {
            abort(403, 'Layanan API hanya tersedia untuk Superadmin.');
        }

        return $next($request);
    }
}
