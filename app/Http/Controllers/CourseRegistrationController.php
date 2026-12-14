<?php

namespace App\Http\Controllers;

use App\Models\CourseBundle;
use App\Models\CourseOffer;
use App\Models\CourseRegistration;
use App\Models\DiscountCode;
use App\Services\Deema;
use App\Services\MyFatoorah;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class CourseRegistrationController extends Controller
{
    private const CODE_ERRORS = [
        'not_found'    => ['ar' => 'كود الخصم غير صحيح', 'en' => 'Invalid discount code'],
        'inactive'     => ['ar' => 'كود الخصم غير مفعّل', 'en' => 'This discount code is not active'],
        'wrong_course' => ['ar' => 'كود الخصم غير صالح لهذه الدورة', 'en' => 'This code is not valid for this course'],
        'expired'      => ['ar' => 'انتهت صلاحية كود الخصم', 'en' => 'This discount code has expired'],
        'used_up'      => ['ar' => 'تم استنفاد كود الخصم', 'en' => 'This discount code has been fully used'],
        'in_use'       => ['ar' => 'هذا الكود قيد الاستخدام في عملية دفع ثانية الآن — جرّب بعد ساعتين أو كلّمنا عالواتساب', 'en' => 'This code is being used in another checkout right now — try again in two hours or contact us on WhatsApp'],
        'own_code'     => ['ar' => 'هذا كود الإحالة الخاص بك — شاركه مع أصدقائك ليحصلوا على الخصم', 'en' => 'This is your own referral code — share it with friends'],
        'not_yours'    => ['ar' => 'هذا الكود شخصي لصاحبه — سجّل بنفس رقم الهاتف اللي أخذت عليه الكود', 'en' => 'This personal code only works with the phone number it was issued to'],
    ];

    /** The session package sold on the consultations page (config/center.php "packages"). */
    public const PACKAGE = 'pkg-specialist-5';

    /** What the package sessions are about, chosen on the form (helps the team pick the specialist). */
    public const PACKAGE_AREAS = [
        'family'    => ['ar' => 'أسرية أو زوجية', 'en' => 'Family or marital'],
        'parenting' => ['ar' => 'تربوية', 'en' => 'Parenting'],
        'social'    => ['ar' => 'اجتماعية', 'en' => 'Social'],
        'self'      => ['ar' => 'تطوير الذات', 'en' => 'Self-development'],
        'unsure'    => ['ar' => 'لست متأكداً، ساعدوني أختار', 'en' => 'Not sure, help me choose'],
    ];

    public function __construct(private MyFatoorah $myFatoorah, private Deema $deema) {}

    /** Five sessions with a specialist, paid with deema; the policies are shown and accepted before paying. */
    public function showPackage()
    {
        $package = CourseRegistration::package(self::PACKAGE);
        abort_unless($package, 404);

        return view('package-register', [
            'package'      => $package,
            'packageKey'   => self::PACKAGE,
            'areas'        => self::PACKAGE_AREAS,
            'deemaEnabled' => $this->deema->enabled(),
        ]);
    }

    public function storePackage(Request $request)
    {
        $package = CourseRegistration::package(self::PACKAGE);
        abort_unless($package, 404);

        $data = $request->validate([
            'name'  => 'required|string|max:120',
            'phone' => ['required', 'string', 'regex:/^\+?[0-9\s\-]{8,16}$/'],
            'email' => 'nullable|email|max:150',
            'area'  => ['nullable', \Illuminate\Validation\Rule::in(array_keys(self::PACKAGE_AREAS))],
            'agree' => 'accepted',
        ], [
            'agree.accepted' => $this->t('اقرأ الشروط والسياسات ثم ضع علامة الموافقة لتكمل.', 'Please read the terms and policies, then tick the box to continue.'),
        ]);

        $price = round((float) $package['price'], 3);
        $registration = CourseRegistration::create([
            'course_key'        => self::PACKAGE,
            'name'              => $data['name'],
            'phone'             => $this->localMobile($data['phone']),
            'email'             => $data['email'] ?? null,
            'customer_note'     => isset($data['area']) ? self::PACKAGE_AREAS[$data['area']]['ar'] : null,
            'original_amount'   => $price,
            'discount_amount'   => 0,
            'final_amount'      => $price,
            'payment_method'    => 'deema',
            'terms_accepted_at' => now(),
        ] + array_filter(session('visit_source', []), fn ($v) => $v !== null));

        if ($this->deema->enabled()) {
            return $this->payWithDeema($registration);
        }

        // deema is not connected on the site yet: the request is kept, and the team sends the deema link on WhatsApp
        return redirect()->route('package.received', ['registration' => $registration->id, 'sig' => self::deemaSignature($registration)]);
    }

    /** "Your request arrived" page, when the package was requested while deema is not connected. */
    public function packageReceived(Request $request, CourseRegistration $registration)
    {
        abort_unless($registration->isPackage() && hash_equals(self::deemaSignature($registration), (string) $request->query('sig')), 404);

        return $registration->status === 'paid'
            ? redirect()->route('registration.done', $registration->review_token)
            : $this->packageResult($registration, 'received');
    }

    /** "Complete your payment" link for an unpaid registration: the team sends it on WhatsApp. */
    public static function resumeUrl(CourseRegistration $registration): string
    {
        return route('payment.resume', ['registration' => $registration->id, 'sig' => self::resumeSignature($registration)]);
    }

    private static function resumeSignature(CourseRegistration $registration): string
    {
        return hash_hmac('sha256', 'resume:' . $registration->id, config('app.key'));
    }

    /**
     * The customer left the payment page: this link opens a new payment for the same registration
     * (same amount, same way of paying), without filling the form again. If the earlier payment went
     * through in the meantime, it says so instead of charging twice.
     */
    public function resumePayment(Request $request, CourseRegistration $registration)
    {
        abort_unless(hash_equals(self::resumeSignature($registration), (string) $request->query('sig')), 404);

        $done = fn () => redirect()->route('registration.done', $registration->review_token);
        if ($registration->status === 'paid') {
            return $done();
        }

        $page = match (true) {
            $registration->isPackage()      => route('package.show'),
            (bool) $registration->bundle_key => route('bundle.register', $registration->bundle_key),
            default                          => route('course.register', $registration->course_key),
        };

        // A course that has ended or filled up can't be paid for any more: its page explains
        if (!$registration->isPackage() && !$registration->group()->every(fn ($r) => ($o = CourseOffer::findActive($r->course_key)) && !$o->toOfferArray()['is_full'])) {
            return redirect($page);
        }

        // Paid on the earlier payment page after all?
        if ($registration->invoice_id) {
            try {
                if ($registration->payment_method === 'deema') {
                    self::applyDeemaStatus($registration, $this->deema->order($registration->invoice_id));
                } else {
                    $status = $this->myFatoorah->getPaymentStatus($registration->invoice_id, 'InvoiceId');
                    if (($status['InvoiceStatus'] ?? null) === 'Paid') {
                        self::applyStatus($registration, $status);
                    }
                }
            } catch (\Throwable $e) {
                Log::warning('resume: earlier payment lookup failed', ['registration' => $registration->id, 'error' => $e->getMessage()]);
            }
            if ($registration->status === 'paid') {
                return $done();
            }
        }

        // Keep the earlier reference where the team can see it, in case that payment is completed later
        foreach ($registration->group() as $row) {
            $row->update([
                'status'      => 'pending',
                'admin_notes' => $row->invoice_id ? trim($row->admin_notes . "\nرقم دفع سابق: " . $row->invoice_id) : $row->admin_notes,
            ]);
        }
        $registration->refresh();

        if ($registration->payment_method === 'deema') {
            return $this->deema->enabled()
                ? $this->payWithDeema($registration, $page)
                : redirect($page);
        }

        return $this->payWithCard($registration, $registration->group()->map(fn ($r) => [
            'ItemName'  => $r->offer()['title'][app()->getLocale()] ?? $r->course_key,
            'Quantity'  => 1,
            'UnitPrice' => (float) $r->final_amount,
        ])->values()->all(), $page);
    }

    private function packageResult(CourseRegistration $registration, string $state)
    {
        return view('package-result', [
            'registration' => $registration,
            'package'      => CourseRegistration::package($registration->course_key),
            'state'        => $state, // paid | failed | received
        ]);
    }

    public function show(string $offerKey)
    {
        if (!CourseOffer::findActive($offerKey)) {
            return $this->ended($offerKey);
        }

        $offer = $this->offerOrFail($offerKey);
        $deemaEnabled = $this->deema->enabled() && $offer['show_installments'];

        return view('course-register', compact('offer', 'offerKey', 'deemaEnabled'));
    }

    /**
     * A course that has been held or closed: old links (posters, ads, Google) get a clear
     * "this course has ended" page with "notify me" instead of a 404. Served as 200 with
     * noindex (set in the view) rather than 410, because the same link comes back to life if
     * the course is reopened with a new date. Registering and paying for it stay blocked.
     */
    private function ended(string $offerKey)
    {
        $course = CourseOffer::where('slug', $offerKey)->first();
        abort_unless($course, 404);

        return view('course-ended', [
            'offer'    => $course->toOfferArray(),
            'offerKey' => $offerKey,
            'held'     => $course->date->lt(today()),
            'upcoming' => CourseOffer::upcoming()->map->toOfferArray(),
        ]);
    }

    public function checkCode(Request $request, string $offerKey)
    {
        $offer = $this->offerOrFail($offerKey);
        $request->validate(['code' => 'required|string|max:40', 'phone' => 'nullable|string|max:20']);

        $quote = $this->quote($offerKey, $offer, $request->code, $request->filled('phone') ? $this->localMobile($request->phone) : null);

        if ($quote['error']) {
            return response()->json(['ok' => false, 'message' => $quote['error']], 422);
        }

        return response()->json([
            'ok'       => true,
            'original' => $quote['original'],
            'discount' => $quote['discount'],
            'final'    => $quote['final'],
        ]);
    }

    public function store(Request $request, string $offerKey)
    {
        $offer = $this->offerOrFail($offerKey);

        $data = $request->validate([
            'name'  => 'required|string|max:120',
            'phone' => ['required', 'string', 'regex:/^\+?[0-9\s\-]{8,16}$/'],
            'email' => 'nullable|email|max:150',
            'code'  => 'nullable|string|max:40',
            'method' => 'nullable|in:card,deema',
        ]);
        $data['phone'] = $this->localMobile($data['phone']);

        if ($offer['is_full']) {
            return back()->withInput()->withErrors(['payment' => $this->t(
                'اكتمل العدد في هذه الدورة. اترك رقمك وسنبلغك بالموعد القادم.',
                'This course is full. Leave your number and we will tell you about the next date.'
            )]);
        }

        $quote = $this->quote($offerKey, $offer, $data['code'] ?? null, $data['phone']);
        $owner = $quote['code']?->owner;
        $reason = match (true) {
            $quote['error'] !== null || !$owner                                     => null,
            $quote['code']->kind === 'self' && $owner->phone !== $data['phone']     => 'not_yours',
            $quote['code']->kind === 'referral' && $owner->phone === $data['phone'] => 'own_code',
            default                                                                 => null,
        };
        if ($reason) {
            $quote['error'] = self::CODE_ERRORS[$reason][app()->getLocale()] ?? self::CODE_ERRORS[$reason]['ar'];
        }
        if ($quote['error']) {
            return back()->withInput()->withErrors(['code' => $quote['error']]);
        }

        $registration = CourseRegistration::create([
            'course_key'       => $offerKey,
            'name'             => $data['name'],
            'phone'            => $data['phone'],
            'email'            => $data['email'] ?? null,
            'discount_code_id' => $quote['code']?->id,
            'discount_code'    => $quote['code']?->code,
            'original_amount'  => $quote['original'],
            'discount_amount'  => $quote['discount'],
            'final_amount'     => $quote['final'],
        ] + array_filter(session('visit_source', []), fn ($v) => $v !== null));

        // 100% discount: nothing to charge
        if ($quote['final'] <= 0) {
            $registration->markPaid(null, 'discount');
            return redirect()->route('registration.done', $registration->review_token);
        }

        if (($data['method'] ?? null) === 'deema' && $offer['show_installments'] && $this->deema->enabled()) {
            return $this->payWithDeema($registration);
        }

        return $this->payWithCard($registration, [[
            'ItemName'  => $offer['title'][app()->getLocale()] ?? $offer['title']['ar'],
            'Quantity'  => 1,
            'UnitPrice' => $quote['final'],
        ]]);
    }

    /** Both November courses (or any bundle) in one payment: one registration per course. */
    public function showBundle(string $bundleKey)
    {
        $bundle = CourseBundle::findOpen($bundleKey);
        abort_unless($bundle, 404);

        $courses = $bundle->courses()->map->toOfferArray();
        $deemaEnabled = $this->deema->enabled() && $courses->every(fn ($c) => $c['show_installments']);

        return view('course-bundle-register', compact('bundle', 'courses', 'deemaEnabled'));
    }

    public function storeBundle(Request $request, string $bundleKey)
    {
        $bundle = CourseBundle::findOpen($bundleKey);
        if (!$bundle) {
            return redirect()->route('courses')->withErrors(['payment' => $this->t('العرض انتهى أو اكتمل العدد.', 'This offer has ended or is full.')]);
        }

        $data = $request->validate([
            'name'   => 'required|string|max:120',
            'phone'  => ['required', 'string', 'regex:/^\+?[0-9\s\-]{8,16}$/'],
            'email'  => 'nullable|email|max:150',
            'method' => 'nullable|in:card,deema',
        ]);
        $data['phone'] = $this->localMobile($data['phone']);

        $courses = $bundle->courses();
        $shares  = $bundle->shares();
        $group   = (string) \Illuminate\Support\Str::uuid();
        $source  = array_filter(session('visit_source', []), fn ($v) => $v !== null);

        $rows = \Illuminate\Support\Facades\DB::transaction(fn () => $courses->map(fn (CourseOffer $c) => CourseRegistration::create([
            'course_key'      => $c->slug,
            'name'            => $data['name'],
            'phone'           => $data['phone'],
            'email'           => $data['email'] ?? null,
            'original_amount' => round((float) $c->price, 3),
            'discount_amount' => round((float) $c->price - $shares[$c->slug], 3),
            'final_amount'    => $shares[$c->slug],
            'bundle_key'      => $bundle->slug,
            'bundle_group'    => $group,
        ] + $source)));

        $first = $rows->first();
        $deemaOk = $courses->every(fn ($c) => $c->show_installments) && $this->deema->enabled();

        if (($data['method'] ?? null) === 'deema' && $deemaOk) {
            return $this->payWithDeema($first);
        }

        return $this->payWithCard($first, $courses->map(fn (CourseOffer $c) => [
            'ItemName'  => $c->toOfferArray()['title'][app()->getLocale()] ?? $c->title_ar,
            'Quantity'  => 1,
            'UnitPrice' => $shares[$c->slug],
        ])->values()->all());
    }

    /** One MyFatoorah invoice for the registration (or its whole bundle). */
    private function payWithCard(CourseRegistration $registration, array $items, ?string $onError = null)
    {
        $group = $registration->group();

        try {
            $invoice = $this->myFatoorah->sendPayment([
                'InvoiceValue'       => $registration->amountDue(),
                'CustomerName'       => $registration->name,
                'CustomerEmail'      => $registration->email,
                'MobileCountryCode'  => '+965',
                'CustomerMobile'     => $registration->phone,
                'CustomerReference'  => (string) $registration->id,
                'Language'           => app()->getLocale() === 'ar' ? 'AR' : 'EN',
                'CallBackUrl'        => route('payment.callback'),
                'ErrorUrl'           => route('payment.callback'),
                'InvoiceItems'       => $items,
            ]);
        } catch (\Throwable $e) {
            Log::error('MyFatoorah SendPayment error', ['registration' => $registration->id, 'error' => $e->getMessage()]);
            $group->each->update(['status' => 'failed']);

            return ($onError ? redirect($onError) : back())->withInput()->withErrors(['payment' => $this->t(
                'تعذّر إنشاء رابط الدفع حالياً، حاول مرة أخرى أو تواصل معنا عبر واتساب.',
                'Could not create the payment link right now. Please try again or contact us on WhatsApp.'
            )]);
        }

        $group->each->update(['invoice_id' => (string) $invoice['InvoiceId']]);

        return redirect()->away($invoice['InvoiceURL']);
    }

    /** MyFatoorah redirects here (success and error) with ?paymentId=... */
    public function callback(Request $request)
    {
        $paymentId = (string) $request->query('paymentId', '');
        abort_if($paymentId === '', 404);

        try {
            $status = $this->myFatoorah->getPaymentStatus($paymentId, 'PaymentId');
        } catch (\Throwable $e) {
            Log::error('MyFatoorah GetPaymentStatus error', ['paymentId' => $paymentId, 'error' => $e->getMessage()]);
            abort(502);
        }

        $registration = CourseRegistration::where('invoice_id', (string) $status['InvoiceId'])->firstOrFail();
        $this->applyStatus($registration, $status, $paymentId);

        return $registration->status === 'paid'
            ? redirect()->route('registration.done', $registration->review_token)
            : $this->result($registration);
    }

    private function payWithDeema(CourseRegistration $registration, ?string $onError = null)
    {
        $group = $registration->group();
        $group->each->update(['payment_method' => 'deema']);
        $returnUrl = route('payment.deema.return', ['registration' => $registration->id, 'sig' => self::deemaSignature($registration)]);

        try {
            $prefix = match (true) {
                (bool) $registration->bundle_group => 'BND-',
                $registration->isPackage()         => 'PKG-',
                default                            => 'REG-',
            };
            $order = $this->deema->createPurchase($registration->amountDue(), $prefix . $registration->id, $returnUrl, $returnUrl);
        } catch (\Throwable $e) {
            Log::error('deema purchase error', ['registration' => $registration->id, 'error' => $e->getMessage()]);
            $group->each->update(['status' => 'failed']);

            return ($onError ? redirect($onError) : back())->withInput()->withErrors(['payment' => $registration->isPackage()
                ? $this->t('تعذّر الوصول إلى deema حالياً. حاول بعد قليل أو تواصل معنا عبر واتساب.', 'Could not reach deema right now. Please try again shortly or contact us on WhatsApp.')
                : $this->t('تعذّر التقسيط عبر deema حالياً. جرّب الدفع بالبطاقة أو تواصل معنا عبر واتساب.', 'Could not start deema installments right now. Try paying by card or contact us on WhatsApp.'),
            ]);
        }

        $group->each->update(['invoice_id' => (string) $order['order_reference']]);

        return redirect()->away($order['redirect_link']);
    }

    /** deema sends the customer back here (success and failure). */
    public function deemaReturn(Request $request, CourseRegistration $registration)
    {
        abort_unless(
            $registration->payment_method === 'deema' && $registration->invoice_id
                && hash_equals(self::deemaSignature($registration), (string) $request->query('sig')),
            404
        );

        if ($registration->status !== 'paid') {
            try {
                self::applyDeemaStatus($registration, $this->deema->order($registration->invoice_id));
            } catch (\Throwable $e) {
                Log::error('deema order lookup error', ['registration' => $registration->id, 'error' => $e->getMessage()]);
            }
        }

        return $registration->status === 'paid'
            ? redirect()->route('registration.done', $registration->review_token)
            : $this->result($registration);
    }

    /** deema calls this whenever an order's status changes. */
    public function deemaWebhook(Request $request)
    {
        $secret = (string) config('services.deema.webhook_secret');
        $given  = (string) $request->header(config('services.deema.webhook_header'));
        abort_unless($secret !== '' && hash_equals($secret, $given), 401);

        $reference    = (string) $request->input('order_ref');
        $registration = $reference === '' ? null
            : CourseRegistration::where('invoice_id', $reference)->where('payment_method', 'deema')->first();

        if (!$registration) {
            Log::warning('deema webhook for unknown order', $request->only('order_ref', 'merchant_order_ref', 'status'));
            return response()->json(['received' => true]);
        }

        // Don't trust the body: ask deema for the order's real status
        try {
            self::applyDeemaStatus($registration, $this->deema->order($reference));
        } catch (\Throwable $e) {
            Log::error('deema webhook lookup error', ['registration' => $registration->id, 'error' => $e->getMessage()]);
            return response()->json(['received' => false], 503); // deema retries
        }

        return response()->json(['received' => true]);
    }

    /** Updates a registration from a deema order. Shared with the webhook and the admin "verify" button. */
    public static function applyDeemaStatus(CourseRegistration $registration, array $order): void
    {
        $status = $order['status'] ?? null;
        $isPaid = in_array($status, Deema::PAID, true)
            && (float) ($order['amount'] ?? 0) + 0.001 >= $registration->amountDue();

        foreach ($registration->group() as $row) {
            if ($isPaid) {
                $row->markPaid((string) ($order['deema_order_id'] ?? $row->invoice_id), 'deema');
            } elseif (in_array($status, Deema::FAILED, true) && $row->status !== 'paid') {
                $row->update(['status' => 'failed']);
            } elseif ($row->status === 'paid' && str_ends_with((string) $status, 'refunded')) {
                Log::info('deema order refunded', ['registration' => $row->id, 'status' => $status]);
            }
        }
        $registration->refresh();
    }

    /** Unguessable key for the deema return link, so registration ids can't be browsed. */
    private static function deemaSignature(CourseRegistration $registration): string
    {
        return hash_hmac('sha256', 'deema-return:' . $registration->id, config('app.key'));
    }

    public function done(string $token)
    {
        $registration = CourseRegistration::where('review_token', $token)->where('status', 'paid')->firstOrFail();

        return $this->result($registration);
    }

    /**
     * Updates a registration from a GetPaymentStatus response. Shared with the admin "verify" button.
     */
    public static function applyStatus(CourseRegistration $registration, array $status, ?string $paymentId = null): void
    {
        $transactions = collect($status['InvoiceTransactions'] ?? []);
        $transaction  = ($paymentId ? $transactions->firstWhere('PaymentId', $paymentId) : null) ?? $transactions->last();

        $isPaid = ($status['InvoiceStatus'] ?? null) === 'Paid'
            && (float) ($status['InvoiceValue'] ?? 0) + 0.001 >= $registration->amountDue();

        foreach ($registration->group() as $row) {
            if ($isPaid) {
                $row->markPaid($transaction['PaymentId'] ?? $paymentId, $transaction['PaymentGateway'] ?? null);
            } elseif ($row->status !== 'paid') {
                $row->update(['status' => 'failed', 'payment_id' => $paymentId]);
            }
        }
        $registration->refresh();
    }

    private function result(CourseRegistration $registration)
    {
        if ($registration->isPackage()) {
            return $this->packageResult($registration, $registration->status === 'paid' ? 'paid' : 'failed');
        }

        return view('course-register-result', [
            'registration' => $registration,
            'offer'        => $registration->offer(),
            'group'        => $registration->group(),
        ]);
    }

    /** @return array{original: float, discount: float, final: float, code: ?DiscountCode, error: ?string} */
    private function quote(string $offerKey, array $offer, ?string $code, ?string $phone = null): array
    {
        $original = round((float) $offer['price'], 3);
        $quote = ['original' => $original, 'discount' => 0.0, 'final' => $original, 'code' => null, 'error' => null];

        if (blank($code)) {
            return $quote;
        }

        $discountCode = DiscountCode::findByCode($code);
        $reason = $discountCode ? $discountCode->unusableReason($offerKey, $phone) : 'not_found';

        if ($reason) {
            $quote['error'] = self::CODE_ERRORS[$reason][app()->getLocale()] ?? self::CODE_ERRORS[$reason]['ar'];
            return $quote;
        }

        $quote['code']     = $discountCode;
        $quote['discount'] = $discountCode->discountFor($original);
        $quote['final']    = round($original - $quote['discount'], 3);

        return $quote;
    }

    private function offerOrFail(string $offerKey): array
    {
        $offer = CourseOffer::findActive($offerKey);
        abort_unless($offer, 404);

        return $offer->toOfferArray();
    }

    /** MyFatoorah wants the number without the country code (max 11 digits). */
    private function localMobile(string $phone): string
    {
        $digits = preg_replace('/\D/', '', $phone);
        if (str_starts_with($digits, '00965')) $digits = substr($digits, 5);
        elseif (str_starts_with($digits, '965') && strlen($digits) > 8) $digits = substr($digits, 3);

        return substr($digits, 0, 11);
    }

    private function t(string $ar, string $en): string
    {
        return app()->getLocale() === 'ar' ? $ar : $en;
    }
}
