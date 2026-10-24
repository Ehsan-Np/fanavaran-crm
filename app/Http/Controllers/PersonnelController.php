<?php

namespace App\Http\Controllers;

use App\Models\Department;
use App\Models\JobTitle;
use App\Models\Personnel;
use App\Models\PersonnelDependent;
use App\Models\ShiftPattern;
use App\Services\ExcelService;
use Illuminate\Http\Request;
use Morilog\Jalali\Jalalian;

class PersonnelController extends Controller
{
    /** حافظه موقت تاریخ آخرین یادآوری ۶ماهه فرزندان (هنگام بازسازی لیست) */
    private array $reminderMemory = [];

    public function index(Request $r)
    {
        $q = Personnel::with(['department', 'jobTitle']);
        if ($r->filled('search')) {
            $s = $r->search;
            $q->where(fn($w) => $w->where('first_name', 'like', "%$s%")
                ->orWhere('last_name', 'like', "%$s%")
                ->orWhere('national_code', 'like', "%$s%")
                ->orWhere('code', 'like', "%$s%"));
        }
        if ($r->filled('department_id')) $q->where('department_id', $r->department_id);

        // تب «پرسنل ترک کار» — نمایش جدا با اسناد خاتمه (تسویه/استعفا/گواهی کار)
        $tab = $r->input('tab', 'active');
        if ($tab === 'terminated') {
            $q->where('status', 'inactive')->whereNotNull('termination_date');
        } else {
            $q->where('status', 'active');
        }

        // مرتب‌سازی عددی کد پرسنلی (کد ۲ قبل از کد ۱۰)
        $personnel = $q->orderByRaw('CAST(code AS INTEGER) ASC')->orderBy('code')
            ->paginate((int) \App\Services\Branding::get('pagination_per_page'))->withQueryString();
        return view('personnel.index', [
            'personnel' => $personnel,
            'departments' => Department::orderBy('name')->get(),
            'tab' => $tab,
            'terminatedCount' => Personnel::where('status', 'inactive')->whereNotNull('termination_date')->count(),
            'activeCount' => Personnel::where('status', 'active')->count(),
            // آخرین تسویه هر پرسنل ترک‌کار (برای دکمه‌های اسناد)
            'settlementsByPersonnel' => $tab === 'terminated'
                ? \App\Models\Settlement::whereIn('personnel_id', $personnel->pluck('id'))->get()->keyBy('personnel_id')
                : collect(),
        ]);
    }

    /** آپلود تصویر امضا و اثر انگشت پرسنل (برای مهر خودکار اسناد) */
    public function uploadSignature(Request $r, Personnel $person)
    {
        $r->validate([
            'signature_image' => 'nullable|image|mimes:png,jpg,jpeg|max:2048',
            'fingerprint_image' => 'nullable|image|mimes:png,jpg,jpeg|max:2048',
        ], [], ['signature_image' => 'تصویر امضا', 'fingerprint_image' => 'تصویر اثر انگشت']);

        $data = [];
        foreach (['signature_image', 'fingerprint_image'] as $f) {
            // داده بیومتریک (امضا/اثرانگشت) خارج از دیسک عمومی نگهداری می‌شود —
            // دسترسی فقط از مسیر امن /media با مجوز personnel.view/payroll.view
            if ($r->hasFile($f)) $data[$f] = $r->file($f)->store('biometric', 'local');
        }
        if (!$data) return back()->with('err', 'فایلی انتخاب نشده بود.');
        $person->update($data);
        return back()->with('ok', 'نمونه امضا/اثر انگشت ذخیره شد — از این پس با تایید کد پیامکی، خودکار روی اسناد مهر می‌شود.');
    }

