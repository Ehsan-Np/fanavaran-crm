<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Morilog\Jalali\Jalalian;

/**
 * ═══════════════════════════════════════════════════════════════
 *  هوش تجاری و پیش‌بینی (v5.13)
 * ═══════════════════════════════════════════════════════════════
 *  - روند ۱۲ ماهه: تناژ ورودی/خروجی باسکول، فروش فاکتوری، هزینه حقوق
 *  - پیش‌بینی ۳ ماه آینده با رگرسیون خطی + میانگین متحرک فصلی
 *  - شاخص‌های کلیدی: نرخ تبدیل ماهی→محصول، درآمد هر تن، سرانه هزینه پرسنل
 *  نمودارها با SVG خالص (بدون CDN خارجی — سیاست پروژه)
 */
class BiController extends Controller
{
    public function index(Request $r)
    {
        $now = Jalalian::now();
        $months = []; // ۱۲ ماه اخیر شمسی
        for ($i = 11; $i >= 0; $i--) {
            $m = $i === 0 ? $now : $now->subMonths($i); // subMonths(0) در Jalalian خطا می‌دهد
            $months[] = ['y' => $m->getYear(), 'm' => $m->getMonth(), 'label' => \App\Models\Payslip::monthName($m->getMonth()) . ' ' . ($m->getYear() % 100)];
        }

        $series = ['in_tonnage' => [], 'out_tonnage' => [], 'sales' => [], 'payroll' => []];
        foreach ($months as $mm) {
            $prefix = sprintf('%d/%02d', $mm['y'], $mm['m']);
            // باسکول (jdate = Y/m/d)
            $series['in_tonnage'][] = round((float) \App\Models\WeighbridgeRecord::where('jdate', 'like', $prefix . '%')->where('direction', 'in')->sum('net_weight') / 1000, 1);
            $series['out_tonnage'][] = round((float) \App\Models\WeighbridgeRecord::where('jdate', 'like', $prefix . '%')->where('direction', 'out')->sum('net_weight') / 1000, 1);
            // فروش فاکتوری (میلیون ریال)
            $series['sales'][] = (int) round((float) \App\Models\Invoice::where('jdate', 'like', $prefix . '%')->where('status', '!=', 'void')->sum('grand_total') / 1e6);
            // هزینه حقوق (میلیون ریال)
            $series['payroll'][] = (int) round((float) \App\Models\Payslip::where('year', $mm['y'])->where('month', $mm['m'])->sum('total_earnings') / 1e6);
        }

        // پیش‌بینی ۳ ماه: رگرسیون خطی + تعدیل فصلی ساده
        $forecast = [];
        foreach (['in_tonnage', 'sales'] as $key) {
            $forecast[$key] = self::forecastLinear($series[$key], 3);
        }

        // شاخص‌های کلیدی سال جاری
        $jy = $now->getYear();
        $inYear = (float) \App\Models\WeighbridgeRecord::where('jdate', 'like', $jy . '/%')->where('direction', 'in')->sum('net_weight');
        $outYear = (float) \App\Models\WeighbridgeRecord::where('jdate', 'like', $jy . '/%')->where('direction', 'out')->sum('net_weight');
        $salesYear = (float) \App\Models\Invoice::where('jdate', 'like', $jy . '/%')->where('status', '!=', 'void')->sum('grand_total');
        $payrollYear = (float) \App\Models\Payslip::where('year', $jy)->sum('total_earnings');
        $headcount = \App\Models\Personnel::where('status', 'active')->count();

        $kpis = [
            'conversion' => $inYear > 0 ? round($outYear / $inYear * 100, 1) : 0,          // نرخ تبدیل ماهی→محصول ٪
            'revenue_per_ton' => $outYear > 0 ? (int) round($salesYear / ($outYear / 1000)) : 0, // درآمد هر تن محصول (ریال)
            'payroll_per_head' => $headcount > 0 ? (int) round($payrollYear / max(1, $now->getMonth()) / $headcount) : 0, // سرانه ماهانه
            'payroll_to_sales' => $salesYear > 0 ? round($payrollYear / $salesYear * 100, 1) : 0, // نسبت هزینه پرسنلی به فروش ٪
        ];

        /* 🔮 پیش‌بینی هوشمند نقدینگی صیادان (v5.21):
         * تناژ پیش‌بینی ۳ ماه × میانگین نرخ خرید اخیر = نیاز نقدی تقریبی واریز صیادان */
        $recentIn = \App\Models\WeighbridgeRecord::where('direction', 'in')
            ->orderByDesc('date')->take(60)->get();
        $avgRate = 0.0;
        $rated = $recentIn->filter(fn ($w) => (float) $w->net_weight > 0 && ((float) $w->payable > 0 || (float) $w->goods_price > 0));
        if ($rated->count()) {
            $avgRate = $rated->sum(fn ($w) => (float) ($w->payable ?: $w->goods_price)) / max(1, $rated->sum('net_weight'));
        }
        $cashForecast = array_map(fn ($tons) => (int) round($tons * 1000 * $avgRate), $forecast['in_tonnage'] ?? []);

        /* راندمان تولید ۶ ماه اخیر (اتصال BI به ماژول تولید) */
        $prodYield = [];
        for ($i = 5; $i >= 0; $i--) {
            $m = $i === 0 ? $now : $now->subMonths($i);
            $prefix = sprintf('%d/%02d', $m->getYear(), $m->getMonth());
            $batches = \App\Models\ProductionBatch::where('status', 'closed')->where('jdate', 'like', $prefix . '%')->get();
            $fish = (float) $batches->sum('fish_input_kg');
            $meal = 0.0;
            foreach ($batches as $b) $meal += $b->mealKg();
            $prodYield[] = ['label' => \App\Models\Payslip::monthName($m->getMonth()), 'yield' => $fish > 0 ? round($meal / $fish * 100, 1) : null];
        }

        return view('bi.index', [
            'labels' => array_column($months, 'label'),
            'series' => $series,
            'forecast' => $forecast,
            'kpis' => $kpis,
            'cashForecast' => $cashForecast,
            'avgRate' => (int) round($avgRate),
            'prodYield' => $prodYield,
        ]);
    }

    /** رگرسیون خطی ساده y=a+bx + پیش‌بینی n نقطه بعد (کف صفر) */
    public static function forecastLinear(array $data, int $ahead): array
    {
        $pts = array_values(array_filter($data, fn ($v) => $v > 0, ARRAY_FILTER_USE_BOTH));
        $n = count($data);
        if ($n < 3) return array_fill(0, $ahead, 0);
        $sx = $sy = $sxy = $sx2 = 0;
        foreach ($data as $x => $y) { $sx += $x; $sy += $y; $sxy += $x * $y; $sx2 += $x * $x; }
        $den = $n * $sx2 - $sx * $sx;
        if ($den == 0) return array_fill(0, $ahead, (int) round($sy / $n));
        $b = ($n * $sxy - $sx * $sy) / $den;
        $a = ($sy - $b * $sx) / $n;
        $out = [];
        for ($i = 0; $i < $ahead; $i++) {
            $out[] = max(0, round($a + $b * ($n + $i), 1));
        }
        return $out;
    }
}
