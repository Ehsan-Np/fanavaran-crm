<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Morilog\Jalali\Jalalian;

/**
 * 🏛 داشبورد مدیرعامل (v5.49) — «وضعیت امروز شرکت» در یک صفحه
 *
 * چرا؟ داده‌ها در ۱۵ ماژول پخش بود؛ مدیر برای دید کلان باید ده صفحه می‌گشت.
 * این صفحه فقط «می‌خوانَد» (هیچ دکمه ثبتی ندارد) و هر کارت به ماژول خودش لینک است:
 *  💰 نقدینگی: مانده تنخواه‌ها + حساب‌های نقد دفتر کل (گروه 11)
 *  🧾 چک‌های سررسید ۷ روز آینده
 *  📥 درخواست‌های معطل (مساعده/وام/مرخصی در گردش تایید)
 *  💵 حقوق ماه قبل: پیش‌نویس/نهایی + جمع خالص
 *  🏭 تولید ۷ روز اخیر (پودر/روغن از بچ‌ها) + ⚖️ باسکول امروز
 *  👥 حضور امروز + 💵 هزینه‌های تنخواه و کاربران در انتظار
 *
 * ⚡ (v5.55) کل تجمیع‌ها با کش کوتاه (dash_cache_minutes — پیش‌فرض ۵ دقیقه):
 * ۱۵+ کوئری سنگین در هر بازدید اجرا نمی‌شود؛ دکمه «🔄 بروزرسانی» کش را دور می‌زند.
 * ☀️ (v5.55) دکمه «ارسال آزمایشی خلاصه صبحگاهی» همین داده‌ها را به مدیریت می‌فرستد.
 */
class ExecutiveController extends Controller
{
    public function index(Request $r)
    {
        $now = Jalalian::now();

        $cacheKey = 'exec:summary';
        if ($r->boolean('fresh')) {
            try { \Cache::forget($cacheKey); } catch (\Throwable) {}
        }
        $data = DashboardController::cached($cacheKey, fn () => $this->summarize($now));
        $data['now'] = $now;
        $data['digestEnabled'] = \App\Models\AppSetting::get('digest_enabled', '0') === '1';

        return view('executive.index', $data);
    }

    /** ☀️ (v5.55) ارسال دستی/آزمایشی خلاصه صبحگاهی به گیرندگان اطلاع‌رسانی مدیریت */
    public function sendDigest(Request $r)
    {
        \App\Services\DailyDigest::send(true);
        return back()->with('ok', '☀️ خلاصه صبحگاهی همین حالا به گیرندگان اطلاع‌رسانی مدیریت (پیامک/ربات + اعلان داخلی 🔔) ارسال شد.');
    }

    /** همه تجمیع‌های سنگین صفحه — خروجی آرایه قابل کش */
    private function summarize(Jalalian $now): array
    {
        $todayJ = $now->format('Y/m/d');
        $today = now()->toDateString();
        $weekAgo = now()->subDays(7)->toDateString();
        $in7days = now()->addDays(7)->toDateString();

        /* ── 💰 نقدینگی ── */
        // ستون وضعیت تنخواه status است نه active (کشف تست MySQL — SQLite بی‌صدا صفر می‌داد)
        $funds = \App\Models\PettyCashFund::with('holder')->where('status', 'active')->get();
        $pettyTotal = (int) $funds->sum('balance');
        // مانده حساب‌های نقد از دفتر کل (گروه 11: صندوق/بانک/تنخواه)
        $cashRows = collect(\App\Services\GlService::trialBalance())
            ->filter(fn ($x) => str_starts_with((string) $x['code'], '11'))->values();
        $glCash = (int) $cashRows->sum('balance');

        /* ── 🧾 چک‌های ۷ روز آینده ── */
        $dueCheques = \App\Models\Cheque::whereIn('status', ['portfolio', 'deposited'])
            ->whereNotNull('due_date')->whereBetween('due_date', [$today, $in7days])
            ->orderBy('due_date')->get();

        /* ── 📥 درخواست‌های معطل ── */
        $pendingMoney = \App\Models\MoneyRequest::whereIn('status', ['pending', 'in_approval'])->count();
        $pendingLeaves = \App\Models\LeaveRequest::whereIn('status', ['pending', 'in_approval'])->count();

        /* ── 💵 حقوق ماه قبل ── */
        $py = $now->getMonth() === 1 ? $now->getYear() - 1 : $now->getYear();
        $pm = $now->getMonth() === 1 ? 12 : $now->getMonth() - 1;
        $slips = \App\Models\Payslip::where('year', $py)->where('month', $pm)
            ->selectRaw("COUNT(*) n, SUM(CASE WHEN status='draft' THEN 1 ELSE 0 END) drafts,
                SUM(CASE WHEN status IN ('final','paid') THEN 1 ELSE 0 END) finals, SUM(net_pay) total")->first();

        /* ── 🏭 تولید ۷ روز اخیر (خروجی بچ‌ها: پودر/روغن) ── */
        $prod = \App\Models\ProductionOutput::whereHas('batch', fn ($q) => $q->where('date', '>=', $weekAgo))
            ->selectRaw("SUM(CASE WHEN product='fishmeal' THEN quantity_kg ELSE 0 END) powder,
                SUM(CASE WHEN product='fishoil' THEN quantity_kg ELSE 0 END) oil")->first();
        $openBatches = \App\Models\ProductionBatch::where('status', 'open')->count();

        /* ── ⚖️ باسکول امروز ── */
        $weighToday = \App\Models\WeighbridgeRecord::where('jdate', $todayJ)
            ->selectRaw('COUNT(*) n, SUM(net_weight) net')->first();

        /* ── 👥 حضور امروز + در انتظارها ── */
        $presentToday = \App\Models\AttendanceRecord::whereDate('date', $today)
            ->where('day_type', 'work')->whereNotNull('check_in')->count();
        $activePersonnel = \App\Models\Personnel::where('status', 'active')->count();
        $pendingExpenses = \App\Models\PettyCashExpense::where('review_status', 'pending')->count();
        $pendingUsers = \App\Models\User::where('approval_status', 'pending')->count();

        return compact(
            'funds', 'pettyTotal', 'glCash', 'cashRows', 'dueCheques',
            'pendingMoney', 'pendingLeaves', 'slips', 'py', 'pm',
            'prod', 'openBatches', 'weighToday', 'presentToday', 'activePersonnel',
            'pendingExpenses', 'pendingUsers'
        );
    }
}
