<?php

namespace App\Http\Controllers;

use App\Models\Contract;
use App\Models\ContractTemplate;
use App\Models\LeaveRequest;
use App\Models\Payslip;
use App\Models\Personnel;
use App\Models\SignatureRequest;
use App\Services\NotificationService;
use Illuminate\Http\Request;
use Morilog\Jalali\Jalalian;

class ContractController extends Controller
{
    public function index(Request $r)
    {
        $q = Contract::with('personnel');
        if ($r->filled('status')) $q->where('status', $r->status);
        if ($r->filled('personnel_id')) $q->where('personnel_id', $r->personnel_id);

        return view('contracts.index', [
            'contracts' => $q->orderByDesc('id')->paginate(20)->withQueryString(),
            'personnel' => Personnel::where('status', 'active')->orderByRaw('CAST(code AS INTEGER) ASC')->get(),
            'signatures' => SignatureRequest::with('personnel')->orderByDesc('id')->limit(30)->get(),
            'templates' => ContractTemplate::orderByDesc('is_default')->get(),
            'variables' => ContractTemplate::variables(),
        ]);
    }

    public function store(Request $r)
    {
        $r->validate([
            'personnel_id' => 'required|exists:personnel,id',
            'title' => 'required|string|max:200',
            'body' => 'nullable|string',
            'template_id' => 'nullable|exists:contract_templates,id',
            'monthly_wage' => 'nullable|numeric|min:0',
        ]);
        $body = $r->body;
        if (!$r->filled('template_id') && (!$r->filled('body') || trim((string)$r->body) === '')) {
            return back()->withErrors(['body' => 'یا قالب انتخاب کنید یا متن دستی بنویسید.'])->withInput();
        }
        $isHtml = false;
        // اگر قالب انتخاب شده و متن دستی خالی است، از قالب استفاده کن
        if ($r->filled('template_id')) {
            $tpl = ContractTemplate::find($r->template_id);
            if ($tpl && (!$r->filled('body') || trim(strip_tags($r->body)) === '')) {
                $body = $tpl->body;
            }
            $isHtml = true;
        }
        if ($r->boolean('is_html')) $isHtml = true;
        $person = Personnel::findOrFail($r->personnel_id);
        // جایگذاری خودکار متغیرها با اطلاعات واقعی پرسنل
        $start = $this->jToC($r->start_jdate);
        $end = $this->jToC($r->end_jdate);
        $duration = ($start && $end) ? ($start->diffInDays($end) + 1) : '';
        $contractNo = $r->filled('contract_no') ? $r->contract_no : \Morilog\Jalali\Jalalian::now()->getYear() . '/' . str_pad((Contract::count() + 1), 3, '0', STR_PAD_LEFT);
        $body = ContractTemplate::render($body, $person, [
            '{شروع_قرارداد}' => $r->start_jdate ?: '.........',
            '{پایان_قرارداد}' => $r->end_jdate ?: '.........',
            '{مدت_قرارداد}' => (string)($duration ?: '.........'),
            '{حقوق_ماهانه}' => $r->filled('monthly_wage') ? number_format((float)$r->monthly_wage) : '.........',
            '{شماره_قرارداد}' => $contractNo,
        ]);
        $contract = Contract::create([
            'personnel_id' => $r->personnel_id,
            'title' => $r->title,
            'contract_no' => $contractNo,
            'template_id' => $r->template_id ?: null,
            'is_html' => $isHtml,
            'body' => $body,
            'start_date' => $this->jToC($r->start_jdate),
            'end_date' => $this->jToC($r->end_jdate),
            'monthly_wage' => (float)$r->input('monthly_wage', 0),
            'status' => 'draft',
        ]);
        return back()->with('ok', 'قرارداد «' . $contract->title . '» ایجاد شد — حالا آن را برای امضا ارسال کنید.');
    }

    public function show(Contract $contract)
    {
        $contract->load('personnel.jobTitle', 'personnel.department', 'guarantors');
        return view('contracts.show', [
            'contract' => $contract,
            'templates' => ContractTemplate::orderByDesc('is_default')->get(),
            'variables' => ContractTemplate::variables(),
        ]);
    }

