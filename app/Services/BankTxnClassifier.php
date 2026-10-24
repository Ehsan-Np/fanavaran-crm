<?php

namespace App\Services;

/**
 * 🏷 تفکیک خودکار «نوع تراکنش بانکی» از روی شرح (v5.31)
 *
 * از شرح فارسی گردش‌های بانک‌های ایرانی (رفاه، ملی، ملت، سپه و ...) نوع
 * تراکنش را تشخیص می‌دهد تا صورتحساب تنخواه به‌صورت تفکیکی قابل تحلیل باشد:
 *
 *  pos          خرید از پایانه فروش (دستگاه کارتخوان/پوز)
 *  online       خرید اینترنتی / پرداخت درگاه آنلاین
 *  card_to_card کارت به کارت
 *  transfer_in  انتقال از حساب (واریز حسابی)
 *  transfer_out انتقال به حساب (برداشت حسابی)
 *  paya_satna   پایا / ساتنا / حواله بین‌بانکی
 *  bill         پرداخت قبض
 *  atm          برداشت از خودپرداز
 *  fee          کارمزد بانکی
 *  charge_topup خرید شارژ / بسته موبایل
 *  deposit      واریز نقدی/متفرقه (بستانکار بدون الگوی مشخص)
 *  withdraw     برداشت متفرقه (بدهکار بدون الگوی مشخص)
 *
 * قواعد با ترتیب اولویت ارزیابی می‌شوند (اولین تطبیق برنده است).
 */
class BankTxnClassifier
{
    /** برچسب فارسی هر نوع */
    public const KINDS = [
        'pos'          => '🛒 خرید از کارتخوان (پوز)',
        'online'       => '🌐 خرید اینترنتی / درگاه آنلاین',
        'card_to_card' => '💳 کارت به کارت',
        'transfer_in'  => '📥 انتقال از حساب (واریز)',
        'transfer_out' => '📤 انتقال به حساب (برداشت)',
        'paya_satna'   => '🏦 پایا / ساتنا / حواله',
        'bill'         => '🧾 پرداخت قبض',
        'atm'          => '🏧 برداشت از خودپرداز',
        'fee'          => '➖ کارمزد بانکی',
        'charge_topup' => '📱 شارژ / بسته موبایل',
        'interest'     => '🏛 سود بانکی',
        'deposit'      => '💰 واریز متفرقه',
        'withdraw'     => '💸 برداشت متفرقه',
    ];

    /** گروه‌بندی کلان برای گزارش: kind => in|out|expense */
    public const FLOW = [
        'pos' => 'expense', 'online' => 'expense', 'bill' => 'expense',
        'atm' => 'expense', 'fee' => 'expense', 'charge_topup' => 'expense',
        'card_to_card' => 'expense',
        'transfer_out' => 'out', 'paya_satna' => 'out', 'withdraw' => 'out',
        'transfer_in' => 'in', 'deposit' => 'in', 'interest' => 'in',
    ];

