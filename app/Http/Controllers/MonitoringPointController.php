<?php

namespace App\Http\Controllers;

use App\Http\Requests\MonitoringPointRequest;
use App\Models\MonitoringPoint;
use App\Support\RadiationCatalogs;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class MonitoringPointController extends Controller
{
    public function index(): View
    {
        return view('admin.radiation.points.index', [
            'points' => MonitoringPoint::query()->withCount('measurements')->orderBy('obyekt')->orderBy('nomi')->get(),
        ]);
    }

    public function create(): View
    {
        return $this->form(new MonitoringPoint(['faol' => true]));
    }

    public function store(MonitoringPointRequest $request): RedirectResponse
    {
        MonitoringPoint::query()->create($request->validated());

        return redirect()
            ->route('admin.radiation.points.index')
            ->with('success', "Nuqta qo'shildi.");
    }

    public function edit(MonitoringPoint $point): View
    {
        return $this->form($point);
    }

    public function update(MonitoringPointRequest $request, MonitoringPoint $point): RedirectResponse
    {
        $point->update($request->validated());

        return redirect()
            ->route('admin.radiation.points.index')
            ->with('success', "Nuqta yangilandi. Yangi chegaralar keyingi o'lchovlardan qo'llanadi.");
    }

    private function form(MonitoringPoint $point): View
    {
        return view('admin.radiation.points.form', [
            'point' => $point,
            'turlar' => RadiationCatalogs::OLCHOV_TURI,
            'locked' => $point->exists && $point->measurements()->exists(),
        ]);
    }
}
