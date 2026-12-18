<?php

namespace Tests\Feature;

use App\Models\IipRequestLog;
use App\Models\Incident;
use App\Models\MonitoringPoint;
use App\Models\MonthlyReport;
use App\Services\RadiationStatus;
use App\Support\LocalTime;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class IipRadiationApiTest extends TestCase
{
    use RefreshDatabase;

    private const URL = '/api/iip/v1/radiation-monitoring';

    private const TRANSACTION = '3f2504e0-4f89-11d3-9a0c-0305e82c3301';

    private MonitoringPoint $gamma;

    protected function setUp(): void
    {
        parent::setUp();

        // UTC 19:30 — Toshkentda allaqachon ertangi kun (00:30)
        $this->travelTo(Carbon::parse('2026-12-18 19:30:00', 'UTC'));

        config([
            'iip.username' => 'egov',
            'iip.password' => 'secret',
            'iip.allowed_ips' => ['127.0.0.1', '10.190.0.0/16'],
            'iip.log_requests' => true,
        ]);

        $this->gamma = MonitoringPoint::query()->create([
            'nomi' => 'Perimetr', 'obyekt' => 'Institut hududi', 'olchov_turi' => 'gamma_fon',
            'birlik' => 'mkZv/soat', 'ogohlantirish_darajasi' => 0.3, 'nazorat_darajasi' => 0.6, 'faol' => true,
        ]);

        $this->record(0.12, '2026-12-16 10:00');
    }

    private function record(float $value, string $localTime): void
    {
        app(RadiationStatus::class)->record($this->gamma, [
            'olchangan_vaqt' => LocalTime::toApp($localTime),
            'qiymat' => $value, 'xizmat' => 'yrx', 'olchagan_xodim' => 'Maxfiy Xodim',
        ]);
    }

    private function auth(string $password = 'secret'): array
    {
        return ['Authorization' => 'Basic '.base64_encode('egov:'.$password)];
    }

    private function payload(array $override = []): array
    {
        return array_merge([
            'transaction_id' => self::TRANSACTION,
            'sender_pinfl' => '31234567890123',
            'purpose' => 'Radiatsion vaziyatni monitoring qilish',
            'consent' => 'Ha',
        ], $override);
    }

    private function send(array $override = [])
    {
        return $this->postJson(self::URL, $this->payload($override), $this->auth());
    }

    public function test_valid_request_returns_documented_structure(): void
    {
        $response = $this->send()
            ->assertOk()
            ->assertHeader('X-Transaction-Id', self::TRANSACTION)
            ->assertJsonPath('natija_kodi', 200)
            ->assertJsonPath('tavsif', 'OK')
            ->assertJsonPath('data.umumiy_holat_kodi', 1)
            ->assertJsonPath('data.umumiy_holat', 'Me’yorda')
            ->assertJsonPath('data.faol_avariya_holatlari', [])
            ->assertJsonCount(1, 'data.olchovlar')
            ->assertJsonPath('data.olchovlar.0.qiymat', 0.12)
            ->assertJsonPath('data.olchovlar.0.holat_kodi', 1);

        // TY 6.2-jadvalidagi maydonlar — aynan shu nom va tartibda
        $this->assertSame(['natija_kodi', 'tavsif', 'transaction_id', 'data'], array_keys($response->json()));
        $this->assertSame([
            'tashkilot_nomi', 'umumiy_holat_kodi', 'umumiy_holat', 'oxirgi_olchov_vaqti',
            'davr_boshi', 'davr_oxiri', 'faol_avariya_holatlari', 'olchovlar', 'oylik_hisobotlar',
        ], array_keys($response->json('data')));
        $this->assertSame([
            'olchangan_vaqt', 'obyekt', 'nuqta', 'olchov_turi_kodi', 'olchov_turi', 'qiymat', 'birlik',
            'ogohlantirish_darajasi', 'nazorat_darajasi', 'holat_kodi', 'holat', 'xizmat_kodi', 'xizmat',
        ], array_keys($response->json('data.olchovlar.0')));
        $this->assertSame([
            'hisobot_davri', 'hisobot_davri_nomi', 'oylik_holat_kodi', 'oylik_holat', 'olchovlar_soni',
            'xulosa', 'xulosa_sanasi', 'avariya_holatlari',
        ], array_keys($response->json('data.oylik_hisobotlar.0')));
    }

    public function test_month_can_be_requested_like_2026_11(): void
    {
        $this->record(0.2, '2026-10-31 23:59');
        $this->record(0.4, '2026-11-01 00:00'); // UTC da hali oktabr
        $this->record(0.1, '2026-11-30 23:59');
        MonthlyReport::query()->create(['davr' => '2026-11', 'xulosa' => 'Vaziyat barqaror']);

        $this->send(['hisobot_davri' => '2026-11'])
            ->assertOk()
            ->assertJsonPath('data.davr_boshi', '2026-11-01')
            ->assertJsonPath('data.davr_oxiri', '2026-11-30')
            ->assertJsonCount(2, 'data.olchovlar')
            ->assertJsonPath('data.oylik_hisobotlar', [[
                'hisobot_davri' => '2026-11',
                'hisobot_davri_nomi' => 'Noyabr 2026',
                'oylik_holat_kodi' => 2,
                'oylik_holat' => 'Ogohlantirish',
                'olchovlar_soni' => 2,
                'xulosa' => 'Vaziyat barqaror',
                'xulosa_sanasi' => '2026-12-19',
                'avariya_holatlari' => [],
            ]]);
    }

    /** Oylik holat shu oyniki: bugungi ogohlantirish o'tgan oyga o'tmaydi, o'lchovsiz oy "me'yorda" deyilmaydi */
    public function test_each_month_has_its_own_level(): void
    {
        $this->record(0.9, '2026-12-19 00:05');
        $this->record(0.1, '2026-11-10 10:00');

        $months = collect($this->send()->json('data.oylik_hisobotlar'));

        $this->assertSame(['2026-12', '2026-11', '2026-10'], $months->pluck('hisobot_davri')->all());
        $this->assertSame([3, 1, null], $months->pluck('oylik_holat_kodi')->all());
        $this->assertSame(['Avariya xavfi', 'Me’yorda', null], $months->pluck('oylik_holat')->all());
        $this->assertSame([2, 1, 0], $months->pluck('olchovlar_soni')->all());
    }

    public function test_measurement_without_limits_does_not_make_the_month_normal(): void
    {
        $this->gamma->update(['ogohlantirish_darajasi' => null, 'nazorat_darajasi' => null]);
        $this->record(0.1, '2026-11-10 10:00');

        $this->send(['hisobot_davri' => '2026-11'])
            ->assertJsonPath('data.oylik_hisobotlar.0.olchovlar_soni', 1)
            ->assertJsonPath('data.oylik_hisobotlar.0.oylik_holat_kodi', null);
    }

    /** Oy ichida boshlanib tugagan avariya ham egovga ko'rinishi shart */
    public function test_closed_incident_is_reported_in_every_month_it_touched(): void
    {
        Incident::query()->create([
            'xavf_darajasi_kodi' => 4, 'obyekt' => 'Atom reaktori', 'tavsif' => 'Sinov holati',
            'boshlangan_vaqt' => LocalTime::toApp('2026-10-31 23:00'), 'tugagan_vaqt' => LocalTime::toApp('2026-11-01 01:00'),
            'yakuniy_izoh' => 'Bartaraf etildi', 'xabar_berilgan_tashkilotlar' => 'Ichki maʼlumot',
        ]);

        $response = $this->send()->assertJsonPath('data.faol_avariya_holatlari', []);
        $months = collect($response->json('data.oylik_hisobotlar'))->keyBy('hisobot_davri');

        $this->assertSame([], $months['2026-12']['avariya_holatlari']);
        $this->assertSame(4, $months['2026-11']['oylik_holat_kodi']);
        $this->assertSame(4, $months['2026-10']['oylik_holat_kodi']);
        $incident = $months['2026-11']['avariya_holatlari'][0];
        $this->assertSame([
            'id', 'xavf_darajasi_kodi', 'xavf_darajasi', 'obyekt', 'boshlangan_vaqt', 'tavsif', 'korilgan_choralar',
            'tugagan_vaqt', 'yakuniy_izoh',
        ], array_keys($incident));
        $this->assertSame('2026-11-01 01:00:00', $incident['tugagan_vaqt']);
        $this->assertStringNotContainsString('Ichki', $response->getContent());
    }

    public function test_active_incident_belongs_to_the_current_month_and_future_months_are_not_reported(): void
    {
        Incident::query()->create([
            'xavf_darajasi_kodi' => 2, 'obyekt' => 'Atom reaktori', 'tavsif' => 'Sinov holati',
            'boshlangan_vaqt' => LocalTime::toApp('2026-12-01 10:00'),
        ]);

        $months = $this->send(['sana_dan' => '2026-11-15', 'sana_gacha' => '2027-02-10'])->json('data.oylik_hisobotlar');

        $this->assertSame(['2026-12', '2026-11'], array_column($months, 'hisobot_davri'));
        $this->assertNull($months[0]['avariya_holatlari'][0]['tugagan_vaqt']);
        $this->assertSame([], $months[1]['avariya_holatlari']);
        $this->send(['hisobot_davri' => '2027-01'])->assertOk()->assertJsonPath('data.oylik_hisobotlar', []);
    }

    public function test_staff_name_is_never_exposed(): void
    {
        $this->assertStringNotContainsString('Maxfiy Xodim', $this->send()->assertOk()->getContent());
    }

    public function test_times_and_default_period_are_in_tashkent_time(): void
    {
        $this->send()
            ->assertJsonPath('data.olchovlar.0.olchangan_vaqt', '2026-12-16 10:00:00')
            ->assertJsonPath('data.oxirgi_olchov_vaqti', '2026-12-16 10:00:00')
            ->assertJsonPath('data.davr_boshi', '2026-10-19')
            ->assertJsonPath('data.davr_oxiri', '2026-12-19');
    }

    /** Ma'lumot har oy kiritiladi: joriy oyniki hali yo'q bo'lsa ham, o'tgan oyniki to'liq qaytishi kerak */
    public function test_default_period_always_covers_the_whole_previous_month(): void
    {
        $this->record(0.2, '2026-07-01 00:00');
        $this->travelTo(Carbon::parse('2026-08-31 23:59:00', 'Asia/Tashkent'));

        $this->send()
            ->assertJsonPath('data.davr_boshi', '2026-07-01')
            ->assertJsonCount(1, 'data.olchovlar')
            ->assertJsonPath('data.olchovlar.0.qiymat', 0.2);
    }

    public function test_period_uses_local_day_boundaries(): void
    {
        $this->record(0.2, '2026-12-19 00:10');

        $this->send(['sana_dan' => '2026-12-19', 'sana_gacha' => '2026-12-19'])
            ->assertJsonCount(1, 'data.olchovlar')
            ->assertJsonPath('data.olchovlar.0.qiymat', 0.2);
        $this->send(['sana_dan' => '2026-12-18', 'sana_gacha' => '2026-12-18'])
            ->assertJsonCount(0, 'data.olchovlar');
    }

    public function test_get_request_and_type_filter(): void
    {
        $this->get(self::URL.'?'.http_build_query($this->payload(['olchov_turi' => 'gamma_fon'])), $this->auth())
            ->assertOk()
            ->assertJsonCount(1, 'data.olchovlar');

        $this->send(['olchov_turi' => 'beta_ifloslik'])->assertOk()->assertJsonCount(0, 'data.olchovlar');
    }

    public function test_value_over_limit_and_active_incident_raise_status(): void
    {
        $this->record(0.9, '2026-12-19 00:05');
        $this->send()
            ->assertJsonPath('data.umumiy_holat_kodi', 3)
            ->assertJsonPath('data.olchovlar.0.holat_kodi', 3);

        Incident::query()->create([
            'xavf_darajasi_kodi' => 4, 'obyekt' => 'Atom reaktori', 'boshlangan_vaqt' => now(), 'tavsif' => 'Sinov holati',
        ]);

        $incident = $this->send()
            ->assertJsonPath('data.umumiy_holat_kodi', 4)
            ->assertJsonPath('data.faol_avariya_holatlari.0.boshlangan_vaqt', '2026-12-19 00:30:00')
            ->json('data.faol_avariya_holatlari.0');
        $this->assertSame([
            'id', 'xavf_darajasi_kodi', 'xavf_darajasi', 'obyekt', 'boshlangan_vaqt', 'tavsif', 'korilgan_choralar',
        ], array_keys($incident));
    }

    #[DataProvider('invalidRequests')]
    public function test_invalid_request_returns_400(array $override, string $field): void
    {
        $this->send($override)
            ->assertStatus(400)
            ->assertJsonPath('natija_kodi', 400)
            ->assertJsonStructure(['tavsif', 'transaction_id', 'xatolar' => [$field]]);
    }

    public static function invalidRequests(): array
    {
        return [
            'transaction_id yo\'q' => [['transaction_id' => null], 'transaction_id'],
            'transaction_id massiv' => [['transaction_id' => ['x']], 'transaction_id'],
            'transaction_id uzun' => [['transaction_id' => str_repeat('a', 101)], 'transaction_id'],
            'pinfl 13 xona' => [['sender_pinfl' => '3123456789012'], 'sender_pinfl'],
            'pinfl oxirida yangi qator' => [['sender_pinfl' => "31234567890123\nx"], 'sender_pinfl'],
            'pinfl massiv' => [['sender_pinfl' => ['31234567890123']], 'sender_pinfl'],
            'purpose uzun' => [['purpose' => str_repeat('a', 501)], 'purpose'],
            'consent massiv' => [['consent' => ['Ha']], 'consent'],
            'sana formati' => [['sana_dan' => '18.12.2026'], 'sana_dan'],
            'sana massiv' => [['sana_gacha' => ['2026-12-18']], 'sana_gacha'],
            'davr teskari' => [['sana_dan' => '2026-12-10', 'sana_gacha' => '2026-12-01'], 'sana_dan'],
            'davr 367 kun' => [['sana_dan' => '2025-01-01', 'sana_gacha' => '2026-01-02'], 'sana_dan'],
            'oy formati' => [['hisobot_davri' => '12.2026'], 'hisobot_davri'],
            '13-oy' => [['hisobot_davri' => '2026-13'], 'hisobot_davri'],
            'oy massiv' => [['hisobot_davri' => ['2026-12']], 'hisobot_davri'],
            'oy va sana birga' => [['hisobot_davri' => '2026-12', 'sana_dan' => '2026-12-01'], 'hisobot_davri'],
            'noma\'lum tur' => [['olchov_turi' => 'nomalum'], 'olchov_turi'],
            'tur massiv' => [['olchov_turi' => ['gamma_fon']], 'olchov_turi'],
        ];
    }

    public function test_longest_allowed_period_is_accepted(): void
    {
        $this->send(['sana_dan' => '2025-01-01', 'sana_gacha' => '2026-01-01'])->assertOk();
    }

    public function test_refused_consent_returns_403(): void
    {
        // TY 6.1: faqat "Ha" yoki "yes", boshqa har qanday qiymatda 403
        foreach (['Yo‘q', 'no', 'true', '1', 'да'] as $value) {
            $this->send(['consent' => $value])->assertForbidden()->assertJsonPath('natija_kodi', 403);
        }

        foreach (['Ha', 'ha', 'yes', ' YES '] as $value) {
            $this->send(['consent' => $value])->assertOk();
        }
    }

    public function test_wrong_or_missing_credentials_return_401(): void
    {
        $this->postJson(self::URL, $this->payload(), $this->auth('wrong'))
            ->assertUnauthorized()
            ->assertJsonPath('natija_kodi', 401)
            ->assertHeader('WWW-Authenticate');
        $this->postJson(self::URL, $this->payload())->assertUnauthorized();
    }

    public function test_api_stays_closed_until_credentials_are_configured(): void
    {
        config(['iip.username' => null, 'iip.password' => null]);

        $this->postJson(self::URL, $this->payload(), ['Authorization' => 'Basic '.base64_encode(':')])
            ->assertUnauthorized();
    }

    public function test_only_allowed_networks_can_connect(): void
    {
        $this->withServerVariables(['REMOTE_ADDR' => '8.8.8.8'])
            ->postJson(self::URL, $this->payload(), $this->auth())
            ->assertForbidden()
            ->assertJsonPath('natija_kodi', 403);

        // Sarlavha bilan IP ni soxtalashtirib bo'lmaydi
        $this->withServerVariables(['REMOTE_ADDR' => '8.8.8.8'])
            ->postJson(self::URL, $this->payload(), $this->auth() + ['X-Forwarded-For' => '10.190.1.25'])
            ->assertForbidden();

        $this->withServerVariables(['REMOTE_ADDR' => '10.190.1.25'])
            ->postJson(self::URL, $this->payload(), $this->auth())
            ->assertOk();
    }

    public function test_unknown_path_and_method_return_iip_json(): void
    {
        $this->get('/api/iip/v1/unknown')->assertNotFound()->assertJsonPath('natija_kodi', 999);
        $this->delete(self::URL)->assertStatus(405)->assertJsonPath('natija_kodi', 999);
    }

    public function test_server_error_returns_iip_json_without_details(): void
    {
        $this->mock(RadiationStatus::class)->shouldReceive('iipPayload')->andThrow(new \RuntimeException('maxfiy tafsilot'));

        $response = $this->send()->assertStatus(500)->assertJsonPath('natija_kodi', 500);
        $this->assertStringNotContainsString('maxfiy tafsilot', $response->getContent());
    }

    public function test_other_site_apis_keep_their_own_errors(): void
    {
        $this->getJson('/api/unknown')->assertNotFound()->assertJsonMissingPath('natija_kodi');
    }

    public function test_broken_transaction_id_still_gets_json_and_a_safe_header(): void
    {
        $response = $this->send(['transaction_id' => "abc\r\nX-Evil: 1"])->assertOk();
        $this->assertDoesNotMatchRegularExpression('/[\r\n]/', $response->headers->get('X-Transaction-Id'));

        $query = http_build_query($this->payload(['transaction_id' => 'ID'])).'%FF';
        $this->get(self::URL.'?'.str_replace('transaction_id=ID', 'transaction_id=ab%FFcd', $query), $this->auth())
            ->assertHeader('Content-Type', 'application/json');
    }

    public function test_every_request_is_logged_even_rejected_ones(): void
    {
        $this->send(['olchov_turi' => 'gamma_fon']);
        $this->postJson(self::URL, $this->payload(), $this->auth('wrong'));

        $this->assertDatabaseHas('iip_request_logs', [
            'transaction_id' => self::TRANSACTION,
            'sender_pinfl' => '31234567890123',
            'params' => 'olchov_turi=gamma_fon',
            'http_status' => 200,
        ]);
        $this->assertSame([200, 401], IipRequestLog::query()->orderBy('id')->pluck('http_status')->all());
    }

    public function test_health_endpoint(): void
    {
        $this->getJson('/api/iip/v1/health', $this->auth())->assertOk()
            ->assertJsonPath('data.holat', 'ishlamoqda')
            ->assertJsonPath('data.vaqt', '2026-12-19 00:30:00');
        $this->getJson('/api/iip/v1/health')->assertUnauthorized();
    }
}
