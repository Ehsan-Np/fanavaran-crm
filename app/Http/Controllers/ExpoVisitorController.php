<?php

namespace App\Http\Controllers;

use App\Models\AppSetting;
use App\Models\ExpoVisitor;
use App\Models\MessageTemplate;
use App\Services\ContactExcelService;
use App\Services\NotificationService;
use Illuminate\Http\Request;

/**
 * مراجعین غرفه نمایشگاه
 * - ثبت لحظه‌ای + پیامک خودکار دعوت (وب‌سایت + ربات‌های اطلاع‌رسانی)
 * - ثبت عضویت در ربات‌ها + پیام خوش‌آمد شخصی‌سازی‌شده در شبکه اجتماعی
 * - درون‌ریزی / برون‌بری اکسل با تشخیص تکراری
 */
class ExpoVisitorController extends Controller
{
    public function index(Request $r)
    {
        $q = ExpoVisitor::query();
        if ($r->filled('search')) {
            $s = trim($r->search);
            $q->where(function ($w) use ($s) {
                $w->where('first_name', 'like', "%$s%")->orWhere('last_name', 'like', "%$s%")
                  ->orWhere('company_name', 'like', "%$s%")->orWhere('phone', 'like', "%$s%")
                  ->orWhere('business_field', 'like', "%$s%");
            });
        }
        if ($r->filled('expo')) $q->where('expo_name', $r->expo);

        return view('expo.index', [
            'visitors' => $q->orderByDesc('id')->paginate((int) \App\Services\Branding::get('pagination_per_page'))->withQueryString(),
            'expos' => ExpoVisitor::whereNotNull('expo_name')->distinct()->pluck('expo_name'),
            'inviteTemplate' => MessageTemplate::where('key', 'expo_invite')->first(),
            'welcomeTemplate' => MessageTemplate::where('key', 'expo_welcome')->first(),
            'stats' => [
                'total' => ExpoVisitor::count(),
                'sms_sent' => ExpoVisitor::whereNotNull('welcome_sms_at')->count(),
                'joined' => ExpoVisitor::where('bale_joined', true)->orWhere('telegram_joined', true)->orWhere('rubika_joined', true)->count(),
            ],
        ]);
    }

    public function store(Request $r)
    {
        $data = $this->validated($r);

        // ضد تکراری: موبایل → (نام کامل + شرکت)
        $dup = $this->findDuplicate($data);
        if ($dup) {
            return back()->withInput()->with('err',
                "⚠ مخاطب تکراری: «{$dup->full_name}» قبلاً با همین مشخصات ثبت شده است (ردیف #{$dup->id}). از ویرایش همان رکورد استفاده کنید.");
        }

        $data['created_by'] = $r->user()?->id;
        $visitor = ExpoVisitor::create($data);

        // پیامک خودکار دعوت — همان لحظه ثبت
        $smsResult = '';
        if ($visitor->phone && $r->boolean('send_sms', true)) {
            $res = $this->sendInviteSms($visitor, $r->user()?->id);
            $smsResult = $res === 'sent' ? ' و پیامک دعوت ارسال شد ✓'
                       : ($res === 'simulated' ? ' و پیامک دعوت در حالت شبیه‌سازی ثبت شد (کلید پیامک تنظیم نشده)' : ' اما ارسال پیامک ناموفق بود ✗');
        }

        return back()->with('ok', "مراجع «{$visitor->full_name}» ثبت شد" . $smsResult . '.');
    }

    public function update(Request $r, ExpoVisitor $visitor)
    {
        $data = $this->validated($r);

        $dup = $this->findDuplicate($data, $visitor->id);
        if ($dup) {
            return back()->with('err', "⚠ این تغییرات با مخاطب «{$dup->full_name}» (ردیف #{$dup->id}) تداخل تکراری دارد.");
        }

        $visitor->update($data);
        return back()->with('ok', 'اطلاعات مراجع به‌روزرسانی شد.');
    }

    public function destroy(ExpoVisitor $visitor)
    {
        $visitor->delete();
        return back()->with('ok', 'مراجع حذف شد.');
    }

    /** ارسال مجدد پیامک دعوت */
    public function resendSms(Request $r, ExpoVisitor $visitor)
    {
        if (!$visitor->phone) return back()->with('err', 'شماره موبایل ثبت نشده است.');
        $res = $this->sendInviteSms($visitor, $r->user()?->id);
        return back()->with($res === 'failed' ? 'err' : 'ok',
            $res === 'failed' ? 'ارسال پیامک ناموفق بود.' : 'پیامک دعوت مجدداً ارسال شد (' . ($res === 'simulated' ? 'شبیه‌سازی' : 'ارسال واقعی') . ').');
    }

