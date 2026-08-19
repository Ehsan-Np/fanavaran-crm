<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\MoadianDispatch;
use App\Models\MoadianInvoiceItem;
use App\Services\AuditLogger;
use App\Services\Moadian\MoadianDispatcher;
use App\Services\Moadian\MoadianService;
use Illuminate\Http\Request;
use Morilog\Jalali\Jalalian;

/**
 * فاکتور فروش (معمولی + رسمی) —
 * صدور، ویرایش، چاپ با لوگو، لینک عمومی و ارسال تکی/گروهی به سامانه مودیان
 * با شناسه ارسال پایدار (ضد ثبت تکراری) و اصلاحیه/ابطال خودکار.
 */
class InvoiceController extends Controller
{
    /* ================= فهرست ================= */

    public function index(Request $r)
    {
        // (v5.13) چنددفتری: فقط اسناد دفتر فعال
        $q = Invoice::with(['customer', 'items', 'dispatch'])->latest();

        if ($r->filled('kind'))   $q->where('kind', $r->kind);
        if ($r->filled('status')) $q->where('status', $r->status);
        if ($r->filled('search')) {
            $s = trim($r->search);
            $q->where(fn ($w) => $w->where('invoice_no', 'like', "%$s%")->orWhere('buyer_name', 'like', "%$s%"));
        }
        if ($r->filled('moadian')) {
            // فیلتر بر اساس وضعیت مودیان: none / sent / modified / cancelled
            if ($r->moadian === 'none') {
                $q->where('kind', 'official')->whereDoesntHave('dispatch', fn ($w) => $w->where('status', '!=', 'none'));
            } else {
                $q->whereHas('dispatch', fn ($w) => $w->where('status', $r->moadian));
            }
        }

        $jm = Jalalian::now()->format('Y/m') . '%';
        $stats = [
            'total'     => Invoice::count(),
            'month_sum' => (float) Invoice::where('status', '!=', 'void')->where('jdate', 'like', $jm)->sum('grand_total'),
            'official'  => Invoice::where('kind', 'official')->count(),
            'pending_moadian' => Invoice::where('kind', 'official')->where('status', '!=', 'void')
                ->where(fn ($w) => $w->whereDoesntHave('dispatch')
                    ->orWhereHas('dispatch', fn ($d) => $d->whereIn('status', ['none', 'modified'])))
                ->count(),
        ];

        return view('invoices.index', [
            'invoices'  => $q->paginate(25)->withQueryString(),
            'stats'     => $stats,
            'customers' => Customer::where('active', 1)->orderBy('name')->get(),
            'units'     => MoadianInvoiceItem::UNITS,
            'settings'  => MoadianService::settings(),
            'nextNormal'   => Invoice::nextNumber('normal'),
            'nextOfficial' => Invoice::nextNumber('official'),
        ]);
    }

    /* ================= صدور ================= */

    public function store(Request $r)
    {
        $data = $this->validateInvoice($r);

        $inv = Invoice::create([
            'company_id' => \App\Models\Company::currentId(),
            'kind'       => $data['kind'],
            'invoice_no' => Invoice::nextNumber($data['kind']),
            'date'       => now(),
            'jdate'      => Jalalian::now()->format('Y/m/d'),
            'customer_id' => $data['customer_id'] ?? null,
            'buyer_name' => $data['buyer_name'] ?? null,
            'tob'        => $data['tob'] ?? null,
            'bid'        => $data['bid'] ?? null,
            'tinb'       => $data['tinb'] ?? null,
            'bpc'        => $data['bpc'] ?? null,
            'buyer_phone' => $data['buyer_phone'] ?? null,
            'buyer_address' => $data['buyer_address'] ?? null,
            'setm'       => (int) $data['setm'],
            'shipping_cost' => (float) ($data['shipping_cost'] ?? 0),
            'prepaid'    => (float) ($data['prepaid'] ?? 0),
            'terms'      => $data['terms'] ?? null,
            'public_token' => Invoice::newToken(),
            'created_by' => optional(auth()->user())->personnel_id,
        ]);

        $this->saveItems($inv, $r->input('items', []));
        AuditLogger::created($inv);

        return redirect()->route('invoices.show', $inv)
            ->with('ok', "فاکتور {$inv->kindLabel()} با شماره {$inv->invoice_no} صادر شد.");
    }

    /* ================= مشاهده ================= */

    public function show(Invoice $invoice)
    {
        $invoice->load(['items', 'customer', 'creator', 'dispatch.moadian']);
        return view('invoices.show', [
            'inv'      => $invoice,
            'units'    => MoadianInvoiceItem::UNITS,
            'settings' => MoadianService::settings(),
        ]);
    }

    /* ================= ویرایش ================= */