    /** عملیات گروهی روی پرسنل انتخاب‌شده (چند انتخاب هم‌زمان) */
    public function bulkAction(Request $r)
    {
        $r->validate([
            'ids' => 'required|array|min:1',
            'bulk_action' => 'required|in:sms,welcome,export,department',
        ], [], ['ids' => 'پرسنل انتخابی', 'bulk_action' => 'عملیات']);

        $people = Personnel::whereIn('id', $r->ids)->get();

        switch ($r->bulk_action) {
            case 'sms': // پیامک گروهی
                $r->validate(['message' => 'required|string|max:600'], [], ['message' => 'متن پیام']);
                $sent = 0;
                foreach ($people as $p) {
                    if (!$p->phone) continue;
                    \App\Services\NotificationService::send(['kavenegar'],
                        str_replace('{name}', $p->full_name, $r->message),
                        \App\Services\NotificationService::recipientFromPersonnel($p), $r->user()?->id);
                    $sent++;
                }
                return back()->with('ok', "پیامک گروهی برای $sent نفر ارسال شد.");

            case 'welcome': // پیامک خوش‌آمد گروهی
                $sent = 0;
                foreach ($people as $p) { if ($p->phone) { $this->sendWelcome($r, $p); $sent++; } }
                return back()->with('ok', "پیامک خوش‌آمد برای $sent نفر ارسال شد.");

            case 'department': // انتقال گروهی واحد
                $r->validate(['target_department_id' => 'required|exists:departments,id'], [], ['target_department_id' => 'واحد مقصد']);
                Personnel::whereIn('id', $r->ids)->update(['department_id' => $r->target_department_id]);
                return back()->with('ok', count($r->ids) . ' پرسنل به واحد جدید منتقل شدند.');

            case 'export': // خروجی اکسل فقط انتخاب‌شده‌ها
                $path = storage_path('app/personnel_selected.xlsx');
                \App\Services\ContactExcelService::exportPersonnel($path, $r->ids);
                return response()->download($path, 'پرسنل-انتخابی-' . \Morilog\Jalali\Jalalian::now()->format('Y-m-d') . '.xlsx');
        }
        return back();
    }

    public function create()
    {
        return view('personnel.form', [
            'person' => new Personnel(),
            'departments' => Department::orderBy('name')->get(),
            'jobTitles' => JobTitle::orderBy('name')->get(),
        ]);
    }

    public function store(Request $r)
    {
        $data = $this->validated($r);
        $person = Personnel::create($data);
        $this->syncDependents($person, $r);
        return redirect()->route('personnel.show', $person)->with('ok', 'پرسنل با موفقیت ثبت شد.');
    }

    public function show(Personnel $person)
    {
        $person->load(['dependents', 'department', 'jobTitle', 'shiftAssignments.pattern', 'payslips', 'allowances']);
        \App\Models\AllowanceType::seedDefaults(); // (v5.25) کاشت اولیه بانک انواع (فقط بار اول)
        return view('personnel.show', [
            'person' => $person,
            'patterns' => ShiftPattern::where('active', 1)->get(),
            'dossier' => $this->buildDossier($person), // (v5.14) پرونده جامع ۳۶۰ درجه
            'allowanceTypes' => \App\Models\AllowanceType::options(), // (v5.25) بانک انواع مزایا
            'documents' => \App\Models\PersonnelDocument::where('personnel_id', $person->id)->orderByDesc('id')->get(), // 🗂 (v5.49)
        ]);
    }

    /* ═══════════ 🗂 (v5.49) آرشیو مدارک پرسنلی ═══════════ */

    /** آپلود مدرک — خارج از دیسک عمومی (storage/app/personnel-docs) تا لینک مستقیم نداشته باشد */
    public function storeDocument(Request $r, Personnel $person)
    {
        $r->validate([
            'title' => 'required|string|max:200',
            'doc_type' => 'nullable|string|max:60',
            'file' => 'required|file|mimes:pdf,jpg,jpeg,png,webp|max:10240',
            'expire_jdate' => ['nullable', new \App\Rules\JalaliDate],
        ], [], ['title' => 'عنوان مدرک', 'file' => 'فایل مدرک', 'expire_jdate' => 'تاریخ انقضا']);

        $dir = 'personnel-docs/' . $person->id;
        $path = $r->file('file')->store($dir); // storage/app/personnel-docs/{id}/xxxx.pdf

        $doc = \App\Models\PersonnelDocument::create([
            'personnel_id' => $person->id,
            'title' => $r->title,
            'doc_type' => $r->doc_type ?: null,
            'file_path' => $path,
            'original_name' => $r->file('file')->getClientOriginalName(),
            'size_bytes' => $r->file('file')->getSize(),
            'expire_jdate' => $r->expire_jdate ? str_replace('-', '/', $r->expire_jdate) : null,
            'uploaded_by' => $r->user()?->id,
        ]);
        \App\Services\AuditLogger::created($doc);
        return back()->with('ok', "مدرک «{$r->title}» در پرونده {$person->full_name} بایگانی شد.");
    }

