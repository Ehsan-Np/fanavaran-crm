<?php

namespace App\Http\Controllers;

use App\Models\NtswCurrencyOp;
use App\Models\NtswCustomsOp;
use App\Models\NtswLicense;
use App\Models\NtswOrder;
use App\Models\NtswOrderItem;
use App\Services\AuditLogger;
use Illuminate\Http\Request;
use Morilog\Jalali\Jalalian;

/**
 * ═══════════════════════════════════════════════════════════════
 *  ماژول سامانه جامع تجارت — NTSW (ntsw.ir) — نسخه ۵.۸
 * ═══════════════════════════════════════════════════════════════
 *  مدیریت کامل پرونده‌های تجارت خارجی شرکت مطابق گردش کار رسمی
 *  سامانه جامع تجارت: ثبت سفارش واردات / پرونده صادرات، مجوزهای
 *  سازمان‌های همجوار، تخصیص و تامین ارز (نیما/بانکی/اشخاص)، عملیات
 *  گمرکی (اظهار/کوتاژ/ترخیص) و رفع تعهد ارزی + مرکز لینک مستقیم
 *  به همه زیرسامانه‌های رسمی + یادآوری انقضای ثبت سفارش‌ها.
 *
 *  ⚠ NTSW وب‌سرویس عمومی ندارد (احراز دومرحله‌ای + توکن دولتی)؛
 *  این ماژول «دوقلوی داخلی» پرونده‌هاست تا وضعیت هر پرونده،
 *  مدارک، مهلت‌ها و تعهدات ارزی شرکت همیشه در CRM ثبت و رصد شود.
 */
class NtswController extends Controller
{
    /** زیرسامانه‌های رسمی سامانه جامع تجارت — مرکز دسترسی سریع */
    public const SUBSYSTEMS = [
        ['name' => 'سامانه جامع تجارت (درگاه اصلی)', 'url' => 'https://www.ntsw.ir', 'icon' => '🌐',
         'desc' => 'ورود تاجران، ثبت سفارش، عملیات ارزی و پیگیری پرونده‌های تجارت خارجی'],
        ['name' => 'ثبت‌نام و احراز هویت تاجران', 'url' => 'https://www.ntsw.ir/users/register', 'icon' => '👤',
         'desc' => 'ثبت‌نام اشخاص حقیقی/حقوقی، تعیین نقش تجاری و بارگذاری مدارک'],
        ['name' => 'سامانه شناسه کالا', 'url' => 'https://stuffid.tax.gov.ir', 'icon' => '🏷',
         'desc' => 'دریافت و استعلام شناسه ۱۳ رقمی کالا (متصل به بانک شناسه داخلی CRM)'],
        ['name' => 'سامانه جامع انبارها', 'url' => 'https://www.nwms.ir', 'icon' => '🏬',
         'desc' => 'ثبت ورود/خروج کالا در انبارها و مراکز نگهداری (قانون مبارزه با قاچاق)'],
        ['name' => 'پنجره واحد گمرک (EPL)', 'url' => 'https://epl.irica.ir', 'icon' => '🛃',
         'desc' => 'اظهار کالا، کوتاژ، پرداخت حقوق ورودی و ترخیص از گمرک'],
        ['name' => 'سامانه نیما (بانک مرکزی)', 'url' => 'https://www.cbi.ir', 'icon' => '💱',
         'desc' => 'خرید و فروش حواله ارزی واردات/صادرات از طریق بانک مرکزی'],
        ['name' => 'سامانه تجارت داخلی', 'url' => 'https://www.ntsw.ir', 'icon' => '🏪',
         'desc' => 'ثبت معاملات داخلی، مالکیت و رهگیری کالا در زنجیره داخلی'],
        ['name' => 'کارت بازرگانی هوشمند', 'url' => 'https://www.cscs.ir', 'icon' => '💳',
         'desc' => 'صدور و تمدید کارت بازرگانی (اتاق بازرگانی ایران)'],
    ];

    /** مجوزهای متداول کالای شیلاتی/خوراک دام (پیش‌فرض‌های سریع) */
    public const COMMON_LICENSES = [
        'مجوز دامپزشکی (IVO)', 'مجوز بهداشت (وزارت بهداشت)', 'گواهی استاندارد (ISIRI)',
        'گواهی بازرسی (IC)', 'قرنطینه گیاهی/دامی', 'مجوز محیط زیست', 'گواهی بهداشتی صادراتی (Health Cert.)',
    ];