    /** ثبت عضویت در ربات + ارسال خودکار پیام خوش‌آمد در همان شبکه اجتماعی */
    public function markJoined(Request $r, ExpoVisitor $visitor)
    {
        $r->validate([
            'channel' => 'required|in:bale,telegram,rubika',
            'chat_id' => 'nullable|string|max:60',
        ]);
        $ch = $r->channel;
        $visitor->update([
            $ch . '_joined' => true,
            $ch . '_chat_id' => $r->chat_id ?: $visitor->{$ch . '_chat_id'},
        ]);

        // ثبت در رهگیری متمرکز وضعیت ربات‌ها
        \App\Services\BotStatusService::activated('expo_visitor', $visitor->id, $ch, $r->chat_id);

        // پیام خوش‌آمد پس از عضویت — از قالب قابل شخصی‌سازی expo_welcome
        $msg = self::renderTemplate('expo_welcome', $visitor);
        $recipient = [
            'type' => 'expo_visitor', 'id' => $visitor->id,
            'name' => $visitor->full_name, 'phone' => $visitor->phone,
            'chat_id_bale' => $visitor->bale_chat_id,
            'chat_id_telegram' => $visitor->telegram_chat_id,
            'chat_id_rubika' => $visitor->rubika_chat_id,
        ];
        $results = NotificationService::send([$ch], $msg, $recipient, $r->user()?->id);
        $visitor->update(['bot_welcome_at' => now()]);

        $labels = ['bale' => 'بله', 'telegram' => 'تلگرام', 'rubika' => 'روبیکا'];
        $status = optional($results[$ch] ?? null)->status;
        return back()->with('ok', "عضویت در ربات {$labels[$ch]} ثبت و پیام خوش‌آمد ارسال شد ("
            . ($status === 'simulated' ? 'شبیه‌سازی — توکن ربات ثبت نشده' : ($status ?: 'در صف')) . ').');
    }

    /** ارسال پیام دلخواه (پیامک/ربات) به یک مراجع */
    public function sms(Request $r, ExpoVisitor $visitor)
    {
        $r->validate(['message' => 'required|string|max:600', 'channels' => 'required|array|min:1']);
        NotificationService::send($r->channels, $r->message, [
            'type' => 'expo_visitor', 'id' => $visitor->id,
            'name' => $visitor->full_name, 'phone' => $visitor->phone,
            'chat_id_bale' => $visitor->bale_chat_id,
            'chat_id_telegram' => $visitor->telegram_chat_id,
            'chat_id_rubika' => $visitor->rubika_chat_id,
        ], $r->user()?->id);
        return back()->with('ok', 'پیام برای ' . $visitor->full_name . ' در صف ارسال قرار گرفت.');
    }

    /* ---------------- اکسل ---------------- */

    public function template()
    {
        $path = storage_path('app/expo_template.xlsx');
        ContactExcelService::expoTemplate($path);
        return response()->download($path, 'قالب-مراجعین-نمایشگاه.xlsx');
    }

    public function import(Request $r)
    {
        $r->validate(['file' => 'required|file|mimes:xlsx,xls,csv']);
        $res = ContactExcelService::importExpoVisitors($r->file('file')->getRealPath(), $r->user()?->id);
        $msg = "{$res['saved']} مراجع جدید ثبت و {$res['updated']} رکورد تکراری به‌روزرسانی شد (بدون ایجاد داده تکراری).";
        return back()->with('ok', $msg)->with('import_errors', $res['errors']);
    }

    public function export()
    {
        $path = storage_path('app/expo_export.xlsx');
        ContactExcelService::exportExpoVisitors($path);
        return response()->download($path, 'مراجعین-نمایشگاه-' . \Morilog\Jalali\Jalalian::now()->format('Y-m-d') . '.xlsx');
    }

    /* ---------------- helpers ---------------- */

    private function validated(Request $r): array
    {
        $data = $r->validate([
            'first_name' => 'required|string|max:100',
            'last_name' => 'required|string|max:100',
            'position' => 'nullable|string|max:120',
            'company_name' => 'nullable|string|max:180',
            'business_field' => 'nullable|string|max:180',
            'phone' => 'nullable|string|max:15',
            'email' => 'nullable|email|max:120',
            'city' => 'nullable|string|max:100',
            'expo_name' => 'nullable|string|max:180',
            'visit_date' => 'nullable|string|max:12',
            'notes' => 'nullable|string',
        ]);
        $data['phone'] = ContactExcelService::normalizePhone($data['phone'] ?? '') ?: null;
        $data['visit_date'] = $this->jToG($data['visit_date'] ?? null) ?? now()->toDateString();
        return $data;
    }

