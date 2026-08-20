<?php

namespace App\Services;

use App\Models\ApprovalFlow;
use App\Models\LeaveRequest;
use App\Models\MoneyRequest;
use App\Models\Personnel;
use App\Models\RequestApproval;

/**
 * موتور گردش کار تایید — قابل تنظیم توسط مدیر CRM
 *
 * هر نوع درخواست (مرخصی / مساعده / وام) زنجیره تایید جداگانه دارد:
 * سرپرست گروه ← مسئول نیروی انسانی ← مدیرعامل (یا هر ترتیب دلخواه دیگر)
 *
 * پس از تایید نهایی درخواست‌های مالی، در صورت فعال بودن auto_refer_finance
 * درخواست به حسابداری ارجاع و پس از واریز، رسید به کاربر و مدیران اطلاع‌رسانی می‌شود.
 */
class ApprovalEngine
{
    /** شروع گردش تایید یک درخواست + اطلاع‌رسانی به اولین تاییدکننده */
    public static function start(string $type, $request): array
    {
        $flow = ApprovalFlow::for($type);
        if (!$flow || $flow->steps->isEmpty()) {
            return ['ok' => false, 'msg' => 'زنجیره تایید «' . ApprovalFlow::typeLabel($type) . '» تنظیم نشده — از بخش «گردش‌های تایید» تعریف کنید.'];
        }

        if ($request instanceof MoneyRequest) {
            $request->update(['status' => 'in_approval', 'current_step' => 1]);
        } else {
            $request->update(['flow_status' => 'in_approval', 'current_step' => 1]);
        }

        $first = $flow->steps->first();
        self::notifyApprover($first->approver, $type, $request, $first->title);
        return ['ok' => true, 'msg' => 'درخواست ثبت و برای «' . $first->title . ' — ' . $first->approver->full_name . '» ارسال شد.'];
    }

    /** ثبت اقدام تایید/رد در مرحله فعلی و حرکت به مرحله بعد */
    public static function act(string $type, $request, Personnel $approver, string $action, ?string $comment = null): array
    {
        $flow = ApprovalFlow::for($type);
        if (!$flow) return ['ok' => false, 'msg' => 'زنجیره تایید یافت نشد.'];

        $currentStep = (int)$request->current_step;
        $step = $flow->steps->firstWhere('step_order', $currentStep);
        if (!$step) return ['ok' => false, 'msg' => 'مرحله فعلی نامعتبر است.'];

        if ($step->approver_id !== $approver->id) {
            return ['ok' => false, 'msg' => 'نوبت تایید شما نیست — تاییدکننده این مرحله: ' . $step->approver->full_name];
        }

        $approvableType = $request instanceof MoneyRequest ? 'money_request' : 'leave_request';
        RequestApproval::create([
            'approvable_type' => $approvableType, 'approvable_id' => $request->id,
            'step_order' => $currentStep, 'step_title' => $step->title,
            'approver_id' => $approver->id, 'action' => $action,
            'comment' => $comment, 'acted_at' => now(),
        ]);

        $requester = $request->personnel;

        // ---------- رد ----------
        if ($action === 'rejected') {
            if ($request instanceof MoneyRequest) $request->update(['status' => 'rejected']);
            else $request->update(['flow_status' => 'rejected', 'status' => 'rejected']);

            self::notifyRequester($requester, $type, $request,
                "متاسفانه درخواست شما در مرحله «{$step->title}» رد شد." . ($comment ? "\nتوضیح: {$comment}" : ''));
            return ['ok' => true, 'msg' => 'درخواست رد شد و به درخواست‌دهنده اطلاع داده شد.'];
        }

        // ---------- تایید و حرکت به مرحله بعد ----------
        $next = $flow->steps->firstWhere('step_order', $currentStep + 1);
        if ($next) {
            $request->update(['current_step' => $currentStep + 1]);
            self::notifyApprover($next->approver, $type, $request, $next->title);
            return ['ok' => true, 'msg' => "تایید شد — ارسال به مرحله بعد: «{$next->title} — {$next->approver->full_name}»"];
        }

        // ---------- تایید نهایی ----------
        if ($request instanceof MoneyRequest) {
            $newStatus = $flow->auto_refer_finance ? 'referred_finance' : 'approved';
            $request->update(['status' => $newStatus]);
            $extra = $flow->auto_refer_finance ? "\nدرخواست به واحد حسابداری جهت واریز ارجاع شد." : '';
            self::notifyRequester($requester, $type, $request, "درخواست شما تمام مراحل تایید را گذراند ✓{$extra}");
            if ($flow->auto_refer_finance) self::notifyFinance($type, $request);
            return ['ok' => true, 'msg' => 'تایید نهایی انجام شد' . ($flow->auto_refer_finance ? ' و به حسابداری ارجاع گردید.' : '.')];
        }

        $request->update(['flow_status' => 'approved', 'status' => 'approved', 'reviewed_at' => now()]);
        self::notifyRequester($requester, $type, $request, 'درخواست مرخصی شما تایید نهایی شد ✓');

        // (v5.22) درج خودکار مرخصی تاییدشده در جدول حضور و غیاب (با تطابق نام و کد ملی)
        $sync = \App\Services\LeaveAttendanceSync::apply($request->fresh());
        return ['ok' => true, 'msg' => 'مرخصی تایید نهایی شد و به درخواست‌دهنده اطلاع داده شد. ' . $sync['msg']];
    }

