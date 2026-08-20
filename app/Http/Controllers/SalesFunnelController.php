<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Invoice;
use App\Models\Lead;
use App\Models\LeadActivity;
use App\Models\Personnel;
use App\Models\Proforma;
use App\Models\ProformaItem;
use Illuminate\Http\Request;
use Morilog\Jalali\Jalalian;

/**
 * 🎯 قیف فروش — سرنخ → پیگیری → پیش‌فاکتور → تبدیل یک‌کلیکی به فاکتور
 * + یادآور پیگیری + نمای کانبان قیف + تبدیل سرنخ برنده به مشتری
 */
class SalesFunnelController extends Controller
{
    /* ================= سرنخ‌ها ================= */

    public function index(Request $r)
    {
        $q = Lead::with(['assignee', 'customer']);
        if ($r->filled('status')) $q->where('status', $r->status);
        if ($r->filled('search')) {
            $s = $r->search;
            $q->where(fn ($w) => $w->where('name', 'like', "%$s%")->orWhere('phone', 'like', "%$s%")->orWhere('city', 'like', "%$s%"));
        }

        $all = Lead::all();
        return view('sales.index', [
            'leads' => $q->orderByRaw("CASE WHEN status IN ('won','lost') THEN 1 ELSE 0 END")->orderBy('next_followup_jdate')->paginate(25)->withQueryString(),
            'due' => Lead::dueFollowups(),
            'funnel' => collect(Lead::STATUSES)->map(fn ($label, $st) => [
                'label' => $label, 'count' => $all->where('status', $st)->count(),
                'value' => (float) $all->where('status', $st)->sum('expected_value'),
            ]),
            'personnel' => Personnel::where('status', 'active')->orderByRaw('CAST(code AS INTEGER) ASC')->get(['id', 'first_name', 'last_name', 'code']),
            'winRate' => ($won = $all->where('status', 'won')->count()) + ($lost = $all->where('status', 'lost')->count()) > 0
                ? round($won / ($won + $lost) * 100) : null,
        ]);
    }

    public function store(Request $r)
    {
        $data = $r->validate([
            'name' => 'required|string|max:200', 'phone' => 'nullable|string|max:20',
            'city' => 'nullable|string|max:100', 'source' => 'nullable|string|max:50',
            'product_interest' => 'nullable|string|max:200', 'expected_value' => 'nullable|numeric|min:0',
            'next_followup_jdate' => 'nullable|string|max:12', 'assigned_to' => 'nullable|exists:personnel,id',
            'notes' => 'nullable|string',
        ], [], ['name' => 'نام سرنخ']);
        $data['next_followup_jdate'] = \App\Services\PersianFileConverter::toJdate($data['next_followup_jdate'] ?? '');
        $lead = Lead::create($data + ['status' => 'new', 'expected_value' => (float) ($data['expected_value'] ?? 0)]);
        return redirect()->route('sales.show', $lead)->with('ok', 'سرنخ ثبت شد — اولین تماس را برنامه‌ریزی کنید.');
    }

    public function show(Lead $lead)
    {
        $lead->load(['activities.author', 'assignee', 'customer', 'proformas']);
        return view('sales.show', [
            'lead' => $lead,
            'personnel' => Personnel::where('status', 'active')->orderByRaw('CAST(code AS INTEGER) ASC')->get(['id', 'first_name', 'last_name', 'code']),
        ]);
    }

