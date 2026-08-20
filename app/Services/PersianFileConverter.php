<?php

namespace App\Services;

/**
 * 🔤 موتور تبدیل مطمئن فایل به «فارسی UTF-8»
 *
 * هر فایل ورودی (CSV / XLS / XLSX / PDF) پیش از درون‌ریزی از این موتور عبور می‌کند:
 *  ۱) تشخیص خودکار انکدینگ (UTF-8 با/بدون BOM، UTF-16LE/BE، Windows-1256 عربی، ISO-8859-6)
 *  ۲) تبدیل امن به UTF-8 و اعتبارسنجی نهایی (mb_check_encoding)
 *  ۳) نرمال‌سازی حروف فارسی: ي→ی ، ك→ک ، ۀ→ه ، ارقام عربی/فارسی→لاتین، حذف کاراکترهای کنترلی LRM/RLM/…
 *  ۴) استخراج ردیف‌ها به‌صورت آرایه یکسان از هر ۴ فرمت
 *
 * خروجی برون‌بری‌ها هم همیشه UTF-8 با BOM است (سازگار با اکسل فارسی).
 */
class PersianFileConverter
{
    /** کاراکترهای کنترلی جهت‌نما که باید حذف شوند */
    private const CONTROL_CHARS = ["\u{200E}", "\u{200F}", "\u{202A}", "\u{202B}", "\u{202C}", "\u{202D}", "\u{202E}", "\u{FEFF}", "\u{00AD}"];

    /* ================= تشخیص و تبدیل انکدینگ ================= */

    /** تبدیل محتوای باینری به UTF-8 مطمئن — ۱۰۰٪ فارسی‌سازگار */
    public static function toUtf8(string $raw): string
    {
        // ۱) BOM ها
        if (str_starts_with($raw, "\xEF\xBB\xBF")) {
            $raw = substr($raw, 3);                                 // UTF-8 BOM
        } elseif (str_starts_with($raw, "\xFF\xFE")) {
            $raw = mb_convert_encoding(substr($raw, 2), 'UTF-8', 'UTF-16LE');
        } elseif (str_starts_with($raw, "\xFE\xFF")) {
            $raw = mb_convert_encoding(substr($raw, 2), 'UTF-8', 'UTF-16BE');
        }

        // ۲) اگر UTF-8 معتبر نیست، محتمل‌ترین انکدینگ‌های فارسی را با iconv امتحان کن
        //    و بهترین نتیجه را با «امتیاز فارسی» (تعداد حروف فارسی خروجی) انتخاب کن.
        if (!mb_check_encoding($raw, 'UTF-8')) {
            $best = null;
            $bestScore = -1;
            foreach (['WINDOWS-1256', 'UTF-16LE', 'UTF-16BE', 'ISO-8859-6', 'CP720', 'WINDOWS-1252'] as $enc) {
                $converted = @iconv($enc, 'UTF-8//IGNORE', $raw);
                if ($converted === false || $converted === '' || !mb_check_encoding($converted, 'UTF-8')) continue;
                $score = preg_match_all('/[\x{0600}-\x{06FF}]/u', $converted);   // تعداد حروف عربی/فارسی
                if ($score > $bestScore) {
                    $bestScore = $score;
                    $best = $converted;
                }
            }
            if ($best !== null) {
                $raw = $best;
            }
            // آخرین سنگر: جایگزینی بایت‌های نامعتبر (هرگز Exception نمی‌دهد)
            if (!mb_check_encoding($raw, 'UTF-8')) {
                $raw = mb_convert_encoding($raw, 'UTF-8', 'UTF-8');
            }
        }

        return self::normalizeFa($raw);
    }

    /** نرمال‌سازی متن فارسی: حروف عربی→فارسی، ارقام→لاتین، حذف کنترلی‌ها */
    public static function normalizeFa(string $text): string
    {
        $text = str_replace(self::CONTROL_CHARS, '', $text);
        $text = str_replace(['ي', 'ك', 'ۀ', 'ة', 'ؤ', 'إ', 'أ'], ['ی', 'ک', 'ه', 'ه', 'و', 'ا', 'ا'], $text);
        $text = str_replace(['۰','۱','۲','۳','۴','۵','۶','۷','۸','۹'], ['0','1','2','3','4','5','6','7','8','9'], $text);
        $text = str_replace(['٠','١','٢','٣','٤','٥','٦','٧','٨','٩'], ['0','1','2','3','4','5','6','7','8','9'], $text);
        return $text;
    }

    /* ================= استخراج ردیف‌ها از هر فرمت ================= */

    /**
     * خواندن فایل آپلودشده و بازگرداندن ردیف‌ها به‌صورت آرایه‌ای از آرایه سلول‌ها (همه UTF-8 فارسی نرمال).
     * فرمت از پسوند تشخیص داده می‌شود: csv | txt | xls | xlsx | pdf
     */
    public static function extractRows(string $path, string $extension): array
    {
        $ext = strtolower($extension);

        if (in_array($ext, ['csv', 'txt'])) {
            return self::rowsFromCsv($path);
        }
        if (in_array($ext, ['xls', 'xlsx'])) {
            return self::rowsFromSpreadsheet($path);
        }
        if ($ext === 'pdf') {
            return self::rowsFromPdf($path);
        }
        throw new \InvalidArgumentException("فرمت «{$ext}» پشتیبانی نمی‌شود — فقط CSV / XLS / XLSX / PDF.");
    }

