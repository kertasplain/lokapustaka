<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureKabupatenScope
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user || ! $user->kabupaten_id) {
            abort(403, 'Akun Admin Kabupaten belum memiliki wilayah yang ditetapkan.');
        }

        return $next($request);
    }
}
