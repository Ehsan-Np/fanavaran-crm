<?php

namespace App\Http\Controllers;

use App\Models\Machine;
use App\Models\Personnel;
use App\Models\ProductionBatch;
use App\Models\ProductionBatchLoad;
use App\Models\ProductionOutput;
use App\Models\ProductionStage;
use App\Models\QcTest;
use App\Models\StockTransaction;
use App\Models\WarehouseItem;
use App\Models\WeighbridgeRecord;
use App\Services\GlService;
use Illuminate\Http\Request;
use Morilog\Jalali\Jalalian;

/**
 * 🏭 تولید کارخانه — قلب سامانه:
 * بچ (Lot) → شارژ ماهی از قبض‌های باسکول → مراحل (پخت/پرس/خشک‌کن) →
 * خروجی پودر/روغن با ورود خودکار به انبار → QC و درجه‌بندی →
 * بهای تمام‌شده (ماهی+دستمزد+انرژی+استهلاک) → سند حسابداری → ردیابی QR /lot/
 */
class ProductionController extends Controller
{
    /* ================= فهرست بچ‌ها ================= */

    public function index(Request $r)
    {
        $q = ProductionBatch::withCount(['loads', 'outputs', 'qcTests']);
        if ($r->filled('status')) $q->where('status', $r->status);
        if ($r->filled('search')) $q->where('batch_no', 'like', '%' . $r->search . '%');
        if ($r->filled('year')) $q->where('jdate', 'like', $r->year . '/%');

        $batches = $q->orderByDesc('id')->paginate(20)->withQueryString();

        /* آمار کلان راندمان — شاخص کلیدی کارخانه */
        $closed = ProductionBatch::where('status', 'closed')->get();
        $totFish = (float) $closed->sum('fish_input_kg');
        $totMeal = 0.0; $totOil = 0.0; $totCost = 0.0;
        foreach ($closed as $b) { $totMeal += $b->mealKg(); $totOil += $b->oilKg(); $totCost += $b->totalCost(); }

        return view('production.index', [
            'batches' => $batches,
            'stats' => [
                'open'       => ProductionBatch::where('status', 'open')->count(),
                'closed'     => $closed->count(),
                'total_fish' => $totFish,
                'total_meal' => $totMeal,
                'total_oil'  => $totOil,
                'avg_yield'  => $totFish > 0 ? round($totMeal / $totFish * 100, 1) : 0,
                'avg_cost'   => $totMeal > 0 ? round($totCost / $totMeal) : 0,
            ],
        ]);
    }

    public function store(Request $r)
    {
        $batch = ProductionBatch::create([
            'batch_no'   => ProductionBatch::nextNo(),
            'jdate'      => Jalalian::now()->format('Y/m/d'),
            'date'       => now()->toDateString(),
            'status'     => 'open',
            'lot_token'  => ProductionBatch::newToken(),
            'notes'      => $r->input('notes'),
            'created_by' => auth()->user()?->personnel_id,
        ]);
        return redirect()->route('production.show', $batch)->with('ok', "بچ تولید {$batch->batch_no} باز شد — قبض‌های ماهی را شارژ کنید.");
    }

    /* ================= پرونده بچ ================= */

    public function show(ProductionBatch $batch)
    {
        $batch->load(['loads.record.fisherman', 'stages.machine', 'stages.operator', 'outputs.warehouseItem', 'qcTests.tester', 'creator']);

        // قبض‌های باسکول ورودی (direction=in) که هنوز کامل به بچی شارژ نشده‌اند
        $usedByRecord = ProductionBatchLoad::selectRaw('weighbridge_record_id, SUM(used_kg) as used')
            ->groupBy('weighbridge_record_id')->pluck('used', 'weighbridge_record_id');
        $available = WeighbridgeRecord::with('fisherman')->where('direction', 'in')
            ->orderByDesc('date')->take(120)->get()
            ->filter(fn ($w) => (float) $w->net_weight - (float) ($usedByRecord[$w->id] ?? 0) > 0.01);

        return view('production.show', [
            'batch'      => $batch,
            'available'  => $available,
            'usedByRecord' => $usedByRecord,
            'machines'   => Machine::orderBy('name')->get(['id', 'name']),
            'personnel'  => Personnel::where('status', 'active')->orderByRaw('CAST(code AS INTEGER) ASC')->get(['id', 'first_name', 'last_name', 'code']),
            'warehouseItems' => WarehouseItem::where('active', true)->orderBy('name')->get(['id', 'name', 'code', 'unit']),
        ]);
    }

    /* ================= شارژ ماهی از باسکول ================= */

