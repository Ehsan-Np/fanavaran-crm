<?php

namespace App\Http\Controllers;

use App\Models\Driver;
use App\Models\DriverPayment;
use App\Models\Fisherman;
use App\Models\PartyAdjustment;
use App\Models\PricePeriod;
use App\Services\GlService;
use App\Services\PartyStatementService;
use App\Services\PersianFileConverter;
use Illuminate\Http\Request;
use Morilog\Jalali\Jalalian;

/**
 * 💰 صورتحساب یکپارچه صیاد و راننده —
 * نرخ‌های بازه‌ای (شخصی/گروهی/بی‌نهایت بازه)، کماطی، پاداش/کسور،
 * تسویه FIFO واریزی‌ها روی بارها، آرشیو سال/ماه،
 * چاپ با قیمت و «چاپ بدون قیمت»، واریزی راننده، سند حسابداری.
 */
class PartyFinanceController extends Controller
{
    /* ================= صورتحساب ================= */

    public function statement(Request $r, string $type, int $id)
    {
        abort_unless(in_array($type, ['fisherman', 'driver']), 404);
        $jYear = $r->filled('year') ? (int) $r->year : null;

        return view('partyfinance.statement', [
            'st'      => PartyStatementService::statement($type, $id, $jYear),
            'jYear'   => $jYear,
            'type'    => $type,
            'periods' => PricePeriod::where('scope_type', $type)
                ->where(fn ($q) => $q->whereNull('scope_id')->orWhere('scope_id', $id))
                ->orderByDesc('from_jdate')->get(),
        ]);
    }

    /** چاپ صورتحساب — with_price=0 یعنی «صدور صورتحساب بدون قیمت» */
    public function printStatement(Request $r, string $type, int $id)
    {
        abort_unless(in_array($type, ['fisherman', 'driver']), 404);
        $party = $type === 'fisherman' ? Fisherman::findOrFail($id) : Driver::findOrFail($id);
        return view('partyfinance.print', [
            'st'        => PartyStatementService::statement($type, $id, $r->filled('year') ? (int) $r->year : null),
            'withPrice' => $r->input('with_price', '1') === '1',
            'jYear'     => $r->filled('year') ? (int) $r->year : null,
            'today'     => Jalalian::now()->format('Y/m/d'),
            'qr'        => \App\Services\Qr::dataUri(route('public.party-statement', self::ensurePartyToken($party))),
            'isPublic'  => false,
        ]);
    }

    /** (v5.22) صورتحساب آنلاین صیاد/راننده — با اسکن بارکد اختصاصی، بدون لاگین */
    public function publicStatement(string $token)
    {
        $party = Fisherman::where('public_token', $token)->first();
        $type = 'fisherman';
        if (!$party) { $party = Driver::where('public_token', $token)->firstOrFail(); $type = 'driver'; }
        return view('partyfinance.print', [
            'st'        => PartyStatementService::statement($type, $party->id, null),
            'withPrice' => true,
            'jYear'     => null,
            'today'     => Jalalian::now()->format('Y/m/d'),
            'qr'        => \App\Services\Qr::dataUri(route('public.party-statement', $token)),
            'isPublic'  => true,
        ]);
    }

    /** توکن عمومی صورتحساب طرف حساب — خودترمیم برای رکوردهای قدیمی */
    public static function ensurePartyToken($party): string
    {
        if (!$party->public_token) $party->forceFill(['public_token' => \Illuminate\Support\Str::random(48)])->saveQuietly();
        return $party->public_token;
    }

    /* ================= نرخ‌های بازه‌ای ================= */

    /** فهرست و مدیریت نرخ‌های بازه‌ای (شخصی + گروهی) */
    public function pricePeriods(Request $r)
    {
        $type = $r->input('type', 'fisherman');
        return view('partyfinance.price-periods', [
            'type'      => $type,
            'periods'   => PricePeriod::where('scope_type', $type)->orderByDesc('from_jdate')->paginate(30)->withQueryString(),
            'fishermen' => Fisherman::orderBy('name')->get(['id', 'name', 'code', 'default_price_per_kg']),
            'drivers'   => Driver::orderBy('name')->get(['id', 'name', 'default_freight_per_kg']),
        ]);
    }

