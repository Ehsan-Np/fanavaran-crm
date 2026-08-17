<?php

namespace App\Services;

use App\Models\InsuranceHistory;
use App\Models\PayrollSetting;
use App\Models\Personnel;
use Morilog\Jalali\Jalalian;

/**
 * ═══════════════════════════════════════════════════════════════
 *  سرویس محاسبه حق سنوات بر اساس سوابق واقعی بیمه تامین اجتماعی
 * ═══════════════════════════════════════════════════════════════
 *
 *  مبانی قانونی (قانون کار جمهوری اسلامی ایران):
 *
 *  ۱) ماده ۲۴ قانون کار: کارفرما مکلف است به کارگری که مطابق قرارداد،
 *     یک سال یا بیشتر به کار اشتغال داشته، برای «هر سال سابقه» (اعم از
 *     متوالی یا متناوب) بر اساس آخرین حقوق، مبلغی معادل «۳۰ روز مزد»
 *     به عنوان مزایای پایان کار (حق سنوات) پرداخت کند.
 *
 *  ۲) کارکرد کمتر از یک سال: به نسبت روزهای کارکرد محاسبه می‌شود
 *     (رویه جاری وزارت کار و آرای دیوان عدالت اداری — محاسبه به‌نسبت).
 *
 *  ۳) سابقه «متناوب» هم لحاظ می‌شود؛ یعنی اگر کارگاه ۳ ماه تابستان تعطیل
 *     بوده و لیست بیمه رد نشده، آن ماه‌ها روز کارکرد صفر است و طبیعتاً
 *     در جمع روزهای سنوات حساب نمی‌شود — دقیقاً همان چیزی که لیست بیمه
 *     تامین اجتماعی نشان می‌دهد. مبنا: «روزهای کارکرد واقعی در لیست بیمه».
 *
 *  ۴) فرمول: حق سنوات = (جمع روزهای کارکرد ÷ ۳۶۵) × ۳۰ × آخرین مزد روزانه
 *     (سال شمسی در لیست بیمه ۳۶۵ روز مبنا قرار می‌گیرد؛ اسفند ۲۹/۳۰ روزه
 *      در خود لیست لحاظ شده است.)
 *
 *  ۵) سوابق سربازی/جبهه: جزو سابقه «بیمه‌ای» فرد است اما سابقه کار نزد
 *     این کارفرما محسوب نمی‌شود → به‌طور پیش‌فرض از محاسبه سنوات کارگاه
 *     خارج است (قابل تغییر توسط مدیر برای هر سطر).
 *
 *  ۶) فقط سوابق «کارگاه شرکت» (نام کارگاهی که مدیر در تنظیمات ثبت کرده)
 *     در سنواتِ این شرکت لحاظ می‌شود؛ سوابق کارگاه‌های دیگر نمایش داده
 *     می‌شود ولی تیک «لحاظ در سنوات» نمی‌خورد.
 *
 *  ۷) «پایه سنوات» (مصوبه سالانه شورای عالی کار) مقوله جداگانه‌ای است که
 *     در PayrollEngine روی مزد روزانه اعمال می‌شود؛ این سرویس «مزایای
 *     پایان کار/ذخیره سنوات» را محاسبه می‌کند.
 */
class SeniorityService
{
    /** جمع روزهای کارکرد لحاظ‌شده در سنوات (فقط سطرهای counted) */
    public static function countedDays(Personnel $p): int
    {
        $days = (int) InsuranceHistory::where('personnel_id', $p->id)
            ->where('counted', true)->sum('total_days');
        return max(0, $days + (int) $p->seniority_adjust_days);
    }

    /** جمع کل روزهای بیمه (همه سوابق حتی سربازی — برای نمایش) */
    public static function allDays(Personnel $p): int
    {
        return (int) InsuranceHistory::where('personnel_id', $p->id)->sum('total_days');
    }

    /** سنوات به سال/ماه/روز برای نمایش (سال ۳۶۵ روز، ماه ۳۰ روز) */
    public static function breakdown(int $days): array
    {
        $years = intdiv($days, 365);
        $rem = $days % 365;
        $months = intdiv($rem, 30);
        $d = $rem % 30;
        return ['years' => $years, 'months' => $months, 'days' => $d];
    }

