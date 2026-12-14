<?php

namespace Tests\Feature;

use App\Http\Controllers\CourseRegistrationController;
use App\Models\CourseRegistration;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/** The "complete your payment" link for a course started with card (MyFatoorah). */
class ResumePaymentTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.myfatoorah.api_key' => 'k', 'services.myfatoorah.base_url' => 'https://mf.test', 'services.center.url' => null]);
        $this->withoutMiddleware(\Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class);
    }

    private function fakeMyFatoorah(string $status): void
    {
        Http::fake([
            'mf.test/v2/SendPayment' => Http::response(['IsSuccess' => true, 'Data' => ['InvoiceId' => 7, 'InvoiceURL' => 'https://pay.test/7']]),
            'mf.test/v2/GetPaymentStatus' => Http::response(['IsSuccess' => true, 'Data' => [
                'InvoiceId' => 7, 'InvoiceStatus' => $status, 'InvoiceValue' => 30,
                'InvoiceTransactions' => [['PaymentId' => 'p1', 'PaymentGateway' => 'KNET']],
            ]]),
        ]);
    }

    public function test_an_unpaid_course_registration_gets_a_new_card_payment_page(): void
    {
        $this->fakeMyFatoorah('Pending');
        $this->post('/register/anger-management', ['name' => 'Test', 'phone' => '55566161'])->assertRedirect('https://pay.test/7');
        $reg = CourseRegistration::first();

        $this->get(CourseRegistrationController::resumeUrl($reg))->assertRedirect('https://pay.test/7');

        $this->assertSame(1, CourseRegistration::count());
        $this->assertSame(2, collect(Http::recorded())->filter(fn ($p) => str_ends_with($p[0]->url(), '/SendPayment') && $p[0]['InvoiceValue'] == 30)->count());
    }

    public function test_a_card_payment_that_went_through_is_not_charged_again(): void
    {
        $this->fakeMyFatoorah('Paid');
        $this->post('/register/anger-management', ['name' => 'Test', 'phone' => '55566161']);
        $reg = CourseRegistration::first();

        $this->get(CourseRegistrationController::resumeUrl($reg))->assertRedirect(route('registration.done', $reg->fresh()->review_token));
        $this->assertSame('paid', $reg->fresh()->status);
    }

    public function test_an_ended_course_sends_to_its_page_instead_of_charging(): void
    {
        $this->fakeMyFatoorah('Pending');
        $this->post('/register/anger-management', ['name' => 'Test', 'phone' => '55566161']);
        $reg = CourseRegistration::first();

        $this->travelTo('2026-11-15 12:00:00');
        $this->get(CourseRegistrationController::resumeUrl($reg))->assertRedirect(route('course.register', 'anger-management'));
        $this->assertSame(1, collect(Http::recorded())->filter(fn ($p) => str_ends_with($p[0]->url(), '/SendPayment'))->count());
    }
}
