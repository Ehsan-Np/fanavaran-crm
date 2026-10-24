<?php

namespace App\Http\Controllers;

use App\Models\SavedReport;
use App\Services\PersianFileConverter;
use Illuminate\Http\Request;

/**
 * 📊 گزارش‌ساز دلخواه — کاربر ماژول/ستون‌ها/فیلترها را انتخاب می‌کند،
 * جدول زنده می‌بیند، خروجی CSV فارسی UTF-8 می‌گیرد و گزارش را ذخیره می‌کند.
 */
class ReportBuilderController extends Controller
{
    /** تعریف ماژول‌های قابل گزارش‌گیری: مدل + ستون‌ها (کلید => [برچسب، نوع]) */
    public const MODULES = [
        'personnel' => ['label' => '👥 پرسنل', 'model' => \App\Models\Personnel::class, 'perm' => 'personnel.view', 'columns' => [
            'code' => 'کد', 'first_name' => 'نام', 'last_name' => 'نام خانوادگی', 'national_code' => 'کد ملی',
            'phone' => 'موبایل', 'insurance_number' => 'شماره بیمه', 'base_daily_wage' => 'مزد روزانه', 'status' => 'وضعیت', 'hire_date' => 'تاریخ استخدام',
        ]],
        'payslips' => ['label' => '💰 فیش‌های حقوق', 'model' => \App\Models\Payslip::class, 'perm' => 'payroll.view', 'columns' => [
            'year' => 'سال', 'month' => 'ماه', 'work_days' => 'روز کارکرد', 'monthly_wage' => 'مزد ماه',
            'total_earnings' => 'جمع درآمد', 'insurance_deduction' => 'بیمه', 'tax_deduction' => 'مالیات', 'net_pay' => 'خالص', 'status' => 'وضعیت',
        ]],
        'invoices' => ['label' => '🧾 فاکتورها', 'model' => \App\Models\Invoice::class, 'perm' => 'invoices.view', 'columns' => [
            'invoice_no' => 'شماره', 'jdate' => 'تاریخ', 'kind' => 'نوع', 'buyer_name' => 'خریدار',
            'total_sum' => 'جمع کل', 'total_vat' => 'ارزش افزوده', 'grand_total' => 'مبلغ نهایی', 'status' => 'وضعیت',
        ]],
        'weighbridge' => ['label' => '⚖️ باسکول', 'model' => \App\Models\WeighbridgeRecord::class, 'perm' => 'weighbridge.view', 'columns' => [
            'ticket_no' => 'قبض', 'jdate' => 'تاریخ', 'direction' => 'جهت', 'product_name' => 'محصول',
            'seller_name' => 'فروشنده', 'driver_name' => 'راننده', 'net_weight' => 'وزن خالص', 'payable' => 'قابل پرداخت',
        ]],
        'cheques' => ['label' => '🧾 چک‌ها', 'model' => \App\Models\Cheque::class, 'perm' => 'finance.view', 'columns' => [
            'kind' => 'نوع', 'cheque_no' => 'شماره', 'bank_name' => 'بانک', 'amount' => 'مبلغ',
            'due_jdate' => 'سررسید', 'party_name' => 'طرف', 'status' => 'وضعیت',
        ]],
        'leads' => ['label' => '🎯 سرنخ‌های فروش', 'model' => \App\Models\Lead::class, 'perm' => 'sales.view', 'columns' => [
            'name' => 'نام', 'phone' => 'تلفن', 'city' => 'شهر', 'source' => 'منبع',
            'status' => 'وضعیت', 'expected_value' => 'ارزش موردانتظار', 'next_followup_jdate' => 'پیگیری بعدی',
        ]],
        'production' => ['label' => '🏭 بچ‌های تولید', 'model' => \App\Models\ProductionBatch::class, 'perm' => 'production.view', 'columns' => [
            'batch_no' => 'شماره بچ', 'jdate' => 'تاریخ', 'status' => 'وضعیت', 'fish_input_kg' => 'ماهی ورودی',
            'fish_cost' => 'بهای ماهی', 'labor_cost' => 'دستمزد', 'energy_cost' => 'انرژی',
        ]],
        'bank_transactions' => ['label' => '🏦 گردش‌های بانکی', 'model' => \App\Models\BankTransaction::class, 'perm' => 'finance.view', 'columns' => [
            'jdate' => 'تاریخ', 'doc_no' => 'سند', 'description' => 'شرح', 'deposit' => 'واریز', 'withdrawal' => 'برداشت', 'status' => 'وضعیت',
        ]],
        /* ═══ (v5.49) ماژول‌های جامانده گزارش‌ساز ═══ */
        'petty_expenses' => ['label' => '💵 هزینه‌های تنخواه', 'model' => \App\Models\PettyCashExpense::class, 'perm' => 'pettycash.view', 'columns' => [
            'jdate' => 'تاریخ', 'title' => 'عنوان', 'category' => 'دسته', 'amount' => 'مبلغ',
            'review_status' => 'وضعیت بازبینی', 'via' => 'روش ثبت', 'items_count' => 'تعداد اقلام',
        ]],
        'petty_charges' => ['label' => '💰 شارژهای تنخواه', 'model' => \App\Models\PettyCashCharge::class, 'perm' => 'pettycash.view', 'columns' => [
            'jdate' => 'تاریخ', 'amount' => 'مبلغ', 'payment_reference' => 'مرجع پرداخت', 'match_type' => 'نوع تطبیق', 'notes' => 'توضیح',
        ]],
        'gl_entries' => ['label' => '📒 سندهای دفتر کل', 'model' => \App\Models\GlEntry::class, 'perm' => 'finance.view', 'columns' => [
            'no' => 'شماره', 'jdate' => 'تاریخ', 'memo' => 'شرح', 'source_type' => 'منبع', 'status' => 'وضعیت',
        ]],
        'warehouse_items' => ['label' => '📦 اقلام انبار', 'model' => \App\Models\WarehouseItem::class, 'perm' => 'warehouse.view', 'columns' => [
            'code' => 'کد کالا', 'name' => 'نام', 'unit' => 'واحد', 'stock' => 'موجودی', 'min_stock' => 'حداقل', 'warehouse_location' => 'محل', 'shelf_no' => 'قفسه',
        ]],
        'missions' => ['label' => '✈️ ماموریت‌ها', 'model' => \App\Models\Mission::class, 'perm' => 'missions.view', 'columns' => [
            'title' => 'عنوان', 'destination' => 'مقصد', 'start_jdate' => 'از', 'end_jdate' => 'تا', 'status' => 'وضعیت',
        ]],
    ];