    /**
     * محاسبه حق سنوات (مزایای پایان کار) طبق ماده ۲۴ قانون کار
     * فرمول: (روزهای کارکرد ÷ 365) × 30 × مزد روزانه آخر
     */
    public static function calculate(Personnel $p, ?float $dailyWage = null): array
    {
        $days = self::countedDays($p);

        // آخرین مزد روزانه: دستمزد شخص یا حداقل دستمزد سال جاری
        if ($dailyWage === null) {
            $dailyWage = (float) ($p->base_daily_wage ?: 0);
            if ($dailyWage <= 0) {
                $setting = PayrollSetting::orderByDesc('year')->first();
                $dailyWage = (float) ($setting->min_daily_wage ?? 0);
            }
        }

        // رقم‌به‌رقم: (days / 365) * 30 * wage — گرد به ریال
        $amount = (int) round(($days / 365) * 30 * $dailyWage);

        return [
            'counted_days' => $days,
            'all_days' => self::allDays($p),
            'adjust_days' => (int) $p->seniority_adjust_days,
            'breakdown' => self::breakdown($days),
            'daily_wage' => $dailyWage,
            'per_year' => (int) round(30 * $dailyWage), // حق سنوات هر سال کامل
            'amount' => $amount,
        ];
    }

    /** بازمحاسبه و کش کردن جمع روزها روی پرونده پرسنل */
    public static function refreshCache(Personnel $p): void
    {
        $p->update(['seniority_base_days' => self::countedDays($p)]);
    }


    /**
     * ذخیره سطرهای پارس‌شده برای یک پرسنل + تعیین خودکار «لحاظ در سنوات»
     * بر اساس نام کارگاه شرکت (ثبت‌شده توسط مدیر در تنظیمات سنوات)
     */
    public static function saveRows(Personnel $p, array $rows, string $source = 'pdf'): array
    {
        $companyWorkshop = (string) \App\Models\AppSetting::get('company_workshop_name', 'شرکت فن آوران دریا');
        // شماره(های) کارگاه شرکت — ملاک قاطع در مغایرت نام (کاما جدا: کارخانه + دفتر)
        $companyWorkshopCodes = (string) \App\Models\AppSetting::get('company_workshop_code', '');
        $saved = 0; $updated = 0; $review = 0;

        foreach ($rows as $r) {
            $data = [
                'record_type' => $r['record_type'],
                'branch_name' => $r['branch_name'] ?? null,
                'workshop_code' => $r['workshop_code'] ?? null,
                'workshop_name' => $r['workshop_name'] ?? null,
                'total_days' => $r['total_days'],
                'counted' => InsuranceHistory::defaultCounted($r['record_type'], $r['workshop_name'] ?? null, $companyWorkshop, $r['workshop_code'] ?? null, $companyWorkshopCodes),
                'source' => $source . (!empty($r['needs_review']) ? '-review' : ''),
            ];
            for ($m = 1; $m <= 12; $m++) $data['m' . $m] = (int) ($r['months'][$m - 1] ?? 0);
            if (!empty($r['needs_review'])) $review++;

            /* رفع باگ بازنویسی: کلید یکتایی باید «کارگاه» را هم شامل شود —
             * پرسنلی که در یک سال در دو کارگاه سابقه دارد (هر دو نوع «لیست»)
             * نباید سطر دومش سطر اول را بازنویسی کند. */
            $q = InsuranceHistory::where('personnel_id', $p->id)
                ->where('jyear', $r['jyear'])
                ->where('record_type', $r['record_type']);
            $rowCode = trim((string) ($r['workshop_code'] ?? ''));
            $rowName = trim((string) ($r['workshop_name'] ?? ''));
            if ($rowCode !== '') {
                $q->where('workshop_code', $rowCode);
            } elseif ($rowName !== '') {
                $q->where('workshop_name', $rowName);
            } else {
                $q->whereNull('workshop_code')->where(fn ($w) => $w->whereNull('workshop_name')->orWhere('workshop_name', ''));
            }
            $existing = $q->first();

            if ($existing) { $existing->update($data); $updated++; }
            else { InsuranceHistory::create($data + ['personnel_id' => $p->id, 'jyear' => $r['jyear']]); $saved++; }
        }

        self::refreshCache($p);
        return ['saved' => $saved, 'updated' => $updated, 'review' => $review];
    }


    /* ═══════════════ شناسایی صاحب فایل (درون‌ریزی گروهی) ═══════════════ */