    /** مدیریت قالب‌های قرارداد */
    public function printView(Contract $contract)
    {
        return view('contracts.print', ['contract' => $contract->load('guarantors')]);
    }

    public function templates()
    {
        return view('contracts.templates', [
            'templates' => ContractTemplate::withCount([])->orderByDesc('is_default')->get(),
            'variables' => ContractTemplate::variables(),
        ]);
    }

    public function storeTemplate(Request $r)
    {
        $r->validate(['name' => 'required|string|max:200', 'body' => 'required|string']);
        if ($r->boolean('is_default')) ContractTemplate::query()->update(['is_default' => false]);
        ContractTemplate::updateOrCreate(
            ['id' => $r->input('template_id')],
            ['name' => $r->name, 'body' => $r->body, 'is_default' => $r->boolean('is_default')]
        );
        return back()->with('ok', 'قالب قرارداد ذخیره شد.');
    }

    public function destroyTemplate(ContractTemplate $template)
    {
        $template->delete();
        return back()->with('ok', 'قالب حذف شد.');
    }

    /** پیش‌نمایش قالب با اطلاعات یک پرسنل (AJAX) */
    public function previewTemplate(Request $r)
    {
        $r->validate(['template_id' => 'required|exists:contract_templates,id', 'personnel_id' => 'required|exists:personnel,id']);
        $tpl = ContractTemplate::findOrFail($r->template_id);
        $person = Personnel::findOrFail($r->personnel_id);
        $body = ContractTemplate::render($tpl->body, $person, [
            '{شروع_قرارداد}' => $r->input('start_jdate') ?: '.........',
            '{پایان_قرارداد}' => $r->input('end_jdate') ?: '.........',
            '{مدت_قرارداد}' => '.........',
            '{حقوق_ماهانه}' => '.........',
            '{شماره_قرارداد}' => '.........',
        ]);
        return response()->json(['body' => $body]);
    }

    public function update(Request $r, Contract $contract)
    {
        $r->validate(['title' => 'required|string|max:200', 'body' => 'required|string']);
        $contract->update([
            'title' => $r->title, 'contract_no' => $r->contract_no, 'body' => $r->body,
            'is_html' => $r->boolean('is_html', $contract->is_html),
            'start_date' => $this->jToC($r->start_jdate) ?? $contract->start_date,
            'end_date' => $this->jToC($r->end_jdate) ?? $contract->end_date,
            'monthly_wage' => (float)$r->input('monthly_wage', $contract->monthly_wage),
        ]);
        return back()->with('ok', 'قرارداد ویرایش شد.');
    }

    public function destroy(Contract $contract)
    {
        $contract->delete();
        return back()->with('ok', 'قرارداد حذف شد.');
    }

    /* ---------------- ارسال برای امضای پیامکی (قرارداد / فیش / مرخصی) ---------------- */

    public function sendForSignature(Request $r)
    {
        $r->validate([
            'signable_type' => 'required|in:contract,payslip,leave_request',
            'signable_id' => 'required|integer',
            'channels' => 'required|array|min:1',
        ]);

        [$personnel, $docTitle] = $this->resolveSignable($r->signable_type, (int)$r->signable_id);
        if (!$personnel) return back()->with('err', 'سند یافت نشد.');

        $sig = SignatureRequest::make($r->signable_type, (int)$r->signable_id, $personnel);
        $link = route('sign.show', $sig->token);

        $msg = "همکار گرامی {$personnel->full_name}\n{$docTitle} جهت مطالعه و امضای الکترونیک برای شما ارسال شد:\n{$link}\nشرکت فن آوران دریا";
        NotificationService::send($r->channels, $msg, NotificationService::recipientFromPersonnel($personnel), auth()->id());

        if ($r->signable_type === 'contract') {
            Contract::where('id', $r->signable_id)->update(['status' => 'sent']);
        }

        return back()->with('ok', "لینک امضا برای {$personnel->full_name} ارسال شد. (لینک: $link )");
    }