    public function update(Request $r, Invoice $invoice)
    {
        abort_if($invoice->status === 'void', 422, 'فاکتور باطل‌شده قابل ویرایش نیست.');

        $original = $invoice->getOriginal();
        $data = $this->validateInvoice($r);

        $invoice->update([
            'kind'       => $data['kind'],
            'customer_id' => $data['customer_id'] ?? null,
            'buyer_name' => $data['buyer_name'] ?? null,
            'tob'        => $data['tob'] ?? null,
            'bid'        => $data['bid'] ?? null,
            'tinb'       => $data['tinb'] ?? null,
            'bpc'        => $data['bpc'] ?? null,
            'buyer_phone' => $data['buyer_phone'] ?? null,
            'buyer_address' => $data['buyer_address'] ?? null,
            'setm'       => (int) $data['setm'],
            'shipping_cost' => (float) ($data['shipping_cost'] ?? 0),
            'prepaid'    => (float) ($data['prepaid'] ?? 0),
            'terms'      => $data['terms'] ?? null,
        ]);

        $invoice->items()->delete();
        $this->saveItems($invoice, $r->input('items', []));
        AuditLogger::updated($invoice, $original);

        // ⚠ کلیدی: شناسه ارسال «تغییر نمی‌کند» — فقط وضعیت به «نیازمند اصلاحیه» می‌رود
        MoadianDispatcher::refreshStatus($invoice);

        $d = $invoice->dispatch()->first();
        $extra = ($d && $d->status === 'modified')
            ? ' ⚠ این فاکتور قبلاً به سامانه مودیان رفته — با ارسال بعدی، «صورتحساب اصلاحی» با همان شناسه اختصاصی صادر می‌شود.'
            : '';
        return back()->with('ok', 'فاکتور ویرایش شد.' . $extra);
    }

    /** تغییر وضعیت پرداخت / ابطال داخلی */
    public function setStatus(Request $r, Invoice $invoice)
    {
        $status = $r->validate(['status' => 'required|in:issued,paid,void'])['status'];
        $original = $invoice->getOriginal();
        $invoice->update(['status' => $status]);
        AuditLogger::updated($invoice, $original);

        // اگر باطل شد و قبلاً به مودیان رفته → پیشنهاد ابطال در سازمان
        $d = $invoice->dispatch()->first();
        if ($status === 'void' && $d && $d->status === 'sent') {
            return back()->with('ok', 'فاکتور باطل شد. ⚠ این فاکتور در سامانه مودیان ثبت است — برای ابطال قانونی در سازمان، دکمه «ابطال در مودیان» را بزنید.');
        }
        return back()->with('ok', 'وضعیت فاکتور به «' . $invoice->statusLabel() . '» تغییر کرد.');
    }

    public function destroy(Invoice $invoice)
    {
        $d = $invoice->dispatch()->first();
        abort_if($d && $d->status !== 'none', 422,
            'این فاکتور به سامانه مودیان ارسال شده و حذف فیزیکی آن ممنوع است — ابتدا در سازمان ابطال کنید، سپس فقط وضعیت «باطل» بدهید.');
        AuditLogger::deleted($invoice);
        $invoice->delete();
        return redirect()->route('invoices.index')->with('ok', 'فاکتور حذف شد.');
    }

    /* ================= ارسال به مودیان (تکی) ================= */

    public function sendToMoadian(Invoice $invoice)
    {
        $res = MoadianDispatcher::send($invoice);
        return back()->with($res['ok'] ? 'ok' : 'err', $res['message']);
    }

    /** ابطال در سازمان */
    public function cancelInMoadian(Invoice $invoice)
    {
        $res = MoadianDispatcher::cancel($invoice);
        if ($res['ok'] && $invoice->status !== 'void') {
            $invoice->update(['status' => 'void']);
        }
        return back()->with($res['ok'] ? 'ok' : 'err', $res['message']);
    }

    /* ================= ارسال گروهی ================= */

    public function bulkSendToMoadian(Request $r)
    {
        $ids = $r->validate(['ids' => 'required|array|min:1', 'ids.*' => 'integer'])['ids'];
        $invoices = Invoice::with('items', 'dispatch')->whereIn('id', $ids)
            ->where('kind', 'official')->where('status', '!=', 'void')->get();

        if ($invoices->isEmpty()) {
            return back()->with('err', 'هیچ فاکتور رسمیِ قابل ارسالی در انتخاب شما نبود (فاکتور معمولی/باطل ارسال نمی‌شود).');
        }

        $out = MoadianDispatcher::sendBulk($invoices);
        return back()->with('moadian_bulk', $out)
            ->with('ok', "ارسال گروهی: {$out['sent']} اصلی + {$out['corrective']} اصلاحیه ارسال شد | {$out['skipped']} بدون تغییر (رد شد) | {$out['failed']} خطا.");
    }

    /* ================= چاپ + نمای عمومی ================= */

