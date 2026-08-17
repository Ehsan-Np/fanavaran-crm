<?php

namespace App\Services;

use App\Models\AppSetting;
use App\Models\InsuranceHistory;
use App\Models\Personnel;
use App\Models\PersonnelDependent;
use App\Models\PayrollSetting;
use Morilog\Jalali\Jalalian;

/**
 * ═══════════════════════════════════════════════════════════════
 *  موتور قانونی حق اولاد (کمک‌هزینه عائله‌مندی)
 * ═══════════════════════════════════════════════════════════════
 *
 *  مبانی قانونی پیاده‌سازی‌شده:
 *
 *  ۱) ماده ۸۶ قانون تامین اجتماعی:
 *     - شرط بیمه‌شده: حداقل ۷۲۰ روز سابقه پرداخت حق بیمه
 *       (قابل فعال/غیرفعال‌سازی از تنظیمات؛ مبنا: سوابق بیمه درون‌ریزی‌شده)
 *     - شرط فرزند: سن کمتر از ۱۸ سال تمام،
 *       یا بالای ۱۸ سال «منحصراً مشغول به تحصیل» تا پایان تحصیل،
 *       یا ازکارافتاده طبق گواهی کمیسیون پزشکی ماده ۹۱ (بدون محدودیت سنی)
 *     - مبلغ: معادل ۳ برابر حداقل مزد روزانه کارگر ساده برای هر فرزند در ماه
 *
 *  ۲) قانون حمایت از خانواده و جوانی جمعیت (۱۴۰۰) — بند دادنامه‌های دیوان عدالت:
 *     سقف «دو فرزند» ماده ۸۶ ملغی است؛ به همه فرزندانِ واجد شرایط تعلق می‌گیرد.
 *
 *  ۳) رویه قطع (استعلام روابط کار):
 *     - فرزند پسر: در همان روز رسیدن به ۱۸ سال تمام قطع می‌شود (نه پایان ماه)
 *       → این سرویس ماهِ تولد ۱۸سالگی را «روزشمار» محاسبه می‌کند.
 *     - فرزند بالای ۱۸ که هم‌زمان با تحصیل شاغل شود: قطع (شرط «منحصراً به تحصیل»).
 *     - فرزند دختر: طبق رویه این کارگاه (و رویه متداول کارگاه‌ها) پس از ازدواج قطع
 *       می‌شود؛ برای صحت‌سنجی، هر ۶ ماه پیامک یادآوری «ارائه شناسنامه دختر»
 *       به پرسنل و مسئول نیروی انسانی ارسال می‌گردد (ChildAllowanceReminder).
 *
 *  خروجی evaluate() برای هر فرزند «دلیل شمول/عدم شمول» را ذخیره می‌کند تا
 *  در فیش حقوقی و داشبورد، رقم‌به‌رقم قابل ردیابی باشد.
 */
class ChildAllowanceService
{
    /** سن قطع قانونی (سال تمام) */
    public const CUTOFF_AGE = 18;

    /** حداقل سابقه بیمه (روز) — ماده ۸۶ */
    public const MIN_INSURANCE_DAYS = 720;

