<?php

namespace App\Services;

use App\Models\AttendanceRecord;
use App\Models\PayrollSetting;
use App\Models\Payslip;
use App\Models\Personnel;
use Morilog\Jalali\Jalalian;

/**
 * موتور حقوق و دستمزد — مطابق قانون کار ایران و تامین اجتماعی
 *
 * ضرایب قانونی:
 *  - اضافه‌کاری:      140٪ نرخ ساعتی (ماده 59)
 *  - شب‌کاری:         +35٪ (ماده 58) برای کار بین 22 تا 6
 *  - جمعه‌کاری:       +40٪ (ماده 62)
 *  - تعطیل‌کاری:      مانند اضافه‌کار 140٪
 *  - نوبت‌کاری صبح/عصر: +10٪ | صبح/عصر/شب: +15٪ | صبح‌وشب یا عصروشب: +22.5٪ (ماده 56)
 *  - بیمه سهم کارگر:  7٪ مشمول بیمه
 *  - نرخ ساعتی = دستمزد روزانه ÷ 7.33 (ساعت کار قانونی روزانه)
 */
class PayrollEngine
{
    /**
     * ساعت کار قانونی روزانه (ماده ۵۱ قانون کار): ۴۴ ساعت هفته ÷ ۶ روز کاری = ۷ ساعت و ۲۰ دقیقه
     * = 7.333333 ساعت (عدد 7.33 گردشده رایج است اما برای دقت رقم‌به‌رقم از 44/6 استفاده می‌شود)
     */
    public const DAILY_LEGAL_HOURS = 44 / 6; // 7.3333...

    /**
     * ساعت کار موظفی «واقعی» یک ماه شمسی (منبع: ماده ۵۱ قانون کار — ۴۴ ساعت در هفته):
     *   موظفی ماه = (روزهای ماه − جمعه‌ها − تعطیلات رسمی غیرجمعه) × (۴۴ ÷ ۶)
     * مثال: ماه ۳۰ روزه با ۴ جمعه و بدون تعطیلی رسمی: ۲۶ × ۷.۳۳ ≈ ۱۹۰.۷ ساعت
     * عدد ۲۲۰ فقط «مبنای تبدیل حقوق ماهانه به نرخ ساعتی» در برخی کارگاه‌هاست، نه سقف موظفی.
     */
    public static function legalMonthlyHours(int $jYear, int $jMonth): float
    {
        $days = (new Jalalian($jYear, $jMonth, 1))->getMonthDays();
        $workdays = 0;
        for ($d = 1; $d <= $days; $d++) {
            $c = (new Jalalian($jYear, $jMonth, $d))->toCarbon();
            if (\App\Services\WorkCalendar::isRestDay($c)) continue; // تعطیل هفتگی کارگاه (پیش‌فرض جمعه — قابل تنظیم، تبصره ۱ م۶۲)
            $isHoliday = \App\Models\Holiday::whereDate('date', $c->toDateString())->exists();
            if ($isHoliday) continue; // تعطیل رسمی
            $workdays++;
        }
        return round($workdays * self::DAILY_LEGAL_HOURS, 2);
    }