    /** ثبت واریز توسط حسابداری + اطلاع‌رسانی رسید به کاربر و همه مدیران زنجیره */
    public static function markPaid(MoneyRequest $request, Personnel $payer, array $data): void
    {
        $request->update([
            'status' => 'paid', 'paid_by' => $payer->id, 'paid_at' => now(),
            'paid_jdate' => \Morilog\Jalali\Jalalian::now()->format('Y/m/d'),
            'paid_amount' => $data['paid_amount'] ?? $request->amount,
            'receipt_path' => $data['receipt_path'] ?? null,
            'payment_reference' => $data['payment_reference'] ?? null,
            'finance_note' => $data['finance_note'] ?? null,
        ]);

        $typeLabel = MoneyRequest::typeLabel($request->type);
        $amount = number_format((float)($data['paid_amount'] ?? $request->amount));
        $ref = $data['payment_reference'] ?? '-';
        $channels = $data['channels'] ?? ['kavenegar'];

        // اطلاع به درخواست‌دهنده
        $p = $request->personnel;
        NotificationService::send($channels,
            "همکار گرامی {$p->full_name}\nمبلغ {$amount} ریال بابت {$typeLabel} شما واریز شد.\nشماره پیگیری: {$ref}\nرسید در سامانه بارگذاری شده است.\nشرکت فن آوران دریا",
            NotificationService::recipientFromPersonnel($p));

        // اطلاع به مدیران زنجیره تایید
        $flow = ApprovalFlow::for($request->type);
        foreach ($flow?->steps ?? [] as $step) {
            NotificationService::send($channels,
                "اطلاع مدیریتی: {$typeLabel} {$p->full_name} به مبلغ {$amount} ریال توسط حسابداری ({$payer->full_name}) واریز و رسید ثبت شد.",
                NotificationService::recipientFromPersonnel($step->approver));
        }
    }

    /* ---------------- اطلاع‌رسانی‌ها ---------------- */

    private static function notifyApprover(Personnel $approver, string $type, $request, string $stepTitle): void
    {
        $requester = $request->personnel;
        $detail = $request instanceof MoneyRequest
            ? 'مبلغ ' . number_format((float)$request->amount) . ' ریال'
            : 'از ' . ($request->from_date ? \Morilog\Jalali\Jalalian::fromDateTime($request->from_date)->format('Y/m/d') : '-');
        NotificationService::send(['kavenegar'],
            "جناب {$approver->full_name}\n" . ApprovalFlow::typeLabel($type) . " جدید از {$requester->full_name} ({$detail}) در انتظار تایید شما (مرحله: {$stepTitle}) است.\nلطفاً در سامانه CRM اقدام کنید.",
            NotificationService::recipientFromPersonnel($approver));
    }

    private static function notifyRequester(Personnel $requester, string $type, $request, string $message): void
    {
        NotificationService::send(['kavenegar'],
            "همکار گرامی {$requester->full_name}\n" . ApprovalFlow::typeLabel($type) . ": {$message}\nشرکت فن آوران دریا",
            NotificationService::recipientFromPersonnel($requester));
    }

    private static function notifyFinance(string $type, MoneyRequest $request): void
    {
        // اطلاع به همه پرسنل واحد حسابداری
        $dept = \App\Models\Department::where('name', 'like', '%حسابدار%')->first();
        if (!$dept) return;
        foreach (Personnel::where('department_id', $dept->id)->where('status', 'active')->get() as $acc) {
            NotificationService::send(['kavenegar'],
                "واحد حسابداری — {$acc->full_name}\n" . MoneyRequest::typeLabel($request->type) . " تاییدشده {$request->personnel->full_name} به مبلغ " . number_format((float)$request->amount) . " ریال جهت واریز ارجاع شد.\nپس از واریز، رسید را در سامانه ثبت کنید.",
                NotificationService::recipientFromPersonnel($acc));
        }
    }
}