    /**
     * ارزیابی کامل حق اولاد یک پرسنل برای ماه شمسی مشخص.
     * @return array{count:int, amount:int, per_child_amount:int, insurance_days:?int, insurance_ok:bool, details:array}
     */
    public static function evaluate(Personnel $p, int $jYear, int $jMonth, ?PayrollSetting $settings = null): array
    {
        $settings = $settings ?: PayrollSetting::forYear($jYear);
        $minDaily = (float) ($settings->min_daily_wage ?? 0) ?: (float) $p->base_daily_wage;
        $perChild = (float) ($settings->child_allowance_per_child ?? 0) ?: round($minDaily * 3);

        $daysInMonth = (new Jalalian($jYear, $jMonth, 1))->getMonthDays();
        $monthStart = (new Jalalian($jYear, $jMonth, 1))->toCarbon()->startOfDay();
        $monthEnd = (new Jalalian($jYear, $jMonth, $daysInMonth))->toCarbon()->endOfDay();

        // ---------- شرط ۷۲۰ روز سابقه بیمه (ماده ۸۶ بند ۱) ----------
        $insuranceDays = self::insuranceDays($p);
        $enforce720 = AppSetting::get('child_allowance_require_720', '0') === '1';
        // اگر سابقه‌ای درون‌ریزی نشده باشد (null)، قابل راستی‌آزمایی نیست → مشمول با هشدار
        $insuranceOk = !$enforce720 || $insuranceDays === null || $insuranceDays >= self::MIN_INSURANCE_DAYS;

        $details = [];
        $totalAmount = 0;
        $eligibleCount = 0;

        foreach ($p->children()->get() as $child) {
            $row = self::evaluateChild($child, $monthStart, $monthEnd, $daysInMonth, $perChild);

            // شرط سابقه بیمه بر کل فرزندان اثر می‌گذارد
            if (!$insuranceOk) {
                $row['eligible'] = false;
                $row['fraction'] = 0.0;
                $row['amount'] = 0;
                $row['reason'] = 'سابقه بیمه پرسنل کمتر از ۷۲۰ روز است (ماده ۸۶ بند ۱) — حق اولاد برقرار نیست';
            }

            if ($row['amount'] > 0) {
                $totalAmount += $row['amount'];
                $eligibleCount++;
            }
            $details[] = $row;
        }

        return [
            'count' => $eligibleCount,
            'amount' => (int) $totalAmount,
            'per_child_amount' => (int) $perChild,
            'insurance_days' => $insuranceDays,
            'insurance_ok' => $insuranceOk,
            'details' => $details,
        ];
    }

