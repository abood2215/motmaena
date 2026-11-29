{{-- "Book a consultation with Dr. Tariq" (in person or by phone) — the customer leaves a request (sent to the center system)
     and the secretaries call back. Shown on the homepage and the consultations page (Admin → Content switch).
     Admin → Content can also set his visit days: then the block shows them as a small calendar (back-to-back days = one visit),
     the customer taps the day that suits them, past days are crossed out, and the block hides itself after the last day. --}}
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
    // A course held on one of the visit days gets a small mark in the calendar and a line under it
    $drtCourses = $drtDated
        ? \App\Models\CourseOffer::upcoming()->filter(fn ($c) => $drtUpcoming->contains(fn ($d) => $d->toDateString() === $c->date->toDateString()))->map->toOfferArray()->keyBy('date')
        : collect();
    $drtAreas = [
        ['rings',   $drtT('الزوجية', 'Marriage')],
        ['family',  $drtT('التربوية', 'Parenting')],
        ['people',  $drtT('الاجتماعية', 'Social')],
        ['compass', $drtT('الحياتية', 'Life')],
    ];
@endphp
@if(($drtSettings['dr_tariq_thursday'] ?? '1') === '1' && (!$drtDated || $drtUpcoming->isNotEmpty()))
@include('partials.lx-styles')
@once
<style>
    /* Visit calendar: one row of day cards per visit, under a hairline with the visit's name and dates */
    .drt-visit-head { display: flex; align-items: baseline; justify-content: space-between; gap: 12px; padding-bottom: 10px; margin-bottom: 12px; border-bottom: 1px solid color-mix(in srgb, var(--gold) 60%, transparent); }
    .drt-visit-head b { font-size: 14px; font-weight: 800; color: var(--ink); }
    .drt-visit-head span { font-size: 13px; font-weight: 700; color: var(--muted); }
    .drt-day { position: relative; display: block; cursor: pointer; }
    .drt-day input { position: absolute; opacity: 0; pointer-events: none; }
    .drt-day > span { display: flex; flex-direction: column; align-items: center; gap: 3px; padding: 12px 4px 10px; border: 1px solid var(--line); border-radius: 10px; background: var(--paper); transition: border-color .15s, box-shadow .15s, background-color .15s; }
    .drt-day small { font-size: 12px; font-weight: 700; color: var(--muted); line-height: 1.3; }
    .drt-day b { font-size: 30px; font-weight: 800; line-height: 1.05; color: var(--ink); font-variant-numeric: tabular-nums; }
    .drt-day:hover > span { border-color: color-mix(in srgb, var(--wine) 40%, var(--line)); }
    .drt-day input:checked + span { border-color: var(--wine); box-shadow: inset 0 0 0 1px var(--wine); background: color-mix(in srgb, var(--wine) 4%, var(--paper)); }
    .drt-day input:checked + span b { color: var(--wine); }
    .drt-day input:focus-visible + span { outline: 2px solid var(--wine); outline-offset: 2px; }
    .dark .drt-day input:checked + span { border-color: var(--gold-l); box-shadow: inset 0 0 0 1px var(--gold-l); }
    .dark .drt-day input:checked + span b { color: var(--gold-l); }
    .drt-day.is-past { cursor: default; }
    .drt-day.is-past > span { background: transparent; border-style: dashed; }
    .drt-day.is-past b { color: var(--muted); font-weight: 600; text-decoration: line-through; text-decoration-thickness: 1px; }
    .drt-mark { position: absolute; top: 9px; inset-inline-end: 9px; width: 6px; height: 6px; border-radius: 99px; background: var(--gold); }
    .drt-note { display: flex; align-items: flex-start; gap: 10px; font-size: 14px; font-weight: 600; line-height: 1.8; }
    .drt-note .drt-mark { position: static; flex-shrink: 0; margin-top: 9px; }
