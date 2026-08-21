<?php

namespace App\Services;

use App\Models\Personnel;
use App\Models\Role;

/**
 * ═══════════════════════════════════════════════════════════════
 *  🔐 بانک مرکزی «سطوح دسترسی پیش‌فرض نقش‌ها» (v5.28)
 * ═══════════════════════════════════════════════════════════════
 *  یک منبع واحد برای:
 *   ۱) ساخت نقش‌های استاندارد هنگام نصب (EssentialSeeder)
 *   ۲) بازنشانی دسترسی هر نقش به پیش‌فرض کارخانه (دکمه صفحه نقش‌ها)
 *   ۳) تعیین خودکار نقش پیش‌فرض کاربر جدید بر اساس عنوان شغلی/واحد
 *
 *  اصول طراحی (مصوب کارفرما):
 *   - مدیر سامانه: دسترسی کامل بی‌قید و شرط (*)
 *   - مدیرعامل: دسترسی کامل + گزارش‌های حسابداری (*)
 *   - حسابداری: همه امور مالی/حقوق/مالیات/فاکتور — بدون تنظیمات سیستم و مدیریت کاربران
 *   - هر نقش دیگر: «امکانات پایه» + مجوزهای حوزه کاری خودش
 *   - امکانات پایه هر کاربر: درخواست‌های شخصی (ثبت/مشاهده/ویرایش)، چت،
 *     تسک‌ها و یادداشت‌ها، قرارداد و فیش خودش، کارتابل نامه داخلی، حضور GPS
 */
class RoleDefaults
{
    /** 🧱 امکانات پایه — هر نقش کاربری این حداقل را دارد تا هیچ صفحه پایه‌ای خطا ندهد */
    public const BASE = [
        'requests.own',       // ثبت/مشاهده/ویرایش درخواست‌های شخصی (مرخصی/وام/مساعده)
        'chat.own',           // گفتگوی آنلاین
        'tasks.own',          // تسک‌ها و کارهای روزانه خودش
        'contracts.own',      // قرارداد و فیش خودش
        'correspondence.own', // کارتابل نامه‌های داخلی
        'gps.checkin',        // ثبت حضور GPS
    ];

