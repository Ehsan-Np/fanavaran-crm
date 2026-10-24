<?php

namespace App\Services;

use App\Models\BotRegistration;
use App\Models\Payslip;

/**
 * 🤖💵 (v5.55) ارسال فیش حقوقی به ربات پیام‌رسان هر پرسنل (تلگرام/بله/روبیکا)
 *
 * چرا؟ زیرساخت ربات سه‌کاناله از v5.48 آماده بود ولی فیش حقوقی هیچ اتصالی
 * به آن نداشت — پرسنل کارخانه (بدون دسترسی روزانه به سامانه) فیش را نمی‌دیدند.
 *
 * اصول:
 *  ▸ فقط فیش «نهایی/پرداخت‌شده» ارسال می‌شود (پیش‌نویس = عدد غیرقطعی، ممنوع).
 *  ▸ فقط به کانال‌هایی که خود پرسنل فعال کرده (BotRegistration.status=registered).
 *  ▸ خلاصه متنی امن: جمع مزایا/کسور/خالص + اقلام اصلی — بدون لینک عمومی.
 *  ▸ مهر bot_sent_at روی فیش = ضد ارسال تکراری در ارسال گروهی (قابل ارسال مجدد تکی).
 *  ▸ صف‌شده (sendQueued) — ارسال گروهی ۲۵ فیش نباید کاربر را پشت درگاه معطل کند.
 */
class PayslipNotifier
{
    /** کانال‌های ربات فعالِ یک پرسنل (ثبت‌شده + دارای chat_id) */
    public static function activeChannels(int $personnelId): array
    {
        return BotRegistration::where('personnel_id', $personnelId)
            ->where('status', 'registered')->whereNotNull('chat_id')
            ->whereIn('channel', ['telegram', 'bale', 'rubika'])
            ->pluck('channel')->unique()->values()->all();
    }

    /**
     * ارسال یک فیش به ربات‌(های) پرسنل خودش.
     * خروجی: ['ok' => bool, 'msg' => string, 'channels' => array]
     */
    public static function send(Payslip $slip, ?int $sentBy = null): array
    {
        if (!in_array($slip->status, ['final', 'paid'])) {
            return ['ok' => false, 'channels' => [], 'msg' => 'فیش هنوز پیش‌نویس است — ابتدا نهایی کنید (اعداد پیش‌نویس قطعی نیستند).'];
        }
        $p = $slip->personnel;
        if (!$p) return ['ok' => false, 'channels' => [], 'msg' => 'پرونده پرسنلی فیش یافت نشد.'];

        $channels = self::activeChannels($p->id);
        if (!count($channels)) {
            return ['ok' => false, 'channels' => [], 'msg' => "{$p->full_name} هیچ ربات فعالی ندارد — از پروفایل/دعوت ربات‌ها فعال‌سازی شود."];
        }

        NotificationService::sendQueued($channels, self::buildMessage($slip), NotificationService::recipientFromPersonnel($p), $sentBy);
        $slip->forceFill(['bot_sent_at' => now()])->saveQuietly();

        $labels = ['telegram' => 'تلگرام', 'bale' => 'بله', 'rubika' => 'روبیکا'];
        return ['ok' => true, 'channels' => $channels,
            'msg' => 'فیش ' . $p->full_name . ' به ' . implode(' و ', array_map(fn ($c) => $labels[$c] ?? $c, $channels)) . ' ارسال شد.'];
    }

    /** متن خلاصه فیش — ارقام با جداکننده هزارگان، فقط اقلام غیرصفر */
    public static function buildMessage(Payslip $slip): string
    {
        $p = $slip->personnel;
        $monthName = Payslip::monthName((int) $slip->month);
        $nf = fn ($v) => number_format((float) $v);

        $lines = [];
        $lines[] = "💵 فیش حقوقی {$monthName} {$slip->year}";
        $lines[] = "همکار گرامی {$p->full_name} (کد {$p->code})";
        $lines[] = "──────────────";
        $lines[] = "📆 کارکرد: " . rtrim(rtrim(number_format((float) $slip->work_days, 2), '0'), '.') . " روز";
        if ((float) $slip->overtime_hours > 0) $lines[] = "⏱ اضافه‌کاری: " . rtrim(rtrim(number_format((float) $slip->overtime_hours, 2), '0'), '.') . " ساعت — " . $nf($slip->overtime_amount) . " ریال";
        if ((float) $slip->retro_pay > 0)      $lines[] = "💰 معوقات حقوقی: " . $nf($slip->retro_pay) . " ریال";
        $lines[] = "➕ جمع مزایا: " . $nf($slip->total_earnings) . " ریال";

        $ded = [];
        if ((float) $slip->insurance_deduction > 0) $ded[] = "بیمه " . $nf($slip->insurance_deduction);
        if ((float) $slip->tax_deduction > 0)       $ded[] = "مالیات " . $nf($slip->tax_deduction);
        if ((float) $slip->loan_installment > 0)    $ded[] = "قسط وام " . $nf($slip->loan_installment);
        if ((float) $slip->advance > 0)             $ded[] = "مساعده " . $nf($slip->advance);
        $lines[] = "➖ جمع کسور: " . $nf($slip->total_deductions) . " ریال" . ($ded ? ' (' . implode('، ', $ded) . ')' : '');
        $lines[] = "──────────────";
        $lines[] = "✅ خالص پرداختی: " . $nf($slip->net_pay) . " ریال";
        $lines[] = "جزئیات کامل: سامانه ← «فیش‌های حقوقی من»";
        $lines[] = "🔒 محرمانه — لطفاً برای دیگران فوروارد نکنید.";
        $footer = (string) Branding::get('sms_footer');
        if ($footer !== '') $lines[] = $footer;

        return implode("\n", $lines);
    }
}