    public function index(Request $r)
    {
        $q = NtswOrder::with(['items', 'licenses', 'currencyOps', 'customsOps']);
        if ($r->filled('kind')) $q->where('kind', $r->kind);
        if ($r->filled('status')) $q->where('status', $r->status);
        if ($r->filled('search')) {
            $s = trim($r->search);
            $q->where(fn ($w) => $w->where('file_no', 'like', "%$s%")->orWhere('order_no', 'like', "%$s%")
                ->orWhere('goods_summary', 'like', "%$s%")->orWhere('hs_code', 'like', "%$s%"));
        }
        $orders = $q->orderByDesc('id')->paginate(20)->withQueryString();

        // هشدار انقضا: ثبت سفارش‌های فعال که کمتر از ۳۰ روز اعتبار دارند
        $expiring = NtswOrder::whereNotIn('status', ['closed', 'canceled', 'cleared'])
            ->whereNotNull('expire_jdate')->get()
            ->filter(fn ($o) => ($d = $o->daysToExpire()) !== null && $d <= 30)
            ->sortBy(fn ($o) => $o->daysToExpire());

        return view('ntsw.index', [
            'orders' => $orders,
            'expiring' => $expiring,
            'subsystems' => self::SUBSYSTEMS,
            'stats' => [
                'open' => NtswOrder::whereNotIn('status', ['closed', 'canceled'])->count(),
                'import' => NtswOrder::where('kind', 'import')->count(),
                'export' => NtswOrder::where('kind', 'export')->count(),
                'currency_pending' => NtswCurrencyOp::where('status', 'pending')->count(),
            ],
            'nextNo' => NtswOrder::nextFileNo(),
        ]);
    }

    public function store(Request $r)
    {
        $data = $this->validated($r);
        $data['file_no'] = NtswOrder::nextFileNo();
        $data['created_by'] = $r->user()?->id;
        $order = NtswOrder::create($data);
        AuditLogger::created($order);
        return redirect()->route('ntsw.show', $order)
            ->with('ok', "پرونده {$order->file_no} ({$order->kindLabel()}) ایجاد شد — اقلام، مجوزها و عملیات را تکمیل کنید.");
    }

    public function show(NtswOrder $order)
    {
        return view('ntsw.show', [
            'order' => $order->load(['items', 'licenses', 'currencyOps', 'customsOps', 'creator']),
            'commonLicenses' => self::COMMON_LICENSES,
        ]);
    }

    public function update(Request $r, NtswOrder $order)
    {
        $original = $order->getOriginal();
        $order->fill($this->validated($r))->save();
        AuditLogger::updated($order, $original);
        return back()->with('ok', 'پرونده به‌روزرسانی شد.');
    }

    /** تغییر مرحله گردش کار (جلو/عقب/ابطال) */
    public function setStatus(Request $r, NtswOrder $order)
    {
        $r->validate(['status' => 'required|in:' . implode(',', array_merge(array_keys(NtswOrder::FLOW), ['canceled']))]);
        $original = $order->getOriginal();
        $order->update(['status' => $r->status]);
        AuditLogger::updated($order, $original);
        return back()->with('ok', 'مرحله پرونده به «' . $order->statusLabel() . '» تغییر کرد.');
    }

    /** ثبت تمدید اعتبار ثبت سفارش */
    public function extend(Request $r, NtswOrder $order)
    {
        $r->validate(['expire_jdate' => 'required|string|max:12']);
        $order->update(['expire_jdate' => $this->normJdate($r->expire_jdate), 'extensions' => $order->extensions + 1]);
        return back()->with('ok', "تمدید شماره {$order->extensions} ثبت شد — اعتبار جدید تا {$order->expire_jdate}.");
    }

    public function destroy(NtswOrder $order)
    {
        AuditLogger::deleted($order);
        $order->delete();
        return redirect()->route('ntsw.index')->with('ok', 'پرونده حذف شد.');
    }

    /* ---------------- اقلام کالا ---------------- */

