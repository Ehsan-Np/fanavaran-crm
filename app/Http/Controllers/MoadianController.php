<?php

namespace App\Http\Controllers;

use App\Models\AppSetting;
use App\Models\Customer;
use App\Models\MoadianInvoice;
use App\Models\MoadianInvoiceItem;
use App\Models\MoadianLog;
use App\Services\AuditLogger;
use App\Services\Moadian\MoadianCrypto;
use App\Services\Moadian\MoadianService;
use Illuminate\Http\Request;
use Morilog\Jalali\Jalalian;

/**
 * سامانه مودیان (پایانه‌های فروشگاهی و صورتحساب الکترونیکی) —
 * صدور، ویرایش پیش‌نویس، ارسال به سازمان امور مالیاتی، استعلام وضعیت،
 * و صورتحساب‌های ارجاعی: اصلاحی (ins=2)، ابطالی (ins=3)، برگشت از فروش (ins=4)
 */
class MoadianController extends Controller
{
    /* ================= فهرست ================= */

    public function index(Request $r)
    {
        $q = MoadianInvoice::with(['customer', 'items'])->latest();

        if ($r->filled('status')) $q->where('status', $r->status);
        if ($r->filled('ins'))    $q->where('ins', (int) $r->ins);
        if ($r->filled('search')) {
            $s = trim($r->search);
            $q->where(fn ($w) => $w->where('taxid', 'like', "%$s%")->orWhere('buyer_name', 'like', "%$s%")->orWhere('inno', 'like', "%$s%"));
        }

        $stats = [
            'total'     => MoadianInvoice::count(),
            'draft'     => MoadianInvoice::where('status', 'draft')->count(),
            'sent'      => MoadianInvoice::where('status', 'sent')->count(),
            'confirmed' => MoadianInvoice::where('status', 'confirmed')->count(),
            'failed'    => MoadianInvoice::where('status', 'failed')->count(),
            'month_sum' => (float) MoadianInvoice::where('status', '!=', 'draft')->whereIn('ins', [1, 2])
                ->where('jdate', 'like', Jalalian::now()->format('Y/m') . '%')->sum('tbill'),
        ];

        return view('moadian.index', [
            'invoices'   => $q->paginate(25)->withQueryString(),
            'stats'      => $stats,
            'customers'  => Customer::where('active', 1)->orderBy('name')->get(),
            'settings'   => MoadianService::settings(),
            'configured' => MoadianService::isConfigured(),
            'units'      => MoadianInvoiceItem::UNITS,
        ]);
    }

    /* ================= ایجاد پیش‌نویس ================= */

    public function store(Request $r)
    {
        $data = $this->validateInvoice($r);

        $inv = MoadianInvoice::create([
            'inty'      => (int) $data['inty'],
            'inp'       => (int) $data['inp'],
            'ins'       => 1,
            'setm'      => (int) $data['setm'],
            'indatim'   => now(),
            'jdate'     => Jalalian::now()->format('Y/m/d'),
            'customer_id' => $data['customer_id'] ?? null,
            'buyer_name'  => $data['buyer_name'] ?? null,
            'tob'       => $data['tob'] ?? null,
            'bid'       => $data['bid'] ?? null,
            'tinb'      => $data['tinb'] ?? null,
            'bpc'       => $data['bpc'] ?? null,
            'notes'     => $data['notes'] ?? null,
            'created_by' => optional(auth()->user())->personnel_id,
        ]);

        $this->saveItems($inv, $r->input('items', []));
        AuditLogger::created($inv);

        return redirect()->route('moadian.show', $inv)->with('ok', 'پیش‌نویس صورتحساب ساخته شد — پس از کنترل نهایی، «ارسال به سامانه مودیان» را بزنید.');
    }

    /* ================= مشاهده ================= */

    public function show(MoadianInvoice $invoice)
    {
        $invoice->load(['items', 'customer', 'creator', 'reference', 'children', 'logs']);
        return view('moadian.show', [
            'inv'        => $invoice,
            'customers'  => Customer::where('active', 1)->orderBy('name')->get(),
            'units'      => MoadianInvoiceItem::UNITS,
            'settings'   => MoadianService::settings(),
            'configured' => MoadianService::isConfigured(),
        ]);
    }

    /* ================= ویرایش (فقط پیش‌نویس/خطادار) ================= */

