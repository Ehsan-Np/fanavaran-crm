<?php

namespace App\Http\Controllers;

use App\Models\PayrollSetting;
use App\Models\Payslip;
use App\Models\Personnel;
use App\Services\ExcelService;
use App\Services\PayrollEngine;
use Illuminate\Http\Request;
use Morilog\Jalali\Jalalian;

class PayrollController extends Controller
{
    public function index(Request $r)
    {
        $now = Jalalian::now();
        $year = (int)$r->input('year', $now->getYear());
        $month = (int)$r->input('month', $now->getMonth());

        // یادآوری ۶ماهه حق اولاد (ماده ۸۶) — روی هاست اشتراکی بدون کرون:
        // با باز شدن بخش حقوق، حداکثر یک بار در روز خودکار اجرا می‌شود
        $today = $now->format('Y/m/d');
        if (\App\Models\AppSetting::get('child_reminder_last_run') !== $today) {
            \App\Models\AppSetting::set('child_reminder_last_run', $today);
            try {
                $sent = \App\Services\ChildAllowanceService::sendReminders($r->user()?->id);
                if ($sent) session()->flash('ok', "یادآوری ۶ماهه کنترل حق اولاد: پیامک ارائه شناسنامه برای {$sent} فرزند دختر ارسال شد (پرسنل + مسئول نیروی انسانی).");
            } catch (\Throwable $e) {
                \Log::warning('child allowance reminder failed: ' . $e->getMessage());
            }
        }

        $slips = Payslip::with('personnel.jobTitle')
            ->where('year', $year)->where('month', $month)
            ->orderBy('id')->get();

        return view('payroll.index', [
            'archiveMonths' => self::archiveMonths(),
            'slips' => $slips, 'year' => $year, 'month' => $month,
            'personnel' => Personnel::where('status', 'active')->orderByRaw('CAST(code AS INTEGER) ASC')->get(),
            'settings' => PayrollSetting::forYear($year),
        ]);
    }

    public function calculate(Request $r)
    {
        $r->validate(['year' => 'required|integer', 'month' => 'required|integer|min:1|max:12']);
        $year = (int)$r->year; $month = (int)$r->month;

        $targets = $r->filled('personnel_id')
            ? Personnel::where('id', $r->personnel_id)->get()
            : Personnel::where('status', 'active')->get();

        $count = 0;
        foreach ($targets as $p) {
            $slip = PayrollEngine::calculate($p, $year, $month, [
                'production_bonus' => (float)$r->input('production_bonus', 0),
                'reward' => (float)$r->input('reward', 0),
            ]);
            // محاسبه مجدد فیشِ ارسال‌شده به مودیان → علامت «نیازمند اصلاحیه» (شناسه ثابت می‌ماند)
            if ($slip) \App\Services\Moadian\MoadianDispatcher::refreshStatus($slip);
            $count++;
        }
        return redirect()->route('payroll.index', ['year' => $year, 'month' => $month])
            ->with('ok', "فیش حقوقی $count نفر محاسبه شد.");
    }

    public function show(Payslip $payslip)
    {
        $payslip->load('personnel.jobTitle');
        return view('payroll.show', [
            'slip' => $payslip,
            'deductions' => \App\Models\PayslipDeduction::where('payslip_id', $payslip->id)->get(),
            'openDebts' => \App\Models\PersonnelDebt::where('personnel_id', $payslip->personnel_id)
                ->where('status', 'open')->with('installments')->get(),
            'slipInstallments' => \App\Models\DebtInstallment::where('payslip_id', $payslip->id)->with('debt')->get(),
        ]);
    }

