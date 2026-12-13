<?php

namespace App\Support;

use App\Models\SiteSetting;

/**
 * The center's policies, written once: the policies page, the consultations page and the package
 * checkout (shown before paying) all read them from here, so they never say different things.
 */
class Policies
{
    /** Rules for sessions and consultations: [icon, title, text]. */
    public static function sessionTerms(bool $isAr): array
    {
        $t = fn ($ar, $en) => $isAr ? $ar : $en;

        return [
            ['calendar', $t('المواعيد والحجز', 'Appointments & Booking'), $t('يُعدّ الموعد محجوزاً فور تأكيده من الفريق. الإلغاء قبل 24 ساعة مجاني.', 'Appointment is confirmed upon team confirmation. Cancellation 24+ hours ahead is free of charge.')],
            ['clock',    $t('التأخر والغياب', 'Late Arrival & No-Shows'), $t('التأخر أكثر من 15 دقيقة يُعدّ غياباً. تُطبَّق رسوم الموعد الكامل.', 'Arriving 15+ minutes late is considered a no-show. Full session fee applies.')],
            ['lock',     $t('السرية التامة', 'Full Confidentiality'), $t('جميع محتويات الجلسات سرية بالكامل ولا تُشارك مع أي طرف.', 'All session content is fully confidential and never shared with any party.')],
            ['people',   $t('أدب التعامل', 'Respectful Conduct'), $t('يُرجى الالتزام بالاحترام المتبادل طوال الجلسة. يحق للأخصائي إنهاء الجلسة عند الإخلال بذلك.', 'Mutual respect is required throughout. The specialist reserves the right to end the session if violated.')],
            ['compass',  $t('نطاق الخدمة', 'Scope of Service'), $t('الاستشارات اجتماعية وتربوية بحتة. في حالة الحاجة لتدخل طبي يُحال المراجع للجهة المختصة.', 'Consultations are strictly social and educational. If medical intervention is needed, the client is referred appropriately.')],
            ['card',     $t('الدفع والاسترداد', 'Payment & Refunds'), $t('رسوم الجلسة غير قابلة للاسترداد بعد إجرائها. يمكن إعادة الجدولة بشروط محددة.', 'Session fees are non-refundable once conducted. Rescheduling is possible under specific conditions.')],
        ];
    }