    /** ارزیابی یک فرزند در بازه یک ماه شمسی — با روزشمار ماهِ ۱۸سالگی */
    private static function evaluateChild(PersonnelDependent $child, $monthStart, $monthEnd, int $daysInMonth, float $perChild): array
    {
        $row = [
            'id' => $child->id,
            'name' => $child->full_name,
            'gender' => $child->gender,
            'gender_label' => $child->gender === 'male' ? 'پسر' : ($child->gender === 'female' ? 'دختر' : 'نامشخص'),
            'birth_jdate' => $child->birth_date ? Jalalian::fromDateTime($child->birth_date)->format('Y/m/d') : null,
            'age_years' => null,
            'eligible' => true,
            'fraction' => 1.0,
            'amount' => (int) round($perChild),
            'reason' => 'مشمول — زیر ۱۸ سال',
            'warning' => null,
        ];

        // ---------- تقدم قاعده ازدواج دختر: صریح‌ترین دلیل قطع ----------
        if ($child->gender === 'female' && $child->marital_status === 'married') {
            if ($child->birth_date) $row['age_years'] = (int) $child->birth_date->diffInYears($monthEnd);
            $row['eligible'] = false;
            $row['fraction'] = 0.0;
            $row['amount'] = 0;
            $row['reason'] = 'غیرمشمول — فرزند دختر ازدواج کرده است'
                . ($child->marriage_date_j ? ' (تاریخ ازدواج: ' . $child->marriage_date_j . ')' : '')
                . ' — حق اولاد قطع شد';
            return $row;
        }

        // ---------- ازکارافتادگی: بدون محدودیت سنی (ماده ۹۱) ----------
        if ($child->is_disabled) {
            $row['reason'] = 'مشمول — ازکارافتاده با گواهی کمیسیون پزشکی ماده ۹۱ (بدون محدودیت سنی)';
            if ($child->birth_date) $row['age_years'] = $child->birth_date->diffInYears($monthEnd);
            return self::applyDaughterMarriageRule($child, $row);
        }

        // ---------- تاریخ تولد ثبت نشده: قابل راستی‌آزمایی نیست ----------
        if (!$child->birth_date) {
            $row['warning'] = 'تاریخ تولد ثبت نشده — سن قابل کنترل نیست؛ پرونده پرسنل را تکمیل کنید';
            $row['reason'] = 'مشمول (موقت) — تاریخ تولد در پرونده ثبت نشده است';
            return self::applyDaughterMarriageRule($child, $row);
        }

        $eighteenth = self::eighteenthBirthday($child);
        $row['age_years'] = (int) $child->birth_date->diffInYears($monthEnd);

        if ($eighteenth->gt($monthEnd)) {
            // تمام ماه زیر ۱۸ سال
            return self::applyDaughterMarriageRule($child, $row);
        }

        if ($eighteenth->lte($monthStart)) {
            // تمام ماه بالای ۱۸ سال → فقط با «اشتغال منحصر به تحصیل»
            if ($child->is_student) {
                $row['reason'] = 'مشمول — بالای ۱۸ سال، منحصراً مشغول به تحصیل (ماده ۸۶ بند ۲؛ تا پایان تحصیل)';
                $row['warning'] = 'گواهی اشتغال به تحصیل معتبر هر سال تحصیلی اخذ و بایگانی شود';
                return self::applyDaughterMarriageRule($child, $row);
            }
            // فرزند دختر مجرد بالای ۱۸: بسته به قاعده انتخابی کارگاه
            //  until_marriage (پیش‌فرض) = اناث تا زمان ازدواج مشمول می‌مانند
            //   (رویه متداول کارگاه‌ها و نظریه‌های مشورتی درباره فرزندان اناث؛
            //    کنترل ۶ماهه شناسنامه برای همین حالت الزامی است)
            //  strict = قرائت سخت‌گیرانه ماده ۸۶ (بالای ۱۸ فقط با تحصیل/ازکارافتادگی)
            if ($child->gender === 'female' && self::daughterRule() === 'until_marriage') {
                $row['reason'] = 'مشمول — فرزند دختر مجرد (قاعده اناث: تا زمان ازدواج؛ کنترل ۶ماهه شناسنامه الزامی)';
                return self::applyDaughterMarriageRule($child, $row);
            }
            $row['eligible'] = false;
            $row['fraction'] = 0.0;
            $row['amount'] = 0;
            $row['reason'] = ($child->gender === 'male' ? 'غیرمشمول — فرزند پسر ' : 'غیرمشمول — فرزند دختر ')
                . 'به ۱۸ سال تمام رسیده و مشغول به تحصیل نیست (ماده ۸۶ بند ۲ — قطع از روز ۱۸سالگی: '
                . Jalalian::fromDateTime($eighteenth)->format('Y/m/d') . ')';
            return $row;
        }

        // ---------- ماهِ تولد ۱۸سالگی: روزشمار تا روز تولد ----------
        if ($child->is_student) {
            // تحصیل ادامه دارد → قطع نمی‌شود
            $row['reason'] = 'مشمول — در این ماه ۱۸ساله می‌شود ولی مشغول به تحصیل است (ادامه تا پایان تحصیل)';
            return self::applyDaughterMarriageRule($child, $row);
        }
        if ($child->gender === 'female' && self::daughterRule() === 'until_marriage') {
            // دختر مجرد با قاعده «تا ازدواج»: رسیدن به ۱۸ سال قطع نمی‌کند
            $row['reason'] = 'مشمول — فرزند دختر مجرد؛ در این ماه ۱۸ساله می‌شود ولی طبق قاعده اناث تا زمان ازدواج ادامه دارد';
            return self::applyDaughterMarriageRule($child, $row);
        }
        $eligibleDays = max(0, (int) $monthStart->diffInDays($eighteenth)); // روزهای قبل از تولد ۱۸سالگی
        $eligibleDays = min($eligibleDays, $daysInMonth);
        $fraction = $daysInMonth > 0 ? $eligibleDays / $daysInMonth : 0;
        $row['fraction'] = round($fraction, 4);
        $row['amount'] = (int) round($perChild * $fraction);
        $row['eligible'] = $row['amount'] > 0;
        $row['reason'] = 'مشمول روزشمار — در ' . Jalalian::fromDateTime($eighteenth)->format('Y/m/d')
            . ' به ۱۸ سال تمام می‌رسد؛ ' . $eligibleDays . ' روز از ' . $daysInMonth
            . ' روز ماه محاسبه شد (قطع از همان روز ۱۸سالگی)';
        return self::applyDaughterMarriageRule($child, $row);
    }