    /**
     * کسر قسط وام/مساعده از این فیش — کاملاً منعطف و مستقل از قسط تعیین‌شده:
     *  installment = قسط تعیین‌شده ماهانه (پیشنهادی)
     *  custom      = مبلغ دلخواه این ماه (کمتر یا بیشتر از قسط — مثلاً ۳ میلیون بجای ۵)
     *  full        = کل مانده بدهی
     *  skip        = تعویق قسط این ماه (کسر صفر + ثبت شفاف در دفتر و فیش)
     * + درج خودکار در فیش + پیامک اطلاع‌رسانی با مانده دقیق
     */
    public function deductDebt(Request $r, Payslip $payslip)
    {
        $r->validate([
            'debt_id' => 'required|exists:personnel_debts,id',
            'mode' => 'required|in:full,custom,installment,skip',
            'amount' => 'required_if:mode,custom|nullable|numeric|min:1',
            'note' => 'nullable|string|max:200',
            'notify' => 'nullable|boolean',
        ], [], ['debt_id' => 'بدهی', 'mode' => 'نحوه کسر', 'amount' => 'مبلغ', 'note' => 'توضیح']);

        $debt = \App\Models\PersonnelDebt::findOrFail($r->debt_id);
        if ($debt->personnel_id !== $payslip->personnel_id) {
            return back()->with('err', 'این بدهی متعلق به پرسنل این فیش نیست.');
        }
        if ($debt->remaining <= 0) return back()->with('err', 'این بدهی قبلاً تسویه شده است.');

        // گارد یکپارچگی: اگر این بدهی در یک تسویه حسابِ نهایی/امضاشده کسر شده، از فیش کسر نشود (ضد کسر دوباره)
        $inSettlement = \App\Models\Settlement::whereIn('status', ['final', 'signed'])
            ->where('personnel_id', $debt->personnel_id)->get()
            ->first(fn ($st) => collect($st->deductions)->contains(fn ($d) => (int) ($d['debt_id'] ?? 0) === $debt->id));
        if ($inSettlement) {
            return back()->with('err', "این بدهی در فیش تسویه {$inSettlement->number} کسر شده است — برای جلوگیری از کسر دوباره، از فیش حقوقی قابل کسر نیست.");
        }

        // جلوگیری از ثبت دوباره برای همین بدهی در همین فیش (اول قبلی را حذف کنید)
        $dup = \App\Models\DebtInstallment::where('payslip_id', $payslip->id)
            ->where('personnel_debt_id', $debt->id)->exists();
        if ($dup) {
            return back()->with('err', 'برای این بدهی قبلاً در همین فیش ردیف کسر/تعویق ثبت شده — برای تغییر مبلغ، ابتدا ردیف قبلی را از «اقساط کسرشده در این فیش» حذف کنید.');
        }

        $amount = match ($r->mode) {
            'full' => (int) $debt->remaining,
            'installment' => min((int) ($debt->monthly_installment ?: $debt->remaining), (int) $debt->remaining),
            'custom' => min((int) $r->amount, (int) $debt->remaining),
            'skip' => 0,
        };

        /* ═══ گاردهای ماده ۴۴ قانون کار ═══
         * «در هر حال این مبلغ نباید از یک‌چهارم کل مزد کارگر بیشتر باشد»
         * ۱) خالص منفی مطلقاً ممنوع (کسر بیش از کل مزد)
         * ۲) جمع کسور بابت دیون > ¼ جمع مزد → پیش‌فرض رد؛ با تیک صریح «override_quarter»
         *    (درخواست کتبی/رضایت کارگر) قابل عبور است ولی در فیش و دفتر ثبت می‌شود.
         */
        if ($amount > 0) {
            $existingDebtDeductions = (int) \App\Models\DebtInstallment::where('payslip_id', $payslip->id)->sum('amount');
            $projectedNet = (int) $payslip->net_pay - $amount;
            if ($projectedNet < 0) {
                return back()->with('err', 'کسر ' . number_format($amount) . ' ریال باعث می‌شود خالص پرداختی فیش منفی شود ('
                    . number_format($projectedNet) . ' ریال) — طبق ماده ۴۴ قانون کار مجاز نیست. حداکثر قابل کسر از این فیش: '
                    . number_format(max(0, (int) $payslip->net_pay)) . ' ریال.');
            }
            $quarterCap = (int) floor((int) $payslip->total_earnings / 4);
            if ($existingDebtDeductions + $amount > $quarterCap && !$r->boolean('override_quarter')) {
                return back()->with('err', '⚖ سقف ماده ۴۴ قانون کار: جمع کسور بابت بدهی از این فیش ('
                    . number_format($existingDebtDeductions + $amount) . ' ریال) از یک‌چهارم کل مزد ('
                    . number_format($quarterCap) . ' ریال) بیشتر می‌شود. برای کسر بیشتر، تیک «کسر بیش از ¼ با درخواست کتبی پرسنل» را بزنید و توافق‌نامه کتبی را در پرونده بدهی بایگانی کنید.');
            }
        }

        $note = trim((string) $r->input('note', ''));
        if ($r->mode === 'skip' && $note === '') {
            $note = 'تعویق قسط این ماه به تشخیص مدیریت — کسر نشد';
        }
        if ($amount > 0 && $r->boolean('override_quarter')) {
            $note = trim($note . ($note ? ' | ' : '') . 'کسر بیش از ¼ مزد با درخواست کتبی پرسنل (ماده ۴۴)');
        }

        /* 🛡 (v5.49) اتمیک: ثبت قسط + کاهش مانده بدهی + بازسازی جمع‌های فیش «با هم» —
         * قطع اتصال وسط کار، قسط ثبت‌شده بدون کسر از فیش (یا برعکس) نمی‌گذارد. */
        \DB::transaction(function () use ($debt, $amount, $payslip, $note) {
            // ثبت قسط + به‌روزرسانی مانده (amount=0 یعنی تعویق شفاف)
            $debt->deduct($amount, $payslip->year, $payslip->month, $payslip->id, $note ?: null);

            // بازسازی قطعی جمع‌های فیش از دفتر (ضد کسر دوباره)
            \App\Services\PayslipLedgerSync::apply($payslip);
        });

        // پیامک اطلاع‌رسانی خودکار به پرسنل
        if ($r->boolean('notify', true) && $payslip->personnel->phone) {
            $monthName = Payslip::monthName($payslip->month);
            $msg = "همکار گرامی {$payslip->personnel->full_name}\n"
                . "شما در تاریخ {$debt->received_jdate} مبلغ " . number_format($debt->principal) . " ریال به صورت {$debt->kind_label} دریافت کرده‌اید.\n"
                . ($amount > 0
                    ? "در فیش {$monthName} {$payslip->year} مبلغ " . number_format($amount) . " ریال از حقوق شما کسر شد.\n"
                    : "قسط {$monthName} {$payslip->year} شما به تشخیص مدیریت کسر نشد و به ماه‌های آینده موکول گردید.\n")
                . ($debt->remaining > 0
                    ? "مانده بدهی شما " . number_format($debt->remaining) . " ریال می‌باشد که در ماه‌های آینده کسر خواهد شد."
                    : "بدهی شما به طور کامل تسویه شد. ✓")
                . "\n" . \App\Services\Branding::get('sms_footer');
            \App\Services\NotificationService::send(['kavenegar'], $msg,
                \App\Services\NotificationService::recipientFromPersonnel($payslip->personnel), $r->user()?->id);
        }

        $flash = $amount > 0
            ? 'قسط ' . number_format($amount) . ' ریال از ' . $debt->kind_label . ' کسر شد — مانده: ' . number_format($debt->remaining) . ' ریال'
            : 'قسط ' . $debt->kind_label . ' این ماه با کسر صفر (تعویق) ثبت شد — مانده بدون تغییر: ' . number_format($debt->remaining) . ' ریال';
        return back()->with('ok', $flash . ($r->boolean('notify', true) ? ' + پیامک اطلاع‌رسانی ارسال شد.' : '.'));
    }