    public function addLoad(Request $r, ProductionBatch $batch)
    {
        abort_if($batch->status !== 'open', 422, 'بچ بسته شده است.');
        $data = $r->validate([
            'weighbridge_record_id' => 'required|exists:weighbridge_records,id',
            'used_kg'               => 'nullable|numeric|min:0.01',
        ], [], ['weighbridge_record_id' => 'قبض باسکول', 'used_kg' => 'وزن استفاده‌شده']);

        $rec = WeighbridgeRecord::findOrFail($data['weighbridge_record_id']);
        $alreadyUsed = (float) ProductionBatchLoad::where('weighbridge_record_id', $rec->id)->sum('used_kg');
        $remaining = (float) $rec->net_weight - $alreadyUsed;
        $useKg = min((float) ($data['used_kg'] ?? $remaining), $remaining);
        if ($useKg <= 0) return back()->with('err', 'این قبض ظرفیت آزادی ندارد (کاملاً شارژ شده).');

        // بهای این سهم: payable قبض ← goods_price ← وزن × نرخ صیاد (همان اولویت صورتحساب صیاد)
        $fullCost = (float) $rec->payable > 0 ? (float) $rec->payable
            : ((float) $rec->goods_price > 0 ? (float) $rec->goods_price
                : (float) $rec->net_weight * self::fisherRate($rec));
        $cost = (float) $rec->net_weight > 0 ? round($fullCost * $useKg / (float) $rec->net_weight) : 0;

        ProductionBatchLoad::updateOrCreate(
            ['batch_id' => $batch->id, 'weighbridge_record_id' => $rec->id],
            ['used_kg' => $useKg, 'cost' => $cost]
        );

        $this->recalcInputs($batch);
        return back()->with('ok', 'قبض ' . ($rec->ticket_no ?: $rec->id) . " شارژ شد: " . number_format($useKg) . " کیلوگرم به بهای " . number_format($cost) . " ریال.");
    }

    private static function fisherRate(WeighbridgeRecord $rec): float
    {
        if (!$rec->fisherman_id) return 0;
        $period = \App\Models\PricePeriod::resolve('fisherman', $rec->fisherman_id, (string) $rec->jdate);
        if ($period !== null) return $period;
        return (float) ($rec->fisherman->default_price_per_kg ?? 0);
    }

    public function removeLoad(ProductionBatch $batch, ProductionBatchLoad $load)
    {
        abort_if($batch->status !== 'open', 422, 'بچ بسته شده است.');
        abort_if($load->batch_id !== $batch->id, 404);
        $load->delete();
        $this->recalcInputs($batch);
        return back()->with('ok', 'قبض از بچ خارج شد.');
    }

    private function recalcInputs(ProductionBatch $batch): void
    {
        $batch->update([
            'fish_input_kg' => (float) $batch->loads()->sum('used_kg'),
            'fish_cost'     => (float) $batch->loads()->sum('cost'),
        ]);
    }

    /* ================= مراحل فرآیند ================= */

    public function addStage(Request $r, ProductionBatch $batch)
    {
        $data = $r->validate([
            'stage'       => 'required|in:charge,cook,press,dry,mill,pack',
            'start_time'  => 'nullable|string|max:8',
            'end_time'    => 'nullable|string|max:8',
            'machine_id'  => 'nullable|exists:machines,id',
            'operator_id' => 'nullable|exists:personnel,id',
            'temperature' => 'nullable|numeric',
            'note'        => 'nullable|string|max:500',
        ], [], ['stage' => 'مرحله']);
        $batch->stages()->create($data);
        return back()->with('ok', 'مرحله «' . ProductionBatch::STAGES[$data['stage']] . '» ثبت شد.');
    }

    public function destroyStage(ProductionBatch $batch, ProductionStage $stage)
    {
        abort_if($stage->batch_id !== $batch->id, 404);
        $stage->delete();
        return back()->with('ok', 'مرحله حذف شد.');
    }

    /* ================= خروجی محصول + ورود خودکار انبار ================= */

