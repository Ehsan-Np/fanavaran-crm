<?php

namespace App\Http\Controllers;

use App\Models\AppSetting;
use App\Models\BotRegistration;
use App\Models\MessageTemplate;
use App\Models\NotificationLog;
use App\Models\Personnel;
use App\Services\NotificationService;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    /* ---------------- ارسال پیام ---------------- */

    public function compose()
    {
        return view('notifications.compose', [
            'personnel' => Personnel::where('status', 'active')->orderByRaw('CAST(code AS INTEGER) ASC')->get(),
            'templates' => MessageTemplate::orderBy('title')->get(),
        ]);
    }

    public function send(Request $r)
    {
        $r->validate([
            'channels' => 'required|array|min:1',
            'message' => 'required|string|max:800',
            'personnel_ids' => 'required|array|min:1',
        ]);

        $count = 0;
        foreach (Personnel::whereIn('id', $r->personnel_ids)->get() as $p) {
            $msg = str_replace(
                ['{name}', '{code}'],
                [$p->full_name, $p->code],
                $r->message
            );
            NotificationService::send($r->channels, $msg, NotificationService::recipientFromPersonnel($p), auth()->id());
            $count++;
        }
        return redirect()->route('notifications.log')
            ->with('ok', "پیام برای $count نفر از طریق " . count($r->channels) . " کانال در صف ارسال قرار گرفت.");
    }

    /* ---------------- گزارش ارسال‌ها ---------------- */

    public function log(Request $r)
    {
        $q = NotificationLog::orderByDesc('id');
        if ($r->filled('channel')) $q->where('channel', $r->channel);
        if ($r->filled('status')) $q->where('status', $r->status);
        if ($r->filled('search')) $q->where(fn($w) => $w->where('recipient_name', 'like', '%' . $r->search . '%')->orWhere('phone', 'like', '%' . $r->search . '%'));

        return view('notifications.log', [
            'logs' => $q->paginate(40)->withQueryString(),
            'stats' => [
                'total' => NotificationLog::count(),
                'sent' => NotificationLog::whereIn('status', ['sent', 'delivered', 'seen'])->count(),
                'failed' => NotificationLog::where('status', 'failed')->count(),
                'simulated' => NotificationLog::where('status', 'simulated')->count(),
            ],
        ]);
    }

    /* ---------------- قالب‌های پیام ---------------- */

    public function templates()
    {
        return view('notifications.templates', ['templates' => MessageTemplate::orderBy('title')->get()]);
    }

    public function storeTemplate(Request $r)
    {
        $r->validate(['key' => 'required|string|max:60', 'title' => 'required|string|max:150', 'body' => 'required|string']);
        MessageTemplate::updateOrCreate(['key' => $r->key], ['title' => $r->title, 'body' => $r->body]);
        return back()->with('ok', 'قالب پیام ذخیره شد.');
    }

    public function destroyTemplate(MessageTemplate $template)
    {
        $template->delete();
        return back()->with('ok', 'قالب حذف شد.');
    }

    /* ---------------- تنظیمات درگاه‌ها ---------------- */

    public function settings()
    {
        $keys = ['kavenegar_api_key', 'kavenegar_sender', 'mellipayamak_username', 'mellipayamak_password',
                 'mellipayamak_sender', 'bale_bot_token', 'telegram_bot_token', 'rubika_bot_token', 'petty_bot_webhook_token',
                 'bale_bot_link', 'telegram_bot_link', 'rubika_bot_link', 'company_website',
                 'telegram_api_base', 'bale_api_base', 'rubika_api_base'];
        $settings = [];
        foreach ($keys as $k) $settings[$k] = AppSetting::get($k, '');
        return view('notifications.settings', ['settings' => $settings]);
    }

    public function saveSettings(Request $r)
    {
        foreach (['kavenegar_api_key', 'kavenegar_sender', 'mellipayamak_username', 'mellipayamak_password',
                  'mellipayamak_sender', 'bale_bot_token', 'telegram_bot_token', 'rubika_bot_token', 'petty_bot_webhook_token',
                  'bale_bot_link', 'telegram_bot_link', 'rubika_bot_link', 'company_website',
                 'telegram_api_base', 'bale_api_base', 'rubika_api_base'] as $k) {
            AppSetting::set($k, (string)$r->input($k, ''));
        }
        return back()->with('ok', 'تنظیمات درگاه‌های اطلاع‌رسانی ذخیره شد.');
    }

    /* ---------------- وضعیت عضویت ربات‌ها ---------------- */

    public function bots()
    {
        $personnel = Personnel::where('status', 'active')->with('botRegistrations')->orderByRaw('CAST(code AS INTEGER) ASC')->get();
        return view('notifications.bots', [
            'personnel' => $personnel,
            'botLinks' => [
                'bale' => AppSetting::get('bale_bot_link', ''),
                'telegram' => AppSetting::get('telegram_bot_link', ''),
                'rubika' => AppSetting::get('rubika_bot_link', ''),
            ],
            // (v5.40) وضعیت درگاه پیامک — تا کاربر قبل از دعوت بداند پیامک واقعی می‌رود یا شبیه‌سازی
            'smsConfigured' => NotificationService::smsConfigured(),
            'smsChannel' => NotificationService::smsChannel(),
        ]);
    }

    /** 📨 (v5.40) ارسال پیامک آزمایشی به شماره دلخواه — تست سریع صحت کلید/خط بدون رفتن به گردش‌های اصلی */
    public function testSms(Request $r)
    {
        $r->validate(['phone' => 'required|string|max:15'], [], ['phone' => 'شماره موبایل']);
        $phone = str_replace(['۰','۱','۲','۳','۴','۵','۶','۷','۸','۹'], ['0','1','2','3','4','5','6','7','8','9'], trim($r->phone));
        if (!preg_match('/^09\d{9}$/', $phone)) {
            return back()->withErrors(['phone' => 'شماره موبایل باید ۱۱ رقمی و با 09 شروع شود.']);
        }
        $res = NotificationService::send([NotificationService::smsChannel()],
            "پیامک آزمایشی سامانه CRM فن آوران دریا ✓\n" . \Morilog\Jalali\Jalalian::now()->format('Y/m/d H:i'),
            ['type' => 'manual', 'name' => 'تست درگاه', 'phone' => $phone], auth()->id());
        $log = collect($res)->first();
        return match ($log?->status) {
            'sent' => back()->with('ok', "✅ پیامک آزمایشی با موفقیت از درگاه «" . NotificationLog::channelLabel($log->channel) . "» به {$phone} ارسال شد."),
            'simulated' => back()->withErrors(['phone' => '🧪 فقط شبیه‌سازی شد — هیچ درگاه پیامکی تنظیم نیست. کلید API کاوه‌نگار یا نام کاربری/رمز ملی‌پیامک را در همین صفحه ذخیره کنید.']),
            default => back()->withErrors(['phone' => '⚠ ارسال ناموفق: ' . mb_substr((string) $log?->provider_response, 0, 300)]),
        };
    }

    /** ارسال پیامک دعوت به ربات‌ها با لینک فعال‌سازی */
    public function inviteBots(Request $r)
    {
        $r->validate(['personnel_ids' => 'required|array|min:1', 'channels' => 'required|array|min:1']);
        $links = [
            'bale' => AppSetting::get('bale_bot_link', '(لینک ربات بله ثبت نشده)'),
            'telegram' => AppSetting::get('telegram_bot_link', '(لینک ربات تلگرام ثبت نشده)'),
            'rubika' => AppSetting::get('rubika_bot_link', '(لینک ربات روبیکا ثبت نشده)'),
        ];

        /* (v5.40) پیش‌شرط‌های شفاف: بدون لینک ربات یا بدون درگاه پیامک، کاربر باید «دلیل» را ببیند نه سکوت */
        $requestedWithLink = array_filter($r->channels, fn ($ch) => trim((string) AppSetting::get($ch . '_bot_link', '')) !== '');
        if (empty($requestedWithLink)) {
            return back()->withErrors(['channels' => 'لینک هیچ‌کدام از ربات‌های انتخابی ثبت نشده — ابتدا از «تنظیمات اطلاع‌رسانی» لینک عضویت ربات (مثل https://ble.ir/YourBot) را ذخیره کنید.']);
        }

        $sent = 0; $simulated = 0; $failed = 0; $noPhone = [];
        foreach (Personnel::whereIn('id', $r->personnel_ids)->get() as $p) {
            $linkLines = [];
            foreach ($r->channels as $ch) {
                if (isset($links[$ch]) && trim((string) AppSetting::get($ch . '_bot_link', '')) !== '') {
                    $linkLines[] = NotificationLog::channelLabel($ch) . ': ' . $links[$ch];
                    BotRegistration::updateOrCreate(
                        ['personnel_id' => $p->id, 'channel' => $ch],
                        ['status' => 'invited', 'invited_at' => now()]
                    );
                }
            }
            if (!trim((string) $p->phone)) { $noPhone[] = $p->full_name; continue; } // بدون موبایل = قابل ارسال نیست
            $msg = "همکار گرامی {$p->full_name}\nجهت دریافت اطلاعیه‌های شرکت فن آوران دریا در ربات‌های زیر عضو شوید:\n" . implode("\n", $linkLines);
            // (v5.40) درگاه پیامک فعال (کاوه‌نگار یا ملی‌پیامک — هر کدام تنظیم است) خودکار انتخاب می‌شود
            $res = NotificationService::send([NotificationService::smsChannel()], $msg, NotificationService::recipientFromPersonnel($p), auth()->id());
            $status = collect($res)->first()?->status;
            if ($status === 'sent') $sent++;
            elseif ($status === 'simulated') $simulated++;
            else $failed++;
        }

        /* گزارش صادقانه نتیجه — نه «ارسال شد» وقتی فقط شبیه‌سازی بوده */
        $parts = [];
        if ($sent) $parts[] = "✅ {$sent} پیامک واقعی ارسال شد";
        if ($simulated) $parts[] = "🧪 {$simulated} مورد فقط شبیه‌سازی شد (هیچ درگاه پیامکی تنظیم نیست — از «تنظیمات اطلاع‌رسانی» کلید کاوه‌نگار یا نام کاربری ملی‌پیامک را ثبت کنید)";
        if ($failed) $parts[] = "⚠ {$failed} مورد ناموفق (جزئیات در «گزارش ارسال‌ها»)";
        if ($noPhone) $parts[] = '📵 بدون شماره موبایل: ' . implode('، ', $noPhone);
        $summary = implode(' | ', $parts) ?: 'موردی برای ارسال نبود.';

        return ($sent || (!$simulated && !$failed && !$noPhone))
            ? back()->with('ok', $summary . ' — پس از عضویت پرسنل در ربات، وضعیت را «ثبت‌نام شده» کنید.')
            : back()->with('ok', $summary)->withErrors(['channels' => $simulated
                ? 'پیامک واقعی ارسال نشد چون هیچ درگاه پیامکی (کاوه‌نگار/ملی‌پیامک) پیکربندی نشده است.'
                : 'برخی ارسال‌ها ناموفق بودند — «گزارش ارسال‌ها» را ببینید.']);
    }

    /** 🔑 (v5.48) پیامک «فعال‌سازی خودکار» ربات با لینک deep-link برای پرسنل انتخابی:
     * پرسنل روی لینک می‌زند و Start می‌کند ← chat_id خودکار ثبت می‌شود (بدون ثبت دستی) */
    public function sendActivationSms(Request $r)
    {
        $r->validate(['personnel_ids' => 'required|array|min:1'], [], ['personnel_ids' => 'پرسنل']);

        $anyLink = collect(\App\Services\BotActivationService::CHANNELS)
            ->contains(fn ($ch) => trim((string) AppSetting::get($ch . '_bot_link', '')) !== '');
        if (!$anyLink) {
            return back()->withErrors(['personnel_ids' => 'لینک هیچ رباتی ثبت نشده — ابتدا از «تنخواه‌گردان ← ربات ثبت هزینه» یا «درگاه‌های ارسال» لینک ربات‌ها را ذخیره کنید.']);
        }

        $sent = 0; $simulated = 0; $failed = 0; $noPhone = [];
        foreach (Personnel::whereIn('id', $r->personnel_ids)->get() as $p) {
            if (!trim((string) $p->phone)) { $noPhone[] = $p->full_name; continue; }
            $res = \App\Services\BotActivationService::sendActivationSms($p);
            if ($res['status'] === 'sent') $sent++;
            elseif ($res['status'] === 'simulated') $simulated++;
            else $failed++;
        }

        $parts = [];
        if ($sent) $parts[] = "✅ {$sent} پیامک فعال‌سازی واقعی ارسال شد";
        if ($simulated) $parts[] = "🧪 {$simulated} مورد شبیه‌سازی (درگاه پیامک تنظیم نیست)";
        if ($failed) $parts[] = "⚠ {$failed} ناموفق (گزارش ارسال‌ها)";
        if ($noPhone) $parts[] = '📵 بدون موبایل: ' . implode('، ', $noPhone);
        return back()->with('ok', (implode(' | ', $parts) ?: 'موردی نبود')
            . ' — پرسنل با زدن لینک و Start، خودکار «ثبت‌نام‌شده» می‌شوند (بدون ثبت دستی chat_id).');
    }

    /** تغییر دستی وضعیت عضویت (تا زمان فعال‌سازی webhook) */
    public function updateBotStatus(Request $r, BotRegistration $registration)
    {
        $r->validate(['status' => 'required|in:invited,registered,blocked', 'chat_id' => 'nullable|string|max:60']);
        $registration->update([
            'status' => $r->status,
            'chat_id' => $r->chat_id ?: $registration->chat_id,
            'registered_at' => $r->status === 'registered' ? now() : $registration->registered_at,
        ]);
        return back()->with('ok', 'وضعیت عضویت به‌روزرسانی شد.');
    }
}
