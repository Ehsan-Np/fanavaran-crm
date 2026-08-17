<?php

namespace App\Http\Controllers;

use App\Models\AppSetting;
use App\Models\Personnel;
use App\Models\PersonnelDependent;
use App\Services\ChildAllowanceService;
use Illuminate\Http\Request;
use Morilog\Jalali\Jalalian;

/**
 * داشبورد کنترل قانونی حق اولاد (ماده ۸۶ تامین اجتماعی):
 *  - وضعیت شمول هر فرزندِ هر پرسنل با دلیل قانونی
 *  - پسران در آستانه ۱۸ سالگی (هشدار قطع خودکار)
 *  - دختران نیازمند کنترل ۶ماهه شناسنامه + ارسال پیامک یادآوری
 *  - ثبت سریع «ازدواج فرزند دختر» و «ارائه شناسنامه»
 */
class ChildAllowanceController extends Controller
{
    public function index(Request $r)
    {
        $now = Jalalian::now();
        $year = (int) $r->input('year', $now->getYear());
        $month = (int) $r->input('month', $now->getMonth());

        $rows = [];
        $people = Personnel::with('children')->where('status', 'active')
            ->orderByRaw('CAST(code AS INTEGER) ASC')->get()
            ->filter(fn ($p) => $p->children->count() > 0);

        foreach ($people as $p) {
            $rows[] = ['personnel' => $p, 'eval' => ChildAllowanceService::evaluate($p, $year, $month)];
        }

        // پسران که ظرف ۶ ماه آینده ۱۸ ساله می‌شوند (هشدار پیشگیرانه)
        $soon18 = PersonnelDependent::with('personnel')
            ->where('relation', 'child')->where('gender', 'male')
            ->whereNotNull('birth_date')->get()
            ->filter(function ($c) {
                if (!$c->personnel || $c->personnel->status !== 'active' || $c->is_student || $c->is_disabled) return false;
                $eighteenth = ChildAllowanceService::eighteenthBirthday($c); // به تقویم شمسی
                return $eighteenth->isFuture() && now()->diffInDays($eighteenth) <= 183;
            })->values();

        return view('payroll.child-allowance', [
            'rows' => $rows,
            'year' => $year, 'month' => $month,
            'dueReminders' => ChildAllowanceService::daughtersDueForReminder(),
            'soon18' => $soon18,
            'require720' => AppSetting::get('child_allowance_require_720', '0') === '1',
            'daughterRule' => ChildAllowanceService::daughterRule(),
        ]);
    }

    /** ارسال دستی پیامک‌های یادآوری ۶ماهه (پرسنل + مسئول نیروی انسانی) */
    public function sendReminders(Request $r)
    {
        $sent = ChildAllowanceService::sendReminders($r->user()?->id);
        return back()->with('ok', $sent
            ? "پیامک یادآوری ارائه شناسنامه برای {$sent} فرزند دختر ارسال شد (پرسنل + مسئول نیروی انسانی)."
            : 'در حال حاضر هیچ فرزند دختری موعد یادآوری ۶ماهه‌اش نرسیده است.');
    }

    /** ثبت ازدواج فرزند دختر → قطع حق اولاد از تاریخ ازدواج */
    public function markMarried(Request $r, PersonnelDependent $child)
    {
        $r->validate(['marriage_date_j' => 'required|string|max:10'], [], ['marriage_date_j' => 'تاریخ ازدواج']);
        if ($child->gender !== 'female') return back()->with('err', 'این عملیات فقط برای فرزند دختر است.');

        $child->update([
            'marital_status' => 'married',
            'marriage_date_j' => $r->marriage_date_j,
            'last_id_check_j' => Jalalian::now()->format('Y/m/d'),
        ]);

        \App\Services\ManagementNotifier::notify(
            'قطع حق اولاد — ازدواج فرزند دختر',
            "فرزند: {$child->full_name} — پرسنل: " . ($child->personnel->full_name ?? '')
            . "\nتاریخ ازدواج: {$r->marriage_date_j} — حق اولاد این فرزند از فیش‌های بعدی حذف می‌شود."
            . "\nفیش‌های ماه جاری را «محاسبه مجدد» کنید تا اعمال شود."
        );

        return back()->with('ok', "ازدواج «{$child->full_name}» ثبت شد — حق اولاد این فرزند طبق ماده ۸۶ قطع می‌شود. فیش ماه جاری را محاسبه مجدد کنید.");
    }

    /** ثبت ارائه شناسنامه و تایید تجرد (نتیجه کنترل ۶ماهه) */
    public function markChecked(PersonnelDependent $child)
    {
        $child->update([
            'last_id_check_j' => Jalalian::now()->format('Y/m/d'),
            'marital_status' => $child->gender === 'female' ? 'single' : $child->marital_status,
        ]);
        return back()->with('ok', "ارائه شناسنامه «{$child->full_name}» ثبت شد — وضعیت: مجرد، مشمول حق اولاد. کنترل بعدی: ۶ ماه دیگر.");
    }

