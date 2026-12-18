<?php

namespace App\Http\Middleware;

use App\Support\IipResponse;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** IIP uchun Basic Auth (login/parol .env dagi IIP_USERNAME / IIP_PASSWORD). */
class IipBasicAuth
{
    public function handle(Request $request, Closure $next): Response
    {
        $expectedUser = (string) config('iip.username');
        $expectedPass = (string) config('iip.password');

        [$user, $pass] = $this->credentials($request);

        $valid = $expectedUser !== ''
            && $expectedPass !== ''
            && hash_equals($expectedUser, $user)
            && hash_equals($expectedPass, $pass);

        if (! $valid) {
            return IipResponse::error(
                401,
                'Servisga ulanish uchun avtorizatsiya talab etiladi',
                IipResponse::transactionId($request),
                headers: ['WWW-Authenticate' => 'Basic realm="IIP"'],
            );
        }

        return $next($request);
    }

    /** @return array{0: string, 1: string} */
    private function credentials(Request $request): array
    {
        $user = $request->getUser();
        $pass = $request->getPassword();

        // Ba'zi server sozlamalarida PHP_AUTH_* bo'lmaydi — sarlavhani o'zimiz o'qiymiz
        if ($user === null) {
            $header = (string) $request->header('Authorization', '');
            if (stripos($header, 'Basic ') === 0) {
                $decoded = base64_decode(substr($header, 6), true) ?: '';
                [$user, $pass] = array_pad(explode(':', $decoded, 2), 2, '');
            }
        }

        return [(string) $user, (string) $pass];
    }
}
