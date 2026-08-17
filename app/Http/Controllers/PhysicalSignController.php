<?php

namespace App\Http\Controllers;

use App\Models\Contract;
use App\Models\Payslip;
use App\Models\Settlement;
use Illuminate\Http\Request;
use Morilog\Jalali\Jalalian;

/**
 * ثبت وضعیت «امضای نسخه فیزیکی» اسناد — جایگزین امضای آنلاین
 * (قرارداد، فیش تسویه، فیش حقوقی، فرم حضور و غیاب ماهانه)
 *
 * منطق: نسخه کاغذی امضاشده سند اصلی است؛ این چک‌مارک صرفاً ثبت اداری
 * «تحویل و امضا شدن» آن است + نام ثبت‌کننده و تاریخ شمسی برای ردیابی.
 */
class PhysicalSignController extends Controller
{
    public function toggleContract(Request $r, Contract $contract)
    {
        $on = $r->boolean('signed');
        $data = [
            'physical_signed' => $on,
            'physical_signed_at' => $on ? Jalalian::now()->format('Y/m/d') : null,
            'physical_signed_by' => $on ? ($r->user()->name ?? '') : null,
            'status' => $on ? 'signed' : 'draft',
        ];
        // بند ۲-۵ گزارش انطباق: پیوست اسکن نسخه فیزیکی امضاشده (اثبات اصالت — م۱۰ ق.ت.الکترونیکی)
        if ($r->hasFile('signed_scan')) {
            $r->validate(['signed_scan' => 'file|max:10240|mimes:pdf,jpg,jpeg,png']);
            $data['signed_scan_path'] = $r->file('signed_scan')->store('correspondence', 'public');
        }
        $contract->update($data);
        return back()->with('ok', $on
            ? "ثبت شد: نسخه فیزیکی قرارداد «{$contract->title}» توسط پرسنل امضا شده است. ✓" . ($r->hasFile('signed_scan') ? ' اسکن نسخه امضاشده پیوست گردید.' : '')
            : 'علامت امضای فیزیکی قرارداد برداشته شد.');
    }

    public function toggleSettlement(Request $r, Settlement $settlement)
    {
        $on = $r->boolean('signed');
        $data = [
            'physical_signed' => $on,
            'physical_signed_at' => $on ? Jalalian::now()->format('Y/m/d') : null,
            'physical_signed_by' => $on ? ($r->user()->name ?? '') : null,
            'status' => $on ? 'final' : 'draft',
        ];
        // بند ۲-۵ گزارش انطباق: پیوست اسکن تسویه امضاشده (اثبات اصالت)
        if ($r->hasFile('signed_scan')) {
            $r->validate(['signed_scan' => 'file|max:10240|mimes:pdf,jpg,jpeg,png']);
            $data['signed_scan_path'] = $r->file('signed_scan')->store('correspondence', 'public');
        }
        $settlement->update($data);

        // یکپارچگی مالی: با تایید امضای فیزیکی تسویه، بدهی‌های کسرشده در آن بسته می‌شوند
        // (همان منطقی که قبلاً هنگام «ارسال برای امضای آنلاین» اجرا می‌شد)
        $closed = [];
        if ($on) {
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
                    'note' => 'تسویه ' . $settlement->number . ' — امضای فیزیکی تایید شد',
                ]);
                $debt->remaining = max(0, $debt->remaining - $applied);
                if ($debt->remaining === 0) $debt->status = 'settled';
                $debt->save();
                $closed[] = $debt->kind_label . ' ' . number_format($applied);
            }
            \App\Services\ManagementNotifier::notify(
                'تسویه حساب امضا و نهایی شد',
                "فیش تسویه {$settlement->number} — {$settlement->personnel->full_name} | نسخه فیزیکی امضا شد. خالص: " . number_format($settlement->net_amount) . ' ریال'
                . (count($closed) ? ' | بدهی‌های بسته‌شده: ' . implode('، ', $closed) : '')
            );
        }

        return back()->with('ok', $on
            ? 'ثبت شد: نسخه فیزیکی تسویه امضا شده — تسویه نهایی شد.' . (count($closed) ? ' بدهی‌های کسرشده بسته شدند: ' . implode('، ', $closed) : '')
            : 'علامت امضای فیزیکی تسویه برداشته شد (وضعیت: پیش‌نویس).');
    }

    /** فیش حقوقی + فرم حضورغیاب ماه — دو چک‌مارک مستقل روی همان رکورد فیش */
    public function togglePayslip(Request $r, Payslip $payslip)
    {
        $data = [];
        if ($r->has('payslip_signed')) {
            $on = $r->boolean('payslip_signed');
            $data['physical_signed'] = $on;
            $data['physical_signed_at'] = $on ? Jalalian::now()->format('Y/m/d') : null;
        }
        if ($r->has('attendance_signed')) {
            $on = $r->boolean('attendance_signed');
            $data['attendance_signed'] = $on;
            $data['attendance_signed_at'] = $on ? Jalalian::now()->format('Y/m/d') : null;
        }
        if (!$data) return back();
        $payslip->update($data);
        return back()->with('ok', 'وضعیت امضای فیزیکی فیش/فرم حضورغیاب به‌روزرسانی شد. ✓');
    }
}
