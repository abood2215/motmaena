{{-- The one open course, as its own evening section: the name in Ruqaa, the trainer seen through a keyhole,
     and the outline shown one question at a time on a "stage" (numbers 01…07 to jump; it moves on by itself, slowly).
     Without JavaScript the outline is a plain numbered list. $c = CourseOffer::toOfferArray(), $deemaOn = deema is set up. --}}
@php
    $csAr = app()->getLocale() == 'ar';
    $csLang = $csAr ? 'ar' : 'en';
    $csT = fn ($ar, $en) => $csAr ? $ar : $en;
    $csDate = \Carbon\Carbon::parse($c['date'])->locale($csLang);
    $csTopics = $c['topics'][$csLang];
    $csCount = count($csTopics);
    // Questions ("…؟") make the outline a set of questions, answered at the course; plain topics are "محاور"
    $csAsks = $csCount > 0 && collect($csTopics)->filter(fn ($q) => preg_match('/[?؟]\s*$/u', $q))->count() * 2 >= $csCount;
    $csWords = [3 => 'ثلاثة', 'أربعة', 'خمسة', 'ستة', 'سبعة', 'ثمانية', 'تسعة', 'عشرة'];
    $csWordsEn = [3 => 'Three', 'Four', 'Five', 'Six', 'Seven', 'Eight', 'Nine', 'Ten'];
    $csEvening = (bool) preg_match('/مساء|pm/iu', $c['time']['ar'] . ' ' . $c['time']['en']);
    $csLede = $csAr
        ? ($csWords[$csCount] ?? $csCount) . ($csAsks ? ' أسئلة يجيب عنها ' : ' محاور يقدّمها ') . $c['trainer']['ar'] . ($csEvening ? ' في أمسية واحدة.' : ' في لقاء واحد.')
        : ($csWordsEn[$csCount] ?? $csCount) . ($csAsks ? ' questions, answered by ' : ' topics, with ') . $c['trainer']['en'] . ($csEvening ? ' in a single evening.' : ' in a single session.');
    $csGift = \App\Models\CourseRegistration::giftAmount();
    $csFacts = [
        [$csT('اليوم', 'Date'), $c['day'][$csLang] . ' ' . $csDate->translatedFormat('j F Y')],
        [$csT('الوقت', 'Time'), $c['time'][$csLang]],
        [$csT('المكان', 'Place'), $c['location'][$csLang] ?: $csT('حضوري · برج أحمد، الكويت', 'In person · Burj Ahmed, Kuwait')],
        [$csT('الشهادة', 'Certificate'), preg_replace('/^(شهادة|certificate)\s+/iu', '', trim((string) $c['certificate'][$csLang]))],
    ];