    /**
     * استخراج هویت صاحب گزارش از هدر PDF:
     * کد ملی (۱۰ رقم) + شماره بیمه (معمولاً ۱۰ رقمی با صفر ابتدایی) + تاریخ تولد + نام/نام‌خانوادگی
     */
    public static function extractIdentity(string $rawText): array
    {
        $text = self::deshape($rawText);
        $flat = preg_replace('/\s+/u', ' ', $text);

        $identity = ['national_code' => null, 'insurance_number' => null, 'birth_date' => null, 'name_tokens' => []];

        // تاریخ تولد: اولین تاریخ کامل غیر از تاریخ گزارش (تاریخ گزارش سال جاری است)
        preg_match_all('#\b(1[34]\d{2}/\d{1,2}/\d{1,2})\b#u', $flat, $dm);
        foreach ($dm[1] as $d) {
            $y = (int) substr($d, 0, 4);
            if ($y < (int) \Morilog\Jalali\Jalalian::now()->getYear() - 10) { $identity['birth_date'] = $d; break; }
        }

        // اعداد ۱۰ رقمی هدر: کد ملی + شماره بیمه (+ شماره شناسنامه که گاهی همان کد ملی است)
        // در متن دیداری ممکن است دو عدد ۱۰ رقمی به هم بچسبند (۲۰ رقم) → جدا می‌کنیم
        $head = mb_substr($flat, 0, 800);
        preg_match_all('/\b(\d{10}|\d{20})\b/', $head, $nm);
        $tens = [];
        foreach ($nm[1] as $n) {
            if (strlen($n) === 20) { $tens[] = substr($n, 0, 10); $tens[] = substr($n, 10); }
            else $tens[] = $n;
        }
        $tens = array_values(array_unique($tens));

        foreach ($tens as $n) {
            if (self::validNationalCode($n) && !$identity['national_code']) { $identity['national_code'] = $n; continue; }
        }
        // شماره بیمه: ۱۰ رقمی متفاوت از کد ملی (معمولاً با 00 شروع می‌شود)
        foreach ($tens as $n) {
            if ($n !== $identity['national_code']) { $identity['insurance_number'] = $n; break; }
        }

        // توکن‌های نام فارسی از هدر (بعد از نرمال‌سازی)
        if (preg_match_all('/[\x{0600}-\x{06FF}]{2,}/u', mb_substr($flat, 0, 600), $fm)) {
            $stop = ['گزارش', 'کلیه', 'سوابق', 'در', 'این', 'صرفا', 'جهت', 'اطلاع', 'بوده', 'و', 'قطعی', 'قابل',
                     'استناد', 'توسط', 'شعب', 'به', 'هنگام', 'احراز', 'شرایط', 'بهره', 'مندی', 'از', 'مزایای',
                     'قانونی', 'اعلام', 'خواهد', 'شد', 'شماره', 'بیمه', 'نام', 'خانوادگی', 'کد', 'ملی',
                     'شناسنامه', 'تاریخ', 'تولد', 'ردیف', 'سال', 'نوع', 'سابقه', 'شعبه', 'کارگاه'];
            $identity['name_tokens'] = array_values(array_diff($fm[0], $stop));
        }

        return $identity;
    }

    /** الگوریتم رسمی اعتبارسنجی کد ملی ایران */
    public static function validNationalCode(string $nc): bool
    {
        if (!preg_match('/^\d{10}$/', $nc) || preg_match('/^(\d)\1{9}$/', $nc)) return false;
        $sum = 0;
        for ($i = 0; $i < 9; $i++) $sum += (int) $nc[$i] * (10 - $i);
        $r = $sum % 11;
        $c = (int) $nc[9];
        return ($r < 2 && $c === $r) || ($r >= 2 && $c === 11 - $r);
    }

    /**
     * تطبیق هویت استخراج‌شده با پرسنل:
     * اولویت: کد ملی → شماره بیمه → نام + تاریخ تولد → نام کامل
     * خروجی: [Personnel|null, روش تطبیق]
     */
    public static function matchPersonnel(array $identity): array
    {
        // ۱) کد ملی — مطمئن‌ترین
        if ($identity['national_code']) {
            $p = Personnel::where('national_code', $identity['national_code'])->first();
            if ($p) return [$p, 'کد ملی'];
        }
        // ۲) شماره بیمه — مقایسه «عددی» تا صفرهای ابتدایی (0085937604 = 85937604) بی‌اثر باشند
        if ($identity['insurance_number']) {
            $needle = ltrim($identity['insurance_number'], '0');
            $p = Personnel::whereNotNull('insurance_number')->get()
                ->first(fn ($x) => ltrim(preg_replace('/\D/', '', (string) $x->insurance_number), '0') === $needle && $needle !== '');
            if ($p) return [$p, 'شماره بیمه'];
        }
        // ۳) نام + تاریخ تولد
        $tokens = $identity['name_tokens'] ?? [];
        if (count($tokens) && $identity['birth_date']) {
            try {
                [$jy, $jm, $jd] = array_map('intval', explode('/', $identity['birth_date']));
                $g = (new \Morilog\Jalali\Jalalian($jy, $jm, $jd))->toCarbon()->toDateString();
                $candidates = Personnel::whereDate('birth_date', $g)->get();
                foreach ($candidates as $p) {
                    if (self::nameMatches($p, $tokens)) return [$p, 'نام + تاریخ تولد'];
                }
                if ($candidates->count() === 1) return [$candidates->first(), 'تاریخ تولد (یکتا)'];
            } catch (\Throwable) {}
        }
        // ۴) نام کامل (هر دو بخش نام و نام‌خانوادگی در توکن‌ها)
        if (count($tokens)) {
            foreach (Personnel::all() as $p) {
                if (self::nameMatches($p, $tokens)) return [$p, 'نام کامل'];
            }
        }
        return [null, 'یافت نشد'];
    }