    /**
     * محاسبه فیش حقوقی یک پرسنل برای ماه شمسی مشخص
     */
    public static function calculate(Personnel $p, int $jYear, int $jMonth, array $manual = []): Payslip
    {
        $settings = PayrollSetting::forYear($jYear) ?? new PayrollSetting([
            'overtime_factor' => 1.40, 'night_factor' => 0.35, 'friday_factor' => 0.40,
            'holiday_factor' => 1.40, 'insurance_worker_rate' => 0.07,
            'shift_morning_evening' => 0.10, 'shift_three_rotation' => 0.15,
            'shift_night_included' => 0.225,
            'min_daily_wage' => 0, 'housing_allowance' => 0, 'grocery_allowance' => 0,
            'child_allowance_per_child' => 0, 'marriage_allowance' => 0,
        ]);

        // بازه میلادی ماه شمسی
        $start = (new Jalalian($jYear, $jMonth, 1))->toCarbon()->startOfDay();
        $daysInMonth = (new Jalalian($jYear, $jMonth, 1))->getMonthDays();
        $end = (new Jalalian($jYear, $jMonth, $daysInMonth))->toCarbon()->endOfDay();

        $records = AttendanceRecord::where('personnel_id', $p->id)
            ->whereBetween('date', [$start, $end])->get();

        // ---------- جمع کارکرد ----------
        $workedMin   = $records->sum('worked_minutes');
        $nightMin    = $records->sum('night_minutes');
        $overtimeMin = $records->sum('overtime_minutes');
        $fridayMin   = $records->sum('friday_minutes');
        $holidayMin  = $records->sum('holiday_minutes');
        $absenceDays = $records->where('day_type', 'absence')->count();
        $hourlyLeaveMin = $records->sum('hourly_leave_minutes');

        // ---------- پایه‌ها ----------
        // گارد ماده ۴۱ قانون کار: توافق بر مزد کمتر از حداقل قانونی باطل است —
        // مبنای محاسبه همیشه حداکثرِ (مزد پرسنل، حداقل مصوب سال) است.
        $dailyWage = max((float)($p->base_daily_wage ?: 0), (float)($settings->min_daily_wage ?: 0));
        if ($dailyWage <= 0) $dailyWage = (float)$p->base_daily_wage; // هر دو صفر: داده ناقص
        $seniority = (float)($p->seniority_daily ?: $settings->seniority_daily_default ?? 0);
        $hourlyRate = ($dailyWage + $seniority) / self::DAILY_LEGAL_HOURS;

        /* ═══ مرخصی استعلاجی (ماده ۷۴ ق.کار + مواد ۵۹ و ۶۲ ق.تامین اجتماعی) ═══
         * قاعده قانونی: «غرامت دستمزد ایام بیماری» با تامین اجتماعی است، نه کارفرما
         * (بستری: از روز اول | سرپایی: از روز چهارم؛ ۳ روز اول سرپایی غرامت ندارد).
         * روزهای استعلاجی از کارکرد مشمول مزد کارفرما خارج می‌شوند (سابقه کار می‌مانند).
         *
         * سیاست کارگاه (sick_pay_policy در تنظیمات سال):
         *  none   = عدم پرداخت کارفرما (قانونی — پیش‌فرض)
         *  first3 = پرداخت ۳ روز اول هر نوبت سرپایی توسط کارفرما (پوشش خلأ غرامت)
         *  full   = پرداخت کامل ایام استعلاجی (مساعدتر از قانون — طبق ماده ۸ ق.کار
         *           پس از استقرار به‌عنوان عرف کارگاه، قطع یک‌طرفه آن مجاز نیست)
         * مبلغ به‌صورت قلم جداگانه «کمک‌هزینه استعلاجی (تکمیلی کارفرما)» با برچسب
         * شفاف در فیش می‌آید تا با لیست بیمه/غرامت تامین اجتماعی خلط نشود. */
        $sickDays = $records->where('day_type', 'sick_leave')->count();

        /* ═══ مرخصی‌های قانونی خاص ═══
         * paid_legal_leave (ماده ۷۳ ق.کار + ق. جوانی جمعیت): ازدواج دائم، فوت همسر/
         * پدر/مادر/فرزند (هر یک ۳ روز) و تولد فرزند برای پدر — «با مزد» و جدا از
         * سهمیه استحقاقی سالانه؛ مانند روز کاری با مزد کامل پرداخت می‌شود.
         * unpaid_leave (ماده ۷۲): بدون حقوق با توافق — مثل استعلاجی از مزد کارفرما
         * خارج است ولی رابطه کار برقرار می‌ماند. */
        $paidLegalLeaveDays = $records->where('day_type', 'paid_legal_leave')->count();
        $unpaidLeaveDays = $records->where('day_type', 'unpaid_leave')->count();

        $sickPayPolicy = (string) ($settings->sick_pay_policy ?? 'none');
        $sickPaidDays = match ($sickPayPolicy) {
            'full'   => $sickDays,
            'first3' => min(3, $sickDays),
            default  => 0,
        };
        $sickPayAmount = (int) round($sickPaidDays * ($dailyWage + $seniority));

        /* ═══ مرخصی استحقاقی — پرداخت دقیق طبق مواد ۶۴ و ۶۶ قانون کار ═══
         * استحقاق: ۲.۵ روز به ازای هر ماه (۳۰ روز در سال شامل ۴ جمعه).
         * مرخصیِ «در حد استحقاق» با مزد است؛ مرخصیِ «مازاد بر استحقاق سال تا این ماه»
         * بدون حقوق محسوب و از مزد کسر می‌شود (با توافق — ماده ۷۲).
         * سهمیه تا این ماه = ۲.۵ × شماره ماه + ذخیره از سال قبل − استفاده‌شده قبل از این ماه
         */
        $usedLeaveThisMonth = $records->where('day_type', 'daily_leave')->count()
            + ($hourlyLeaveMin / 60 / self::DAILY_LEGAL_HOURS);

        $yearStart = (new Jalalian($jYear, 1, 1))->toCarbon()->startOfDay();
        $usedBeforeMonth = 0.0;
        if ($jMonth > 1) {
            $prevRecords = AttendanceRecord::where('personnel_id', $p->id)
                ->whereBetween('date', [$yearStart, $start->copy()->subDay()->endOfDay()])->get();
            $usedBeforeMonth = $prevRecords->where('day_type', 'daily_leave')->count()
                + ($prevRecords->sum('hourly_leave_minutes') / 60 / self::DAILY_LEGAL_HOURS);
        }
        $leaveCard = LeaveBalanceService::card($p, $jYear);
        $leaveQuota = max(0, (2.5 * $jMonth) + (float) $leaveCard->carried_days - $usedBeforeMonth);
        $paidLeaveDays = round(min($usedLeaveThisMonth, $leaveQuota), 2);
        $excessLeaveDays = round(max(0, $usedLeaveThisMonth - $paidLeaveDays), 2);

        /* ═══ مبنای مزد (تنظیمات حقوق: wage_basis) ═══
         *
         * ▸ hours (پیش‌فرض — «دقیقاً مطابق ساعات ورود/خروج ثبت‌شده»):
         *     مزد پایه ماه = نرخ ساعتی × ساعات عادی کارکرد (بدون اضافه‌کار)
         *                  + مزد کامل روزانه × جمعه‌ها و تعطیلات رسمیِ «کارنشده»
         *                    (تعطیل هفتگی/رسمی با مزد — مواد ۶۲ و ۶۳ قانون کار)
         *                  + مزد کامل روزانه × روزهای مرخصی استحقاقیِ با مزد (در حد سهمیه)
         *     مرخصی مازاد و استعلاجی و غیبت: اصلاً پرداخت نمی‌شوند (ساعتی ثبت نشده).
         *
         * ▸ monthly (رویه قدیم — فیش نمونه شرکت):
         *     مزد ماه کامل منهای غیبت/استعلاجی/مرخصی مازاد.
         */
        $wageBasis = $manual['wage_basis'] ?? ((string) ($settings->wage_basis ?? 'hours') ?: 'hours');

        // شمارش جمعه‌ها و تعطیلات رسمی ماه + تفکیک کارشده/کارنشده
        $fridayTotal = 0; $holidayTotal = 0; $fridayWorked = 0; $holidayWorked = 0;
        $recByDay = $records->keyBy(fn ($rec) => (int) explode('/', $rec->jdate)[2]);
        for ($d = 1; $d <= $daysInMonth; $d++) {
            $c = (new Jalalian($jYear, $jMonth, $d))->toCarbon();
            $isFri = \App\Services\WorkCalendar::isRestDay($c); // (v5.24) تعطیل هفتگی قابل تنظیم — در حکم جمعه
            $isHol = !$isFri && \App\Models\Holiday::whereDate('date', $c->toDateString())->exists();
            if (!$isFri && !$isHol) continue;
            $worked = ($recByDay[$d] ?? null)?->worked_minutes > 0;
            if ($isFri) { $fridayTotal++; if ($worked) $fridayWorked++; }
            else { $holidayTotal++; if ($worked) $holidayWorked++; }
        }
        $restDaysNotWorked = ($fridayTotal - $fridayWorked) + ($holidayTotal - $holidayWorked);

        // ---------- نوع نوبت‌کاری (لازم برای قاعده اضافه‌کار ماده ۵۷) ----------
        $shiftType = $manual['shift_type'] ?? self::detectShiftType($p, $start);
        $isShiftWorker = in_array($shiftType, ['morning_evening', 'three_rotation', 'night_included'], true);

        /* ═══ اضافه‌کار — تحلیل حقوقی شیفت ۱۲ ساعت کار / ۲۴ ساعت استراحت ═══
         *
         * شیفت ۱۲/۲۴ (چرخش تیم‌های الف/ب/پ) «کار نوبتی» موضوع ماده ۵۵ ق.کار است.
         * دو قرائت برای اضافه‌کار این شیفت وجود دارد (انتخاب در تنظیمات حقوق):
         *
         * ▸ legal (پیش‌فرض — قرائت دقیق قانون):
         *   ماده ۵۷: «در کار نوبتی ممکن است ساعات کار از ۸ ساعت در شبانه‌روز و
         *   ۴۴ ساعت در هفته تجاوز نماید، لکن جمع ساعات کار در چهار هفته متوالی
         *   نباید از ۱۷۶ ساعت تجاوز کند.»
         *   یعنی برای نوبتی‌کار، «۱۲ ساعت در یک روز» به‌خودی‌خود اضافه‌کار نیست؛
         *   فقط مازادِ جمع کارکرد ماه بر موظفی قانونی ماه اضافه‌کار است.
         *
         * ▸ agreed4 (رویه مرسوم کارگاه — «هر شیفت ۱۲ساعته = ۸ عادی + ۴ اضافه‌کار»):
         *   این رویه از قرائت قانونی «مساعدتر به حال کارگر» است و طبق ماده ۸ ق.کار
         *   به‌عنوان عرف کارگاه معتبر و لازم‌الاجراست (قطع یک‌طرفه آن ممنوع).
         *   شرایط اعتبار حقوقی آن:
         *   ۱) تبصره ماده ۵۹: اضافه‌کار بیش از ۴ ساعت در روز مجاز نیست (اینجا دقیقاً
         *      در سقف ۴ ساعت است ✓) و ارجاع آن نیازمند «توافق کارگر» است — درج بند
         *      شیفت ۱۲/۲۴ و اضافه‌کار توافقی در قرارداد کار الزامی است.
         *   ۲) ماده ۶۱: ارجاع کار اضافی به کارگرانی که «کار شبانه» انجام می‌دهند
         *      ممنوع است — برای نوبت‌های شب ۱۲ساعته، این رویه محل ایراد بازرسی است
         *      و اتکای قانونی‌تر همان قرائت ماده ۵۷ (legal) است.
         *   ۳) ماده ۵۷ همچنان حاکم است: جمع ۴ هفته نباید از ۱۷۶ ساعت بگذرد —
         *      سامانه مازاد بر موظفی ماه را جداگانه کنترل و هشدار می‌دهد.
         *   محاسبه در این حالت: به ازای هر روزِ کارکرد، حداکثر ۴ ساعتِ مازاد بر
         *   ۸ ساعت به‌عنوان اضافه‌کار توافقی + هر مازادِ ماهانه بر موظفی قانونی
         *   (اگر از جمع اضافه‌کار روزانه بیشتر شد) نیز پرداخت می‌شود.
         *
         * ▸ کارگر عادی (غیرنوبتی): مازاد بر ساعت شیفت روزانه — جمع رکوردها (م۵۹).
         */
        $ot1224Policy = (string) ($settings->shift1224_ot_policy ?? 'legal');
        if ($isShiftWorker) {
            $legalHours = self::legalMonthlyHours($jYear, $jMonth);
            $legalOtHours = round(max(0, ($workedMin / 60) - $legalHours), 2);
            if ($ot1224Policy === 'agreed4') {
                // رویه مرسوم: هر روز کارکرد = ۸ عادی + حداکثر ۴ اضافه‌کار توافقی
                $agreedOtMin = 0;
                foreach ($records as $rec) {
                    if ((int) $rec->worked_minutes <= 0) continue;
                    $agreedOtMin += min(4 * 60, max(0, (int) $rec->worked_minutes - 8 * 60));
                }
                // هیچ‌گاه کمتر از حق قانونی ماده ۵۷ پرداخت نمی‌شود (م۸ — قاعده مساعدتر)
                $otHours = round(max($agreedOtMin / 60, $legalOtHours), 2);
            } else {
                $otHours = $legalOtHours;
            }
        } else {
            $otHours = round($overtimeMin / 60, 2);
        }

        /* ═══ کنترل تبصره ماده ۵۹ — سقف ۴ ساعت اضافه‌کار در روز ═══
         * اضافه‌کار بیش از ۴ ساعت در روز فقط در «موارد استثنایی با توافق طرفین»
         * مجاز است. سامانه روزهای متخلف را پرچم‌گذاری و در فیش/گزارش هشدار می‌دهد
         * (هشدار نرم برای بازرسی داخلی — مانع محاسبه نمی‌شود). */
        $otOver4Days = 0;
        if ((bool) ($settings->daily_ot_warning ?? true)) {
            foreach ($records as $rec) {
                $dayOtMin = $isShiftWorker
                    ? max(0, (int) $rec->worked_minutes - 12 * 60)  // نوبتی ۱۲/۲۴: مازاد بر خود شیفت ۱۲ساعته
                    : (int) $rec->overtime_minutes;                  // عادی: اضافه‌کار ثبت‌شده روز
                $isOver = $dayOtMin > 4 * 60;
                if ($isOver) $otOver4Days++;
                if ((bool) $rec->ot_over4_flag !== $isOver) {
                    $rec->ot_over4_flag = $isOver;
                    $rec->saveQuietly();
                }
            }
        }

        // ---------- محاسبه مزد پایه ماه بر اساس مبنای انتخابی ----------
        $normalHours = 0.0;
        if ($wageBasis === 'hours') {
            /* دقیقاً مطابق ساعات ورود/خروج ثبت‌شده:
             * ساعات عادی = کل کارکرد − اضافه‌کار − جمعه‌کاری − تعطیل‌کاری
             * (این سه جداگانه با ضریب کامل خودشان پرداخت می‌شوند: OT=۱۴۰٪ کامل،
             *  جمعه‌کاری = مزد + ۴۰٪، تعطیل‌کاری = ۱۴۰٪ — پس از ساعات عادی حذف می‌شوند) */
            $normalMin = max(0, $workedMin - ($otHours * 60) - $fridayMin - $holidayMin);
            $normalHours = round($normalMin / 60, 2);

            $monthlyWage = round(
                $normalHours * $hourlyRate                                     // ساعات عادی واقعی
                + $restDaysNotWorked * ($dailyWage + $seniority)               // جمعه/تعطیل رسمی با مزد (م۶۲/۶۳)
                + $paidLeaveDays * ($dailyWage + $seniority)                   // مرخصی استحقاقی با مزد (م۶۴)
                + $paidLegalLeaveDays * ($dailyWage + $seniority)              // مرخصی قانونی با مزد م۷۳ (ازدواج/فوت/تولد — جدا از سهمیه)
            );
            // «کارکرد (روز)» نمایشی: روزهای دارای کارکرد + تعطیلات با مزد + مرخصی با مزد
            $workDays = round($records->where('worked_minutes', '>', 0)->count()
                + $restDaysNotWorked + $paidLeaveDays + $paidLegalLeaveDays, 2);
            $excessLeaveDeduction = 0; // در مبنای ساعتی، روز مرخصی مازاد اصلاً پرداخت نمی‌شود
        } else {
            // رویه قدیم: ماه کامل منهای غیبت/استعلاجی/بدون‌حقوق/مرخصی مازاد
            // (مرخصی قانونی م۷۳ کسر نمی‌شود — با مزد است)
            $workDays = max(0, $daysInMonth - $absenceDays - $sickDays - $unpaidLeaveDays - $excessLeaveDays);
            $monthlyWage = round(($dailyWage + $seniority) * $workDays);
            $excessLeaveDeduction = 0; // با کم‌شدن از workDays اعمال شد
        }

        // ---------- مزایا ----------
        $isMarried = $p->marital_status === 'married';
        // حق اولاد: ارزیابی قانونی رقم‌به‌رقم هر فرزند (ماده ۸۶ تامین اجتماعی):
        //  زیر ۱۸ سال ✓ | پسر ۱۸+ فقط با اشتغال منحصر به تحصیل | دختر: قطع پس از ازدواج
        //  | ازکارافتاده ماده ۹۱ بدون سقف سنی | ماهِ ۱۸سالگی روزشمار | شرط ۷۲۰ روز بیمه (اختیاری)
        $childEval = ChildAllowanceService::evaluate($p, $jYear, $jMonth, $settings);
        $childCount = $childEval['count'];
        $childAllowance = $childEval['amount'];
        $marriageAllowance = $isMarried ? (float)$settings->marriage_allowance : 0;
        $housing = (float)$settings->housing_allowance;
        $grocery = (float)$settings->grocery_allowance;

        // ---------- مبلغ اضافه‌کار (ساعات آن بالاتر تعیین شد) ----------
        $otAmount  = round($otHours * $hourlyRate * (float)$settings->overtime_factor);

        // جمعه‌کاری (م۶۲): ضریب friday_factor «فوق‌العاده» است (پیش‌فرض ۴۰٪).
        // در مبنای ساعتی چون ساعات جمعه از «ساعات عادی» حذف شده‌اند، مزد اصل ساعت + فوق‌العاده
        // هر دو اینجا پرداخت می‌شود (۱۰۰٪ + ۴۰٪)؛ در مبنای ماهانه اصل مزد داخل ماه است → فقط ۴۰٪.
        $fridayHours  = round($fridayMin / 60, 2);
        $fridayFactor = (float)$settings->friday_factor + ($wageBasis === 'hours' ? 1.0 : 0);
        $fridayAmount = round($fridayHours * $hourlyRate * $fridayFactor);

        // تعطیل‌کاری: ضریب holiday_factor «کامل» است (پیش‌فرض ۱۴۰٪ مانند اضافه‌کار)
        // → در مبنای ساعتی همین کافی است؛ در مبنای ماهانه هم طبق رویه قبلی کامل پرداخت می‌شود.
        $holidayHours  = round($holidayMin / 60, 2);
        $holidayAmount = round($holidayHours * $hourlyRate * (float)$settings->holiday_factor);

        // ---------- نوبت‌کاری (ماده ۵۶ — فوق‌العاده روی مزد ماهانه) ----------
        $shiftFactor = match ($shiftType) {
            'morning_evening'       => (float)$settings->shift_morning_evening,
            'three_rotation'        => (float)$settings->shift_three_rotation,
            'night_included'        => (float)$settings->shift_night_included,
            default                 => 0,
        };
        $shiftAmount = round(($dailyWage + $seniority) * $workDays * $shiftFactor);

        // ---------- شب‌کاری (ماده ۵۸ قانون کار) ----------
        // «برای هر ساعت کار در شب تنها به کارگران غیرنوبتی ۳۵٪ اضافه تعلق می‌گیرد»
        // → کارگر نوبتی (دریافت‌کننده فوق‌العاده نوبت‌کاری ماده ۵۶) مشمول ۳۵٪ نیست،
        //   مگر کلید «پرداخت توافقی هر دو» در تنظیمات فعال باشد (عرف مساعدتر کارگاه).
        $nightHours = round($nightMin / 60, 2);

        $payNightToo = (bool)($settings->pay_night_for_shift_workers ?? false);
        if ($isShiftWorker && !$payNightToo) {
            $nightAmount = 0; // ساعات شب داخل فوق‌العاده نوبت‌کاری لحاظ شده است
        } else {
            $nightAmount = round($nightHours * $hourlyRate * (float)$settings->night_factor);
        }

        // ---------- مانده مرخصی (مواد ۶۴، ۶۶ و ۷۱ قانون کار) ----------
        // مرخصی استفاده‌نشده «ذخیره» می‌شود (کارت مرخصی)؛ پرداخت نقدی آن فقط:
        //  ▸ پایان سال (اسفند — تسویه سالانه با تایید کارفرما) یا هنگام تسویه نهایی (م۷۱)
        //  ▸ یا اگر کلید monthly_leave_payout روشن باشد (توافق کارگاهی — ماهانه)
        $unusedLeaveDays = isset($manual['unused_leave_days'])
            ? (float)$manual['unused_leave_days']
            : round(max(0, 2.5 - $usedLeaveThisMonth), 2);
        $monthlyPayout = (bool)($settings->monthly_leave_payout ?? false);
        $unusedLeaveAmount = $monthlyPayout
            ? round($unusedLeaveDays * ($dailyWage + $seniority) * ($manual['pay_unused_leave'] ?? true ? 1 : 0))
            : 0;

        // به‌روزرسانی کارت مرخصی سالانه (استفاده‌شده تجمعی سال)
        LeaveBalanceService::syncMonth($p, $jYear, $usedLeaveThisMonth, $monthlyPayout ? $unusedLeaveDays : 0);

        // ---------- ورودی‌های دستی ----------
        $productionBonus = (float)($manual['production_bonus'] ?? 0);
        $reward          = (float)($manual['reward'] ?? 0);

        /* 📊 (v5.54) ضریب KPI روی پاداش تولید: امتیاز آخرین ارزیابی عملکرد سال
         * (hrpro.reviews — total_score از ۱۰۰) به‌صورت ضریب ۰..۱ روی production_bonus
         * اثر می‌گذارد — فعال‌سازی با کلید kpi_bonus_enabled در تنظیمات پیشرفته. */
        $kpiFactor = null;
        try {
            if ($productionBonus > 0 && \App\Models\AppSetting::get('kpi_bonus_enabled') === '1') {
                $score = \App\Models\PerformanceReview::where('personnel_id', $p->id)
                    ->where('year', $jYear)->orderByDesc('id')->value('total_score');
                if ($score !== null) {
                    $kpiFactor = round(min(100, max(0, (float) $score)) / 100, 2);
                    $productionBonus = round($productionBonus * $kpiFactor);
                }
            }
        } catch (\Throwable) {}

        /* 💰 (v5.54) معوقات حقوقی (Retroactive) — تفاوت ماه‌های نهایی‌شده قبلی که
         * به‌جای بازکردن دوره بسته، در فیش «ماه جاری» با ردیف شفاف درج می‌شود.
         * در محاسبه مجدد گروهی، مقدار قبلاً درج‌شده فیش حفظ می‌شود؛ مالیات: مشمول
         * (مانند پاداش موردی — ماهیت مزدی م۸۳ ق.م.م). */
        $prevSlip = Payslip::where('personnel_id', $p->id)->where('year', $jYear)->where('month', $jMonth)->first();
        $retroPay  = array_key_exists('retro_pay', $manual) ? (float) $manual['retro_pay'] : (float) ($prevSlip->retro_pay ?? 0);
        $retroNote = array_key_exists('retro_pay', $manual) ? ($manual['retro_note'] ?? null) : ($prevSlip->retro_note ?? null);
        $attraction      = (float)($manual['attraction_allowance'] ?? $p->attraction_allowance ?? 0);
        $loan            = (float)($manual['loan_installment'] ?? 0);
        $advance         = (float)($manual['advance'] ?? 0);
        $foodCost        = (float)($manual['food_cost'] ?? 0);
        // کمک‌هزینه غذا (مزایا) — مبلغی که کارفرما بابت تهیه غذا به پرسنل «پرداخت» می‌کند
        // (متمایز از food_cost که «کسر» بابت غذای مصرفی از کارگر است) — عرف کارگاه/ماده ۴۰ ق.ت.ا
        // در محاسبه مجدد گروهی، مقدار قبلاً ثبت‌شده فیش حفظ می‌شود.
        $existingSlip = Payslip::where('personnel_id', $p->id)->where('year', $jYear)->where('month', $jMonth)->first();
        $foodAllowance   = (float)($manual['food_allowance'] ?? $existingSlip?->food_allowance ?? 0);
        $dormRent        = (float)($manual['dorm_rent'] ?? 0);
        $suppIns         = (float)($manual['supplementary_insurance'] ?? 0);
        $miscDed         = (float)($manual['misc_deduction'] ?? 0);

        // ---------- کسری کار ----------
        $absenceDeduction = round($absenceDays * ($dailyWage + $seniority));
        // غیبت در محاسبه workDays لحاظ شد؛ این فیلد صرفاً نمایشی/دستی
        $absenceDeduction = (float)($manual['absence_deduction'] ?? 0);

        /* ═══ (v5.23) سایر سطوح مزدی — مزایای اختصاصی ماهانه این پرسنل ═══
         * هر ردیف عنوان/مبلغ/ماهیت مالیاتی (welfare|job) و پرچم بیمه مستقل دارد؛
         * فقط ردیف‌های فعال و معتبر در همین ماه شمسی لحاظ می‌شوند. */
        $monthAllowances = \App\Models\PersonnelAllowance::forMonth($p->id, $jYear, $jMonth);
        $extraWelfare = 0.0;   // رفاهی/انگیزشی (معاف مالیات طبق آرای دیوان)
        $extraJob = 0.0;       // مربوط به شغل (مشمول مالیات م۸۳)
        $extraInsurable = 0.0; // جمع مشمول بیمه از سطوح مزدی (م۳۰ ق.ت.ا)
        $extraSnapshot = [];
        foreach ($monthAllowances as $al) {
            $amt = (float) $al->amount;
            if ($al->nature === 'welfare') $extraWelfare += $amt; else $extraJob += $amt;
            if ($al->insurable) $extraInsurable += $amt;
            $extraSnapshot[] = ['title' => $al->title, 'amount' => (int) $amt,
                'nature' => $al->nature, 'insurable' => (bool) $al->insurable];
        }
        $extraAllowances = $extraWelfare + $extraJob;

        // ---------- جمع مشمول بیمه ----------
        // مشمول: مزد + نوبت‌کاری + اضافه‌کار + شب‌کاری + جمعه/تعطیل‌کاری + مسکن + بن + جذب
        // + ردیف‌های بیمه‌پذیر سطوح مزدی (v5.23)
        $insurable = $monthlyWage + $shiftAmount + $otAmount + $nightAmount + $fridayAmount
                   + $holidayAmount + $housing + $grocery + $attraction + $extraInsurable;
        /* (v5.12) کمک‌هزینه غذای «نقدی مستمر»: طبق ماده ۳۰ ق.ت.ا و بخشنامه‌های درآمد،
         * مزایای نقدی مستمر مشمول کسر حق بیمه است؛ سوییچ در تنظیمات حقوق —
         * اگر غذا به‌صورت غیرنقدی (ژتون/سلف) است، خاموش بماند (معاف). */
        if (!empty($settings->food_allowance_insurable)) {
            $insurable += $foodAllowance;
        }
        // سقف دستمزد مشمول بیمه (مصوبه سالانه شورای‌عالی تامین اجتماعی — معمولاً ۷ برابر حداقل روزانه):
        // کسر حق بیمه بیش از سقف از کارگر مجاز نیست.
        $insCapDaily = (float)($settings->insurance_daily_cap ?? 0);
        // (v5.11) اگر سقف تنظیم نشده باشد، پیش‌فرض قانونی = ۷ برابر حداقل مزد روزانه
        // (مصوبه سالانه شورای‌عالی تامین اجتماعی — کسر بیش از سقف از کارگر مجاز نیست)
        if ($insCapDaily <= 0 && (float)$settings->min_daily_wage > 0) {
            $insCapDaily = 7 * (float)$settings->min_daily_wage;
        }
        if ($insCapDaily > 0) {
            $insurable = min($insurable, $insCapDaily * $daysInMonth);
        }
        $insurance = round($insurable * (float)$settings->insurance_worker_rate);

        // ---------- جمع درآمد ----------
        $totalEarnings = $monthlyWage + $marriageAllowance + $childAllowance + $housing + $grocery
            + $otAmount + $fridayAmount + $nightAmount + $holidayAmount + $shiftAmount
            + $unusedLeaveAmount + $productionBonus + $reward + $attraction + $foodAllowance
            + $sickPayAmount  // کمک‌هزینه استعلاجی تکمیلی کارفرما (سیاست کارگاه — برچسب شفاف در فیش)
            + $retroPay       // 💰 (v5.54) معوقات حقوقی ماه‌های نهایی‌شده قبل
            + $extraAllowances; // (v5.23) سایر سطوح مزدی اختصاصی پرسنل

        /* ═══ (v5.23) مالیات — موتور متمرکز TaxEngine منطبق با آرای دیوان عدالت اداری ═══
         * مزایای رفاهی/انگیزشی «به تبع شاغل» (مسکن، بن، اولاد، تاهل، یارانه غذا،
         * پاداش افزایش تولید، کمک‌هزینه استعلاجی و ردیف‌های welfare سطوح مزدی)
         * از درآمد مشمول مالیات خارج می‌شوند — دادنامه‌های ۶۰۱/۷۳/۱۹۵۶-۷/۱۱۸۵/
         * ۱۰۶۵۴۱۱/۷۰۸۱۸۹/۸۷۶۵۴۶ هیات عمومی دیوان + بخشنامه ۲۰۰/۱۴۰۳/۳۹.
         * حق بیمه سهم کارگر نیز از مشمول کسر می‌شود (م۱۳۷ ق.م.م + رای ۱۴۱۵).
         * «پاداش موردی» (reward) مشمول می‌ماند (قوانین بودجه اخیر + دادنامه ۷۰۸۱۸۹). */
        $taxResult = TaxEngine::compute([
            // مشمول مالیات (مزد و مزایای مربوط به شغل — م۸۳ ق.م.م)
            'monthly_wage'       => $monthlyWage,
            'overtime'           => $otAmount,
            'friday'             => $fridayAmount,
            'night'              => $nightAmount,
            'holiday'            => $holidayAmount,
            'shift'              => $shiftAmount,
            'unused_leave'       => $unusedLeaveAmount,
            'reward'             => $reward + $retroPay, // (v5.54) معوقات مزدی مشمول مالیات مانند پاداش موردی
            'attraction'         => $attraction,
            'job_allowances'     => $extraJob,
            // رفاهی/انگیزشی به تبع شاغل (معاف در حالت قانونی)
            'housing'            => $housing,
            'grocery'            => $grocery,
            'child_allowance'    => $childAllowance,
            'marriage_allowance' => $marriageAllowance,
            'food_allowance'     => $foodAllowance,
            'production_bonus'   => $productionBonus,
            'sick_pay'           => $sickPayAmount,
            'welfare_allowances' => $extraWelfare,
        ], $insurance, $settings->tax_brackets ?? [], (bool) ($settings->welfare_tax_exempt ?? true));
        $taxable = $taxResult['taxable'];
        $tax = $taxResult['tax'];

        // توجه: وام/مساعده اینجا فقط پایه اولیه است؛ مرجع نهایی «دفتر بدهی» است
        // که بلافاصله پس از ذخیره توسط PayslipLedgerSync اعمال می‌شود.
        $totalDeductions = $insurance + $tax + $absenceDeduction + $loan + $advance
            + $foodCost + $dormRent + $suppIns + $miscDed;

        $slip = Payslip::updateOrCreate(
            ['personnel_id' => $p->id, 'year' => $jYear, 'month' => $jMonth],
            [
                'work_days' => $workDays,
                'normal_hours' => $normalHours,
                'paid_leave_days' => $paidLeaveDays,
                'excess_leave_days' => $excessLeaveDays,
                'excess_leave_deduction' => $excessLeaveDeduction,
                'wage_basis' => $wageBasis,
                'daily_wage' => $dailyWage,
                'seniority_base' => $seniority,
                'monthly_wage' => $monthlyWage,
                'marriage_allowance' => $marriageAllowance,
                'child_count' => $childCount,
                'child_allowance' => $childAllowance,
                // ریز قانونی حق اولاد هر فرزند (برای شفافیت فیش و داشبورد کنترل)
                'child_allowance_details' => json_encode([
                    'per_child' => $childEval['per_child_amount'],
                    'insurance_days' => $childEval['insurance_days'],
                    'insurance_ok' => $childEval['insurance_ok'],
                    'children' => $childEval['details'],
                ], JSON_UNESCAPED_UNICODE),
                'housing_allowance' => $housing,
                'grocery_allowance' => $grocery,
                'overtime_hours' => $otHours, 'overtime_amount' => $otAmount,
                'friday_hours' => $fridayHours, 'friday_amount' => $fridayAmount,
                'night_hours' => $nightHours, 'night_amount' => $nightAmount,
                'holiday_hours' => $holidayHours, 'holiday_amount' => $holidayAmount,
                'shift_type' => $shiftType, 'shift_amount' => $shiftAmount,
                'unused_leave_days' => $unusedLeaveDays, 'unused_leave_amount' => $unusedLeaveAmount,
                'production_bonus' => $productionBonus, 'reward' => $reward,
                'retro_pay' => $retroPay, 'retro_note' => $retroNote, 'kpi_factor' => $kpiFactor, // (v5.54)
                'attraction_allowance' => $attraction,
                'food_allowance' => $foodAllowance,
                // (v5.23) سایر سطوح مزدی + تفکیک شفاف مالیاتی
                'extra_allowances' => $extraAllowances,
                'extra_allowances_json' => $extraSnapshot ? json_encode($extraSnapshot, JSON_UNESCAPED_UNICODE) : null,
                'taxable_income' => $taxable,
                'tax_exempt_welfare' => $taxResult['exempt_welfare'],
                'insurance_deduction' => $insurance,
                'tax_deduction' => $tax,
                'absence_deduction' => $absenceDeduction,
                'loan_installment' => $loan, 'advance' => $advance,
                'food_cost' => $foodCost, 'dorm_rent' => $dormRent,
                'supplementary_insurance' => $suppIns, 'misc_deduction' => $miscDed,
                'sick_paid_days' => $sickPaidDays,
                'sick_pay_amount' => $sickPayAmount,
                'ot_over4_days' => $otOver4Days, // روزهای دارای اضافه‌کار > ۴ ساعت (تبصره م۵۹ — هشدار بازرسی)
                'total_earnings' => $totalEarnings,
                'total_deductions' => $totalDeductions,
                'net_pay' => $totalEarnings - $totalDeductions,
                'status' => 'draft',
                'notes' => $manual['notes'] ?? null,
            ]
        );

        // ═══ همگام‌سازی قطعی با دفتر بدهی و کسورات دستی ═══
        // محاسبه مجدد فیش هرگز اقساط ثبت‌شده یا کسورات دستی را از بین نمی‌برد
        // و هیچ مبلغی دوبار کسر نمی‌شود (idempotent).
        return \App\Services\PayslipLedgerSync::apply($slip);
    }

