<?php

namespace Database\Seeders;

use App\Models\AttendanceRecord;
use App\Models\Contract;
use App\Models\LeaveRequest;
use App\Models\Personnel;
use App\Models\PersonnelDebt;
use App\Models\Payslip;
use App\Services\PayrollEngine;
use Illuminate\Database\Seeder;
use Morilog\Jalali\Jalalian;

/**
 * ═══════════════════════════════════════════════════════════════
 *  سیدر نمایش کامل قابلیت‌ها (دموی جامع فازهای اخیر)
 * ═══════════════════════════════════════════════════════════════
 *  می‌سازد:
 *   ۱) کارکرد کامل «ماه جاری» برای همه پرسنل (چرخش دقیق ۱۲/۲۴ تیم‌ها +
 *      اداری برای دفتر) → پایه محاسبه حقوق ساعتی
 *   ۲) فیش حقوقی ماه جاری همه پرسنل (موتور ساعتی + ماده ۵۷/۵۸ + حق اولاد م۸۶)
 *   ۳) وام و مساعده نمونه با قسط کسرشده + توافق‌نامه م۴۵
 *   ۴) قرارداد کار نمونه با داور مرضی‌الطرفین + ۲ ضامن (چک/سفته)
 *   ۵) درخواست‌های مرخصی نمونه (استحقاقی/استعلاجی با پیوست)
 *   ۶) یک پرسنل ترک‌کار با فیش تسویه خودکار (تب پرسنل ترک کار)
 *   ۷) چند فرزند دختر در موعد کنترل ۶ماهه حق اولاد
 *
 *  idempotent: اجرای دوباره داده تکراری نمی‌سازد.
 */
class DemoShowcaseSeeder extends Seeder
{
    public function run(): void
    {
        $now = Jalalian::now();
        $jy = $now->getYear();
        $jm = $now->getMonth();

        $this->seedUsersForAllPersonnel();
        $this->seedTodosAndChat();
        $this->seedMonthAttendance($jy, $jm);
        $this->seedDebts($jy, $jm);
        $this->seedPayslips($jy, $jm);
        $this->seedContract();
        $this->seedLeaves($jy, $jm);
        $this->seedTermination($jy, $jm);
        $this->seedCorrespondenceAndMoadian();
    }

    /* ── ۸) نمونه نامه داخلی + صورتحساب مودیان (شبیه‌سازی) ── */
    private function seedCorrespondenceAndMoadian(): void
    {
        if (\App\Models\InternalLetter::count() === 0) {
            $sender = Personnel::orderByRaw('CAST(code AS INTEGER) ASC')->skip(4)->first();
            $to     = Personnel::orderByRaw('CAST(code AS INTEGER) ASC')->first();
            if ($sender && $to) {
                $letter = \App\Models\InternalLetter::create([
                    'indicator_no'      => \App\Models\InternalLetter::nextIndicator(),
                    'subject'           => 'درخواست تامین قطعات یدکی خط تولید',
                    'body'              => "با سلام و احترام؛\nنظر به فرسودگی بلبرینگ‌های نوار نقاله خط ۲، خواهشمند است دستور خرید ۴ عدد بلبرینگ ۶۲۰۵ صادر گردد.",
                    'category'          => 'request',
                    'priority'          => 'urgent',
                    'from_personnel_id' => $sender->id,
                    'jdate'             => Jalalian::now()->format('Y/m/d H:i'),
                ]);
                \App\Models\InternalLetterRecipient::create(['letter_id' => $letter->id, 'personnel_id' => $to->id, 'kind' => 'to']);
            }
        }

        if (\App\Models\MoadianInvoice::count() === 0) {
            $inv = \App\Models\MoadianInvoice::create([
                'inty' => 1, 'inp' => 1, 'ins' => 1, 'setm' => 1,
                'indatim' => now(), 'jdate' => Jalalian::now()->format('Y/m/d'),
                'buyer_name' => 'شرکت خوراک دام و طیور نمونه', 'tob' => 2,
                'tinb' => '14003778990', 'status' => 'draft',
                'notes' => 'نمونه دمو — صورتحساب فروش پودر ماهی',
            ]);
            $item = new \App\Models\MoadianInvoiceItem([
                'invoice_id' => $inv->id, 'sstid' => '2710000123456',
                'sstt' => 'پودر ماهی ۶۰٪ پروتئین', 'mu' => '164',
                'am' => 5000, 'fee' => 450000, 'dis' => 0, 'vra' => 10,
            ]);
            $item->computeAmounts();
            $item->save();
            $inv->recalcTotals();
        }
    }