@endphp
@include('partials.lx-styles')
@if($csAr)
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Aref+Ruqaa:wght@700&display=swap">
@endif
<style>
    .cs { --n-ink: #f4ece2; --n-body: #cdbfb3; --n-muted: #9c8c80; --n-gold: #c9a66b; --n-line: rgba(244, 236, 226, .12); position: relative; color: var(--n-body); overflow: hidden;
        background: radial-gradient(120% 90% at 18% 30%, #2b1219 0%, #1a0d11 48%, #120a0c 100%); }
    /* paper grain, so the dark reads as printed rather than flat */
    .cs::before { content: ''; position: absolute; inset: 0; pointer-events: none; opacity: .5; mix-blend-mode: overlay;
        background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='180' height='180'%3E%3Cfilter id='n'%3E%3CfeTurbulence type='fractalNoise' baseFrequency='.9' numOctaves='3' stitchTiles='stitch'/%3E%3CfeColorMatrix values='0 0 0 0 1 0 0 0 0 1 0 0 0 0 1 0 0 0 .08 0'/%3E%3C/filter%3E%3Crect width='100%25' height='100%25' filter='url(%23n)'/%3E%3C/svg%3E"); }
    .cs > * { position: relative; }
    .cs-label { display: inline-flex; align-items: center; gap: 12px; font-size: 13px; font-weight: 700; letter-spacing: .04em; color: var(--n-gold); }
    .cs-label::before { content: ''; width: 34px; height: 1px; background: currentColor; }
    .cs-title { color: var(--n-ink); font-weight: 800; line-height: 1.2; font-size: clamp(2.6rem, 6vw, 4.4rem); }
    .cs-title.is-ruqaa { font-family: 'Aref Ruqaa', 'Tajawal', serif; font-weight: 700; line-height: 1.45; font-size: clamp(3.2rem, 8.5vw, 6.2rem); }
    .cs-lede { color: var(--n-body); font-weight: 600; font-size: 1.1rem; line-height: 1.9; }

    /* The stage: one question at a time, large; the numbers jump to any of them */
    .cs-qs { border-top: 1px solid var(--n-line); }
    .cs-q { display: flex; gap: 16px; align-items: baseline; padding: 14px 0; border-bottom: 1px solid var(--n-line); }
    .cs-q p { color: var(--n-ink); font-weight: 700; line-height: 1.6; }
    .cs-n { flex-shrink: 0; font-size: 13px; font-weight: 800; letter-spacing: .08em; color: var(--n-gold); font-variant-numeric: tabular-nums; }
    .cs-index { display: none; }
    .cs-stage.is-live .cs-qs { display: grid; border: 0; min-height: 0; }
    .cs-stage.is-live .cs-q { grid-area: 1 / 1; display: block; padding: 0; border: 0; opacity: 0; visibility: hidden; transform: translateY(10px); transition: opacity .35s ease, transform .35s ease, visibility 0s linear .35s; }
    .cs-stage.is-live .cs-q.on { opacity: 1; visibility: visible; transform: none; transition: opacity .6s ease .35s, transform .6s ease .35s, visibility 0s linear .35s; }
    .cs-stage.is-live .cs-q .cs-n { display: block; margin-bottom: 14px; font-size: 14px; }
    .cs-stage.is-live .cs-q p { font-size: clamp(1.55rem, 3.4vw, 2.5rem); font-weight: 800; line-height: 1.45; text-wrap: balance; }
    .cs-stage.is-live .cs-index { display: flex; flex-wrap: wrap; gap: 6px; margin-top: 28px; }
    .cs-dot { position: relative; min-width: 42px; padding: 10px 4px 12px; font-size: 13px; font-weight: 800; letter-spacing: .06em; color: var(--n-muted); font-variant-numeric: tabular-nums; transition: color .2s; }
    .cs-dot::after { content: ''; position: absolute; inset-inline: 4px; bottom: 4px; height: 1px; background: var(--n-line); }
    .cs-dot i { position: absolute; inset-inline-start: 4px; bottom: 4px; height: 1px; width: 0; background: var(--n-gold); z-index: 1; }
    .cs-dot:hover, .cs-dot.on { color: var(--n-ink); }
    .cs-dot.on i { width: calc(100% - 8px); }
    .cs-stage.is-playing .cs-dot.on i { width: 0; animation: cs-fill var(--cs-ms, 5200ms) linear forwards; }
    @keyframes cs-fill { to { width: calc(100% - 8px); } }
    .cs-dot:focus-visible { outline: 1px solid var(--n-gold); outline-offset: 2px; }
    .cs-hook { color: var(--n-gold); font-weight: 700; font-size: 1.05rem; }

    /* Keyhole: the trainer, seen through it */
    .cs-key { width: min(62vw, 230px); }
    @media (min-width: 1024px) { .cs-key { width: 100%; max-width: 330px; } }
    .cs-key svg { display: block; width: 100%; height: auto; overflow: visible; }

    .cs-facts { border-top: 1px solid var(--n-line); }
    .cs-facts dt { font-size: 12px; font-weight: 800; color: var(--n-muted); }
    .cs-facts dd { color: var(--n-ink); font-weight: 700; line-height: 1.6; margin-top: 4px; }
    @media (min-width: 640px) { .cs-facts > div + div { border-inline-start: 1px solid var(--n-line); } }
    @media (max-width: 639px) { .cs-facts > div + div { border-top: 1px solid var(--n-line); } }
    .cs-link { color: var(--n-ink); font-weight: 700; text-decoration: underline; text-underline-offset: 5px; text-decoration-color: var(--n-gold); }
    @media (prefers-reduced-motion: reduce) { .cs-stage.is-live .cs-q, .cs-stage.is-live .cs-q.on { transition: none; transform: none; } }
</style>

<section id="courses" class="cs lx scroll-mt-20" dir="{{ $csAr ? 'rtl' : 'ltr' }}" data-track-location="course-feature">
    <div class="container mx-auto px-4 sm:px-6 lg:px-8 max-w-6xl py-16 sm:py-24">
        <div class="grid lg:grid-cols-12 gap-10 lg:gap-16 items-center">

            {{-- Keyhole (first on phones: the first thing you see) --}}
            <figure class="lg:col-span-5 lg:order-2 flex flex-col items-center">
                <div class="cs-key">
                    <svg viewBox="0 0 300 500" role="img" aria-label="{{ $c['trainer'][$csLang] }}">
                        <defs>
                            <clipPath id="cs-keyhole"><path d="M200 259 A120 120 0 1 0 100 259 L62 470 H238 Z"/></clipPath>
                            {{-- warm light behind him, as if through a keyhole; the robe sinks into the dark at the bottom --}}
                            <radialGradient id="cs-light" cx="150" cy="140" r="300" gradientUnits="userSpaceOnUse"><stop offset="0" stop-color="#f2d6a8"/><stop offset=".28" stop-color="#bf7c50"/><stop offset=".6" stop-color="#5c2029"/><stop offset="1" stop-color="#1a0b0f"/></radialGradient>
                            <linearGradient id="cs-fade" x1="0" y1="0" x2="0" y2="1"><stop offset=".42" stop-color="#150a0d" stop-opacity="0"/><stop offset=".8" stop-color="#150a0d" stop-opacity=".7"/><stop offset="1" stop-color="#150a0d" stop-opacity=".97"/></linearGradient>
                            <filter id="cs-warm" color-interpolation-filters="sRGB"><feColorMatrix type="matrix" values="1 0 0 0 0  0 .9 0 0 0  0 0 .74 0 0  0 0 0 1 0"/></filter>
                        </defs>
                        <g clip-path="url(#cs-keyhole)">
                            <rect width="300" height="500" fill="url(#cs-light)"/>
                            <image href="{{ asset('photos/dr-tariq-hero.webp') }}" x="-63" y="38" width="406" height="442" filter="url(#cs-warm)"/>
                            <rect width="300" height="500" fill="url(#cs-fade)"/>
                        </g>
                        <path d="M200 259 A120 120 0 1 0 100 259 L62 470 H238 Z" fill="none" stroke="#c9a66b" stroke-width="1.2"/>
                        <path d="M209 263 A130 130 0 1 0 91 263 L52 480 H248 Z" fill="none" stroke="#c9a66b" stroke-opacity=".35" stroke-width="1"/>
                    </svg>
                </div>
                <figcaption class="mt-5 text-center">
                    <span class="block font-extrabold" style="color: var(--n-ink)">{{ $c['trainer'][$csLang] }}</span>
                    <span class="block text-xs font-semibold mt-1" style="color: var(--n-muted)">{{ config('doctor.title.' . $csLang) }}</span>
                </figcaption>
            </figure>

            <div class="lg:col-span-7 lg:order-1">
                <p class="cs-label mb-4">{{ $csT('دورة', 'Course') }} · {{ $c['day'][$csLang] }} {{ $csDate->translatedFormat('j F') }}{{ $csEvening ? $csT(' · مساءً', ' · evening') : '' }}</p>
                <h2 class="cs-title {{ $csAr ? 'is-ruqaa' : '' }}">{{ $c['name'][$csLang] }}</h2>
                <p class="cs-lede mt-3 mb-10 max-w-2xl">{{ $csLede }}</p>

                @if($csCount)
                <div class="cs-stage" data-cs-stage>
                    <ol class="cs-qs" aria-label="{{ $csT('محاور الدورة', 'Course outline') }}">
                        @foreach($csTopics as $i => $topic)
                            <li class="cs-q {{ $i === 0 ? 'on' : '' }}"><span class="cs-n">{{ sprintf('%02d', $i + 1) }}@if($csCount > 1)<span style="color: var(--n-muted)"> / {{ sprintf('%02d', $csCount) }}</span>@endif</span><p>{{ $topic }}</p></li>
                        @endforeach
                    </ol>
                    @if($csCount > 1)
                    <div class="cs-index" aria-hidden="true">
                        @foreach($csTopics as $i => $topic)
                            <button type="button" class="cs-dot {{ $i === 0 ? 'on' : '' }}" data-i="{{ $i }}" tabindex="-1" title="{{ $topic }}">{{ sprintf('%02d', $i + 1) }}<i></i></button>
                        @endforeach
                    </div>
                    @endif
                    @if($csAsks)<p class="cs-hook mt-8">{{ $csT('والأجوبة… في القاعة.', 'The answers are in the room.') }}</p>@endif
                </div>
                @endif
            </div>
        </div>

        {{-- The facts, the fee and the one button --}}
        <div class="mt-14 sm:mt-16">
            <dl class="cs-facts grid sm:grid-cols-2 lg:grid-cols-4">
                @foreach($csFacts as [$term, $value])
                    @continue(trim((string) $value) === '')
                    <div class="py-5 sm:px-6 {{ $loop->first ? 'sm:!ps-0' : '' }}"><dt>{{ $term }}</dt><dd>{{ $value }}</dd></div>
                @endforeach
            </dl>
            <div class="flex flex-col sm:flex-row sm:items-center gap-5 sm:gap-8 pt-7 border-t" style="border-color: var(--n-line)">
                <div class="flex-1">
                    <p class="text-4xl font-extrabold" style="color: var(--n-ink)">{{ $c['price'] }} <small class="text-base font-bold" style="color: var(--n-muted)">{{ $csT('د.ك', 'KWD') }}</small></p>
                    <p class="text-xs font-semibold mt-2" style="color: var(--n-muted)">
                        @if($deemaOn && $c['show_installments'] && !$c['is_full']){{ $csT('أو 4 دفعات مع deema', 'or 4 payments with deema') }} · @endif
                        @if($c['seats_left'] !== null){{ $c['is_full'] ? $csT('اكتمل العدد', 'Fully booked') : $csT('متبقي ' . $c['seats_left'] . ' مقعد', $c['seats_left'] . ' seats left') }} · @endif
                        {{ $csT('المقاعد محدودة', 'Limited seats') }}
                    </p>
                </div>
                <a href="{{ route('course.register', $c['slug']) }}" class="cs-link text-sm order-last sm:order-none">{{ $csT('كل التفاصيل', 'Full details') }}</a>
                <a href="{{ route('course.register', $c['slug']) }}" class="lx-btn lx-btn-light sm:min-w-[240px]">{{ $c['is_full'] ? $csT('بلّغني بالموعد القادم', 'Notify me') : $csT('احجز مقعدك', 'Book your seat') }}</a>
            </div>
            @if($csGift > 0 && !$c['is_full'])
                <p id="gift" class="mt-6 text-xs font-semibold leading-relaxed scroll-mt-24" style="color: var(--n-muted)">{{ $csT('كل من يسجّل بالسعر الكامل يحصل بعد الدفع على كود خصم بقيمة ' . \App\Models\CourseRegistration::giftAmountText() . ' د.ك، لدورته القادمة أو لمن يحب.', 'Book at full price and you get a ' . \App\Models\CourseRegistration::giftAmountText() . ' KWD code after paying, for your next course or someone you love.') }}</p>
            @endif
        </div>
    </div>
</section>

<script>
// The stage: one question at a time. Moves on every few seconds while in view (never with reduced motion);
// a tap on a number shows that question and stops the moving.
(function () {
    var stage = document.querySelector('[data-cs-stage]');
    if (!stage) return;
    var qs = stage.querySelectorAll('.cs-q'), dots = stage.querySelectorAll('.cs-dot');
    if (qs.length < 2) return;
    stage.classList.add('is-live');
    var index = stage.querySelector('.cs-index');
    if (index) { index.removeAttribute('aria-hidden'); dots.forEach(function (d) { d.removeAttribute('tabindex'); }); }
    var ms = 5200, i = 0, timer = null, stopped = false, seen = false;
    var calm = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    stage.style.setProperty('--cs-ms', ms + 'ms');
    function show(n) {
        i = (n + qs.length) % qs.length;
        qs.forEach(function (q, k) { q.classList.toggle('on', k === i); });
        dots.forEach(function (d, k) { d.classList.toggle('on', k === i); d.setAttribute('aria-pressed', k === i ? 'true' : 'false'); });
    }
    function play() {
        if (stopped || calm || timer) return;
        stage.classList.add('is-playing');
        // restart the line under the current number
        dots.forEach(function (d) { var b = d.querySelector('i'); b.style.animation = 'none'; b.offsetWidth; b.style.animation = ''; });
        timer = setInterval(function () { show(i + 1); dots.forEach(function (d) { var b = d.querySelector('i'); b.style.animation = 'none'; b.offsetWidth; b.style.animation = ''; }); }, ms);
    }
    function pause() { clearInterval(timer); timer = null; stage.classList.remove('is-playing'); }
    dots.forEach(function (d) {
        d.addEventListener('click', function () { stopped = true; pause(); show(+d.dataset.i); });
    });
    stage.addEventListener('mouseenter', pause);
    stage.addEventListener('mouseleave', function () { if (seen) play(); });
    if ('IntersectionObserver' in window) {
        new IntersectionObserver(function (entries) {
            entries.forEach(function (e) { seen = e.isIntersecting; seen ? play() : pause(); });
        }, { threshold: .35 }).observe(stage);
    } else { play(); }
    show(0);
})();
</script>
