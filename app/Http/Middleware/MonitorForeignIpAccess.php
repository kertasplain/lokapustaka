<?php

namespace App\Http\Middleware;

use App\Services\SecurityNotificationService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

class MonitorForeignIpAccess
{
    public function __construct(private readonly SecurityNotificationService $securityNotifier) {}

    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        try {
            $this->securityNotifier->inspectAndNotifyForeignIp($request);
        } catch (Throwable) {
            // Jangan pernah mengganggu alur request pengguna
        }

        return $next($request);
    }
}