    public function storePricePeriod(Request $r)
    {
        $data = $r->validate([
            'scope_type'   => 'required|in:fisherman,driver',
            'scope_all'    => 'nullable|boolean',            // (v5.22) «انتخاب همه» = نرخ گروهی
            'scope_ids'    => 'nullable|array',              // (v5.22) انتخاب چندنفره با چک‌مارک
            'scope_ids.*'  => 'integer',
            'from_jdate'   => 'required|string|max:12',
            'to_jdate'     => 'required|string|max:12',
            'price_per_kg' => 'required|numeric|min:0',
            'note'         => 'nullable|string|max:200',
        ], [], ['from_jdate' => 'از تاریخ', 'to_jdate' => 'تا تاریخ', 'price_per_kg' => 'نرخ هر کیلو']);

        $from = PersianFileConverter::toJdate($data['from_jdate']);
        $to   = PersianFileConverter::toJdate($data['to_jdate']);
        if (!$from || !$to) return back()->with('err', 'تاریخ شمسی نامعتبر است (نمونه درست: 1404/05/01).');
        if ($from > $to) return back()->with('err', '«از تاریخ» باید قبل از «تا تاریخ» باشد.');

        $base = [
            'scope_type'   => $data['scope_type'],
            'from_jdate'   => $from,
            'to_jdate'     => $to,
            'price_per_kg' => $data['price_per_kg'],
            'note'         => $data['note'] ?? null,
        ];

        // (v5.22) «انتخاب همه» = یک نرخ گروهی؛ در غیر این صورت برای هر فرد چک‌مارک‌خورده یک نرخ شخصی
        if ($r->boolean('scope_all') || empty($data['scope_ids'])) {
            PricePeriod::create($base + ['scope_id' => null]);
            return back()->with('ok', "نرخ بازه‌ای گروهی {$from} تا {$to} برای همه " . ($data['scope_type'] === 'fisherman' ? 'صیادان' : 'رانندگان') . ' ثبت شد.');
        }

        $n = 0;
        foreach (array_unique($data['scope_ids']) as $sid) {
            PricePeriod::create($base + ['scope_id' => (int) $sid]);
            $n++;
        }
        return back()->with('ok', "نرخ بازه‌ای {$from} تا {$to} برای {$n} نفرِ انتخاب‌شده ثبت شد.");
    }

    public function updatePricePeriod(Request $r, PricePeriod $period)
    {
        $data = $r->validate([
            'from_jdate'   => 'required|string|max:12',
            'to_jdate'     => 'required|string|max:12',
            'price_per_kg' => 'required|numeric|min:0',
            'note'         => 'nullable|string|max:200',
        ]);
        $from = PersianFileConverter::toJdate($data['from_jdate']);
        $to   = PersianFileConverter::toJdate($data['to_jdate']);
        if (!$from || !$to || $from > $to) return back()->with('err', 'بازه تاریخ نامعتبر است.');
        $period->update(['from_jdate' => $from, 'to_jdate' => $to, 'price_per_kg' => $data['price_per_kg'], 'note' => $data['note'] ?? null]);
        return back()->with('ok', 'نرخ بازه‌ای ویرایش شد.');
    }

    public function destroyPricePeriod(PricePeriod $period)
    {
        $period->delete();
        return back()->with('ok', 'نرخ بازه‌ای حذف شد.');
    }

    /* ================= کماطی و نرخ پیش‌فرض ================= */

    /** تنظیم کماطی صیاد (چک‌باکس فعال/غیرفعال + نرخ) */
    public function saveKomati(Request $r, Fisherman $fisherman)
    {
        $r->validate(['komati_per_kg' => 'nullable|numeric|min:0']);
        $fisherman->update([
            'komati_enabled' => $r->boolean('komati_enabled'),
            'komati_per_kg'  => (float) ($r->komati_per_kg ?: 0),
        ]);
        return back()->with('ok', $fisherman->komati_enabled
            ? "دستمزد کماطی فعال شد — " . number_format((float) $fisherman->komati_per_kg) . " ریال به ازای هر کیلو."
            : 'دستمزد کماطی غیرفعال شد.');
    }

    /** نرخ پیش‌فرض کرایه راننده */
    public function saveDriverRate(Request $r, Driver $driver)
    {
        $r->validate(['default_freight_per_kg' => 'required|numeric|min:0']);
        $driver->update(['default_freight_per_kg' => (float) $r->default_freight_per_kg]);
        return back()->with('ok', 'نرخ پیش‌فرض کرایه «' . $driver->name . '» به‌روزرسانی شد.');
    }

    /* ================= پاداش / کسور ================= */

