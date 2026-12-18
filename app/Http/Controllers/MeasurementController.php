<?php

namespace App\Http\Controllers;

use App\Http\Requests\MeasurementListRequest;
use App\Http\Requests\StoreMeasurementRequest;
use App\Models\Measurement;
use App\Models\MonitoringPoint;
use App\Services\RadiationStatus;
use App\Support\LocalTime;
use App\Support\RadiationCatalogs;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class MeasurementController extends Controller
{
    public function index(MeasurementListRequest $request): View
    {
        $filters = $request->validated();

        $measurements = Measurement::query()
            ->with('point')
            ->when($filters['nuqta'] ?? null, fn ($query, $id) => $query->where('monitoring_point_id', $id))
            ->when(isset($filters['holat']), fn ($query) => $query->where('holat_kodi', $filters['holat']))
            ->when($filters['oy'] ?? null, fn ($query, $month) => $query
                ->where('olchangan_vaqt', '>=', LocalTime::toApp("$month-01"))
                ->where('olchangan_vaqt', '<', LocalTime::toApp(LocalTime::parse("$month-01")->addMonth())))
            ->orderByDesc('olchangan_vaqt')
            ->orderByDesc('id')
            ->paginate(30)
            ->withQueryString();

        return view('admin.radiation.measurements.index', [
            'measurements' => $measurements,
            'points' => MonitoringPoint::query()->orderBy('obyekt')->orderBy('nomi')->get(),
            'holatlar' => RadiationCatalogs::OLCHOV_HOLATI,
        ]);
    }

    public function create(): View
    {
        return view('admin.radiation.measurements.create', [
            'points' => MonitoringPoint::query()
                ->where('faol', true)
                ->withThisMonthCount()
                ->orderBy('obyekt')
                ->orderBy('nomi')
                ->get(),
            'xizmatlar' => RadiationCatalogs::XIZMAT,
        ]);
    }

    public function store(StoreMeasurementRequest $request, RadiationStatus $status): RedirectResponse
    {
        $data = $request->validated();
        $data['olchangan_vaqt'] = LocalTime::toApp($data['olchangan_vaqt']);

        $point = MonitoringPoint::query()->findOrFail($data['monitoring_point_id']);
        $measurement = $status->record($point, $data, $request->user()->id);

        [$type, $message] = match ($measurement->holat_kodi) {
            3 => ['danger', "O'lchov saqlandi. Qiymat NAZORAT DARAJASIDAN OSHGAN! Zarur bo'lsa, \"Avariya holatlari\" bo'limida holatni qayd eting."],
            2 => ['warning', "O'lchov saqlandi. Qiymat ogohlantirish darajasiga yetgan."],
            0 => ['warning', "O'lchov saqlandi, lekin bu nuqta uchun me'yor chegaralari kiritilmagan."],
            default => ['success', "O'lchov saqlandi. Qiymat me'yorda."],
        };

        return redirect()->route('admin.radiation.measurements.index')->with($type, $message);
    }

    public function destroy(Measurement $measurement): RedirectResponse
    {
        $measurement->delete();

        return redirect()
            ->route('admin.radiation.measurements.index')
            ->with('success', "O'lchov o'chirildi.");
    }
}