    /** آیا همه بخش‌های نام پرسنل در توکن‌های استخراجی هست؟ */
    private static function nameMatches(Personnel $p, array $tokens): bool
    {
        $norm = fn ($x) => str_replace(['ي', 'ك', 'آ', ' '], ['ی', 'ک', 'ا', ''], (string) $x);
        $joined = $norm(implode('', $tokens));
        $fn = $norm($p->first_name);
        $ln = $norm($p->last_name);
        return $fn !== '' && $ln !== '' && mb_strpos($joined, $fn) !== false && mb_strpos($joined, $ln) !== false;
    }

    /** متن خام PDF با هر دو موتور (برای شناسایی + پارس) */
    public static function rawText(string $pdfPath): string
    {
        if (function_exists('exec')) {
            $tmp = tempnam(sys_get_temp_dir(), 'ins') . '.txt';
            @exec('pdftotext -layout ' . escapeshellarg($pdfPath) . ' ' . escapeshellarg($tmp) . ' 2>/dev/null', $o, $c);
            if ($c === 0 && file_exists($tmp) && filesize($tmp) > 100) {
                $t = (string) file_get_contents($tmp);
                @unlink($tmp);
                return $t;
            }
            @unlink($tmp);
        }
        return (new \Smalot\PdfParser\Parser())->parseFile($pdfPath)->getText();
    }

    /* ═══════════════ پارس PDF «گزارش کلیه سوابق» تامین اجتماعی ═══════════════ */

    /**
     * استخراج سوابق از فایل PDF رسمی — دو مسیر:
     *  ۱) pdftotext (در صورت وجود روی سرور) → دقیق‌ترین: ۱۲ ماه با ترتیب صحیح
     *  ۲) کتابخانه PHP خالص (smalot/pdfparser) → جمع روزهای هر سال دقیق؛
     *     سطرهایی که چینش ماه‌ها قطعی نیست با پرچم «نیاز به بررسی» علامت می‌خورند
     *     و مدیر می‌تواند در جدول ویرایش‌پذیر اصلاح کند.
     */
    public static function extractFromPdf(string $pdfPath): array
    {
        // مسیر ۱ (دقیق‌ترین): پارس مختصات‌محور — تخصیص عدد به ماه از روی موقعیت واقعی ستون در PDF
        try {
            $rows = self::parseWithCoordinates($pdfPath);
            if (count($rows)) return ['rows' => $rows, 'engine' => 'coords'];
        } catch (\Throwable) {}

        // مسیر ۲: pdftotext -layout
        if (function_exists('exec')) {
            $out = null; $code = 1;
            $tmp = tempnam(sys_get_temp_dir(), 'ins') . '.txt';
            @exec('pdftotext -layout ' . escapeshellarg($pdfPath) . ' ' . escapeshellarg($tmp) . ' 2>/dev/null', $out, $code);
            if ($code === 0 && file_exists($tmp) && filesize($tmp) > 100) {
                $rows = self::parseLayoutText((string) file_get_contents($tmp));
                @unlink($tmp);
                if (count($rows)) return ['rows' => $rows, 'engine' => 'pdftotext'];
            }
            @unlink($tmp);
        }

        // مسیر ۲: smalot/pdfparser (بدون نیاز به باینری — مناسب هاست اشتراکی)
        $parser = new \Smalot\PdfParser\Parser();
        $text = $parser->parseFile($pdfPath)->getText();
        return ['rows' => self::parseVisualText($text), 'engine' => 'php'];
    }

    /** پارس خروجی pdftotext -layout — هر سطر: ۱۲ عدد ماه (اسفند→فروردین) + سال + ردیف */
    public static function parseLayoutText(string $text): array
    {
        $text = str_replace(["\u{200F}", "\u{200E}", "\u{202B}", "\u{202C}", '\u{202A}'], '', $text);
        $lines = preg_split('/\r?\n/', $text);
        $rows = [];

        foreach ($lines as $i => $line) {
            $norm = self::deshape($line);
            // حذف تاریخ‌های کامل (گزارش/تولد)
            $clean = preg_replace('#\b\d{4}/\d{1,2}/\d{1,2}\b#', ' ', $norm);
            if (!preg_match('/\b(13\d{2}|14\d{2})\b/', $clean, $ym)) continue;
            $jyear = (int) $ym[1];

            // اعداد ۱-۲ رقمی (ماه‌ها + ردیف) — کد کارگاه ۱۰رقمی و سال جدا می‌مانند
            $noBig = preg_replace('/\b\d{4,}\b/', ' ', $clean);
            preg_match_all('/\b(\d{1,2})\b/', $noBig, $m);
            $nums = array_map('intval', $m[1]);
            if (count($nums) < 12) continue;
            if (count($nums) > 12) $nums = array_slice($nums, 0, count($nums) - (count($nums) - 12)); // ۱۲تای اول؛ ردیف در انتهاست
            $months = array_reverse(array_slice($nums, 0, 12)); // اسفند→فروردین ⇐ فروردین..اسفند
            foreach ($months as $d) if ($d > 31) continue 2;

            $ctx = $norm . ' ' . self::deshape($lines[$i - 1] ?? '') . ' ' . self::deshape($lines[$i - 2] ?? '') . ' ' . self::deshape($lines[$i + 1] ?? '');
            $rows[] = self::buildRow($jyear, $months, $ctx, false);
        }
        return $rows;
    }


