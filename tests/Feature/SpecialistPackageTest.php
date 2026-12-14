<?php

namespace Tests\Feature;

use App\Models\CourseRegistration;
use App\Models\DiscountCode;
use App\Models\SiteSetting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

/** Five sessions with a specialist for 200 KD, paid with deema, with the policies accepted before paying. */
class SpecialistPackageTest extends TestCase
{
    use RefreshDatabase;

    private const REF = 'pkg-order-ref-1';

    protected function setUp(): void
    {
        parent::setUp();
        config([
            'services.deema.api_key' => 'deema-key',
            'services.deema.base_url' => 'https://deema.test',
            'services.deema.webhook_header' => 'X-Deema-Secret',
            'services.deema.webhook_secret' => 'shh',
            'services.center.url' => null,
        ]);
        $this->withoutMiddleware(\Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class);
    }

    private function fakeDeema(string $status = 'fully_captured', float $amount = 200): void
    {
        Http::fake([
            'deema.test/api/merchant/v1/purchase' => Http::response(['data' => [
                'order_reference' => self::REF, 'redirect_link' => 'https://pay.deema.test/?order_reference=' . self::REF,
            ]]),
            'deema.test/api/merchant/v1/purchase/' . self::REF . '/retrieve_by_reference' => Http::response(['data' => [
                'deema_order_id' => 91, 'order_reference' => self::REF, 'status' => $status, 'amount' => $amount, 'currency_code' => 'KWD',
            ]]),
        ]);
    }

    private function subscribe(array $extra = [])
    {
        return $this->post('/consultations/package', array_filter($extra + ['name' => 'Sara', 'phone' => '+965 5556 6161', 'area' => 'family', 'agree' => '1'], fn ($v) => $v !== null));
    }

    public function test_the_page_shows_the_price_the_installments_and_the_policies_before_paying(): void
    {
        $this->get('/consultations/package')->assertOk()
            ->assertSee('خمس جلسات مع أخصائي')
            ->assertSee('بسعر أربع')
            ->assertSee('200')
            ->assertSee('4 دفعات × 50 د.ك')
            ->assertSee('قبل الدفع: الشروط والخصوصية')
            ->assertSee('سياسة الخصوصية')
            ->assertSee('سياسة الإلغاء')
            ->assertSee('التأخر أكثر من 15 دقيقة')
            ->assertSee('name="agree" value="1" required', false)
            ->assertSee('تابع للتقسيط مع deema');
    }

    public function test_the_policies_on_the_checkout_are_the_same_text_as_the_policies_page(): void
    {
        $sharing = \App\Support\Policies::sections(true)['privacy']['items'][2][1][0];
        $this->assertStringContainsString('deema', $sharing);

        $this->get('/policies')->assertOk()->assertSee($sharing)->assertSee('باقات الجلسات')->assertSee('آخر تحديث: ديسمبر 2026');
        $this->get('/consultations/package')->assertSee($sharing);
    }

    public function test_paying_is_refused_until_the_policies_are_accepted(): void
    {
        Http::fake();
        $this->from('/consultations/package')->subscribe(['agree' => null])
            ->assertRedirect('/consultations/package')
            ->assertSessionHasErrors(['agree' => 'اقرأ الشروط والسياسات ثم ضع علامة الموافقة لتكمل.']);

        $this->assertSame(0, CourseRegistration::count());
        Http::assertNothingSent();
    }

    public function test_subscribing_sends_200_to_deema_and_marks_paid_on_return(): void
    {
        Mail::fake();
        config(['app.admin_notify_email' => 'admin@example.test']);
        SiteSetting::setMany(['gift_code_kwd' => '10']);
        $this->fakeDeema();

        $this->subscribe()->assertRedirect('https://pay.deema.test/?order_reference=' . self::REF);

        $reg = CourseRegistration::first();
        $this->assertSame('pkg-specialist-5', $reg->course_key);
        $this->assertSame('55566161', $reg->phone);
        $this->assertSame('أسرية أو زوجية', $reg->customer_note);
        $this->assertNotNull($reg->terms_accepted_at);
        $this->assertEquals(200, $reg->final_amount);
        $this->assertSame('deema', $reg->payment_method);
        Http::assertSent(fn ($r) => $r->url() === 'https://deema.test/api/merchant/v1/purchase'
            && $r['amount'] == 200 && $r['merchant_order_id'] === 'PKG-' . $reg->id);

        $returnUrl = Http::recorded()->first()[0]['merchant_urls']['success'];
        $this->followingRedirects()->get($returnUrl)->assertOk()
            ->assertSee('اشتراكك في الباقة مؤكد')
            ->assertSee('باقة 5 جلسات مع أخصائي')
            ->assertDontSee('مفاجأة إلك');

        $reg->refresh();
        $this->assertSame('paid', $reg->status);
        // Packages earn no gift code
        $this->assertSame(0, DiscountCode::count());
    }

