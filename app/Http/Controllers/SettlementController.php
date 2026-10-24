<?php

namespace App\Http\Controllers;

use App\Models\Personnel;
use App\Models\Settlement;
use App\Services\EydiService;
use App\Services\SeniorityService;
use Illuminate\Http\Request;
use Morilog\Jalali\Jalalian;

/**
 * فیش تسویه حساب پایان قرارداد — دقیقاً مطابق «نمونه فرم تسویه حساب» شرکت
 * مطالبات/کسورات کاملاً قابل ویرایش + پیش‌محاسبه خودکار عیدی/سنوات + چاپ + امضای آنلاین
 */
class SettlementController extends Controller
{
    public function index(Request $r)
    {
        $q = Settlement::with('personnel');
        if ($r->filled('search')) {
            $s = trim($r->search);
            $q->where('number', 'like', "%$s%")
              ->orWhereHas('personnel', fn ($w) => $w->where('first_name', 'like', "%$s%")->orWhere('last_name', 'like', "%$s%"));
        }
        return view('settlements.index', [
            'settlements' => $q->orderByDesc('id')->paginate((int) \App\Services\Branding::get('pagination_per_page'))->withQueryString(),
            'personnel' => Personnel::orderByRaw('CAST(code AS INTEGER) ASC')->get(['id', 'code', 'first_name', 'last_name']),
        ]);
    }

    /** ساخت پیش‌نویس با پیش‌محاسبه خودکار عیدی/سنوات/مانده بدهی */
    public function store(Request $r)
    {
        $r->validate([
            'personnel_id' => 'required|exists:personnel,id',
            'period_start' => 'required|string|max:10',
            'period_end' => 'required|string|max:10',
        ], [], ['personnel_id' => 'پرسنل', 'period_start' => 'تاریخ شروع', 'period_end' => 'تاریخ پایان']);

        $p = Personnel::findOrFail($r->personnel_id);
        $settlement = $this->buildSettlement($p, $r->period_start, $r->period_end, $r->user());

        return redirect()->route('settlements.show', $settlement)
            ->with('ok', "پیش‌نویس تسویه {$settlement->number} با پیش‌محاسبه عیدی/سنوات/مرخصی/بدهی‌ها ساخته شد — اقلام را ویرایش کنید.");
    }

    /** ساخت خودکار تسویه هنگام ثبت ترک کار (فراخوانی از EmploymentController) */
    public function createForTermination(Personnel $p, string $terminationJdate, $user = null): Settlement
    {
        $startJ = $p->hire_date ? \Morilog\Jalali\Jalalian::fromDateTime($p->hire_date)->format('Y/m/d')
            : ((int) explode('/', $terminationJdate)[0]) . '/01/01';
        return $this->buildSettlement($p, $startJ, $terminationJdate, $user);
    }

    /** هسته مشترک ساخت پیش‌نویس تسویه با پیش‌محاسبه کامل قانونی */
    private function buildSettlement(Personnel $p, string $periodStart, string $periodEnd, $user = null): Settlement
    {
        $year = (int) explode('/', \App\Services\AttendanceImportService::normalizeDigits($periodEnd))[0];

        // کارکرد دوره از حضورغیاب (روز)
        $workedDays = $this->workedDaysInPeriod($p, $periodStart, $periodEnd);
        $dailyWage = (float) ($p->base_daily_wage ?: 0);

        // پیش‌محاسبه عیدی و سنوات دوره (طبق موتور محاسبات قانون کار موجود)
        $eydiCalc = EydiService::calculateEydi($p, $year);
        $sevCalc = EydiService::calculateSeverance($p, $year);

        // مطالبات پیش‌فرض (مطابق فرم نمونه — قابل ویرایش کامل)
        $claims = [
            ['title' => 'حقوق پایه', 'count' => (string) $workedDays, 'amount' => 0, 'note' => 'به صورت ماهیانه پرداخت و تصفیه شده'],
            ['title' => 'حق مسکن', 'count' => (string) $workedDays, 'amount' => 0, 'note' => 'به صورت ماهیانه پرداخت و تصفیه شده'],
            ['title' => 'حق بن', 'count' => (string) $workedDays, 'amount' => 0, 'note' => 'به صورت ماهیانه پرداخت و تصفیه شده'],
            ['title' => 'عیدی و پاداش ایام کارکرد', 'count' => (string) $workedDays, 'amount' => (int) ($eydiCalc['eydi'] ?? $eydiCalc['full_eydi'] ?? 0), 'note' => ''],
            ['title' => 'حق سنوات ایام کارکرد', 'count' => (string) $workedDays, 'amount' => (int) ($sevCalc['severance'] ?? 0), 'note' => ''],
        ];

        // بازخرید مانده مرخصی استحقاقی — ماده ۷۱ قانون کار (تنها محل مجاز پرداخت نقدی مرخصی)
        $endParts = explode('/', \App\Services\AttendanceImportService::normalizeDigits($periodEnd));
        $workedMonthsThisYear = isset($endParts[1]) ? (float) $endParts[1] : null;
        $leavePayout = \App\Services\LeaveBalanceService::settlementPayout(
            $p, $year, $dailyWage + (float) ($p->seniority_daily ?: 0), $workedMonthsThisYear);
        $claims[] = [
            'title' => 'بازخرید مانده مرخصی استحقاقی (ماده ۷۱)',
            'count' => (string) $leavePayout['days'],
            'amount' => $leavePayout['amount'],
            'note' => $leavePayout['days'] > 0 ? $leavePayout['days'] . ' روز × مزد روزانه — از کارت مرخصی' : 'مانده‌ای ندارد',
        ];

        // کسورات پیش‌فرض: مانده وام/مساعده باز — با debt_id برای بستن خودکار بدهی هنگام نهایی‌شدن
        $deductions = [];
        foreach (\App\Models\PersonnelDebt::where('personnel_id', $p->id)->where('status', 'open')->get() as $debt) {
            $deductions[] = [
                'title' => 'مانده ' . $debt->kind_label . ' (دریافت ' . $debt->received_jdate . ')',
                'count' => '', 'amount' => (int) $debt->remaining,
                'note' => 'کسر از تسویه — با نهایی‌شدن، بدهی بسته می‌شود', 'debt_id' => $debt->id,
            ];
        }

        $employer = \App\Models\AppSetting::get('settlement_employer_name', 'آقای آرش ابراهیم پور');

        return Settlement::create([
            'number' => Settlement::nextNumber(),
            'personnel_id' => $p->id,
            'contract_type' => 'تمام وقت',
            'period_start' => $periodStart, 'period_end' => $periodEnd,
            'worked_days' => $workedDays,
            'last_daily_wage' => $dailyWage,
            'child_count' => $p->children()->count(),
            'claims' => $claims, 'deductions' => $deductions,
            'total_claims' => array_sum(array_column($claims, 'amount')),
            'total_deductions' => array_sum(array_column($deductions, 'amount')),
            'net_amount' => array_sum(array_column($claims, 'amount')) - array_sum(array_column($deductions, 'amount')),
            'employer_name' => $employer,
            'statement' => Settlement::defaultStatement($p->full_name, $employer),
            'token' => \Illuminate\Support\Str::random(48),
            'created_by' => $user?->id,
        ]);
    }

