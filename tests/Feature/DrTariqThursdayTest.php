<?php

namespace Tests\Feature;

use App\Models\ConsultationBooking;
use App\Models\SiteSetting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class DrTariqThursdayTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-10-25 12:00:00');
        Cache::flush();
        config(['services.center.url' => 'https://center.test', 'services.center.token' => 'center-token']);
        $this->withoutMiddleware(\Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class);
        SiteSetting::setMany(['dr_tariq_days' => '']); // open booking (the December migration sets visit days)
    }

    public function test_open_booking_shows_on_the_homepage_and_consultations_page(): void
    {
        // Default: open booking, in person or by phone, in the four areas — no day, no countdown
        $this->get('/')->assertOk()->assertSee('id="dr-tariq"', false)
            ->assertSee('احجز استشارتك مع')->assertSee('اطلب موعد استشارتك')
            ->assertSee('الزوجية')->assertSee('التربوية')->assertSee('الاجتماعية')->assertSee('الحياتية')
            ->assertSee('المواعيد محدودة')
            ->assertDontSee('باقي على الموعد')->assertDontSee('name="topic"', false)->assertDontSee('بدون دفع');
        $this->get('/consultations')->assertOk()->assertSee('id="dr-tariq"', false);

        SiteSetting::setMany(['dr_tariq_thursday' => '0']);
        $this->get('/')->assertDontSee('id="dr-tariq"', false);
        $this->withSession(['admin_auth' => true])->get('/admin/content')->assertSee('أيام زيارة د. طارق');
    }

    public function test_set_visit_days_are_shown_and_the_box_hides_after_the_last(): void
    {
        SiteSetting::setMany(['dr_tariq_days' => '2026-10-29']);
        $this->get('/')->assertSee('اختر اليوم الأنسب لك')->assertSee('أيام الزيارة')->assertSee('value="2026-10-29"', false);

        $this->travelTo('2026-10-30 10:00:00');
        $this->get('/')->assertDontSee('id="dr-tariq"', false);

        // Clearing the days in the admin goes back to open booking
        $this->withSession(['admin_auth' => true])->post('/admin/content/settings', [
            'whatsapp' => '96555665161', 'phone' => '96599880140', 'address_ar' => 'الكويت', 'gift_code_kwd' => '10',
            'dr_tariq_thursday' => '1', 'dr_tariq_days' => ['', ''], 'psych_soon' => '1',
        ])->assertSessionHas('ok');
        $this->get('/')->assertSee('id="dr-tariq"', false)->assertSee('اطلب موعد استشارتك')->assertDontSee('اختر اليوم الأنسب لك');
    }

    public function test_a_request_is_saved_and_sent_to_the_center_system(): void
    {
        Http::fake(['center.test/*' => Http::response(['ok' => true, 'id' => 77])]);

        $this->postJson('/dr-tariq/request', ['name' => 'سارة', 'phone' => '+965 5111 2222', 'mode' => 'phone', 'notes' => 'بخصوص ابني'])
            ->assertOk()->assertJson(['ok' => true]);

        $b = ConsultationBooking::firstOrFail();
        $this->assertSame('dr_tariq', $b->kind);
        $this->assertSame('51112222', $b->phone);
        $this->assertSame(\App\Http\Controllers\DrTariqController::TOPIC, $b->problem_type);
        $this->assertSame('هاتفية', $b->mode);
        $this->assertSame(77, (int) $b->crm_task_id);

        Http::assertSent(fn ($r) => $r->url() === 'https://center.test/api/website/doctor-requests'
            && $r->hasHeader('X-Website-Token', 'center-token')
            && $r['request_id'] === $b->id && $r['name'] === 'سارة' && $r['phone'] === '51112222'
            && $r['topic'] === \App\Http\Controllers\DrTariqController::TOPIC && $r['mode'] === 'هاتفية' && $r['notes'] === 'بخصوص ابني');

        $this->withSession(['admin_auth' => true])->get('/admin/consultations')
            ->assertSee('موعد مع د. طارق')->assertSee('سارة')->assertSee('✓ وصل للكول سنتر');
    }

    public function test_only_the_phone_is_required_and_a_connection_problem_never_loses_the_request(): void
    {
        Http::fake(['center.test/*' => Http::response('down', 500)]);

        $this->postJson('/dr-tariq/request', ['mode' => 'in_person'])->assertStatus(422)->assertJsonValidationErrors('phone');
        $this->postJson('/dr-tariq/request', ['phone' => '55566161', 'mode' => 'x'])->assertJsonValidationErrors('mode');

        $this->postJson('/dr-tariq/request', ['phone' => '55566161', 'mode' => 'in_person'])->assertOk();
        $b = ConsultationBooking::firstOrFail();
        $this->assertNull($b->name);
        $this->assertNull($b->crm_task_id);
        $this->assertNotNull($b->crm_error);

        $this->withSession(['admin_auth' => true])->get('/admin/consultations')->assertSee('ما وصل للكول سنتر');
    }
}