    private function findDuplicate(array $data, ?int $ignoreId = null): ?ExpoVisitor
    {
        $q = ExpoVisitor::query();
        if ($ignoreId) $q->where('id', '!=', $ignoreId);

        if (!empty($data['phone'])) {
            $byPhone = (clone $q)->where('phone', $data['phone'])->first();
            if ($byPhone) return $byPhone;
        }
        $normName = ContactExcelService::normalizeName($data['first_name'] . ' ' . $data['last_name']);
        $normCo = ContactExcelService::normalizeName($data['company_name'] ?? '');
        return (clone $q)->get()->first(fn ($v) =>
            ContactExcelService::normalizeName($v->first_name . ' ' . $v->last_name) === $normName
            && ContactExcelService::normalizeName($v->company_name) === $normCo);
    }

    /** ارسال پیامک دعوت (وب‌سایت + لینک ربات‌ها) و ثبت وضعیت */
    private function sendInviteSms(ExpoVisitor $visitor, ?int $userId): string
    {
        $msg = self::renderTemplate('expo_invite', $visitor);
        $results = NotificationService::send(['kavenegar'], $msg, [
            'type' => 'expo_visitor', 'id' => $visitor->id,
            'name' => $visitor->full_name, 'phone' => $visitor->phone,
        ], $userId);

        $status = optional($results['kavenegar'] ?? null)->status ?? 'failed';
        $visitor->update([
            'welcome_sms_status' => in_array($status, ['sent', 'delivered']) ? 'sent' : $status,
            'welcome_sms_at' => now(),
        ]);

        // ثبت دعوت در رهگیری متمرکز ربات‌ها (برای هر کانالی که لینک دارد)
        foreach (['bale', 'telegram', 'rubika'] as $ch) {
            if (AppSetting::get($ch . '_bot_link', '')) {
                \App\Services\BotStatusService::invited('expo_visitor', $visitor->id, $ch);
            }
        }
        return in_array($status, ['sent', 'delivered']) ? 'sent' : $status;
    }

    /** رندر قالب پیام با متغیرهای مراجع نمایشگاه */
    public static function renderTemplate(string $key, ExpoVisitor $v): string
    {
        $tpl = MessageTemplate::where('key', $key)->first();
        $body = $tpl->body ?? self::defaultBody($key);

        $botLinks = [];
        foreach (['bale' => 'بله', 'telegram' => 'تلگرام', 'rubika' => 'روبیکا'] as $ch => $label) {
            $link = AppSetting::get($ch . '_bot_link', '');
            if ($link) $botLinks[] = "ربات $label: $link";
        }

        return strtr($body, [
            '{name}' => $v->full_name,
            '{first_name}' => $v->first_name,
            '{last_name}' => $v->last_name,
            '{position}' => $v->position ?: '',
            '{company}' => $v->company_name ?: '',
            '{field}' => $v->business_field ?: '',
            '{expo}' => $v->expo_name ?: 'نمایشگاه',
            '{website}' => AppSetting::get('company_website', 'www.fanavarandarya.ir'),
            '{bots}' => $botLinks ? implode("\n", $botLinks) : '(لینک ربات‌ها در «درگاه‌های ارسال» ثبت نشده)',
        ]);
    }

    private static function defaultBody(string $key): string
    {
        if ($key === 'expo_invite') {
            return "{name} گرامی، از بازدید شما از غرفه شرکت فن آوران دریا در {expo} سپاسگزاریم. 🌊\n"
                . "برای آشنایی بیشتر با محصولات پودر و روغن ماهی ما، از وب‌سایت شرکت دیدن فرمایید:\n{website}\n"
                . "و برای دریافت اطلاعیه‌های تولید محصول، در ربات‌های اطلاع‌رسانی ما عضو شوید:\n{bots}\nشرکت فن آوران دریا";
        }
        return "{name} عزیز، به خانواده بزرگ فن آوران دریا خوش آمدید! 🐟\n"
            . "از این پس اخبار تولید و اطلاعیه‌های محصولات از همین‌جا به شما اطلاع‌رسانی می‌شود.\nشرکت فن آوران دریا";
    }

    private function jToG(?string $j): ?string
    {
        $j = \App\Services\AttendanceImportService::normalizeDigits(trim((string) $j));
        if (!preg_match('#^(\d{4})/(\d{1,2})/(\d{1,2})$#', $j, $m)) return null;
        try { return (new \Morilog\Jalali\Jalalian((int) $m[1], (int) $m[2], (int) $m[3]))->toCarbon()->toDateString(); }
        catch (\Throwable) { return null; }
    }
}
