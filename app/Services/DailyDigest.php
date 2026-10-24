<?php

namespace App\Services;

use App\Models\AppSetting;
use Morilog\Jalali\Jalalian;

/**
 * ☀️ (v5.55) خلاصه صبحگاهی مدیرعامل — هر روز ساعت ۰۷:۰۰ (کلید digest_enabled)
 *
 * همان داده‌های داشبورد مدیرعامل، فشرده در یک پیام پیام‌رسان/پیامک:
 * نقدینگی، چک‌های ۷ روز، درخواست‌های معطل، حضور دیروز، تولید دیروز، کارهای در انتظار.
 * گیرندگان همان تنظیمات ManagementNotifier هستند (mgmt_notify_numbers/channels)
 * + اعلان داخلی 🔔 برای مدیران سامانه. ضدتکرار: کلید digest_last_jdate (هر روز یک‌بار).
 */
class DailyDigest
{
    /** ساخت متن خلاصه — هر سطر فقط اگر داده معنادار دارد */
    public static function build(): string
    {
        $now = Jalalian::now();
        $todayJ = $now->format('Y/m/d');
        $today = now()->toDateString();
        $yesterday = now()->subDay()->toDateString();
        $yesterdayJ = Jalalian::fromCarbon(now()->subDay())->format('Y/m/d');
        $in7days = now()->addDays(7)->toDateString();
        $nf = fn ($v) => number_format((float) $v);
        $L = [];

        $L[] = "☀️ خلاصه صبحگاهی {$todayJ}";

        /* 💰 نقدینگی: تنخواه‌های فعال + حساب‌های نقد دفتر کل (گروه 11) */
        try {
            $petty = (int) \App\Models\PettyCashFund::where('status', 'active')->sum('balance');
            $glCash = (int) collect(GlService::trialBalance())
                ->filter(fn ($x) => str_starts_with((string) $x['code'], '11'))->sum('balance');
            $L[] = "💰 نقدینگی: تنخواه‌ها {$nf($petty)} — حساب‌های نقد دفتر کل {$nf($glCash)} ریال";
        } catch (\Throwable) {
        }

        /* 🧾 چک‌های ۷ روز آینده */
        $cheques = \App\Models\Cheque::whereIn('status', ['portfolio', 'deposited'])
            ->whereNotNull('due_date')->whereBetween('due_date', [$today, $in7days])->get();
        if ($cheques->count()) $L[] = "🧾 چک ۷ روز آینده: {$cheques->count()} فقره — جمع {$nf($cheques->sum('amount'))} ریال";

        /* 📥 درخواست‌ها و کارهای معطل */
        $pend = [];
        if (($n = \App\Models\MoneyRequest::whereIn('status', ['pending', 'in_approval'])->count()) > 0) $pend[] = "{$n} مساعده/وام";
        if (($n = \App\Models\LeaveRequest::whereIn('status', ['pending', 'in_approval'])->count()) > 0) $pend[] = "{$n} مرخصی";
        if (($n = \App\Models\PettyCashExpense::where('review_status', 'pending')->count()) > 0) $pend[] = "{$n} هزینه تنخواه";
        if (($n = \App\Models\User::where('approval_status', 'pending')->count()) > 0) $pend[] = "{$n} کاربر جدید";
        if ($pend) $L[] = "📥 در انتظار اقدام: " . implode('، ', $pend);

        /* 👥 حضور دیروز */
        $present = \App\Models\AttendanceRecord::whereDate('date', $yesterday)
            ->where('day_type', 'work')->whereNotNull('check_in')->count();
        $active = \App\Models\Personnel::where('status', 'active')->count();
        $L[] = "👥 حضور دیروز ({$yesterdayJ}): {$present} از {$active} پرسنل فعال";

        /* 🏭 تولید دیروز (خروجی بچ‌ها) + ⚖️ باسکول دیروز */
        try {
            $prod = \App\Models\ProductionOutput::whereHas('batch', fn ($q) => $q->whereDate('date', $yesterday))
                ->selectRaw("SUM(CASE WHEN product='fishmeal' THEN quantity_kg ELSE 0 END) powder,
                    SUM(CASE WHEN product='fishoil' THEN quantity_kg ELSE 0 END) oil")->first();
            if ((float) ($prod->powder ?? 0) > 0 || (float) ($prod->oil ?? 0) > 0) {
                $L[] = "🏭 تولید دیروز: پودر {$nf($prod->powder)} — روغن {$nf($prod->oil)} کیلوگرم";
            }
            $weigh = \App\Models\WeighbridgeRecord::where('jdate', $yesterdayJ)->selectRaw('COUNT(*) n, SUM(net_weight) net')->first();
            if ((int) ($weigh->n ?? 0) > 0) $L[] = "⚖️ باسکول دیروز: {$weigh->n} قبض — خالص {$nf($weigh->net)} کیلوگرم";
        } catch (\Throwable) {
        }

        $L[] = "🔗 جزئیات: داشبورد مدیرعامل سامانه";
        return implode("\n", $L);
    }

    /**
     * ارسال خلاصه به مدیریت — $force=true (دکمه «ارسال آزمایشی») ضدتکرار روزانه را نادیده می‌گیرد.
     * خروجی: true اگر ارسال شد.
     */
    public static function send(bool $force = false): bool
    {
        if (!$force && AppSetting::get('digest_enabled', '0') !== '1') return false;
        $todayJ = Jalalian::now()->format('Y/m/d');
        if (!$force && AppSetting::get('digest_last_jdate') === $todayJ) return false; // هر روز فقط یک‌بار

        ManagementNotifier::notify('خلاصه صبحگاهی مدیرعامل', self::build());
        AppSetting::set('digest_last_jdate', $todayJ);
        return true;
    }
}
