<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * موضوعات گردش بانکی/هزینه — قابل ایجاد و ویرایش توسط کاربر
 * مثال: «پیش‌پرداخت ماهی» (صیاد)، «کرایه حمل» (راننده)، «مساعده/وام/حقوق» (پرسنل)، «خرید کالا»...
 * gl_code: حساب معین حسابداری که هنگام صدور سند بدهکار می‌شود.
 */
class BankTxnTopic extends Model
{
    protected $guarded = [];

    /** موضوعات پیش‌فرض (Seed هنگام اولین استفاده) */
    public const DEFAULTS = [
        ['name' => 'پیش‌پرداخت خرید ماهی', 'link_type' => 'fisherman', 'gl_code' => '5103'],
        ['name' => 'تسویه بار ماهی',        'link_type' => 'fisherman', 'gl_code' => '5103'],
        ['name' => 'دستمزد کماطی',          'link_type' => 'fisherman', 'gl_code' => '5103'],
        ['name' => 'کرایه حمل',             'link_type' => 'driver',    'gl_code' => '5104'],
        ['name' => 'پیش‌پرداخت کرایه',      'link_type' => 'driver',    'gl_code' => '5104'],
        ['name' => 'حقوق',                  'link_type' => 'personnel', 'gl_code' => '5101'],
        ['name' => 'مساعده',                'link_type' => 'personnel', 'gl_code' => '5101'],
        ['name' => 'وام',                   'link_type' => 'personnel', 'gl_code' => '1102'],
        ['name' => 'شارژ تنخواه',           'link_type' => 'pettycash', 'gl_code' => '1104'],
        ['name' => 'خرید مواد اولیه',       'link_type' => 'purchase',  'gl_code' => '5103'],
        ['name' => 'خرید قطعات و ملزومات',  'link_type' => 'purchase',  'gl_code' => '5105'],
        ['name' => 'خرید دارایی ثابت',      'link_type' => 'purchase',  'gl_code' => '1201'],
        ['name' => 'هزینه عمومی و اداری',   'link_type' => null,        'gl_code' => '5105'],
    ];

    public static function seedDefaults(): void
    {
        if (static::count() > 0) return;
        foreach (self::DEFAULTS as $i => $t) {
            static::create($t + ['active' => true, 'sort' => $i]);
        }
    }

    /** موضوعات فعال یک نوع طرف (+ عمومی‌ها) */
    public static function for(?string $linkType)
    {
        return static::where('active', true)
            ->where(fn ($q) => $q->whereNull('link_type')->when($linkType, fn ($qq) => $qq->orWhere('link_type', $linkType)))
            ->orderBy('sort')->orderBy('name')->get();
    }
}