    public function storeAdjustment(Request $r)
    {
        $data = $r->validate([
            'party_type' => 'required|in:fisherman,driver',
            'party_id'   => 'required|integer',
            'kind'       => 'required|in:bonus,deduction',
            'jdate'      => 'required|string|max:12',
            'amount'     => 'required|numeric|min:1',
            'note'       => 'nullable|string|max:300',
        ], [], ['amount' => 'مبلغ', 'jdate' => 'تاریخ']);

        $j = PersianFileConverter::toJdate($data['jdate']);
        if (!$j) return back()->with('err', 'تاریخ شمسی نامعتبر است.');

        PartyAdjustment::create($data + ['jdate' => $j]);
        return back()->with('ok', ($data['kind'] === 'bonus' ? 'پاداش' : 'کسر') . ' ثبت شد.');
    }

    public function destroyAdjustment(PartyAdjustment $adjustment)
    {
        $adjustment->delete();
        return back()->with('ok', 'ردیف حذف شد.');
    }

    /* ================= واریزی راننده ================= */

    public function storeDriverPayment(Request $r)
    {
        $r->validate([
            'driver_id' => 'required|exists:drivers,id',
            'amount'    => 'required|numeric|min:1000',
            'jdate'     => 'required',
        ], [], ['amount' => 'مبلغ', 'jdate' => 'تاریخ']);

        $j = PersianFileConverter::toJdate($r->jdate);
        if (!$j) return back()->withErrors(['jdate' => 'تاریخ شمسی نامعتبر است.']);
        preg_match('#^(\d{4})/(\d{2})/(\d{2})$#', $j, $m);

        DriverPayment::create([
            'driver_id'     => $r->driver_id,
            'amount'        => (float) $r->amount,
            'date'          => (new Jalalian((int)$m[1], (int)$m[2], (int)$m[3]))->toCarbon()->toDateString(),
            'jdate'         => $j,
            'bank_name'     => $r->bank_name,
            'reference_no'  => $r->reference_no,
            'source'        => 'manual',
            'notes'         => $r->notes,
            'registered_by' => auth()->id(),
        ]);
        return back()->with('ok', 'واریزی راننده ثبت شد و در صورتحساب او لحاظ گردید.');
    }

    public function destroyDriverPayment(DriverPayment $payment)
    {
        $payment->delete();
        return back()->with('ok', 'واریزی حذف شد.');
    }

    /* ================= سند حسابداری صورتحساب ================= */

    /**
     * صدور سند دوبل خلاصه صورتحساب طرف (اختیاری — سال مشخص):
     * بدهکار: هزینه مواد اولیه (صیاد) / هزینه حمل (راننده) به میزان ارزش بار + کماطی + پاداش − کسور
     * بستانکار: بانک به میزان پرداختی + حساب پرداختنی به میزان مانده
     */
    public function postStatementGl(Request $r, string $type, int $id)
    {
        abort_unless(in_array($type, ['fisherman', 'driver']), 404);
        $jYear = $r->filled('year') ? (int) $r->year : (int) Jalalian::now()->getYear();
        $st = PartyStatementService::statement($type, $id, $jYear);

        $total = (int) round($st['grand_total']);
        $paid = (int) round(min($st['total_paid'], $st['grand_total']));
        $payable = max(0, $total - $paid);
        if ($total <= 0) return back()->with('err', 'صورتحسابی برای صدور سند وجود ندارد.');

        $expCode = $type === 'fisherman' ? '5103' : '5104';
        $name = $st['party']->name;
        $label = $type === 'fisherman' ? 'صیاد' : 'راننده';

        GlService::seedAccounts(null);
        $lines = [['account_id' => GlService::acc($expCode), 'debit' => $total, 'credit' => 0, 'description' => "صورتحساب {$label} {$name} سال {$jYear}"]];
        if ($paid > 0) $lines[] = ['account_id' => GlService::acc('1101'), 'debit' => 0, 'credit' => $paid, 'description' => 'پرداخت‌شده از بانک'];
        if ($payable > 0) $lines[] = ['account_id' => GlService::acc('2101'), 'debit' => 0, 'credit' => $payable, 'description' => "مانده پرداختنی به {$label}"];

        try {
            $entry = GlService::post(Jalalian::now()->format('Y/m/d'),
                "صورتحساب {$label} {$name} — سال {$jYear}", $lines,
                "party_statement_{$type}", $id * 10000 + $jYear);
            return back()->with('ok', "سند حسابداری {$entry->no} صادر شد (بدهکار هزینه {$total}، بستانکار بانک {$paid} + پرداختنی {$payable} ریال).");
        } catch (\Throwable $e) {
            return back()->with('err', 'خطا در صدور سند: ' . $e->getMessage());
        }
    }
}