    public function addItem(Request $r, NtswOrder $order)
    {
        $d = $r->validate([
            'title' => 'required|string|max:250',
            'hs_code' => 'nullable|string|max:12',
            'stuff_code' => 'nullable|digits:13',
            'qty' => 'required|numeric|min:0.001',
            'unit' => 'nullable|string|max:30',
            'unit_price' => 'required|numeric|min:0',
        ], [], ['title' => 'شرح کالا', 'qty' => 'مقدار', 'unit_price' => 'فی ارزی']);
        $d['order_id'] = $order->id;
        $d['total_price'] = round($d['qty'] * $d['unit_price'], 2);
        NtswOrderItem::create($d);
        $order->update(['total_value' => $order->items()->sum('total_price')]);
        return back()->with('ok', 'قلم کالا اضافه شد — ارزش کل پرونده به‌روزرسانی شد.');
    }

    public function removeItem(NtswOrder $order, NtswOrderItem $item)
    {
        abort_unless($item->order_id === $order->id, 404);
        $item->delete();
        $order->update(['total_value' => $order->items()->sum('total_price')]);
        return back()->with('ok', 'قلم کالا حذف شد.');
    }

    /* ---------------- مجوزها ---------------- */

    public function addLicense(Request $r, NtswOrder $order)
    {
        $d = $r->validate([
            'title' => 'required|string|max:150',
            'authority' => 'nullable|string|max:150',
            'number' => 'nullable|string|max:60',
            'issue_jdate' => 'nullable|string|max:12',
            'expire_jdate' => 'nullable|string|max:12',
            'status' => 'required|in:pending,issued,rejected,expired',
            'notes' => 'nullable|string|max:1000',
        ], [], ['title' => 'نوع مجوز']);
        $d['order_id'] = $order->id;
        $d['issue_jdate'] = $this->normJdate($d['issue_jdate'] ?? null);
        $d['expire_jdate'] = $this->normJdate($d['expire_jdate'] ?? null);
        NtswLicense::create($d);
        return back()->with('ok', 'مجوز ثبت شد.');
    }

    public function updateLicense(Request $r, NtswOrder $order, NtswLicense $license)
    {
        abort_unless($license->order_id === $order->id, 404);
        $r->validate(['status' => 'required|in:pending,issued,rejected,expired']);
        $license->update(['status' => $r->status, 'number' => $r->input('number', $license->number)]);
        return back()->with('ok', 'وضعیت مجوز به‌روزرسانی شد.');
    }

    public function removeLicense(NtswOrder $order, NtswLicense $license)
    {
        abort_unless($license->order_id === $order->id, 404);
        $license->delete();
        return back()->with('ok', 'مجوز حذف شد.');
    }

    /* ---------------- عملیات ارزی ---------------- */

    public function addCurrencyOp(Request $r, NtswOrder $order)
    {
        $d = $r->validate([
            'kind' => 'required|in:allocation,purchase,transfer',
            'amount' => 'required|numeric|min:0.01',
            'currency' => 'required|string|max:10',
            'rate' => 'nullable|numeric|min:0',
            'bank' => 'nullable|string|max:150',
            'ref_no' => 'nullable|string|max:60',
            'jdate' => 'nullable|string|max:12',
            'status' => 'required|in:pending,done,failed',
            'notes' => 'nullable|string|max:1000',
        ], [], ['amount' => 'مبلغ ارزی']);
        $d['order_id'] = $order->id;
        $d['jdate'] = $this->normJdate($d['jdate'] ?? null) ?: Jalalian::now()->format('Y/m/d');
        NtswCurrencyOp::create($d);
        return back()->with('ok', 'عملیات ارزی ثبت شد.');
    }

    public function removeCurrencyOp(NtswOrder $order, NtswCurrencyOp $op)
    {
        abort_unless($op->order_id === $order->id, 404);
        $op->delete();
        return back()->with('ok', 'عملیات ارزی حذف شد.');
    }

    /* ---------------- عملیات گمرکی ---------------- */

    public function addCustomsOp(Request $r, NtswOrder $order)
    {
        $d = $r->validate([
            'cottage_no' => 'nullable|string|max:30',
            'customs_name' => 'nullable|string|max:120',
            'declare_jdate' => 'nullable|string|max:12',
            'status' => 'required|in:declared,assessed,paid,cleared',
            'duties_amount' => 'nullable|numeric|min:0',
            'notes' => 'nullable|string|max:1000',
        ]);
        $d['order_id'] = $order->id;
        $d['declare_jdate'] = $this->normJdate($d['declare_jdate'] ?? null) ?: Jalalian::now()->format('Y/m/d');
        NtswCustomsOp::create($d);
        // ترخیص گمرکی = پیشروی خودکار مرحله پرونده
        if ($d['status'] === 'cleared' && !in_array($order->status, ['cleared', 'closed'])) {
            $order->update(['status' => 'cleared']);
        }
        return back()->with('ok', 'عملیات گمرکی ثبت شد.');
    }

