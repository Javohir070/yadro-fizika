<?php

namespace App\Services;

use App\Models\Incident;
use App\Models\Measurement;
use App\Models\MonitoringPoint;
use App\Support\LocalTime;
use App\Support\RadiationCatalogs;
use Carbon\CarbonInterface;

/**
 * Radiatsion vaziyatni baholash: o'lchov holati, umumiy holat va egov (IIP) javobi.
 */
class RadiationStatus
{
    /** TY 6.2: bir javobda ko'pi bilan shuncha o'lchov qaytariladi */
    private const MAX_MEASUREMENTS = 1000;

    /**
     * O'lchov holati:
     * 0 — me'yor belgilanmagan, 1 — me'yorda,
     * 2 — ogohlantirish darajasiga yetgan (>=), 3 — nazorat darajasidan oshgan (>).
     */
    public function evaluate(float $qiymat, ?float $ogohlantirish, ?float $nazorat): int
    {
        if ($ogohlantirish === null && $nazorat === null) {
            return 0;
        }

        if ($nazorat !== null && $qiymat > $nazorat) {
            return 3;
        }

        if ($ogohlantirish !== null && $qiymat >= $ogohlantirish) {
            return 2;
        }

        return 1;
    }

    /** Yangi o'lchovni nuqtaning joriy chegaralari bilan saqlash */
    public function record(MonitoringPoint $point, array $data, ?int $userId = null): Measurement
    {
        $qiymat = (float) $data['qiymat'];

        return $point->measurements()->create([
            'olchangan_vaqt' => $data['olchangan_vaqt'],
            'qiymat' => $qiymat,
            'ogohlantirish_darajasi' => $point->ogohlantirish_darajasi,
            'nazorat_darajasi' => $point->nazorat_darajasi,
            'holat_kodi' => $this->evaluate($qiymat, $point->ogohlantirish_darajasi, $point->nazorat_darajasi),
            'xizmat' => $data['xizmat'],
            'olchagan_xodim' => $data['olchagan_xodim'],
            'izoh' => $data['izoh'] ?? null,
            'user_id' => $userId,
        ]);
    }

    /**
     * Umumiy holat (1–4): faol avariya holatlari va har bir faol nuqtaning
     * eng oxirgi o'lchovi asosida, qaysi biri yuqori bo'lsa.
     *
     * @return array{kod: int, nomi: string, oxirgi_olchov_vaqti: ?CarbonInterface}
     */
    public function overall(): array
    {
        $latest = MonitoringPoint::query()
            ->where('faol', true)
            ->with('latestMeasurement')
            ->get()
            ->pluck('latestMeasurement')
            ->filter();

        $level = max(
            1,
            (int) Incident::query()->active()->max('xavf_darajasi_kodi'),
            // O'lchov holati 2 — ogohlantirish, 3 — avariya xavfi; 0 va 1 umumiy holatni oshirmaydi
            (int) $latest->max('holat_kodi'),
        );

        return [
            'kod' => $level,
            'nomi' => RadiationCatalogs::XAVF_DARAJASI[$level],
            'oxirgi_olchov_vaqti' => $latest->max('olchangan_vaqt'),
        ];
    }

    /** IIP javobining `data` qismi. Davr mahalliy sanalar bilan beriladi. */
    public function iipPayload(CarbonInterface $from, CarbonInterface $to, ?string $olchovTuri): array
    {
        $overall = $this->overall();

        $measurements = Measurement::query()
            ->with('point')
            ->whereBetween('olchangan_vaqt', [
                LocalTime::toApp($from->copy()->startOfDay()),
                LocalTime::toApp($to->copy()->endOfDay()),
            ])
            ->when($olchovTuri, fn ($query) => $query->whereRelation('point', 'olchov_turi', $olchovTuri))
            ->orderByDesc('olchangan_vaqt')
            ->orderByDesc('id')
            ->limit(self::MAX_MEASUREMENTS)
            ->get();

        return [
            'tashkilot_nomi' => config('iip.organization.name'),
            'umumiy_holat_kodi' => $overall['kod'],
            'umumiy_holat' => $overall['nomi'],
            'oxirgi_olchov_vaqti' => $this->iipTime($overall['oxirgi_olchov_vaqti']),
            'davr_boshi' => $from->format('Y-m-d'),
            'davr_oxiri' => $to->format('Y-m-d'),
            'faol_avariya_holatlari' => $this->activeIncidents(),
            'olchovlar' => $measurements->map(fn (Measurement $m) => [
                'olchangan_vaqt' => $this->iipTime($m->olchangan_vaqt),
                'obyekt' => $m->point->obyekt,
                'nuqta' => $m->point->nomi,
                'olchov_turi_kodi' => $m->point->olchov_turi,
                'olchov_turi' => $m->point->olchov_turi_nomi,
                'qiymat' => $m->qiymat,
                'birlik' => $m->point->birlik,
                'ogohlantirish_darajasi' => $m->ogohlantirish_darajasi,
                'nazorat_darajasi' => $m->nazorat_darajasi,
                'holat_kodi' => $m->holat_kodi,
                'holat' => $m->holat,
                'xizmat_kodi' => $m->xizmat,
                'xizmat' => $m->xizmat_nomi,
            ])->all(),
        ];
    }

    private function activeIncidents(): array
    {
        return Incident::query()
            ->active()
            ->orderByDesc('xavf_darajasi_kodi')
            ->orderByDesc('boshlangan_vaqt')
            ->get()
            ->map(fn (Incident $incident) => [
                'id' => $incident->id,
                'xavf_darajasi_kodi' => $incident->xavf_darajasi_kodi,
                'xavf_darajasi' => $incident->xavf_darajasi,
                'obyekt' => $incident->obyekt,
                'boshlangan_vaqt' => $this->iipTime($incident->boshlangan_vaqt),
                'tavsif' => $incident->tavsif,
                'korilgan_choralar' => $incident->korilgan_choralar,
            ])
            ->all();
    }

    private function iipTime(?CarbonInterface $value): ?string
    {
        return LocalTime::format($value, 'Y-m-d H:i:s');
    }
}