    /* ---------------- صفحه عمومی امضا (بدون لاگین — با توکن) ---------------- */

    public function showSignPage(string $token)
    {
        $sig = SignatureRequest::where('token', $token)->firstOrFail();
        return view('contracts.sign', [
            'sig' => $sig,
            'doc' => $sig->signable(),
            'personnel' => $sig->personnel,
        ]);
    }

    public function requestOtp(string $token)
    {
        $sig = SignatureRequest::where('token', $token)->where('status', 'pending')->firstOrFail();
        $code = $sig->newOtp();
        $p = $sig->personnel;
        $msg = "کد تایید امضای " . SignatureRequest::typeLabel($sig->signable_type) . ": {$code}\nاعتبار: ۱۰ دقیقه\nفن آوران دریا";
        NotificationService::send(['kavenegar'], $msg, NotificationService::recipientFromPersonnel($p), null);
        return back()->with('ok', 'کد تایید ۶ رقمی به شماره ' . substr($p->phone ?? '', 0, 4) . '***' . substr($p->phone ?? '', -3) . ' پیامک شد.' .
            (config('app.debug') ? " [حالت دمو — کد: {$code}]" : ''));
    }

    public function verifyOtp(Request $r, string $token)
    {
        $r->validate(['otp' => 'required|digits:6']);
        $sig = SignatureRequest::where('token', $token)->where('status', 'pending')->firstOrFail();

        if ($sig->otp_attempts >= 5) return back()->with('err', 'تعداد تلاش‌ها بیش از حد مجاز است. لینک جدید درخواست کنید.');
        if (!$sig->otp_code || now()->gt($sig->otp_expires_at)) return back()->with('err', 'کد منقضی شده — دوباره درخواست کد بدهید.');

        $sig->increment('otp_attempts');
        if ($r->otp !== $sig->otp_code) return back()->with('err', 'کد وارد شده صحیح نیست.');

        $p = $sig->personnel;
        $sig->update([
            'status' => 'signed', 'signed_at' => now(),
            'signed_ip' => $r->ip(), 'signed_phone' => $p->phone,
            // مهر خودکار تصویر امضا و اثر انگشت بارگذاری‌شده در پرونده پرسنل
            'stamped_signature' => (bool) $p->signature_image,
            'stamped_fingerprint' => (bool) $p->fingerprint_image,
        ]);
        if ($sig->signable_type === 'contract') {
            Contract::where('id', $sig->signable_id)->update(['status' => 'signed']);
        }
        if ($sig->signable_type === 'leave_request') {
            LeaveRequest::where('id', $sig->signable_id)->update(['status' => 'approved']);
        }
        if ($sig->signable_type === \App\Models\Settlement::class || $sig->signable_type === 'settlement') {
            \App\Models\Settlement::where('id', $sig->signable_id)->update(['status' => 'signed']);
        }

        // 🔔 اطلاع‌رسانی خودکار به مدیریت/حسابداری (ربات‌ها + پیامک — شماره‌های قابل تنظیم)
        \App\Services\ManagementNotifier::notify(
            'امضای سند',
            "پرسنل {$p->full_name} (کد {$p->code}) سند «" . SignatureRequest::typeLabel($sig->signable_type) . "» را با کد پیامکی امضا کرد."
            . ($p->signature_image ? ' (مهر امضا و اثرانگشت اعمال شد)' : '')
        );

        return back()->with('ok', 'سند با موفقیت امضا شد'
            . ($p->signature_image ? ' و تصویر امضا/اثرانگشت شما روی سند مهر گردید' : '')
            . '. تاریخ و ساعت امضا: ' . Jalalian::now()->format('Y/m/d H:i'));
    }

    public function rejectSign(string $token)
    {
        $sig = SignatureRequest::where('token', $token)->where('status', 'pending')->firstOrFail();
        $sig->update(['status' => 'rejected']);
        if ($sig->signable_type === 'contract') {
            Contract::where('id', $sig->signable_id)->update(['status' => 'rejected']);
        }
        return back()->with('ok', 'سند رد شد و به کارفرما اطلاع داده می‌شود.');
    }

