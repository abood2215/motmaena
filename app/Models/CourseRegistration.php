<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

class CourseRegistration extends Model
{
    protected $fillable = [
        'course_key', 'name', 'phone', 'email', 'customer_note', 'terms_accepted_at',
        'discount_code_id', 'discount_code',
        'original_amount', 'discount_amount', 'final_amount',
        'status', 'invoice_id', 'payment_id', 'payment_method', 'paid_at', 'admin_notes',
        'utm_source', 'utm_medium', 'utm_campaign', 'referrer', 'followed_up_at',
        'review_token', 'review_requested_at',
        'center_patient_id', 'center_rec_id', 'center_synced_at', 'center_error',
        'bundle_key', 'bundle_group',
    ];

    protected $casts = [
        'original_amount' => 'decimal:3',
        'discount_amount' => 'decimal:3',
        'final_amount'    => 'decimal:3',
        'paid_at'         => 'datetime',
        'terms_accepted_at' => 'datetime',
        'followed_up_at'  => 'datetime',
        'review_requested_at' => 'datetime',
        'center_synced_at' => 'datetime',
    ];

    public function discountCode()
    {
        return $this->belongsTo(DiscountCode::class);
    }

    /** The review this trainee left through their review link. */
    public function testimonial()
    {
        return $this->hasOne(Testimonial::class, 'registration_id');
    }

    /**
     * Started but never paid, not yet contacted, the course can still be paid for,
     * and the same phone hasn't paid for that course since.
     */
    public function scopeNeedsFollowUp($query)
    {
        return $query->where('status', '!=', 'paid')
            ->whereNull('followed_up_at')
            // Only people who can still pay: a package, or a course that is still open (not held, not closed)
            ->where(fn ($q) => $q->where('course_key', 'like', 'pkg-%')
                ->orWhereIn('course_key', CourseOffer::open()->select('slug')))
            ->whereNotExists(function ($q) {
                $q->selectRaw('1')->from('course_registrations as paid_reg')
                    ->whereColumn('paid_reg.phone', 'course_registrations.phone')
                    ->whereColumn('paid_reg.course_key', 'course_registrations.course_key')
                    ->where('paid_reg.status', 'paid');
            });
    }

    /** Short label for where this registration came from, e.g. "instagram / story" or "google.com". */
    public function sourceLabel(): string
    {
        if ($this->utm_source) {
            return $this->utm_source . ($this->utm_medium ? ' / ' . $this->utm_medium : '');
        }
        return $this->referrer ?: 'مباشر';
    }

    /** The registrations paid together with this one (a bundle), or just this one. */
    public function group(): \Illuminate\Support\Collection
    {
        return $this->bundle_group
            ? static::where('bundle_group', $this->bundle_group)->orderBy('id')->get()
            : collect([$this]);
    }

    /** What the customer pays in one go: the bundle total, or this registration's price. */
    public function amountDue(): float
    {
        return round((float) $this->group()->sum('final_amount'), 3);
    }

    public function bundle(): ?CourseBundle
    {
        return $this->bundle_key ? CourseBundle::where('slug', $this->bundle_key)->first() : null;
    }

    public function offer(): ?array
    {
        if ($this->isPackage()) {
            $package = self::package($this->course_key);
            return $package ? ['title' => $package['title'], 'price' => $package['price'], 'is_package' => true] : null;
        }

        return CourseOffer::where('slug', $this->course_key)->first()?->toOfferArray();
    }

    /** A session package (config/center.php "packages"), not a course. */
    public function isPackage(): bool
    {
        return str_starts_with((string) $this->course_key, 'pkg-');
    }

    /** A package from config/center.php: ['sessions', 'price', 'title' => ['ar', 'en'], 'center_code'], or null. */
    public static function package(string $key): ?array
    {
        return str_starts_with($key, 'pkg-') ? config('center.packages.' . $key) : null;
    }