    public function printView(Invoice $invoice)
    {
        $invoice->load(['items', 'customer', 'dispatch.moadian']);
        $invoice->ensureToken(); // بارکد یونیک — فاکتورهای قدیمی بدون توکن هم توکن انحصاری می‌گیرند
        return view('invoices.print', ['inv' => $invoice, 'settings' => MoadianService::settings(), 'public' => false, 'qrDataUri' => $this->qrDataUri($invoice)]);
    }

    public function publicView(string $token)
    {
        $invoice = Invoice::withoutGlobalScope('company')->with(['items', 'dispatch.moadian'])->where('public_token', $token)->firstOrFail();
        return view('invoices.print', ['inv' => $invoice, 'settings' => MoadianService::settings(), 'public' => true, 'qrDataUri' => $this->qrDataUri($invoice)]);
    }

    /** بارکد QR انحصاری فاکتور: لینک عمومی /f/{token} — هر فاکتور توکن ۴۸ کاراکتری یکتا دارد */
    private function qrDataUri(Invoice $invoice): string
    {
        $options = new \chillerlan\QRCode\QROptions(['outputBase64' => true, 'scale' => 4, 'quietzoneSize' => 1]);
        return (new \chillerlan\QRCode\QRCode($options))->render(route('invoices.public', $invoice->ensureToken()));
    }

    /* ================= کمکی ================= */

    private function validateInvoice(Request $r): array
    {
        $data = $r->validate([
            'kind'        => 'required|in:normal,official',
            'setm'        => 'required|in:1,2,3',
            'customer_id' => 'nullable|exists:customers,id',
            'buyer_name'  => 'nullable|string|max:200',
            'tob'         => 'nullable|in:1,2,3,4',
            'bid'         => 'nullable|string|max:20',
            'tinb'        => 'nullable|string|max:20',
            'bpc'         => 'nullable|string|max:15',
            'buyer_phone' => 'nullable|string|max:20',
            'buyer_address' => 'nullable|string|max:500',
            'shipping_cost' => 'nullable|numeric|min:0',
            'prepaid'     => 'nullable|numeric|min:0',
            'terms'       => 'nullable|string|max:3000',
            'items'       => 'required|array|min:1',
            'items.*.title' => 'required|string|max:250',
            'items.*.sstid' => 'nullable|digits:13',
            'items.*.mu'    => 'required|string|max:8',
            'items.*.qty'   => 'required|numeric|min:0.0001',
            'items.*.fee'   => 'required|numeric|min:0',
            'items.*.dis'   => 'nullable|numeric|min:0',
            'items.*.vra'   => 'nullable|numeric|min:0|max:100',
        ], [
            'items.required' => 'حداقل یک ردیف کالا/خدمت الزامی است.',
            'items.*.sstid.digits' => 'شناسه کالا/خدمت باید ۱۳ رقم باشد.',
        ], ['buyer_name' => 'نام خریدار', 'items.*.title' => 'شرح کالا']);

        // فاکتور رسمی: شناسه ۱۳ رقمی همه ردیف‌ها الزامی
        if ($data['kind'] === 'official') {
            foreach ($data['items'] as $i => $it) {
                if (empty($it['sstid'])) {
                    abort(422, 'فاکتور رسمی: شناسه کالا/خدمت ۱۳ رقمی برای ردیف ' . ($i + 1) . ' الزامی است (stuffid.tax.gov.ir).');
                }
            }
        }
        return $data;
    }

    private function saveItems(Invoice $inv, array $items): void
    {
        $defVat = (float) MoadianService::settings()['default_vat'];
        foreach ($items as $row) {
            if (empty($row['title'])) continue;
            $item = new InvoiceItem([
                'invoice_id' => $inv->id,
                'sstid' => isset($row['sstid']) ? preg_replace('/\D/', '', $row['sstid']) : null,
                'title' => $row['title'],
                'mu'    => $row['mu'] ?? '164',
                'qty'   => (float) ($row['qty'] ?? 1),
                'fee'   => (float) ($row['fee'] ?? 0),
                'dis'   => (float) ($row['dis'] ?? 0),
                'vra'   => $inv->kind === 'official'
                    ? (float) ($row['vra'] ?? $defVat)
                    : (float) ($row['vra'] ?? 0),
            ]);
            $item->computeAmounts();
            $item->save();
        }
        $inv->recalcTotals();

        if ($inv->customer_id && !$inv->buyer_name) {
            $c = $inv->customer;
            $inv->update([
                'buyer_name' => $c->company_name ?: $c->name,
                'tob'  => $inv->tob ?: ($c->company_name ? 2 : 1),
                'bid'  => $inv->bid ?: $c->national_id,
                'tinb' => $inv->tinb ?: $c->economic_code,
                'buyer_phone' => $inv->buyer_phone ?: ($c->mobile ?: $c->phone),
                'buyer_address' => $inv->buyer_address ?: $c->address,
            ]);
        }
    }
}
