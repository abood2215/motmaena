<?php

namespace Tests\Feature;

use App\Models\ConsultationBooking;
use App\Models\CourseOffer;
use App\Models\SiteSetting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/** December from the center's posters: the "Secrets of Love" course (8 Dec) and Dr. Tariq's two visits (6–8 and 20–22 Dec). */
class DecemberVisitTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
        $this->travelTo('2026-11-29 12:00:00');
        config(['services.center.url' => 'https://center.test', 'services.center.token' => 't']);
        $this->withoutMiddleware(\Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class);
    }

    public function test_the_course_is_set_up_and_leads_the_homepage(): void
    {
        $c = CourseOffer::where('slug', 'secrets-of-love')->firstOrFail();
        $this->assertSame('2026-12-08', $c->date->toDateString());
        $this->assertSame('30.000', $c->price);
        $this->assertSame('secrets-of-love', CourseOffer::featured()->slug);
        $this->assertCount(7, $c->toOfferArray()['topics']['ar']);
        $this->assertSame('أسرار الحب', $c->toOfferArray()['name']['ar']);
        $this->assertFileExists(public_path($c->share_image));

        // The only open course: the whole section, the full outline numbered like a contents page
        $this->get('/')->assertOk()
            ->assertSee('class="cs-title is-ruqaa"', false)->assertSee('أسرار الحب')->assertSee('سبعة أسئلة يجيب عنها')
            ->assertSee('الزواج التقليدي أم الزواج عن حب؟')->assertSee('هل يمكن أن يتحول الحب للانتقام أو القتل؟')->assertSee('07')
            ->assertDontSee('data-cs-stage', false)                // the outline is a still list, nothing rotates
            ->assertSee('og-secrets-of-love.jpg', false);
        $this->get('/register/secrets-of-love')->assertOk()->assertSee('لماذا يفشل التواصل الجنسي؟')->assertSee('الهيئة العامة للتعليم التطبيقي');
        $this->get('/sitemap.xml')->assertSee('/register/secrets-of-love', false);
    }

    public function test_the_two_visits_are_shown_as_a_calendar_with_the_course_day_marked(): void
    {
        $this->get('/')->assertOk()
            ->assertSee('6 – 8 و20 – 22 ديسمبر')                  // the line in the hero
            ->assertSee('الزيارة الأولى')->assertSee('الزيارة الثانية')
            ->assertSee('value="2026-12-06"', false)->assertSee('value="2026-12-22"', false)
            ->assertSee('«أسرار الحب»')->assertSee('class="drt-mark"', false);
        $this->get('/consultations')->assertOk()->assertSee('الزيارة الثانية');

        // On 7 December the 6th is crossed out; after the first visit only the second is left
        $this->travelTo('2026-12-07 09:00:00');
        $this->get('/')->assertSee('انتهى')->assertSee('value="2026-12-06" data-label="الأحد 6 ديسمبر" disabled', false);
        $this->travelTo('2026-12-10 09:00:00');
        $this->get('/')->assertDontSee('الزيارة الأولى')->assertSee('الزيارة الثانية')->assertSee('20 – 22 ديسمبر');

        // After the last day the box and the hero line are gone
        $this->travelTo('2026-12-23 09:00:00');
        $this->get('/')->assertDontSee('id="dr-tariq"', false)->assertDontSee('أ.د. طارق الحبيب في المركز');
    }

    public function test_the_chosen_day_reaches_the_secretaries(): void
    {
        Http::fake(['center.test/*' => Http::response(['ok' => true, 'id' => 5])]);

        $this->postJson('/dr-tariq/request', ['phone' => '51112222', 'mode' => 'in_person', 'day' => '2026-12-21'])->assertOk();
        $b = ConsultationBooking::firstOrFail();
        $this->assertSame('2026-12-21', $b->preferred_date->toDateString());
        $this->assertSame('اليوم المفضّل: الاثنين 21 ديسمبر 2026', $b->notes);
        Http::assertSent(fn ($r) => $r['notes'] === 'اليوم المفضّل: الاثنين 21 ديسمبر 2026');

        $this->withSession(['admin_auth' => true])->get('/admin/consultations')->assertSee('موعد مع د. طارق · الاثنين 21 ديسمبر');

        // A day that is not a visit day, or already over, is refused; no day at all is fine
        $this->postJson('/dr-tariq/request', ['phone' => '51112222', 'mode' => 'phone', 'day' => '2026-12-10'])->assertJsonValidationErrors('day');
        $this->travelTo('2026-12-07 09:00:00');
        $this->postJson('/dr-tariq/request', ['phone' => '51112222', 'mode' => 'phone', 'day' => '2026-12-06'])->assertJsonValidationErrors('day');
        $this->postJson('/dr-tariq/request', ['phone' => '51112222', 'mode' => 'phone'])->assertOk();
    }

    public function test_the_admin_saves_visit_days_from_date_boxes(): void
    {
        $this->withSession(['admin_auth' => true])->get('/admin/content')->assertSee('value="2026-12-20"', false);

        $this->withSession(['admin_auth' => true])->post('/admin/content/settings', [
            'whatsapp' => '96556551112', 'phone' => '96556551112', 'address_ar' => 'الكويت', 'gift_code_kwd' => '10',
            'dr_tariq_thursday' => '1', 'psych_soon' => '1',
            'dr_tariq_days' => ['2027-01-12', '', '2027-01-10', '2027-01-11', '2027-01-10'],
        ])->assertSessionHas('ok');
        $this->assertSame('2027-01-10,2027-01-11,2027-01-12', SiteSetting::current()['dr_tariq_days']);

        $this->withSession(['admin_auth' => true])->post('/admin/content/settings', [
            'whatsapp' => '96556551112', 'phone' => '96556551112', 'address_ar' => 'الكويت', 'dr_tariq_days' => ['12/01/2027'],
        ])->assertSessionHasErrors('dr_tariq_days.0');
    }
}