    public function update(Request $r, MoadianInvoice $invoice)
    {
        abort_unless($invoice->isEditable(), 422,
            'صورتحساب ارسال‌شده قابل ویرایش نیست — طبق قانون، برای تغییرات باید صورتحساب اصلاحی/برگشت از فروش/ابطالی صادر کنید.');

        $original = $invoice->getOriginal();
        $data = $this->validateInvoice($r);

        $invoice->update([
            'inty'  => (int) $data['inty'],
            'inp'   => (int) $data['inp'],
            'setm'  => (int) $data['setm'],
            'customer_id' => $data['customer_id'] ?? null,
            'buyer_name'  => $data['buyer_name'] ?? null,
            'tob'   => $data['tob'] ?? null,
            'bid'   => $data['bid'] ?? null,
            'tinb'  => $data['tinb'] ?? null,
            'bpc'   => $data['bpc'] ?? null,
            'notes' => $data['notes'] ?? null,
        ]);

        $invoice->items()->delete();
        $this->saveItems($invoice, $r->input('items', []));
        AuditLogger::updated($invoice, $original);

        return back()->with('ok', 'صورتحساب ویرایش شد.');
    }

    public function destroy(MoadianInvoice $invoice)
    {
        abort_unless($invoice->status === 'draft', 422, 'فقط پیش‌نویس قابل حذف است — برای صورتحساب ارسال‌شده، صورتحساب ابطالی صادر کنید.');
        AuditLogger::deleted($invoice);
        $invoice->delete();
        return redirect()->route('moadian.index')->with('ok', 'پیش‌نویس حذف شد.');
    }

    /* ================= ارسال به سازمان ================= */

    public function send(MoadianInvoice $invoice)
    {
        abort_unless(in_array($invoice->status, ['draft', 'failed']), 422, 'این صورتحساب قبلاً ارسال شده است.');
        abort_unless($invoice->items()->count() > 0, 422, 'صورتحساب بدون ردیف کالا/خدمت قابل ارسال نیست.');

        // ابطالی باید مرجع داشته باشد
        if (in_array((int) $invoice->ins, [2, 3, 4]) && !$invoice->irtaxid) {
            return back()->with('err', 'صورتحساب ارجاعی بدون شماره مالیاتی مرجع (irtaxid) قابل ارسال نیست.');
        }

        $invoice->recalcTotals();
        $res = MoadianService::sendInvoice($invoice, $invoice->status === 'failed');

        if (!$res['ok']) return back()->with('err', 'ارسال ناموفق: ' . $res['error']);

        $msg = isset($res['simulated']) && $res['simulated']
            ? 'صورتحساب در حالت شبیه‌سازی پردازش شد (شماره مالیاتی: ' . $invoice->fresh()->taxid . '). برای ارسال واقعی، حالت را در تنظیمات به «واقعی» تغییر دهید.'
            : 'صورتحساب به سامانه مودیان ارسال شد — شناسه پیگیری: ' . ($res['uid'] ?? '');
        return back()->with('ok', $msg);
    }

    /** استعلام وضعیت */
    public function inquiry(MoadianInvoice $invoice)
    {
        $res = MoadianService::inquiry($invoice);
        if (!$res['ok']) return back()->with('err', $res['error']);
        return back()->with('ok', 'وضعیت صورتحساب: ' . $res['status'] . (isset($res['simulated']) ? ' (شبیه‌سازی)' : ''));
    }

    /* ================= صورتحساب‌های ارجاعی ================= */