    /** حذف قسط کسرشده (برگشت مبلغ به بدهی و فیش) */
    public function removeInstallment(\App\Models\DebtInstallment $installment)
    {
        $debt = $installment->debt;
        $payslip = $installment->payslip;
        $wasSkip = (int) $installment->amount === 0;
        /* 🛡 (v5.49) اتمیک: برگشت مانده بدهی + حذف قسط + بازسازی فیش «با هم» */
        \DB::transaction(function () use ($debt, $installment, $payslip) {
            $newRemaining = (int) $debt->remaining + (int) $installment->amount;
            $debt->update([
                'remaining' => $newRemaining,
                // ردیف تعویق (کسر صفر) وضعیت تسویه‌شده را برنمی‌گرداند
                'status' => $newRemaining > 0 ? 'open' : $debt->status,
            ]);
            $installment->delete();
            if ($payslip) \App\Services\PayslipLedgerSync::apply($payslip);
        });
        if ($wasSkip) return back()->with('ok', 'ردیف تعویق قسط حذف شد.');
        return back()->with('ok', 'قسط حذف و مبلغ به مانده بدهی برگشت.');
    }

    /** داشبورد سلامت مالی: راستی‌آزمایی یکپارچگی فیش‌ها/بدهی‌ها/تسویه‌ها + ترمیم خودکار */
    public function integrity(Request $r)
    {
        if ($r->isMethod('post') && $r->input('action') === 'repair') {
            $fixed = \App\Services\PayslipLedgerSync::repairAll();
            return back()->with('ok', $fixed
                ? "$fixed فیش با دفتر بدهی همگام‌سازی و ترمیم شد."
                : 'همه فیش‌ها از قبل همگام بودند — نیازی به ترمیم نبود.');
        }
        return view('payroll.integrity', [
            'issues' => \App\Services\PayslipLedgerSync::integrityCheck(),
            'stats' => [
                'debts_open' => \App\Models\PersonnelDebt::where('status', 'open')->count(),
                'debts_settled' => \App\Models\PersonnelDebt::where('status', 'settled')->count(),
                'debts_remaining' => (int) \App\Models\PersonnelDebt::sum('remaining'),
                'installments' => \App\Models\DebtInstallment::count(),
                'slips' => Payslip::count(),
                'settlements' => \App\Models\Settlement::count(),
            ],
        ]);
    }

    /** پاداش گروهی/فردی — ساده‌ترین حالت: انتخاب پرسنل + مبلغ + عنوان */
    /**
     * پاداش دستی/گروهی — چهار حالت هدف‌گیری:
     *  scope=selected → پرسنل تیک‌خورده | scope=all → همه پرسنل فعال
     *  scope=department → یک واحد سازمانی | scope=team → یک تیم شیفت (الف/ب/پ)
     *  + ثبت در تاریخچه فیش (audit) و یادداشت شفاف داخل فیش
     */
    public function bulkBonus(Request $r)
    {
        $r->validate([
            'year' => 'required|integer', 'month' => 'required|integer',
            'scope' => 'nullable|in:selected,all,department,team',
            'ids' => 'required_if:scope,selected|array',
            'department_id' => 'required_if:scope,department|nullable|integer',
            'team' => 'required_if:scope,team|nullable|string|max:5',
            'amount' => 'required|numeric|min:1',
            'title' => 'nullable|string|max:100',
        ], [], ['ids' => 'پرسنل', 'amount' => 'مبلغ پاداش', 'department_id' => 'واحد', 'team' => 'تیم شیفت']);

        $scope = $r->input('scope', 'selected');
        $targetIds = match ($scope) {
            'all' => Personnel::where('status', 'active')->pluck('id')->all(),
            'department' => Personnel::where('status', 'active')->where('department_id', $r->department_id)->pluck('id')->all(),
            'team' => Personnel::where('status', 'active')
                ->whereHas('shiftAssignments', fn ($q) => $q->whereNull('end_date')->where('team', $r->team))
                ->pluck('id')->all(),
            default => (array) $r->input('ids', []),
        };
        if (!count($targetIds)) return back()->with('err', 'هیچ پرسنلی با این معیار پیدا نشد.');

        $applied = 0;
        foreach ($targetIds as $pid) {
            $slip = Payslip::where('personnel_id', $pid)->where('year', $r->year)->where('month', $r->month)->first();
            if (!$slip) continue;
            $original = $slip->getOriginal();
            $slip->update([
                'production_bonus' => $slip->production_bonus + (int) $r->amount,
                'total_earnings' => $slip->total_earnings + (int) $r->amount,
                'notes' => trim(($slip->notes ? $slip->notes . ' | ' : '') . ($r->title ?: 'پاداش') . ': ' . number_format($r->amount) . ' ریال'),
            ]);
            \App\Services\PayslipLedgerSync::apply($slip);
            \App\Services\AuditLogger::updated($slip->refresh(), $original);
            \App\Services\Moadian\MoadianDispatcher::refreshStatus($slip); // اگر ارسال‌شده → علامت «نیازمند اصلاحیه»
            $applied++;
        }
        $scopeLabel = ['all' => 'همه پرسنل', 'department' => 'واحد انتخابی', 'team' => 'تیم شیفت ' . $r->team, 'selected' => 'پرسنل انتخاب‌شده'][$scope];
        return back()->with('ok', 'پاداش ' . number_format($r->amount) . ' ریال (' . $scopeLabel . ') به فیش ' . $applied . ' نفر اضافه شد و در تاریخچه ثبت گردید.' . ($applied < count($targetIds) ? ' — ' . (count($targetIds) - $applied) . ' نفر فیش نداشتند (ابتدا فیش صادر کنید).' : ''));
    }

