<?php

namespace App\Http\Controllers;

use App\Models\Fisherman;
use App\Services\FishermanReconcileService;
use Illuminate\Http\Request;
use Morilog\Jalali\Jalalian;

class ReconcileController extends Controller
{
    /** صورتحساب معلق یک صیاد */
    public function statement(Request $r)
    {
        $fisherman = $r->filled('fisherman_id') ? Fisherman::find($r->fisherman_id) : null;
        $jYear = $r->filled('year') ? (int)$r->year : null;

        return view('fisherfinance.statement', [
            'fishermen' => Fisherman::orderBy('name')->get(),
            'fisherman' => $fisherman,
            'jYear' => $jYear,
            'statement' => $fisherman ? FishermanReconcileService::statement($fisherman, $jYear) : null,
        ]);
    }

    /** به‌روزرسانی نرخ پیش‌فرض خرید هر کیلو ماهی صیاد */
    public function updateRate(Request $r, Fisherman $fisherman)
    {
        $r->validate(['default_price_per_kg' => 'required|numeric|min:0']);
        $fisherman->update(['default_price_per_kg' => (float)$r->default_price_per_kg]);
        return back()->with('ok', 'نرخ پیش‌فرض «' . $fisherman->name . '» به‌روزرسانی شد.');
    }

    /** گزارش ماهانه بستانکاری همه صیادان */
    public function monthly(Request $r)
    {
        $now = Jalalian::now();
        $year = (int)$r->input('year', $now->getYear());
        $month = (int)$r->input('month', $now->getMonth());

        return view('fisherfinance.monthly', [
            'report' => FishermanReconcileService::monthlyReport($year, $month),
            'year' => $year, 'month' => $month,
            'personnel' => \App\Models\Personnel::where('status', 'active')->orderByRaw('CAST(code AS INTEGER) ASC')->get(),
        ]);
    }

    /** ارسال گزارش ماهانه به مدیران انتخابی */
    public function sendMonthly(Request $r)
    {
        $r->validate([
            'year' => 'required|integer', 'month' => 'required|integer|min:1|max:12',
            'personnel_ids' => 'required|array|min:1', 'channels' => 'required|array|min:1',
        ]);
        $sent = FishermanReconcileService::sendMonthlyReport((int)$r->year, (int)$r->month, $r->personnel_ids, $r->channels);
        return back()->with('ok', "گزارش بستانکاری برای {$sent} مدیر ارسال شد.");
    }

    /** گزارش سالانه تجمیعی هر صیاد: تناژ/ارزش/واریزی/مانده به تفکیک ۱۲ ماه */
    public function annual(Request $r)
    {
        $now = Jalalian::now();
        $year = (int) $r->input('year', $now->getYear());
        $fisherman = $r->filled('fisherman_id') ? Fisherman::find($r->fisherman_id) : null;

        $months = [];
        if ($fisherman) {
            for ($m = 1; $m <= 12; $m++) {
                $prefix = sprintf('%04d/%02d', $year, $m);
                $loads = \App\Models\WeighbridgeRecord::where('fisherman_id', $fisherman->id)
                    ->where('direction', 'in')->where('jdate', 'like', $prefix . '%')->get();
                $rate = (float) $fisherman->default_price_per_kg;
                $value = $loads->sum(fn ($l) => (float) $l->payable > 0 ? (float) $l->payable
                    : ((float) $l->goods_price > 0 ? (float) $l->goods_price : (float) $l->net_weight * $rate));
                $paid = (float) \App\Models\FishermanPayment::where('fisherman_id', $fisherman->id)
                    ->where('is_duplicate', false)->where('jdate', 'like', $prefix . '%')->sum('amount');
                $months[$m] = [
                    'loads'  => $loads->count(),
                    'weight' => (float) $loads->sum('net_weight'),
                    'value'  => $value,
                    'paid'   => $paid,
                ];
            }
        }

        return view('fisherfinance.annual', [
            'fishermen' => Fisherman::orderBy('name')->get(),
            'fisherman' => $fisherman,
            'year'      => $year,
            'months'    => $months,
        ]);
    }

    /** تسویه‌حساب چاپی صیاد (A4 رسمی با جدول بارها، واریزی‌ها و مانده نهایی) */
    public function settlementPrint(Request $r, Fisherman $fisherman)
    {
        $jYear = $r->filled('year') ? (int) $r->year : null;
        return view('fisherfinance.settlement-print', [
            'fisherman' => $fisherman,
            'jYear'     => $jYear,
            'statement' => FishermanReconcileService::statement($fisherman, $jYear),
            'today'     => Jalalian::now()->format('Y/m/d'),
        ]);
    }

    /** اسکن و علامت‌گذاری واریزی‌های تکراری */
    public function scanDuplicates()
    {
        $count = FishermanReconcileService::scanDuplicates();
        return back()->with('ok', $count > 0
            ? "⚠ {$count} واریزی تکراری شناسایی و علامت‌گذاری شد."
            : 'هیچ واریزی تکراری یافت نشد ✓');
    }
}
