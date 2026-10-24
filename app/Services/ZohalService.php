<?php

namespace App\Services;

use App\Models\AppSetting;
use Illuminate\Support\Facades\Http;

/**
 * 🔍 (v5.39) سرویس استعلام بانکی «زحل» — zohal.io
 *
 * مطابق مستندات رسمی https://zohal.io/documents :
 *   سرور:            https://service.zohal.io/api/v0
 *   احراز هویت:      Bearer Token (توکن از پنل زحل — تنظیمات سامانه)
 *   Content-Type:    application/json  |  Accept: application/json
 *   بدنه snake_case:
 *     - استعلام نام صاحب کارت:  POST /services/inquiry/card_inquiry   {"card_number": "6362..."}
 *     - استعلام شبا (نام دارنده): POST /services/inquiry/iban_inquiry  {"iban": "IR12..."}
 *
 * پاسخ استاندارد زحل: {"result": ..., "message": "...", "data": {...}}
 * فیلدهای نام در data بسته به سرویس: name / first_name+last_name / owner_name / full_name
 *
 * توکن API از «تنظیمات ← استعلام زحل» ذخیره می‌شود (کلید zohal_api_token).
 * برای محیط آزمایشی/دمو: کلید zohal_mock=1 پاسخ شبیه‌سازی‌شده برمی‌گرداند
 * (تا بدون توکن واقعی، کل گردش کار قابل تست باشد).
 */
class ZohalService
{
    public const BASE_URL = 'https://service.zohal.io/api/v0';

    /** دسته‌بندی‌های دلیل واریز به حساب تنخواه‌دار (قابل استفاده در فیلتر و گزارش) */
    public const DEPOSIT_CATEGORIES = [
        'salary'      => '💰 حقوق دریافتی',
        'pettycash'   => '💼 شارژ تنخواه',
        'advance'     => '🤝 مساعده',
        'loan_in'     => '📥 قرض گرفته‌شده',
        'loan_return' => '↩️ برگشت قرض / طلب',
        'sale'        => '🛍 فروش / درآمد',
        'refund'      => '💳 استرداد وجه',
        'family'      => '👨‍👩‍👧 خانواده / شخصی',
        'other'       => '📎 سایر',
    ];

    public static function depositCategoryLabel(?string $key): string
    {
        return self::DEPOSIT_CATEGORIES[$key] ?? ($key ?: '—');
    }

    /** آیا توکن زحل تنظیم شده؟ (یا حالت شبیه‌سازی فعال است) */
    public static function isConfigured(): bool
    {
        return (bool) (AppSetting::get('zohal_api_token') ?: AppSetting::get('zohal_mock'));
    }

    /* ═══════════ تشخیص نوع شماره ═══════════ */

    /** نرمال‌سازی: ارقام فارسی→لاتین، حذف فاصله/خط تیره، IR بزرگ */
    public static function normalizeNumber(string $raw): string
    {
        $s = str_replace(['۰','۱','۲','۳','۴','۵','۶','۷','۸','۹'], ['0','1','2','3','4','5','6','7','8','9'], trim($raw));
        $s = preg_replace('/[\s\-_.]/u', '', $s);
        if (preg_match('/^ir/i', $s)) $s = 'IR' . substr($s, 2);
        return $s;
    }

    /** تشخیص نوع: card (۱۶ رقم) | iban (IR + ۲۴ رقم) | account | null */
    public static function detectType(string $number): ?string
    {
        $n = self::normalizeNumber($number);
        if (preg_match('/^IR\d{24}$/', $n)) return 'iban';
        if (preg_match('/^\d{24}$/', $n)) return 'iban'; // شبا بدون IR
        if (preg_match('/^\d{16}$/', $n)) return 'card';
        if (preg_match('/^\d{5,15}$/', $n)) return 'account';
        return null;
    }

