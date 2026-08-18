<?php

namespace App\Services;

use App\Models\Holiday;
use Morilog\Jalali\Jalalian;

/**
 * تولید تعطیلات رسمی ایران برای بازه ۱۳۸۰ تا ۱۴۰۵ (و هر سال دیگر)
 *
 * دو دسته:
 *  ۱) تعطیلات ثابت شمسی (نوروز، ۱۲/۱۳ فروردین، رحلت امام، ۱۵ خرداد، ۲۲ بهمن، ۲۹ اسفند)
 *  ۲) تعطیلات قمری (تاسوعا/عاشورا، اربعین، عید فطر و ...) — با تبدیل تقویم هجری قمری
 *     (الگوریتم امّ‌القری/حسابی؛ دقت ±۱ روز که برای تقویم کاری کافی است و
 *      قابل اصلاح دستی از بخش «تقویم و تعطیلات» است)
 */
class IranHolidayService
{
    /** تعطیلات ثابت شمسی [ماه، روز، عنوان] */
    public const SOLAR = [
        [1, 1, 'عید نوروز'],
        [1, 2, 'عید نوروز'],
        [1, 3, 'عید نوروز'],
        [1, 4, 'عید نوروز'],
        [1, 12, 'روز جمهوری اسلامی ایران'],
        [1, 13, 'روز طبیعت (سیزده‌بدر)'],
        [3, 14, 'رحلت امام خمینی (ره)'],
        [3, 15, 'قیام ۱۵ خرداد'],
        [11, 22, 'پیروزی انقلاب اسلامی'],
        [12, 29, 'ملی شدن صنعت نفت'],
    ];

    /** تعطیلات قمری [ماه قمری، روز قمری، عنوان] */
    public const LUNAR = [
        [1, 9, 'تاسوعای حسینی'],
        [1, 10, 'عاشورای حسینی'],
        [2, 20, 'اربعین حسینی'],
        [2, 28, 'رحلت رسول اکرم (ص) و شهادت امام حسن مجتبی (ع)'],
        [2, 30, 'شهادت امام رضا (ع)'],
        [3, 8, 'شهادت امام حسن عسکری (ع)'],
        [3, 17, 'میلاد رسول اکرم (ص) و امام جعفر صادق (ع)'],
        [6, 3, 'شهادت حضرت فاطمه زهرا (س)'],
        [7, 13, 'ولادت امام علی (ع)'],
        [7, 27, 'مبعث رسول اکرم (ص)'],
        [8, 15, 'ولادت حضرت قائم (عج)'],
        [9, 21, 'شهادت حضرت علی (ع)'],
        [10, 1, 'عید سعید فطر'],
        [10, 2, 'تعطیل به مناسبت عید سعید فطر'],
        [10, 25, 'شهادت امام جعفر صادق (ع)'],
        [12, 10, 'عید سعید قربان'],
        [12, 18, 'عید سعید غدیر خم'],
    ];

