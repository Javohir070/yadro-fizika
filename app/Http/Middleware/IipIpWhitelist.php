<?php

namespace App\Http\Middleware;

use App\Support\IipResponse;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\IpUtils;
use Symfony\Component\HttpFoundation\Response;

/** Faqat ruxsat etilgan (IMUT / IIP) IP manzillardan so'rov qabul qiladi. */
class IipIpWhitelist
{
    public function handle(Request $request, Closure $next): Response
    {
        $allowed = (array) config('iip.allowed_ips', []);
        $ip = $request->ip();

        if ($ip === null || $allowed === [] || ! IpUtils::checkIp($ip, $allowed)) {
            return IipResponse::error(
                403,
                'Ushbu IP manzildan servisga kirish taqiqlangan',
                IipResponse::transactionId($request),
            );
        }

        return $next($request);
    }
}