    /** دانلود امن مدرک — فقط با مجوز personnel.view (فایل خارج از public است) */
    public function downloadDocument(Request $r, Personnel $person, \App\Models\PersonnelDocument $document)
    {
        abort_unless($document->personnel_id === $person->id, 404);
        $full = storage_path('app/' . $document->file_path);
        abort_unless(file_exists($full), 404, 'فایل مدرک روی سرور یافت نشد.');
        return response()->download($full, $document->original_name ?: basename($full));
    }

    /** حذف مدرک (فایل + رکورد) */
    public function destroyDocument(Request $r, Personnel $person, \App\Models\PersonnelDocument $document)
    {
        abort_unless($document->personnel_id === $person->id, 404);
        \App\Services\AuditLogger::deleted($document);
        $full = storage_path('app/' . $document->file_path);
        if (file_exists($full)) @unlink($full);
        $document->delete();
        return back()->with('ok', 'مدرک از پرونده حذف شد.');
    }

    /** (v5.24) بارگذاری عکس پرسنلی ۳×۴ — برای پروفایل و فرم نامنویسی بیمه تامین اجتماعی */
    public function uploadPhoto(Request $r, Personnel $person)
    {
        $r->validate(['photo' => 'required|image|mimes:jpg,jpeg,png|max:4096'], [], ['photo' => 'عکس پرسنلی ۳×۴']);
        // حذف عکس قبلی
        if ($person->photo_path) @unlink(storage_path('app/' . $person->photo_path));
        // ذخیره خارج از دیسک عمومی (داده شخصی) — سرو فقط از مسیر امن /media
        $path = $r->file('photo')->store('personnel-photos', 'local');
        $person->update(['photo_path' => $path]);
        \App\Services\AuditLogger::updated($person, ['photo_path' => 'تغییر عکس پرسنلی']);
        return back()->with('ok', 'عکس پرسنلی ۳×۴ بارگذاری شد — در پروفایل و فرم نامنویسی بیمه استفاده می‌شود.');
    }

    /** (v5.24) حذف عکس پرسنلی */
    public function deletePhoto(Personnel $person)
    {
        if ($person->photo_path) @unlink(storage_path('app/' . $person->photo_path));
        $person->update(['photo_path' => null]);
        return back()->with('ok', 'عکس پرسنلی حذف شد.');
    }

    /* ═══════════ (v5.23) سایر سطوح مزدی — مزایای اختصاصی حقوق هر پرسنل ═══════════ */

    public function storeAllowance(Request $r, Personnel $person)
    {
        $data = $r->validate([
            'title' => 'required|string|max:150',
            'amount' => 'required|numeric|min:0',
            'nature' => 'required|in:welfare,job',
            'insurable' => 'nullable|boolean',
            'from_jdate' => 'nullable|string|max:10',
            'to_jdate' => 'nullable|string|max:10',
            'note' => 'nullable|string|max:300',
            'allowance_type_id' => 'nullable|exists:allowance_types,id',   // (v5.25) اتصال به نوع بانک
        ], [], ['title' => 'عنوان مزایا', 'amount' => 'مبلغ', 'nature' => 'ماهیت مالیاتی']);

        $al = $person->allowances()->create($data + [
            'insurable' => $r->boolean('insurable'),
            'active' => true,
            'created_by' => auth()->id(),
        ]);
        \App\Services\AuditLogger::created($al);
        return back()->with('ok', "ردیف مزدی «{$al->title}» (" . number_format((float) $al->amount) . ' ریال — '
            . ($al->nature === 'welfare' ? 'رفاهی، معاف از مالیات طبق آرای دیوان عدالت اداری' : 'مربوط به شغل، مشمول مالیات م۸۳')
            . ') ثبت شد — از محاسبه بعدی حقوق اعمال می‌شود.');
    }

    public function updateAllowance(Request $r, \App\Models\PersonnelAllowance $allowance)
    {
        $data = $r->validate([
            'title' => 'required|string|max:150',
            'amount' => 'required|numeric|min:0',
            'nature' => 'required|in:welfare,job',
            'from_jdate' => 'nullable|string|max:10',
            'to_jdate' => 'nullable|string|max:10',
            'note' => 'nullable|string|max:300',
        ]);
        $original = $allowance->getOriginal();
        $allowance->update($data + ['insurable' => $r->boolean('insurable'), 'active' => $r->boolean('active', true)]);
        \App\Services\AuditLogger::updated($allowance, $original);
        return back()->with('ok', "ردیف مزدی «{$allowance->title}» ویرایش شد.");
    }

