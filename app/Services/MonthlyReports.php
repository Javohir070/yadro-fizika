<?php

namespace App\Services;

use App\Models\Incident;
use App\Models\Measurement;
use App\Models\MonthlyReport;
use App\Support\LocalTime;
use App\Support\RadiationCatalogs;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

/**
 * Oylik hisobot: oy Toshkent vaqti bo'yicha va har doim to'liq olinadi.
 * Holat shu oyning o'zidan hisoblanadi, bugungi vaziyatga bog'liq emas.
 */
class MonthlyReports
{
    /**
     * Davrga to'g'ri kelgan oylar, yangilari birinchi. Kelajakdagi oylar qaytarilmaydi.
     *
     * @return Collection<int, array{davr: string, nomi: string, holat_kodi: ?int, holat: ?string, olchovlar_soni: int, avariyalar: Collection<int, Incident>, hisobot: ?MonthlyReport}>
     */
    public function between(CarbonInterface $from, CarbonInterface $to): Collection
    {
        $first = $from->copy()->startOfMonth();
        $last = $to->copy()->min(LocalTime::now())->startOfMonth();

        $reports = MonthlyReport::query()
            ->with('user')
            ->whereBetween('davr', [$first->format('Y-m'), $last->format('Y-m')])
            ->get()
            ->keyBy('davr');

        $months = collect();

        for ($month = $last; $month->gte($first); $month = $month->copy()->subMonth()) {
            $months->push($this->month($month, $reports->get($month->format('Y-m'))));
        }

        return $months;
    }

    /** IIP javobidagi `oylik_hisobotlar` (TY 6.2) */
    public function iipPayload(CarbonInterface $from, CarbonInterface $to): array
    {
        return $this->between($from, $to)->map(fn (array $month) => [
            'hisobot_davri' => $month['davr'],
            'hisobot_davri_nomi' => $month['nomi'],
            'oylik_holat_kodi' => $month['holat_kodi'],
            'oylik_holat' => $month['holat'],
            'olchovlar_soni' => $month['olchovlar_soni'],
            'xulosa' => $month['hisobot']?->xulosa,
            'xulosa_sanasi' => LocalTime::format($month['hisobot']?->updated_at, 'Y-m-d'),
            'avariya_holatlari' => $month['avariyalar']->map(fn (Incident $incident) => $incident->iipFields() + [
                'tugagan_vaqt' => LocalTime::format($incident->tugagan_vaqt, 'Y-m-d H:i:s'),
                'yakuniy_izoh' => $incident->yakuniy_izoh,
            ])->all(),
        ])->all();
    }

    private function month(CarbonInterface $month, ?MonthlyReport $report): array
    {
        $start = LocalTime::toApp($month);
        $end = LocalTime::toApp($month->copy()->addMonth());

        $measured = Measurement::query()
            ->where('olchangan_vaqt', '>=', $start)
            ->where('olchangan_vaqt', '<', $end)
            ->toBase()
            ->selectRaw('count(*) as soni, max(holat_kodi) as holat_kodi')
            ->first();

        $incidents = Incident::query()
            ->where('boshlangan_vaqt', '<', $end)
            ->where(fn ($query) => $query->whereNull('tugagan_vaqt')->orWhere('tugagan_vaqt', '>=', $start))
            ->orderByDesc('xavf_darajasi_kodi')
            ->orderByDesc('boshlangan_vaqt')
            ->get();

        // Oyning eng yuqori holati. Baholangan o'lchov ham, avariya ham bo'lmasa — null ("me'yorda" emas)
        $level = max((int) $measured->holat_kodi, (int) $incidents->max('xavf_darajasi_kodi')) ?: null;

        return [
            'davr' => $month->format('Y-m'),
            'nomi' => LocalTime::month($month),
            'holat_kodi' => $level,
            'holat' => RadiationCatalogs::XAVF_DARAJASI[$level] ?? null,
            'olchovlar_soni' => (int) $measured->soni,
            'avariyalar' => $incidents,
            'hisobot' => $report,
        ];
    }
}
