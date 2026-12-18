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
            ->withThisMonthCount()
            ->orderBy('obyekt')
            ->orderBy('nomi')
            ->get();

        return view('admin.radiation.index', [
            'overall' => $status->overall(),
            'points' => $points,
            // O'lchovsiz yoki me'yorsiz nuqta umumiy holatni oshirmaydi, shuning uchun xodim buni ko'rishi kerak
            'unassessed' => $points->filter(fn (MonitoringPoint $point) => ! $point->latestMeasurement?->holat_kodi)->count(),
            'month' => LocalTime::now(),
            'filledThisMonth' => $points->where('shu_oy_soni', '>', 0)->count(),
            'activeIncidents' => Incident::query()->active()->count(),
        ]);
    }
}