    public function destroyAllowance(\App\Models\PersonnelAllowance $allowance)
    {
        \App\Services\AuditLogger::deleted($allowance);
        $allowance->delete();
        return back()->with('ok', 'ردیف مزدی حذف شد — فیش‌های قبلاً صادرشده دست‌نخورده می‌مانند (اسنپ‌شات دارند).');
    }

    /* ═══════════ (v5.25) بانک انواع مزایای مزدی — مدیریت کامل گزینه‌ها ═══════════
     * صفحه اختصاصی: افزودن نوع جدید، ویرایش (عنوان/ماهیت مالیاتی/بیمه/مبلغ پیشنهادی)،
     * فعال/غیرفعال، حذف امن، و «اعمال گروهی ویرایش» به ردیف‌های متصلِ پرسنل. */

    public function allowanceTypes()
    {
        \App\Models\AllowanceType::seedDefaults(); // کاشت اولیه از الگوهای v5.23 (فقط بار اول)
        return view('personnel.allowance-types', [
            'types' => \App\Models\AllowanceType::withCount('allowances')->orderBy('sort')->orderBy('id')->get(),
        ]);
    }

    public function storeAllowanceType(Request $r)
    {
        $data = $r->validate([
            'title' => 'required|string|max:150|unique:allowance_types,title',
            'nature' => 'required|in:welfare,job',
            'default_amount' => 'nullable|numeric|min:0',
            'note' => 'nullable|string|max:300',
        ], ['title.unique' => 'نوعی با همین عنوان قبلاً ثبت شده است.'],
           ['title' => 'عنوان نوع', 'nature' => 'ماهیت مالیاتی', 'default_amount' => 'مبلغ پیشنهادی']);

        $t = \App\Models\AllowanceType::create($data + [
            'insurable' => $r->boolean('insurable'),
            'active' => true,
            'sort' => (int) \App\Models\AllowanceType::max('sort') + 1,
            'created_by' => auth()->id(),
        ]);
        \App\Services\AuditLogger::created($t);
        return back()->with('ok', "نوع مزایای «{$t->title}» به بانک گزینه‌ها اضافه شد — از این پس در فهرست انتخاب سطوح مزدی همه پرسنل در دسترس است.");
    }

    public function updateAllowanceType(Request $r, \App\Models\AllowanceType $type)
    {
        $data = $r->validate([
            'title' => 'required|string|max:150|unique:allowance_types,title,' . $type->id,
            'nature' => 'required|in:welfare,job',
            'default_amount' => 'nullable|numeric|min:0',
            'note' => 'nullable|string|max:300',
        ], ['title.unique' => 'نوعی با همین عنوان قبلاً ثبت شده است.']);

        $original = $type->getOriginal();
        $type->update($data + ['insurable' => $r->boolean('insurable'), 'active' => $r->boolean('active', true)]);
        \App\Services\AuditLogger::updated($type, $original);

        /* اعمال گروهی (اختیاری): انتقال عنوان/ماهیت/بیمه جدید به ردیف‌های متصلِ پرسنل.
         * مبلغ هر پرسنل دست‌نخورده می‌ماند (توافق فردی است)؛ فیش‌های صادرشده هم
         * به‌خاطر اسنپ‌شات JSON تغییری نمی‌کنند — فقط محاسبه‌های بعدی اثر می‌گیرند. */
        $n = 0;
        if ($r->boolean('propagate')) {
            $n = $type->allowances()->update([
                'title' => $type->title,
                'nature' => $type->nature,
                'insurable' => $type->insurable,
            ]);
        }
        return back()->with('ok', "نوع «{$type->title}» ویرایش شد."
            . ($n ? " تغییرات (عنوان/ماهیت مالیاتی/بیمه) به {$n} ردیف متصلِ پرسنل نیز اعمال شد — مبالغ فردی و فیش‌های صادرشده دست‌نخورده ماندند؛ فیش‌های ماه جاری را دوباره محاسبه کنید." : ''));
    }

    public function destroyAllowanceType(\App\Models\AllowanceType $type)
    {
        $linked = $type->allowances()->count();
        if ($linked > 0) {
            // حذف امن: به‌جای حذف، غیرفعال می‌شود تا سابقه و اتصال ردیف‌ها نشکند
            $type->update(['active' => false]);
            return back()->with('ok', "نوع «{$type->title}» به {$linked} ردیف پرسنلی متصل است — به‌جای حذف، «غیرفعال» شد (از فهرست انتخاب خارج شد؛ ردیف‌های موجود دست‌نخورده ماندند).");
        }
        \App\Services\AuditLogger::deleted($type);
        $type->delete();
        return back()->with('ok', "نوع «{$type->title}» حذف شد.");
    }

