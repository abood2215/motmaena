@extends('layouts.app')

{{-- Session package with a specialist, paid with deema. Same quiet look and checkout card as the course page;
     before the pay button the customer reads the policies (the same text as /policies) and ticks that they agree. --}}
@php
    $lang = app()->getLocale() == 'ar' ? 'ar' : 'en';
    $isAr = $lang === 'ar';
    $t = fn ($ar, $en) => $isAr ? $ar : $en;
    $kd = $t('د.ك', 'KWD');
    $fmt = fn ($n) => rtrim(rtrim(number_format((float) $n, 3), '0'), '.');

    $sessions = (int) $package['sessions'];
    $price    = (float) $package['price'];
    $single   = (float) config('center.prices.specialist');
    $full     = $single * $sessions;                  // the same sessions booked one by one
    $quarter  = $price / 4;                           // deema: 4 payments
    $paidFor  = $single > 0 && fmod($price, $single) == 0.0 ? (int) ($price / $single) : null; // "for the price of 4"
    $words    = [3 => 'ثلاث', 4 => 'أربع', 5 => 'خمس', 6 => 'ست', 8 => 'ثماني', 10 => 'عشر'];
    $wordsEn  = [3 => 'three', 4 => 'four', 5 => 'five', 6 => 'six', 8 => 'eight', 10 => 'ten'];
    $nAr = fn ($n) => $words[$n] ?? $n;
    $nEn = fn ($n) => $wordsEn[$n] ?? $n;

    $title    = $package['title'][$lang];
    $headline = $t($nAr($sessions) . ' جلسات مع أخصائي', ucfirst($nEn($sessions)) . ' sessions with a specialist');
    $cheaper  = $paidFor && $paidFor < $sessions;
    $lede     = $t('حين يحتاج ما تمرّ به أكثر من جلسة واحدة: ' . $nAr($sessions) . ' جلسات فردية في المركز مع أخصائي يناسب احتياجك' . ($cheaper ? '، بسعر ' . $nAr($paidFor) . '.' : '.'),
                   'When what you are going through needs more than one session: ' . $nEn($sessions) . ' one-to-one sessions at the center with a specialist who fits your need' . ($cheaper ? ', for the price of ' . $nEn($paidFor) . '.' : '.'));
    $place    = $t('برج أحمد، بجوار المستشفى الأميري', 'Burj Ahmed, near Al-Amiri Hospital');
    $sessionTerms = \App\Support\Policies::sessionTerms($isAr);
    $policies     = \App\Support\Policies::sections($isAr);
    $waAsk = 'https://wa.me/' . $site['whatsapp'] . '?text=' . rawurlencode($t('مرحباً، عندي سؤال عن ', 'Hello, I have a question about ') . $title);
@endphp

@section('title', $t($title . ' في الكويت | مركز مطمئنة', $title . ' in Kuwait | Motmaena Center'))
@section('meta_description', $isAr
    ? $nAr($sessions) . ' جلسات فردية مع أخصائي في مركز مطمئنة بالكويت بـ ' . $fmt($price) . ' د.ك بدل ' . $fmt($full) . '، وتقسيط على 4 دفعات مع deema. اقرأ الشروط واشترك من الموقع.'
    : ucfirst($nEn($sessions)) . ' one-to-one sessions with a specialist at Motmaena Center, Kuwait, for ' . $fmt($price) . ' KWD instead of ' . $fmt($full) . ', in 4 payments with deema.')
@include('partials.breadcrumb-schema', ['items' => [
    [$t('الاستشارات', 'Consultations'), route('consultations')],
    [$title, route('package.show')],
]])