    private static function rowsFromCsv(string $path): array
    {
        $content = self::toUtf8((string) file_get_contents($path));
        // تشخیص جداکننده: کاما، سمی‌کالن یا تب
        $firstLines = implode("\n", array_slice(preg_split('/\r\n|\r|\n/', $content), 0, 15));
        $delim = ',';
        foreach ([';' => substr_count($firstLines, ';'), "\t" => substr_count($firstLines, "\t"), ',' => substr_count($firstLines, ',')] as $d => $cnt) {
            if ($cnt > substr_count($firstLines, $delim)) $delim = $d;
        }

        $rows = [];
        $fh = fopen('php://temp', 'r+');
        fwrite($fh, $content);
        rewind($fh);
        while (($cells = fgetcsv($fh, 0, $delim, '"', '\\')) !== false) {
            $rows[] = array_map(fn ($c) => trim(self::normalizeFa((string) $c)), $cells);
        }
        fclose($fh);
        return $rows;
    }

    private static function rowsFromSpreadsheet(string $path): array
    {
        $reader = \PhpOffice\PhpSpreadsheet\IOFactory::createReaderForFile($path);
        $reader->setReadDataOnly(true);
        $sheet = $reader->load($path)->getActiveSheet();
        $rows = [];
        foreach ($sheet->toArray(null, true, false) as $row) {
            $rows[] = array_map(fn ($c) => trim(self::normalizeFa(self::toUtf8((string) ($c ?? '')))), $row);
        }
        return $rows;
    }

    private static function rowsFromPdf(string $path): array
    {
        $parser = new \Smalot\PdfParser\Parser();
        $text = self::toUtf8($parser->parseFile($path)->getText());
        // هر خط PDF یک ردیف؛ سلول‌ها با فاصله‌های متعدد/تب جدا می‌شوند
        $rows = [];
        foreach (preg_split('/\r\n|\r|\n/', $text) as $line) {
            $line = trim($line);
            if ($line === '') continue;
            $rows[] = array_map('trim', preg_split('/\t+|\s{2,}/u', $line));
        }
        return $rows;
    }

    /**
     * 🔁 جایگزین سراسری IOFactory::load()->toArray() برای «همه» درون‌ریزی‌های سامانه —
     * هر فایل (CSV/TXT/XLS/XLSX) اول از موتور تبدیل فارسی UTF-8 عبور می‌کند؛
     * خروجی دقیقاً هم‌شکل toArray(null, true, true, false) است (آرایه ردیف‌ها با ایندکس عددی).
     */
    public static function sheetRows(string $path, ?string $extension = null): array
    {
        $ext = strtolower($extension ?: pathinfo($path, PATHINFO_EXTENSION));

        // CSV/TXT: مسیر متنی با تبدیل انکدینگ کامل
        if (in_array($ext, ['csv', 'txt'])) {
            return self::rowsFromCsv($path);
        }

        // XLS/XLSX (یا پسوند ناشناخته): PhpSpreadsheet + نرمال‌سازی همه سلول‌ها
        try {
            $reader = \PhpOffice\PhpSpreadsheet\IOFactory::createReaderForFile($path);
            if (method_exists($reader, 'setReadDataOnly')) $reader->setReadDataOnly(true);
            $rows = $reader->load($path)->getActiveSheet()->toArray(null, true, true, false);
        } catch (\Throwable $e) {
            // شاید فایل با پسوند اکسل ولی محتوای CSV باشد — تلاش متنی
            return self::rowsFromCsv($path);
        }

        foreach ($rows as &$row) {
            foreach ($row as &$cell) {
                if (is_string($cell)) $cell = self::normalizeFa(self::toUtf8($cell));
            }
        }
        return $rows;
    }

    /* ================= برون‌بری استاندارد ================= */

    /** افزودن BOM به خروجی CSV — باز شدن صحیح فارسی در اکسل ویندوز */
    public static function csvBom(): string
    {
        return "\xEF\xBB\xBF";
    }

    /** عدد ریالی از متن بانکی: «43,123» یا «3,759,000» → int */
    public static function toAmount(?string $text): int
    {
        $t = self::normalizeFa((string) $text);
        $t = str_replace([',', '٬', ' ', '−'], ['', '', '', '-'], $t);
        return (int) preg_replace('/[^0-9\-]/', '', $t);
    }

    /** تاریخ شمسی از متن: 1404/12/13 (با نرمال‌سازی ارقام و جداکننده) */
    public static function toJdate(?string $text): ?string
    {
        $t = self::normalizeFa((string) $text);
        $t = str_replace(['-', '.'], '/', $t);
        return preg_match('#(1[34]\d{2})/(\d{1,2})/(\d{1,2})#', $t, $m)
            ? sprintf('%04d/%02d/%02d', $m[1], $m[2], $m[3])
            : null;
    }
}