    /** اعتبارسنجی Luhn شماره کارت ۱۶ رقمی (پیش از هدررفت هزینه استعلام) */
    public static function isValidCard(string $card): bool
    {
        $card = self::normalizeNumber($card);
        if (!preg_match('/^\d{16}$/', $card)) return false;
        $sum = 0;
        foreach (str_split(strrev($card)) as $i => $d) {
            $d = (int) $d;
            if ($i % 2 === 1) { $d *= 2; if ($d > 9) $d -= 9; }
            $sum += $d;
        }
        return $sum % 10 === 0;
    }

    /** اعتبارسنجی ساختار شبا (mod-97 استاندارد IBAN) */
    public static function isValidIban(string $iban): bool
    {
        $iban = self::normalizeNumber($iban);
        if (preg_match('/^\d{24}$/', $iban)) $iban = 'IR' . $iban;
        if (!preg_match('/^IR\d{24}$/', $iban)) return false;
        // جابجایی ۴ کاراکتر اول به انتها + تبدیل حروف به عدد (I=18, R=27)
        $rearranged = substr($iban, 4) . '1827' . substr($iban, 2, 2);
        // محاسبه mod 97 روی رشته بزرگ (تکه‌تکه)
        $remainder = 0;
        foreach (str_split($rearranged, 7) as $chunk) {
            $remainder = (int) (($remainder . $chunk) % 97);
        }
        return $remainder === 1;
    }

    /** تشخیص بانک از پیش‌شماره کارت (BIN های رایج ایران) */
    public const CARD_BINS = [
        '603799' => 'ملی', '589210' => 'سپه', '627648' => 'توسعه صادرات', '627961' => 'صنعت و معدن',
        '603770' => 'کشاورزی', '628023' => 'مسکن', '627760' => 'پست بانک', '502908' => 'توسعه تعاون',
        '627412' => 'اقتصاد نوین', '622106' => 'پارسیان', '639194' => 'پارسیان', '627884' => 'پارسیان',
        '639347' => 'پاسارگاد', '502229' => 'پاسارگاد', '627488' => 'کارآفرین', '502910' => 'کارآفرین',
        '621986' => 'سامان', '639346' => 'سینا', '639607' => 'سرمایه', '636214' => 'آینده',
        '502806' => 'شهر', '504706' => 'شهر', '502938' => 'دی', '603769' => 'صادرات',
        '610433' => 'ملت', '991975' => 'ملت', '589463' => 'رفاه کارگران', '627353' => 'تجارت', '585983' => 'تجارت',
        '636949' => 'حکمت ایرانیان', '505785' => 'ایران زمین', '636795' => 'مرکزی', '505416' => 'گردشگری',
        '639217' => 'کشاورزی', '585947' => 'خاورمیانه', '504172' => 'رسالت', '606373' => 'قرض‌الحسنه مهر ایران',
        '628157' => 'موسسه اعتباری توسعه', '606256' => 'موسسه اعتباری ملل', '507677' => 'موسسه اعتباری نور',
    ];

    public static function bankFromCard(string $card): ?string
    {
        $card = self::normalizeNumber($card);
        return self::CARD_BINS[substr($card, 0, 6)] ?? null;
    }

    /** تشخیص بانک از کد بانک داخل شبا (رقم ۵ و ۶ و ۷ شبا: IR XX BBB ...) */
    public const IBAN_BANKS = [
        '010' => 'مرکزی', '011' => 'صنعت و معدن', '012' => 'ملت', '013' => 'رفاه کارگران', '014' => 'مسکن',
        '015' => 'سپه', '016' => 'کشاورزی', '017' => 'ملی', '018' => 'تجارت', '019' => 'صادرات',
        '020' => 'توسعه صادرات', '021' => 'پست بانک', '022' => 'توسعه تعاون', '051' => 'موسسه اعتباری توسعه',
        '052' => 'قوامین', '053' => 'کارآفرین', '054' => 'پارسیان', '055' => 'اقتصاد نوین', '056' => 'سامان',
        '057' => 'پاسارگاد', '058' => 'سرمایه', '059' => 'سینا', '060' => 'قرض‌الحسنه مهر', '061' => 'شهر',
        '062' => 'آینده', '063' => 'انصار', '064' => 'گردشگری', '065' => 'حکمت ایرانیان', '066' => 'دی',
        '069' => 'ایران زمین', '070' => 'رسالت', '073' => 'موسسه اعتباری کوثر', '075' => 'موسسه اعتباری ملل',
        '078' => 'خاورمیانه', '079' => 'مهر اقتصاد', '080' => 'موسسه اعتباری نور', '095' => 'ایران-ونزوئلا',
    ];

