<?php

namespace App\Http\Controllers;

use App\Models\Supplier;
use App\Models\SupplierItem;
use App\Services\ContactExcelService;
use App\Services\NotificationService;
use Illuminate\Http\Request;

/**
 * خرید و تامین — فروشگاه‌ها / تامین‌کنندگان + اقلام قابل تهیه
 */
class SupplierController extends Controller
{
    public function index(Request $r)
    {
        $q = Supplier::withCount('items');
        if ($r->filled('search')) {
            $s = trim($r->search);
            $q->where(function ($w) use ($s) {
                $w->where('name', 'like', "%$s%")->orWhere('contact_person', 'like', "%$s%")
                  ->orWhere('city', 'like', "%$s%")->orWhere('mobile', 'like', "%$s%")
                  ->orWhereHas('items', fn ($i) => $i->where('item_name', 'like', "%$s%")->orWhere('category', 'like', "%$s%"));
            });
        }
        if ($r->filled('kind')) $q->where('kind', $r->kind);

        return view('procurement.index', [
            'suppliers' => $q->orderBy('name')->paginate((int) \App\Services\Branding::get('pagination_per_page'))->withQueryString(),
            'kinds' => Supplier::KINDS,
            'itemsCount' => SupplierItem::count(),
        ]);
    }

    public function show(Supplier $supplier)
    {
        return view('procurement.show', [
            'supplier' => $supplier->load('items'),
            'kinds' => Supplier::KINDS,
        ]);
    }

    public function store(Request $r)
    {
        $data = $this->validated($r);

        $dup = $this->findDuplicate($data);
        if ($dup) {
            return back()->withInput()->with('err',
                "⚠ تامین‌کننده تکراری: «{$dup->name}» قبلاً ثبت شده است (ردیف #{$dup->id}).");
        }

        $supplier = Supplier::create($data);
        return redirect()->route('suppliers.show', $supplier)->with('ok', 'تامین‌کننده ثبت شد — حالا اقلام قابل تهیه را اضافه کنید.');
    }

    public function update(Request $r, Supplier $supplier)
    {
        $data = $this->validated($r);
        $dup = $this->findDuplicate($data, $supplier->id);
        if ($dup) return back()->with('err', "⚠ این تغییرات با «{$dup->name}» تداخل تکراری دارد.");
        $supplier->update($data);
        return back()->with('ok', 'اطلاعات تامین‌کننده به‌روزرسانی شد.');
    }

    public function destroy(Supplier $supplier)
    {
        $supplier->delete();
        return redirect()->route('suppliers.index')->with('ok', 'تامین‌کننده حذف شد.');
    }

    public function sms(Request $r, Supplier $supplier)
    {
        $r->validate(['message' => 'required|string|max:600', 'channels' => 'required|array|min:1']);
        NotificationService::send($r->channels, $r->message, [
            'type' => 'supplier', 'id' => $supplier->id,
            'name' => $supplier->contact_person ?: $supplier->name, 'phone' => $supplier->mobile,
        ], $r->user()?->id);
        return back()->with('ok', 'پیام برای ' . $supplier->name . ' در صف ارسال قرار گرفت.');
    }

    /* ---------------- اقلام ---------------- */

    public function storeItem(Request $r, Supplier $supplier)
    {
        $data = $r->validate([
            'item_name' => 'required|string|max:180',
            'category' => 'nullable|string|max:100',
            'unit' => 'nullable|string|max:30',
            'last_price' => 'nullable|numeric|min:0',
            'last_purchase_date' => 'nullable|string|max:12',
            'quality_note' => 'nullable|string|max:200',
            'notes' => 'nullable|string',
        ]);
        $data['last_purchase_date'] = $this->jToG($data['last_purchase_date'] ?? null);

        // ضدتکراری قلم برای همان تامین‌کننده
        $norm = ContactExcelService::normalizeName($data['item_name']);
        $dup = $supplier->items->first(fn ($i) => ContactExcelService::normalizeName($i->item_name) === $norm);
        if ($dup) {
            $dup->update(array_filter($data, fn ($v) => $v !== null && $v !== ''));
            return back()->with('ok', "قلم «{$data['item_name']}» قبلاً موجود بود — به‌روزرسانی شد.");
        }

        $supplier->items()->create($data);
        return back()->with('ok', 'قلم جدید ثبت شد.');
    }

