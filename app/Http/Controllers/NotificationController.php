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
                 'bale_bot_link', 'telegram_bot_link', 'rubika_bot_link', 'company_website'];
        $settings = [];
        foreach ($keys as $k) $settings[$k] = AppSetting::get($k, '');
        return view('notifications.settings', ['settings' => $settings]);
    }

    public function saveSettings(Request $r)
    {
        foreach (['kavenegar_api_key', 'kavenegar_sender', 'mellipayamak_username', 'mellipayamak_password',
                  'mellipayamak_sender', 'bale_bot_token', 'telegram_bot_token', 'rubika_bot_token', 'petty_bot_webhook_token',
                  'bale_bot_link', 'telegram_bot_link', 'rubika_bot_link', 'company_website'] as $k) {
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
        ]);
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

        $count = 0;
        foreach (Personnel::whereIn('id', $r->personnel_ids)->get() as $p) {
            $linkLines = [];
            foreach ($r->channels as $ch) {
                if (isset($links[$ch])) {
                    $linkLines[] = NotificationLog::channelLabel($ch) . ': ' . $links[$ch];
                    BotRegistration::updateOrCreate(
                        ['personnel_id' => $p->id, 'channel' => $ch],
                        ['status' => 'invited', 'invited_at' => now()]
                    );
                }
            }
            $msg = "همکار گرامی {$p->full_name}\nجهت دریافت اطلاعیه‌های شرکت فن آوران دریا در ربات‌های زیر عضو شوید:\n" . implode("\n", $linkLines);
            NotificationService::send(['kavenegar'], $msg, NotificationService::recipientFromPersonnel($p), auth()->id());
            $count++;
        }
        return back()->with('ok', "پیامک دعوت برای $count نفر ارسال شد. پس از عضویت پرسنل در ربات، وضعیت را «ثبت‌نام شده» کنید (در فاز بعد webhook خودکار می‌شود).");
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