    /* ── ۰) حساب کاربری برای «همه» پرسنل دارای شماره موبایل ──
     * هر پرسنل با شماره خودش + رمز Demo@1234 وارد می‌شود.
     * حساب‌های ویژه (احسان/آرش/سمانه/یوسف) قبلاً با نقش خاص ساخته شده‌اند
     * و دست‌نخورده می‌مانند؛ بقیه با نقش «پرسنل» ساخته می‌شوند. */
    private function seedUsersForAllPersonnel(): void
    {
        $staffRole = \App\Models\Role::where('key', 'staff')->first();

        foreach (Personnel::whereNotNull('phone')->where('phone', '!=', '')->get() as $p) {
            if (\App\Models\User::where('mobile', $p->phone)->exists()) continue; // حساب ویژه موجود
            \App\Models\User::create([
                'name' => $p->full_name,
                'email' => 'user' . $p->id . '@fanavaran-darya.local',
                'mobile' => $p->phone,
                'password' => 'Demo@1234',
                'password_enabled' => true,
                'otp_enabled' => true,
                'personnel_id' => $p->id,
                'role_id' => $staffRole?->id,
                'mobile_verified_at' => now(),
                'is_active' => $p->status === 'active',
                'approval_status' => 'approved',
            ]);
        }
    }


    /* ── ۰.۵) کارهای روزانه + پیام چت نمونه (ویجت‌های داشبورد) ── */
    private function seedTodosAndChat(): void
    {
        $ehsan = Personnel::where('national_code', '3020372380')->first();
        $arash = Personnel::where('code', '1')->first();
        if (!$ehsan) return;

        if (!\App\Models\Todo::where('personnel_id', $ehsan->id)->exists()) {
            $today = Jalalian::now();
            \App\Models\Todo::create(['personnel_id' => $ehsan->id, 'title' => 'بررسی و ارسال لیست بیمه ماه قبل', 'priority' => 'high',
                'due_date' => now(), 'due_jdate' => $today->format('Y/m/d'), 'is_done' => false, 'repeat' => 'none', 'sort' => 1]);
            \App\Models\Todo::create(['personnel_id' => $ehsan->id, 'title' => 'پیگیری تمدید قراردادهای پرسنل', 'priority' => 'normal',
                'due_date' => now()->addDays(2), 'due_jdate' => Jalalian::fromCarbon(now()->addDays(2))->format('Y/m/d'), 'is_done' => false, 'repeat' => 'none', 'sort' => 2]);
            \App\Models\Todo::create(['personnel_id' => $ehsan->id, 'title' => 'کنترل ۶ماهه شناسنامه فرزندان دختر (حق اولاد)', 'priority' => 'normal',
                'due_date' => now()->addWeek(), 'due_jdate' => Jalalian::fromCarbon(now()->addWeek())->format('Y/m/d'), 'is_done' => false, 'repeat' => 'monthly', 'sort' => 3]);
        }

        // پیام نمونه در گروه چت (برای نمایش ویجت داشبورد)
        $room = \App\Models\ChatRoom::where('type', 'group')->first();
        if ($room && $arash && \App\Models\ChatMessage::where('room_id', $room->id)->count() === 0) {
            if (!$room->members->contains('personnel_id', $ehsan->id)) $room->members()->create(['personnel_id' => $ehsan->id, 'role' => 'member']);
            \App\Models\ChatMessage::create(['room_id' => $room->id, 'sender_id' => $arash->id,
                'body' => 'سلام همکاران، لطفاً گزارش تولید امروز را تا پایان شیفت ثبت کنید.', 'is_edited' => false, 'is_deleted' => false]);
        }
    }