    /**
     * ساخت صورتحساب ارجاعی از روی مرجع:
     *  kind=2 اصلاحی — کپی کامل قابل ویرایش
     *  kind=3 ابطالی — کپی مطابق مرجع (طبق قاعده: نوع/الگو مطابق مرجع + irtaxid)
     *  kind=4 برگشت از فروش — کپی قابل ویرایش (اقلام فروخته‌شده منهای برگشتی)
     */
    public function createReferral(Request $r, MoadianInvoice $invoice)
    {
        $kind = (int) $r->validate(['kind' => 'required|in:2,3,4'])['kind'];

        abort_unless(in_array($invoice->status, ['sent', 'confirmed']), 422, 'صورتحساب مرجع باید ارسال‌شده/تاییدشده باشد.');
        abort_unless($invoice->taxid, 422, 'صورتحساب مرجع شماره مالیاتی ندارد.');

        // قواعد قانونی
        if ((int) $invoice->ins === 3) {
            return back()->with('err', 'صورتحساب ابطالی قابل اصلاح/ابطال مجدد نیست.');
        }
        if ($kind === 2 && (int) $invoice->ins === 4) {
            return back()->with('err', 'صورتحساب برگشت از فروش قابل اصلاح نیست — در صورت نیاز ابطال کنید.');
        }
        $hasActiveChild = $invoice->children()->whereIn('status', ['sent', 'confirmed'])->where('ins', '!=', 4)->exists();
        if ($hasActiveChild && $kind !== 4) {
            return back()->with('err', 'برای این صورتحساب قبلاً سند ارجاعی صادر شده — مرجعِ اصلاح/ابطال باید آخرین صورتحساب زنجیره باشد.');
        }

        $new = $invoice->replicate([
            'taxid', 'inno', 'uid', 'reference_number', 'moadian_status', 'moadian_message', 'sent_at', 'simulated',
        ]);
        $new->ins = $kind;
        $new->irtaxid = $invoice->taxid;
        $new->reference_invoice_id = $invoice->id;
        $new->status = 'draft';
        $new->indatim = now();
        $new->jdate = Jalalian::now()->format('Y/m/d');
        $new->created_by = optional(auth()->user())->personnel_id;
        $new->notes = trim(($invoice->notes ? $invoice->notes . ' | ' : '') . 'مرجع: ' . $invoice->taxid);
        $new->save();

        foreach ($invoice->items as $it) {
            $row = $it->replicate();
            $row->invoice_id = $new->id;
            $row->save();
        }
        $new->recalcTotals();
        AuditLogger::created($new);

        $labels = [2 => 'اصلاحی', 3 => 'ابطالی', 4 => 'برگشت از فروش'];
        $hint = $kind === 3
            ? 'صورتحساب ابطالی عیناً مطابق مرجع است — مستقیماً ارسال کنید.'
            : ($kind === 4
                ? 'اقلام را ویرایش کنید: مقدار هر ردیف = فروخته‌شده منهای برگشتی.'
                : 'تغییرات موردنظر (مبلغ/تعداد/روش تسویه) را اعمال و سپس ارسال کنید.');

        return redirect()->route('moadian.show', $new)->with('ok', "صورتحساب {$labels[$kind]} از روی مرجع ساخته شد. {$hint}");
    }

    /* ================= چاپ ================= */

    public function printView(MoadianInvoice $invoice)
    {
        $invoice->load(['items', 'customer', 'reference']);
        return view('moadian.print', ['inv' => $invoice, 'settings' => MoadianService::settings()]);
    }

    /* ================= تنظیمات ================= */

    public function settings()
    {
        return view('moadian.settings', [
            'settings' => MoadianService::settings(),
            'lastSerial' => (int) AppSetting::get('moadian_last_serial', 0),
            'logs'     => MoadianLog::latest()->limit(30)->get(),
        ]);
    }

    public function saveSettings(Request $r)
    {
        $data = $r->validate([
            'moadian_fiscal_id'     => 'nullable|string|max:10',
            'moadian_economic_code' => 'nullable|string|max:20',
            'moadian_base_url'      => 'nullable|url',
            'moadian_mode'          => 'required|in:simulate,real',
            'moadian_default_vat'   => 'required|numeric|min:0|max:100',
            'moadian_payroll_sstid' => 'nullable|digits:13',
            'moadian_private_key'   => 'nullable|string',
            'moadian_certificate'   => 'nullable|string',
            'private_key_file'      => 'nullable|file|max:64',
            'certificate_file'      => 'nullable|file|max:128',
        ]);

        // کلید خصوصی: از فایل یا متن
        if ($r->hasFile('private_key_file')) {
            $data['moadian_private_key'] = file_get_contents($r->file('private_key_file')->getRealPath());
        }
        if ($r->hasFile('certificate_file')) {
            $data['moadian_certificate'] = file_get_contents($r->file('certificate_file')->getRealPath());
        }

        // اعتبارسنجی کلید در صورت ثبت
        if (!empty($data['moadian_private_key'])) {
            $v = MoadianCrypto::validateKeyPair($data['moadian_private_key']);
            if (!$v['ok']) return back()->with('err', 'کلید خصوصی نامعتبر: ' . $v['msg']);
        }

        // حالت واقعی بدون پیکربندی کامل مجاز نیست
        $fiscal = strtoupper(trim($data['moadian_fiscal_id'] ?? AppSetting::get('moadian_fiscal_id', '')));
        $priv   = $data['moadian_private_key'] ?? AppSetting::get('moadian_private_key', '');
        if ($data['moadian_mode'] === 'real' && ($fiscal === '' || trim($priv) === '')) {
            return back()->with('err', 'برای حالت واقعی، شناسه یکتای حافظه مالیاتی و کلید خصوصی هر دو الزامی‌اند.');
        }

        foreach (['moadian_fiscal_id' => $fiscal,
                  'moadian_economic_code' => trim($data['moadian_economic_code'] ?? ''),
                  'moadian_base_url' => $data['moadian_base_url'] ?? MoadianService::BASE_URL,
                  'moadian_mode' => $data['moadian_mode'],
                  'moadian_default_vat' => $data['moadian_default_vat'],
                  'moadian_payroll_sstid' => $data['moadian_payroll_sstid'] ?? '1000000000019'] as $k => $v) {
            AppSetting::set($k, $v);
        }
        if (isset($data['moadian_private_key']) && trim($data['moadian_private_key']) !== '') {
            AppSetting::set('moadian_private_key', $data['moadian_private_key']);
        }
        if (isset($data['moadian_certificate']) && trim($data['moadian_certificate']) !== '') {
            AppSetting::set('moadian_certificate', $data['moadian_certificate']);
        }

        return back()->with('ok', 'تنظیمات سامانه مودیان ذخیره شد.');
    }