    /**
     * پارس دقیق مبتنی بر مختصات (Tm) — موتور اصلی PHP:
     * در PDF رسمی تامین اجتماعی متن ۹۰ درجه چرخیده است؛
     * محور X = شماره سطر داده، محور Y = ستون (ماه‌ها/سال/کارگاه).
     * موقعیت Y سرستون هر ماه از خود صفحه خوانده می‌شود → تخصیص عدد به ماه قطعی است
     * و مشکل «جابه‌جایی فروردین/اسفند» به‌طور کامل حل می‌شود.
     */
    public static function parseWithCoordinates(string $pdfPath): array
    {
        $pdf = (new \Smalot\PdfParser\Parser())->parseFile($pdfPath);
        $rows = [];

        foreach ($pdf->getPages() as $page) {
            $items = [];
            foreach ($page->getDataTm() as $d) {
                [$tm, $text] = $d;
                $t = trim((string) $text);
                if ($t === '') continue;
                $items[] = ['x' => (float) $tm[4], 'y' => (float) $tm[5], 'text' => $t];
            }
            if (!count($items)) continue;

            // ۱) موقعیت Y سرستون ماه‌ها — متن ممکن است وارونه (ترتیب دیداری) باشد،
            //    بنابراین هم شکل عادی و هم وارونه هر نام ماه را چک می‌کنیم
            $monthY = []; // [1..12] => y
            $rev = fn (string $w) => implode('', array_reverse(mb_str_split($w)));
            $norm = fn (string $w) => str_replace(['آ', 'أ', 'ئ', 'ي', 'ی'], ['ا', 'ا', 'ی', 'ی', 'ی'], $w); // آ→ا برای تطبیق با خروجی deshape
            foreach ($items as $it) {
                $de = $norm(self::deshape($it['text']));
                foreach (InsuranceHistory::MONTHS as $num => $name) {
                    $n1 = $norm($name);
                    if (($de === $n1 || $de === $rev($n1)) && !isset($monthY[$num])) $monthY[$num] = $it['y'];
                }
            }
            // اگر ۱-۲ ماه پیدا نشد ولی ۱۰+ ماه هست: جای خالی را با میان‌یابی خطی Y پر می‌کنیم
            if (count($monthY) >= 10 && count($monthY) < 12) {
                $known = $monthY; ksort($known);
                for ($mm = 1; $mm <= 12; $mm++) {
                    if (isset($monthY[$mm])) continue;
                    $prev = null; $next = null;
                    for ($a = $mm - 1; $a >= 1; $a--) if (isset($monthY[$a])) { $prev = $a; break; }
                    for ($b = $mm + 1; $b <= 12; $b++) if (isset($monthY[$b])) { $next = $b; break; }
                    if ($prev !== null && $next !== null) {
                        $monthY[$mm] = $monthY[$prev] + ($monthY[$next] - $monthY[$prev]) * ($mm - $prev) / ($next - $prev);
                    }
                }
            }
            if (count($monthY) < 12) continue; // صفحه بدون جدول

            // ۲) خوشه‌بندی سطرهای داده بر اساس X سالِ ۴ رقمی
            $yearAnchors = [];
            foreach ($items as $it) {
                if (preg_match('/^(13\d{2}|14\d{2})$/', $it['text']) && $it['y'] > 700) {
                    $yearAnchors[] = ['x' => $it['x'], 'jyear' => (int) $it['text']];
                }
            }

            foreach ($yearAnchors as $anchor) {
                $x0 = $anchor['x'];
                // آیتم‌های همین سطر: X در بازه ±14 (هر سطر ~29 واحد عرض دارد)
                $rowItems = array_values(array_filter($items, fn ($it) => abs($it['x'] - $x0) <= 14));

                // ۳) ماه‌ها: عدد ۱-۲ رقمی که Y آن به سرستون ماه نزدیک است (±25)
                $months = array_fill(1, 12, 0);
                foreach ($rowItems as $it) {
                    if (!preg_match('/^\d{1,2}$/', $it['text'])) continue;
                    $best = null; $bestDist = 26;
                    foreach ($monthY as $num => $my) {
                        $dist = abs($it['y'] - $my);
                        if ($dist < $bestDist) { $bestDist = $dist; $best = $num; }
                    }
                    if ($best !== null && (int) $it['text'] <= 31) $months[$best] = (int) $it['text'];
                }

                // ۴) متادیتا از Y های شناخته‌شده: نوع سابقه (۷۰۰-۷۶۰)، شعبه (۶۳۰-۶۸۰)،
                //    کد کارگاه (۵۵۰-۶۲۰)، نام کارگاه (۴۳۵-۵۳۰)
                $type = ''; $branch = null; $wcode = null; $wname = null;
                foreach ($rowItems as $it) {
                    $de = self::deshape($it['text']);
                    if ($it['y'] >= 700 && $it['y'] <= 762 && preg_match('/[\x{0600}-\x{06FF}]/u', $de)) $type .= ' ' . $de;
                    elseif ($it['y'] >= 630 && $it['y'] <= 690 && preg_match('/[\x{0600}-\x{06FF}]/u', $de)) $branch = trim($de);
                    elseif ($it['y'] >= 550 && $it['y'] <= 625 && preg_match('/^\d{6,12}$/', $it['text'])) $wcode = $it['text'];
                    elseif ($it['y'] >= 430 && $it['y'] <= 540 && preg_match('/[\x{0600}-\x{06FF}]/u', $de)) $wname = trim($de);
                }

                $typeFlip = implode('', array_reverse(mb_str_split(preg_replace('/\s+/u', '', $type))));
                $recordType = 'لیست';
                if (mb_strpos($type, 'سرباز') !== false || mb_strpos($typeFlip, 'سرباز') !== false
                    || mb_strpos($type, 'جبهه') !== false || mb_strpos($typeFlip, 'جبهه') !== false) $recordType = 'سوابق مدت سربازی/جبهه';
                elseif (mb_strpos($type, 'بازرسی') !== false || mb_strpos($typeFlip, 'بازرسی') !== false) $recordType = 'ناشی از بازرسی';

                // نام کارگاه/شعبه وارونه؟ اصلاح با امتیاز کلیدواژه
                foreach (['wname', 'branch'] as $var) {
                    if ($$var !== null && !preg_match('/شرکت|کارگاه|بندر/u', $$var)) {
                        $flipped = implode(' ', array_reverse(array_map(
                            fn ($w) => implode('', array_reverse(mb_str_split($w))),
                            preg_split('/\s+/u', $$var)
                        )));
                        if (preg_match('/شرکت|کارگاه|بندر|دریا/u', $flipped)) $$var = $flipped;
                    }
                }

                $monthsList = array_values($months);
                $rows[] = [
                    'jyear' => $anchor['jyear'],
                    'record_type' => $recordType,
                    'branch_name' => $branch,
                    'workshop_code' => $wcode,
                    'workshop_name' => $wname,
                    'months' => $monthsList,
                    'total_days' => array_sum($monthsList),
                    'needs_review' => false, // مختصات‌محور = قطعی
                ];
            }
        }
        return $rows;
    }

