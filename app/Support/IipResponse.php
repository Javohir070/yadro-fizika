<?php

namespace App\Support;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * IIP uchun yagona javob formati:
 * { "natija_kodi": 200, "tavsif": "OK", "transaction_id": "...", "data": {...} }
 * transaction_id doim X-Transaction-Id sarlavhasida ham qaytariladi.
 */
final class IipResponse
{
    private const JSON_FLAGS = JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES;

    public static function ok(?string $transactionId, array $data): JsonResponse
    {
        return self::json(200, [
            'natija_kodi' => 200,
            'tavsif' => 'OK',
            'transaction_id' => $transactionId,
            'data' => $data,
        ], $transactionId);
    }

    /** 204 — so'rov bajarildi, lekin ma'lumot topilmadi (tana bo'sh bo'ladi). */
    public static function noContent(?string $transactionId): Response
    {
        $response = new Response('', 204);
        if ($transactionId) {
            $response->headers->set('X-Transaction-Id', $transactionId);
        }

        return $response;
    }

    public static function error(
        int $httpStatus,
        string $tavsif,
        ?string $transactionId,
        ?int $natijaKodi = null,
        array $xatolar = [],
        array $headers = [],
    ): JsonResponse {
        $body = [
            'natija_kodi' => $natijaKodi ?? $httpStatus,
            'tavsif' => $tavsif,
            'transaction_id' => $transactionId,
        ];

        if ($xatolar !== []) {
            $body['xatolar'] = $xatolar;
        }

        return self::json($httpStatus, $body, $transactionId, $headers);
    }

    /**
     * So'rovdan transaction_id ni xavfsiz o'qish. Qiymat sarlavhaga va JSON ga yoziladi, shuning uchun
     * buzuq UTF-8 va boshqaruv belgilari (masalan, qator uzilishi) olib tashlanadi.
     */
    public static function transactionId(Request $request): ?string
    {
        $value = $request->input('transaction_id');

        if (! is_scalar($value)) {
            return null;
        }

        $clean = preg_replace('/[\x00-\x1F\x7F]+/', '', mb_scrub((string) $value, 'UTF-8'));

        return $clean === '' ? null : mb_substr($clean, 0, 100);
    }

    private static function json(int $status, array $body, ?string $transactionId, array $headers = []): JsonResponse
    {
        if ($transactionId) {
            $headers['X-Transaction-Id'] = $transactionId;
        }

        return new JsonResponse($body, $status, $headers, self::JSON_FLAGS);
    }
}
