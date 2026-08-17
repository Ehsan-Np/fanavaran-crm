<?php

namespace App\Services;

use App\Models\AttendanceRecord;
use App\Models\LeaveBalance;
use App\Models\Personnel;
use Morilog\Jalali\Jalalian;

/**
 * ═══════════════════════════════════════════════════════════════
 *  کارت مرخصی سالانه — مواد ۶۴، ۶۶ و ۷۱ قانون کار
 * ═══════════════════════════════════════════════════════════════
 *
 *  - ماده ۶۴: مرخصی استحقاقی سالانه یک ماه (با احتساب ۴ جمعه = ۲۶ روز کاری)
 *             → معادل ۲.۵ روز در ماه کارکرد
 *  - ماده ۶۶: کارگر فقط می‌تواند ۹ روز از مرخصی سالانه خود را ذخیره کند؛
 *             مازاد بر آن در انتقال به سال بعد سوخت می‌شود (با هشدار پیش از پایان سال)
 *  - ماده ۷۱: بازخرید نقدی مانده مرخصی فقط هنگام فسخ/خاتمه قرارداد
 *
 *  انواع مرخصی با مزد جدا از استحقاقی (از کارت کسر نمی‌شوند):
 *  - ماده ۷۳: ازدواج دائم / فوت همسر، پدر، مادر و فرزندان → ۳ روز مرخصی با مزد
 *  - ماده ۷۴: استعلاجی (با تایید سازمان تامین اجتماعی) — غرامت با تامین اجتماعی
 *  - ماده ۷۲: بدون حقوق با توافق کتبی
 *  - قانون حمایت از خانواده و جوانی جمعیت: مرخصی تولد فرزند برای پدر
 */
class LeaveBalanceService
{
    /** سقف ذخیره مرخصی به سال بعد (ماده ۶۶) */
    public const CARRY_CAP = 9.0;

    /** استحقاق سالانه به روز (ماده ۶۴: یک ماه شامل ۴ جمعه) */
    public const ANNUAL_ENTITLEMENT = 30.0;

    /** کارت مرخصی سال یک پرسنل (ایجاد خودکار + انتقال ذخیره از سال قبل با سقف ۹ روز) */
    public static function card(Personnel $p, int $jyear): LeaveBalance
    {
        $card = LeaveBalance::firstOrCreate(
            ['personnel_id' => $p->id, 'jyear' => $jyear],
            ['entitled_days' => self::ANNUAL_ENTITLEMENT, 'used_days' => 0, 'carried_days' => 0, 'payout_days' => 0]
        );

        // انتقال ذخیره از سال قبل — فقط یک بار (وقتی carried هنوز صفر است و سال قبل کارت دارد)
        if ((float) $card->carried_days == 0.0) {
            $prev = LeaveBalance::where('personnel_id', $p->id)->where('jyear', $jyear - 1)->first();
            if ($prev) {
                $prevRemain = max(0, (float) $prev->entitled_days + (float) $prev->carried_days
                    - (float) $prev->used_days - (float) $prev->payout_days);
                $carry = min($prevRemain, self::CARRY_CAP); // ماده ۶۶
                if ($carry > 0) {
                    $card->update(['carried_days' => $carry,
                        'notes' => trim(($card->notes ? $card->notes . ' | ' : '')
                            . "انتقال {$carry} روز ذخیره از سال " . ($jyear - 1)
                            . ($prevRemain > $carry ? ' (' . round($prevRemain - $carry, 2) . ' روز مازاد بر سقف ۹ روز ماده ۶۶ منتقل نشد)' : ''))]);
                }
            }
        }

        return $card->refresh();
    }

    /** همگام‌سازی «استفاده‌شده» سال از رکوردهای حضورغیاب (منبع حقیقت) — پس از هر محاسبه فیش */
    public static function syncMonth(Personnel $p, int $jyear, float $usedThisMonth, float $paidOutThisMonth = 0): void
    {
        $card = self::card($p, $jyear);

        // استفاده‌شده کل سال از حضورغیاب (idempotent — نه جمع افزایشی)
        $start = (new Jalalian($jyear, 1, 1))->toCarbon()->startOfDay();
        $endDays = (new Jalalian($jyear, 12, 1))->getMonthDays();
        $end = (new Jalalian($jyear, 12, $endDays))->toCarbon()->endOfDay();

        $daily = AttendanceRecord::where('personnel_id', $p->id)
            ->whereBetween('date', [$start, $end])
            ->where('day_type', 'daily_leave')->count();
        $hourlyMin = (int) AttendanceRecord::where('personnel_id', $p->id)
            ->whereBetween('date', [$start, $end])->sum('hourly_leave_minutes');

        $used = round($daily + ($hourlyMin / 60 / PayrollEngine::DAILY_LEGAL_HOURS), 2);

        // بازخرید ماهانه (فقط اگر کلید توافق کارگاهی روشن باشد) از کل سال جمع می‌شود
        $card->update(['used_days' => $used,
            'payout_days' => $paidOutThisMonth > 0
                ? round((float) $card->payout_days + $paidOutThisMonth, 2)
                : (float) $card->payout_days]);
    }

    /** مانده مرخصی سال (برای فیش تسویه و داشبورد) */
    public static function remaining(Personnel $p, int $jyear): float
    {
        $card = self::card($p, $jyear);
        return round(max(0, (float) $card->entitled_days + (float) $card->carried_days
            - (float) $card->used_days - (float) $card->payout_days), 2);
    }

    /**
     * بازخرید مانده مرخصی هنگام تسویه (ماده ۷۱) — تنها محل مجاز پرداخت نقدی.
     * @return array{days: float, amount: int}
     */
    public static function settlementPayout(Personnel $p, int $jyear, float $dailyRate, ?float $workedMonths = null): array
    {
        // استحقاق تا تاریخ تسویه: تناسبی از سال (اگر ماه‌های کارکرد داده شود)
        $card = self::card($p, $jyear);
        $entitledSoFar = $workedMonths !== null
            ? round(min(self::ANNUAL_ENTITLEMENT, $workedMonths * 2.5), 2)
            : (float) $card->entitled_days;
        $days = round(max(0, $entitledSoFar + (float) $card->carried_days
            - (float) $card->used_days - (float) $card->payout_days), 2);
        return ['days' => $days, 'amount' => (int) round($days * $dailyRate)];
    }
}