    /** تشخیص نوع نوبت‌کاری از الگوی شیفت فعال */
    public static function detectShiftType(Personnel $p, $date): ?string
    {
        $assignment = $p->shiftAssignments()
            ->where('start_date', '<=', $date)
            ->where(fn($q) => $q->whereNull('end_date')->orWhere('end_date', '>=', $date))
            ->latest('start_date')->first();
        if (!$assignment) return null;
        return match ($assignment->pattern->type) {
            'rotating_8h' => 'three_rotation',
            'cycle_12_24', 'cycle_48_48', 'offshore_20_10' => 'night_included',
            default => null,
        };
    }

    /** مالیات پلکانی ماهانه بر اساس براکت‌های تنظیمات سال
     *  (v5.23) منبع واحد: TaxEngine::bracketTax — این متد برای سازگاری حفظ شده است. */
    public static function calcTax(float $taxable, array $brackets): float
    {
        return TaxEngine::bracketTax($taxable, $brackets);
    }

    /** نسخه قدیمی محاسبه پلکانی (مرجع تاریخی — استفاده نشود) */
    private static function legacyCalcTax(float $taxable, array $brackets): float
    {
        if (empty($brackets) || $taxable <= 0) return 0;
        $tax = 0; $prev = 0;
        foreach ($brackets as $b) {
            $cap  = $b['up_to'] ?? null;   // null = بی‌نهایت
            $rate = (float)($b['rate'] ?? 0);
            $upper = $cap === null ? $taxable : min($taxable, (float)$cap);
            if ($upper > $prev) $tax += ($upper - $prev) * $rate;
            if ($cap !== null && $taxable <= (float)$cap) break;
            $prev = (float)($cap ?? $prev);
        }
        return round($tax);
    }

    public static function shiftTypeLabel(?string $t): string
    {
        return [
            'morning_evening' => 'نوبت‌کاری صبح و عصر (۱۰٪)',
            'three_rotation'  => 'نوبت‌کاری صبح، عصر و شب (۱۵٪)',
            'night_included'  => 'نوبت‌کاری صبح‌وشب / عصروشب (۲۲.۵٪)',
        ][$t] ?? '—';
    }
}
