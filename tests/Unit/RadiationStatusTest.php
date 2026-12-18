<?php

namespace Tests\Unit;

use App\Models\Incident;
use App\Models\MonitoringPoint;
use App\Services\RadiationStatus;
use App\Support\LocalTime;
use Database\Seeders\MonitoringPointSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class RadiationStatusTest extends TestCase
{
    use RefreshDatabase;

    private function point(array $override = []): MonitoringPoint
    {
        return MonitoringPoint::query()->create($override + [
            'nomi' => 'Reaktor zali', 'obyekt' => 'Atom reaktori', 'olchov_turi' => 'reaktor_dozimetrik',
            'birlik' => 'mkZv/soat', 'ogohlantirish_darajasi' => 0.3, 'nazorat_darajasi' => 0.6, 'faol' => true,
        ]);
    }

    private function record(MonitoringPoint $point, float $value, string $time = '-1 hour')
    {
        return app(RadiationStatus::class)->record($point, [
            'olchangan_vaqt' => Carbon::parse($time), 'qiymat' => $value, 'xizmat' => 'yrx', 'olchagan_xodim' => 'Sinov',
        ]);
    }

    #[DataProvider('values')]
    public function test_measurement_status(int $expected, float $value, ?float $warning, ?float $limit): void
    {
        $this->assertSame($expected, (new RadiationStatus)->evaluate($value, $warning, $limit));
    }

    public static function values(): array
    {
        return [
            'me\'yor yo\'q' => [0, 5, null, null],
            'me\'yorda' => [1, 0.1, 0.3, 0.6],
            'ogohlantirishga teng' => [2, 0.3, 0.3, 0.6],
            'nazoratga teng' => [2, 0.6, 0.3, 0.6],
            'nazoratdan yuqori' => [3, 0.61, 0.3, 0.6],
            'faqat nazorat, yuqori' => [3, 1, null, 0.6],
            'faqat nazorat, teng' => [1, 0.6, null, 0.6],
        ];
    }

    public function test_thresholds_are_copied_and_history_survives_later_changes(): void
    {
        $point = $this->point();
        $measurement = $this->record($point, 0.75);

        $point->update(['nazorat_darajasi' => 1.0]);

        $this->assertSame(3, $measurement->fresh()->holat_kodi);
        $this->assertSame(0.6, $measurement->fresh()->nazorat_darajasi);
    }

    public function test_overall_uses_latest_measurement_of_each_active_point(): void
    {
        $status = app(RadiationStatus::class);
        $this->assertSame(1, $status->overall()['kod']);
        $this->assertNull($status->overall()['oxirgi_olchov_vaqti']);

        $point = $this->point();
        $this->record($point, 0.9, '-2 hours');
        $this->assertSame(3, $status->overall()['kod']);

        $this->record($point, 0.1, '-1 hour');
        $this->assertSame(1, $status->overall()['kod']);

        $hidden = $this->point(['nomi' => 'Eski nuqta', 'faol' => false]);
        $this->record($hidden, 5);
        $this->assertSame(1, $status->overall()['kod']);
    }

    public function test_active_incident_raises_overall_until_closed(): void
    {
        $status = app(RadiationStatus::class);
        $incident = Incident::query()->create([
            'xavf_darajasi_kodi' => 4, 'obyekt' => 'Atom reaktori', 'boshlangan_vaqt' => now(), 'tavsif' => 'Sinov',
        ]);
        $this->assertSame(4, $status->overall()['kod']);

        $incident->update(['tugagan_vaqt' => now()]);
        $this->assertSame(1, $status->overall()['kod']);
    }

    public function test_local_time_is_stored_in_app_timezone_and_shown_locally(): void
    {
        $stored = LocalTime::toApp('2026-12-18T12:30');

        $this->assertSame('2026-12-18 07:30:00', $stored->format('Y-m-d H:i:s'));
        $this->assertSame('18.12.2026 12:30', LocalTime::format($stored));
        $this->assertNull(LocalTime::format(null));
    }

    public function test_seeded_points_have_no_invented_thresholds(): void
    {
        $this->seed(MonitoringPointSeeder::class);
        $this->seed(MonitoringPointSeeder::class);

        $this->assertSame(4, MonitoringPoint::query()->count());
        $this->assertSame(0, MonitoringPoint::query()->whereNotNull('ogohlantirish_darajasi')->orWhereNotNull('nazorat_darajasi')->count());
    }
}