    public function removeCustomsOp(NtswOrder $order, NtswCustomsOp $op)
    {
        abort_unless($op->order_id === $order->id, 404);
        $op->delete();
        return back()->with('ok', 'عملیات گمرکی حذف شد.');
    }

    /** ثبت رفع تعهد ارزی (بستن چرخه پرونده — الزام بانک مرکزی) */
    public function settleCommitment(Request $r, NtswOrder $order)
    {
        $order->update([
            'commitment_settled' => true,
            'commitment_settled_jdate' => Jalalian::now()->format('Y/m/d'),
            'status' => 'closed',
        ]);
        AuditLogger::created(new \App\Models\AppSetting(['key' => '__ntsw_settle_' . $order->id, 'value' => 'settled']));
        return back()->with('ok', "رفع تعهد ارزی پرونده {$order->file_no} ثبت و پرونده مختومه شد.");
    }

    /* ---------------- تجارت داخلی NTSW (v5.10) ---------------- */

    public function domestic(Request $r)
    {
        $q = \App\Models\NtswDomesticDoc::query();
        if ($r->filled('kind')) $q->where('kind', $r->kind);
        if ($r->filled('status')) $q->where('status', $r->status);
        if ($r->filled('search')) {
            $s = trim($r->search);
            $q->where(fn ($w) => $w->where('doc_no', 'like', "%$s%")->orWhere('party_name', 'like', "%$s%")
                ->orWhere('goods_desc', 'like', "%$s%")->orWhere('ntsw_ref', 'like', "%$s%"));
        }
        return view('ntsw.domestic', [
            'docs' => $q->orderByDesc('id')->paginate(25)->withQueryString(),
            'nextNo' => \App\Models\NtswDomesticDoc::nextDocNo(),
            'stats' => [
                'total' => \App\Models\NtswDomesticDoc::count(),
                'registered' => \App\Models\NtswDomesticDoc::whereIn('status', ['registered', 'confirmed'])->count(),
                'month_amount' => (int) \App\Models\NtswDomesticDoc::where('jdate', 'like', Jalalian::now()->format('Y/m') . '%')->sum('amount'),
            ],
        ]);
    }

    public function storeDomestic(Request $r)
    {
        $d = $r->validate([
            'kind' => 'required|in:sale_invoice,ownership_transfer,location_transfer,purchase_confirm',
            'ntsw_ref' => 'nullable|string|max:40',
            'party_name' => 'nullable|string|max:180',
            'party_national_id' => 'nullable|string|max:14',
            'goods_desc' => 'required|string|max:300',
            'stuff_code' => 'nullable|digits:13',
            'qty' => 'nullable|numeric|min:0',
            'unit' => 'nullable|string|max:30',
            'amount' => 'nullable|numeric|min:0',
            'warehouse' => 'nullable|string|max:150',
            'jdate' => 'nullable|string|max:12',
            'status' => 'required|in:draft,registered,confirmed,rejected',
            'notes' => 'nullable|string|max:1000',
        ], [], ['goods_desc' => 'شرح کالا']);
        $d['doc_no'] = \App\Models\NtswDomesticDoc::nextDocNo();
        $d['jdate'] = $this->normJdate($d['jdate'] ?? null) ?: Jalalian::now()->format('Y/m/d');
        $d['created_by'] = $r->user()?->id;
        $doc = \App\Models\NtswDomesticDoc::create($d);
        AuditLogger::created($doc);
        return back()->with('ok', "سند تجارت داخلی {$doc->doc_no} ({$doc->kindLabel()}) ثبت شد.");
    }

    public function updateDomesticStatus(Request $r, \App\Models\NtswDomesticDoc $doc)
    {
        $r->validate(['status' => 'required|in:draft,registered,confirmed,rejected']);
        $doc->update(['status' => $r->status, 'ntsw_ref' => $r->input('ntsw_ref', $doc->ntsw_ref)]);
        return back()->with('ok', 'وضعیت سند به «' . $doc->statusLabel() . '» تغییر کرد.');
    }