    /**
     * ═══ تقویم رسمی دقیق (مطابق تقویم مصوب کشور) ═══
     * الگوریتم حسابی قمری ±۱-۲ روز خطا دارد؛ برای سال‌های دارای جدول رسمی،
     * تاریخ‌های «دقیق مصوب» جایگزین محاسبه می‌شوند.
     * [ماه، روز، عنوان]
     */
    public const OFFICIAL = [
        1405 => [
            [1, 1, 'عید نوروز / عید سعید فطر'],
            [1, 2, 'عید نوروز / تعطیل به مناسبت عید سعید فطر'],
            [1, 3, 'عید نوروز'],
            [1, 4, 'عید نوروز'],
            [1, 12, 'روز جمهوری اسلامی ایران'],
            [1, 13, 'روز طبیعت (سیزده‌بدر)'],
            [1, 25, 'شهادت امام جعفر صادق (ع)'],
            [3, 6, 'عید سعید قربان'],
            [3, 14, 'عید سعید غدیر خم / رحلت امام خمینی (ره)'],
            [3, 15, 'قیام ۱۵ خرداد'],
            [4, 3, 'تاسوعای حسینی'],
            [4, 4, 'عاشورای حسینی'],
            [5, 13, 'اربعین حسینی'],
            [5, 21, 'رحلت رسول اکرم (ص) و شهادت امام حسن مجتبی (ع)'],
            [5, 22, 'شهادت امام رضا (ع)'],
            [5, 30, 'شهادت امام حسن عسکری (ع)'],
            [6, 8, 'میلاد رسول اکرم (ص) و امام جعفر صادق (ع)'],
            [8, 22, 'شهادت حضرت فاطمه زهرا (س)'],
            [10, 2, 'ولادت امام علی (ع)'],
            [10, 16, 'مبعث رسول اکرم (ص)'],
            [11, 4, 'ولادت حضرت قائم (عج)'],
            [11, 22, 'پیروزی انقلاب اسلامی'],
            [12, 9, 'شهادت حضرت علی (ع)'],
            [12, 19, 'عید سعید فطر'],
            [12, 20, 'تعطیل به مناسبت عید سعید فطر'],
            [12, 29, 'ملی شدن صنعت نفت'],
        ],
    ];

    /** منابع خودکار که هنگام بازسازی حذف/جایگزین می‌شوند (ثبت دستی کاربر حفظ می‌شود) */
    public const AUTO_SOURCES = ['generated', 'demo', 'official', 'time.ir', 'pnldev', 'mndco', 'ut-calendar'];

    /** بازتولید دقیق تعطیلات یک سال از جدول رسمی (جایگزین ردیف‌های محاسباتی) */
    public static function seedOfficialYear(int $jy, string $source = 'official'): int
    {
        if (!isset(self::OFFICIAL[$jy])) return 0;
        // حذف ردیف‌های تولیدشده قبلی همان سال (دستی‌های کاربر حفظ می‌شوند)
        Holiday::where('jdate', 'like', $jy . '/%')
            ->whereIn('source', self::AUTO_SOURCES)
            ->delete();
        $count = 0;
        foreach (self::OFFICIAL[$jy] as [$m, $d, $title]) {
            try {
                $g = (new Jalalian($jy, $m, $d))->toCarbon()->toDateString();
                Holiday::updateOrCreate(
                    ['jdate' => sprintf('%d/%02d/%02d', $jy, $m, $d)],
                    ['date' => $g, 'title' => $title, 'source' => $source]
                );
                $count++;
            } catch (\Throwable) {}
        }
        return $count;
    }

    /**
     * تولید و ذخیره تعطیلات یک بازه سال شمسی
     * @return array [سال => تعداد تعطیلی]
     */
    public static function seedRange(int $fromJYear, int $toJYear, string $source = 'generated'): array
    {
        $out = [];
        for ($jy = $fromJYear; $jy <= $toJYear; $jy++) {
            $out[$jy] = self::seedYear($jy, $source);
        }
        return $out;
    }

