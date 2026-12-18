<?php

namespace App\Http\Controllers;

use App\Http\Requests\MonthlyReportRequest;
use App\Models\MonthlyReport;
use App\Services\MonthlyReports;
use App\Support\LocalTime;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class MonthlyReportController extends Controller
{
    private const MONTHS_SHOWN = 12;

    public function __construct(private readonly MonthlyReports $reports) {}

    public function index(): View
    {
        $now = LocalTime::now();

        return view('admin.radiation.reports.index', [
            'months' => $this->reports->between($now->copy()->startOfMonth()->subMonths(self::MONTHS_SHOWN - 1), $now),
            'current' => $now->format('Y-m'),
        ]);
    }

    public function edit(string $davr): View
    {
        return view('admin.radiation.reports.edit', [
            'month' => $this->month($davr),
            'isCurrent' => $davr === LocalTime::now()->format('Y-m'),
        ]);
    }

    public function update(MonthlyReportRequest $request, string $davr): RedirectResponse
    {
        $month = $this->month($davr);

        MonthlyReport::query()->updateOrCreate(
            ['davr' => $davr],
            $request->validated() + ['user_id' => $request->user()->id],
        );

        return redirect()
            ->route('admin.radiation.reports.index')
            ->with('success', "{$month['nomi']} xulosasi saqlandi. U egovga beriladi.");
    }

    /** Kelajakdagi oy uchun hisobot yo'q */
    private function month(string $davr): array
    {
        $start = LocalTime::parse($davr.'-01');

        return $this->reports->between($start, $start)->first() ?? abort(404);
    }
}
