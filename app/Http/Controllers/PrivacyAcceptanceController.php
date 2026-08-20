<?php

namespace App\Http\Controllers;

use App\Services\AuditLogger;
use App\Services\NotificationService;
use Illuminate\Http\Request;

/**
 * پذیرش سیاست‌نامه حریم خصوصی با امضای پیامکی (OTP) —
 * الزام کاربران دارای دسترسی بالا پیش از اولین ورود.
 * امضای الکترونیکی OTP طبق ماده ۷ ق. تجارت الکترونیکی معتبر است.
 */
class PrivacyAcceptanceController extends Controller
{
    public function show(Request $r)
    {
        $user = $r->user();
        if ($user->privacy_accepted_at) return redirect('/');
        return view('auth.privacy-acceptance', ['user' => $user]);
    }

    /** ارسال کد امضای پیامکی */
    public function sendOtp(Request $r)
    {
        $user = $r->user();
        if ($user->privacy_accepted_at) return redirect('/');

        $code = (string) random_int(100000, 999999);
        $user->update(['privacy_otp' => $code, 'privacy_otp_expires_at' => now()->addMinutes(\App\Http\Controllers\SettingsController::otpMinutes())]);

        $channels = array_filter(array_map('trim', explode(',', (string) \App\Models\AppSetting::get('otp_channels', 'kavenegar'))));
        $results = NotificationService::send($channels ?: ['kavenegar'],
            "کد امضای الکترونیکی سیاست‌نامه حریم خصوصی: {$code}\nبا واردکردن این کد، مطالعه و پذیرش کامل سیاست‌نامه را تایید می‌کنید.\n" . \App\Services\Branding::get('company_name'),
            ['type' => 'user', 'id' => $user->id, 'name' => $user->name, 'phone' => $user->mobile]);

        /* ═══ رفتار هوشمند در نبود درگاه پیامک (لوکال/دمو) ═══
         * اگر هیچ کانالی «واقعاً» ارسال نکرد (کلید درگاه ثبت نشده → شبیه‌سازی)
         * یا APP_DEBUG فعال است، کد فقط به «خود کاربرِ لاگین‌شده» نمایش داده
         * می‌شود تا فرایند امضا قفل نشود — به‌محض ثبت کلید کاوه‌نگار در
         * «درگاه‌های ارسال»، پیامک واقعی ارسال و نمایش کد قطع می‌شود. */
        $reallySent = collect($results)->contains(fn ($log) => $log && $log->status === 'sent');
        $msg = 'کد امضا به شماره ' . $user->mobile . ' پیامک شد (اعتبار: ۱۰ دقیقه).';
        if (!$reallySent) {
            $msg = '⚠ درگاه پیامک هنوز پیکربندی نشده (کلید کاوه‌نگار در «اطلاع‌رسانی ← درگاه‌های ارسال» ثبت نشده است) — ارسال شبیه‌سازی شد.'
                . " کد امضای شما: 【 {$code} 】";
        } elseif (config('app.debug')) {
            $msg .= " [حالت دمو — کد: {$code}]";
        }

        return back()->with('ok', $msg)->with('otp_sent', true);
    }

    /** تایید کد و ثبت امضا */
    public function verify(Request $r)
    {
        $user = $r->user();
        $data = $r->validate([
            'otp' => 'required|digits:6',
            'confirm_read' => 'required|accepted',
        ], [
            'otp.required' => 'کد پیامکی را وارد کنید.',
            'confirm_read.required' => 'تیک «مطالعه کامل سیاست‌نامه» الزامی است.',
            'confirm_read.accepted' => 'تیک «مطالعه کامل سیاست‌نامه» الزامی است.',
        ]);

        $otp = \App\Services\AttendanceImportService::normalizeDigits($data['otp']);
        if (!$user->privacy_otp || $user->privacy_otp !== $otp) {
            return back()->with('err', 'کد واردشده صحیح نیست.')->with('otp_sent', true);
        }
        if ($user->privacy_otp_expires_at && now()->greaterThan($user->privacy_otp_expires_at)) {
            return back()->with('err', 'کد منقضی شده — کد جدید دریافت کنید.');
        }

        $user->update([
            'privacy_accepted_at' => now(),
            'privacy_accept_ip' => $r->ip(),
            'privacy_otp' => null,
            'privacy_otp_expires_at' => null,
        ]);
        AuditLogger::created($user->fresh()); // ثبت رخداد امضا در تاریخچه

        return redirect('/')->with('ok', 'سیاست‌نامه حریم خصوصی با امضای پیامکی شما پذیرفته و ثبت شد. خوش آمدید!');
    }
}
