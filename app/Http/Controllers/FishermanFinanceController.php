<?php

namespace App\Http\Controllers;

use App\Models\Fisherman;
use App\Models\FishermanPayment;
use App\Models\IncomingSms;
use App\Models\SmsMonitorSource;
use App\Models\WeighbridgeRecord;
use App\Services\BankSmsParser;
use Illuminate\Http\Request;
use Morilog\Jalali\Jalalian;

/**
 * مالی صیادان: واریزی‌ها + مانیتور پیامک بانکی + آمار مقایسه‌ای تناژ
 */
class FishermanFinanceController extends Controller
{
    /* ================= واریزی‌های صیادان ================= */

    public function payments(Request $r)
    {
        $q = FishermanPayment::with(['fisherman', 'sms']);
        if ($r->filled('fisherman_id')) $q->where('fisherman_id', $r->fisherman_id);
        if ($r->filled('source')) $q->where('source', $r->source);

        return view('fisherfinance.payments', [
            'payments' => $q->orderByDesc('date')->orderByDesc('id')->paginate((int) \App\Services\Branding::get('pagination_per_page'))->withQueryString(),
            'fishermen' => Fisherman::orderBy('name')->get(),
            'stats' => [
                'total' => FishermanPayment::sum('amount'),
                'month' => FishermanPayment::where('date', '>=', now()->startOfMonth())->sum('amount'),
                'auto' => FishermanPayment::where('source', 'sms_auto')->count(),
                'pending_sms' => IncomingSms::whereIn('status', ['parsed', 'matched', 'pending_review'])->count(),
            ],
        ]);
    }

    public function storePayment(Request $r)
    {
        $r->validate([
            'fisherman_id' => 'required|exists:fishermen,id',
            'amount' => 'required|numeric|min:1000',
            'jdate' => 'required',
        ]);
        $j = BankSmsParser::normalize(trim($r->jdate));
        if (!preg_match('#^(\d{4})/(\d{1,2})/(\d{1,2})$#', $j, $m)) {
            return back()->withErrors(['jdate' => 'تاریخ شمسی نامعتبر است.']);
        }
        FishermanPayment::create([
            'fisherman_id' => $r->fisherman_id,
            'amount' => (float)$r->amount,
            'date' => (new Jalalian((int)$m[1], (int)$m[2], (int)$m[3]))->toCarbon()->toDateString(),
            'jdate' => $j,
            'bank_name' => $r->bank_name,
            'reference_no' => $r->reference_no,
            'source' => 'manual',
            'notes' => $r->notes,
            'registered_by' => auth()->id(),
        ]);
        return back()->with('ok', 'واریزی صیاد ثبت شد.');
    }

    public function destroyPayment(FishermanPayment $payment)
    {
        $payment->delete();
        return back()->with('ok', 'واریزی حذف شد.');
    }

    /* ================= مانیتور پیامک بانکی ================= */

    public function smsMonitor()
    {
        return view('fisherfinance.sms-monitor', [
            'sources' => SmsMonitorSource::withCount('messages')->get(),
            'messages' => IncomingSms::with(['source', 'matchedFisherman'])->orderByDesc('id')->limit(60)->get(),
            'fishermen' => Fisherman::orderBy('name')->get(),
        ]);
    }

    public function storeSource(Request $r)
    {
        $r->validate(['owner_name' => 'required|string|max:100', 'phone' => 'required|string|max:15']);
        $src = SmsMonitorSource::create([
            'owner_name' => $r->owner_name, 'phone' => $r->phone,
            'api_token' => SmsMonitorSource::newToken(),
            'active' => true,
            'auto_match' => $r->boolean('auto_match', true),
            'auto_register' => $r->boolean('auto_register', false),
            'notes' => $r->notes,
        ]);
        return back()->with('ok', 'خط «' . $src->owner_name . '» ثبت شد. آدرس وب‌هوک اختصاصی در جدول نمایش داده می‌شود.');
    }

    public function updateSource(Request $r, SmsMonitorSource $source)
    {
        $source->update([
            'active' => $r->boolean('active'),
            'auto_match' => $r->boolean('auto_match'),
            'auto_register' => $r->boolean('auto_register'),
        ]);
        return back()->with('ok', 'تنظیمات خط «' . $source->owner_name . '» به‌روزرسانی شد.');
    }

    public function destroySource(SmsMonitorSource $source)
    {
        $source->delete();
        return back()->with('ok', 'خط مانیتور حذف شد.');
    }

    /** چسباندن دستی متن پیامک بانکی برای پردازش */
    public function pasteSms(Request $r)
    {
        $r->validate(['body' => 'required|string|max:1000']);
        $sms = IncomingSms::create([
            'source_id' => $r->source_id ?: null,
            'sender' => 'paste',
            'body' => $r->body,
            'received_at' => now(),
        ]);
        $sms = BankSmsParser::process($sms);
        $msg = 'پیامک پردازش شد — وضعیت: ' . IncomingSms::statusLabel($sms->status);
        if ($sms->parsed_amount) $msg .= ' | مبلغ: ' . number_format((float)$sms->parsed_amount) . ' ریال';
        if ($sms->matchedFisherman) $msg .= ' | صیاد: ' . $sms->matchedFisherman->name;
        return back()->with('ok', $msg);
    }