    /** افزودن کسر دستی به فیش */
    public function addDeduction(Request $r, Payslip $payslip)
    {
        $r->validate([
            'title' => 'required|string|max:150',
            'amount' => 'required|numeric|min:1',
            'note' => 'nullable|string|max:300',
        ], [], ['title' => 'عنوان کسر', 'amount' => 'مبلغ']);

        \App\Models\PayslipDeduction::create([
            'payslip_id' => $payslip->id,
            'title' => $r->title, 'amount' => (int) $r->amount,
            'note' => $r->note, 'created_by' => $r->user()?->id,
        ]);
        $this->recalcManualDeductions($payslip);
        return back()->with('ok', 'کسر «' . $r->title . '» به فیش اضافه شد.');
    }

    /** حذف کسر دستی */
    public function removeDeduction(\App\Models\PayslipDeduction $deduction)
    {
        $payslip = $deduction->payslip;
        $deduction->delete();
        $this->recalcManualDeductions($payslip);
        return back()->with('ok', 'کسر حذف شد.');
    }

    private function recalcManualDeductions(Payslip $payslip): void
    {
        \App\Services\PayslipLedgerSync::apply($payslip);
    }

    /** چاپ فیش حقوقی تک‌صفحه + جدول کارکرد ماه */
    public function printSlip(Payslip $payslip)
    {
        $payslip->load('personnel.jobTitle', 'personnel.department');

        $start = (new \Morilog\Jalali\Jalalian($payslip->year, $payslip->month, 1))->toCarbon();
        $daysInMonth = (new \Morilog\Jalali\Jalalian($payslip->year, $payslip->month, 1))->getMonthDays();
        $end = (new \Morilog\Jalali\Jalalian($payslip->year, $payslip->month, $daysInMonth))->toCarbon()->endOfDay();

        $attendance = \App\Models\AttendanceRecord::where('personnel_id', $payslip->personnel_id)
            ->whereBetween('date', [$start, $end])->get()
            ->keyBy(fn ($rec) => (int) explode('/', $rec->jdate)[2]);

        // ریز شفاف وام/مساعده برای درج در فیش چاپی:
        // اقساط متصل به این فیش (شامل تعویق‌ها) + همه بدهی‌های دارای مانده که این ماه ردیفی نداشتند
        $slipInstallments = \App\Models\DebtInstallment::where('payslip_id', $payslip->id)
            ->with('debt')->get();
        $linkedDebtIds = $slipInstallments->pluck('personnel_debt_id')->all();
        $otherOpenDebts = \App\Models\PersonnelDebt::where('personnel_id', $payslip->personnel_id)
            ->where('status', 'open')->where('remaining', '>', 0)
            ->whereNotIn('id', $linkedDebtIds)->get();

        // کارت مرخصی سال (استحقاق/استفاده/مانده) برای درج در فیش
        $leaveCard = \App\Services\LeaveBalanceService::card($payslip->personnel, $payslip->year);

        // جمع سال تا این ماه (Year-To-Date): درآمد/کسورات/خالص/بیمه/مالیات
        $ytd = Payslip::where('personnel_id', $payslip->personnel_id)
            ->where('year', $payslip->year)->where('month', '<=', $payslip->month)
            ->selectRaw('COUNT(*) c, SUM(total_earnings) e, SUM(total_deductions) d, SUM(net_pay) n, SUM(insurance_deduction) i, SUM(tax_deduction) t')
            ->first();

        // حالت ویرایش داخل نمای چاپی — فقط دارندگان مجوز حقوق (مسئول حسابداری/مدیر)
        $canEdit = request()->boolean('edit') && auth()->check() && auth()->user()->hasPermission('payroll.manage');

        return view('payroll.print', [
            'canEdit' => $canEdit,
            'slip' => $payslip,
            'attendance' => $attendance,
            'daysInMonth' => $daysInMonth,
            'deductions' => \App\Models\PayslipDeduction::where('payslip_id', $payslip->id)->get(),
            'slipInstallments' => $slipInstallments,
            'otherOpenDebts' => $otherOpenDebts,
            'leaveCard' => $leaveCard,
            'ytd' => $ytd,
        ]);
    }