</style>
@endonce
<section id="dr-tariq" class="lx lx-paper py-16 sm:py-24 scroll-mt-20" dir="{{ $drtAr ? 'rtl' : 'ltr' }}">
    <div class="container mx-auto px-4 sm:px-6 lg:px-8">
        <div class="grid lg:grid-cols-12 gap-12 lg:gap-16 {{ $drtDated ? 'items-start' : 'items-center' }}">

            {{-- Portrait --}}
            <div class="lg:col-span-5 {{ $drtDated ? 'lg:sticky lg:top-28' : '' }}">
                <div class="lx-photo max-w-[300px] sm:max-w-[360px] mx-auto">
                    <img src="{{ asset('photos/dr-tariq-smile.webp') }}" alt="{{ config('doctor.name.' . $drtLang) }}" loading="lazy" width="900" height="1486" class="aspect-[4/5] object-top">
                </div>
            </div>

            {{-- Offer + request form --}}
            <div class="lg:col-span-7">
                @if($drtDated)
                    <p class="lx-label mb-4">{{ $drtMonths }} · {{ $drtT('مركز مطمئنة، الكويت', 'Motmaena Center, Kuwait') }}</p>
                    <h2 class="lx-h2 mb-2">{!! $drtT('يتواجد <span class="lx-wine whitespace-nowrap">' . e(config('doctor.name.ar')) . '</span> في مركز مطمئنة', '<span class="lx-wine whitespace-nowrap">' . e(config('doctor.name.en')) . '</span> at Motmaena Center') !!}</h2>
                @else
                    <p class="lx-label mb-4">{{ $drtT('استشارة خاصة', 'Private consultation') }}</p>
                    <h2 class="lx-h2 mb-2">{{ $drtT('احجز استشارتك مع', 'Book your consultation with') }} <span class="lx-wine whitespace-nowrap">{{ config('doctor.name.' . $drtLang) }}</span></h2>
                @endif
                <p class="lx-muted font-semibold mb-5">{{ config('doctor.title.' . $drtLang) }} · {{ $drtT('المشرف العام على مراكز مطمئنة', 'Head of the Motmaena centers') }}</p>
                <p class="lx-text mb-7 max-w-2xl">
                    @if($drtDated)
                        {{ $drtT('يستقبل الدكتور طارق في أيام زيارته عدداً محدوداً من المواعيد، حضورياً في المركز أو هاتفياً. اختر اليوم الأنسب لك واترك رقمك، ويتواصل معك قسم المواعيد لتأكيد الوقت.', 'During his visit Dr. Tariq keeps a limited number of appointments, at the center or by phone. Pick the day that suits you and leave your number; our appointments team will confirm a time with you.') }}
                    @else
                        {{ $drtT('جلسة خاصة مع الدكتور طارق، حضورياً في المركز أو هاتفياً. المواعيد محدودة؛ اترك بياناتك ويتواصل معك قسم المواعيد لتحديد الوقت المناسب.', 'A private session with Dr. Tariq, at the center or by phone. Appointments are limited — leave your details and our team will arrange a time with you.') }}
                    @endif
                </p>
                <p class="text-sm font-bold mb-7 -mt-4" style="color: var(--ink)">{{ $drtT('الجلسة الأولى ' . config('center.prices.dr_tariq_first') . ' د.ك · جلسة المتابعة ' . config('center.prices.dr_tariq_follow_up') . ' د.ك', 'First session ' . config('center.prices.dr_tariq_first') . ' KWD · follow-up ' . config('center.prices.dr_tariq_follow_up') . ' KWD') }}</p>

                @if($drtDated)
                    <p class="text-sm lx-muted font-semibold mb-8 -mt-4">{{ $drtT('في الجوانب', 'Areas') }}: {{ collect($drtAreas)->pluck(1)->implode(' · ') }}</p>
                @else
                    <p class="text-sm font-bold mb-3" style="color: var(--ink)">{{ $drtT('في الجوانب', 'Areas') }}</p>
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5 mb-8">
                        @foreach($drtAreas as [$icon, $area])
                            <div class="lx-card flex items-center gap-2.5 px-4 py-3 !rounded-[10px]">
                                @include('partials.lx-icon', ['i' => $icon])
                                <span class="font-bold" style="color: var(--ink)">{{ $area }}</span>
                            </div>
                        @endforeach
                    </div>
                @endif

                <form class="drt-form" method="POST" action="{{ route('dr-tariq.request') }}" novalidate>
                    @csrf
                    <input type="text" name="website" tabindex="-1" autocomplete="off" class="hidden" aria-hidden="true">

                    {{-- The visit calendar: each day is a choice (optional — the secretaries ask on the call otherwise) --}}
                    @if($drtDated)
                    <fieldset class="mb-7">
                        <legend class="font-extrabold mb-4" style="color: var(--ink)">{{ $drtT('اختر اليوم الأنسب لك', 'Pick the day that suits you') }}</legend>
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
                                    <div class="grid grid-cols-3 gap-2">
                                        @foreach($visit['days'] as $d)
                                            @php
                                                $past = $d->lt($drtToday);
                                                $course = $drtCourses->get($d->toDateString());
                                            @endphp
                                            <label class="drt-day {{ $past ? 'is-past' : '' }}" @if($course) title="{{ $drtT('مساءً: ' . $course['title']['ar'], 'Evening: ' . $course['title']['en']) }}" @endif>
                                                <input type="radio" name="day" value="{{ $d->toDateString() }}" data-label="{{ $drtFmt($d, 'l j F') }}" @disabled($past)>
                                                <span>
                                                    <small>{{ $drtFmt($d, 'l') }}</small>
                                                    <b>{{ $d->format('j') }}</b>
                                                    <small>{{ $past ? $drtT('انتهى', 'Over') : $drtFmt($d, 'F') }}</small>
                                                </span>
                                                @if($course && !$past)<i class="drt-mark" aria-hidden="true"></i>@endif
                                            </label>
                                        @endforeach
                                    </div>
                                </div>
                            @endforeach
                        </div>

                        @foreach($drtCourses as $course)
                            @php $cDay = \Carbon\Carbon::parse($course['date']); @endphp
                            <p class="drt-note mt-5">
                                <i class="drt-mark" aria-hidden="true"></i>
                                <span>
                                    {{ $drtFmt($cDay, 'l j F') }}{{ $course['time'][$drtLang] ? '، ' . $course['time'][$drtLang] : '' }}:
                                    {{ $drtT('دورة', 'the course') }} «{{ $course['name'][$drtLang] }}» {{ $drtT('مع الدكتور في المركز.', 'with Dr. Tariq at the center.') }}
                                    <a href="{{ route('course.register', $course['slug']) }}" class="lx-link whitespace-nowrap">{{ $drtT('تفاصيل الدورة', 'Course details') }}</a>
                                </span>
                            </p>
                        @endforeach
                    </fieldset>
                    @endif

                    <div class="lx-card p-5 sm:p-6 lx-ivory">
                        <p class="font-extrabold mb-4" style="color: var(--ink)">{{ $drtT('اطلب موعد استشارتك', 'Request your appointment') }}</p>

                        <div class="grid grid-cols-2 gap-2.5 mb-3">
                            @foreach(\App\Http\Controllers\DrTariqController::MODES as $key => $label)
                                <label class="lx-choice">
                                    <input type="radio" name="mode" value="{{ $key }}" @checked($loop->first)>
                                    <span>@include('partials.lx-icon', ['i' => $key === 'in_person' ? 'building' : 'phone']) {{ $label[$drtLang] }}</span>
                                </label>
                            @endforeach
                        </div>
                        <div class="grid sm:grid-cols-2 gap-2.5 mb-4">
                            <input type="text" name="name" maxlength="120" autocomplete="name" class="lx-input" placeholder="{{ $drtT('الاسم', 'Name') }}">
                            <input type="tel" name="phone" required maxlength="20" dir="ltr" autocomplete="tel" class="lx-input {{ $drtAr ? 'text-right' : '' }}" placeholder="{{ $drtT('رقم الجوال (واتساب) *', 'Phone (WhatsApp) *') }}">
                        </div>

                        <button type="submit" class="drt-btn lx-btn lx-btn-primary w-full">
                            <span class="drt-btn-label" data-default="{{ $drtT('اطلب موعدك مع د. طارق', 'Request your appointment') }}" data-day="{{ $drtT('اطلب موعدك يوم :day', 'Request :day') }}">{{ $drtT('اطلب موعدك مع د. طارق', 'Request your appointment') }}</span>
                        </button>
                        <p class="drt-msg hidden mt-3 text-sm font-bold text-red-700" role="status"></p>
                        <p class="mt-3 text-xs lx-muted font-semibold text-center">{{ $drtT('المواعيد محدودة · بياناتك سرية · يتواصل معك قسم المواعيد لتأكيد الموعد', 'Limited appointments · confidential · our team will confirm with you') }}</p>
                    </div>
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
