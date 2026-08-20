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
        if ($r->filled('warehouse_id')) $q->where('warehouse_id', $r->warehouse_id);
        if ($r->boolean('low_stock')) $q->whereColumn('stock', '<', 'min_stock');
        if ($r->boolean('reorder')) $q->where('reorder_point', '>', 0)->whereColumn('stock', '<=', 'reorder_point');

        return view('warehouse.index', [
            'items' => $q->orderBy('name')->paginate((int) \App\Services\Branding::get('pagination_per_page'))->withQueryString(),
            'categories' => WarehouseCategory::orderBy('name')->get(),
            'warehouses' => \App\Models\Warehouse::where('active', true)->orderBy('name')->get(),
            'lowStockCount' => WarehouseItem::whereColumn('stock', '<', 'min_stock')->count(),
            'reorderCount' => WarehouseItem::where('reorder_point', '>', 0)->whereColumn('stock', '<=', 'reorder_point')->count(),
        ]);
    }

    /** (v5.22) فرم خام کاغذی موجودی/شمارش کالاهای انبار — برای ثبت دستی و سپس ورود سیستمی */
    public function printBlankForm(Request $r)
    {
        $q = WarehouseItem::with(['category', 'machineLinks.machine'])->orderBy('name');
        if ($r->filled('category_id')) $q->where('category_id', $r->category_id);
        if ($r->filled('warehouse_id')) $q->where('warehouse_id', $r->warehouse_id);
        return view('warehouse.print-blank', [
            'items' => $q->get(),
            'warehouse' => $r->filled('warehouse_id') ? \App\Models\Warehouse::find($r->warehouse_id) : null,
        ]);
    }

    /* ================= چند انبار مجزا ================= */

    public function storeWarehouse(Request $r)
    {
        $data = $r->validate(['name' => 'required|string|max:150', 'location' => 'nullable|string|max:200'], [], ['name' => 'نام انبار']);
        \App\Models\Warehouse::create($data + ['active' => true]);
        return back()->with('ok', 'انبار جدید ثبت شد.');
    }

    public function updateWarehouse(Request $r, \App\Models\Warehouse $warehouse)
    {
        $data = $r->validate(['name' => 'required|string|max:150', 'location' => 'nullable|string|max:200']);
        $warehouse->update($data + ['active' => $r->boolean('active', true)]);
        return back()->with('ok', 'انبار ویرایش شد.');
    }

    public function destroyWarehouse(\App\Models\Warehouse $warehouse)
    {
        if (WarehouseItem::where('warehouse_id', $warehouse->id)->exists()) {
            return back()->with('err', 'این انبار دارای کالا است؛ ابتدا کالاها را به انبار دیگری منتقل کنید.');
        }
        $warehouse->delete();
        return back()->with('ok', 'انبار حذف شد.');
    }

    /* ================= انبارگردانی ================= */

    public function stocktakings()
    {
        return view('warehouse.stocktakings', [
            'stocktakings' => \App\Models\Stocktaking::with('warehouse')->withCount('lines')->orderByDesc('id')->paginate(20),
            'warehouses' => \App\Models\Warehouse::where('active', true)->get(),
        ]);
    }

    public function storeStocktaking(Request $r)
    {
        $data = $r->validate(['title' => 'required|string|max:200', 'warehouse_id' => 'nullable|exists:warehouses,id'], [], ['title' => 'عنوان']);

        $st = \App\Models\Stocktaking::create($data + [
            'jdate' => Jalalian::now()->format('Y/m/d'),
            'status' => 'open',
            'created_by' => optional(auth()->user())->personnel_id,
        ]);

        // اسنپ‌شات موجودی سیستمی همه کالاهای فعال (فیلتر انبار در صورت انتخاب)
        $items = WarehouseItem::where('active', true)
            ->when($st->warehouse_id, fn ($q) => $q->where('warehouse_id', $st->warehouse_id))->get();
        foreach ($items as $it) {
            \App\Models\StocktakingLine::create(['stocktaking_id' => $st->id, 'item_id' => $it->id, 'system_qty' => $it->stock]);
        }

        return redirect()->route('warehouse.stocktakings.show', $st)->with('ok', "انبارگردانی «{$st->title}» با {$items->count()} قلم آغاز شد — شمارش فیزیکی را وارد کنید.");
    }

    public function showStocktaking(\App\Models\Stocktaking $stocktaking)
    {
        $stocktaking->load(['lines.item', 'warehouse', 'creator']);
        return view('warehouse.stocktaking-show', ['st' => $stocktaking]);
    }

    /** ثبت شمارش فیزیکی (ذخیره گروهی همه ردیف‌ها) */
    public function saveStocktakingCounts(Request $r, \App\Models\Stocktaking $stocktaking)
    {
        abort_if($stocktaking->status !== 'open', 422, 'این انبارگردانی بسته شده است.');
        foreach ((array) $r->input('counts', []) as $lineId => $counted) {
            if ($counted === null || $counted === '') continue;
            \App\Models\StocktakingLine::where('stocktaking_id', $stocktaking->id)->where('id', $lineId)
                ->update(['counted_qty' => (float) $counted, 'note' => $r->input("notes.$lineId")]);
        }
        return back()->with('ok', 'شمارش‌ها ذخیره شد.');
    }

    /** بستن انبارگردانی: صدور سند اصلاح خودکار برای مغایرت‌ها */
    public function closeStocktaking(\App\Models\Stocktaking $stocktaking)
    {
        abort_if($stocktaking->status !== 'open', 422, 'قبلاً بسته شده است.');
        $now = Jalalian::now();
        $adjusted = 0;
        foreach ($stocktaking->lines()->whereNotNull('counted_qty')->with('item')->get() as $line) {
            if (!$line->item) continue;
            // موجودی واقعی لحظه بستن (بازمحاسبه از تراکنش‌ها) — تا موجودی نهایی «دقیقاً» برابر شمارش شود
            $line->item->recalcStock();
            $currentStock = (float) $line->item->fresh()->stock;
            $diff = (float) $line->counted_qty - $currentStock;
            if (abs($diff) < 0.001) continue;
            StockTransaction::create([
                'item_id' => $line->item_id,
                'type' => 'adjust',
                'quantity' => $diff,                       // اصلاح افزایشی: موجودی نهایی = فعلی + (شمارش − فعلی) = شمارش
                'date' => now()->toDateString(),
                'jdate' => $now->format('Y/m/d'),
                'notes' => "اصلاح انبارگردانی «{$stocktaking->title}» — موجودی سیستمی: {$currentStock}، شمارش: {$line->counted_qty}" . ($line->note ? " ({$line->note})" : ''),
            ]);
            $line->item->recalcStock();
            $adjusted++;
        }
        $stocktaking->update(['status' => 'closed']);
        return back()->with('ok', "انبارگردانی بسته شد — {$adjusted} قلم دارای مغایرت با سند اصلاح خودکار تنظیم گردید.");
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
            'reorder_point' => 'nullable|numeric|min:0',
            'warehouse_id' => 'nullable|exists:warehouses,id',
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
            'reorder_point' => 'nullable|numeric|min:0',
            'warehouse_id' => 'nullable|exists:warehouses,id',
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