    public static function seedYear(int $jy, string $source = 'generated'): int
    {
        // اگر جدول رسمی دقیق برای سال موجود است، همان مبنا قرار می‌گیرد
        if (isset(self::OFFICIAL[$jy])) {
            return self::seedOfficialYear($jy, 'official');
        }

        $count = 0;

        // ۱) ثابت‌های شمسی
        foreach (self::SOLAR as [$m, $d, $title]) {
            // ۲۹ اسفند در سال کبیسه هم همان ۲۹ است — همیشه معتبر
            try {
                $g = (new Jalalian($jy, $m, $d))->toCarbon()->toDateString();
                Holiday::firstOrCreate(
                    ['jdate' => sprintf('%d/%02d/%02d', $jy, $m, $d)],
                    ['date' => $g, 'title' => $title, 'source' => $source]
                );
                $count++;
            } catch (\Throwable) {}
        }

        // ۲) قمری‌ها: برای هر مناسبت، تاریخ میلادی را از تقویم قمری حساب و اگر در این سال شمسی بود ثبت می‌کنیم
        $startG = (new Jalalian($jy, 1, 1))->toCarbon();
        $endG = (new Jalalian($jy, 12, (new Jalalian($jy, 12, 1))->getMonthDays()))->toCarbon();

        // سال‌های قمری که با این سال شمسی هم‌پوشانی دارند
        $hyStart = self::gregorianToHijriYear($startG->year, $startG->month, $startG->day);
        $hyEnd = self::gregorianToHijriYear($endG->year, $endG->month, $endG->day);

        for ($hy = $hyStart - 1; $hy <= $hyEnd + 1; $hy++) {
            foreach (self::LUNAR as [$hm, $hd, $title]) {
                [$gy, $gm, $gd] = self::hijriToGregorian($hy, $hm, $hd);
                if (!$gy) continue;
                try {
                    $c = \Carbon\Carbon::create($gy, $gm, $gd);
                    if ($c->lt($startG) || $c->gt($endG)) continue;
                    $j = Jalalian::fromCarbon($c);
                    Holiday::firstOrCreate(
                        ['jdate' => sprintf('%d/%02d/%02d', $j->getYear(), $j->getMonth(), $j->getDay())],
                        ['date' => $c->toDateString(), 'title' => $title, 'source' => $source]
                    );
                    $count++;
                } catch (\Throwable) {}
            }
        }
        return $count;
    }

    /* ═══════════════════════════════════════════════════════════════
     *  دریافت تعطیلات رسمی از منابع معتبر (نسخه ۵.۵)
     *  ترتیب تلاش:
     *   ۱) وب‌سرویس pnldev.com (API تقویم — جدیدترین داده آنلاین)
     *   ۲) بانک mndco/iranian-holidays در گیت‌هاب (استخراج‌شده از
     *      تقویم رسمی مصوب دانشگاه تهران calendar.ut.ac.ir)
     *   ۳) نسخه محلی همان بانک همراه سامانه (بدون نیاز به اینترنت)
     * ═══════════════════════════════════════════════════════════════ */

    /** مسیر بانک محلی mndco (استخراج از تقویم رسمی calendar.ut.ac.ir) */
    public const MNDCO_LOCAL = 'database/data/iranian-holidays-mndco.json';
    public const MNDCO_URL = 'https://raw.githubusercontent.com/mndco/iranian-holidays/master/holidays/data.json';

    /**
     * دریافت تعطیلات یک سال شمسی از همه منابع (به ترتیب اولویت) و ذخیره در جدول
     * @return array ['saved' => n, 'source' => 'pnldev|mndco|mndco-local|official|generated', 'errors' => []]
     */
    public static function fetchFromSources(int $jy): array
    {
        $errors = [];

        // ۱) وب‌سرویس pnldev
        try {
            $rows = self::fetchFromPnldev($jy);
            if (count($rows) >= 15) { // حداقل منطقی تعطیلات یک سال
                $n = self::storeRows($jy, $rows, 'pnldev');
                return ['saved' => $n, 'source' => 'pnldev', 'errors' => $errors];
            }
            if ($rows) $errors[] = 'pnldev: داده ناقص (' . count($rows) . ' روز)';
        } catch (\Throwable $e) {
            $errors[] = 'pnldev: ' . mb_substr($e->getMessage(), 0, 80);
        }

        // ۲) بانک mndco از گیت‌هاب (منبع: تقویم رسمی دانشگاه تهران)
        try {
            $json = \Illuminate\Support\Facades\Http::timeout(25)->get(self::MNDCO_URL);
            if ($json->successful()) {
                $rows = self::rowsFromMndco($jy, $json->json() ?: []);
                if ($rows) {
                    $n = self::storeRows($jy, $rows, 'mndco');
                    return ['saved' => $n, 'source' => 'mndco', 'errors' => $errors];
                }
                $errors[] = "mndco آنلاین: سال $jy در بانک موجود نیست";
            } else {
                $errors[] = 'mndco آنلاین: HTTP ' . $json->status();
            }
        } catch (\Throwable $e) {
            $errors[] = 'mndco آنلاین: ' . mb_substr($e->getMessage(), 0, 80);
        }

        // ۳) نسخه محلی همراه سامانه
        try {
            $path = base_path(self::MNDCO_LOCAL);
            if (is_file($path)) {
                $rows = self::rowsFromMndco($jy, json_decode((string) file_get_contents($path), true) ?: []);
                if ($rows) {
                    $n = self::storeRows($jy, $rows, 'mndco');
                    return ['saved' => $n, 'source' => 'mndco-local', 'errors' => $errors];
                }
                $errors[] = "بانک محلی: سال $jy موجود نیست";
            }
        } catch (\Throwable $e) {
            $errors[] = 'بانک محلی: ' . mb_substr($e->getMessage(), 0, 80);
        }

        // ۴) جدول رسمی داخلی یا الگوریتم محاسباتی
        if (isset(self::OFFICIAL[$jy])) {
            return ['saved' => self::seedOfficialYear($jy), 'source' => 'official', 'errors' => $errors];
        }
        return ['saved' => self::seedYear($jy), 'source' => 'generated', 'errors' => $errors];
    }