    /* ---------------- helpers ---------------- */

    private function resolveSignable(string $type, int $id): array
    {
        return match ($type) {
            'contract' => (function () use ($id) {
                $c = Contract::with('personnel')->find($id);
                return $c ? [$c->personnel, 'قرارداد «' . $c->title . '»'] : [null, ''];
            })(),
            'payslip' => (function () use ($id) {
                $s = Payslip::with('personnel')->find($id);
                return $s ? [$s->personnel, 'فیش حقوقی ' . Payslip::monthName($s->month) . ' ' . $s->year] : [null, ''];
            })(),
            'leave_request' => (function () use ($id) {
                $l = LeaveRequest::with('personnel')->find($id);
                return $l ? [$l->personnel, 'فرم مرخصی'] : [null, ''];
            })(),
            default => [null, ''],
        };
    }

    private function jToC(?string $j)
    {
        if (!$j) return null;
        $j = str_replace(['۰','۱','۲','۳','۴','۵','۶','۷','۸','۹'], ['0','1','2','3','4','5','6','7','8','9'], trim($j));
        if (!preg_match('#^(\d{4})/(\d{1,2})/(\d{1,2})$#', $j, $m)) return null;
        try { return (new Jalalian((int)$m[1], (int)$m[2], (int)$m[3]))->toCarbon(); } catch (\Throwable) { return null; }
    }

    /* ═══ داور مرضی‌الطرفین (شرط داوری — ماده ۴۵۵ ق.آیین دادرسی مدنی) ═══ */
    public function saveArbitrator(Request $r, Contract $contract)
    {
        $data = $r->validate([
            'arbitrator_name' => 'nullable|string|max:120',
            'arbitrator_national' => 'nullable|string|max:20',
            'arbitrator_phone' => 'nullable|string|max:20',
            'arbitrator_address' => 'nullable|string|max:300',
            'arbitrator_notes' => 'nullable|string|max:2000',
        ], [], ['arbitrator_name' => 'نام داور', 'arbitrator_national' => 'کد ملی داور',
            'arbitrator_phone' => 'تلفن داور', 'arbitrator_address' => 'نشانی داور', 'arbitrator_notes' => 'شرح شرط داوری']);
        $contract->update($data);
        return back()->with('ok', 'اطلاعات داور مرضی‌الطرفین ذخیره شد.');
    }

    /* ═══ ضامنین و تضامین قرارداد ═══ */
    public function addGuarantor(Request $r, Contract $contract)
    {
        $data = $r->validate([
            'full_name' => 'required|string|max:120',
            'father_name' => 'nullable|string|max:100',
            'national_code' => 'nullable|string|max:20',
            'phone' => 'nullable|string|max:20',
            'relation' => 'nullable|string|max:60',
            'job' => 'nullable|string|max:100',
            'address' => 'nullable|string|max:300',
            'guarantee_type' => 'nullable|in:cheque,promissory,property,salary_cert,other',
            'doc_number' => 'nullable|string|max:60',
            'bank_name' => 'nullable|string|max:80',
            'amount' => 'nullable|numeric|min:0',
            'notes' => 'nullable|string|max:1000',
        ], [], ['full_name' => 'نام ضامن', 'national_code' => 'کد ملی', 'guarantee_type' => 'نوع تضمین',
            'doc_number' => 'شماره سند', 'amount' => 'مبلغ تضمین']);
        $data['amount'] = (int) ($data['amount'] ?? 0);
        $contract->guarantors()->create($data);
        return back()->with('ok', 'ضامن «' . $r->full_name . '» به قرارداد اضافه شد.');
    }

    public function removeGuarantor(\App\Models\ContractGuarantor $guarantor)
    {
        $name = $guarantor->full_name;
        $guarantor->delete();
        return back()->with('ok', 'ضامن «' . $name . '» حذف شد.');
    }
}