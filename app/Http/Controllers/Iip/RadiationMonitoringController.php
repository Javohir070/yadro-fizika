<?php

namespace App\Http\Controllers\Iip;

use App\Http\Controllers\Controller;
use App\Services\RadiationStatus;
use App\Support\IipResponse;
use App\Support\LocalTime;
use App\Support\RadiationCatalogs;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

/**
 * GET|POST /api/iip/v1/radiation-monitoring
 *
 * Institut obyektlaridagi radiatsion vaziyat: umumiy holat, faol avariya holatlari va
 * davr bo'yicha o'lchovlar. Maydonlar TY ning 6-bo'limi bilan bir xil bo'lishi shart.
 */
class RadiationMonitoringController extends Controller
{
    /** TY 6.1: boshqa har qanday qiymatda 403 */
    private const CONSENT_YES = ['ha', 'yes'];

    public function __invoke(Request $request, RadiationStatus $status): JsonResponse
    {
        $transactionId = IipResponse::transactionId($request);

        $validator = Validator::make($request->all(), [
            'transaction_id' => ['required', 'string', 'max:100'],
            'sender_pinfl' => ['required', 'regex:/^\d{14}\z/'],
            'purpose' => ['required', 'string', 'max:500'],
            'consent' => ['required', 'string', 'max:10'],
            'sana_dan' => ['nullable', 'date_format:Y-m-d'],
            'sana_gacha' => ['nullable', 'date_format:Y-m-d'],
            'olchov_turi' => ['nullable', Rule::in(array_keys(RadiationCatalogs::OLCHOV_TURI))],
        ], [
            'required' => ':attribute maydoni majburiy',
            'string' => ':attribute matn bo‘lishi kerak',
            'max' => ':attribute :max belgidan oshmasligi kerak',
            'regex' => ':attribute 14 xonali raqam bo‘lishi kerak',
            'date_format' => ':attribute yyyy-oo-kk formatida bo‘lishi kerak',
            'in' => ':attribute qiymati noto‘g‘ri',
        ], [
            // Egov maydonni TYdagi nomi bilan ko'rsin ("sana dan" emas, "sana_dan")
            'transaction_id' => 'transaction_id',
            'sender_pinfl' => 'sender_pinfl',
            'sana_dan' => 'sana_dan',
            'sana_gacha' => 'sana_gacha',
            'olchov_turi' => 'olchov_turi',
        ]);

        if ($validator->fails()) {
            return $this->badRequest($transactionId, $validator->errors()->toArray());
        }

        $consent = mb_strtolower(trim((string) $request->input('consent')));

        if (! in_array($consent, self::CONSENT_YES, true)) {
            return IipResponse::error(403, 'Ma’lumotlarga ishlov berishga rozilik tasdiqlanmagan', $transactionId);
        }

        $to = ($request->filled('sana_gacha') ? LocalTime::parse($request->input('sana_gacha')) : LocalTime::now())->startOfDay();
        $from = $request->filled('sana_dan')
            ? LocalTime::parse($request->input('sana_dan'))->startOfDay()
            : $to->copy()->subDays(max(1, (int) config('iip.default_period_days')) - 1);

        if ($from->gt($to)) {
            return $this->badRequest($transactionId, ['sana_dan' => ['sana_dan sana_gacha dan keyin bo‘lmasligi kerak']]);
        }

        $maxDays = (int) config('iip.max_period_days');

        if ((int) round($from->diffInDays($to)) + 1 > $maxDays) {
            return $this->badRequest($transactionId, ['sana_dan' => ["Davr {$maxDays} kundan oshmasligi kerak"]]);
        }

        return IipResponse::ok($transactionId, $status->iipPayload($from, $to, $request->input('olchov_turi')));
    }

    private function badRequest(?string $transactionId, array $xatolar): JsonResponse
    {
        return IipResponse::error(400, 'Noto‘g‘ri so‘rov', $transactionId, xatolar: $xatolar);
    }
}