    /**
     * پارس متن «ترتیب دیداری» کتابخانه PHP — جمع سال دقیق است؛
     * چینش ماه‌ها در برخی سطرها قطعی نیست → needs_review
     */
    public static function parseVisualText(string $text): array
    {
        $text = str_replace(["\u{200F}", "\u{200E}", "\u{202B}", "\u{202C}"], '', $text);
        $lines = preg_split('/\r?\n/', $text);
        $rows = [];
        $current = null;

        $flush = function () use (&$current, &$rows) {
            if (!$current) return;
            $months = $current['values'];
            // اگر دقیقاً ۱۲ مقدار: قابل اتکا؛ وگرنه فقط جمع معتبر است
            $needsReview = count($months) !== 12;
            $months = array_pad(array_slice($months, 0, 12), 12, 0);
            $row = self::buildRow($current['jyear'], $months, $current['ctx'], $needsReview);
            // جمع واقعی از همه مقادیر (حتی اگر بیش از ۱۲ توکن جمع شده باشد)
            $row['total_days'] = array_sum($current['values']);
            $rows[] = $row;
            $current = null;
        };

        foreach ($lines as $line) {
            $clean = preg_replace('#\b\d{4}/\d{1,2}/\d{1,2}\b#', ' ', $line);

            // سطر شروع رکورد: بلوک ۱۷-۱۸ رقمی (ردیف + ۸ ماه) و سال
            if (preg_match('/\b(\d{17,18})\b/', $clean, $bm, PREG_OFFSET_CAPTURE) && preg_match('/\b(13\d{2}|14\d{2})\b/', $clean, $ym)) {
                $flush();
                $blob = $bm[1][0];
                $blobPos = $bm[1][1];
                $strip = strlen($blob) - 16; // ردیف ۱-۲ رقمی
                $eight = str_split(substr($blob, $strip), 2);
                $values = array_map('intval', $eight);

                // نکته کلیدی: توکن‌های «قبل از بلوک» سرریز ستون ردیف‌های دیگرند و باید حذف شوند
                $rest = substr($clean, $blobPos + strlen($blob));
                $rest = str_replace($ym[1], ' ', $rest);
                // کد کارگاه (۱۰رقمی) و ادغام کد+ماه (۱۲ رقمی)
                $rest = preg_replace_callback('/\b(\d{10,12})\b/', function ($mm) use (&$values) {
                    $s = $mm[1];
                    if (strlen($s) === 12) $values[] = (int) substr($s, 10); // کد+ماه
                    return ' ';
                }, $rest);
                preg_match_all('/\b(\d{2}|\d{4}|\d{6}|\d{8})\b/', $rest, $rm);
                foreach ($rm[1] as $run) foreach (str_split($run, 2) as $v) $values[] = (int) $v;

                $values = array_values(array_filter($values, fn ($v) => $v <= 31));
                $current = ['jyear' => (int) $ym[1], 'values' => $values, 'ctx' => self::deshape($line)];
                continue;
            }

            if ($current) {
                // پایان بلوک: هدر صفحه بعد یا شماره صفحه تنها
                if (preg_match('/^\s*\d{1,2}\s*$/', $line) || mb_strpos($line, 'ﻒﯾﺩﺭ') !== false || mb_strpos($line, 'ﻩﺭﺎﻤﺷ') !== false) { $flush(); continue; }
                $current['ctx'] .= ' ' . self::deshape($line);
                // گروه‌های ماه در سطرهای بعدی (۲/۴/۶/۸ رقمی)
                $c2 = preg_replace('#\b\d{4}/\d{1,2}/\d{1,2}\b#', ' ', $line);
                if (preg_match('/^[\s\d]+$/', trim($c2)) && trim($c2) !== '') {
                    preg_match_all('/\b(\d{2}|\d{4}|\d{6}|\d{8})\b/', $c2, $rm);
                    foreach ($rm[1] as $run) foreach (str_split($run, 2) as $v) if ((int) $v <= 31) $current['values'][] = (int) $v;
                }
            }
        }
        $flush();
        return $rows;
    }

