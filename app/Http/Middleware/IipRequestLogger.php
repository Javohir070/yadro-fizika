<?php

namespace App\Http\Middleware;

use App\Models\IipRequestLog;
use App\Support\IipResponse;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

/**
 * Har bir IIP so'rovini (shu jumladan rad etilganlarini ham) jurnalga yozadi:
 * kim (sender_pinfl), nima maqsadda (purpose), rozilik (consent), parametrlar,
 * natija kodi va javob vaqti.
 */
class IipRequestLogger
{
    public function handle(Request $request, Closure $next): Response
    {
        $start = hrtime(true);

        $response = $next($request);

        $transactionId = IipResponse::transactionId($request);
        if ($transactionId && ! $response->headers->has('X-Transaction-Id')) {
            $response->headers->set('X-Transaction-Id', $transactionId);
        }

        if (config('iip.log_requests')) {
            try {
                IipRequestLog::create([
                    'transaction_id' => $transactionId,
                    'sender_pinfl' => $this->digits($request->input('sender_pinfl')),
                    'purpose' => $this->text($request->input('purpose'), 500),
                    'params' => $this->params($request),
                    'consent' => $this->text($request->input('consent'), 10),
                    'endpoint' => mb_substr($request->path(), 0, 255),
                    'method' => $request->method(),
                    'ip' => $request->ip(),
                    'http_status' => $response->getStatusCode(),
                    'duration_ms' => (int) round((hrtime(true) - $start) / 1_000_000),
                ]);
            } catch (\Throwable $e) {
                // Jurnal yozilmasa ham javob egovga baribir qaytishi kerak
                Log::error('IIP so‘rov jurnali yozilmadi: '.$e->getMessage());
            }
        }

        return $response;
    }

    private function digits(mixed $value): ?string
    {
        if (! is_scalar($value)) {
            return null;
        }

        $digits = substr(preg_replace('/\D/', '', (string) $value), 0, 14);

        return $digits === '' ? null : $digits;
    }

    /** Servisga xos parametrlar (davr, o'lchov turi) — qisqa matn ko'rinishida */
    private function params(Request $request): ?string
    {
        $parts = [];
        foreach (['hisobot_davri', 'sana_dan', 'sana_gacha', 'olchov_turi'] as $key) {
            $value = $request->input($key);
            if (is_scalar($value) && (string) $value !== '') {
                $parts[] = $key.'='.mb_substr(mb_scrub((string) $value, 'UTF-8'), 0, 40);
            }
        }

        return $parts === [] ? null : implode('; ', $parts);
    }

    private function text(mixed $value, int $max): ?string
    {
        if (! is_scalar($value) || (string) $value === '') {
            return null;
        }

        // Buzuq UTF-8 jurnalga yozishni to'xtatib qo'ymasin
        return mb_substr(mb_scrub((string) $value, 'UTF-8'), 0, $max);
    }
}