    /**
     * قواعد تشخیص: [pattern regex (u), kind, فقط برای جهت خاص؟ in|out|null]
     * شرح‌های بانکی فاصله‌های نامنظم دارند — الگوها با \s* مقاوم نوشته شده‌اند.
     */
    private const RULES = [
        // سود بانکی (فرمت دوم: «واریز سود علی الحساب»)
        ['#سود\s*(علی\s*الحساب|سپرده|بانکی)#u', 'interest', null],
        // خرید پایانه فروش (پوز/کارتخوان)
        ['#خرید\s*از\s*پایانه|خرید\s*ازپایانه|پایانه\s*فروش|کارتخوان#u', 'pos', null],
        // خرید/پرداخت اینترنتی
        ['#خرید\s*اینترنتی|پرداخت\s*اینترنتی|درگاه|خرید\s*آنلاین#u', 'online', null],
        // شارژ و بسته موبایل
        ['#خرید\s*[شس]ارژ|بسته\s*اینترنت|شارژ\s*از\s*موبایل#u', 'charge_topup', null],
        // پرداخت قبض
        ['#پرداخت\s*قبض|قبض\s*موبایل|قبوض#u', 'bill', null],
        // کارت به کارت (شرح «کارت ... به ش·ک» و «به@ش·ک» بانک رفاه + عبارت عمومی)
        ['#کارت\s*به\s*کارت|به@?\s*ش[·.]?\s*ک|کارت\s{2,}#u', 'card_to_card', null],
        // خودپرداز
        ['#خودپرداز|برداشت\s*وجه\s*از\s*ATM|\bATM\b|عابر\s*بانک#u', 'atm', null],
        // کارمزد و هزینه‌های بانکی (بسته پیامکی، آبونمان...)
        ['#کارمزد|آبونمان|هزینه\s*(بسته\s*)?پیامک#u', 'fee', null],
        // برداشت/واریز مبتنی بر شماره کارت (ش·ک) بدون الگوی پوز/اینترنتی → کارت به کارت
        ['#(برداشت\s*از|واریز\s*از)\s*.{0,25}ش[·.]?\s*ک#u', 'card_to_card', null],
        // پایا/ساتنا/حواله بین‌بانکی
        ['#پایا|ساتنا|حواله|REFA?\d*|تسویه\s*بین\s*بانکی#u', 'paya_satna', null],
        // انتقال حسابی — جهت از واریز/برداشت تعیین می‌شود
        ['#انتقال\s*از\s*حساب#u', 'transfer_in', 'in'],
        ['#انتقال\s*به\s*حساب#u', 'transfer_out', 'out'],
        ['#انتقال#u', 'transfer_out', 'out'],
        ['#انتقال#u', 'transfer_in', 'in'],
        // واریز حقوق/متفرقه
        ['#واریز#u', 'deposit', 'in'],
    ];

    /**
     * تشخیص نوع تراکنش
     * @param string $description شرح تراکنش
     * @param float  $deposit     مبلغ واریز (بستانکار)
     * @param float  $withdrawal  مبلغ برداشت (بدهکار)
     */
    public static function classify(?string $description, float $deposit = 0, float $withdrawal = 0): string
    {
        $desc = PersianFileConverter::normalizeFa((string) $description);
        $dir = $deposit > 0 ? 'in' : 'out';

        foreach (self::RULES as [$pattern, $kind, $onlyDir]) {
            if ($onlyDir !== null && $onlyDir !== $dir) continue;
            if (@preg_match($pattern, $desc) === 1) return $kind;
        }
        return $dir === 'in' ? 'deposit' : 'withdraw';
    }

    /** برچسب فارسی نوع */
    public static function label(?string $kind): string
    {
        return self::KINDS[$kind] ?? '—';
    }

    /** جهت کلان: in | out | expense */
    public static function flow(?string $kind): string
    {
        return self::FLOW[$kind] ?? 'out';
    }

    /**
     * 📅 ماه شمسی تراکنش از روی jdate — پایه گزارش ماهانه/فصلی/سالانه
     * @return array{year:int,month:int,key:string,label:string}|null
     */
    public static function jmonth(?string $jdate): ?array
    {
        $j = PersianFileConverter::normalizeFa((string) $jdate);
        if (!preg_match('#^(\d{4})/(\d{1,2})/(\d{1,2})#', $j, $m)) return null;
        $y = (int) $m[1];
        $mo = (int) $m[2];
        if ($mo < 1 || $mo > 12) return null;
        return [
            'year' => $y, 'month' => $mo,
            'key' => sprintf('%04d/%02d', $y, $mo),
            'label' => self::MONTHS[$mo] . ' ' . $y,
            'quarter' => (int) ceil($mo / 3),
        ];
    }

    public const MONTHS = [1 => 'فروردین', 'اردیبهشت', 'خرداد', 'تیر', 'مرداد', 'شهریور',
        'مهر', 'آبان', 'آذر', 'دی', 'بهمن', 'اسفند'];

    public const QUARTERS = [1 => 'بهار (فصل ۱)', 2 => 'تابستان (فصل ۲)', 3 => 'پاییز (فصل ۳)', 4 => 'زمستان (فصل ۴)'];