    /** ساخت آرایه سطر با تشخیص نوع سابقه/کارگاه/شعبه از متن نرمال‌شده */
    private static function buildRow(int $jyear, array $months, string $ctx, bool $needsReview): array
    {
        $recordType = 'لیست';
        if (mb_strpos($ctx, 'سرباز') !== false || mb_strpos($ctx, 'جبهه') !== false) $recordType = 'سوابق مدت سربازی/جبهه';
        elseif (mb_strpos($ctx, 'بازرسی') !== false) $recordType = 'ناشی از بازرسی';

        $workshopName = null;
        if (preg_match('/((?:شرکت|کارگاه|کارخانه)[\x{0600}-\x{06FF}\s]{2,60})/u', $ctx, $wm)) {
            $workshopName = trim(preg_replace('/\s+/u', ' ', $wm[1]));
            // قطع نام روی واژه‌های شعبه/نوع سابقه که در همان سطر چاپ می‌شوند
            $workshopName = preg_replace('/\s*(بندرجاسک|بندرعباس|لیست|کارکرد|عادی|ناشی|بازرسی|سوابق|شعبه).*$/u', '', $workshopName);
            $workshopName = trim($workshopName) ?: null;
        }
        $workshopCode = null;
        if (preg_match('/\b(\d{10})\d{0,2}\b/', $ctx, $wc)) $workshopCode = $wc[1];

        $branch = null;
        if (preg_match('/(بندر[\x{0600}-\x{06FF}]+)/u', $ctx, $bm)) $branch = trim($bm[1]);

        return [
            'jyear' => $jyear,
            'record_type' => $recordType,
            'branch_name' => $branch,
            'workshop_code' => $workshopCode,
            'workshop_name' => $workshopName,
            'months' => $months,
            'total_days' => array_sum($months),
            'needs_review' => $needsReview,
        ];
    }

