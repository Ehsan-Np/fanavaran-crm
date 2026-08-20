<?php

namespace App\Http\Controllers;

use App\Models\AppSetting;
use App\Models\BankPayrollLetter;
use App\Models\BankPayrollLetterItem;
use App\Models\Payslip;
use App\Services\AuditLogger;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Morilog\Jalali\Jalalian;

/**
 * ═══════════════════════════════════════════════════════════════
 *  نامه بانکی واریز حقوق (v5.6)
 * ═══════════════════════════════════════════════════════════════
 *  فرم رسمی «ریاست محترم بانک ...» برای برداشت از حساب شرکت و واریز
 *  حقوق پرسنل — با ۶ ستون (ردیف/نام/نام پدر/کدملی/شماره حساب/عنوان پرداخت)،
 *  جمع کل، امضاهای قابل فعال/غیرفعال (منابع انسانی/حسابداری/مدیرعامل+مهر)،
 *  بارکد اختصاصی هر ماه + نسخه آنلاین عمومی و ثبت پرداخت تکی/گروهی
 *  که وضعیت فیش حقوقی (paid) را هم همگام می‌کند.
 */
class BankPayrollLetterController extends Controller
{
    /** کلیدهای تنظیمات پیش‌فرض فرم (قابل شخصی‌سازی، در خود فرم هم قابل بازنویسی) */
    public const SETTING_KEYS = [
        'bankletter_bank_name'      => 'نام بانک',
        'bankletter_bank_branch'    => 'شعبه بانک',
        'bankletter_requester_name' => 'نام درخواست‌دهنده (صاحب امضای حساب)',
        'bankletter_account_no'     => 'شماره حساب شرکت (برداشت)',
    ];

    public function index(Request $r)
    {
        $now = Jalalian::now();
        $letters = BankPayrollLetter::with('items')->orderByDesc('year')->orderByDesc('month')->paginate(24);

        $defaults = [];
        foreach (self::SETTING_KEYS as $k => $label) $defaults[$k] = (string) AppSetting::get($k, '');

        $year = (int) $r->input('year', $now->getYear());
        $month = (int) $r->input('month', max(1, $now->getMonth() - 1));

        /* (v5.22) تفکیک شفاف پرسنل: برای چه کسانی نامه صادر شده و برای چه کسانی نشده —
         * مبنا: فیش‌های نهایی/پرداخت‌شده دوره انتخابی */
        $slips = Payslip::with('personnel')
            ->where('year', $year)->where('month', $month)
            ->whereIn('status', ['final', 'paid'])
            ->get()->filter(fn ($s) => $s->personnel)
            ->sortBy(fn ($s) => (int) $s->personnel->code)->values();
        $issuedPersonnelIds = BankPayrollLetterItem::whereHas('letter', fn ($q) => $q->where('year', $year)->where('month', $month))
            ->pluck('personnel_id')->unique();

        return view('bankletter.index', [
            'letters' => $letters,
            'defaults' => $defaults,
            'year' => $year,
            'month' => $month,
            'slips' => $slips,
            'issuedIds' => $issuedPersonnelIds,
        ]);
    }