    public function update(Request $r, Lead $lead)
    {
        $data = $r->validate([
            'name' => 'required|string|max:200', 'phone' => 'nullable|string|max:20',
            'city' => 'nullable|string|max:100', 'source' => 'nullable|string|max:50',
            'product_interest' => 'nullable|string|max:200', 'expected_value' => 'nullable|numeric|min:0',
            'next_followup_jdate' => 'nullable|string|max:12', 'assigned_to' => 'nullable|exists:personnel,id',
            'status' => 'required|in:new,contacted,negotiation,proforma,won,lost',
            'lost_reason' => 'nullable|string|max:300', 'notes' => 'nullable|string',
        ]);
        $data['next_followup_jdate'] = \App\Services\PersianFileConverter::toJdate($data['next_followup_jdate'] ?? '');

        // برد: تبدیل خودکار به مشتری (اگر نبود)
        if ($data['status'] === 'won' && !$lead->customer_id) {
            $customer = Customer::firstOrCreate(['name' => $lead->name], ['mobile' => $lead->phone, 'city' => $lead->city, 'notes' => 'تبدیل از سرنخ #' . $lead->id]);
            $data['customer_id'] = $customer->id;
        }

        $lead->update($data + ['expected_value' => (float) ($data['expected_value'] ?? 0)]);
        return back()->with('ok', 'سرنخ بروزرسانی شد' . ($data['status'] === 'won' ? ' 🎉 و به دفتر مشتریان اضافه شد.' : '.'));
    }

    public function destroy(Lead $lead)
    {
        $lead->activities()->delete();
        $lead->delete();
        return redirect()->route('sales.index')->with('ok', 'سرنخ حذف شد.');
    }

    /** ثبت پیگیری (تماس/جلسه/پیام/یادداشت) + تاریخ پیگیری بعدی */
    public function addActivity(Request $r, Lead $lead)
    {
        $data = $r->validate([
            'kind' => 'required|in:call,meeting,message,note',
            'note' => 'required|string|max:2000',
            'next_followup_jdate' => 'nullable|string|max:12',
            'new_status' => 'nullable|in:new,contacted,negotiation,proforma,won,lost',
        ], [], ['note' => 'شرح پیگیری']);

        LeadActivity::create([
            'lead_id' => $lead->id, 'kind' => $data['kind'],
            'jdate' => Jalalian::now()->format('Y/m/d H:i'), 'note' => $data['note'],
            'by_personnel' => auth()->user()?->personnel_id,
        ]);

        $upd = [];
        if ($next = \App\Services\PersianFileConverter::toJdate($data['next_followup_jdate'] ?? '')) $upd['next_followup_jdate'] = $next;
        if (!empty($data['new_status'])) $upd['status'] = $data['new_status'];
        elseif ($lead->status === 'new') $upd['status'] = 'contacted';
        if ($upd) $lead->update($upd);

        return back()->with('ok', 'پیگیری ثبت شد' . ($next ?? false ? " — یادآور بعدی: {$next}" : '') . '.');
    }

    /* ================= پیش‌فاکتور ================= */