    public function addOutput(Request $r, ProductionBatch $batch)
    {
        abort_if($batch->status !== 'open', 422, 'بچ بسته شده است.');
        $data = $r->validate([
            'product'           => 'required|in:fishmeal,fishoil,other',
            'quantity_kg'       => 'required|numeric|min:0.1',
            'packages'          => 'nullable|integer|min:0',
            'warehouse_item_id' => 'nullable|exists:warehouse_items,id',
        ], [], ['product' => 'محصول', 'quantity_kg' => 'وزن خالص']);

        $output = $batch->outputs()->create($data + ['packages' => (int) ($data['packages'] ?? 0)]);

        // ورود خودکار به کاردکس انبار (نوع in با ارجاع به بچ)
        if (!empty($data['warehouse_item_id'])) {
            $item = WarehouseItem::find($data['warehouse_item_id']);
            $txn = StockTransaction::create([
                'item_id'  => $item->id,
                'type'     => 'in',
                'quantity' => (float) $data['quantity_kg'],
                'date'     => now()->toDateString(),
                'jdate'    => Jalalian::now()->format('Y/m/d'),
                'notes'    => "تولید بچ {$batch->batch_no} — " . ProductionBatch::PRODUCTS[$data['product']],
            ]);
            $item->recalcStock();
            $output->update(['stock_txn_id' => $txn->id]);
        }

        return back()->with('ok', ProductionBatch::PRODUCTS[$data['product']] . ' به میزان ' . number_format((float) $data['quantity_kg']) . ' کیلوگرم ثبت شد' . (!empty($data['warehouse_item_id']) ? ' + ورود خودکار به انبار' : '') . '.');
    }

    public function destroyOutput(ProductionBatch $batch, ProductionOutput $output)
    {
        abort_if($output->batch_id !== $batch->id, 404);
        if ($output->stock_txn_id) {
            $txn = StockTransaction::find($output->stock_txn_id);
            $item = $txn?->item;
            $txn?->delete();
            $item?->recalcStock();
        }
        $output->delete();
        return back()->with('ok', 'خروجی حذف شد (تراکنش انبار هم برگشت).');
    }

    /* ================= کنترل کیفیت (QC) ================= */

    public function addQc(Request $r, ProductionBatch $batch)
    {
        // (v5.22) آنالیز کامل پودر ماهی — همه فیلدها طبق IFFO/FAO/BIS
        $data = $r->validate([
            'protein_pct'       => 'nullable|numeric|min:0|max:100',
            'moisture_pct'      => 'nullable|numeric|min:0|max:100',
            'fat_pct'           => 'nullable|numeric|min:0|max:100',
            'ash_pct'           => 'nullable|numeric|min:0|max:100',
            'sand_pct'          => 'nullable|numeric|min:0|max:100',
            'fiber_pct'         => 'nullable|numeric|min:0|max:100',
            'salt_pct'          => 'nullable|numeric|min:0|max:100',
            'tvn'               => 'nullable|numeric|min:0',
            'histamine_ppm'     => 'nullable|numeric|min:0',
            'ammonia_pct'       => 'nullable|numeric|min:0|max:100',
            'ffa_pct'           => 'nullable|numeric|min:0|max:100',
            'peroxide_meq'      => 'nullable|numeric|min:0',
            'antioxidant_ppm'   => 'nullable|numeric|min:0',
            'digestibility_pct' => 'nullable|numeric|min:0|max:100',
            'salmonella'        => 'nullable|in:negative,positive',
            'enterobacteria'    => 'nullable|string|max:30',
            'sample_no'         => 'nullable|string|max:40',
            'grade'             => 'nullable|in:A,B,C',
            'note'              => 'nullable|string|max:500',
        ], [], ['protein_pct' => 'پروتئین', 'tvn' => 'TVN']);

        // درجه: دستی مقدم؛ وگرنه خودکار از پروتئین/TVN
        $grade = ($data['grade'] ?? null) ?: QcTest::autoGrade(
            isset($data['protein_pct']) ? (float) $data['protein_pct'] : null,
            isset($data['tvn']) ? (float) $data['tvn'] : null
        );

        $batch->qcTests()->create($data + [
            'grade'     => $grade,
            'jdate'     => Jalalian::now()->format('Y/m/d'),
            'tested_by' => auth()->user()?->personnel_id,
        ]);
        return back()->with('ok', 'آزمایش QC ثبت شد' . ($grade ? " — درجه: {$grade}" : '') . '.');
    }

    public function destroyQc(ProductionBatch $batch, QcTest $qc)
    {
        abort_if($qc->batch_id !== $batch->id, 404);
        $qc->delete();
        return back()->with('ok', 'آزمایش حذف شد.');
    }

    /* ================= هزینه‌ها و بستن بچ ================= */

    /** ذخیره هزینه‌های تکمیلی (دستمزد/انرژی/استهلاک/سربار) — با پیشنهاد خودکار */
    public function saveCosts(Request $r, ProductionBatch $batch)
    {
        $data = $r->validate([
            'labor_cost'        => 'nullable|numeric|min:0',
            'energy_cost'       => 'nullable|numeric|min:0',
            'depreciation_cost' => 'nullable|numeric|min:0',
            'overhead_cost'     => 'nullable|numeric|min:0',
        ]);
        $batch->update(array_map(fn ($v) => (float) ($v ?? 0), $data));
        return back()->with('ok', 'هزینه‌های بچ ذخیره شد — جمع بهای تمام‌شده: ' . number_format($batch->fresh()->totalCost()) . ' ریال.');
    }

