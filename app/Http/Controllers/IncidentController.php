<?php

namespace App\Http\Controllers;

use App\Http\Requests\CloseIncidentRequest;
use App\Http\Requests\StoreIncidentRequest;
use App\Models\Incident;
use App\Support\LocalTime;
use App\Support\RadiationCatalogs;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class IncidentController extends Controller
{
    public function index(): View
    {
        return view('admin.radiation.incidents.index', [
            'active' => Incident::query()->active()->with('user')
                ->orderByDesc('xavf_darajasi_kodi')->orderByDesc('boshlangan_vaqt')->get(),
            'closed' => Incident::query()->whereNotNull('tugagan_vaqt')->orderByDesc('tugagan_vaqt')->paginate(20),
        ]);
    }

    public function create(): View
    {
        return view('admin.radiation.incidents.create', ['darajalar' => RadiationCatalogs::avariyaDarajalari()]);
    }

    public function store(StoreIncidentRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $data['boshlangan_vaqt'] = LocalTime::toApp($data['boshlangan_vaqt']);

        Incident::query()->create($data + ['user_id' => $request->user()->id]);

        return redirect()
            ->route('admin.radiation.incidents.index')
            ->with('warning', "Holat qayd etildi. U egovga beriladigan umumiy holatga ta'sir qiladi.");
    }

    public function close(CloseIncidentRequest $request, Incident $incident): RedirectResponse
    {
        if (! $incident->isActive()) {
            return redirect()
                ->route('admin.radiation.incidents.index')
                ->with('warning', 'Bu holat avval yopilgan.');
        }

        $incident->update($request->validated() + ['tugagan_vaqt' => now()]);

        return redirect()
            ->route('admin.radiation.incidents.index')
            ->with('success', 'Holat yopildi.');
    }
}