    /**
     * (v5.32) استخراج «شماره رهگیری/سریال» از شرح تراکنش — کلید مغایرت‌گیری بین‌فرمتی.
     * بانک رفاه سریال پیگیری را داخل شرح هم می‌نویسد: «ش·پ098798»، «ش^پ765934»،
     * «ش.پ733469»، «کارمزدش·پ098798»؛ فرمت دوم همان عدد را در ستون «سریال» دارد.
     */
    public static function extractSerial(?string $description): ?string
    {
        $d = PersianFileConverter::normalizeFa((string) $description);
        // ش + هر جداکننده (· ^ . ــ @) + پ/ء + رقم‌ها
        if (preg_match('#ش\s*[·.^@ـ]*\s*[پء]\s*[:\s]*([0-9]{3,})#u', $d, $m)) {
            return ltrim($m[1], '0') ?: '0';
        }
        // پایا/REF: شماره مرجع بلند
        if (preg_match('#(?:REFA?|پایا)\s*([0-9]{10,})#u', $d, $m)) {
            return ltrim($m[1], '0') ?: '0';
        }
        return null;
    }

    /** نرمال‌سازی کلید عددی (شماره سند/سریال): فقط ارقام، بدون صفر ابتدایی */
    public static function normKey(?string $v): ?string
    {
        $v = preg_replace('/[^0-9]/', '', PersianFileConverter::normalizeFa((string) $v));
        if ($v === '' ) return null;
        $v = ltrim($v, '0');
        return $v === '' ? '0' : $v;
    }

    /**
     * (v5.32) 🔍 مغایرت‌گیری بین‌فرمتی — آیا این تراکنش قبلاً از فایل/فرمت دیگری وارد شده؟
     * دو گزارش مختلف از یک حساب (مثلاً «۴۰۰ گردش آخر» و «گزارش سالانه») همان تراکنش را
     * با ساختار متفاوت می‌آورند: شماره سند متفاوت است اما «تاریخ + مبلغ + شماره رهگیری»
     * یکی است. معیار تطبیق (مصوب کارفرما): تاریخ + شماره تراکنش/سند + مبلغ + شماره رهگیری.
     *
     * قاعده تطبیق قطعی (بدون false positive):
     *   تاریخ برابر + مبلغ و جهت برابر + (سریال رهگیری برابر یا شماره سند برابر)
     *   سریال 0/خالی (سود بانکی و...) فقط با شماره سند تطبیق داده می‌شود.
     */
    public static function findCrossDuplicate(string $accountNo, string $jdate, float $withdrawal, float $deposit, ?string $docNorm, ?string $serial): ?\App\Models\BankTransaction
    {
        $base = \App\Models\BankTransaction::query()
            ->whereHas('statement', fn ($q) => $q->where('account_no', $accountNo))
            ->where('jdate', $jdate)
            ->where('withdrawal', $withdrawal)
            ->where('deposit', $deposit);

        // ۱) سریال رهگیری → کلید قوی، اما فقط وقتی شماره سندها «تناقض» نداشته باشند:
        //    دو تراکنش واقعی مستقل ممکن است در یک روز مبلغ و سریال کارمزد یکسان
        //    اما شماره سند متفاوت داشته باشند (مشاهده‌شده در فایل واقعی بانک رفاه) —
        //    در آن حالت تکراری نیستند.
        if ($serial !== null && $serial !== '0') {
            $hit = (clone $base)->where('serial', $serial)
                ->where(function ($q) use ($docNorm) {
                    $q->whereNull('doc_norm');
                    if ($docNorm !== null && $docNorm !== '0') $q->orWhere('doc_norm', $docNorm);
                })
                ->first();
            if ($hit) return $hit;
            // سند «این» ردیف خالی است → سریال+تاریخ+مبلغ کافی است (فرمت بدون ستون سند)
            if ($docNorm === null || $docNorm === '0') {
                $hit = (clone $base)->where('serial', $serial)->first();
                if ($hit) return $hit;
            }
        }
        // ۲) شماره سند نرمال‌شده — با همان قاعده عدم تناقض سریال
        if ($docNorm !== null && $docNorm !== '0') {
            $hit = (clone $base)->where('doc_norm', $docNorm)
                ->where(function ($q) use ($serial) {
                    $q->whereNull('serial');
                    if ($serial !== null && $serial !== '0') $q->orWhere('serial', $serial);
                })
                ->first();
            if ($hit) return $hit;
        }
        return null;
    }
}