    /**
     * (v5.14) پرونده جامع پرسنل — تجمیع همه اطلاعات مرتبط با فرد از سراسر سامانه:
     * فیش‌ها، وام/مساعده، مرخصی‌ها، ماموریت‌ها، تنخواه، قراردادها، تسویه، گواهی‌ها،
     * تسک‌ها، نامه‌های کارتابل، امضاها و ترددهای GPS — بدون نیاز به مراجعه به چند بخش.
     */
    private function buildDossier(Personnel $p): array
    {
        $d = [];
        // فیش‌های حقوقی (۱۲ ماه اخیر)
        $d['payslips'] = \App\Models\Payslip::where('personnel_id', $p->id)
            ->orderByDesc('year')->orderByDesc('month')->limit(12)->get();
        // وام و مساعده (دفتر بدهی + درخواست‌ها)
        $d['debts'] = \App\Models\PersonnelDebt::where('personnel_id', $p->id)->orderByDesc('id')->get();
        $d['money_requests'] = \App\Models\MoneyRequest::where('personnel_id', $p->id)->orderByDesc('id')->limit(15)->get();
        // مرخصی‌ها
        $d['leaves'] = \App\Models\LeaveRequest::where('personnel_id', $p->id)->orderByDesc('id')->limit(15)->get();
        // ماموریت‌ها
        $d['missions'] = \App\Models\Mission::where('personnel_id', $p->id)->orderByDesc('id')->limit(10)->get();
        // تنخواه (اگر تنخواه‌دار است)
        $d['petty_funds'] = \App\Models\PettyCashFund::where('holder_id', $p->id)->get();
        $d['petty_expenses_month'] = $d['petty_funds']->isNotEmpty()
            ? \App\Models\PettyCashExpense::whereIn('fund_id', $d['petty_funds']->pluck('id'))
                ->where('jdate', 'like', \Morilog\Jalali\Jalalian::now()->format('Y/m') . '%')->count()
            : 0;
        // قراردادها و تسویه
        $d['contracts'] = \App\Models\Contract::where('personnel_id', $p->id)->orderByDesc('id')->limit(5)->get();
        $d['settlements'] = \App\Models\Settlement::where('personnel_id', $p->id)->orderByDesc('id')->get();
        // گواهی اشتغال
        $d['certificates'] = \App\Models\EmploymentCertificate::where('personnel_id', $p->id)->orderByDesc('id')->limit(5)->get();
        // تسک‌ها
        $d['tasks'] = \App\Models\Task::where('assigned_to', $p->id)->orderByDesc('id')->limit(10)->get();
        // کارتابل نامه‌ها
        $d['letters_sent'] = \App\Models\InternalLetter::where('from_personnel_id', $p->id)->whereNull('parent_id')->count();
        $d['letters_received'] = \App\Models\InternalLetterRecipient::where('personnel_id', $p->id)->count();
        // GPS ماه جاری
        try {
            $d['gps_month'] = \App\Models\GpsCheckin::where('personnel_id', $p->id)
                ->where('jdate', 'like', \Morilog\Jalali\Jalalian::now()->format('Y/m') . '%')->count();
        } catch (\Throwable) { $d['gps_month'] = 0; }
        // کارت مرخصی سال جاری
        try {
            $d['leave_card'] = \App\Services\LeaveBalanceService::card($p, \Morilog\Jalali\Jalalian::now()->getYear());
        } catch (\Throwable) { $d['leave_card'] = null; }
        // خلاصه مالی
        $d['totals'] = [
            'debt_remaining' => (int) $d['debts']->sum('remaining'),
            'last_net' => (int) ($d['payslips']->first()->net_pay ?? 0),
            'ytd_net' => (int) \App\Models\Payslip::where('personnel_id', $p->id)
                ->where('year', \Morilog\Jalali\Jalalian::now()->getYear())->sum('net_pay'),
        ];
        return $d;
    }

    public function edit(Personnel $person)
    {
        $person->load('dependents');
        return view('personnel.form', [
            'person' => $person,
            'departments' => Department::orderBy('name')->get(),
            'jobTitles' => JobTitle::orderBy('name')->get(),
        ]);
    }

