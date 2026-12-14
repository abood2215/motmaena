@extends('layouts.app')

{{-- After the package checkout. state: paid (deema confirmed), received (asked while deema is not connected:
     the team sends the deema link on WhatsApp) or failed (deema not completed). --}}
@php
    $lang = app()->getLocale() == 'ar' ? 'ar' : 'en';
    $isAr = $lang === 'ar';
    $t = fn ($ar, $en) => $isAr ? $ar : $en;
    $title = $package['title'][$lang] ?? $registration->course_key;
    $amount = rtrim(rtrim(number_format($registration->amountDue(), 3), '0'), '.');
    $quarter = rtrim(rtrim(number_format($registration->amountDue() / 4, 3), '0'), '.');
    $waText = $state === 'received'
        ? $t('مرحباً، أرسلت طلب اشتراك في ' . $title . ' (طلب رقم #' . $registration->id . ') وبدي رابط التقسيط من deema.', 'Hello, I sent a request for the ' . $title . ' (request #' . $registration->id . ') and would like the deema installment link.')
        : $t('مرحباً، بخصوص اشتراكي رقم #' . $registration->id . ' - ' . $title, 'Hello, about my subscription #' . $registration->id . ' - ' . $title);
    $wa = 'https://wa.me/' . $site['whatsapp'] . '?text=' . rawurlencode($waText);

    [$heading, $lede] = match ($state) {
        'paid'     => [$t('اشتراكك في الباقة مؤكد', 'Your package is confirmed'), $t('شكراً لثقتك. يتواصل معك فريق مطمئنة على الواتساب لاختيار الأخصائي وتحديد موعد جلستك الأولى.', 'Thank you. The Motmaena team will contact you on WhatsApp to choose your specialist and book your first session.')],
        'received' => [$t('وصل طلبك', 'Your request has arrived'), $t('نرسل لك رابط التقسيط من deema على الواتساب. بعد الدفعة الأولى نحدد معك الأخصائي وموعد جلستك الأولى.', 'We will send you the deema installment link on WhatsApp. After the first payment we agree your specialist and first session with you.')],
        default    => [$t('لم يكتمل الدفع', 'Payment was not completed'), $t('لم يكتمل التقسيط مع deema. يمكنك المحاولة مرة أخرى أو التواصل معنا.', 'The deema installment was not completed. You can try again or contact us.')],
    };
@endphp

@section('title', $heading . ' - ' . __('Motmaena Center'))

@section('content')
@include('partials.lx-styles')
<div class="lx" dir="{{ $isAr ? 'rtl' : 'ltr' }}">
<section class="lx-ivory py-14 sm:py-24">
    <div class="container mx-auto px-4 max-w-lg">
        <div class="lx-card p-7 sm:p-10 text-center shadow-[0_30px_60px_-45px_rgba(31,26,23,.45)]">
            <span class="lx-icon-ring !w-16 !h-16 mx-auto mb-6">
                @include('partials.lx-icon', ['i' => $state === 'failed' ? 'alert' : ($state === 'paid' ? 'check' : 'whatsapp'), 'class' => '!w-7 !h-7'])
            </span>
            <h1 class="lx-h2 mb-3">{{ $heading }}</h1>
            <p class="lx-text mb-8">{{ $lede }}</p>

            <div class="text-sm font-bold {{ $isAr ? 'text-right' : 'text-left' }} mb-8 border-t" style="border-color: var(--line)">
                <div class="flex justify-between gap-4 py-3 border-b" style="border-color: var(--line)"><span class="lx-muted">{{ $t('الباقة', 'Package') }}</span><span style="color: var(--ink)">{{ $title }}</span></div>
                @if($registration->customer_note)
                <div class="flex justify-between gap-4 py-3 border-b" style="border-color: var(--line)"><span class="lx-muted">{{ $t('مجال الجلسات', 'Area') }}</span><span style="color: var(--ink)">{{ $registration->customer_note }}</span></div>
                @endif
                <div class="flex justify-between gap-4 py-3 border-b" style="border-color: var(--line)"><span class="lx-muted">{{ $state === 'paid' ? $t('رقم الاشتراك', 'Subscription #') : $t('رقم الطلب', 'Request #') }}</span><span style="color: var(--ink)">#{{ $registration->id }}</span></div>
                <div class="flex justify-between gap-4 py-3 border-b" style="border-color: var(--line)"><span class="lx-muted">{{ $t('المبلغ', 'Amount') }}</span><span style="color: var(--ink)">{{ $amount }} {{ $t('د.ك', 'KWD') }} <span class="lx-muted font-semibold">· {{ $t('4 دفعات × ' . $quarter, '4 × ' . $quarter) }}</span></span></div>
            </div>

            <div class="flex flex-col sm:flex-row gap-3 justify-center">
                @if($state === 'failed')
                    <a href="{{ \App\Http\Controllers\CourseRegistrationController::resumeUrl($registration) }}" class="lx-btn lx-btn-primary">{{ $t('حاول مرة أخرى', 'Try again') }}</a>
                @endif
                <a href="{{ $wa }}" target="_blank" rel="noopener" class="lx-btn {{ $state === 'received' ? 'lx-btn-primary' : 'lx-btn-outline' }}">
                    @include('partials.lx-icon', ['i' => 'whatsapp', 'class' => '!w-5 !h-5 ' . ($state === 'received' ? '!stroke-white' : '')])
                    {{ $state === 'received' ? $t('أرسل لنا الآن على الواتساب', 'Message us on WhatsApp now') : $t('تواصل عبر واتساب', 'WhatsApp us') }}
                </a>
                <a href="{{ route('home') }}" class="lx-btn lx-btn-outline">{{ $t('الرئيسية', 'Home') }}</a>
            </div>
        </div>
    </div>
</section>
</div>
@if($state === 'paid')
<script>
    // Count the conversion once, even if the page is refreshed
    (function () {
        var key = 'purchase-tracked-{{ $registration->id }}';
        try { if (sessionStorage.getItem(key)) return; sessionStorage.setItem(key, '1'); } catch (e) {}
        window.trackEvent && trackEvent('Purchase', { value: {{ $registration->amountDue() }}, currency: 'KWD', transaction_id: 'REG-{{ $registration->id }}', content_type: 'package', content_name: @json($package['title']['ar'] ?? $registration->course_key) });
    })();
</script>
@endif
@endsection