    public function update(Request $r, Payslip $payslip)
    {
        $original = $payslip->getOriginal();
        // به‌روزرسانی آیتم‌های دستی و محاسبه مجدد
        $slip = PayrollEngine::calculate($payslip->personnel, $payslip->year, $payslip->month, [
            'production_bonus' => (float)$r->input('production_bonus', 0),
            'reward' => (float)$r->input('reward', 0),
            'attraction_allowance' => (float)$r->input('attraction_allowance', $payslip->attraction_allowance),
            // وام و مساعده از «دفتر بدهی» مشتق می‌شوند — ورودی دستی حذف شد تا کسر دوباره/جاافتادن رخ ندهد
            'food_cost' => (float)$r->input('food_cost', 0),
            'food_allowance' => (float)$r->input('food_allowance', $payslip->food_allowance ?? 0),
            'dorm_rent' => (float)$r->input('dorm_rent', 0),
            'supplementary_insurance' => (float)$r->input('supplementary_insurance', 0),
            'misc_deduction' => (float)$r->input('misc_deduction', 0),
            'absence_deduction' => (float)$r->input('absence_deduction', 0),
            'notes' => $r->input('notes'),
        ]);
        \App\Services\AuditLogger::updated($slip->refresh(), $original);
        // اگر فیش قبلاً به مودیان رفته، وضعیت شناسه ارسال ⇦ «نیازمند اصلاحیه» (شناسه عوض نمی‌شود)
        \App\Services\Moadian\MoadianDispatcher::refreshStatus($slip);
        // برگشت به نمای چاپی اگر ویرایش از همان‌جا انجام شد
        if ($r->boolean('back_to_print')) {
            return redirect(route('payroll.print', $slip) . '?edit=1')->with('ok', 'فیش ذخیره و محاسبه مجدد شد.');
        }
        return redirect()->route('payroll.show', $slip)->with('ok', 'فیش مجدداً محاسبه شد — تغییرات در تاریخچه ثبت گردید.');
    }

    /** 💰 (v5.54) معوقات حقوقی (Retroactive Payroll) — بدون بازکردن ماه‌های بسته:
     * تفاوت «مزد پایه مستمر فعلی» با مزد ثبت‌شده در فیش‌های نهایی/پرداختی بازه،
     * به نسبت کارکرد هر ماه محاسبه و به‌صورت ردیف «معوقات حقوقی» در فیش ماه مقصد
     * (ماه باز جاری) درج می‌شود — مالیات: مشمول (مانند پاداش موردی). */
    public function retro(Request $r)
    {
        $r->validate([
            'personnel_id' => 'required|exists:personnel,id',
            'from_month' => 'required|integer|min:1|max:12',
            'year' => 'required|integer',
            'target_month' => 'required|integer|min:1|max:12',
        ], [], ['from_month' => 'از ماه', 'target_month' => 'درج در فیش ماه']);

        $p = Personnel::findOrFail($r->personnel_id);
        $year = (int) $r->year;
        $target = (int) $r->target_month;

        $targetSlip = Payslip::where('personnel_id', $p->id)->where('year', $year)->where('month', $target)->first();
        if ($targetSlip && in_array($targetSlip->status, ['final', 'paid'])) {
            return back()->with('err', 'فیش ماه مقصد نهایی شده است — معوقات فقط در ماه «باز» قابل درج است.');
        }

        $slips = Payslip::where('personnel_id', $p->id)->where('year', $year)
            ->whereIn('status', ['final', 'paid'])
            ->where('month', '>=', (int) $r->from_month)->where('month', '<', $target)
            ->orderBy('month')->get();
        if ($slips->isEmpty()) {
            return back()->with('err', 'در بازه انتخابی، فیش نهایی‌شده‌ای برای این پرسنل نیست.');
        }

        $currentDaily = (float) ($p->base_daily_wage ?: 0) + (float) ($p->seniority_daily ?: 0);
        $sum = 0; $lines = [];
        foreach ($slips as $s) {
            $storedDaily = (float) $s->daily_wage + (float) ($s->seniority_base ?? 0);
            $days = (float) $s->work_days + (float) ($s->paid_leave_days ?? 0);
            $diff = (int) round(($currentDaily - $storedDaily) * $days);
            if ($diff === 0) continue;
            $sum += $diff;
            $lines[] = Payslip::monthName($s->month) . ": (" . number_format($currentDaily) . ' − ' . number_format($storedDaily)
                . ") × {$days} روز = " . number_format($diff);
        }
        if ($sum === 0) {
            return back()->with('ok', 'مزد فعلی با فیش‌های بازه یکسان است — معوقاتی وجود ندارد.');
        }

        $note = "معوقات اصلاح حکم — مبنا: مزد روزانه فعلی " . number_format($currentDaily) . " ریال\n" . implode("\n", $lines);
        PayrollEngine::calculate($p, $year, $target, ['retro_pay' => $sum, 'retro_note' => $note]);
        \App\Services\AuditLogger::updated(
            Payslip::where('personnel_id', $p->id)->where('year', $year)->where('month', $target)->first(),
            ['retro_pay' => 'درج معوقات ' . number_format($sum)]
        );

        return back()->with('ok', '💰 معوقات ' . number_format($sum) . ' ریال (' . $slips->count()
            . ' ماه نهایی‌شده) در فیش ' . Payslip::monthName($target) . " {$year} درج شد — ریز محاسبه در فیش ثبت است و دوره‌های بسته دست‌نخورده ماندند.");
    }

    /* ═══ (v5.14) نهایی‌سازی تکی/گروهی فیش‌ها + حذف ═══ */