    public function update(Request $r, Personnel $person)
    {
        $person->update($this->validated($r, $person->id));
        $this->syncDependents($person, $r);
        return redirect()->route('personnel.show', $person)->with('ok', 'اطلاعات به‌روزرسانی شد.');
    }

    public function destroy(Personnel $person)
    {
        $person->delete();
        return redirect()->route('personnel.index')->with('ok', 'پرسنل حذف شد.');
    }

    public function assignShift(Request $r, Personnel $person)
    {
        $r->validate(['shift_pattern_id' => 'required|exists:shift_patterns,id', 'start_jdate' => 'required']);
        $start = $this->jToC($r->start_jdate);
        if (!$start) return back()->withErrors(['start_jdate' => 'تاریخ شمسی نامعتبر است.']);
        // بستن شیفت قبلی
        $person->shiftAssignments()->whereNull('end_date')->update(['end_date' => $start->copy()->subDay()]);
        $person->shiftAssignments()->create([
            'shift_pattern_id' => $r->shift_pattern_id,
            'team' => $r->team,
            'start_date' => $start,
        ]);
        return back()->with('ok', 'شیفت تخصیص داده شد.');
    }

    /** ارسال پیامک خوش‌آمد: لینک فعال‌سازی ربات‌ها + آدرس ورود به CRM */
    public function sendWelcome(Request $r, Personnel $person)
    {
        if (!$person->phone) return back()->with('err', 'شماره موبایل این پرسنل ثبت نشده است.');

        $links = [];
        foreach (['bale' => 'ربات بله', 'telegram' => 'ربات تلگرام', 'rubika' => 'ربات روبیکا'] as $ch => $label) {
            $link = \App\Models\AppSetting::get($ch . '_bot_link', '');
            if ($link) {
                $links[] = $label . ': ' . $link;
                \App\Models\BotRegistration::updateOrCreate(
                    ['personnel_id' => $person->id, 'channel' => $ch],
                    ['status' => 'invited', 'invited_at' => now()]
                );
                \App\Services\BotStatusService::invited('personnel', $person->id, $ch);
            }
        }

        $msg = "همکار گرامی {$person->full_name}\nبه سامانه CRM شرکت فن آوران دریا خوش آمدید.\n"
             . "🔑 آدرس ورود به سامانه:\n" . url('/login') . "\n"
             . "با شماره موبایل خود وارد شوید (پس از تایید حساب توسط مدیر).\n"
             . ($links ? "🤖 جهت دریافت اطلاعیه‌ها در ربات‌های زیر عضو شوید:\n" . implode("\n", $links) . "\n" : '')
             . "شرکت فن آوران دریا";

        \App\Services\NotificationService::send(['kavenegar'], $msg,
            \App\Services\NotificationService::recipientFromPersonnel($person), $r->user()?->id);

        return back()->with('ok', 'پیامک خوش‌آمد (لینک ورود CRM + فعال‌سازی ربات‌ها) برای ' . $person->full_name . ' ارسال شد.');
    }

    public function template()
    {
        $path = storage_path('app/personnel_template.xlsx');
        ExcelService::personnelTemplate($path);
        return response()->download($path, 'قالب-ورود-پرسنل.xlsx');
    }

    public function import(Request $r)
    {
        $r->validate(['file' => 'required|file|mimes:xlsx,xls,csv,txt']);
        $res = ExcelService::importPersonnel($r->file('file')->getRealPath());
        $msg = "{$res['saved']} پرسنل ثبت/به‌روزرسانی شد. (رکوردهای با کد ملی تکراری به‌روزرسانی می‌شوند، نه تکرار)";
        if (!empty($res['users_created'])) {
            $msg .= " + برای {$res['users_created']} نفر حساب کاربری واقعی ساخته شد (ورود با موبایل/کد ملی + رمز اولیه Demo@1234).";
        }
        return back()->with('ok', $msg)->with('import_errors', $res['errors']);
    }

    /** برون‌بری کامل اطلاعات پرسنل به اکسل */
    public function export()
    {
        $path = storage_path('app/personnel_export.xlsx');
        \App\Services\ContactExcelService::exportPersonnel($path);
        return response()->download($path, 'اطلاعات-پرسنل-' . \Morilog\Jalali\Jalalian::now()->format('Y-m-d') . '.xlsx');
    }

    /* ---------------- helpers ---------------- */