    public static function bankFromIban(string $iban): ?string
    {
        $iban = self::normalizeNumber($iban);
        if (preg_match('/^\d{24}$/', $iban)) $iban = 'IR' . $iban;
        if (!preg_match('/^IR\d{2}(\d{3})/', $iban, $m)) return null;
        return self::IBAN_BANKS[$m[1]] ?? null;
    }

    /* ═══════════ فراخوانی API زحل ═══════════ */

    /**
     * استعلام نام صاحب شماره (کارت یا شبا) — نقطه ورود اصلی.
     * @return array{ok: bool, name: ?string, bank: ?string, message: string}
     */
    public static function inquire(string $number): array
    {
        $n = self::normalizeNumber($number);
        $type = self::detectType($n);

        if ($type === 'card') {
            if (!self::isValidCard($n)) return ['ok' => false, 'name' => null, 'bank' => null, 'message' => 'شماره کارت نامعتبر است (رقم کنترل Luhn).'];
            return self::cardInquiry($n);
        }
        if ($type === 'iban') {
            if (preg_match('/^\d{24}$/', $n)) $n = 'IR' . $n;
            if (!self::isValidIban($n)) return ['ok' => false, 'name' => null, 'bank' => null, 'message' => 'شماره شبا نامعتبر است (رقم کنترل IBAN).'];
            return self::ibanInquiry($n);
        }
        return ['ok' => false, 'name' => null, 'bank' => null, 'message' => 'فقط شماره کارت ۱۶ رقمی یا شبا (IR + ۲۴ رقم) قابل استعلام است.'];
    }

    /** POST /services/inquiry/card_inquiry — استعلام نام صاحب کارت */
    public static function cardInquiry(string $cardNumber): array
    {
        return self::call('card_inquiry', ['card_number' => self::normalizeNumber($cardNumber)], self::bankFromCard($cardNumber));
    }

    /** POST /services/inquiry/iban_inquiry — استعلام نام دارنده شبا */
    public static function ibanInquiry(string $iban): array
    {
        $iban = self::normalizeNumber($iban);
        if (preg_match('/^\d{24}$/', $iban)) $iban = 'IR' . $iban;
        return self::call('iban_inquiry', ['iban' => $iban], self::bankFromIban($iban));
    }

    /** فراخوانی عمومی endpoint زحل با Bearer Token + پارس پاسخ استاندارد */
    private static function call(string $service, array $body, ?string $localBank = null): array
    {
        // 🧪 حالت شبیه‌سازی (دمو/تست بدون توکن واقعی — یا تست خودکار)
        if (AppSetting::get('zohal_mock')) {
            return self::mockResponse($service, $body, $localBank);
        }

        $token = trim((string) AppSetting::get('zohal_api_token'));
        if ($token === '') {
            return ['ok' => false, 'name' => null, 'bank' => $localBank,
                'message' => 'توکن API زحل تنظیم نشده — از «تنظیمات ← استعلام زحل» توکن پنل zohal.io را وارد کنید.'];
        }

        try {
            $res = Http::withToken($token)
                ->acceptJson()->asJson()
                ->timeout((int) (AppSetting::get('zohal_timeout') ?: 20))
                ->post(self::BASE_URL . '/services/inquiry/' . $service, $body);

            $json = $res->json();
            if (!is_array($json)) {
                return ['ok' => false, 'name' => null, 'bank' => $localBank, 'message' => 'پاسخ نامعتبر از سرویس زحل (HTTP ' . $res->status() . ')'];
            }

            /* پاسخ استاندارد زحل: data حاوی نام است؛ نام فیلد بسته به سرویس متفاوت است */
            $data = $json['data'] ?? [];
            if (isset($data['result']) && is_array($data['result'])) $data = array_merge($data, $data['result']); // برخی سرویس‌ها لایه result داخلی دارند
            $name = self::extractName($data);
            $bank = $data['bank_name'] ?? $data['bankName'] ?? $data['bank'] ?? $localBank;

            if ($res->successful() && $name) {
                return ['ok' => true, 'name' => $name, 'bank' => $bank, 'message' => (string) ($json['message'] ?? 'موفق')];
            }
            return ['ok' => false, 'name' => null, 'bank' => $bank,
                'message' => (string) ($json['message'] ?? $json['error'] ?? ('استعلام ناموفق (HTTP ' . $res->status() . ')'))];
        } catch (\Throwable $e) {
            return ['ok' => false, 'name' => null, 'bank' => $localBank, 'message' => 'خطای ارتباط با سرویس زحل: ' . $e->getMessage()];
        }
    }

