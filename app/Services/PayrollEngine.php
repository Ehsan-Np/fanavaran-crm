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
            if ($c->dayOfWeek === \Carbon\Carbon::FRIDAY) continue; // جمعه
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

        // ---------- مرخصی استعلاجی (ماده ۷۴ ق.کار + ماده ۶۲ ق.تامین اجتماعی) ----------
        // غرامت دستمزد ایام بیماری با «تامین اجتماعی» است، نه کارفرما.
        // روزهای استعلاجی از کارکرد مشمول مزد کارفرما خارج می‌شوند (جزو سابقه کار می‌مانند).
        $sickDays = $records->where('day_type', 'sick_leave')->count();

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
            $isFri = $c->dayOfWeek === \Carbon\Carbon::FRIDAY;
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

        // ---------- اضافه‌کار (قبل از مزد پایه — تا ساعات عادی بدون اضافه‌کار باشد) ----------
        // ▸ کارگر عادی: مازاد بر ساعت شیفت روزانه — جمع رکوردهای روزانه
        // ▸ کارگر نوبتی (ماده ۵۷): جمع کارکرد ماه − موظفی قانونی ماه (سقف ۱۷۶س/۴هفته)
        if ($isShiftWorker) {
            $legalHours = self::legalMonthlyHours($jYear, $jMonth);
            $otHours = round(max(0, ($workedMin / 60) - $legalHours), 2);
        } else {
            $otHours = round($overtimeMin / 60, 2);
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
            );
            // «کارکرد (روز)» نمایشی: روزهای دارای کارکرد + تعطیلات با مزد + مرخصی با مزد
            $workDays = round($records->where('worked_minutes', '>', 0)->count()
                + $restDaysNotWorked + $paidLeaveDays, 2);
            $excessLeaveDeduction = 0; // در مبنای ساعتی، روز مرخصی مازاد اصلاً پرداخت نمی‌شود
        } else {
            // رویه قدیم: ماه کامل منهای غیبت/استعلاجی/مرخصی مازاد
            $workDays = max(0, $daysInMonth - $absenceDays - $sickDays - $excessLeaveDays);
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

        // ---------- جمع مشمول بیمه ----------
        // مشمول: مزد + نوبت‌کاری + اضافه‌کار + شب‌کاری + جمعه/تعطیل‌کاری + مسکن + بن + جذب
        $insurable = $monthlyWage + $shiftAmount + $otAmount + $nightAmount + $fridayAmount
                   + $holidayAmount + $housing + $grocery + $attraction;
        // سقف دستمزد مشمول بیمه (مصوبه سالانه شورای‌عالی تامین اجتماعی — معمولاً ۷ برابر حداقل روزانه):
        // کسر حق بیمه بیش از سقف از کارگر مجاز نیست.
        $insCapDaily = (float)($settings->insurance_daily_cap ?? 0);
        if ($insCapDaily > 0) {
            $insurable = min($insurable, $insCapDaily * $daysInMonth);
        }
        $insurance = round($insurable * (float)$settings->insurance_worker_rate);

        // ---------- جمع درآمد ----------
        $totalEarnings = $monthlyWage + $marriageAllowance + $childAllowance + $housing + $grocery
            + $otAmount + $fridayAmount + $nightAmount + $holidayAmount + $shiftAmount
            + $unusedLeaveAmount + $productionBonus + $reward + $attraction + $foodAllowance;

        // ---------- مالیات ----------
        // مشمول مالیات: کل درآمد منهای معافیت‌ها (حق اولاد تا سقف، عیدی تا سقف و...)
        $taxable = $totalEarnings - $childAllowance - $insurance;
        $tax = self::calcTax($taxable, $settings->tax_brackets ?? []);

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
                'attraction_allowance' => $attraction,
                'food_allowance' => $foodAllowance,
                'insurance_deduction' => $insurance,
                'tax_deduction' => $tax,
                'absence_deduction' => $absenceDeduction,
                'loan_installment' => $loan, 'advance' => $advance,
                'food_cost' => $foodCost, 'dorm_rent' => $dormRent,
                'supplementary_insurance' => $suppIns, 'misc_deduction' => $miscDed,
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

    /** مالیات پلکانی ماهانه بر اساس براکت‌های تنظیمات سال */
    public static function calcTax(float $taxable, array $brackets): float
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