    public function index(Request $r)
    {
        $module = $r->input('module');
        $def = self::MODULES[$module] ?? null;
        if ($def && !auth()->user()->hasPermission($def['perm'])) abort(403, 'به این ماژول دسترسی ندارید.');

        $rows = null;
        $selectedCols = [];
        if ($def) {
            $selectedCols = array_values(array_intersect((array) $r->input('cols', array_keys($def['columns'])), array_keys($def['columns'])));
            if (!$selectedCols) $selectedCols = array_keys($def['columns']);
            $rows = $this->query($def, $selectedCols, $r)->paginate(50)->withQueryString();
        }

        return view('reports.builder', [
            'modules' => collect(self::MODULES)->filter(fn ($d) => auth()->user()->hasPermission($d['perm'])),
            'module' => $module, 'def' => $def, 'selectedCols' => $selectedCols,
            'rows' => $rows,
            'saved' => SavedReport::orderByDesc('id')->get(),
        ]);
    }

    private function query(array $def, array $cols, Request $r)
    {
        $q = ($def['model'])::query()->select(array_merge(['id'], $cols));
        // فیلتر متنی سراسری روی ستون‌های رشته‌ای انتخابی
        if ($r->filled('q')) {
            $s = $r->q;
            $q->where(function ($w) use ($cols, $s) {
                foreach ($cols as $c) $w->orWhere($c, 'like', "%$s%");
            });
        }
        // بازه تاریخ شمسی روی اولین ستون jdate دار
        $jcol = collect($cols)->first(fn ($c) => str_contains($c, 'jdate'));
        if ($jcol) {
            if ($r->filled('from')) $q->where($jcol, '>=', PersianFileConverter::toJdate($r->from) ?: $r->from);
            if ($r->filled('to')) $q->where($jcol, '<=', (PersianFileConverter::toJdate($r->to) ?: $r->to) . 'ز');
        }
        // مرتب‌سازی
        if ($r->filled('sort') && in_array($r->sort, $cols)) $q->orderBy($r->sort, $r->input('dir', 'desc') === 'asc' ? 'asc' : 'desc');
        else $q->orderByDesc('id');
        return $q;
    }

    /** خروجی CSV فارسی UTF-8 با همان ستون‌ها/فیلترها */
    public function export(Request $r)
    {
        $def = self::MODULES[$r->input('module')] ?? abort(404);
        abort_unless(auth()->user()->hasPermission($def['perm']), 403);

        $cols = array_values(array_intersect((array) $r->input('cols', []), array_keys($def['columns'])));
        if (!$cols) $cols = array_keys($def['columns']);
        $rows = $this->query($def, $cols, $r)->limit(5000)->get();

        $out = PersianFileConverter::csvBom();
        $out .= implode(',', array_map(fn ($c) => $def['columns'][$c], $cols)) . "\n";
        foreach ($rows as $row) {
            $out .= implode(',', array_map(function ($c) use ($row) {
                $v = (string) ($row->$c ?? '');
                return str_contains($v, ',') || str_contains($v, '"') ? '"' . str_replace('"', '""', $v) . '"' : $v;
            }, $cols)) . "\n";
        }
        return response($out, 200, ['Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="report-' . $r->input('module') . '.csv"']);
    }

    public function save(Request $r)
    {
        $data = $r->validate(['name' => 'required|string|max:150', 'module' => 'required|string|max:40'], [], ['name' => 'نام گزارش']);
        SavedReport::create([
            'name' => $data['name'], 'module' => $data['module'],
            'columns' => json_encode((array) $r->input('cols', [])),
            'filters' => json_encode(['q' => $r->input('q'), 'from' => $r->input('from'), 'to' => $r->input('to'), 'sort' => $r->input('sort'), 'dir' => $r->input('dir')]),
            'created_by' => auth()->id(),
        ]);
        return back()->with('ok', 'گزارش ذخیره شد — از فهرست «گزارش‌های ذخیره‌شده» یک‌کلیکی باز می‌شود.');
    }

    public function open(SavedReport $report)
    {
        $f = $report->filtersArr();
        return redirect()->route('reports.builder', array_filter([
            'module' => $report->module, 'cols' => $report->columnsArr(),
            'q' => $f['q'] ?? null, 'from' => $f['from'] ?? null, 'to' => $f['to'] ?? null,
            'sort' => $f['sort'] ?? null, 'dir' => $f['dir'] ?? null,
        ]));
    }

    public function destroySaved(SavedReport $report)
    {
        $report->delete();
        return back()->with('ok', 'گزارش ذخیره‌شده حذف شد.');
    }
}
