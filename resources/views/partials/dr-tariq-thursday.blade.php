{{-- "Book a consultation with Dr. Tariq" (in person or by phone) — the customer leaves a request (sent to the center system)
     and the secretaries call back. Shown on the homepage and the consultations page (Admin → Content switch).
     Admin → Content can also set his visit days: the block then becomes an appointment ticket — the visit days as tear-off
     calendar leaves (back-to-back days = one visit) on the ticket, the request form on its stub. The customer taps the day
     that suits them; past days are crossed out, and the block hides itself after the last day. --}}
@php
    $drtAr = app()->getLocale() == 'ar';
    $drtLang = $drtAr ? 'ar' : 'en';
    $drtT = fn ($ar, $en) => $drtAr ? $ar : $en;
    $drtSettings = \App\Models\SiteSetting::current();
    $drtCtl = \App\Http\Controllers\DrTariqController::class;
    $drtDated = $drtCtl::visitDays()->isNotEmpty();             // visit days were set in the admin
    $drtUpcoming = $drtCtl::upcomingDays();                      // …and these are still to come
    $drtVisits = $drtCtl::visits();
    $drtToday = now('Asia/Kuwait')->startOfDay();
    $drtFmt = fn (\Carbon\Carbon $d, string $f) => $d->copy()->locale($drtLang)->translatedFormat($f);
    $drtMonths = $drtUpcoming->map(fn ($d) => $drtFmt($d, 'F Y'))->unique()->implode(' – ');
    $drtMonthWord = $drtUpcoming->first() ? $drtFmt($drtUpcoming->first(), 'F') : '';
    // A course held on one of the visit days is marked on its calendar leaf, with a line under the calendar
    $drtCourses = $drtDated
        ? \App\Models\CourseOffer::upcoming()->filter(fn ($c) => $drtUpcoming->contains(fn ($d) => $d->toDateString() === $c->date->toDateString()))->map->toOfferArray()->keyBy('date')
        : collect();
    $drtAreas = [
        ['rings',   $drtT('الزوجية', 'Marriage')],
        ['family',  $drtT('التربوية', 'Parenting')],
        ['people',  $drtT('الاجتماعية', 'Social')],
        ['compass', $drtT('الحياتية', 'Life')],
    ];
    $drtPrices = $drtT('الجلسة الأولى ' . config('center.prices.dr_tariq_first') . ' د.ك · جلسة المتابعة ' . config('center.prices.dr_tariq_follow_up') . ' د.ك', 'First session ' . config('center.prices.dr_tariq_first') . ' KWD · follow-up ' . config('center.prices.dr_tariq_follow_up') . ' KWD');