    /** The policies page: terms, cancellation, privacy. Each is ['title' => ..., 'items' => [[heading, [paragraphs]], ...]]. */
    public static function sections(bool $isAr): array
    {
        $whatsapp = SiteSetting::pretty(SiteSetting::current()['whatsapp']);

        return [
            'terms' => [
                'title' => $isAr ? 'الشروط والأحكام' : 'Terms & Conditions',
                'items' => $isAr ? [
                    ['عن المركز', ['مركز مطمئنة للإرشاد الاجتماعي والتربوي وتنمية المهارات الحياتية، الكويت – برج أحمد – بجوار المستشفى الأميري. باستخدامك لهذا الموقع أو تسجيلك في أي من خدماتنا فإنك توافق على هذه الشروط.']],
                    ['طبيعة الخدمات', ['يقدم المركز دورات تدريبية وجلسات وباقات جلسات واستشارات اجتماعية وتربوية وتنمية مهارات حياتية. هذه الخدمات تعليمية وإرشادية، ولا تُعد بديلاً عن التشخيص أو العلاج الطبي.']],
                    ['الأسعار والدفع', ['جميع الأسعار المعروضة بالدينار الكويتي (د.ك). يتم الدفع الإلكتروني عبر بوابة ماي فاتورة (كي نت، فيزا، ماستركارد، Apple Pay) أو بالتقسيط عبر deema، ولا يحتفظ المركز ببيانات بطاقتك. يُعد التسجيل مؤكداً بعد اكتمال الدفع بنجاح.', 'أكواد الخصم تُطبّق حسب شروط كل كود (المدة وعدد مرات الاستخدام)، ولا يمكن استبدالها بمبالغ نقدية.', 'كود الهدية: يحصل عليه كل من يسجّل في دورة ويدفع بدون كود خصم. قيمته ثابتة، يُستخدم مرة واحدة على أي دورة، ويمكن إهداؤه لشخص آخر، ولا يُستبدل بمبلغ نقدي.', 'يتوفر التقسيط على 4 دفعات عبر deema للدورات والباقات التي يظهر فيها هذا الخيار، ويخضع لشروط deema وموافقتها.']],
                    ['الحضور والشهادات', ['يلتزم المتدرب بالحضور في الموعد المحدد. تُمنح الشهادة وفق الشروط المعلنة لكل دورة.']],
                    ['حقوق الملكية', ['جميع المواد والمحتوى المقدم في الدورات ملك للمركز، ولا يجوز تصويرها أو نسخها أو إعادة نشرها دون إذن كتابي.']],
                    ['تعديل الشروط', ['يحق للمركز تعديل هذه الشروط أو مواعيد الدورات عند الحاجة، مع إبلاغ المسجّلين بأي تغيير يخص تسجيلهم. تخضع هذه الشروط لقوانين دولة الكويت.']],
                ] : [
                    ['About us', ['Motmaena Center for social & educational guidance and life skills, Kuwait – Burj Ahmed – near Al-Amiri Hospital. By using this website or registering for any of our services you agree to these terms.']],
                    ['Our services', ['We offer training courses, sessions, session packages and social & educational consultations. These services are educational and advisory, and are not a substitute for medical diagnosis or treatment.']],
                    ['Prices & payment', ['All prices are in Kuwaiti Dinar (KWD). Online payment is processed by MyFatoorah (KNET, Visa, Mastercard, Apple Pay) or split into installments with deema; we do not store your card details. A registration is confirmed once payment succeeds.', 'Discount codes apply according to each code\'s conditions (validity and number of uses) and cannot be exchanged for cash.', 'Gift code: everyone who registers for a course and pays without a discount code receives one. It has a fixed value, works once on any course, can be given to someone else, and cannot be exchanged for cash.', 'Splitting the fee into 4 payments with deema is available on courses and packages that show this option, subject to the terms and approval of deema.']],
                    ['Attendance & certificates', ['Trainees are expected to attend on the scheduled date. Certificates are issued according to the conditions announced for each course.']],
                    ['Intellectual property', ['All course materials belong to the Center and may not be recorded, copied or republished without written permission.']],
                    ['Changes', ['The Center may update these terms or course schedules when needed and will inform registrants of any change affecting them. These terms are governed by the laws of the State of Kuwait.']],
                ],
            ],
            'refund' => [
                'title' => $isAr ? 'سياسة الإلغاء' : 'Cancellation Policy',
                'items' => $isAr ? [
                    ['تأكيد الحجز', ['بمجرد إتمام الدفع يُعد مقعدك في الدورة محجوزاً لك، سواء حضرت أو لم تحضر.']],
                    ['لا يوجد استرجاع نقدي', ['المبالغ المدفوعة غير قابلة للاسترجاع النقدي، ويمكنك بدلاً من ذلك استخدام كامل المبلغ في أي خدمة أخرى داخل المركز (دورة، جلسة، استشارة، أو باقة).']],
                    ['إذا لم تتمكن من الحضور', ['يبقى المبلغ رصيداً لك تستخدمه في أي خدمة أخرى داخل المركز، حتى لو لم تتمكن من إبلاغنا مسبقاً. نرجو إبلاغنا متى أمكن لنحجز مقعدك لشخص آخر.']],
                    ['إلغاء الدورة من قبل المركز', ['إذا ألغى المركز الدورة أو غيّر موعدها، يمكنك اختيار التحويل إلى الموعد الجديد أو استخدام المبلغ في أي خدمة أخرى داخل المركز.']],
                    ['الجلسات والاستشارات', ['يمكن تأجيل الموعد دون رسوم قبل 24 ساعة على الأقل من موعده.']],
                    ['باقات الجلسات', ['تُحدَّد مواعيد جلسات الباقة بالتنسيق مع المركز بعد الاشتراك. يُطبَّق على كل جلسة ما يُطبَّق على الجلسة المفردة: التأجيل مجاني قبل 24 ساعة على الأقل، والتأخر أكثر من 15 دقيقة يُعدّ غياباً وتُحتسب الجلسة. ما لم تستخدمه من جلسات الباقة يبقى رصيداً لك في أي خدمة أخرى داخل المركز.']],
                    ['طريقة الطلب', ['تواصل معنا عبر واتساب على الرقم ' . $whatsapp . ' مع ذكر رقم التسجيل، وسنساعدك في اختيار الخدمة البديلة.']],
                ] : [
                    ['Booking confirmation', ['Once payment is complete, your seat in the course is reserved for you, whether you attend or not.']],
                    ['No cash refunds', ['Payments are non-refundable. Instead, you can use the full amount for any other service at the Center (a course, session, consultation or package).']],
                    ['If you cannot attend', ['The amount stays as credit for any other service at the Center, even if you could not let us know in advance. Please tell us when you can, so we can offer your seat to someone else.']],
                    ['Course cancelled by the Center', ['If the Center cancels or reschedules a course, you can move to the new date or use the amount for any other service at the Center.']],
                    ['Sessions & consultations', ['Appointments can be rescheduled free of charge at least 24 hours in advance.']],
                    ['Session packages', ['The package sessions are scheduled with the Center after you subscribe. Each session follows the same rules as a single session: free rescheduling at least 24 hours ahead, and arriving more than 15 minutes late counts as a no-show and the session is used. Any sessions you do not use stay as credit for any other service at the Center.']],
                    ['How to request', ['Contact us on WhatsApp at ' . $whatsapp . ' with your registration number and we will help you choose an alternative service.']],
                ],
            ],
            'privacy' => [
                'title' => $isAr ? 'سياسة الخصوصية' : 'Privacy Policy',
                'items' => $isAr ? [
                    ['البيانات التي نجمعها', ['عند التسجيل أو الحجز نجمع: الاسم، رقم الهاتف، البريد الإلكتروني (اختياري)، والملاحظات التي تكتبها. بيانات البطاقة البنكية تُدخل في صفحة ماي فاتورة أو deema الآمنة ولا تصل إلينا.']],
                    ['استخدام البيانات', ['نستخدم بياناتك فقط لتأكيد تسجيلك، والتواصل معك بخصوص الدورة أو الموعد، وإصدار الشهادات.']],
                    ['مشاركة البيانات', ['لا نبيع بياناتك ولا نشاركها مع أي طرف، باستثناء بوابة الدفع (ماي فاتورة) أو deema عند التقسيط، بالقدر اللازم لإتمام الدفع، أو إذا طلبتها جهة رسمية وفق القانون. ما تدخله في صفحة deema تحكمه سياسة الخصوصية الخاصة بها.']],
                    ['السرية', ['محتوى الجلسات والاستشارات سري تماماً ولا يُشارك مع أي جهة.']],
                    ['حقوقك', ['يمكنك طلب الاطلاع على بياناتك أو تعديلها أو حذفها في أي وقت عبر التواصل معنا على واتساب.']],
                ] : [
                    ['Data we collect', ['When you register or book we collect your name, phone number, email (optional) and any notes you write. Card details are entered on the secure MyFatoorah or deema page and never reach us.']],
                    ['How we use it', ['Only to confirm your registration, contact you about your course or appointment, and issue certificates.']],
                    ['Sharing', ['We do not sell or share your data, except with the payment gateway (MyFatoorah) or deema for installments, as needed to process payment, or when legally required by an official authority. What you enter on the deema page is governed by deema\'s own privacy policy.']],
                    ['Confidentiality', ['Everything discussed in sessions and consultations is fully confidential.']],
                    ['Your rights', ['You can ask to see, correct or delete your data at any time by contacting us on WhatsApp.']],
                ],
            ],
        ];
    }
}
