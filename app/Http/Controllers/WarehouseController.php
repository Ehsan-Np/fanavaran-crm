<?php

namespace App\Http\Controllers;

use App\Models\Machine;
use App\Models\MachineRepair;
use App\Models\Personnel;
use App\Models\StockTransaction;
use App\Models\WarehouseCategory;
use App\Models\WarehouseItem;
use Illuminate\Http\Request;
use Morilog\Jalali\Jalalian;

class WarehouseController extends Controller
{
    public function index(Request $r)
    {
        $q = WarehouseItem::with('category');
        if ($r->filled('search')) {
            $s = $r->search;
            $q->where(fn($w) => $w->where('name', 'like', "%$s%")->orWhere('code', 'like', "%$s%")
                ->orWhere('shelf_no', 'like', "%$s%"));
        }
        if ($r->filled('category_id')) $q->where('category_id', $r->category_id);
        if ($r->boolean('low_stock')) $q->whereColumn('stock', '<', 'min_stock');

        return view('warehouse.index', [
            'items' => $q->orderBy('name')->paginate((int) \App\Services\Branding::get('pagination_per_page'))->withQueryString(),
            'categories' => WarehouseCategory::orderBy('name')->get(),
            'lowStockCount' => WarehouseItem::whereColumn('stock', '<', 'min_stock')->count(),
        ]);
    }

    public function store(Request $r)
    {
        $data = $r->validate([
            'code' => 'required|string|max:50|unique:warehouse_items,code',
            'name' => 'required|string|max:200',
            'category_id' => 'nullable|exists:warehouse_categories,id',
            'new_category' => 'nullable|string|max:100',
            'unit' => 'nullable|string|max:30',
            'warehouse_location' => 'nullable|string|max:150',
            'shelf_no' => 'nullable|string|max:50',
            'min_stock' => 'nullable|numeric|min:0',
            'storage_notes' => 'nullable|string', 'notes' => 'nullable|string',
            'photo' => 'nullable|image|max:4096',
        ]);
        if ($r->filled('new_category')) {
            $data['category_id'] = WarehouseCategory::firstOrCreate(['name' => $r->new_category])->id;
        }
        unset($data['new_category'], $data['photo']);
        if ($r->hasFile('photo')) {
            $data['photo_path'] = $r->file('photo')->store('warehouse', 'public');
        }
        WarehouseItem::create($data);
        return back()->with('ok', 'کالا در انبار ثبت شد.');
    }

    public function show(WarehouseItem $item)
    {
        $item->load(['category', 'transactions.takenBy', 'transactions.machine', 'transactions.repair']);
        return view('warehouse.show', [
            'item' => $item,
            'personnel' => Personnel::where('status', 'active')->orderByRaw('CAST(code AS INTEGER) ASC')->get(['id', 'first_name', 'last_name', 'code']),
            'machines' => Machine::orderBy('name')->get(['id', 'name']),
            'repairs' => MachineRepair::with('machine')->orderByDesc('date')->limit(60)->get(),
        ]);
    }

    public function update(Request $r, WarehouseItem $item)
    {
        $data = $r->validate([
            'code' => 'required|string|max:50|unique:warehouse_items,code,' . $item->id,
            'name' => 'required|string|max:200',
            'category_id' => 'nullable|exists:warehouse_categories,id',
            'unit' => 'nullable|string|max:30',
            'warehouse_location' => 'nullable|string|max:150',
            'shelf_no' => 'nullable|string|max:50',
            'min_stock' => 'nullable|numeric|min:0',
            'storage_notes' => 'nullable|string', 'notes' => 'nullable|string',
            'photo' => 'nullable|image|max:4096',
        ]);
        unset($data['photo']);
        if ($r->hasFile('photo')) {
            $data['photo_path'] = $r->file('photo')->store('warehouse', 'public');
        }
        $item->update($data);
        return back()->with('ok', 'کالا به‌روزرسانی شد.');
    }

    public function destroy(WarehouseItem $item)
    {
        $item->delete();
        return redirect()->route('warehouse.index')->with('ok', 'کالا حذف شد.');
    }

    /** ثبت تراکنش انبار (ورود / مصرف / اصلاح) — همگام با تعمیرات */
    public function storeTransaction(Request $r, WarehouseItem $item)
    {
        $r->validate([
            'type' => 'required|in:in,out,adjust',
            'quantity' => 'required|numeric',
            'jdate' => 'required',
            'taken_by' => 'nullable|exists:personnel,id',
            'machine_id' => 'nullable|exists:machines,id',
            'repair_id' => 'nullable|exists:machine_repairs,id',
            'old_part_fate' => 'nullable|in:returned,scrapped,kept,none',
            'old_part_location' => 'nullable|string|max:200',
            'supplier' => 'nullable|string|max:150',
            'unit_price' => 'nullable|numeric|min:0',
            'notes' => 'nullable|string',
        ]);
        $j = str_replace(['۰','۱','۲','۳','۴','۵','۶','۷','۸','۹'], ['0','1','2','3','4','5','6','7','8','9'], trim($r->jdate));
        if (!preg_match('#^(\d{4})/(\d{1,2})/(\d{1,2})$#', $j, $m)) {
            return back()->withErrors(['jdate' => 'تاریخ شمسی نامعتبر است.']);
        }
        $date = (new Jalalian((int)$m[1], (int)$m[2], (int)$m[3]))->toCarbon();

        if ($r->type === 'out' && (float)$r->quantity > (float)$item->stock) {
            return back()->withErrors(['quantity' => 'موجودی کافی نیست! موجودی فعلی: ' . $item->stock . ' ' . $item->unit]);
        }

        $item->transactions()->create([
            'type' => $r->type,
            'quantity' => abs((float)$r->quantity),
            'date' => $date, 'jdate' => $j,
            'taken_by' => $r->taken_by,
            'machine_id' => $r->machine_id,
            'repair_id' => $r->repair_id,
            'old_part_fate' => $r->old_part_fate,
            'old_part_location' => $r->old_part_location,
            'supplier' => $r->supplier,
            'unit_price' => (float)$r->input('unit_price', 0),
            'notes' => $r->notes,
            'registered_by' => auth()->id(),
        ]);
        $item->recalcStock();
        return back()->with('ok', 'تراکنش انبار ثبت و موجودی به‌روزرسانی شد.');
    }

    public function destroyTransaction(StockTransaction $transaction)
    {
        $item = $transaction->item;
        $transaction->delete();
        $item->recalcStock();
        return back()->with('ok', 'تراکنش حذف و موجودی اصلاح شد.');
    }

    /** گزارش کاردکس کلی */
    public function transactions(Request $r)
    {
        $q = StockTransaction::with(['item', 'takenBy', 'machine', 'repair.machine']);
        if ($r->filled('type')) $q->where('type', $r->type);
        if ($r->filled('machine_id')) $q->where('machine_id', $r->machine_id);
        if ($r->filled('taken_by')) $q->where('taken_by', $r->taken_by);
        return view('warehouse.transactions', [
            'transactions' => $q->orderByDesc('date')->orderByDesc('id')->paginate(40)->withQueryString(),
            'machines' => Machine::orderBy('name')->get(['id', 'name']),
            'personnel' => Personnel::orderByRaw('CAST(code AS INTEGER) ASC')->get(['id', 'first_name', 'last_name']),
        ]);
    }
}