    /* ── ۱) کارکرد ماه جاری: چرخش ۱۲/۲۴ برای شیفتی‌ها + اداری برای بقیه ── */
    private function seedMonthAttendance(int $jy, int $jm): void
    {
        $daysSoFar = min(Jalalian::now()->getDay() - 1, (new Jalalian($jy, $jm, 1))->getMonthDays());
        if ($daysSoFar < 3) return;

        // idempotent در سطح «روزِ هر پرسنل» (چک exists داخل حلقه) — رکوردهای موجود دست‌نخورده می‌مانند

        foreach (Personnel::where('status', 'active')->with('shiftAssignments.pattern')->get() as $p) {
            $asg = $p->shiftAssignments->whereNull('end_date')->first() ?? $p->shiftAssignments->first();

            for ($d = 1; $d <= $daysSoFar; $d++) {
                $c = (new Jalalian($jy, $jm, $d))->toCarbon();
                $jdate = sprintf('%d/%02d/%02d', $jy, $jm, $d);
                $exists = AttendanceRecord::where('personnel_id', $p->id)->whereDate('date', $c->toDateString())->exists();
                if ($exists) continue;

                if ($asg && $asg->pattern && $asg->pattern->type === 'cycle_12_24') {
                    // چرخش ۱۲/۲۴: فاز = (روز×۲ + آفست تیم) % 3 → صبح/شب/استراحت
                    $team = (int) ($asg->team_offset ?? 0);
                    $phase = (($d * 2) + $team) % 3;
                    if ($phase === 2) continue; // استراحت ۲۴س — بدون رکورد
                    $isNight = $phase === 1;
                    AttendanceRecord::create([
                        'personnel_id' => $p->id, 'date' => $c->toDateString(), 'jdate' => $jdate,
                        'day_type' => 'work',
                        'check_in' => $isNight ? '19:00' : '07:00',
                        'check_out' => $isNight ? '07:00' : '19:00',
                        'worked_minutes' => 720,
                        'night_minutes' => $isNight ? 420 : 0,
                        'overtime_minutes' => 0, // نوبتی: اضافه‌کار ماهانه م۵۷ در موتور حساب می‌شود
                        'friday_minutes' => $c->dayOfWeek === \Carbon\Carbon::FRIDAY ? 720 : 0,
                        'holiday_minutes' => 0, 'hourly_leave_minutes' => 0,
                    ]);
                } else {
                    // اداری: شنبه تا چهارشنبه ۷:۲۰ + پنجشنبه نیم‌روز
                    if ($c->dayOfWeek === \Carbon\Carbon::FRIDAY) continue;
                    $halfDay = $c->dayOfWeek === \Carbon\Carbon::THURSDAY;
                    AttendanceRecord::create([
                        'personnel_id' => $p->id, 'date' => $c->toDateString(), 'jdate' => $jdate,
                        'day_type' => 'work',
                        'check_in' => '08:00',
                        'check_out' => $halfDay ? '12:00' : '15:20',
                        'worked_minutes' => $halfDay ? 240 : 440,
                        'night_minutes' => 0, 'overtime_minutes' => 0,
                        'friday_minutes' => 0, 'holiday_minutes' => 0, 'hourly_leave_minutes' => 0,
                    ]);
                }
            }
        }
    }

