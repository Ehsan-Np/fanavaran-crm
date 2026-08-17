<?php

namespace Database\Seeders;

use App\Models\JobPosition;
use Illuminate\Database\Seeder;

/**
 * فرم‌های استخدام پیش‌فرض — ۱۱ موقعیت شغلی درخواستی
 * هر فرم = فیلدهای مشترک + فیلدهای تخصصی همان شغل (قابل ویرایش کامل در فرم‌ساز)
 */
class JobPositionSeeder extends Seeder
{
    public function run(): void
    {
        foreach (self::positions() as $title => $def) {
            JobPosition::firstOrCreate(
                ['title' => $title],
                ['description' => $def['desc'], 'form_schema' => array_merge(self::commonFields(), $def['fields']), 'active' => true, 'is_public' => true]
            );
        }
    }

    /** فیلدهای مشترک همه فرم‌های استخدام */
    public static function commonFields(): array
    {
        return [
            ['key' => 'father_name', 'label' => 'نام پدر', 'type' => 'text', 'required' => true, 'options' => [], 'placeholder' => '', 'section' => 'مشخصات فردی'],
            ['key' => 'birth_date', 'label' => 'تاریخ تولد', 'type' => 'date_jalali', 'required' => true, 'options' => [], 'placeholder' => '1370/01/01', 'section' => 'مشخصات فردی'],
            ['key' => 'marital', 'label' => 'وضعیت تاهل', 'type' => 'radio', 'required' => true, 'options' => ['مجرد', 'متاهل'], 'placeholder' => '', 'section' => 'مشخصات فردی'],
            ['key' => 'children', 'label' => 'تعداد فرزند', 'type' => 'number', 'required' => false, 'options' => [], 'placeholder' => '0', 'section' => 'مشخصات فردی'],
            ['key' => 'military', 'label' => 'وضعیت نظام وظیفه', 'type' => 'select', 'required' => true, 'options' => ['پایان خدمت', 'معافیت دائم', 'معافیت پزشکی', 'مشمول', 'در حال خدمت'], 'placeholder' => '', 'section' => 'مشخصات فردی'],
            ['key' => 'address', 'label' => 'آدرس محل سکونت', 'type' => 'textarea', 'required' => true, 'options' => [], 'placeholder' => '', 'section' => 'مشخصات فردی'],
            ['key' => 'is_local', 'label' => 'بومی منطقه جاسک هستید؟', 'type' => 'radio', 'required' => true, 'options' => ['بله - بومی', 'خیر - غیربومی'], 'placeholder' => '', 'section' => 'مشخصات فردی'],
            ['key' => 'education', 'label' => 'آخرین مدرک تحصیلی', 'type' => 'select', 'required' => true, 'options' => ['ابتدایی', 'سیکل', 'دیپلم', 'فوق دیپلم', 'لیسانس', 'فوق لیسانس و بالاتر'], 'placeholder' => '', 'section' => 'تحصیلات و سوابق'],
            ['key' => 'education_field', 'label' => 'رشته تحصیلی', 'type' => 'text', 'required' => false, 'options' => [], 'placeholder' => '', 'section' => 'تحصیلات و سوابق'],
            ['key' => 'experience_years', 'label' => 'سابقه کار مرتبط (سال)', 'type' => 'number', 'required' => true, 'options' => [], 'placeholder' => '0', 'section' => 'تحصیلات و سوابق'],
            ['key' => 'last_job', 'label' => 'آخرین محل کار و سمت', 'type' => 'text', 'required' => false, 'options' => [], 'placeholder' => 'مثال: کارخانه X — اپراتور تولید', 'section' => 'تحصیلات و سوابق'],
            ['key' => 'insurance_history', 'label' => 'سابقه بیمه تامین اجتماعی (ماه)', 'type' => 'number', 'required' => false, 'options' => [], 'placeholder' => '0', 'section' => 'تحصیلات و سوابق'],
            ['key' => 'shift_ok', 'label' => 'امکان کار شیفتی (۱۲ ساعته روز/شب) دارید؟', 'type' => 'radio', 'required' => true, 'options' => ['بله', 'خیر', 'فقط شیفت روز'], 'placeholder' => '', 'section' => 'شرایط همکاری'],
            ['key' => 'salary_expect', 'label' => 'حقوق درخواستی (تومان)', 'type' => 'number', 'required' => false, 'options' => [], 'placeholder' => '', 'section' => 'شرایط همکاری'],
            ['key' => 'start_date', 'label' => 'از چه تاریخی می‌توانید شروع کنید؟', 'type' => 'date_jalali', 'required' => false, 'options' => [], 'placeholder' => '', 'section' => 'شرایط همکاری'],
            ['key' => 'health_note', 'label' => 'بیماری خاص یا محدودیت جسمی دارید؟', 'type' => 'textarea', 'required' => false, 'options' => [], 'placeholder' => 'در صورت وجود توضیح دهید', 'section' => 'شرایط همکاری'],
            ['key' => 'resume_file', 'label' => 'فایل رزومه یا مدارک (اختیاری)', 'type' => 'file', 'required' => false, 'options' => [], 'placeholder' => '', 'section' => 'شرایط همکاری'],
        ];
    }

