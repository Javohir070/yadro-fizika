<?php

namespace App\Http\Controllers\Iip;

use App\Http\Controllers\Controller;
use App\Support\IipResponse;
use App\Support\LocalTime;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/** GET /api/iip/v1/health — servis va baza ishlayotganini tekshirish. */
class HealthController extends Controller
{
    public function __invoke(): JsonResponse
    {
        try {
            DB::select('select 1');
        } catch (\Throwable $e) {
            Log::error('IIP health: bazaga ulanib bo‘lmadi: '.$e->getMessage());

            return IipResponse::error(500, 'Bazaga ulanib bo‘lmadi', null);
        }

        return IipResponse::ok(null, ['holat' => 'ishlamoqda', 'vaqt' => LocalTime::now()->format('Y-m-d H:i:s')]);
    }
}