    /* ── ۲) وام/مساعده نمونه — دفتر بدهی ── */
    private function seedDebts(int $jy, int $jm): void
    {
        if (PersonnelDebt::count() >= 3) return;

        $arash = Personnel::where('code', '1')->first();
        $ehsan = Personnel::where('national_code', '3020372380')->first();

        if ($arash && !PersonnelDebt::where('personnel_id', $arash->id)->where('kind', 'loan')->exists()) {
            PersonnelDebt::create([
                'personnel_id' => $arash->id, 'kind' => 'loan',
                'principal' => 500000000, 'remaining' => 500000000,
                'monthly_installment' => 50000000,
                'received_date' => now()->subMonths(2),
                'received_jdate' => Jalalian::fromCarbon(now()->subMonths(2))->format('Y/m/d'),
                'status' => 'open', 'notes' => 'وام ضروری — دمو',
            ]);
        }
        if ($ehsan && !PersonnelDebt::where('personnel_id', $ehsan->id)->where('kind', 'advance')->exists()) {
            PersonnelDebt::create([
                'personnel_id' => $ehsan->id, 'kind' => 'advance',
                'principal' => 80000000, 'remaining' => 80000000,
                'monthly_installment' => 20000000,
                'received_date' => now()->subMonth(),
                'received_jdate' => Jalalian::fromCarbon(now()->subMonth())->format('Y/m/d'),
                'status' => 'open', 'notes' => 'مساعده — دمو',
            ]);
        }
    }

    /* ── ۳) فیش حقوقی ماه جاری همه پرسنل + کسر یک قسط نمونه ── */
    private function seedPayslips(int $jy, int $jm): void
    {
        if (Payslip::where('year', $jy)->where('month', $jm)->count() > 5) return;

        foreach (Personnel::where('status', 'active')->get() as $p) {
            try {
                PayrollEngine::calculate($p, $jy, $jm, []);
            } catch (\Throwable $e) {
                \Log::warning('demo payslip failed for ' . $p->id . ': ' . $e->getMessage());
            }
        }

        // کسر قسط وام آرش از فیش (نمونه دفتر بدهی + sync)
        $debt = PersonnelDebt::where('kind', 'loan')->where('status', 'open')->first();
        if ($debt && $debt->installments()->count() === 0) {
            $slip = Payslip::where('personnel_id', $debt->personnel_id)->where('year', $jy)->where('month', $jm)->first();
            if ($slip && (int) $slip->net_pay > (int) $debt->monthly_installment) {
                $debt->deduct((int) $debt->monthly_installment, $jy, $jm, $slip->id, 'قسط ماهانه طبق توافق‌نامه ماده ۴۵');
                \App\Services\PayslipLedgerSync::apply($slip);
            }
        }
    }

    /* ── ۴) قرارداد نمونه: داور مرضی‌الطرفین + ضامنین ── */
    private function seedContract(): void
    {
        if (Contract::count() > 0) return;
        $p = Personnel::where('code', '2')->first();
        if (!$p) return;

        $tpl = \App\Models\ContractTemplate::where('is_default', true)->first()
            ?? \App\Models\ContractTemplate::first();

        $c = Contract::create([
            'personnel_id' => $p->id,
            'title' => 'قرارداد کار مدت معین ' . Jalalian::now()->getYear(),
            'contract_no' => 'Q-' . Jalalian::now()->getYear() . '-001',
            'body' => $tpl ? \App\Models\ContractTemplate::render($tpl->body, $p) : 'متن قرارداد کار مدت معین (نمونه دمو)',
            'is_html' => (bool) $tpl,
            'start_date' => now()->startOfYear(),
            'end_date' => now()->endOfYear(),
            'monthly_wage' => (float) $p->base_daily_wage * 30,
            'status' => 'draft',
            'template_id' => $tpl?->id,
            // داور مرضی‌الطرفین
            'arbitrator_name' => 'دکتر حسین محمدی‌فرد',
            'arbitrator_national' => '2280123456',
            'arbitrator_phone' => '09171234567',
            'arbitrator_address' => 'شیراز، خیابان زند، ساختمان وکلا، طبقه ۳',
            'arbitrator_notes' => 'کلیه اختلافات ناشی از تضامین و تعهدات مدنی این قرارداد (خارج از صلاحیت مراجع حل اختلاف کار) ابتدا به داوری ایشان ارجاع می‌گردد.',
        ]);

        $c->guarantors()->createMany([
            [
                'full_name' => 'رضا احمدی', 'father_name' => 'قاسم',
                'national_code' => '2281234567', 'phone' => '09173334455',
                'relation' => 'برادر همسر', 'job' => 'کاسب',
                'address' => 'شیراز، بلوار مدرس',
                'guarantee_type' => 'promissory', 'doc_number' => 'SF-445566',
                'amount' => 2000000000, 'notes' => 'سفته ضمانت حسن انجام کار',
            ],
            [
                'full_name' => 'مهدی کریمی', 'father_name' => 'عباس',
                'national_code' => '2290011223', 'phone' => '09170001122',
                'relation' => 'دوست خانوادگی', 'job' => 'کارمند بانک',
                'address' => 'شیراز، خیابان قصرالدشت',
                'guarantee_type' => 'cheque', 'doc_number' => 'CH-889900',
                'bank_name' => 'بانک ملت', 'amount' => 1500000000,
                'notes' => 'چک ضمانت',
            ],
        ]);
    }

