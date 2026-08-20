<?php

namespace Database\Seeders;

use App\Models\ApprovalFlow;
use App\Models\Department;
use App\Models\JobTitle;
use App\Models\Letterhead;
use App\Models\MessageTemplate;
use App\Models\PayrollSetting;
use App\Models\Role;
use App\Models\ShiftPattern;
use Illuminate\Database\Seeder;

/**
 * داده‌های ضروری اولیه — بدون داده آزمایشی/دمو
 * توسط ویزارد نصب (install.php) اجرا می‌شود.
 */
class EssentialSeeder extends Seeder
{
    public function run(): void
    {
        /* ---------- نقش‌ها ----------
         * سیاست دسترسی (مصوب کارفرما):
         *  admin / ceo / finance → دسترسی جامع و کامل (*)
         *  hr → همه بخش‌های پرسنلی/حقوق/قرارداد + گزارش‌ها
         *  supervisor → تایید درخواست‌ها + حضورغیاب + فنی/انبار
         *  staff → فقط: چت، کارهای روزانه، درخواست مرخصی/وام/مساعده خودش،
         *          مشاهده قرارداد خودش، ثبت GPS
         *  pettycash → مثل staff + تنخواه خودش (وب و ربات)
         */
        $roles = [
            ['key' => 'admin', 'name' => 'مدیر CRM', 'permissions' => ['*']],
            ['key' => 'ceo', 'name' => 'مدیرعامل', 'permissions' => ['*']],
            ['key' => 'finance', 'name' => 'مسئول حسابداری', 'permissions' => ['*']],
            ['key' => 'hr', 'name' => 'منابع انسانی', 'permissions' => ['personnel.*', 'attendance.*', 'payroll.*', 'requests.*', 'contracts.*', 'letters.*', 'correspondence.own', 'chat.*', 'missions.*', 'tasks.*', 'gps.checkin', 'notifications.send']],
            ['key' => 'supervisor', 'name' => 'سرپرست', 'permissions' => ['requests.own', 'requests.approve', 'attendance.view', 'tasks.*', 'chat.*', 'machines.*', 'warehouse.*', 'gps.checkin', 'correspondence.own']],
            ['key' => 'staff', 'name' => 'پرسنل', 'permissions' => ['requests.own', 'chat.own', 'gps.checkin', 'tasks.own', 'contracts.own', 'correspondence.own']],
            ['key' => 'pettycash', 'name' => 'تنخواه‌دار', 'permissions' => ['pettycash.own', 'chat.own', 'requests.own', 'gps.checkin', 'tasks.own', 'contracts.own', 'correspondence.own']],
        ];
        foreach ($roles as $r) {
            Role::updateOrCreate(['key' => $r['key']], ['name' => $r['name'], 'permissions' => $r['permissions']]);
        }

        /* ---------- واحدهای سازمانی ---------- */
        $depts = [];
        foreach (['مدیریت', 'منابع انسانی', 'حسابداری', 'تولید', 'فنی و تعمیرات', 'انبار',
                  'تحقیق و توسعه', 'واحد خرید', 'انتظامات (نگهبانی)', 'باسکول'] as $d) {
            $depts[$d] = Department::firstOrCreate(['name' => $d]);
        }

        /* ---------- عناوین شغلی ---------- */
        $titles = [
            'مدیرعامل' => 'مدیریت', 'مدیر کارخانه' => 'مدیریت', 'مدیر تولید' => 'تولید',
            'مسئول منابع انسانی' => 'منابع انسانی', 'حسابدار' => 'حسابداری',
            'مسئول خرید' => 'واحد خرید', 'اپراتور شیفت تولید' => 'تولید',
            'پرسنل فنی' => 'فنی و تعمیرات', 'کارگر ساده' => 'تولید',
            'نگهبان' => 'انتظامات (نگهبانی)', 'متصدی باسکول' => 'باسکول',
        ];
        foreach ($titles as $name => $dept) {
            JobTitle::firstOrCreate(['name' => $name], ['department_id' => $depts[$dept]->id]);
        }

        /* ---------- الگوهای شیفت ---------- */
        $patterns = [
            ['name' => 'اداری ثابت (۸ تا ۱۶)', 'code' => 'OFFICE-8-16', 'type' => 'fixed', 'config' => ['start' => '08:00', 'end' => '16:00']],
            ['name' => 'شیفت ۱۲ ساعته چرخشی (۱۲ کار / ۲۴ استراحت)', 'code' => '12H-CYCLE', 'type' => 'cycle_12_24', 'config' => ['day_start' => '07:00', 'day_end' => '19:00']],
            ['name' => 'شیفت ۴۸ ساعت کار / ۴۸ استراحت', 'code' => '48-48', 'type' => 'cycle_48_48', 'config' => ['switch_time' => '16:00']],
            ['name' => 'اقماری ۲۰ روز کار / ۱۰ روز مرخصی', 'code' => 'OFFSHORE-20-10', 'type' => 'offshore_20_10', 'config' => ['start' => '07:00', 'end' => '19:00']],
            ['name' => 'گردشی ۸ ساعته (صبح/عصر/شب)', 'code' => 'ROT-8H', 'type' => 'rotating_8h', 'config' => ['week_offset' => 0]],
        ];
        foreach ($patterns as $p) {
            ShiftPattern::firstOrCreate(['code' => $p['code']], $p);
        }

        /* ---------- تنظیمات حقوق (الگو — از پنل به‌روز کنید) ---------- */
        PayrollSetting::firstOrCreate(['year' => 1405], [
            'min_daily_wage' => 5541850, 'housing_allowance' => 30000000,
            'grocery_allowance' => 22000000,
            'child_allowance_per_child' => 16625550,     // ۳ × حداقل روزانه (م۸۶ تامین اجتماعی — مصوبه ۱۴۰۵)
            'marriage_allowance' => 5000000,             // حق تاهل مصوبه شورای عالی کار ۱۴۰۵
            'seniority_daily_default' => 166667,         // پایه سنوات روزانه ۱۴۰۵ (با ≥۱ سال سابقه)
            'overtime_factor' => 1.40, 'night_factor' => 0.35, 'friday_factor' => 0.40,
            'holiday_factor' => 1.40, 'shift_morning_evening' => 0.10,
            'shift_three_rotation' => 0.15, 'shift_night_included' => 0.225,
            'insurance_worker_rate' => 0.07, 'monthly_legal_hours' => 220,
            // جدول مالیات ماهانه ۱۴۰۵ (قانون بودجه — معافیت ۴۰۰ میلیون ریال/ماه = ۴.۸ میلیارد ریال/سال)
            'tax_brackets' => [
                ['up_to' => 400000000, 'rate' => 0], ['up_to' => 800000000, 'rate' => 0.10],
                ['up_to' => 1000000000, 'rate' => 0.15], ['up_to' => 1200000000, 'rate' => 0.20],
                ['up_to' => 1400000000, 'rate' => 0.25], ['up_to' => null, 'rate' => 0.30],
            ],
            'tax_table_confirmed' => true,
            'notes' => 'مقادیر رسمی ۱۴۰۵: حداقل روزانه ۵,۵۴۱,۸۵۰ | مسکن ۳۰م | بن ۲۲م | تاهل ۵م | پایه سنوات روزانه ۱۶۶,۶۶۷ | حق اولاد ۱۶,۶۲۵,۵۵۰ | مالیات قانون بودجه ۱۴۰۵ (معافیت ماهانه ۴۰۰م ریال) — هر سال با بخشنامه جدید بروزرسانی کنید.',
        ]);

        /* ---------- قالب‌های پیام ---------- */
        $templates = [
            ['salary_paid', 'واریز حقوق', "همکار گرامی {name}\nحقوق {month} شما به مبلغ {amount} ریال به حساب شما واریز شد.\nشرکت فن آوران دریا"],
            ['insurance_paid', 'واریز حق بیمه', "همکار گرامی {name}\nحق بیمه تامین اجتماعی {month} شما پرداخت شد.\nشرکت فن آوران دریا"],
            ['contract_sign', 'دعوت به امضای قرارداد', "همکار گرامی {name}\nقرارداد شما آماده امضاست:\n{link}\nشرکت فن آوران دریا"],
            ['payslip_sign', 'امضای فیش حقوقی', "همکار گرامی {name}\nفیش حقوقی {month} صادر شد:\n{link}\nشرکت فن آوران دریا"],
            ['leave_approved', 'تایید مرخصی', "همکار گرامی {name}\nدرخواست مرخصی شما تایید شد.\nشرکت فن آوران دریا"],
            ['task_reminder', 'یادآوری پیگیری کار', "همکار گرامی {name}\nلطفاً وضعیت کار محوله را در سامانه به‌روزرسانی کنید.\nشرکت فن آوران دریا"],
            ['fisherman_paid', 'واریز وجه صیاد', "صیاد گرامی {name}\nمبلغ {amount} ریال بابت بار تحویلی واریز شد.\nشرکت فن آوران دریا"],
            ['driver_paid', 'واریز کرایه راننده', "راننده گرامی {name}\nکرایه حمل به مبلغ {amount} ریال واریز شد.\nشرکت فن آوران دریا"],
            ['expo_invite', 'دعوت مراجع نمایشگاه (پیامک لحظه ثبت)',
                "{name} گرامی، از بازدید شما از غرفه شرکت فن آوران دریا در {expo} صمیمانه سپاسگزاریم. 🌊\n"
                . "برای آشنایی بیشتر با محصولات پودر و روغن ماهی ما، از وب‌سایت شرکت دیدن فرمایید:\n{website}\n"
                . "و برای دریافت اطلاعیه‌های تولید محصول، در ربات‌های اطلاع‌رسانی ما عضو شوید:\n{bots}\nشرکت فن آوران دریا"],
            ['expo_welcome', 'خوش‌آمد پس از عضویت در ربات',
                "{name} عزیز، سلام و درود 🌊\n"
                . "به خانواده بزرگ فن آوران دریا خوش آمدید! حضور گرم شما در غرفه ما مایه افتخار بود.\n"
                . "از این پس، اخبار تولید، عرضه محصولات جدید پودر و روغن ماهی و اطلاعیه‌های ویژه همکاران تجاری، از همین‌جا مستقیم به دست شما می‌رسد.\n"
                . "امیدواریم این آشنایی، آغاز یک همکاری پایدار و پربرکت باشد. 🤝\n"
                . "دریایی از کیفیت، از بندرجاسک تا سفره صنعت شما.\nشرکت فن آوران دریا"],
            ['bot_stopped', 'هشدار توقف ربات اطلاع‌رسانی',
                "{name} گرامی\nشما ربات اطلاع‌رسانی {channel} کارخانه فن آوران دریا را غیرفعال کرده‌اید.\n"
                . "برای دریافت اطلاعیه‌های مهم (تولید محصول، واریزها و اخبار شرکت)، لطفاً نسبت به فعال‌سازی مجدد ربات اقدام کنید:\n{link}\nشرکت فن آوران دریا"],
            ['job_invite', 'دعوت به همکاری (استخدام)',
                "{name} گرامی\nبا سلام، رزومه شما برای موقعیت شغلی «{position}» در شرکت فن آوران دریا بررسی و تایید اولیه شد.\n"
                . "خواهشمندیم جهت هماهنگی مصاحبه با این شماره تماس بگیرید یا منتظر تماس همکاران ما باشید.\nشرکت فن آوران دریا — کارخانه پودر و روغن ماهی بندرجاسک"],
        ];
        foreach ($templates as [$key, $title, $body]) {
            MessageTemplate::firstOrCreate(['key' => $key], ['title' => $title, 'body' => $body]);
        }

        /* ---------- سربرگ‌های پیش‌فرض ---------- */
        Letterhead::firstOrCreate(['name' => 'سربرگ A4 شرکت'], [
            'paper_size' => 'A4', 'number_x' => 25, 'number_y' => 28, 'date_x' => 25, 'date_y' => 35,
            'attachment_x' => 25, 'attachment_y' => 42, 'body_top' => 55, 'body_right' => 20,
            'body_left' => 20, 'body_bottom' => 40, 'qr_x' => 175, 'qr_y' => 262, 'qr_size' => 18,
            'font_size' => 14, 'line_height' => 2,
        ]);
        Letterhead::firstOrCreate(['name' => 'سربرگ A5 شرکت'], [
            'paper_size' => 'A5', 'number_x' => 18, 'number_y' => 22, 'date_x' => 18, 'date_y' => 28,
            'attachment_x' => 18, 'attachment_y' => 34, 'body_top' => 44, 'body_right' => 14,
            'body_left' => 14, 'body_bottom' => 30, 'qr_x' => 118, 'qr_y' => 180, 'qr_size' => 14,
            'font_size' => 12, 'line_height' => 1.9,
        ]);

        /* ---------- گردش‌های تایید خالی (افراد را از پنل تنظیم کنید) ---------- */
        foreach (['leave' => false, 'advance' => true, 'loan' => true] as $type => $finance) {
            ApprovalFlow::firstOrCreate(
                ['request_type' => $type],
                ['name' => 'گردش تایید ' . ApprovalFlow::typeLabel($type), 'active' => true, 'auto_refer_finance' => $finance]
            );
        }

        /* ---------- قالب قرارداد پیش‌فرض ---------- */
        (new ContractTemplateSeeder())->run();

        /* حداقل دستمزد رسمی ۱۳۸۰-۱۴۰۵ (مصوبات شورای‌عالی کار) — انتخاب هر سال
         * در تنظیمات حقوق، نرخ همان سال را خودکار بارگذاری می‌کند */
        (new MinimumWageSeeder())->run();

        /* ---------- فرم‌های استخدام پیش‌فرض (۱۱ موقعیت شغلی) ---------- */
        (new JobPositionSeeder())->run();

        /* ---------- بانک پایه شناسه کالا/خدمت (تا ۱۴۰۵/۰۵/۲۵) ----------
         * برای جستجوی شناسه ۱۳ رقمی در فاکتور/مودیان — دکمه بروزرسانی در حالت
         * واقعی فهرست کامل را از stuffid.tax.gov.ir می‌گیرد. */
        $ref = new \ReflectionClass(\App\Http\Controllers\StuffIdController::class);
        $base = $ref->getConstant('BASE_SET');
        foreach ($base as $code => [$title, $vat, $unit]) {
            \App\Models\StuffId::updateOrCreate(['code' => $code], [
                'title' => $title, 'vat_rate' => $vat, 'unit' => $unit, 'source' => 'import',
            ]);
        }
    }
}