    /**
     * 📋 نقش‌های استاندارد سامانه با دسترسی پیش‌فرض دقیق
     * ساختار: key => [name, [permissions]]
     */
    public const ROLES = [
        /* ── مدیریت ── */
        'admin' => ['مدیر CRM', ['*']],
        'ceo'   => ['مدیرعامل', ['*']],

        /* ── واحد حسابداری: مالی + حقوق و دستمزد + مالیات + فاکتور ── */
        'finance' => ['مسئول حسابداری', [
            'payroll.view', 'payroll.manage',          // حقوق، سنوات، عیدی، تسویه، نامه بانکی
            'finance.view', 'finance.manage',          // صف واریز، GL، چک، تطبیق بانکی، بودجه، BI
            'moadian.view', 'moadian.manage',          // سامانه مودیان و مالیات
            'invoices.view', 'invoices.manage',        // فاکتورهای فروش (صدور رسمی)
            'pettycash.own', 'pettycash.view', 'pettycash.manage', // تنخواه‌ها
            'fisherfinance.view',                      // مالی صیادان و نرخ‌های بازه‌ای
            'weighbridge.view',                        // قبض‌های باسکول (مبنای صورتحساب)
            'contracts.view',                          // قراردادها (مبنای حقوق)
            'personnel.view',                          // پرونده پرسنل (لیست بیمه/مالیات)
            'attendance.view',                         // کارکرد ماهانه (مبنای فیش)
            'requests.approve',                        // اقدام روی درخواست‌های ارجاعی مالی
        ]],

        /* ── منابع انسانی: پرسنل + حضورغیاب + شرح وظایف + قرارداد + استخدام ── */
        'hr' => ['منابع انسانی', [
            'personnel.view', 'personnel.manage',      // پرونده، استخدام، ترک کار، فرم بیمه
            'attendance.view',                         // حضورغیاب، شیفت، تقویم، GPS مدیریتی
            'requests.own', 'requests.approve', 'requests.manage', // گردش‌های تایید
            'contracts.view', 'contracts.manage',      // قراردادها و قالب‌ها
            'letters.view', 'letters.manage',          // نامه‌های رسمی و امضاها
            'missions.view',                           // ماموریت‌های کاری
            'tasks.manage',                            // تسک‌های سازمانی
            'notifications.send',                      // پیامک اطلاع‌رسانی پرسنل
        ]],

        /* ── سرپرست/مدیر تولید: تایید درخواست‌ها + نظارت فنی و تولید ── */
        'supervisor' => ['سرپرست', [
            'requests.approve',
            'attendance.view',
            'personnel.view',
            'tasks.manage',
            'machines.view',
            'warehouse.view',
            'production.view',
        ]],

        /* ── مسئول خرید: تامین‌کنندگان + انبار + باسکول + نرخ خرید ماهی ── */
        'purchasing' => ['مسئول خرید', [
            'purchasing.view',       // خرید و تامین‌کنندگان
            'warehouse.view',        // موجودی و سفارش کالا
            'weighbridge.view',      // توزین ورودی ماهی
            'fisherfinance.view',    // نرخ‌های بازه‌ای خرید ماهی/کرایه
        ]],

        /* ── مسئول فروش: مشتریان + قیف فروش + پیش‌فاکتور + فاکتور + حمل ── */
        'sales' => ['مسئول فروش', [
            'sales.view',            // مشتریان، قیف فروش، پیش‌فاکتور، حمل، NTSW، نمایشگاه
            'invoices.view', 'invoices.manage', // صدور فاکتور فروش
            'moadian.view',          // پیگیری وضعیت صورتحساب رسمی
            'weighbridge.view',      // قبض خروج بار (مبنای صورتجلسه حمل)
            'production.view',       // موجودی بچ‌های تولید برای فروش
        ]],

        /* ── مسئولین فنی: دستگاه‌ها + تعمیرات + قطعات + سفارش قطعه ── */
        'technical' => ['مسئول فنی', [
            'machines.view',         // دستگاه‌ها، ثبت تعمیرات، سرویس PM، چک‌لیست
            'warehouse.view',        // درخواست/مصرف قطعات از انبار
            'purchasing.view',       // سفارش قطعات از تامین‌کنندگان
        ]],

        /* ── انباردار: انبار + کاردکس + انبارگردانی + سفارش خرید ── */
        'warehouse' => ['انباردار', [
            'warehouse.view',        // ورود/خروج کالا، کاردکس، انبارگردانی
            'purchasing.view',       // سفارش خرید کالا از تامین‌کنندگان
        ]],

        /* ── اپراتور شیفت: امکانات پایه + گزارش تولید + ثبت خرابی ── */
        'operator' => ['اپراتور شیفت', [
            'production.view',       // ثبت گزارش تولید بچ‌ها
            'machines.view',         // ثبت خرابی و درخواست تعمیر
        ]],

        /* ── متصدی باسکول: ثبت قبض توزین ── */
        'scale' => ['متصدی باسکول', [
            'weighbridge.view',      // ثبت و چاپ قبض باسکول، رانندگان
        ]],

        /* ── پرسنل: فقط امکانات پایه ── */
        'staff' => ['پرسنل', []],

        /* ── تنخواه‌دار: پایه + تنخواه شخصی ── */
        'pettycash' => ['تنخواه‌دار', [
            'pettycash.own',
        ]],
    ];

    /** نقش‌هایی که هرگز به‌صورت خودکار تخصیص نمی‌یابند (فقط مدیر دستی می‌دهد) */
    public const NEVER_AUTO = ['admin', 'ceo'];

    /**
     * 🗺 نگاشت «عنوان شغلی/واحد سازمانی ← نقش پیش‌فرض»
     * کلیدواژه در عنوان شغلی (اولویت بالاتر) یا نام واحد جستجو می‌شود.
     */
    public const TITLE_MAP = [
        'مدیرعامل'      => 'ceo',
        'مدیر کارخانه'  => 'supervisor',
        'مدیر تولید'    => 'supervisor',
        'سرپرست'        => 'supervisor',
        'منابع انسانی'  => 'hr',
        'نیرو انسانی'   => 'hr',
        'نیروی انسانی'  => 'hr',
        'حسابدار'       => 'finance',
        'مالی'          => 'finance',
        'خرید'          => 'purchasing',
        'بازرگانی'      => 'sales',
        'فروش'          => 'sales',
        'انباردار'      => 'warehouse',
        'انبار'         => 'warehouse',
        'باسکول'        => 'scale',
        'اپراتور'       => 'operator',
        'فنی'           => 'technical',
        'تعمیرات'       => 'technical',
        'تاسیسات'       => 'technical',
        'تنخواه'        => 'pettycash',
    ];