    public static function positions(): array
    {
        return [
            'نگهبان' => [
                'desc' => 'نگهبانی شیفتی از محوطه و ساختمان کارخانه بندرجاسک',
                'fields' => [
                    ['key' => 'guard_cert', 'label' => 'گواهی عدم سوءپیشینه دارید؟', 'type' => 'radio', 'required' => true, 'options' => ['دارم', 'در حال دریافت', 'ندارم'], 'placeholder' => '', 'section' => 'تخصصی نگهبانی'],
                    ['key' => 'guard_exp', 'label' => 'سابقه نگهبانی/حراست', 'type' => 'textarea', 'required' => false, 'options' => [], 'placeholder' => 'محل و مدت', 'section' => 'تخصصی نگهبانی'],
                    ['key' => 'night_ok', 'label' => 'امکان نگهبانی شب دارید؟', 'type' => 'radio', 'required' => true, 'options' => ['بله', 'خیر'], 'placeholder' => '', 'section' => 'تخصصی نگهبانی'],
                ],
            ],
            'کارگر ساده' => [
                'desc' => 'کارهای عمومی خط تولید، بارگیری و تخلیه، نظافت صنعتی',
                'fields' => [
                    ['key' => 'heavy_ok', 'label' => 'توانایی حمل بار سنگین (کیسه ۲۵ کیلویی) دارید؟', 'type' => 'radio', 'required' => true, 'options' => ['بله', 'خیر'], 'placeholder' => '', 'section' => 'تخصصی'],
                    ['key' => 'work_areas', 'label' => 'در کدام بخش‌ها می‌توانید کار کنید؟', 'type' => 'checkbox', 'required' => false, 'options' => ['بارگیری و تخلیه', 'خط تولید', 'انبار', 'نظافت صنعتی', 'محوطه'], 'placeholder' => '', 'section' => 'تخصصی'],
                ],
            ],
            'اپراتور شیفت' => [
                'desc' => 'اپراتوری شیفت تولید (چرخش ۱۲/۲۴ — شیفت‌های الف/ب/پ)',
                'fields' => [
                    ['key' => 'prod_exp', 'label' => 'سابقه کار در خط تولید کارخانه', 'type' => 'textarea', 'required' => false, 'options' => [], 'placeholder' => 'نام کارخانه، مدت، وظایف', 'section' => 'تخصصی تولید'],
                    ['key' => 'fish_exp', 'label' => 'با فرآیند پودر/روغن ماهی آشنایی دارید؟', 'type' => 'radio', 'required' => true, 'options' => ['بله - کار کرده‌ام', 'آشنایی نسبی', 'خیر'], 'placeholder' => '', 'section' => 'تخصصی تولید'],
                    ['key' => 'rotate_ok', 'label' => 'چرخش شیفت روز/شب (۱۲ ساعته) را می‌پذیرید؟', 'type' => 'radio', 'required' => true, 'options' => ['بله', 'خیر'], 'placeholder' => '', 'section' => 'تخصصی تولید'],
                ],
            ],
            'اپراتور دستگاه‌ها' => [
                'desc' => 'اپراتوری دستگاه‌های پخت، پرس، خشک‌کن، آسیاب و بچینگ',
                'fields' => [
                    ['key' => 'machines', 'label' => 'با کدام دستگاه‌ها کار کرده‌اید؟', 'type' => 'checkbox', 'required' => true, 'options' => ['پخت (کوکر)', 'پرس', 'خشک‌کن', 'آسیاب', 'بچینگ', 'بالابر', 'پمپ و کمپرسور باد'], 'placeholder' => '', 'section' => 'تخصصی دستگاه'],
                    ['key' => 'machine_exp', 'label' => 'شرح تجربه کار با دستگاه‌های صنعتی', 'type' => 'textarea', 'required' => true, 'options' => [], 'placeholder' => 'نوع دستگاه، کارخانه، مدت', 'section' => 'تخصصی دستگاه'],
                    ['key' => 'repair_basic', 'label' => 'توانایی سرویس و رفع گیر اولیه دستگاه دارید؟', 'type' => 'radio', 'required' => true, 'options' => ['بله', 'تا حدودی', 'خیر'], 'placeholder' => '', 'section' => 'تخصصی دستگاه'],
                ],
            ],
            'نیروی فنی' => [
                'desc' => 'تعمیر و نگهداری مکانیکی دستگاه‌ها، تسمه، زنجیر، بلبرینگ، گیربکس',
                'fields' => [
                    ['key' => 'tech_skills', 'label' => 'مهارت‌های فنی', 'type' => 'checkbox', 'required' => true, 'options' => ['مکانیک صنعتی', 'تعویض بلبرینگ و یاتاقان', 'تسمه و پولی', 'زنجیر و چرخ‌زنجیر', 'گیربکس', 'پمپ و کمپرسور', 'جوشکاری مقدماتی'], 'placeholder' => '', 'section' => 'تخصصی فنی'],
                    ['key' => 'cert_files', 'label' => 'گواهینامه‌های فنی و حرفه‌ای', 'type' => 'textarea', 'required' => false, 'options' => [], 'placeholder' => 'عنوان و سال دریافت', 'section' => 'تخصصی فنی'],
                    ['key' => 'oncall_ok', 'label' => 'آمادگی حضور اضطراری (خرابی شبانه) دارید؟', 'type' => 'radio', 'required' => true, 'options' => ['بله', 'خیر'], 'placeholder' => '', 'section' => 'تخصصی فنی'],
                ],
            ],
            'برقکار' => [
                'desc' => 'برق صنعتی — تابلو برق، کنتاکتور، بی‌متال، موتورهای سه‌فاز',
                'fields' => [
                    ['key' => 'elec_skills', 'label' => 'مهارت‌های برق', 'type' => 'checkbox', 'required' => true, 'options' => ['تابلو برق صنعتی', 'کنتاکتور و بی‌متال', 'موتور سه‌فاز', 'اینورتر و درایو', 'PLC', 'برق ساختمان', 'ژنراتور و دیزل'], 'placeholder' => '', 'section' => 'تخصصی برق'],
                    ['key' => 'elec_cert', 'label' => 'گواهینامه برق (فنی‌وحرفه‌ای / نظام مهندسی)', 'type' => 'text', 'required' => false, 'options' => [], 'placeholder' => '', 'section' => 'تخصصی برق'],
                    ['key' => 'hv_exp', 'label' => 'تجربه کار با برق فشار قوی', 'type' => 'radio', 'required' => true, 'options' => ['دارم', 'ندارم'], 'placeholder' => '', 'section' => 'تخصصی برق'],
                ],
            ],
            'جوشکار' => [
                'desc' => 'جوشکاری صنعتی — برق (SMAW)، آرگون (TIG)، CO2',
                'fields' => [
                    ['key' => 'weld_types', 'label' => 'انواع جوشکاری', 'type' => 'checkbox', 'required' => true, 'options' => ['برق (الکترود)', 'آرگون (TIG)', 'CO2 (MIG/MAG)', 'استیل (استنلس)', 'لوله و اتصالات'], 'placeholder' => '', 'section' => 'تخصصی جوش'],
                    ['key' => 'weld_cert', 'label' => 'مدرک جوشکاری دارید؟', 'type' => 'radio', 'required' => true, 'options' => ['فنی و حرفه‌ای', 'بین‌المللی (IW و ...)', 'تجربی بدون مدرک'], 'placeholder' => '', 'section' => 'تخصصی جوش'],
                    ['key' => 'weld_exp', 'label' => 'شرح مهم‌ترین پروژه‌های جوشکاری', 'type' => 'textarea', 'required' => false, 'options' => [], 'placeholder' => '', 'section' => 'تخصصی جوش'],
                ],
            ],
            'برشکار' => [
                'desc' => 'برشکاری ورق و پروفیل — هوابرش، پلاسما، سنگ و گیوتین',
                'fields' => [
                    ['key' => 'cut_types', 'label' => 'روش‌های برش', 'type' => 'checkbox', 'required' => true, 'options' => ['هوابرش', 'پلاسما', 'سنگ برش', 'گیوتین', 'CNC'], 'placeholder' => '', 'section' => 'تخصصی برش'],
                    ['key' => 'map_read', 'label' => 'نقشه‌خوانی صنعتی بلد هستید؟', 'type' => 'radio', 'required' => true, 'options' => ['بله', 'تا حدودی', 'خیر'], 'placeholder' => '', 'section' => 'تخصصی برش'],
                ],
            ],
            'حسابدار' => [
                'desc' => 'حسابداری صنعتی — اسناد، حقوق و دستمزد، بیمه و مالیات',
                'fields' => [
                    ['key' => 'acc_skills', 'label' => 'مهارت‌های حسابداری', 'type' => 'checkbox', 'required' => true, 'options' => ['ثبت اسناد', 'حقوق و دستمزد', 'بیمه تامین اجتماعی', 'اظهارنامه مالیاتی', 'ارزش افزوده', 'بهای تمام‌شده', 'انبارگردانی'], 'placeholder' => '', 'section' => 'تخصصی حسابداری'],
                    ['key' => 'acc_software', 'label' => 'نرم‌افزارهای حسابداری', 'type' => 'checkbox', 'required' => true, 'options' => ['هلو', 'سپیدار', 'راهکاران', 'پارسیان', 'اکسل پیشرفته', 'سایر'], 'placeholder' => '', 'section' => 'تخصصی حسابداری'],
                    ['key' => 'acc_degree', 'label' => 'مدرک تحصیلی مرتبط (حسابداری/مالی)', 'type' => 'radio', 'required' => true, 'options' => ['بله', 'خیر'], 'placeholder' => '', 'section' => 'تخصصی حسابداری'],
                ],
            ],
            'مسئول نیروی انسانی' => [
                'desc' => 'مدیریت پرونده پرسنل، قراردادها، بیمه، قانون کار',
                'fields' => [
                    ['key' => 'hr_skills', 'label' => 'حوزه‌های تسلط', 'type' => 'checkbox', 'required' => true, 'options' => ['قانون کار', 'قراردادهای کار', 'بیمه تامین اجتماعی', 'حقوق و دستمزد', 'جذب و استخدام', 'ارزیابی عملکرد', 'سامانه‌های HR'], 'placeholder' => '', 'section' => 'تخصصی منابع انسانی'],
                    ['key' => 'hr_team', 'label' => 'تجربه مدیریت چند نفر پرسنل را داشته‌اید؟', 'type' => 'number', 'required' => false, 'options' => [], 'placeholder' => 'تعداد نفرات', 'section' => 'تخصصی منابع انسانی'],
                    ['key' => 'labor_law', 'label' => 'میزان تسلط به قانون کار و آیین‌نامه‌ها', 'type' => 'rating', 'required' => true, 'options' => [], 'placeholder' => '', 'section' => 'تخصصی منابع انسانی'],
                ],
            ],
            'مسئول خرید' => [
                'desc' => 'خرید و تامین قطعات، مواد مصرفی و ملزومات کارخانه',
                'fields' => [
                    ['key' => 'buy_exp', 'label' => 'سابقه خرید صنعتی/تدارکات', 'type' => 'textarea', 'required' => true, 'options' => [], 'placeholder' => 'شرکت، مدت، نوع اقلام خریداری‌شده', 'section' => 'تخصصی خرید'],
                    ['key' => 'buy_fields', 'label' => 'آشنایی با بازار کدام اقلام را دارید؟', 'type' => 'checkbox', 'required' => true, 'options' => ['قطعات صنعتی (بلبرینگ/تسمه/زنجیر)', 'برق صنعتی', 'ابزارآلات', 'مواد شیمیایی', 'ملزومات اداری', 'قطعات خودرو و ماشین‌آلات'], 'placeholder' => '', 'section' => 'تخصصی خرید'],
                    ['key' => 'nego', 'label' => 'مهارت مذاکره و استعلام قیمت', 'type' => 'rating', 'required' => true, 'options' => [], 'placeholder' => '', 'section' => 'تخصصی خرید'],
                    ['key' => 'license', 'label' => 'گواهینامه رانندگی دارید؟', 'type' => 'radio', 'required' => true, 'options' => ['پایه سوم', 'پایه دوم', 'پایه یکم', 'ندارم'], 'placeholder' => '', 'section' => 'تخصصی خرید'],
                ],
            ],
        ];
    }
}
