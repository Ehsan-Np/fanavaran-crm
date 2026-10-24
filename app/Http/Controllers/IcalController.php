<?php

namespace App\Http\Controllers;

use App\Models\Personnel;
use App\Services\ShiftIcal;
use Illuminate\Http\Request;

/**
 * 📅 (v5.55) تقویم iCal شیفت‌ها — لینک توکن‌دار شخصی (الگوی «آدرس مخفی» Google Calendar)
 *
 * GET /ical/{token} → فایل ics شیفت‌های پرسنل (۷ روز گذشته تا ۴۵ روز آینده)
 * قابل Subscribe در تقویم اندروید/iOS/Outlook — هر بار همگام‌سازی، برنامه تازه می‌آید.
 * بدون لاگین (تقویم گوشی کوکی ندارد) — امنیت با توکن ۴۰ کاراکتری غیرقابل حدس
 * + فقط داده برنامه شیفت (هیچ داده مزدی/شخصی دیگری در خروجی نیست).
 */
class IcalController extends Controller
{
    public function shifts(string $token)
    {
        abort_unless(strlen($token) >= 20, 404);
        $p = Personnel::where('ical_token', $token)->first();
        abort_unless($p, 404, 'لینک تقویم نامعتبر است — از پروفایل، لینک تازه بگیرید.');

        return response(ShiftIcal::build($p), 200, [
            'Content-Type' => 'text/calendar; charset=UTF-8',
            'Content-Disposition' => 'inline; filename="shifts-' . $p->id . '.ics"',
            'Cache-Control' => 'no-store',
        ]);
    }

    /** 🔄 لینک نو (باطل‌کردن لینک قبلی — مثلاً پس از فوروارد اشتباهی) */
    public function reset(Request $r)
    {
        $p = auth()->user()?->personnel;
        abort_unless($p, 403, 'حساب شما به پرونده پرسنلی متصل نیست.');
        $p->forceFill(['ical_token' => bin2hex(random_bytes(20))])->saveQuietly();
        return back()->with('ok', '🔄 لینک تقویم شیفت نو شد — لینک قبلی از این لحظه باطل است.');
    }
}