    /** ذخیره قواعد: شرط ۷۲۰ روز بیمه + قاعده فرزندان اناث */
    public function toggle720(Request $r)
    {
        $on = $r->boolean('require_720');
        AppSetting::set('child_allowance_require_720', $on ? '1' : '0');

        $rule = $r->input('daughter_rule') === 'strict' ? 'strict' : 'until_marriage';
        AppSetting::set('child_allowance_daughter_rule', $rule);

        $msg = ($on
            ? 'شرط ۷۲۰ روز سابقه بیمه فعال شد (نیازمند درون‌ریزی سوابق بیمه).'
            : 'شرط ۷۲۰ روز سابقه بیمه غیرفعال است.')
            . ' قاعده فرزندان دختر: ' . ($rule === 'strict'
                ? 'قرائت سخت‌گیرانه ماده ۸۶ (بالای ۱۸ فقط با تحصیل).'
                : 'تا زمان ازدواج مشمول (با کنترل ۶ماهه شناسنامه).')
            . ' برای اعمال، فیش‌های ماه جاری را محاسبه مجدد کنید.';
        return back()->with('ok', $msg);
    }

    /* ═══════════ ثبت گواهی اشتغال به تحصیل — فرزند پسر بالای ۱۸ سال ═══════════
     * ماده ۸۶ بند ۲ ق.ت.ا: فرزند بالای ۱۸ سال فقط در صورت «اشتغال منحصر به
     * تحصیل» (تا پایان تحصیل) مشمول حق اولاد می‌ماند — گواهی تحصیلی معتبر
     * هر سال تحصیلی باید اخذ، بایگانی و تاریخ اعتبار آن ثبت شود. */
    public function saveStudentCert(Request $r, PersonnelDependent $child)
    {
        $data = $r->validate([
            'is_student' => 'required|boolean',
            'student_cert_expire_j' => 'nullable|string|max:10',
            'student_cert_file' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:8192',
        ], [], ['student_cert_expire_j' => 'تاریخ اعتبار گواهی', 'student_cert_file' => 'فایل گواهی تحصیلی']);

        $upd = [
            'is_student' => (bool) $data['is_student'],
            'student_cert_expire_j' => $data['student_cert_expire_j'] ?? null,
            'last_id_check_j' => Jalalian::now()->format('Y/m/d'),
        ];
        if ($r->hasFile('student_cert_file')) {
            $upd['student_cert_file'] = $r->file('student_cert_file')->store('dependents', 'public');
        }
        $original = $child->getOriginal();
        $child->update($upd);
        \App\Services\AuditLogger::updated($child->refresh(), $original);

        return back()->with('ok', $data['is_student']
            ? "گواهی اشتغال به تحصیل «{$child->full_name}» ثبت شد — حق اولاد تا پایان اعتبار گواهی ادامه می‌یابد (ماده ۸۶ بند ۲). فیش ماه جاری را محاسبه مجدد کنید."
            : "وضعیت تحصیل «{$child->full_name}» به «غیرمحصل» تغییر کرد — در صورت بالای ۱۸ سال بودن، حق اولاد قطع می‌شود.");
    }

    /* ═══════════ کسر اضافه‌پرداخت حق اولاد ═══════════
     * اگر رویداد قطع (ازدواج دختر / پایان تحصیل پسر / ۱۸سالگی) با تاخیر ثبت
     * شود و ماه‌هایی حق اولاد اضافه پرداخت شده باشد، مبلغ مازاد به‌عنوان
     * «بدهی» در دفتر بدهی پرسنل ثبت و طبق ماده ۴۴ ق.کار (سقف ¼ مزد)
     * از فیش‌های بعدی کسر می‌شود. */
    public function recoverOverpaid(Request $r, PersonnelDependent $child)
    {
        $data = $r->validate([
            'months' => 'required|integer|min:1|max:24',
            'monthly_amount' => 'required|numeric|min:1',
            'installment' => 'nullable|numeric|min:0',
            'note' => 'nullable|string|max:300',
        ], [], ['months' => 'تعداد ماه اضافه‌پرداخت', 'monthly_amount' => 'مبلغ ماهانه حق اولاد']);

        $total = (int) round($data['months'] * $data['monthly_amount']);
        $installment = (int) (($data['installment'] ?? 0) ?: $total); // پیش‌فرض: یکجا در فیش بعدی

        $debt = \App\Models\PersonnelDebt::create([
            'personnel_id' => $child->personnel_id,
            'kind' => 'advance', // ماهیت: طلب کارفرما — در چرخه کسر ماهانه دفتر بدهی
            'principal' => $total,
            'remaining' => $total,
            'monthly_installment' => $installment,
            'received_date' => now()->toDateString(),
            'received_jdate' => Jalalian::now()->format('Y/m/d'),
            'status' => 'open',
            'notes' => 'استرداد اضافه‌پرداخت حق اولاد «' . $child->full_name . '» — '
                . $data['months'] . ' ماه × ' . number_format((float) $data['monthly_amount']) . ' ریال'
                . ($data['note'] ? ' | ' . $data['note'] : '')
                . ' | مبنا: ماده ۸۶ ق.ت.ا (پرداخت من غیر حق) + ماده ۴۴ ق.کار (سقف کسر ¼ مزد)',
        ]);
        \App\Services\AuditLogger::created($debt);

        return back()->with('ok', 'بدهی استرداد اضافه‌پرداخت حق اولاد به مبلغ ' . number_format($total)
            . ' ریال (' . \App\Services\Money::toman($total) . ' تومان) برای '
            . ($child->personnel->full_name ?? '') . ' ثبت شد — با قسط ماهانه '
            . number_format($installment) . ' ریال از فیش‌های بعدی کسر می‌شود (سقف ¼ مزد، ماده ۴۴ رعایت می‌گردد).');
    }
}