    private function validated(Request $r, ?int $ignoreId = null): array
    {
        $data = $r->validate([
            'code' => 'required|string|max:20|unique:personnel,code' . ($ignoreId ? ",$ignoreId" : ''),
            'first_name' => 'required|string|max:100',
            'last_name' => 'required|string|max:100',
            'father_name' => 'nullable|string|max:100',
            'national_code' => 'required|digits:10|unique:personnel,national_code' . ($ignoreId ? ",$ignoreId" : ''),
            'id_number' => 'nullable|string|max:20',
            'id_serial' => 'nullable|string|max:30',
            'national_card_serial' => 'nullable|string|max:30',
            'birth_place' => 'nullable|string|max:100',
            'issue_place' => 'nullable|string|max:100',
            'gender' => 'required|in:male,female',
            'marital_status' => 'required|in:single,married,divorced,widowed',
            'has_no_children' => 'nullable|boolean',
            'insurance_number' => 'nullable|string|max:30',
            'phone' => 'nullable|string|max:15',
            'emergency_phone' => 'nullable|string|max:15',
            'address' => 'nullable|string',
            'bank_name' => 'nullable|string|max:50',
            'bank_account' => 'nullable|string|max:40',
            'iban' => 'nullable|string|max:30',
            'department_id' => 'nullable|exists:departments,id',
            'job_title_id' => 'nullable|exists:job_titles,id',
            'education' => 'nullable|string|max:100',
            'military_status' => 'nullable|string|max:50',
            'hard_job' => 'nullable|boolean',
            'hard_job_note' => 'nullable|string|max:200',
            'is_local' => 'nullable|boolean',
            'base_daily_wage' => 'nullable|numeric|min:0',
            'seniority_daily' => 'nullable|numeric|min:0',
            'attraction_allowance' => 'nullable|numeric|min:0',
            'notes' => 'nullable|string',
            'status' => 'nullable|in:active,inactive',
            // ═══ (v5.26) فیلدهای فرم رسمی نامنویسی متمرکز تامین اجتماعی ═══
            'religion' => 'nullable|string|max:30',
            'religion_branch' => 'nullable|string|max:30',
            'blood_type' => 'nullable|string|max:5',
            'issue_district' => 'nullable|string|max:80',
            'birth_country' => 'nullable|string|max:60',
            'education_year' => 'nullable|string|max:4',
            'education_field' => 'nullable|string|max:100',
            'province' => 'nullable|string|max:60',
            'city' => 'nullable|string|max:60',
            'postal_code' => 'nullable|string|max:10',
            'landline' => 'nullable|string|max:15',
            'city_code' => 'nullable|string|max:5',
            'email' => 'nullable|email|max:120',
            'residence_since' => 'nullable|string|max:10',
            'bank_account_type' => 'nullable|string|max:30',
            'bank_open_jdate' => 'nullable|string|max:10',
            'bank_branch_name' => 'nullable|string|max:100',
            'bank_branch_code' => 'nullable|string|max:10',
            'special_disease' => 'nullable|in:none,thalassemia,hemophilia,renal',
            'special_disease_since' => 'nullable|string|max:10',
            'pre_employment_exam' => 'nullable|boolean',
        ]);
        $data['hard_job'] = $r->boolean('hard_job');
        // (v5.26) آشنایان (۲ نفر) — ورودی آرایه‌ای contact1[...]/contact2[...] به JSON
        foreach (['contact1', 'contact2'] as $ck) {
            $c = (array) $r->input($ck, []);
            $c = array_filter(array_map(fn ($v) => trim((string) $v), $c));
            $data[$ck . '_json'] = $c ? json_encode($c, JSON_UNESCAPED_UNICODE) : null;
        }
        if ($r->has('pre_employment_exam_set')) $data['pre_employment_exam'] = $r->boolean('pre_employment_exam');

        foreach (['birth_date', 'marriage_date', 'hire_date'] as $f) {
            $data[$f] = $this->jToC($r->input($f . '_j'))?->toDateString();
        }

        /* ═══ کنترل حداقل سن قانونی (مواد ۷۹ تا ۸۴ قانون کار) ═══
         * به‌کارگیری افراد کمتر از ۱۵ سال تمام ممنوع است (ماده ۷۹ — جرم ماده ۱۷۶).
         * ۱۵ تا ۱۸ سال «کارگر نوجوان»: ممنوعیت اضافه‌کار، شب‌کاری و کار سخت + معاینه پزشکی سالانه.
         */
        if (!empty($data['birth_date'])) {
            $age = \Carbon\Carbon::parse($data['birth_date'])->diffInYears(now());
            if ($age < 15) {
                throw \Illuminate\Validation\ValidationException::withMessages(['birth_date_j' =>
                    'سن این فرد ' . (int) $age . ' سال است — به‌کارگیری افراد کمتر از ۱۵ سال تمام طبق ماده ۷۹ قانون کار ممنوع و مشمول مجازات ماده ۱۷۶ است.']);
            }
            if ($age < 18) {
                session()->flash('warn', '⚠ این پرسنل «کارگر نوجوان» است (۱۵ تا ۱۸ سال — مواد ۸۰ تا ۸۴ قانون کار): اضافه‌کاری، شب‌کاری و ارجاع کار سخت ممنوع + آزمایش پزشکی سالانه الزامی است. ساعت کار روزانه نیم‌ساعت کمتر است.');
            }
        }

        $data['has_no_children'] = $r->boolean('has_no_children');
        $data['is_local'] = $r->boolean('is_local', true);
        if ($data['marital_status'] !== 'married') $data['marriage_date'] = null;

        // «فرزند تحت تکفل» فقط برای جدا شده / همسر فوت شده معنا دارد
        if (in_array($data['marital_status'], ['divorced', 'widowed'])) {
            $data['has_dependent_children'] = $r->input('has_dependent_children') === '1';
        } else {
            $data['has_dependent_children'] = null;
        }
        return $data;
    }