    /** قاعده ازدواج فرزند دختر: پس از ثبت ازدواج، حق اولاد قطع می‌شود */
    private static function applyDaughterMarriageRule(PersonnelDependent $child, array $row): array
    {
        if ($child->gender === 'female' && $child->marital_status === 'married') {
            $row['eligible'] = false;
            $row['fraction'] = 0.0;
            $row['amount'] = 0;
            $row['reason'] = 'غیرمشمول — فرزند دختر ازدواج کرده است'
                . ($child->marriage_date_j ? ' (تاریخ ازدواج: ' . $child->marriage_date_j . ')' : '')
                . ' — حق اولاد قطع شد';
            return $row;
        }

        // یادآوری کنترل مدارک دختر بالای سن ازدواج‌پذیر
        if ($child->gender === 'female' && $row['eligible'] && ($row['age_years'] ?? 0) >= 15) {
            $checkNote = $child->last_id_check_j
                ? 'آخرین ارائه شناسنامه: ' . $child->last_id_check_j
                : 'شناسنامه تاکنون برای بررسی ارائه نشده';
            $row['warning'] = trim(($row['warning'] ? $row['warning'] . ' | ' : ''))
                . 'کنترل ۶ماهه وضعیت تاهل فرزند دختر الزامی است — ' . $checkNote;
        }
        return $row;
    }

    /**
     * قاعده فرزندان اناث بالای ۱۸ سال (قابل انتخاب از داشبورد کنترل حق اولاد):
     *  until_marriage (پیش‌فرض) = دختر مجرد تا زمان ازدواج مشمول می‌ماند
     *  strict = قرائت سخت‌گیرانه ماده ۸۶ (بالای ۱۸ فقط تحصیل/ازکارافتادگی)
     */
    public static function daughterRule(): string
    {
        return AppSetting::get('child_allowance_daughter_rule', 'until_marriage') === 'strict'
            ? 'strict' : 'until_marriage';
    }

    /**
     * تاریخ ۱۸سالگی «به تقویم شمسی» — سن قانونی در ایران بر مبنای تاریخ شمسی
     * شناسنامه است (مثلاً متولد ۱۳۸۷/۰۵/۱۵ در ۱۴۰۵/۰۵/۱۵ هجده‌ساله می‌شود).
     * برای ۳۰ اسفند سال کبیسه که در سال مقصد وجود ندارد → ۱ فروردین سال بعد.
     */
    public static function eighteenthBirthday(PersonnelDependent $child): \Carbon\Carbon
    {
        $bj = Jalalian::fromDateTime($child->birth_date);
        $ty = $bj->getYear() + self::CUTOFF_AGE;
        try {
            $j = new Jalalian($ty, $bj->getMonth(), $bj->getDay());
        } catch (\Throwable) {
            $j = new Jalalian($ty + ($bj->getMonth() === 12 ? 1 : 0), $bj->getMonth() === 12 ? 1 : $bj->getMonth(), 1);
        }
        return $j->toCarbon()->startOfDay();
    }

    /**
     * جمع روزهای سابقه بیمه لحاظ‌شده پرسنل از سوابق درون‌ریزی‌شده تامین اجتماعی.
     * null = هیچ سابقه‌ای درون‌ریزی نشده (قابل راستی‌آزمایی نیست).
     */
    public static function insuranceDays(Personnel $p): ?int
    {
        if (!InsuranceHistory::where('personnel_id', $p->id)->exists()) return null;
        return (int) InsuranceHistory::where('personnel_id', $p->id)
            ->where('counted', true)->sum('total_days');
    }