    /** تغییر وضعیت یک فیش: draft ↔ final (نهایی = قابل استفاده در نامه بانکی/لیست بیمه) */
    public function setStatus(Request $r, Payslip $payslip)
    {
        $r->validate(['status' => 'required|in:draft,final,paid']);
        $original = $payslip->getOriginal();
        $payslip->update(['status' => $r->status]);
        \App\Services\AuditLogger::updated($payslip, $original);
        $labels = ['draft' => 'پیش‌نویس', 'final' => 'نهایی', 'paid' => 'پرداخت‌شده'];
        return back()->with('ok', "فیش {$payslip->personnel->full_name} به وضعیت «{$labels[$r->status]}» تغییر کرد.");
    }

    /** نهایی‌سازی گروهی همه فیش‌های ماه (یا انتخاب‌شده‌ها) */
    public function bulkFinalize(Request $r)
    {
        $r->validate(['year' => 'required|integer', 'month' => 'required|integer|min:1|max:12']);
        $q = Payslip::where('year', $r->year)->where('month', $r->month)->where('status', 'draft');
        if ($r->filled('slip_ids')) $q->whereIn('id', (array) $r->slip_ids);
        $n = $q->count();
        $ids = $q->pluck('id');
        $q->update(['status' => 'final']);
        $monthName = Payslip::monthName((int) $r->month);

        /* 🤖 (v5.55) ارسال خودکار فیش به ربات پرسنل پس از نهایی‌سازی — کلید payslip_bot_auto */
        $botMsg = '';
        if ($n > 0 && \App\Models\AppSetting::get('payslip_bot_auto', '0') === '1') {
            $sent = 0;
            foreach (Payslip::whereIn('id', $ids)->with('personnel')->get() as $slip) {
                if (\App\Services\PayslipNotifier::send($slip, $r->user()?->id)['ok']) $sent++;
            }
            $botMsg = " — 🤖 {$sent} فیش به ربات پرسنل ارسال شد.";
        }

        return back()->with('ok', $n
            ? "{$n} فیش {$monthName} {$r->year} نهایی شد — اکنون نامه بانکی و لیست بیمه قابل صدور است.{$botMsg}"
            : 'فیش پیش‌نویسی برای نهایی‌سازی نبود (همه از قبل نهایی‌اند).');
    }

    /* ═══════════ 🤖💵 (v5.55) ارسال فیش حقوقی به ربات پیام‌رسان پرسنل ═══════════ */

    /** ارسال تکی — از صفحه فیش؛ ارسال مجدد آزاد است (مثلاً پس از اصلاح) */
    public function sendBot(Request $r, Payslip $payslip)
    {
        $res = \App\Services\PayslipNotifier::send($payslip, $r->user()?->id);
        return back()->with($res['ok'] ? 'ok' : 'err', ($res['ok'] ? '🤖 ' : '') . $res['msg']);
    }

    /** ارسال گروهی فیش‌های نهایی/پرداخت‌شده ماه — پیش‌فرض فقط ارسال‌نشده‌ها (ضدتکرار bot_sent_at) */
    public function sendBotBulk(Request $r)
    {
        $r->validate(['year' => 'required|integer', 'month' => 'required|integer|min:1|max:12']);
        $q = Payslip::where('year', $r->year)->where('month', $r->month)
            ->whereIn('status', ['final', 'paid'])->with('personnel');
        if (!$r->boolean('resend')) $q->whereNull('bot_sent_at'); // تیک «ارسال مجدد به همه» نخورده → فقط جدیدها
        $slips = $q->get();

        $sent = 0; $noBot = [];
        foreach ($slips as $slip) {
            $res = \App\Services\PayslipNotifier::send($slip, $r->user()?->id);
            $res['ok'] ? $sent++ : $noBot[] = $slip->personnel->full_name ?? ('#' . $slip->id);
        }

        $monthName = Payslip::monthName((int) $r->month);
        if (!$slips->count()) return back()->with('ok', "فیش نهایی ارسال‌نشده‌ای برای {$monthName} {$r->year} نبود (پیش‌نویس‌ها ارسال نمی‌شوند).");
        $msg = "🤖 {$sent} فیش {$monthName} {$r->year} به ربات پرسنل ارسال شد.";
        if ($noBot) $msg .= ' بدون ربات فعال: ' . implode('، ', array_slice($noBot, 0, 5)) . (count($noBot) > 5 ? ' و…' : '');
        return back()->with('ok', $msg);
    }

    /** بازگشت گروهی به پیش‌نویس (برای اصلاح مجدد) */
    public function bulkUnfinalize(Request $r)
    {
        $r->validate(['year' => 'required|integer', 'month' => 'required|integer|min:1|max:12']);
        $n = Payslip::where('year', $r->year)->where('month', $r->month)->where('status', 'final')->update(['status' => 'draft']);
        return back()->with('ok', "{$n} فیش به پیش‌نویس برگشت — پس از اصلاح دوباره نهایی کنید.");
    }

    /** حذف کامل یک فیش (با آزادسازی اقساط متصل) */
    public function destroy(Payslip $payslip)
    {
        // اقساط متصل به این فیش آزاد می‌شوند (به دفتر بدهی برمی‌گردند)
        \App\Models\DebtInstallment::where('payslip_id', $payslip->id)->update(['payslip_id' => null, 'status' => 'pending']);
        \App\Models\PayslipDeduction::where('payslip_id', $payslip->id)->delete();
        \App\Services\AuditLogger::deleted($payslip);
        $name = $payslip->personnel->full_name ?? '';
        $payslip->delete();
        return back()->with('ok', "فیش {$name} حذف شد — اقساط متصل آزاد و به دفتر بدهی برگشتند.");
    }