    public function show(Settlement $settlement)
    {
        return view('settlements.show', ['s' => $settlement->load('personnel.jobTitle')]);
    }

    /** ویرایش کامل اقلام و مشخصات */
    public function update(Request $r, Settlement $settlement)
    {
        $r->validate([
            'decree_no' => 'nullable|string|max:30',
            'contract_type' => 'nullable|string|max:40',
            'period_start' => 'required|string|max:10',
            'period_end' => 'required|string|max:10',
            'worked_days' => 'required|integer|min:0',
            'last_daily_wage' => 'required|numeric|min:0',
            'employer_name' => 'nullable|string|max:150',
            'statement' => 'nullable|string',
            'claims' => 'nullable|array',
            'deductions' => 'nullable|array',
        ]);

        $claims = collect($r->input('claims', []))->filter(fn ($c) => trim($c['title'] ?? '') !== '')
            ->map(fn ($c) => ['title' => $c['title'], 'count' => $c['count'] ?? '', 'amount' => (int) ($c['amount'] ?? 0), 'note' => $c['note'] ?? ''])->values()->all();
        $deductions = collect($r->input('deductions', []))->filter(fn ($c) => trim($c['title'] ?? '') !== '')
            ->map(fn ($c) => ['title' => $c['title'], 'count' => $c['count'] ?? '', 'amount' => (int) ($c['amount'] ?? 0),
                              'note' => $c['note'] ?? '', 'debt_id' => isset($c['debt_id']) && $c['debt_id'] !== '' ? (int) $c['debt_id'] : null])->values()->all();

        $totalClaims = array_sum(array_column($claims, 'amount'));
        $totalDeductions = array_sum(array_column($deductions, 'amount'));

        $settlement->update($r->only('decree_no', 'contract_type', 'period_start', 'period_end', 'worked_days', 'last_daily_wage', 'employer_name', 'statement') + [
            'claims' => $claims, 'deductions' => $deductions,
            'total_claims' => $totalClaims, 'total_deductions' => $totalDeductions,
            'net_amount' => $totalClaims - $totalDeductions,
        ]);

        \App\Models\AppSetting::set('settlement_employer_name', (string) $r->employer_name);
        return back()->with('ok', 'فیش تسویه به‌روزرسانی شد — خالص: ' . number_format($totalClaims - $totalDeductions) . ' ریال');
    }

    public function destroy(Settlement $settlement)
    {
        $settlement->delete();
        return redirect()->route('settlements.index')->with('ok', 'فیش تسویه حذف شد.');
    }

    /** چاپ — دقیقاً با چیدمان فرم نمونه */
    public function printView(Settlement $settlement)
    {
        return view('settlements.print', ['s' => $settlement->load('personnel.jobTitle', 'personnel.department')]);
    }