    /** پیشنهاد خودکار سهم دستمزد و استهلاک ماه (تقسیم بر بچ‌های همان ماه) */
    public function suggestCosts(ProductionBatch $batch)
    {
        [$jy, $jm] = array_map('intval', explode('/', substr($batch->jdate, 0, 7)));
        $monthPrefix = sprintf('%04d/%02d', $jy, $jm);
        $batchesInMonth = max(1, ProductionBatch::where('jdate', 'like', $monthPrefix . '%')->count());

        $monthPayroll = (float) \App\Models\Payslip::where('year', $jy)->where('month', $jm)->sum('total_earnings');
        $monthDep = (float) \App\Models\DepreciationRun::where('year', $jy)->where('month', $jm)->value('total_amount');

        return response()->json([
            'labor'        => round($monthPayroll / $batchesInMonth),
            'depreciation' => round($monthDep / $batchesInMonth),
            'batches'      => $batchesInMonth,
        ]);
    }

    /** بستن بچ + سند حسابداری بهای تمام‌شده (موجودی کالا بدهکار / مواد و هزینه‌ها بستانکار) */
    public function close(ProductionBatch $batch)
    {
        abort_if($batch->status !== 'open', 422, 'قبلاً بسته شده.');
        abort_if($batch->outputs()->count() === 0, 422, 'حداقل یک خروجی (پودر/روغن) ثبت کنید.');

        $total = (int) round($batch->totalCost());
        $entryId = null;
        if ($total > 0) {
            try {
                GlService::seedAccounts(null);
                $lines = [['account_id' => GlService::acc('1103'), 'debit' => $total, 'credit' => 0, 'description' => "بهای تمام‌شده تولید بچ {$batch->batch_no}"]];
                if ((int) $batch->fish_cost > 0) $lines[] = ['account_id' => GlService::acc('5103'), 'debit' => 0, 'credit' => (int) $batch->fish_cost, 'description' => 'مواد اولیه (ماهی)'];
                $rest = $total - (int) $batch->fish_cost;
                if ($rest > 0) $lines[] = ['account_id' => GlService::acc('5105'), 'debit' => 0, 'credit' => $rest, 'description' => 'دستمزد/انرژی/استهلاک/سربار تخصیصی'];
                $entry = GlService::post($batch->jdate, "بهای تمام‌شده تولید {$batch->batch_no}", $lines, 'production_batch', $batch->id);
                $entryId = $entry->id;
            } catch (\Throwable) {
                // سند اختیاری است — بستن بچ متوقف نمی‌شود
            }
        }

        $batch->update(['status' => 'closed', 'gl_entry_id' => $entryId]);
        return back()->with('ok', "بچ {$batch->batch_no} بسته شد ✓ راندمان پودر: " . ($batch->fresh()->mealYield() ?? '—') . '٪' . ($entryId ? ' + سند حسابداری صادر شد' : ''));
    }

    public function reopen(ProductionBatch $batch)
    {
        $batch->update(['status' => 'open']);
        return back()->with('ok', 'بچ بازگشایی شد.');
    }

    public function destroy(ProductionBatch $batch)
    {
        foreach ($batch->outputs as $o) {
            if ($o->stock_txn_id) { $t = StockTransaction::find($o->stock_txn_id); $i = $t?->item; $t?->delete(); $i?->recalcStock(); }
        }
        $batch->delete();
        return redirect()->route('production.index')->with('ok', 'بچ حذف شد (تراکنش‌های انبار برگشت).');
    }

    /* ================= چاپ برچسب QR + ردیابی عمومی Lot ================= */

    /** برچسب کیسه: QR ردیابی + شماره بچ + درجه + تاریخ تولید */
    public function label(ProductionBatch $batch)
    {
        $batch->load(['qcTests', 'outputs']);
        $options = new \chillerlan\QRCode\QROptions(['outputBase64' => true, 'scale' => 5, 'quietzoneSize' => 1]);
        $qr = (new \chillerlan\QRCode\QRCode($options))->render(route('production.lot', $batch->lot_token));
        return view('production.label', ['batch' => $batch, 'qr' => $qr]);
    }

    /** صفحه عمومی ردیابی (اسکن QR کیسه — بدون ورود): مشخصات بچ + QC + تاریخ */
    public function publicLot(string $token)
    {
        $batch = ProductionBatch::with(['qcTests', 'outputs'])->where('lot_token', $token)->firstOrFail();
        return view('production.lot-public', ['batch' => $batch]);
    }
}