    public function proformas(Request $r)
    {
        $q = Proforma::with(['customer', 'lead']);
        if ($r->filled('status')) $q->where('status', $r->status);
        return view('sales.proformas', [
            'proformas' => $q->orderByDesc('id')->paginate(20)->withQueryString(),
            'customers' => Customer::orderBy('name')->get(['id', 'name']),
            'leads' => Lead::whereNotIn('status', ['won', 'lost'])->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function storeProforma(Request $r)
    {
        $data = $r->validate([
            'buyer_name' => 'required|string|max:200',
            'lead_id' => 'nullable|exists:leads,id', 'customer_id' => 'nullable|exists:customers,id',
            'validity_days' => 'nullable|integer|min:1|max:90', 'terms' => 'nullable|string',
            'items' => 'required|array|min:1',
            'items.*.title' => 'required|string|max:300',
            'items.*.qty' => 'required|numeric|min:0.01',
            'items.*.unit' => 'nullable|string|max:30',
            'items.*.fee' => 'required|numeric|min:0',
        ], [], ['buyer_name' => 'خریدار', 'items' => 'اقلام']);

        $pf = Proforma::create([
            'pf_no' => Proforma::nextNo(), 'buyer_name' => $data['buyer_name'],
            'lead_id' => $data['lead_id'] ?? null, 'customer_id' => $data['customer_id'] ?? null,
            'jdate' => Jalalian::now()->format('Y/m/d'),
            'validity_days' => (int) ($data['validity_days'] ?? 7),
            'status' => 'draft', 'public_token' => Proforma::newToken(),
            'terms' => $data['terms'] ?? null,
        ]);
        foreach ($data['items'] as $it) {
            ProformaItem::create([
                'proforma_id' => $pf->id, 'title' => $it['title'], 'qty' => (float) $it['qty'],
                'unit' => $it['unit'] ?? 'kg', 'fee' => (float) $it['fee'],
                'total' => round((float) $it['qty'] * (float) $it['fee']),
            ]);
        }
        $pf->recalc();
        if ($pf->lead_id) Lead::where('id', $pf->lead_id)->update(['status' => 'proforma']);

        return back()->with('ok', "پیش‌فاکتور {$pf->pf_no} به مبلغ " . number_format((float) $pf->fresh()->total) . ' ریال صادر شد.');
    }

    public function setProformaStatus(Request $r, Proforma $proforma)
    {
        $r->validate(['status' => 'required|in:draft,sent,accepted,expired']);
        $proforma->update(['status' => $r->status]);
        return back()->with('ok', 'وضعیت پیش‌فاکتور: ' . Proforma::STATUSES[$r->status]);
    }

    /** تبدیل یک‌کلیکی به فاکتور واقعی */
    public function convertProforma(Proforma $proforma)
    {
        abort_if($proforma->status === 'converted', 422, 'قبلاً تبدیل شده است.');

        $inv = Invoice::create([
            'invoice_no'  => Invoice::nextNumber('normal'),
            'kind'        => 'normal', 'setm' => 2,
            'customer_id' => $proforma->customer_id,
            'buyer_name'  => $proforma->buyer_name,
            'date'        => now()->toDateString(),
            'jdate'       => Jalalian::now()->format('Y/m/d'),
            'status'      => 'active',
            'terms'       => 'تبدیل از پیش‌فاکتور ' . $proforma->pf_no . ($proforma->terms ? "\n" . $proforma->terms : ''),
            'public_token' => Invoice::newToken(),
        ]);
        foreach ($proforma->items as $it) {
            $inv->items()->create([
                'title' => $it->title, 'mu' => '164', 'qty' => (float) $it->qty, 'fee' => (float) $it->fee,
                'prdis' => (float) $it->total, 'dis' => 0, 'adis' => (float) $it->total, 'vra' => 0, 'vam' => 0, 'total' => (float) $it->total,
            ]);
        }
        $inv->recalcTotals();
        $proforma->update(['status' => 'converted', 'invoice_id' => $inv->id]);
        if ($proforma->lead_id) {
            $lead = Lead::find($proforma->lead_id);
            if ($lead) {
                // برد + تبدیل خودکار به مشتری (اگر هنوز نشده)
                $upd = ['status' => 'won'];
                if (!$lead->customer_id) {
                    $customer = Customer::firstOrCreate(['name' => $lead->name],
                        ['mobile' => $lead->phone, 'city' => $lead->city, 'notes' => 'تبدیل از سرنخ #' . $lead->id]);
                    $upd['customer_id'] = $customer->id;
                    $inv->update(['customer_id' => $customer->id]);
                }
                $lead->update($upd);
            }
        }

        return redirect()->route('invoices.show', $inv)->with('ok', "پیش‌فاکتور {$proforma->pf_no} به فاکتور {$inv->invoice_no} تبدیل شد ✓");
    }

    public function destroyProforma(Proforma $proforma)
    {
        $proforma->items()->delete();
        $proforma->delete();
        return back()->with('ok', 'پیش‌فاکتور حذف شد.');
    }

    /** چاپ پیش‌فاکتور A4 */
    public function printProforma(Proforma $proforma)
    {
        $proforma->load('items');
        return view('sales.proforma-print', ['pf' => $proforma, 'today' => Jalalian::now()->format('Y/m/d')]);
    }
}