    /** تایید دستی پیامک تطبیق‌یافته → ثبت واریزی */
    public function confirmSms(Request $r, IncomingSms $sms)
    {
        $r->validate(['fisherman_id' => 'required|exists:fishermen,id']);
        $fisherman = Fisherman::findOrFail($r->fisherman_id);
        if (!$sms->parsed_amount) return back()->with('err', 'این پیامک مبلغ قابل ثبت ندارد.');
        BankSmsParser::register($sms, $fisherman);
        return back()->with('ok', 'واریزی ' . number_format((float)$sms->parsed_amount) . ' ریال برای «' . $fisherman->name . '» ثبت شد.');
    }

    public function ignoreSms(IncomingSms $sms)
    {
        $sms->update(['status' => 'ignored']);
        return back()->with('ok', 'پیامک نادیده گرفته شد.');
    }

    /** وب‌هوک دریافت خودکار پیامک از اپ گوشی (SMS Forwarder / Tasker) */
    public function webhook(Request $r, string $token)
    {
        $source = SmsMonitorSource::where('api_token', $token)->first();
        if (!$source) return response()->json(['error' => 'invalid token'], 403);
        if (!$source->active) return response()->json(['status' => 'inactive', 'message' => 'این خط غیرفعال است'], 200);

        $body = (string)($r->input('message') ?? $r->input('body') ?? $r->input('text') ?? '');
        if ($body === '') return response()->json(['error' => 'empty body'], 422);

        $sms = IncomingSms::create([
            'source_id' => $source->id,
            'sender' => substr((string)($r->input('from') ?? $r->input('sender') ?? ''), 0, 50),
            'body' => mb_substr($body, 0, 900),
            'received_at' => now(),
        ]);
        $sms = BankSmsParser::process($sms);

        return response()->json([
            'status' => $sms->status,
            'amount' => $sms->parsed_amount,
            'fisherman' => $sms->matchedFisherman?->name,
        ]);
    }

    /* ================= آمار مقایسه‌ای تناژ باسکول ================= */

    public function compare(Request $r)
    {
        $fishermanId = $r->input('fisherman_id');

        // تناژ ماهانه به تفکیک سال شمسی (از jdate رکوردهای باسکول)
        $records = WeighbridgeRecord::where('direction', 'in')
            ->when($fishermanId, fn($q) => $q->where('fisherman_id', $fishermanId))
            ->get(['jdate', 'net_weight', 'fisherman_id']);

        $byYear = [];      // سال => جمع تناژ
        $byYearMonth = []; // سال => [ماه => تناژ]
        foreach ($records as $rec) {
            if (!preg_match('#^(\d{4})/(\d{2})#', $rec->jdate, $m)) continue;
            $y = (int)$m[1]; $mo = (int)$m[2];
            $byYear[$y] = ($byYear[$y] ?? 0) + (float)$rec->net_weight;
            $byYearMonth[$y][$mo] = ($byYearMonth[$y][$mo] ?? 0) + (float)$rec->net_weight;
        }
        ksort($byYear);
        foreach ($byYearMonth as &$months) ksort($months);
        unset($months);

        // رشد سال به سال
        $growth = [];
        $years = array_keys($byYear);
        foreach ($years as $i => $y) {
            $prev = $years[$i - 1] ?? null;
            $growth[$y] = ($prev !== null && $byYear[$prev] > 0)
                ? round((($byYear[$y] - $byYear[$prev]) / $byYear[$prev]) * 100, 1)
                : null;
        }

        // جدول عملکرد همه صیادان به تفکیک سال (برای مقایسه کلی)
        $perFisherman = WeighbridgeRecord::where('direction', 'in')
            ->whereNotNull('fisherman_id')
            ->get(['jdate', 'net_weight', 'fisherman_id'])
            ->groupBy('fisherman_id')
            ->map(function ($rows) {
                $out = [];
                foreach ($rows as $rec) {
                    if (preg_match('#^(\d{4})/#', $rec->jdate, $m)) {
                        $out[(int)$m[1]] = ($out[(int)$m[1]] ?? 0) + (float)$rec->net_weight;
                    }
                }
                return $out;
            });

        return view('fisherfinance.compare', [
            'fishermen' => Fisherman::orderBy('name')->get(),
            'selected' => $fishermanId ? Fisherman::find($fishermanId) : null,
            'byYear' => $byYear,
            'byYearMonth' => $byYearMonth,
            'growth' => $growth,
            'perFisherman' => $perFisherman,
            'allYears' => $years,
        ]);
    }
}