    /** استخراج نام از data پاسخ — همه حالت‌های مستندشده زحل/زیبال */
    private static function extractName(array $data): ?string
    {
        foreach (['name', 'owner_name', 'ownerName', 'full_name', 'fullName', 'account_owner', 'depositOwners'] as $k) {
            if (!empty($data[$k]) && is_string($data[$k])) return trim($data[$k]);
        }
        $first = $data['first_name'] ?? $data['firstName'] ?? null;
        $last = $data['last_name'] ?? $data['lastName'] ?? null;
        if ($first || $last) return trim(($first ?: '') . ' ' . ($last ?: ''));
        return null;
    }

    /** 🧪 پاسخ شبیه‌سازی‌شده برای تست/دمو (کلید تنظیمات zohal_mock=1)
     * نام ثابتِ قابل پیش‌بینی از روی شماره تولید می‌شود؛ شماره‌های منتهی به 000 = شکست (تست خطا) */
    private static function mockResponse(string $service, array $body, ?string $localBank): array
    {
        $number = $body['card_number'] ?? $body['iban'] ?? '';
        if (str_ends_with(preg_replace('/\D/', '', $number), '000')) {
            return ['ok' => false, 'name' => null, 'bank' => $localBank, 'message' => 'اطلاعاتی برای این شماره یافت نشد (شبیه‌سازی).'];
        }
        $names = ['علی محمدی', 'زهرا احمدی', 'حسین رضایی', 'فاطمه کریمی', 'مهدی موسوی', 'مریم حسینی', 'رضا جعفری', 'سارا نوری'];
        $name = $names[crc32($number) % count($names)];
        return ['ok' => true, 'name' => $name, 'bank' => $localBank ?: 'بانک نمونه', 'message' => 'موفق (شبیه‌سازی — برای استعلام واقعی توکن زحل را در تنظیمات وارد کنید)'];
    }

    /* ═══════════ استخراج شماره کارت/شبا طرف مقابل از شرح تراکنش بانک ═══════════ */

    /**
     * از شرح تراکنش‌های کارت‌به‌کارت/انتقال، شماره کارت یا شبا طرف مقابل را استخراج می‌کند.
     * نمونه شرح واقعی بانک: «کارت رفاه به ش·ک6037991234567890وکارمزد...» یا «انتقال به IR12...»
     */
    public static function extractCounterpartyNumber(?string $desc): ?string
    {
        if (!$desc) return null;
        $d = str_replace(['۰','۱','۲','۳','۴','۵','۶','۷','۸','۹'], ['0','1','2','3','4','5','6','7','8','9'], $desc);
        // شبا کامل در شرح
        if (preg_match('/IR\s?\d{2}[\d\s]{22,30}/i', $d, $m)) {
            $iban = self::normalizeNumber($m[0]);
            if (preg_match('/^IR\d{24}$/', $iban)) return $iban;
        }
        // شماره کارت ۱۶ رقمی (با یا بدون جداکننده ۴تایی)
        if (preg_match('/(?<!\d)(\d{4}[\s\-]?\d{4}[\s\-]?\d{4}[\s\-]?\d{4})(?!\d)/', $d, $m)) {
            $card = self::normalizeNumber($m[1]);
            if (strlen($card) === 16 && self::isValidCard($card)) return $card;
        }
        return null;
    }
}
