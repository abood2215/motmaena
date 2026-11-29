<?php

namespace App\Http\Controllers;

use App\Models\ConsultationBooking;
use App\Models\SiteSetting;
use App\Services\CenterSystem;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;

/**
 * "Book with Dr. Tariq" (open booking, or his visit days set in Admin → Content) — the customer only leaves a request
 * (in person or by phone, name and number, and the visit day that suits them). It goes to the center system
 * (motmaina-center.com), where the secretaries see it on the Dr. Tariq appointments page and call back to fix the time and the fee.
 */
class DrTariqController extends Controller
{
    /** The customer doesn't pick a type — the secretaries ask on the call. */
    public const TOPIC = 'استشارة مع د. طارق (زوجية / تربوية / اجتماعية / حياتية)';

    public const MODES = [
        'in_person' => ['ar' => 'حضوري بالمركز', 'en' => 'In person'],
        'phone'     => ['ar' => 'هاتفية', 'en' => 'By phone'],
    ];

    private const TZ = 'Asia/Kuwait';

    public function store(Request $request, CenterSystem $center)
    {
        $open = static::upcomingDays()->map->toDateString()->all();
        $dayGone = $this->t('هذا اليوم لم يعد متاحاً، اختر يوماً آخر', 'That day is no longer available, please pick another');

        $data = $request->validate([
            'name'    => 'nullable|string|max:120',
            'phone'   => ['required', 'string', 'regex:/^\+?[0-9\s\-]{8,16}$/'],
            'mode'    => ['required', Rule::in(array_keys(self::MODES))],
            'day'     => ['nullable', 'date_format:Y-m-d', Rule::in($open)], // optional: one of the visit days still to come
            'notes'   => 'nullable|string|max:300',
            'website' => 'nullable|max:0', // honeypot
        ], [
            'phone.required'  => $this->t('اكتب رقم جوالك عشان نتواصل معك', 'Please enter your phone number'),
            'phone.regex'     => $this->t('رقم الجوال غير صحيح', 'Invalid phone number'),
            'mode.required'   => $this->t('اختار حضوري أو هاتفي', 'Choose in person or by phone'),
            'day.in'          => $dayGone,
            'day.date_format' => $dayGone,
        ]);

        $digits = preg_replace('/\D/', '', $data['phone']);
        if (strlen($digits) === 11 && str_starts_with($digits, '965')) $digits = substr($digits, 3);

        // The secretaries read the chosen day in the notes, in the center system as well as here
        $day = filled($data['day'] ?? null) ? Carbon::createFromFormat('!Y-m-d', $data['day'], self::TZ) : null;
        $notes = collect([
            $day ? 'اليوم المفضّل: ' . $day->copy()->locale('ar')->translatedFormat('l j F Y') : null,
            filled($data['notes'] ?? null) ? trim($data['notes']) : null,
        ])->filter()->implode(' · ');

        $booking = ConsultationBooking::create([
            'kind'           => 'dr_tariq',
            'name'           => filled($data['name'] ?? null) ? trim($data['name']) : null,
            'phone'          => $digits,
            'problem_type'   => self::TOPIC,
            'mode'           => self::MODES[$data['mode']]['ar'],
            'notes'          => $notes !== '' ? $notes : null,
            'preferred_date' => $day?->toDateString(),
        ]);

        $center->pushDoctorRequest($booking);

        $message = $this->t(
            'وصل طلبك ✓ قسم المواعيد رح يتواصل معك على رقمك لتأكيد موعدك.',
            'Request received ✓ Our appointments team will call you to confirm your appointment.'
        );

        return $request->expectsJson()
            ? response()->json(['ok' => true, 'message' => $message])
            : back()->with('drt_ok', $message);
    }

    /** Every visit day set in Admin → Content, in date order (Kuwait time). Past days are included so the page can show them as over. */
    public static function visitDays(): Collection
    {
        $value = (string) (SiteSetting::current()['dr_tariq_days'] ?? '');

        return collect(preg_split('/[\s,]+/', $value, -1, PREG_SPLIT_NO_EMPTY))
            ->map(fn ($d) => preg_match('/^\d{4}-\d{2}-\d{2}$/', $d) ? rescue(fn () => Carbon::createFromFormat('!Y-m-d', $d, self::TZ), null, false) : null)
            ->filter()
            ->unique(fn (Carbon $d) => $d->toDateString())
            ->sortBy(fn (Carbon $d) => $d->toDateString())
            ->values();
    }

    /** The visit days not over yet (today still counts). */
    public static function upcomingDays(): Collection
    {
        $today = now(self::TZ)->startOfDay();

        return static::visitDays()->filter(fn (Carbon $d) => $d->gte($today))->values();
    }

    /**
     * Visit days grouped into visits (back-to-back days are one visit), keeping only the visits that still have a day to come.
     * Each visit: ['number' => its place among all the set visits, from 1, 'days' => [Carbon, …]].
     */
    public static function visits(): array
    {
        $groups = [];
        $prev = null;
        foreach (static::visitDays() as $day) {
            if (!$prev || $prev->copy()->addDay()->toDateString() !== $day->toDateString()) $groups[] = [];
            $groups[count($groups) - 1][] = $day;
            $prev = $day;
        }

        $today = now(self::TZ)->startOfDay();
        $visits = [];
        foreach ($groups as $i => $days) {
            if ($days[count($days) - 1]->gte($today)) $visits[] = ['number' => $i + 1, 'days' => $days];
        }

        return $visits;
    }

    /** "6 – 8 و20 – 22 ديسمبر" / "6 – 8 & 20 – 22 December": the visits still to come, in a few words. */
    public static function visitsSummary(string $lang): string
    {
        $visits = static::visits();
        if (!$visits) return '';

        $all = collect($visits)->flatMap(fn ($v) => $v['days']);
        $oneMonth = $all->map->format('Y-m')->unique()->count() === 1;
        $month = fn (Carbon $d) => $d->copy()->locale($lang)->translatedFormat('F');

        $parts = array_map(function ($v) use ($oneMonth, $month) {
            $first = $v['days'][0];
            $last = $v['days'][count($v['days']) - 1];
            if ($first->eq($last)) return $first->format('j') . ($oneMonth ? '' : ' ' . $month($first));
            if ($first->format('Y-m') === $last->format('Y-m')) {
                return $first->format('j') . ' – ' . $last->format('j') . ($oneMonth ? '' : ' ' . $month($last));
            }
            return $first->format('j') . ' ' . $month($first) . ' – ' . $last->format('j') . ' ' . $month($last);
        }, $visits);

        $text = $lang === 'ar' ? implode(' و', $parts) : implode(' & ', $parts);

        return $oneMonth ? $text . ' ' . $month($all->first()) : $text;
    }

    /** الزيارة الأولى / First visit … */
    public static function visitName(int $number, string $lang): string
    {
        $ar = [1 => 'الأولى', 'الثانية', 'الثالثة', 'الرابعة', 'الخامسة', 'السادسة'];
        $en = [1 => 'First', 'Second', 'Third', 'Fourth', 'Fifth', 'Sixth'];

        return $lang === 'ar'
            ? 'الزيارة ' . ($ar[$number] ?? $number)
            : ($en[$number] ?? '#' . $number) . ' visit';
    }

    private function t(string $ar, string $en): string
    {
        return app()->getLocale() === 'ar' ? $ar : $en;
    }
}