    public function test_a_deema_order_that_is_not_completed_shows_try_again(): void
    {
        $this->fakeDeema('declined');
        $this->subscribe();
        $returnUrl = Http::recorded()->first()[0]['merchant_urls']['success'];

        $reg = CourseRegistration::first();
        $this->get($returnUrl)->assertOk()->assertSee('لم يكتمل الدفع')
            ->assertSee(\App\Http\Controllers\CourseRegistrationController::resumeUrl($reg), false);
        $this->assertSame('failed', $reg->fresh()->status);
    }

    public function test_the_complete_payment_link_opens_a_new_deema_payment_without_the_form(): void
    {
        $this->fakeDeema('pending');
        $this->subscribe();
        $reg = CourseRegistration::first();
        $link = \App\Http\Controllers\CourseRegistrationController::resumeUrl($reg);

        // The team has the link in the admin, and the follow-up WhatsApp message carries it
        $this->withSession(['admin_auth' => true])->get('/admin/registrations')->assertSee('رابط إكمال الدفع')->assertSee($link, false);

        $this->get($link)->assertRedirect('https://pay.deema.test/?order_reference=' . self::REF);

        // It first checked the earlier order, then opened a new one for the same 200, same registration
        Http::assertSent(fn ($r) => str_ends_with($r->url(), '/retrieve_by_reference'));
        $this->assertSame(2, collect(Http::recorded())->filter(fn ($pair) => $pair[0]->url() === 'https://deema.test/api/merchant/v1/purchase'
            && $pair[0]['amount'] == 200 && $pair[0]['merchant_order_id'] === 'PKG-' . $reg->id)->count());
        $this->assertSame(1, CourseRegistration::count());
        $this->assertSame('pending', $reg->fresh()->status);
        $this->assertStringContainsString('رقم دفع سابق: ' . self::REF, $reg->fresh()->admin_notes);

        // A wrong key does nothing
        $this->get('/pay/' . $reg->id . '?sig=nope')->assertNotFound();
    }

    public function test_the_link_does_not_charge_twice_when_the_earlier_payment_went_through(): void
    {
        $this->fakeDeema('fully_captured');
        $this->subscribe();
        $reg = CourseRegistration::first();

        $this->get(\App\Http\Controllers\CourseRegistrationController::resumeUrl($reg))
            ->assertRedirect(route('registration.done', $reg->fresh()->review_token));

        $this->assertSame('paid', $reg->fresh()->status);
        $this->assertSame(1, collect(Http::recorded())->filter(fn ($pair) => $pair[0]->url() === 'https://deema.test/api/merchant/v1/purchase')->count());
    }

    public function test_the_webhook_confirms_a_package_too(): void
    {
        $this->fakeDeema();
        $this->subscribe();

        $this->postJson('/webhooks/deema', ['order_ref' => self::REF], ['X-Deema-Secret' => 'shh'])->assertOk();
        $this->assertSame('paid', CourseRegistration::first()->status);
    }

    public function test_without_deema_connected_the_request_is_kept_and_the_customer_is_sent_to_whatsapp(): void
    {
        config(['services.deema.api_key' => null]);
        Http::fake();

        $this->get('/consultations/package')->assertSee('أرسل طلب الاشتراك')->assertDontSee('تابع للتقسيط مع deema');

        $response = $this->subscribe();
        $reg = CourseRegistration::first();
        $response->assertRedirect();
        $this->assertStringContainsString('/consultations/package/received/' . $reg->id . '?sig=', $response->headers->get('Location'));
        Http::assertNothingSent();

        $this->get($response->headers->get('Location'))->assertOk()
            ->assertSee('وصل طلبك')
            ->assertSee('رابط التقسيط من deema');
        $this->assertSame('pending', $reg->status);

        // The link can't be guessed
        $this->get('/consultations/package/received/' . $reg->id . '?sig=nope')->assertNotFound();

        // The team sees it in the follow-up list, with what the customer chose
        $this->withSession(['admin_auth' => true])->get('/admin/registrations?status=followup')
            ->assertSee('باقة 5 جلسات مع أخصائي')
            ->assertSee('أسرية أو زوجية')
            ->assertSee('وافق على الشروط قبل الدفع');
    }

    public function test_a_paid_package_tells_the_admin_to_enter_it_in_the_center_system_by_hand(): void
    {
        config(['services.center.url' => 'https://center.test', 'services.center.token' => 't']);
        Http::fake();

        $reg = CourseRegistration::create([
            'course_key' => 'pkg-specialist-5', 'name' => 'Sara', 'phone' => '55566161',
            'original_amount' => 200, 'discount_amount' => 0, 'final_amount' => 200,
        ]);
        $reg->markPaid('91', 'deema');

        Http::assertNothingSent();
        $this->assertStringContainsString('باقة جلسات', $reg->fresh()->center_error);
    }

    public function test_the_consultations_page_leads_to_the_package(): void
    {
        $this->get('/consultations')->assertOk()
            ->assertSee('id="package"', false)
            ->assertSee('بسعر أربع')
            ->assertSee(route('package.show'), false)
            ->assertSee('وباقة 5 جلسات مع أخصائي بـ 200 د.ك');

        $this->get('/sitemap.xml')->assertSee(route('package.show'), false);
    }
}
