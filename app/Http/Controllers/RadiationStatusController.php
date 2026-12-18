<?php

namespace App\Http\Controllers;

use App\Models\Incident;
use App\Models\MonitoringPoint;
use App\Services\RadiationStatus;
use App\Support\LocalTime;
use Illuminate\View\View;

class RadiationStatusController extends Controller
{
    public function __invoke(RadiationStatus $status): View
    {
        $points = MonitoringPoint::query()
            ->where('faol', true)
            ->with('latestMeasurement')
            ->orderBy('obyekt')
            ->orderBy('nomi')
            ->get();

        // Ma'lumot har oy kiritiladi: oy Toshkent vaqti bo'yicha boshlanadi
        $month = LocalTime::now()->startOfMonth();

        return view('admin.radiation.index', [
            'overall' => $status->overall(),
            'points' => $points,
            // O'lchovsiz yoki me'yorsiz nuqta umumiy holatni oshirmaydi, shuning uchun xodim buni ko'rishi kerak
            'unassessed' => $points->filter(fn (MonitoringPoint $point) => ! $point->latestMeasurement?->holat_kodi)->count(),
            'month' => $month,
            'missingThisMonth' => $points
                ->reject(fn (MonitoringPoint $point) => $point->latestMeasurement?->olchangan_vaqt->gte($month))
                ->pluck('id'),
            'activeIncidents' => Incident::query()->active()->count(),
        ]);
    }
}
