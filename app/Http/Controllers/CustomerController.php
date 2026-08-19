<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Services\ContactExcelService;
use App\Services\NotificationService;
use App\Services\ProcurementExcelService;
use Illuminate\Http\Request;

/**
 * مشتریان — ثبت/ویرایش با ضدتکراری + اکسل + پیام
 */
class CustomerController extends Controller
{
    public function index(Request $r)
    {
        $q = Customer::withCount('shipments');
        if ($r->filled('search')) {
            $s = trim($r->search);
            $q->where(fn ($w) => $w->where('name', 'like', "%$s%")->orWhere('company_name', 'like', "%$s%")
                ->orWhere('mobile', 'like', "%$s%")->orWhere('city', 'like', "%$s%"));
        }
        return view('customers.index', [
            'customers' => $q->orderBy('name')->paginate((int) \App\Services\Branding::get('pagination_per_page'))->withQueryString(),
        ]);
    }

    /**
     * پرونده ۳۶۰ درجه مشتری — فاکتورها + صورتجلسه‌های حمل + گفتگوها + مانده حساب، همه یکجا
     */
    public function show(Customer $customer)
    {
        $invoices = \App\Models\Invoice::withoutGlobalScope('company')
            ->where('customer_id', $customer->id)->orderByDesc('id')->take(60)->get();

        $shipments = \App\Models\ShipmentReport::withoutGlobalScope('company')
            ->where('customer_id', $customer->id)->orderByDesc('id')->take(60)->get();

        $threads = \App\Models\CustomerThread::with('messages')
            ->where('customer_id', $customer->id)->orderByDesc('last_message_at')->take(30)->get();

        // مانده حساب: جمع فاکتورهای غیرباطل − پیش‌پرداخت‌ها
        $activeInv   = $invoices->where('status', '!=', 'void');
        $totalAmount = (float) $activeInv->sum('grand_total');
        $totalPaid   = (float) $activeInv->sum('prepaid');

        return view('customers.show', [
            'customer'    => $customer,
            'invoices'    => $invoices,
            'shipments'   => $shipments,
            'threads'     => $threads,
            'totalAmount' => $totalAmount,
            'totalPaid'   => $totalPaid,
            'balance'     => $totalAmount - $totalPaid,
        ]);
    }

    public function store(Request $r)
    {
        $data = $this->validated($r);
        $dup = $this->findDuplicate($data);
        if ($dup) return back()->withInput()->with('err', "⚠ مشتری تکراری: «{$dup->name}» قبلاً ثبت شده است (ردیف #{$dup->id}).");
        Customer::create($data);
        return back()->with('ok', 'مشتری ثبت شد.');
    }

    public function update(Request $r, Customer $customer)
    {
        $data = $this->validated($r);
        $dup = $this->findDuplicate($data, $customer->id);
        if ($dup) return back()->with('err', "⚠ این تغییرات با مشتری «{$dup->name}» تداخل تکراری دارد.");
        $customer->update($data);
        return back()->with('ok', 'اطلاعات مشتری به‌روزرسانی شد.');
    }

    public function destroy(Customer $customer)
    {
        if ($customer->shipments()->exists()) {
            return back()->with('err', 'این مشتری صورتجلسه حمل ثبت‌شده دارد و قابل حذف نیست (ابتدا صورتجلسات را حذف کنید).');
        }
        $customer->delete();
        return back()->with('ok', 'مشتری حذف شد.');
    }

    public function sms(Request $r, Customer $customer)
    {
        $r->validate(['message' => 'required|string|max:600', 'channels' => 'required|array|min:1']);
        NotificationService::send($r->channels, $r->message, [
            'type' => 'customer', 'id' => $customer->id,
            'name' => $customer->name, 'phone' => $customer->mobile,
        ], $r->user()?->id);
        return back()->with('ok', 'پیام برای ' . $customer->name . ' در صف ارسال قرار گرفت.');
    }

    /* ---------------- اکسل ---------------- */

    public function template()
    {
        $path = storage_path('app/customers_template.xlsx');
        ProcurementExcelService::customersTemplate($path);
        return response()->download($path, 'قالب-مشتریان.xlsx');
    }

    public function import(Request $r)
    {
        $r->validate(['file' => 'required|file|mimes:xlsx,xls,csv']);
        $res = ProcurementExcelService::importCustomers($r->file('file')->getRealPath());
        return back()->with('ok', "{$res['saved']} مشتری جدید ثبت و {$res['updated']} رکورد تکراری به‌روزرسانی شد.")
                     ->with('import_errors', $res['errors']);
    }

    public function export()
    {
        $path = storage_path('app/customers_export.xlsx');
        ProcurementExcelService::exportCustomers($path);
        return response()->download($path, 'مشتریان-' . \Morilog\Jalali\Jalalian::now()->format('Y-m-d') . '.xlsx');
    }

    /* ---------------- helpers ---------------- */

    private function validated(Request $r): array
    {
        $data = $r->validate([
            'name' => 'required|string|max:180',
            'company_name' => 'nullable|string|max:180',
            'business_field' => 'nullable|string|max:180',
            'economic_code' => 'nullable|string|max:30',
            'national_id' => 'nullable|string|max:20',
            'phone' => 'nullable|string|max:20',
            'mobile' => 'nullable|string|max:15',
            'email' => 'nullable|email|max:120',
            'city' => 'nullable|string|max:100',
            'address' => 'nullable|string',
            'active' => 'nullable|boolean',
            'notes' => 'nullable|string',
        ]);
        $data['mobile'] = ContactExcelService::normalizePhone($data['mobile'] ?? '') ?: null;
        $data['active'] = $r->boolean('active', true);
        return $data;
    }

    private function findDuplicate(array $data, ?int $ignoreId = null): ?Customer
    {
        $q = Customer::query();
        if ($ignoreId) $q->where('id', '!=', $ignoreId);
        if (!empty($data['national_id'])) {
            $hit = (clone $q)->where('national_id', $data['national_id'])->first();
            if ($hit) return $hit;
        }
        if (!empty($data['mobile'])) {
            $hit = (clone $q)->where('mobile', $data['mobile'])->first();
            if ($hit) return $hit;
        }
        $norm = ContactExcelService::normalizeName($data['name']);
        return (clone $q)->get()->first(fn ($c) => ContactExcelService::normalizeName($c->name) === $norm);
    }
}
