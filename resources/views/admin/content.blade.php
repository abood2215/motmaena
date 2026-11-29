@extends('admin.layout')

@section('title', 'محتوى الموقع')

@section('content')

{{-- ═══ Contact + announcement ═══ --}}
<div class="card">
  <h3>📞 معلومات التواصل وشريط الإعلان</h3>
  <form method="POST" action="{{ route('admin.content.settings') }}">
    @csrf
    <div class="field-grid">
      <div>
        <label>رقم الواتساب (مع مفتاح الدولة)</label>
        <input name="whatsapp" value="{{ old('whatsapp', $settings['whatsapp']) }}" dir="ltr" required>
        <p class="hint">بيتغيّر بكل أزرار الواتساب بالموقع.</p>
      </div>
      <div>
        <label>رقم الهاتف للاتصال</label>
        <input name="phone" value="{{ old('phone', $settings['phone']) }}" dir="ltr" required>
      </div>
      <div>
        <label>العنوان (عربي)</label>
        <input name="address_ar" value="{{ old('address_ar', $settings['address_ar']) }}" required maxlength="200">
      </div>
      <div>
        <label>العنوان (إنجليزي)</label>
        <input name="address_en" value="{{ old('address_en', $settings['address_en']) }}" maxlength="200" dir="ltr">
      </div>
      <div>
        <label>نص شريط الإعلان أعلى الصفحة الرئيسية (عربي)</label>
        <input name="announcement_ar" value="{{ old('announcement_ar', $settings['announcement_ar']) }}" maxlength="160" placeholder="فاضي = يطلع اسم الدورة المميّزة وتاريخها وسعرها تلقائياً">
      </div>
      <div>
        <label>نص شريط الإعلان (إنجليزي)</label>
        <input name="announcement_en" value="{{ old('announcement_en', $settings['announcement_en']) }}" maxlength="160" dir="ltr">
      </div>
      <div>
        <label>🎁 قيمة كود الهدية (د.ك) — 0 يوقفه</label>
        <input name="gift_code_kwd" type="number" step="0.5" min="0" max="1000" value="{{ old('gift_code_kwd', $settings['gift_code_kwd']) }}" required>
        <p class="hint">كل اللي بيدفع بدون كود خصم بياخد كود هدية بهالقيمة، مرة وحدة على أي دورة (إله أو لحدا بيهديه).</p>
      </div>
      <div class="full">
        <input type="hidden" name="dr_tariq_thursday" value="0">
        <label class="check"><input type="checkbox" name="dr_tariq_thursday" value="1" @checked(old('dr_tariq_thursday', $settings['dr_tariq_thursday']) === '1')> 📅 إظهار "اطلب موعدك مع د. طارق" (الرئيسية وصفحة الاستشارات)</label>
        @php
            $drtDays = array_values(array_filter((array) old('dr_tariq_days', explode(',', (string) ($settings['dr_tariq_days'] ?? '')))));
            $drtSlots = max(8, count($drtDays) + 2);
        @endphp
        <label style="display:block;margin-top:8px">أيام زيارة د. طارق (اختياري)</label>
        <div style="display:flex;flex-wrap:wrap;gap:8px">
          @for($i = 0; $i < $drtSlots; $i++)
            <input type="date" name="dr_tariq_days[]" value="{{ $drtDays[$i] ?? '' }}" style="max-width:170px" aria-label="يوم زيارة {{ $i + 1 }}">
          @endfor
        </div>
        <p class="hint">الطلبات بتوصل لنظام المركز (صفحة "مواعيد د. طارق الحبيب" + إشعار 📅 للسكرتارية)، وبتطلع كمان بصفحة الاستشارات هون. حط كل يوم بخانة: الأيام المتتالية بتنعرض كزيارة وحدة (الزيارة الأولى، الثانية…)، والزائر بيختار اليوم اللي بيناسبه وبيوصل اليوم مع الطلب. اليوم اللي بيمرّ بينشطب لحاله، وبعد آخر يوم القسم بيختفي. كل الخانات فاضية = حجز مفتوح (حضوري أو هاتفي). شيل الصح إذا اكتملت المواعيد.</p>
      </div>
      <div class="full">
        <input type="hidden" name="psych_soon" value="0">
        <label class="check"><input type="checkbox" name="psych_soon" value="1" @checked(old('psych_soon', $settings['psych_soon']) === '1')> 🧠 إظهار إعلان "المركز النفسي — قريباً" بالصفحة الرئيسية</label>
        <p class="hint">اللي بيسجّلوا أرقامهم فيه بيطلعوا بصفحة "بلّغني" تحت "المركز النفسي (قريباً)". شيل الصح لما يفتح المركز.</p>
      </div>
    </div>
    <div style="margin-top:12px"><button class="btn btn-primary">حفظ</button></div>
  </form>
</div>