    public const DEPT_MAP = [
        'منابع انسانی'      => 'hr',
        'حسابداری'          => 'finance',
        'واحد خرید'         => 'purchasing',
        'فنی و تعمیرات'     => 'technical',
        'انبار'             => 'warehouse',
        'باسکول'            => 'scale',
    ];

    /** مجموعه مجوزهای پیش‌فرض یک نقش (پایه + اختصاصی) — admin/ceo فقط * */
    public static function permissionsFor(string $key): array
    {
        $def = self::ROLES[$key] ?? null;
        if (!$def) return self::BASE;
        if (in_array('*', $def[1])) return ['*'];
        return array_values(array_unique(array_merge(self::BASE, $def[1])));
    }

    /**
     * ساخت/به‌روزرسانی نقش‌های استاندارد به سیاست مصوب:
     *  - نقش جدید: با نام و پیش‌فرض کامل ساخته می‌شود
     *  - نقش موجود: مجوزها به پیش‌فرض مصوب به‌روز می‌شوند اما
     *    «منع‌های صریح» سفارشی مدیر ('!module.edit/delete') و نام سفارشی حفظ می‌شوند
     *    (همان رفتار EssentialSeeder قدیم که در هر نصب/بروزرسانی نقش‌ها را همگام می‌کرد)
     */
    public static function seed(): void
    {
        foreach (self::ROLES as $key => [$name, $perms]) {
            $role = Role::where('key', $key)->first();
            $defaults = self::permissionsFor($key);
            if (!$role) {
                Role::create(['key' => $key, 'name' => $name, 'permissions' => $defaults]);
                continue;
            }
            // منع‌های صریح فعلی (تنظیم ریز مدیر از پنل نقش‌ها) از دست نروند
            $denies = array_values(array_filter($role->permissions ?? [], fn ($p) => str_starts_with($p, '!')));
            $role->update(['permissions' => array_values(array_unique(array_merge($defaults, $denies)))]);
        }
    }

    /** بازنشانی دسترسی یک نقش به پیش‌فرض کارخانه (null اگر نقش سفارشی است) */
    public static function reset(Role $role): ?array
    {
        if (!isset(self::ROLES[$role->key])) return null;
        $perms = self::permissionsFor($role->key);
        $role->update(['permissions' => $perms]);
        return $perms;
    }

    /**
     * 🎯 نقش پیش‌فرض یک پرسنل بر اساس عنوان شغلی (اولویت اول) و واحد سازمانی.
     * $safe=true: نقش‌های مدیریتی کامل (ceo/admin) هرگز خودکار داده نمی‌شوند → staff
     */
    public static function keyForPersonnel(?Personnel $p, bool $safe = true): string
    {
        if (!$p) return 'staff';

        $title = (string) ($p->jobTitle->name ?? '');
        $dept  = (string) ($p->jobTitle->department->name ?? $p->department->name ?? '');

        $key = null;
        foreach (self::TITLE_MAP as $needle => $roleKey) {
            if ($title !== '' && mb_strpos($title, $needle) !== false) { $key = $roleKey; break; }
        }
        if (!$key) {
            foreach (self::DEPT_MAP as $needle => $roleKey) {
                if ($dept !== '' && mb_strpos($dept, $needle) !== false) { $key = $roleKey; break; }
            }
        }
        $key = $key ?: 'staff';

        if ($safe && in_array($key, self::NEVER_AUTO)) return 'staff';
        return $key;
    }

    /** شیء Role پیش‌فرض یک پرسنل (fallback: staff) */
    public static function roleForPersonnel(?Personnel $p, bool $safe = true): ?Role
    {
        $key = self::keyForPersonnel($p, $safe);
        return Role::where('key', $key)->first() ?? Role::where('key', 'staff')->first();
    }
}
