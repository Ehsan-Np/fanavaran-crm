<?php

namespace App\Http\Controllers;

use App\Models\AppSetting;
use App\Services\ProxyFetchService;
use Illuminate\Http\Request;

/**
 * ═══════════════════════════════════════════════════════════════
 *  مرکز پیام‌رسان‌ها (v5.6) — دسترسی به نسخه وب رسمی هر پیام‌رسان
 * ═══════════════════════════════════════════════════════════════
 *  کاربر با حساب شخصی خودش در نسخه وب رسمی لاگین می‌کند و همان‌جا
 *  پیام ارسال/دریافت می‌کند (بدون نگهداری هیچ اطلاعات ورود در CRM).
 *
 *  ⚠ نکته فنی مهم (نتیجه بررسی): تلگرام/واتساپ/بله/ایتا/روبیکا هدر
 *  X-Frame-Options / CSP دارند و داخل iframe باز نمی‌شوند؛ بنابراین
 *  هر کارت «باز کردن در پنجره جدید» دارد + راهنمای اتصال + پروکسی.
 *
 *  بخش پروکسی: بانک پروکسی MTProto/SOCKS از مخازن گیت‌هاب — فقط از کش
 *  خوانده می‌شود (سرعت)؛ بروزرسانی موازی با دکمه/کرون.
 */
class MessengerHubController extends Controller
{
    /** پیام‌رسان‌ها: نسخه وب رسمی + وضعیت نیاز به پروکسی در ایران */
    public const MESSENGERS = [
        'telegram' => [
            'name' => 'تلگرام', 'icon' => '✈️', 'color' => '#2AABEE',
            'web' => 'https://web.telegram.org/a/', 'has_web' => true,
            'needs_proxy' => true,
            'note' => 'نسخه وب کامل (Web A) — ورود با شماره موبایل + کد. در ایران نیاز به پروکسی MTProto/SOCKS دارد (از بانک پروکسی پایین استفاده کنید).',
        ],
        'whatsapp' => [
            'name' => 'واتساپ', 'icon' => '💬', 'color' => '#25D366',
            'web' => 'https://web.whatsapp.com/', 'has_web' => true,
            'needs_proxy' => true,
            'note' => 'WhatsApp Web — ورود با اسکن QR از اپ موبایل. در ایران معمولاً به پروکسی/VPN سیستم‌عامل نیاز دارد (پروکسی داخل خود واتساپ: تنظیمات ← Storage and Data ← Proxy).',
        ],
        'bale' => [
            'name' => 'بله', 'icon' => '🕊', 'color' => '#57BB63',
            'web' => 'https://web.bale.ai/', 'has_web' => true,
            'needs_proxy' => false,
            'note' => 'نسخه وب رسمی بله — ورود با شماره موبایل + کد پیامکی. داخلی است و بدون پروکسی کار می‌کند.',
        ],
        'eitaa' => [
            'name' => 'ایتا', 'icon' => '📨', 'color' => '#EF7E2E',
            'web' => 'https://web.eitaa.com/', 'has_web' => true,
            'needs_proxy' => false,
            'note' => 'نسخه وب رسمی ایتا — ورود با شماره موبایل + کد. داخلی است و بدون پروکسی کار می‌کند.',
        ],
        'rubika' => [
            'name' => 'روبیکا', 'icon' => '🟣', 'color' => '#7C3AED',
            'web' => 'https://web.rubika.ir/', 'has_web' => true,
            'needs_proxy' => false,
            'note' => 'نسخه وب رسمی روبیکا — ورود با شماره موبایل + کد. داخلی است و بدون پروکسی کار می‌کند.',
        ],
    ];

    public function index()
    {
        return view('messengers.index', [
            'messengers' => self::MESSENGERS,
            'bank' => ProxyFetchService::bank(),
            'customSources' => (string) AppSetting::get('proxy_custom_sources', ''),
            'sources' => ProxyFetchService::sourceList(),
        ]);
    }

    /** بروزرسانی بانک پروکسی از مخازن گیت‌هاب (موازی + تست سلامت سبک) */
    public function refreshProxies()
    {
        $t0 = microtime(true);
        $data = ProxyFetchService::refresh(true);
        $secs = round(microtime(true) - $t0, 1);
        $okSources = count(array_filter($data['sources'], fn ($s) => $s['ok']));
        return back()->with('ok',
            "بانک پروکسی بروزرسانی شد ({$secs} ثانیه) — " . count($data['mtproto']) . ' پروکسی MTProto تلگرام + '
            . count($data['socks']) . " پروکسی SOCKS از {$okSources} مخزن فعال گیت‌هاب. سالم‌ها اول لیست هستند.");
    }

    /** ذخیره مخازن سفارشی کاربر */
    public function saveSources(Request $r)
    {
        AppSetting::set('proxy_custom_sources', trim((string) $r->input('proxy_custom_sources', '')));
        return back()->with('ok', 'مخازن سفارشی ذخیره شد — با «بروزرسانی بانک پروکسی» اعمال می‌شود.');
    }

    /** JSON پروکسی‌های فعال (برای مصرف برنامه‌نویسی/ربات‌ها) */
    public function proxiesJson()
    {
        return response()->json(ProxyFetchService::bank());
    }
}