{{-- ═══ Ad / analytics tracking ═══ --}}
@php $tr = \App\Models\SiteSetting::tracking(); @endphp
<div class="card" id="tracking">
  <h3>📊 التتبّع والإعلانات <span class="small">(حط الأرقام من حسابات الإعلانات — بتشتغل فوراً، والفاضي = موقوف)</span></h3>
  <form method="POST" action="{{ route('admin.content.tracking') }}">
    @csrf
    <div class="field-grid">
      @foreach([
        ['tr_ga4', 'ga4', 'Google Analytics 4 — Measurement ID', 'G-AB12CD34EF', 'Google Analytics ← Admin ← Data streams ← الموقع'],
        ['tr_meta_pixel', 'meta_pixel', 'Meta Pixel ID (إنستغرام وفيسبوك)', '123456789012345', 'Meta Events Manager ← Data sources ← Pixel'],
        ['tr_tiktok_pixel', 'tiktok_pixel', 'TikTok Pixel ID', 'C1ABCDEF2GHIJ3KLMN4O', 'TikTok Ads Manager ← Assets ← Events ← Web'],
        ['tr_snap_pixel', 'snap_pixel', 'Snap Pixel ID (سناب شات)', '1a2b3c4d-1234-5678-9abc-1234567890ab', 'Snapchat Ads Manager ← Events Manager'],
        ['tr_google_verification', 'google_verification', 'كود تحقق Google Search Console', 'abc123…', 'Search Console ← إضافة موقع ← URL prefix ← HTML tag (الصق الوسم كامل أو الكود)'],
        ['tr_meta_verification', 'meta_verification', 'كود تحقق الدومين من Meta', 'abcd1234…', 'Business Settings ← Brand safety ← Domains ← Meta-tag'],
      ] as [$key, $name, $label, $ph, $hint])
      <div>
        <label>{{ $label }} @if($tr[$name])<span class="tag on" style="font-size:10px">✓ شغّال</span>@endif</label>
        <input name="{{ $key }}" value="{{ old($key, $settings[$key] ?? '') }}" dir="ltr" placeholder="{{ $ph }}" maxlength="300">
        <p class="hint">{{ $hint }}</p>
        @error($key)<p class="hint" style="color:#b91c1c;font-weight:700">{{ $message }}</p>@enderror
      </div>
      @endforeach
    </div>
    <p class="hint" style="margin-top:8px">الأحداث اللي بتنبعت: زيارة كل صفحة · ضغط واتساب · بدء الدفع · الدفع (بالمبلغ) · ترك الرقم (بلّغني / طلب موعد د. طارق / الاستشارات).</p>
    <div style="margin-top:12px"><button class="btn btn-primary">حفظ التتبّع</button></div>
  </form>
</div>

{{-- ═══ Testimonials ═══ --}}
<div class="card">
  <h3>💬 آراء المتدربين <span class="small">(القسم بيظهر بالصفحة الرئيسية بس إذا في رأي واحد ظاهر على الأقل — حط آراء حقيقية فقط وبإذن أصحابها)</span></h3>

  @foreach($testimonials as $t)
  <details class="edit-box">
    <summary>
      <span>@if($t->registration_id && !$t->is_active)<span class="tag pending">تقييم جديد من متدرب</span> @endif{{ $t->name }} <span style="color:#f59e0b">{{ str_repeat('★', $t->rating) }}</span> <span class="small">— {{ \Illuminate\Support\Str::limit($t->quote, 60) }}</span></span>
      <span class="tag {{ $t->is_active ? 'on' : 'off' }}">{{ $t->is_active ? 'ظاهر' : 'مخفي' }}</span>
    </summary>
    <form method="POST" action="{{ route('admin.content.testimonials.update', $t) }}" class="field-grid">
      @csrf @method('PUT')
      @include('admin.partials.testimonial-fields', ['t' => $t])
      <div class="full row-actions">
        <button class="btn btn-primary btn-sm">حفظ</button>
        <button form="del-t-{{ $t->id }}" class="btn btn-outline btn-sm" style="color:#b91c1c">حذف</button>
      </div>
    </form>
    <form id="del-t-{{ $t->id }}" method="POST" action="{{ route('admin.content.testimonials.destroy', $t) }}" onsubmit="return confirm('حذف الرأي؟')">@csrf @method('DELETE')</form>
  </details>
  @endforeach

  <details class="edit-box" @if($testimonials->isEmpty()) open @endif>
    <summary><span>+ إضافة رأي جديد</span></summary>
    <form method="POST" action="{{ route('admin.content.testimonials.store') }}" class="field-grid">
      @csrf
      @include('admin.partials.testimonial-fields', ['t' => new \App\Models\Testimonial(['rating' => 5, 'is_active' => true])])
      <div class="full"><button class="btn btn-primary btn-sm">إضافة</button></div>
    </form>
  </details>
</div>

{{-- ═══ FAQ ═══ --}}
<div class="card">
  <h3>❓ الأسئلة الشائعة بالصفحة الرئيسية</h3>

  @foreach($faqs as $f)
  <details class="edit-box">
    <summary>
      <span>{{ $f->question_ar }}</span>
      <span class="tag {{ $f->is_active ? 'on' : 'off' }}">{{ $f->is_active ? 'ظاهر' : 'مخفي' }}</span>
    </summary>
    <form method="POST" action="{{ route('admin.content.faqs.update', $f) }}" class="field-grid">
      @csrf @method('PUT')
      @include('admin.partials.faq-fields', ['f' => $f])
      <div class="full row-actions">
        <button class="btn btn-primary btn-sm">حفظ</button>
        <button form="del-f-{{ $f->id }}" class="btn btn-outline btn-sm" style="color:#b91c1c">حذف</button>
      </div>
    </form>
    <form id="del-f-{{ $f->id }}" method="POST" action="{{ route('admin.content.faqs.destroy', $f) }}" onsubmit="return confirm('حذف السؤال؟')">@csrf @method('DELETE')</form>
  </details>
  @endforeach

  <details class="edit-box">
    <summary><span>+ إضافة سؤال جديد</span></summary>
    <form method="POST" action="{{ route('admin.content.faqs.store') }}" class="field-grid">
      @csrf
      @include('admin.partials.faq-fields', ['f' => new \App\Models\Faq(['is_active' => true])])
      <div class="full"><button class="btn btn-primary btn-sm">إضافة</button></div>
    </form>
  </details>
</div>
@endsection
