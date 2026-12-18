<?php

namespace Tests\Feature;

use App\Models\IipRequestLog;
use App\Models\Incident;
use App\Models\Measurement;
use App\Models\MonitoringPoint;
use App\Models\MonthlyReport;
use App\Models\User;
use App\Services\RadiationStatus;
use App\Support\LocalTime;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use PHPUnit\Framework\Attributes\DataProvider;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class RadiationPanelTest extends TestCase
{
    use RefreshDatabase;

    private MonitoringPoint $point;

    protected function setUp(): void
    {
        parent::setUp();

        // UTC 19:30 — Toshkentda 19-dekabr 00:30
        $this->travelTo(Carbon::parse('2026-12-18 19:30:00', 'UTC'));

        foreach (['radiation', 'iip-logs'] as $key) {
            Permission::query()->create(['name' => config("menu_permissions.resources.{$key}"), 'guard_name' => 'web']);
        }

        $this->point = MonitoringPoint::query()->create([
            'nomi' => 'Reaktor zali', 'obyekt' => 'Atom reaktori', 'olchov_turi' => 'reaktor_dozimetrik',
            'birlik' => 'mkZv/soat', 'ogohlantirish_darajasi' => 0.3, 'nazorat_darajasi' => 0.6, 'faol' => true,
        ]);
    }

    private function userWith(string ...$keys): User
    {
        $permissions = array_map(fn (string $key) => config("menu_permissions.resources.{$key}"), $keys);

        return tap(User::factory()->create())->givePermissionTo($permissions);
    }

    private function measurement(array $override = []): array
    {
        return $override + [
            'monitoring_point_id' => $this->point->id,
            'olchangan_vaqt' => '2026-12-19T00:30',
            'qiymat' => '0.75',
            'xizmat' => 'dozimetrik',
            'olchagan_xodim' => 'Sinov xodimi',
        ];
    }

    private function pointData(array $override = []): array
    {
        return $override + [
            'nomi' => 'Reaktor zali', 'obyekt' => 'Atom reaktori', 'olchov_turi' => 'reaktor_dozimetrik',
            'birlik' => 'mkZv/soat', 'ogohlantirish_darajasi' => '0.3', 'nazorat_darajasi' => '0.6', 'faol' => '1',
        ];
    }

    public function test_sections_have_separate_permissions(): void
    {
        $this->get(route('admin.radiation.index'))->assertRedirect(route('login'));

        $operator = $this->userWith('radiation');
        $this->actingAs($operator)->get(route('admin.radiation.index'))
            ->assertOk()
            ->assertDontSee(route('admin.iip-logs.index'));
        $this->actingAs($operator)->get(route('admin.iip-logs.index'))->assertForbidden();

        $auditor = $this->userWith('iip-logs');
        $this->actingAs($auditor)->get(route('admin.iip-logs.index'))->assertOk();
        $this->actingAs($auditor)->get(route('admin.radiation.index'))->assertForbidden();
        $this->actingAs($auditor)->post(route('admin.radiation.measurements.store'), $this->measurement())->assertForbidden();
    }

    public function test_pages_render(): void
    {
        app(RadiationStatus::class)->record($this->point, $this->measurement(['olchangan_vaqt' => now()]));
        $incident = ['xavf_darajasi_kodi' => 3, 'obyekt' => 'Reaktor', 'boshlangan_vaqt' => now(), 'tavsif' => 'Sinov'];
        Incident::query()->create($incident);
        Incident::query()->create($incident + ['tugagan_vaqt' => now(), 'yakuniy_izoh' => 'Bartaraf etildi']);

        $this->actingAs($this->userWith('radiation', 'iip-logs'));

        foreach ([
            route('admin.radiation.index'),
            route('admin.radiation.measurements.index'),
            route('admin.radiation.measurements.index', ['nuqta' => $this->point->id, 'holat' => 3, 'oy' => '2026-12']),
            route('admin.radiation.measurements.create'),
            route('admin.radiation.points.index'),
            route('admin.radiation.points.create'),
            route('admin.radiation.points.edit', $this->point),
            route('admin.radiation.incidents.index'),
            route('admin.radiation.incidents.create'),
            route('admin.iip-logs.index'),
        ] as $url) {
            $this->get($url)->assertOk();
        }
    }

    public function test_current_tashkent_time_is_accepted_and_shown_back(): void
    {
        $user = $this->userWith('radiation');

        $this->actingAs($user)
            ->post(route('admin.radiation.measurements.store'), $this->measurement())
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('admin.radiation.measurements.index'))
            ->assertSessionHas('danger');

        $measurement = Measurement::query()->sole();
        $this->assertSame('2026-12-18 19:30:00', $measurement->olchangan_vaqt->format('Y-m-d H:i:s'));
        $this->assertSame(3, $measurement->holat_kodi);
        $this->assertSame(0.6, $measurement->nazorat_darajasi);
        $this->assertSame($user->id, $measurement->user_id);

        $this->get(route('admin.radiation.measurements.index'))
            ->assertSee('19.12.2026 00:30')
            ->assertSee('NAZORAT DARAJASIDAN OSHGAN');
    }

    public function test_measurements_are_listed_and_filtered_by_tashkent_month(): void
    {
        $record = fn (string $localTime, float $value) => app(RadiationStatus::class)
            ->record($this->point, $this->measurement(['olchangan_vaqt' => LocalTime::toApp($localTime), 'qiymat' => $value]));
        $record('2026-11-30 23:59', 0.1111);
        $record('2026-12-01 00:00', 0.2222); // UTC da hali 30-noyabr
        $this->actingAs($this->userWith('radiation'));

        $url = fn (mixed $month) => route('admin.radiation.measurements.index', ['oy' => $month]);

        $this->get($url(null))->assertSeeInOrder(['Dekabr 2026', '0.2222', 'Noyabr 2026', '0.1111']);
        $this->get($url('2026-12'))->assertSee('0.2222')->assertDontSee('0.1111');
        $this->get($url('2026-11'))->assertSee('0.1111')->assertDontSee('0.2222');
        $this->get($url('2026-13'))->assertSessionHasErrors('oy');
        $this->get($url(['2026-12']))->assertSessionHasErrors('oy');
    }

    public function test_form_shows_how_many_measurements_each_point_has_this_month(): void
    {
        $this->actingAs($this->userWith('radiation'));
        $record = fn (string $localTime) => app(RadiationStatus::class)
            ->record($this->point, $this->measurement(['olchangan_vaqt' => LocalTime::toApp($localTime)]));

        $record('2026-11-30 23:59');
        $this->get(route('admin.radiation.measurements.create'))->assertSee('shu oy 0 ta kiritilgan');

        // Toifalangan obyektlarda o'lchov haftasiga 2 marta o'tkaziladi: oyiga bittadan ko'p bo'ladi
        $record('2026-12-01 00:00');
        $record('2026-12-04 10:00');
        $this->get(route('admin.radiation.measurements.create'))->assertSee('shu oy 2 ta kiritilgan');
    }

    #[DataProvider('invalidMeasurements')]
    public function test_invalid_measurement_is_rejected(string $field, mixed $value): void
    {
        $this->actingAs($this->userWith('radiation'))
            ->post(route('admin.radiation.measurements.store'), $this->measurement([$field => $value]))
            ->assertSessionHasErrors($field);

        $this->assertSame(0, Measurement::query()->count());
    }

    public static function invalidMeasurements(): array
    {
        return [
            'kelajak' => ['olchangan_vaqt', '2026-12-19T00:31'],
            'sana emas' => ['olchangan_vaqt', 'kecha'],
            'yil xato terilgan' => ['olchangan_vaqt', '0026-12-18T10:00'],
            'vaqt massiv' => ['olchangan_vaqt', ['2026-12-18T10:00']],
            'manfiy' => ['qiymat', '-1'],
            '5 xonali kasr' => ['qiymat', '0.60001'],
            'juda katta' => ['qiymat', '99999999999'],
            'son emas' => ['qiymat', 'abc'],
            'noma\'lum xizmat' => ['xizmat', 'boshqa'],
            'yo\'q nuqta' => ['monitoring_point_id', 999],
            'xodimsiz' => ['olchagan_xodim', ''],
        ];
    }

    public function test_inactive_point_does_not_accept_measurements(): void
    {
        $this->point->update(['faol' => false]);

        $this->actingAs($this->userWith('radiation'))
            ->post(route('admin.radiation.measurements.store'), $this->measurement())
            ->assertSessionHasErrors('monitoring_point_id');
    }

    public function test_measurement_can_be_deleted(): void
    {
        $measurement = app(RadiationStatus::class)->record($this->point, $this->measurement(['olchangan_vaqt' => now()]));

        $this->actingAs($this->userWith('radiation'))
            ->delete(route('admin.radiation.measurements.destroy', $measurement))
            ->assertRedirect(route('admin.radiation.measurements.index'));

        $this->assertModelMissing($measurement);
    }

    public function test_point_thresholds(): void
    {
        $this->actingAs($this->userWith('radiation'));
        $update = fn (array $data) => $this->put(route('admin.radiation.points.update', $this->point), $this->pointData($data));

        $update(['ogohlantirish_darajasi' => '0.5', 'nazorat_darajasi' => '0.4'])->assertSessionHasErrors('nazorat_darajasi');
        $update(['nazorat_darajasi' => '0.60001'])->assertSessionHasErrors('nazorat_darajasi');

        $update(['ogohlantirish_darajasi' => '', 'nazorat_darajasi' => '0.8'])->assertSessionHasNoErrors();
        $this->assertNull($this->point->fresh()->ogohlantirish_darajasi);
        $this->assertSame(0.8, $this->point->fresh()->nazorat_darajasi);

        $update(['ogohlantirish_darajasi' => '', 'nazorat_darajasi' => '', 'faol' => '0'])->assertSessionHasNoErrors();
        $this->assertFalse($this->point->fresh()->hasThresholds());
        $this->assertFalse($this->point->fresh()->faol);
    }

    public function test_point_can_be_created(): void
    {
        $this->actingAs($this->userWith('radiation'))
            ->post(route('admin.radiation.points.store'), $this->pointData(['nomi' => 'Yangi nuqta', 'olchov_turi' => 'gamma_fon']))
            ->assertRedirect(route('admin.radiation.points.index'));

        $this->assertDatabaseHas('monitoring_points', ['nomi' => 'Yangi nuqta', 'olchov_turi' => 'gamma_fon', 'faol' => true]);
    }

    public function test_type_and_unit_are_locked_once_measurements_exist(): void
    {
        app(RadiationStatus::class)->record($this->point, $this->measurement(['olchangan_vaqt' => now()]));
        $this->actingAs($this->userWith('radiation'));

        $this->put(route('admin.radiation.points.update', $this->point), $this->pointData(['birlik' => 'mZv/soat', 'olchov_turi' => 'gamma_fon']))
            ->assertSessionHasErrors(['birlik', 'olchov_turi']);
        $this->put(route('admin.radiation.points.update', $this->point), $this->pointData(['nomi' => 'Reaktor zali 1']))
            ->assertSessionHasNoErrors();

        $this->assertSame('Reaktor zali 1', $this->point->fresh()->nomi);
    }

    public function test_incident_lifecycle(): void
    {
        $this->actingAs($this->userWith('radiation'));

        $this->post(route('admin.radiation.incidents.store'), [
            'xavf_darajasi_kodi' => 3, 'obyekt' => 'Atom reaktori',
            'boshlangan_vaqt' => '2026-12-19T00:20', 'tavsif' => 'Gamma fon oshdi',
        ])->assertRedirect(route('admin.radiation.incidents.index'));

        $incident = Incident::query()->sole();
        $this->assertSame('2026-12-18 19:20:00', $incident->boshlangan_vaqt->format('Y-m-d H:i:s'));
        $this->assertSame(3, app(RadiationStatus::class)->overall()['kod']);

        $this->patch(route('admin.radiation.incidents.close', $incident), ['yakuniy_izoh' => ''])->assertSessionHasErrors('yakuniy_izoh');
        $this->patch(route('admin.radiation.incidents.close', $incident), ['yakuniy_izoh' => 'Bartaraf etildi'])->assertSessionHasNoErrors();
        $this->assertSame(1, app(RadiationStatus::class)->overall()['kod']);

        // Yopilgan holatni qayta yopish yakuniy izoh va vaqtni o'zgartirmaydi
        $this->travel(1)->hours();
        $this->patch(route('admin.radiation.incidents.close', $incident), ['yakuniy_izoh' => 'Boshqa izoh']);
        $this->assertSame('Bartaraf etildi', $incident->fresh()->yakuniy_izoh);
        $this->assertSame('2026-12-18 19:30:00', $incident->fresh()->tugagan_vaqt->format('Y-m-d H:i:s'));
    }

    public function test_incident_level_and_future_start_are_validated(): void
    {
        $this->actingAs($this->userWith('radiation'))
            ->post(route('admin.radiation.incidents.store'), [
                'xavf_darajasi_kodi' => 1, 'obyekt' => 'Reaktor', 'boshlangan_vaqt' => '2026-12-19T05:00', 'tavsif' => 'x',
            ])
            ->assertSessionHasErrors(['xavf_darajasi_kodi', 'boshlangan_vaqt']);
    }

    public function test_status_page_warns_when_points_cannot_be_assessed(): void
    {
        $this->actingAs($this->userWith('radiation'));
        $this->get(route('admin.radiation.index'))->assertSee("1 ta faol nuqtada o'lchov yoki me'yor yo'q", false);

        app(RadiationStatus::class)->record($this->point, $this->measurement(['olchangan_vaqt' => now(), 'qiymat' => 0.1]));
        $this->get(route('admin.radiation.index'))->assertDontSee("nuqtada o'lchov yoki me'yor yo'q", false);
    }

    public function test_status_page_shows_which_points_have_no_data_this_month(): void
    {
        $this->actingAs($this->userWith('radiation'));
        $record = fn (string $localTime) => app(RadiationStatus::class)
            ->record($this->point, $this->measurement(['olchangan_vaqt' => LocalTime::toApp($localTime)]));

        $record('2026-11-30 23:59');
        $this->get(route('admin.radiation.index'))
            ->assertSee('Dekabr 2026')
            ->assertSee('0 / 1 nuqta')
            ->assertSee('Shu oy kiritilmagan');

        // Toshkentda 1-dekabr, UTC da hali 30-noyabr
        $record('2026-12-01 00:00');
        $this->get(route('admin.radiation.index'))
            ->assertSee('1 / 1 nuqta')
            ->assertSee('Shu oy: 1 ta')
            ->assertDontSee('Shu oy kiritilmagan');

        $record('2026-12-04 10:00');
        $this->get(route('admin.radiation.index'))
            ->assertSee('1 / 1 nuqta')
            ->assertSee('Shu oy: 2 ta');
    }

    public function test_monthly_reports_page_lists_the_last_12_months(): void
    {
        app(RadiationStatus::class)->record($this->point, $this->measurement(['olchangan_vaqt' => LocalTime::toApp('2026-11-10 10:00')]));
        MonthlyReport::query()->create(['davr' => '2026-11', 'xulosa' => 'Noyabrda vaziyat barqaror']);

        $this->actingAs($this->userWith('radiation'))
            ->get(route('admin.radiation.reports.index'))
            ->assertOk()
            ->assertSeeInOrder(['Dekabr 2026', "O'lchov yo'q", 'Noyabr 2026', 'Avariya xavfi', 'Noyabrda vaziyat barqaror', 'Yanvar 2026'], false)
            ->assertDontSee('Dekabr 2025')
            ->assertDontSee('Yanvar 2027');
    }

    public function test_monthly_summary_is_saved_once_per_month_and_reaches_the_report(): void
    {
        $user = $this->userWith('radiation');
        $this->actingAs($user);
        $url = route('admin.radiation.reports.update', '2026-11');

        $this->get(route('admin.radiation.reports.edit', '2026-11'))->assertOk()->assertSee('Noyabr 2026');
        $this->put($url, ['xulosa' => 'Birinchi'])->assertRedirect(route('admin.radiation.reports.index'));
        $this->put($url, ['xulosa' => 'Vaziyat barqaror', 'davr' => '2026-01'])->assertSessionHasNoErrors();

        $report = MonthlyReport::query()->sole();
        $this->assertSame(['2026-11', 'Vaziyat barqaror', $user->id], [$report->davr, $report->xulosa, $report->user_id]);
        $this->get(route('admin.radiation.reports.edit', '2026-11'))->assertSee('Vaziyat barqaror');
    }

    public function test_monthly_summary_is_validated(): void
    {
        $this->actingAs($this->userWith('radiation'));

        foreach (['', '   ', ['x'], str_repeat('a', 5001)] as $value) {
            $this->put(route('admin.radiation.reports.update', '2026-11'), ['xulosa' => $value])->assertSessionHasErrors('xulosa');
        }

        $this->assertDatabaseCount('radiation_monthly_reports', 0);
    }

    public function test_future_or_invalid_month_has_no_report(): void
    {
        $this->actingAs($this->userWith('radiation'));

        foreach (['2027-01', '2026-13', '2026-1', 'abc'] as $month) {
            $this->get("/admin/radiation/reports/{$month}/edit")->assertNotFound();
            $this->put("/admin/radiation/reports/{$month}", ['xulosa' => 'x'])->assertNotFound();
        }

        $this->assertDatabaseCount('radiation_monthly_reports', 0);
    }

    public function test_monthly_reports_need_the_radiation_permission(): void
    {
        $this->actingAs($this->userWith('iip-logs'));

        $this->get(route('admin.radiation.reports.index'))->assertForbidden();
        $this->put(route('admin.radiation.reports.update', '2026-11'), ['xulosa' => 'x'])->assertForbidden();
    }

    public function test_journal_shows_requests_in_tashkent_time_and_escapes_input(): void
    {
        IipRequestLog::query()->create([
            'transaction_id' => 'abc', 'sender_pinfl' => '31234567890123', 'purpose' => '<script>alert(1)</script>',
            'endpoint' => 'api/iip/v1/radiation-monitoring', 'method' => 'POST', 'ip' => '10.190.1.25', 'http_status' => 200,
        ]);

        $this->actingAs($this->userWith('iip-logs'))
            ->get(route('admin.iip-logs.index'))
            ->assertSee('31234567890123')
            ->assertSee('19.12.2026 00:30:00')
            ->assertDontSee('<script>alert(1)</script>', false);
    }
}