    /** آزمون اتصال گام‌به‌گام */
    public function testConnection()
    {
        $result = MoadianService::testConnection();
        return back()->with('moadian_test', $result['steps']);
    }

    /* ================= کمکی ================= */

    private function validateInvoice(Request $r): array
    {
        return $r->validate([
            'inty'        => 'required|in:1,2',
            'inp'         => 'required|in:1,2,3,4,5,6,7',
            'setm'        => 'required|in:1,2,3',
            'customer_id' => 'nullable|exists:customers,id',
            'buyer_name'  => 'nullable|string|max:200',
            'tob'         => 'nullable|in:1,2,3,4',
            'bid'         => 'nullable|string|max:20',
            'tinb'        => 'nullable|string|max:20',
            'bpc'         => 'nullable|string|max:15',
            'notes'       => 'nullable|string|max:2000',
            'items'       => 'required|array|min:1',
            'items.*.sstid' => 'required|digits:13',
            'items.*.sstt'  => 'required|string|max:250',
            'items.*.mu'    => 'required|string|max:8',
            'items.*.am'    => 'required|numeric|min:0.0001',
            'items.*.fee'   => 'required|numeric|min:0',
            'items.*.dis'   => 'nullable|numeric|min:0',
            'items.*.vra'   => 'required|numeric|min:0|max:100',
        ], [
            'items.required' => 'حداقل یک ردیف کالا/خدمت الزامی است.',
            'items.*.sstid.digits' => 'شناسه کالا/خدمت باید دقیقاً ۱۳ رقم باشد (stuffid.tax.gov.ir).',
        ], ['buyer_name' => 'نام خریدار', 'bid' => 'کد/شناسه ملی خریدار', 'tinb' => 'شماره اقتصادی خریدار', 'bpc' => 'کدپستی خریدار']);
    }

    private function saveItems(MoadianInvoice $inv, array $items): void
    {
        foreach ($items as $row) {
            if (empty($row['sstid']) || empty($row['sstt'])) continue;
            $item = new MoadianInvoiceItem([
                'invoice_id' => $inv->id,
                'sstid' => preg_replace('/\D/', '', $row['sstid']),
                'sstt'  => $row['sstt'],
                'mu'    => $row['mu'] ?? '164',
                'am'    => (float) ($row['am'] ?? 1),
                'fee'   => (float) ($row['fee'] ?? 0),
                'dis'   => (float) ($row['dis'] ?? 0),
                'vra'   => (float) ($row['vra'] ?? MoadianService::settings()['default_vat']),
            ]);
            $item->computeAmounts();
            $item->save();
        }
        $inv->recalcTotals();

        // اگر خریدار از دفتر مشتریان انتخاب شده، اسنپ‌شات پر شود
        if ($inv->customer_id && !$inv->buyer_name) {
            $c = $inv->customer;
            $inv->update([
                'buyer_name' => $c->company_name ?: $c->name,
                'tob'  => $inv->tob ?: ($c->company_name ? 2 : 1),
                'bid'  => $inv->bid ?: $c->national_id,
                'tinb' => $inv->tinb ?: $c->economic_code,
            ]);
        }
    }
}