    /**
     * خواندن تعطیلات یک سال از ساختار JSON بانک mndco: [سال => [روزِ سال => عنوان]]
     * نکته: بانک mndco فقط مناسبت‌های قمری را نگه می‌دارد؛ تعطیلات ثابت شمسی
     * (نوروز، ۲۲ بهمن و...) طبق خود کتابخانه جداگانه‌اند و اینجا ادغام می‌شوند.
     */
    public static function rowsFromMndco(int $jy, array $data): array
    {
        $yearData = $data[$jy] ?? $data[(string) $jy] ?? null;
        if (!is_array($yearData) || !$yearData) return [];
        $rows = [];
        $seen = [];
        foreach ($yearData as $dayOfYear => $title) {
            $doy = (int) $dayOfYear;
            if ($doy < 1 || $doy > 366) continue;
            try {
                // روزِ سال → ماه/روز شمسی
                $j = (new Jalalian($jy, 1, 1))->addDays($doy - 1);
                if ($j->getYear() !== $jy) continue;
                $rows[] = [$j->getMonth(), $j->getDay(), trim((string) $title) !== '' ? trim((string) $title) : 'تعطیل رسمی'];
                $seen[$j->getMonth() . '/' . $j->getDay()] = true;
            } catch (\Throwable) {}
        }
        // ادغام تعطیلات ثابت شمسی (در بانک mndco جدا نگهداری می‌شوند)
        foreach (self::SOLAR as [$m, $d, $title]) {
            if (isset($seen["$m/$d"])) continue;
            try {
                new Jalalian($jy, $m, $d); // اعتبار تاریخ (۲۹ اسفند و...)
                $rows[] = [$m, $d, $title];
            } catch (\Throwable) {}
        }
        return $rows;
    }

    /** دریافت تعطیلات سال از وب‌سرویس pnldev.com (ماه‌به‌ماه) */
    public static function fetchFromPnldev(int $jy): array
    {
        $rows = [];
        for ($m = 1; $m <= 12; $m++) {
            $resp = \Illuminate\Support\Facades\Http::timeout(20)
                ->get('https://pnldev.com/api/calender', ['year' => $jy, 'month' => $m]);
            if (!$resp->successful()) continue;
            $body = $resp->json();
            $result = $body['result'] ?? $body['data'] ?? $body;
            if (!is_array($result)) continue;
            foreach ($result as $key => $day) {
                if (!is_array($day)) continue;
                // ساختارهای متداول: day.event.holiday (bool) + day.event.list[] | day.holiday
                $isHoliday = (bool) ($day['event']['holiday'] ?? $day['holiday'] ?? false);
                if (!$isHoliday) continue;
                $d = (int) ($day['solar']['day'] ?? $day['day'] ?? $key);
                if ($d < 1 || $d > 31) continue;
                $list = $day['event']['list'] ?? $day['events'] ?? [];
                $title = is_array($list) ? trim(implode(' / ', array_filter(array_map(
                    fn ($x) => is_array($x) ? (string) ($x['event'] ?? $x['title'] ?? '') : (string) $x, $list
                )))) : (string) $list;
                $rows[] = [$m, $d, $title !== '' ? $title : 'تعطیل رسمی'];
            }
        }
        return $rows;
    }