    /**
     * تبدیل «حروف نمایشی عربی» (Presentation Forms) به حروف استاندارد + اصلاح ترتیب دیداری
     * خروجی pdftotext/pdfparser فارسی را به متن قابل جستجو تبدیل می‌کند.
     */
    public static function deshape(string $s): string
    {
        static $map = null;
        if ($map === null) {
            $map = [];
            $groups = [
                'ا' => ['ﺍ', 'ﺎ', 'ﺁ', 'ﺂ', 'أ', 'إ'], 'ب' => ['ﺏ', 'ﺐ', 'ﺑ', 'ﺒ'],
                'پ' => ['ﭖ', 'ﭗ', 'ﭘ', 'ﭙ'], 'ت' => ['ﺕ', 'ﺖ', 'ﺗ', 'ﺘ'],
                'ث' => ['ﺙ', 'ﺚ', 'ﺛ', 'ﺜ'], 'ج' => ['ﺝ', 'ﺞ', 'ﺟ', 'ﺠ'],
                'چ' => ['ﭺ', 'ﭻ', 'ﭼ', 'ﭽ'], 'ح' => ['ﺡ', 'ﺢ', 'ﺣ', 'ﺤ'],
                'خ' => ['ﺥ', 'ﺦ', 'ﺧ', 'ﺨ'], 'د' => ['ﺩ', 'ﺪ'], 'ذ' => ['ﺫ', 'ﺬ'],
                'ر' => ['ﺭ', 'ﺮ'], 'ز' => ['ﺯ', 'ﺰ'], 'ژ' => ['ﮊ', 'ﮋ'],
                'س' => ['ﺱ', 'ﺲ', 'ﺳ', 'ﺴ'], 'ش' => ['ﺵ', 'ﺶ', 'ﺷ', 'ﺸ'],
                'ص' => ['ﺹ', 'ﺺ', 'ﺻ', 'ﺼ'], 'ض' => ['ﺽ', 'ﺾ', 'ﺿ', 'ﻀ'],
                'ط' => ['ﻁ', 'ﻂ', 'ﻃ', 'ﻄ'], 'ظ' => ['ﻅ', 'ﻆ', 'ﻇ', 'ﻈ'],
                'ع' => ['ﻉ', 'ﻊ', 'ﻋ', 'ﻌ'], 'غ' => ['ﻍ', 'ﻎ', 'ﻏ', 'ﻐ'],
                'ف' => ['ﻑ', 'ﻒ', 'ﻓ', 'ﻔ'], 'ق' => ['ﻕ', 'ﻖ', 'ﻗ', 'ﻘ'],
                'ک' => ['ﮎ', 'ﮏ', 'ﮐ', 'ﮑ', 'ﻙ', 'ﻚ', 'ﻛ', 'ﻜ'],
                'گ' => ['ﮒ', 'ﮓ', 'ﮔ', 'ﮕ'], 'ل' => ['ﻝ', 'ﻞ', 'ﻟ', 'ﻠ'],
                'م' => ['ﻡ', 'ﻢ', 'ﻣ', 'ﻤ'], 'ن' => ['ﻥ', 'ﻦ', 'ﻧ', 'ﻨ'],
                'و' => ['ﻭ', 'ﻮ'], 'ه' => ['ﻩ', 'ﻪ', 'ﻫ', 'ﻬ', 'ة'],
                'ی' => ['ﯼ', 'ﯽ', 'ﯾ', 'ﯿ', 'ﻱ', 'ﻲ', 'ﻳ', 'ﻴ', 'ﻯ', 'ﻰ', 'ي'],
                'لا' => ['ﻻ', 'ﻼ'], 'آ' => [],
            ];
            foreach ($groups as $base => $forms) foreach ($forms as $f) $map[$f] = $base;
        }
        $out = strtr($s, $map);

        // اگر متن «دیداری» بود (کتابخانه PHP)، کلمات فارسی وارونه‌اند → هر رشته فارسی پیوسته را برعکس کن
        return preg_replace_callback('/[\x{0600}-\x{06FF}][\x{0600}-\x{06FF}\s]*/u', function ($m) {
            $seg = $m[0];
            // تشخیص وارونگی: اگر «تکرش» (شرکت وارونه) یا الگوهای رایج وارونه دیده شود
            $words = preg_split('/\s+/u', trim($seg));
            $flipped = array_map(fn ($w) => implode('', array_reverse(mb_str_split($w))), $words);
            $joined = implode(' ', array_reverse($flipped));
            // انتخاب نسخه‌ای که واژه‌های معنادار بیشتری دارد
            $keywords = ['شرکت', 'سرباز', 'جبهه', 'لیست', 'بازرسی', 'کارگاه', 'بندر', 'کارکرد', 'سوابق', 'دریا', 'فن'];
            $scoreA = 0; $scoreB = 0;
            foreach ($keywords as $k) {
                if (mb_strpos($seg, $k) !== false) $scoreA++;
                if (mb_strpos($joined, $k) !== false) $scoreB++;
            }
            return $scoreB > $scoreA ? $joined : $seg;
        }, $out);
    }
}
