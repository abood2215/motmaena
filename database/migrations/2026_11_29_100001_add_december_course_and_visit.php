<?php

use App\Models\SiteSetting;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * December, from the center's two posters:
     * - "Secrets of Love" (أسرار الحب), Tue 8 Dec, 7–9 pm, 30 KWD — the homepage course. Center code still to be set in the admin.
     * - Dr. Tariq at the center on two visits: Sun 6 – Tue 8 and Sun 20 – Tue 22 December.
     *   The single "reception day" setting becomes a list of visit days (dr_tariq_days).
     */
    private const VISIT_DAYS = ['2026-12-06', '2026-12-07', '2026-12-08', '2026-12-20', '2026-12-21', '2026-12-22'];

    private function course(): array
    {
        return [
            'slug'              => 'secrets-of-love',
            'title_ar'          => 'دورة أسرار الحب',
            'title_en'          => 'Secrets of Love',
            'trainer_ar'        => 'أ.د. طارق الحبيب',
            'trainer_en'        => 'Prof. Dr. Tariq Al-Habib',
            'price'             => 30,
            'date'              => '2026-12-08',
            'time_ar'           => '7:00 - 9:00 مساءً',
            'time_en'           => '7:00 - 9:00 PM',
            'location_ar'       => 'حضوري - الكويت، برج أحمد، بجوار المستشفى الأميري',
            'location_en'       => 'In-person - Kuwait, Burj Ahmed, near Al-Amiri Hospital',
            'certificate_ar'    => 'شهادة معتمدة من ديوان الخدمة المدنية والهيئة العامة للتعليم التطبيقي والتدريب',
            'certificate_en'    => 'Certificate accredited by the Civil Service Commission & PAAET',
            'topics_ar'         => implode("\n", [
                'الزواج التقليدي أم الزواج عن حب؟',
                'الفرق بين الصداقة والحب',
                'لماذا يفشل التواصل الجنسي؟',
                'أنواع أخرى من الحب',
                'لماذا نقع في حب أحد أكثر من سواه؟',
                'هل التعدد يتعارض مع الحب؟',
                'هل يمكن أن يتحول الحب للانتقام أو القتل؟',
            ]),
            'topics_en'         => implode("\n", [
                'Traditional marriage, or marrying for love?',
                'The difference between friendship and love',
                'Why does sexual communication fail?',
                'Other kinds of love',
                'Why do we fall for one person more than another?',
                'Does polygamy conflict with love?',
                'Can love turn into revenge, or even murder?',
            ]),
            'share_image'       => 'og-secrets-of-love.jpg',
            'theme_color'       => '#6d1b2b',
            'show_installments' => true,
            'is_active'         => true,
            'is_featured'       => true,
            'center_course_code' => null,
        ];
    }

    public function up(): void
    {
        $course = $this->course();

        // Already added by hand from the admin? Leave it exactly as it is.
        if (!DB::table('course_offers')->where('slug', $course['slug'])->exists()) {
            DB::table('course_offers')->insert($course + ['created_at' => now(), 'updated_at' => now()]);
        }

        // One homepage course at a time (same rule as the admin)
        if (DB::table('course_offers')->where('slug', $course['slug'])->where('is_featured', true)->exists()) {
            DB::table('course_offers')->where('slug', '!=', $course['slug'])->update(['is_featured' => false]);
        }

        if (Schema::hasTable('site_settings')) {
            DB::table('site_settings')->where('key', 'dr_tariq_date')->delete(); // replaced by the list of visit days
            SiteSetting::setMany(['dr_tariq_days' => implode(',', self::VISIT_DAYS), 'dr_tariq_thursday' => '1']);
        }
    }

    public function down(): void
    {
        if (!DB::table('course_registrations')->where('course_key', 'secrets-of-love')->exists()) {
            DB::table('course_offers')->where('slug', 'secrets-of-love')->delete();
        }

        if (Schema::hasTable('site_settings')) {
            DB::table('site_settings')->where('key', 'dr_tariq_days')->delete();
            \Illuminate\Support\Facades\Cache::forget('site_settings');
        }
    }
};