    /**
     * فهرست فرزندان دخترِ نیازمند یادآوری ۶ماهه «ارائه شناسنامه».
     * شرط: دختر، ازدواج‌نکرده (یا وضعیت نامشخص)، سن ≥ ۱۵ سال،
     * و از آخرین یادآوری/ارائه شناسنامه ≥ ۱۸۲ روز گذشته باشد.
     */
    public static function daughtersDueForReminder(): \Illuminate\Support\Collection
    {
        $now = now();
        return PersonnelDependent::with('personnel')
            ->where('relation', 'child')->where('gender', 'female')
            ->where(fn ($q) => $q->whereNull('marital_status')->orWhere('marital_status', '!=', 'married'))
            ->get()
            ->filter(function ($c) use ($now) {
                if (!$c->personnel || $c->personnel->status !== 'active') return false;
                // سن ≥ ۱۵ سال (اگر تولد ثبت نشده هم کنترل لازم است)
                if ($c->birth_date && $c->birth_date->diffInYears($now) < 15) return false;
                // فاصله از آخرین یادآوری
                if ($c->last_reminder_at && $c->last_reminder_at->diffInDays($now) < 182) return false;
                // فاصله از آخرین ارائه شناسنامه
                if ($c->last_id_check_j) {
                    try {
                        $lastCheck = Jalalian::fromFormat('Y/m/d', str_replace('-', '/', $c->last_id_check_j))->toCarbon();
                        if ($lastCheck->diffInDays($now) < 182) return false;
                    } catch (\Throwable) {
                    }
                }
                return true;
            })->values();
    }

    /**
     * ارسال پیامک یادآوری ۶ماهه به پرسنل + مسئول نیروی انسانی/مدیریت.
     * @return int تعداد یادآوری‌های ارسال‌شده
     */
    public static function sendReminders(?int $sentBy = null): int
    {
        $due = self::daughtersDueForReminder();
        $sent = 0;

        foreach ($due as $child) {
            $p = $child->personnel;
            $today = Jalalian::now()->format('Y/m/d');

            // ۱) پیامک به خود پرسنل
            if ($p->phone) {
                $msg = "همکار گرامی {$p->full_name}\n"
                    . "طبق ماده ۸۶ قانون تامین اجتماعی و روال کنترل ۶ماهه شرکت، لازم است اصل شناسنامه فرزند دختر شما ({$child->full_name}) "
                    . "حداکثر ظرف ۱۵ روز به واحد نیروی انسانی کارخانه ارائه شود تا وضعیت تاهل ایشان بررسی گردد.\n"
                    . "در صورت ازدواج فرزند، حق اولاد ایشان طبق قانون از تاریخ ازدواج قطع می‌شود و عدم اعلام، مشمول بازپس‌گیری مبالغ خواهد بود.\n"
                    . Branding::get('sms_footer');
                NotificationService::send(['kavenegar'], $msg, NotificationService::recipientFromPersonnel($p), $sentBy);
            }

            // ۲) اطلاع به مسئول نیروی انسانی / مدیریت
            ManagementNotifier::notify(
                'کنترل ۶ماهه حق اولاد — ارائه شناسنامه فرزند دختر',
                "پرسنل: {$p->full_name} (کد {$p->code})\n"
                . "فرزند دختر: {$child->full_name}"
                . ($child->birth_date ? ' (متولد ' . Jalalian::fromDateTime($child->birth_date)->format('Y/m/d') . ')' : '')
                . "\nپیامک یادآوری ارائه شناسنامه در تاریخ {$today} برای پرسنل ارسال شد."
                . "\nپس از رویت شناسنامه، وضعیت تاهل را از «حقوق و دستمزد ← کنترل حق اولاد» ثبت کنید."
            );

            $child->update(['last_reminder_at' => now()]);
            $sent++;
        }

        return $sent;
    }
}
