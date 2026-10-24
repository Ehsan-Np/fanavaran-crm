<?php

namespace App\Http\Controllers;

use App\Models\MoneyRequest;
use App\Models\Personnel;
use App\Services\ApprovalEngine;
use Illuminate\Http\Request;

/**
 * پنل واحد حسابداری — صف واریز درخواست‌های تاییدشده + ثبت رسید و اطلاع‌رسانی
 */
class FinanceController extends Controller
{
    public function queue(Request $r)
    {
        $q = MoneyRequest::with(['personnel.department', 'approvals.approver'])
            ->whereIn('status', ['referred_finance', 'approved']);
        if ($r->filled('type')) $q->where('type', $r->type);

        $paid = MoneyRequest::with(['personnel', 'payer'])->where('status', 'paid')
            ->orderByDesc('paid_at')->limit(30)->get();

        return view('finance.queue', [
            'queue' => $q->orderBy('updated_at')->get(),
            'paid' => $paid,
            'accountants' => Personnel::whereHas('department', fn($w) => $w->where('name', 'like', '%حسابدار%'))
                ->orWhere('status', 'active')->orderByRaw('CAST(code AS INTEGER) ASC')->get(),
            'stats' => [
                'queue_count' => MoneyRequest::whereIn('status', ['referred_finance', 'approved'])->count(),
                'queue_amount' => MoneyRequest::whereIn('status', ['referred_finance', 'approved'])->sum('amount'),
                'paid_month' => MoneyRequest::where('status', 'paid')->where('paid_at', '>=', now()->startOfMonth())->sum('paid_amount'),
            ],
        ]);
    }

    /** ثبت واریز + آپلود رسید + اطلاع‌رسانی چندکاناله به کاربر و مدیران */
    public function pay(Request $r, MoneyRequest $moneyRequest)
    {
        /* 🛡 (v5.52) گارد ضد واریز دوباره/واریز بدون تایید:
         * فقط درخواستِ «ارجاع‌شده به حسابداری» یا «تاییدشده نهایی» قابل واریز است.
         * قبلاً هیچ گاردی نبود → واریز مجدد درخواست پرداخت‌شده (پرداخت دوباره وجه!)
         * یا واریز درخواستی که هنوز زنجیره تایید را نگذرانده، ممکن بود. */
        if (!in_array($moneyRequest->status, ['referred_finance', 'approved'])) {
            $labels = ['paid' => 'قبلاً واریز شده (ضد پرداخت دوباره)', 'rejected' => 'ردشده',
                       'pending' => 'هنوز وارد گردش تایید نشده', 'in_approval' => 'هنوز در گردش تایید است'];
            return back()->with('err', '⛔ این درخواست قابل واریز نیست: ' . ($labels[$moneyRequest->status] ?? $moneyRequest->status)
                . ' — فقط درخواست‌های تاییدشده/ارجاع‌شده به حسابداری واریز می‌شوند.');
        }

        $r->validate([
            'payer_id' => 'required|exists:personnel,id',
            'paid_amount' => 'required|numeric|min:1000',
            'payment_reference' => 'nullable|string|max:60',
            'receipt' => 'nullable|image|max:6144',
            'channels' => 'required|array|min:1',
            'finance_note' => 'nullable|string|max:500',
        ]);

        $data = [
            'paid_amount' => (float)$r->paid_amount,
            'payment_reference' => $r->payment_reference,
            'finance_note' => $r->finance_note,
            'channels' => $r->channels,
        ];
        if ($r->hasFile('receipt')) {
            $data['receipt_path'] = $r->file('receipt')->store('receipts', 'public');
        }

        $payer = Personnel::findOrFail($r->payer_id);
        ApprovalEngine::markPaid($moneyRequest, $payer, $data);

        // ثبت خودکار در «دفتر بدهی پرسنل» — برای کسر خودکار از فیش‌های بعدی
        if (in_array($moneyRequest->type, ['loan', 'advance'])) {
            $installments = max(1, (int) ($moneyRequest->installments ?: 1));
            \App\Models\PersonnelDebt::firstOrCreate(
                ['money_request_id' => $moneyRequest->id],
                [
                    'personnel_id' => $moneyRequest->personnel_id,
                    'kind' => $moneyRequest->type,
                    'principal' => (int) $r->paid_amount,
                    'remaining' => (int) $r->paid_amount,
                    'monthly_installment' => (int) ceil($r->paid_amount / $installments),
                    'received_date' => now()->toDateString(),
                    'received_jdate' => \Morilog\Jalali\Jalalian::now()->format('Y/m/d'),
                    'notes' => 'ثبت خودکار از صف واریز حسابداری' . ($moneyRequest->reason ? ' — ' . $moneyRequest->reason : ''),
                ]
            );
        }

        return back()->with('ok', 'واریز ثبت شد؛ در دفتر بدهی پرسنل درج و به درخواست‌دهنده و مدیران زنجیره از طریق ' . count($r->channels) . ' کانال اطلاع‌رسانی گردید.');
    }
}