    /** (v5.14) آرشیو آکاردئونی: فهرست ماه‌های دارای فیش با شمارنده وضعیت */
    public static function archiveMonths(): array
    {
        return Payslip::selectRaw("year, month, COUNT(*) n,
                SUM(CASE WHEN status='draft' THEN 1 ELSE 0 END) drafts,
                SUM(CASE WHEN status='final' THEN 1 ELSE 0 END) finals,
                SUM(CASE WHEN status='paid' THEN 1 ELSE 0 END) paids,
                SUM(net_pay) total_net")
            ->groupBy('year', 'month')->orderByDesc('year')->orderByDesc('month')->get()->all();
    }

    public function export(Request $r)
    {
        $year = (int)$r->input('year'); $month = (int)$r->input('month');
        $path = storage_path("app/payroll_{$year}_{$month}.xlsx");
        ExcelService::exportPayroll($year, $month, $path);
        return response()->download($path, "حقوق-و-دستمزد-{$year}-{$month}.xlsx");
    }

    /* -------- تنظیمات سالانه حقوق -------- */
    public function settings(Request $r)
    {
        $now = Jalalian::now();
        $year = (int)$r->input('year', $now->getYear());
        return view('payroll.settings', [
            'year' => $year,
            'setting' => PayrollSetting::forYear($year) ?? new PayrollSetting(['year' => $year]),
        ]);
    }

    public function saveSettings(Request $r)
    {
        $data = $r->validate([
            'year' => 'required|integer',
            'min_daily_wage' => 'required|numeric|min:0',
            'housing_allowance' => 'required|numeric|min:0',
            'grocery_allowance' => 'required|numeric|min:0',
            'child_allowance_per_child' => 'nullable|numeric|min:0',
            'marriage_allowance' => 'nullable|numeric|min:0',
            'seniority_daily_default' => 'nullable|numeric|min:0',
            'overtime_factor' => 'required|numeric', 'night_factor' => 'required|numeric',
            'friday_factor' => 'required|numeric', 'holiday_factor' => 'required|numeric',
            'shift_morning_evening' => 'required|numeric', 'shift_three_rotation' => 'required|numeric',
            'shift_night_included' => 'required|numeric', 'insurance_worker_rate' => 'required|numeric',
            'monthly_legal_hours' => 'required|numeric',
            'insurance_daily_cap' => 'nullable|numeric|min:0',
        ]);
        // قواعد قانونی کارگاه (چک‌باکس‌ها)
        $data['pay_night_for_shift_workers'] = $r->boolean('pay_night_for_shift_workers');
        $data['monthly_leave_payout'] = $r->boolean('monthly_leave_payout');
        $data['insurance_daily_cap'] = (int) $r->input('insurance_daily_cap', 0);
        // انطباق قانونی v5.1: رویه اضافه‌کار شیفت ۱۲/۲۴ + سیاست استعلاجی + هشدار تبصره م۵۹
        $data['shift1224_ot_policy'] = in_array($r->input('shift1224_ot_policy'), ['legal', 'agreed4']) ? $r->input('shift1224_ot_policy') : 'legal';
        $data['sick_pay_policy'] = in_array($r->input('sick_pay_policy'), ['none', 'first3', 'full']) ? $r->input('sick_pay_policy') : 'none';
        $data['daily_ot_warning'] = $r->boolean('daily_ot_warning');
        // (v5.12) بیمه‌پذیری کمک‌هزینه غذای نقدی (م۳۰ ق.ت.ا) + تایید جدول مالیات سال
        $data['food_allowance_insurable'] = $r->boolean('food_allowance_insurable');
        $data['tax_table_confirmed'] = $r->boolean('tax_table_confirmed');
        // (v5.23) معافیت مالیاتی مزایای رفاهی/انگیزشی — آرای هیات عمومی دیوان عدالت اداری
        $data['welfare_tax_exempt'] = $r->boolean('welfare_tax_exempt');

        // پلکان مالیات
        $brackets = [];
        foreach ((array)$r->input('tax_up_to', []) as $i => $upTo) {
            $rate = $r->input("tax_rate.$i");
            if ($rate === null || $rate === '') continue;
            $brackets[] = ['up_to' => $upTo !== '' ? (float)$upTo : null, 'rate' => (float)$rate / 100];
        }
        $data['tax_brackets'] = $brackets;

        PayrollSetting::updateOrCreate(['year' => $data['year']], $data);
        return back()->with('ok', 'تنظیمات حقوق سال ' . $data['year'] . ' ذخیره شد.');
    }

    /**
     * چاپ توافق‌نامه کتبی کسر اقساط از مزد — ماده ۴۵ قانون کار:
     * کسر اقساط وام/مساعده از مزد فقط با توافق (درخواست کتبی) کارگر مجاز است.
     */
    public function debtAgreement(\App\Models\PersonnelDebt $debt)
    {
        $debt->load('personnel.jobTitle');
        return view('payroll.debt-agreement', ['debt' => $debt]);
    }

    /** بارگذاری اسکن توافق‌نامه امضاشده در پرونده بدهی */
    public function uploadDebtAgreement(Request $r, \App\Models\PersonnelDebt $debt)
    {
        $r->validate(['agreement' => 'required|file|mimes:pdf,jpg,jpeg,png|max:8192'],
            [], ['agreement' => 'فایل توافق‌نامه']);
        $path = $r->file('agreement')->store('debt-agreements');
        $debt->update(['agreement_path' => $path, 'agreement_signed_at' => now()]);
        return back()->with('ok', 'توافق‌نامه کتبی کسر اقساط (ماده ۴۵) در پرونده بدهی بایگانی شد.');
    }

    /**
     * تسویه مرخصی پایان سال — واریز مانده مرخصی استفاده‌نشده به فیش اسفند:
     * مانده کارت مرخصی × (مزد روزانه + پایه سنوات) به فیش اضافه و در کارت
     * به‌عنوان «بازخریدشده» ثبت می‌شود (رویه مساعدتر از ماده ۶۶ — به نفع کارگر، مجاز).
     */
    public function yearEndLeavePayout(Request $r)
    {
        $r->validate(['year' => 'required|integer'], [], ['year' => 'سال']);
        $year = (int) $r->year;
        $month = 12; // اسفند

        $paid = 0; $skipped = [];
        foreach (\App\Models\Personnel::where('status', 'active')->orderByRaw('CAST(code AS INTEGER) ASC')->get() as $p) {
            $card = \App\Services\LeaveBalanceService::card($p, $year);
            $remaining = $card->remaining;
            if ($remaining <= 0) continue;

            $slip = Payslip::where('personnel_id', $p->id)->where('year', $year)->where('month', $month)->first();
            if (!$slip) { $skipped[] = $p->full_name; continue; }
            if ((int) $slip->unused_leave_amount > 0) continue; // قبلاً تسویه شده — ضد پرداخت دوباره

            $amount = (int) round($remaining * ((float) $slip->daily_wage + (float) $slip->seniority_base));
            $slip->update([
                'unused_leave_days' => $remaining,
                'unused_leave_amount' => $amount,
                'total_earnings' => (int) $slip->total_earnings + $amount,
                'notes' => trim(($slip->notes ? $slip->notes . ' | ' : '') . 'تسویه مرخصی پایان سال: ' . $remaining . ' روز = ' . number_format($amount) . ' ریال'),
            ]);
            \App\Services\PayslipLedgerSync::apply($slip);
            $card->update(['payout_days' => (float) $card->payout_days + $remaining,
                'notes' => trim(($card->notes ? $card->notes . ' | ' : '') . 'تسویه پایان سال در فیش اسفند: ' . $remaining . ' روز')]);
            $paid++;
        }

        $msg = "تسویه مرخصی پایان سال {$year}: مانده مرخصی {$paid} نفر به فیش اسفند اضافه شد.";
        if ($skipped) $msg .= ' (بدون فیش اسفند — ابتدا فیش صادر کنید: ' . implode('، ', array_slice($skipped, 0, 5)) . (count($skipped) > 5 ? ' و...' : '') . ')';
        return back()->with($paid ? 'ok' : 'err', $paid ? $msg : 'هیچ پرداختی انجام نشد — ' . ($skipped ? 'برای پرسنل دارای مانده، فیش اسفند صادر نشده است.' : 'مانده مرخصی‌ای وجود ندارد یا قبلاً تسویه شده.'));
    }

    /* ═══════════ یکپارچگی با سامانه مودیان ═══════════
     * هر فیش حقوقی یک «شناسه ارسال پایدار» دارد که با ویرایش/محاسبه مجدد
     * تغییر نمی‌کند؛ ارسال دوباره بدون تغییر رد می‌شود و ویرایش پس از ارسال،
     * خودکار «اصلاحیه» صادر می‌کند (MoadianDispatcher). */

    /** ارسال تکی فیش به سامانه مودیان */
    public function sendSlipToMoadian(Payslip $payslip)
    {
        $res = \App\Services\Moadian\MoadianDispatcher::send($payslip);
        return back()->with($res['ok'] ? 'ok' : 'err', $res['message']);
    }

    /** ابطال فیش در سازمان */
    public function cancelSlipInMoadian(Payslip $payslip)
    {
        $res = \App\Services\Moadian\MoadianDispatcher::cancel($payslip);
        return back()->with($res['ok'] ? 'ok' : 'err', $res['message']);
    }

    /** ارسال گروهی فیش‌های ماه (همه یا انتخابی) */
    public function bulkSendSlipsToMoadian(Request $r)
    {
        $r->validate(['year' => 'required|integer', 'month' => 'required|integer|min:1|max:12']);
        $q = Payslip::with('personnel')->where('year', (int) $r->year)->where('month', (int) $r->month);
        if ($r->filled('slip_ids')) {
            $q->whereIn('id', (array) $r->input('slip_ids'));
        }
        $slips = $q->get()->filter(fn ($s) => (float) $s->net_pay > 0);

        if ($slips->isEmpty()) {
            return back()->with('err', 'فیش قابل ارسالی یافت نشد (فیش با خالص صفر ارسال نمی‌شود).');
        }

        $out = \App\Services\Moadian\MoadianDispatcher::sendBulk($slips);
        return back()->with('moadian_bulk', $out)
            ->with('ok', "ارسال گروهی فیش‌ها: {$out['sent']} اصلی + {$out['corrective']} اصلاحیه | {$out['skipped']} بدون تغییر (رد شد) | {$out['failed']} خطا.");
    }
}