    /** ذخیره ردیف‌های [ماه، روز، عنوان] برای یک سال (جایگزین منابع خودکار، حفظ دستی) */
    public static function storeRows(int $jy, array $rows, string $source): int
    {
        Holiday::where('jdate', 'like', $jy . '/%')
            ->whereIn('source', self::AUTO_SOURCES)
            ->delete();
        $n = 0;
        foreach ($rows as [$m, $d, $title]) {
            try {
                $g = (new Jalalian($jy, (int) $m, (int) $d))->toCarbon()->toDateString();
                Holiday::updateOrCreate(
                    ['jdate' => sprintf('%d/%02d/%02d', $jy, $m, $d)],
                    ['date' => $g, 'title' => $title, 'source' => $source]
                );
                $n++;
            } catch (\Throwable) {}
        }
        return $n;
    }

    /* ---------------- تبدیل تقویم هجری قمری (الگوریتم حسابی استاندارد) ---------------- */

    /** هجری قمری → میلادی */
    public static function hijriToGregorian(int $hy, int $hm, int $hd): array
    {
        if ($hy < 1300 || $hy > 1500) return [null, null, null];
        // JDN از تاریخ قمری (الگوریتم Kuwaiti/حسابی)
        $jdn = (int) ((11 * $hy + 3) / 30) + 354 * $hy + 30 * $hm - (int) (($hm - 1) / 2) + $hd + 1948440 - 385;
        return self::jdnToGregorian($jdn);
    }

    /** میلادی → سال هجری قمری */
    public static function gregorianToHijriYear(int $gy, int $gm, int $gd): int
    {
        $jdn = self::gregorianToJdn($gy, $gm, $gd);
        $l = $jdn - 1948440 + 10632;
        $n = (int) (($l - 1) / 10631);
        $l = $l - 10631 * $n + 354;
        $j = ((int) ((10985 - $l) / 5316)) * ((int) ((50 * $l) / 17719)) + ((int) ($l / 5670)) * ((int) ((43 * $l) / 15238));
        $l = $l - ((int) ((30 - $j) / 15)) * ((int) ((17719 * $j) / 50)) - ((int) ($j / 16)) * ((int) ((15238 * $j) / 43)) + 29;
        return (int) (30 * $n + $j - 30);
    }

    private static function gregorianToJdn(int $y, int $m, int $d): int
    {
        $a = (int) ((14 - $m) / 12);
        $yy = $y + 4800 - $a;
        $mm = $m + 12 * $a - 3;
        return $d + (int) ((153 * $mm + 2) / 5) + 365 * $yy + (int) ($yy / 4) - (int) ($yy / 100) + (int) ($yy / 400) - 32045;
    }

    private static function jdnToGregorian(int $jdn): array
    {
        $a = $jdn + 32044;
        $b = (int) ((4 * $a + 3) / 146097);
        $c = $a - (int) ((146097 * $b) / 4);
        $d = (int) ((4 * $c + 3) / 1461);
        $e = $c - (int) ((1461 * $d) / 4);
        $m = (int) ((5 * $e + 2) / 153);
        $day = $e - (int) ((153 * $m + 2) / 5) + 1;
        $month = $m + 3 - 12 * (int) ($m / 10);
        $year = 100 * $b + $d - 4800 + (int) ($m / 10);
        return [$year, $month, $day];
    }
}