    /* ── ۵) درخواست‌های مرخصی نمونه (انواع قانونی) ── */
    private function seedLeaves(int $jy, int $jm): void
    {
        if (LeaveRequest::count() > 0) return;
        $people = Personnel::where('status', 'active')->orderByRaw('CAST(code AS INTEGER) ASC')->take(4)->get();
        if ($people->count() < 3) return;

        $mk = fn ($d) => (new Jalalian($jy, $jm, min($d, 28)))->toCarbon();

        LeaveRequest::create([
            'personnel_id' => $people[1]->id, 'type' => 'daily',
            'from_date' => $mk(10), 'to_date' => $mk(11),
            'reason' => 'امور شخصی', 'status' => 'approved', 'flow_status' => 'approved',
        ]);
        LeaveRequest::create([
            'personnel_id' => $people[2]->id, 'type' => 'sick',
            'from_date' => $mk(5), 'to_date' => $mk(6),
            'reason' => 'سرماخوردگی — گواهی پزشک معالج پیوست شد',
            'status' => 'approved', 'flow_status' => 'approved',
            'attachment_path' => null, // در دمو فایل واقعی نداریم؛ مسیر خالی
        ]);
        LeaveRequest::create([
            'personnel_id' => $people[3]->id, 'type' => 'paternity',
            'from_date' => $mk(15), 'to_date' => $mk(17),
            'reason' => 'تولد فرزند (قانون حمایت از خانواده)', 'status' => 'pending', 'flow_status' => 'pending',
        ]);
    }

    /* ── ۶) پرسنل ترک‌کار نمونه + تسویه خودکار ── */
    private function seedTermination(int $jy, int $jm): void
    {
        if (Personnel::where('status', 'inactive')->whereNotNull('termination_date')->exists()) return;

        // آخرین پرسنل لیست (کمترین وابستگی دمو) را ترک کار می‌زنیم
        $p = Personnel::where('status', 'active')
            ->orderByRaw('CAST(code AS INTEGER) DESC')->first();
        if (!$p) return;

        $tDate = (new Jalalian($jy, $jm, max(1, Jalalian::now()->getDay() - 5)))->toCarbon();
        $tJdate = Jalalian::fromCarbon($tDate)->format('Y/m/d');

        $p->update([
            'termination_date' => $tDate,
            'termination_type' => 'resigned',
            'termination_reason' => 'استعفای شخصی — مهاجرت (نمونه دمو)',
            'status' => 'inactive',
        ]);
        $p->employmentRecords()->whereNull('end_date')->latest('start_date')->first()?->update([
            'end_date' => $tDate, 'end_jdate' => $tJdate,
            'end_type' => 'resigned', 'end_reason' => 'استعفای شخصی (دمو)',
        ]);
        $p->shiftAssignments()->whereNull('end_date')->update(['end_date' => $tDate]);
        \App\Models\User::where('personnel_id', $p->id)
            ->update(['is_active' => false, 'approval_status' => 'blocked']);

        // فیش تسویه خودکار (همان مسیر EmploymentController)
        try {
            app(\App\Http\Controllers\SettlementController::class)->createForTermination($p, $tJdate, null);
        } catch (\Throwable $e) {
            \Log::warning('demo settlement failed: ' . $e->getMessage());
        }
    }
}
