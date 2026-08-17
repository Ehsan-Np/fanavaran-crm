<?php

namespace App\Services;

use App\Models\Fisherman;
use App\Models\FishermanPayment;
use App\Models\WeighbridgeRecord;
use Morilog\Jalali\Jalalian;

/**
 * سرویس مغایرت‌گیری مالی صیادان
 *
 * ۱) تشخیص واریزی تکراری: شماره پیگیری یکسان، یا (مبلغ + صیاد + تاریخ) یکسان
 * ۲) صورتحساب معلق: ارزش بار تحویلی (وزن × نرخ) منهای جمع واریزی‌ها = بستانکاری
 * ۳) گزارش ماهانه بستانکاری همه صیادان
 */
class FishermanReconcileService
{
    /** بررسی تکراری بودن قبل از ثبت — خروجی: رکورد مشکوک یا null */
    public static function findDuplicate(?int $fishermanId, float $amount, ?string $referenceNo, string $jdate): ?FishermanPayment
    {
        // قوی‌ترین سیگنال: شماره پیگیری یکسان
        if ($referenceNo) {
            $dup = FishermanPayment::where('reference_no', $referenceNo)->where('is_duplicate', false)->first();
            if ($dup) return $dup;
        }
        // سیگنال دوم: همان صیاد + همان مبلغ + همان تاریخ
        if ($fishermanId) {
            return FishermanPayment::where('fisherman_id', $fishermanId)
                ->where('amount', $amount)->where('jdate', $jdate)
                ->where('is_duplicate', false)->first();
        }
        return null;
    }

    /** اسکن کل واریزی‌ها و علامت‌گذاری تکراری‌ها */
    public static function scanDuplicates(): int
    {
        $flagged = 0;
        $seen = [];
        foreach (FishermanPayment::orderBy('id')->get() as $pay) {
            $keys = [];
            if ($pay->reference_no) $keys[] = 'ref:' . $pay->reference_no;
            $keys[] = 'combo:' . $pay->fisherman_id . '|' . (float)$pay->amount . '|' . $pay->jdate;

            $dupOf = null;
            foreach ($keys as $k) {
                if (isset($seen[$k])) { $dupOf = $seen[$k]; break; }
            }
            if ($dupOf && !$pay->is_duplicate) {
                $pay->update(['is_duplicate' => true, 'duplicate_of' => $dupOf]);
                $flagged++;
            } elseif (!$dupOf) {
                foreach ($keys as $k) $seen[$k] = $pay->id;
                if ($pay->is_duplicate) $pay->update(['is_duplicate' => false, 'duplicate_of' => null]);
            }
        }
        return $flagged;
    }

    /**
     * صورتحساب یک صیاد: ارزش بار تحویلی − واریزی‌ها = مانده بستانکاری
     * ارزش هر بار: بهای باسکول اگر ثبت شده، وگرنه وزن خالص × نرخ پیش‌فرض صیاد
     */
    public static function statement(Fisherman $fisherman, ?int $jYear = null): array
    {
        $loads = WeighbridgeRecord::where('fisherman_id', $fisherman->id)
            ->where('direction', 'in')
            ->when($jYear, fn($q) => $q->where('jdate', 'like', $jYear . '/%'))
            ->orderBy('date')->get();

        $rate = (float)$fisherman->default_price_per_kg;
        $totalWeight = 0; $totalValue = 0; $rows = [];
        foreach ($loads as $l) {
            $value = (float)$l->payable > 0 ? (float)$l->payable
                : ((float)$l->goods_price > 0 ? (float)$l->goods_price : (float)$l->net_weight * $rate);
            $totalWeight += (float)$l->net_weight;
            $totalValue += $value;
            $rows[] = ['record' => $l, 'value' => $value];
        }

        $payments = FishermanPayment::where('fisherman_id', $fisherman->id)
            ->where('is_duplicate', false)
            ->when($jYear, fn($q) => $q->where('jdate', 'like', $jYear . '/%'))
            ->orderBy('date')->get();
        $totalPaid = (float)$payments->sum('amount');

        return [
            'loads' => $rows,
            'payments' => $payments,
            'total_weight' => $totalWeight,
            'total_value' => $totalValue,
            'total_paid' => $totalPaid,
            'balance' => $totalValue - $totalPaid,   // مثبت = بستانکار (طلب صیاد)
            'rate_used' => $rate,
            'has_prices' => $loads->contains(fn($l) => (float)$l->payable > 0 || (float)$l->goods_price > 0),
        ];
    }

    /** گزارش ماهانه بستانکاری همه صیادان (برای ماه شمسی مشخص) */
    public static function monthlyReport(int $jYear, int $jMonth): array
    {
        $prefix = sprintf('%04d/%02d', $jYear, $jMonth);
        $report = [];
        foreach (Fisherman::where('active', 1)->get() as $f) {
            $st = self::statement($f); // مانده کل
            $monthWeight = WeighbridgeRecord::where('fisherman_id', $f->id)->where('direction', 'in')
                ->where('jdate', 'like', $prefix . '%')->sum('net_weight');
            $monthPaid = FishermanPayment::where('fisherman_id', $f->id)->where('is_duplicate', false)
                ->where('jdate', 'like', $prefix . '%')->sum('amount');
            if ($st['total_value'] == 0 && $monthPaid == 0 && $monthWeight == 0) continue;
            $report[] = [
                'fisherman' => $f,
                'month_weight' => (float)$monthWeight,
                'month_paid' => (float)$monthPaid,
                'total_value' => $st['total_value'],
                'total_paid' => $st['total_paid'],
                'balance' => $st['balance'],
            ];
        }
        usort($report, fn($a, $b) => $b['balance'] <=> $a['balance']);
        return $report;
    }

    /** ارسال گزارش ماهانه بستانکاری به مدیران از طریق کانال‌های انتخابی */
    public static function sendMonthlyReport(int $jYear, int $jMonth, array $personnelIds, array $channels): int
    {
        $report = self::monthlyReport($jYear, $jMonth);
        $monthName = \App\Models\Payslip::monthName($jMonth);
        $lines = ["گزارش بستانکاری صیادان — {$monthName} {$jYear}"];
        $totalBalance = 0;
        foreach (array_slice($report, 0, 15) as $row) {
            $lines[] = $row['fisherman']->name . ': مانده ' . number_format($row['balance']) . ' ریال';
            $totalBalance += $row['balance'];
        }
        $lines[] = 'جمع مانده: ' . number_format($totalBalance) . ' ریال';
        $msg = implode("\n", $lines);

        $sent = 0;
        foreach (\App\Models\Personnel::whereIn('id', $personnelIds)->get() as $p) {
            NotificationService::send($channels, $msg, NotificationService::recipientFromPersonnel($p));
            $sent++;
        }
        return $sent;
    }
}
