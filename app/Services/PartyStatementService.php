<?php

namespace App\Services;

use App\Models\Driver;
use App\Models\DriverPayment;
use App\Models\Fisherman;
use App\Models\FishermanPayment;
use App\Models\PartyAdjustment;
use App\Models\PricePeriod;
use App\Models\WeighbridgeRecord;

/**
 * 📊 صورتحساب یکپارچه صیاد و راننده —
 *
 *  • ارزش هر بار: بهای ثبت‌شده باسکول ← نرخ بازه‌ای شخصی ← نرخ بازه‌ای گروهی ← نرخ پیش‌فرض شخص
 *  • دستمزد کماطی صیاد (اختیاری): نرخ هر کیلو × جمع تناژ
 *  • پاداش/کسور دستی
 *  • تسویه FIFO: واریزی‌ها به‌ترتیب تاریخ روی بارها «خرج» می‌شوند —
 *    هر بار: settled (تسویه‌شده) + remaining (مانده) → بار کاملاً تسویه = صفر
 *  • آرشیو سال/ماه: بارهای هر سال به تفکیک ماه
 */
class PartyStatementService
{
    /**
     * صورتحساب کامل یک طرف
     * @param string $type fisherman | driver
     */
    public static function statement(string $type, int $partyId, ?int $jYear = null): array
    {
        $party = $type === 'fisherman' ? Fisherman::findOrFail($partyId) : Driver::findOrFail($partyId);

        /* ── بارها ── */
        $loadsQ = WeighbridgeRecord::query()->orderBy('date')->orderBy('id');
        if ($type === 'fisherman') {
            $loadsQ->where('fisherman_id', $partyId)->where('direction', 'in');
        } else {
            $loadsQ->where('driver_id', $partyId);
        }
        if ($jYear) $loadsQ->where('jdate', 'like', $jYear . '/%');
        $loads = $loadsQ->get();

        $defaultRate = $type === 'fisherman'
            ? (float) ($party->default_price_per_kg ?? 0)
            : (float) ($party->default_freight_per_kg ?? 0);

        $rows = [];
        $totalWeight = 0.0;
        $totalValue = 0.0;
        foreach ($loads as $l) {
            $weight = (float) $l->net_weight;
            [$value, $rateUsed, $rateSource] = self::loadValue($type, $partyId, $l, $defaultRate);
            $totalWeight += $weight;
            $totalValue += $value;
            $rows[] = [
                'record' => $l, 'value' => $value,
                'rate_used' => $rateUsed, 'rate_source' => $rateSource,
                'settled' => 0.0, 'remaining' => $value,     // در تسویه FIFO پر می‌شود
            ];
        }

        /* ── کماطی (فقط صیاد و فقط اگر فعال باشد) ── */
        $komati = 0.0;
        if ($type === 'fisherman' && $party->komati_enabled && (float) $party->komati_per_kg > 0) {
            $komati = round($totalWeight * (float) $party->komati_per_kg);
        }

        /* ── پاداش/کسور ── */
        $adjQ = PartyAdjustment::where('party_type', $type)->where('party_id', $partyId)->orderBy('jdate');
        if ($jYear) $adjQ->where('jdate', 'like', $jYear . '/%');
        $adjustments = $adjQ->get();
        $bonuses = (float) $adjustments->where('kind', 'bonus')->sum('amount');
        $deductions = (float) $adjustments->where('kind', 'deduction')->sum('amount');

        /* ── واریزی‌ها ── */
        if ($type === 'fisherman') {
            $payQ = FishermanPayment::where('fisherman_id', $partyId)->where('is_duplicate', false);
        } else {
            $payQ = DriverPayment::where('driver_id', $partyId);
        }
        if ($jYear) $payQ->where('jdate', 'like', $jYear . '/%');
        $payments = $payQ->orderBy('date')->orderBy('id')->get();
        $totalPaid = (float) $payments->sum('amount');

        /* ── تسویه FIFO: واریزی‌ها روی بارها (به ترتیب تاریخ) ── */
        $pool = $totalPaid;
        foreach ($rows as &$row) {
            if ($pool <= 0) break;
            $take = min($pool, $row['remaining']);
            $row['settled'] += $take;
            $row['remaining'] -= $take;
            $pool -= $take;
        }
        unset($row);
        // باقیمانده واریزی روی کماطی و پاداش هم اعمال می‌شود (اطلاعاتی)

        $grandTotal = $totalValue + $komati + $bonuses - $deductions;   // کل بستانکاری طرف
        $balance = $grandTotal - $totalPaid;                            // مثبت = طلب طرف | منفی = بدهکار

        /* ── آرشیو سال/ماه ── */
        $monthly = [];
        foreach ($rows as $row) {
            $j = (string) $row['record']->jdate;
            if (preg_match('#^(\d{4})/(\d{2})#', $j, $m)) {
                $key = $m[1] . '/' . $m[2];
                $monthly[$key]['loads'] = ($monthly[$key]['loads'] ?? 0) + 1;
                $monthly[$key]['weight'] = ($monthly[$key]['weight'] ?? 0) + (float) $row['record']->net_weight;
                $monthly[$key]['value'] = ($monthly[$key]['value'] ?? 0) + $row['value'];
            }
        }
        foreach ($payments as $p) {
            if (preg_match('#^(\d{4})/(\d{2})#', (string) $p->jdate, $m)) {
                $key = $m[1] . '/' . $m[2];
                $monthly[$key]['paid'] = ($monthly[$key]['paid'] ?? 0) + (float) $p->amount;
            }
        }
        krsort($monthly);

        return [
            'party'        => $party,
            'type'         => $type,
            'loads'        => $rows,
            'payments'     => $payments,
            'adjustments'  => $adjustments,
            'total_weight' => $totalWeight,
            'total_value'  => $totalValue,
            'komati'       => $komati,
            'bonuses'      => $bonuses,
            'deductions'   => $deductions,
            'grand_total'  => $grandTotal,
            'total_paid'   => $totalPaid,
            'balance'      => $balance,
            'monthly'      => $monthly,
            'default_rate' => $defaultRate,
        ];
    }

    /** ارزش یک بار + نرخ استفاده‌شده + منبع نرخ */
    private static function loadValue(string $type, int $partyId, WeighbridgeRecord $l, float $defaultRate): array
    {
        // ۱) بهای ثبت‌شده در باسکول مقدم است
        if ($type === 'fisherman') {
            if ((float) $l->payable > 0) return [(float) $l->payable, null, 'باسکول (قابل پرداخت)'];
            if ((float) $l->goods_price > 0) return [(float) $l->goods_price, null, 'باسکول (بهای کالا)'];
        } else {
            if ((float) $l->freight > 0) return [(float) $l->freight, null, 'باسکول (کرایه)'];
        }

        // ۲) نرخ بازه‌ای (شخصی ← گروهی)
        $weight = (float) $l->net_weight;
        $periodRate = PricePeriod::resolve($type, $partyId, (string) $l->jdate);
        if ($periodRate !== null) {
            return [round($weight * $periodRate), $periodRate, 'نرخ بازه‌ای'];
        }

        // ۳) نرخ پیش‌فرض شخص
        return [round($weight * $defaultRate), $defaultRate, 'نرخ پیش‌فرض'];
    }
}