    /** ساخت نامه یک ماه از روی فیش‌های حقوقی همان ماه —
     *  (v5.22) قابل شخصی‌سازی: «همه پرسنل» یا فقط «پرسنل انتخاب‌شده با چک‌مارک» */
    public function store(Request $r)
    {
        $data = $r->validate([
            'year' => 'required|integer|min:1390|max:1450',
            'month' => 'required|integer|min:1|max:12',
            'pay_jdate' => 'nullable|string|max:12',
            'bank_name' => 'required|string|max:120',
            'bank_branch' => 'nullable|string|max:120',
            'requester_name' => 'required|string|max:150',
            'account_no' => 'required|string|max:40',
            'pay_title' => 'nullable|string|max:120',
            'scope' => 'nullable|in:all,custom',
            'personnel_ids' => 'nullable|array',
            'personnel_ids.*' => 'integer',
        ], [], ['bank_name' => 'نام بانک', 'requester_name' => 'نام درخواست‌دهنده', 'account_no' => 'شماره حساب']);

        $scope = $data['scope'] ?? 'all';
        $selectedIds = collect($data['personnel_ids'] ?? [])->map(fn ($i) => (int) $i);
        if ($scope === 'custom' && $selectedIds->isEmpty()) {
            return back()->with('err', 'در حالت «انتخابی»، دست‌کم یک پرسنل را با چک‌مارک انتخاب کنید.');
        }

        $slips = Payslip::with('personnel')
            ->where('year', $data['year'])->where('month', $data['month'])
            ->whereIn('status', ['final', 'paid'])
            ->get()
            ->filter(fn ($s) => $s->personnel)
            ->when($scope === 'custom', fn ($c) => $c->filter(fn ($s) => $selectedIds->contains($s->personnel_id)))
            ->sortBy(fn ($s) => (int) $s->personnel->code)
            ->values();

        if ($slips->isEmpty()) {
            return back()->with('err', $scope === 'custom'
                ? 'برای پرسنل انتخاب‌شده فیش نهایی‌شده در این ماه یافت نشد.'
                : 'برای این ماه فیش حقوقی نهایی‌شده وجود ندارد — ابتدا حقوق ماه را از بخش «حقوق و دستمزد» محاسبه و نهایی کنید.');
        }

        // (v5.22) جلوگیری از صدور تکراری برای یک نفر در همان دوره — تفکیک شفاف صادرشده/نشده
        $already = BankPayrollLetterItem::whereHas('letter', fn ($q) => $q->where('year', $data['year'])->where('month', $data['month']))
            ->whereIn('personnel_id', $slips->pluck('personnel_id'))
            ->with('personnel')->get();
        if ($already->isNotEmpty()) {
            $names = $already->map(fn ($i) => $i->full_name)->unique()->take(5)->implode('، ');
            return back()->with('err', "برای این پرسنل در همین دوره قبلاً نامه بانکی صادر شده است: {$names}" . ($already->count() > 5 ? ' و...' : '') . ' — ابتدا آنها را از انتخاب خارج کنید یا نامه قبلی را حذف کنید.');
        }

        $monthName = Payslip::monthName((int) $data['month']);
        $letter = BankPayrollLetter::create([
            'letter_no' => BankPayrollLetter::nextNumber(),
            'year' => $data['year'], 'month' => $data['month'],
            'jdate' => Jalalian::now()->format('Y/m/d'),
            'pay_jdate' => ($data['pay_jdate'] ?? null) ?: Jalalian::now()->format('Y/m/d'),
            'bank_name' => $data['bank_name'],
            'bank_branch' => $data['bank_branch'] ?? '',
            'requester_name' => $data['requester_name'],
            'account_no' => $data['account_no'],
            'pay_title' => ($data['pay_title'] ?? null) ?: "حقوق {$monthName} ماه {$data['year']}",
            'scope' => $scope,
            'token' => Str::random(48),
            'created_by' => $r->user()?->id,
        ]);

        foreach ($slips as $s) {
            $p = $s->personnel;
            BankPayrollLetterItem::create([
                'letter_id' => $letter->id,
                'personnel_id' => $p->id,
                'payslip_id' => $s->id,
                'full_name' => $p->full_name,
                'father_name' => $p->father_name,
                'national_code' => $p->national_code,
                'bank_account' => $p->bank_account ?: $p->iban,
                'amount' => (int) $s->net_pay,
                'paid' => $s->status === 'paid',
            ]);
        }

        // تنظیمات ماندگار برای دفعات بعد
        AppSetting::set('bankletter_bank_name', $data['bank_name']);
        AppSetting::set('bankletter_bank_branch', $data['bank_branch'] ?? '');
        AppSetting::set('bankletter_requester_name', $data['requester_name']);
        AppSetting::set('bankletter_account_no', $data['account_no']);

        AuditLogger::created($letter);
        return redirect()->route('bankletter.show', $letter)
            ->with('ok', "نامه بانکی {$letter->letter_no} با {$slips->count()} پرسنل صادر شد — بارکد اختصاصی این ماه ساخته شد.");
    }

    public function show(BankPayrollLetter $letter)
    {
        return view('bankletter.show', [
            'letter' => $letter->load('items.personnel'),
        ]);
    }