@section('content')
@include('partials.lx-styles')
<style>
    .co-meta li { display: flex; align-items: flex-start; gap: 10px; font-weight: 700; color: var(--ink); line-height: 1.6; }
    .co-meta .lx-ico { width: 20px; height: 20px; margin-top: 2px; }
    .co-label { display: block; font-size: 14px; font-weight: 800; color: var(--ink); margin-bottom: 8px; }
    .co-sec { display: flex; align-items: center; gap: 10px; font-size: 17px; font-weight: 800; color: var(--ink); }
    .co-sec b { width: 26px; height: 26px; border-radius: 99px; display: inline-flex; align-items: center; justify-content: center; font-size: 12px; border: 1px solid var(--gold); color: var(--wine); flex-shrink: 0; }
    .dark .co-sec b { color: var(--gold-l); }
    .co-sec small { font-size: 12px; font-weight: 700; color: var(--muted); }
    .co-wa-input { font-size: 18px; font-weight: 800; letter-spacing: .05em; font-variant-numeric: tabular-nums; padding-inline-end: 46px; }
    .co-bad .lx-input { border-color: #c2410c; }
    .pk-area .lx-choice > span { padding: 11px 13px; font-size: 14px; }

    /* deema: four equal payments, the first one today */
    .pk-split { display: grid; grid-template-columns: repeat(4, 1fr); gap: 8px; }
    .pk-split div { text-align: center; }
    .pk-split i { display: block; height: 4px; border-radius: 99px; background: color-mix(in srgb, var(--wine) 15%, transparent); margin-bottom: 8px; }
    .pk-split div:first-child i { background: var(--wine); }
    .dark .pk-split div:first-child i { background: var(--gold-l); }
    .pk-split b { display: block; font-size: 17px; font-weight: 800; color: var(--ink); font-variant-numeric: tabular-nums; }
    .pk-split span { display: block; font-size: 11px; font-weight: 700; color: var(--muted); margin-top: 2px; }

    /* The policies, before paying */
    .pk-rules li { display: flex; gap: 10px; align-items: flex-start; font-size: 13.5px; font-weight: 600; line-height: 1.75; color: var(--body); }
    .pk-rules li + li { margin-top: 8px; }
    .pk-rules .lx-ico { width: 17px; height: 17px; margin-top: 4px; stroke: var(--gold); }
    .pk-doc { border-top: 1px solid var(--line); }
    .pk-doc:last-of-type { border-bottom: 1px solid var(--line); }
    .pk-doc summary { list-style: none; cursor: pointer; display: flex; align-items: center; justify-content: space-between; gap: 10px; padding: 11px 0; font-size: 14px; font-weight: 800; color: var(--ink); }
    .pk-doc summary::-webkit-details-marker { display: none; }
    .pk-doc summary svg { width: 16px; height: 16px; flex-shrink: 0; stroke: var(--muted); transition: transform .2s; }
    .pk-doc[open] summary svg { transform: rotate(45deg); }
    .pk-doc-body { max-height: 260px; overflow-y: auto; padding: 2px 2px 14px; font-size: 13px; line-height: 1.85; color: var(--body); font-weight: 500; }
    .pk-doc-body h4 { font-weight: 800; color: var(--ink); margin-top: 10px; }
    .pk-doc-body h4:first-child { margin-top: 0; }
    .pk-agree { display: flex; gap: 12px; align-items: flex-start; padding: 14px; border: 1px solid var(--line); border-radius: 10px; background: var(--ivory); cursor: pointer; font-size: 14px; font-weight: 700; color: var(--ink); line-height: 1.7; }
    .pk-agree input { width: 19px; height: 19px; margin-top: 3px; flex-shrink: 0; accent-color: var(--wine); }
    .pk-agree:has(input:checked) { border-color: var(--wine); box-shadow: inset 0 0 0 1px var(--wine); }
    .pk-agree.is-bad { border-color: #c2410c; }

    .pk-step { display: grid; grid-template-columns: 40px 1fr; gap: 16px; }
    .pk-step + .pk-step { margin-top: 24px; }
    .pk-num { width: 40px; height: 40px; border-radius: 999px; border: 1px solid var(--gold); color: var(--wine); font-weight: 800; display: flex; align-items: center; justify-content: center; }
    .dark .pk-num { color: var(--gold-l); }
</style>

<div class="lx" dir="{{ $isAr ? 'rtl' : 'ltr' }}">
<section data-track-location="package-page">

    {{-- ═══ Header ═══ --}}
    <div class="lx-ivory border-b" style="border-color: var(--line)">
        <div class="container mx-auto px-4 sm:px-6 lg:px-8 max-w-6xl py-8 sm:py-12">
            <nav aria-label="{{ $t('مسار التنقل', 'Breadcrumb') }}" class="mb-6 text-sm font-semibold lx-muted">
                <ol class="flex flex-wrap items-center gap-x-2 gap-y-1">
                    <li><a href="{{ route('home') }}" class="hover:underline underline-offset-4">{{ $t('الرئيسية', 'Home') }}</a></li>
                    <li aria-hidden="true">/</li>
                    <li><a href="{{ route('consultations') }}" class="hover:underline underline-offset-4">{{ $t('الاستشارات', 'Consultations') }}</a></li>
                    <li aria-hidden="true">/</li>
                    <li aria-current="page" style="color: var(--ink)">{{ $t('باقة الجلسات', 'Session package') }}</li>
                </ol>
            </nav>

            <p class="lx-label mb-4">{{ $t('باقة جلسات · مع أخصائي', 'Session package · with a specialist') }}</p>
            <h1 class="lx-h1 mb-5">{{ $headline }}</h1>
            <p class="lx-text text-lg mb-7 max-w-2xl">{{ $lede }}</p>
            <ul class="co-meta grid sm:grid-cols-2 gap-x-8 gap-y-3 text-[15px]">
                <li>@include('partials.lx-icon', ['i' => 'layers'])<span>{{ $t($sessions . ' جلسات فردية', $sessions . ' one-to-one sessions') }}</span></li>
                <li>@include('partials.lx-icon', ['i' => 'clock'])<span>{{ $t('الجلسة ', 'Each session ') }}{{ config('center.session_length.' . $lang) }}</span></li>
                <li>@include('partials.lx-icon', ['i' => 'pin'])<span>{{ $place }}</span></li>
                <li>@include('partials.lx-icon', ['i' => 'split'])<span>{{ $t('4 دفعات مع deema', '4 payments with deema') }}</span></li>
            </ul>
        </div>
    </div>

    <div class="lx-paper">
        <div class="container mx-auto px-4 sm:px-6 lg:px-8 max-w-6xl py-10 sm:py-14 grid grid-cols-1 lg:grid-cols-12 gap-10 lg:gap-14 items-start">

            {{-- ═══ Price + details + policies + pay (first on phones, the side column on desktop) ═══ --}}
            <div id="pkg-card" class="lg:col-span-5 lg:order-last scroll-mt-24">
                <div class="lx-card p-5 sm:p-7 shadow-[0_30px_60px_-45px_rgba(31,26,23,.45)]">

                    {{-- Price --}}
                    <div class="space-y-2 text-sm font-bold">
                        @if($full > $price)
                        <div class="flex justify-between lx-muted">
                            <span>{{ $t($sessions . ' جلسات منفردة', $sessions . ' single sessions') }}</span>
                            <span class="lx-old">{{ $fmt($full) }} {{ $kd }}</span>
                        </div>
                        @endif
                        <div class="flex justify-between items-baseline pt-1">
                            <span class="text-base font-extrabold" style="color: var(--ink)">{{ $t('سعر الباقة', 'Package price') }}</span>
                            <span class="lx-price text-4xl font-extrabold" style="color: var(--ink)">{{ $fmt($price) }} <small class="text-sm lx-muted">{{ $kd }}</small></span>
                        </div>
                    </div>

                    <div class="mt-6">
                        <div class="flex items-center justify-between gap-3 mb-3">
                            <p class="text-sm font-extrabold" style="color: var(--ink)">{{ $t('4 دفعات × ' . $fmt($quarter) . ' د.ك', '4 × ' . $fmt($quarter) . ' KWD') }}</p>
                            <span class="shrink-0 rounded-md bg-white border px-1" style="border-color: var(--line)"><img src="{{ asset('deema-logo.webp') }}" alt="deema" width="160" height="112" class="h-6 w-auto object-contain"></span>
                        </div>
                        <div class="pk-split" dir="{{ $isAr ? 'rtl' : 'ltr' }}">
                            @for($p = 1; $p <= 4; $p++)
                                <div><i></i><b>{{ $fmt($quarter) }}</b><span>{{ $p === 1 ? $t('اليوم', 'Today') : $t('الدفعة ' . $p, 'Payment ' . $p) }}</span></div>
                            @endfor
                        </div>
                        <p class="text-xs lx-muted font-semibold mt-3">{{ $t('الأولى اليوم والباقي على 3 دفعات، بدون رسوم إضافية.', 'The first today, the rest in 3 payments, no extra fees.') }}</p>
                    </div>

                    <div class="lx-rule my-6"></div>

                    @if($errors->has('payment'))
                    <div class="mb-6 rounded-[10px] bg-red-50 dark:bg-red-500/10 border border-red-200 dark:border-red-500/30 text-red-700 dark:text-red-300 text-sm font-bold p-3">
                        {{ $errors->first('payment') }}
                    </div>
                    @endif

                    <form method="POST" action="{{ route('package.store') }}" id="pkg-form" class="space-y-8">
                        @csrf

                        {{-- 1. Details --}}
                        <div>
                            <h2 class="co-sec"><b>1</b>{{ $t('بياناتك', 'Your details') }}</h2>
                            <div class="space-y-4 mt-4">
                                <div>
                                    <label for="pkg-name" class="co-label">{{ $t('الاسم', 'Name') }}</label>
                                    <input type="text" id="pkg-name" name="name" value="{{ old('name') }}" required maxlength="120" autocomplete="name" class="lx-input">
                                    @error('name')<p class="text-red-700 text-xs font-bold mt-1">{{ $message }}</p>@enderror
                                </div>
                                <div class="{{ $errors->has('phone') ? 'co-bad' : '' }}">
                                    <label for="phone" class="co-label !flex items-center gap-2">@include('partials.lx-icon', ['i' => 'whatsapp', 'class' => '!w-[18px] !h-[18px]']){{ $t('رقم الواتساب', 'WhatsApp number') }}</label>
                                    <div class="relative">
                                        <input type="tel" id="phone" name="phone" value="{{ old('phone') }}" required dir="ltr" inputmode="tel" autocomplete="tel" placeholder="5xxx xxxx" class="lx-input co-wa-input {{ $isAr ? 'text-right' : '' }}">
                                        <svg id="wa-ok" class="hidden absolute top-1/2 -translate-y-1/2 {{ $isAr ? 'left-3.5' : 'right-3.5' }} w-6 h-6 text-emerald-700" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.4"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                                    </div>
                                    @error('phone')<p class="text-red-700 text-xs font-bold mt-2">{{ $t('رقم الهاتف غير صحيح، تأكد منه وجرّب مرة ثانية', $message) }}</p>@enderror
                                    <p class="text-xs lx-muted font-semibold mt-2 leading-relaxed">{{ $t('على هذا الرقم نتواصل معك لاختيار الأخصائي وتحديد مواعيد الجلسات.', 'We use this number to agree on your specialist and session times.') }}</p>
                                </div>
                            </div>
                        </div>

                        {{-- 2. Area of the sessions (optional) --}}
                        <fieldset class="pk-area">
                            <legend class="co-sec"><b>2</b>{{ $t('مجال الجلسات', 'Area of the sessions') }} <small>({{ $t('اختياري', 'optional') }})</small></legend>
                            <div class="grid grid-cols-2 gap-2.5 mt-4">
                                @foreach($areas as $key => $label)
                                    <label class="lx-choice {{ $key === 'unsure' ? 'col-span-2' : '' }}">
                                        <input type="radio" name="area" value="{{ $key }}" @checked(old('area') === $key)>
                                        <span><i class="lx-dot"></i>{{ $label[$lang] }}</span>
                                    </label>
                                @endforeach
                            </div>
                            @error('area')<p class="text-red-700 text-xs font-bold mt-2">{{ $message }}</p>@enderror
                        </fieldset>

                        {{-- 3. The policies, read before paying --}}
                        <div id="policies" class="scroll-mt-24">
                            <h2 class="co-sec"><b>3</b>{{ $t('قبل الدفع: الشروط والخصوصية', 'Before paying: terms & privacy') }}</h2>
                            <ul class="pk-rules mt-4">
                                <li>@include('partials.lx-icon', ['i' => 'card'])<span>{{ $t('المبلغ لا يُسترجع نقداً، وما لم تستخدمه من الجلسات يبقى رصيداً لك في أي خدمة أخرى بالمركز.', 'Payments are not refunded in cash; any sessions you do not use stay as credit for another service at the center.') }}</span></li>
                                <li>@include('partials.lx-icon', ['i' => 'calendar'])<span>{{ $t('تأجيل أي جلسة مجاني قبل 24 ساعة من موعدها.', 'Any session can be rescheduled free of charge up to 24 hours before.') }}</span></li>
                                <li>@include('partials.lx-icon', ['i' => 'clock'])<span>{{ $t('التأخر أكثر من 15 دقيقة يُعدّ غياباً وتُحتسب الجلسة.', 'Arriving more than 15 minutes late counts as a no-show and the session is used.') }}</span></li>
                                <li>@include('partials.lx-icon', ['i' => 'lock'])<span>{{ $t('كل ما يُقال في الجلسات سري تماماً، ولا نشارك بياناتك مع أي طرف.', 'Everything said in the sessions is confidential, and we never share your data.') }}</span></li>
                                <li>@include('partials.lx-icon', ['i' => 'split'])<span>{{ $t('التقسيط يتم في صفحة deema الآمنة ويخضع لشروطها وموافقتها، وبيانات بطاقتك لا تصل إلينا.', 'The installments are set up on deema\'s secure page, subject to deema\'s terms and approval; your card details never reach us.') }}</span></li>
                                <li>@include('partials.lx-icon', ['i' => 'compass'])<span>{{ $t('الجلسات استشارات اجتماعية وتربوية، وليست تشخيصاً أو علاجاً طبياً.', 'The sessions are social and educational consultations, not medical diagnosis or treatment.') }}</span></li>
                            </ul>

                            {{-- The full text, the same as the policies page --}}
                            <div class="mt-5">
                                <p class="text-xs font-bold lx-muted mb-1">{{ $t('النص الكامل', 'Full text') }}</p>
                                <details class="pk-doc">
                                    <summary>{{ $t('شروط الجلسات', 'Session rules') }}<svg viewBox="0 0 24 24" fill="none" stroke-width="2"><path stroke-linecap="round" d="M12 5v14m-7-7h14"/></svg></summary>
                                    <div class="pk-doc-body">
                                        @foreach($sessionTerms as [$icon, $heading, $text])
                                            <h4>{{ $heading }}</h4><p>{{ $text }}</p>
                                        @endforeach
                                    </div>
                                </details>
                                @foreach($policies as $id => $section)
                                <details class="pk-doc" data-policy="{{ $id }}">
                                    <summary>{{ $section['title'] }}<svg viewBox="0 0 24 24" fill="none" stroke-width="2"><path stroke-linecap="round" d="M12 5v14m-7-7h14"/></svg></summary>
                                    <div class="pk-doc-body">
                                        @foreach($section['items'] as [$heading, $paragraphs])
                                            <h4>{{ $heading }}</h4>
                                            @foreach($paragraphs as $paragraph)<p>{{ $paragraph }}</p>@endforeach
                                        @endforeach
                                    </div>
                                </details>
                                @endforeach
                                <a href="{{ route('policies') }}" target="_blank" rel="noopener" class="inline-block mt-3 text-xs lx-link">{{ $t('افتحها في صفحة مستقلة', 'Open them on their own page') }}</a>
                            </div>

                            <label class="pk-agree mt-5 {{ $errors->has('agree') ? 'is-bad' : '' }}">
                                <input type="checkbox" name="agree" value="1" required @checked(old('agree'))>
                                <span>{{ $t('قرأت شروط الجلسات والشروط والأحكام وسياسة الإلغاء وسياسة الخصوصية، وأوافق عليها.', 'I have read the session rules, terms & conditions, cancellation policy and privacy policy, and I agree to them.') }}</span>
                            </label>
                            @error('agree')<p class="text-red-700 text-xs font-bold mt-2">{{ $message }}</p>@enderror
                        </div>

                        {{-- Pay --}}
                        <div class="space-y-3">
                            <button type="submit" id="pay-btn" class="lx-btn lx-btn-primary w-full !py-4 text-base sm:text-lg">
                                @include('partials.lx-icon', ['i' => 'lock', 'class' => '!w-5 !h-5 !stroke-white'])
                                <span id="pay-label">{{ $deemaEnabled ? $t('تابع للتقسيط مع deema', 'Continue with deema') : $t('أرسل طلب الاشتراك', 'Send my request') }}</span>
                            </button>
                            <p class="flex items-start justify-center gap-2 text-xs font-semibold lx-muted text-center">
                                @include('partials.lx-icon', ['i' => 'shield', 'class' => '!w-4 !h-4 mt-0.5'])
                                <span>{{ $deemaEnabled
                                    ? $t('رح ننقلك لصفحة deema الآمنة، وأول دفعة ' . $fmt($quarter) . ' د.ك اليوم.', 'You will continue on deema\'s secure page; the first payment of ' . $fmt($quarter) . ' KWD is today.')
                                    : $t('نرسل لك رابط التقسيط من deema على الواتساب، وتدفع أول دفعة ' . $fmt($quarter) . ' د.ك منه.', 'We send you the deema installment link on WhatsApp; the first payment of ' . $fmt($quarter) . ' KWD is made there.') }}</span>
                            </p>
                        </div>
                    </form>

                    <div class="mt-6 pt-5 border-t flex flex-wrap items-center justify-between gap-3 text-sm font-semibold lx-muted" style="border-color: var(--line)">
                        <span>{{ $t('عندك سؤال قبل الاشتراك؟', 'Questions before subscribing?') }}</span>
                        <a href="{{ $waAsk }}" target="_blank" rel="noopener" class="inline-flex items-center gap-2 lx-link !no-underline hover:!underline">
                            @include('partials.lx-icon', ['i' => 'whatsapp', 'class' => '!w-[18px] !h-[18px]'])
                            {{ $t('كلّمنا عالواتساب', 'Chat on WhatsApp') }}
                        </a>
                    </div>
                </div>
            </div>

            {{-- ═══ About the package ═══ --}}
            {{-- Sticky on desktop: the form beside it is long (policies), so this stays in view instead of leaving a gap --}}
            <div class="lg:col-span-7 space-y-12 lg:sticky lg:top-28">
                <div>
                    <h2 class="lx-h2 !text-2xl mb-5">{{ $t('ما تشمله الباقة', 'What the package includes') }}</h2>
                    <ol class="lx-toc text-[16px]">
                        @foreach([
                            $t($nAr($sessions) . ' جلسات فردية مع أخصائي في المركز', ucfirst($nEn($sessions)) . ' one-to-one sessions with a specialist at the center'),
                            $t('مدة كل جلسة ', 'Each session lasts ') . config('center.session_length.' . $lang),
                            $t('أخصائي يناسب احتياجك: أسري، تربوي، اجتماعي، أو تطوير ذات', 'A specialist who fits your need: family, parenting, social or self-development'),
                            $t('مواعيد بالتنسيق معك، من السبت إلى الخميس', 'Times agreed with you, Saturday to Thursday'),
                            $t('سرية تامة لكل ما يُقال في الجلسات', 'Full confidentiality for everything said in the sessions'),
                        ] as $i => $line)
                            <li><span class="lx-toc-n">{{ sprintf('%02d', $i + 1) }}</span><span>{{ $line }}</span></li>
                        @endforeach
                    </ol>
                </div>

                <div>
                    <h2 class="lx-h2 !text-2xl mb-7">{{ $t('بعد الاشتراك', 'After you subscribe') }}</h2>
                    @foreach([
                        [$t('الدفعة الأولى مع deema', 'The first payment with deema'), $t('تُكمل التقسيط في صفحة deema الآمنة: ' . $fmt($quarter) . ' د.ك اليوم، والباقي على 3 دفعات.', 'You set up the installments on deema\'s secure page: ' . $fmt($quarter) . ' KWD today, the rest in 3 payments.')],
                        [$t('نتواصل معك على الواتساب', 'We contact you on WhatsApp'), $t('يرشّح لك الفريق الأخصائي الأنسب لاحتياجك، ونحدد معك موعد جلستك الأولى.', 'The team suggests the specialist who fits your need and agrees your first session with you.')],
                        [$t('تبدأ جلساتك في المركز', 'Your sessions begin at the center'), $place . $t('. وتُحدَّد مواعيد باقي الجلسات بالتنسيق معك.', '. The remaining sessions are scheduled with you.')],
                    ] as $i => [$stepTitle, $stepText])
                        <div class="pk-step">
                            <span class="pk-num">{{ $i + 1 }}</span>
                            <div><h3 class="font-extrabold mb-1" style="color: var(--ink)">{{ $stepTitle }}</h3><p class="lx-text text-[15px]">{{ $stepText }}</p></div>
                        </div>
                    @endforeach
                </div>

                <p class="lx-text text-[15px]">
                    {{ $t('تفضّل جلسة واحدة أولاً؟', 'Prefer a single session first?') }}
                    <a href="{{ route('consultations') }}#book" class="lx-link">{{ $t('احجز استشارة فردية', 'Book a one-to-one consultation') }}</a>
                    <span class="lx-muted">({{ $fmt($single) }} {{ $kd }})</span>
                </p>
            </div>

        </div>
    </div>
</section>
</div>

<script>
    window.trackEvent && trackEvent('ViewContent', { content_type: 'package', content_name: @json($package['title']['ar']), content_ids: [@json($packageKey)], value: {{ $price }}, currency: 'KWD' });
</script>
<script>
(function () {
    const form = document.getElementById('pkg-form');
    if (!form) return;

    // Green tick once the WhatsApp number has enough digits (same rule as the server)
    const phone = document.getElementById('phone'), waOk = document.getElementById('wa-ok');
    const checkPhone = () => {
        const v = phone.value.trim();
        waOk.classList.toggle('hidden', !/^\+?[0-9\s\-]{8,16}$/.test(v) || v.replace(/\D/g, '').length < 8);
    };
    phone.addEventListener('input', checkPhone);
    checkPhone();

    // Pressing pay without agreeing: bring the policies into view instead of only a small browser tooltip
    const agree = form.querySelector('[name="agree"]');
    agree.addEventListener('invalid', () => {
        agree.closest('.pk-agree').classList.add('is-bad');
        document.getElementById('policies').scrollIntoView({ behavior: 'smooth', block: 'start' });
    });
    agree.addEventListener('change', () => agree.closest('.pk-agree').classList.toggle('is-bad', !agree.checked));

    form.addEventListener('submit', () => {
        window.trackEvent && trackEvent('InitiateCheckout', { value: {{ $price }}, currency: 'KWD', content_type: 'package', content_name: @json($package['title']['ar']), content_ids: [@json($packageKey)] });
        document.getElementById('pay-btn').disabled = true;
        document.getElementById('pay-label').textContent = @json($deemaEnabled ? $t('جاري التحويل لصفحة deema...', 'Redirecting to deema...') : $t('جاري الإرسال...', 'Sending...'));
    });
})();
</script>
@endsection