    private function syncDependents(Personnel $person, Request $r): void
    {
        // حفظ تاریخچه یادآوری ۶ماهه حق اولاد هنگام بازسازی لیست فرزندان
        $this->reminderMemory = $person->dependents()->where('relation', 'child')
            ->get()->mapWithKeys(fn ($c) => [mb_strtolower(trim($c->full_name)) => $c->last_reminder_at])->all();

        $person->dependents()->delete();

        // متاهل: همسر + فرزندان
        if ($person->marital_status === 'married') {
            if ($r->filled('spouse_name')) {
                $person->dependents()->create([
                    'relation' => 'spouse',
                    'full_name' => $r->spouse_name,
                    'national_code' => $r->spouse_national_code,
                    'birth_date' => $this->jToC($r->spouse_birth_date_j)?->toDateString(),
                ]);
            }
            if (!$person->has_no_children) {
                $this->saveChildren($person, $r);
            }
            return;
        }

        // جدا شده / همسر فوت شده با فرزند تحت تکفل: فقط فرزندان (سرپرست = خود پرسنل)
        if (in_array($person->marital_status, ['divorced', 'widowed']) && $person->has_dependent_children) {
            $this->saveChildren($person, $r);
        }
    }

    private function saveChildren(Personnel $person, Request $r): void
    {
        foreach ((array)$r->input('children', []) as $child) {
            if (empty($child['full_name'])) continue;
            $gender = $child['gender'] ?? null;
            $person->dependents()->create([
                'relation' => 'child',
                'full_name' => $child['full_name'],
                'national_code' => $child['national_code'] ?? null,
                'birth_date' => $this->jToC($child['birth_date_j'] ?? null)?->toDateString(),
                'gender' => $gender,
                // فیلدهای قانونی حق اولاد (ماده ۸۶):
                'is_student' => !empty($child['is_student']),                       // ۱۸+ منحصراً مشغول تحصیل
                'is_disabled' => !empty($child['is_disabled']),                     // کمیسیون ماده ۹۱
                'marital_status' => $gender === 'female' ? ($child['marital_status'] ?? 'single') : null,
                'marriage_date_j' => $gender === 'female' ? ($child['marriage_date_j'] ?? null) : null,
                'last_id_check_j' => $child['last_id_check_j'] ?? null,
                'last_reminder_at' => $this->reminderMemory[mb_strtolower(trim($child['full_name']))] ?? null,
            ]);
        }
    }

    private function jToC(?string $j): ?\Carbon\Carbon
    {
        if (!$j) return null;
        $j = str_replace(['۰','۱','۲','۳','۴','۵','۶','۷','۸','۹'], ['0','1','2','3','4','5','6','7','8','9'], trim($j));
        if (!preg_match('#^(\d{4})/(\d{1,2})/(\d{1,2})$#', $j, $m)) return null;
        try { return (new Jalalian((int)$m[1], (int)$m[2], (int)$m[3]))->toCarbon(); }
        catch (\Throwable) { return null; }
    }
}