    /** ویرایش سربرگ نامه (بانک/شعبه/درخواست‌دهنده/حساب/تاریخ/امضاها) */
    public function update(Request $r, BankPayrollLetter $letter)
    {
        $data = $r->validate([
            'pay_jdate' => 'nullable|string|max:12',
            'bank_name' => 'required|string|max:120',
            'bank_branch' => 'nullable|string|max:120',
            'requester_name' => 'required|string|max:150',
            'account_no' => 'required|string|max:40',
            'pay_title' => 'required|string|max:120',
            'show_sign_hr' => 'nullable|boolean',
            'show_sign_accounting' => 'nullable|boolean',
            'show_sign_ceo' => 'nullable|boolean',
        ]);
        $data['show_sign_hr'] = (bool) $r->input('show_sign_hr');
        $data['show_sign_accounting'] = (bool) $r->input('show_sign_accounting');
        $data['show_sign_ceo'] = (bool) $r->input('show_sign_ceo');

        $original = $letter->getOriginal();
        $letter->fill($data)->save();
        AuditLogger::updated($letter, $original);
        return back()->with('ok', 'مشخصات نامه بانکی به‌روزرسانی شد.');
    }

    /** ثبت پرداخت تکی: «حقوق پرداخت شد» برای یک نفر + همگام‌سازی فیش */
    public function payItem(Request $r, BankPayrollLetterItem $item)
    {
        $this->markPaid($item, $r->user()?->id, !$item->paid);
        $this->refreshLetterStatus($item->letter);
        return back()->with('ok', $item->paid
            ? "پرداخت حقوق «{$item->full_name}» ثبت شد و وضعیت فیش حقوقی به «پرداخت‌شده» تغییر کرد."
            : "پرداخت «{$item->full_name}» لغو شد (فیش به حالت نهایی برگشت).");
    }

    /** ثبت پرداخت گروهی: همه ردیف‌های پرداخت‌نشده یکجا */
    public function payAll(Request $r, BankPayrollLetter $letter)
    {
        $n = 0;
        foreach ($letter->items()->where('paid', false)->get() as $item) {
            $this->markPaid($item, $r->user()?->id, true);
            $n++;
        }
        $this->refreshLetterStatus($letter);
        return back()->with('ok', $n
            ? "پرداخت گروهی ثبت شد — {$n} نفر به «پرداخت‌شده» تغییر کرد و فیش‌های حقوقی همگام شدند."
            : 'همه ردیف‌ها قبلاً پرداخت شده‌اند.');
    }

    /** علامت ارائه‌شده به بانک */
    public function markSent(BankPayrollLetter $letter)
    {
        $letter->update(['status' => $letter->status === 'draft' ? 'sent' : $letter->status]);
        return back()->with('ok', 'نامه به وضعیت «ارائه‌شده به بانک» تغییر کرد.');
    }

    public function destroy(BankPayrollLetter $letter)
    {
        AuditLogger::deleted($letter);
        $letter->delete();
        return redirect()->route('bankletter.index')->with('ok', 'نامه بانکی حذف شد (فیش‌های حقوقی دست‌نخورده ماندند).');
    }