    public function destroyDomestic(\App\Models\NtswDomesticDoc $doc)
    {
        AuditLogger::deleted($doc);
        $doc->delete();
        return back()->with('ok', 'سند تجارت داخلی حذف شد.');
    }

    /* ---------------- کارگزاری NTSW (v5.13) ---------------- */

    /** همگام‌سازی وضعیت پرونده با سرویس کارگزاری (شبیه‌سازی تا دریافت دسترسی رسمی) */
    public function syncApi(NtswOrder $order)
    {
        $res = \App\Services\NtswApiClient::syncOrder($order);
        if (!$res['ok']) {
            return back()->with('err', 'استعلام ناموفق: ' . ($res['data']['error'] ?? 'خطای سرویس'));
        }
        $tag = !empty($res['simulated']) ? ' (شبیه‌سازی — پس از تفاهم‌نامه کارگزاری صمت واقعی می‌شود)' : '';
        return back()->with('ok', 'وضعیت از سرویس کارگزاری استعلام و همگام شد' . $tag . ' — وضعیت: ' . ($res['data']['statusFa'] ?? $res['data']['status'] ?? '—'));
    }

    /** تنظیمات سرویس کارگزاری */
    public function apiSettings()
    {
        $vals = [];
        foreach (array_keys(\App\Services\NtswApiClient::SETTING_KEYS) as $k) $vals[$k] = (string) \App\Models\AppSetting::get($k, '');
        return view('ntsw.api-settings', [
            'keys' => \App\Services\NtswApiClient::SETTING_KEYS,
            'vals' => $vals,
            'logs' => \App\Models\NtswApiLog::orderByDesc('id')->limit(30)->get(),
        ]);
    }

    public function saveApiSettings(Request $r)
    {
        foreach (array_keys(\App\Services\NtswApiClient::SETTING_KEYS) as $k) {
            \App\Models\AppSetting::set($k, trim((string) $r->input($k, '')));
        }
        return back()->with('ok', 'تنظیمات کارگزاری ذخیره شد.');
    }

    /* ---------------- helpers ---------------- */

    private function validated(Request $r): array
    {
        $data = $r->validate([
            'kind' => 'required|in:import,export',
            'order_no' => 'nullable|string|max:20',
            'goods_summary' => 'required|string|max:300',
            'hs_code' => 'nullable|string|max:12',
            'origin_country' => 'nullable|string|max:80',
            'currency' => 'required|string|max:10',
            'total_value' => 'nullable|numeric|min:0',
            'currency_source' => 'nullable|in:nima,bank,personal,export_revenue',
            'operating_bank' => 'nullable|string|max:120',
            'target_customs' => 'nullable|string|max:120',
            'register_jdate' => 'nullable|string|max:12',
            'expire_jdate' => 'nullable|string|max:12',
            // v5.10 — انطباق کامل NTSW: پروفرما + فروشنده خارجی + اینکوترمز + مهلت رفع تعهد
            'proforma_no' => 'nullable|string|max:40',
            'proforma_jdate' => 'nullable|string|max:12',
            'seller_name' => 'nullable|string|max:180',
            'seller_id_ntsw' => 'nullable|string|max:10',
            'seller_country' => 'nullable|string|max:80',
            'incoterm' => 'nullable|in:EXW,FCA,FOB,CFR,CIF,CPT,CIP,DAP,DPU,DDP',
            'commitment_deadline_jdate' => 'nullable|string|max:12',
            'notes' => 'nullable|string|max:3000',
        ], [], ['goods_summary' => 'شرح کالا', 'kind' => 'نوع پرونده']);
        $data['register_jdate'] = $this->normJdate($data['register_jdate'] ?? null);
        $data['expire_jdate'] = $this->normJdate($data['expire_jdate'] ?? null);
        $data['proforma_jdate'] = $this->normJdate($data['proforma_jdate'] ?? null);
        $data['commitment_deadline_jdate'] = $this->normJdate($data['commitment_deadline_jdate'] ?? null);
        return $data;
    }

    private function normJdate(?string $j): ?string
    {
        $j = \App\Services\AttendanceImportService::normalizeDigits(trim((string) $j));
        if ($j === '') return null;
        return preg_match('#^\d{4}/\d{1,2}/\d{1,2}$#', str_replace('-', '/', $j)) ? str_replace('-', '/', $j) : null;
    }
}