    /** 📜 (v5.54) خروجی دوقلو ماده ۲۴: «توافق‌نامه عدم ادعا» — همراه رسید تسویه چاپ می‌شود */
    public function printAgreement(Settlement $settlement)
    {
        return view('settlements.agreement', ['s' => $settlement->load('personnel.jobTitle', 'personnel.department')]);
    }

    /** ارسال درخواست امضای آنلاین (OTP + مهر امضا/اثرانگشت) */
    public function requestSignature(Request $r, Settlement $settlement)
    {
        $p = $settlement->personnel;
        if (!$p->phone) return back()->with('err', 'شماره موبایل پرسنل ثبت نشده است.');

        $sig = \App\Models\SignatureRequest::create([
            'signable_type' => Settlement::class, 'signable_id' => $settlement->id,
            'personnel_id' => $p->id,
            'token' => \Illuminate\Support\Str::random(48),
            'status' => 'pending',
        ]);

        $url = route('sign.show', $sig->token);
        $msg = "همکار گرامی {$p->full_name}\nفیش تسویه حساب {$settlement->number} آماده امضای شماست:\n{$url}\n" . \App\Services\Branding::get('sms_footer');
        \App\Services\NotificationService::send(['kavenegar'], $msg, \App\Services\NotificationService::recipientFromPersonnel($p), $r->user()?->id);

        // ═══ یکپارچگی مالی: بدهی‌هایی که کل مانده‌شان در تسویه کسر شده، بسته می‌شوند ═══
        // تا در فیش‌های حقوقی بعدی «دوباره» کسر نشوند.
        $closed = [];
        foreach ($settlement->deductions ?? [] as $d) {
            if (empty($d['debt_id'])) continue;
            $debt = \App\Models\PersonnelDebt::find($d['debt_id']);
            if (!$debt || $debt->status !== 'open') continue;
            $applied = min((int) $d['amount'], (int) $debt->remaining);
            if ($applied <= 0) continue;
            $debt->installments()->create([
                'payslip_id' => null,
                'jyear' => (int) explode('/', $settlement->period_end)[0],
                'jmonth' => (int) explode('/', $settlement->period_end)[1],
                'amount' => $applied,
                'remaining_after' => max(0, $debt->remaining - $applied),
            ]);
            $debt->remaining = max(0, $debt->remaining - $applied);
            if ($debt->remaining === 0) $debt->status = 'settled';
            $debt->save();
            $closed[] = $debt->kind_label . ' ' . number_format($applied);
        }

        $settlement->update(['status' => 'final']);

        // 🔔 اطلاع مدیریت
        \App\Services\ManagementNotifier::notify(
            'تسویه حساب نهایی شد',
            "فیش تسویه {$settlement->number} برای {$p->full_name} نهایی و برای امضا ارسال شد. خالص: " . number_format($settlement->net_amount) . ' ریال'
            . (count($closed) ? ' | بدهی‌های بسته‌شده: ' . implode('، ', $closed) : '')
        );

        return back()->with('ok', 'لینک امضای آنلاین برای ' . $p->full_name . ' پیامک شد.'
            . (count($closed) ? ' بدهی‌های کسرشده در تسویه بسته شدند (' . implode('، ', $closed) . ') و دیگر از فیش حقوقی کسر نمی‌شوند.' : ''));
    }

    /* ---------------- helpers ---------------- */

    private function workedDaysInPeriod(Personnel $p, string $start, string $end): int
    {
        try {
            $n = \App\Services\AttendanceImportService::normalizeDigits(...);
            [$y1, $m1, $d1] = array_map('intval', explode('/', $n($start)));
            [$y2, $m2, $d2] = array_map('intval', explode('/', $n($end)));
            $gs = (new Jalalian($y1, $m1, $d1))->toCarbon();
            $ge = (new Jalalian($y2, $m2, $d2))->toCarbon()->endOfDay();
            $days = \App\Models\AttendanceRecord::where('personnel_id', $p->id)
                ->whereBetween('date', [$gs, $ge])->where('day_type', 'work')->count();
            return $days ?: (int) $gs->diffInDays($ge);
        } catch (\Throwable) {
            return 0;
        }
    }

    /**
     * گواهی کار — ماده ۱۸۷ قانون کار:
     * «کارفرمایان مکلفند پس از پایان قرارداد کار، بنا به درخواست کارگر،
     *  گواهی انجام کار با قید مدت، زمان شروع و پایان و نوع کار را به کارگر تسلیم نمایند.»
     */
    public function workCertificate(Settlement $settlement)
    {
        $settlement->load('personnel.jobTitle', 'personnel.department');
        return view('settlements.work-certificate', ['settlement' => $settlement]);
    }

    /**
     * اعلام خاتمه همکاری برای بیمه بیکاری — قانون بیمه بیکاری ۱۳۶۹:
     * در خاتمه غیرارادی، کارگر ۳۰ روز از تاریخ بیکاری فرصت مراجعه به اداره کار دارد.
     */
    public function unemploymentLetter(Settlement $settlement)
    {
        $settlement->load('personnel.jobTitle');
        return view('settlements.unemployment-letter', ['settlement' => $settlement]);
    }
}