    /** (v5.26) خروجی اکسل نامه بانکی — همان ۶ ستون فرم رسمی + جمع کل */
    public function exportExcel(BankPayrollLetter $letter)
    {
        $letter->load('items');
        $monthName = Payslip::monthName($letter->month);

        $ss = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $sheet = $ss->getActiveSheet();
        $sheet->setRightToLeft(true);
        $sheet->setTitle("نامه بانکی {$letter->year}-{$letter->month}");

        // سربرگ اطلاعات نامه
        $sheet->fromArray(["نامه بانکی واریز حقوق — {$letter->pay_title}"], null, 'A1');
        $sheet->fromArray(["شماره نامه: {$letter->letter_no}", "تاریخ: {$letter->jdate}", "بانک: {$letter->bank_name}" . ($letter->bank_branch ? " — شعبه {$letter->bank_branch}" : ''), "حساب برداشت: {$letter->account_no}", "تاریخ واریز: {$letter->pay_jdate}"], null, 'A2');
        $sheet->mergeCells('A1:G1');
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(13);

        // جدول
        $sheet->fromArray(['ردیف', 'نام و نام خانوادگی', 'نام پدر', 'کد ملی', 'شماره حساب بانک', 'مبلغ (ریال)', 'عنوان پرداخت'], null, 'A4');
        $sheet->getStyle('A4:G4')->getFont()->setBold(true);
        $row = 5;
        foreach ($letter->items as $i => $it) {
            $sheet->fromArray([$i + 1, $it->full_name, $it->father_name ?: '', '', '', (int) $it->amount, $letter->pay_title], null, "A{$row}");
            // کد ملی و شماره حساب متنی — صفر ابتدایی حفظ شود
            $sheet->getCell("D{$row}")->setValueExplicit((string) $it->national_code, \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
            $sheet->getCell("E{$row}")->setValueExplicit((string) $it->bank_account, \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
            $row++;
        }
        $sheet->fromArray(['', 'جمع کل — ' . $letter->items->count() . ' نفر', '', '', '', $letter->totalAmount(), 'ریال'], null, "A{$row}");
        $sheet->getStyle("A{$row}:G{$row}")->getFont()->setBold(true);
        $sheet->getStyle("F5:F{$row}")->getNumberFormat()->setFormatCode('#,##0');
        foreach (range('A', 'G') as $c) $sheet->getColumnDimension($c)->setAutoSize(true);

        $path = storage_path("app/bankletter-{$letter->id}.xlsx");
        (new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($ss))->save($path);
        return response()->download($path, "نامه-بانکی-{$monthName}-{$letter->year}.xlsx")->deleteFileAfterSend();
    }

    /** (v5.26) دانلود مستقیم PDF نامه بانکی — همان قالب چاپی A4 با mPDF (فونت فارسی XB Riyaz) */
    public function exportPdf(BankPayrollLetter $letter)
    {
        $letter->load('items');
        $monthName = Payslip::monthName($letter->month);

        // قالب PDF اختصاصی جدول‌محور (mPDF از flexbox پشتیبانی نمی‌کند)
        $html = view('bankletter.pdf', [
            'letter' => $letter,
            'qr' => $this->qrDataUri($letter),
        ])->render();

        $mpdf = new \Mpdf\Mpdf([
            'mode' => 'utf-8', 'format' => 'A4',
            'margin_top' => 12, 'margin_bottom' => 12, 'margin_left' => 12, 'margin_right' => 12,
            'default_font' => 'xbriyaz',
            'directionality' => 'rtl',
            'autoScriptToLang' => true, 'autoLangToFont' => true,
            'tempDir' => storage_path('app/mpdf-tmp'),
        ]);
        $mpdf->WriteHTML($html);
        return response($mpdf->Output('', \Mpdf\Output\Destination::STRING_RETURN), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename*=UTF-8\'\'' . rawurlencode("نامه-بانکی-{$monthName}-{$letter->year}.pdf"),
        ]);
    }

    /** چاپ فرم رسمی A4 */
    public function printView(BankPayrollLetter $letter)
    {
        return view('bankletter.print', [
            'letter' => $letter->load('items'),
            'qr' => $this->qrDataUri($letter),
            'public' => false,
        ]);
    }

    /** نسخه آنلاین عمومی با اسکن بارکد — بدون لاگین، عین فرم چاپی */
    public function publicView(string $token)
    {
        $letter = BankPayrollLetter::where('token', $token)->firstOrFail();
        return view('bankletter.print', [
            'letter' => $letter->load('items'),
            'qr' => $this->qrDataUri($letter),
            'public' => true,
        ]);
    }

    /* ---------------- helpers ---------------- */

    private function markPaid(BankPayrollLetterItem $item, ?int $userId, bool $paid): void
    {
        $item->update([
            'paid' => $paid,
            'paid_at' => $paid ? now() : null,
            'paid_jdt' => $paid ? Jalalian::now()->format('Y/m/d H:i') : null,
            'paid_by' => $paid ? $userId : null,
        ]);
        // همگام‌سازی وضعیت فیش حقوقی (ثبت تسویه حقوق)
        if ($item->payslip_id && ($slip = Payslip::find($item->payslip_id))) {
            $slip->update(['status' => $paid ? 'paid' : 'final']);
        }
    }

    private function refreshLetterStatus(BankPayrollLetter $letter): void
    {
        $letter->refresh()->load('items');
        if ($letter->items->count() && $letter->items->every(fn ($i) => $i->paid)) {
            $letter->update(['status' => 'paid']);
        } elseif ($letter->status === 'paid') {
            $letter->update(['status' => 'sent']);
        }
    }

    private function qrDataUri(BankPayrollLetter $letter): string
    {
        $url = route('bankletter.public', $letter->token);
        $options = new QROptions(['outputBase64' => true, 'scale' => 4, 'quietzoneSize' => 1]);
        return (new QRCode($options))->render($url);
    }
}
