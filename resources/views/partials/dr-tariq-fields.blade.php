{{-- The request fields of the Dr. Tariq box (partials/dr-tariq-thursday): in person / by phone, name, number, the button. --}}
<div class="grid grid-cols-2 gap-2.5 mb-3">
    @foreach(\App\Http\Controllers\DrTariqController::MODES as $key => $label)
        <label class="lx-choice">
            <input type="radio" name="mode" value="{{ $key }}" @checked($loop->first)>
            <span>@include('partials.lx-icon', ['i' => $key === 'in_person' ? 'building' : 'phone']) {{ $label[$drtLang] }}</span>
        </label>
    @endforeach
</div>
<div class="grid {{ ($stacked ?? false) ? '' : 'sm:grid-cols-2' }} gap-2.5 mb-4">
    <input type="text" name="name" maxlength="120" autocomplete="name" class="lx-input" placeholder="{{ $drtT('الاسم', 'Name') }}">
    <input type="tel" name="phone" required maxlength="20" dir="ltr" autocomplete="tel" class="lx-input {{ $drtAr ? 'text-right' : '' }}" placeholder="{{ $drtT('رقم الجوال (واتساب) *', 'Phone (WhatsApp) *') }}">
</div>

<button type="submit" class="drt-btn lx-btn lx-btn-primary w-full">
    <span class="drt-btn-label" data-default="{{ $drtT('اطلب موعدك مع د. طارق', 'Request your appointment') }}" data-day="{{ $drtT('اطلب موعدك يوم :day', 'Request :day') }}">{{ $drtT('اطلب موعدك مع د. طارق', 'Request your appointment') }}</span>
</button>
<p class="drt-msg hidden mt-3 text-sm font-bold text-red-700" role="status"></p>
<p class="mt-3 text-xs lx-muted font-semibold text-center">{{ $drtT('المواعيد محدودة · بياناتك سرية · يتواصل معك قسم المواعيد لتأكيد الموعد', 'Limited appointments · confidential · our team will confirm with you') }}</p>