@endphp
@if(($drtSettings['dr_tariq_thursday'] ?? '1') === '1' && (!$drtDated || $drtUpcoming->isNotEmpty()))
@include('partials.lx-styles')
@if($drtDated)
@once
@if($drtAr)
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Aref+Ruqaa:wght@700&display=swap">
@endif
<style>
    /* The appointment ticket: a main part and a stub, torn along a perforated line with two notches */
    .tk { position: relative; display: grid; background: var(--paper); border: 1px solid var(--line); border-radius: 18px; overflow: hidden; box-shadow: 0 40px 70px -55px rgba(74, 18, 29, .55); }
    @media (min-width: 1024px) { .tk { grid-template-columns: minmax(0, 1fr) 380px; } }
    .tk.hidden { display: none; }
    .tk-main { position: relative; padding: 26px 22px 30px; overflow: hidden; }
    @media (min-width: 640px) { .tk-main { padding: 36px 40px 40px; } }
    .tk-stub { position: relative; padding: 30px 22px; background: color-mix(in srgb, var(--gold) 7%, var(--paper)); border-top: 2px dashed var(--line); }
    @media (min-width: 640px) { .tk-stub { padding: 36px 34px; } }
    @media (min-width: 1024px) { .tk-stub { border-top: 0; border-inline-start: 2px dashed var(--line); } }
    .tk-notch { position: absolute; width: 28px; height: 28px; border-radius: 99px; background: var(--ivory); border: 1px solid var(--line); }
    .tk-notch.a { top: -15px; inset-inline-start: -15px; }
    .tk-notch.b { top: -15px; inset-inline-end: -15px; }
    @media (min-width: 1024px) {
        .tk-notch.a { top: -15px; inset-inline-start: -15px; inset-inline-end: auto; }
        .tk-notch.b { top: auto; bottom: -15px; inset-inline-start: -15px; inset-inline-end: auto; }
    }
    /* The month, very large and faint, behind the calendar */
    .tk-month { position: absolute; inset-inline-end: 26px; top: -22px; font-family: 'Aref Ruqaa', 'Tajawal', serif; font-weight: 700; font-size: clamp(7rem, 16vw, 12rem); line-height: 1; color: var(--wine); opacity: .055; pointer-events: none; user-select: none; white-space: nowrap; }
    .dark .tk-month { color: var(--gold-l); opacity: .07; }
    .tk-stub .lx-choice > span { padding: 12px; gap: 8px; font-size: 14px; white-space: nowrap; }
    @media (max-width: 420px) { .tk-stub .lx-choice > span { padding: 11px 9px; gap: 6px; font-size: 13px; } }
    .tk-avatar { width: 64px; height: 64px; flex-shrink: 0; margin: 6px; border-radius: 99px; overflow: hidden; background: var(--ivory); box-shadow: 0 0 0 1px var(--gold), 0 0 0 5px var(--paper), 0 0 0 6px color-mix(in srgb, var(--gold) 40%, transparent); }
    .tk-avatar img { width: 100%; height: 100%; object-fit: cover; object-position: top; }
    .tk-k { font-size: 12px; font-weight: 800; letter-spacing: .03em; color: var(--muted); }

    .drt-visit-head { display: flex; align-items: baseline; justify-content: space-between; gap: 12px; margin-bottom: 12px; }
    .drt-visit-head b { font-size: 14px; font-weight: 800; color: var(--ink); }
    .drt-visit-head span { font-size: 13px; font-weight: 700; color: var(--muted); }
    /* Tear-off calendar leaves */
    .drt-day { position: relative; display: block; cursor: pointer; }
    .drt-day input { position: absolute; opacity: 0; pointer-events: none; }
    .drt-day > span { display: flex; flex-direction: column; align-items: center; height: 100%; border: 1px solid var(--line); border-radius: 10px; overflow: hidden; background: var(--paper); transition: transform .2s ease, box-shadow .2s ease, border-color .2s; }
    .drt-day .lf-top { display: block; width: 100%; padding: 6px 2px 5px; text-align: center; font-size: 12px; font-weight: 800; color: #fff; background: var(--wine); }
    .drt-day b { font-size: 34px; font-weight: 800; line-height: 1; color: var(--ink); padding-top: 12px; font-variant-numeric: tabular-nums; }
    .drt-day .lf-mo { font-size: 12px; font-weight: 700; color: var(--muted); padding: 5px 0 11px; }
    .drt-day .lf-ev { font-size: 11px; font-weight: 800; color: var(--gold); margin-top: -6px; padding-bottom: 10px; }
    .drt-day:hover > span { border-color: color-mix(in srgb, var(--wine) 45%, var(--line)); transform: translateY(-2px); box-shadow: 0 14px 22px -16px rgba(74, 18, 29, .5); }
    .drt-day input:checked + span { border-color: var(--wine); box-shadow: 0 0 0 1px var(--wine), 0 16px 26px -16px rgba(74, 18, 29, .6); transform: translateY(-3px); }
    .drt-day input:checked + span b { color: var(--wine); }
    .drt-day input:focus-visible + span { outline: 2px solid var(--wine); outline-offset: 3px; }
    .dark .drt-day input:checked + span { border-color: var(--gold-l); box-shadow: 0 0 0 1px var(--gold-l); }
    .dark .drt-day input:checked + span b { color: var(--gold-l); }
    .drt-day.is-past { cursor: default; }
    .drt-day.is-past > span { background: transparent; border-style: dashed; transform: none; box-shadow: none; }
    .drt-day.is-past .lf-top { background: color-mix(in srgb, var(--muted) 45%, transparent); }
    .drt-day.is-past b { color: var(--muted); font-weight: 600; text-decoration: line-through; text-decoration-thickness: 1px; }
    .drt-mark { display: inline-block; width: 6px; height: 6px; border-radius: 99px; background: var(--gold); }
    .drt-note { display: flex; align-items: flex-start; gap: 10px; font-size: 14px; font-weight: 600; line-height: 1.8; }
    .drt-note .drt-mark { flex-shrink: 0; margin-top: 9px; }
    @media (prefers-reduced-motion: reduce) { .drt-day > span { transition: none; } .drt-day:hover > span, .drt-day input:checked + span { transform: none; } }
</style>
@endonce
<section id="dr-tariq" class="lx lx-ivory py-16 sm:py-24 scroll-mt-20" dir="{{ $drtAr ? 'rtl' : 'ltr' }}">
    <div class="container mx-auto px-4 sm:px-6 lg:px-8 max-w-6xl">
        <div class="max-w-3xl mb-10 sm:mb-12">
            <p class="lx-label mb-4">{{ $drtMonths }} · {{ $drtT('مركز مطمئنة، الكويت', 'Motmaena Center, Kuwait') }}</p>
            <h2 class="lx-h2 mb-4">{!! $drtT('يتواجد <span class="lx-wine whitespace-nowrap">' . e(config('doctor.name.ar')) . '</span> في مركز مطمئنة', '<span class="lx-wine whitespace-nowrap">' . e(config('doctor.name.en')) . '</span> at Motmaena Center') !!}</h2>
            <p class="lx-text">{{ $drtT('يستقبل الدكتور طارق في أيام زيارته عدداً محدوداً من المواعيد، حضورياً في المركز أو هاتفياً. اختر اليوم الأنسب لك من التذكرة، واترك رقمك، ويتواصل معك قسم المواعيد لتأكيد الوقت.', 'During his visit Dr. Tariq keeps a limited number of appointments, at the center or by phone. Pick a day on the ticket and leave your number; our appointments team will confirm a time with you.') }}</p>
        </div>

        <form class="drt-form tk" method="POST" action="{{ route('dr-tariq.request') }}" novalidate>
            @csrf
            <input type="text" name="website" tabindex="-1" autocomplete="off" class="hidden" aria-hidden="true">

            {{-- The ticket: who, and the days --}}
            <div class="tk-main">
                <span class="tk-month" aria-hidden="true">{{ $drtMonthWord }}</span>

                <div class="relative flex items-center gap-x-5 pb-6 mb-7 border-b" style="border-color: var(--line)">
                    <div class="tk-avatar"><img src="{{ asset('courses-img/dr-tariq-thumb.webp') }}" alt="{{ config('doctor.name.' . $drtLang) }}" width="256" height="256" loading="lazy"></div>
                    <div class="flex-1 min-w-0">
                        <p class="tk-k">{{ $drtT('موعد مع', 'An appointment with') }}</p>
                        <p class="text-lg font-extrabold" style="color: var(--ink)">{{ config('doctor.name.' . $drtLang) }}</p>
                        <p class="text-xs lx-muted font-semibold mt-0.5">{{ config('doctor.title.' . $drtLang) }}</p>
                    </div>
                </div>

                <fieldset class="relative">
                    <legend class="font-extrabold mb-5" style="color: var(--ink)">{{ $drtT('اختر اليوم الأنسب لك', 'Pick the day that suits you') }}</legend>
                    <div class="grid sm:grid-cols-2 gap-x-8 gap-y-7">
                        @foreach($drtVisits as $visit)
                            @php
                                $vFirst = $visit['days'][0];
                                $vLast = $visit['days'][count($visit['days']) - 1];
                                $vRange = $vFirst->eq($vLast) ? $drtFmt($vFirst, 'j F')
                                    : ($vFirst->format('Y-m') === $vLast->format('Y-m') ? $vFirst->format('j') . ' – ' . $drtFmt($vLast, 'j F') : $drtFmt($vFirst, 'j F') . ' – ' . $drtFmt($vLast, 'j F'));
                                $vName = count($drtVisits) === 1 && $visit['number'] === 1 ? $drtT('أيام الزيارة', 'Visit days') : $drtCtl::visitName($visit['number'], $drtLang);
                            @endphp
                            <div>
                                <div class="drt-visit-head"><b>{{ $vName }}</b><span>{{ $vRange }}</span></div>
                                <div class="grid grid-cols-3 gap-2.5">
                                    @foreach($visit['days'] as $d)
                                        @php
                                            $past = $d->lt($drtToday);
                                            $course = $drtCourses->get($d->toDateString());
                                        @endphp
                                        <label class="drt-day {{ $past ? 'is-past' : '' }}">
                                            <input type="radio" name="day" value="{{ $d->toDateString() }}" data-label="{{ $drtFmt($d, 'l j F') }}" @disabled($past)>
                                            <span>
                                                <span class="lf-top">{{ $drtFmt($d, 'l') }}</span>
                                                <b>{{ $d->format('j') }}</b>
                                                <span class="lf-mo">{{ $past ? $drtT('انتهى', 'Over') : $drtFmt($d, 'F') }}</span>
                                                @if($course && !$past)<span class="lf-ev"><i class="drt-mark" aria-hidden="true"></i> {{ $drtT('دورة مساءً', 'course, evening') }}</span>@endif
                                            </span>
                                        </label>
                                    @endforeach
                                </div>
                            </div>
                        @endforeach
                    </div>

                    @foreach($drtCourses as $course)
                        @php $cDay = \Carbon\Carbon::parse($course['date']); @endphp
                        <p class="drt-note mt-7">
                            <i class="drt-mark" aria-hidden="true"></i>
                            <span>
                                {{ $drtFmt($cDay, 'l j F') }}{{ $course['time'][$drtLang] ? '، ' . $course['time'][$drtLang] : '' }}:
                                {{ $drtT('دورة', 'the course') }} «{{ $course['name'][$drtLang] }}» {{ $drtT('مع الدكتور في المركز.', 'with Dr. Tariq at the center.') }}
                                <a href="{{ route('course.register', $course['slug']) }}" class="lx-link whitespace-nowrap">{{ $drtT('تفاصيل الدورة', 'Course details') }}</a>
                            </span>
                        </p>
                    @endforeach

                    <p class="text-xs lx-muted font-semibold mt-6">{{ $drtT('في الجوانب', 'Areas') }}: {{ collect($drtAreas)->pluck(1)->implode(' · ') }}</p>
                </fieldset>
            </div>

            {{-- The stub: the request --}}
            <div class="tk-stub">
                <i class="tk-notch a" aria-hidden="true"></i><i class="tk-notch b" aria-hidden="true"></i>
                <p class="tk-k mb-1">{{ $drtT('احجز من هنا', 'Book here') }}</p>
                <p class="lx-h3 mb-2">{{ $drtT('اطلب موعد استشارتك', 'Request your appointment') }}</p>
                <p class="text-sm font-bold mb-5" style="color: var(--ink)">{{ $drtPrices }}</p>
                @include('partials.dr-tariq-fields', ['stacked' => true])
            </div>
        </form>

        <div class="drt-done hidden lx-card p-8 sm:p-10 text-center">
            <div class="w-14 h-14 mx-auto mb-4 rounded-full flex items-center justify-center" style="border: 1px solid var(--gold)">@include('partials.lx-icon', ['i' => 'check', 'class' => '!w-7 !h-7'])</div>
            <p class="lx-h3 mb-2">{{ $drtT('وصل طلبك', 'Request received') }}</p>
            <p class="lx-text">{{ $drtT('سيتواصل معك قسم المواعيد قريباً لترتيب موعدك مع د. طارق.', 'Our appointments team will call you soon to arrange your appointment with Dr. Tariq.') }}</p>
            <p class="drt-done-day hidden mt-3 font-extrabold lx-wine"></p>
        </div>
    </div>
</section>
@else
{{-- Open booking (no visit days set) --}}
<section id="dr-tariq" class="lx lx-paper py-16 sm:py-24 scroll-mt-20" dir="{{ $drtAr ? 'rtl' : 'ltr' }}">
    <div class="container mx-auto px-4 sm:px-6 lg:px-8">
        <div class="grid lg:grid-cols-12 gap-12 lg:gap-16 items-center">
            <div class="lg:col-span-5">
                <div class="lx-photo max-w-[300px] sm:max-w-[360px] mx-auto">
                    <img src="{{ asset('photos/dr-tariq-smile.webp') }}" alt="{{ config('doctor.name.' . $drtLang) }}" loading="lazy" width="900" height="1486" class="aspect-[4/5] object-top">
                </div>
            </div>

            <div class="lg:col-span-7">
                <p class="lx-label mb-4">{{ $drtT('استشارة خاصة', 'Private consultation') }}</p>
                <h2 class="lx-h2 mb-2">{{ $drtT('احجز استشارتك مع', 'Book your consultation with') }} <span class="lx-wine whitespace-nowrap">{{ config('doctor.name.' . $drtLang) }}</span></h2>
                <p class="lx-muted font-semibold mb-5">{{ config('doctor.title.' . $drtLang) }} · {{ $drtT('المشرف العام على مراكز مطمئنة', 'Head of the Motmaena centers') }}</p>
                <p class="lx-text mb-7 max-w-2xl">{{ $drtT('جلسة خاصة مع الدكتور طارق، حضورياً في المركز أو هاتفياً. المواعيد محدودة؛ اترك بياناتك ويتواصل معك قسم المواعيد لتحديد الوقت المناسب.', 'A private session with Dr. Tariq, at the center or by phone. Appointments are limited — leave your details and our team will arrange a time with you.') }}</p>
                <p class="text-sm font-bold mb-7 -mt-4" style="color: var(--ink)">{{ $drtPrices }}</p>

                <p class="text-sm font-bold mb-3" style="color: var(--ink)">{{ $drtT('في الجوانب', 'Areas') }}</p>
                <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5 mb-8">
                    @foreach($drtAreas as [$icon, $area])
                        <div class="lx-card flex items-center gap-2.5 px-4 py-3 !rounded-[10px]">
                            @include('partials.lx-icon', ['i' => $icon])
                            <span class="font-bold" style="color: var(--ink)">{{ $area }}</span>
                        </div>
                    @endforeach
                </div>

                <form class="drt-form lx-card p-5 sm:p-6 lx-ivory" method="POST" action="{{ route('dr-tariq.request') }}" novalidate>
                    @csrf
                    <input type="text" name="website" tabindex="-1" autocomplete="off" class="hidden" aria-hidden="true">
                    <p class="font-extrabold mb-4" style="color: var(--ink)">{{ $drtT('اطلب موعد استشارتك', 'Request your appointment') }}</p>
                    @include('partials.dr-tariq-fields')
                </form>

                <div class="drt-done hidden lx-card lx-ivory p-8 text-center">
                    <div class="w-14 h-14 mx-auto mb-4 rounded-full flex items-center justify-center" style="border: 1px solid var(--gold)">@include('partials.lx-icon', ['i' => 'check', 'class' => '!w-7 !h-7'])</div>
                    <p class="lx-h3 mb-2">{{ $drtT('وصل طلبك', 'Request received') }}</p>
                    <p class="lx-text">{{ $drtT('سيتواصل معك قسم المواعيد قريباً لترتيب موعدك مع د. طارق.', 'Our appointments team will call you soon to arrange your appointment with Dr. Tariq.') }}</p>
                    <p class="drt-done-day hidden mt-3 font-extrabold lx-wine"></p>
                </div>
            </div>
        </div>
    </div>
</section>
@endif

@once
<script>
// The button names the chosen day ("اطلب موعدك يوم الأحد 6 ديسمبر")
document.addEventListener('change', function (e) {
    if (!e.target.matches || !e.target.matches('.drt-form input[name="day"]')) return;
    var label = e.target.closest('.drt-form').querySelector('.drt-btn-label');
    label.textContent = label.dataset.day.replace(':day', e.target.dataset.label);
});
document.addEventListener('submit', function (e) {
    var form = e.target.closest && e.target.closest('.drt-form');
    if (!form) return;
    e.preventDefault();
    var btn = form.querySelector('.drt-btn'), msg = form.querySelector('.drt-msg');
    btn.disabled = true;
    msg.classList.add('hidden');
    fetch(form.action, { method: 'POST', headers: { 'Accept': 'application/json' }, body: new FormData(form) })
        .then(function (r) { return r.json().then(function (d) { return { ok: r.ok, status: r.status, d: d }; }); })
        .then(function (res) {
            if (res.ok) {
                var day = form.querySelector('input[name="day"]:checked'), done = form.parentNode.querySelector('.drt-done');
                if (day) { var dd = done.querySelector('.drt-done-day'); dd.textContent = day.dataset.label; dd.classList.remove('hidden'); }
                form.classList.add('hidden');
                done.classList.remove('hidden');
                window.trackEvent && trackEvent('Lead', { content_name: 'dr_tariq' });
                return;
            }
            var errs = res.d.errors || {};
            var first = Object.keys(errs).map(function (k) { return errs[k][0]; })[0];
            msg.textContent = first || res.d.message || (res.status === 429 ? @json($drtT('محاولات كثيرة، حاول بعد دقيقة', 'Too many tries, wait a minute')) : '');
            msg.classList.remove('hidden');
        })
        .catch(function () { form.submit(); })
        .finally(function () { btn.disabled = false; });
});
</script>
@endonce
@endif