    /**
     * Mark as paid exactly once (safe against double callbacks), and count the discount code use.
     */
    public function markPaid(?string $paymentId, ?string $method): void
    {
        $newlyPaid = DB::transaction(function () use ($paymentId, $method) {
            $fresh = static::whereKey($this->id)->lockForUpdate()->first();
            if ($fresh->status === 'paid') return false;

            $fresh->update([
                'status'         => 'paid',
                'payment_id'     => $paymentId,
                'payment_method' => $method,
                'paid_at'        => now(),
            ]);

            if ($fresh->discount_code_id && $code = DiscountCode::whereKey($fresh->discount_code_id)->lockForUpdate()->first()) {
                // Should not happen (unpaid checkouts hold the code), but if it does the admin must see it
                if ($code->max_uses !== null && $code->used_count >= $code->max_uses) {
                    $fresh->update(['admin_notes' => trim($fresh->admin_notes . "\n⚠️ الكود {$code->code} كان مستخدم بالكامل قبل هالدفعة — انخصم أكثر من مرة")]);
                    Log::warning('Discount code used past its limit', ['code' => $code->code, 'registration' => $fresh->id]);
                }
                $code->increment('used_count');
            }

            return true;
        });

        $this->refresh();

        if ($newlyPaid) {
            $this->update(['review_token' => $this->review_token ?: Str::random(32)]);
            $this->issueGiftCode();
            app(\App\Services\CenterSystem::class)->push($this);
            $this->notifyAdmin();
        }
    }

    /** Gift code characters: no 0/O, 1/I/L look-alikes. */
    private const CODE_CHARS = 'ABCDEFGHJKMNPQRSTUVWXYZ23456789';

    public static function giftAmount(): float
    {
        return (float) (SiteSetting::current()['gift_code_kwd'] ?? 0);
    }

    /** Gift amount for display: 10.000 -> "10", 7.5 -> "7.5". */
    public static function giftAmountText(): string
    {
        return rtrim(rtrim(number_format(self::giftAmount(), 3), '0'), '.');
    }

    /** Paid for a course without any discount code while gift codes are switched on (packages earn none). */
    public function rewardEligible(): bool
    {
        return $this->status === 'paid' && !$this->discount_code_id && !$this->bundle_key && !$this->isPackage() && self::giftAmount() > 0;
    }

    /** The gift code this registration earned. */
    public function rewardCode(): ?DiscountCode
    {
        return DiscountCode::where('owner_registration_id', $this->id)->first();
    }

    /**
     * Fixed-amount, single-use gift code for any course — the customer can use it or pass it on.
     * Created once, right after paying without a code.
     */
    public function issueGiftCode(): ?DiscountCode
    {
        if ($existing = $this->rewardCode()) return $existing;
        if (!$this->rewardEligible()) return null;

        do {
            $code = 'GIFT' . collect(range(1, 4))->map(fn () => self::CODE_CHARS[random_int(0, strlen(self::CODE_CHARS) - 1)])->implode('');
        } while (DiscountCode::where('code', $code)->exists());

        return DiscountCode::create([
            'code' => $code, 'type' => 'fixed', 'value' => self::giftAmount(),
            'owner_registration_id' => $this->id, 'kind' => 'gift', 'max_uses' => 1, 'is_active' => true,
        ]);
    }

    /** Emails the center about a new paid registration. Never breaks the payment flow. */
    private function notifyAdmin(): void
    {
        $to = config('app.admin_notify_email');
        if (!$to) return;

        $lines = [
            'تسجيل مدفوع جديد #' . $this->id,
            '',
            ($this->isPackage() ? 'الباقة: ' : 'الدورة: ') . ($this->offer()['title']['ar'] ?? $this->course_key),
            'الاسم: ' . $this->name,
            'الهاتف: ' . $this->phone,
            'الإيميل: ' . ($this->email ?: '—'),
            'المبلغ: ' . number_format((float) $this->final_amount, 3) . ' د.ك' . ($this->discount_code ? ' (كود: ' . $this->discount_code . ')' : '')
                . ($this->bundle_key ? ' — ضمن ' . ($this->bundle()?->title_ar ?? 'عرض') . ' (المجموع ' . number_format($this->amountDue(), 3) . ' د.ك)' : ''),
            'طريقة الدفع: ' . ($this->payment_method ?: '—'),
            ...($this->customer_note ? ['مجال الجلسات: ' . $this->customer_note] : []),
            ...($this->isPackage() ? ['', 'تواصلوا مع العميل لاختيار الأخصائي وتحديد مواعيد الجلسات.'] : []),
            '',
            route('admin.registrations'),
        ];

        try {
            Mail::raw(implode("\n", $lines), function ($message) use ($to) {
                $message->to($to)->subject('تسجيل مدفوع جديد #' . $this->id . ' — ' . $this->name);
            });
        } catch (\Throwable $e) {
            Log::warning('Registration notification email failed', ['registration' => $this->id, 'error' => $e->getMessage()]);
        }
    }
}
