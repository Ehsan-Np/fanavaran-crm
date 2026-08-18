<?php

namespace App\Http\Controllers;

use App\Models\AppSetting;
use App\Models\EmploymentCertificate;
use App\Models\Payslip;
use App\Models\Personnel;
use App\Services\AuditLogger;
use App\Services\ManagementNotifier;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;
use Illuminate\Http\Request;
use Morilog\Jalali\Jalalian;

/**
 * گواهی اشتغال به کار (ماده ۱۸۷ قانون کار) —
 * پرسنل درخواست می‌دهد (هدف: وام/ضمانت/بانک/سفارت/...)،
 * مدیر تایید و گواهی رسمی با شماره، QR اصالت‌سنجی و سربرگ صادر می‌شود.
 */
class EmploymentCertificateController extends Controller
{
    private function me(): ?Personnel
    {
        return optional(auth()->user())->personnel;
    }

    private function isManager(): bool
    {
        $u = auth()->user();
        return $u && ($u->hasPermission('personnel.manage') || $u->hasPermission('letters.manage'));
    }

    /* ================= فهرست (کارتابل شخصی + مدیریتی) ================= */

    public function index(Request $r)
    {
        $me = $this->me();
        abort_unless($me, 403, 'حساب کاربری شما به پرونده پرسنلی متصل نیست.');

        $isManager = $this->isManager();
        $q = EmploymentCertificate::with(['personnel.jobTitle', 'approver'])->latest();
        if (!$isManager) $q->where('personnel_id', $me->id);
        if ($r->filled('status')) $q->where('status', $r->status);

        return view('certificates.index', [
            'certs' => $q->paginate(25)->withQueryString(),
            'me' => $me,
            'isManager' => $isManager,
            'pendingCount' => $isManager ? EmploymentCertificate::where('status', 'pending')->count() : 0,
            'purposes' => EmploymentCertificate::PURPOSES,
        ]);
    }

    /* ================= ثبت درخواست (پرسنل) ================= */

    public function store(Request $r)
    {
        $me = $this->me();
        abort_unless($me, 403);

        $data = $r->validate([
            'purpose' => 'required|in:' . implode(',', array_keys(EmploymentCertificate::PURPOSES)),
            'purpose_note' => 'nullable|string|max:300',
            'addressed_to' => 'required|string|max:200',
            'include_salary' => 'nullable|boolean',
            'validity_months' => 'required|in:1,2,3,6',
        ], [], ['addressed_to' => 'خطاب به', 'purpose' => 'هدف درخواست']);

        $cert = EmploymentCertificate::create([
            'cert_no' => EmploymentCertificate::nextNumber(),
            'personnel_id' => $me->id,
            'purpose' => $data['purpose'],
            'purpose_note' => $data['purpose_note'] ?? null,
            'addressed_to' => $data['addressed_to'],
            'include_salary' => $r->boolean('include_salary'), // درج حقوق فقط با رضایت خود پرسنل
            'include_insurance' => true,
            'validity_months' => $data['validity_months'],
            'status' => 'pending',
            'jdate' => Jalalian::now()->format('Y/m/d'),
            'public_token' => EmploymentCertificate::newToken(),
        ]);

        AuditLogger::created($cert);
        ManagementNotifier::notify('درخواست گواهی اشتغال',
            "درخواست جدید گواهی اشتغال از {$me->full_name} — هدف: {$cert->purposeLabel()} — خطاب به: {$cert->addressed_to}");

        return back()->with('ok', "درخواست گواهی اشتغال با شماره {$cert->cert_no} ثبت شد و پس از تایید مدیریت قابل چاپ است.");
    }

    /* ================= تایید / رد (مدیر) ================= */

    public function approve(Request $r, EmploymentCertificate $certificate)
    {
        abort_unless($this->isManager(), 403);
        $original = $certificate->getOriginal();
        $certificate->update([
            'status' => 'issued',
            'approved_by' => optional(auth()->user())->personnel_id,
            'approved_at' => now(),
            'issue_jdate' => Jalalian::now()->format('Y/m/d'),
        ]);
        AuditLogger::updated($certificate, $original);
        return back()->with('ok', "گواهی {$certificate->cert_no} تایید و صادر شد — اکنون قابل چاپ است.");
    }

    public function reject(Request $r, EmploymentCertificate $certificate)
    {
        abort_unless($this->isManager(), 403);
        $data = $r->validate(['reject_reason' => 'required|string|max:500'], [], ['reject_reason' => 'علت رد']);
        $original = $certificate->getOriginal();
        $certificate->update(['status' => 'rejected', 'reject_reason' => $data['reject_reason']]);
        AuditLogger::updated($certificate, $original);
        return back()->with('ok', 'درخواست رد شد و به پرسنل اطلاع داده می‌شود.');
    }

    /* ================= چاپ گواهی رسمی ================= */

    public function printView(EmploymentCertificate $certificate)
    {
        $me = $this->me();
        abort_unless($me && ($certificate->personnel_id === $me->id || $this->isManager()), 403);
        abort_unless($certificate->status === 'issued', 422, 'گواهی هنوز تایید/صادر نشده است.');

        $p = $certificate->personnel->load('jobTitle', 'department');

        // آخرین فیش برای درج حقوق (در صورت رضایت پرسنل)
        $lastSlip = $certificate->include_salary
            ? Payslip::where('personnel_id', $p->id)->orderByDesc('year')->orderByDesc('month')->first()
            : null;

        // سابقه بیمه (جمع روزهای شمرده‌شده)
        $insuranceDays = $certificate->include_insurance
            ? (int) \App\Models\InsuranceHistory::where('personnel_id', $p->id)->where('counted', 1)->sum('total_days')
            : 0;

        $qrOptions = new QROptions(['outputBase64' => true, 'scale' => 4, 'quietzoneSize' => 1]);
        $qr = (new QRCode($qrOptions))->render(route('certificates.public', $certificate->public_token));

        return view('certificates.print', [
            'cert' => $certificate,
            'p' => $p,
            'lastSlip' => $lastSlip,
            'insuranceDays' => $insuranceDays,
            'qr' => $qr,
        ]);
    }

    /** اصالت‌سنجی عمومی با اسکن QR — بدون ورود */
    public function publicView(string $token)
    {
        $cert = EmploymentCertificate::with('personnel.jobTitle')->where('public_token', $token)->firstOrFail();
        return view('certificates.public', ['cert' => $cert]);
    }
}
