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

    /** اسکن و علامت‌گذاری واریزی‌های تکراری */
    public function scanDuplicates()
    {
        $count = FishermanReconcileService::scanDuplicates();
        return back()->with('ok', $count > 0
            ? "⚠ {$count} واریزی تکراری شناسایی و علامت‌گذاری شد."
            : 'هیچ واریزی تکراری یافت نشد ✓');
    }
}