    public function updateItem(Request $r, SupplierItem $item)
    {
        $data = $r->validate([
            'item_name' => 'required|string|max:180',
            'category' => 'nullable|string|max:100',
            'unit' => 'nullable|string|max:30',
            'last_price' => 'nullable|numeric|min:0',
            'last_purchase_date' => 'nullable|string|max:12',
            'quality_note' => 'nullable|string|max:200',
            'notes' => 'nullable|string',
        ]);
        $data['last_purchase_date'] = $this->jToG($data['last_purchase_date'] ?? null) ?? $item->last_purchase_date;
        $item->update($data);
        return back()->with('ok', 'قلم به‌روزرسانی شد.');
    }

    public function destroyItem(SupplierItem $item)
    {
        $item->delete();
        return back()->with('ok', 'قلم حذف شد.');
    }

    /** جستجوی سراسری: «این جنس را از کجا می‌خریم؟» */
    public function whoSells(Request $r)
    {
        $s = trim((string) $r->q);
        $items = $s === '' ? collect() : SupplierItem::with('supplier')
            ->where('item_name', 'like', "%$s%")->orWhere('category', 'like', "%$s%")
            ->orderBy('item_name')->limit(50)->get();
        return view('procurement.who-sells', ['items' => $items, 'q' => $s]);
    }

    /* ---------------- اکسل ---------------- */

    public function template()
    {
        $path = storage_path('app/suppliers_template.xlsx');
        \App\Services\ProcurementExcelService::suppliersTemplate($path);
        return response()->download($path, 'قالب-تامین‌کنندگان.xlsx');
    }

    public function import(Request $r)
    {
        $r->validate(['file' => 'required|file|mimes:xlsx,xls,csv']);
        $res = \App\Services\ProcurementExcelService::importSuppliers($r->file('file')->getRealPath());
        return back()->with('ok', "{$res['saved']} تامین‌کننده جدید و {$res['items']} قلم ثبت شد؛ {$res['updated']} رکورد تکراری به‌روزرسانی شد.")
                     ->with('import_errors', $res['errors']);
    }

    public function export()
    {
        $path = storage_path('app/suppliers_export.xlsx');
        \App\Services\ProcurementExcelService::exportSuppliers($path);
        return response()->download($path, 'تامین‌کنندگان-' . \Morilog\Jalali\Jalalian::now()->format('Y-m-d') . '.xlsx');
    }

    /* ---------------- helpers ---------------- */

    private function validated(Request $r): array
    {
        $data = $r->validate([
            'name' => 'required|string|max:180',
            'kind' => 'required|in:store,person,company',
            'contact_person' => 'nullable|string|max:150',
            'phone' => 'nullable|string|max:20',
            'mobile' => 'nullable|string|max:15',
            'city' => 'nullable|string|max:100',
            'address' => 'nullable|string',
            'working_hours' => 'nullable|string|max:180',
            'neshan_link' => 'nullable|string|max:500',
            'balad_link' => 'nullable|string|max:500',
            'google_link' => 'nullable|string|max:500',
            'website' => 'nullable|string|max:180',
            'bank_info' => 'nullable|string|max:200',
            'active' => 'nullable|boolean',
            'notes' => 'nullable|string',
        ]);
        $data['mobile'] = ContactExcelService::normalizePhone($data['mobile'] ?? '') ?: null;
        $data['active'] = $r->boolean('active', true);
        return $data;
    }

    private function findDuplicate(array $data, ?int $ignoreId = null): ?Supplier
    {
        $q = Supplier::query();
        if ($ignoreId) $q->where('id', '!=', $ignoreId);
        if (!empty($data['mobile'])) {
            $hit = (clone $q)->where('mobile', $data['mobile'])->first();
            if ($hit) return $hit;
        }
        $norm = ContactExcelService::normalizeName($data['name']);
        return (clone $q)->get()->first(fn ($s) => ContactExcelService::normalizeName($s->name) === $norm);
    }

    private function jToG(?string $j): ?string
    {
        $j = \App\Services\AttendanceImportService::normalizeDigits(trim((string) $j));
        if (!preg_match('#^(\d{4})/(\d{1,2})/(\d{1,2})$#', $j, $m)) return null;
        try { return (new \Morilog\Jalali\Jalalian((int) $m[1], (int) $m[2], (int) $m[3]))->toCarbon()->toDateString(); }
        catch (\Throwable) { return null; }
    }
}
