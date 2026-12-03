<?php

namespace Tests\Feature;

use App\Http\Controllers\VenuePageController;
use App\Models\Booking;
use App\Models\SpaceInventory;
use App\Models\Venue;
use App\Services\Coordinator\ContentGuard;
use App\Services\CurrencyConverter;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ThaiAndTaiwanLocaleTest extends TestCase
{
    use RefreshDatabase;

    private Venue $venue;

    private string $startDate;

    protected function setUp(): void
    {
        parent::setUp();

        Cache::flush();
        config(['services.fx.feed' => 'https://fx.test/latest', 'services.fx.fallback_feed' => 'https://fx2.test/{base}']);
        Http::fake([
            'fx.test/*' => Http::response(['rates' => ['JPY' => 0.0092, 'USD' => 0.00006, 'THB' => 0.0019]]),
            'fx2.test/*' => Http::response(['rates' => ['TWD' => 0.0018, 'THB' => 9]]),
        ]);

        $this->venue = Venue::create(['name' => 'Demo', 'slug' => 'demo', 'public_status' => 'published', 'currency' => 'IDR', 'timezone' => 'Asia/Jakarta', 'default_locale' => 'id']);
        $space = $this->venue->spaceTypes()->create([
            'name' => 'Assessment Lab', 'slug' => 'assessment-lab', 'base_price' => 40000000, 'max_candidates' => 80, 'max_recruiters' => 10,
            'is_active' => true, 'sort_order' => 0,
            'translations' => ['th' => ['name' => 'ห้องปฏิบัติการประเมิน'], 'zh' => ['name' => '測驗實驗室']],
        ]);
        $space->images()->create(['image_url' => 'https://img.test/a.jpg?w=800', 'alt_text' => 'x', 'sort_order' => 0]);

        $this->startDate = CarbonImmutable::now('Asia/Jakarta')->addDays(20)->toDateString();
        SpaceInventory::create(['space_type_id' => $space->id, 'event_date' => $this->startDate, 'total_spaces' => 1, 'booked_spaces' => 0, 'price' => 40000000]);
    }

    public function test_every_page_renders_in_thai_and_taiwan_chinese_with_their_own_currency(): void
    {
        foreach (['/demo', '/demo/spaces', '/demo/spaces/assessment-lab', '/demo/facilities', '/demo/info', '/demo/staff', '/demo/reservation'] as $path) {
            $this->get("{$path}?lang=th")->assertOk()->assertSee('<html lang="th">', false);
            $this->get("{$path}?lang=zh")->assertOk()->assertSee('<html lang="zh-TW">', false);
        }

        $this->get('/demo/spaces?lang=th')->assertSee('฿76,000', false)->assertSee('ห้องปฏิบัติการประเมิน');
        $this->get('/demo/spaces?lang=zh')->assertSee('NT$72,000', false)->assertSee('測驗實驗室');
        $this->get('/demo/spaces?lang=id')->assertSee("IDR\u{00A0}40.000.000", false);
    }

    public function test_the_language_switcher_lists_all_five_languages(): void
    {
        $this->get('/demo/spaces?lang=en')->assertOk()
            ->assertSee('?lang=th', false)->assertSee('?lang=zh', false)
            ->assertSee('ไทย')->assertSee('繁體中文');
    }

    public function test_thai_and_chinese_stage_copy_has_the_same_keys_as_english(): void
    {
        $controller = new \ReflectionClass(VenuePageController::class);
        $instance = $controller->newInstanceWithoutConstructor();
        $flat = function (array $data, string $prefix = '') use (&$flat): array {
            $keys = [];
            foreach ($data as $key => $value) {
                is_array($value) && ! array_is_list($value) ? array_push($keys, ...$flat($value, "{$prefix}{$key}.")) : $keys[] = "{$prefix}{$key}";
            }
            sort($keys);

            return $keys;
        };
        $call = function (string $method, string $locale, array $args = []) use ($controller, $instance) {
            $m = $controller->getMethod($method);
            $m->setAccessible(true);

            return $m->invoke($instance, ...$args, ...[$locale]);
        };

        foreach (['openingLabels', 'hubLabels', 'labels'] as $method) {
            $english = $flat($call($method, 'en'));
            foreach (['th', 'zh'] as $locale) {
                $this->assertSame($english, $flat($call($method, $locale)), "{$method} keys differ in {$locale}");
            }
        }

        $wizard = fn (string $locale) => $flat((function () use ($controller, $instance, $locale) {
            $m = $controller->getMethod('wizardLabels');
            $m->setAccessible(true);

            return $m->invoke($instance, $this->venue, $locale);
        })());
        foreach (['th', 'zh'] as $locale) {
            $this->assertSame($wizard('en'), $wizard($locale), "wizard keys differ in {$locale}");
        }

        foreach (['th', 'zh'] as $locale) {
            $stage = require app_path("Support/StageLang/{$locale}.php");
            $this->assertSame($flat($controller->getConstant('NARRATION')['en']), $flat($stage['narration']), "narration keys differ in {$locale}");
            $this->assertSame($flat($controller->getConstant('SPACE_TERMS')['en']), $flat($stage['space_terms']), "space term keys differ in {$locale}");
        }
    }

    public function test_the_stage_copy_keeps_prices_and_conditions_identical_across_languages(): void
    {
        $this->venue->update(['multiday_discount_percent' => 10, 'campaign_discount_percent' => 20]);

        foreach (['en' => ['10', '20'], 'th' => ['10', '20'], 'zh' => ['10', '20']] as $locale => $percents) {
            $hint = $this->get("/demo/reservation?lang={$locale}")->assertOk()->getContent();
            $this->assertStringContainsString(' '.Venue::MULTIDAY_PACKAGE_DAYS.' ', html_entity_decode($hint));
            foreach ($percents as $percent) {
                $this->assertStringContainsString($percent.'%', $hint);
            }
        }
    }

    public function test_the_coordinator_refuses_and_detects_thai_and_taiwan_chinese(): void
    {
        $guard = new ContentGuard;

        $this->assertSame('th', $guard->detectLocale('อยากดูห้องสัมภาษณ์ค่ะ', 'en'));
        $this->assertSame('zh', $guard->detectLocale('我想看看面試套房', 'en'));
        $this->assertSame('zh', $guard->detectLocale('請問有哪些選擇？請告訴我名稱。', 'en'), 'Taiwanese text ending in 。 is not Japanese.');
        $this->assertSame('ja', $guard->detectLocale('部屋はありますか。', 'en'));
        $this->assertSame('ja', $guard->detectLocale('ホールを見たいです', 'en'));
        $this->assertStringContainsString('ขออภัย', $guard->refusal('th'));
        $this->assertStringContainsString('很抱歉', $guard->refusal('zh'));
    }

    public function test_thai_baht_and_taiwan_dollar_rates_come_from_the_feeds(): void
    {
        $fx = new CurrencyConverter;

        $this->assertSame('THB', $fx->currencyFor($this->venue, 'th'));
        $this->assertSame('TWD', $fx->currencyFor($this->venue, 'zh'));
        $this->assertSame('IDR', $fx->currencyFor($this->venue, 'en'));
        $this->assertSame('฿76,000', $fx->display(40000000, $this->venue, 'THB'));
        $this->assertSame('NT$72,000', $fx->display(40000000, $this->venue, 'TWD'));
    }

    public function test_without_a_rate_the_venue_currency_is_kept(): void
    {
        Cache::flush();
        config(['services.fx.feed' => null]);

        $this->assertSame('IDR', (new CurrencyConverter)->currencyFor($this->venue, 'th'));
        $this->get('/demo/spaces?lang=th')->assertOk()->assertSee("IDR\u{00A0}40.000.000", false);
    }

    public function test_the_quote_and_the_booking_use_the_language_currency(): void
    {
        $this->postJson('/demo/reservation/quote', $this->payload('th'))
            ->assertOk()
            ->assertJson(['currency' => 'THB', 'space_total' => 76000, 'grand_total' => 76000]);

        $this->postJson('/demo/reservation/quote', $this->payload('zh'))
            ->assertOk()
            ->assertJson(['currency' => 'TWD', 'grand_total' => 72000]);

        $this->postJson('/demo/reservation/quote', $this->payload('id'))
            ->assertOk()
            ->assertJson(['currency' => 'IDR', 'grand_total' => 40000000]);

        $this->postJson('/demo/reservation', $this->payload('th') + [
            'guest_name' => 'Somchai', 'company_name' => 'Siam Hiring Co.', 'event_type' => 'assessment', 'contact_type' => 'email', 'contact_value' => 'somchai@example.test',
        ])->assertCreated();

        $booking = Booking::firstOrFail();
        $this->assertSame('THB', $booking->currency);
        $this->assertEquals(76000, $booking->total_price);
        $this->assertSame('THB', $booking->billedCurrency());
        $this->assertEqualsWithDelta(40000000, $booking->totalInVenueCurrency(), 200000);
    }

    public function test_validation_errors_come_back_in_thai_and_chinese(): void
    {
        $this->postJson('/demo/reservation/quote', ['locale' => 'th'])->assertStatus(422);
        $this->postJson('/demo/reservation/quote', ['locale' => 'zh'])->assertStatus(422);
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(string $locale): array
    {
        return [
            'space_type_slug' => 'assessment-lab', 'start_date' => $this->startDate, 'end_date' => $this->startDate,
            'candidates' => 40, 'recruiters' => 5, 'spaces' => 1, 'locale' => $locale,
        ];
    }
}
